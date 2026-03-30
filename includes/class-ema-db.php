<?php
/**
 * EMA_DB – handles all custom database table creation, queries, and cleanup.
 *
 * Tables created:
 *   {prefix}ema_subscribers   – imported contacts
 *   {prefix}ema_templates     – saved email templates
 *   {prefix}ema_campaigns     – email campaigns / send-jobs
 *   {prefix}ema_queue         – per-subscriber send queue
 *   {prefix}ema_tracking      – open / click events
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_DB {

    // ── Table name helpers ───────────────────────────────────────────────────

    public static function subscribers_table() {
        global $wpdb;
        return $wpdb->prefix . 'ema_subscribers';
    }

    public static function templates_table() {
        global $wpdb;
        return $wpdb->prefix . 'ema_templates';
    }

    public static function campaigns_table() {
        global $wpdb;
        return $wpdb->prefix . 'ema_campaigns';
    }

    public static function queue_table() {
        global $wpdb;
        return $wpdb->prefix . 'ema_queue';
    }

    public static function tracking_table() {
        global $wpdb;
        return $wpdb->prefix . 'ema_tracking';
    }

    // ── Activation: create all tables ───────────────────────────────────────

    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $sql = [];

        // Subscribers / contacts
        $sql[] = "CREATE TABLE IF NOT EXISTS " . self::subscribers_table() . " (
            id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name         VARCHAR(200)    NOT NULL DEFAULT '',
            email        VARCHAR(200)    NOT NULL,
            status       ENUM('active','unsubscribed','bounced') NOT NULL DEFAULT 'active',
            custom_data  LONGTEXT,
            import_batch VARCHAR(50)     NOT NULL DEFAULT '',
            created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY   email (email),
            KEY          status (status),
            KEY          import_batch (import_batch)
        ) $charset;";

        // Email templates
        $sql[] = "CREATE TABLE IF NOT EXISTS " . self::templates_table() . " (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name        VARCHAR(200)    NOT NULL,
            subject     VARCHAR(500)    NOT NULL,
            body        LONGTEXT        NOT NULL,
            created_by  BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset;";

        // Campaigns
        $sql[] = "CREATE TABLE IF NOT EXISTS " . self::campaigns_table() . " (
            id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name         VARCHAR(200)    NOT NULL,
            template_id  BIGINT UNSIGNED NOT NULL,
            status       ENUM('draft','scheduled','running','paused','completed','failed') NOT NULL DEFAULT 'draft',
            scheduled_at DATETIME        NULL DEFAULT NULL,
            started_at   DATETIME        NULL DEFAULT NULL,
            completed_at DATETIME        NULL DEFAULT NULL,
            total        INT UNSIGNED    NOT NULL DEFAULT 0,
            sent         INT UNSIGNED    NOT NULL DEFAULT 0,
            failed       INT UNSIGNED    NOT NULL DEFAULT 0,
            created_by   BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY          status (status),
            KEY          scheduled_at (scheduled_at)
        ) $charset;";

        // Per-subscriber queue (one row per recipient per campaign)
        $sql[] = "CREATE TABLE IF NOT EXISTS " . self::queue_table() . " (
            id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            campaign_id   BIGINT UNSIGNED NOT NULL,
            subscriber_id BIGINT UNSIGNED NOT NULL,
            status        ENUM('pending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
            attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0,
            sent_at       DATETIME         NULL DEFAULT NULL,
            error_message VARCHAR(500)     NULL DEFAULT NULL,
            PRIMARY KEY   (id),
            UNIQUE KEY    campaign_subscriber (campaign_id, subscriber_id),
            KEY           status_campaign (status, campaign_id)
        ) $charset;";

        // Open / click tracking events
        $sql[] = "CREATE TABLE IF NOT EXISTS " . self::tracking_table() . " (
            id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            campaign_id   BIGINT UNSIGNED NOT NULL,
            subscriber_id BIGINT UNSIGNED NOT NULL,
            event_type    ENUM('open','click') NOT NULL,
            url           VARCHAR(2000)   NULL DEFAULT NULL,
            ip_address    VARCHAR(45)     NULL DEFAULT NULL,
            user_agent    VARCHAR(500)    NULL DEFAULT NULL,
            created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY   (id),
            KEY           campaign_subscriber (campaign_id, subscriber_id),
            KEY           event_type (event_type),
            KEY           created_at (created_at)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        foreach ( $sql as $query ) {
            dbDelta( $query );
        }

        update_option( 'ema_db_version', EMA_VERSION );
    }

    // ── Uninstall: drop all tables ───────────────────────────────────────────

    public static function drop_tables() {
        global $wpdb;
        $tables = [
            self::tracking_table(),
            self::queue_table(),
            self::campaigns_table(),
            self::templates_table(),
            self::subscribers_table(),
        ];
        foreach ( $tables as $table ) {
            $wpdb->query( "DROP TABLE IF EXISTS `$table`" ); // phpcs:ignore
        }
        delete_option( 'ema_db_version' );
        delete_option( 'ema_smtp_settings' );
    }

    // ── Subscriber helpers ───────────────────────────────────────────────────

    /**
     * Bulk-insert subscribers (used during CSV import, chunk by chunk).
     *
     * @param array $rows  [ ['name'=>'', 'email'=>'', ...], ... ]
     * @param string $batch Import batch ID.
     * @return int  Number of rows actually inserted (duplicates skipped).
     */
    public static function bulk_insert_subscribers( array $rows, string $batch ): int {
        global $wpdb;
        if ( empty( $rows ) ) return 0;

        $table     = self::subscribers_table();
        $inserted  = 0;
        $chunks    = array_chunk( $rows, 500 ); // 500 rows per SQL statement

        foreach ( $chunks as $chunk ) {
            $placeholders = [];
            $values       = [];

            foreach ( $chunk as $row ) {
                $placeholders[] = '(%s, %s, %s)';
                $values[]       = sanitize_text_field( $row['name'] ?? '' );
                $values[]       = sanitize_email( $row['email'] );
                $values[]       = $batch;
            }

            $sql = "INSERT IGNORE INTO `$table` (name, email, import_batch) VALUES "
                 . implode( ', ', $placeholders );

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $result = $wpdb->query( $wpdb->prepare( $sql, $values ) );
            if ( $result ) {
                $inserted += $result;
            }
        }
        return $inserted;
    }

    /**
     * Get paginated subscribers.
     */
    public static function get_subscribers( int $page = 1, int $per_page = 50, string $status = '' ): array {
        global $wpdb;
        $table  = self::subscribers_table();
        $offset = ( $page - 1 ) * $per_page;
        $where  = '';

        if ( $status ) {
            $where = $wpdb->prepare( 'WHERE status = %s', $status );
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM `$table` $where ORDER BY id DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ),
            ARRAY_A
        );
    }

    public static function count_subscribers( string $status = '' ): int {
        global $wpdb;
        $table = self::subscribers_table();
        $where = $status ? $wpdb->prepare( 'WHERE status = %s', $status ) : '';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table` $where" );
    }

    /** Return all active subscriber IDs (used to build campaign queue). */
    public static function get_active_subscriber_ids(): array {
        global $wpdb;
        $table = self::subscribers_table();
        return $wpdb->get_col( "SELECT id FROM `$table` WHERE status = 'active'" ); // phpcs:ignore
    }

    public static function get_subscriber_by_id( int $id ): ?array {
        global $wpdb;
        $table = self::subscribers_table();
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table` WHERE id = %d", $id ), ARRAY_A );
        return $row ?: null;
    }

    public static function unsubscribe( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->update(
            self::subscribers_table(),
            [ 'status' => 'unsubscribed' ],
            [ 'id'     => $id ],
            [ '%s' ],
            [ '%d' ]
        );
    }

    // ── Template helpers ─────────────────────────────────────────────────────

    public static function save_template( array $data ): int {
        global $wpdb;
        $table = self::templates_table();

        $insert = [
            'name'       => sanitize_text_field( $data['name'] ),
            'subject'    => sanitize_text_field( $data['subject'] ),
            'body'       => wp_kses_post( $data['body'] ),
            'created_by' => get_current_user_id(),
        ];

        if ( ! empty( $data['id'] ) ) {
            $wpdb->update( $table, $insert, [ 'id' => (int) $data['id'] ], null, [ '%d' ] );
            return (int) $data['id'];
        }

        $wpdb->insert( $table, $insert );
        return (int) $wpdb->insert_id;
    }

    public static function get_templates(): array {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM `" . self::templates_table() . "` ORDER BY created_at DESC", ARRAY_A ); // phpcs:ignore
    }

    public static function get_template( int $id ): ?array {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `" . self::templates_table() . "` WHERE id = %d", $id ), ARRAY_A );
        return $row ?: null;
    }

    public static function delete_template( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( self::templates_table(), [ 'id' => $id ], [ '%d' ] );
    }

    // ── Campaign helpers ─────────────────────────────────────────────────────

    public static function create_campaign( array $data ): int {
        global $wpdb;
        $wpdb->insert( self::campaigns_table(), [
            'name'         => sanitize_text_field( $data['name'] ),
            'template_id'  => (int) $data['template_id'],
            'status'       => 'draft',
            'scheduled_at' => ! empty( $data['scheduled_at'] ) ? sanitize_text_field( $data['scheduled_at'] ) : null,
            'created_by'   => get_current_user_id(),
        ] );
        return (int) $wpdb->insert_id;
    }

    public static function update_campaign( int $id, array $data ): void {
        global $wpdb;
        $wpdb->update( self::campaigns_table(), $data, [ 'id' => $id ] );
    }

    public static function get_campaigns( int $limit = 50 ): array {
        global $wpdb;
        $t  = self::campaigns_table();
        $tt = self::templates_table();
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT c.*, t.name AS template_name FROM `$t` c
                 LEFT JOIN `$tt` t ON t.id = c.template_id
                 ORDER BY c.created_at DESC LIMIT %d",
                $limit
            ),
            ARRAY_A
        );
    }

    public static function get_campaign( int $id ): ?array {
        global $wpdb;
        $t  = self::campaigns_table();
        $tt = self::templates_table();
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT c.*, t.subject, t.body FROM `$t` c
                 LEFT JOIN `$tt` t ON t.id = c.template_id
                 WHERE c.id = %d",
                $id
            ),
            ARRAY_A
        );
        return $row ?: null;
    }

    // ── Queue helpers ────────────────────────────────────────────────────────

    /** Populate queue with all active subscribers for a campaign. */
    public static function populate_queue( int $campaign_id ): int {
        global $wpdb;
        $qt  = self::queue_table();
        $st  = self::subscribers_table();

        // INSERT IGNORE so re-running is safe
        $sql = "INSERT IGNORE INTO `$qt` (campaign_id, subscriber_id)
                SELECT %d, id FROM `$st` WHERE status = 'active'";
        $wpdb->query( $wpdb->prepare( $sql, $campaign_id ) ); // phpcs:ignore

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `$qt` WHERE campaign_id = %d AND status = 'pending'",
            $campaign_id
        ) );
    }

    /**
     * Fetch a batch of pending queue rows for processing.
     *
     * @param int $campaign_id
     * @param int $limit  Chunk size.
     * @return array
     */
    public static function get_pending_queue( int $campaign_id, int $limit = 200 ): array {
        global $wpdb;
        $qt = self::queue_table();
        $st = self::subscribers_table();

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT q.id AS queue_id, q.subscriber_id, q.attempts,
                        s.email, s.name
                 FROM   `$qt` q
                 JOIN   `$st` s ON s.id = q.subscriber_id
                 WHERE  q.campaign_id = %d
                   AND  q.status      = 'pending'
                   AND  s.status      = 'active'
                 LIMIT  %d",
                $campaign_id,
                $limit
            ),
            ARRAY_A
        );
    }

    public static function mark_queue_sent( int $queue_id ): void {
        global $wpdb;
        $wpdb->update(
            self::queue_table(),
            [ 'status' => 'sent', 'sent_at' => current_time( 'mysql' ) ],
            [ 'id'     => $queue_id ],
            null,
            [ '%d' ]
        );
    }

    public static function mark_queue_failed( int $queue_id, string $error, bool $retry = true ): void {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT attempts FROM `" . self::queue_table() . "` WHERE id = %d", $queue_id ), ARRAY_A );
        $attempts = (int) ( $row['attempts'] ?? 0 ) + 1;

        $wpdb->update(
            self::queue_table(),
            [
                'status'        => ( $retry && $attempts < 3 ) ? 'pending' : 'failed',
                'attempts'      => $attempts,
                'error_message' => substr( $error, 0, 500 ),
            ],
            [ 'id' => $queue_id ],
            null,
            [ '%d' ]
        );
    }

    /** Count queue rows by status for a campaign. */
    public static function queue_stats( int $campaign_id ): array {
        global $wpdb;
        $qt   = self::queue_table();
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT status, COUNT(*) AS cnt FROM `$qt` WHERE campaign_id = %d GROUP BY status",
                $campaign_id
            ),
            ARRAY_A
        );
        $stats = [ 'pending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0 ];
        foreach ( $rows as $r ) {
            $stats[ $r['status'] ] = (int) $r['cnt'];
        }
        return $stats;
    }

    // ── Tracking helpers ─────────────────────────────────────────────────────

    public static function log_event( int $campaign_id, int $subscriber_id, string $type, string $url = '' ): void {
        global $wpdb;
        $wpdb->insert( self::tracking_table(), [
            'campaign_id'   => $campaign_id,
            'subscriber_id' => $subscriber_id,
            'event_type'    => $type,
            'url'           => substr( $url, 0, 2000 ),
            'ip_address'    => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
            'user_agent'    => substr( sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 500 ),
        ] );
    }

    /** Aggregated tracking stats for a campaign. */
    public static function campaign_tracking_stats( int $campaign_id ): array {
        global $wpdb;
        $tt = self::tracking_table();

        $opens  = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT subscriber_id) FROM `$tt` WHERE campaign_id = %d AND event_type = 'open'",
            $campaign_id
        ) );
        $clicks = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT subscriber_id) FROM `$tt` WHERE campaign_id = %d AND event_type = 'click'",
            $campaign_id
        ) );
        return compact( 'opens', 'clicks' );
    }

    /** Recent tracking log rows for a campaign. */
    public static function tracking_log( int $campaign_id, int $limit = 200 ): array {
        global $wpdb;
        $tt = self::tracking_table();
        $st = self::subscribers_table();
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.*, s.name AS subscriber_name, s.email AS subscriber_email
                 FROM `$tt` t
                 JOIN `$st` s ON s.id = t.subscriber_id
                 WHERE t.campaign_id = %d
                 ORDER BY t.created_at DESC
                 LIMIT %d",
                $campaign_id,
                $limit
            ),
            ARRAY_A
        );
    }

    /** Overall dashboard summary. */
    public static function dashboard_summary(): array {
        global $wpdb;
        $ct = self::campaigns_table();
        $qt = self::queue_table();
        $tt = self::tracking_table();
        $st = self::subscribers_table();

        return [
            'total_subscribers'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$st` WHERE status = 'active'" ), // phpcs:ignore
            'total_campaigns'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$ct`" ), // phpcs:ignore
            'total_sent'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$qt` WHERE status = 'sent'" ), // phpcs:ignore
            'total_failed'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$qt` WHERE status = 'failed'" ), // phpcs:ignore
            'total_opens'         => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT campaign_id, subscriber_id) FROM `$tt` WHERE event_type = 'open'" ), // phpcs:ignore
            'total_clicks'        => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT campaign_id, subscriber_id) FROM `$tt` WHERE event_type = 'click'" ), // phpcs:ignore
        ];
    }
}
