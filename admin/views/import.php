<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php'; // ema_admin_header
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Import Subscribers', 'ema' ) ); ?>

    <div class="ema-card">
        <h2><?php esc_html_e( 'Upload CSV or Excel File', 'ema' ); ?></h2>
        <p><?php esc_html_e( 'Your file must contain at least two columns: Name and Email. First row should be the header row. Supports up to 100,000+ rows via background chunk processing.', 'ema' ); ?></p>

        <div class="ema-import-box">
            <div class="ema-drop-zone" id="ema-drop-zone">
                <span class="dashicons dashicons-upload ema-drop-icon"></span>
                <p><?php esc_html_e( 'Drag & drop your file here, or', 'ema' ); ?></p>
                <label for="ema-import-file" class="ema-btn ema-btn-secondary"><?php esc_html_e( 'Browse File', 'ema' ); ?></label>
                <input type="file" id="ema-import-file" accept=".csv,.xlsx,.xls" style="display:none;" />
                <p class="ema-hint"><?php esc_html_e( 'Accepted formats: CSV, XLSX, XLS (max 50MB)', 'ema' ); ?></p>
            </div>
            <div id="ema-import-file-info" style="display:none;" class="ema-file-info"></div>
        </div>

        <button id="ema-start-import" class="ema-btn ema-btn-primary" disabled>
            <?php esc_html_e( 'Start Import', 'ema' ); ?>
        </button>

        <!-- Progress UI (hidden initially) -->
        <div id="ema-import-progress" style="display:none;" class="ema-progress-wrap">
            <h3><?php esc_html_e( 'Import Progress', 'ema' ); ?></h3>
            <div class="ema-progress-bar-wrap">
                <div class="ema-progress-bar" id="ema-progress-bar" style="width:0%"></div>
            </div>
            <p id="ema-progress-text">0%</p>
            <p id="ema-progress-detail"></p>
        </div>

        <div id="ema-import-result" class="ema-notice" style="display:none;"></div>
    </div>

    <div class="ema-card">
        <h2><?php esc_html_e( 'File Format Guide', 'ema' ); ?></h2>
        <table class="ema-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'name', 'ema' ); ?></th>
                    <th><?php esc_html_e( 'email', 'ema' ); ?></th>
                    <th><?php esc_html_e( '(any extra columns are ignored)', 'ema' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Alice Johnson</td><td>alice@example.com</td><td></td></tr>
                <tr><td>Bob Smith</td><td>bob@example.com</td><td></td></tr>
            </tbody>
        </table>
        <p class="ema-hint"><?php esc_html_e( 'Column names are case-insensitive. Duplicate emails are automatically skipped.', 'ema' ); ?></p>
    </div>
</div>

<script>
(function($){
    var jobId = null, totalRows = 0;

    // Drag-drop
    var dropZone = document.getElementById('ema-drop-zone');
    dropZone.addEventListener('dragover',  function(e){ e.preventDefault(); dropZone.classList.add('ema-drag-over'); });
    dropZone.addEventListener('dragleave', function(){ dropZone.classList.remove('ema-drag-over'); });
    dropZone.addEventListener('drop', function(e){
        e.preventDefault();
        dropZone.classList.remove('ema-drag-over');
        var files = e.dataTransfer.files;
        if(files.length) setFile(files[0]);
    });

    $('#ema-import-file').on('change', function(){ if(this.files[0]) setFile(this.files[0]); });

    function setFile(file){
        $('#ema-import-file-info').html('<strong>'+$('<span>').text(file.name).html()+'</strong> ('+Math.round(file.size/1024)+' KB)').show();
        $('#ema-start-import').prop('disabled', false).data('file', file);
    }

    $('#ema-start-import').on('click', function(){
        var file = $(this).data('file');
        if(!file) return;
        $(this).prop('disabled', true);
        $('#ema-import-progress').show();
        uploadFile(file);
    });

    function uploadFile(file){
        var fd = new FormData();
        fd.append('action',      'ema_import_upload');
        fd.append('nonce',       EMA.nonce);
        fd.append('import_file', file);

        $.ajax({
            url: EMA.ajax_url,
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(r){
                if(r.success){
                    jobId = r.data.job_id;
                    processChunk();
                } else {
                    showResult('error', r.data.message);
                }
            },
            error: function(){ showResult('error', 'Upload failed. Please try again.'); }
        });
    }

    function processChunk(){
        $.post(EMA.ajax_url, {
            action: 'ema_import_process',
            nonce:  EMA.nonce,
            job_id: jobId
        }, function(r){
            if(!r.success){ showResult('error', r.data.message); return; }
            var d = r.data;
            totalRows = totalRows || d.total;
            var pct = totalRows > 0 ? Math.min(100, Math.round((d.offset / totalRows) * 100)) : 100;
            if(d.done) pct = 100;
            $('#ema-progress-bar').css('width', pct+'%');
            $('#ema-progress-text').text(pct+'%');
            $('#ema-progress-detail').text(d.inserted + ' new subscribers added, ' + d.offset + ' rows processed.');
            if(!d.done){
                setTimeout(processChunk, 200);
            } else {
                showResult('success', '&#10003; Import complete! ' + d.inserted + ' new subscribers added.');
            }
        });
    }

    function showResult(type, msg){
        var cls = type === 'success' ? 'ema-notice-success' : 'ema-notice-error';
        $('#ema-import-result').removeClass('ema-notice-success ema-notice-error').addClass(cls).html(msg).show();
    }
}(jQuery));
</script>
