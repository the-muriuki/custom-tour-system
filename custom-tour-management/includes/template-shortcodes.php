<?php
/**
 * Template Shortcodes for Urban Jay Core
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CTS_Shortcodes {
    
    public static function init() {
        // Main sections
        add_shortcode('cts_destinations', [__CLASS__, 'destinations']);
        add_shortcode('cts_hero', [__CLASS__, 'hero']);
        add_shortcode('cts_featured_tours', [__CLASS__, 'featured_tours']);
        add_shortcode('cts_testimonials', [__CLASS__, 'testimonials']);
        add_shortcode('cts_faq', [__CLASS__, 'faq']);
        add_shortcode('cts_partners', [__CLASS__, 'partners']);
        add_shortcode('cts_why_choose_us', [__CLASS__, 'why_choose_us']);
        
        // Universal shortcode for any template
        add_shortcode('cts_template', [__CLASS__, 'universal_template']);
    }
    
    public static function destinations($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Top Destinations',
            'subtitle' => 'Where To Go',
            'limit' => 6,
            'columns' => 6,
            'orderby' => 'count',
            'order' => 'DESC',
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('destinations', $atts['style'], $atts);
    }
    
    public static function universal_template($atts) {
        $atts = shortcode_atts([
            'type' => 'destinations',
            'style' => 'style-1',
            'title' => '',
            'subtitle' => '',
            'limit' => 0,
            'columns' => 0,
            'orderby' => '',
            'order' => '',
            'brand_color' => '',
            'sec_color' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template($atts['type'], $atts['style'], $atts);
    }
    
    public static function hero($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Discover Amazing Places',
            'subtitle' => 'Start Your Journey Today',
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('hero', $atts['style'], $atts);
    }
    
    public static function featured_tours($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Featured Tours',
            'subtitle' => 'Best Selling Packages',
            'limit' => 4,
            'columns' => 4,
            'orderby' => 'date',
            'order' => 'DESC',
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('featured_tours', $atts['style'], $atts);
    }
    
    public static function testimonials($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Client Testimonials',
            'subtitle' => 'What Our Customers Say',
            'limit' => 6,
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('testimonials', $atts['style'], $atts);
    }
    
    public static function faq($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Frequently Asked Questions',
            'subtitle' => 'Find Answers Quickly',
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('faq', $atts['style'], $atts);
    }
    
    public static function partners($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Our Partners',
            'subtitle' => 'Trusted Companies',
            'limit' => 8,
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('partners', $atts['style'], $atts);
    }
    
    public static function why_choose_us($atts) {
        $atts = shortcode_atts([
            'style' => 'style-1',
            'title' => 'Why Choose Us',
            'subtitle' => 'Benefits of Our Service',
            'brand_color' => '#846429',
            'sec_color' => '#2c3e50',
            'class' => '',
            'custom_css' => ''
        ], $atts);
        
        $template_manager = CTS_Template_Manager::get_instance();
        return $template_manager->render_template('why_choose_us', $atts['style'], $atts);
    }
}