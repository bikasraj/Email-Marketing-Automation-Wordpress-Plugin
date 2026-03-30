<?php if ( ! defined( 'ABSPATH' ) ) exit;
require_once dirname(__FILE__) . '/dashboard.php';
?>
<div class="ema-wrap">
    <?php ema_admin_header( __( 'Settings', 'ema' ) ); ?>

    <!-- Sender Settings -->
    <div class="ema-card">
        <h2><?php esc_html_e( 'Sender Identity', 'ema' ); ?></h2>
        <div class="ema-form-row">
            <label for="ema-from-name"><?php esc_html_e( 'From Name', 'ema' ); ?></label>
            <input type="text" id="ema-from-name" class="ema-input"
                   value="<?php echo esc_attr( $sender['from_name'] ); ?>" />
        </div>
        <div class="ema-form-row">
            <label for="ema-from-email"><?php esc_html_e( 'From Email', 'ema' ); ?></label>
            <input type="email" id="ema-from-email" class="ema-input"
                   value="<?php echo esc_attr( $sender['from_email'] ); ?>" />
        </div>
        <button class="ema-btn ema-btn-primary" id="ema-save-sender">
            <?php esc_html_e( 'Save Sender Settings', 'ema' ); ?>
        </button>
        <div id="ema-sender-msg" class="ema-notice" style="display:none;"></div>
    </div>

    <!-- SMTP Settings -->
    <div class="ema-card">
        <h2><?php esc_html_e( 'SMTP Configuration', 'ema' ); ?></h2>
        <p class="ema-hint"><?php esc_html_e( 'Leave blank to use WordPress\'s default wp_mail(). Configure SMTP for reliable bulk delivery.', 'ema' ); ?></p>

        <div class="ema-form-grid">
            <div class="ema-form-row">
                <label for="ema-smtp-host"><?php esc_html_e( 'SMTP Host', 'ema' ); ?></label>
                <input type="text" id="ema-smtp-host" class="ema-input"
                       value="<?php echo esc_attr( $smtp['host'] ?? '' ); ?>"
                       placeholder="smtp.gmail.com" />
            </div>
            <div class="ema-form-row">
                <label for="ema-smtp-port"><?php esc_html_e( 'SMTP Port', 'ema' ); ?></label>
                <input type="number" id="ema-smtp-port" class="ema-input"
                       value="<?php echo esc_attr( $smtp['port'] ?? 587 ); ?>"
                       placeholder="587" />
            </div>
            <div class="ema-form-row">
                <label for="ema-smtp-user"><?php esc_html_e( 'Username', 'ema' ); ?></label>
                <input type="text" id="ema-smtp-user" class="ema-input"
                       value="<?php echo esc_attr( $smtp['username'] ?? '' ); ?>"
                       placeholder="you@gmail.com" />
            </div>
            <div class="ema-form-row">
                <label for="ema-smtp-pass"><?php esc_html_e( 'Password / App Password', 'ema' ); ?></label>
                <input type="password" id="ema-smtp-pass" class="ema-input"
                       value="<?php echo esc_attr( $smtp['password'] ?? '' ); ?>"
                       placeholder="••••••••" />
            </div>
            <div class="ema-form-row">
                <label for="ema-smtp-enc"><?php esc_html_e( 'Encryption', 'ema' ); ?></label>
                <select id="ema-smtp-enc" class="ema-input">
                    <?php foreach ( [ 'tls' => 'TLS (recommended)', 'ssl' => 'SSL', '' => 'None' ] as $val => $label ) : ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $smtp['encryption'] ?? 'tls', $val ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button class="ema-btn ema-btn-primary" id="ema-save-smtp">
            <?php esc_html_e( 'Save SMTP Settings', 'ema' ); ?>
        </button>
        <div id="ema-smtp-msg" class="ema-notice" style="display:none;"></div>
    </div>

    <!-- Quick Ref -->
    <div class="ema-card">
        <h2><?php esc_html_e( 'Common SMTP Providers', 'ema' ); ?></h2>
        <table class="ema-table">
            <thead><tr><th><?php esc_html_e('Provider','ema'); ?></th><th><?php esc_html_e('Host','ema'); ?></th><th><?php esc_html_e('Port','ema'); ?></th><th><?php esc_html_e('Encryption','ema'); ?></th></tr></thead>
            <tbody>
                <tr><td>Gmail</td><td>smtp.gmail.com</td><td>587</td><td>TLS</td></tr>
                <tr><td>Outlook / Hotmail</td><td>smtp-mail.outlook.com</td><td>587</td><td>TLS</td></tr>
                <tr><td>Yahoo</td><td>smtp.mail.yahoo.com</td><td>465</td><td>SSL</td></tr>
                <tr><td>SendGrid</td><td>smtp.sendgrid.net</td><td>587</td><td>TLS</td></tr>
                <tr><td>Mailgun</td><td>smtp.mailgun.org</td><td>587</td><td>TLS</td></tr>
                <tr><td>Amazon SES</td><td>email-smtp.us-east-1.amazonaws.com</td><td>587</td><td>TLS</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function($){
    function showMsg(id, type, msg){ var c = type==='success'?'ema-notice-success':'ema-notice-error'; $(id).removeClass('ema-notice-success ema-notice-error').addClass(c).html(msg).show(); }

    $('#ema-save-sender').on('click', function(){
        $.post(EMA.ajax_url,{
            action:     'ema_save_sender',
            nonce:      EMA.nonce,
            from_name:  $('#ema-from-name').val(),
            from_email: $('#ema-from-email').val()
        },function(r){ if(r.success) showMsg('#ema-sender-msg','success','&#10003; '+r.data.message); else showMsg('#ema-sender-msg','error',r.data.message); });
    });

    $('#ema-save-smtp').on('click', function(){
        $.post(EMA.ajax_url,{
            action:     'ema_save_smtp',
            nonce:      EMA.nonce,
            host:       $('#ema-smtp-host').val(),
            port:       $('#ema-smtp-port').val(),
            username:   $('#ema-smtp-user').val(),
            password:   $('#ema-smtp-pass').val(),
            encryption: $('#ema-smtp-enc').val()
        },function(r){ if(r.success) showMsg('#ema-smtp-msg','success','&#10003; '+r.data.message); else showMsg('#ema-smtp-msg','error',r.data.message); });
    });
}(jQuery));
</script>
