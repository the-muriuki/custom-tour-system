<?php $brand = get_query_var('brand_color'); ?>
<style>
    .cts-t3-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; padding: 80px 20px; max-width:1200px; margin:0 auto; }
    
    .cts-t3-card { 
        height: 450px; position: relative; border-radius: 15px; overflow: hidden; 
        display: flex; align-items: flex-end; cursor: pointer;
    }
    
    .cts-t3-bg { 
        position: absolute; top:0; left:0; width:100%; height:100%; 
        object-fit: cover; transition: transform 0.6s ease; 
    }
    .cts-t3-card:hover .cts-t3-bg { transform: scale(1.1); }
    
    .cts-t3-overlay { 
        position: relative; z-index: 2; padding: 30px; 
        background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.5) 50%, transparent 100%); 
        width: 100%; color: #fff; transform: translateY(0); transition: 0.3s;
    }
    .cts-t3-card:hover .cts-t3-overlay { padding-bottom: 40px; }

    .cts-t3-btn { 
        background: <?php echo $brand; ?>; color: #fff; border:none; width: 40px; height: 40px; 
        border-radius: 50%; cursor: pointer; float: right; margin-top: -10px; display: flex; 
        align-items: center; justify-content: center; font-size: 20px; transition: 0.3s;
    }
    .cts-t3-card:hover .cts-t3-btn { background: #fff; color: <?php echo $brand; ?>; }

    .cts-t3-price { font-size: 14px; font-weight: 700; color: <?php echo $brand; ?>; margin-bottom: 5px; display: block; text-transform: uppercase; letter-spacing: 1px; }
</style>

<section>
    <div class="cts-t3-grid">
        <?php 
        // 1. Featured Query
        $args = [
            'post_type' => 'tours',
            'posts_per_page' => 3,
            'meta_key' => '_is_featured',
            'meta_value' => '1'
        ];
        $tours = new WP_Query($args);

        // 2. Fallback Query
        if (!$tours->have_posts()) {
            $tours = new WP_Query(['post_type' => 'tours', 'posts_per_page' => 3]);
        }

        if($tours->have_posts()): while($tours->have_posts()): $tours->the_post(); 
            $price = get_post_meta(get_the_ID(), '_base_price_adult', true);
            $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'large') : 'https://via.placeholder.com/600x800';
        ?>
        <div class="cts-t3-card" onclick="window.location='<?php the_permalink(); ?>'">
            <img src="<?php echo esc_url($img_url); ?>" class="cts-t3-bg">
            <div class="cts-t3-overlay">
                <button class="cts-t3-btn">&rarr;</button>
                <span class="cts-t3-price">From <?php echo ($price ? '$'.number_format((float)$price) : 'N/A'); ?></span>
                <h3 style="margin:0 0 5px 0; font-size:24px; font-weight: 800;"><?php the_title(); ?></h3>
                <div style="font-size:14px; opacity:0.8; line-height: 1.4;"><?php echo wp_trim_words(get_the_excerpt(), 10); ?></div>
            </div>
        </div>
        <?php endwhile; wp_reset_postdata(); else: echo '<p>No tours found.</p>'; endif; ?>
    </div>
</section>