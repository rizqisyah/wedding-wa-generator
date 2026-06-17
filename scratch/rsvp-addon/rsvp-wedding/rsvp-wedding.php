<?php
/**
 * Plugin Name: RSVP Wedding
 * Plugin URI:  https://example.com/rsvp-wedding
 * Description: Plugin RSVP pernikahan dengan fitur ucapan, konfirmasi kehadiran, pengaturan tampilan, dan manajemen admin.
 * Version: 1.4.0
 * Author:      RSVP Wedding
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: rsvp-wedding
 * Domain Path: /languages
 */

// Keamanan: cegah akses langsung
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Konstanta plugin
define( 'RSVP_WEDDING_VERSION', '1.4.0' );
define( 'RSVP_WEDDING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RSVP_WEDDING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RSVP_WEDDING_TABLE', 'rsvp_wedding_entries' );

// Load file-file utama
require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/class-rsvp-wedding-db.php';
require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/class-rsvp-wedding-settings.php';
require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/class-rsvp-wedding-shortcode.php';
require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/class-rsvp-wedding-ajax.php';
require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/class-rsvp-wedding-elementor.php';
require_once RSVP_WEDDING_PLUGIN_DIR . 'admin/class-rsvp-wedding-admin.php';

/**
 * Kelas utama plugin
 */
final class RSVP_Wedding {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        register_activation_hook( __FILE__, array( 'RSVP_Wedding_DB', 'create_table' ) );
        register_deactivation_hook( __FILE__, array( $this, 'on_deactivation' ) );

        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
        add_action( 'init', array( $this, 'init' ) );
    }

    public function init() {
        RSVP_Wedding_DB::maybe_upgrade();
        RSVP_Wedding_Settings::get_instance();
        RSVP_Wedding_Shortcode::get_instance();
        RSVP_Wedding_Ajax::get_instance();
        RSVP_Wedding_Admin::get_instance();
        RSVP_Wedding_Elementor::get_instance();
    }

    public function load_textdomain() {
        load_plugin_textdomain(
            'rsvp-wedding',
            false,
            dirname( plugin_basename( __FILE__ ) ) . '/languages/'
        );
    }

    public function on_deactivation() {
        // Bersihkan scheduled hooks jika ada
        wp_clear_scheduled_hook( 'rsvp_wedding_cleanup' );
    }
}

// Jalankan plugin
RSVP_Wedding::get_instance();
