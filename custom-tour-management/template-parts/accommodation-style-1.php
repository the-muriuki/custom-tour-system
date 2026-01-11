<?php 
// Accommodations Style 1 (Modern Cards)
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }

$tier_slug = $args['tier'] ?? '';
$limit = $args['limit'] ?? 4;
$cols = $args['columns'] ?? 4;

// Build Query
$query_args = [
    'post_type' => 'accommodation',
    'posts_per_page' => $limit,
    'post_status' => 'publish',
    'orderby' => 'title',
    'order' => 'ASC'
];

// Apply Filter if selected
if ( ! empty($tier_slug) ) {
    $query_args['tax_query'] = [
        [
            'taxonomy' => 'accommodation_tier',
            'field'    => 'slug',
            'terms'    => $tier_slug,
        ],
    ];
}

$hotels = new WP_Query($query_args);
?>

<style>
    .cts-accom-section { padding: 60px 20px; background: #fdfdfd; }
    .cts-accom-grid { 
        display: grid; 
        grid-template-columns: repeat(<?php echo $cols; ?>, 1fr); 
        gap: 25px; 
    }
    .cts-accom-card { 
        background: #fff; border-radius: 8px; overflow: hidden; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; 
        border: 1px solid #eee; display: flex; flex-direction: column;
    }
    .cts-accom-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
    
    .cts-accom-img-wrap { height: 200px; overflow: hidden; position: relative; }
    .cts-accom-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-accom-card:hover .cts-accom-img { transform: scale(1.1); }
    
    .cts-tier-badge { 
        position: absolute; top: 10px; right: 10px; 
        background: rgba(0,0,0,0.6); color: #fff; 
        font-size: 10px; padding: 4px 8px; border-radius: 4px; text-transform: uppercase; 
    }

    .cts-accom-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
    .cts-accom-loc { font-size: 11px; color: #846429; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 5px; }
    .cts-accom-title { font-size: 18px; margin: 0 0 10px; color: #2c3e50; font-weight: bold; }
    
    @media(max-width: 900px) { .cts-accom-grid { grid-template-columns: repeat(2, 1fr); } }
    @media(max-width: 600px) { .cts-accom-grid { grid-template-columns: 1fr; } }
</style>

<section class="cts-accom-section">
    <div style="text-align:center; margin-bottom:40px;">
        <span style="color:#888; text-transform:uppercase; letter-spacing:2px; font-size:12px;"><?php echo esc_html($args['subtitle']); ?></span>
        <h2 style="color:#2c3e50; font-size:36px; margin:5px 0 0;"><?php echo esc_html($args['title']); ?></h2>
    </div>

    <div class="cts-accom-grid">
        <?php if ( $hotels->have_posts() ) : while ( $hotels->have_posts() ) : $hotels->the_post(); 
            $locs = wp_get_post_terms(get_the_ID(), 'destination', ['fields'=>'names']);
            $location = !empty($locs) ? $locs[0] : 'Kenya';
            $tiers = wp_get_post_terms(get_the_ID(), 'accommodation_tier', ['fields'=>'names']);
            $tier_name = !empty($tiers) ? $tiers[0] : '';
            $img = get_the_post_thumbnail_url(get_the_ID(), 'medium_large');
        ?>
        <div class="cts-accom-card">
            <div class="cts-accom-img-wrap">
                <?php if($img): ?><img src="<?php echo esc_url($img); ?>" class="cts-accom-img"><?php endif; ?>
                <?php if($tier_name): ?><span class="cts-tier-badge"><?php echo esc_html($tier_name); ?></span><?php endif; ?>
            </div>
            <div class="cts-accom-body">
                <div class="cts-accom-loc"><i class="eicon-google-maps" style="margin-right:5px;"></i><?php echo esc_html($location); ?></div>
                <h3 class="cts-accom-title"><?php the_title(); ?></h3>
                <a href="<?php the_permalink(); ?>" style="margin-top:auto; font-size:13px; font-weight:bold; color:#2c3e50; text-decoration:none;">View Details &rarr;</a>
            </div>
        </div>
        <?php endwhile; wp_reset_postdata(); else: ?>
            <p style="text-align:center; grid-column:1/-1;">No accommodations found for this category.</p>
        <?php endif; ?>
    </div>
</section>