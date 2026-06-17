<?php
/**
 * Elementor Dynamic Tag classes.
 * Loaded lazily only when Elementor fires 'elementor/dynamic_tags/register'.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Elementor_Guest_Name_Tag' ) && class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) :

class WWG_Elementor_Guest_Name_Tag extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'wwg-guest-name';
	}

	public function get_title() {
		return 'Wedding WA: Guest Name';
	}

	public function get_group() {
		return 'site';
	}

	public function get_categories() {
		// Use string 'text' directly — avoids class constant issues across Elementor versions
		return array( 'text' );
	}

	protected function register_controls() {
		// No controls needed
	}

	public function render() {
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( empty( $token ) || ! preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			echo 'Tamu Undangan';
			return;
		}
		$guest = ( new WWG_Guest() )->get_by_token( $token );
		echo $guest ? esc_html( $guest->guest_name ) : 'Tamu Undangan';
	}
}

endif;

if ( ! class_exists( 'WWG_Elementor_Couple_Name_Tag' ) && class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) :

class WWG_Elementor_Couple_Name_Tag extends \Elementor\Core\DynamicTags\Tag {

	public function get_name() {
		return 'wwg-couple-name';
	}

	public function get_title() {
		return 'Wedding WA: Couple Name';
	}

	public function get_group() {
		return 'site';
	}

	public function get_categories() {
		return array( 'text' );
	}

	protected function register_controls() {
		// No controls needed
	}

	public function render() {
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$guest = ( new WWG_Guest() )->get_by_token( $token );
			if ( $guest ) {
				$inv = ( new WWG_Invitation() )->get_by_id( $guest->invitation_id );
				if ( $inv ) { echo esc_html( $inv->couple_name ); return; }
			}
		}
		global $post;
		if ( is_a( $post, 'WP_Post' ) && ! empty( $post->post_name ) ) {
			$inv = ( new WWG_Invitation() )->get_by_slug( $post->post_name );
			if ( $inv ) { echo esc_html( $inv->couple_name ); return; }
		}
		echo 'Pengantin';
	}
}

endif;
