<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Partners_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_partners'; }
    public function get_title() { return 'Partners / Logos'; }
    public function get_icon() { return 'eicon-gallery-grid'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        $this->start_controls_section('content', ['label' => 'Content']);
        
        $this->add_control('style', [
            'label' => 'Layout Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Static Grid)',
                'style-2' => 'Style 2 (Infinite Slider)',
            ],
        ]);

        $this->add_control('title', ['label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Our Trusted Partners']);
        
        // GALLERY CONTROL: Upload your own logos here
        $this->add_control('gallery', [
            'label' => 'Add Partner Logos',
            'type' => \Elementor\Controls_Manager::GALLERY,
            'show_label' => false,
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        echo CTS_Template_Manager::get_instance()->render_template('partners', $s['style'], $s);
    }
}