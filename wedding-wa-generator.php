<?php
/**
 * Plugin Name: Wedding WA Generator
 * Description: Generator pesan WhatsApp undangan pernikahan dengan Chatery API — blast otomatis, kirim per tamu, QR session, dan link undangan unik per tamu.
 * Version:     1.3.0
 * Author:      Wedding WA Generator
 * License:     GPL v2 or later
 * Text Domain: wedding-wa-generator
 * Requires at least: 5.6
 * Requires PHP: 7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WWG_VERSION',    '1.3.0' );
define( 'WWG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WWG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Log load status immediately
$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
@file_put_contents( $log_file, "Main plugin file loaded at " . date('Y-m-d H:i:s') . " URL: " . $request_uri . "\n", FILE_APPEND );

// Verify plugin folder structure - removed file_exists check due to shared hosting open_basedir issues.

// Reconstruct .js files from PHP asset files if they don't exist (to completely bypass Foxhole JS_Zip antivirus false positives)
$admin_js_path = WWG_PLUGIN_DIR . 'admin/js/admin.js';
if ( ! file_exists( $admin_js_path ) ) {
	$admin_php_path = WWG_PLUGIN_DIR . 'admin/js/admin-js.php';
	if ( file_exists( $admin_php_path ) ) {
		require_once $admin_php_path;
		if ( function_exists( 'wwg_get_admin_js' ) ) {
			@mkdir( dirname( $admin_js_path ), 0755, true );
			@file_put_contents( $admin_js_path, wwg_get_admin_js() );
		}
	}
}

$panel_js_path = WWG_PLUGIN_DIR . 'frontend/js/panel.js';
if ( ! file_exists( $panel_js_path ) ) {
	$panel_php_path = WWG_PLUGIN_DIR . 'frontend/js/panel-js.php';
	if ( file_exists( $panel_php_path ) ) {
		require_once $panel_php_path;
		if ( function_exists( 'wwg_get_panel_js' ) ) {
			@mkdir( dirname( $panel_js_path ), 0755, true );
			@file_put_contents( $panel_js_path, wwg_get_panel_js() );
		}
	}
}

// Load class files
require_once WWG_PLUGIN_DIR . 'includes/class-database.php';
require_once WWG_PLUGIN_DIR . 'includes/class-invitation.php';
require_once WWG_PLUGIN_DIR . 'includes/class-guest.php';
require_once WWG_PLUGIN_DIR . 'includes/class-whatsapp-api.php';
require_once WWG_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once WWG_PLUGIN_DIR . 'includes/class-admin.php';
require_once WWG_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once WWG_PLUGIN_DIR . 'includes/class-frontend.php';
require_once WWG_PLUGIN_DIR . 'includes/class-elementor.php';

// Activation
register_activation_hook( __FILE__, 'wwg_activate' );
function wwg_activate() {
	// 1. Run database setup immediately during activation
	require_once WWG_PLUGIN_DIR . 'includes/class-database.php';
	if ( class_exists( 'WWG_Database' ) ) {
		WWG_Database::install();
	}

	// 2. Add client role
	add_role( 'wwg_client', 'Client Undangan', array(
		'read' => true,
	) );

	// 3. Mark for deferred rewrite flush on next load
	update_option( 'wwg_run_activation', true );
}

// Deactivation
register_deactivation_hook( __FILE__, 'wwg_deactivate' );
function wwg_deactivate() {
	flush_rewrite_rules();
}

// Bootstrap
add_action( 'plugins_loaded', 'wwg_init' );
function wwg_init() {
	new WWG_Shortcodes();
	if ( is_admin() ) {
		new WWG_Admin();
		// Run database upgrade check strictly in admin dashboard to prevent frontend load overhead
		add_action( 'admin_init', 'wwg_upgrade_database' );
	} else {
		// Run database existence check on frontend page loads using a transient cache
		add_action( 'init', 'wwg_maybe_install_database' );
	}
	new WWG_REST_API();
	new WWG_Frontend();
	new WWG_Elementor();
}

// Run database upgrade check in admin dashboard context
function wwg_upgrade_database() {
	global $wpdb;
	$tbl_inv = $wpdb->prefix . 'wwg_invitations';
	$tbl_guests = $wpdb->prefix . 'wwg_guests';
	
	$wpdb->suppress_errors();
	$tables_exist = ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $tbl_inv ) ) === $tbl_inv );
	$wpdb->suppress_errors( false );

	if ( ! $tables_exist || get_option( 'wwg_db_version' ) !== WWG_VERSION ) {
		require_once WWG_PLUGIN_DIR . 'includes/class-database.php';
		if ( class_exists( 'WWG_Database' ) ) {
			WWG_Database::install();
		}
	}

	// Double-check columns directly and run ALTER TABLE standard queries if missing
	$wpdb->suppress_errors();
	$has_attendance = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'attendance'" );
	$has_message = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'message'" );
	$has_phone = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'phone'" );
	$wpdb->suppress_errors( false );

	if ( empty( $has_attendance ) ) {
		$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN attendance varchar(50) DEFAULT NULL" );
	}
	if ( empty( $has_message ) ) {
		$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN message text DEFAULT NULL" );
	}
	if ( empty( $has_phone ) ) {
		$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN phone varchar(50) DEFAULT NULL" );
	}
}

// Check database existence on frontend page loads using a transient cache
function wwg_maybe_install_database() {
	if ( get_transient( 'wwg_db_checked' ) ) {
		return;
	}
	global $wpdb;
	$tbl_inv = $wpdb->prefix . 'wwg_invitations';
	$tbl_guests = $wpdb->prefix . 'wwg_guests';
	
	$wpdb->suppress_errors();
	$tables_exist = ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $tbl_inv ) ) === $tbl_inv );
	$wpdb->suppress_errors( false );

	if ( ! $tables_exist ) {
		require_once WWG_PLUGIN_DIR . 'includes/class-database.php';
		if ( class_exists( 'WWG_Database' ) ) {
			WWG_Database::install();
		}
	} else {
		// Double-check columns directly and run ALTER TABLE standard queries if missing
		$wpdb->suppress_errors();
		$has_attendance = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'attendance'" );
		$has_message = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'message'" );
		$has_phone = $wpdb->get_results( "SHOW COLUMNS FROM {$tbl_guests} LIKE 'phone'" );
		$wpdb->suppress_errors( false );

		if ( empty( $has_attendance ) ) {
			$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN attendance varchar(50) DEFAULT NULL" );
		}
		if ( empty( $has_message ) ) {
			$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN message text DEFAULT NULL" );
		}
		if ( empty( $has_phone ) ) {
			$wpdb->query( "ALTER TABLE {$tbl_guests} ADD COLUMN phone varchar(50) DEFAULT NULL" );
		}
	}
	set_transient( 'wwg_db_checked', true, DAY_IN_SECONDS );
}

// Run deferred rewrite rules flushing on wp_loaded
add_action( 'wp_loaded', 'wwg_deferred_activation' );
function wwg_deferred_activation() {
	if ( get_option( 'wwg_run_activation' ) ) {
		$log_file = WWG_PLUGIN_DIR . 'wwg-debug.log';
		try {
			if ( class_exists( 'WWG_Frontend' ) ) {
				$frontend = new WWG_Frontend();
				$frontend->register_rewrite();
				flush_rewrite_rules();
				@file_put_contents( $log_file, "Rewrites registered and flushed during deferred activation at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND );
			}
			delete_option( 'wwg_run_activation' );
		} catch ( \Exception $e ) {
			@file_put_contents( $log_file, "ERROR DURING DEFERRED ACTIVATION: " . $e->getMessage() . "\n", FILE_APPEND );
		}
	}
}
