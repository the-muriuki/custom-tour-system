<?php 
$hero_img = get_the_post_thumbnail_url(get_the_ID(), 'full');
if(!$hero_img) $hero_img = 'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=1920&q=80';
$brand = get_query_var('brand_color');
?>
<style>
    .cts-h2-wrap { display: grid; grid-template-columns: 1fr 1fr; min-height: 85vh; align-items: center; }
    .cts-h2-content { padding: 80px 60px; background: #fff; display: flex; flex-direction: column; justify-content: center; }
    .cts-h2-img { background: url('<?php echo esc_url($hero_img); ?>') center/cover; height: 100%; min-height: 500px; }
    .cts-h2-title { font-size: 56px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; color: #222; }
    
    @media(max-width: 900px) { .cts-h2-wrap { grid-template-columns: 1fr; } .cts-h2-img { height: 400px; order: -1; } .cts-h2-content { padding: 40px 20px; } }
</style>

<div class="cts-h2-wrap">
    <div class="cts-h2-content">
        <span style="color:<?php echo $brand; ?>; font-weight:bold; letter-spacing:2px; text-transform:uppercase; margin-bottom:15px; display:block;">Welcome to Kenya</span>
        <h1 class="cts-h2-title"><?php the_title(); ?></h1>
        <div style="font-size:18px; color:#666; margin-bottom:40px; line-height:1.6;"><?php echo get_the_excerpt(); ?></div>
        
        <div style="background:#f4f6f8; padding:20px; border-radius:8px;">
            <?php echo do_shortcode('[cts_search_bar]'); ?>
        </div>
    </div>
    <div class="cts-h2-img"></div>
</div>