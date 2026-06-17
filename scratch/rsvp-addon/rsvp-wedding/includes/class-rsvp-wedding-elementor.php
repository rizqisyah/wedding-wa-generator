<?php
/**
 * Integrasi Elementor untuk RSVP Wedding.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Elementor {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
        add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
        add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'enqueue_public_assets' ) );
        add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_public_assets' ) );
    }

    public function register_category( $elements_manager ) {
        $elements_manager->add_category(
            'rsvp-wedding',
            array(
                'title' => __( 'RSVP Wedding', 'rsvp-wedding' ),
                'icon'  => 'fa fa-heart',
            )
        );
    }

    public function register_widgets( $widgets_manager ) {
        if ( ! did_action( 'elementor/loaded' ) ) {
            return;
        }

        require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/elementor/widgets/class-rsvp-wedding-elementor-form-widget.php';
        require_once RSVP_WEDDING_PLUGIN_DIR . 'includes/elementor/widgets/class-rsvp-wedding-elementor-review-widget.php';

        $widgets_manager->register( new RSVP_Wedding_Elementor_Form_Widget() );
        $widgets_manager->register( new RSVP_Wedding_Elementor_Review_Widget() );
    }

    public function enqueue_public_assets() {
        RSVP_Wedding_Shortcode::get_instance()->enqueue_assets();
    }
}
