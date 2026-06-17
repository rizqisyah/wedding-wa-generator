<?php
/**
 * Elementor widget: RSVP Wedding Review.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class RSVP_Wedding_Elementor_Review_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rsvp_wedding_review';
    }

    public function get_title() {
        return __( 'RSVP Wedding Review', 'rsvp-wedding' );
    }

    public function get_icon() {
        return 'eicon-table';
    }

    public function get_categories() {
        return array( 'rsvp-wedding' );
    }

    public function get_keywords() {
        return array( 'rsvp', 'review', 'wedding', 'undangan', 'table', 'csv' );
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            array( 'label' => __( 'Konten Review', 'rsvp-wedding' ) )
        );

        $this->add_control(
            'title',
            array(
                'label'       => __( 'Judul', 'rsvp-wedding' ),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => __( 'review-rsvp', 'rsvp-wedding' ),
                'label_block' => true,
            )
        );

        $this->add_control(
            'subtitle',
            array(
                'label'       => __( 'Subjudul', 'rsvp-wedding' ),
                'type'        => \Elementor\Controls_Manager::TEXTAREA,
                'default'     => __( 'Pratinjau Widget RSVP — Data asli akan ditampilkan saat halaman dibuka dengan parameter ?id=slug-undangan', 'rsvp-wedding' ),
                'label_block' => true,
            )
        );

        $this->add_control(
            'limit',
            array(
                'label'   => __( 'Limit Data', 'rsvp-wedding' ),
                'type'    => \Elementor\Controls_Manager::NUMBER,
                'default' => 500,
                'min'     => 1,
                'max'     => 2000,
            )
        );

        $this->add_control(
            'require_id',
            array(
                'label'        => __( 'Wajib Parameter ?id=', 'rsvp-wedding' ),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __( 'Ya', 'rsvp-wedding' ),
                'label_off'    => __( 'Tidak', 'rsvp-wedding' ),
                'return_value' => 'true',
                'default'      => '',
            )
        );

        $this->add_control(
            'info_review',
            array(
                'type'            => \Elementor\Controls_Manager::RAW_HTML,
                'raw'             => __( 'Gunakan URL seperti /review-rsvp/?id=slug-undangan untuk menampilkan data RSVP per undangan.', 'rsvp-wedding' ),
                'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_review_box',
            array(
                'label' => __( 'Box Review', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            array(
                'name'     => 'review_background',
                'types'    => array( 'classic', 'gradient' ),
                'selector' => '{{WRAPPER}} .rsvp-review-wrap',
            )
        );

        $this->add_responsive_control(
            'review_padding',
            array(
                'label'      => __( 'Padding', 'rsvp-wedding' ),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => array( 'px', '%', 'em' ),
                'selectors'  => array(
                    '{{WRAPPER}} .rsvp-review-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ),
            )
        );

        $this->add_control(
            'review_border_color',
            array(
                'label'     => __( 'Warna Border', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-review-wrap' => 'border-color: {{VALUE}};' ),
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_review_typography',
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
                'selectors' => array( '{{WRAPPER}} .rsvp-review-title' => 'color: {{VALUE}};' ),
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            array(
                'name'     => 'title_typography',
                'selector' => '{{WRAPPER}} .rsvp-review-title',
            )
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            array(
                'name'     => 'table_typography',
                'selector' => '{{WRAPPER}} .rsvp-review-table, {{WRAPPER}} .rsvp-review-toolbar input, {{WRAPPER}} .rsvp-review-toolbar select',
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_review_cards',
            array(
                'label' => __( 'Kartu Statistik', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_control(
            'card_bg',
            array(
                'label'     => __( 'Background Kartu', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-stat-card' => 'background-color: {{VALUE}};' ),
            )
        );

        $this->add_control(
            'card_border',
            array(
                'label'     => __( 'Border Kartu', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-stat-card' => 'border-color: {{VALUE}};' ),
            )
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_review_button',
            array(
                'label' => __( 'Tombol Export', 'rsvp-wedding' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            )
        );

        $this->add_control(
            'export_bg',
            array(
                'label'     => __( 'Background', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-review-export' => 'background-color: {{VALUE}};' ),
            )
        );

        $this->add_control(
            'export_color',
            array(
                'label'     => __( 'Warna Teks', 'rsvp-wedding' ),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => array( '{{WRAPPER}} .rsvp-review-export' => 'color: {{VALUE}};' ),
            )
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $shortcode = sprintf(
            '[rsvp_wedding_review title="%s" subtitle="%s" limit="%d" require_id="%s"]',
            esc_attr( $settings['title'] ),
            esc_attr( $settings['subtitle'] ),
            absint( $settings['limit'] ),
            esc_attr( $settings['require_id'] )
        );

        echo '<div class="rsvp-elementor-widget rsvp-elementor-review">' . do_shortcode( $shortcode ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
