<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_REST_API' ) ) :

class WWG_REST_API {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( 'wwg/v1', '/verify', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'verify_token' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'wwg/v1', '/contacts', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'import_whatsapp_contacts' ),
			'permission_callback' => '__return_true',
		) );
	}

	public function verify_token( $request ) {
		$token = sanitize_text_field( $request->get_param( 'token' ) );
		$slug  = sanitize_title( $request->get_param( 'slug' ) );

		if ( empty( $token ) || ! preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			return new WP_REST_Response( array( 'valid' => false, 'message' => 'Token tidak valid.' ), 400 );
		}

		$inv = ( new WWG_Invitation() )->get_by_slug( $slug );
		if ( ! $inv ) {
			return new WP_REST_Response( array( 'valid' => false, 'message' => 'Undangan tidak ditemukan.' ), 404 );
		}

		$guest = ( new WWG_Guest() )->get_by_token( $token );
		if ( ! $guest || (int) $guest->invitation_id !== (int) $inv->id ) {
			return new WP_REST_Response( array( 'valid' => false, 'message' => 'Tamu tidak ditemukan.' ), 404 );
		}

		return new WP_REST_Response( array(
			'valid'       => true,
			'guest_name'  => $guest->guest_name,
			'couple_name' => $inv->couple_name,
		), 200 );
	}

	public function import_whatsapp_contacts( $request ) {
		$invitation_id = isset( $request['invitation_id'] ) ? absint( $request['invitation_id'] ) : 0;
		$slug          = isset( $request['slug'] ) ? sanitize_title( $request['slug'] ) : '';

		if ( ! $invitation_id && ! empty( $slug ) ) {
			$inv = ( new WWG_Invitation() )->get_by_slug( $slug );
			if ( $inv ) {
				$invitation_id = (int) $inv->id;
			}
		}

		if ( ! $invitation_id ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'ID Undangan atau Slug harus disertakan.' ), 400 );
		}

		$inv = ( new WWG_Invitation() )->get_by_id( $invitation_id );
		if ( ! $inv ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Undangan tidak ditemukan.' ), 404 );
		}

		$contacts_param = $request->get_param( 'contacts' );
		$contacts_list  = array();

		if ( is_array( $contacts_param ) && ! empty( $contacts_param ) ) {
			// Import from provided custom contacts list
			foreach ( $contacts_param as $c ) {
				$name  = isset( $c['name'] ) ? sanitize_text_field( $c['name'] ) : '';
				$phone = isset( $c['phone'] ) ? sanitize_text_field( $c['phone'] ) : '';
				if ( ! empty( $name ) || ! empty( $phone ) ) {
					$contacts_list[] = array(
						'id'   => ! empty( $phone ) ? preg_replace( '/[^0-9]/', '', $phone ) . '@c.us' : '',
						'name' => $name,
					);
				}
			}
		} else {
			// Fetch from active WhatsApp session
			$session_id = 'wwg_session_' . $invitation_id;

			// 1. Fetch saved contacts
			$res = WWG_WhatsApp_API::get_contacts( $session_id );
			if ( is_wp_error( $res ) ) {
				return new WP_REST_Response( array( 'success' => false, 'message' => 'Gagal memuat kontak dari WhatsApp: ' . $res->get_error_message() ), 400 );
			}

			if ( is_array( $res ) && isset( $res['success'] ) && ! $res['success'] ) {
				return new WP_REST_Response( array( 'success' => false, 'message' => 'Gagal memuat kontak dari WhatsApp: ' . ( isset( $res['message'] ) ? $res['message'] : 'Status success false' ) ), 400 );
			}

			if ( is_array( $res ) ) {
				if ( isset( $res['contacts'] ) && is_array( $res['contacts'] ) ) {
					$contacts_list = $res['contacts'];
				} elseif ( isset( $res['data'] ) && is_array( $res['data'] ) ) {
					$contacts_list = $res['data'];
				} elseif ( ! isset( $res['success'] ) ) {
					$contacts_list = $res;
				}
			}

			// 2. Fetch individual active chats
			$chats_body = array(
				'sessionId' => $session_id,
				'limit'     => 150,
				'offset'    => 0,
				'type'      => 'personal',
			);
			$chats_res = WWG_WhatsApp_API::request( 'api/whatsapp/chats/overview', 'POST', $chats_body );

			$chats_list = array();
			if ( ! is_wp_error( $chats_res ) && is_array( $chats_res ) && ! ( isset( $chats_res['success'] ) && ! $chats_res['success'] ) ) {
				if ( isset( $chats_res['chats'] ) && is_array( $chats_res['chats'] ) ) {
					$chats_list = $chats_res['chats'];
				} elseif ( isset( $chats_res['data']['chats'] ) && is_array( $chats_res['data']['chats'] ) ) {
					$chats_list = $chats_res['data']['chats'];
				} elseif ( ! isset( $chats_res['success'] ) ) {
					$chats_list = $chats_res;
				}
			}

			// 3. Merge active chats into contacts list (avoiding duplicates)
			$existing_jids = array();
			foreach ( $contacts_list as $c ) {
				$jid = isset( $c['id'] ) ? $c['id'] : ( isset( $c['phone'] ) ? $c['phone'] . '@c.us' : '' );
				if ( $jid ) {
					$existing_jids[ $jid ] = true;
					$clean_phone = preg_replace( '/[^0-9]/', '', $jid );
					$existing_jids[ $clean_phone ] = true;
				}
			}

			foreach ( $chats_list as $chat ) {
				if ( ! isset( $chat['id'] ) ) {
					continue;
				}
				$jid = $chat['id'];
				$clean_phone = preg_replace( '/[^0-9]/', '', $jid );
				if ( isset( $existing_jids[ $jid ] ) || isset( $existing_jids[ $clean_phone ] ) ) {
					continue;
				}
				if ( strpos( $jid, '@newsletter' ) !== false || ( isset( $chat['isGroup'] ) && $chat['isGroup'] ) ) {
					continue;
				}

				$contacts_list[] = array(
					'id'   => $jid,
					'name' => isset( $chat['name'] ) && ! empty( $chat['name'] ) && $chat['name'] !== $clean_phone ? $chat['name'] : $clean_phone,
				);
				$existing_jids[ $jid ] = true;
				$existing_jids[ $clean_phone ] = true;
			}

			// Touch session activity
			WWG_WhatsApp_API::touch_session( $invitation_id );
		}

		// Save contacts as guests
		$guest_model = new WWG_Guest();
		$added   = 0;
		$skipped = 0;
		$errors  = array();
		global $wpdb;

		foreach ( $contacts_list as $contact ) {
			$name       = isset( $contact['name'] ) ? sanitize_text_field( $contact['name'] ) : '';
			$contact_id = isset( $contact['id'] ) ? $contact['id'] : '';

			if ( empty( $contact_id ) ) {
				continue;
			}

			$phone = preg_replace( '/[^0-9]/', '', $contact_id );
			if ( empty( $name ) ) {
				$name = $phone;
			}

			if ( empty( $name ) || empty( $phone ) ) {
				$skipped++;
				continue;
			}

			if ( substr( $phone, 0, 2 ) === '08' ) {
				$phone = '628' . substr( $phone, 2 );
			}

			$name = wp_encode_emoji( $name );

			$res = $guest_model->add( $invitation_id, $name, '', '', $phone );
			if ( $res > 0 ) {
				$added++;
			} else {
				$skipped++;
				if ( ! empty( $wpdb->last_error ) ) {
					$errors[] = $name . ': ' . $wpdb->last_error;
				}
			}
		}

		if ( ! empty( $errors ) ) {
			$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
			@file_put_contents( $log_file, "DB ERRORS DURING REST API IMPORT: \n" . implode( "\n", $errors ) . "\n", FILE_APPEND );
		}

		return new WP_REST_Response( array(
			'success' => true,
			'added'   => $added,
			'skipped' => $skipped,
			'message' => sprintf( 'Berhasil mengimpor %d kontak sebagai tamu undangan.', $added ),
		), 200 );
	}
}

endif;
