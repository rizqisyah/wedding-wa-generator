<?php
/**
 * View: Halaman Utama - Daftar RSVP
 * Variabel tersedia: $entries, $counts, $total
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$kehadiran_labels = array(
    'hadir'       => 'Hadir',
    'tidak_hadir' => 'Tidak Hadir',
    'ragu_ragu'   => 'Ragu-Ragu',
);
?>
<div class="wrap rsvp-admin-wrap">
    <h1 class="rsvp-admin-title">
        💌 <?php esc_html_e( 'RSVP Wedding — Daftar Tamu', 'rsvp-wedding' ); ?>
    </h1>

    <!-- Statistik -->
    <div class="rsvp-stats-row">
        <div class="rsvp-stat-card rsvp-stat-total">
            <span class="rsvp-stat-icon">👥</span>
            <div class="rsvp-stat-body">
                <span class="rsvp-stat-num"><?php echo esc_html( $total ); ?></span>
                <span class="rsvp-stat-label">Total RSVP</span>
            </div>
        </div>
        <div class="rsvp-stat-card rsvp-stat-hadir">
            <span class="rsvp-stat-icon">✅</span>
            <div class="rsvp-stat-body">
                <span class="rsvp-stat-num"><?php echo esc_html( $counts['hadir'] ); ?></span>
                <span class="rsvp-stat-label">Hadir</span>
            </div>
        </div>
        <div class="rsvp-stat-card rsvp-stat-tidak">
            <span class="rsvp-stat-icon">❌</span>
            <div class="rsvp-stat-body">
                <span class="rsvp-stat-num"><?php echo esc_html( $counts['tidak_hadir'] ); ?></span>
                <span class="rsvp-stat-label">Tidak Hadir</span>
            </div>
        </div>
        <div class="rsvp-stat-card rsvp-stat-ragu">
            <span class="rsvp-stat-icon">🤔</span>
            <div class="rsvp-stat-body">
                <span class="rsvp-stat-num"><?php echo esc_html( $counts['ragu_ragu'] ); ?></span>
                <span class="rsvp-stat-label">Ragu-Ragu</span>
            </div>
        </div>
    </div>

    <!-- Shortcode info & tombol hapus semua -->
    <div class="rsvp-action-bar">
        <div class="rsvp-shortcode-info">
            <strong><?php esc_html_e( 'Shortcode:', 'rsvp-wedding' ); ?></strong>
            <code>[rsvp_wedding]</code>
            <span class="rsvp-hint">— Tempel di halaman/postingan manapun</span>
        </div>
        <?php if ( $total > 0 ) : ?>
        <button
            type="button"
            id="rsvp-delete-all-btn"
            class="button button-secondary rsvp-btn-danger"
        >
            🗑️ <?php esc_html_e( 'Hapus Semua RSVP', 'rsvp-wedding' ); ?>
        </button>
        <?php endif; ?>
    </div>

    <!-- Tabel data -->
    <div class="rsvp-table-container">
        <?php if ( ! empty( $entries ) ) : ?>
        <table class="wp-list-table widefat fixed striped rsvp-table">
            <thead>
                <tr>
                    <th scope="col" style="width:40px">#</th>
                    <th scope="col" style="width:150px"><?php esc_html_e( 'Nama', 'rsvp-wedding' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Ucapan & Doa', 'rsvp-wedding' ); ?></th>
                    <th scope="col" style="width:130px"><?php esc_html_e( 'Kehadiran', 'rsvp-wedding' ); ?></th>
                    <th scope="col" style="width:160px"><?php esc_html_e( 'Waktu', 'rsvp-wedding' ); ?></th>
                    <th scope="col" style="width:80px"><?php esc_html_e( 'Aksi', 'rsvp-wedding' ); ?></th>
                </tr>
            </thead>
            <tbody id="rsvp-table-body">
                <?php foreach ( $entries as $i => $entry ) :
                    $kehadiran_key   = sanitize_key( $entry['kehadiran'] );
                    $kehadiran_label = isset( $kehadiran_labels[ $kehadiran_key ] ) ? $kehadiran_labels[ $kehadiran_key ] : '-';
                    $badge_class     = 'rsvp-badge-' . str_replace( '_', '-', $kehadiran_key );
                ?>
                <tr id="rsvp-row-<?php echo esc_attr( $entry['id'] ); ?>">
                    <td><?php echo esc_html( $i + 1 ); ?></td>
                    <td><strong><?php echo esc_html( $entry['nama'] ); ?></strong></td>
                    <td><span class="rsvp-ucapan-preview"><?php echo esc_html( $entry['ucapan'] ); ?></span></td>
                    <td>
                        <span class="rsvp-admin-badge <?php echo esc_attr( $badge_class ); ?>">
                            <?php echo esc_html( $kehadiran_label ); ?>
                        </span>
                    </td>
                    <td>
                        <small><?php echo esc_html( wp_date( 'd M Y H:i', strtotime( $entry['created_at'] ) ) ); ?></small>
                    </td>
                    <td>
                        <button
                            type="button"
                            class="button button-small rsvp-delete-btn"
                            data-id="<?php echo esc_attr( $entry['id'] ); ?>"
                            title="<?php esc_attr_e( 'Hapus', 'rsvp-wedding' ); ?>"
                        >🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else : ?>
        <div class="rsvp-empty-admin">
            <span>🌸</span>
            <p><?php esc_html_e( 'Belum ada RSVP yang masuk.', 'rsvp-wedding' ); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>
