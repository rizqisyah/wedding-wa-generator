<?php
/**
 * Admin View: Kelola Tamu & Generator Pesan WA.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$invitation_id    = isset( $_GET['invitation_id'] ) ? absint( $_GET['invitation_id'] ) : 0;
$invitation_model = new WWG_Invitation();
$guest_model      = new WWG_Guest();

if ( ! $invitation_id ) {
	echo '<div class="wrap"><div class="wwg-notice wwg-notice--error">❌ ID undangan tidak valid.</div></div>';
	return;
}

$inv    = $invitation_model->get_by_id( $invitation_id );
if ( ! $inv ) {
	echo '<div class="wrap"><div class="wwg-notice wwg-notice--error">❌ Undangan tidak ditemukan.</div></div>';
	return;
}

// Pagination & Search setup
$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$limit  = 20;
$offset = ( $paged - 1 ) * $limit;

$total_guests_count    = $guest_model->count_by_invitation( $invitation_id );
$filtered_guests_count = $guest_model->count_by_invitation( $invitation_id, $search );
$guests                = $guest_model->get_by_invitation_paginated( $invitation_id, $limit, $offset, $search );
$total_pages           = ceil( $filtered_guests_count / $limit );

$base_url     = rtrim( $inv->base_url, '/' ) . '/';

// Query RSVP Statistics for stats cards
global $wpdb;
$tbl_guests = $wpdb->prefix . 'wwg_guests';
$rsvp_stats = $wpdb->get_results( $wpdb->prepare(
	"SELECT attendance, COUNT(*) as total FROM {$tbl_guests} WHERE invitation_id = %d AND attendance IS NOT NULL AND attendance != '' GROUP BY attendance",
	intval( $invitation_id )
) );

$stat_total = 0;
$stat_hadir = 0;
$stat_absen = 0;
$stat_ragu  = 0;

foreach ( $rsvp_stats as $row ) {
	$att = strtolower( trim( $row->attendance ) );
	$count = (int) $row->total;
	$stat_total += $count;

	if ( false !== strpos( $att, 'tidak' ) || false !== strpos( $att, 'absen' ) || false !== strpos( $att, 'no' ) ) {
		$stat_absen += $count;
	} elseif ( false !== strpos( $att, 'hadir' ) || false !== strpos( $att, 'yes' ) ) {
		$stat_hadir += $count;
	} elseif ( false !== strpos( $att, 'ragu' ) || false !== strpos( $att, 'maybe' ) ) {
		$stat_ragu += $count;
	} else {
		$stat_hadir += $count; // Fallback
	}
}
?>
<div class="wrap wwg-wrap">

	<!-- ── Header ─────────────────────────────────────────────── -->
	<div class="wwg-page-header">
		<div class="wwg-page-header__inner">
			<div class="wwg-page-header__title">
				<span class="wwg-logo">💍</span>
				<div>
					<h1><?php echo esc_html( $inv->couple_name ); ?></h1>
					<p>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-dashboard' ) ); ?>"
						   class="wwg-breadcrumb">← Semua Undangan</a>
						&nbsp;/&nbsp;
						<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wwg-invitation-edit', 'invitation_id' => $invitation_id ], admin_url( 'admin.php' ) ) ); ?>"
						   class="wwg-breadcrumb">✏️ Edit Undangan</a>
					</p>
				</div>
			</div>
			<div class="wwg-header-badge">
				<span class="wwg-badge wwg-badge--large">
					👥 <?php echo $total_guests_count; ?> Tamu Terdaftar
				</span>
			</div>
		</div>
	</div>

	<!-- ── Notices ────────────────────────────────────────────── -->
	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="wwg-notice wwg-notice--success">✅ Undangan berhasil disimpan! Sekarang tambahkan daftar tamu.</div>
	<?php endif; ?>
	<?php if ( isset( $_GET['added'] ) ) :
		$added   = (int) $_GET['added'];
		$skipped = isset( $_GET['skipped'] ) ? (int) $_GET['skipped'] : 0;
	?>
		<div class="wwg-notice wwg-notice--success">
			✅ <strong><?php echo $added; ?> tamu</strong> berhasil ditambahkan.
			<?php if ( $skipped > 0 ) echo '<span class="wwg-notice__secondary">' . $skipped . ' nama dilewati (sudah ada atau kosong).</span>'; ?>
		</div>
	<?php endif; ?>
	<?php if ( isset( $_GET['deleted_guest'] ) ) : ?>
		<div class="wwg-notice wwg-notice--success">✅ Tamu berhasil dihapus.</div>
	<?php endif; ?>

	<!-- ── Two-Column Layout ──────────────────────────────────── -->
	<div class="wwg-guests-layout">

		<!-- ── LEFT: Tambah Tamu + Daftar Tamu ───────────────── -->
		<div class="wwg-guests-left">

			<!-- Add Guests Form -->
			<div class="wwg-section-card">
				<div class="wwg-section-card__header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; width: 100%;">
					<div style="display: flex; align-items: center; gap: 12px;">
						<span class="wwg-section-card__step">1</span>
						<div>
							<h2>Tambah Tamu</h2>
							<p>Satu baris = satu tamu. Format: <code>Nama</code> atau <code>Nama | 08xxx</code> atau <code>Nama,08xxx</code></p>
						</div>
					</div>
					<button type="button" id="btn-wa-import-trigger" class="wwg-btn wwg-btn--secondary wwg-btn--sm" style="cursor: pointer;">
						📥 Impor dari Kontak WA
					</button>
				</div>
				<div class="wwg-section-card__body">
					<form method="POST" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action"        value="wwg_add_guests">
						<input type="hidden" name="invitation_id" value="<?php echo esc_attr( $invitation_id ); ?>">
						<?php wp_nonce_field( 'wwg_add_guests', 'wwg_nonce' ); ?>

						<div class="wwg-field">
							<textarea
								name="guest_names"
								class="wwg-textarea wwg-textarea--guests"
								rows="8"
								placeholder="Bapak Ahmad | 08123456789&#10;Ibu Siti,0899999999&#10;Keluarga Budi&#10;..."
								required
							></textarea>
							<span class="wwg-hint" style="margin-top:4px;display:block">
								Separator nomor HP: <code>|</code> atau <code>,</code> &nbsp;&mdash;&nbsp; nomor opsional
							</span>
						</div>
						<button type="submit" class="wwg-btn wwg-btn--primary wwg-btn--full">
							&#43; Tambah Tamu ke Daftar
						</button>
					</form>
				</div>
			</div>

			<!-- Guest List Table -->
			<div class="wwg-section-card">
				<div class="wwg-section-card__header">
					<span class="wwg-section-card__step">2</span>
					<div>
						<h2>Daftar Tamu</h2>
						<p>Token unik 12 karakter otomatis dibuat per tamu</p>
					</div>
				</div>
				<div class="wwg-section-card__body wwg-section-card__body--flush">
					<!-- RSVP Stats Row (Image 2 style) -->
					<div class="wwg-rsvp-stats-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 10px; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
						<div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
							<div style="font-size: 18px; font-weight: 700; color: #0f172a;"><?php echo $stat_total; ?></div>
							<div style="font-size: 10px; color: #64748b; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">Total RSVP</div>
						</div>
						<div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #bbf7d0; border-radius: 10px; background: #f0fdf4; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
							<div style="font-size: 18px; font-weight: 700; color: #166534;"><?php echo $stat_hadir; ?></div>
							<div style="font-size: 10px; color: #15803d; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">✅ Hadir</div>
						</div>
						<div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
							<div style="font-size: 18px; font-weight: 700; color: #991b1b;"><?php echo $stat_absen; ?></div>
							<div style="font-size: 10px; color: #b91c1c; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">❌ Tidak Hadir</div>
						</div>
						<div class="wwg-rsvp-stat-card" style="padding: 10px; border: 1px solid #fef08a; border-radius: 10px; background: #fefce8; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
							<div style="font-size: 18px; font-weight: 700; color: #854d0e;"><?php echo $stat_ragu; ?></div>
							<div style="font-size: 10px; color: #a16207; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px;">🤔 Ragu-Ragu</div>
						</div>
					</div>

					<?php if ( empty( $guests ) && empty( $search ) ) : ?>
						<div class="wwg-empty-state wwg-empty-state--sm">
							<p>Belum ada tamu. Tambahkan nama tamu di atas.</p>
						</div>
					<?php else : ?>
						<div class="wwg-guest-search-wrap" style="display: flex; gap: 10px; padding: 12px 20px;">
							<form method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wwg-search-form" style="flex: 1; margin: 0;">
								<input type="hidden" name="page" value="wwg-guests">
								<input type="hidden" name="invitation_id" value="<?php echo esc_attr( $invitation_id ); ?>">
								<input type="text" name="s" class="wwg-input wwg-input--search"
								       value="<?php echo esc_attr( $search ); ?>"
								       placeholder="🔍 Cari nama tamu lalu tekan Enter..." style="width: 100%;">
								<?php if ( ! empty( $search ) ) : ?>
									<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wwg-guests', 'invitation_id' => $invitation_id ], admin_url( 'admin.php' ) ) ); ?>" class="wwg-search-clear" title="Clear Search" style="right: 15px;">✕</a>
								<?php endif; ?>
							</form>
							<select id="wwg-admin-filter-rsvp" class="wwg-input" style="width: 150px; background-color: #fff; border-color: #d1d5db; border-radius: 6px; padding: 0 10px; font-size: 13px;">
								<option value="all">Semua Status</option>
								<option value="belum">Belum RSVP</option>
								<option value="hadir">Hadir</option>
								<option value="tidak_hadir">Tidak Hadir</option>
								<option value="ragu_ragu">Ragu-Ragu</option>
							</select>
							<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=wwg_export_guests&invitation_id=' . $invitation_id ) ); ?>" class="wwg-btn wwg-btn--secondary" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 13px; text-decoration: none; padding: 0 14px; height: 35px; border-radius: 6px; box-sizing: border-box;">
								📥 Export CSV
							</a>
						</div>

						<?php if ( empty( $guests ) && ! empty( $search ) ) : ?>
							<div class="wwg-empty-state wwg-empty-state--sm">
								<p>Tamu dengan nama "<strong><?php echo esc_html( $search ); ?></strong>" tidak ditemukan.</p>
							</div>
						<?php else : ?>
							<div class="wwg-guest-table-wrap">
								<table class="wwg-guest-table" id="wwg-guest-table">
									<thead>
										<tr>
											<th>#</th>
											<th>Nama Tamu</th>
											<th>No. HP</th>
											<th>Status</th>
											<th>RSVP</th>
											<th>Ucapan</th>
											<th>Link</th>
											<th>Aksi</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $guests as $i => $guest ) :
											$token     = esc_html( $guest->token );
											$link      = $base_url . '?to=' . $guest->token;
											$del_url   = wp_nonce_url(
												add_query_arg(
													[
														'action'        => 'wwg_delete_guest',
														'guest_id'      => $guest->id,
														'invitation_id' => $invitation_id,
													],
													admin_url( 'admin-post.php' )
												),
												'wwg_del_guest_' . $guest->id
											);
										?>
										<tr class="wwg-guest-row" data-name="<?php echo esc_attr( strtolower( $guest->guest_name ) ); ?>">
											<td class="wwg-td-num"><?php echo $offset + $i + 1; ?></td>
											<td class="wwg-td-name">
												<strong><?php echo esc_html( $guest->guest_name ); ?></strong>
											</td>
											<!-- No. HP cell with inline edit -->
											<td class="wwg-td-phone" data-guest-id="<?php echo esc_attr( $guest->id ); ?>">
												<?php $phone = isset( $guest->phone ) ? $guest->phone : ''; ?>
												<span class="wwg-phone-display"><?php echo $phone ? esc_html( $phone ) : '<span class="wwg-text-muted">—</span>'; ?></span>
												<button type="button" class="wwg-btn-icon wwg-edit-phone"
													data-guest-id="<?php echo esc_attr( $guest->id ); ?>"
													data-phone="<?php echo esc_attr( $phone ); ?>"
													title="Edit nomor HP">✏️</button>
											</td>
											<td class="wwg-td-status">
												<span class="wwg-status-badge <?php echo $guest->is_sent ? 'wwg-status-badge--sent' : 'wwg-status-badge--unsent'; ?>"
												      data-guest-id="<?php echo esc_attr( $guest->id ); ?>"
												      data-status="<?php echo esc_attr( $guest->is_sent ); ?>"
												      title="Klik untuk mengubah status">
													<?php echo $guest->is_sent ? '✅ Terkirim' : '⏳ Belum'; ?>
												</span>
											</td>
											<td class="wwg-td-rsvp">
												<?php 
												$attendance = isset( $guest->attendance ) ? trim( $guest->attendance ) : '';
												if ( empty( $attendance ) ) {
													echo '<span class="wwg-badge wwg-badge--grey">⏳ Belum RSVP</span>';
												} else {
													$badge_class = 'wwg-badge--grey';
													$attendance_lower = strtolower( $attendance );
													if ( false !== strpos( $attendance_lower, 'tidak' ) || false !== strpos( $attendance_lower, 'absen' ) || false !== strpos( $attendance_lower, 'no' ) ) {
														$badge_class = 'wwg-badge--danger';
													} elseif ( false !== strpos( $attendance_lower, 'hadir' ) || false !== strpos( $attendance_lower, 'yes' ) ) {
														$badge_class = 'wwg-badge--success';
													} elseif ( false !== strpos( $attendance_lower, 'ragu' ) || false !== strpos( $attendance_lower, 'maybe' ) ) {
														$badge_class = 'wwg-badge--warning';
													}
													echo '<span class="wwg-badge ' . $badge_class . '" style="text-transform: capitalize;">' . esc_html( $attendance ) . '</span>';
												}
												?>
											</td>
											<td class="wwg-td-ucapan">
												<?php 
												$message = isset( $guest->message ) ? trim( $guest->message ) : '';
												if ( empty( $message ) ) {
													echo '<span class="wwg-text-muted">-</span>';
												} else {
													$truncated = mb_strimwidth( $message, 0, 30, '...' );
													echo '<span class="wwg-ucapan-text" title="' . esc_attr( $message ) . '">' . esc_html( $truncated ) . '</span>';
													echo ' <button class="wwg-btn-icon wwg-clear-message" data-guest-id="' . esc_attr( $guest->id ) . '" title="Hapus ucapan saja" style="margin-left:4px; color:var(--wwg-danger); font-size:12px; padding:0; display:inline-block; border:none; background:none; cursor:pointer;">✕</button>';
												}
												?>
											</td>
											<td class="wwg-td-link">
												<a href="<?php echo esc_url( $link ); ?>" target="_blank"
												   class="wwg-link-preview" title="<?php echo esc_attr( $link ); ?>">
													<?php echo esc_html( $base_url . '?to=' . substr( $guest->token, 0, 6 ) . '...' ); ?>
												</a>
												<button class="wwg-btn-icon wwg-copy-link"
												        data-copy="<?php echo esc_attr( $link ); ?>"
												        title="Salin link">📋</button>
											</td>
										<td class="wwg-td-action wwg-td-action--multi">
											<?php $phone = isset( $guest->phone ) ? $guest->phone : ''; ?>
											<button type="button"
												class="wwg-btn wwg-btn--wa-api wwg-btn--xs"
												data-guest-id="<?php echo esc_attr( $guest->id ); ?>"
												data-phone="<?php echo esc_attr( $phone ); ?>"
												data-guest-name="<?php echo esc_attr( $guest->guest_name ); ?>"
												data-link="<?php echo esc_attr( $link ); ?>"
												title="Kirim WA via API ke <?php echo esc_attr( $guest->guest_name ); ?>">
												📨
											</button>
											<a href="<?php echo esc_url( $del_url ); ?>"
											   class="wwg-btn wwg-btn--danger wwg-btn--xs wwg-confirm-delete"
											   data-confirm="Hapus tamu <?php echo esc_attr( $guest->guest_name ); ?>?">
												🗑️
											</a>
										</td>
										</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>

							<?php if ( $total_pages > 1 ) : ?>
								<div class="wwg-pagination">
									<?php
									echo paginate_links( [
										'base'      => add_query_arg( 'paged', '%#%' ),
										'format'    => '',
										'current'   => $paged,
										'total'     => $total_pages,
										'prev_text' => '« Prev',
										'next_text' => 'Next »',
										'type'      => 'plain',
									] );
									?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>

		</div>

		<!-- ── RIGHT: Generator Pesan WA ─────────────────────── -->
		<div class="wwg-guests-right">
			<div class="wwg-section-card wwg-section-card--sticky">
				<div class="wwg-section-card__header">
					<span class="wwg-section-card__step">3</span>
					<div>
						<h2>Generator Pesan WhatsApp</h2>
						<p>Generate pesan personal untuk semua tamu sekaligus</p>
					</div>
				</div>
				<div class="wwg-section-card__body">

					<?php if ( $total_guests_count === 0 ) : ?>
						<div class="wwg-empty-state wwg-empty-state--sm">
							<p>Tambahkan tamu terlebih dahulu untuk generate pesan.</p>
						</div>
					<?php else : ?>

						<!-- Template Preview -->
						<div class="wwg-field">
							<label>Preview Template</label>
							<div class="wwg-template-preview" id="wwg-template-preview">
								<?php echo nl2br( esc_html( isset( $inv->message_template ) ? $inv->message_template : '(Template belum diisi. Edit undangan untuk menambahkan template.)' ) ); ?>
							</div>
						</div>

						<!-- Hidden data for JS -->
						<script>
							window.wwgInvitation = {
								invitationId: <?php echo absint( $invitation_id ); ?>,
								coupleNameRaw: <?php echo json_encode( $inv->couple_name ); ?>,
								baseUrl: <?php echo json_encode( $base_url ); ?>,
								template: <?php echo json_encode( isset( $inv->message_template ) ? $inv->message_template : '' ); ?>,
								guests: null
							};
							window.wwgApiCfg = {
								apiUrl: <?php echo json_encode( get_option( 'wwg_whatsapp_api_url', '' ) ); ?>,
								apiConfigured: <?php echo get_option( 'wwg_whatsapp_api_url', '' ) ? 'true' : 'false'; ?>
							};
						</script>

						<!-- ── PANEL 1: Koneksi Chatery API ─────────────── -->
						<div class="wwg-api-panel" id="wwg-api-panel">
							<div class="wwg-api-panel__header">
								<span class="wwg-api-panel__icon">🔌</span>
								<span class="wwg-api-panel__title">1. Koneksi Chatery API</span>
							</div>
							<div class="wwg-api-panel__body" id="wwg-api-panel-body">
								<?php
								$cfg_url = get_option( 'wwg_whatsapp_api_url', '' );
								$cfg_key = get_option( 'wwg_whatsapp_api_key', '' );
								if ( $cfg_url ) : ?>
									<!-- API sudah dikonfigurasi -->
									<div class="wwg-api-status" id="wwg-api-status">
										<span class="wwg-api-dot wwg-api-dot--ok"></span>
										<span>✅ API dikonfigurasi: <code><?php echo esc_html( $cfg_url ); ?></code></span>
									</div>
									<div class="wwg-api-actions">
										<button type="button" id="wwg-test-api-btn" class="wwg-btn wwg-btn--secondary wwg-btn--xs">🟡 Test Koneksi</button>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-settings' ) ); ?>" class="wwg-btn wwg-btn--ghost wwg-btn--xs">⚙️ Ubah Pengaturan</a>
									</div>
									<div class="wwg-api-test-result" id="wwg-api-test-result"></div>
								<?php else : ?>
									<!-- API belum dikonfigurasi — tampilkan form inline -->
									<div class="wwg-api-status" id="wwg-api-status">
										<span class="wwg-api-dot wwg-api-dot--err"></span>
										<span>⚠️ API belum dikonfigurasi</span>
									</div>
									<div class="wwg-api-form" id="wwg-api-form">
										<input type="url" id="wwg-api-url-input" class="wwg-input wwg-input--sm"
											placeholder="http://localhost:3000" value="">
										<input type="text" id="wwg-api-key-input" class="wwg-input wwg-input--sm"
											placeholder="API Key (opsional)" value="">
										<div class="wwg-api-form-actions">
											<button type="button" id="wwg-save-api-btn" class="wwg-btn wwg-btn--success wwg-btn--xs">💾 Simpan API</button>
											<button type="button" id="wwg-test-api-btn" class="wwg-btn wwg-btn--secondary wwg-btn--xs">🟡 Test</button>
										</div>
										<div class="wwg-api-test-result" id="wwg-api-test-result"></div>
									</div>
								<?php endif; ?>
							</div>
						</div>

						<!-- ── PANEL 2: Sesi WhatsApp ───────────────────── -->
						<div class="wwg-wa-session" id="wwg-wa-session-panel">
							<div class="wwg-wa-session__header">
								<span class="wwg-wa-dot" id="wwg-wa-dot"></span>
								<span class="wwg-wa-session__icon">📱</span>
								<span class="wwg-wa-session__title">2. Sesi WhatsApp</span>
							</div>
							<div class="wwg-wa-session__body">
								<div class="wwg-wa-status-text" id="wwg-wa-status-text">Memuat status...</div>
								<div class="wwg-wa-actions">
									<button type="button" id="wwg-wa-connect-btn" class="wwg-btn wwg-btn--success wwg-btn--sm">🔌 Hubungkan WA</button>
									<button type="button" id="wwg-wa-disconnect-btn" class="wwg-btn wwg-btn--danger wwg-btn--sm" hidden>🔌 Putuskan</button>
								</div>
							</div>
						</div>

						<!-- ── PANEL 3: Pengaturan & Blast ──────────────── -->
						<div class="wwg-blast-settings" id="wwg-blast-settings-panel">
							<div class="wwg-blast-settings__header">
								<span class="wwg-blast-settings__icon">⚙️</span>
								<span class="wwg-blast-settings__title">3. Pengaturan & Blast</span>
							</div>
							<div class="wwg-blast-settings__body">
								<div class="wwg-blast-delay-row">
									<label for="wwg-blast-delay" class="wwg-blast-delay-label">Jeda antar pesan:</label>
									<div class="wwg-blast-delay-input-wrap">
										<input
											type="number"
											id="wwg-blast-delay"
											min="3"
											max="3600"
											value="5"
											class="wwg-blast-delay-input"
									>
										<span class="wwg-blast-delay-unit">detik</span>
									</div>
									<button type="button" id="wwg-save-blast-delay" class="wwg-btn wwg-btn--secondary wwg-btn--xs">
										💾 Simpan
									</button>
								</div>
								<span class="wwg-blast-delay-hint">Minimal 3 detik per tamu</span>

								<!-- Cooldown Status -->
								<div class="wwg-blast-cooldown" id="wwg-blast-cooldown">
									<span class="wwg-blast-cooldown__dot wwg-blast-cooldown__dot--loading"></span>
									<span class="wwg-blast-cooldown__text" id="wwg-cooldown-text">Memuat status...</span>
								</div>
							</div>
						</div>

						<!-- Blast Buttons Row -->
						<div class="wwg-blast-btn-row">
							<button type="button" id="wwg-generate-btn" class="wwg-btn wwg-btn--success">
								⚡ Generate <?php echo $total_guests_count; ?> Pesan
							</button>
							<button type="button" id="wwg-blast-auto-btn" class="wwg-btn wwg-btn--blast">
								🚀 Blast Otomatis
							</button>
						</div>

						<!-- Blast Progress Panel -->
						<div class="wwg-blast-progress" id="wwg-blast-progress" hidden>
							<div class="wwg-blast-progress__header">
								<span class="wwg-blast-progress__title">🔄 Blast berjalan...</span>
								<div class="wwg-blast-progress__controls">
									<button type="button" id="wwg-blast-pause" class="wwg-btn wwg-btn--secondary wwg-btn--xs">⏸️ Pause</button>
									<button type="button" id="wwg-blast-stop" class="wwg-btn wwg-btn--danger wwg-btn--xs">⏹️ Stop</button>
								</div>
							</div>
							<div class="wwg-blast-progress__bar-wrap">
								<div class="wwg-blast-progress__bar" id="wwg-blast-bar"></div>
							</div>
							<div class="wwg-blast-progress__info" id="wwg-blast-info"></div>
							<div class="wwg-blast-progress__next" id="wwg-blast-next"></div>
						</div>

						<!-- Generated Messages -->
						<div id="wwg-generated-messages" class="wwg-messages-list" hidden>
							<div class="wwg-messages-list__header">
								<h3>Pesan Siap Kirim</h3>
								<button type="button" id="wwg-copy-all" class="wwg-btn wwg-btn--secondary wwg-btn--sm">
									📋 Salin Semua Link
								</button>
							</div>
							
							<!-- Generator filter tabs & search -->
							<div class="wwg-gen-controls">
								<div class="wwg-gen-search-wrap">
									<input type="text" id="wwg-gen-search" class="wwg-input wwg-input--search-sm" placeholder="🔍 Cari pesan tamu...">
								</div>
								<div class="wwg-gen-tabs">
									<button type="button" class="wwg-gen-tab active" data-filter="all">Semua</button>
									<button type="button" class="wwg-gen-tab" data-filter="unsent">Belum Kirim</button>
									<button type="button" class="wwg-gen-tab" data-filter="sent">Terkirim</button>
								</div>
							</div>

							<div id="wwg-messages-container"></div>
							
							<!-- Generator Pagination Controls -->
							<div id="wwg-gen-pagination" class="wwg-gen-pagination"></div>
						</div>

					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

</div>

<!-- ── QR Code Modal ───────────────────────────────── -->
<div id="wwg-qr-modal" class="wwg-qr-modal" hidden>
	<div class="wwg-qr-modal__backdrop" id="wwg-qr-close"></div>
	<div class="wwg-qr-modal__box">
		<div class="wwg-qr-modal__header">
			<h3>📱 Scan QR Code dengan WhatsApp</h3>
			<button type="button" id="wwg-qr-close-btn" class="wwg-btn wwg-btn--ghost wwg-btn--sm">✕ Tutup</button>
		</div>
		<div class="wwg-qr-modal__body">
			<div class="wwg-qr-spinner" id="wwg-qr-spinner">Memuat QR Code...</div>
			<img id="wwg-qr-image" src="" alt="QR Code WhatsApp" class="wwg-qr-image" hidden>
			<p class="wwg-qr-hint">
				1. Buka <strong>WhatsApp</strong> di HP<br>
				2. Ketuk <strong>Menu (⋮) → Perangkat Tertaut</strong><br>
				3. Ketuk <strong>Tautkan Perangkat</strong> → Scan QR<br>
				<span class="wwg-qr-refresh-hint">↻ QR otomatis refresh tiap 20 detik</span>
			</p>
		</div>
	</div>
</div>

<!-- ── WA Contacts Importer Modal ────────────────────── -->
<div id="modal-wa-contacts" class="wwg-modal" style="display: none;">
	<div class="wwg-modal__backdrop" onclick="jQuery('#modal-wa-contacts').hide()"></div>
	<div class="wwg-modal__box" style="max-width: 600px; text-align: left; padding: 24px;">
		<div class="wwg-modal__header" style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid var(--wwg-gray-200); margin-bottom: 16px;">
			<h3 style="margin: 0; font-size: 16px; font-weight: 700; color: var(--wwg-gray-800);">📥 Impor Kontak WhatsApp</h3>
			<button type="button" class="wwg-modal__close" onclick="jQuery('#modal-wa-contacts').hide()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: var(--wwg-gray-400);">✕</button>
		</div>
		<div class="wwg-modal__body" style="padding: 0;">
			<div style="margin-bottom: 16px;">
				<input type="text" id="wa-contact-search" class="wwg-input" placeholder="🔍 Cari nama atau nomor kontak..." style="width: 100%; margin: 0;">
			</div>
			<div id="wa-contacts-container" style="max-height: 300px; overflow-y: auto; border: 1.5px solid var(--wwg-gray-200); border-radius: var(--wwg-radius); padding: 10px; background: var(--wwg-gray-50);">
				<div class="wwg-loading" style="padding: 30px 0; text-align: center; color: var(--wwg-gray-400);">⏳ Memuat kontak WhatsApp...</div>
			</div>
			<div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; border-top: 1px solid var(--wwg-gray-200); padding-top: 16px;">
				<label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; cursor: pointer; color: var(--wwg-gray-700);">
					<input type="checkbox" id="cb-select-all-contacts" style="width: 16px; height: 16px; accent-color: var(--wwg-primary); cursor: pointer;">
					<span>Pilih Semua (<span id="visible-contacts-count">0</span>)</span>
				</label>
				<div style="display: flex; gap: 8px;">
					<button type="button" class="wwg-btn wwg-btn--ghost wwg-btn--sm" onclick="jQuery('#modal-wa-contacts').hide()">Batal</button>
					<button type="button" id="btn-wa-import-submit" class="wwg-btn wwg-btn--primary wwg-btn--sm" disabled>
						Impor Terpilih (<span id="import-selected-count">0</span>)
					</button>
				</div>
			</div>
		</div>
	</div>
</div>
