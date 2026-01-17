<?php
/**
 * Template Name: Single Safari Package (Responsive Fixes & Styled Lists)
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } 
get_header(); 

$post_id = get_the_ID();

// --- 1. DATA ---
$tour_days   = (int) get_post_meta($post_id, '_tour_days', true);
$base_price  = function_exists('cts_get_base_price') ? cts_get_base_price($post_id) : get_post_meta($post_id, '_base_price_adult', true);

$overview    = get_post_meta($post_id, '_tour_overview', true) ?: get_the_content();
$itinerary   = get_post_meta($post_id, '_tour_itinerary_data', true);
$inclusions  = get_post_meta($post_id, '_tour_inclusions', true);
$exclusions  = get_post_meta($post_id, '_tour_exclusions', true);
$gallery_ids = get_post_meta($post_id, '_tour_gallery_ids', true);
$min_pax     = get_post_meta($post_id, '_cts_min_pax', true) ?: 2;

// --- 2. ASSETS ---
$vehicles = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1, 'post_status'=>'publish']);
$opts = get_option('cts_settings', []);
$phone = $opts['phone'] ?? '';
$email = $opts['email'] ?? get_option('admin_email');
$wa_link = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $phone) . '?text=' . urlencode('Inquiry: ' . get_the_title());
$em_link = 'mailto:' . $email . '?subject=' . urlencode('Inquiry: ' . get_the_title());

// --- 3. DESTINATIONS & MAP POINTS ---
$map_points = [];
$dest_names = []; 

if($itinerary && is_array($itinerary)) {
    foreach($itinerary as $k => $day) {
        $did = $day['destination_id'] ?? 0;
        if($did) {
            $term = get_term($did);
            if($term && !is_wp_error($term)) {
                $dest_names[$did] = $term->name;
                $lat = get_term_meta($did, '_cts_dest_lat', true);
                $lng = get_term_meta($did, '_cts_dest_lng', true);
                $title = "Day $k: " . $term->name;
                if($lat && $lng) $map_points[] = ['lat' => $lat, 'lng' => $lng, 'title' => $title];
            }
        }
    }
}
if(empty($map_points)) $map_points[] = ['lat' => -1.2921, 'lng' => 36.8219, 'title' => 'Nairobi'];

$display_destinations = implode(', ', array_slice($dest_names, 0, 3));
if(count($dest_names) > 3) $display_destinations .= '...';
if(empty($display_destinations)) $display_destinations = 'Kenya Safari';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dashicons/4.6.3/css/dashicons.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/css/intlTelInput.css" />

<style>
    /* --- GLOBAL LAYOUT --- */
    .cts-wrapper { max-width: 1200px; margin: 0 auto; padding: 40px 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #444; }
    .cts-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 40px; align-items: start; margin-top: 40px; }
    
    /* --- HERO --- */
    .cts-hero { position: relative; height: 500px; border-radius: 12px; overflow: hidden; background: #222; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
    .cts-hero img { width: 100%; height: 100%; object-fit: cover; opacity: 0.9; transition: transform 0.5s; }
    .cts-hero:hover img { transform: scale(1.02); }
    
    .cts-hero-overlay {
        position: absolute; bottom: 0; left: 0; width: 100%; 
        background: linear-gradient(to top, rgba(0,0,0,0.9) 15%, rgba(0,0,0,0.5) 60%, transparent 100%);
        padding: 40px; box-sizing: border-box; color: #fff;
        display: flex; flex-direction: column; justify-content: flex-end;
    }
    
    .cts-hero h1 { margin: 0 0 15px 0; font-size: 42px; color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5); line-height: 1.1; }
    
    .cts-meta-pills { display: flex; gap: 12px; flex-wrap: wrap; }
    .cts-pill { 
        background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px; border-radius: 50px; font-size: 14px; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px;
    }
    .cts-pill i, .cts-pill span.dashicons { font-size: 18px; width: 18px; height: 18px; }

    /* --- TABS --- */
    .cts-tabs { display: flex; gap: 20px; border-bottom: 2px solid #eee; margin-bottom: 30px; padding-bottom: 0; overflow-x: auto; white-space: nowrap; }
    .cts-tab-btn { 
        padding: 12px 15px; cursor: pointer; font-weight: 600; color: #7f8c8d; background: transparent; border: none; 
        font-size: 15px; position: relative; transition: 0.3s;
    }
    .cts-tab-btn:hover { color: #846429; }
    .cts-tab-btn.active { color: #846429; }
    .cts-tab-btn.active::after {
        content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: #846429; border-radius: 3px 3px 0 0;
    }
    .cts-tab-pane { display: none; animation: fadeIn 0.4s ease-out; }
    .cts-tab-pane.active { display: block; }

    /* --- CONTENT --- */
    .cts-day-row { display: flex; gap: 20px; margin-bottom: 30px; }
    .cts-day-num { width: 80px; text-align: right; padding-top: 5px; font-weight: 800; color: #846429; font-size: 18px; flex-shrink: 0; }
    .cts-day-content { flex-grow: 1; background: #fff; border-radius: 8px; padding: 25px; border: 1px solid #eee; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
    .cts-day-img { width: 100%; height: 200px; object-fit: cover; border-radius: 6px; margin-bottom: 15px; }
    .cts-day-meta { margin-top: 15px; padding-top: 15px; border-top: 1px dashed #eee; display: flex; gap: 20px; font-size: 13px; color: #666; }

    /* --- INCLUSIONS/EXCLUSIONS (Robust Dots) --- */
    .cts-inc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
    
    /* Target both LI and P tags to ensure dots appear regardless of WP formatting */
    .cts-inc-box ul, .cts-exc-box ul { list-style: none !important; padding-left: 0 !important; margin: 0 !important; }
    .cts-inc-box li, .cts-exc-box li, .cts-inc-box p, .cts-exc-box p { 
        position: relative; padding-left: 20px; margin-bottom: 8px; line-height: 1.5; font-size: 15px; 
    }
    
    /* Green Dots */
    .cts-inc-box li::before, .cts-inc-box p::before { 
        content: '•'; color: #27ae60; font-size: 24px; position: absolute; left: 0; top: -6px; line-height: 1;
    }
    /* Red Dots */
    .cts-exc-box li::before, .cts-exc-box p::before { 
        content: '•'; color: #c0392b; font-size: 24px; position: absolute; left: 0; top: -6px; line-height: 1;
    }

    /* --- SIDEBAR & BUTTONS --- */
    .cts-sidebar { position: sticky; top: 20px; }
    .cts-card { background: #fff; padding: 25px; border-radius: 12px; border: 1px solid #eee; box-shadow: 0 5px 25px rgba(0,0,0,0.05); }
    
    .cts-input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 15px; font-size: 14px; box-sizing: border-box; }
    .cts-label { font-size: 12px; font-weight: 700; text-transform: uppercase; color: #555; display: block; margin-bottom: 5px; }
    
    /* BUTTON STYLING (FIXED) */
    .cts-btn { 
        display: flex; align-items: center; justify-content: center; gap: 8px;
        width: 100%; padding: 14px; text-align: center; border-radius: 6px; 
        font-weight: 800; text-decoration: none; border: none; cursor: pointer; 
        margin-bottom: 10px; font-size: 14px; text-transform: uppercase; box-sizing: border-box;
    }
    .cts-btn span.dashicons { font-size: 18px; width: 18px; height: 18px; margin-top: 2px; }
    
    .btn-calc { background: #2c3e50; color: #fff; } .btn-calc:hover { background: #1a252f; }
    .btn-book { background: #846429; color: #fff; } .btn-book:hover { background: #6b5120; }
    .btn-wa { background: #25D366; color: #fff; } .btn-wa:hover { background: #1da851; }
    .btn-em { background: #3498db; color: #fff; } .btn-em:hover { background: #2980b9; }

    .cts-results { display:none; margin-top:20px; border-top:1px solid #eee; padding-top:20px; animation: slideDown 0.3s; }
    .cts-total-display { font-size: 32px; font-weight: 800; color: #27ae60; display: block; margin: 5px 0; }
    
    /* --- MOBILE STICKY BUTTON --- */
    .cts-mobile-book-bar { 
        display: none; position: fixed; bottom: 0; left: 0; width: 100%; z-index: 9998; 
        background: #fff; padding: 15px; box-shadow: 0 -5px 20px rgba(0,0,0,0.1); 
        border-top: 1px solid #eee; box-sizing: border-box;
    }

    /* --- MOBILE CLOSE BUTTON --- */
    .cts-mobile-close { 
        display: none; position: absolute; right: 15px; top: 15px; width:30px; height:30px; line-height:30px;
        text-align:center; background:#eee; border-radius:50%; font-size: 20px; color: #333; cursor: pointer; z-index: 100;
    }

    /* --- RESPONSIVE CSS --- */
    @media(max-width: 900px) { 
        .cts-grid { grid-template-columns: 1fr; } 
        .cts-hero { height: 350px; }
        .cts-hero h1 { font-size: 28px; }
        
        .cts-sidebar { display: none; } /* Hide Sidebar initially */
        .cts-mobile-book-bar { display: block; } /* Show Sticky Bar */
        
        /* 1 Column Inclusions */
        .cts-inc-grid { grid-template-columns: 1fr; gap: 15px; } 
        
        /* Sidebar Modal Logic */
        .cts-sidebar.mobile-active {
            display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            z-index: 9999; background: rgba(0,0,0,0.7); padding: 0; overflow-y: auto;
        }
        .cts-sidebar.mobile-active .cts-card {
            margin: 5% auto; width: 92%; max-width: 450px; position: relative; 
            animation: slideUp 0.3s; padding-bottom: 20px;
        }
        .cts-mobile-close { display: block; }
    }

    @keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
    @keyframes slideDown { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }
    @keyframes slideUp { from { transform:translateY(100%); } to { transform:translateY(0); } }
</style>

<div class="cts-wrapper">
    <div class="cts-hero">
        <?php if(has_post_thumbnail()) { the_post_thumbnail('full'); } ?>
        <div class="cts-hero-overlay">
            <h1><?php the_title(); ?></h1>
            <div class="cts-meta-pills">
                <div class="cts-pill">
                    <span class="dashicons dashicons-clock"></span> <?php echo $tour_days; ?> Days
                </div>
                <div class="cts-pill">
                    <span class="dashicons dashicons-location"></span> <?php echo esc_html($display_destinations); ?>
                </div>
                <div class="cts-pill">
                    <span class="dashicons dashicons-money"></span> From $<?php echo number_format((float)$base_price); ?>
                </div>
            </div>
        </div>
    </div>

    <div class="cts-grid">
        <div class="cts-main">
            <div class="cts-tabs">
                <button class="cts-tab-btn active" data-target="overview">Overview</button>
                <button class="cts-tab-btn" data-target="itinerary">Itinerary</button>
                <button class="cts-tab-btn" data-target="gallery">Gallery</button>
                <button class="cts-tab-btn" data-target="inclusions">Inclusions</button>
            </div>

            <div id="overview" class="cts-tab-pane active">
                <h3 style="color:#2c3e50; margin-top:0;">Tour Highlights</h3>
                <div style="line-height:1.8; color:#555; font-size:16px;"><?php echo wpautop($overview); ?></div>
                <div style="height: 400px; width: 100%; background: #eee; margin-top:30px; border-radius:8px; overflow:hidden;" id="safari-map"></div>
            </div>

            <div id="itinerary" class="cts-tab-pane">
                <h3 style="color:#2c3e50; margin-top:0;">Daily Schedule</h3>
                <?php if($itinerary && is_array($itinerary)): foreach($itinerary as $i => $day): 
                    $img = !empty($day['day_image_id']) ? wp_get_attachment_image_url($day['day_image_id'], 'medium_large') : '';
                    $hid = isset($day['hotel_mid_range']) ? (is_array($day['hotel_mid_range']) ? $day['hotel_mid_range'][0] : $day['hotel_mid_range']) : 0;
                    $hotel = $hid ? get_the_title($hid) : 'Pending Allocation';
                ?>
                <div class="cts-day-row">
                    <div class="cts-day-num">Day <?php echo $i; ?></div>
                    <div class="cts-day-content">
                        <?php if($img): ?><img src="<?php echo esc_url($img); ?>" class="cts-day-img"><?php endif; ?>
                        <h4 style="margin-top:0; font-size:20px;"><?php echo esc_html($day['title']); ?></h4>
                        <div style="font-size:15px; line-height:1.6; color:#555;"><?php echo wpautop($day['desc'] ?? ''); ?></div>
                        <div class="cts-day-meta">
                            <span><span class="dashicons dashicons-building"></span> <strong>Accommodation:</strong> <?php echo esc_html($hotel); ?></span>
                            <span><span class="dashicons dashicons-food"></span> <strong>Meal Plan:</strong> <?php echo esc_html($day['meal'] ?? 'FB'); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>

            <div id="gallery" class="cts-tab-pane">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    <?php if($gallery_ids): foreach(explode(',', $gallery_ids) as $gid): 
                        $thumb = wp_get_attachment_image_url($gid, 'medium_large');
                        $full = wp_get_attachment_image_url($gid, 'full');
                        if($thumb): ?>
                        <a href="<?php echo esc_url($full); ?>" data-fancybox="tour-gallery" style="display:block; height:200px; overflow:hidden; border-radius:8px;">
                            <img src="<?php echo esc_url($thumb); ?>" style="width:100%; height:100%; object-fit:cover; transition:transform 0.3s;">
                        </a>
                    <?php endif; endforeach; else: echo '<p>No images available.</p>'; endif; ?>
                </div>
            </div>

            <div id="inclusions" class="cts-tab-pane">
                <div class="cts-inc-grid">
                    <div class="cts-inc-box" style="background:#f0fdf4; padding:20px; border-radius:8px; border:1px solid #bbf7d0;">
                        <h4 style="color:#166534; margin-top:0;">Included</h4>
                        <?php echo wpautop($inclusions); ?>
                    </div>
                    <div class="cts-exc-box" style="background:#fef2f2; padding:20px; border-radius:8px; border:1px solid #fecaca;">
                        <h4 style="color:#991b1b; margin-top:0;">Excluded</h4>
                        <?php echo wpautop($exclusions); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="cts-sidebar" id="cts-main-sidebar">
            <div class="cts-card">
                <span class="cts-mobile-close" onclick="toggleMobileSidebar()">&times;</span>

                <h3 style="margin-top:0; text-align:center; color:#2c3e50;">Get a Quote</h3>
                <hr style="margin:15px 0; border:0; border-top:1px solid #eee;">

                <form id="cts-calc-form">
                    <input type="hidden" name="tour_id" value="<?php echo esc_attr($post_id); ?>">
                    <input type="hidden" name="action" value="cts_calculate_frontend_price">

                    <label class="cts-label">Travel Date</label>
                    <input type="date" name="start_date" id="cts_date" class="cts-input" min="<?php echo date('Y-m-d'); ?>" required>
                    <div id="end_date_msg" style="font-size:11px; color:#27ae60; margin-top:-10px; margin-bottom:10px; display:none; font-weight:bold;"></div>

                    <label class="cts-label">Accommodation Level</label>
                    <select name="tier_key" id="cts_tier_select" class="cts-input">
                        <option value="">-- Select Tier --</option>
                        <?php 
                        $tiers = get_terms(['taxonomy'=>'accommodation_tier', 'hide_empty'=>false]);
                        if($tiers && !is_wp_error($tiers)) {
                            foreach($tiers as $t) {
                                $k = 'hotel_' . str_replace(['-', ' '], '_', strtolower($t->slug));
                                $sel = (strpos($k, 'mid') !== false) ? 'selected' : '';
                                echo "<option value='$k' $sel>{$t->name}</option>";
                            }
                        }
                        ?>
                    </select>

                    <div id="cts_hotel_loader" style="display:none; text-align:center; color:#846429; font-size:11px; margin-bottom:10px;">Loading Hotels...</div>
                    <div id="cts_hotel_options_container" style="margin-bottom:15px;"></div>

                    <div style="display:flex; gap:10px;">
                        <div style="flex:1;">
                            <label class="cts-label">Adults</label>
                            <select name="adults" id="cts_adults" class="cts-input">
                                <?php for($i=$min_pax; $i<=12; $i++) echo "<option value='$i'>$i</option>"; ?>
                            </select>
                        </div>
                        <div style="flex:1;">
                            <label class="cts-label">Children</label>
                            <select name="children" id="cts_children" class="cts-input">
                                <option value="0">0</option>
                                <?php for($i=1; $i<=6; $i++) echo "<option value='$i'>$i</option>"; ?>
                            </select>
                        </div>
                    </div>

                    <div id="cts-ages-wrap" style="display:none; background:#f5f5f5; padding:10px; margin-bottom:15px; border-radius:4px;">
                        <label class="cts-label" style="color:#d35400;">Child Ages:</label>
                        <div id="cts-ages-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:5px;"></div>
                    </div>

                    <label class="cts-label">Vehicle</label>
                    <select name="vehicle_id" class="cts-input">
                        <?php foreach($vehicles as $v): ?>
                            <option value="<?php echo $v->ID; ?>"><?php echo esc_html($v->post_title); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="cts-btn btn-calc">Calculate Price</button>
                </form>

                <div class="cts-results" id="cts-result-box">
                    <div style="text-align:center; margin-bottom:15px;">
                        <span style="font-size:12px; color:#777; text-transform:uppercase;">Estimated Total</span><br>
                        <span class="cts-total-display" id="disp_total">$0</span>
                        <div style="font-size:13px; color:#555;">PPS: <span id="disp_adult">$0</span></div>
                        <div style="font-size:12px; color:#999;" id="child_info_line"></div>
                    </div>
                    
                    <div id="cts-calc-note" style="margin-bottom:15px;"></div>

                    <div class="cts-matrix" id="cts-matrix"></div>

                    <input type="hidden" id="save_total">
                    <button type="button" class="cts-btn btn-book" id="btn-book-now">
                        <span class="dashicons dashicons-pdf"></span> Save Quote & View Itinerary
                    </button>
                </div>

                <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                
                <a href="<?php echo esc_url($wa_link); ?>" target="_blank" class="cts-btn btn-wa">
                    <span class="dashicons dashicons-whatsapp"></span> WhatsApp Inquiry
                </a>
                <a href="<?php echo esc_url($em_link); ?>" class="cts-btn btn-em">
                    <span class="dashicons dashicons-email"></span> Email Inquiry
                </a>
            </div>
        </div>
    </div>
</div>

<div class="cts-mobile-book-bar">
    <button onclick="toggleMobileSidebar()" class="cts-btn btn-book" style="margin-bottom:0; box-shadow:0 4px 12px rgba(0,0,0,0.2);">
        Book / Calculate Price (From $<?php echo number_format((float)$base_price); ?>)
    </button>
</div>

<div id="cts-auth-modal" class="cts-modal" style="display:none;">
    <div class="cts-modal-content">
        <span class="cts-close" onclick="document.getElementById('cts-auth-modal').style.display='none'">&times;</span>
        <div id="cts-auth-step-1">
            <h3 style="margin-top:0; color:#2c3e50; text-align:center;">Save Your Itinerary</h3>
            <p style="text-align:center; color:#666; font-size:14px; margin-bottom:20px;">
                To book or download the PDF, please login or create a free account.
            </p>
            <div style="display:flex; border-bottom:1px solid #eee; margin-bottom:20px;">
                <div onclick="switchAuth('login')" id="tab-login" style="flex:1; text-align:center; padding:10px; cursor:pointer; font-weight:bold; border-bottom:2px solid #846429; color:#846429;">Login</div>
                <div onclick="switchAuth('signup')" id="tab-signup" style="flex:1; text-align:center; padding:10px; cursor:pointer; color:#999;">Sign Up</div>
            </div>
            <form id="cts-login-form">
                <input type="text" name="log" class="cts-input" placeholder="Email Address" required>
                <input type="password" name="pwd" class="cts-input" placeholder="Password" required>
                <button type="submit" class="cts-btn btn-calc">Secure Login</button>
            </form>
            <form id="cts-signup-form" style="display:none;">
                <input type="text" name="name" class="cts-input" placeholder="Full Name" required>
                <input type="email" name="email" class="cts-input" placeholder="Email Address" required>
                <input type="tel" name="phone" id="cts-phone-input" class="cts-input" required>
                <input type="hidden" name="phone" id="cts-full-phone">
                <input type="password" name="password" class="cts-input" placeholder="Create Password" required>
                <input type="hidden" name="user_type" value="traveler">
                <button type="submit" class="cts-btn btn-book">Create Account</button>
            </form>
            <div id="cts-auth-msg" style="margin-top:10px; text-align:center; font-size:13px;"></div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/intlTelInput.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

<script>
// VARS
var ajaxUrl = "<?php echo admin_url('admin-ajax.php'); ?>";
var nonce = "<?php echo wp_create_nonce('cts_ajax_nonce'); ?>";
var postId = <?php echo $post_id; ?>;
var tourDays = <?php echo $tour_days ?: 1; ?>;
var mapPoints = <?php echo json_encode($map_points); ?>;
var isLoggedIn = <?php echo is_user_logged_in() ? 'true' : 'false'; ?>;
var mapInstance = null;

// MOBILE SIDEBAR TOGGLE
function toggleMobileSidebar() {
    var sidebar = document.getElementById('cts-main-sidebar');
    sidebar.classList.toggle('mobile-active');
}

function initMap() {
    if(document.getElementById('safari-map') && mapPoints.length > 0) {
        mapInstance = L.map('safari-map');
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', { maxZoom: 18 }).addTo(mapInstance);
        var latlngs = [];
        mapPoints.forEach(function(p) {
            L.marker([p.lat, p.lng]).addTo(mapInstance).bindTooltip(p.title);
            latlngs.push([p.lat, p.lng]);
        });
        if(latlngs.length > 1) {
            var poly = L.polyline(latlngs, {color:'#846429', weight:3}).addTo(mapInstance);
            mapInstance.fitBounds(poly.getBounds(), {padding:[50,50]});
        } else {
            mapInstance.setView(latlngs[0], 10);
        }
    }
}

// HELPER: CLEAN JSON
function cleanResponse(rawRes) {
    if (typeof rawRes === 'string') {
        try {
            var jsonStart = rawRes.indexOf('{"success"');
            if (jsonStart !== -1) {
                var cleanJson = rawRes.substring(jsonStart);
                var jsonEnd = cleanJson.lastIndexOf('}') + 1;
                return JSON.parse(cleanJson.substring(0, jsonEnd));
            }
        } catch(e) {}
    }
    return rawRes; 
}

// SAVE QUOTE FUNCTION (FIXED with jQuery)
function saveQuoteAndRedirect() {
    var btn = jQuery('#btn-book-now');
    var originalText = btn.html();
    btn.text('Processing...').prop('disabled', true);

    var formObj = {};
    var formData = jQuery('#cts-calc-form').serializeArray();
    jQuery.each(formData, function(i, field){ formObj[field.name] = field.value; });

    var rawTotal = jQuery('#save_total').val(); 
    var cleanTotal = parseFloat(String(rawTotal).replace(/,/g, ''));

    var dataPayload = {
        action: 'cts_save_quote_logged_in',
        nonce: nonce,
        tour_id: postId,
        travel_date: jQuery('#cts_date').val(),
        adults: jQuery('#cts_adults').val(),
        children: jQuery('#cts_children').val(),
        total_cost: cleanTotal, 
        vehicle_id: jQuery('select[name="vehicle_id"]').val(),
        tier_key: jQuery('select[name="tier_key"]').val(),
        child_ages: formObj['child_ages[]'] || []
    };

    jQuery.post(ajaxUrl, dataPayload, function(res) {
        res = cleanResponse(res);
        if(res.success) {
            btn.text('Success! Redirecting...');
            if(res.data.pdf_link) window.open(res.data.pdf_link, '_blank');
            setTimeout(function() { window.location.href = res.data.redirect_url; }, 1000);
        } else {
            alert(res.data.message || 'Error saving quote.');
            btn.html(originalText).prop('disabled', false);
        }
    }).fail(function() {
        alert('Server connection error. Please try again.');
        btn.html(originalText).prop('disabled', false);
    });
}

function switchAuth(tab) {
    if(tab === 'login') {
        jQuery('#cts-login-form').show(); jQuery('#cts-signup-form').hide();
        jQuery('#tab-login').css({'border-bottom':'2px solid #846429', 'color':'#846429'});
        jQuery('#tab-signup').css({'border-bottom':'none', 'color':'#999'});
    } else {
        jQuery('#cts-login-form').hide(); jQuery('#cts-signup-form').show();
        jQuery('#tab-signup').css({'border-bottom':'2px solid #27ae60', 'color':'#27ae60'});
        jQuery('#tab-login').css({'border-bottom':'none', 'color':'#999'});
    }
}

jQuery(document).ready(function($) {
    initMap();
    if(typeof Fancybox !== 'undefined') Fancybox.bind("[data-fancybox]", {});
    
    var phoneInput = document.querySelector("#cts-phone-input");
    var iti = window.intlTelInput(phoneInput, {
        initialCountry: "ke",
        preferredCountries: ["ke", "us", "gb", "ug"],
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/utils.js"
    });

    $('#cts_date').change(function() {
        var start = new Date($(this).val());
        if(!isNaN(start.getTime())) {
            start.setDate(start.getDate() + (tourDays - 1));
            $('#end_date_msg').text('Ends on: ' + start.toDateString()).slideDown();
        }
    });

    $(document).on('click', '.cts-tab-btn', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        $('.cts-tab-btn').removeClass('active');
        $('.cts-tab-pane').hide();
        $(this).addClass('active');
        $('#'+target).fadeIn(300);
        if(target === 'overview' && mapInstance) { setTimeout(function(){ mapInstance.invalidateSize(); }, 200); }
    });

    $('#cts_children').change(function() {
        var count = parseInt($(this).val());
        $('#cts-ages-grid').empty();
        if(count > 0) {
            $('#cts-ages-wrap').slideDown();
            for(var i=1; i<=count; i++) $('#cts-ages-grid').append('<input type="number" name="child_ages[]" class="cts-input" placeholder="Age" min="0" max="17" required style="margin:0;font-size:12px;">');
        } else {
            $('#cts-ages-wrap').slideUp();
        }
    });

    function loadHotels() {
        var tier = $('#cts_tier_select').val();
        if(!tier) return;
        $('#cts_hotel_loader').show();
        $('#cts_hotel_options_container').css('opacity', 0.5);

        $.post(ajaxUrl, {
            action: 'cts_get_front_hotels',
            post_id: postId,
            tier_key: tier,
            nonce: nonce
        }, function(res) {
            res = cleanResponse(res);
            $('#cts_hotel_loader').hide();
            $('#cts_hotel_options_container').css('opacity', 1).html(res.success ? res.data.html : '');
        });
    }
    $('#cts_tier_select').change(loadHotels);
    loadHotels();

    $('#cts-calc-form').submit(function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('.btn-calc');
        var oldText = btn.text();
        
        btn.text('Calculating...').prop('disabled', true);
        $('#cts-result-box').slideUp();

        var data = form.serialize() + '&nonce=' + nonce;
        
        $.post(ajaxUrl, data, function(res) {
            btn.text(oldText).prop('disabled', false);
            res = cleanResponse(res);
            
            if(res.success) {
                $('#disp_total').text('$' + res.data.total_cost);
                $('#disp_adult').text('$' + res.data.adult_cost);
                $('#save_total').val(res.data.total_raw || res.data.total_cost.replace(/,/g, ''));
                
                var noteHtml = "";
                if(res.data.calc_note) noteHtml += res.data.calc_note;

                if(res.data.console_log && res.data.console_log.length > 0) {
                    console.group("CTS Calculator Debug");
                    res.data.console_log.forEach(function(log) { console.log(log); });
                    console.groupEnd();
                }

                $('#cts-calc-note').html(noteHtml).show();

                if(res.data.child_cost != "0") $('#child_info_line').text("Child: $" + res.data.child_cost);
                else $('#child_info_line').text("");

                if(res.data.matrix_html) $('#cts-matrix').html(res.data.matrix_html).show();
                else $('#cts-matrix').hide();
                
                $('#cts-result-box').slideDown();
            } else {
                alert(res.data.message || 'Error calculating.');
            }
        }).fail(function() {
            btn.text(oldText).prop('disabled', false); alert('Connection error.');
        });
    });

    $('#btn-book-now').click(function(e) {
        e.preventDefault();
        if(isLoggedIn) {
            saveQuoteAndRedirect();
        } else {
            $('#cts-auth-modal').fadeIn();
        }
    });

    $('#cts-login-form').submit(function(e){
        e.preventDefault();
        var btn = $(this).find('button');
        btn.text('Verifying...');
        $.post(ajaxUrl, {
            action: 'cts_custom_login',
            security: nonce,
            log: $(this).find('input[name="log"]').val(),
            pwd: $(this).find('input[name="pwd"]').val()
        }, function(res){
            res = cleanResponse(res);
            if(res.success) {
                if(res.data.new_nonce) nonce = res.data.new_nonce; 
                isLoggedIn = true;
                $('#cts-auth-modal').hide();
                saveQuoteAndRedirect();
            } else {
                $('#cts-auth-msg').html('<span style="color:red">'+res.data.message+'</span>');
                btn.text('Secure Login');
            }
        });
    });

    $('#cts-signup-form').submit(function(e){
        e.preventDefault();
        if(!iti.isValidNumber()) { alert("Please enter a valid phone number."); return; }
        $('#cts-full-phone').val(iti.getNumber());

        var btn = $(this).find('button');
        var oldText = btn.text();
        btn.text('Creating Account...');
        
        var data = $(this).serialize() + '&action=cts_register_user&nonce=' + nonce;
        
        jQuery.post(ajaxUrl, data, function(res){
            res = cleanResponse(res);
            if(res.success) {
                if(res.data.new_nonce) nonce = res.data.new_nonce;
                isLoggedIn = true;
                jQuery('#cts-auth-modal').hide();
                saveQuoteAndRedirect(); 
            } else {
                jQuery('#cts-auth-msg').html('<span style="color:red; font-weight:bold;">' + res.data.message + '</span>');
                btn.text(oldText).prop('disabled', false);
            }
        }).fail(function(xhr) {
             var errMsg = "Connection Error";
             if(xhr.responseText && xhr.responseText.indexOf('"success":true') !== -1) {
                 isLoggedIn = true; jQuery('#cts-auth-modal').hide(); saveQuoteAndRedirect(); return;
             }
             try { var json = JSON.parse(xhr.responseText); errMsg = json.data.message; } catch(e) {}
             jQuery('#cts-auth-msg').html('<span style="color:red">' + errMsg + '</span>');
             btn.text(oldText).prop('disabled', false);
        });
    });
});
</script>

<?php get_footer(); ?>
