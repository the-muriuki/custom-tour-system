<?php 
// Gallery Style 1 - Clean Grid with Lightbox
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }

$images = $args['images'] ?? [];
$cols   = $args['columns'] ?? 4;
?>

<style>
    .cts-gallery-section { padding: 60px 20px; background: #fff; }
    
    .cts-gallery-header { text-align: center; margin-bottom: 40px; }
    .cts-gallery-header h2 { color: #2c3e50; font-size: 36px; margin: 0; }
    
    .cts-gallery-grid { 
        display: grid; 
        grid-template-columns: repeat(<?php echo $cols; ?>, 1fr); 
        gap: 15px; 
    }
    
    .cts-gallery-item { 
        position: relative; 
        display: block; 
        overflow: hidden; 
        border-radius: 8px; 
        aspect-ratio: 4/3; /* Forces uniform rectangular shape */
        cursor: pointer;
    }
    
    .cts-gallery-img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
        transition: transform 0.5s ease; 
    }
    
    /* Zoom Effect on Hover */
    .cts-gallery-item:hover .cts-gallery-img { transform: scale(1.1); }
    
    /* Overlay Icon */
    .cts-gallery-overlay {
        position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.3);
        display: flex; align-items: center; justify-content: center;
        opacity: 0; transition: 0.3s;
    }
    .cts-gallery-item:hover .cts-gallery-overlay { opacity: 1; }
    .cts-gallery-icon { color: #fff; font-size: 24px; background: rgba(255,255,255,0.2); padding: 10px; border-radius: 50%; backdrop-filter: blur(4px); }

    /* Responsive */
    @media(max-width: 900px) { .cts-gallery-grid { grid-template-columns: repeat(3, 1fr); } }
    @media(max-width: 600px) { .cts-gallery-grid { grid-template-columns: repeat(2, 1fr); } }
</style>

<section class="cts-gallery-section">
    <?php if(!empty($args['title'])): ?>
    <div class="cts-gallery-header">
        <h2><?php echo esc_html($args['title']); ?></h2>
    </div>
    <?php endif; ?>

    <div class="cts-gallery-grid">
        <?php 
        if ( ! empty( $images ) ) : 
            foreach ( $images as $image ) : 
                // Get Image URLs (Thumbnail for grid, Full for popup)
                $img_url = $image['url']; 
                $img_id = $image['id'];
                // Try to get a medium size for performance, fallback to full url
                $thumb = wp_get_attachment_image_url($img_id, 'medium_large');
                if(!$thumb) $thumb = $img_url;
        ?>
            <a href="<?php echo esc_url($img_url); ?>" class="cts-gallery-item" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="safari-gallery">
                <img src="<?php echo esc_url($thumb); ?>" class="cts-gallery-img" alt="Safari Image">
                <div class="cts-gallery-overlay">
                    <i class="eicon-plus cts-gallery-icon" aria-hidden="true"></i>
                </div>
            </a>
        <?php 
            endforeach; 
        else: ?>
            <p style="text-align:center; grid-column:1/-1; color:#777;">Please select images in the Elementor widget settings.</p>
        <?php endif; ?>
    </div>
</section>