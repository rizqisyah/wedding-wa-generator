<?php
/**
 * Kelas Admin RSVP Wedding
 * Menangani halaman pengaturan dan manajemen RSVP di dashboard WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_post_rsvp_wedding_save_settings', array( $this, 'handle_save_settings' ) );
    }

    /**
     * Daftarkan menu di dashboard admin
     */
    public function register_menu() {
        add_menu_page(
            __( 'RSVP Wedding', 'rsvp-wedding' ),
            __( 'RSVP Wedding', 'rsvp-wedding' ),
            'manage_options',
            'rsvp-wedding',
            array( $this, 'render_main_page' ),
            'dashicons-heart',
            30
        );

        add_submenu_page(
            'rsvp-wedding',
            __( 'Daftar RSVP', 'rsvp-wedding' ),
            __( 'Daftar RSVP', 'rsvp-wedding' ),
            'manage_options',
            'rsvp-wedding',
            array( $this, 'render_main_page' )
        );

        add_submenu_page(
            'rsvp-wedding',
            __( 'Pengaturan Tampilan', 'rsvp-wedding' ),
            __( 'Pengaturan Tampilan', 'rsvp-wedding' ),
            'manage_options',
            'rsvp-wedding-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Enqueue aset admin
     */
    public function enqueue_admin_assets( $hook ) {
        $allowed_hooks = array(
            'toplevel_page_rsvp-wedding',
            'rsvp-wedding_page_rsvp-wedding-settings',
        );

        if ( ! in_array( $hook, $allowed_hooks, true ) ) {
            return;
        }

        // WordPress color picker
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        wp_enqueue_style(
            'rsvp-wedding-admin',
            RSVP_WEDDING_PLUGIN_URL . 'admin/css/rsvp-wedding-admin.css',
            array(),
            RSVP_WEDDING_VERSION
        );

        wp_enqueue_script(
            'rsvp-wedding-admin',
            RSVP_WEDDING_PLUGIN_URL . 'admin/js/rsvp-wedding-admin.js',
            array( 'jquery', 'wp-color-picker' ),
            RSVP_WEDDING_VERSION,
            true
        );

        wp_localize_script(
            'rsvp-wedding-admin',
            'rsvpWeddingAdmin',
            array(
                'ajax_url'   => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'rsvp_wedding_admin_nonce' ),
                'confirm_hapus'     => __( 'Hapus entri ini?', 'rsvp-wedding' ),
                'confirm_hapus_all' => __( 'HAPUS SEMUA entri RSVP? Tindakan ini tidak dapat dibatalkan!', 'rsvp-wedding' ),
            )
        );
    }

    /**
     * Handle simpan pengaturan
     */
    public function handle_save_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Akses ditolak.', 'rsvp-wedding' ) );
        }

        check_admin_referer( 'rsvp_wedding_save_settings' );

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $data = isset( $_POST['rsvp_settings'] ) ? wp_unslash( $_POST['rsvp_settings'] ) : array();

        RSVP_Wedding_Settings::save_settings( $data );

        wp_safe_redirect(
            add_query_arg(
                array( 'page' => 'rsvp-wedding-settings', 'saved' => '1' ),
                admin_url( 'admin.php' )
            )
        );
        exit;
    }

    /**
     * Render halaman utama (Daftar RSVP)
     */
    public function render_main_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Akses ditolak.', 'rsvp-wedding' ) );
        }

        $entries  = RSVP_Wedding_DB::get_entries();
        $counts   = RSVP_Wedding_DB::count_by_kehadiran();
        $total    = RSVP_Wedding_DB::count_entries();

        include RSVP_WEDDING_PLUGIN_DIR . 'admin/views/page-main.php';
    }

    /**
     * Render halaman pengaturan
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Akses ditolak.', 'rsvp-wedding' ) );
        }

        $settings = RSVP_Wedding_Settings::get_settings();
        $saved    = isset( $_GET['saved'] ) && '1' === $_GET['saved']; // phpcs:ignore

        include RSVP_WEDDING_PLUGIN_DIR . 'admin/views/page-settings.php';
    }
}
