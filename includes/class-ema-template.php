<?php
/**
 * EMA_Template – manages email templates and placeholder rendering.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Template {

    /**
     * Render a template body / subject by replacing {{placeholders}}.
     *
     * Built-in placeholders:
     *   {{name}}          – subscriber name
     *   {{email}}         – subscriber email
     *   {{unsubscribe_url}} – one-click unsubscribe URL
     *   {{site_name}}     – WordPress blog name
     *   {{site_url}}      – WordPress site URL
     *
     * @param string $content  Raw template content.
     * @param array  $data     Associative array of replacement values.
     * @return string
     */
    public static function render( string $content, array $data ): string {
        $defaults = [
            'site_name' => get_bloginfo( 'name' ),
            'site_url'  => home_url(),
        ];
        $data = array_merge( $defaults, $data );

        // Replace {{key}} with escaped values.
        foreach ( $data as $key => $value ) {
            $content = str_replace( '{{' . $key . '}}', esc_html( $value ), $content );
        }

        // Remove any leftover unreplaced placeholders.
        $content = preg_replace( '/\{\{[a-z0-9_]+\}\}/i', '', $content );

        return $content;
    }

    /**
     * Inject tracking pixel and wrap all links with the click-tracker.
     *
     * @param string $body         Rendered HTML body.
     * @param int    $campaign_id
     * @param int    $subscriber_id
     * @return string
     */
    public static function inject_tracking( string $body, int $campaign_id, int $subscriber_id ): string {
        // 1. Wrap href links.
        $body = preg_replace_callback(
            '/href=["\'](?!mailto:|#)([^"\']+)["\']/i',
            function ( $m ) use ( $campaign_id, $subscriber_id ) {
                $tracked = add_query_arg( [
                    'ema_action'       => 'click',
                    'ema_campaign'     => $campaign_id,
                    'ema_subscriber'   => $subscriber_id,
                    'ema_url'          => rawurlencode( $m[1] ),
                    'ema_sig'          => self::sign( $campaign_id, $subscriber_id ),
                ], home_url( '/' ) );
                return 'href="' . esc_url( $tracked ) . '"';
            },
            $body
        );

        // 2. Append 1×1 tracking pixel before </body>.
        $pixel_url = add_query_arg( [
            'ema_action'     => 'open',
            'ema_campaign'   => $campaign_id,
            'ema_subscriber' => $subscriber_id,
            'ema_sig'        => self::sign( $campaign_id, $subscriber_id ),
        ], home_url( '/' ) );

        $pixel = '<img src="' . esc_url( $pixel_url ) . '" width="1" height="1" alt="" style="display:none;" />';
        $body  = str_ireplace( '</body>', $pixel . '</body>', $body );
        if ( stripos( $body, '</body>' ) === false ) {
            $body .= $pixel;
        }

        return $body;
    }

    /** Generate a simple HMAC signature to prevent spoofed tracking requests. */
    public static function sign( int $campaign_id, int $subscriber_id ): string {
        $secret = wp_salt( 'nonce' );
        return substr( hash_hmac( 'sha256', "$campaign_id:$subscriber_id", $secret ), 0, 16 );
    }

    /** Verify a tracking signature. */
    public static function verify_sig( int $campaign_id, int $subscriber_id, string $sig ): bool {
        return hash_equals( self::sign( $campaign_id, $subscriber_id ), $sig );
    }

    /**
     * Build the full HTML email (header + body + footer wrapper).
     */
    public static function wrap_html( string $rendered_body, string $subject ): string {
        $site_name = esc_html( get_bloginfo( 'name' ) );
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>{$subject}</title>
<style>
  body { margin:0; padding:0; background:#f4f4f4; font-family:Arial,sans-serif; }
  .wrapper { max-width:600px; margin:30px auto; background:#fff; border-radius:8px; overflow:hidden; }
  .header  { background:#0073aa; padding:20px 30px; color:#fff; font-size:20px; }
  .content { padding:30px; color:#333; line-height:1.6; }
  .footer  { background:#f4f4f4; padding:15px 30px; font-size:12px; color:#888; text-align:center; }
  a { color:#0073aa; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">{$site_name}</div>
  <div class="content">{$rendered_body}</div>
  <div class="footer">
    &copy; {$site_name} &nbsp;|&nbsp; <a href="{{unsubscribe_url}}">Unsubscribe</a>
  </div>
</div>
</body>
</html>
HTML;
    }
}
