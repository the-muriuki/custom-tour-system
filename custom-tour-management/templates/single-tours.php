<?php
/**
 * Template Name: Single Safari Package (Final - Fixed)
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Security Check
get_header(); 

$post_id = get_the_ID();

// --- 1. DATA RETRIEVAL ---
$tour_days  = (int) get_post_meta($post_id, '_tour_days', true);
$itinerary  = get_post_meta($post_id, '_tour_itinerary_data', true);
$inclusions = get_post_meta($post_id, '_tour_inclusions', true);
$exclusions = get_post_meta($post_id, '_tour_exclusions', true);
$overview   = get_post_meta($post_id, '_tour_overview', true);
$gallery_ids = get_post_meta($post_id, '_tour_gallery_ids', true);

// --- 2. HELPER: GET STARTING PRICE ---
if (!function_exists('cts_get_base_price')) {
    function cts_get_base_price($pid) {
        if (!class_exists('CTS_Safari_Calculator')) return 0;
        $v_ids = get_posts(['post_type'=>'vehicle', 'numberposts'=>1, 'fields'=>'ids']);
        $v_id = $v_ids[0] ?? 0;
        $itinerary = get_post_meta($pid, '_tour_itinerary_data', true);
        $plan = [];
        if($itinerary) {
            foreach($itinerary as $k => $d) {
                $raw = $d['hotel_mid_range'] ?? 0;
                $hid = is_array($raw) ? ($raw[0] ?? 0) : $raw;
                $plan[] = ['date' => date('Y-m-d'), 'destination_id' => $d['destination_id']??0, 'raw'=>['hotel_mid_range'=>$hid]];
            }
        }
        $res = CTS_Safari_Calculator::generate_quote([
            'nationality' => 'non_resident', 'adults' => 2, 'children' => 0, 
            'vehicle_id' => $v_id, 'itinerary_daily_plan' => $plan, 'tier_key' => 'hotel_mid_range', 'tour_id'=>$pid
        ]);
        return $res['adult_pps'] ?? 0;
    }
}
$from_price = cts_get_base_price($post_id);

// --- 3. THEME STYLES & DYNAMIC CONTACT (UPDATED) ---
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';
$sec_color   = $opts['secondary_color'] ?? '#2c3e50';

// Dynamic Contact Info
$contact_phone = $opts['phone'] ?? '+254700000000'; // Default if empty
$contact_email = $opts['email'] ?? 'info@urbanjaysafaris.com';

// Clean Phone for Links (Remove spaces, +, -, brackets)
$clean_phone = preg_replace('/[^0-9]/', '', $contact_phone);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/css/intlTelInput.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />

<style>
    /* LAYOUT CSS */
    .cts-wrapper { max-width: 1200px; margin: 0 auto; padding: 40px 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #444; }
    
    /* HERO */
    .cts-hero { position: relative; height: 500px; border-radius: 12px; overflow: hidden; margin-bottom: 40px; background: #222; }
    .cts-hero-img { width: 100%; height: 100%; object-fit: cover; }
    .cts-hero-overlay { position: absolute; bottom: 0; left: 0; width: 100%; height: 60%; background: linear-gradient(to top, rgba(0,0,0,0.9), transparent); display: flex; flex-direction: column; justify-content: flex-end; padding: 40px; }
    .cts-hero h1 { margin: 0 0 15px 0; font-size: 48px; color: #fff; }
    .cts-meta { display: flex; gap: 30px; font-size: 16px; color: rgba(255,255,255,0.9); }

    /* GRID */
    .cts-grid { display: flex; gap: 40px; }
    .cts-main { flex: 2; }
    .cts-sidebar { flex: 1; min-width: 320px; }
    .cts-sticky { position: sticky; top: 30px; }

    /* TABS */
    .cts-tabs { display: flex; border-bottom: 2px solid #eee; margin-bottom: 30px; }
    .cts-tab { padding: 15px 25px; cursor: pointer; font-weight: 600; color: #666; }
    .cts-tab.active { color: <?php echo $brand_color; ?>; border-bottom: 3px solid <?php echo $brand_color; ?>; }
    .cts-tab-pane { display: none; }
    .cts-tab-pane.active { display: block; }
    
    /* ITINERARY STYLES */
    .cts-day-container { padding-left: 40px; border-left: 2px dashed #ccc; position: relative; margin-bottom: 40px; }
    .cts-day-container:last-child { border-left: 2px solid transparent; }
    .cts-timeline-dot { position: absolute; left: -9px; top: 25px; width: 16px; height: 16px; background: #fff; border: 4px solid <?php echo $brand_color; ?>; border-radius: 50%; }
    .cts-day-card { border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border:1px solid #eee; background: #fff; border-left: 3px solid <?php echo $brand_color; ?>; }
    .cts-day-header-img { height: 200px; position: relative; }
    .cts-day-bg-img { width: 100%; height: 100%; object-fit: cover; }
    .cts-day-overlay { position: absolute; bottom: 0; width: 100%; padding: 20px; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); color: #fff; }
    .cts-accomm-tag { display: inline-flex; align-items: center; gap: 8px; background: #f9f9f9; padding: 5px 10px; border-radius: 4px; border: 1px solid #eee; font-size: 13px; font-weight: 600; color: #555; }

    /* SIDEBAR CARD */
    .cts-card { background: #fff; padding: 25px; border-radius: 12px; border: 1px solid #eee; box-shadow: 0 5px 25px rgba(0,0,0,0.05); }
    .cts-price-tag { font-size: 32px; color: #27ae60; font-weight: 800; margin-bottom: 5px; }
    .cts-label { display: block; font-size: 12px; font-weight: 700; color: <?php echo $sec_color; ?>; margin-bottom: 5px; text-transform: uppercase; }
    .cts-input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 15px; }
    .cts-btn { display: block; width: 100%; padding: 12px; text-align: center; border-radius: 4px; font-weight: bold; text-decoration: none; border: none; cursor: pointer; margin-bottom: 10px; }
    .cts-btn-calc { background: <?php echo $sec_color; ?>; color: #fff; }
    
    /* MODAL */
    .cts-modal { display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); backdrop-filter:blur(2px); }
    .cts-modal-content { background:#fff; margin:10% auto; padding:30px; border-radius:8px; width:90%; max-width:400px; position:relative; box-shadow:0 10px 30px rgba(0,0,0,0.3); }
    .cts-close { position:absolute; right:15px; top:10px; font-size:24px; cursor:pointer; color:#999; }

    /* VALIDATION STYLES */
    .iti { width: 100%; margin-bottom: 15px; }
    .cts-error-msg { color: #d63638; font-size: 12px; margin-top: -10px; margin-bottom: 10px; display: none; }
    .cts-input.error { border-color: #d63638; background: #fff8f8; }
    
    @media(max-width: 900px) { .cts-grid { flex-direction: column; } .cts-sidebar { width: 100%; } }
</style>

<div class="cts-wrapper">

    <div class="cts-hero">
        <?php if(has_post_thumbnail()) { the_post_thumbnail('full', ['class'=>'cts-hero-img']); } ?>
        <div class="cts-hero-overlay">
            <h1><?php the_title(); ?></h1>
            <div class="cts-meta">
                <span><span class="dashicons dashicons-clock"></span> <?php echo $tour_days; ?> Days</span>
                <span><span class="dashicons dashicons-location"></span> Kenya</span>
                <span><span class="dashicons dashicons-money"></span> From $<?php echo number_format($from_price); ?> USD</span>
            </div>
        </div>
    </div>

    <div class="cts-grid">
        
        <div class="cts-main">
            <div class="cts-tabs">
                <div class="cts-tab active" onclick="ctsTab(event, 'overview')">Overview</div>
                <div class="cts-tab" onclick="ctsTab(event, 'itinerary')">Itinerary</div>
                <div class="cts-tab" onclick="ctsTab(event, 'gallery')">Gallery</div>
                <div class="cts-tab" onclick="ctsTab(event, 'inclusions')">Inclusions</div>
            </div>

            <div id="overview" class="cts-tab-pane active">
                <h3 class="cts-subtitle">Tour Overview</h3>
                <div class="cts-text"><?php echo wpautop($overview ?: get_the_content()); ?></div>
                <div style="margin-top: 40px; border:1px solid #eee; border-radius:12px; overflow:hidden;">
                    <div style="padding:15px; background:#f9f9f9; border-bottom:1px solid #eee; font-weight:bold;">Safari Route Map</div>
                    <div id="safari-map" style="height: 400px; width: 100%; background: #eee; z-index: 1;"></div>
                </div>
            </div>

            <div id="itinerary" class="cts-tab-pane">
                <h3 class="cts-subtitle">Detailed Itinerary</h3>
                <?php if($itinerary): foreach($itinerary as $i => $d): 
                    $loc = $d['destination_id'] ? get_term($d['destination_id'])->name : 'Transit';
                    $img_id = $d['day_image_id'] ?? '';
                    $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'large') : (has_post_thumbnail() ? get_the_post_thumbnail_url($post_id,'large') : '');
                    $day_title = ($tour_days == 1) ? esc_html($d['title']) : "Day $i: " . esc_html($d['title']);
                    $default_hotels = $d['hotel_mid_range'] ?? [];
                    if(!is_array($default_hotels)) $default_hotels = [$default_hotels];
                ?>
                <div class="cts-day-container">
                    <div class="cts-timeline-dot"></div>
                    <div class="cts-day-card">
                        <div class="cts-day-header-img">
                            <?php if($img_url): ?><img src="<?php echo $img_url; ?>" class="cts-day-bg-img"><?php else: ?><div style="background:#ddd;height:100%"></div><?php endif; ?>
                            <div class="cts-day-overlay">
                                <h4 style="margin:0; font-size:20px;"><?php echo $day_title; ?></h4>
                                <?php if($loc): ?><div style="font-size:14px; opacity:0.9;">📍 <?php echo $loc; ?></div><?php endif; ?>
                            </div>
                        </div>
                        <div style="padding:20px; line-height:1.6;">
                            <?php echo wpautop($d['desc']); ?>
                            <?php if(!empty($default_hotels) && $default_hotels[0] != 0): ?>
                                <div style="margin-top:15px; border-top:1px dashed #eee; padding-top:10px;">
                                    <strong style="font-size:11px; text-transform:uppercase; color:#999;">Featured Accommodation:</strong><br>
                                    <?php foreach($default_hotels as $dhid): 
                                        if(!$dhid) continue;
                                        $h_thumb = get_the_post_thumbnail_url($dhid, 'thumbnail');
                                    ?>
                                    <span class="cts-accomm-tag">
                                        <?php if($h_thumb): ?><img src="<?php echo $h_thumb; ?>" style="width:25px; height:25px; border-radius:50%;"><?php endif; ?>
                                        <?php echo get_the_title($dhid); ?>
                                    </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>

            <div id="gallery" class="cts-tab-pane">
                <h3>Safari Gallery</h3>
                <?php if($gallery_ids): ?>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                        <?php foreach(explode(',', $gallery_ids) as $gid): 
                            $thumb = wp_get_attachment_image_url($gid, 'medium'); $full = wp_get_attachment_image_url($gid, 'full');
                            if($thumb): ?>
                            <a href="<?php echo $full; ?>" data-fancybox="gallery"><img src="<?php echo $thumb; ?>" style="width:100%; border-radius:6px; aspect-ratio: 1/1; object-fit: cover;"></a>
                        <?php endif; endforeach; ?>
                    </div>
                <?php else: echo "<p>No images.</p>"; endif; ?>
            </div>

            <div id="inclusions" class="cts-tab-pane">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px;">
                    <div><h4 style="color:#27ae60">✓ Included</h4><?php echo wpautop($inclusions); ?></div>
                    <div><h4 style="color:#c0392b">✗ Excluded</h4><?php echo wpautop($exclusions); ?></div>
                </div>
            </div>
        </div>

        <div class="cts-sidebar">
            <div class="cts-sticky">
                <div class="cts-card">
                    <div style="text-align:center;">
                        <span style="font-size:12px; color:#888;">STARTING FROM</span>
                        <div class="cts-price-tag">$<?php echo number_format($from_price); ?></div>
                        <span style="font-size:13px; color:#666;">per person sharing</span>
                    </div>
                    <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                    
                    <form id="cts-calc-form">
                        <label class="cts-label">Travel Date</label>
                        <input type="date" name="start_date" id="cts_date" class="cts-input" min="<?php echo date('Y-m-d'); ?>" required>
                        <div id="cts_date_msg" style="font-size:12px; color:#27ae60; margin-bottom:10px; display:none;"></div>

                        <label class="cts-label">Accommodation Level</label>
                        <select name="tier_key" id="cts_tier" class="cts-input" required>
                            <option value="">-- Select Tier --</option>
                            <?php 
                            $tiers = get_terms(['taxonomy'=>'accommodation_tier', 'hide_empty'=>false]);
                            if($tiers) {
                                foreach($tiers as $t) {
                                    $key = 'hotel_' . str_replace(['-', ' '], '_', strtolower($t->slug)); 
                                    $sel = ($key == 'hotel_mid_range') ? 'selected' : '';
                                    echo "<option value='$key' $sel>{$t->name}</option>";
                                }
                            }
                            ?>
                        </select>

                        <div id="cts_hotel_options_loader" style="display:none; text-align:center; padding:10px; color:#666; font-size:12px;">
                            <span class="dashicons dashicons-update" style="animation:spin 2s infinite linear;"></span> Loading Options...
                        </div>
                        <div id="cts_hotel_options_container" style="margin-bottom:15px;"></div>

                        <div style="display:flex; gap:10px;">
                            <div style="flex:1"><label class="cts-label">Adults</label><select name="adults" id="cts_adults" class="cts-input"><?php for($i=1; $i<=10; $i++) echo "<option value='$i'>$i</option>"; ?></select></div>
                            <div style="flex:1"><label class="cts-label">Children</label><select name="children" id="cts_children" class="cts-input"><option value="0">0</option><?php for($i=1; $i<=6; $i++) echo "<option value='$i'>$i</option>"; ?></select></div>
                        </div>
                        
                        <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                        <button type="submit" id="cts_calc_btn" class="cts-btn cts-btn-calc">Calculate Price</button>
                    </form>

                    <div id="cts-price-results" style="display:none; margin-top:20px; border-top:1px solid #eee; padding-top:15px;">
                        <div style="text-align:center; margin-bottom:15px;">
                            <span style="font-size:12px; color:#777; text-transform:uppercase;">Estimated Total</span><br>
                            <span id="cts-total-display" style="font-size:28px; font-weight:bold; color:<?php echo $brand_color; ?>;">$0</span>
                            <div style="font-size:13px; color:#555;">PPS: <span id="cts-pps-display">$0</span></div>
                        </div>
                        
                        <div style="margin-bottom:15px;">
                            <strong style="font-size:12px; text-transform:uppercase; color:#333;">Comparison</strong>
                            <div id="cts-matrix-container"></div>
                        </div>

                        <button id="cts-open-lead-modal" class="button" style="display:block; width:100%; text-align:center; background:#d63638; color:#fff; padding:12px; border:none; cursor:pointer; border-radius:4px; font-weight:bold;">
                            <span class="dashicons dashicons-pdf"></span> Save Quote & View Itinerary
                        </button>
                    </div>

                    <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
                    <?php 
                        // DYNAMIC LINKS
                        $wa_msg = urlencode("Inquiry about Safari: " . get_the_title());
                        $email_msg = "mailto:" . esc_attr($contact_email) . "?subject=Inquiry: " . get_the_title();
                    ?>
                    <a href="https://wa.me/<?php echo esc_attr($clean_phone); ?>?text=<?php echo $wa_msg; ?>" target="_blank" class="cts-btn" style="background:#25D366; color:#fff;">WhatsApp Inquiry</a>
                    <a href="<?php echo $email_msg; ?>" class="cts-btn" style="background:#3498db; color:#fff;">Email Inquiry</a>
                </div>
            </div>
        </div>

    </div>
</div>

<div id="cts-lead-modal" class="cts-modal">
    <div class="cts-modal-content">
        <span class="cts-close">&times;</span>
        <h3 style="margin-top:0; text-align:center; color:#2c3e50;">Save Quote & Download</h3>
        <p style="text-align:center; font-size:13px; color:#666;">Create a free account to save this quote and view your full dashboard.</p>
        
        <form id="cts-register-form">
            <label class="cts-label">Full Name</label>
            <input type="text" name="name" class="cts-input" required placeholder="John Doe">
            
            <label class="cts-label">Email Address</label>
            <input type="email" name="email" id="cts-email-input" class="cts-input" required placeholder="john@example.com">
            <div id="cts-email-error" class="cts-error-msg">Please enter a valid email.</div>
            
            <label class="cts-label">Phone Number</label>
            <input type="tel" name="phone_raw" id="cts-phone-input" class="cts-input" required>
            <input type="hidden" name="phone" id="cts-full-phone">
            <div id="cts-phone-error" class="cts-error-msg">Invalid phone number.</div>
            
            <input type="hidden" name="tour_id" value="<?php echo $post_id; ?>">
            <input type="hidden" name="pdf_url" id="cts-hidden-pdf-url">
            <input type="hidden" name="travel_date" id="cts-hidden-date">
            <input type="hidden" name="total_cost" id="cts-hidden-cost">
            
            <button type="submit" class="cts-btn cts-btn-calc" style="margin-top:15px;">Create Dashboard & View</button>
            
            <p style="text-align:center; font-size:11px; color:#999; margin-top:10px;">
                Already have an account? <a href="<?php echo home_url('/my-dashboard/'); ?>">Login here</a>
            </p>
        </form>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-polylinedecorator/1.6.0/leaflet.polylineDecorator.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/intlTelInput.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

<script>
function ctsTab(evt, name) {
    var i, x, tabs;
    x = document.getElementsByClassName("cts-tab-pane");
    for (i = 0; i < x.length; i++) x[i].style.display = "none";
    tabs = document.getElementsByClassName("cts-tab");
    for (i = 0; i < tabs.length; i++) tabs[i].className = tabs[i].className.replace(" active", "");
    document.getElementById(name).style.display = "block";
    evt.currentTarget.className += " active";
}

jQuery(document).ready(function($) {
    // FANCYBOX
    Fancybox.bind("[data-fancybox]", {});

    var tourDays = <?php echo $tour_days ?: 1; ?>;
    var postId = <?php echo $post_id; ?>;
    var isUserLoggedIn = <?php echo is_user_logged_in() ? 'true' : 'false'; ?>;

    // --- 1. PHONE VALIDATION SETUP ---
    var phoneInput = document.querySelector("#cts-phone-input");
    var iti = window.intlTelInput(phoneInput, {
        initialCountry: "ke",
        preferredCountries: ["ke", "us", "gb", "ug", "tz"],
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/utils.js"
    });

    // --- 2. DATE & HOTEL LOGIC ---
    $('#cts_date').change(function(){
        var d = new Date($(this).val());
        if(!isNaN(d.getTime())) {
            d.setDate(d.getDate() + (tourDays-1));
            $('#cts_date_msg').text('Ends: ' + d.toLocaleDateString()).slideDown();
        }
    });

    function loadHotelOptions() {
        var tier = $('#cts_tier').val();
        if(!tier) return;
        $('#cts_hotel_options_loader').show();
        $('#cts_hotel_options_container').html('').css('opacity', '0.5');
        $.ajax({
            url: cts_vars.ajax_url,
            type: 'POST',
            data: { action: 'cts_get_front_hotels', post_id: postId, tier_key: tier, nonce: cts_vars.nonce },
            success: function(res) {
                $('#cts_hotel_options_loader').hide();
                $('#cts_hotel_options_container').css('opacity', '1');
                if(res.success) { $('#cts_hotel_options_container').html(res.data.html); }
            }
        });
    }
    $('#cts_tier').change(loadHotelOptions);
    loadHotelOptions();

    // --- 3. CALCULATE PRICE & CAPTURE DATA ---
    $('#cts-calc-form').on('submit', function(e){
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        var oldText = btn.text();
        btn.text('Calculating...').prop('disabled', true);
        $('#cts-price-results').slideUp();
        
        $.ajax({
            url: cts_vars.ajax_url,
            type: 'POST',
            data: form.serialize() + '&action=cts_calculate_frontend_price&nonce=' + cts_vars.nonce,
            success: function(res){
                btn.text(oldText).prop('disabled', false);
                if(res.success) {
                    $('#cts-price-results').slideDown();
                    $('#cts-total-display').text('$' + res.data.total_cost);
                    $('#cts-pps-display').text('$' + res.data.adult_cost);
                    
                    // Capture Data
                    $('#cts-hidden-pdf-url').val(res.data.pdf_url);
                    $('#cts-hidden-date').val($('#cts_date').val());
                    $('#cts-hidden-cost').val(res.data.total_cost);
                    $('#cts-matrix-container').html(res.data.matrix_html);
                } else { alert(res.data.message); }
            },
            error: function() { btn.text(oldText).prop('disabled', false); alert('Error connecting to server.'); }
        });
    });

    // --- 4. MODAL / SAVE LOGIC ---
    $('#cts-open-lead-modal').click(function(e){ 
        e.preventDefault(); 
        
        // Validation check before opening anything
        if($('#cts-hidden-cost').val() == "") {
            alert("Please calculate the price first.");
            return;
        }

        // CASE A: USER IS LOGGED IN -> INSTANT SAVE
        if(isUserLoggedIn) {
            var btn = $(this);
            var originalText = btn.html();
            btn.text('Saving to Dashboard...').prop('disabled', true);

            $.ajax({
                url: cts_vars.ajax_url,
                type: 'POST',
                data: {
                    action: 'cts_save_quote_logged_in',
                    nonce: cts_vars.nonce,
                    tour_id: postId,
                    pdf_url: $('#cts-hidden-pdf-url').val(),
                    travel_date: $('#cts-hidden-date').val(),
                    total_cost: $('#cts-hidden-cost').val()
                },
                success: function(res) {
                    if(res.success) { window.location.href = res.data.redirect_url; } 
                    else { alert(res.data.message); btn.html(originalText).prop('disabled', false); }
                },
                error: function() { alert('Connection error.'); btn.html(originalText).prop('disabled', false); }
            });

        // CASE B: GUEST -> OPEN MODAL
        } else {
            $('#cts-lead-modal').fadeIn(); 
        }
    });

    $('.cts-close').click(function(){ $('#cts-lead-modal').fadeOut(); });

    // --- 5. REGISTER USER ---
    $('#cts-register-form').submit(function(e){
        e.preventDefault();
        // Validation
        if(!iti.isValidNumber()) { $('#cts-phone-error').show(); return; }
        $('#cts-full-phone').val(iti.getNumber());

        var form = $(this);
        var btn = form.find('button');
        var old = btn.text();
        btn.text('Creating Dashboard...').prop('disabled', true);

        $.ajax({
            url: cts_vars.ajax_url,
            type: 'POST',
            data: form.serialize() + '&action=cts_register_user&nonce=' + cts_vars.nonce,
            success: function(res) {
                if(res.success) {
                    if(res.data.test_password) { alert("Account Created! Password: " + res.data.test_password); }
                    window.location.href = res.data.redirect_url;
                } else {
                    alert('Error: ' + res.data.message);
                    btn.text(old).prop('disabled', false);
                }
            },
            error: function() { alert('Connection Error'); btn.text(old).prop('disabled', false); }
        });
    });
});

// MAP LOGIC
document.addEventListener('DOMContentLoaded', function() {
    <?php
    $map_points = [];
    $map_points[] = ['lat'=>-1.2921, 'lng'=>36.8219, 'title'=>'Start: Nairobi']; 
    if($itinerary) {
        foreach($itinerary as $k => $day_data) {
            $did = $day_data['destination_id'] ?? 0;
            if($did) {
                $lat = get_term_meta($did, 'cts_lat', true);
                $lng = get_term_meta($did, 'cts_lng', true);
                if($lat && $lng) {
                    $map_points[] = ['lat' => floatval($lat), 'lng' => floatval($lng), 'title' => "Day " . $k . ": " . get_term($did)->name];
                }
            }
        }
    }
    ?>
    var points = <?php echo json_encode($map_points); ?>;
    if(points.length > 1 && document.getElementById('safari-map')) {
        try {
            var map = L.map('safari-map', { zoomControl: false, scrollWheelZoom: false }).setView([-0.0236, 37.9062], 6);
            L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', { attribution: '' }).addTo(map);
            var latlngs = [];
            var markerIcon = L.divIcon({ className: 'cts-map-marker', html: '<div style="width:10px; height:10px; background:<?php echo $brand_color; ?>; border:2px solid #fff; border-radius:50%;"></div>', iconSize: [12, 12] });
            
            points.forEach(function(p) {
                L.marker([p.lat, p.lng], {icon: markerIcon}).addTo(map).bindTooltip(p.title, { permanent: false, direction: 'top' });
                latlngs.push([p.lat, p.lng]);
            });
            var polyline = L.polyline(latlngs, {color: '<?php echo $brand_color; ?>', weight: 3}).addTo(map);
            
            // Fix map size when tab opens
            setTimeout(function(){ map.invalidateSize(); map.fitBounds(polyline.getBounds(), {padding: [40, 40]}); }, 500);
        } catch(e) { console.log('Map Error:', e); }
    }
});
</script>

<?php get_footer(); ?>