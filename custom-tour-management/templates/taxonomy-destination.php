<?php
/**
 * Template Name: Destination Archive
 * Description: Displays Park Details, Fees, Accommodations, and Linked Safaris.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Security Check
get_header(); 

// 1. GET CURRENT DESTINATION DATA
$term = get_queried_object();
$term_id = $term->term_id;
$name = $term->name;
$desc = term_description();
if ( empty($desc) ) {
    $desc = "Explore the breathtaking landscapes and wildlife of " . $name . ".";
}

// 2. GET PARK FEES & METADATA (Matched to Admin Panel Keys)
$meta = get_term_meta($term_id);

// Fee Fallbacks (0 if empty)
$fee_high_adult = $meta['pf_high_adult'][0] ?? 0;
$fee_high_child = $meta['pf_high_child'][0] ?? 0;
$fee_mid_adult  = $meta['pf_mid_adult'][0] ?? 0; // Added Mid Season support
$fee_low_adult  = $meta['pf_low_adult'][0] ?? 0;
$fee_low_child  = $meta['pf_low_child'][0] ?? 0;
$fee_citizen    = $meta['pf_cit_adult'][0] ?? 0; // Fixed Key: pf_cit_adult

// Season Dates
$season_start = $meta['park_high_start'][0] ?? ''; // Fixed Key
$season_end   = $meta['park_high_end'][0] ?? '';   // Fixed Key

// 3. THEME SETTINGS
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';
$sec_color   = $opts['secondary_color'] ?? '#2c3e50';

// Hero Image (Check for custom term image meta, else fallback)
$img_id = get_term_meta($term_id, 'thumbnail_id', true);
$bg_img = $img_id ? wp_get_attachment_image_url($img_id, 'full') : CTS_PLUGIN_URL . 'assets/images/safari-default.jpg';
?>

<style>
    /* HERO SECTION */
    .cts-dest-hero {
        height: 60vh; min-height: 450px;
        background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.6)), url('<?php echo esc_url($bg_img); ?>') no-repeat center center/cover;
        position: relative;
        display: flex; align-items: center; justify-content: center; text-align: center;
        margin-top: -20px;
    }
    .cts-dest-content { position: relative; z-index: 2; color: #fff; max-width: 900px; padding: 20px; }
    .cts-dest-title { font-size: 56px; font-weight: 800; margin: 0 0 15px 0; text-shadow: 0 4px 15px rgba(0,0,0,0.4); text-transform: uppercase; letter-spacing: 2px; color: #fff; }
    .cts-dest-intro { font-size: 18px; line-height: 1.6; opacity: 0.95; font-weight: 500; }

    /* LAYOUT */
    .cts-wrap { max-width: 1200px; margin: 60px auto; padding: 0 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
    .cts-grid-2col { display: grid; grid-template-columns: 2fr 1fr; gap: 50px; }
    
    /* PARK FEES SIDEBAR */
    .cts-fee-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 30px; position: sticky; top: 100px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
    .cts-fee-header { border-bottom: 2px solid <?php echo $brand_color; ?>; padding-bottom: 15px; margin-bottom: 20px; font-size: 20px; font-weight: 700; color: <?php echo $sec_color; ?>; display: flex; align-items: center; gap: 10px; }
    
    .cts-fee-block { margin-bottom: 20px; }
    .cts-fee-label { display: block; font-size: 12px; text-transform: uppercase; color: #888; margin-bottom: 8px; font-weight: bold; letter-spacing: 0.5px; }
    .cts-fee-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 15px; border-bottom: 1px dashed #eee; padding-bottom: 5px; color: #555; }
    .cts-fee-row:last-child { border: none; }
    .cts-fee-val { font-weight: 700; color: <?php echo $sec_color; ?>; }
    
    .cts-season-note { background: #f0f4f8; padding: 15px; font-size: 13px; color: #555; border-radius: 6px; margin-top: 20px; border-left: 4px solid <?php echo $brand_color; ?>; }

    /* CONTENT CARDS */
    .cts-sec-title { font-size: 28px; color: <?php echo $sec_color; ?>; margin-bottom: 25px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .cts-sec-title:before { content: ''; display: block; width: 6px; height: 28px; background: <?php echo $brand_color; ?>; border-radius: 2px; }
    
    .cts-list-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; margin-bottom: 60px; }
    
    .cts-card { background: #fff; border: 1px solid #eee; border-radius: 10px; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; height: 100%; display: flex; flex-direction: column; }
    .cts-card:hover { transform: translateY(-7px); box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
    
    .cts-card-img-wrap { position: relative; height: 200px; overflow: hidden; }
    .cts-card-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-card:hover .cts-card-img { transform: scale(1.1); }
    
    .cts-card-body { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }
    .cts-card-meta { font-size: 11px; text-transform: uppercase; font-weight: bold; color: <?php echo $brand_color; ?>; margin-bottom: 5px; letter-spacing: 1px; }
    .cts-card-title { font-size: 18px; font-weight: 700; margin: 0 0 10px 0; color: <?php echo $sec_color; ?>; line-height: 1.3; }
    .cts-card-link { margin-top: auto; font-size: 13px; font-weight: bold; color: <?php echo $sec_color; ?>; text-decoration: none; display: flex; align-items: center; gap: 5px; }
    .cts-card-link:hover { color: <?php echo $brand_color; ?>; }

    @media(max-width: 900px) { .cts-grid-2col { grid-template-columns: 1fr; } .cts-dest-title { font-size: 36px; } .cts-fee-card { position: relative; top: 0; } }
</style>

<header class="cts-dest-hero">
    <div class="cts-dest-content">
        <h1 class="cts-dest-title"><?php echo esc_html($name); ?></h1>
        <div class="cts-dest-intro"><?php echo wp_trim_words(strip_tags($desc), 35); ?></div>
    </div>
</header>

<div class="cts-wrap">
    <div class="cts-grid-2col">
        
        <div>
            <div style="font-size: 16px; line-height: 1.8; color: #555; margin-bottom: 60px;">
                <?php echo wpautop($desc); ?>
            </div>

            <h2 class="cts-sec-title">Where to Stay</h2>
            <?php 
            $hotels = new WP_Query([
                'post_type' => 'accommodation',
                'posts_per_page' => 6, // Limit to 6 for cleanliness
                'tax_query' => [[ 'taxonomy' => 'destination', 'field' => 'term_id', 'terms' => $term_id ]]
            ]);
            
            if($hotels->have_posts()): ?>
                <div class="cts-list-grid">
                    <?php while($hotels->have_posts()): $hotels->the_post(); 
                        $tiers = wp_get_post_terms(get_the_ID(), 'accommodation_tier', ['fields'=>'names']);
                        $tier_name = !empty($tiers) ? $tiers[0] : 'Lodge';
                        $img = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'medium_large') : CTS_PLUGIN_URL . 'assets/images/placeholder.jpg';
                    ?>
                    <div class="cts-card">
                        <a href="<?php the_permalink(); ?>" class="cts-card-img-wrap">
                            <img src="<?php echo esc_url($img); ?>" class="cts-card-img">
                        </a>
                        <div class="cts-card-body">
                            <div class="cts-card-meta"><?php echo esc_html($tier_name); ?></div>
                            <h3 class="cts-card-title"><a href="<?php the_permalink(); ?>" style="text-decoration:none; color:inherit;"><?php the_title(); ?></a></h3>
                            <a href="<?php the_permalink(); ?>" class="cts-card-link">View Lodge <span class="dashicons dashicons-arrow-right-alt2"></span></a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="background:#f9f9f9; padding:20px; border-radius:8px; color:#777;">No accommodations listed in <?php echo esc_html($name); ?> yet.</p>
            <?php endif; wp_reset_postdata(); ?>

            <h2 class="cts-sec-title">Safaris Visiting <?php echo esc_html($name); ?></h2>
            <?php 
            $tours = new WP_Query([
                'post_type' => 'tours',
                'posts_per_page' => 3,
                'tax_query' => [[ 'taxonomy' => 'destination', 'field' => 'term_id', 'terms' => $term_id ]]
            ]);
            
            if($tours->have_posts()): ?>
                <div class="cts-list-grid">
                    <?php while($tours->have_posts()): $tours->the_post(); 
                        $days = get_post_meta(get_the_ID(), '_tour_days', true);
                        $price = get_post_meta(get_the_ID(), '_base_price_adult', true);
                        $img = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'medium_large') : CTS_PLUGIN_URL . 'assets/images/placeholder.jpg';
                    ?>
                    <div class="cts-card">
                        <a href="<?php the_permalink(); ?>" class="cts-card-img-wrap">
                            <img src="<?php echo esc_url($img); ?>" class="cts-card-img">
                            <span style="position:absolute; bottom:10px; left:10px; background:<?php echo $brand_color; ?>; color:#fff; padding:4px 10px; font-size:11px; border-radius:4px; font-weight:bold;">
                                <?php echo $days; ?> Days
                            </span>
                        </a>
                        <div class="cts-card-body">
                            <h3 class="cts-card-title"><a href="<?php the_permalink(); ?>" style="text-decoration:none; color:inherit;"><?php the_title(); ?></a></h3>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:auto;">
                                <span style="font-weight:bold; color:#27ae60; font-size:15px;">$<?php echo number_format((float)$price); ?></span>
                                <a href="<?php the_permalink(); ?>" class="cts-card-link">Itinerary <span class="dashicons dashicons-arrow-right-alt2"></span></a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="background:#f9f9f9; padding:20px; border-radius:8px; color:#777;">No safaris currently linked to this destination.</p>
            <?php endif; wp_reset_postdata(); ?>

        </div>

        <aside>
            <div class="cts-fee-card">
                <div class="cts-fee-header">
                    <span class="dashicons dashicons-tickets-alt"></span> Park Entry Fees
                </div>
                
                <?php if($fee_high_adult > 0): ?>
                <div class="cts-fee-block">
                    <span class="cts-fee-label">High Season (Non-Res)</span>
                    <div class="cts-fee-row"><span>Adult (24h)</span><span class="cts-fee-val">$<?php echo esc_html($fee_high_adult); ?></span></div>
                    <div class="cts-fee-row"><span>Child (24h)</span><span class="cts-fee-val">$<?php echo esc_html($fee_high_child); ?></span></div>
                </div>
                <?php endif; ?>

                <?php if($fee_low_adult > 0): ?>
                <div class="cts-fee-block">
                    <span class="cts-fee-label">Low Season (Non-Res)</span>
                    <div class="cts-fee-row"><span>Adult (24h)</span><span class="cts-fee-val">$<?php echo esc_html($fee_low_adult); ?></span></div>
                    <div class="cts-fee-row"><span>Child (24h)</span><span class="cts-fee-val">$<?php echo esc_html($fee_low_child); ?></span></div>
                </div>
                <?php endif; ?>

                <?php if($fee_citizen > 0): ?>
                <div class="cts-fee-block">
                    <span class="cts-fee-label">Citizens / Residents</span>
                    <div class="cts-fee-row"><span>Adult (24h)</span><span class="cts-fee-val">KES <?php echo esc_html($fee_citizen); ?></span></div>
                </div>
                <?php endif; ?>

                <?php if(!empty($season_start) && !empty($season_end)): ?>
                <div class="cts-season-note">
                    <strong style="color:<?php echo $sec_color; ?>; display:block; margin-bottom:5px;">
                        <span class="dashicons dashicons-calendar-alt"></span> High Season Dates:
                    </strong>
                    <?php 
                        // Format dates nicely if they are full dates
                        $start_nice = date('d M', strtotime($season_start));
                        $end_nice = date('d M', strtotime($season_end));
                        echo $start_nice . ' to ' . $end_nice; 
                    ?>
                </div>
                <?php endif; ?>
                
                <?php if($fee_high_adult == 0 && $fee_low_adult == 0): ?>
                    <p style="color:#777; font-size:13px; font-style:italic;">Fees for this destination are currently being updated. Please contact us for details.</p>
                <?php endif; ?>
            </div>
        </aside>

    </div>
</div>

<?php get_footer(); ?>