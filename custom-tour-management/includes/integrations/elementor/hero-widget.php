<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Hero_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'cts_hero'; }
    public function get_title() { return 'Hero Section'; }
    public function get_icon() { return 'eicon-banner'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        $this->add_control('style', [
            'label' => 'Style', 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'style-1',
            'options' => ['style-1' => 'Style 1 (Standard)', 'style-2' => 'Style 2 (Video Background)']
        ]);
        
        $this->add_control('title', ['label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Experience the Wild']);
        $this->add_control('subtitle', ['label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Premium Safaris in Kenya']);
        $this->add_control('bg_image', ['label' => 'Background Image', 'type' => \Elementor\Controls_Manager::MEDIA]);
        $this->add_control('btn_text', ['label' => 'Button Text', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Explore Packages']);
        $this->add_control('btn_link', ['label' => 'Button Link', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => '#destinations']]);

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        echo CTS_Template_Manager::get_instance()->render_template('hero', $s['style'], $s);
    }
}