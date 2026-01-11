<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Accommodation_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_accommodation'; }
    public function get_title() { return 'Accommodations Grid'; }
    public function get_icon() { return 'eicon-hotel'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        // --- Content Section ---
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        $this->add_control('style', [
            'label' => 'Style', 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Grid Cards)',
                'style-2' => 'Style 2 (Minimal List)',
            ]
        ]);
        
        $this->add_control('title', ['label' => 'Section Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Our Preferred Lodges']);
        $this->add_control('subtitle', ['label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Stay in Comfort']);
        
        // Dynamic Tier Dropdown
        $tiers = get_terms(['taxonomy' => 'accommodation_tier', 'hide_empty' => false]);
        $options = ['' => 'All Categories'];
        if ( ! is_wp_error( $tiers ) ) {
            foreach ( $tiers as $t ) {
                $options[ $t->slug ] = $t->name;
            }
        }

        $this->add_control('tier_filter', [
            'label' => 'Select Category',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => '',
            'options' => $options,
            'description' => 'Select specific tier (e.g. Luxury) or leave blank for all.'
        ]);

        $this->add_control('limit', ['label' => 'Number of Hotels', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 4]);
        $this->add_control('columns', ['label' => 'Columns', 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 4, 'min'=>1, 'max'=>6]);

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        
        echo CTS_Template_Manager::get_instance()->render_template('accommodation', $s['style'], [
            'title' => $s['title'],
            'subtitle' => $s['subtitle'],
            'tier' => $s['tier_filter'],
            'limit' => $s['limit'],
            'columns' => $s['columns']
        ]);
    }
}