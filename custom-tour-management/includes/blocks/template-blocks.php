<?php
/**
 * Block Loader
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Load individual blocks
require_once plugin_dir_path(__FILE__) . 'destinations-block.php';

// Add Block Category
add_filter( 'block_categories_all', function( $categories ) {
    return array_merge( $categories, [
        [ 'slug'  => 'urban-jay', 'title' => 'Urban Jay Safaris', 'icon'  => 'palmtree' ]
    ]);
}, 10, 2 );