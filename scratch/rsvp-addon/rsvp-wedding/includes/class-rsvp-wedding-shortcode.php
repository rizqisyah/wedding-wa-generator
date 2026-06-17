<?php
/**
 * Kelas Shortcode RSVP Wedding
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Shortcode {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode( 'rsvp_wedding', array( $this, 'render_shortcode' ) );
        add_shortcode( 'rsvp_wedding_review', array( $this, 'render_review_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function enqueue_assets() {
        $gfont_url = RSVP_Wedding_Settings::get_google_font_url();
        if ( $gfont_url ) {
            wp_enqueue_style( 'rsvp-wedding-gfonts', $gfont_url, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
        }

        wp_enqueue_style(
            'rsvp-wedding-public',
            RSVP_WEDDING_PLUGIN_URL . 'public/css/rsvp-wedding-public.css',
            array(),
            RSVP_WEDDING_VERSION
        );

        wp_add_inline_style( 'rsvp-wedding-public', RSVP_Wedding_Settings::build_css() );

        wp_enqueue_script(
            'rsvp-wedding-public',
            RSVP_WEDDING_PLUGIN_URL . 'public/js/rsvp-wedding-public.js',
            array( 'jquery' ),
            RSVP_WEDDING_VERSION,
            true
        );

        wp_localize_script(
            'rsvp-wedding-public',
            'rsvpWeddingAjax',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'rsvp_wedding_nonce' ),
                'i18n'     => array(
                    'mengisi'       => __( 'Harap isi semua kolom yang wajib diisi.', 'rsvp-wedding' ),
                    'mengirim'      => __( 'Mengirim...', 'rsvp-wedding' ),
                    'kirim'         => RSVP_Wedding_Settings::get( 'label_kirim' ),
                    'error'         => __( 'Terjadi kesalahan. Silakan coba lagi.', 'rsvp-wedding' ),
                    'showing'       => __( 'Showing', 'rsvp-wedding' ),
                    'to'            => __( 'to', 'rsvp-wedding' ),
                    'of'            => __( 'of', 'rsvp-wedding' ),
                    'entries'       => __( 'entries', 'rsvp-wedding' ),
                    'previous'      => __( 'Previous', 'rsvp-wedding' ),
                    'next'          => __( 'Next', 'rsvp-wedding' ),
                    'no_data'       => __( 'Belum ada data RSVP yang cocok.', 'rsvp-wedding' ),
                    'export_title'  => __( 'rsvp-review', 'rsvp-wedding' ),
                ),
            )
        );
    }

    public function render_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'limit'    => RSVP_Wedding_Settings::get( 'limit_tampil' ),
                'title'    => '',
                'subtitle' => '',
            ),
            $atts,
            'rsvp_wedding'
        );

        $s               = RSVP_Wedding_Settings::get_settings();
        if ( '' !== $atts['title'] ) {
            $s['judul_form'] = sanitize_text_field( $atts['title'] );
        }
        if ( '' !== $atts['subtitle'] ) {
            $s['subjudul_form'] = sanitize_textarea_field( $atts['subtitle'] );
        }
        $invitation_slug = $this->detect_invitation_slug( true );
        $entries         = RSVP_Wedding_DB::get_public_entries( absint( $atts['limit'] ), $invitation_slug );

        ob_start();
        ?>
        <div class="rsvp-wedding-wrap" id="rsvp-wedding-app">

            <?php if ( ! empty( $s['judul_form'] ) ) : ?>
            <div class="rsvp-wedding-header">
                <h2 class="rsvp-judul"><?php echo esc_html( $s['judul_form'] ); ?></h2>
                <?php if ( ! empty( $s['subjudul_form'] ) ) : ?>
                <p class="rsvp-subjudul"><?php echo esc_html( $s['subjudul_form'] ); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="rsvp-form-container">
                <form id="rsvp-wedding-form" class="rsvp-form" novalidate>
                    <?php wp_nonce_field( 'rsvp_wedding_nonce', 'rsvp_nonce_field' ); ?>
                    <input type="hidden" id="rsvp-invitation-slug" value="<?php echo esc_attr( $invitation_slug ); ?>" />

                    <div class="rsvp-field">
                        <label for="rsvp-nama"><?php echo esc_html( $s['label_nama'] ); ?> <span class="rsvp-required">*</span></label>
                        <input type="text" id="rsvp-nama" name="rsvp_nama" placeholder="<?php echo esc_attr( $s['placeholder_nama'] ); ?>" maxlength="100" autocomplete="name" required />
                    </div>

                    <div class="rsvp-field">
                        <label for="rsvp-ucapan"><?php echo esc_html( $s['label_ucapan'] ); ?> <span class="rsvp-required">*</span></label>
                        <textarea id="rsvp-ucapan" name="rsvp_ucapan" placeholder="<?php echo esc_attr( $s['placeholder_ucapan'] ); ?>" rows="4" maxlength="1000" required></textarea>
                    </div>

                    <div class="rsvp-field">
                        <label for="rsvp-kehadiran"><?php echo esc_html( $s['label_kehadiran'] ); ?> <span class="rsvp-required">*</span></label>
                        <select id="rsvp-kehadiran" name="rsvp_kehadiran" required>
                            <option value="">-- Pilih Konfirmasi --</option>
                            <option value="hadir">✅ Hadir</option>
                            <option value="tidak_hadir">❌ Tidak Hadir</option>
                            <option value="ragu_ragu">🤔 Ragu-Ragu</option>
                        </select>
                    </div>

                    <div class="rsvp-form-footer">
                        <button type="submit" class="rsvp-btn-kirim" id="rsvp-submit-btn">
                            <span class="rsvp-btn-text"><?php echo esc_html( $s['label_kirim'] ); ?></span>
                            <span class="rsvp-btn-loader" aria-hidden="true"></span>
                        </button>
                    </div>

                    <div class="rsvp-message" id="rsvp-message" role="alert" aria-live="polite"></div>
                </form>
            </div>

            <div class="rsvp-ucapan-section" id="rsvp-ucapan-list">
                <div class="rsvp-ucapan-header">
                    <span class="rsvp-ucapan-icon">💌</span>
                    <span class="rsvp-ucapan-count-label">
                        <strong id="rsvp-total-count"><?php echo esc_html( RSVP_Wedding_DB::count_entries( $invitation_slug ) ); ?></strong>
                        <?php esc_html_e( 'Ucapan', 'rsvp-wedding' ); ?>
                    </span>
                </div>

                <div class="rsvp-ucapan-list" id="rsvp-ucapan-container">
                    <?php if ( ! empty( $entries ) ) : ?>
                        <?php foreach ( $entries as $entry ) : ?>
                            <?php echo $this->render_ucapan_item( $entry ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div class="rsvp-empty-state" id="rsvp-empty">
                            <span class="rsvp-empty-icon">🌸</span>
                            <p><?php esc_html_e( 'Jadilah yang pertama memberikan ucapan!', 'rsvp-wedding' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php
        return ob_get_clean();
    }

    public function render_review_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'limit'        => 500,
                'title'        => '',
                'subtitle'     => '',
                'require_id'   => 'false',
            ),
            $atts,
            'rsvp_wedding_review'
        );

        $invitation_slug = $this->detect_invitation_slug( false );
        $entries         = RSVP_Wedding_DB::get_public_entries( absint( $atts['limit'] ), $invitation_slug );
        $counts          = RSVP_Wedding_DB::count_by_kehadiran( $invitation_slug );
        $total           = RSVP_Wedding_DB::count_entries( $invitation_slug );
        $title           = ! empty( $atts['title'] ) ? $atts['title'] : get_the_title();
        $subtitle        = ! empty( $atts['subtitle'] ) ? $atts['subtitle'] : __( 'Pratinjau Widget RSVP — Data asli akan ditampilkan saat halaman dibuka dengan parameter ?id=slug-undangan', 'rsvp-wedding' );
        $require_id      = filter_var( $atts['require_id'], FILTER_VALIDATE_BOOLEAN );

        ob_start();
        ?>
        <div class="rsvp-review-wrap" id="rsvp-review-app" data-empty-text="<?php echo esc_attr__( 'Belum ada data RSVP yang cocok.', 'rsvp-wedding' ); ?>">
            <div class="rsvp-review-header">
                <h2 class="rsvp-review-title"><?php echo esc_html( $title ); ?></h2>
                <p class="rsvp-review-subtitle"><?php echo esc_html( $subtitle ); ?></p>
            </div>

            <?php if ( $require_id && empty( $invitation_slug ) ) : ?>
                <div class="rsvp-review-notice"><?php esc_html_e( 'Parameter ?id=slug-undangan belum diberikan.', 'rsvp-wedding' ); ?></div>
            <?php else : ?>
                <div class="rsvp-review-stats">
                    <div class="rsvp-stat-card">
                        <span class="rsvp-stat-label"><?php esc_html_e( 'Total Ucapan', 'rsvp-wedding' ); ?></span>
                        <strong class="rsvp-stat-value"><?php echo esc_html( $total ); ?></strong>
                    </div>
                    <div class="rsvp-stat-card">
                        <span class="rsvp-stat-label"><?php esc_html_e( 'Hadir', 'rsvp-wedding' ); ?></span>
                        <strong class="rsvp-stat-value is-success"><?php echo esc_html( $counts['hadir'] ); ?></strong>
                    </div>
                    <div class="rsvp-stat-card">
                        <span class="rsvp-stat-label"><?php esc_html_e( 'Tidak Hadir', 'rsvp-wedding' ); ?></span>
                        <strong class="rsvp-stat-value is-danger"><?php echo esc_html( $counts['tidak_hadir'] ); ?></strong>
                    </div>
                    <div class="rsvp-stat-card">
                        <span class="rsvp-stat-label"><?php esc_html_e( 'Masih Ragu', 'rsvp-wedding' ); ?></span>
                        <strong class="rsvp-stat-value is-warning"><?php echo esc_html( $counts['ragu_ragu'] ); ?></strong>
                    </div>
                </div>

                <div class="rsvp-review-panel">
                    <div class="rsvp-review-toolbar">
                        <div class="rsvp-review-toolbar-left">
                            <input type="search" class="rsvp-review-search" id="rsvp-review-search" placeholder="<?php echo esc_attr__( 'Cari nama atau ucapan...', 'rsvp-wedding' ); ?>" />
                        </div>
                        <div class="rsvp-review-toolbar-right">
                            <select id="rsvp-review-filter-status" class="rsvp-review-select">
                                <option value="all"><?php esc_html_e( 'All Status', 'rsvp-wedding' ); ?></option>
                                <option value="hadir"><?php esc_html_e( 'Hadir', 'rsvp-wedding' ); ?></option>
                                <option value="tidak_hadir"><?php esc_html_e( 'Tidak Hadir', 'rsvp-wedding' ); ?></option>
                                <option value="ragu_ragu"><?php esc_html_e( 'Ragu-Ragu', 'rsvp-wedding' ); ?></option>
                            </select>
                            <select id="rsvp-review-per-page" class="rsvp-review-select">
                                <option value="10">10 entries</option>
                                <option value="25">25 entries</option>
                                <option value="50">50 entries</option>
                                <option value="100">100 entries</option>
                            </select>
                            <button type="button" class="rsvp-review-export" id="rsvp-review-export"><?php esc_html_e( 'Export CSV', 'rsvp-wedding' ); ?></button>
                        </div>
                    </div>

                    <div class="rsvp-review-table-wrap">
                        <table class="rsvp-review-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Nama Tamu', 'rsvp-wedding' ); ?></th>
                                    <th><?php esc_html_e( 'Ucapan', 'rsvp-wedding' ); ?></th>
                                    <th><?php esc_html_e( 'Status', 'rsvp-wedding' ); ?></th>
                                    <th><?php esc_html_e( 'Tanggal', 'rsvp-wedding' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="rsvp-review-tbody">
                                <?php if ( ! empty( $entries ) ) : ?>
                                    <?php foreach ( $entries as $entry ) : ?>
                                        <?php echo $this->render_review_row( $entry ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr class="rsvp-review-empty-row"><td colspan="4"><?php esc_html_e( 'Belum ada data RSVP.', 'rsvp-wedding' ); ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="rsvp-review-footer">
                        <div class="rsvp-review-info" id="rsvp-review-info">Showing 0 to 0 of 0 entries</div>
                        <div class="rsvp-review-pagination" id="rsvp-review-pagination"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_ucapan_item( $entry ) {
        $kehadiran_map = array(
            'hadir'       => array( 'label' => 'Hadir', 'icon' => '✅', 'class' => 'hadir' ),
            'tidak_hadir' => array( 'label' => 'Tidak Hadir', 'icon' => '❌', 'class' => 'tidak-hadir' ),
            'ragu_ragu'   => array( 'label' => 'Ragu-Ragu', 'icon' => '🤔', 'class' => 'ragu-ragu' ),
        );

        $kehadiran_key  = sanitize_key( $entry['kehadiran'] );
        $kehadiran_info = isset( $kehadiran_map[ $kehadiran_key ] ) ? $kehadiran_map[ $kehadiran_key ] : array( 'label' => 'Hadir', 'icon' => '✅', 'class' => 'hadir' );
        $tanggal        = wp_date( 'd M Y · H:i', strtotime( $entry['created_at'] ) );
        $inisial        = mb_strtoupper( mb_substr( $entry['nama'], 0, 1, 'UTF-8' ), 'UTF-8' );

        ob_start();
        ?>
        <div class="rsvp-ucapan-item rsvp-kehadiran-<?php echo esc_attr( $kehadiran_info['class'] ); ?>" data-id="<?php echo esc_attr( $entry['id'] ); ?>">
            <div class="rsvp-ucapan-avatar"><span class="rsvp-avatar-inisial"><?php echo esc_html( $inisial ); ?></span></div>
            <div class="rsvp-ucapan-body">
                <div class="rsvp-ucapan-meta">
                    <span class="rsvp-ucapan-nama"><?php echo esc_html( $entry['nama'] ); ?></span>
                    <span class="rsvp-kehadiran-badge rsvp-badge-<?php echo esc_attr( $kehadiran_info['class'] ); ?>"><?php echo esc_html( $kehadiran_info['icon'] . ' ' . $kehadiran_info['label'] ); ?></span>
                </div>
                <p class="rsvp-ucapan-teks"><?php echo nl2br( esc_html( $entry['ucapan'] ) ); ?></p>
                <span class="rsvp-ucapan-tanggal"><?php echo esc_html( $tanggal ); ?></span>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_review_row( $entry ) {
        $status_map = array(
            'hadir'       => array( 'label' => 'Hadir', 'class' => 'hadir' ),
            'tidak_hadir' => array( 'label' => 'Tidak Hadir', 'class' => 'tidak-hadir' ),
            'ragu_ragu'   => array( 'label' => 'Ragu-Ragu', 'class' => 'ragu-ragu' ),
        );

        $key    = sanitize_key( $entry['kehadiran'] );
        $status = isset( $status_map[ $key ] ) ? $status_map[ $key ] : $status_map['hadir'];
        $date   = wp_date( 'd M Y, H:i', strtotime( $entry['created_at'] ) );

        ob_start();
        ?>
        <tr class="rsvp-review-row" data-name="<?php echo esc_attr( strtolower( $entry['nama'] ) ); ?>" data-message="<?php echo esc_attr( strtolower( $entry['ucapan'] ) ); ?>" data-status="<?php echo esc_attr( $key ); ?>">
            <td class="rsvp-review-name"><?php echo esc_html( $entry['nama'] ); ?></td>
            <td class="rsvp-review-message"><?php echo esc_html( $entry['ucapan'] ); ?></td>
            <td><span class="rsvp-review-badge is-<?php echo esc_attr( $status['class'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span></td>
            <td class="rsvp-review-date"><?php echo esc_html( $date ); ?></td>
        </tr>
        <?php
        return ob_get_clean();
    }

    private function detect_invitation_slug( $allow_path_fallback = true ) {
        if ( isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return sanitize_title( wp_unslash( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }

        if ( ! $allow_path_fallback ) {
            return '';
        }

        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( empty( $request_uri ) ) {
            return '';
        }

        $path     = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
        $segments = array_values( array_filter( explode( '/', $path ) ) );

        if ( empty( $segments ) ) {
            return '';
        }

        return sanitize_title( end( $segments ) );
    }
}
