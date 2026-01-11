<?php 
$brand = get_query_var('brand_color'); 
$sec = get_query_var('sec_color');
?>
<style>
    .cts-t2-grid { display: flex; flex-direction: column; gap: 30px; max-width: 900px; margin: 0 auto; padding: 80px 20px; }
    .cts-t2-card { display: flex; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: 220px; transition: 0.3s; border: 1px solid #f0f0f0; }
    .cts-t2-card:hover { transform: translateX(10px); border-color: <?php echo $brand; ?>; }
    
    .cts-t2-img { width: 40%; object-fit: cover; height: 100%; }
    .cts-t2-body { padding: 30px; width: 60%; display: flex; flex-direction: column; justify-content: center; }
    
    .cts-t2-meta { font-size: 11px; text-transform: uppercase; color: #999; margin-bottom: 5px; font-weight: bold; letter-spacing: 1px; }
    .cts-t2-price { color: <?php echo $brand; ?>; font-weight: 800; font-size: 20px; margin-bottom: 10px; }
    
    .cts-t2-btn { margin-top: auto; align-self: flex-start; background: <?php echo $sec; ?>; color: #fff; padding: 8px 20px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; transition: 0.3s; }
    .cts-t2-btn:hover { background: <?php echo $brand; ?>; }

    @media(max-width:768px){ 
        .cts-t2-card { flex-direction: column; height: auto; } 
        .cts-t2-img { width: 100%; height: 200px; } 
        .cts-t2-body { width: 100%; padding: 20px; } 
    }
</style>

<section class="cts-bg-light">
    <div class="cts-t2-grid">
        <h2 style="text-align:center; margin-bottom:20px; font-size:32px; color:<?php echo $sec; ?>;">Editor's Choice</h2>
        
        <?php 
        // 1. Try fetching Featured Tours
        $args = [
            'post_type' => 'tours',
            'posts_per_page' => 3,
            'meta_key' => '_is_featured',
            'meta_value' => '1'
        ];
        $tours = new WP_Query($args);

        // 2. Fallback to Latest if none featured
        if (!$tours->have_posts()) {
            $tours = new WP_Query(['post_type' => 'tours', 'posts_per_page' => 3]);
        }

        if($tours->have_posts()): while($tours->have_posts()): $tours->the_post(); 
            $price = get_post_meta(get_the_ID(), '_base_price_adult', true);
            $days = get_post_meta(get_the_ID(), '_tour_days', true);
            $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'medium_large') : 'https://via.placeholder.com/400x300';
        ?>
        <div class="cts-t2-card">
            <img src="<?php echo esc_url($img_url); ?>" class="cts-t2-img">
            <div class="cts-t2-body">
                <div class="cts-t2-meta"><?php echo $days; ?> Days &bull; Private Safari</div>
                <h3 style="margin:0 0 5px 0; font-size:22px;"><a href="<?php the_permalink(); ?>" style="color:#333; text-decoration:none;"><?php the_title(); ?></a></h3>
                <div class="cts-t2-price"><?php echo ($price ? '$'.number_format((float)$price) : 'Contact for Price'); ?></div>
                <p style="font-size:14px; color:#666; margin:0 0 15px; line-height: 1.5;"><?php echo wp_trim_words(get_the_excerpt(), 18); ?></p>
                <a href="<?php the_permalink(); ?>" class="cts-t2-btn">View Details</a>
            </div>
        </div>
        <?php endwhile; wp_reset_postdata(); else: echo '<p style="text-align:center;">No tours found.</p>'; endif; ?>
    </div>
</section>