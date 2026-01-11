<?php 
$hero_img = get_the_post_thumbnail_url(get_the_ID(), 'full');
if(!$hero_img) $hero_img = 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1920&q=80';
$brand = get_query_var('brand_color');
?>
<style>
    .cts-h3-wrap { 
        height: 85vh; min-height: 600px; 
        background: url('<?php echo esc_url($hero_img); ?>') center/cover; 
        display: flex; align-items: center; justify-content: flex-start; /* Aligns box to left */
        padding: 0 10%; position: relative; margin-top:-20px;
    }
    .cts-h3-box { 
        background: rgba(255,255,255,0.95); 
        padding: 50px; max-width: 500px; border-radius: 4px; 
        box-shadow: 0 20px 40px rgba(0,0,0,0.1); 
        border-left: 5px solid <?php echo $brand; ?>;
    }
    .cts-h3-title { font-size: 48px; font-weight: 800; line-height: 1.1; margin: 0 0 20px 0; color: #222; }
    @media(max-width: 768px) { .cts-h3-wrap { justify-content: center; padding: 20px; } .cts-h3-box { width: 100%; padding: 30px; } }
</style>

<div class="cts-h3-wrap">
    <div class="cts-h3-box">
        <h1 class="cts-h3-title"><?php the_title(); ?></h1>
        <p style="font-size:16px; color:#555; line-height:1.6; margin-bottom:30px;"><?php echo get_the_excerpt(); ?></p>
        <a href="#search" class="button" style="background:<?php echo $brand; ?>; color:#fff; padding:15px 30px; text-decoration:none; display:inline-block; border-radius:4px; font-weight:bold;">Find Your Safari</a>
    </div>
</div>
<div id="search" style="background:#2c3e50; padding:40px 20px;">
    <div style="max-width:1100px; margin:0 auto;">
        <?php echo do_shortcode('[cts_search_bar]'); ?>
    </div>
</div>