<?php 
$hero_img = get_the_post_thumbnail_url(get_the_ID(), 'full');
// Fallback to a darker image for this style
if(!$hero_img) $hero_img = 'https://images.unsplash.com/photo-1517309230475-6736d9149d3d?w=1920&q=80';
?>
<style>
    .cts-h4-wrap { 
        height: 100vh; min-height: 700px; 
        background: url('<?php echo esc_url($hero_img); ?>') center/cover fixed; /* Parallax effect */
        position: relative; display: flex; align-items: center; justify-content: center; 
        margin-top:-20px;
    }
    .cts-h4-overlay { position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); }
    .cts-h4-content { position: relative; z-index: 2; text-align: center; color: #fff; max-width: 900px; padding: 20px; }
    .cts-h4-title { font-size: 72px; font-weight: 900; margin: 0 0 20px 0; letter-spacing: -2px; }
    .cts-h4-btn { 
        display: inline-block; border: 2px solid #fff; color: #fff; padding: 15px 40px; 
        font-size: 14px; text-transform: uppercase; font-weight: 700; letter-spacing: 2px; 
        text-decoration: none; transition: 0.3s; margin-top: 30px;
    }
    .cts-h4-btn:hover { background: #fff; color: #000; }
    
    @media(max-width: 768px) { .cts-h4-title { font-size: 42px; } }
</style>

<div class="cts-h4-wrap">
    <div class="cts-h4-overlay"></div>
    <div class="cts-h4-content">
        <h1 class="cts-h4-title"><?php the_title(); ?></h1>
        <p style="font-size: 20px; opacity: 0.9; font-weight: 300;"><?php echo get_the_excerpt(); ?></p>
        <a href="<?php echo home_url('/tours/'); ?>" class="cts-h4-btn">Start Exploring</a>
        
        <div style="margin-top:60px;">
            <?php echo do_shortcode('[cts_search_bar]'); ?>
        </div>
    </div>
</div>