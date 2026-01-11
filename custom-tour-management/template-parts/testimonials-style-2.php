<?php 
// Style 2: Horizontal Scroll Snap Carousel
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
?>

<style>
    .cts-test-slider { 
        display: flex; overflow-x: auto; gap: 20px; padding: 20px 5px;
        scroll-snap-type: x mandatory; scrollbar-width: none; 
    }
    .cts-test-slider::-webkit-scrollbar { display: none; }
    
    .cts-slide-card {
        flex: 0 0 350px; scroll-snap-align: center;
        background: #2c3e50; color: #fff; padding: 40px; border-radius: 8px;
        text-align: center; position: relative;
    }
    .cts-slide-img { width: 80px; height: 80px; border-radius: 50%; border: 4px solid #846429; margin: -60px auto 20px auto; object-fit: cover; background: #fff; }
    .cts-quote-icon { font-size: 40px; color: #846429; opacity: 0.5; line-height: 1; margin-bottom: 10px; }
    
    @media(max-width: 600px) { .cts-slide-card { flex: 0 0 85%; } }
</style>

<section style="padding: 80px 20px;">
    <?php if(!empty($args['title'])): ?>
        <h2 style="text-align:center; margin-bottom: 60px; color:#2c3e50;"><?php echo esc_html($args['title']); ?></h2>
    <?php endif; ?>

    <div class="cts-test-slider">
        <?php if(!empty($args['items'])): foreach($args['items'] as $item): 
            $img = !empty($item['image']['url']) ? $item['image']['url'] : 'https://www.gravatar.com/avatar/?d=mp';
        ?>
        <div class="cts-slide-card">
            <img src="<?php echo esc_url($img); ?>" class="cts-slide-img">
            <div class="cts-quote-icon">❝</div>
            <p style="font-size:16px; font-style:italic; margin-bottom:20px; opacity:0.9;">
                "<?php echo esc_html($item['review']); ?>"
            </p>
            <h4 style="margin:0; color:#846429;"><?php echo esc_html($item['name']); ?></h4>
            <small style="opacity:0.6;"><?php echo esc_html($item['location']); ?></small>
        </div>
        <?php endforeach; endif; ?>
    </div>
</section>