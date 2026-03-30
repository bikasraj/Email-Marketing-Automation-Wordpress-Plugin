<?php
/**
 * EMA_Mailer – wraps wp_mail with SMTP support and per-message error capture.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Mailer {

    private static bool $smtp_hooked = false;

    // ── SMTP configuration ───────────────────────────────────────────────────

    /**
     * Register the phpmailer_init hook to inject custom SMTP settings.
     * Called once before a sending batch begins.
     */
    public static function configure_smtp(): void {
        if ( self::$smtp_hooked ) return;
        add_action( 'phpmailer_init', [ __CLASS__, 'apply_smtp_settings' ] );
        self::$smtp_hooked = true;
    }

    /** Called by WordPress on each mail send – injects our SMTP credentials. */
    public static function apply_smtp_settings( PHPMailer\PHPMailer\PHPMailer $mailer ): void {
        $cfg = get_option( 'ema_smtp_settings', [] );
        if ( empty( $cfg['host'] ) ) return;

        $mailer->isSMTP();
        $mailer->Host       = sanitize_text_field( $cfg['host'] );
        $mailer->Port       = (int) ( $cfg['port'] ?? 587 );
        $mailer->SMTPAuth   = ! empty( $cfg['username'] );
        $mailer->Username   = sanitize_text_field( $cfg['username'] ?? '' );
        $mailer->Password   = $cfg['password'] ?? '';  // stored encrypted – see save_smtp_settings()
        $mailer->SMTPSecure = sanitize_text_field( $cfg['encryption'] ?? 'tls' );

        // Keep alive across multiple sends in the same process.
        $mailer->SMTPKeepAlive = true;
    }

    // ── Send a single email ──────────────────────────────────────────────────

    /**
     * Send one email.
     *
     * @param string $to_email   Recipient address.
     * @param string $to_name    Recipient name (used in From/To header).
     * @param string $subject    Decoded subject.
     * @param string $body       Full HTML body (already rendered + tracking injected).
     * @return true|WP_Error
     */
    public static function send( string $to_email, string $to_name, string $subject, string $body ) {
        // Always send as HTML.
        add_filter( 'wp_mail_content_type', [ __CLASS__, 'set_html_content_type' ] );

        $from_name  = get_option( 'ema_from_name',  get_bloginfo( 'name' ) );
        $from_email = get_option( 'ema_from_email', get_option( 'admin_email' ) );

        add_filter( 'wp_mail_from',      fn() => $from_email );
        add_filter( 'wp_mail_from_name', fn() => $from_name  );

        $headers = [ "To: =?UTF-8?B?" . base64_encode( $to_name ) . "?= <$to_email>" ];

        $result = wp_mail( $to_email, $subject, $body, $headers );

        // Clean up filters so they don't bleed into other mails.
        remove_filter( 'wp_mail_content_type', [ __CLASS__, 'set_html_content_type' ] );
        remove_all_filters( 'wp_mail_from' );
        remove_all_filters( 'wp_mail_from_name' );

        if ( ! $result ) {
            global $phpmailer;
            $err = isset( $phpmailer ) ? $phpmailer->ErrorInfo : 'Unknown error';
            return new WP_Error( 'ema_mail_failed', $err );
        }
        return true;
    }

    public static function set_html_content_type(): string {
        return 'text/html';
    }

    // ── Send a test email ────────────────────────────────────────────────────

    public static function send_test( string $to_email, int $template_id ): bool|WP_Error {
        self::configure_smtp();
        $tpl = EMA_DB::get_template( $template_id );
        if ( ! $tpl ) {
            return new WP_Error( 'ema_no_template', __( 'Template not found.', 'ema' ) );
        }
        $data = [
            'name'            => 'Test User',
            'email'           => $to_email,
            'unsubscribe_url' => '#',
        ];
        $subject = EMA_Template::render( $tpl['subject'], $data );
        $body    = EMA_Template::render( EMA_Template::wrap_html( $tpl['body'], $subject ), $data );
        return self::send( $to_email, 'Test User', $subject, $body );
    }

    // ── SMTP settings ────────────────────────────────────────────────────────

    public static function save_smtp_settings( array $data ): void {
        // Encrypt password before saving.
        if ( ! empty( $data['password'] ) ) {
            $data['password'] = self::encrypt( $data['password'] );
        }
        update_option( 'ema_smtp_settings', $data );
    }

    public static function get_smtp_settings(): array {
        $cfg = get_option( 'ema_smtp_settings', [] );
        // Decrypt for UI display (masked in admin).
        if ( ! empty( $cfg['password'] ) ) {
            $cfg['password'] = self::decrypt( $cfg['password'] );
        }
        return $cfg;
    }

    /** Very simple symmetric encryption using WordPress secret keys. */
    private static function encrypt( string $plain ): string {
        $key = substr( hash( 'sha256', wp_salt( 'auth' ) ), 0, 32 );
        $iv  = openssl_random_pseudo_bytes( 16 );
        $enc = openssl_encrypt( $plain, 'aes-256-cbc', $key, 0, $iv );
        return base64_encode( $iv . $enc );
    }

    private static function decrypt( string $cipher ): string {
        $key     = substr( hash( 'sha256', wp_salt( 'auth' ) ), 0, 32 );
        $decoded = base64_decode( $cipher );
        $iv      = substr( $decoded, 0, 16 );
        $data    = substr( $decoded, 16 );
        return openssl_decrypt( $data, 'aes-256-cbc', $key, 0, $iv ) ?: '';
    }
}
