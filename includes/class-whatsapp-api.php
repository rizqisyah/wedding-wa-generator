<?php
/**
 * Chatery WhatsApp API Client Wrapper.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WWG_WhatsApp_API' ) ) :

class WWG_WhatsApp_API {

	/**
	 * Get API Base URL configured in settings.
	 */
	public static function get_api_url() {
		return get_option( 'wwg_whatsapp_api_url', 'http://localhost:3000' );
	}

	/**
	 * Get API Key configured in settings.
	 */
	public static function get_api_key() {
		return get_option( 'wwg_whatsapp_api_key', '' );
	}

	/**
	 * Send authenticated HTTP request to Chatery API.
	 */
	public static function request( $endpoint, $method = 'GET', $body = null ) {
		$url = self::get_api_url() . '/' . ltrim( $endpoint, '/' );
		$api_key = self::get_api_key();

		$headers = array(
			'X-Api-Key' => $api_key,
		);

		if ( $method !== 'GET' && $body !== null ) {
			$headers['Content-Type'] = 'application/json';
			$payload = wp_json_encode( $body );
		} else {
			$payload = null;
		}

		$args = array(
			'method'      => $method,
			'headers'     => $headers,
			'body'        => $payload,
			'timeout'     => 30, // Higher timeout for Baileys operations
			'redirection' => 5,
			'httpversion' => '1.1',
			'blocking'    => true,
		);

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		$data = json_decode( $response_body, true );

		if ( $response_code >= 400 ) {
			// Status check 404 = session belum ada (disconnected)
			if ( $response_code === 404 && strpos( $endpoint, '/status' ) !== false ) {
				return array( 'status' => 'disconnected', 'isConnected' => false );
			}
			// DELETE 404 = session already gone, treat as success
			if ( $response_code === 404 && $method === 'DELETE' ) {
				return array( 'success' => true, 'message' => 'Session already deleted.' );
			}
			// 409 Conflict = session already exists on connect, treat as success
			if ( $response_code === 409 && strpos( $endpoint, '/connect' ) !== false ) {
				return array( 'success' => true, 'message' => 'Session already exists.' );
			}
			$msg = isset( $data['message'] ) ? $data['message'] : 'Terjadi kesalahan pada WhatsApp API Server (HTTP ' . $response_code . ')';
			return new WP_Error( 'api_error', $msg, $data );
		}

		if ( is_array( $data ) && isset( $data['success'] ) && $data['success'] && isset( $data['data'] ) ) {
			return $data['data'];
		}

		return $data;
	}

	/**
	 * Create or connect a session.
	 */
	public static function connect_session( $session_id, $invitation_id ) {
		$body = array(
			'metadata' => array(
				'invitationId' => intval( $invitation_id ),
				'userId'       => get_current_user_id(),
			),
		);
		return self::request( "api/whatsapp/sessions/{$session_id}/connect", 'POST', $body );
	}

	/**
	 * Get QR code data (Base64).
	 */
	public static function get_qr_code( $session_id ) {
		return self::request( "api/whatsapp/sessions/{$session_id}/qr", 'GET' );
	}

	/**
	 * Get detailed status of session.
	 */
	public static function get_session_status( $session_id ) {
		return self::request( "api/whatsapp/sessions/{$session_id}/status", 'GET' );
	}

	/**
	 * Logout and delete a session.
	 * Tries POST /logout first (Chatery), then falls back to DELETE.
	 */
	public static function delete_session( $session_id ) {
		// Try 1: POST logout endpoint (some Chatery versions)
		$res = self::request( "api/whatsapp/sessions/{$session_id}/logout", 'POST', array() );
		if ( ! is_wp_error( $res ) ) {
			return $res;
		}

		// Try 2: DELETE session (standard REST)
		$res2 = self::request( "api/whatsapp/sessions/{$session_id}", 'DELETE' );
		if ( ! is_wp_error( $res2 ) ) {
			return $res2;
		}

		// If both fail but error is HTTP 404/400, session likely already gone — treat as success
		$msg = $res2->get_error_message();
		if ( strpos( $msg, 'HTTP 404' ) !== false || strpos( $msg, 'HTTP 400' ) !== false || strpos( $msg, 'not found' ) !== false ) {
			return array( 'success' => true, 'message' => 'Session already terminated.' );
		}

		return $res2; // Return the actual error
	}

	/**
	 * Retrieve WhatsApp contacts list.
	 */
	public static function get_contacts( $session_id, $search = '', $limit = 500, $offset = 0 ) {
		$body = array(
			'sessionId' => $session_id,
			'limit'     => intval( $limit ),
			'offset'    => intval( $offset ),
			'search'    => sanitize_text_field( $search ),
		);
		return self::request( "api/whatsapp/contacts", 'POST', $body );
	}

	/**
	 * Send bulk text message.
	 */
	public static function send_bulk_messages( $session_id, $recipients, $message ) {
		$body = array(
			'sessionId'             => $session_id,
			'recipients'            => $recipients,
			'message'               => $message,
			'delayBetweenMessages'  => 2000, // Safe delay to prevent bans
			'typingTime'            => 500,
		);
		return self::request( "api/whatsapp/chats/send-bulk", 'POST', $body );
	}

	/**
	 * Get status of bulk job.
	 */
	public static function get_bulk_status( $job_id ) {
		return self::request( "api/whatsapp/chats/bulk-status/{$job_id}", 'GET' );
	}

	/**
	 * Automatically record session activity.
	 */
	public static function touch_session( $invitation_id ) {
		update_option( 'wwg_wa_session_last_active_' . $invitation_id, time() );
	}

	/**
	 * Check and delete session if it's been idle for more than 2 hours.
	 */
	public static function maybe_cleanup_session( $invitation_id ) {
		$last_active = get_option( 'wwg_wa_session_last_active_' . $invitation_id );
		if ( ! $last_active ) {
			return;
		}

		$idle_time = time() - intval( $last_active );
		$two_hours = 2 * HOUR_IN_SECONDS; // 7200 seconds (fits 1-3 hours requirement)

		if ( $idle_time > $two_hours ) {
			$session_id = 'wwg_session_' . $invitation_id;
			self::delete_session( $session_id );
			delete_option( 'wwg_wa_session_last_active_' . $invitation_id );
		}
	}

	/**
	 * Check if the user has exceeded their daily limit of 100 sends.
	 */
	public static function check_daily_limit( $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return true;
		}

		// Admins are exempt from the limit
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		$today = current_time( 'Y-m-d' );
		$saved_date = get_user_meta( $user_id, 'wwg_daily_send_date', true );
		$send_count = (int) get_user_meta( $user_id, 'wwg_daily_send_count', true );

		if ( $saved_date !== $today ) {
			$send_count = 0;
		}

		if ( $send_count >= 100 ) {
			return false;
		}

		return true;
	}

	/**
	 * Increment daily send count.
	 */
	public static function increment_daily_count( $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return;
		}

		// Admins are exempt from the limit
		if ( user_can( $user_id, 'manage_options' ) ) {
			return;
		}

		$today = current_time( 'Y-m-d' );
		$saved_date = get_user_meta( $user_id, 'wwg_daily_send_date', true );
		$send_count = (int) get_user_meta( $user_id, 'wwg_daily_send_count', true );

		if ( $saved_date !== $today ) {
			$send_count = 0;
			update_user_meta( $user_id, 'wwg_daily_send_date', $today );
		}

		$send_count++;
		update_user_meta( $user_id, 'wwg_daily_send_count', $send_count );
	}

	/**
	 * Get current daily send count and date.
	 */
	public static function get_daily_status( $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return array( 'count' => 0, 'limit' => 100 );
		}

		$today = current_time( 'Y-m-d' );
		$saved_date = get_user_meta( $user_id, 'wwg_daily_send_date', true );
		$send_count = (int) get_user_meta( $user_id, 'wwg_daily_send_count', true );

		if ( $saved_date !== $today ) {
			$send_count = 0;
		}

		return array(
			'count' => $send_count,
			'limit' => 100,
		);
	}
}

endif;
