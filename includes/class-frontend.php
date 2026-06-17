<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Frontend' ) ) :

/**
 * Frontend Standalone Panel
 * Accessible at: yourdomain.com/kelola-undangan/
 * - Shows login page if not authenticated
 * - Shows full dashboard if authenticated (manage_options)
 */
class WWG_Frontend {

	const SLUG = 'kelola-undangan';

	public function __construct() {
		add_action( 'init',              array( $this, 'register_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'handle_request' ) );
		add_action( 'template_redirect', array( $this, 'restrict_invitation_pages' ) );
		add_filter( 'query_vars',        array( $this, 'add_query_vars' ) );

		// AJAX: Login / Logout
		add_action( 'wp_ajax_wwg_do_login',         array( $this, 'ajax_login' ) );
		add_action( 'wp_ajax_nopriv_wwg_do_login',  array( $this, 'ajax_login' ) );
		add_action( 'wp_ajax_wwg_do_logout',        array( $this, 'ajax_logout' ) );
		add_action( 'wp_ajax_nopriv_wwg_do_logout', array( $this, 'ajax_logout' ) );

		// AJAX: Data operations
		add_action( 'wp_ajax_wwg_front_get_client_invitation', array( $this, 'ajax_get_client_invitation' ) );
		add_action( 'wp_ajax_wwg_front_get_invitations',    array( $this, 'ajax_get_invitations' ) );
		add_action( 'wp_ajax_wwg_front_save_invitation',    array( $this, 'ajax_save_invitation' ) );
		add_action( 'wp_ajax_wwg_front_delete_invitation',  array( $this, 'ajax_delete_invitation' ) );
		add_action( 'wp_ajax_wwg_front_get_guests',         array( $this, 'ajax_get_guests' ) );
		add_action( 'wp_ajax_wwg_front_add_guests',         array( $this, 'ajax_add_guests' ) );
		add_action( 'wp_ajax_wwg_front_delete_guest',       array( $this, 'ajax_delete_guest' ) );
		add_action( 'wp_ajax_wwg_front_update_sent',        array( $this, 'ajax_update_sent' ) );
		add_action( 'wp_ajax_wwg_front_clear_message',       array( $this, 'ajax_clear_message' ) );
		add_action( 'wp_ajax_wwg_front_update_message',      array( $this, 'ajax_update_message' ) );
		add_action( 'wp_ajax_wwg_front_create_page',        array( $this, 'ajax_create_wp_page' ) );
		add_action( 'wp_ajax_wwg_front_export_guests',       array( $this, 'ajax_export_guests' ) );
		// AJAX: WhatsApp Gateway
		add_action( 'wp_ajax_wwg_front_wa_connect',        array( $this, 'ajax_wa_connect' ) );
		add_action( 'wp_ajax_wwg_front_wa_get_qr',         array( $this, 'ajax_wa_get_qr' ) );
		add_action( 'wp_ajax_wwg_front_wa_get_status',     array( $this, 'ajax_wa_get_status' ) );
		add_action( 'wp_ajax_wwg_front_wa_disconnect',     array( $this, 'ajax_wa_disconnect' ) );
		add_action( 'wp_ajax_wwg_front_wa_get_contacts',   array( $this, 'ajax_wa_get_contacts' ) );
		add_action( 'wp_ajax_wwg_front_wa_send_single',     array( $this, 'ajax_wa_send_single' ) );
		add_action( 'wp_ajax_wwg_front_wa_import_contacts', array( $this, 'ajax_wa_import_contacts' ) );
		add_action( 'wp_footer',                             array( $this, 'inject_readonly_guest_name_script' ) );
	}

	// ── URL Routing ───────────────────────────────────────────────────────

	public function register_rewrite() {
		add_rewrite_rule( '^' . self::SLUG . '/?$', 'index.php?wwg_panel=1', 'top' );
	}

	public function add_query_vars( $vars ) {
		$vars[] = 'wwg_panel';
		return $vars;
	}

	public function handle_request() {
		if ( ! get_query_var( 'wwg_panel' ) ) {
			return;
		}
		nocache_headers();
		// Serve our complete standalone page
		include WWG_PLUGIN_DIR . 'frontend/panel.php';
		exit;
	}

	/**
	 * Return the URL to the panel.
	 */
	public static function get_url() {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . self::SLUG . '/' );
		}
		return add_query_arg( 'wwg_panel', '1', home_url( '/' ) );
	}

