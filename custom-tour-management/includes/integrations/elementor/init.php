<?php
/**
 * Elementor Integration Init
 * Registers custom widgets when Elementor loads.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// 1. Register the Widget Category
add_action( 'elementor/elements/categories_registered', function( $elements_manager ) {
    $elements_manager->add_category(
        'urban-jay',
        [
            'title' => __( 'Urban Jay Safaris', 'urban-jay-core' ),
            'icon'  => 'fa fa-plug',
        ]
    );
});

// 2. Register the Widgets
add_action( 'elementor/widgets/register', function( $widgets_manager ) {
    
    // --- DESTINATIONS WIDGET ---
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'destinations-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'destinations-widget.php';
        $widgets_manager->register( new \CTS_Destinations_Widget() );
    }

    // --- FEATURED TOURS WIDGET ---
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'featured-tours-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'featured-tours-widget.php';
        $widgets_manager->register( new \CTS_Featured_Tours_Widget() );
    }
// Hero Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'hero-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'hero-widget.php';
        $widgets_manager->register( new \CTS_Hero_Widget() );
    }

    // Why Choose Us Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'why-choose-us-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'why-choose-us-widget.php';
        $widgets_manager->register( new \CTS_Why_Choose_Us_Widget() );
    }

    // Testimonials Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'testimonials-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'testimonials-widget.php';
        $widgets_manager->register( new \CTS_Testimonials_Widget() );
    }

    // Partners Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'partners-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'partners-widget.php';
        $widgets_manager->register( new \CTS_Partners_Widget() );
    }

    // Gallery Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'gallery-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'gallery-widget.php';
        $widgets_manager->register( new \CTS_Gallery_Widget() );
    }
    // Accommodation Widget
    if ( file_exists( plugin_dir_path( __FILE__ ) . 'accommodation-widget.php' ) ) {
        require_once plugin_dir_path( __FILE__ ) . 'accommodation-widget.php';
        $widgets_manager->register( new \CTS_Accommodation_Widget() );
    }
    // FAQ Widget
if ( file_exists( plugin_dir_path( __FILE__ ) . 'faq-widget.php' ) ) {
    require_once plugin_dir_path( __FILE__ ) . 'faq-widget.php';
    $widgets_manager->register( new \CTS_FAQ_Widget() );
}
});