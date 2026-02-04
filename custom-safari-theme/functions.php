<?php

function cts_theme_setup() {
    // Add default posts and comments RSS feed links to head.
    add_theme_support( 'automatic-feed-links' );

    // Let WordPress manage the document title.
    add_theme_support( 'title-tag' );

    // Enable support for Post Thumbnails on posts and pages.
    add_theme_support( 'post-thumbnails' );

    // Register navigation menu
    register_nav_menus([
        'primary' => esc_html__( 'Primary Menu', 'cts-theme' ),
    ]);
}
add_action( 'after_setup_theme', 'cts_theme_setup' );

function cts_theme_scripts() {
    wp_enqueue_style( 'cts-style', get_stylesheet_uri() );

    // Enqueue Dashicons for frontend usage as required by plugin components
    wp_enqueue_style( 'dashicons' );
}
add_action( 'wp_enqueue_scripts', 'cts_theme_scripts' );
