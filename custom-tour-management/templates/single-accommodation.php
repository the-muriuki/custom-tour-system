<?php
/**
 * Template Name: Single Accommodation
 * Description: Displays Lodge details with Tabs for Facilities, Location, Rates, etc.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Security Check
get_header(); 

// 1. GET POST DATA
$post_id = get_the_ID();
$seasons = get_post_meta($post_id, '_season_data', true);
$location_terms = wp_get_post_terms($post_id, 'destination', ['fields'=>'names']);
$location_name = !empty($location_terms) ? $location_terms[0] : 'Kenya';

// Get New Meta Data
$facilities = get_post_meta($post_id, '_hotel_facilities', true) ?: [];
$nearby = get_post_meta($post_id, '_nearby_places', true) ?: [];
$airports = get_post_meta($post_id, '_closest_airports', true) ?: [];
$area_desc = get_post_meta($post_id, '_area_description', true);
$map_code = get_post_meta($post_id, '_location_code', true);
$address = get_post_meta($post_id, '_address', true);
$faqs = get_post_meta($post_id, '_accommodation_faqs', true) ?: [];
$gallery_ids = get_post_meta($post_id, '_accommodation_gallery_ids', true);

// 2. THEME SETTINGS
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';
$sec_color = $opts['secondary_color'] ?? '#2c3e50';
$phone = $opts['phone'] ?? '+254700000000';
$email = $opts['email'] ?? 'info@urbanjaysafaris.com';

// Clean phone for WhatsApp link
$clean_phone = preg_replace('/[^0-9]/', '', $phone);

// Hero Image
$hero_url = get_the_post_thumbnail_url($post_id, 'full');
if(!$hero_url) $hero_url = CTS_PLUGIN_URL . 'assets/images/safari-default.jpg'; // Plugin Fallback
?>

<style>
    /* HERO SECTION */
    .cts-hotel-hero {
        height: 60vh; min-height: 450px;
        background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.8)), url('<?php echo esc_url($hero_url); ?>') center/cover no-repeat;
        display: flex; align-items: flex-end; padding-bottom: 60px; color: #fff; margin-top: -20px;
        position: relative;
    }
    .cts-hero-content { width: 100%; max-width: 1240px; margin: 0 auto; padding: 0 20px; }
    
    .cts-hotel-meta { 
        font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; 
        background: <?php echo $brand_color; ?>; display: inline-block; padding: 5px 12px; border-radius: 4px; margin-bottom: 15px;
    }
    .cts-hotel-title { font-size: 56px; font-weight: 800; margin: 0; text-shadow: 0 4px 15px rgba(0,0,0,0.3); line-height: 1.1; color: #fff; }

    /* LAYOUT GRID */
    .cts-hotel-wrap { 
        max-width: 1240px; margin: 60px auto; padding: 0 20px; 
        display: grid; grid-template-columns: 2fr 1fr; gap: 60px; 
    }

    /* --- TABS NAVIGATION --- */
    .cts-tabs-nav {
        display: flex;
        border-bottom: 2px solid #eee;
        margin-bottom: 30px;
        gap: 30px;
        overflow-x: auto; /* Scroll on mobile */
    }
    .cts-tab-btn {
        background: none;
        border: none;
        padding: 15px 0;
        font-size: 15px;
        font-weight: 700;
        color: #777;
        cursor: pointer;
        position: relative;
        text-transform: uppercase;
        transition: 0.3s;
        white-space: nowrap;
    }
    .cts-tab-btn:hover { color: <?php echo $brand_color; ?>; }
    .cts-tab-btn.active { color: <?php echo $brand_color; ?>; }
    .cts-tab-btn.active::after {
        content: ''; position: absolute; bottom: -2px; left: 0; width: 100%;
        height: 3px; background: <?php echo $brand_color; ?>;
    }

    /* --- TAB CONTENT PANES --- */
    .cts-tab-pane { display: none; animation: fadeIn 0.5s; }
    .cts-tab-pane.active { display: block; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

    /* CONTENT STYLES */
    .cts-sec-title { font-size: 22px; color: <?php echo $sec_color; ?>; margin-bottom: 20px; font-weight: 700; }
    .cts-desc-text { font-size: 16px; line-height: 1.8; color: #555; margin-bottom: 30px; }

    /* FACILITIES GRID */
    .cts-fac-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
    .cts-fac-item { background: #f9f9f9; padding: 10px 15px; border-radius: 4px; font-size: 14px; color: #444; display: flex; align-items: center; gap: 8px; }
    .cts-check { color: #27ae60; font-weight: bold; }

    /* RATES TABLE */
    .cts-rate-table { width: 100%; border-collapse: collapse; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border-radius: 8px; overflow: hidden; margin-bottom: 40px; }
    .cts-rate-table th { background: <?php echo $sec_color; ?>; color: #fff; padding: 15px; text-align: left; font-size: 13px; text-transform: uppercase; }
    .cts-rate-table td { padding: 15px; border-bottom: 1px solid #eee; font-size: 14px; color: #444; }
    .cts-rate-table tr:nth-child(even) { background: #f9f9f9; }
    .cts-season-badge { font-weight: bold; font-size: 12px; text-transform: uppercase; color: <?php echo $brand_color; ?>; }

    /* LOCATION & AREA */
    .cts-info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .cts-info-table td { padding: 12px 0; border-bottom: 1px solid #eee; color: #555; }
    .cts-map-frame iframe { width: 100%; height: 350px; border-radius: 8px; border: none; }

    /* GALLERY GRID */
    .cts-gallery-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
    .cts-gallery-img { width: 100%; height: 200px; object-fit: cover; border-radius: 6px; transition: 0.3s; cursor: pointer; }
    .cts-gallery-img:hover { transform: scale(1.02); }

    /* FAQ ACCORDION */
    .cts-faq-item { border: 1px solid #eee; margin-bottom: 10px; border-radius: 4px; overflow: hidden; }
    .cts-faq-q { background: #fcfcfc; padding: 15px; font-weight: bold; cursor: pointer; display: flex; justify-content: space-between; }
    .cts-faq-a { padding: 0 15px; max-height: 0; overflow: hidden; transition: 0.3s ease; color: #555; line-height: 1.6; }
    .cts-faq-item.open .cts-faq-a { padding: 15px; max-height: 500px; border-top: 1px solid #eee; }

    /* STICKY SIDEBAR CARD */
    .cts-sticky-card { 
        background: #fff; padding: 35px; border-radius: 12px; 
        box-shadow: 0 10px 40px rgba(0,0,0,0.1); border: 1px solid #eee;
        position: sticky; top: 120px; text-align: center;
    }
    .cts-card-icon { font-size: 40px; color: <?php echo $brand_color; ?>; margin-bottom: 15px; }
    .cts-card-text { font-size: 16px; color: #555; margin-bottom: 25px; line-height: 1.6; }
    .cts-highlight { font-weight: 700; color: <?php echo $sec_color; ?>; }

    /* ACTION BUTTONS */
    .cts-action-btn { 
        display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; 
        padding: 15px; border-radius: 50px; text-decoration: none; font-weight: 700; 
        font-size: 14px; margin-bottom: 15px; transition: 0.3s; 
    }
    .btn-whatsapp { background: #25D366; color: #fff; border: 1px solid #25D366; }
    .btn-whatsapp:hover { background: #1ebc57; color: #fff; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3); }
    
    .btn-email { background: transparent; color: <?php echo $sec_color; ?>; border: 2px solid <?php echo $sec_color; ?>; }
    .btn-email:hover { background: <?php echo $sec_color; ?>; color: #fff; }

    @media(max-width: 900px) { 
        .cts-hotel-wrap { grid-template-columns: 1fr; } 
        .cts-hotel-title { font-size: 36px; }
        .cts-gallery-grid { grid-template-columns: repeat(2, 1fr); }
        .cts-sticky-card { position: relative; top: 0; margin-top: 40px; }
    }
</style>

<header class="cts-hotel-hero">
    <div class="cts-hero-content">
        <span class="cts-hotel-meta">
            <i class="dashicons dashicons-location"></i> <?php echo esc_html($location_name); ?>
        </span>
        <h1 class="cts-hotel-title"><?php the_title(); ?></h1>
    </div>
</header>

<div class="cts-hotel-wrap">
    
    <main>
        <div class="cts-tabs-nav">
            <button class="cts-tab-btn active" onclick="openTab(event, 'overview')">Overview</button>
            <?php if(!empty($facilities)): ?><button class="cts-tab-btn" onclick="openTab(event, 'facilities')">Facilities</button><?php endif; ?>
            <?php if(current_user_can('edit_posts') && is_array($seasons)): ?><button class="cts-tab-btn" onclick="openTab(event, 'rates')">Seasonal Rates</button><?php endif; ?>
            <?php if(!empty($map_code) || !empty($address)): ?><button class="cts-tab-btn" onclick="openTab(event, 'location')">Location</button><?php endif; ?>
            <?php if(!empty($nearby) || !empty($airports) || !empty($area_desc)): ?><button class="cts-tab-btn" onclick="openTab(event, 'area')">Area Info</button><?php endif; ?>
            <?php if(!empty($gallery_ids)): ?><button class="cts-tab-btn" onclick="openTab(event, 'gallery')">Gallery</button><?php endif; ?>
            <?php if(!empty($faqs)): ?><button class="cts-tab-btn" onclick="openTab(event, 'faq')">FAQ</button><?php endif; ?>
        </div>

        <div id="overview" class="cts-tab-pane active">
            <div class="cts-desc-text">
                <?php the_content(); ?>
            </div>
        </div>

        <?php if(!empty($facilities)): ?>
        <div id="facilities" class="cts-tab-pane">
            <div class="cts-sec-title">Amenities & Features</div>
            <div class="cts-fac-grid">
                <?php 
                foreach($facilities as $key) {
                    if(isset(CTS_FACILITIES_LIST[$key])) {
                        echo '<div class="cts-fac-item"><span class="cts-check">✓</span> '.esc_html(CTS_FACILITIES_LIST[$key]).'</div>';
                    }
                }
                ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ( current_user_can('edit_posts') && is_array($seasons) ): ?>
        <div id="rates" class="cts-tab-pane">
            <div class="cts-sec-title">Seasonal Rates (USD)</div>
            <p style="font-size:13px; color:#888; margin-bottom:15px;">* Rates are per person sharing (PPS). Admin View Only.</p>
            
            <table class="cts-rate-table">
                <thead>
                    <tr>
                        <th>Season</th>
                        <th>Dates</th>
                        <th>Single</th>
                        <th>Double (PPS)</th>
                        <th>Triple (PPS)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $labels = ['peak'=>'Peak Season', 'mid'=>'Mid Season', 'green'=>'Green Season'];
                    foreach($labels as $key => $label): 
                        $data = $seasons[$key] ?? [];
                        if(empty($data['pps']) || $data['pps'] == 0) continue; 
                    ?>
                    <tr>
                        <td><span class="cts-season-badge"><?php echo $label; ?></span></td>
                        <td style="font-size:13px; line-height:1.4;">
                            <?php 
                            if (!empty($data['d1_start'])) echo date('d M', strtotime($data['d1_start'])) . ' - ' . date('d M', strtotime($data['d1_end']));
                            if (!empty($data['d2_start'])) echo '<br>' . date('d M', strtotime($data['d2_start'])) . ' - ' . date('d M', strtotime($data['d2_end']));
                            if (!empty($data['d3_start'])) echo '<br>' . date('d M', strtotime($data['d3_start'])) . ' - ' . date('d M', strtotime($data['d3_end']));
                            ?>
                        </td>
                        <td><strong>$<?php echo number_format((float)($data['sgl'] ?? 0)); ?></strong></td>
                        <td style="color:<?php echo $brand_color; ?>; font-weight:bold;">$<?php echo number_format((float)($data['pps'] ?? 0)); ?></td>
                        <td>$<?php echo number_format((float)($data['trp'] ?? 0)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if(!empty($map_code) || !empty($address)): ?>
        <div id="location" class="cts-tab-pane">
            <div class="cts-sec-title">Map & Address</div>
            <?php if($address): ?><p><strong>Address:</strong> <?php echo nl2br(esc_html($address)); ?></p><?php endif; ?>
            <?php if($map_code): ?>
                <div class="cts-map-frame">
                    <?php echo wp_kses($map_code, ['iframe'=>['src'=>[],'width'=>[],'height'=>[],'style'=>[],'allowfullscreen'=>[],'loading'=>[]]]); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if(!empty($nearby) || !empty($airports) || !empty($area_desc)): ?>
        <div id="area" class="cts-tab-pane">
            <div class="cts-sec-title">About the Area</div>
            <?php if($area_desc) echo '<p>'.esc_html($area_desc).'</p>'; ?>
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:30px; margin-top:20px;">
                <?php if(!empty($nearby)): ?>
                <div>
                    <h4>What's Nearby</h4>
                    <table class="cts-info-table">
                        <?php foreach($nearby as $p) { echo '<tr><td>'.esc_html($p['place']).'</td><td align="right">'.esc_html($p['distance']).' km</td></tr>'; } ?>
                    </table>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($airports)): ?>
                <div>
                    <h4>Closest Airports</h4>
                    <table class="cts-info-table">
                        <?php foreach($airports as $p) { echo '<tr><td>✈️ '.esc_html($p['airport']).'</td><td align="right">'.esc_html($p['distance']).' km</td></tr>'; } ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if(!empty($gallery_ids)): 
            $img_ids = explode(',', $gallery_ids);
        ?>
        <div id="gallery" class="cts-tab-pane">
            <div class="cts-gallery-grid">
                <?php foreach($img_ids as $iid): 
                    $full = wp_get_attachment_image_url($iid, 'large');
                    $thumb = wp_get_attachment_image_url($iid, 'medium');
                    if($full):
                ?>
                <a href="<?php echo esc_url($full); ?>" data-lightbox="hotel-gal">
                    <img src="<?php echo esc_url($thumb); ?>" class="cts-gallery-img">
                </a>
                <?php endif; endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if(!empty($faqs)): ?>
        <div id="faq" class="cts-tab-pane">
            <div class="cts-sec-title">Common Questions</div>
            <?php foreach($faqs as $f): if(empty($f['question'])) continue; ?>
            <div class="cts-faq-item">
                <div class="cts-faq-q" onclick="this.parentNode.classList.toggle('open')">
                    <?php echo esc_html($f['question']); ?>
                    <span>+</span>
                </div>
                <div class="cts-faq-a"><?php echo wp_kses_post(wpautop($f['answer'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </main>

    <aside>
        <div class="cts-sticky-card">
            <div class="cts-card-icon"><span class="dashicons dashicons-palmtree"></span></div>
            
            <h3 style="margin-top:0; font-size:22px; color:<?php echo $sec_color; ?>;">Ready to Travel?</h3>
            
            <p class="cts-card-text">
                Book a safari with us and enjoy your stay at <span class="cts-highlight"><?php the_title(); ?></span> 
                in <span class="cts-highlight"><?php echo esc_html($location_name); ?></span>.
            </p>

            <?php 
            $wa_msg = "Hello Urban Jay Safaris! I am interested in booking a stay at " . get_the_title() . " in " . $location_name . ". Please assist me with availability.";
            $wa_link = "https://wa.me/" . $clean_phone . "?text=" . urlencode($wa_msg);
            
            $mail_subject = "Booking Inquiry: " . get_the_title();
            $mail_link = "mailto:" . $email . "?subject=" . urlencode($mail_subject) . "&body=" . urlencode($wa_msg);
            ?>
            <a href="<?php echo $wa_link; ?>" target="_blank" class="cts-action-btn btn-whatsapp">
                <span class="dashicons dashicons-whatsapp"></span> Book via WhatsApp
            </a>

            <a href="<?php echo $mail_link; ?>" class="cts-action-btn btn-email">
                <span class="dashicons dashicons-email"></span> Book via Email
            </a>

            <div style="font-size:12px; color:#999; margin-top:15px;">
                <span class="dashicons dashicons-lock"></span> Best Price Guaranteed
            </div>
        </div>
    </aside>

</div>

<script>
function openTab(evt, tabName) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("cts-tab-pane");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].style.display = "none";
        tabcontent[i].classList.remove('active');
    }
    tablinks = document.getElementsByClassName("cts-tab-btn");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].className = tablinks[i].className.replace(" active", "");
    }
    document.getElementById(tabName).style.display = "block";
    document.getElementById(tabName).classList.add('active');
    evt.currentTarget.className += " active";
}

// Lightbox Script (Simple Fallback if no plugin)
document.addEventListener('DOMContentLoaded', function() {
    // Check if lightbox exists, if not, create simple modal
    if(typeof lightbox === 'undefined') {
        // Simple vanilla JS lightbox logic could go here if needed, 
        // but typically you'd enqueue a library in functions.php
    }
});
</script>

<link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

<?php get_footer(); ?>