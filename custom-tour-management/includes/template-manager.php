<?php
/**
 * Template Manager for Urban Jay Core
 */

if (!defined('ABSPATH')) {
    exit;
}

class CTS_Template_Manager {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {}
    
    public function render_template($template, $style = 'style-1', $args = []) {
        $template_file = "{$template}-{$style}.php";
        
        // --- FIX: Removed '/home/' to match your file structure ---
        $template_path = CTS_PLUGIN_PATH . "template-parts/{$template_file}";
        
        $defaults = [
            'title' => '',
            'subtitle' => '',
            'limit' => 6,
            'columns' => 3,
            'orderby' => 'count',
            'order' => 'DESC',
            'brandColor' => '#846429',
            'secColor' => '#2c3e50',
            'custom_css' => '',
            'class' => ''
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        // Pass arguments to the template safely
        global $cts_template_args;
        $cts_template_args = $args;
        
        if (!file_exists($template_path)) {
            // Debug info shown only to admins
            if(current_user_can('manage_options')) {
                return '<div style="color:red; border:1px solid red; padding:10px; margin:10px 0;"><strong>Error:</strong> Template not found at: <br>' . esc_html($template_path) . '</div>';
            }
            return '';
        }
        
        ob_start();
        include $template_path;
        return ob_get_clean();
    }
}