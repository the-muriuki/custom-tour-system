<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Why_Choose_Us_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'cts_why_choose_us'; }
    public function get_title() { return 'Why Choose Us'; }
    public function get_icon() { return 'eicon-star'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        $this->add_control('title', ['label' => 'Section Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Why Travel With Us?']);
        
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('icon', ['label' => 'Icon', 'type' => \Elementor\Controls_Manager::ICONS]);
        $repeater->add_control('item_title', ['label' => 'Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Feature Name']);
        $repeater->add_control('item_desc', ['label' => 'Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Feature description here.']);
        
        $this->add_control('features', [
            'label' => 'Features List',
            'type' => \Elementor\Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'default' => [
                ['item_title' => 'Local Experts', 'item_desc' => 'Our guides are born and raised here.'],
                ['item_title' => 'Safe Travel', 'item_desc' => 'Fully insured 4x4 vehicles.'],
                ['item_title' => 'Sustainable', 'item_desc' => 'We support local communities.']
            ]
        ]);
        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        echo CTS_Template_Manager::get_instance()->render_template('why-choose-us', 'style-1', $s);
    }
}