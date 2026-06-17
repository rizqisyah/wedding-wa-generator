<?php
/**
 * Shortcodes – no Elementor dependency whatsoever.
 * Works with Gutenberg, Classic Editor, Elementor, Divi, any page builder.
 *
 * [wwg_guest_name]              → nama tamu dari URL ?to=TOKEN
 * [wwg_couple_name slug="slug"] → nama pasangan pengantin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WWG_Shortcodes' ) ) :

class WWG_Shortcodes {

	public function __construct() {
		add_shortcode( 'wwg_guest_name',  array( $this, 'guest_name' ) );
		add_shortcode( 'wwg_couple_name', array( $this, 'couple_name' ) );
		add_shortcode( 'rsvp_kit',        array( $this, 'rsvp_kit_override' ) );

		// Hijack RSVP Wedding AJAX submissions to sync with our guests list and block duplicate submissions
		add_action( 'wp_ajax_rsvp_wedding_submit',        array( $this, 'rsvp_wedding_ajax_hijack' ), 5 );
		add_action( 'wp_ajax_nopriv_rsvp_wedding_submit', array( $this, 'rsvp_wedding_ajax_hijack' ), 5 );
	}

	/**
	 * [wwg_guest_name default="Tamu Undangan"]
	 * Menampilkan nama tamu berdasarkan token di URL (?to=TOKEN)
	 */
	public function guest_name( $atts ) {
		$atts  = shortcode_atts( array( 'default' => 'Tamu Undangan' ), $atts, 'wwg_guest_name' );
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

		if ( empty( $token ) || ! preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			return esc_html( $atts['default'] );
		}

		$guest = ( new WWG_Guest() )->get_by_token( $token );
		return $guest ? esc_html( $guest->guest_name ) : esc_html( $atts['default'] );
	}

	/**
	 * [wwg_couple_name default="Pengantin" slug=""]
	 * Menampilkan nama pasangan pengantin
	 */
	public function couple_name( $atts ) {
		$atts = shortcode_atts( array( 'default' => 'Pengantin', 'slug' => '' ), $atts, 'wwg_couple_name' );

		// 1. Dari atribut slug
		if ( ! empty( $atts['slug'] ) ) {
			$inv = ( new WWG_Invitation() )->get_by_slug( sanitize_title( $atts['slug'] ) );
			if ( $inv ) {
				return esc_html( $inv->couple_name );
			}
		}

		// 2. Dari token URL
		$token = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$guest = ( new WWG_Guest() )->get_by_token( $token );
			if ( $guest ) {
				$inv = ( new WWG_Invitation() )->get_by_id( $guest->invitation_id );
				if ( $inv ) {
					return esc_html( $inv->couple_name );
				}
			}
		}

		// 3. Dari slug halaman saat ini
		global $post;
		if ( is_a( $post, 'WP_Post' ) && ! empty( $post->post_name ) ) {
			$inv = ( new WWG_Invitation() )->get_by_slug( $post->post_name );
			if ( $inv ) {
				return esc_html( $inv->couple_name );
			}
		}

		return esc_html( $atts['default'] );
	}

	/**
	 * [rsvp_kit]
	 * Override RSVP Kit shortcode to support token lookup in Wedding WA Generator
	 */
	public function rsvp_kit_override( $atts ) {
		global $wpdb;

		$message = '';
		$message_type = '';

		// 1. Get raw ?to parameter from URL
		$to_param = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

		$guest = null;
		$guest_name = '';

		// 2. Check if the ?to parameter is a 12-char token
		if ( ! empty( $to_param ) && preg_match( '/^[0-9a-f]{12}$/', $to_param ) ) {
			$guest = ( new WWG_Guest() )->get_by_token( $to_param );
			if ( $guest ) {
				$guest_name = $guest->guest_name;
			} else {
				// Fallback if token is 12-chars but not found in DB
				$guest_name = $to_param;
			}
		} else {
			// Fallback: treat ?to= as the literal guest name (default RSVP Kit behavior)
			$guest_name = $to_param;
		}

		// 3. Handle Form Submission
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['rsvp_kit_submit'] ) ) {
			if ( ! $guest ) {
				$posted_token = isset( $_POST['rsvp_kit_token'] ) ? sanitize_text_field( wp_unslash( $_POST['rsvp_kit_token'] ) ) : '';
				if ( ! empty( $posted_token ) && preg_match( '/^[0-9a-f]{12}$/', $posted_token ) ) {
					$guest = ( new WWG_Guest() )->get_by_token( $posted_token );
					if ( $guest ) {
						$guest_name = $guest->guest_name;
					}
				}
			}

			// Fallback guest lookup by name if token not found/provided
			if ( ! $guest ) {
				global $post;
				$invitation_id = 0;
				if ( is_a( $post, 'WP_Post' ) && ! empty( $post->post_name ) ) {
					$inv = ( new WWG_Invitation() )->get_by_slug( $post->post_name );
					if ( $inv ) {
						$invitation_id = $inv->id;
					}
				}
				if ( $invitation_id > 0 ) {
					$posted_name = isset( $_POST['rsvp_kit_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rsvp_kit_name'] ) ) : '';
					$g_id = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM {$wpdb->prefix}wwg_guests WHERE invitation_id = %d AND LOWER(TRIM(guest_name)) = LOWER(%s)",
							intval( $invitation_id ),
							trim( $posted_name )
						)
					);
					if ( $g_id ) {
						$guest = ( new WWG_Guest() )->get_by_id( $g_id );
					}
				}
			}

			$existing_att = ( $guest && isset( $guest->attendance ) ) ? trim( $guest->attendance ) : '';
			$existing_msg = ( $guest && isset( $guest->message ) ) ? trim( $guest->message ) : '';
			if ( ! empty( $existing_att ) || ! empty( $existing_msg ) ) {
				$message = 'Anda sudah mengirimkan konfirmasi kehadiran / ucapan sebelumnya.';
				$message_type = 'error';
			} elseif ( ! isset( $_POST['rsvp_kit_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rsvp_kit_nonce'] ) ), 'rsvp_kit_submit' ) ) {
				$message = 'Sesi tidak valid. Silakan refresh halaman lalu coba lagi.';
				$message_type = 'error';
			} else {
				$posted_name = isset( $_POST['rsvp_kit_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rsvp_kit_name'] ) ) : '';
				$attendance = isset( $_POST['rsvp_kit_attendance'] ) ? sanitize_text_field( wp_unslash( $_POST['rsvp_kit_attendance'] ) ) : '';

				if ( $posted_name === '' ) {
					$message = 'Nama tidak ditemukan. Pastikan link memakai parameter ?to=TOKEN atau ?to=NamaTamu.';
					$message_type = 'error';
				} elseif ( ! in_array( $attendance, array( 'hadir', 'tidak_hadir' ), true ) ) {
					$message = 'Pilih status kehadiran terlebih dahulu.';
					$message_type = 'error';
				} else {
					// A. Update Wedding WA Generator table if guest was identified by token
					if ( $guest ) {
						$tbl_guests = $wpdb->prefix . 'wwg_guests';
						$result = $wpdb->update(
							$tbl_guests,
							array( 'attendance' => $attendance ),
							array( 'id' => intval( $guest->id ) ),
							array( '%s' ),
							array( '%d' )
						);
						
						// Log result
						$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
						@file_put_contents( $log_file, "RSVP Kit POST: Guest found (ID: " . $guest->id . "). Update result: " . var_export($result, true) . ". DB Error: " . $wpdb->last_error . "\n", FILE_APPEND );
					} else {
						// Fallback: If no token was matched but the posted name matches a guest in this invitation by name, update their attendance
						global $post;
						$invitation_id = 0;
						if ( is_a( $post, 'WP_Post' ) && ! empty( $post->post_name ) ) {
							$inv = ( new WWG_Invitation() )->get_by_slug( $post->post_name );
							if ( $inv ) {
								$invitation_id = $inv->id;
							}
						}

						if ( $invitation_id > 0 ) {
							$exists = $wpdb->get_var(
								$wpdb->prepare(
									"SELECT id FROM {$wpdb->prefix}wwg_guests WHERE invitation_id = %d AND LOWER(TRIM(guest_name)) = LOWER(%s)",
									intval( $invitation_id ),
									trim( $posted_name )
								)
							);
							if ( $exists ) {
								$wpdb->update(
									$wpdb->prefix . 'wwg_guests',
									array( 'attendance' => $attendance ),
									array( 'id' => intval( $exists ) ),
									array( '%s' ),
									array( '%d' )
								);
							}
						}
					}

					// B. Insert/Save to RSVP Kit's custom table if RSVP Kit is active and table exists
					$rsvp_kit_table = $wpdb->prefix . 'rsvp_kit_responses';
					$wpdb->suppress_errors();
					$table_exists = ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $rsvp_kit_table ) ) === $rsvp_kit_table );
					$wpdb->suppress_errors( false );

					if ( $table_exists ) {
						$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
						$page_url = esc_url_raw( ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) . sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );

						$wpdb->insert(
							$rsvp_kit_table,
							array(
								'guest_name' => $posted_name,
								'attendance' => $attendance,
								'page_url'   => $page_url,
								'user_ip'    => $ip,
								'created_at' => current_time( 'mysql' ),
							),
							array( '%s', '%s', '%s', '%s', '%s' )
						);
					}

					$message = 'Terima kasih, RSVP Anda sudah tersimpan.';
					$message_type = 'success';
					$guest_name = $posted_name;
				}
			}
		}

		ob_start();
		?>
		<style>
			.rsvp-kit-wrap{max-width:520px;margin:24px auto;padding:24px;border:1px solid #e5e7eb;border-radius:16px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.06);font-family:inherit}
			.rsvp-kit-title{margin:0 0 12px;font-size:24px;font-weight:700;text-align:center}
			.rsvp-kit-name{margin:0 0 20px;text-align:center;font-size:18px}
			.rsvp-kit-options{display:grid;gap:12px;margin:18px 0}
			.rsvp-kit-option{display:flex;align-items:center;gap:10px;padding:14px;border:1px solid #d1d5db;border-radius:12px;cursor:pointer}
			.rsvp-kit-option input{margin:0}
			.rsvp-kit-button{width:100%;padding:14px 18px;border:0;border-radius:12px;background:#111827;color:#fff;font-weight:700;cursor:pointer}
			.rsvp-kit-alert{padding:12px 14px;border-radius:12px;margin-bottom:16px}
			.rsvp-kit-alert.success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
			.rsvp-kit-alert.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
			.rsvp-kit-muted{color:#6b7280;text-align:center}
		</style>
		<div class="rsvp-kit-wrap">
			<h3 class="rsvp-kit-title">Konfirmasi Kehadiran</h3>

			<?php if ( $message !== '' ) : ?>
				<div class="rsvp-kit-alert <?php echo esc_attr( $message_type ); ?>"><?php echo esc_html( $message ); ?></div>
			<?php endif; ?>

			<?php if ( $guest_name === '' ) : ?>
				<p class="rsvp-kit-muted">Nama tamu belum ditemukan. Gunakan link seperti:<br><code><?php echo esc_html( home_url( '/undangan/?to=Nama Tamu' ) ); ?></code></p>
			<?php elseif ( ! empty( $guest ) && ( ! empty( $guest->attendance ) || ! empty( $guest->message ) ) ) : ?>
				<p class="rsvp-kit-name">Halo, <strong><?php echo esc_html( $guest_name ); ?></strong></p>
				<p class="rsvp-kit-muted" style="text-align:center;">Anda sudah pernah mengirimkan konfirmasi kehadiran / ucapan sebelumnya. Terima kasih!</p>
			<?php else : ?>
				<p class="rsvp-kit-name">Halo, <strong><?php echo esc_html( $guest_name ); ?></strong></p>
				<form method="post">
					<?php wp_nonce_field( 'rsvp_kit_submit', 'rsvp_kit_nonce' ); ?>
					<input type="hidden" name="rsvp_kit_name" value="<?php echo esc_attr( $guest_name ); ?>">
					<input type="hidden" name="rsvp_kit_token" value="<?php echo esc_attr( $to_param ); ?>">

					<div class="rsvp-kit-options">
						<label class="rsvp-kit-option">
							<input type="radio" name="rsvp_kit_attendance" value="hadir" required>
							<span>Hadir</span>
						</label>
						<label class="rsvp-kit-option">
							<input type="radio" name="rsvp_kit_attendance" value="tidak_hadir" required>
							<span>Tidak Hadir</span>
						</label>
					</div>

					<button class="rsvp-kit-button" type="submit" name="rsvp_kit_submit" value="1">Kirim RSVP</button>
				</form>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Hijack RSVP Wedding submissions to sync with our database and prevent double submissions
	 */
	public function rsvp_wedding_ajax_hijack() {
		// Verify nonce
		if ( ! check_ajax_referer( 'rsvp_wedding_nonce', 'nonce', false ) ) {
			return; // Let original handler deal with security check
		}

		$nama            = isset( $_POST['nama'] ) ? sanitize_text_field( wp_unslash( $_POST['nama'] ) ) : '';
		$ucapan          = isset( $_POST['ucapan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ucapan'] ) ) : '';
		$kehadiran       = isset( $_POST['kehadiran'] ) ? sanitize_key( wp_unslash( $_POST['kehadiran'] ) ) : '';
		
		$inv_model = new WWG_Invitation();
		$guest_model = new WWG_Guest();
		$guest = null;
		$inv = null;

		// 1. Try to find guest by token in referer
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

		if ( ! empty( $token ) && preg_match( '/^[0-9a-f]{12}$/', $token ) ) {
			$g = $guest_model->get_by_token( $token );
			if ( $g ) {
				$guest = $g;
				$inv = $inv_model->get_by_id( $guest->invitation_id );
			}
		}

		// 2. If guest/invitation not found yet, detect invitation slug
		if ( ! $inv ) {
			$invitation_slug = isset( $_POST['invitation_slug'] ) ? sanitize_title( wp_unslash( $_POST['invitation_slug'] ) ) : '';

			// Referer fallback for invitation slug if empty
			if ( empty( $invitation_slug ) && $referrer ) {
				$parts = wp_parse_url( $referrer );
				
				// A. Try query param 'id'
				if ( isset( $parts['query'] ) ) {
					parse_str( $parts['query'], $query );
					if ( isset( $query['id'] ) ) {
						$invitation_slug = sanitize_title( $query['id'] );
					}
				}
				
				// B. Try path segments
				if ( empty( $invitation_slug ) && isset( $parts['path'] ) ) {
					$path = trim( $parts['path'], '/' );
					$segments = array_values( array_filter( explode( '/', $path ) ) );
					if ( ! empty( $segments ) ) {
						// Try to find if any segment is a valid slug
						foreach ( array_reverse( $segments ) as $segment ) {
							$seg_slug = sanitize_title( $segment );
							$temp_inv = $inv_model->get_by_slug( $seg_slug );
							if ( $temp_inv ) {
								$invitation_slug = $seg_slug;
								break;
							}
						}
						if ( empty( $invitation_slug ) ) {
							$invitation_slug = sanitize_title( end( $segments ) );
						}
					}
				}
			}

			if ( ! empty( $invitation_slug ) ) {
				$inv = $inv_model->get_by_slug( $invitation_slug );
			}
		}

		// If we still don't have an invitation, we cannot proceed
		if ( ! $inv ) {
			return; // Let original handler process
		}

		// 3. Fallback: Find guest by name under this invitation if not found by token
		if ( ! $guest && ! empty( $nama ) ) {
			global $wpdb;
			$tbl_guests = $wpdb->prefix . 'wwg_guests';
			$g_id = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$tbl_guests} WHERE invitation_id = %d AND LOWER(TRIM(guest_name)) = LOWER(%s)",
				intval( $inv->id ),
				trim( $nama )
			) );
			if ( $g_id ) {
				$guest = $guest_model->get_by_id( $g_id );
			}
		}

		// 4. Process RSVP
		if ( $guest ) {
			$existing_att = isset( $guest->attendance ) ? trim( $guest->attendance ) : '';
			$existing_msg = isset( $guest->message ) ? trim( $guest->message ) : '';
			
			if ( ! empty( $existing_att ) || ! empty( $existing_msg ) ) {
				wp_send_json_error( array( 'message' => 'Anda sudah mengirimkan konfirmasi kehadiran / ucapan sebelumnya.' ) );
			}

			// Update in our table
			global $wpdb;
			$tbl_guests = $wpdb->prefix . 'wwg_guests';
			$wpdb->update(
				$tbl_guests,
				array(
					'attendance' => $kehadiran,
					'message'    => $ucapan,
				),
				array( 'id' => intval( $guest->id ) ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// Guest not found in our list (maybe a walk-in or manual submission). 
			// Let's add them to our guest list so they show up in our dashboard!
			$guest_model->add( $inv->id, $nama, $kehadiran, $ucapan );
		}

		// Return nothing and let the original RSVP Wedding AJAX handler save to rsvp_wedding_entries and output response.
	}
}

endif;
