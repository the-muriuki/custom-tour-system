<?php 
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
$images = $args['images'] ?? [];
?>

<style>
    .cts-polo-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
        padding: 40px 20px;
    }
    .cts-polo-card {
        background: #fff;
        padding: 10px 10px 40px 10px; /* Extra bottom padding for Polaroid look */
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transform: rotate(-1deg);
        transition: 0.3s;
        text-align: center;
        position: relative;
    }
    .cts-polo-card:nth-child(even) { transform: rotate(1deg); }
    .cts-polo-card:hover { transform: rotate(0deg) scale(1.02); z-index: 5; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
    
    .cts-polo-img {
        width: 100%;
        aspect-ratio: 1/1;
        object-fit: cover;
        background: #eee;
    }
    .cts-polo-caption {
        margin-top: 15px;
        font-family: 'Indie Flower', cursive, sans-serif; /* Handwritten style fallback */
        color: #555;
        font-size: 16px;
        font-weight: bold;
    }
</style>

<section>
    <?php if(!empty($args['title'])): ?>
        <h2 style="text-align:center; padding-top:40px; color:#2c3e50;"><?php echo esc_html($args['title']); ?></h2>
    <?php endif; ?>

    <div class="cts-polo-grid">
        <?php if ( ! empty( $images ) ) : foreach ( $images as $image ) : 
             // Try to get caption, fallback to title, fallback to "Safari Moment"
             $caption = wp_get_attachment_caption($image['id']);
             if(!$caption) $caption = get_the_title($image['id']);
             if(!$caption) $caption = "Safari Moment";
             
             $thumb = wp_get_attachment_image_url($image['id'], 'medium_large') ?: $image['url'];
        ?>
            <div class="cts-polo-card">
                <a href="<?php echo esc_url($image['url']); ?>" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="safari-polo">
                    <img src="<?php echo esc_url($thumb); ?>" class="cts-polo-img" alt="<?php echo esc_attr($caption); ?>">
                </a>
                <div class="cts-polo-caption"><?php echo esc_html($caption); ?></div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</section>