<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php';
$edit_template = null;
if ( isset( $_GET['edit'] ) ) {
    $edit_template = EMA_DB::get_template( (int) $_GET['edit'] );
}
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Email Templates', 'ema' ) ); ?>

    <div class="ema-two-col">

        <!-- LEFT: Template list -->
        <div class="ema-card" id="ema-template-list-card">
            <div class="ema-card-header">
                <h2><?php esc_html_e( 'Saved Templates', 'ema' ); ?></h2>
                <button class="ema-btn ema-btn-primary" id="ema-new-template-btn">
                    + <?php esc_html_e( 'New Template', 'ema' ); ?>
                </button>
            </div>

            <?php if ( empty( $templates ) ) : ?>
                <p class="ema-empty"><?php esc_html_e( 'No templates yet. Create your first one!', 'ema' ); ?></p>
            <?php else : ?>
            <div class="ema-template-list">
                <?php foreach ( $templates as $t ) : ?>
                <div class="ema-template-item" id="ema-tpl-<?php echo (int) $t['id']; ?>">
                    <div class="ema-template-info">
                        <strong><?php echo esc_html( $t['name'] ); ?></strong>
                        <span class="ema-hint"><?php echo esc_html( $t['subject'] ); ?></span>
                        <span class="ema-hint"><?php echo esc_html( date( 'M j, Y', strtotime( $t['created_at'] ) ) ); ?></span>
                    </div>
                    <div class="ema-template-actions">
                        <button class="ema-btn ema-btn-sm ema-btn-secondary ema-edit-tpl"
                                data-tpl='<?php echo esc_attr( wp_json_encode( $t ) ); ?>'>
                            <?php esc_html_e( 'Edit', 'ema' ); ?>
                        </button>
                        <button class="ema-btn ema-btn-sm ema-btn-secondary ema-preview-tpl"
                                data-id="<?php echo (int) $t['id']; ?>">
                            <?php esc_html_e( 'Preview', 'ema' ); ?>
                        </button>
                        <button class="ema-btn ema-btn-sm ema-btn-danger ema-delete-tpl"
                                data-id="<?php echo (int) $t['id']; ?>">
                            <?php esc_html_e( 'Delete', 'ema' ); ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Template editor -->
        <div class="ema-card" id="ema-template-editor-card">
            <h2 id="ema-editor-title"><?php esc_html_e( 'Create New Template', 'ema' ); ?></h2>

            <input type="hidden" id="ema-tpl-id" value="" />

            <div class="ema-form-row">
                <label for="ema-tpl-name"><?php esc_html_e( 'Template Name', 'ema' ); ?> <span class="required">*</span></label>
                <input type="text" id="ema-tpl-name" class="ema-input" placeholder="e.g. Welcome Email" />
            </div>
            <div class="ema-form-row">
                <label for="ema-tpl-subject"><?php esc_html_e( 'Subject Line', 'ema' ); ?> <span class="required">*</span></label>
                <input type="text" id="ema-tpl-subject" class="ema-input"
                       placeholder="Hello {{name}}, welcome to {{site_name}}!" />
            </div>
            <div class="ema-form-row">
                <label><?php esc_html_e( 'Email Body', 'ema' ); ?> <span class="required">*</span></label>
                <div class="ema-placeholder-chips">
                    <span class="ema-chip-label"><?php esc_html_e( 'Insert:', 'ema' ); ?></span>
                    <button type="button" class="ema-chip ema-insert-placeholder" data-tag="{{name}}">{{name}}</button>
                    <button type="button" class="ema-chip ema-insert-placeholder" data-tag="{{email}}">{{email}}</button>
                    <button type="button" class="ema-chip ema-insert-placeholder" data-tag="{{unsubscribe_url}}">{{unsubscribe_url}}</button>
                    <button type="button" class="ema-chip ema-insert-placeholder" data-tag="{{site_name}}">{{site_name}}</button>
                    <button type="button" class="ema-chip ema-insert-placeholder" data-tag="{{site_url}}">{{site_url}}</button>
                </div>
                <?php
                wp_editor( '', 'ema_tpl_body', [
                    'textarea_name' => 'ema_tpl_body',
                    'textarea_rows' => 15,
                    'media_buttons' => true,
                    'teeny'         => false,
                    'tinymce'       => true,
                    'quicktags'     => true,
                ] );
                ?>
            </div>

            <div class="ema-form-row ema-test-row">
                <label for="ema-test-email"><?php esc_html_e( 'Send Test Email To:', 'ema' ); ?></label>
                <div class="ema-inline-group">
                    <input type="email" id="ema-test-email" class="ema-input" placeholder="admin@yoursite.com"
                           value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
                    <button id="ema-send-test" class="ema-btn ema-btn-secondary">
                        <?php esc_html_e( 'Send Test', 'ema' ); ?>
                    </button>
                </div>
            </div>

            <div class="ema-form-actions">
                <button id="ema-save-template" class="ema-btn ema-btn-primary">
                    <?php esc_html_e( 'Save Template', 'ema' ); ?>
                </button>
                <button id="ema-reset-editor" class="ema-btn ema-btn-ghost">
                    <?php esc_html_e( 'Reset', 'ema' ); ?>
                </button>
            </div>
            <div id="ema-tpl-msg" class="ema-notice" style="display:none;"></div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div id="ema-preview-modal" class="ema-modal" style="display:none;">
        <div class="ema-modal-inner">
            <div class="ema-modal-header">
                <h3><?php esc_html_e( 'Email Preview', 'ema' ); ?></h3>
                <button id="ema-close-preview" class="ema-modal-close">&times;</button>
            </div>
            <iframe id="ema-preview-frame" style="width:100%;height:500px;border:1px solid #ddd;border-radius:4px;"></iframe>
        </div>
    </div>
