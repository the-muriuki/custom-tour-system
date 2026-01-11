<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Testimonials_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_testimonials'; }
    public function get_title() { return 'Testimonials'; }
    public function get_icon() { return 'eicon-testimonial'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        // --- Content Section ---
        $this->start_controls_section('content', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        // 1. Layout Selection (NEW)
        $this->add_control('style', [
            'label' => 'Layout Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Grid Cards)',
                'style-2' => 'Style 2 (Scrolling Carousel)',
                'style-3' => 'Style 3 (Minimal List)',
            ],
        ]);

        $this->add_control('title', ['label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'What Our Guests Say']);
        
        // 2. Repeater for Custom Reviews
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('name', ['label' => 'Name', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Happy Traveler']);
        $repeater->add_control('location', ['label' => 'Location', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'USA']);
        $repeater->add_control('review', ['label' => 'Review', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'An amazing safari experience! Highly recommended.']);
        $repeater->add_control('image', ['label' => 'Photo', 'type' => \Elementor\Controls_Manager::MEDIA]);
        
        $this->add_control('items', [
            'label' => 'Reviews List',
            'type' => \Elementor\Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'default' => [
                ['name' => 'John Doe', 'location' => 'UK', 'review' => 'We saw the Big 5 on our first day!'],
                ['name' => 'Jane Smith', 'location' => 'USA', 'review' => 'Excellent guides and beautiful lodges.']
            ]
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        
        // Render based on selected style
        echo CTS_Template_Manager::get_instance()->render_template('testimonials', $s['style'], [
            'title' => $s['title'],
            'items' => $s['items']
        ]);
    }
}