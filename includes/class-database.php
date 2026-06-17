<?php
/**
 * Database handler – installs and manages custom tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WWG_Database' ) ) :

class WWG_Database {

	public static function install() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// ── Table: Invitations ────────────────────────────────────────────
		$tbl_inv = $wpdb->prefix . 'wwg_invitations';
		$sql_inv = "CREATE TABLE {$tbl_inv} (
  id mediumint(9) NOT NULL AUTO_INCREMENT,
  couple_name varchar(255) NOT NULL DEFAULT '',
  slug varchar(100) NOT NULL DEFAULT '',
  base_url varchar(500) NOT NULL DEFAULT '',
  message_template text NOT NULL,
  created_by bigint(20) NOT NULL DEFAULT 0,
  created_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) {$charset_collate};";

		// ── Table: Guests ─────────────────────────────────────────────────
		$tbl_guests = $wpdb->prefix . 'wwg_guests';
		$sql_guests = "CREATE TABLE {$tbl_guests} (
  id mediumint(9) NOT NULL AUTO_INCREMENT,
  invitation_id mediumint(9) NOT NULL DEFAULT 0,
  guest_name varchar(255) NOT NULL DEFAULT '',
  token varchar(12) NOT NULL DEFAULT '',
  phone varchar(50) DEFAULT NULL,
  is_sent tinyint(1) NOT NULL DEFAULT 0,
  attendance varchar(50) DEFAULT NULL,
  message text DEFAULT NULL,
  created_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY invitation_id (invitation_id)
) {$charset_collate};";

		dbDelta( $sql_inv );
		dbDelta( $sql_guests );

		update_option( 'wwg_db_version', WWG_VERSION );
	}

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'wwg_' . $name;
	}
}

endif;