	// ── AJAX: Auth ────────────────────────────────────────────────────────

	public function ajax_login() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wwg_login' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}

		$username = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
		$password = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';

		if ( empty( $username ) || empty( $password ) ) {
			wp_send_json_error( 'Username dan password wajib diisi.' );
		}

		$user = wp_signon( array(
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => true,
		), false );

		if ( is_wp_error( $user ) ) {
			wp_send_json_error( 'Username atau password salah.' );
		}

		if ( ! user_can( $user->ID, 'read' ) ) {
			wp_logout();
			wp_send_json_error( 'Akun Anda tidak memiliki izin akses.' );
		}

		wp_send_json_success( array( 'redirect' => self::get_url() ) );
	}

	public function ajax_logout() {
		wp_logout();
		wp_send_json_success( array( 'redirect' => self::get_url() ) );
	}

	// ── AJAX: Invitations ─────────────────────────────────────────────────

	public function ajax_get_invitations() {
		$this->check_auth();
		$user_id_filter = current_user_can( 'manage_options' ) ? 0 : get_current_user_id();
		$invitations = ( new WWG_Invitation() )->get_all( $user_id_filter );
		wp_send_json_success( $invitations );
	}

	public function ajax_get_client_invitation() {
		$this->check_auth();
		$user_id = get_current_user_id();

		global $wpdb;
		$tbl_inv   = $wpdb->prefix . 'wwg_invitations';
		$tbl_guests = $wpdb->prefix . 'wwg_guests';

		$inv = $wpdb->get_row( $wpdb->prepare(
			"SELECT i.*, ( SELECT COUNT(*) FROM {$tbl_guests} g WHERE g.invitation_id = i.id ) AS guest_count
			 FROM {$tbl_inv} i WHERE i.created_by = %d LIMIT 1",
			intval( $user_id )
		) );

		if ( ! $inv ) {
			wp_send_json_error( 'Anda belum memiliki undangan yang dikonfigurasi. Hubungi Admin.', 404 );
		}

		wp_send_json_success( $inv );
	}

	public function ajax_save_invitation() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );

		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( $id === 0 && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Anda tidak diizinkan membuat undangan baru.' );
		}
		$data = array(
			'couple_name'      => isset( $_POST['couple_name'] ) ? sanitize_text_field( wp_unslash( $_POST['couple_name'] ) ) : '',
			'slug'             => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'base_url'         => isset( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : '',
			'message_template' => isset( $_POST['message_template'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_template'] ) ) : '',
		);

		$model = new WWG_Invitation();

		if ( $id > 0 ) {
			$this->check_invitation_ownership( $id );
			if ( ! current_user_can( 'manage_options' ) ) {
				$existing = $model->get_by_id( $id );
				if ( $existing ) {
					$data['couple_name'] = $existing->couple_name;
					$data['slug']        = $existing->slug;
					$data['base_url']    = $existing->base_url;
				}
			}
			$model->update( $id, $data );
			wp_send_json_success( array( 'id' => $id, 'message' => 'Undangan berhasil diperbarui.' ) );
		} else {
			$new_id = $model->create( $data );
			if ( ! $new_id ) {
				wp_send_json_error( 'Gagal menyimpan undangan.' );
			}
			// Auto-create WordPress page if requested
			$create_page = isset( $_POST['create_page'] ) && $_POST['create_page'] === '1';
			$page_url    = $data['base_url'];
			if ( $create_page ) {
				$page_url = $this->create_invitation_page( $data['couple_name'], $data['slug'] );
				if ( $page_url ) {
					$model->update( $new_id, array_merge( $data, array( 'base_url' => $page_url ) ) );
				}
			}
			wp_send_json_success( array( 'id' => $new_id, 'page_url' => $page_url, 'message' => 'Undangan berhasil dibuat!' ) );
		}
	}

	public function ajax_delete_invitation() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id ) { wp_send_json_error( 'ID tidak valid.' ); }
		$this->check_invitation_ownership( $id );
		( new WWG_Invitation() )->delete( $id );
		wp_send_json_success( array( 'message' => 'Undangan dihapus.' ) );
	}

	// ── AJAX: Guests ──────────────────────────────────────────────────────

	public function ajax_get_guests() {
		$this->check_auth();
		$id     = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		$this->check_invitation_ownership( $id );

		// Auto-cleanup idle sessions
		WWG_WhatsApp_API::maybe_cleanup_session( $id );

		$inv    = ( new WWG_Invitation() )->get_by_id( $id );
		$guests = ( new WWG_Guest() )->get_by_invitation( $id );
		$base   = $inv ? rtrim( $inv->base_url, '/' ) . '/' : '';

		$out = array();
		foreach ( $guests as $g ) {
			$out[] = array(
				'id'         => $g->id,
				'name'       => $g->guest_name,
				'token'      => $g->token,
				'phone'      => isset( $g->phone ) ? $g->phone : '',
				'is_sent'    => (int) $g->is_sent,
				'link'       => $base . '?to=' . $g->token,
				'attendance' => isset( $g->attendance ) ? $g->attendance : '',
				'message'    => isset( $g->message ) ? $g->message : '',
			);
		}
		$daily_status = WWG_WhatsApp_API::get_daily_status();
		wp_send_json_success( array(
			'guests'      => $out,
			'invitation'  => $inv,
			'base_url'    => $base,
			'daily_count' => $daily_status['count'],
			'daily_limit' => $daily_status['limit'],
		) );
	}

	public function ajax_add_guests() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id        = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		$this->check_invitation_ownership( $id );
		$raw_names = isset( $_POST['guest_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['guest_names'] ) ) : '';
		$result    = ( new WWG_Guest() )->bulk_add( $id, $raw_names );
		wp_send_json_success( $result );
	}

	public function ajax_delete_guest() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		if ( ! $id ) { wp_send_json_error( 'ID tidak valid.' ); }
		
		$guest = ( new WWG_Guest() )->get_by_id( $id );
		if ( ! $guest ) { wp_send_json_error( 'Tamu tidak ditemukan.' ); }
		$this->check_invitation_ownership( $guest->invitation_id );
		
		( new WWG_Guest() )->delete( $id );
		wp_send_json_success( array( 'message' => 'Tamu dihapus.' ) );
	}

	public function ajax_update_sent() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id     = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		$status = isset( $_POST['status'] ) ? absint( $_POST['status'] ) : 0;
		if ( ! $id ) { wp_send_json_error( 'ID tidak valid.' ); }
		
		$guest = ( new WWG_Guest() )->get_by_id( $id );
		if ( ! $guest ) { wp_send_json_error( 'Tamu tidak ditemukan.' ); }
		$this->check_invitation_ownership( $guest->invitation_id );
		
		( new WWG_Guest() )->update_sent_status( $id, $status );
		wp_send_json_success( array( 'guest_id' => $id, 'is_sent' => $status ) );
	}

	public function ajax_clear_message() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		if ( ! $id ) { wp_send_json_error( 'ID tidak valid.' ); }
		
		$guest = ( new WWG_Guest() )->get_by_id( $id );
		if ( ! $guest ) { wp_send_json_error( 'Tamu tidak ditemukan.' ); }
		$this->check_invitation_ownership( $guest->invitation_id );
		
		global $wpdb;
		$tbl = $wpdb->prefix . 'wwg_guests';
		$wpdb->update(
			$tbl,
			array( 'message' => null ),
			array( 'id' => intval( $id ) ),
			array( '%s' ),
			array( '%d' )
		);
		
		wp_send_json_success( array( 'guest_id' => $id, 'message' => 'Ucapan berhasil dihapus.' ) );
	}

	public function ajax_update_message() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$id  = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		$msg = isset( $_POST['message'] )  ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		if ( ! $id ) { wp_send_json_error( 'ID tidak valid.' ); }

		$guest = ( new WWG_Guest() )->get_by_id( $id );
		if ( ! $guest ) { wp_send_json_error( 'Tamu tidak ditemukan.' ); }
		$this->check_invitation_ownership( $guest->invitation_id );

		global $wpdb;
		$tbl = $wpdb->prefix . 'wwg_guests';
		$wpdb->update(
			$tbl,
			array( 'message' => $msg === '' ? null : $msg ),
			array( 'id' => intval( $id ) ),
			array( '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array( 'guest_id' => $id, 'message' => $msg ) );
	}

	public function ajax_export_guests() {
		$this->check_auth();
		
		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) {
			wp_die( 'ID tidak valid', 400 );
		}
		
		$this->check_invitation_ownership( $invitation_id );

		$inv = ( new WWG_Invitation() )->get_by_id( $invitation_id );
		if ( ! $inv ) {
			wp_die( 'Undangan tidak ditemukan', 404 );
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

	public function ajax_create_wp_page() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );
		$name = isset( $_POST['couple_name'] ) ? sanitize_text_field( wp_unslash( $_POST['couple_name'] ) ) : '';
		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$url  = $this->create_invitation_page( $name, $slug );
		if ( $url ) {
			wp_send_json_success( array( 'url' => $url ) );
		} else {
			wp_send_json_error( 'Gagal membuat halaman.' );
		}
	}

	// ── Helpers ───────────────────────────────────────────────────────────

	private function check_auth() {
		if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}
	}

	private function check_invitation_ownership( $invitation_id ) {
		if ( current_user_can( 'manage_options' ) ) {
			return; // Admin can manage everything
		}
		$inv = ( new WWG_Invitation() )->get_by_id( $invitation_id );
		if ( ! $inv || (int) $inv->created_by !== get_current_user_id() ) {
			wp_send_json_error( 'Anda tidak memiliki hak akses untuk undangan ini.', 403 );
		}
	}

	private function check_nonce( $action ) {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error( 'Security check failed.' );
		}
	}

	private function create_invitation_page( $couple_name, $slug ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			return get_permalink( $existing->ID );
		}
		$content = '[wwg_couple_name]

