<?php
/**
 * Kelas untuk manajemen pengaturan/settings plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Settings {

    private static $instance = null;
    private static $option_key = 'rsvp_wedding_settings';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    /**
     * Nilai default pengaturan
     *
     * @return array
     */
    public static function get_defaults() {
        return array(
            // Warna & Background
            'bg_utama'          => '#fff8f0',
            'bg_field'          => '#ffffff',
            'border_field'      => '#e8d5b7',
            'warna_teks'        => '#4a3728',
            'warna_button'      => '#c9956a',
            'warna_button_teks' => '#ffffff',
            'warna_ucapan_bg'   => '#fdf6ee',
            'warna_ucapan_border'=> '#e8d5b7',

            // Tipografi
            'font_family'       => 'Playfair Display',
            'font_size_input'   => '15',
            'font_size_label'   => '14',
            'font_size_ucapan'  => '14',

            // Border
            'border_radius'     => '8',
            'border_width'      => '1',

            // Teks UI
            'label_nama'        => 'Nama Lengkap',
            'label_ucapan'      => 'Ucapan & Doa',
            'label_kehadiran'   => 'Konfirmasi Kehadiran',
            'label_kirim'       => 'Kirim RSVP',
            'placeholder_nama'  => 'Masukkan nama Anda...',
            'placeholder_ucapan'=> 'Tuliskan doa dan ucapan terbaik Anda...',

            // Konfigurasi
            'limit_tampil'      => '30',
            'judul_form'        => 'RSVP Pernikahan',
            'subjudul_form'     => 'Kami menantikan kehadiran Anda',
        );
    }

    /**
     * Ambil semua pengaturan
     *
     * @return array
     */
    public static function get_settings() {
        $saved    = get_option( self::$option_key, array() );
        $defaults = self::get_defaults();
        return wp_parse_args( $saved, $defaults );
    }

    /**
     * Ambil satu nilai pengaturan
     *
     * @param string $key
     * @return mixed
     */
    public static function get( $key ) {
        $settings = self::get_settings();
        $defaults = self::get_defaults();
        return isset( $settings[ $key ] ) ? $settings[ $key ] : ( isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
    }

    /**
     * Simpan pengaturan (dengan sanitasi)
     *
     * @param array $data
     * @return bool
     */
    public static function save_settings( $data ) {
        $defaults  = self::get_defaults();
        $sanitized = array();

        $color_keys = array( 'bg_utama', 'bg_field', 'border_field', 'warna_teks', 'warna_button', 'warna_button_teks', 'warna_ucapan_bg', 'warna_ucapan_border' );
        $int_keys   = array( 'font_size_input', 'font_size_label', 'font_size_ucapan', 'border_radius', 'border_width', 'limit_tampil' );
        $text_keys  = array( 'font_family', 'label_nama', 'label_ucapan', 'label_kehadiran', 'label_kirim', 'placeholder_nama', 'placeholder_ucapan', 'judul_form', 'subjudul_form' );

        foreach ( $color_keys as $key ) {
            if ( isset( $data[ $key ] ) ) {
                $color = sanitize_hex_color( $data[ $key ] );
                $sanitized[ $key ] = $color ? $color : $defaults[ $key ];
            }
        }

        foreach ( $int_keys as $key ) {
            if ( isset( $data[ $key ] ) ) {
                $val = absint( $data[ $key ] );
                $sanitized[ $key ] = $val > 0 ? (string) $val : $defaults[ $key ];
            }
        }

        foreach ( $text_keys as $key ) {
            if ( isset( $data[ $key ] ) ) {
                $sanitized[ $key ] = sanitize_text_field( $data[ $key ] );
            }
        }

        return update_option( self::$option_key, $sanitized );
    }

    /**
     * Bangun CSS inline dari pengaturan
     *
     * @return string
     */
    public static function build_css() {
        $s = self::get_settings();

        // Whitelist font yang diizinkan
        $allowed_fonts = array(
            'Playfair Display', 'Lora', 'Cormorant Garamond', 'EB Garamond',
            'Crimson Text', 'Libre Baskerville', 'Merriweather', 'Georgia',
            'Times New Roman', 'Arial', 'Helvetica', 'Roboto', 'Open Sans',
            'Montserrat', 'Raleway', 'Poppins', 'Nunito', 'Dancing Script',
            'Great Vibes', 'Pacifico', 'Sacramento',
        );

        $font_family = in_array( $s['font_family'], $allowed_fonts, true )
            ? $s['font_family']
            : 'Playfair Display';

        $font_size_input  = absint( $s['font_size_input'] );
        $font_size_label  = absint( $s['font_size_label'] );
        $font_size_ucapan = absint( $s['font_size_ucapan'] );
        $border_radius    = absint( $s['border_radius'] );
        $border_width     = absint( $s['border_width'] );

        $css = "
        .rsvp-wedding-wrap {
            background-color: {$s['bg_utama']};
            font-family: '{$font_family}', serif;
            color: {$s['warna_teks']};
        }
        .rsvp-wedding-wrap .rsvp-field input,
        .rsvp-wedding-wrap .rsvp-field textarea,
        .rsvp-wedding-wrap .rsvp-field select {
            background-color: {$s['bg_field']};
            border: {$border_width}px solid {$s['border_field']};
            border-radius: {$border_radius}px;
            color: {$s['warna_teks']};
            font-family: '{$font_family}', serif;
            font-size: {$font_size_input}px;
        }
        .rsvp-wedding-wrap .rsvp-field label {
            color: {$s['warna_teks']};
            font-family: '{$font_family}', serif;
            font-size: {$font_size_label}px;
        }
        .rsvp-wedding-wrap .rsvp-btn-kirim {
            background-color: {$s['warna_button']};
            color: {$s['warna_button_teks']};
            border-radius: {$border_radius}px;
            font-family: '{$font_family}', serif;
        }
        .rsvp-wedding-wrap .rsvp-btn-kirim:hover {
            opacity: 0.88;
            background-color: {$s['warna_button']};
        }
        .rsvp-wedding-wrap .rsvp-ucapan-item {
            background-color: {$s['warna_ucapan_bg']};
            border: {$border_width}px solid {$s['warna_ucapan_border']};
            border-radius: {$border_radius}px;
            font-family: '{$font_family}', serif;
        }
        .rsvp-wedding-wrap .rsvp-ucapan-teks {
            color: {$s['warna_teks']};
            font-size: {$font_size_ucapan}px;
        }
        .rsvp-wedding-wrap .rsvp-ucapan-nama {
            color: {$s['warna_teks']};
            font-family: '{$font_family}', serif;
        }
        ";

        return $css;
    }

    /**
     * Ambil URL Google Fonts berdasarkan font yang dipilih
     *
     * @return string|false
     */
    public static function get_google_font_url() {
        $s = self::get_settings();
        $google_fonts = array(
            'Playfair Display', 'Lora', 'Cormorant Garamond', 'EB Garamond',
            'Crimson Text', 'Libre Baskerville', 'Merriweather', 'Roboto',
            'Open Sans', 'Montserrat', 'Raleway', 'Poppins', 'Nunito',
            'Dancing Script', 'Great Vibes', 'Pacifico', 'Sacramento',
        );

        if ( in_array( $s['font_family'], $google_fonts, true ) ) {
            $font_slug = str_replace( ' ', '+', $s['font_family'] );
            return 'https://fonts.googleapis.com/css2?family=' . $font_slug . ':ital,wght@0,400;0,600;0,700;1,400&display=swap';
        }

        return false;
    }
}
