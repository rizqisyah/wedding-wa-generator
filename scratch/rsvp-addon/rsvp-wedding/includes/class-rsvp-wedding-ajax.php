<?php
/**
 * Kelas AJAX Handler untuk RSVP Wedding
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Ajax {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_rsvp_wedding_submit', array( $this, 'handle_submit' ) );
        add_action( 'wp_ajax_nopriv_rsvp_wedding_submit', array( $this, 'handle_submit' ) );
        add_action( 'wp_ajax_rsvp_wedding_delete', array( $this, 'handle_delete' ) );
        add_action( 'wp_ajax_rsvp_wedding_delete_all', array( $this, 'handle_delete_all' ) );
    }

    public function handle_submit() {
        if ( ! check_ajax_referer( 'rsvp_wedding_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Permintaan tidak valid. Silakan muat ulang halaman.', 'rsvp-wedding' ) ), 403 );
        }

        $nama            = isset( $_POST['nama'] ) ? sanitize_text_field( wp_unslash( $_POST['nama'] ) ) : '';
        $ucapan          = isset( $_POST['ucapan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ucapan'] ) ) : '';
        $kehadiran       = isset( $_POST['kehadiran'] ) ? sanitize_key( wp_unslash( $_POST['kehadiran'] ) ) : '';
        $invitation_slug = isset( $_POST['invitation_slug'] ) ? sanitize_title( wp_unslash( $_POST['invitation_slug'] ) ) : '';

        $errors = array();

        if ( empty( $nama ) ) {
            $errors[] = __( 'Nama tidak boleh kosong.', 'rsvp-wedding' );
        } elseif ( mb_strlen( $nama ) > 100 ) {
            $errors[] = __( 'Nama terlalu panjang (maksimal 100 karakter).', 'rsvp-wedding' );
        }

        if ( empty( $ucapan ) ) {
            $errors[] = __( 'Ucapan tidak boleh kosong.', 'rsvp-wedding' );
        } elseif ( mb_strlen( $ucapan ) > 1000 ) {
            $errors[] = __( 'Ucapan terlalu panjang (maksimal 1000 karakter).', 'rsvp-wedding' );
        }

        $allowed_kehadiran = array( 'hadir', 'tidak_hadir', 'ragu_ragu' );
        if ( empty( $kehadiran ) || ! in_array( $kehadiran, $allowed_kehadiran, true ) ) {
            $errors[] = __( 'Pilihan kehadiran tidak valid.', 'rsvp-wedding' );
        }

        if ( ! empty( $errors ) ) {
            wp_send_json_error( array( 'message' => implode( ' ', $errors ) ), 422 );
        }

        $insert_id = RSVP_Wedding_DB::insert_entry( $nama, $ucapan, $kehadiran, $invitation_slug );

        if ( false === $insert_id || $insert_id <= 0 ) {
            wp_send_json_error( array( 'message' => __( 'Gagal menyimpan RSVP. Silakan coba lagi.', 'rsvp-wedding' ) ), 500 );
        }

        $entry = array(
            'id'              => $insert_id,
            'nama'            => $nama,
            'ucapan'          => $ucapan,
            'kehadiran'       => $kehadiran,
            'invitation_slug' => $invitation_slug,
            'created_at'      => current_time( 'mysql' ),
        );

        $shortcode = RSVP_Wedding_Shortcode::get_instance();
        $html      = $shortcode->render_ucapan_item( $entry );
        $total     = RSVP_Wedding_DB::count_entries( $invitation_slug );

        wp_send_json_success(
            array(
                'message' => __( 'RSVP berhasil dikirim! Terima kasih 🌸', 'rsvp-wedding' ),
                'html'    => $html,
                'total'   => $total,
            )
        );
    }

    public function handle_delete() {
        if ( ! check_ajax_referer( 'rsvp_wedding_admin_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Permintaan tidak valid.' ), 403 );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Akses ditolak.' ), 403 );
        }

        $id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $result = RSVP_Wedding_DB::delete_entry( $id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => 'Entri berhasil dihapus.', 'id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => 'Gagal menghapus entri.' ) );
        }
    }

    public function handle_delete_all() {
        if ( ! check_ajax_referer( 'rsvp_wedding_admin_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Permintaan tidak valid.' ), 403 );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Akses ditolak.' ), 403 );
        }

        $result = RSVP_Wedding_DB::delete_all_entries();

        if ( $result ) {
            wp_send_json_success( array( 'message' => 'Semua entri RSVP berhasil dihapus.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Gagal menghapus semua entri.' ) );
        }
    }
}
