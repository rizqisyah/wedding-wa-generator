<?php
/**
 * Elementor widget: RSVP Wedding Form.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Elementor_Form_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rsvp_wedding_form';
    }

    public function get_title() {
        return __( 'RSVP Wedding Form', 'rsvp-wedding' );
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    public function get_categories() {
        return array( 'rsvp-wedding' );
    }

    public function get_keywords() {
        return array( 'rsvp', 'wedding', 'undangan', 'form', 'konfirmasi' );
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            array( 'label' => __( 'Konten', 'rsvp-wedding' ) )
        );

        $this->add_control(
            'title',
            array(
                'label'       => __( 'Judul Form', 'rsvp-wedding' ),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => RSVP_Wedding_Settings::get( 'judul_form' ),
                'label_block' => true,
            )
        );

        $this->add_control(
            'subtitle',
            array(
                'label'       => __( 'Subjudul Form', 'rsvp-wedding' ),
                'type'        => \Elementor\Controls_Manager::TEXTAREA,
                'default'     => RSVP_Wedding_Settings::get( 'subjudul_form' ),
                'label_block' => true,
            )
        );

        $this->add_control(
            'limit',
            array(
                'label'   => __( 'Limit Ucapan Tampil', 'rsvp-wedding' ),
                'type'    => \Elementor\Controls_Manager::NUMBER,
                'default' => RSVP_Wedding_Settings::get( 'limit_tampil' ),
                'min'     => 1,
                'max'     => 500,
            )
        );

        $this->add_control(
            'info_slug',
            array(
                'type'            => \Elementor\Controls_Manager::RAW_HTML,
                'raw'             => __( 'ID undangan otomatis diambil dari URL halaman, contoh qinvi.my.id/slug-undangan.', 'rsvp-wedding' ),
                'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_box_style',
            array(
                'label' => __( 'Box RSVP', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            array(
                'name'     => 'box_background',
                'types'    => array( 'classic', 'gradient' ),
                'selector' => '{{WRAPPER}} .rsvp-wedding-wrap',
            )
        );

        $this->add_responsive_control(
            'box_padding',
            array(
                'label'      => __( 'Padding', 'rsvp-wedding' ),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => array( 'px', '%', 'em' ),
                'selectors'  => array(
                    '{{WRAPPER}} .rsvp-wedding-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ),
            )
        );

        $this->add_control(
            'box_radius',
            array(
                'label'      => __( 'Border Radius', 'rsvp-wedding' ),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => array( 'px' ),
                'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
                'selectors'  => array(
                    '{{WRAPPER}} .rsvp-wedding-wrap' => 'border-radius: {{SIZE}}{{UNIT}};',
                ),
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_typography',
            array(
                'label' => __( 'Typography', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_control(
            'title_color',
            array(
                'label'     => __( 'Warna Judul', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-judul' => 'color: {{VALUE}};' ),
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            array(
                'name'     => 'title_typography',
                'selector' => '{{WRAPPER}} .rsvp-judul',
            )
        );

        $this->add_control(
            'text_color',
            array(
                'label'     => __( 'Warna Teks', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array(
                    '{{WRAPPER}} .rsvp-wedding-wrap, {{WRAPPER}} .rsvp-field label, {{WRAPPER}} .rsvp-ucapan-teks, {{WRAPPER}} .rsvp-ucapan-nama' => 'color: {{VALUE}};',
                ),
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            array(
                'name'     => 'text_typography',
                'selector' => '{{WRAPPER}} .rsvp-wedding-wrap, {{WRAPPER}} .rsvp-field input, {{WRAPPER}} .rsvp-field textarea, {{WRAPPER}} .rsvp-field select',
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_field_style',
            array(
                'label' => __( 'Field', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_control(
            'field_bg',
            array(
                'label'     => __( 'Background Field', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array(
                    '{{WRAPPER}} .rsvp-field input, {{WRAPPER}} .rsvp-field textarea, {{WRAPPER}} .rsvp-field select' => 'background-color: {{VALUE}};',
                ),
            )
        );

        $this->add_control(
            'field_border_color',
            array(
                'label'     => __( 'Warna Border Field', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array(
                    '{{WRAPPER}} .rsvp-field input, {{WRAPPER}} .rsvp-field textarea, {{WRAPPER}} .rsvp-field select' => 'border-color: {{VALUE}};',
                ),
            )
        );

        $this->add_control(
            'field_radius',
            array(
                'label'      => __( 'Radius Field', 'rsvp-wedding' ),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
                'selectors'  => array(
                    '{{WRAPPER}} .rsvp-field input, {{WRAPPER}} .rsvp-field textarea, {{WRAPPER}} .rsvp-field select' => 'border-radius: {{SIZE}}{{UNIT}};',
                ),
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_button_style',
            array(
                'label' => __( 'Tombol', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_control(
            'button_bg',
            array(
                'label'     => __( 'Background Tombol', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-btn-kirim' => 'background-color: {{VALUE}};' ),
            )
        );

        $this->add_control(
            'button_color',
            array(
                'label'     => __( 'Warna Teks Tombol', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-btn-kirim' => 'color: {{VALUE}};' ),
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            array(
                'name'     => 'button_typography',
                'selector' => '{{WRAPPER}} .rsvp-btn-kirim',
            )
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $shortcode = sprintf(
            '[rsvp_wedding title="%s" subtitle="%s" limit="%d"]',
            esc_attr( $settings['title'] ),
            esc_attr( $settings['subtitle'] ),
            absint( $settings['limit'] )
        );

        echo '<div class="rsvp-elementor-widget rsvp-elementor-form">' . do_shortcode( $shortcode ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
