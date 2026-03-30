<?php
/**
 * Uninstall hook – runs when the plugin is deleted from WordPress admin.
 *
 * Drops all custom database tables and removes all plugin options.
 * This file is executed directly by WordPress (not included), so we must
 * verify the uninstall constant ourselves.
 */

// Only run when WordPress is performing an uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Load the DB class so we can call drop_tables().
require_once plugin_dir_path( __FILE__ ) . 'includes/class-ema-db.php';

// Drop all custom tables.
EMA_DB::drop_tables();

// Remove all plugin options.
$options = [
    'ema_db_version',
    'ema_smtp_settings',
    'ema_from_name',
    'ema_from_email',
];
foreach ( $options as $option ) {
    delete_option( $option );
}

// Clear any scheduled cron events.
wp_clear_scheduled_hook( 'ema_process_queue' );

// Remove the uploads import directory.
$upload_dir = wp_upload_dir();
$ema_dir    = trailingslashit( $upload_dir['basedir'] ) . 'ema-imports/';
if ( is_dir( $ema_dir ) ) {
    // Delete all files inside, then the directory itself.
    $files = glob( $ema_dir . '*', GLOB_MARK );
    if ( $files ) {
        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                wp_delete_file( $file );
            }
        }
    }
    @rmdir( $ema_dir ); // phpcs:ignore
}
