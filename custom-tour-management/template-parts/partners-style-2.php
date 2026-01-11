<?php 
// Style 2: Infinite CSS Scroll
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
?>

<style>
    .cts-marquee-wrap { overflow: hidden; white-space: nowrap; position: relative; }
    .cts-marquee-content { display: inline-flex; animation: scroll 30s linear infinite; gap: 60px; padding: 20px 0; }
    .cts-marquee-wrap:hover .cts-marquee-content { animation-play-state: paused; }
    
    @keyframes scroll { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    
    .cts-partner-logo { max-height: 60px; max-width: 180px; filter: grayscale(100%); opacity: 0.6; transition: 0.3s; }
    .cts-partner-logo:hover { filter: grayscale(0); opacity: 1; transform: scale(1.1); }
</style>

<section style="padding: 50px 0; background: #f9f9f9; border-top: 1px solid #eee;">
    <?php if(!empty($args['title'])): ?>
        <div style="text-align: center; margin-bottom: 20px; color: #aaa; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
            <?php echo esc_html($args['title']); ?>
        </div>
    <?php endif; ?>

    <div class="cts-marquee-wrap">
        <div class="cts-marquee-content">
            <?php 
            // We loop twice to create the seamless infinite scroll effect
            if ( ! empty( $args['gallery'] ) ) : 
                for($i=0; $i<2; $i++): 
                    foreach ( $args['gallery'] as $img ) : ?>
                        <img src="<?php echo esc_url($img['url']); ?>" class="cts-partner-logo" alt="Partner">
            <?php endforeach; endfor; else: ?>
                <div style="padding:0 20px;">Please add logos via Elementor.</div>
            <?php endif; ?>
        </div>
    </div>
</section>