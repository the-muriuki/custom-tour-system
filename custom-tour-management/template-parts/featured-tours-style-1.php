<?php 
/**
 * Featured Tours - Style 1 (Grid Card Layout)
 */

// 1. RECOVER DATA (Critical Fix)
if ( ! isset( $args ) ) {
    global $cts_template_args;
    $args = isset( $cts_template_args ) ? $cts_template_args : [];
}

// 2. SETUP VARIABLES & DEFAULTS
// Colors with hard fallbacks so CSS never breaks
$brand = !empty($args['brandColor']) ? $args['brandColor'] : (get_query_var('brand_color') ?: '#846429');
$sec   = !empty($args['secColor'])   ? $args['secColor']   : (get_query_var('sec_color')   ?: '#2c3e50');
$bg    = !empty($args['bgColor'])    ? $args['bgColor']    : '#ffffff'; // Default to white if not set

// Content Settings
$title    = $args['title'] ?? 'Featured Safaris';
$subtitle = $args['subtitle'] ?? 'Curated Packages';
$limit    = intval($args['limit'] ?? 3);
$class    = $args['class'] ?? '';
?>

<style>
    .cts-t1-section { 
        padding: 80px 20px; 
        background-color: <?php echo esc_attr($bg); ?>; 
    }
    
    .cts-t1-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); 
        gap: 30px; 
        max-width: 1200px; 
        margin: 0 auto; 
    }
    
    /* CARD STYLES */
    .cts-t1-card { 
        background: #fff; 
        border-radius: 12px; 
        overflow: hidden; 
        box-shadow: 0 5px 20px rgba(0,0,0,0.06); 
        transition: transform 0.3s, box-shadow 0.3s; 
        display: flex; 
        flex-direction: column; 
        border: 1px solid #eee;
    }
    .cts-t1-card:hover { 
        transform: translateY(-10px); 
        box-shadow: 0 15px 30px rgba(0,0,0,0.1); 
    }
    
    .cts-t1-img-wrap { 
        height: 220px; 
        position: relative; 
        overflow: hidden; 
        flex-shrink: 0; 
    }
    .cts-t1-img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
        transition: transform 0.5s; 
    }
    .cts-t1-card:hover .cts-t1-img { 
        transform: scale(1.1); 
    }
    
    .cts-t1-badge { 
        position: absolute; 
        top: 15px; left: 15px; 
        background: <?php echo esc_attr($brand); ?>; 
        color: #fff; 
        padding: 4px 10px; 
        font-size: 10px; 
        font-weight: 800; 
        border-radius: 4px; 
        text-transform: uppercase; 
        z-index: 2;
    }
    
    .cts-t1-body { 
        padding: 25px; 
        flex-grow: 1; 
        display: flex; 
        flex-direction: column; 
    }
    
    .cts-t1-title { 
        font-size: 20px; 
        font-weight: 700; 
        margin: 0 0 10px 0; 
        line-height: 1.3; 
    }
    .cts-t1-title a {
        text-decoration: none;
        color: <?php echo esc_attr($sec); ?>;
        transition: color 0.2s;
    }
    .cts-t1-title a:hover {
        color: <?php echo esc_attr($brand); ?>;
    }

    .cts-t1-excerpt { 
        font-size: 14px; 
        color: #666; 
        margin-bottom: 20px; 
        line-height: 1.6; 
    }
    
    .cts-t1-footer { 
        margin-top: auto; 
        padding-top: 20px; 
        border-top: 1px dashed #eee; 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
    }
    .cts-t1-price { 
        font-size: 18px; 
        font-weight: 800; 
        color: <?php echo esc_attr($brand); ?>; 
    }
    .cts-t1-btn {
        font-weight: bold; 
        color: <?php echo esc_attr($sec); ?>; 
        text-decoration: none; 
        font-size: 13px;
    }
    .cts-t1-btn:hover {
        color: <?php echo esc_attr($brand); ?>; 
    }
</style>

<section class="cts-t1-section <?php echo esc_attr($class); ?>">
    
    <div style="text-align:center; margin-bottom:50px;">
        <?php if($subtitle): ?>
            <span style="font-size:12px; font-weight:700; color:<?php echo esc_attr($brand); ?>; text-transform:uppercase; letter-spacing:2px; display:block; margin-bottom:5px;">
                <?php echo esc_html($subtitle); ?>
            </span>
        <?php endif; ?>
        
        <?php if($title): ?>
            <h2 style="font-size:36px; color:<?php echo esc_attr($sec); ?>; margin:0;">
                <?php echo esc_html($title); ?>
            </h2>
        <?php endif; ?>
    </div>

    <div class="cts-t1-grid">
        <?php 
        // 1. Try to find tours marked as 'Featured' via checkbox
        // We use the dynamic $limit variable here!
        $query_args = [
            'post_type'      => 'tours',
            'posts_per_page' => $limit,
            'meta_key'       => '_is_featured',
            'meta_value'     => '1',
            'post_status'    => 'publish'
        ];
        $featured = new WP_Query($query_args);

        // 2. Fallback: If no featured tours exist, show the latest ones
        if ( ! $featured->have_posts() ) {
            $featured = new WP_Query([
                'post_type'      => 'tours',
                'posts_per_page' => $limit,
                'post_status'    => 'publish'
            ]);
        }

        if ( $featured->have_posts() ): 
            while ( $featured->have_posts() ): $featured->the_post(); 
                // Get Meta Data
                $days = get_post_meta( get_the_ID(), '_tour_days', true );
                $price = get_post_meta( get_the_ID(), '_base_price_adult', true );
                $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'large' ) : CTS_PLUGIN_URL . 'assets/images/placeholder-tour.jpg';
        ?>
        
        <div class="cts-t1-card">
            <div class="cts-t1-img-wrap">
                <a href="<?php the_permalink(); ?>">
                    <img src="<?php echo esc_url($img_url); ?>" class="cts-t1-img" alt="<?php the_title_attribute(); ?>">
                </a>
                <?php if ( $days ): ?>
                    <span class="cts-t1-badge"><?php echo esc_html($days); ?> Days</span>
                <?php endif; ?>
            </div>
            
            <div class="cts-t1-body">
                <h3 class="cts-t1-title">
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </h3>
                
                <div class="cts-t1-excerpt">
                    <?php echo wp_trim_words( get_the_excerpt(), 12, '...' ); ?>
                </div>
                
                <div class="cts-t1-footer">
                    <div class="cts-t1-price">
                        <?php echo ($price ? 'From $' . number_format( (float)$price ) : 'Contact Us'); ?>
                    </div>
                    <a href="<?php the_permalink(); ?>" class="cts-t1-btn">View Itinerary &rarr;</a>
                </div>
            </div>
        </div>
        
        <?php 
            endwhile; 
            wp_reset_postdata(); 
        else: 
        ?>
            <p style="text-align:center; width:100%; color:#999; grid-column:1/-1;">
                No tours found. Please go to your Dashboard and add some Safaris.
            </p>
        <?php endif; ?>
    </div>
</section>