<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_FAQ_Widget extends \Elementor\Widget_Base {
    
    public function get_name() { return 'cts_faq'; }
    public function get_title() { return 'FAQ Accordion'; }
    public function get_icon() { return 'eicon-help-o'; }
    public function get_categories() { return ['urban-jay']; }

    protected function _register_controls() {
        $this->start_controls_section('content_section', ['label' => 'Content', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT]);
        
        $this->add_control('style', [
            'label' => 'Layout Style',
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'style-1',
            'options' => [
                'style-1' => 'Style 1 (Classic Accordion)',
                'style-2' => 'Style 2 (Boxed Grid)',
            ],
        ]);

        $this->add_control('title', ['label' => 'Section Title', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Frequently Asked Questions']);
        $this->add_control('subtitle', ['label' => 'Subtitle', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Good to Know']);

        // Repeater for Q&A
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('question', [
            'label' => 'Question',
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => 'What is included in the price?',
            'label_block' => true,
        ]);
        $repeater->add_control('answer', [
            'label' => 'Answer',
            'type' => \Elementor\Controls_Manager::WYSIWYG,
            'default' => 'Our safari packages typically include accommodation, park fees, transport, and game drives.',
        ]);

        $this->add_control('faqs', [
            'label' => 'Questions List',
            'type' => \Elementor\Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'default' => [
                ['question' => 'Is it safe to travel?', 'answer' => 'Yes, your safety is our top priority...'],
                ['question' => 'What should I pack?', 'answer' => 'We recommend light clothing, a hat, and sunscreen...'],
            ],
            'title_field' => '{{{ question }}}',
        ]);

        $this->end_controls_section();
        
        // Color Controls
        $this->start_controls_section('style_section', ['label' => 'Colors', 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('brand_color', ['label' => 'Active/Brand Color', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#846429']);
        $this->add_control('text_color', ['label' => 'Text Color', 'type' => \Elementor\Controls_Manager::COLOR, 'default' => '#2c3e50']);
        $this->end_controls_section();
    }

    protected function render() {
        if ( ! class_exists('CTS_Template_Manager') ) return;
        $s = $this->get_settings_for_display();
        
        echo CTS_Template_Manager::get_instance()->render_template('faq', $s['style'], [
            'title' => $s['title'],
            'subtitle' => $s['subtitle'],
            'faqs' => $s['faqs'],
            'brandColor' => $s['brand_color'],
            'textColor' => $s['text_color']
        ]);
    }
}