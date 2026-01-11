<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class CTS_Destinations_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'cts_destinations';
    }
    
    public function get_title() {
        return 'Destinations Section';
    }
    
    public function get_icon() {
        return 'eicon-google-maps';
    }
    
    public function get_categories() {
        return ['urban-jay']; 
    }
    
    protected function _register_controls() {
        // --- CONTENT TAB ---
        $this->start_controls_section('content_section', [
            'label' => 'Content',
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        
        $this->add_control('style', [
            'label' => 'Layout Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Grid)',
                'style-2' => 'Style 2 (Cards)',
                'style-3' => 'Style 3 (Overlay)',
                'style-4' => 'Style 4 (Minimal)',
            ],
        ]);
        
        $this->add_control('title', [
            'label' => 'Title',
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => 'Top Destinations',
            'label_block' => true,
        ]);
        
        $this->add_control('subtitle', [
            'label' => 'Subtitle',
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => 'Where To Go',
            'label_block' => true,
        ]);
        
        $this->add_control('limit', [
            'label' => 'Number of Destinations',
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1, 
            'max' => 12, 
            'step' => 1, 
            'default' => 6,
        ]);
        
        // --- UPDATED LIMIT HERE ---
        $this->add_control('columns', [
            'label' => 'Columns',
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1, 
            'max' => 8, // CHANGED FROM 4 TO 8
            'step' => 1, 
            'default' => 6, // Default to 6
        ]);

        $this->end_controls_section();
        
        // --- SETTINGS TAB ---
        $this->start_controls_section('settings_section', [
            'label' => 'Query Settings',
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('orderby', [
            'label' => 'Order By',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'count',
            'options' => [
                'name' => 'Name',
                'count' => 'Popularity',
                'id' => 'ID',
                'slug' => 'Slug',
            ],
        ]);
        
        $this->add_control('order', [
            'label' => 'Order',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'DESC',
            'options' => [ 'ASC' => 'Ascending', 'DESC' => 'Descending' ],
        ]);

        $this->end_controls_section();
        
        // --- STYLE TAB ---
        $this->start_controls_section('style_section', [
            'label' => 'Colors',
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        
        $this->add_control('brand_color', [
            'label' => 'Brand Color',
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#846429',
        ]);
        
        $this->add_control('sec_color', [
            'label' => 'Secondary Color',
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#2c3e50',
        ]);
        
        $this->end_controls_section();
    }
    
    // --- RENDER FUNCTION ---
    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Safety Check
        if ( ! class_exists('CTS_Template_Manager') ) {
            if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
                echo '<div style="color:red; border:1px solid red; padding:10px;">Error: CTS_Template_Manager class not found.</div>';
            }
            return;
        }

        $template_manager = CTS_Template_Manager::get_instance();
        
        echo $template_manager->render_template('destinations', $settings['style'], [
            'title'      => $settings['title'],
            'subtitle'   => $settings['subtitle'],
            'limit'      => $settings['limit'],
            'columns'    => $settings['columns'],
            'orderby'    => $settings['orderby'],
            'order'      => $settings['order'],
            'brandColor' => $settings['brand_color'], 
            'secColor'   => $settings['sec_color'],
            'class'      => 'cts-elementor-widget'
        ]);
    }
}