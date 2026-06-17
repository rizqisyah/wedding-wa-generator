<?php
/**
 * Admin View: Pengaturan WhatsApp Gateway.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$api_url = get_option( 'wwg_whatsapp_api_url', 'http://localhost:3000' );
$api_key = get_option( 'wwg_whatsapp_api_key', '' );
$form_action = admin_url( 'admin-post.php' );
?>
<div class="wrap wwg-wrap">

	<!-- ── Header ─────────────────────────────────────────────── -->
	<div class="wwg-page-header">
		<div class="wwg-page-header__inner">
			<div class="wwg-page-header__title">
				<span class="wwg-logo">⚙️</span>
				<div>
					<h1>Pengaturan WhatsApp Gateway</h1>
					<p>Konfigurasi koneksi ke Chatery WhatsApp API</p>
				</div>
			</div>
		</div>
	</div>

	<?php if ( isset( $_GET['updated'] ) ) : ?>
		<div class="wwg-notice wwg-notice--success">✅ Pengaturan berhasil disimpan!</div>
	<?php endif; ?>

	<div class="wwg-form-layout">
		<!-- ── Main Form ──────────────────────────────────────── -->
		<form method="POST" action="<?php echo esc_url( $form_action ); ?>" class="wwg-form-main" style="max-width: 800px;">
			<input type="hidden" name="action" value="wwg_save_settings">
			<?php wp_nonce_field( 'wwg_save_settings', 'wwg_nonce' ); ?>

			<div class="wwg-section-card">
				<div class="wwg-section-card__header">
					<span class="wwg-section-card__step">1</span>
					<div>
						<h2>API Server Configuration</h2>
						<p>Konfigurasi endpoint dan otentikasi Chatery Backend</p>
					</div>
				</div>
				<div class="wwg-section-card__body">
					<div class="wwg-field">
						<label for="wwg-api-url">API Base URL <span class="wwg-required">*</span></label>
						<input
							type="url"
							id="wwg-api-url"
							name="whatsapp_api_url"
							class="wwg-input"
							value="<?php echo esc_url( $api_url ); ?>"
							placeholder="contoh: http://localhost:3000"
							required
						>
						<span class="wwg-hint">Alamat server backend Chatery WhatsApp API (misal: <code>http://localhost:3000</code> atau <code>https://api.chatery.app</code>)</span>
					</div>

					<div class="wwg-field">
						<label for="wwg-api-key">API Key (X-Api-Key) <span class="wwg-required">*</span></label>
						<input
							type="text"
							id="wwg-api-key"
							name="whatsapp_api_key"
							class="wwg-input"
							value="<?php echo esc_attr( $api_key ); ?>"
							placeholder="Masukkan API Key dari Chatery"
							required
						>
						<span class="wwg-hint">Kunci otentikasi API Key yang dikonfigurasi di server Chatery (dikirim sebagai header <code>X-Api-Key</code>)</span>
					</div>
				</div>
			</div>

			<!-- Submit -->
			<div class="wwg-form-actions">
				<button type="submit" class="wwg-btn wwg-btn--primary wwg-btn--lg">
					💾 Simpan Pengaturan
				</button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-dashboard' ) ); ?>"
				   class="wwg-btn wwg-btn--ghost">
					Kembali ke Dashboard
				</a>
			</div>
		</form>

		<!-- ── Sidebar: Info ──────────────────────────────────── -->
		<aside class="wwg-sidebar">
			<div class="wwg-sidebar-card wwg-sidebar-card--highlight">
				<h3>🔌 Tentang Chatery API</h3>
				<p>Chatery API adalah backend WhatsApp Gateway multi-session berbasis library Baileys dan Express.js.</p>
				<p>Fitur Utama:</p>
				<ul class="wwg-tips-list">
					<li>Multi-session unik per undangan</li>
					<li>Scan QR Code langsung dari browser</li>
					<li>Impor kontak WhatsApp menjadi tamu</li>
					<li>Kirim pesan massal (Bulk send) dengan delay aman</li>
				</ul>
			</div>
		</aside>
	</div>
</div>
