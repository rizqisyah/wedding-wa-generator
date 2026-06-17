<?php
/**
 * View: Halaman Pengaturan Tampilan
 * Variabel tersedia: $settings, $saved
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$google_fonts = array(
    'Playfair Display', 'Lora', 'Cormorant Garamond', 'EB Garamond',
    'Crimson Text', 'Libre Baskerville', 'Merriweather',
    'Roboto', 'Open Sans', 'Montserrat', 'Raleway', 'Poppins', 'Nunito',
    'Dancing Script', 'Great Vibes', 'Pacifico', 'Sacramento',
    'Georgia', 'Times New Roman', 'Arial', 'Helvetica',
);
?>
<div class="wrap rsvp-admin-wrap">
    <h1 class="rsvp-admin-title">
        🎨 <?php esc_html_e( 'Pengaturan Tampilan RSVP Wedding', 'rsvp-wedding' ); ?>
    </h1>

    <?php if ( $saved ) : ?>
    <div class="notice notice-success is-dismissible">
        <p>✅ <?php esc_html_e( 'Pengaturan berhasil disimpan!', 'rsvp-wedding' ); ?></p>
    </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rsvp-settings-form">
        <?php wp_nonce_field( 'rsvp_wedding_save_settings' ); ?>
        <input type="hidden" name="action" value="rsvp_wedding_save_settings" />

        <div class="rsvp-settings-layout">

            <!-- ===== KOLOM KIRI ===== -->
            <div class="rsvp-settings-col">

                <!-- Judul & Subjudul -->
                <div class="rsvp-settings-card">
                    <h2 class="rsvp-card-title">📝 Teks Form</h2>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Judul Form', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[judul_form]" value="<?php echo esc_attr( $settings['judul_form'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Sub-judul Form', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[subjudul_form]" value="<?php echo esc_attr( $settings['subjudul_form'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Label Nama', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[label_nama]" value="<?php echo esc_attr( $settings['label_nama'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Label Ucapan', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[label_ucapan]" value="<?php echo esc_attr( $settings['label_ucapan'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Label Kehadiran', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[label_kehadiran]" value="<?php echo esc_attr( $settings['label_kehadiran'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Teks Tombol Kirim', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[label_kirim]" value="<?php echo esc_attr( $settings['label_kirim'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Placeholder Nama', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[placeholder_nama]" value="<?php echo esc_attr( $settings['placeholder_nama'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Placeholder Ucapan', 'rsvp-wedding' ); ?></label>
                        <input type="text" name="rsvp_settings[placeholder_ucapan]" value="<?php echo esc_attr( $settings['placeholder_ucapan'] ); ?>" class="regular-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Maks. Ucapan Ditampilkan', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[limit_tampil]" value="<?php echo esc_attr( $settings['limit_tampil'] ); ?>" min="5" max="200" class="small-text" />
                        <span class="description">entri terakhir</span>
                    </div>
                </div>

                <!-- Tipografi -->
                <div class="rsvp-settings-card">
                    <h2 class="rsvp-card-title">🔤 Tipografi</h2>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Jenis Font', 'rsvp-wedding' ); ?></label>
                        <select name="rsvp_settings[font_family]">
                            <?php foreach ( $google_fonts as $font ) : ?>
                            <option value="<?php echo esc_attr( $font ); ?>" <?php selected( $settings['font_family'], $font ); ?>>
                                <?php echo esc_html( $font ); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Ukuran Font Input (px)', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[font_size_input]" value="<?php echo esc_attr( $settings['font_size_input'] ); ?>" min="10" max="30" class="small-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Ukuran Font Label (px)', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[font_size_label]" value="<?php echo esc_attr( $settings['font_size_label'] ); ?>" min="10" max="30" class="small-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Ukuran Font Ucapan (px)', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[font_size_ucapan]" value="<?php echo esc_attr( $settings['font_size_ucapan'] ); ?>" min="10" max="30" class="small-text" />
                    </div>
                </div>

            </div>

            <!-- ===== KOLOM KANAN ===== -->
            <div class="rsvp-settings-col">

                <!-- Warna -->
                <div class="rsvp-settings-card">
                    <h2 class="rsvp-card-title">🎨 Warna</h2>

                    <?php
                    $color_fields = array(
                        'bg_utama'           => 'Background Utama',
                        'bg_field'           => 'Background Field Input',
                        'border_field'       => 'Warna Border Field',
                        'warna_teks'         => 'Warna Teks',
                        'warna_button'       => 'Warna Tombol Kirim',
                        'warna_button_teks'  => 'Warna Teks Tombol',
                        'warna_ucapan_bg'    => 'Background Kartu Ucapan',
                        'warna_ucapan_border'=> 'Border Kartu Ucapan',
                    );
                    foreach ( $color_fields as $key => $label ) : ?>
                    <div class="rsvp-setting-row rsvp-color-row">
                        <label><?php echo esc_html( $label ); ?></label>
                        <input
                            type="text"
                            name="rsvp_settings[<?php echo esc_attr( $key ); ?>]"
                            value="<?php echo esc_attr( $settings[ $key ] ); ?>"
                            class="rsvp-color-picker"
                            data-default-color="<?php echo esc_attr( $settings[ $key ] ); ?>"
                        />
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Border -->
                <div class="rsvp-settings-card">
                    <h2 class="rsvp-card-title">📐 Border</h2>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Border Radius (px)', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[border_radius]" value="<?php echo esc_attr( $settings['border_radius'] ); ?>" min="0" max="50" class="small-text" />
                    </div>

                    <div class="rsvp-setting-row">
                        <label><?php esc_html_e( 'Border Width (px)', 'rsvp-wedding' ); ?></label>
                        <input type="number" name="rsvp_settings[border_width]" value="<?php echo esc_attr( $settings['border_width'] ); ?>" min="0" max="5" class="small-text" />
                    </div>
                </div>

                <!-- Preview shortcode -->
                <div class="rsvp-settings-card rsvp-shortcode-card">
                    <h2 class="rsvp-card-title">📋 Cara Penggunaan</h2>
                    <p>Tempel shortcode berikut di halaman atau postingan manapun:</p>
                    <div class="rsvp-shortcode-box">
                        <code>[rsvp_wedding]</code>
                        <button type="button" class="button button-small" id="rsvp-copy-shortcode">Salin</button>
                    </div>
                    <p class="description">Anda juga dapat mengatur limit: <code>[rsvp_wedding limit="50"]</code></p>
                </div>

            </div>
        </div>

        <!-- Submit -->
        <div class="rsvp-settings-submit">
            <?php submit_button( __( '💾 Simpan Pengaturan', 'rsvp-wedding' ), 'primary large', 'submit', false ); ?>
        </div>

    </form>
</div>
