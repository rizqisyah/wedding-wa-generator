<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Invitation' ) ) :

class WWG_Invitation {

	private $table;

	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 'wwg_invitations';
	}

	public function get_all( $user_id = 0 ) {
		global $wpdb;
		$tbl_guests = $wpdb->prefix . 'wwg_guests';
		if ( $user_id > 0 ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT i.*, ( SELECT COUNT(*) FROM {$tbl_guests} g WHERE g.invitation_id = i.id ) AS guest_count
					 FROM {$this->table} i WHERE i.created_by = %d ORDER BY i.created_at DESC",
					intval( $user_id )
				)
			);
		}
		return $wpdb->get_results(
			"SELECT i.*, ( SELECT COUNT(*) FROM {$tbl_guests} g WHERE g.invitation_id = i.id ) AS guest_count
			 FROM {$this->table} i ORDER BY i.created_at DESC"
		);
	}

	public function get_by_id( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", intval( $id ) ) );
	}

	public function get_by_slug( $slug ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE slug = %s", $slug ) );
	}

	public function create( $data ) {
		global $wpdb;
		$wpdb->insert(
			$this->table,
			array(
				'couple_name'      => sanitize_text_field( $data['couple_name'] ),
				'slug'             => sanitize_title( $data['slug'] ),
				'base_url'         => esc_url_raw( $data['base_url'] ),
				'message_template' => isset( $data['message_template'] ) ? sanitize_textarea_field( $data['message_template'] ) : '',
				'created_by'       => get_current_user_id(),
				'created_at'       => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	public function update( $id, $data ) {
		global $wpdb;
		return $wpdb->update(
			$this->table,
			array(
				'couple_name'      => sanitize_text_field( $data['couple_name'] ),
				'slug'             => sanitize_title( $data['slug'] ),
				'base_url'         => esc_url_raw( $data['base_url'] ),
				'message_template' => isset( $data['message_template'] ) ? sanitize_textarea_field( $data['message_template'] ) : '',
			),
			array( 'id' => intval( $id ) ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	public function delete( $id ) {
		global $wpdb;
		$tbl_guests = $wpdb->prefix . 'wwg_guests';
		$wpdb->delete( $tbl_guests, array( 'invitation_id' => intval( $id ) ), array( '%d' ) );
		return $wpdb->delete( $this->table, array( 'id' => intval( $id ) ), array( '%d' ) );
	}

	public function slug_exists( $slug, $exclude_id = 0 ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$this->table} WHERE slug = %s AND id != %d", $slug, intval( $exclude_id ) )
		) > 0;
	}
}

endif;
