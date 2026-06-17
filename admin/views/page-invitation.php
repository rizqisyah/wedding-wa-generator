<?php
/**
 * Admin View: Buat / Edit Undangan.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$invitation_model = new WWG_Invitation();
$invitation_id    = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
$inv              = $invitation_id ? $invitation_model->get_by_id( $invitation_id ) : null;
$is_edit          = $inv !== null;
$page_title       = $is_edit ? 'Edit Undangan' : 'Tambah Undangan Baru';
$form_action      = admin_url( 'admin-post.php' );
?>
<div class="wrap wwg-wrap">

	<!-- ── Header ─────────────────────────────────────────────── -->
	<div class="wwg-page-header">
		<div class="wwg-page-header__inner">
			<div class="wwg-page-header__title">
				<span class="wwg-logo">💌</span>
				<div>
					<h1><?php echo esc_html( $page_title ); ?></h1>
					<p>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-dashboard' ) ); ?>"
						   class="wwg-breadcrumb">← Semua Undangan</a>
					</p>
				</div>
			</div>
		</div>
	</div>

	<div class="wwg-form-layout">
		<!-- ── Main Form ──────────────────────────────────────── -->
		<form method="POST" action="<?php echo esc_url( $form_action ); ?>" id="wwg-invitation-form" class="wwg-form-main">
			<input type="hidden" name="action"        value="wwg_save_invitation">
			<input type="hidden" name="invitation_id" value="<?php echo esc_attr( $invitation_id ); ?>">
			<?php wp_nonce_field( 'wwg_save_invitation', 'wwg_nonce' ); ?>

			<!-- Section 1: Informasi Pasangan -->
			<div class="wwg-section-card">
				<div class="wwg-section-card__header">
					<span class="wwg-section-card__step">1</span>
					<div>
						<h2>Informasi Pasangan Pengantin</h2>
						<p>Nama pasangan dan identitas URL undangan</p>
					</div>
				</div>
				<div class="wwg-section-card__body">
					<div class="wwg-field">
						<label for="wwg-couple-name">Nama Pasangan <span class="wwg-required">*</span></label>
						<input
							type="text"
							id="wwg-couple-name"
							name="couple_name"
							class="wwg-input"
							value="<?php echo esc_attr( isset( $inv->couple_name ) ? $inv->couple_name : '' ); ?>"
							placeholder="contoh: Gancar &amp; Zizi"
							required
						>
						<span class="wwg-hint">Nama ini akan tampil di template pesan WhatsApp</span>
					</div>

					<div class="wwg-field">
						<label for="wwg-slug">Slug URL <span class="wwg-required">*</span></label>
						<div class="wwg-slug-preview-wrap">
							<span class="wwg-slug-prefix"><?php echo esc_html( rtrim( get_site_url(), '/' ) . '/' ); ?></span>
							<input
								type="text"
								id="wwg-slug"
								name="slug"
								class="wwg-input wwg-input--slug"
								value="<?php echo esc_attr( isset( $inv->slug ) ? $inv->slug : '' ); ?>"
								placeholder="gancar-zizi"
								required
							>
						</div>
						<span class="wwg-hint">Otomatis dibuat dari nama pasangan. Hanya huruf kecil, angka, dan tanda hubung.</span>
					</div>

					<?php if ( ! $is_edit ) : ?>
					<div class="wwg-field wwg-field--highlight">
						<label class="wwg-checkbox-label">
							<input type="checkbox" name="create_page" value="1" id="wwg-create-page" checked>
							<span>🪄 <strong>Buat halaman undangan otomatis</strong></span>
						</label>
						<span class="wwg-hint">Plugin akan membuat halaman WordPress baru dengan nama dan slug yang sama. URL halaman otomatis diisi sebagai link undangan.</span>
					</div>
					<?php endif; ?>

					<div class="wwg-field" id="wwg-base-url-wrap">
						<label for="wwg-base-url">URL Halaman Undangan <?php echo ! $is_edit ? '<span id="wwg-url-optional">(diisi otomatis jika buat halaman)</span>' : '<span class="wwg-required">*</span>'; ?></label>
						<input
							type="url"
							id="wwg-base-url"
							name="base_url"
							class="wwg-input"
							value="<?php echo esc_attr( isset( $inv->base_url ) ? $inv->base_url : '' ); ?>"
							placeholder="https://domain.com/gancar-zizi/"
							<?php echo $is_edit ? 'required' : ''; ?>
						>
						<span class="wwg-hint">Token tamu ditambahkan sebagai <code>?to=TOKEN</code> di akhir URL ini.</span>
					</div>
				</div>
			</div>

			<!-- Section 2: Template Pesan WA -->
			<div class="wwg-section-card">
				<div class="wwg-section-card__header">
					<span class="wwg-section-card__step">2</span>
					<div>
						<h2>Template Pesan WhatsApp</h2>
						<p>Variabel: <code>[nama]</code> <code>[nama-pengantin]</code> <code>[link-undangan]</code></p>
					</div>
				</div>
				<div class="wwg-section-card__body">
					<div class="wwg-template-presets">
						<span class="wwg-template-presets__label">Preset:</span>
						<button type="button" class="wwg-preset-btn" data-preset="formal">📋 Formal</button>
						<button type="button" class="wwg-preset-btn" data-preset="muslim">☪️ Muslim</button>
						<button type="button" class="wwg-preset-btn" data-preset="nasrani">✝️ Nasrani</button>
						<button type="button" class="wwg-preset-btn" data-preset="hindu">🕉️ Hindu</button>
					</div>

					<div class="wwg-field">
						<textarea
							id="wwg-message-template"
							name="message_template"
							class="wwg-textarea"
							rows="12"
							placeholder="Pilih preset di atas atau tulis pesan Anda sendiri..."
						><?php echo esc_textarea( isset( $inv->message_template ) ? $inv->message_template : '' ); ?></textarea>
						<div class="wwg-char-counter">
							<span id="wwg-char-count">0</span> karakter
							<span class="wwg-char-counter__hint">(Disarankan &lt; 2000 untuk WhatsApp)</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Submit -->
			<div class="wwg-form-actions">
				<button type="submit" id="wwg-submit-btn" class="wwg-btn wwg-btn--primary wwg-btn--lg">
					<?php echo $is_edit ? '💾 Simpan Perubahan' : '✅ Simpan &amp; Lanjut ke Kelola Tamu'; ?>
				</button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-dashboard' ) ); ?>"
				   class="wwg-btn wwg-btn--ghost">
					Batal
				</a>
			</div>
		</form>

		<!-- ── Sidebar: Tips ──────────────────────────────────── -->
		<aside class="wwg-sidebar">
			<div class="wwg-sidebar-card wwg-sidebar-card--highlight">
				<h3>🪄 Fitur Buat Halaman Otomatis</h3>
				<p>Centang <strong>"Buat halaman undangan otomatis"</strong> → plugin langsung membuat halaman WordPress baru yang bisa diedit dengan <strong>Elementor, Gutenberg, atau editor apapun</strong>.</p>
				<p>Halaman tersebut berisi shortcode:</p>
				<ul class="wwg-tips-list">
					<li><code>[wwg_guest_name]</code> → nama tamu</li>
					<li><code>[wwg_couple_name]</code> → nama pengantin</li>
				</ul>
				<p>Setelah halaman dibuat, buka dengan Elementor dan desain sesuai keinginan!</p>
			</div>

			<div class="wwg-sidebar-card">
				<h3>💡 Langkah Penggunaan</h3>
				<ol class="wwg-tips-list">
					<li>Isi nama pasangan & pilih buat halaman otomatis</li>
					<li>Simpan → halaman dibuat & lanjut ke Kelola Tamu</li>
					<li>Tambahkan daftar nama tamu</li>
					<li>Desain halaman undangan via Elementor</li>
					<li>Generate pesan WA → copy & kirim ke tamu</li>
				</ol>
			</div>

			<div class="wwg-sidebar-card wwg-sidebar-card--vars">
				<h3>📝 Variabel Pesan WA</h3>
				<table class="wwg-var-table">
					<tr><td><code>[nama]</code></td><td>Nama tamu</td></tr>
					<tr><td><code>[nama-pengantin]</code></td><td>Nama pasangan</td></tr>
					<tr><td><code>[link-undangan]</code></td><td>URL undangan + token tamu</td></tr>
				</table>
			</div>
		</aside>
	</div>

</div>
