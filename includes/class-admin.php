<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WWG_Admin' ) ) :

class WWG_Admin {

	public function __construct() {
		add_action( 'admin_menu',            array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wwg_save_invitation',   array( $this, 'handle_save_invitation' ) );
		add_action( 'admin_post_wwg_delete_invitation', array( $this, 'handle_delete_invitation' ) );
		add_action( 'admin_post_wwg_add_guests',        array( $this, 'handle_add_guests' ) );
		add_action( 'admin_post_wwg_delete_guest',      array( $this, 'handle_delete_guest' ) );
		add_action( 'admin_post_wwg_create_user',       array( $this, 'handle_create_user' ) );
		add_action( 'admin_post_wwg_save_settings',      array( $this, 'handle_save_settings' ) );
		add_action( 'wp_ajax_wwg_update_sent_status',   array( $this, 'ajax_update_sent_status' ) );
		add_action( 'wp_ajax_wwg_get_all_guests',       array( $this, 'ajax_get_all_guests' ) );
		add_action( 'wp_ajax_wwg_clear_guest_message',  array( $this, 'ajax_clear_guest_message' ) );
		add_action( 'wp_ajax_wwg_export_guests',         array( $this, 'ajax_export_guests' ) );
		// Blast WA settings
		add_action( 'wp_ajax_wwg_save_blast_settings',  array( $this, 'ajax_save_blast_settings' ) );
		add_action( 'wp_ajax_wwg_get_blast_status',     array( $this, 'ajax_get_blast_status' ) );
		add_action( 'wp_ajax_wwg_record_blast',         array( $this, 'ajax_record_blast' ) );
		// WA Session & Per-Guest Chatery API
		add_action( 'wp_ajax_wwg_wa_connect',           array( $this, 'ajax_wa_connect' ) );
		add_action( 'wp_ajax_wwg_wa_status',            array( $this, 'ajax_wa_status' ) );
		add_action( 'wp_ajax_wwg_wa_disconnect',        array( $this, 'ajax_wa_disconnect' ) );
		add_action( 'wp_ajax_wwg_wa_send_single',       array( $this, 'ajax_wa_send_single' ) );
		add_action( 'wp_ajax_wwg_update_guest_phone',   array( $this, 'ajax_update_guest_phone' ) );
		// API settings inline + test
		add_action( 'wp_ajax_wwg_wa_test_connection',   array( $this, 'ajax_wa_test_connection' ) );
		add_action( 'wp_ajax_wwg_save_api_inline',      array( $this, 'ajax_save_api_inline' ) );
		add_action( 'wp_ajax_wwg_admin_wa_get_contacts',   array( $this, 'ajax_wa_get_contacts' ) );
		add_action( 'wp_ajax_wwg_admin_wa_import_contacts', array( $this, 'ajax_wa_import_contacts' ) );
	}

	// ── Menus ─────────────────────────────────────────────────────────────

	public function register_menus() {
		add_menu_page(
			'Wedding WA Generator', 'Undangan WA', 'manage_options',
			'wwg-dashboard', array( $this, 'render_dashboard' ),
			'dashicons-email-alt2', 25
		);
		add_submenu_page( 'wwg-dashboard', 'Semua Undangan', 'Semua Undangan', 'manage_options', 'wwg-dashboard', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'wwg-dashboard', 'Tambah Undangan', '+ Tambah Undangan', 'manage_options', 'wwg-invitation', array( $this, 'render_invitation_form' ) );
		add_submenu_page( null, 'Edit Undangan', 'Edit Undangan', 'manage_options', 'wwg-invitation-edit', array( $this, 'render_invitation_form' ) );
		add_submenu_page( null, 'Kelola Tamu', 'Kelola Tamu', 'manage_options', 'wwg-guests', array( $this, 'render_guests_page' ) );
		add_submenu_page( 'wwg-dashboard', 'Kelola User', 'Kelola User', 'manage_options', 'wwg-users', array( $this, 'render_users_page' ) );
		add_submenu_page( 'wwg-dashboard', 'Pengaturan', 'Pengaturan', 'manage_options', 'wwg-settings', array( $this, 'render_settings_page' ) );
	}

	// ── Assets ────────────────────────────────────────────────────────────

	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'wwg' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wwg-admin', WWG_PLUGIN_URL . 'admin/css/admin.css', array(), WWG_VERSION );
		wp_enqueue_script( 'wwg-admin', WWG_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery' ), WWG_VERSION, true );
		wp_localize_script( 'wwg-admin', 'wwgData', array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'adminUrl' => admin_url( 'admin.php' ),
			'nonce'    => wp_create_nonce( 'wwg_nonce' ),
			'siteUrl'  => get_site_url(),
		) );
	}

