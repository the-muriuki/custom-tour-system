<?php
/**
 * Template Name: Urban Jay User Dashboard
 * Description: A clean, full-screen layout for the client portal with Custom Fonts.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } 

// 1. FETCH THEME SETTINGS
$opts = get_option('cts_settings');
$heading_font = $opts['heading_font'] ?? 'Playfair Display';
$body_font    = $opts['body_font'] ?? 'Lato';
$heading_size = $opts['heading_size'] ?? '32px';
$body_size    = $opts['body_size'] ?? '15px';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Dashboard - <?php bloginfo('name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=<?php echo urlencode($heading_font); ?>:wght@400;700&family=<?php echo urlencode($body_font); ?>:wght@300;400;700&display=swap" rel="stylesheet">
    
    <?php wp_head(); ?>
    
    <style>
        /* 1. APPLY CUSTOM FONTS GLOBALLY */
        body, html { 
            margin: 0; 
            padding: 0; 
            height: 100%; 
            background: #f4f6f8; 
            
            /* Dynamic Body Font & Size */
            font-family: '<?php echo esc_html($body_font); ?>', sans-serif !important;
            font-size: <?php echo esc_html($body_size); ?>;
            color: #444;
        }

        /* 2. OVERRIDE DASHBOARD SPECIFIC FONTS */
        .cts-dash-wrap, .cts-sidebar, .cts-main {
            font-family: '<?php echo esc_html($body_font); ?>', sans-serif !important;
        }

        /* 3. HEADINGS */
        h1, h2, h3, h4, h5, h6, .cts-header h2 {
            font-family: '<?php echo esc_html($heading_font); ?>', serif !important;
        }
        
        /* 4. HIDE WP ADMIN BAR FOR CLIENTS */
        <?php if (!current_user_can('edit_posts')): ?>
        #wpadminbar { display: none !important; }
        html { margin-top: 0 !important; }
        <?php endif; ?>

        /* 5. LAYOUT FIXES */
        .cts-dash-wrap { min-height: 100vh; }
        
        /* Adjust input/button sizes based on body size */
        input, select, textarea, button, .button {
            font-size: <?php echo esc_html($body_size); ?> !important;
        }
    </style>
</head>
<body>

    <?php echo do_shortcode('[cts_dashboard]'); ?>

    <?php wp_footer(); ?>
</body>
</html>