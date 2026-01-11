<?php
/**
 * Destinations Block (Server Side Registry)
 * * Registers the block in the editor and handles the frontend rendering
 * via the Template Manager.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function cts_register_destinations_block() {
    
    // 1. Register the JavaScript for the Editor
    // Ensure 'CTS_PLUGIN_URL' is defined in your main plugin file
    wp_register_script(
        'cts-destinations-block',
        CTS_PLUGIN_URL . 'assets/js/blocks/destinations-block.js',
        ['wp-blocks', 'wp-element', 'wp-editor', 'wp-components'],
        filemtime( CTS_PLUGIN_PATH . 'assets/js/blocks/destinations-block.js' ), // Version based on file change
        true
    );
    
    // 2. Register the Block
    register_block_type('cts/destinations', [
        'editor_script' => 'cts-destinations-block', // Handle matches the wp_register_script above
        
        // Attributes: These must match what is in your JS file
        'attributes' => [
            'style'      => ['type' => 'string', 'default' => 'style-1'],
            'title'      => ['type' => 'string', 'default' => 'Top Destinations'],
            'subtitle'   => ['type' => 'string', 'default' => 'Where To Go'],
            'limit'      => ['type' => 'number', 'default' => 6],
            'columns'    => ['type' => 'number', 'default' => 3],
            'orderby'    => ['type' => 'string', 'default' => 'count'],
            'order'      => ['type' => 'string', 'default' => 'DESC'],
            'brandColor' => ['type' => 'string', 'default' => '#846429'],
            'secColor'   => ['type' => 'string', 'default' => '#2c3e50'],
            'align'      => ['type' => 'string', 'default' => 'wide'], // Support wide/full align
        ],

        // 3. Frontend Render Callback
        // This function runs when WordPress displays the page to a visitor
        'render_callback' => function($attributes) {
            
            // Check if Template Manager exists to prevent fatal errors
            if ( ! class_exists('CTS_Template_Manager') ) {
                return '<p style="color:red; border:1px solid red; padding:10px;">Error: CTS_Template_Manager class not loaded.</p>';
            }

            // Get the instance
            $template_manager = CTS_Template_Manager::get_instance();
            
            // Pass data to the template manager
            // It will look for: template-parts/home/destinations-{style}.php
            return $template_manager->render_template(
                'destinations',               // Template Name
                $attributes['style'] ?? 'style-1', // Style Variant
                $attributes                   // Pass all block settings as arguments
            );
        }
    ]);
}

// Hook into WordPress initialization
add_action('init', 'cts_register_destinations_block');