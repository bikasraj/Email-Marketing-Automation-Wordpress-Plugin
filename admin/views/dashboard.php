<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Email Marketing Dashboard', 'ema' ) ); ?>

    <div class="ema-stats-grid">
        <div class="ema-stat-card ema-stat-blue">
            <div class="ema-stat-icon">&#128100;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_subscribers'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Active Subscribers', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-green">
            <div class="ema-stat-icon">&#128228;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_sent'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Emails Sent', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-orange">
            <div class="ema-stat-icon">&#128065;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_opens'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Total Opens', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-purple">
            <div class="ema-stat-icon">&#128279;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_clicks'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Link Clicks', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-teal">
            <div class="ema-stat-icon">&#128200;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_campaigns'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Campaigns', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-red">
            <div class="ema-stat-icon">&#10060;</div>
            <div class="ema-stat-value"><?php echo number_format( $summary['total_failed'] ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Failed Emails', 'ema' ); ?></div>
        </div>
    </div>

    <div class="ema-quick-actions">
        <h2><?php esc_html_e( 'Quick Actions', 'ema' ); ?></h2>
        <div class="ema-action-cards">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-import' ) ); ?>" class="ema-action-card">
                <span class="dashicons dashicons-upload"></span>
                <span><?php esc_html_e( 'Import Subscribers', 'ema' ); ?></span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-templates' ) ); ?>" class="ema-action-card">
                <span class="dashicons dashicons-email-alt2"></span>
                <span><?php esc_html_e( 'Create Template', 'ema' ); ?></span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-campaigns' ) ); ?>" class="ema-action-card">
                <span class="dashicons dashicons-megaphone"></span>
                <span><?php esc_html_e( 'New Campaign', 'ema' ); ?></span>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-reports' ) ); ?>" class="ema-action-card">
                <span class="dashicons dashicons-chart-bar"></span>
                <span><?php esc_html_e( 'View Reports', 'ema' ); ?></span>
            </a>
        </div>
    </div>

    <?php
    // Open-rate calculation.
    $open_rate  = $summary['total_sent'] > 0 ? round( ( $summary['total_opens']  / $summary['total_sent'] ) * 100, 1 ) : 0;
    $click_rate = $summary['total_sent'] > 0 ? round( ( $summary['total_clicks'] / $summary['total_sent'] ) * 100, 1 ) : 0;
    ?>
    <div class="ema-rate-bars">
        <h2><?php esc_html_e( 'Overall Performance', 'ema' ); ?></h2>
        <div class="ema-rate-row">
            <span class="ema-rate-label"><?php esc_html_e( 'Open Rate', 'ema' ); ?></span>
            <div class="ema-rate-bar-wrap"><div class="ema-rate-bar ema-bar-blue" style="width:<?php echo esc_attr( min( 100, $open_rate ) ); ?>%"></div></div>
            <span class="ema-rate-pct"><?php echo esc_html( $open_rate ); ?>%</span>
        </div>
        <div class="ema-rate-row">
            <span class="ema-rate-label"><?php esc_html_e( 'Click Rate', 'ema' ); ?></span>
            <div class="ema-rate-bar-wrap"><div class="ema-rate-bar ema-bar-green" style="width:<?php echo esc_attr( min( 100, $click_rate ) ); ?>%"></div></div>
            <span class="ema-rate-pct"><?php echo esc_html( $click_rate ); ?>%</span>
        </div>
    </div>
</div>
<?php

function ema_admin_header( string $title ): void {
    echo '<div class="ema-page-header"><h1>' . esc_html( $title ) . '</h1></div>';
}
