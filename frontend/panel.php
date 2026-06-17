<?php
/**
 * Standalone panel template.
 * Served at: yourdomain.com/kelola-undangan/
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$is_logged_in = is_user_logged_in() && current_user_can( 'read' );
$login_nonce  = wp_create_nonce( 'wwg_login' );
$panel_nonce  = wp_create_nonce( 'wwg_panel_nonce' );
$ajax_url     = admin_url( 'admin-ajax.php' );
$current_user = $is_logged_in ? wp_get_current_user() : null;

$daily_status = array( 'count' => 0, 'limit' => 100 );
if ( $is_logged_in ) {
	$daily_status = WWG_WhatsApp_API::get_daily_status();
}

$css_ver = file_exists( WWG_PLUGIN_DIR . 'frontend/css/panel.css' ) ? filemtime( WWG_PLUGIN_DIR . 'frontend/css/panel.css' ) : WWG_VERSION;
$js_ver  = file_exists( WWG_PLUGIN_DIR . 'frontend/js/panel.js' ) ? filemtime( WWG_PLUGIN_DIR . 'frontend/js/panel.js' ) : WWG_VERSION;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Undangan – Wedding WA Generator</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo esc_url( WWG_PLUGIN_URL . 'frontend/css/panel.css' ); ?>?v=<?php echo $css_ver; ?>">
</head>
<body class="<?php echo $is_logged_in ? 'is-logged-in' : 'is-guest'; ?>">

<?php if ( ! $is_logged_in ) : ?>
<!-- ═══════════════════════════════════════════════════════════ LOGIN PAGE -->
<div class="wwg-login-wrap">
  <div class="wwg-login-card">
    <div class="wwg-login-logo">
      <div class="wwg-login-icon">💌</div>
      <h1>Wedding WA Generator</h1>
      <p>Masuk untuk mengelola undangan Anda</p>
    </div>
    <form id="wwg-login-form" autocomplete="off">
      <div class="wwg-login-field">
        <label for="wwg-username">Username / Email</label>
        <input type="text" id="wwg-username" name="username" placeholder="Masukkan username" autocomplete="username" required>
      </div>
      <div class="wwg-login-field">
        <label for="wwg-password">Password</label>
        <div class="wwg-password-wrap">
          <input type="password" id="wwg-password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
          <button type="button" id="wwg-toggle-pass" class="wwg-toggle-pass" title="Tampilkan password">👁</button>
        </div>
      </div>
      <div id="wwg-login-error" class="wwg-login-error" style="display:none"></div>
      <button type="submit" id="wwg-login-btn" class="wwg-login-btn">
        <span class="btn-text">Masuk</span>
        <span class="btn-loader" style="display:none">⏳</span>
      </button>
    </form>
    <p class="wwg-login-footer">Wedding WA Generator v<?php echo esc_html( WWG_VERSION ); ?></p>
  </div>
</div>

<?php else : ?>
<!-- ═══════════════════════════════════════════════════════════ APP PANEL -->
<div class="wwg-panel" id="wwg-panel">

  <!-- Mobile Header -->
  <div class="wwg-mobile-header" id="wwg-mobile-header">
    <button class="wwg-menu-toggle" id="wwg-menu-toggle">☰</button>
    <div class="wwg-mobile-logo">💌 Wedding WA Generator</div>
  </div>

  <!-- Sidebar Backdrop -->
  <div class="wwg-sidebar-backdrop" id="wwg-sidebar-backdrop"></div>

  <!-- Sidebar -->
  <aside class="wwg-sidebar" id="wwg-sidebar">
    <div class="wwg-sidebar-brand">
      <div class="wwg-brand-icon">💌</div>
      <div class="wwg-brand-text">
        <span class="wwg-brand-name">Wedding WA</span>
        <span class="wwg-brand-sub">Generator</span>
      </div>
    </div>
    <nav class="wwg-nav">
      <?php if ( current_user_can( 'manage_options' ) ) : ?>
        <a href="#" class="wwg-nav-item active" data-view="dashboard" id="nav-dashboard">
          <span class="wwg-nav-icon">🏠</span> Dashboard
        </a>
        <a href="#" class="wwg-nav-item" data-view="create" id="nav-create">
          <span class="wwg-nav-icon">➕</span> Buat Undangan
        </a>
        <a href="#" class="wwg-nav-item" data-view="whatsapp" id="nav-whatsapp-admin" style="display: none;">
          <span class="wwg-nav-icon">🔌</span> Koneksi WhatsApp
        </a>
      <?php else : ?>
        <a href="#" class="wwg-nav-item active" data-view="guests" id="nav-guests-client">
          <span class="wwg-nav-icon">👥</span> Kelola Tamu
        </a>
        <a href="#" class="wwg-nav-item" data-view="create" id="nav-edit-client">
          <span class="wwg-nav-icon">✏️</span> Edit Undangan
        </a>
      <?php endif; ?>
    </nav>
    <div class="wwg-sidebar-footer">
      <div class="wwg-user-info">
        <div class="wwg-user-avatar"><?php echo esc_html( strtoupper( substr( $current_user->display_name, 0, 1 ) ) ); ?></div>
        <div class="wwg-user-name"><?php echo esc_html( $current_user->display_name ); ?></div>
      </div>
      <button class="wwg-logout-btn" id="wwg-logout-btn" title="Keluar">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
      </button>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="wwg-main" id="wwg-main">

    <!-- ── View: Dashboard ─────────────────────────────── -->
    <div class="wwg-view" id="view-dashboard">
      <div class="wwg-topbar">
        <div>
          <h2 class="wwg-view-title">Dashboard</h2>
          <p class="wwg-view-sub">Semua undangan pernikahan Anda</p>
        </div>
        <button class="wwg-btn wwg-btn-primary" onclick="wwgApp.navigate('create')">
          ＋ Buat Undangan Baru
        </button>
      </div>
      <div class="wwg-stats" id="wwg-stats">
        <div class="wwg-stat-card">
          <div class="wwg-stat-num" id="stat-inv">–</div>
          <div class="wwg-stat-label">Total Undangan</div>
        </div>
        <div class="wwg-stat-card">
          <div class="wwg-stat-num" id="stat-guests">–</div>
          <div class="wwg-stat-label">Total Tamu</div>
        </div>
      </div>
      <div class="wwg-inv-grid" id="wwg-inv-grid">
        <div class="wwg-loading">⏳ Memuat data...</div>
      </div>
    </div>

    <!-- ── View: Create / Edit Invitation ─────────────── -->
    <div class="wwg-view" id="view-create" style="display:none">
      <div class="wwg-topbar">
        <div>
          <h2 class="wwg-view-title" id="create-title">Buat Undangan Baru</h2>
          <p class="wwg-view-sub">Isi detail pasangan pengantin</p>
        </div>
        <button class="wwg-btn wwg-btn-ghost" onclick="wwgApp.goBack()">← Kembali</button>
      </div>
      <div class="wwg-form-wrap">
        <form id="wwg-inv-form">
          <input type="hidden" id="inv-id" value="0">
          <div class="wwg-form-grid">
            <div class="wwg-form-col">
              <div class="wwg-field">
                <label>Nama Pasangan Pengantin *</label>
                <input type="text" id="inv-couple-name" class="wwg-input" placeholder="contoh: Gancar & Zizi" required>
              </div>
              <div class="wwg-field">
                <label>Slug URL *</label>
                <div class="wwg-slug-row">
                  <span class="wwg-slug-prefix" id="slug-prefix"><?php echo esc_html( rtrim( home_url(), '/' ) . '/' ); ?></span>
                  <input type="text" id="inv-slug" class="wwg-input" placeholder="gancar-zizi" required>
                </div>
              </div>
              <div class="wwg-field" id="create-page-wrap">
                <label class="wwg-checkbox-label">
                  <input type="checkbox" id="inv-create-page" value="1" checked>
                  <span>🪄 <strong>Buat halaman undangan otomatis</strong></span>
                </label>
                <small>Plugin akan membuat halaman WordPress baru yang bisa diedit dengan Elementor</small>
              </div>
              <div class="wwg-field">
                <label>URL Halaman Undangan <span id="url-opt">(diisi otomatis)</span></label>
                <input type="url" id="inv-base-url" class="wwg-input" placeholder="https://domain.com/gancar-zizi/">
              </div>
            </div>
            <div class="wwg-form-col">
              <div class="wwg-field">
                <label>Template Pesan WhatsApp</label>
                <div class="wwg-presets">
                  <button type="button" class="wwg-preset" data-p="formal">📋 Formal</button>
                  <button type="button" class="wwg-preset" data-p="muslim">☪️ Muslim</button>
                  <button type="button" class="wwg-preset" data-p="nasrani">✝️ Nasrani</button>
                </div>
                <textarea id="inv-template" class="wwg-textarea" rows="10" placeholder="Halo [nama], kami mengundang Anda ke pernikahan [nama-pengantin]. Link undangan: [link-undangan]"></textarea>
                <small>Variabel: <code>[nama]</code> <code>[nama-pengantin]</code> <code>[link-undangan]</code></small>
              </div>
            </div>
          </div>
          <div class="wwg-form-actions">
            <button type="submit" class="wwg-btn wwg-btn-primary" id="inv-save-btn">💾 Simpan Undangan</button>
            <button type="button" class="wwg-btn wwg-btn-ghost" onclick="wwgApp.goBack()">Batal</button>
          </div>
        </form>
      </div>
    </div>

    <!-- ── View: Guests ────────────────────────────────── -->
    <div class="wwg-view" id="view-guests" style="display:none">
      <div class="wwg-topbar">
        <div>
          <h2 class="wwg-view-title">Kelola Tamu</h2>
          <p class="wwg-view-sub" id="guests-inv-name">–</p>
        </div>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
          <button class="wwg-btn wwg-btn-ghost" onclick="wwgApp.navigate('dashboard')">← Kembali</button>
        <?php endif; ?>
      </div>

      <!-- ── LAYOUT 2 KOLOM ─────────────────────────────── -->
      <div class="wwg-guests-2col">

      <!-- KOLOM KIRI ─────────────────────────────────────── -->
      <div class="wwg-guests-left-col">

      <!-- Add guests -->
      <div class="wwg-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
          <h3 style="margin: 0;">➕ Tambah Tamu</h3>
          <button type="button" id="btn-wa-import-trigger" class="wwg-btn wwg-btn-wa" style="font-size: 13px; padding: 6px 14px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
            📥 Impor dari Kontak WA
          </button>
        </div>
        <div class="wwg-add-guests-wrap">
          <textarea id="guest-names-input" class="wwg-textarea" rows="5" placeholder="Satu nama per baris:&#10;Bapak Ahmad | 08123456789&#10;Ibu Siti,08987654321&#10;Keluarga Budi&#10;&#10;Format: Nama | NoHP atau Nama,NoHP"></textarea>
          <button class="wwg-btn wwg-btn-primary" id="add-guests-btn">Tambah Tamu</button>
        </div>
      </div>

      <!-- Guest list -->
      <div class="wwg-card">
        <div class="wwg-guests-header" style="margin-bottom: 15px;">
          <h3>👥 Daftar Tamu <span id="guest-count" class="wwg-badge">0</span></h3>
        </div>

        <!-- RSVP Stats Row (Image 2 style) -->
        <div class="wwg-rsvp-stats-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 10px; margin-bottom: 16px;">
          <div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
            <div style="font-size: 18px; font-weight: 700; color: #0f172a;" id="rsvp-stat-total">0</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">Total RSVP</div>
          </div>
          <div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #bbf7d0; border-radius: 10px; background: #f0fdf4; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
            <div style="font-size: 18px; font-weight: 700; color: #166534;" id="rsvp-stat-hadir">0</div>
            <div style="font-size: 10px; color: #15803d; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">✅ Hadir</div>
          </div>
          <div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
            <div style="font-size: 18px; font-weight: 700; color: #991b1b;" id="rsvp-stat-absen">0</div>
            <div style="font-size: 10px; color: #b91c1c; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">❌ Tidak Hadir</div>
          </div>
          <div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #fef08a; border-radius: 10px; background: #fefce8; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
            <div style="font-size: 18px; font-weight: 700; color: #854d0e;" id="rsvp-stat-ragu">0</div>
            <div style="font-size: 10px; color: #a16207; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">🤔 Ragu-Ragu</div>
          </div>
        </div>

        <div class="wwg-guest-search" style="display: flex; gap: 10px; margin-bottom: 16px;">
          <input type="text" id="guest-search" class="wwg-input" placeholder="🔍 Cari nama tamu..." style="flex: 1; margin: 0;">
          <select id="guest-filter-rsvp" class="wwg-input" style="width: 150px; background-color: #fff; border-color: #d1d5db; border-radius: 6px; padding: 0 10px; font-size: 13px;">
            <option value="all">Semua Status</option>
            <option value="belum">Belum RSVP</option>
            <option value="hadir">Hadir</option>
            <option value="tidak_hadir">Tidak Hadir</option>
            <option value="ragu_ragu">Ragu-Ragu</option>
          </select>
          <button type="button" id="btn-export-guests" class="wwg-btn wwg-btn-secondary" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 13px; padding: 0 14px; height: 35px; border-radius: 6px; cursor: pointer; border: 1px solid #ccc; background: #f3f3f3; color: #333; font-weight: 500;">
            📥 Export CSV
          </button>
        </div>
        <div id="wwg-guest-list" class="wwg-guest-list">
          <div class="wwg-loading">⏳ Memuat tamu...</div>
        </div>
      </div><!-- /.wwg-card daftar tamu -->

      </div><!-- /.wwg-guests-left-col -->

      <!-- KOLOM KANAN: Panel WA + Blast ─────────────────── -->
      <div class="wwg-guests-right-col" id="wwg-right-panel">

        <!-- Panel 1: Koneksi WhatsApp -->
        <div class="wwg-inline-panel wwg-inline-panel--wa" id="wwg-inline-wa-panel">
          <div class="wwg-inline-panel__header">
            <span class="wwg-inline-dot" id="wwg-inline-wa-dot"></span>
            <span>📱 Koneksi WhatsApp</span>
          </div>
          <div class="wwg-inline-panel__body">
            <div class="wwg-inline-wa-status" id="wwg-inline-wa-status">Memeriksa status...</div>
            <div class="wwg-inline-wa-actions">
              <button type="button" id="btn-inline-wa-connect" class="wwg-btn wwg-btn-wa wwg-btn-sm" style="display:none;">🔗 Hubungkan WA</button>
              <button type="button" id="btn-inline-wa-disconnect" class="wwg-btn wwg-btn-danger wwg-btn-sm" style="display:none;">🔌 Putuskan</button>
            </div>
          </div>
        </div>

        <!-- Panel 2: Pengaturan Blast -->
        <div class="wwg-inline-panel wwg-inline-panel--blast" id="wwg-inline-blast-panel">
          <div class="wwg-inline-panel__header">
            <span>⚙️ Pengaturan Blast</span>
          </div>
          <div class="wwg-inline-panel__body">

            <!-- Jeda antar pesan -->
            <div class="wwg-blast-delay-row-inline">
              <label for="wwg-inline-delay">Jeda antar pesan:</label>
              <div>
                <input type="number" id="wwg-inline-delay" min="3" max="3600" value="5" class="wwg-input wwg-input-sm">
                <span style="font-size:13px;color:#64748b;">detik</span>
                <button type="button" id="wwg-inline-save-delay" class="wwg-btn wwg-btn-ghost wwg-btn-xs">💾 Simpan</button>
              </div>
              <small style="color:#94a3b8;font-size:11px;">Min. 3 detik</small>
            </div>

            <!-- Status notifikasi -->
            <div id="wwg-blast-status-notif" class="wwg-blast-status-notif wwg-blast-status--loading">
              <span class="wwg-blast-status-icon">⏳</span>
              <div class="wwg-blast-status-text">
                <strong id="wwg-blast-status-title">Memeriksa status...</strong>
                <span id="wwg-blast-status-desc"></span>
              </div>
            </div>

          </div>
        </div>

        <!-- Panel 3: Batas Pengiriman Harian -->
        <div class="wwg-inline-panel wwg-inline-panel--limit" id="wwg-inline-limit-panel">
          <div class="wwg-inline-panel__header">
            <span>📊 Batasan Harian</span>
          </div>
          <div class="wwg-inline-panel__body">
            <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:600;margin-bottom:8px;">
              <span style="color:var(--gray-600);">Terkirim Hari Ini:</span>
              <strong><span id="wwg-daily-count">0</span> / <span id="wwg-daily-limit">100</span></strong>
            </div>
            <div class="wwg-progress-bar-wrap" style="width: 100%; height: 8px; background: var(--gray-200); border-radius: 4px; overflow: hidden; margin-bottom: 8px;">
              <div id="wwg-daily-progress-bar" style="width: 0%; height: 100%; background: #a855f7; transition: width 0.3s ease;"></div>
            </div>
            <small id="wwg-daily-reset-info" style="color:#64748b;font-size:11px;display:block;line-height:1.4;">Batas akan di-reset otomatis setiap hari pada tengah malam (00:00).</small>
          </div>
        </div>

      </div><!-- /.wwg-guests-right-col -->
      </div><!-- /.wwg-guests-2col -->
    </div>

    <!-- ── View: WhatsApp Connection ───────────────────── -->
    <div class="wwg-view" id="view-whatsapp" style="display:none">
      <div class="wwg-topbar">
        <div>
          <h2 class="wwg-view-title">Koneksi WhatsApp Gateway</h2>
          <p class="wwg-view-sub" id="wa-view-inv-name">–</p>
        </div>
        <button class="wwg-btn wwg-btn-ghost" onclick="wwgApp.goBackToGuests()">← Kembali ke Tamu</button>
      </div>

      <!-- Status Card -->
      <div class="wwg-card" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px;">
        <div>
          <h3 style="margin:0 0 6px;font-size:17px;font-weight:700;color:var(--gray-800);">WhatsApp Gateway</h3>
          <p style="font-size:13px;color:var(--gray-400);margin:0 0 10px;">Hubungkan nomor WhatsApp untuk kirim massal &amp; impor kontak.</p>
          <div style="display:flex;align-items:center;gap:8px;">
            <span id="wa-view-status-dot" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:var(--danger);flex-shrink:0;"></span>
            <span id="wa-view-status-text" style="font-size:14px;font-weight:700;color:var(--gray-600);">Memeriksa koneksi...</span>
          </div>
        </div>
        <div style="display:flex;gap:10px;flex-shrink:0;">
          <button type="button" id="btn-wa-view-connect" class="wwg-btn wwg-btn-wa" style="display:none;">
            🔗 Hubungkan WhatsApp
          </button>
          <button type="button" id="btn-wa-view-disconnect" class="wwg-btn wwg-btn-danger" style="display:none;">
            🔌 Putuskan Koneksi
          </button>
        </div>
      </div>

      <!-- Instruction Card -->
      <div class="wwg-card" style="margin-top:16px;">
        <h3 style="margin-bottom: 15px;">📖 Panduan Koneksi</h3>
        <ol style="margin: 0; padding-left: 20px; font-size: 14px; line-height: 1.8; color: var(--gray-600);">
          <li>Klik tombol <strong>Hubungkan WhatsApp</strong> di atas.</li>
          <li>Scan QR Code yang muncul di layar menggunakan aplikasi WhatsApp Anda (<strong>WhatsApp > Perangkat Tertaut > Tautkan Perangkat</strong>).</li>
          <li>Setelah terhubung, status akan berubah menjadi hijau dan menunjukkan nomor HP yang aktif.</li>
          <li>Anda sekarang dapat menggunakan fitur <strong>Kirim Bulk WA</strong> di halaman Kelola Tamu dan <strong>Impor Kontak</strong>.</li>
        </ol>
      </div>
    </div>

  </main>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════════ MODALS & FLOATING BAR -->
<?php if ( $is_logged_in ) : ?>
<!-- Floating Action Bar -->
<div id="wwg-floating-bar" class="wwg-floating-bar" style="display: none;">
  <div class="wwg-floating-bar__inner">
    <span class="wwg-floating-bar__count"><span id="selected-guests-count">0</span> Tamu Terpilih</span>
    <div class="wwg-floating-bar__actions">
      <button type="button" id="btn-bulk-wa-send" class="wwg-btn wwg-btn-wa" style="font-size: 13px; padding: 8px 16px; display: inline-flex; align-items: center; gap: 6px;">
        💬 Kirim Bulk WA
      </button>
      <button type="button" id="btn-bulk-mark-sent" class="wwg-btn wwg-btn-primary" style="font-size: 13px; padding: 8px 16px;">
        ✓ Tandai Terkirim
      </button>
      <button type="button" id="btn-bulk-cancel" class="wwg-btn wwg-btn-ghost" style="font-size: 13px; padding: 8px 16px;">
        Batal
      </button>
    </div>
  </div>
</div>

<!-- Modal: QR Code Connection -->
<div id="modal-wa-qr" class="wwg-modal" style="display: none;">
  <div class="wwg-modal__backdrop"></div>
  <div class="wwg-modal__dialog" style="max-width: 400px;">
    <div class="wwg-modal__header">
      <h3>Scan QR Code WhatsApp</h3>
      <button type="button" class="wwg-modal__close" onclick="document.getElementById('modal-wa-qr').style.display='none'">✕</button>
    </div>
    <div class="wwg-modal__body" style="text-align: center; padding: 20px 0;">
      <p style="font-size: 13px; color: var(--gray-600); margin-bottom: 15px;">Buka WhatsApp > Perangkat Tertaut > Tautkan Perangkat</p>
      <div id="wa-qr-container" style="min-height: 250px; display: flex; align-items: center; justify-content: center; background: var(--gray-50); border: 2px dashed var(--gray-200); border-radius: 8px; padding: 10px; position: relative;">
        <div id="wa-qr-loading" class="wwg-loading" style="padding: 0;">⏳ Menyiapkan QR...</div>
        <img id="wa-qr-image" style="display: none; max-width: 100%; height: auto; margin: 0 auto;" src="" alt="QR Code">
      </div>
      <div id="wa-qr-status" style="margin-top: 15px; font-size: 13px; font-weight: 600; color: var(--primary);">Menunggu scan...</div>
    </div>
  </div>
</div>

<!-- Modal: WA Contacts List (Importer) -->
<div id="modal-wa-contacts" class="wwg-modal" style="display: none;">
  <div class="wwg-modal__backdrop"></div>
  <div class="wwg-modal__dialog" style="max-width: 600px;">
    <div class="wwg-modal__header">
      <h3>Impor Kontak WhatsApp</h3>
      <button type="button" class="wwg-modal__close" onclick="document.getElementById('modal-wa-contacts').style.display='none'">✕</button>
    </div>
    <div class="wwg-modal__body" style="padding: 15px 0 0 0;">
      <div style="padding: 0 20px 15px 20px; border-bottom: 1px solid var(--gray-200); display: flex; gap: 10px;">
        <input type="text" id="wa-contact-search" class="wwg-input" placeholder="🔍 Cari kontak..." style="margin: 0; flex: 1;">
      </div>
      <div id="wa-contacts-container" style="max-height: 350px; overflow-y: auto; padding: 10px 20px;">
        <div class="wwg-loading" style="padding: 40px 0;">⏳ Memuat kontak WhatsApp...</div>
      </div>
      <div style="padding: 15px 20px; border-top: 1px solid var(--gray-200); display: flex; justify-content: space-between; align-items: center;">
        <label class="wwg-check-wrap" style="font-size: 13px; font-weight: 600;">
          <input type="checkbox" id="cb-select-all-contacts"> Pilih Semua (<span id="visible-contacts-count">0</span>)
        </label>
        <div style="display: flex; gap: 8px;">
          <button type="button" class="wwg-btn wwg-btn-ghost" onclick="document.getElementById('modal-wa-contacts').style.display='none'" style="font-size: 13px; padding: 8px 16px;">Batal</button>
          <button type="button" id="btn-wa-import-submit" class="wwg-btn wwg-btn-wa" style="font-size: 13px; padding: 8px 16px;" disabled>
            Impor Terpilih (<span id="import-selected-count">0</span>)
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Bulk Sending Progress -->
<div id="modal-bulk-progress" class="wwg-modal" style="display: none;">
  <div class="wwg-modal__backdrop"></div>
  <div class="wwg-modal__dialog" style="max-width: 500px;">
    <div class="wwg-modal__header">
      <h3>Kirim WhatsApp Massal</h3>
      <button type="button" id="btn-close-bulk-modal" class="wwg-modal__close" style="display: none;">✕</button>
    </div>
    <div class="wwg-modal__body" style="padding: 20px 0;">
      <!-- Message Preview -->
      <div id="bulk-preview-container" style="margin-bottom: 20px; border: 1px solid var(--gray-200); border-radius: 8px; padding: 12px; background: var(--gray-50);">
        <h4 style="margin: 0 0 6px 0; font-size: 12px; color: var(--gray-400); text-transform: uppercase;">Pratinjau Pesan</h4>
        <div id="bulk-message-preview" style="font-size: 13px; line-height: 1.5; color: var(--gray-600); white-space: pre-wrap; word-break: break-all;"></div>
      </div>

      <!-- Start button for bulk delivery -->
      <div id="bulk-start-container" style="text-align: center; margin-bottom: 10px;">
        <p style="font-size: 14px; color: var(--gray-600); margin-bottom: 15px;">Anda akan mengirimkan undangan ke <strong id="bulk-send-total-count">0</strong> tamu terpilih dengan delay aman 2 detik.</p>
        <button type="button" id="btn-start-bulk-send" class="wwg-btn wwg-btn-wa" style="font-size: 14px; padding: 10px 24px;">
          🚀 Mulai Pengiriman
        </button>
      </div>

      <!-- Progress Section -->
      <div id="bulk-progress-container" style="display: none;">
        <div class="wwg-progress-bar-wrap" style="width: 100%; height: 16px; background: var(--gray-200); border-radius: 8px; overflow: hidden; margin-bottom: 12px;">
          <div id="bulk-progress-bar" style="width: 0%; height: 100%; background: var(--wa); transition: width 0.3s ease;"></div>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 15px;">
          <span id="bulk-progress-text" style="color: var(--gray-600);">Mengirim 0 dari 0...</span>
          <span id="bulk-progress-percent" style="color: var(--wa);">0%</span>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 20px;">
          <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 8px; text-align: center;">
            <div id="bulk-count-success" style="font-size: 16px; font-weight: 700; color: #166534;">0</div>
            <div style="font-size: 10px; color: #15803d; text-transform: uppercase;">Sukses</div>
          </div>
          <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 8px; text-align: center;">
            <div id="bulk-count-failed" style="font-size: 16px; font-weight: 700; color: #991b1b;">0</div>
            <div style="font-size: 10px; color: #b91c1c; text-transform: uppercase;">Gagal</div>
          </div>
          <div style="background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px; text-align: center;">
            <div id="bulk-count-remaining" style="font-size: 16px; font-weight: 700; color: #475569;">0</div>
            <div style="font-size: 10px; color: #64748b; text-transform: uppercase;">Sisa</div>
          </div>
        </div>
        <h4 style="margin: 0 0 6px 0; font-size: 12px; color: var(--gray-400); text-transform: uppercase;">Log Pengiriman</h4>
        <div id="bulk-send-log" style="height: 120px; overflow-y: auto; background: #0f172a; color: #38bdf8; font-family: monospace; font-size: 11px; padding: 10px; border-radius: 6px; border: 1px solid var(--gray-800); line-height: 1.6; text-align: left;"></div>
        <div style="text-align: center; margin-top: 15px;">
          <button type="button" id="btn-stop-bulk-send" class="wwg-btn wwg-btn-danger" style="font-size: 13px; padding: 8px 18px;">
            🛑 Hentikan
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const wwgConfig = {
  ajaxUrl: '<?php echo esc_js( $ajax_url ); ?>',
  loginNonce: '<?php echo esc_js( $login_nonce ); ?>',
  panelNonce: '<?php echo esc_js( $panel_nonce ); ?>',
  isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
  isAdmin: <?php echo current_user_can( 'manage_options' ) ? 'true' : 'false'; ?>,
  dailySendCount: <?php echo intval( $daily_status['count'] ); ?>,
  dailySendLimit: <?php echo intval( $daily_status['limit'] ); ?>,
  panelUrl: '<?php echo esc_js( WWG_Frontend::get_url() ); ?>',
  homeUrl: '<?php echo esc_js( rtrim( home_url(), '/' ) . '/' ); ?>',
  templates: {
    formal: `Kepada Yth.\n[nama]\n\nDengan hormat, kami mengundang Bapak/Ibu/Saudara/i [nama] untuk hadir di acara pernikahan kami:\n\n[nama-pengantin]\n\nLink undangan digital:\n[link-undangan]\n\nMerupakan suatu kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.\n\nHormat kami,\n[nama-pengantin]`,
    muslim: `Assalamu'alaikum Warahmatullahi Wabarakatuh\n\nKepada Yth.\n[nama]\n\nBismillahirrahmanirrahim\nDengan memohon ridha dan rahmat Allah SWT, kami mengundang [nama] untuk hadir di acara pernikahan:\n\n[nama-pengantin]\n\nLink undangan:\n[link-undangan]\n\nInsyaAllah kehadiran Bapak/Ibu/Saudara/i akan menjadi berkah bagi kami.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh`,
    nasrani: `Salam Sejahtera,\n\nYth. [nama]\n\n"Kasih itu sabar, kasih itu murah hati." - 1 Korintus 13:4\n\nDengan penuh syukur kepada Tuhan, kami mengundang [nama] untuk menjadi bagian dari momen istimewa kami:\n\n[nama-pengantin]\n\nLink undangan digital:\n[link-undangan]\n\nKehadiran Anda adalah berkat terbesar bagi kami.\n\nTuhan memberkati,\n[nama-pengantin]`,
  }
};
</script>
<script src="<?php echo esc_url( WWG_PLUGIN_URL . 'frontend/js/panel.js' ); ?>?v=<?php echo $js_ver; ?>"></script>
</body>
</html>
