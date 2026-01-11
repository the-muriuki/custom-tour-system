<?php
/**
 * Template Name: Safari Tours Archive
 * Description: Displays a grid of all safari packages with a sidebar filter.
 * * UPDATES:
 * - Added security check.
 * - Fixed Pagination bug by moving filters into the WP_Query.
 * - Added handling for empty results.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Security Check
get_header(); 

// 1. Get Theme Colors
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';

// 2. CAPTURE & SANITIZE FILTERS
$filter_dest  = isset($_GET['destination_id']) ? intval($_GET['destination_id']) : 0;
$filter_dur   = isset($_GET['duration']) ? sanitize_text_field($_GET['duration']) : '';
$filter_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;
$paged        = (get_query_var('paged')) ? get_query_var('paged') : 1;

// 3. BUILD QUERY ARGUMENTS
$args = [
    'post_type'      => 'tours',
    'post_status'    => 'publish',
    'posts_per_page' => 9,
    'paged'          => $paged,
    'meta_query'     => [],
    'tax_query'      => []
];

// A. Filter by Destination
if ($filter_dest > 0) {
    $args['tax_query'][] = [
        'taxonomy' => 'destination',
        'field'    => 'term_id',
        'terms'    => $filter_dest
    ];
}

// B. Filter by Duration (Smart Ranges)
if ($filter_dur) {
    if ($filter_dur == 'short') {
        $args['meta_query'][] = [ 'key' => '_tour_days', 'value' => 3, 'compare' => '<=', 'type' => 'NUMERIC' ];
    } elseif ($filter_dur == 'medium') {
        $args['meta_query'][] = [ 'key' => '_tour_days', 'value' => [4, 7], 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ];
    } elseif ($filter_dur == 'long') {
        $args['meta_query'][] = [ 'key' => '_tour_days', 'value' => 8, 'compare' => '>=', 'type' => 'NUMERIC' ];
    }
}

// C. Filter by Max Price
if ($filter_price > 0) {
    $args['meta_query'][] = [
        'key'     => '_base_price_adult',
        'value'   => $filter_price,
        'compare' => '<=',
        'type'    => 'NUMERIC'
    ];
}

// EXECUTE QUERY
$tour_query = new WP_Query($args);
?>

<style>
    .cts-arch-wrap { max-width: 1200px; margin: 0 auto; padding: 40px 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
    
    /* HERO HEADER */
    .cts-arch-header { text-align: center; margin-bottom: 50px; }
    .cts-arch-header h1 { font-size: 36px; color: #2c3e50; margin: 0 0 10px 0; text-transform: uppercase; letter-spacing: 1px; }
    .cts-arch-header p { font-size: 16px; color: #777; max-width: 600px; margin: 0 auto; }
    .cts-divider { width: 60px; height: 3px; background: <?php echo $brand_color; ?>; margin: 20px auto; }

    /* LAYOUT */
    .cts-arch-grid { display: flex; gap: 40px; }
    .cts-arch-sidebar { width: 280px; flex-shrink: 0; }
    .cts-arch-content { flex: 1; }

    /* TOUR CARD */
    .cts-tour-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; }
    .cts-tour-card { background: #fff; border: 1px solid #eee; border-radius: 8px; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; }
    .cts-tour-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
    
    .cts-card-img { height: 220px; position: relative; overflow: hidden; background: #eee; }
    .cts-card-img img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-tour-card:hover .cts-card-img img { transform: scale(1.1); }
    
    .cts-card-meta { position: absolute; bottom: 0; left: 0; width: 100%; padding: 15px; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); color: #fff; display: flex; justify-content: space-between; align-items: flex-end; }
    .cts-dur-tag { background: <?php echo $brand_color; ?>; color: #fff; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; }

    .cts-card-body { padding: 20px; }
    .cts-card-title { margin: 0 0 10px 0; font-size: 18px; line-height: 1.4; }
    .cts-card-title a { color: #2c3e50; text-decoration: none; }
    
    .cts-card-footer { margin-top: 15px; padding-top: 15px; border-top: 1px dashed #eee; display: flex; justify-content: space-between; align-items: center; }
    .cts-price-label { font-size: 11px; color: #888; text-transform: uppercase; }
    .cts-price-val { font-size: 18px; font-weight: 800; color: #27ae60; }
    
    .cts-btn-view { padding: 8px 15px; border: 1px solid #ddd; border-radius: 4px; color: #555; text-decoration: none; font-size: 12px; font-weight: bold; transition:0.2s; }
    .cts-btn-view:hover { background: <?php echo $brand_color; ?>; color: #fff; border-color: <?php echo $brand_color; ?>; }

    /* SIDEBAR WIDGETS */
    .cts-widget { background: #f9f9f9; padding: 25px; border-radius: 8px; margin-bottom: 30px; }
    .cts-widget h4 { margin: 0 0 15px 0; font-size: 14px; text-transform: uppercase; color: #2c3e50; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
    .cts-filter-list { list-style: none; padding: 0; margin: 0; }
    .cts-filter-list li { margin-bottom: 10px; }
    .cts-filter-list a { text-decoration: none; color: #666; font-size: 14px; display: flex; justify-content: space-between; }
    .cts-filter-list a:hover { color: <?php echo $brand_color; ?>; }
    .cts-count { background: #eee; padding: 2px 6px; border-radius: 10px; font-size: 10px; color: #888; }

    /* PAGINATION */
    .cts-pagination { text-align: center; margin-top: 50px; }
    .cts-pagination .page-numbers { display: inline-block; padding: 10px 15px; background: #eee; color: #555; text-decoration: none; margin: 0 2px; border-radius: 4px; font-weight: bold; }
    .cts-pagination .page-numbers.current { background: <?php echo $brand_color; ?>; color: #fff; }

    @media(max-width: 900px) { .cts-arch-grid { flex-direction: column; } .cts-arch-sidebar { width: 100%; order: -1; } }
</style>

<div class="cts-arch-wrap">
    
    <div class="cts-arch-header">
        <h1>Safari Packages</h1>
        <div class="cts-divider"></div>
        <p>Explore our curated selection of unforgettable African experiences.</p>
    </div>

    <div class="cts-arch-grid">
        
        <div class="cts-arch-sidebar">
            <div class="cts-widget">
                <h4>Destinations</h4>
                <ul class="cts-filter-list">
                    <li><a href="?">All Destinations</a></li>
                    <?php 
                    $terms = get_terms(['taxonomy' => 'destination', 'hide_empty' => true]);
                    foreach($terms as $term): 
                        // Highlight active link
                        $active_style = ($filter_dest == $term->term_id) ? "color:$brand_color; font-weight:bold;" : "";
                    ?>
                    <li>
                        <a href="?destination_id=<?php echo $term->term_id; ?>" style="<?php echo $active_style; ?>">
                            <?php echo esc_html($term->name); ?>
                            <span class="cts-count"><?php echo $term->count; ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="cts-widget">
                <h4>Filter by Duration</h4>
                <ul class="cts-filter-list">
                    <li><a href="?" style="<?php echo ($filter_dur == '') ? "color:$brand_color; font-weight:bold;" : ""; ?>">All Durations</a></li>
                    <li><a href="?duration=short" style="<?php echo ($filter_dur == 'short') ? "color:$brand_color; font-weight:bold;" : ""; ?>">Short Safaris (1-3 Days)</a></li>
                    <li><a href="?duration=medium" style="<?php echo ($filter_dur == 'medium') ? "color:$brand_color; font-weight:bold;" : ""; ?>">Classic Safaris (4-7 Days)</a></li>
                    <li><a href="?duration=long" style="<?php echo ($filter_dur == 'long') ? "color:$brand_color; font-weight:bold;" : ""; ?>">Grand Safaris (8+ Days)</a></li>
                </ul>
            </div>
        </div>

        <div class="cts-arch-content">
            <?php if ($tour_query->have_posts()) : ?>
                <div class="cts-tour-grid">
                    <?php 
                    while ($tour_query->have_posts()) : $tour_query->the_post(); 
                        $post_id = get_the_ID();
                        $days = get_post_meta($post_id, '_tour_days', true) ?: 1;
                        $price = get_post_meta($post_id, '_base_price_adult', true) ?: 0;
                        $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url($post_id, 'medium_large') : CTS_PLUGIN_URL . 'assets/images/placeholder.jpg';
                    ?>
                    
                    <div class="cts-tour-card">
                        <div class="cts-card-img">
                            <a href="<?php the_permalink(); ?>">
                                <img src="<?php echo esc_url($img_url); ?>">
                            </a>
                            <div class="cts-card-meta">
                                <span class="cts-dur-tag"><span class="dashicons dashicons-clock" style="font-size:12px; height:12px; margin-right:3px;"></span> <?php echo $days; ?> Days</span>
                            </div>
                        </div>
                        
                        <div class="cts-card-body">
                            <h3 class="cts-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <div style="font-size:13px; color:#777; margin-bottom:10px;">
                                <?php echo wp_trim_words(get_the_excerpt(), 15); ?>
                            </div>
                            
                            <div class="cts-card-footer">
                                <div>
                                    <div class="cts-price-label">Starting From</div>
                                    <div class="cts-price-val">$<?php echo number_format((float)$price); ?></div>
                                </div>
                                <?php 
                                // Preserve user search params in link
                                $params = [
                                    'travel_date' => isset($_GET['travel_date']) ? $_GET['travel_date'] : '',
                                    'adults'      => isset($_GET['adults']) ? $_GET['adults'] : '',
                                    'children'    => isset($_GET['children']) ? $_GET['children'] : ''
                                ];
                                $link = add_query_arg(array_filter($params), get_permalink());
                                ?>
                                <a href="<?php echo esc_url($link); ?>" class="cts-btn-view">View Itinerary &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <div class="cts-pagination">
                    <?php 
                    echo paginate_links([
                        'total' => $tour_query->max_num_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                    ]); 
                    ?>
                </div>

            <?php else : ?>
                <div style="text-align:center; padding:50px; background:#f9f9f9; border-radius:8px;">
                    <h3 style="color:#777;">No safaris found.</h3>
                    <p>Try adjusting your filters to see more results.</p>
                    <a href="?" class="button button-primary">Clear Filters</a>
                </div>
            <?php endif; wp_reset_postdata(); ?>
        </div>

    </div>
</div>

<?php get_footer(); ?>