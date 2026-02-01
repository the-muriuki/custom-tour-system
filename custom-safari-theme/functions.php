<?php
function custom_safari_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');

    register_nav_menus([
        'primary' => __('Primary Menu', 'custom-safari-theme'),
        'footer' => __('Footer Menu', 'custom-safari-theme'),
    ]);
}
add_action('after_setup_theme', 'custom_safari_theme_setup');

function custom_safari_theme_scripts() {
    wp_enqueue_style('custom-safari-style', get_stylesheet_uri(), [], '1.0.0');
}
add_action('wp_enqueue_scripts', 'custom_safari_theme_scripts');
