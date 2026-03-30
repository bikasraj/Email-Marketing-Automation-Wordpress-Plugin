<?php
/**
 * EMA_Admin – registers the admin menu, enqueues assets, and renders all views.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Admin {

    private static ?EMA_Admin $instance = null;

    public static function get_instance(): self {
        if ( ! self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',             [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts',  [ $this, 'enqueue_assets' ] );
    }

    // ── Menu ─────────────────────────────────────────────────────────────────

    public function register_menu(): void {
        add_menu_page(
            __( 'Email Marketing', 'ema' ),
            __( 'Email Marketing', 'ema' ),
            'manage_options',
            'ema-dashboard',
            [ $this, 'render_dashboard' ],
            'dashicons-email-alt',
            25
        );
        add_submenu_page( 'ema-dashboard', __( 'Dashboard',        'ema' ), __( 'Dashboard',        'ema' ), 'manage_options', 'ema-dashboard',  [ $this, 'render_dashboard'  ] );
        add_submenu_page( 'ema-dashboard', __( 'Import Users',     'ema' ), __( 'Import Users',     'ema' ), 'manage_options', 'ema-import',     [ $this, 'render_import'     ] );
        add_submenu_page( 'ema-dashboard', __( 'Subscribers',      'ema' ), __( 'Subscribers',      'ema' ), 'manage_options', 'ema-subscribers',[ $this, 'render_subscribers'] );
        add_submenu_page( 'ema-dashboard', __( 'Email Templates',  'ema' ), __( 'Email Templates',  'ema' ), 'manage_options', 'ema-templates',  [ $this, 'render_templates'  ] );
        add_submenu_page( 'ema-dashboard', __( 'Campaigns',        'ema' ), __( 'Campaigns',        'ema' ), 'manage_options', 'ema-campaigns',  [ $this, 'render_campaigns'  ] );
        add_submenu_page( 'ema-dashboard', __( 'Reports',          'ema' ), __( 'Reports',          'ema' ), 'manage_options', 'ema-reports',    [ $this, 'render_reports'    ] );
        add_submenu_page( 'ema-dashboard', __( 'Settings',         'ema' ), __( 'Settings',         'ema' ), 'manage_options', 'ema-settings',   [ $this, 'render_settings'   ] );
    }

    // ── Assets ───────────────────────────────────────────────────────────────

    public function enqueue_assets( string $hook ): void {
        if ( strpos( $hook, 'ema-' ) === false && strpos( $hook, 'email-marketing' ) === false ) return;

        wp_enqueue_style(  'ema-admin',  EMA_PLUGIN_URL . 'admin/css/admin.css',  [],           EMA_VERSION );
        wp_enqueue_script( 'ema-admin',  EMA_PLUGIN_URL . 'admin/js/admin.js',    [ 'jquery' ], EMA_VERSION, true );

        // Wp editor for template builder.
        wp_enqueue_editor();

        wp_localize_script( 'ema-admin', 'EMA', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ema_nonce' ),
            'strings'  => [
                'confirm_delete'   => __( 'Are you sure?', 'ema' ),
                'sending'          => __( 'Sending…', 'ema' ),
                'saved'            => __( 'Saved!', 'ema' ),
                'processing'       => __( 'Processing…', 'ema' ),
            ],
        ] );
    }

    // ── Page renderers ────────────────────────────────────────────────────────

    private function load_view( string $view, array $data = [] ): void {
        extract( $data, EXTR_SKIP ); // phpcs:ignore
        include EMA_PLUGIN_DIR . 'admin/views/' . $view . '.php';
    }

    public function render_dashboard():    void { $this->load_view( 'dashboard',    [ 'summary' => EMA_DB::dashboard_summary() ] ); }
    public function render_import():       void { $this->load_view( 'import'       ); }
    public function render_subscribers():  void {
        $page  = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
        $total = EMA_DB::count_subscribers();
        $rows  = EMA_DB::get_subscribers( $page, 50 );
        $this->load_view( 'subscribers', compact( 'rows', 'page', 'total' ) );
    }
    public function render_templates():   void { $this->load_view( 'templates',   [ 'templates' => EMA_DB::get_templates() ] ); }
    public function render_campaigns():   void { $this->load_view( 'campaigns',   [ 'campaigns' => EMA_DB::get_campaigns(), 'templates' => EMA_DB::get_templates() ] ); }
    public function render_reports():     void {
        $campaign_id = (int) ( $_GET['campaign_id'] ?? 0 );
        $campaigns   = EMA_DB::get_campaigns();
        $campaign    = $campaign_id ? EMA_DB::get_campaign( $campaign_id ) : null;
        $queue_stats = $campaign_id ? EMA_DB::queue_stats( $campaign_id ) : null;
        $track_stats = $campaign_id ? EMA_DB::campaign_tracking_stats( $campaign_id ) : null;
        $this->load_view( 'reports', compact( 'campaigns', 'campaign', 'queue_stats', 'track_stats', 'campaign_id' ) );
    }
    public function render_settings():    void {
        $smtp   = EMA_Mailer::get_smtp_settings();
        $sender = [ 'from_name' => get_option( 'ema_from_name', get_bloginfo( 'name' ) ), 'from_email' => get_option( 'ema_from_email', get_option( 'admin_email' ) ) ];
        $this->load_view( 'settings', compact( 'smtp', 'sender' ) );
    }
}
