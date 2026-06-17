<?php
/**
 * Plugin Name: WWG Fix Activation (MU-Plugin)
 * Description: Auto-fixes "Plugin file does not exist" for Wedding WA Generator. Delete this file after the plugin is active.
 *
 * CARA PAKAI:
 * 1. Upload file ini ke: wp-content/mu-plugins/wwg-fix-activation.php
 *    (Buat folder mu-plugins jika belum ada)
 * 2. Buka halaman admin WordPress Anda (halaman apa saja).
 * 3. Plugin Wedding WA Generator akan otomatis diaktifkan.
 * 4. Setelah berhasil, HAPUS file ini dari mu-plugins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'wwg_fix_activation_run', 1 );
function wwg_fix_activation_run() {

	// 1. Bersihkan entri plugin "hantu" dari database
	$active_plugins = get_option( 'active_plugins', array() );
	$cleaned        = false;

	foreach ( $active_plugins as $key => $plugin_path ) {
		// Cari entri yang mengandung "wedding-wa-generator" tapi file-nya tidak ada
		if ( strpos( $plugin_path, 'wedding-wa-generator' ) !== false ) {
			$full_path = WP_PLUGIN_DIR . '/' . $plugin_path;
			if ( ! file_exists( $full_path ) ) {
				unset( $active_plugins[ $key ] );
				$cleaned = true;
			}
		}
	}

	if ( $cleaned ) {
		$active_plugins = array_values( $active_plugins );
		update_option( 'active_plugins', $active_plugins );
	}

	// 2. Cari file utama plugin yang benar di server
	$target_plugin = '';
	$plugin_dir    = WP_PLUGIN_DIR;

	// Cari di semua folder yang mengandung "wedding-wa-generator"
	$dirs = @scandir( $plugin_dir );
	if ( $dirs ) {
		foreach ( $dirs as $dir ) {
			if ( strpos( $dir, 'wedding-wa-generator' ) !== false && is_dir( $plugin_dir . '/' . $dir ) ) {
				$main_file = $plugin_dir . '/' . $dir . '/wedding-wa-generator.php';
				if ( file_exists( $main_file ) ) {
					$target_plugin = $dir . '/wedding-wa-generator.php';
					break;
				}
			}
		}
	}

	// 3. Aktifkan plugin jika ditemukan dan belum aktif
	if ( ! empty( $target_plugin ) && ! in_array( $target_plugin, $active_plugins, true ) ) {
		$active_plugins[] = $target_plugin;
		update_option( 'active_plugins', $active_plugins );

		// Run DB install and add role
		$db_file = WP_PLUGIN_DIR . '/' . dirname($target_plugin) . '/includes/class-database.php';
		if ( file_exists( $db_file ) ) {
			require_once $db_file;
			if ( class_exists( 'WWG_Database' ) ) {
				WWG_Database::install();
			}
		}
		add_role( 'wwg_client', 'Client Undangan', array( 'read' => true ) );

		// Tampilkan pesan sukses
		add_action( 'admin_notices', function() use ( $target_plugin ) {
			echo '<div class="notice notice-success is-dismissible">';
			echo '<p><strong>✅ Wedding WA Generator berhasil diaktifkan secara otomatis!</strong></p>';
			echo '<p>Plugin path: <code>' . esc_html( $target_plugin ) . '</code></p>';
			echo '<p>⚠️ Silakan <strong>hapus</strong> file <code>wp-content/mu-plugins/wwg-fix-activation.php</code> sekarang.</p>';
			echo '</div>';
		} );
	}

	// 4. Log info diagnostik
	$log = "=== WWG Fix Activation Log ===\n";
	$log .= "Time: " . date( 'Y-m-d H:i:s' ) . "\n";
	$log .= "WP_PLUGIN_DIR: " . WP_PLUGIN_DIR . "\n";
	$log .= "Target plugin found: " . ( $target_plugin ?: 'NOT FOUND' ) . "\n";
	$log .= "Cleaned stale entries: " . ( $cleaned ? 'YES' : 'NO' ) . "\n";
	$log .= "Active plugins after fix:\n";
	foreach ( get_option( 'active_plugins', array() ) as $p ) {
		$log .= "  - " . $p . " (" . ( file_exists( WP_PLUGIN_DIR . '/' . $p ) ? 'EXISTS' : 'MISSING' ) . ")\n";
	}

	// Cari semua folder wedding-wa-generator*
	$log .= "Folders containing 'wedding-wa-generator':\n";
	if ( $dirs ) {
		foreach ( $dirs as $dir ) {
			if ( strpos( $dir, 'wedding-wa-generator' ) !== false ) {
				$log .= "  - " . $dir . "/\n";
				$main = $plugin_dir . '/' . $dir . '/wedding-wa-generator.php';
				$log .= "    Main file: " . ( file_exists( $main ) ? 'EXISTS' : 'MISSING' ) . "\n";
			}
		}
	}
	$log .= "==============================\n\n";

	@file_put_contents( WP_PLUGIN_DIR . '/wwg-fix-log.txt', $log, FILE_APPEND );
}