Kepada Yth.
[wwg_guest_name]

Anda diundang ke acara pernikahan kami.';

		$page_id = wp_insert_post( array(
			'post_title'   => $couple_name,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => get_current_user_id(),
		) );

		return ( $page_id && ! is_wp_error( $page_id ) ) ? get_permalink( $page_id ) : false;
	}

	/**
	 * Called on plugin activation – flushes rewrite rules so the URL works immediately.
	 */
	public static function activate() {
		$instance = new self();
		$instance->register_rewrite();
		flush_rewrite_rules();
	}

	/**
	 * Restrict access to invitation pages to guests with valid tokens.
	 */
	public function restrict_invitation_pages() {
		if ( isset( $_GET['wwg_test'] ) && current_user_can( 'manage_options' ) ) {
			wp_die( 'WWG BLOCK TEST ACTIVE' );
		}

		if ( isset( $_GET['wwg_debug'] ) && current_user_can( 'manage_options' ) ) {
			$post = get_post();
			echo '<h1>WWG Debug Info</h1>';
			echo '<p>Is Singular: ' . ( is_singular() ? 'YES' : 'NO' ) . '</p>';
			if ( $post ) {
				echo '<p>Post Name (Slug): ' . esc_html( $post->post_name ) . '</p>';
				echo '<p>Post Type: ' . esc_html( $post->post_type ) . '</p>';
				echo '<p>Post ID: ' . esc_html( $post->ID ) . '</p>';
				$current_url = get_permalink( $post->ID );
				echo '<p>Permalink: ' . esc_html( $current_url ) . '</p>';
				
				global $wpdb;
				$tbl_inv = $wpdb->prefix . 'wwg_invitations';
				$inv = $wpdb->get_row( $wpdb->prepare(
					"SELECT * FROM {$tbl_inv} WHERE slug = %s OR base_url = %s OR base_url = %s",
					$post->post_name,
					rtrim( $current_url, '/' ),
					rtrim( $current_url, '/' ) . '/'
				) );
				
				echo '<p>DB Invitation Found: ' . ( $inv ? 'YES (ID: ' . $inv->id . ')' : 'NO' ) . '</p>';
				if ( $inv ) {
					echo '<pre>' . print_r( $inv, true ) . '</pre>';
				}
			} else {
				echo '<p>No Post object found!</p>';
			}
			exit;
		}

		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post ) {
			return;
		}

		// Check if this page matches any invitation by slug or base_url
		global $wpdb;
		$tbl_inv = $wpdb->prefix . 'wwg_invitations';
		$current_url = get_permalink( $post->ID );
		
		$wpdb->suppress_errors();
		$inv = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$tbl_inv} WHERE slug = %s OR base_url = %s OR base_url = %s",
			$post->post_name,
			rtrim( $current_url, '/' ),
			rtrim( $current_url, '/' ) . '/'
		) );
		$wpdb->suppress_errors( false );

		if ( ! $inv ) {
			return; // Not an invitation page
		}

		// Bypass restriction ONLY for active Elementor editor/preview mode
		if ( isset( $_GET['elementor-preview'] ) || ( isset( $_GET['action'] ) && $_GET['action'] === 'elementor' ) ) {
			return;
		}

		// This is an invitation page! Check token
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

		$valid = false;
		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$guest_model = new WWG_Guest();
			$guest = $guest_model->get_by_token( $token );
			// Check if guest exists and belongs to this invitation
			if ( $guest && (int) $guest->invitation_id === (int) $inv->id ) {
				$valid = true;
			}
		}

		if ( ! $valid ) {
			$this->show_access_denied_page();
		}
	}

	/**
	 * Show premium block page for unauthorized access.
	 */
	private function show_access_denied_page() {
		status_header( 403 );
		nocache_headers();
		?>
		<!DOCTYPE html>
		<html lang="id">
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title>Akses Ditolak – Undangan Privat</title>
			<link rel="preconnect" href="https://fonts.googleapis.com">
			<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
			<style>
				body {
					font-family: 'Inter', sans-serif;
					background: #f8fafc;
					color: #1e293b;
					display: flex;
					align-items: center;
					justify-content: center;
					min-height: 100vh;
					margin: 0;
					padding: 24px;
					box-sizing: border-box;
				}
				.card {
					background: white;
					border-radius: 16px;
					padding: 40px 32px;
					max-width: 480px;
					width: 100%;
					text-align: center;
					box-shadow: 0 10px 30px rgba(0,0,0,0.02);
					border: 1px solid #e2e8f0;
				}
				.icon {
					font-size: 48px;
					margin-bottom: 20px;
				}
				h1 {
					font-size: 20px;
					font-weight: 700;
					margin: 0 0 12px 0;
					color: #0f172a;
				}
				p {
					font-size: 14px;
					line-height: 1.6;
					color: #64748b;
					margin: 0 0 24px 0;
				}
				.btn {
					display: inline-block;
					background: #7c3aed;
					color: white;
					text-decoration: none;
					padding: 12px 24px;
					border-radius: 8px;
					font-size: 14px;
					font-weight: 600;
					transition: background 0.15s;
				}
				.btn:hover {
					background: #6d28d9;
				}
			</style>
		</head>
		<body>
			<div class="card">
				<div class="icon">🔒</div>
				<h1>Undangan Bersifat Privat</h1>
				<p>Halaman ini hanya dapat diakses menggunakan tautan undangan resmi bertoken unik yang Anda terima dari pengantin.</p>
				<a href="<?php echo esc_url( home_url('/') ); ?>" class="btn">Kembali ke Beranda</a>
			</div>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Injects a script to populate and make the name fields readonly if a valid guest token is provided in the URL.
	 */
	public function inject_readonly_guest_name_script() {
		// Only run on front-end singular invitation page views
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( empty( $token ) || ! preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			return;
		}

		$guest = ( new WWG_Guest() )->get_by_token( $token );
		if ( ! $guest ) {
			return;
		}

		$guest_name = esc_js( $guest->guest_name );
		$has_submitted = ( ! empty( $guest->attendance ) || ! empty( $guest->message ) ) ? 'true' : 'false';
		?>
		<script type="text/javascript">
		document.addEventListener("DOMContentLoaded", function() {
			var guestName = "<?php echo $guest_name; ?>";
			if (!guestName) return;

			var hasSubmitted = <?php echo $has_submitted; ?>;

			// Function to find and lock name fields
			function lockNameFields() {
				var inputs = document.querySelectorAll("input[type='text'], input[type='hidden'], textarea");
				inputs.forEach(function(field) {
					var id = (field.id || '').toLowerCase();
					var name = (field.name || '').toLowerCase();
					var placeholder = (field.getAttribute('placeholder') || '').toLowerCase();
					
					// Match name, nama, rsvp_kit_name, etc.
					if (id.includes('nama') || id.includes('name') || 
						name.includes('nama') || name.includes('name') || 
						placeholder.includes('nama') || placeholder.includes('name') ||
						name.includes('rsvp_kit_name') || id.includes('rsvp_kit_name')) {
						
						// Auto-fill field with guest name
						field.value = guestName;
						
						// If text field, make it readonly and visually disabled-like
						if (field.type === 'text' || field.tagName.toLowerCase() === 'textarea') {
							field.setAttribute('readonly', 'readonly');
							field.style.backgroundColor = '#f3f4f6';
							field.style.color = '#374151';
							field.style.cursor = 'not-allowed';
							// Prevent user modification attempts
							field.addEventListener('keydown', function(e) {
								if (e.key !== 'Tab') {
									e.preventDefault();
								}
							});
						}
					}
				});
			}

			// Function to hide/replace RSVP form if guest has already submitted
			function hideRsvpForms() {
				if (!hasSubmitted) return;

				var forms = document.querySelectorAll("form");
				forms.forEach(function(form) {
					// Ignore admin bar and search forms
					if (form.id === 'adminbarsearch' || form.getAttribute('role') === 'search') {
						return;
					}

					var isRsvpForm = false;
					var inputs = form.querySelectorAll("input, textarea, select");
					inputs.forEach(function(input) {
						var id = (input.id || '').toLowerCase();
						var name = (input.name || '').toLowerCase();
						var placeholder = (input.getAttribute('placeholder') || '').toLowerCase();

						if (id.includes('kehadiran') || id.includes('rsvp') || id.includes('attendance') || id.includes('konfirmasi') || id.includes('hadir') ||
							name.includes('kehadiran') || name.includes('rsvp') || name.includes('attendance') || name.includes('konfirmasi') || name.includes('hadir') ||
							id.includes('ucapan') || id.includes('pesan') || id.includes('message') || id.includes('wish') || id.includes('doa') || id.includes('restu') ||
							name.includes('ucapan') || name.includes('pesan') || name.includes('message') || name.includes('wish') || name.includes('doa') || name.includes('restu')) {
							isRsvpForm = true;
						}
					});

					if (isRsvpForm) {
						form.innerHTML = `
							<div style="padding: 24px; border: 1px solid #a7f3d0; background: #ecfdf5; color: #065f46; border-radius: 16px; text-align: center; font-family: inherit; box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin: 20px auto; max-width: 520px;">
								<div style="font-size: 32px; margin-bottom: 12px;">✅</div>
								<h3 style="margin: 0 0 8px; font-size: 18px; font-weight: 700; color: #047857;">Konfirmasi Tersimpan</h3>
								<p style="margin: 0; font-size: 14px; color: #065f46; line-height: 1.5;">Halo <strong>${guestName}</strong>, Anda sudah mengirimkan konfirmasi kehadiran / ucapan sebelumnya. Terima kasih!</p>
							</div>
						`;
					}
				});
			}

			// Run immediately and after a short delay to account for dynamic builders
			lockNameFields();
			hideRsvpForms();
			setTimeout(function() {
				lockNameFields();
				hideRsvpForms();
			}, 500);
			setTimeout(function() {
				lockNameFields();
				hideRsvpForms();
			}, 1500);
		});
		</script>
		<?php
	}

	public function ajax_wa_connect() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );

		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

		$session_id = 'wwg_session_' . $invitation_id;
		$res = WWG_WhatsApp_API::connect_session( $session_id, $invitation_id );

		// Jika error karena koneksi jaringan, tetap return success.
		// JS akan start polling dan mendapatkan QR jika sesi sudah ada di server.
		if ( is_wp_error( $res ) ) {
			$err_msg = $res->get_error_message();
			// Hanya blokir jika bukan network error (mis: auth error)
			$is_network_error = (
				strpos( $err_msg, 'jaringan' ) !== false ||
				strpos( $err_msg, 'cURL' ) !== false ||
				strpos( $err_msg, 'Could not resolve' ) !== false ||
				strpos( $err_msg, 'Connection refused' ) !== false ||
				strpos( $err_msg, 'timed out' ) !== false
			);
			if ( ! $is_network_error ) {
				wp_send_json_error( $err_msg );
			}
			// Network error: biarkan JS lanjut polling
			wp_send_json_success( array( 'warning' => $err_msg, 'polling' => true ) );
		}

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $invitation_id );

		wp_send_json_success( $res );
	}

	public function ajax_wa_get_qr() {
		$this->check_auth();

		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

		$session_id = 'wwg_session_' . $invitation_id;
		$res = WWG_WhatsApp_API::get_qr_code( $session_id );

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $invitation_id );

		wp_send_json_success( $res );
	}

	public function ajax_wa_get_status() {
		$this->check_auth();

		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

		$session_id = 'wwg_session_' . $invitation_id;
		$res = WWG_WhatsApp_API::get_session_status( $session_id );

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $invitation_id );

		wp_send_json_success( $res );
	}

	public function ajax_wa_disconnect() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );

		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

		$session_id = 'wwg_session_' . $invitation_id;

		// Best-effort: coba disconnect dari API, tapi jangan blokir jika gagal.
		// Network error = API tidak bisa direach, tapi sesi lokal tetap harus dihapus.
		WWG_WhatsApp_API::delete_session( $session_id );

		// Selalu hapus data sesi lokal
		delete_option( 'wwg_wa_session_last_active_' . $invitation_id );

		wp_send_json_success( array( 'message' => 'Sesi WhatsApp berhasil diputuskan.' ) );
	}

	public function ajax_wa_get_contacts() {
		$this->check_auth();

		$invitation_id = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
		$search        = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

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

	public function ajax_wa_send_single() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );

		$guest_id = isset( $_POST['guest_id'] ) ? absint( $_POST['guest_id'] ) : 0;
		if ( ! $guest_id ) { wp_send_json_error( 'ID tamu tidak valid' ); }

		$guest_model = new WWG_Guest();
		$guest = $guest_model->get_by_id( $guest_id );
		if ( ! $guest ) { wp_send_json_error( 'Tamu tidak ditemukan' ); }
		$this->check_invitation_ownership( $guest->invitation_id );

		$inv = ( new WWG_Invitation() )->get_by_id( $guest->invitation_id );
		if ( ! $inv ) { wp_send_json_error( 'Undangan tidak ditemukan' ); }

		$session_id = 'wwg_session_' . $inv->id;

		$phone = isset( $guest->phone ) ? trim( $guest->phone ) : '';
		if ( empty( $phone ) ) {
			wp_send_json_error( 'Nomor HP tamu tidak ditemukan. Silakan edit tamu untuk menambahkan nomor HP.' );
		}

		$template = isset( $inv->message_template ) ? $inv->message_template : '';
		if ( empty( $template ) ) {
			$template = "Halo [nama], kami mengundang Anda ke pernikahan kami. Link undangan: [link-undangan]";
		}

		$base_url = rtrim( $inv->base_url, '/' ) . '/';
		$link = $base_url . '?to=' . $guest->token;

		$message = str_replace(
			array( '[nama]', '[nama-pengantin]', '[link-undangan]' ),
			array( $guest->guest_name, $inv->couple_name, $link ),
			$template
		);

		$phone_clean = preg_replace( '/[^0-9]/', '', $phone );
		if ( substr( $phone_clean, 0, 2 ) === '08' ) {
			$phone_clean = '628' . substr( $phone_clean, 2 );
		}

		if ( empty( $phone_clean ) ) {
			wp_send_json_error( 'Nomor HP tidak valid (hanya boleh angka).' );
		}

		if ( ! WWG_WhatsApp_API::check_daily_limit() ) {
			wp_send_json_error( 'Batas pengiriman harian (100 pesan) telah tercapai. Silakan tunggu hingga besok untuk mengirim kembali.' );
		}

		$body = array(
			'sessionId' => $session_id,
			'chatId'    => $phone_clean,
			'message'   => $message,
		);

		$res = WWG_WhatsApp_API::request( 'api/whatsapp/chats/send-text', 'POST', $body );

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}

		// Strictly check if the gateway returned success => false
		if ( is_array( $res ) && isset( $res['success'] ) && ! $res['success'] ) {
			$err_msg = isset( $res['message'] ) ? $res['message'] : 'Gagal mengirim pesan (status success false)';
			wp_send_json_error( $err_msg );
		}

		// Success, increment daily send count
		WWG_WhatsApp_API::increment_daily_count();

		// Touch session activity
		WWG_WhatsApp_API::touch_session( $inv->id );

		$guest_model->update_sent_status( $guest_id, 1 );

		wp_send_json_success( array(
			'message' => 'Pesan berhasil dikirim ke ' . $guest->guest_name,
			'res'     => $res,
		) );
	}

	public function ajax_wa_import_contacts() {
		$this->check_auth();
		$this->check_nonce( 'wwg_panel_nonce' );

		$invitation_id = isset( $_POST['invitation_id'] ) ? absint( $_POST['invitation_id'] ) : 0;
		if ( ! $invitation_id ) { wp_send_json_error( 'ID tidak valid' ); }
		$this->check_invitation_ownership( $invitation_id );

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
