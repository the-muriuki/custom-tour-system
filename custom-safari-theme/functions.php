<?php
/**
 * Custom Safari Theme Functions
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

function custom_safari_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );
}
add_action( 'after_setup_theme', 'custom_safari_theme_setup' );

function custom_safari_theme_scripts() {
    wp_enqueue_style( 'custom-safari-theme-style', get_stylesheet_uri() );
    wp_enqueue_style( 'dashicons' );
}
add_action( 'wp_enqueue_scripts', 'custom_safari_theme_scripts' );
