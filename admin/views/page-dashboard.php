<?php
/**
 * Admin View: Dashboard – daftar semua undangan.
 *
 * @var WWG_Invitation $invitation_model
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$invitation_model = new WWG_Invitation();
$invitations      = $invitation_model->get_all();

// Show transient notice
$notice = get_transient( 'wwg_admin_notice_' . get_current_user_id() );
if ( $notice ) {
	delete_transient( 'wwg_admin_notice_' . get_current_user_id() );
}
?>
<div class="wrap wwg-wrap">

	<!-- ── Header ─────────────────────────────────────────────── -->
	<div class="wwg-page-header">
		<div class="wwg-page-header__inner">
			<div class="wwg-page-header__title">
				<span class="wwg-logo">💌</span>
				<div>
					<h1>Wedding WA Generator</h1>
					<p>Generator undangan WhatsApp dengan link unik per tamu</p>
				</div>
			</div>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-invitation' ) ); ?>"
			   class="wwg-btn wwg-btn--primary">
				＋ Buat Undangan Baru
			</a>
		</div>
	</div>

	<!-- ── Notices ────────────────────────────────────────────── -->
	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="wwg-notice wwg-notice--success">✅ Undangan berhasil dihapus.</div>
	<?php endif; ?>

	<?php if ( $notice ) : ?>
		<div class="wwg-notice wwg-notice--<?php echo esc_attr( $notice['type'] ); ?>">
			<?php echo esc_html( $notice['message'] ); ?>
		</div>
	<?php endif; ?>

	<!-- ── Stats Bar ──────────────────────────────────────────── -->
	<div class="wwg-stats-bar">
		<div class="wwg-stat-card">
			<span class="wwg-stat-card__number"><?php echo count( $invitations ); ?></span>
			<span class="wwg-stat-card__label">Total Undangan</span>
		</div>
		<div class="wwg-stat-card">
			<span class="wwg-stat-card__number"><?php echo array_sum( array_column( $invitations, 'guest_count' ) ); ?></span>
			<span class="wwg-stat-card__label">Total Tamu</span>
		</div>
	</div>

	<!-- ── Invitation List ────────────────────────────────────── -->
	<?php if ( empty( $invitations ) ) : ?>
		<div class="wwg-empty-state">
			<div class="wwg-empty-state__icon">💍</div>
			<h2>Belum ada undangan</h2>
			<p>Mulai dengan membuat undangan pertama untuk pasangan pengantin.</p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wwg-invitation' ) ); ?>"
			   class="wwg-btn wwg-btn--primary">
				＋ Buat Undangan Pertama
			</a>
		</div>

	<?php else : ?>
		<div class="wwg-card-grid">
			<?php foreach ( $invitations as $inv ) :
				$delete_url = wp_nonce_url(
					add_query_arg(
						[ 'action' => 'wwg_delete_invitation', 'id' => $inv->id ],
						admin_url( 'admin-post.php' )
					),
					'wwg_delete_' . $inv->id
				);
				$guests_url = add_query_arg(
					[ 'page' => 'wwg-guests', 'invitation_id' => $inv->id ],
					admin_url( 'admin.php' )
				);
				$edit_url = add_query_arg(
					[ 'page' => 'wwg-invitation-edit', 'invitation_id' => $inv->id ],
					admin_url( 'admin.php' )
				);
			?>
			<div class="wwg-inv-card">
				<div class="wwg-inv-card__header">
					<div class="wwg-inv-card__couple">
						<span class="wwg-inv-card__icon">💍</span>
						<div>
							<h3><?php echo esc_html( $inv->couple_name ); ?></h3>
							<code class="wwg-slug">/?to=token &rarr; <?php echo esc_html( $inv->slug ); ?></code>
						</div>
					</div>
				</div>

				<div class="wwg-inv-card__body">
					<div class="wwg-inv-card__url">
						<span class="wwg-label">URL Undangan</span>
						<a href="<?php echo esc_url( $inv->base_url ); ?>" target="_blank" class="wwg-url-preview">
							<?php echo esc_html( rtrim( $inv->base_url, '/' ) . '/' ); ?>
						</a>
					</div>
					<div class="wwg-inv-card__meta">
						<div class="wwg-badge">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
							<strong><?php echo (int) $inv->guest_count; ?></strong> Tamu
						</div>
						<div class="wwg-badge wwg-badge--date">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
							<?php echo esc_html( date_i18n( 'd M Y', strtotime( $inv->created_at ) ) ); ?>
						</div>
					</div>
				</div>

				<div class="wwg-inv-card__footer">
					<a href="<?php echo esc_url( $guests_url ); ?>" class="wwg-btn wwg-btn--primary wwg-btn--sm">
						📋 Kelola Tamu
					</a>
					<a href="<?php echo esc_url( $edit_url ); ?>" class="wwg-btn wwg-btn--secondary wwg-btn--sm">
						✏️ Edit
					</a>
					<button class="wwg-btn wwg-btn--danger wwg-btn--sm wwg-btn--delete"
					        data-href="<?php echo esc_attr( $delete_url ); ?>"
					        data-name="<?php echo esc_attr( $inv->couple_name ); ?>">
						🗑️ Hapus
					</button>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</div>

<!-- Delete Confirmation Modal -->
<div id="wwg-modal-delete" class="wwg-modal" hidden>
	<div class="wwg-modal__backdrop"></div>
	<div class="wwg-modal__box">
		<div class="wwg-modal__icon">⚠️</div>
		<h3>Hapus Undangan?</h3>
		<p>Undangan <strong id="wwg-modal-name"></strong> dan semua data tamu akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p>
		<div class="wwg-modal__actions">
			<button id="wwg-modal-cancel" class="wwg-btn wwg-btn--secondary">Batal</button>
			<a id="wwg-modal-confirm" href="#" class="wwg-btn wwg-btn--danger">Ya, Hapus</a>
		</div>
	</div>
</div>
