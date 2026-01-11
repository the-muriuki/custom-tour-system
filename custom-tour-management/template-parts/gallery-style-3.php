<?php 
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
$images = $args['images'] ?? [];
?>

<style>
    .cts-slider-wrap {
        display: flex;
        overflow-x: auto;
        gap: 20px;
        padding-bottom: 20px;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #846429 #eee;
    }
    .cts-slider-wrap::-webkit-scrollbar { height: 8px; }
    .cts-slider-wrap::-webkit-scrollbar-thumb { background: #846429; border-radius: 4px; }
    .cts-slider-wrap::-webkit-scrollbar-track { background: #eee; }

    .cts-slider-item {
        flex: 0 0 300px; /* Width of each card */
        height: 400px;
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        scroll-snap-align: start;
        cursor: pointer;
    }
    .cts-slider-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: 0.5s;
    }
    .cts-slider-item:hover .cts-slider-img { transform: scale(1.1); }
</style>

<section style="padding: 60px 0;">
    <?php if(!empty($args['title'])): ?>
        <h2 style="text-align:center; margin-bottom:30px; color:#2c3e50; padding:0 20px;"><?php echo esc_html($args['title']); ?></h2>
    <?php endif; ?>

    <div class="cts-slider-wrap">
        <?php if ( ! empty( $images ) ) : foreach ( $images as $image ) : 
             $thumb = wp_get_attachment_image_url($image['id'], 'large') ?: $image['url'];
        ?>
            <a href="<?php echo esc_url($image['url']); ?>" class="cts-slider-item" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="safari-slider">
                <img src="<?php echo esc_url($thumb); ?>" class="cts-slider-img" alt="Gallery">
            </a>
        <?php endforeach; endif; ?>
    </div>
</section>