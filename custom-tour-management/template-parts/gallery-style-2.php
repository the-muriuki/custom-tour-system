<?php 
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
$images = $args['images'] ?? [];
?>

<style>
    .cts-gal-masonry {
        column-count: 4;
        column-gap: 15px;
    }
    .cts-gal-mas-item {
        display: inline-block;
        width: 100%;
        margin-bottom: 15px;
        border-radius: 8px;
        overflow: hidden;
        position: relative;
        cursor: pointer;
    }
    .cts-gal-mas-img {
        width: 100%;
        height: auto;
        display: block;
        transition: transform 0.4s;
    }
    .cts-gal-mas-item:hover .cts-gal-mas-img {
        transform: scale(1.05);
    }
    
    /* Responsive Columns */
    @media(max-width: 1024px) { .cts-gal-masonry { column-count: 3; } }
    @media(max-width: 768px) { .cts-gal-masonry { column-count: 2; } }
    @media(max-width: 480px) { .cts-gal-masonry { column-count: 1; } }
</style>

<section style="padding: 60px 20px;">
    <?php if(!empty($args['title'])): ?>
        <h2 style="text-align:center; margin-bottom:40px; color:#2c3e50;"><?php echo esc_html($args['title']); ?></h2>
    <?php endif; ?>

    <div class="cts-gal-masonry">
        <?php if ( ! empty( $images ) ) : foreach ( $images as $image ) : 
            $img_url = $image['url'];
            // We use full size here to ensure quality in masonry vertical layouts
            $thumb = wp_get_attachment_image_url($image['id'], 'large');
            if(!$thumb) $thumb = $img_url; 
        ?>
            <div class="cts-gal-mas-item" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="safari-mas">
                <a href="<?php echo esc_url($img_url); ?>">
                    <img src="<?php echo esc_url($thumb); ?>" class="cts-gal-mas-img" alt="Safari Moment">
                </a>
            </div>
        <?php endforeach; else: ?>
            <p style="text-align:center; color:#777;">Add images to see the masonry layout.</p>
        <?php endif; ?>
    </div>
</section>