</div>

<script>
(function($){
    // ── Helpers ──────────────────────────────────────────────────────────────
    function getBody(){ return wp.editor ? wp.editor.getContent('ema_tpl_body') : $('#ema_tpl_body').val(); }
    function setBody(v){ if(wp.editor){ wp.editor.setContent('ema_tpl_body', v); } else { $('#ema_tpl_body').val(v); } }
    function showMsg(type, msg){ var cls = type==='success' ? 'ema-notice-success' : 'ema-notice-error'; $('#ema-tpl-msg').removeClass('ema-notice-success ema-notice-error').addClass(cls).html(msg).show(); }
    function resetEditor(){ $('#ema-tpl-id').val(''); $('#ema-tpl-name,#ema-tpl-subject').val(''); setBody(''); $('#ema-editor-title').text('Create New Template'); $('#ema-tpl-msg').hide(); }

    // ── Insert placeholder ───────────────────────────────────────────────────
    $(document).on('click', '.ema-insert-placeholder', function(){
        var tag = $(this).data('tag');
        if(typeof tinymce !== 'undefined' && tinymce.get('ema_tpl_body') && !tinymce.get('ema_tpl_body').isHidden()){
            tinymce.get('ema_tpl_body').insertContent(tag);
        } else {
            var ta = document.getElementById('ema_tpl_body');
            var pos = ta.selectionStart;
            ta.value = ta.value.substring(0,pos) + tag + ta.value.substring(pos);
        }
    });

    // ── New template button ──────────────────────────────────────────────────
    $('#ema-new-template-btn').on('click', resetEditor);

    // ── Edit template ────────────────────────────────────────────────────────
    $(document).on('click', '.ema-edit-tpl', function(){
        var tpl = $(this).data('tpl');
        $('#ema-tpl-id').val(tpl.id);
        $('#ema-tpl-name').val(tpl.name);
        $('#ema-tpl-subject').val(tpl.subject);
        setBody(tpl.body);
        $('#ema-editor-title').text('Edit Template: ' + $('<span>').text(tpl.name).html());
        $('html,body').animate({ scrollTop: $('#ema-template-editor-card').offset().top - 50 });
    });

    // ── Save template ────────────────────────────────────────────────────────
    $('#ema-save-template').on('click', function(){
        var body = getBody();
        if(!$('#ema-tpl-name').val().trim() || !$('#ema-tpl-subject').val().trim() || !body.trim()){
            showMsg('error', 'Please fill in Name, Subject and Body.'); return;
        }
        $(this).text(EMA.strings.processing).prop('disabled',true);
        $.post(EMA.ajax_url, {
            action:  'ema_save_template',
            nonce:   EMA.nonce,
            id:      $('#ema-tpl-id').val(),
            name:    $('#ema-tpl-name').val(),
            subject: $('#ema-tpl-subject').val(),
            body:    body
        }, function(r){
            $('#ema-save-template').text('Save Template').prop('disabled',false);
            if(r.success){ showMsg('success','&#10003; ' + r.data.message); setTimeout(function(){ location.reload(); }, 1200); }
            else showMsg('error', r.data.message);
        });
    });

    // ── Delete template ──────────────────────────────────────────────────────
    $(document).on('click', '.ema-delete-tpl', function(){
        if(!confirm(EMA.strings.confirm_delete)) return;
        var id = $(this).data('id');
        $.post(EMA.ajax_url, { action:'ema_delete_template', nonce:EMA.nonce, id:id }, function(r){
            if(r.success) $('#ema-tpl-'+id).fadeOut(300, function(){ $(this).remove(); });
        });
    });

    // ── Preview ──────────────────────────────────────────────────────────────
    $(document).on('click', '.ema-preview-tpl', function(){
        var id = $(this).data('id');
        // Get template body from saved data attribute of the sibling edit btn
        var tpl = $(this).closest('.ema-template-item').find('.ema-edit-tpl').data('tpl');
        var html = '<h2>' + $('<span>').text(tpl.subject).html() + '</h2>' + tpl.body;
        var doc = document.getElementById('ema-preview-frame').contentDocument;
        doc.open(); doc.write(html); doc.close();
        $('#ema-preview-modal').fadeIn(200);
    });
    $('#ema-close-preview').on('click', function(){ $('#ema-preview-modal').fadeOut(200); });
    $('#ema-preview-modal').on('click', function(e){ if($(e.target).is('#ema-preview-modal')) $(this).fadeOut(200); });

    // ── Send test email ──────────────────────────────────────────────────────
    $('#ema-send-test').on('click', function(){
        var id = $('#ema-tpl-id').val();
        var email = $('#ema-test-email').val();
        if(!id){ showMsg('error', 'Please save the template first.'); return; }
        if(!email){ showMsg('error', 'Enter a test email address.'); return; }
        $(this).text(EMA.strings.sending).prop('disabled',true);
        var self = this;
        $.post(EMA.ajax_url, { action:'ema_send_test_email', nonce:EMA.nonce, template_id:id, to_email:email }, function(r){
            $(self).text('Send Test').prop('disabled',false);
            if(r.success) showMsg('success', '&#10003; ' + r.data.message);
            else showMsg('error', r.data.message);
        });
    });

    $('#ema-reset-editor').on('click', resetEditor);
}(jQuery));
</script>
