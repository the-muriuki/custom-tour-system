<?php
function custom_safari_enqueue_scripts() {
    wp_enqueue_style('google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Playfair+Display:wght@700&display=swap', [], null);
    wp_enqueue_style('main-style', get_stylesheet_uri());
    wp_enqueue_style('dashicons');
}
add_action('wp_enqueue_scripts', 'custom_safari_enqueue_scripts');

function custom_safari_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');

    register_nav_menus([
        'primary' => __('Primary Menu', 'custom-safari-theme')
    ]);
}
add_action('after_setup_theme', 'custom_safari_setup');
