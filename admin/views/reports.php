<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php';
$sent   = (int) ( $queue_stats['sent']   ?? 0 );
$failed = (int) ( $queue_stats['failed'] ?? 0 );
$total  = $sent + $failed + (int) ( $queue_stats['pending'] ?? 0 );
$open_rate  = $sent > 0 ? round( ( (int) ( $track_stats['opens']  ?? 0 ) / $sent ) * 100, 1 ) : 0;
$click_rate = $sent > 0 ? round( ( (int) ( $track_stats['clicks'] ?? 0 ) / $sent ) * 100, 1 ) : 0;
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Reports & Tracking', 'ema' ) ); ?>

    <!-- Campaign selector -->
    <div class="ema-card">
        <h2><?php esc_html_e( 'Select Campaign', 'ema' ); ?></h2>
        <form method="get">
            <input type="hidden" name="page" value="ema-reports" />
            <div class="ema-inline-group">
                <select name="campaign_id" class="ema-input" id="ema-report-select">
                    <option value=""><?php esc_html_e( '— Choose a campaign —', 'ema' ); ?></option>
                    <?php foreach ( $campaigns as $c ) : ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php selected( $campaign_id, $c['id'] ); ?>>
                        <?php echo esc_html( $c['name'] ); ?> — <?php echo esc_html( ucfirst( $c['status'] ) ); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="ema-btn ema-btn-primary"><?php esc_html_e( 'View Report', 'ema' ); ?></button>
            </div>
        </form>
    </div>

    <?php if ( $campaign ) : ?>
    <!-- Stats cards -->
    <div class="ema-stats-grid ema-stats-5">
        <div class="ema-stat-card ema-stat-green">
            <div class="ema-stat-value"><?php echo number_format( $sent ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Delivered', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-red">
            <div class="ema-stat-value"><?php echo number_format( $failed ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Failed', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-orange">
            <div class="ema-stat-value"><?php echo number_format( (int) ( $track_stats['opens'] ?? 0 ) ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Unique Opens', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-purple">
            <div class="ema-stat-value"><?php echo number_format( (int) ( $track_stats['clicks'] ?? 0 ) ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Unique Clicks', 'ema' ); ?></div>
        </div>
        <div class="ema-stat-card ema-stat-blue">
            <div class="ema-stat-value"><?php echo number_format( (int) ( $queue_stats['pending'] ?? 0 ) ); ?></div>
            <div class="ema-stat-label"><?php esc_html_e( 'Pending', 'ema' ); ?></div>
        </div>
    </div>

    <!-- Rate bars -->
    <div class="ema-card">
        <h2><?php esc_html_e( 'Performance Rates', 'ema' ); ?></h2>
        <div class="ema-rate-bars">
            <div class="ema-rate-row">
                <span class="ema-rate-label"><?php esc_html_e( 'Open Rate', 'ema' ); ?></span>
                <div class="ema-rate-bar-wrap"><div class="ema-rate-bar ema-bar-orange" style="width:<?php echo esc_attr( min(100,$open_rate) ); ?>%"></div></div>
                <span class="ema-rate-pct"><?php echo esc_html( $open_rate ); ?>%</span>
            </div>
            <div class="ema-rate-row">
                <span class="ema-rate-label"><?php esc_html_e( 'Click Rate', 'ema' ); ?></span>
                <div class="ema-rate-bar-wrap"><div class="ema-rate-bar ema-bar-purple" style="width:<?php echo esc_attr( min(100,$click_rate) ); ?>%"></div></div>
                <span class="ema-rate-pct"><?php echo esc_html( $click_rate ); ?>%</span>
            </div>
            <div class="ema-rate-row">
                <span class="ema-rate-label"><?php esc_html_e( 'Delivery Rate', 'ema' ); ?></span>
                <?php $delivery = $total > 0 ? round( ($sent / $total) * 100, 1 ) : 0; ?>
                <div class="ema-rate-bar-wrap"><div class="ema-rate-bar ema-bar-blue" style="width:<?php echo esc_attr( min(100,$delivery) ); ?>%"></div></div>
                <span class="ema-rate-pct"><?php echo esc_html( $delivery ); ?>%</span>
            </div>
        </div>
    </div>

    <!-- Activity log -->
    <div class="ema-card">
        <div class="ema-card-header">
            <h2><?php esc_html_e( 'Activity Log', 'ema' ); ?></h2>
            <button class="ema-btn ema-btn-secondary" id="ema-load-log" data-id="<?php echo (int) $campaign_id; ?>">
                <?php esc_html_e( 'Load Activity', 'ema' ); ?>
            </button>
        </div>
        <div id="ema-log-wrap" style="display:none;">
            <table class="ema-table ema-table-sm">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Subscriber', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Email', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Event', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'URL / Detail', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'ema' ); ?></th>
                    </tr>
                </thead>
                <tbody id="ema-log-body"></tbody>
            </table>
        </div>
    </div>
    <?php else : ?>
    <div class="ema-card">
        <p class="ema-empty"><?php esc_html_e( 'Select a campaign above to view its report.', 'ema' ); ?></p>
    </div>
    <?php endif; ?>
</div>

<script>
(function($){
    $('#ema-load-log').on('click', function(){
        var id=$(this).data('id');
        $(this).text('Loading…').prop('disabled',true);
        $.post(EMA.ajax_url,{action:'ema_get_tracking_log',nonce:EMA.nonce,campaign_id:id},function(r){
            $('#ema-load-log').text('Refresh').prop('disabled',false);
            if(!r.success) return;
            var rows=r.data.rows, html='';
            if(!rows.length){ html='<tr><td colspan="5" class="ema-empty">No activity recorded yet.</td></tr>'; }
            else {
                $.each(rows,function(i,row){
                    var badge = row.event_type==='open'
                        ? '<span class="ema-badge ema-badge-active">Open</span>'
                        : '<span class="ema-badge ema-badge-sent">Click</span>';
                    html += '<tr><td>'+$('<span>').text(row.subscriber_name).html()+'</td>'
                         + '<td>'+$('<span>').text(row.subscriber_email).html()+'</td>'
                         + '<td>'+badge+'</td>'
                         + '<td><span style="font-size:11px;word-break:break-all;">'+$('<span>').text(row.url||'—').html()+'</span></td>'
                         + '<td>'+row.created_at+'</td></tr>';
                });
            }
            $('#ema-log-body').html(html);
            $('#ema-log-wrap').show();
        });
    });
}(jQuery));
</script>
