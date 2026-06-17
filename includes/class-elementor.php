<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Elementor' ) ) :

class WWG_Elementor {

	public function __construct() {
		add_shortcode( 'wwg_guest_name',  array( $this, 'shortcode_guest_name' ) );
		add_shortcode( 'wwg_couple_name', array( $this, 'shortcode_couple_name' ) );

		// Only hook into Elementor if it's active
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			add_action( 'elementor/dynamic_tags/register', array( $this, 'register_dynamic_tags' ) );
		}

		// Only hook into Elementor Pro if it's active
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			add_action( 'elementor_pro/forms/actions/register', array( $this, 'register_form_actions' ) );
		}
	}

	public function shortcode_guest_name( $atts ) {
		$atts  = shortcode_atts( array( 'default' => 'Tamu Undangan' ), $atts, 'wwg_guest_name' );
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( empty( $token ) || ! preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			return esc_html( $atts['default'] );
		}
		$guest = ( new WWG_Guest() )->get_by_token( $token );
		return $guest ? esc_html( $guest->guest_name ) : esc_html( $atts['default'] );
	}

	public function shortcode_couple_name( $atts ) {
		$atts = shortcode_atts( array( 'default' => 'Pengantin', 'slug' => '' ), $atts, 'wwg_couple_name' );
		if ( ! empty( $atts['slug'] ) ) {
			$inv = ( new WWG_Invitation() )->get_by_slug( sanitize_title( $atts['slug'] ) );
			if ( $inv ) { return esc_html( $inv->couple_name ); }
		}
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$guest = ( new WWG_Guest() )->get_by_token( $token );
			if ( $guest ) {
				$inv = ( new WWG_Invitation() )->get_by_id( $guest->invitation_id );
				if ( $inv ) { return esc_html( $inv->couple_name ); }
			}
		}
		return esc_html( $atts['default'] );
	}

	public function register_dynamic_tags( $dynamic_tags_manager ) {
		// Double-check base class exists before including
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
			return;
		}
		$file = WWG_PLUGIN_DIR . 'includes/elementor-tags.php';
		if ( file_exists( $file ) ) {
			require_once $file;
		}
		if ( class_exists( 'WWG_Elementor_Guest_Name_Tag' ) ) {
			$dynamic_tags_manager->register( new WWG_Elementor_Guest_Name_Tag() );
		}
		if ( class_exists( 'WWG_Elementor_Couple_Name_Tag' ) ) {
			$dynamic_tags_manager->register( new WWG_Elementor_Couple_Name_Tag() );
		}
	}

	public function register_form_actions( $form_actions_registrar ) {
		// Double-check base class exists before including
		if ( ! class_exists( '\ElementorPro\Modules\Forms\Classes\Action_Base' ) ) {
			return;
		}
		$file = WWG_PLUGIN_DIR . 'includes/elementor-form-action.php';
		if ( file_exists( $file ) ) {
			require_once $file;
		}
		if ( class_exists( 'WWG_Elementor_Form_Action' ) ) {
			$form_actions_registrar->register( new WWG_Elementor_Form_Action() );
		}
	}
}

endif;
