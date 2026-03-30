<?php
/**
 * EMA_Tracker – registers a front-end request handler for open/click tracking.
 *
 * How it works:
 *   - Emails contain a 1×1 pixel: /?ema_action=open&...
 *   - Links are wrapped:           /?ema_action=click&ema_url=<encoded>&...
 *   - This class hooks into 'init' and responds to those query params.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Tracker {

    private static ?EMA_Tracker $instance = null;

    public static function get_instance(): self {
        if ( ! self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', [ $this, 'handle_tracking_request' ] );
    }

    public function handle_tracking_request(): void {
        $action = sanitize_text_field( $_GET['ema_action'] ?? '' );
        if ( ! in_array( $action, [ 'open', 'click', 'unsubscribe' ], true ) ) return;

        $campaign_id   = (int) ( $_GET['ema_campaign']   ?? 0 );
        $subscriber_id = (int) ( $_GET['ema_subscriber'] ?? 0 );
        $sig           = sanitize_text_field( $_GET['ema_sig'] ?? '' );

        // Verify HMAC signature to prevent spoofed tracking.
        if ( ! EMA_Template::verify_sig( $campaign_id, $subscriber_id, $sig ) ) {
            wp_die( 'Invalid request.', 403 );
        }

        if ( $action === 'open' ) {
            EMA_DB::log_event( $campaign_id, $subscriber_id, 'open' );
            // Serve a transparent 1×1 GIF and exit.
            header( 'Content-Type: image/gif' );
            header( 'Cache-Control: no-store, no-cache, must-revalidate' );
            header( 'Pragma: no-cache' );
            // Minimal valid GIF binary.
            echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' );
            exit;
        }

        if ( $action === 'click' ) {
            $url = rawurldecode( sanitize_text_field( $_GET['ema_url'] ?? '' ) );
            EMA_DB::log_event( $campaign_id, $subscriber_id, 'click', $url );
            wp_redirect( esc_url_raw( $url ) );
            exit;
        }

        if ( $action === 'unsubscribe' ) {
            EMA_DB::unsubscribe( $subscriber_id );
            wp_die(
                '<h2>' . esc_html__( 'You have been unsubscribed.', 'ema' ) . '</h2>
                 <p>' . esc_html__( 'You will no longer receive emails from us.', 'ema' ) . '</p>',
                esc_html__( 'Unsubscribed', 'ema' )
            );
        }
    }

    /**
     * Build an unsubscribe URL for a specific subscriber.
     */
    public static function unsubscribe_url( int $campaign_id, int $subscriber_id ): string {
        return add_query_arg( [
            'ema_action'     => 'unsubscribe',
            'ema_campaign'   => $campaign_id,
            'ema_subscriber' => $subscriber_id,
            'ema_sig'        => EMA_Template::sign( $campaign_id, $subscriber_id ),
        ], home_url( '/' ) );
    }
}
