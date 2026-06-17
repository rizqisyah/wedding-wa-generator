<?php
/**
 * Elementor Pro Form Action class.
 * Loaded lazily only when Elementor Pro fires 'elementor_pro/forms/actions/register'.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Elementor_Form_Action' ) && class_exists( '\ElementorPro\Modules\Forms\Classes\Action_Base' ) ) :

class WWG_Elementor_Form_Action extends \ElementorPro\Modules\Forms\Classes\Action_Base {

	public function get_name() {
		return 'wwg_rsvp';
	}

	public function get_label() {
		return 'Wedding WA RSVP';
	}

	public function run( $record, $ajax_handler ) {
		$settings = $record->get( 'form_settings' );
		$fields   = $record->get( 'fields' );

		$invitation_id = isset( $settings['wwg_invitation_id'] ) ? absint( $settings['wwg_invitation_id'] ) : 0;
		if ( ! $invitation_id ) {
			return;
		}

		$name_field_id = isset( $settings['wwg_name_field'] ) ? sanitize_text_field( $settings['wwg_name_field'] ) : 'name';

		$guest_name = '';
		if ( isset( $fields[ $name_field_id ] ) ) {
			$guest_name = sanitize_text_field( $fields[ $name_field_id ]['value'] );
		} else {
			foreach ( $fields as $id => $field ) {
				$id_lower    = strtolower( $id );
				$title_lower = isset( $field['title'] ) ? strtolower( $field['title'] ) : '';
				if ( 
					false !== strpos( $id_lower, 'name' ) || 
					false !== strpos( $id_lower, 'nama' ) ||
					( ! empty( $title_lower ) && (
						false !== strpos( $title_lower, 'name' ) || 
						false !== strpos( $title_lower, 'nama' )
					) )
				) {
					$guest_name = sanitize_text_field( $field['value'] );
					break;
				}
			}
		}

		if ( empty( $guest_name ) ) {
			return;
		}

		// Auto-detect attendance and message values from submitted fields
		$attendance = '';
		$message    = '';
		foreach ( $fields as $id => $field ) {
			$id_lower    = strtolower( $id );
			$title_lower = isset( $field['title'] ) ? strtolower( $field['title'] ) : '';
			$val         = sanitize_text_field( $field['value'] );

			if ( empty( $attendance ) && ( 
				false !== strpos( $id_lower, 'kehadiran' ) || 
				false !== strpos( $id_lower, 'rsvp' ) || 
				false !== strpos( $id_lower, 'attendance' ) || 
				false !== strpos( $id_lower, 'konfirmasi' ) || 
				false !== strpos( $id_lower, 'status' ) ||
				false !== strpos( $id_lower, 'hadir' ) ||
				( ! empty( $title_lower ) && (
					false !== strpos( $title_lower, 'kehadiran' ) || 
					false !== strpos( $title_lower, 'rsvp' ) || 
					false !== strpos( $title_lower, 'attendance' ) || 
					false !== strpos( $title_lower, 'konfirmasi' ) || 
					false !== strpos( $title_lower, 'status' ) ||
					false !== strpos( $title_lower, 'hadir' )
				) )
			) ) {
				$attendance = $val;
			}

			if ( empty( $message ) && ( 
				false !== strpos( $id_lower, 'ucapan' ) || 
				false !== strpos( $id_lower, 'pesan' ) || 
				false !== strpos( $id_lower, 'message' ) || 
				false !== strpos( $id_lower, 'wish' ) || 
				false !== strpos( $id_lower, 'wishes' ) || 
				false !== strpos( $id_lower, 'catatan' ) ||
				false !== strpos( $id_lower, 'doa' ) ||
				false !== strpos( $id_lower, 'restu' ) ||
				( ! empty( $title_lower ) && (
					false !== strpos( $title_lower, 'ucapan' ) || 
					false !== strpos( $title_lower, 'pesan' ) || 
					false !== strpos( $title_lower, 'message' ) || 
					false !== strpos( $title_lower, 'wish' ) || 
					false !== strpos( $title_lower, 'wishes' ) || 
					false !== strpos( $title_lower, 'catatan' ) ||
					false !== strpos( $title_lower, 'doa' ) ||
					false !== strpos( $title_lower, 'restu' )
				) )
			) ) {
				$message = sanitize_textarea_field( $field['value'] );
			}
		}

		// Try to extract unique visitor token from the HTTP Referer query string
		$token = '';
		$referrer = wp_get_referer();
		if ( $referrer ) {
			$parts = wp_parse_url( $referrer );
			if ( isset( $parts['query'] ) ) {
				parse_str( $parts['query'], $query );
				if ( isset( $query['to'] ) ) {
					$token = sanitize_text_field( $query['to'] );
				}
			}
		}

		$guest_model = new WWG_Guest();
		$guest_id    = 0;

		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$guest = $guest_model->get_by_token( $token );
			if ( $guest && (int) $guest->invitation_id === (int) $invitation_id ) {
				$guest_id = $guest->id;
			}
		}

		if ( $guest_id > 0 ) {
			// Check if guest already has attendance or message in DB
			$existing_att = ( $guest && isset( $guest->attendance ) ) ? trim( $guest->attendance ) : '';
			$existing_msg = ( $guest && isset( $guest->message ) ) ? trim( $guest->message ) : '';
			if ( ( ! empty( $existing_att ) || ! empty( $existing_msg ) ) && ( ! empty( $attendance ) || ! empty( $message ) ) ) {
				$ajax_handler->add_error_message( 'Anda sudah mengirimkan konfirmasi kehadiran / ucapan sebelumnya.' );
				return;
			}

			global $wpdb;
			$tbl_guests = WWG_Database::table( 'guests' );
			$result = $wpdb->update(
				$tbl_guests,
				array(
					'guest_name' => $guest_name,
					'attendance' => sanitize_text_field( $attendance ),
					'message'    => sanitize_textarea_field( $message ),
				),
				array( 'id' => intval( $guest_id ) ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);
			
			// Log database operation details for diagnostics
			$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
			@file_put_contents( $log_file, "Elementor POST: Guest found (ID: " . $guest_id . "). Update result: " . var_export($result, true) . ". DB Error: " . $wpdb->last_error . "\n", FILE_APPEND );

			$inserted_id = $guest_id;
		} else {
			$inserted_id = $guest_model->add( $invitation_id, $guest_name, $attendance, $message );
			if ( $inserted_id === -1 ) {
				$ajax_handler->add_error_message( 'Anda sudah mengirimkan konfirmasi kehadiran / ucapan sebelumnya.' );
				return;
			}
			
			// Log database operation details for diagnostics
			$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
			@file_put_contents( $log_file, "Elementor POST: Guest created (ID: " . $inserted_id . ")\n", FILE_APPEND );
		}

		if ( $inserted_id ) {
			global $wpdb;
			$tbl   = WWG_Database::table( 'guests' );
			$token = $wpdb->get_var( $wpdb->prepare( "SELECT token FROM {$tbl} WHERE id = %d", $inserted_id ) );
			$inv   = ( new WWG_Invitation() )->get_by_id( $invitation_id );

			if ( $token && $inv ) {
				$link = rtrim( $inv->base_url, '/' ) . '/?to=' . $token;
				$ajax_handler->add_response_data( 'wwg_token', $token );
				$ajax_handler->add_response_data( 'wwg_guest_name', $guest_name );
				$ajax_handler->add_response_data( 'wwg_invitation_link', $link );
			}
		}
	}

	public function register_settings_section( $widget ) {
		$widget->start_controls_section(
			'section_wwg_rsvp',
			array(
				'label'     => 'Wedding WA RSVP Settings',
				'condition' => array( 'submit_actions' => $this->get_name() ),
			)
		);

		$invitation_model = new WWG_Invitation();
		$invitations      = $invitation_model->get_all();
		$options          = array();
		foreach ( $invitations as $inv ) {
			$options[ $inv->id ] = $inv->couple_name;
		}

		// Use string 'select' directly — avoids Controls_Manager::SELECT constant issues
		$widget->add_control( 'wwg_invitation_id', array(
			'label'   => 'Pilih Undangan',
			'type'    => 'select',
			'options' => $options,
			'default' => ! empty( $options ) ? key( $options ) : '',
		) );

		// Use string 'text' directly — avoids Controls_Manager::TEXT constant issues
		$widget->add_control( 'wwg_name_field', array(
			'label'       => 'ID Field Nama Tamu',
			'type'        => 'text',
			'default'     => 'name',
			'description' => 'Masukkan ID field yang berisi nama tamu (contoh: "name" atau "field_1").',
		) );

		$widget->end_controls_section();
	}

	public function on_export( $element ) {
		unset( $element['settings']['wwg_invitation_id'] );
		unset( $element['settings']['wwg_name_field'] );
		return $element;
	}

	public function on_export_remove_settings() {
		return array( 'wwg_invitation_id', 'wwg_name_field' );
	}
}

endif;
