<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Featured_Tours_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_featured_tours'; }
    public function get_title() { return 'Featured Safaris'; }
    public function get_icon() { return 'eicon-post-list'; }
    public function get_categories() { return ['urban-jay']; }
    
    protected function _register_controls() {
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        $this->add_control('style', [
            'label' => 'Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Grid Cards)',
                'style-2' => 'Style 2 (List View)',
                'style-3' => 'Style 3 (Carousel)',
                'style-4' => 'Style 4 (Minimal)',
            ],
        ]);
        
        $this->add_control('title', ['label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Featured Safaris', 'label_block' => true]);
        $this->add_control('subtitle', ['label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Curated Packages', 'label_block' => true]);
        $this->add_control('limit', ['label' => 'Count', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 3, 'min' => 1, 'max' => 12]);
        
        $this->end_controls_section();
        
        $this->start_controls_section('style_section', ['label' => 'Colors', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('brand_color', ['label' => 'Brand Color', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#846429']);
        $this->add_control('sec_color', ['label' => 'Secondary Color', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#2c3e50']);
        $this->add_control('bg_color', ['label' => 'Background Color', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#ffffff']);
        $this->end_controls_section();
    }
    
    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        
        // Render the template using the manager
        echo CTS_Template_Manager::get_instance()->render_template('featured-tours', $s['style'], [
            'title' => $s['title'],
            'subtitle' => $s['subtitle'],
            'limit' => $s['limit'],
            'brandColor' => $s['brand_color'],
            'secColor' => $s['sec_color'],
            'bgColor' => $s['bg_color'],
            'class' => 'cts-elementor-widget'
        ]);
    }
}