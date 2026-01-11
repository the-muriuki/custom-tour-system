<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Gallery_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_gallery'; }
    public function get_title() { return 'Safari Gallery'; }
    public function get_icon() { return 'eicon-gallery-justified'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        // --- Content Tab ---
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        $this->add_control('style', [
            'label' => 'Layout Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Standard Grid)',
                'style-2' => 'Style 2 (Masonry / Mosaic)',
                'style-3' => 'Style 3 (Horizontal Slider)',
                'style-4' => 'Style 4 (Polaroid / Captions)',
            ],
        ]);

        $this->add_control('title', [
            'label' => 'Section Title',
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => 'Safari Moments'
        ]);

        // THIS CONTROL ALLOWS YOU TO SELECT YOUR OWN IMAGES
        $this->add_control('gallery_images', [
            'label' => 'Add Images',
            'type' => \Elementor\Controls_Manager::GALLERY,
            'show_label' => false,
            'dynamic' => [
                'active' => true,
            ],
        ]);

        $this->add_control('columns', [
            'label' => 'Columns',
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1, 'max' => 6, 'default' => 4
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $settings = $this->get_settings_for_display();
        
        echo CTS_Template_Manager::get_instance()->render_template('gallery', $settings['style'], [
            'title'   => $settings['title'],
            'images'  => $settings['gallery_images'], // Passes your selected images
            'columns' => $settings['columns']
        ]);
    }
}