<?php
/**
 * Kelas untuk manajemen database RSVP Wedding
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_DB {

    /**
     * Buat/upgrade tabel database saat plugin diaktifkan
     */
    public static function create_table() {
        global $wpdb;

        $table_name      = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            nama            VARCHAR(100)        NOT NULL,
            ucapan          TEXT                NOT NULL,
            kehadiran       VARCHAR(20)         NOT NULL,
            invitation_slug VARCHAR(120)        NOT NULL DEFAULT '',
            ip_address      VARCHAR(45)         NOT NULL DEFAULT '',
            created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY created_at (created_at),
            KEY invitation_slug (invitation_slug),
            KEY kehadiran (kehadiran)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'rsvp_wedding_db_version', RSVP_WEDDING_VERSION );
    }

    /**
     * Upgrade tabel saat plugin di-load.
     */
    public static function maybe_upgrade() {
        self::create_table();
    }

    /**
     * Tambah entri RSVP baru.
     *
     * @param string $nama
     * @param string $ucapan
     * @param string $kehadiran
     * @param string $invitation_slug
     * @return int|false
     */
    public static function insert_entry( $nama, $ucapan, $kehadiran, $invitation_slug = '' ) {
        global $wpdb;

        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;

        $allowed_kehadiran = array( 'hadir', 'tidak_hadir', 'ragu_ragu' );
        if ( ! in_array( $kehadiran, $allowed_kehadiran, true ) ) {
            return false;
        }

        $result = $wpdb->insert(
            $table_name,
            array(
                'nama'            => sanitize_text_field( $nama ),
                'ucapan'          => sanitize_textarea_field( $ucapan ),
                'kehadiran'       => sanitize_key( $kehadiran ),
                'invitation_slug' => sanitize_title( $invitation_slug ),
                'ip_address'      => self::get_client_ip(),
                'created_at'      => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( false === $result ) {
            return false;
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Ambil semua entri RSVP (admin).
     *
     * @param array $args
     * @return array
     */
    public static function get_entries( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'orderby'         => 'created_at',
            'order'           => 'DESC',
            'limit'           => 100,
            'offset'          => 0,
            'invitation_slug' => '',
        );

        $args       = wp_parse_args( $args, $defaults );
        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;

        $allowed_orderby = array( 'id', 'nama', 'kehadiran', 'created_at', 'invitation_slug' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
        $limit           = absint( $args['limit'] );
        $offset          = absint( $args['offset'] );
        $slug            = sanitize_title( $args['invitation_slug'] );

        if ( '' !== $slug ) {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table_name} WHERE invitation_slug = %s ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
                    $slug,
                    $limit,
                    $offset
                ),
                ARRAY_A
            );
        } else {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table_name} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
                    $limit,
                    $offset
                ),
                ARRAY_A
            );
        }

        return $results ? $results : array();
    }

    /**
     * Ambil entri untuk frontend/review.
     *
     * @param int    $limit
     * @param string $invitation_slug
     * @return array
     */
    public static function get_public_entries( $limit = 500, $invitation_slug = '' ) {
        global $wpdb;

        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $limit      = absint( $limit );
        $slug       = sanitize_title( $invitation_slug );

        if ( '' !== $slug ) {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, nama, ucapan, kehadiran, invitation_slug, created_at FROM {$table_name} WHERE invitation_slug = %s ORDER BY created_at DESC LIMIT %d",
                    $slug,
                    $limit
                ),
                ARRAY_A
            );
        } else {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, nama, ucapan, kehadiran, invitation_slug, created_at FROM {$table_name} ORDER BY created_at DESC LIMIT %d",
                    $limit
                ),
                ARRAY_A
            );
        }

        return $results ? $results : array();
    }

    public static function delete_entry( $id ) {
        global $wpdb;

        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $id         = absint( $id );

        if ( $id <= 0 ) {
            return false;
        }

        $result = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );
        return false !== $result;
    }

    public static function delete_all_entries() {
        global $wpdb;
        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $result     = $wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return false !== $result;
    }

    /**
     * Hitung total entri.
     *
     * @param string $invitation_slug
     * @return int
     */
    public static function count_entries( $invitation_slug = '' ) {
        global $wpdb;

        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $slug       = sanitize_title( $invitation_slug );

        if ( '' !== $slug ) {
            return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE invitation_slug = %s", $slug ) );
        }

        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Hitung berdasarkan status kehadiran.
     *
     * @param string $invitation_slug
     * @return array
     */
    public static function count_by_kehadiran( $invitation_slug = '' ) {
        global $wpdb;

        $table_name = $wpdb->prefix . RSVP_WEDDING_TABLE;
        $slug       = sanitize_title( $invitation_slug );

        if ( '' !== $slug ) {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT kehadiran, COUNT(*) as total FROM {$table_name} WHERE invitation_slug = %s GROUP BY kehadiran",
                    $slug
                ),
                ARRAY_A
            );
        } else {
            $results = $wpdb->get_results(
                "SELECT kehadiran, COUNT(*) as total FROM {$table_name} GROUP BY kehadiran", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                ARRAY_A
            );
        }

        $counts = array(
            'hadir'       => 0,
            'tidak_hadir' => 0,
            'ragu_ragu'   => 0,
        );

        if ( $results ) {
            foreach ( $results as $row ) {
                if ( isset( $counts[ $row['kehadiran'] ] ) ) {
                    $counts[ $row['kehadiran'] ] = (int) $row['total'];
                }
            }
        }

        return $counts;
    }

    private static function get_client_ip() {
        $ip = '';

        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $parts = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] );
            $ip    = trim( $parts[0] );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            $ip = '';
        }

        return sanitize_text_field( $ip );
    }
}
