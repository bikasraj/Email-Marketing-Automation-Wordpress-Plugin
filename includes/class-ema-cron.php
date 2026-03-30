<?php
/**
 * EMA_Cron – registers WP-Cron events and processes the email send queue.
 *
 * Architecture:
 *   - A campaign is queued by calling EMA_Cron::schedule_campaign().
 *   - Every minute WP-Cron fires 'ema_process_queue'.
 *   - The handler picks RUNNING campaigns and sends EMA_CHUNK_SIZE emails.
 *   - On completion the campaign status is updated to 'completed'.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Cron {

    const HOOK = 'ema_process_queue';

    private static ?EMA_Cron $instance = null;

    public static function get_instance(): self {
        if ( ! self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Register custom interval (every minute).
        add_filter( 'cron_schedules', [ $this, 'add_cron_interval' ] );

        // Hook the processor.
        add_action( self::HOOK, [ $this, 'process_queue' ] );

        // Schedule if not already scheduled.
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), 'ema_every_minute', self::HOOK );
        }
    }

    public function add_cron_interval( array $schedules ): array {
        $schedules['ema_every_minute'] = [
            'interval' => 60,
            'display'  => __( 'Every Minute (EMA)', 'ema' ),
        ];
        return $schedules;
    }

    // ── Queue processor ──────────────────────────────────────────────────────

    /**
     * Main cron callback.  Processes one chunk per RUNNING campaign.
     */
    public function process_queue(): void {
        global $wpdb;
        $ct = EMA_DB::campaigns_table();

        // Fetch all currently RUNNING campaigns.
        $campaigns = $wpdb->get_results(
            "SELECT id FROM `$ct` WHERE status = 'running' LIMIT 5", // phpcs:ignore
            ARRAY_A
        );

        // Also trigger campaigns scheduled to start now.
        $scheduled = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id FROM `$ct` WHERE status = 'scheduled' AND scheduled_at <= %s",
                current_time( 'mysql' )
            ),
            ARRAY_A
        );
        foreach ( $scheduled as $row ) {
            self::start_campaign( (int) $row['id'] );
        }

        foreach ( $campaigns as $row ) {
            $this->process_campaign_chunk( (int) $row['id'] );
        }
    }

    /**
     * Process one chunk (EMA_CHUNK_SIZE emails) for a campaign.
     */
    private function process_campaign_chunk( int $campaign_id ): void {
        $campaign = EMA_DB::get_campaign( $campaign_id );
        if ( ! $campaign ) return;

        EMA_Mailer::configure_smtp();

        $queue = EMA_DB::get_pending_queue( $campaign_id, EMA_CHUNK_SIZE );

        if ( empty( $queue ) ) {
            // No more pending – mark complete.
            EMA_DB::update_campaign( $campaign_id, [
                'status'       => 'completed',
                'completed_at' => current_time( 'mysql' ),
            ] );
            return;
        }

        $subject_tpl = $campaign['subject'];
        $body_tpl    = EMA_Template::wrap_html( $campaign['body'], $subject_tpl );
        $sent        = 0;
        $failed      = 0;

        foreach ( $queue as $item ) {
            $unsub_url = EMA_Tracker::unsubscribe_url( $campaign_id, (int) $item['subscriber_id'] );
            $data      = [
                'name'            => $item['name'],
                'email'           => $item['email'],
                'unsubscribe_url' => $unsub_url,
            ];

            $subject = EMA_Template::render( $subject_tpl, $data );
            $body    = EMA_Template::render( $body_tpl, $data );
            $body    = EMA_Template::inject_tracking( $body, $campaign_id, (int) $item['subscriber_id'] );

            $result = EMA_Mailer::send( $item['email'], $item['name'], $subject, $body );

            if ( is_wp_error( $result ) ) {
                EMA_DB::mark_queue_failed( (int) $item['queue_id'], $result->get_error_message() );
                $failed++;
            } else {
                EMA_DB::mark_queue_sent( (int) $item['queue_id'] );
                $sent++;
            }

            // Throttle: small sleep between emails to avoid SMTP rate limits.
            if ( $sent % 50 === 0 ) {
                usleep( 100000 ); // 100 ms pause every 50 emails
            }
        }

        // Update campaign counters.
        global $wpdb;
        $ct = EMA_DB::campaigns_table();
        $wpdb->query( $wpdb->prepare(
            "UPDATE `$ct` SET sent = sent + %d, failed = failed + %d WHERE id = %d",
            $sent, $failed, $campaign_id
        ) );
    }

    // ── Campaign lifecycle ───────────────────────────────────────────────────

    /**
     * Populate queue and flip status to 'running'.
     */
    public static function start_campaign( int $campaign_id ): int {
        $total = EMA_DB::populate_queue( $campaign_id );
        EMA_DB::update_campaign( $campaign_id, [
            'status'     => 'running',
            'total'      => $total,
            'started_at' => current_time( 'mysql' ),
        ] );
        return $total;
    }

    /**
     * Schedule a campaign for future delivery.
     */
    public static function schedule_campaign( int $campaign_id, string $datetime_local ): void {
        // Convert local WP time to UTC datetime for storage.
        $timestamp = get_gmt_from_date( $datetime_local );
        EMA_DB::update_campaign( $campaign_id, [
            'status'       => 'scheduled',
            'scheduled_at' => $timestamp,
        ] );
    }

    /** Pause a running campaign. */
    public static function pause_campaign( int $campaign_id ): void {
        EMA_DB::update_campaign( $campaign_id, [ 'status' => 'paused' ] );
    }

    /** Resume a paused campaign. */
    public static function resume_campaign( int $campaign_id ): void {
        EMA_DB::update_campaign( $campaign_id, [ 'status' => 'running' ] );
    }

    /** Retry all failed queue entries for a campaign. */
    public static function retry_failed( int $campaign_id ): int {
        global $wpdb;
        $qt = EMA_DB::queue_table();
        $updated = $wpdb->update(
            $qt,
            [ 'status' => 'pending', 'attempts' => 0, 'error_message' => null ],
            [ 'campaign_id' => $campaign_id, 'status' => 'failed' ],
            null,
            [ '%d', '%s' ]
        );
        if ( $updated ) {
            EMA_DB::update_campaign( $campaign_id, [ 'status' => 'running' ] );
        }
        return (int) $updated;
    }

    // ── Deactivation cleanup ─────────────────────────────────────────────────

    public static function clear_scheduled_events(): void {
        wp_clear_scheduled_hook( self::HOOK );
    }
}
