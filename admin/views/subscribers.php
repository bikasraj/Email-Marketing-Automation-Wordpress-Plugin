<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php';
$per_page   = 50;
$total_pages = max( 1, ceil( $total / $per_page ) );
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Subscribers', 'ema' ) ); ?>

    <div class="ema-card">
        <div class="ema-card-header">
            <div>
                <strong><?php echo number_format( $total ); ?></strong> <?php esc_html_e( 'total subscribers', 'ema' ); ?>
            </div>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-import' ) ); ?>" class="ema-btn ema-btn-primary">
                + <?php esc_html_e( 'Import More', 'ema' ); ?>
            </a>
        </div>

        <?php if ( empty( $rows ) ) : ?>
            <p class="ema-empty"><?php esc_html_e( 'No subscribers found. Import a CSV or Excel file to get started.', 'ema' ); ?></p>
        <?php else : ?>
        <table class="ema-table ema-table-striped" id="ema-subscribers-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?php esc_html_e( 'Name',       'ema' ); ?></th>
                    <th><?php esc_html_e( 'Email',      'ema' ); ?></th>
                    <th><?php esc_html_e( 'Status',     'ema' ); ?></th>
                    <th><?php esc_html_e( 'Import Batch','ema' ); ?></th>
                    <th><?php esc_html_e( 'Added',      'ema' ); ?></th>
                    <th><?php esc_html_e( 'Actions',    'ema' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $rows as $i => $sub ) : ?>
                <tr id="ema-sub-row-<?php echo (int) $sub['id']; ?>">
                    <td><?php echo (int) $sub['id']; ?></td>
                    <td><?php echo esc_html( $sub['name'] ); ?></td>
                    <td><?php echo esc_html( $sub['email'] ); ?></td>
                    <td>
                        <span class="ema-badge ema-badge-<?php echo esc_attr( $sub['status'] ); ?>">
                            <?php echo esc_html( ucfirst( $sub['status'] ) ); ?>
                        </span>
                    </td>
                    <td><?php echo esc_html( substr( $sub['import_batch'], 0, 10 ) ); ?></td>
                    <td><?php echo esc_html( date( 'M j, Y', strtotime( $sub['created_at'] ) ) ); ?></td>
                    <td>
                        <button class="ema-btn ema-btn-sm ema-btn-danger ema-delete-sub"
                                data-id="<?php echo (int) $sub['id']; ?>">
                            <?php esc_html_e( 'Delete', 'ema' ); ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ( $total_pages > 1 ) : ?>
        <div class="ema-pagination">
            <?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
                <?php $url = add_query_arg( 'paged', $p ); ?>
                <a href="<?php echo esc_url( $url ); ?>"
                   class="ema-page-link <?php echo $p === $page ? 'active' : ''; ?>">
                    <?php echo (int) $p; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
(function($){
    $(document).on('click', '.ema-delete-sub', function(){
        if(!confirm(EMA.strings.confirm_delete)) return;
        var btn = $(this), id = btn.data('id');
        $.post(EMA.ajax_url, { action:'ema_delete_subscriber', nonce:EMA.nonce, subscriber_id:id }, function(r){
            if(r.success) $('#ema-sub-row-'+id).fadeOut(300, function(){ $(this).remove(); });
        });
    });
}(jQuery));
</script>
