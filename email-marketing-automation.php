<?php
/**
 * Plugin Name:       Email Marketing Automation
 * Plugin URI:        https://example.com/email-marketing-automation
 * Description:       A complete email marketing automation plugin with bulk sending, tracking, templates, and reports.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Your Name
 * License:           GPL v2 or later
 * Text Domain:       ema
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─── Plugin Constants ────────────────────────────────────────────────────────
define( 'EMA_VERSION',     '1.0.0' );
define( 'EMA_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'EMA_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'EMA_PLUGIN_FILE', __FILE__ );
define( 'EMA_CHUNK_SIZE',  200 );   // Emails per cron batch

// ─── Autoload / Include Core Files ──────────────────────────────────────────
require_once EMA_PLUGIN_DIR . 'includes/class-ema-db.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-importer.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-template.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-mailer.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-tracker.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-cron.php';
require_once EMA_PLUGIN_DIR . 'includes/class-ema-ajax.php';
require_once EMA_PLUGIN_DIR . 'admin/class-ema-admin.php';

// ─── Activation / Deactivation / Uninstall Hooks ────────────────────────────
register_activation_hook(   __FILE__, [ 'EMA_DB', 'create_tables' ] );
register_deactivation_hook( __FILE__, [ 'EMA_Cron', 'clear_scheduled_events' ] );
register_uninstall_hook(    __FILE__, [ 'EMA_DB', 'drop_tables' ] );

// ─── Boot ────────────────────────────────────────────────────────────────────
function ema_init() {
    EMA_Admin::get_instance();
    EMA_Ajax::get_instance();
    EMA_Cron::get_instance();
    EMA_Tracker::get_instance(); // registers pixel / click routes
}
add_action( 'plugins_loaded', 'ema_init' );