	// ── Form Handlers ─────────────────────────────────────────────────────

	public function handle_save_invitation() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		if ( ! isset( $_POST['wwg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwg_nonce'] ) ), 'wwg_save_invitation' ) ) {
			wp_die( 'Security check failed', 403 );
		}

		$inv_model = new WWG_Invitation();
		$id        = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		$data      = array(
			'couple_name'      => isset( $_POST['couple_name'] ) ? sanitize_text_field( wp_unslash( $_POST['couple_name'] ) ) : '',
			'slug'             => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'base_url'         => isset( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : '',
			'message_template' => isset( $_POST['message_template'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_template'] ) ) : '',
		);

		$create_page = isset( $_POST['create_page'] ) && $_POST['create_page'] === '1';

		if ( $id > 0 ) {
			$inv_model->update( $id, $data );
		} else {
			$id = $inv_model->create( $data );

			// Auto-create WordPress page if requested
			if ( $create_page && $id > 0 ) {
				$page_url = $this->create_invitation_page( $data['couple_name'], $data['slug'] );
				if ( $page_url ) {
					// Update base_url to the created page URL
					$inv_model->update( $id, array_merge( $data, array( 'base_url' => $page_url ) ) );
				}
			}
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'wwg-guests', 'invitation_id' => $id, 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Create a WordPress page for the invitation.
	 * Returns the page URL on success, false on failure.
	 */
	private function create_invitation_page( $couple_name, $slug ) {
		// Check if page with this slug already exists
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			return get_permalink( $existing->ID );
		}

		$content = '<!-- Undangan Digital Wedding WA Generator -->
<div class="wwg-invitation-page">

<h2>Kepada Yth.</h2>
<h1>[wwg_guest_name]</h1>
<p>Anda diundang ke pernikahan</p>
<h2>[wwg_couple_name]</h2>

</div>

<!-- 
Shortcode tersedia:
[wwg_guest_name]              = menampilkan nama tamu
[wwg_couple_name]             = menampilkan nama pasangan
-->
';

		$page_id = wp_insert_post( array(
			'post_title'   => $couple_name,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => get_current_user_id(),
		) );

		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return false;
		}

		return get_permalink( $page_id );
	}

	public function handle_delete_invitation() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wwg_delete_' . $id ) ) {
			wp_die( 'Security check failed', 403 );
		}
		if ( $id ) {
			( new WWG_Invitation() )->delete( $id );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwg-dashboard', 'deleted' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_add_guests() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		if ( ! isset( $_POST['wwg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwg_nonce'] ) ), 'wwg_add_guests' ) ) {
			wp_die( 'Security check failed', 403 );
		}
		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		$raw_names     = isset( $_POST['guest_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['guest_names'] ) ) : '';
		$result        = ( new WWG_Guest() )->bulk_add( $invitation_id, $raw_names );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwg-guests', 'invitation_id' => $invitation_id, 'added' => $result['added'], 'skipped' => $result['skipped'] ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_delete_guest() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		$guest_id      = isset( $_GET['guest_id'] ) ? absint( $_GET['guest_id'] ) : 0;
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wwg_del_guest_' . $guest_id ) ) {
			wp_die( 'Security check failed', 403 );
		}
		if ( $guest_id ) {
			( new WWG_Guest() )->delete( $guest_id );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwg-guests', 'invitation_id' => $invitation_id, 'deleted_guest' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	// ── Page Renderers ────────────────────────────────────────────────────

	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied', 403 ); }
		include WWG_PLUGIN_DIR . 'admin/views/page-dashboard.php';
	}

	public function render_invitation_form() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied', 403 ); }
		include WWG_PLUGIN_DIR . 'admin/views/page-invitation.php';
	}

	public function render_guests_page() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied', 403 ); }
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( $invitation_id ) {
			WWG_WhatsApp_API::maybe_cleanup_session( $invitation_id );
		}
		include WWG_PLUGIN_DIR . 'admin/views/page-guests.php';
	}

	// ── AJAX ──────────────────────────────────────────────────────────────

	public function ajax_update_sent_status() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Forbidden' ); }
		$guest_id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		$status   = isset( $_POST['status'] ) ? absint( $_POST['status'] ) : 0;
		if ( ! $guest_id ) { wp_send_json_error( 'Invalid guest ID' ); }
		( new WWG_Guest() )->update_sent_status( $guest_id, $status );
		wp_send_json_success( array( 'guest_id' => $guest_id, 'is_sent' => $status ) );
	}

	public function ajax_clear_guest_message() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Forbidden' ); }
		
		$guest_id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		if ( ! $guest_id ) { wp_send_json_error( 'Invalid guest ID' ); }

		global $wpdb;
		$tbl = $wpdb->prefix . 'wwg_guests';
		$wpdb->update(
			$tbl,
			array( 'message' => null ),
			array( 'id' => intval( $guest_id ) ),
			array( '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array( 'guest_id' => $guest_id ) );
	}

	public function ajax_export_guests() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) {
			wp_die( 'Invalid ID', 400 );
		}

		$inv = ( new WWG_Invitation() )->get_by_id( $invitation_id );
		if ( ! $inv ) {
			wp_die( 'Not found', 404 );
		}

		$guests = ( new WWG_Guest() )->get_by_invitation( $invitation_id );
		$base_url = rtrim( $inv->base_url, '/' ) . '/';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="daftar-tamu-' . sanitize_title( $inv->couple_name ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );
		
		// Add UTF-8 BOM for Excel compatibility
		fprintf( $output, chr(0xEF).chr(0xBB).chr(0xBF) );

		// Header row
		fputcsv( $output, array( 'No', 'Nama Tamu', 'Token', 'Status WA', 'Kehadiran (RSVP)', 'Ucapan / Doa', 'Link Undangan', 'Waktu Ditambahkan' ) );

		$i = 1;
		foreach ( $guests as $g ) {
			fputcsv( $output, array(
				$i++,
				$g->guest_name,
				$g->token,
				$g->is_sent ? 'Terkirim' : 'Belum Terkirim',
				isset( $g->attendance ) ? $g->attendance : '',
				isset( $g->message ) ? $g->message : '',
				$base_url . '?to=' . $g->token,
				isset( $g->created_at ) ? $g->created_at : ''
			) );
		}
		
		fclose( $output );
		exit;
	}

	public function ajax_get_all_guests() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Forbidden' ); }
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }

		WWG_WhatsApp_API::maybe_cleanup_session( $invitation_id );

		$guests     = ( new WWG_Guest() )->get_by_invitation( $invitation_id );
		$invitation = ( new WWG_Invitation() )->get_by_id( $invitation_id );
		if ( ! $invitation ) { wp_send_json_error( 'Not found' ); }

		$base_url = rtrim( $invitation->base_url, '/' ) . '/';
		$out = array();
		foreach ( $guests as $g ) {
			$out[] = array(
				'id'         => $g->id,
				'name'       => $g->guest_name,
				'token'      => $g->token,
				'phone'      => isset( $g->phone ) ? $g->phone : '',
				'is_sent'    => (int) $g->is_sent,
				'link'       => $base_url . '?to=' . $g->token,
				'attendance' => isset( $g->attendance ) ? $g->attendance : '',
				'message'    => isset( $g->message ) ? $g->message : '',
			);
		}

		wp_send_json_success( array(
			'guests'     => $out,
			'coupleName' => $invitation->couple_name,
			'baseUrl'    => $base_url,
			'template'   => $invitation->message_template,
		) );
	}

	// ── Blast WA Settings AJAX ────────────────────────────────────────

	/**
	 * Save blast delay setting per user (minimum 3 seconds).
	 */
	public function ajax_save_blast_settings() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( 'Forbidden' );
		}
		$delay = isset( $_POST['delay'] ) ? absint( $_POST['delay'] ) : 5;
		if ( $delay < 3 ) {
			$delay = 3;
		}
		if ( $delay > 3600 ) {
			$delay = 3600;
		}
		$user_id = get_current_user_id();
		update_user_meta( $user_id, 'wwg_blast_delay', $delay );
		wp_send_json_success( array( 'delay' => $delay ) );
	}

	/**
	 * Get current blast status: delay setting + cooldown remaining per user.
	 */
	public function ajax_get_blast_status() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( 'Forbidden' );
		}
		$user_id    = get_current_user_id();
		$delay      = (int) get_user_meta( $user_id, 'wwg_blast_delay', true );
		if ( $delay < 3 ) {
			$delay = 5; // default 5 seconds
		}
		$last_blast      = (int) get_user_meta( $user_id, 'wwg_blast_last', true );
		$now             = time();
		$cooldown_secs   = 24 * 60 * 60; // 24 hours
		$elapsed         = $last_blast ? ( $now - $last_blast ) : $cooldown_secs;
		$can_blast       = ( $elapsed >= $cooldown_secs );
		$remaining       = $can_blast ? 0 : ( $cooldown_secs - $elapsed );
		$next_blast_time = $can_blast ? 0 : ( $last_blast + $cooldown_secs );
		wp_send_json_success( array(
			'delay'           => $delay,
			'last_blast'      => $last_blast,
			'can_blast'       => $can_blast,
			'remaining'       => $remaining,
			'next_blast_time' => $next_blast_time,
			'now'             => $now,
		) );
	}

	/**
	 * Record blast start timestamp for the current user.
	 */
	public function ajax_record_blast() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( 'Forbidden' );
		}
		$user_id = get_current_user_id();
		$ts      = time();
		update_user_meta( $user_id, 'wwg_blast_last', $ts );
		wp_send_json_success( array( 'recorded' => true, 'timestamp' => $ts ) );
	}

	/**
	 * Test Chatery API connection via /api/health.
	 */
	public function ajax_wa_test_connection() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }

		$api_url = get_option( 'wwg_whatsapp_api_url', '' );
		if ( empty( $api_url ) ) {
			wp_send_json_error( 'API URL belum dikonfigurasi.' );
		}

		$result = WWG_WhatsApp_API::request( 'api/health', 'GET' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( 'Server tidak dapat dijangkau: ' . $result->get_error_message() );
		}
		wp_send_json_success( array(
			'ok'      => true,
			'api_url' => $api_url,
			'message' => 'Server Chatery aktif ✅',
		) );
	}

	/**
	 * Save API URL + Key inline from kelola-undangan page.
	 */
	public function ajax_save_api_inline() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'Forbidden' ); }
		$api_url = isset( $_POST['api_url'] ) ? esc_url_raw( wp_unslash( $_POST['api_url'] ) ) : '';
		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		if ( empty( $api_url ) ) { wp_send_json_error( 'API URL tidak boleh kosong.' ); }
		update_option( 'wwg_whatsapp_api_url', rtrim( $api_url, '/' ) );
		update_option( 'wwg_whatsapp_api_key', $api_key );
		wp_send_json_success( array( 'api_url' => $api_url, 'api_key' => $api_key ) );
	}

	// ── WA Session & Per-Guest Chatery API ─────────────────────

	/**
	 * Normalize Indonesian phone number to Chatery format (62xxx).
	 */
	private function normalize_phone( $phone ) {
		$phone = preg_replace( '/[^0-9]/', '', $phone );
		if ( strlen( $phone ) < 6 ) return '';
		if ( substr( $phone, 0, 2 ) === '62' ) return $phone;
		if ( substr( $phone, 0, 1 ) === '0' )  return '62' . substr( $phone, 1 );
		return '62' . $phone;
	}

	/**
	 * Connect / create WA session for an invitation.
	 */
	public function ajax_wa_connect() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }
		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }
		$session_id = 'wwg_session_' . $invitation_id;
		$result     = WWG_WhatsApp_API::connect_session( $session_id, $invitation_id );
		if ( is_wp_error( $result ) ) { wp_send_json_error( $result->get_error_message() ); }
		wp_send_json_success( array( 'connecting' => true, 'session_id' => $session_id ) );
	}

	/**
	 * Get WA session status + QR code (if not connected).
	 */
	public function ajax_wa_status() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }
		$session_id = 'wwg_session_' . $invitation_id;

		$status = WWG_WhatsApp_API::get_session_status( $session_id );
		if ( is_wp_error( $status ) ) {
			wp_send_json_success( array( 'connected' => false, 'status' => 'disconnected', 'qrCode' => null, 'phoneNumber' => '', 'name' => '' ) );
			return;
		}

		$connected = ! empty( $status['isConnected'] );
		$qr_code   = null;

		if ( ! $connected ) {
			$qr = WWG_WhatsApp_API::get_qr_code( $session_id );
			if ( ! is_wp_error( $qr ) && isset( $qr['qrCode'] ) ) {
				$qr_code = $qr['qrCode'];
			}
		}

		wp_send_json_success( array(
			'connected'   => $connected,
			'status'      => isset( $status['status'] ) ? $status['status'] : 'disconnected',
			'phoneNumber' => isset( $status['phoneNumber'] ) ? $status['phoneNumber'] : '',
			'name'        => isset( $status['name'] ) ? $status['name'] : '',
			'qrCode'      => $qr_code,
		) );
	}

	/**
	 * Disconnect / delete WA session.
	 */
	public function ajax_wa_disconnect() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }
		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }
		$session_id = 'wwg_session_' . $invitation_id;
		WWG_WhatsApp_API::delete_session( $session_id );
		wp_send_json_success( array( 'disconnected' => true ) );
	}

	/**
	 * Send a single personalized WA message to one guest via Chatery API.
	 */
	public function ajax_wa_send_single() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }

		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		$guest_id      = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		$message       = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$phone         = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

		if ( ! $invitation_id || ! $guest_id || empty( $message ) || empty( $phone ) ) {
			wp_send_json_error( 'Parameter tidak lengkap. Pastikan nomor HP tamu sudah diisi.' );
		}

		$normalized = $this->normalize_phone( $phone );
		if ( strlen( $normalized ) < 10 ) {
			wp_send_json_error( 'Format nomor HP tidak valid: ' . esc_html( $phone ) );
		}

		if ( ! WWG_WhatsApp_API::check_daily_limit() ) {
			wp_send_json_error( 'Batas pengiriman harian (100 pesan) telah tercapai. Silakan tunggu hingga besok untuk mengirim kembali.' );
		}

		$session_id = 'wwg_session_' . $invitation_id;
		$result     = WWG_WhatsApp_API::request( 'api/whatsapp/chats/send-text', 'POST', array(
			'sessionId'  => $session_id,
			'chatId'     => $normalized,
			'message'    => $message,
			'typingTime' => 500,
		) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		// Success, increment daily send count
		WWG_WhatsApp_API::increment_daily_count();

		// Mark guest as sent
		( new WWG_Guest() )->update_sent_status( $guest_id, 1 );

		wp_send_json_success( array( 'sent' => true, 'guest_id' => $guest_id, 'phone' => $normalized ) );
	}

	/**
	 * Update phone number for a guest.
	 */
	public function ajax_update_guest_phone() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }
		$guest_id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		if ( ! $guest_id ) { wp_send_json_error( 'Invalid guest ID' ); }
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'wwg_guests',
			array( 'phone' => $phone ),
			array( 'id'    => $guest_id ),
			array( '%s' ),
			array( '%d' )
		);
		wp_send_json_success( array( 'guest_id' => $guest_id, 'phone' => $phone ) );
	}

	public function render_users_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}

		$per_page    = 10;
		$paged       = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$offset      = ( $paged - 1 ) * $per_page;

		// Get total count first
		$total_users = count( get_users( array(
			'role__in' => array( 'wwg_client', 'administrator' ),
			'fields'   => 'ID',
		) ) );

		$total_pages = ceil( $total_users / $per_page );

		// Fetch paginated users
		$users = get_users( array(
			'role__in' => array( 'wwg_client', 'administrator' ),
			'orderby'  => 'user_login',
			'order'    => 'ASC',
			'number'   => $per_page,
			'offset'   => $offset,
		) );

		include WWG_PLUGIN_DIR . 'admin/views/page-users.php';
	}

	public function handle_create_user() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		if ( ! isset( $_POST['wwg_user_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwg_user_nonce'] ) ), 'wwg_create_user' ) ) {
			wp_die( 'Security check failed', 403 );
		}

		$username    = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password    = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
		$name        = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$couple_name = isset( $_POST['couple_name'] ) ? sanitize_text_field( wp_unslash( $_POST['couple_name'] ) ) : '';
		$slug        = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$create_page = isset( $_POST['create_page'] ) && $_POST['create_page'] === '1';

		if ( empty( $username ) || empty( $email ) || empty( $password ) || empty( $couple_name ) || empty( $slug ) ) {
			wp_safe_redirect( add_query_arg( 'error', 'required', admin_url( 'admin.php?page=wwg-users' ) ) );
			exit;
		}

		if ( username_exists( $username ) || email_exists( $email ) ) {
			wp_safe_redirect( add_query_arg( 'error', 'exists', admin_url( 'admin.php?page=wwg-users' ) ) );
			exit;
		}

		$inv_model = new WWG_Invitation();
		if ( $inv_model->slug_exists( $slug ) ) {
			wp_safe_redirect( add_query_arg( 'error', 'slug_exists', admin_url( 'admin.php?page=wwg-users' ) ) );
			exit;
		}

		$user_id = wp_insert_user( array(
			'user_login'   => $username,
			'user_email'   => $email,
			'user_pass'    => $password,
			'display_name' => $name ? $name : $username,
			'role'         => 'wwg_client',
		) );

		if ( is_wp_error( $user_id ) ) {
			wp_safe_redirect( add_query_arg( 'error', 'failed', admin_url( 'admin.php?page=wwg-users' ) ) );
			exit;
		}

		// Create associated invitation
		$new_id = $inv_model->create( array(
			'couple_name'      => $couple_name,
			'slug'             => $slug,
			'base_url'         => home_url( '/' . $slug . '/' ),
			'message_template' => '',
		) );

		if ( $new_id > 0 ) {
			global $wpdb;
			// Reassign created_by to the new user ID
			$wpdb->update(
				$wpdb->prefix . 'wwg_invitations',
				array( 'created_by' => $user_id ),
				array( 'id' => $new_id )
			);

			// Auto-create page if requested
			if ( $create_page ) {
				$page_url = $this->create_invitation_page( $couple_name, $slug );
				if ( $page_url ) {
					$inv_model->update( $new_id, array(
						'couple_name'      => $couple_name,
						'slug'             => $slug,
						'base_url'         => $page_url,
						'message_template' => '',
					) );
				}
			}
		}

		wp_safe_redirect( add_query_arg( 'created', '1', admin_url( 'admin.php?page=wwg-users' ) ) );
		exit;
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied', 403 ); }
		include WWG_PLUGIN_DIR . 'admin/views/page-settings.php';
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Access denied', 403 );
		}
		if ( ! isset( $_POST['wwg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwg_nonce'] ) ), 'wwg_save_settings' ) ) {
			wp_die( 'Security check failed', 403 );
		}

		$api_url = isset( $_POST['whatsapp_api_url'] ) ? esc_url_raw( wp_unslash( $_POST['whatsapp_api_url'] ) ) : '';
		$api_key = isset( $_POST['whatsapp_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['whatsapp_api_key'] ) ) : '';

		update_option( 'wwg_whatsapp_api_url', rtrim( $api_url, '/' ) );
		update_option( 'wwg_whatsapp_api_key', $api_key );

		wp_safe_redirect( add_query_arg( array( 'page' => 'wwg-settings', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Get WA contacts for an invitation in admin dashboard.
	 */
	public function ajax_wa_get_contacts() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }

		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		$search        = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }

		$session_id = 'wwg_session_' . $invitation_id;
		
		// 1. Fetch saved contacts
		$res = WWG_WhatsApp_API::get_contacts( $session_id, $search );
		
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( 'Gagal memuat kontak: ' . $res->get_error_message() );
		}

		if ( is_array( $res ) && isset( $res['success'] ) && ! $res['success'] ) {
			wp_send_json_error( 'Gagal memuat kontak: ' . ( isset( $res['message'] ) ? $res['message'] : 'Status success false' ) );
		}

		$contacts_list = array();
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

		// Apply search filter if query is present
		if ( ! empty( $search ) ) {
			$search_lower = strtolower( $search );
			$filtered_list = array();
			foreach ( $contacts_list as $c ) {
				$name = isset( $c['name'] ) ? strtolower( $c['name'] ) : '';
				$id   = isset( $c['id'] ) ? strtolower( $c['id'] ) : '';
				if ( strpos( $name, $search_lower ) !== false || strpos( $id, $search_lower ) !== false ) {
					$filtered_list[] = $c;
				}
			}
			$contacts_list = $filtered_list;
		}

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $invitation_id );

		wp_send_json_success( $contacts_list );
	}

	/**
	 * Import WA contacts as guests in admin dashboard.
	 */
	public function ajax_wa_import_contacts() {
		check_ajax_referer( 'wwg_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) { wp_send_json_error( 'Forbidden' ); }

		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'Invalid ID' ); }

		$contacts_json = isset( $_POST['contacts'] ) ? wp_unslash( $_POST['contacts'] ) : '';
		if ( empty( $contacts_json ) ) { wp_send_json_error( 'Kontak tidak ditemukan' ); }

		$contacts = json_decode( $contacts_json, true );
		if ( ! is_array( $contacts ) || empty( $contacts ) ) {
			wp_send_json_error( 'Format kontak tidak valid' );
		}

		$guest_model = new WWG_Guest();
		$added = 0;
		$skipped = 0;
		$errors = array();

		global $wpdb;

		foreach ( $contacts as $contact ) {
			$name = isset( $contact['name'] ) ? sanitize_text_field( $contact['name'] ) : '';
			$phone = isset( $contact['phone'] ) ? sanitize_text_field( $contact['phone'] ) : '';

			if ( empty( $name ) || empty( $phone ) ) {
				$skipped++;
				continue;
			}

			$phone = preg_replace( '/[^0-9]/', '', $phone );
			if ( substr( $phone, 0, 2 ) === '08' ) {
				$phone = '628' . substr( $phone, 2 );
			}

			// Encode emojis to entities to prevent DB insert failure on non-utf8mb4 tables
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
			@file_put_contents( $log_file, "DB ERRORS DURING IMPORT: \n" . implode( "\n", $errors ) . "\n", FILE_APPEND );
		}

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $invitation_id );

		wp_send_json_success( array( 'added' => $added, 'skipped' => $skipped ) );
	}
}

endif;
