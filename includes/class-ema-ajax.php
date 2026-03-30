<?php
/**
 * EMA_Ajax – registers all admin AJAX endpoints.
 *
 * All endpoints require:
 *   - User to be logged in (wp_ajax_*)
 *   - manage_options capability
 *   - Valid nonce (ema_nonce)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Ajax {

    private static ?EMA_Ajax $instance = null;

    public static function get_instance(): self {
        if ( ! self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $actions = [
            'ema_import_upload',
            'ema_import_process',
            'ema_save_template',
            'ema_delete_template',
            'ema_send_test_email',
            'ema_create_campaign',
            'ema_start_campaign',
            'ema_pause_campaign',
            'ema_resume_campaign',
            'ema_retry_failed',
            'ema_schedule_campaign',
            'ema_campaign_progress',
            'ema_save_smtp',
            'ema_save_sender',
            'ema_delete_subscriber',
            'ema_get_tracking_log',
        ];
        foreach ( $actions as $action ) {
            add_action( 'wp_ajax_' . $action, [ $this, 'dispatch' ] );
        }
    }

    // ── Dispatcher ───────────────────────────────────────────────────────────

    public function dispatch(): void {
        $action = sanitize_text_field( $_REQUEST['action'] ?? '' );
        $method = str_replace( 'ema_', 'handle_', $action );

        if ( ! method_exists( $this, $method ) ) {
            wp_send_json_error( [ 'message' => 'Unknown action.' ], 400 );
        }

        // Capability check.
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Insufficient permissions.' ], 403 );
        }

        // Nonce check (all actions share the same nonce action string).
        check_ajax_referer( 'ema_nonce', 'nonce' );

        try {
            $this->$method();
        } catch ( Throwable $e ) {
            wp_send_json_error( [ 'message' => $e->getMessage() ] );
        }
    }

    // ── Import ───────────────────────────────────────────────────────────────

    public function handle_import_upload(): void {
        if ( empty( $_FILES['import_file'] ) ) {
            wp_send_json_error( [ 'message' => 'No file uploaded.' ] );
        }
        $job_id = EMA_Importer::handle_upload( $_FILES['import_file'] );
        wp_send_json_success( [ 'job_id' => $job_id ] );
    }

    public function handle_import_process(): void {
        $job_id = sanitize_text_field( $_POST['job_id'] ?? '' );
        if ( ! $job_id ) wp_send_json_error( [ 'message' => 'Missing job_id.' ] );
        $status = EMA_Importer::process_chunk( $job_id );
        wp_send_json_success( $status );
    }

    // ── Templates ────────────────────────────────────────────────────────────

    public function handle_save_template(): void {
        $data = [
            'id'      => (int) ( $_POST['id'] ?? 0 ),
            'name'    => sanitize_text_field( $_POST['name'] ?? '' ),
            'subject' => sanitize_text_field( $_POST['subject'] ?? '' ),
            'body'    => wp_kses_post( wp_unslash( $_POST['body'] ?? '' ) ),
        ];
        if ( empty( $data['name'] ) || empty( $data['subject'] ) || empty( $data['body'] ) ) {
            wp_send_json_error( [ 'message' => 'Name, subject and body are required.' ] );
        }
        $id = EMA_DB::save_template( $data );
        wp_send_json_success( [ 'id' => $id, 'message' => 'Template saved.' ] );
    }

    public function handle_delete_template(): void {
        $id = (int) ( $_POST['id'] ?? 0 );
        EMA_DB::delete_template( $id );
        wp_send_json_success( [ 'message' => 'Template deleted.' ] );
    }

    public function handle_send_test_email(): void {
        $email       = sanitize_email( $_POST['to_email'] ?? '' );
        $template_id = (int) ( $_POST['template_id'] ?? 0 );
        if ( ! is_email( $email ) ) wp_send_json_error( [ 'message' => 'Invalid email address.' ] );
        $result = EMA_Mailer::send_test( $email, $template_id );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( [ 'message' => $result->get_error_message() ] );
        }
        wp_send_json_success( [ 'message' => 'Test email sent to ' . $email ] );
    }

    // ── Campaigns ────────────────────────────────────────────────────────────

    public function handle_create_campaign(): void {
        $data = [
            'name'        => sanitize_text_field( $_POST['name'] ?? '' ),
            'template_id' => (int) ( $_POST['template_id'] ?? 0 ),
        ];
        if ( empty( $data['name'] ) || empty( $data['template_id'] ) ) {
            wp_send_json_error( [ 'message' => 'Name and template are required.' ] );
        }
        $id = EMA_DB::create_campaign( $data );
        wp_send_json_success( [ 'id' => $id, 'message' => 'Campaign created.' ] );
    }

    public function handle_start_campaign(): void {
        $id    = (int) ( $_POST['campaign_id'] ?? 0 );
        $total = EMA_Cron::start_campaign( $id );
        wp_send_json_success( [ 'total' => $total, 'message' => "Campaign started. $total emails queued." ] );
    }

    public function handle_pause_campaign(): void {
        EMA_Cron::pause_campaign( (int) ( $_POST['campaign_id'] ?? 0 ) );
        wp_send_json_success( [ 'message' => 'Campaign paused.' ] );
    }

    public function handle_resume_campaign(): void {
        EMA_Cron::resume_campaign( (int) ( $_POST['campaign_id'] ?? 0 ) );
        wp_send_json_success( [ 'message' => 'Campaign resumed.' ] );
    }

    public function handle_retry_failed(): void {
        $id    = (int) ( $_POST['campaign_id'] ?? 0 );
        $count = EMA_Cron::retry_failed( $id );
        wp_send_json_success( [ 'count' => $count, 'message' => "$count failed emails re-queued." ] );
    }

    public function handle_schedule_campaign(): void {
        $id       = (int) ( $_POST['campaign_id'] ?? 0 );
        $datetime = sanitize_text_field( $_POST['scheduled_at'] ?? '' );
        if ( ! $datetime ) wp_send_json_error( [ 'message' => 'Scheduled time required.' ] );
        EMA_Cron::schedule_campaign( $id, $datetime );
        wp_send_json_success( [ 'message' => 'Campaign scheduled.' ] );
    }

    public function handle_campaign_progress(): void {
        $id    = (int) ( $_POST['campaign_id'] ?? 0 );
        $stats = EMA_DB::queue_stats( $id );
        $camp  = EMA_DB::get_campaign( $id );
        $track = EMA_DB::campaign_tracking_stats( $id );
        wp_send_json_success( array_merge( $stats, $track, [
            'status' => $camp['status'] ?? '',
            'total'  => $camp['total']  ?? 0,
        ] ) );
    }

    // ── Settings ─────────────────────────────────────────────────────────────

    public function handle_save_smtp(): void {
        $data = [
            'host'       => sanitize_text_field( $_POST['host']       ?? '' ),
            'port'       => (int) ( $_POST['port'] ?? 587 ),
            'username'   => sanitize_text_field( $_POST['username']   ?? '' ),
            'password'   => $_POST['password'] ?? '',
            'encryption' => sanitize_text_field( $_POST['encryption'] ?? 'tls' ),
        ];
        EMA_Mailer::save_smtp_settings( $data );
        wp_send_json_success( [ 'message' => 'SMTP settings saved.' ] );
    }

    public function handle_save_sender(): void {
        update_option( 'ema_from_name',  sanitize_text_field( $_POST['from_name']  ?? '' ) );
        update_option( 'ema_from_email', sanitize_email(      $_POST['from_email'] ?? '' ) );
        wp_send_json_success( [ 'message' => 'Sender settings saved.' ] );
    }

    // ── Subscribers ──────────────────────────────────────────────────────────

    public function handle_delete_subscriber(): void {
        global $wpdb;
        $id = (int) ( $_POST['subscriber_id'] ?? 0 );
        $wpdb->delete( EMA_DB::subscribers_table(), [ 'id' => $id ], [ '%d' ] );
        wp_send_json_success( [ 'message' => 'Subscriber deleted.' ] );
    }

    // ── Tracking log ─────────────────────────────────────────────────────────

    public function handle_get_tracking_log(): void {
        $id   = (int) ( $_POST['campaign_id'] ?? 0 );
        $rows = EMA_DB::tracking_log( $id, 500 );
        wp_send_json_success( [ 'rows' => $rows ] );
    }
}
