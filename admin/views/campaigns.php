<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php';
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Email Campaigns', 'ema' ) ); ?>

    <div class="ema-two-col">

        <!-- LEFT: Campaign list -->
        <div class="ema-card">
            <div class="ema-card-header">
                <h2><?php esc_html_e( 'All Campaigns', 'ema' ); ?></h2>
                <button class="ema-btn ema-btn-primary" id="ema-show-create-form">
                    + <?php esc_html_e( 'New Campaign', 'ema' ); ?>
                </button>
            </div>

            <?php if ( empty( $campaigns ) ) : ?>
                <p class="ema-empty"><?php esc_html_e( 'No campaigns yet. Create your first campaign!', 'ema' ); ?></p>
            <?php else : ?>
            <table class="ema-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Campaign', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Template', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Sent/Total', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Created', 'ema' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'ema' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $campaigns as $c ) : ?>
                    <tr id="ema-camp-row-<?php echo (int) $c['id']; ?>">
                        <td><strong><?php echo esc_html( $c['name'] ); ?></strong></td>
                        <td><?php echo esc_html( $c['template_name'] ?? '—' ); ?></td>
                        <td>
                            <span class="ema-badge ema-badge-<?php echo esc_attr( $c['status'] ); ?>">
                                <?php echo esc_html( ucfirst( $c['status'] ) ); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo (int) $c['sent']; ?> / <?php echo (int) $c['total']; ?>
                            <?php if ( (int) $c['failed'] > 0 ) : ?>
                                <span class="ema-badge ema-badge-failed"><?php echo (int) $c['failed']; ?> failed</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $c['created_at'] ) ) ); ?></td>
                        <td class="ema-camp-actions">
                            <?php if ( $c['status'] === 'draft' ) : ?>
                                <button class="ema-btn ema-btn-sm ema-btn-primary ema-camp-start" data-id="<?php echo (int) $c['id']; ?>">
                                    &#9658; <?php esc_html_e( 'Send', 'ema' ); ?>
                                </button>
                                <button class="ema-btn ema-btn-sm ema-btn-secondary ema-camp-schedule" data-id="<?php echo (int) $c['id']; ?>">
                                    &#128337; <?php esc_html_e( 'Schedule', 'ema' ); ?>
                                </button>
                            <?php elseif ( $c['status'] === 'running' ) : ?>
                                <button class="ema-btn ema-btn-sm ema-btn-secondary ema-camp-pause" data-id="<?php echo (int) $c['id']; ?>">
                                    &#9646;&#9646; <?php esc_html_e( 'Pause', 'ema' ); ?>
                                </button>
                                <button class="ema-btn ema-btn-sm ema-btn-ghost ema-camp-progress" data-id="<?php echo (int) $c['id']; ?>">
                                    <?php esc_html_e( 'Progress', 'ema' ); ?>
                                </button>
                            <?php elseif ( $c['status'] === 'paused' ) : ?>
                                <button class="ema-btn ema-btn-sm ema-btn-primary ema-camp-resume" data-id="<?php echo (int) $c['id']; ?>">
                                    &#9658; <?php esc_html_e( 'Resume', 'ema' ); ?>
                                </button>
                            <?php elseif ( $c['status'] === 'completed' ) : ?>
                                <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'ema-reports', 'campaign_id' => (int) $c['id'] ], admin_url( 'admin.php' ) ) ); ?>"
                                   class="ema-btn ema-btn-sm ema-btn-secondary">
                                    <?php esc_html_e( 'Report', 'ema' ); ?>
                                </a>
                                <?php if ( (int) $c['failed'] > 0 ) : ?>
                                <button class="ema-btn ema-btn-sm ema-btn-ghost ema-camp-retry" data-id="<?php echo (int) $c['id']; ?>">
                                    &#8635; <?php esc_html_e( 'Retry Failed', 'ema' ); ?>
                                </button>
                                <?php endif; ?>
                            <?php elseif ( $c['status'] === 'scheduled' ) : ?>
                                <span class="ema-hint">&#128337; <?php echo esc_html( $c['scheduled_at'] ); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Create campaign form -->
        <div class="ema-card" id="ema-create-form-card">
            <h2><?php esc_html_e( 'Create New Campaign', 'ema' ); ?></h2>

            <div class="ema-form-row">
                <label for="ema-camp-name"><?php esc_html_e( 'Campaign Name', 'ema' ); ?> <span class="required">*</span></label>
                <input type="text" id="ema-camp-name" class="ema-input" placeholder="Black Friday Sale 2025" />
            </div>

            <div class="ema-form-row">
                <label for="ema-camp-tpl"><?php esc_html_e( 'Email Template', 'ema' ); ?> <span class="required">*</span></label>
                <select id="ema-camp-tpl" class="ema-input">
                    <option value=""><?php esc_html_e( '— Select a template —', 'ema' ); ?></option>
                    <?php foreach ( $templates as $t ) : ?>
                    <option value="<?php echo (int) $t['id']; ?>"><?php echo esc_html( $t['name'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ( empty( $templates ) ) : ?>
            <p class="ema-notice ema-notice-info">
                <?php esc_html_e( 'No templates found.', 'ema' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=ema-templates' ) ); ?>">
                    <?php esc_html_e( 'Create a template first.', 'ema' ); ?>
                </a>
            </p>
            <?php endif; ?>

            <button id="ema-create-campaign" class="ema-btn ema-btn-primary">
                <?php esc_html_e( 'Create Campaign', 'ema' ); ?>
            </button>

            <div id="ema-camp-msg" class="ema-notice" style="display:none;"></div>
        </div>
    </div>

    <!-- Progress Modal -->
    <div id="ema-progress-modal" class="ema-modal" style="display:none;">
        <div class="ema-modal-inner">
            <div class="ema-modal-header">
                <h3><?php esc_html_e( 'Campaign Progress', 'ema' ); ?></h3>
                <button id="ema-close-progress-modal" class="ema-modal-close">&times;</button>
            </div>
            <div id="ema-progress-modal-body">
                <div class="ema-progress-bar-wrap"><div class="ema-progress-bar" id="ema-camp-prog-bar" style="width:0%"></div></div>
                <p id="ema-camp-prog-text"></p>
                <div id="ema-camp-prog-stats" class="ema-stats-mini"></div>
            </div>
        </div>
    </div>

    <!-- Schedule Modal -->
    <div id="ema-schedule-modal" class="ema-modal" style="display:none;">
        <div class="ema-modal-inner">
            <div class="ema-modal-header">
                <h3><?php esc_html_e( 'Schedule Campaign', 'ema' ); ?></h3>
                <button class="ema-modal-close" id="ema-close-schedule-modal">&times;</button>
            </div>
            <div class="ema-form-row">
                <label><?php esc_html_e( 'Send at (your local time):', 'ema' ); ?></label>
                <input type="datetime-local" id="ema-schedule-dt" class="ema-input" />
            </div>
            <button id="ema-confirm-schedule" class="ema-btn ema-btn-primary" data-id="">
                <?php esc_html_e( 'Confirm Schedule', 'ema' ); ?>
            </button>
        </div>
    </div>
</div>

<script>
(function($){
    function showCampMsg(type, msg){ var c = type==='success'?'ema-notice-success':'ema-notice-error'; $('#ema-camp-msg').removeClass('ema-notice-success ema-notice-error').addClass(c).html(msg).show(); }

    $('#ema-show-create-form').on('click', function(){ $('html,body').animate({scrollTop:$('#ema-create-form-card').offset().top-50}); });

    $('#ema-create-campaign').on('click', function(){
        var name = $('#ema-camp-name').val().trim(), tpl = $('#ema-camp-tpl').val();
        if(!name||!tpl){ showCampMsg('error','Name and template are required.'); return; }
        $(this).text(EMA.strings.processing).prop('disabled',true);
        var self = this;
        $.post(EMA.ajax_url,{action:'ema_create_campaign',nonce:EMA.nonce,name:name,template_id:tpl},function(r){
            $(self).text('Create Campaign').prop('disabled',false);
            if(r.success){ showCampMsg('success','&#10003; '+r.data.message+' Refreshing…'); setTimeout(function(){location.reload();},1500); }
            else showCampMsg('error',r.data.message);
        });
    });

    // Start
    $(document).on('click','.ema-camp-start',function(){
        if(!confirm('This will send emails to ALL active subscribers. Continue?')) return;
        var id=$(this).data('id'); $(this).text('Starting…').prop('disabled',true);
        $.post(EMA.ajax_url,{action:'ema_start_campaign',nonce:EMA.nonce,campaign_id:id},function(r){
            if(r.success){ alert(r.data.message); location.reload(); }
            else alert(r.data.message);
        });
    });

    // Pause
    $(document).on('click','.ema-camp-pause',function(){
        var id=$(this).data('id');
        $.post(EMA.ajax_url,{action:'ema_pause_campaign',nonce:EMA.nonce,campaign_id:id},function(r){
            if(r.success) location.reload();
        });
    });

    // Resume
    $(document).on('click','.ema-camp-resume',function(){
        var id=$(this).data('id');
        $.post(EMA.ajax_url,{action:'ema_resume_campaign',nonce:EMA.nonce,campaign_id:id},function(r){
            if(r.success) location.reload();
        });
    });

    // Retry
    $(document).on('click','.ema-camp-retry',function(){
        var id=$(this).data('id');
        $.post(EMA.ajax_url,{action:'ema_retry_failed',nonce:EMA.nonce,campaign_id:id},function(r){
            if(r.success){ alert(r.data.message); location.reload(); }
        });
    });

    // Progress modal
    var progInterval;
    $(document).on('click','.ema-camp-progress',function(){
        var id=$(this).data('id');
        $('#ema-progress-modal').fadeIn(200);
        function fetchProgress(){
            $.post(EMA.ajax_url,{action:'ema_campaign_progress',nonce:EMA.nonce,campaign_id:id},function(r){
                if(!r.success) return;
                var d=r.data, total=parseInt(d.total)||0, sent=parseInt(d.sent)||0;
                var pct = total>0 ? Math.round((sent/total)*100) : 0;
                $('#ema-camp-prog-bar').css('width',pct+'%');
                $('#ema-camp-prog-text').text('Status: '+d.status+' | '+pct+'% complete');
                $('#ema-camp-prog-stats').html('<span class="ema-badge ema-badge-sent">Sent: '+d.sent+'</span> <span class="ema-badge ema-badge-failed">Failed: '+d.failed+'</span> <span class="ema-badge ema-badge-pending">Pending: '+d.pending+'</span> <span class="ema-badge ema-badge-active">Opens: '+d.opens+'</span> <span class="ema-badge ema-badge-active">Clicks: '+d.clicks+'</span>');
                if(d.status==='completed'||d.status==='paused') clearInterval(progInterval);
            });
        }
        fetchProgress();
        progInterval = setInterval(fetchProgress, 3000);
    });
    $('#ema-close-progress-modal').on('click',function(){ clearInterval(progInterval); $('#ema-progress-modal').fadeOut(200); });

    // Schedule modal
    $(document).on('click','.ema-camp-schedule',function(){
        var id=$(this).data('id');
        $('#ema-confirm-schedule').data('id',id);
        $('#ema-schedule-modal').fadeIn(200);
    });
    $('#ema-close-schedule-modal').on('click',function(){ $('#ema-schedule-modal').fadeOut(200); });
    $('#ema-confirm-schedule').on('click',function(){
        var id=$(this).data('id'), dt=$('#ema-schedule-dt').val();
        if(!dt){ alert('Please pick a date/time.'); return; }
        $.post(EMA.ajax_url,{action:'ema_schedule_campaign',nonce:EMA.nonce,campaign_id:id,scheduled_at:dt},function(r){
            if(r.success){ alert(r.data.message); location.reload(); }
            else alert(r.data.message);
        });
    });
}(jQuery));
</script>
