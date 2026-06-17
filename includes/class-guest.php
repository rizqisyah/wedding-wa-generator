<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WWG_Guest' ) ) :

class WWG_Guest {

	private $table;

	public function __construct() {
		global $wpdb;
		$this->table = $wpdb->prefix . 'wwg_guests';
	}

	public function get_by_invitation( $invitation_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$this->table} WHERE invitation_id = %d ORDER BY guest_name ASC", intval( $invitation_id ) )
		);
	}

	public function get_by_invitation_paginated( $invitation_id, $limit, $offset, $search = '' ) {
		global $wpdb;
		if ( ! empty( $search ) ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$this->table} WHERE invitation_id = %d AND guest_name LIKE %s ORDER BY guest_name ASC LIMIT %d OFFSET %d",
					intval( $invitation_id ),
					'%' . $wpdb->esc_like( $search ) . '%',
					intval( $limit ),
					intval( $offset )
				)
			);
		}
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table} WHERE invitation_id = %d ORDER BY guest_name ASC LIMIT %d OFFSET %d",
				intval( $invitation_id ),
				intval( $limit ),
				intval( $offset )
			)
		);
	}

	public function get_by_token( $token ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE token = %s", $token ) );
	}

	public function get_by_id( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", intval( $id ) ) );
	}

	public function count_by_invitation( $invitation_id, $search = '' ) {
		global $wpdb;
		if ( ! empty( $search ) ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$this->table} WHERE invitation_id = %d AND guest_name LIKE %s",
					intval( $invitation_id ),
					'%' . $wpdb->esc_like( $search ) . '%'
				)
			);
		}
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$this->table} WHERE invitation_id = %d", intval( $invitation_id ) )
		);
	}

	public function add( $invitation_id, $guest_name, $attendance = '', $message = '', $phone = '' ) {
		global $wpdb;
		$guest_name = trim( sanitize_text_field( $guest_name ) );
		if ( empty( $guest_name ) ) {
			return 0;
		}
		// Skip duplicate (case-insensitive & trimmed check)
		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$this->table} WHERE invitation_id = %d AND LOWER(TRIM(guest_name)) = LOWER(%s)", intval( $invitation_id ), $guest_name )
		);
		if ( $exists ) {
			// Check if already has attendance or message
			$current = $wpdb->get_row( $wpdb->prepare( "SELECT attendance, message FROM {$this->table} WHERE id = %d", intval( $exists ) ) );
			$existing_att = ( $current && isset( $current->attendance ) ) ? trim( $current->attendance ) : '';
			$existing_msg = ( $current && isset( $current->message ) ) ? trim( $current->message ) : '';
			if ( ( ! empty( $existing_att ) || ! empty( $existing_msg ) ) && ( ! empty( $attendance ) || ! empty( $message ) ) ) {
				return -1;
			}
			// Update existing record with attendance, message and phone (if provided)
			$update_data = array(
				'attendance' => sanitize_text_field( $attendance ),
				'message'    => sanitize_textarea_field( $message ),
			);
			$update_formats = array( '%s', '%s' );
			if ( ! empty( $phone ) ) {
				$update_data['phone'] = sanitize_text_field( $phone );
				$update_formats[] = '%s';
			}
			$wpdb->update(
				$this->table,
				$update_data,
				array( 'id' => intval( $exists ) ),
				$update_formats,
				array( '%d' )
			);
			return (int) $exists;
		}
		$token = $this->generate_unique_token();
		$wpdb->insert(
			$this->table,
			array(
				'invitation_id' => intval( $invitation_id ),
				'guest_name'    => $guest_name,
				'token'         => $token,
				'phone'         => sanitize_text_field( $phone ),
				'attendance'    => sanitize_text_field( $attendance ),
				'message'       => sanitize_textarea_field( $message ),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	public function bulk_add( $invitation_id, $raw_names ) {
		$lines   = explode( "\n", $raw_names );
		$added   = 0;
		$skipped = 0;
		foreach ( $lines as $line ) {
			$name = trim( $line );
			if ( $name === '' ) {
				continue;
			}
			// Parse: Budi,628123456789 or Budi|08123456789
			$phone = '';
			if ( strpos( $name, ',' ) !== false ) {
				list( $name, $phone ) = explode( ',', $name, 2 );
			} elseif ( strpos( $name, '|' ) !== false ) {
				list( $name, $phone ) = explode( '|', $name, 2 );
			}
			$name = trim( $name );
			$phone = trim( $phone );
			if ( ! empty( $phone ) ) {
				$phone = preg_replace( '/[^0-9]/', '', $phone );
				if ( substr( $phone, 0, 2 ) === '08' ) {
					$phone = '628' . substr( $phone, 2 );
				}
			}
			if ( $this->add( $invitation_id, $name, '', '', $phone ) > 0 ) {
				$added++;
			} else {
				$skipped++;
			}
		}
		return array( 'added' => $added, 'skipped' => $skipped );
	}

	public function delete( $id ) {
		global $wpdb;
		return $wpdb->delete( $this->table, array( 'id' => intval( $id ) ), array( '%d' ) );
	}

	public function update_sent_status( $id, $status ) {
		global $wpdb;
		return $wpdb->update(
			$this->table,
			array( 'is_sent' => $status ? 1 : 0 ),
			array( 'id' => intval( $id ) ),
			array( '%d' ),
			array( '%d' )
		);
	}

	private function generate_unique_token() {
		global $wpdb;
		do {
			// Fallback-safe random token generation (PHP 5.6+ compatible)
			if ( function_exists( 'random_bytes' ) ) {
				$token = bin2hex( random_bytes( 6 ) );
			} else {
				$token = substr( md5( uniqid( mt_rand(), true ) ), 0, 12 );
			}
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$this->table} WHERE token = %s", $token ) );
		} while ( $exists );
		return $token;
	}
}

endif;
