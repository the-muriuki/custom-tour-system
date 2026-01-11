<?php
/**
 * Plugin Name: Custom Tour Booking System
 * Description: The brain behind the booking system, itineraries, CPTs, and calculators.
 * Version: 1.6.0
 * Author: James Bundi Muriuki
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) { exit; }

// --- 1. DEFINE PATH CONSTANTS (MUST BE HERE) ---
if ( ! defined( 'CTS_PLUGIN_PATH' ) ) {
    define( 'CTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'CTS_PLUGIN_URL' ) ) {
    define( 'CTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// --- 2. DEFINE FACILITIES CONSTANTS ---
if (!defined('CTS_FACILITIES_LIST')) {
    define('CTS_FACILITIES_LIST', [
        'parking' => 'Parking',
        'free_wifi' => 'Free Wifi',
        'airport_shuttle' => 'Airport shuttle (free)',
        'airport_shuttle_paid' => 'Airport shuttle',
        'restaurant' => 'Restaurant',
        'private_bathroom' => 'Private bathroom',
        'bbq_facilities' => 'BBQ facilities',
        'family_rooms' => 'Family rooms',
        'room_service' => 'Room service',
        'non_smoking_rooms' => 'Non-smoking rooms',
        'free_parking' => 'Free parking',
        'toilet_paper' => 'Toilet paper',
        'towels' => 'Towels',
        'towels_sheets_extra' => 'Towels/Sheets (extra fee)',
        'bathtub_shower' => 'Bathtub or shower',
        'slippers' => 'Slippers',
        'shared_toilet' => 'Shared toilet',
        'toilet' => 'Toilet',
        'free_toiletries' => 'Free toiletries',
        'shower' => 'Shower',
        'linens' => 'Linens',
        'garden_view' => 'Garden view',
        'outdoor_fireplace' => 'Outdoor fireplace',
        'picnic_area' => 'Picnic area',
        'outdoor_furniture' => 'Outdoor furniture',
        'terrace' => 'Terrace',
        'garden' => 'Garden',
        'socket_near_bed' => 'Socket near the bed',
        'tour_local_culture' => 'Tour or class about local culture',
        'walking_tours' => 'Walking tours',
        'game_drives' => 'Game drives',
        'badminton_equipment' => 'Badminton equipment',
        'hiking' => 'Hiking',
        'fruit' => 'Fruit',
        'kid_friendly_buffet' => 'Kid-friendly buffet',
        'bar' => 'Bar',
        'invoice_provided' => 'Invoice provided',
        'private_checkin' => 'Private check-in/out',
        'tour_desk' => 'Tour desk',
        'currency_exchange' => 'Currency exchange',
        'express_checkin' => 'Express check-in/out',
        '24hr_front_desk' => '24-hour front desk',
        'outdoor_play_equipment' => 'Outdoor play equipment for kids',
        'board_games' => 'Board games/Puzzles',
        'daily_housekeeping' => 'Daily housekeeping',
        'ironing_service' => 'Ironing service',
        'laundry' => 'Laundry',
        'meeting_banquet' => 'Meeting/Banquet facilities',
        'fire_extinguishers' => 'Fire extinguishers',
        '24hr_security' => '24-hour security',
        'shared_lounge' => 'Shared lounge/TV area',
        'mosquito_net' => 'Mosquito net',
        'wakeup_service' => 'Wake-up service',
        'tile_marble_floor' => 'Tile/Marble floor',
        'private_entrance' => 'Private entrance',
        'car_rental' => 'Car rental',
        'packed_lunches' => 'Packed lunches',
        'airport_shuttle_general' => 'Airport shuttle',
        'wakeup_alarm' => 'Wake-up service/Alarm clock',
        'full_body_massage' => 'Full-body massage',
        'massage' => 'Massage',
        'english_spoken' => 'English'
    ]);
}

// 1. LOAD CALCULATOR CLASS - FIXED: Check if file exists first
$calculator_file = plugin_dir_path(__FILE__) . 'includes/class-cts-calculator.php';
if (file_exists($calculator_file)) {
    require_once $calculator_file;
} elseif (!class_exists('CTS_Safari_Calculator')) {
    // Fallback class definition if file is missing
    class CTS_Safari_Calculator {
        public static function calculate($params) {
            return ['total' => 0, 'breakdown' => []];
        }
    }
}

/* ==========================================================================
   3. SETUP & ASSETS - FIXED: Separate admin/frontend assets
   ========================================================================== */
function cts_plugin_setup() {
    if (!get_role('travel_agent')) {
        add_role('travel_agent', 'Travel Agent', ['read' => true, 'upload_files' => true]);
    }
    if (!get_role('traveler')) {
        add_role('traveler', 'Traveler', ['read' => true, 'upload_files' => false]);
    }
}
add_action('init', 'cts_plugin_setup');

// ADMIN ASSETS ONLY
function cts_admin_assets($hook) {
    // Only load on our plugin pages or post edit screens
    $plugin_pages = ['post.php', 'post-new.php', 'edit.php', 'admin.php'];
    $is_plugin_page = strpos($hook, 'cts-') !== false || 
                      strpos($hook, 'tours') !== false ||
                      strpos($hook, 'accommodation') !== false ||
                      in_array($hook, $plugin_pages);
    
    if (!$is_plugin_page) return;
    
    wp_enqueue_media(); 
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_script('jquery-ui-datepicker');
    wp_enqueue_style('jquery-ui-style', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
    
    // Inline Admin CSS
    add_action('admin_head', 'cts_plugin_admin_styles_enhanced');
}
add_action('admin_enqueue_scripts', 'cts_admin_assets');

// FRONTEND ASSETS ONLY
function cts_frontend_assets() {
    // Only load on tour pages or dashboard
    if (!is_singular('tours') && !is_page('my-dashboard') && !is_singular('accommodation')) {
        return;
    }
    
    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-datepicker');
    wp_enqueue_style('jquery-ui-style', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
    
    wp_localize_script('jquery', 'cts_vars', [
        'ajax_url' => admin_url('admin-ajax.php'), 
        'nonce' => wp_create_nonce('cts_ajax_nonce')
    ]);
}
add_action('wp_enqueue_scripts', 'cts_frontend_assets');

function cts_plugin_admin_styles_enhanced() {
    echo '<style>
        .cts-day-container { background: #f8f9fa; border: 1px solid #e2e4e7; border-radius: 4px; margin-bottom: 20px; overflow: hidden; }
        .cts-day-header { background: #2271b1; color: white; padding: 12px 15px; font-size: 14px; font-weight: bold; margin: 0; }
        .cts-day-content { padding: 15px; display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .cts-season-box { background:#fff; border:1px solid #ccd0d4; padding:15px; margin-bottom:15px; border-radius:4px; border-left: 4px solid #2271b1; }
        .cts-hotel-tier-box { background: #fff; border: 1px solid #ddd; border-left: 4px solid #2271b1; padding: 10px; margin-bottom: 8px; }
        .cts-gallery-wrapper { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .cts-gallery-item { position: relative; width: 100px; height: 100px; border: 1px solid #ccc; cursor: move; }
        .cts-gallery-item img { width: 100%; height: 100%; object-fit: cover; }
        .cts-gallery-remove { position: absolute; top: -5px; right: -5px; background: red; color: white; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px; cursor: pointer; font-size: 12px; }
        .cts-hidden { display: none !important; }
        .cts-image-upload-area { border: 2px dashed #c3c4c7; padding: 20px; text-align: center; border-radius: 4px; background: #f6f7f7; }
        .cts-img-preview { max-width: 100%; height: auto; margin-top: 10px; border-radius: 4px; border: 1px solid #ddd; display: block; }
        .cts-rate-row { display: flex; gap: 10px; margin-bottom: 5px; align-items: center; }
        .cts-rate-row label { width: 50px; font-weight: bold; }
        .cts-rate-row input[type="number"] { width: 100px; }
        .cts-date-row { background: #f9f9f9; padding: 10px; margin-bottom: 10px; border: 1px dashed #ccc; }
        .cts-date-row small { display: block; margin-bottom: 5px; font-weight: bold; color: #666; }
        
        /* Enhanced accommodation meta box styles */
        .cts-facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 10px;
            max-height: 400px;
            overflow-y: auto;
            padding: 10px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .cts-facility-item {
            padding: 8px 12px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .cts-facility-item input[type="checkbox"] {
            margin: 0;
        }
        
        .additional-charge {
            background: #ff9900;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            margin-left: auto;
        }
        
        /* Table styles for area info */
        .cts-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .cts-info-table td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }
        
        /* FAQ Editor styles */
        .faq-editor-row {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .faq-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        /* Date picker validation */
        .date-validation-error {
            color: #dc3232;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .date-validation-success {
            color: #46b450;
            font-size: 12px;
            margin-top: 5px;
        }
        
        /* Responsive tables */
        @media (max-width: 782px) {
            .cts-facilities-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>';
}

// LOAD TEXT DOMAIN (Enable Translations)
function cts_load_textdomain() {
    load_plugin_textdomain( 'custom-tour-booking-system', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'cts_load_textdomain' );
/* ==========================================================================
   4. CONTENT TYPES & TAXONOMIES (Multilingual Ready)
   ========================================================================== */
function cts_register_content() {
    $domain = 'custom-tour-booking-system'; // Your Text Domain

    $types = [
        'tours'         => ['name' => __('Safari Packages', $domain), 'singular' => __('Safari Package', $domain), 'pos' => 21, 'icon' => 'dashicons-palmtree'],
        'vehicle'       => ['name' => __('Vehicles', $domain),        'singular' => __('Vehicle', $domain),        'pos' => 22, 'icon' => 'dashicons-car'],
        'accommodation' => ['name' => __('Accommodations', $domain),  'singular' => __('Accommodation', $domain),  'pos' => 23, 'icon' => 'dashicons-building'],
        'activity'      => ['name' => __('Activities', $domain),      'singular' => __('Activity', $domain),       'pos' => 24, 'icon' => 'dashicons-location-alt'],
        'airport'       => ['name' => __('Airports', $domain),        'singular' => __('Airport', $domain),        'pos' => 25, 'icon' => 'dashicons-airplane']
    ];
    
    foreach($types as $slug => $data) {
        register_post_type($slug, [
            'labels' => [
                'name'          => $data['name'],
                'singular_name' => $data['singular'],
                'add_new'       => sprintf( __('Add New %s', $domain), $data['singular'] ),
                'add_new_item'  => sprintf( __('Add New %s', $domain), $data['singular'] ),
                'edit_item'     => sprintf( __('Edit %s', $domain), $data['singular'] ),
                'view_item'     => sprintf( __('View %s', $domain), $data['singular'] ),
                'search_items'  => sprintf( __('Search %s', $domain), $data['name'] ),
                'not_found'     => sprintf( __('No %s found', $domain), $data['name'] ),
            ],
            'public' => true,
            'has_archive' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => $data['pos'],
            'menu_icon' => $data['icon'],
            'supports' => ['title', 'thumbnail', 'editor'],
            'taxonomies' => in_array($slug, ['tours','accommodation','activity']) ? ['destination'] : []
        ]);
    }
    
    register_taxonomy('destination', ['tours', 'accommodation', 'activity'], [
        'labels' => [
            'name' => __('Destinations', $domain),
            'singular_name' => __('Destination', $domain),
            'search_items' => __('Search Destinations', $domain),
            'all_items' => __('All Destinations', $domain),
            'edit_item' => __('Edit Destination', $domain),
            'update_item' => __('Update Destination', $domain),
            'add_new_item' => __('Add New Destination', $domain),
        ], 
        'hierarchical' => true, 
        'show_in_menu' => true, 
        'show_admin_column' => true
    ]);
    
    register_taxonomy('accommodation_tier', ['accommodation'], [
        'labels' => [
            'name' => __('Accommodation Tiers', $domain),
            'singular_name' => __('Tier', $domain)
        ], 
        'hierarchical' => true, 
        'show_in_menu' => true, 
        'show_admin_column' => true
    ]);
}
add_action('init', 'cts_register_content');

/* ==========================================================================
   5. ITINERARY BUILDER (Updated: Meal Plans & Dynamic Activities)
   ========================================================================== */
add_action('add_meta_boxes', function(){ 
    add_meta_box('t_setup', '1. Setup Duration', 'cts_tour_setup', 'tours', 'side', 'high');
    add_meta_box('t_gallery', '2. Safari Gallery', 'cts_tour_gallery', 'tours', 'normal', 'high');
    add_meta_box('t_itin', '3. Visual Itinerary Builder', 'cts_tour_itinerary', 'tours', 'normal', 'high');
    add_meta_box('t_over', '4. Overview', 'cts_tour_overview', 'tours', 'normal', 'high');
    add_meta_box('t_price', '5. Pricing & Inclusions', 'cts_tour_pricing', 'tours', 'normal', 'low');
    
    // Linked Post Types
    add_meta_box('v_rates', 'Vehicle Rates', 'cts_vehicle_meta', 'vehicle', 'normal', 'high'); 
    add_meta_box('h_rates', 'Hotel Rates & Seasons', 'cts_hotel_meta_enhanced', 'accommodation', 'normal', 'high');
    add_meta_box('h_facilities', 'Facilities & Amenities', 'cts_hotel_facilities_meta', 'accommodation', 'normal', 'high');
    add_meta_box('h_area_info', 'Area Information', 'cts_hotel_area_info_meta', 'accommodation', 'normal', 'high');
    add_meta_box('h_location', 'Location & Map', 'cts_hotel_location_meta', 'accommodation', 'normal', 'high');
    add_meta_box('h_faq', 'Frequently Asked Questions', 'cts_hotel_faq_meta', 'accommodation', 'normal', 'high');
    add_meta_box('h_gallery', 'Accommodation Gallery', 'cts_hotel_gallery_meta', 'accommodation', 'normal', 'high');
    add_meta_box('a_rates', 'Activity Price', 'cts_activity_meta', 'activity', 'side', 'high');
});

function cts_tour_setup($post) { 
    echo '<div class="cts-setup-container"><label><strong>Days:</strong></label><br>';
    echo '<input type="number" id="tour_days" name="td" value="' . esc_attr(get_post_meta($post->ID, '_tour_days', true)) . '" style="width:80px; margin-top:5px;" min="1">';
    echo '<p class="description">Update post to generate itinerary.</p></div>';
}

function cts_tour_gallery($post) {
    $ids = get_post_meta($post->ID, '_tour_gallery_ids', true);
    ?>
    <div class="cts-gallery-admin-section">
        <div id="cts_gallery_container" class="cts-gallery-wrapper">
            <?php if($ids): 
                $id_array = explode(',', $ids); 
                foreach($id_array as $id): 
                    if(empty($id)) continue;
                    $url = wp_get_attachment_image_url($id, 'thumbnail'); 
                    if($url): ?>
                    <div class="cts-gallery-item" data-id="<?php echo esc_attr($id); ?>">
                        <img src="<?php echo esc_url($url); ?>"><span class="cts-gallery-remove">×</span>
                    </div>
                <?php endif; endforeach; endif; ?>
        </div>
        <input type="hidden" name="tour_gallery" id="tour_gallery_input" value="<?php echo esc_attr($ids); ?>">
        <div style="margin-top: 15px;">
            <button type="button" class="button button-primary" id="cts_add_gallery">+ Add Images</button>
            <button type="button" class="button" id="cts_clear_gallery" style="margin-left: 10px;">Clear</button>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('#cts_gallery_container').sortable({ update: function() {
            var ids = []; $('#cts_gallery_container .cts-gallery-item').each(function(){ ids.push($(this).data('id')); });
            $('#tour_gallery_input').val(ids.join(','));
        }});
        $('#cts_add_gallery').click(function(e){
            e.preventDefault(); var frame = wp.media({ title: 'Select Images', multiple: true }).on('select', function(){
                var currentIds = $('#tour_gallery_input').val() ? $('#tour_gallery_input').val().split(',') : [];
                frame.state().get('selection').map(function(att){ 
                    att = att.toJSON();
                    if($.inArray(att.id.toString(), currentIds) === -1){
                        currentIds.push(att.id);
                        $('#cts_gallery_container').append('<div class="cts-gallery-item" data-id="'+att.id+'"><img src="'+att.sizes.thumbnail.url+'"><span class="cts-gallery-remove">×</span></div>');
                    }
                });
                $('#tour_gallery_input').val(currentIds.join(','));
            }).open();
        });
        $(document).on('click', '.cts-gallery-remove', function(){
            $(this).parent().fadeOut(300, function(){ $(this).remove(); 
                var ids = []; $('#cts_gallery_container .cts-gallery-item').each(function(){ ids.push($(this).data('id')); });
                $('#tour_gallery_input').val(ids.join(','));
            });
        });
        $('#cts_clear_gallery').click(function(){
            if(confirm('Clear all gallery images?')) { $('#cts_gallery_container').empty(); $('#tour_gallery_input').val(''); }
        });
    });
    </script>
    <?php
}

function cts_tour_itinerary($post) {
    $days = get_post_meta($post->ID, '_tour_days', true);
    if(!$days || $days < 1) { echo '<p>Set duration first.</p>'; return; }
    
    $data = get_post_meta($post->ID, '_tour_itinerary_data', true);
    if (!is_array($data)) $data = [];
    
    $dests = get_terms(['taxonomy' => 'destination', 'hide_empty' => false]);
    $all_tiers = get_terms(['taxonomy' => 'accommodation_tier', 'hide_empty' => false]);
    $all_hotels = get_posts(['post_type' => 'accommodation', 'numberposts' => -1, 'post_status' => 'publish']);
    $all_airports = get_posts(['post_type' => 'airport', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
    
    // FETCH ACTIVITIES & GROUP BY DESTINATION
    $all_activities = get_posts(['post_type' => 'activity', 'numberposts' => -1, 'post_status' => 'publish']);
    $activities_by_dest = [];
    foreach($all_activities as $a) {
        $ds = wp_get_post_terms($a->ID, 'destination', ['fields' => 'ids']);
        $price = get_post_meta($a->ID, '_activity_price', true) ?: 0;
        $act_data = ['id'=>$a->ID, 'title'=>$a->post_title, 'price'=>$price];
        foreach($ds as $did) $activities_by_dest[$did][] = $act_data;
    }

    // Sort Hotels by Destination & Tier
    $hotels_by_destination_tier = [];
    foreach($all_hotels as $hotel) {
        $hotel_dests = wp_get_post_terms($hotel->ID, 'destination', ['fields' => 'ids']);
        $hotel_tiers = wp_get_post_terms($hotel->ID, 'accommodation_tier', ['fields' => 'slugs']);
        $tier_slug = !empty($hotel_tiers) ? $hotel_tiers[0] : 'standard';
        foreach($hotel_dests as $dest_id) { 
            $hotels_by_destination_tier[$dest_id][$tier_slug][] = $hotel; 
        }
    }
    
    echo '<div id="cts-itinerary-wrapper">';
    for($i = 1; $i <= $days; $i++) {
        $d = isset($data[$i]) ? $data[$i] : []; 
        $did = isset($d['destination_id']) ? $d['destination_id'] : '';
        $img_id = isset($d['day_image_id']) ? $d['day_image_id'] : ''; 
        $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'medium') : '';
        $saved_acts = isset($d['activities']) ? (array)$d['activities'] : [];
        $meal_plan = isset($d['meal_plan']) ? $d['meal_plan'] : 'FB'; // Default Full Board

        $is_first = ($i == 1);
        $is_last = ($i == $days);
        $header = ($days == 1) ? 'Full Day Itinerary' : "Day $i";
        ?>
        <div class='cts-day-container'>
            <h3 class='cts-day-header'><?php echo esc_html($header); ?></h3>
            <div class='cts-day-content' style="display:block;"> 
                
                <div style="display:flex; gap:20px; margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:15px;">
                    <div style="flex:2;">
                        <?php if($is_first): ?>
                        <div class='cts-day-field' style="background:#e3f2fd; padding:10px; border-left:3px solid #2271b1; margin-bottom:10px;">
                            <label>📍 Pickup Location:</label>
                            <input type='text' name='itinerary[<?php echo $i; ?>][pickup_loc]' value='<?php echo esc_attr($d['pickup_loc'] ?? ''); ?>' style="width:100%;">
                        </div>
                        <?php endif; ?>

                        <div class='cts-day-field'>
                            <label>Day Title:</label>
                            <input type='text' name='itinerary[<?php echo $i; ?>][title]' value='<?php echo esc_attr($d['title'] ?? ''); ?>' style="width:100%;">
                        </div>
                        
                        <div style="display:flex; gap:10px; margin-top:10px;">
                            <div style="flex:1;">
                                <label>Destination:</label>
                                <select name='itinerary[<?php echo $i; ?>][destination_id]' class='cts-dest-select' onchange="ctsUpdateDayOptions(this)" style="width:100%;">
                                    <option value=''>-- Select --</option>
                                    <?php foreach($dests as $dst): ?>
                                        <option value='<?php echo esc_attr($dst->term_id); ?>' <?php selected($did, $dst->term_id); ?>><?php echo esc_html($dst->name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="flex:1;">
                                <label>Meal Plan:</label>
                                <select name='itinerary[<?php echo $i; ?>][meal_plan]' style="width:100%;">
                                    <option value="FB" <?php selected($meal_plan, 'FB'); ?>>Full Board (B,L,D)</option>
                                    <option value="HB" <?php selected($meal_plan, 'HB'); ?>>Half Board (Lunch,Dinner)</option>
                                    <option value="BB" <?php selected($meal_plan, 'BB'); ?>>Bed & Breakfast</option>
                                    <option value="AI" <?php selected($meal_plan, 'AI'); ?>>All Inclusive</option>
                                    <option value="RO" <?php selected($meal_plan, 'RO'); ?>>Room Only</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="flex:1; text-align:center; background:#f9f9f9; padding:10px; border-radius:4px;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold; font-size:11px;">Day Image</label>
                        <div class="cts-img-preview-wrap" style="height:100px; background:#ddd; overflow:hidden; margin-bottom:5px;">
                            <?php if($img_url): ?><img src='<?php echo esc_url($img_url); ?>' class='cts-img-preview' style="width:100%; height:100%; object-fit:cover;"><?php else: ?><img src="" class="cts-img-preview" style="display:none; width:100%; height:100%; object-fit:cover;"><?php endif; ?>
                        </div>
                        <input type='hidden' class='cts-day-image-input' name='itinerary[<?php echo $i; ?>][day_image_id]' value='<?php echo esc_attr($img_id); ?>'>
                        <button type='button' class='button cts-upload-day-img' style="width:100%;">Select Image</button>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
                    
                    <div class="cts-activities-wrapper" style="background:#fff; border:1px solid #ddd; padding:10px; max-height:200px; overflow-y:auto;">
                        <label style="font-weight:bold; display:block; margin-bottom:5px; font-size:11px; background:#eee; padding:5px;">ACTIVITIES (Adds to Price)</label>
                        <div class="cts-activity-list-day">
                             <?php foreach($activities_by_dest as $dest_id => $acts): ?>
                                <div class="cts-act-group <?php echo ($did == $dest_id) ? '' : 'cts-hidden'; ?>" data-dest="<?php echo $dest_id; ?>">
                                    <?php foreach($acts as $act): ?>
                                        <label style="display:block; margin-bottom:3px; font-size:12px; border-bottom:1px solid #f5f5f5;">
                                            <input type="checkbox" name="itinerary[<?php echo $i; ?>][activities][]" value="<?php echo $act['id']; ?>" <?php echo in_array($act['id'], $saved_acts) ? 'checked' : ''; ?>> 
                                            <?php echo esc_html($act['title']); ?> 
                                            <span style="color:green; font-weight:bold; float:right;">+$<?php echo $act['price']; ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                             <?php endforeach; ?>
                             <div class="cts-no-act-msg <?php echo $did ? 'cts-hidden' : ''; ?>" style="color:#999; font-style:italic; font-size:11px; padding:10px;">Select a destination to see activities.</div>
                        </div>
                    </div>

                    <div>
                        <?php if(!$is_last || $days == 1): ?>
                        <div class='cts-hotel-area'>
                            <?php foreach($dests as $dest): 
                                $hotels_in_dest = $hotels_by_destination_tier[$dest->term_id] ?? [];
                            ?>
                                <div class="cts-hotel-tier-group <?php echo ($did == $dest->term_id) ? '' : 'cts-hidden'; ?>" data-destination="<?php echo esc_attr($dest->term_id); ?>">
                                    <h4 style="margin:0 0 5px 0; border-bottom:1px solid #ddd; font-size:11px;">Hotels in <?php echo esc_html($dest->name); ?></h4>
                                    <?php foreach($all_tiers as $tier_obj):
                                        $tier_slug = $tier_obj->slug;
                                        $safe_slug = 'hotel_' . str_replace(['-', ' '], '_', strtolower($tier_slug));
                                        $saved_val = isset($d[$safe_slug]) ? (array)$d[$safe_slug] : [];
                                        $available = $hotels_in_dest[$tier_slug] ?? [];
                                    ?>
                                        <div class="cts-hotel-tier-box" style="margin-bottom:5px;">
                                            <label style="font-size:10px; font-weight:bold; color:#555;"><?php echo esc_html($tier_obj->name); ?>:</label>
                                            <?php if(!empty($available)): ?>
                                                <select multiple name="itinerary[<?php echo $i; ?>][<?php echo esc_attr($safe_slug); ?>][]" style="width:100%; min-height:40px;">
                                                    <?php foreach($available as $h): ?>
                                                        <option value='<?php echo esc_attr($h->ID); ?>' <?php echo in_array($h->ID, $saved_val) ? 'selected' : ''; ?>><?php echo esc_html($h->post_title); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php else: echo '<span style="color:#ccc; font-size:10px;"> - </span>'; endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <?php if($is_last): ?>
                            <div style="background:#f0f0f1; padding:10px; border-left:3px solid #777;">
                                <label style="font-weight:bold; display:block;">Drop-off Location:</label>
                                <select name='itinerary[<?php echo $i; ?>][dropoff_loc]' style="width:100%;">
                                    <option value="">-- Select Drop-off --</option>
                                    <?php foreach($all_airports as $ap): ?>
                                        <option value="<?php echo esc_attr($ap->post_title); ?>" <?php selected(isset($d['dropoff_loc']) ? $d['dropoff_loc'] : '', $ap->post_title); ?>>✈️ <?php echo esc_html($ap->post_title); ?></option>
                                    <?php endforeach; ?>
                                    <option value="Nairobi Hotel" <?php selected(isset($d['dropoff_loc']) ? $d['dropoff_loc'] : '', 'Nairobi Hotel'); ?>>🏨 Nairobi Hotel / Residence</option>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                     <label style="font-weight:bold; display:block; margin-bottom:5px;">Day Description / Narrative:</label>
                     <?php 
                     $content = $d['desc'] ?? '';
                     $editor_id = 'cts_desc_' . $i;
                     $settings = [
                         'textarea_name' => "itinerary[$i][desc]",
                         'media_buttons' => false,
                         'textarea_rows' => 6,
                         'teeny'         => true,
                         'quicktags'     => false
                     ];
                     wp_editor($content, $editor_id, $settings);
                     ?>
                </div>

            </div>
        </div>
        <?php
    }
    echo '</div>';
    ?>
    <script>
    function ctsUpdateDayOptions(select) {
        var destId = select.value;
        var container = jQuery(select).closest('.cts-day-container');
        
        // Handle Hotels Visibility
        container.find('.cts-hotel-tier-group').addClass('cts-hidden');
        if(destId) container.find('.cts-hotel-tier-group[data-destination="'+destId+'"]').removeClass('cts-hidden');
        
        // Handle Activities Visibility
        container.find('.cts-act-group').addClass('cts-hidden');
        container.find('.cts-no-act-msg').addClass('cts-hidden');
        if(destId) {
            var actGroup = container.find('.cts-act-group[data-dest="'+destId+'"]');
            if(actGroup.length > 0) actGroup.removeClass('cts-hidden');
            else container.find('.cts-no-act-msg').removeClass('cts-hidden').text('No activities found for this location.');
        } else {
            container.find('.cts-no-act-msg').removeClass('cts-hidden').text('Select a destination first.');
        }
    }

    jQuery(document).ready(function($){
        $('body').on('click', '.cts-upload-day-img', function(e){
            e.preventDefault(); var btn = $(this);
            var frame = wp.media({ title: 'Select Image', multiple: false }).on('select', function(){
                var att = frame.state().get('selection').first().toJSON();
                btn.prev('.cts-day-image-input').val(att.id);
                btn.siblings('.cts-img-preview-wrap').html('<img src="'+att.sizes.thumbnail.url+'" style="width:100%; height:100%; object-fit:cover;">');
            }).open();
        });
        $('.cts-dest-select').each(function(){ if($(this).val()) ctsUpdateDayOptions(this); });
    });
    </script>
    <?php
}

/* ==========================================================================
   6. POST META & RATES (Vehicles, Hotels, Activities, Facilities, Area Info, FAQ)
   ========================================================================== */

// A. ACTIVITY RATES
function cts_activity_meta($p) {
    $price = get_post_meta($p->ID, '_activity_price', true);
    wp_nonce_field('sa', 'an'); 
    echo '<p><label><strong>Cost per Person (USD):</strong></label><br>';
    echo '<input type="number" name="activity_price" value="'.esc_attr($price).'" step="0.01" style="width:100%"></p>';
}

// B. VEHICLE RATES - FIXED: Responsive Layout for Sidebar
function cts_vehicle_meta($p) {
    $d = get_post_meta($p->ID, '_vehicle_season_data', true);
    $capacity = get_post_meta($p->ID, '_capacity', true);
    wp_nonce_field('sv', 'vn');

    // Capacity Field
    echo '<div style="background:#f0f0f1; padding:10px; border-bottom:1px solid #ccc; margin-bottom:15px; display:flex; align-items:center; justify-content:space-between;">';
    echo '<label style="font-weight:bold;">Max Pax:</label> ';
    echo '<input type="number" name="cap" value="'.esc_attr($capacity).'" style="width:70px;">';
    echo '</div>';

    // Seasons Definition
    $seasons = [
        'high' => ['name' => 'High Season', 'color' => '#d63638', 'bg' => '#fff5f5'], // Red
        'mid'  => ['name' => 'Mid Season',  'color' => '#d4871a', 'bg' => '#fffbf0'], // Orange
        'low'  => ['name' => 'Low Season',  'color' => '#27ae60', 'bg' => '#f0f9f4']  // Green
    ];

    foreach($seasons as $k => $sea) {
        // Season Box Container
        echo '<div style="margin-bottom:15px; border:1px solid #ccd0d4; background:#fff; border-left: 4px solid '.$sea['color'].'; box-shadow:0 1px 2px rgba(0,0,0,0.05);">';
        
        // 1. Header & Rate Input
        echo '<div style="padding:10px; border-bottom:1px solid #eee; background:'.$sea['bg'].';">';
        echo '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">';
        echo '<strong style="color:'.$sea['color'].'; font-size:13px;">'.esc_html($sea['name']).'</strong>';
        echo '</div>';
        echo '<div style="display:flex; align-items:center; gap:5px;">';
        echo '<label style="font-size:12px;">Daily Rate ($):</label>';
        echo '<input type="number" name="vs['.$k.'][rate_usd]" value="'.esc_attr($d[$k]['rate_usd'] ?? '').'" step="0.01" style="flex:1; min-width:0;">';
        echo '</div>';
        echo '</div>';

        // 2. Date Ranges (3 Rows)
        echo '<div style="padding:10px;">';
        echo '<small style="display:block; margin-bottom:8px; color:#666; font-weight:600;">Active Dates:</small>';
        
        for($i = 1; $i <= 3; $i++) {
            $s_val = $d[$k]["d{$i}_start"] ?? '';
            $e_val = $d[$k]["d{$i}_end"] ?? '';
            
            // Single Range Row
            echo '<div style="margin-bottom:8px; padding-bottom:8px; border-bottom:1px dashed #eee;">';
            echo '<div style="font-size:10px; color:#999; margin-bottom:2px;">Range #'.$i.'</div>';
            
            echo '<div style="display:flex; gap:4px; align-items:center;">';
            // Start Date
            echo '<input type="date" name="vs['.$k.'][d'.$i.'_start]" value="'.esc_attr($s_val).'" style="flex:1; min-width:0; font-size:11px; padding:0 4px; height:28px;">';
            // Arrow
            echo '<span style="color:#ccc; font-size:10px;">➜</span>';
            // End Date
            echo '<input type="date" name="vs['.$k.'][d'.$i.'_end]" value="'.esc_attr($e_val).'" style="flex:1; min-width:0; font-size:11px; padding:0 4px; height:28px;">';
            echo '</div>'; // End Flex
            
            echo '</div>'; // End Row
        }
        echo '</div>'; // End Padding
        echo '</div>'; // End Season Box
    }
}

// C. ENHANCED HOTEL RATES WITH DATE VALIDATION
function cts_hotel_meta_enhanced($post){
    $d = get_post_meta($post->ID, '_season_data', true);
    wp_nonce_field('sh', 'hn');
    
    $seasons = [
        'peak' => ['name' => 'Peak Season', 'color' => '#e74c3c'],
        'mid' => ['name' => 'Mid Season', 'color' => '#f39c12'],
        'green' => ['name' => 'Green Season', 'color' => '#27ae60']
    ];
    
    foreach($seasons as $k => $season_data): 
        $color = $season_data['color'];
        $name = $season_data['name'];
    ?>
        <div class="cts-season-box" style="border-left-color: <?php echo $color; ?>;">
            <h3 style="color: <?php echo $color; ?>;"><?php echo esc_html($name); ?></h3>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
                <div class="cts-rate-row">
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">PPS ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][pps]" value="<?php echo esc_attr($d[$k]['pps']??''); ?>" step="0.01" style="width: 100%;">
                </div>
                <div class="cts-rate-row">
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">Single ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][sgl]" value="<?php echo esc_attr($d[$k]['sgl']??''); ?>" step="0.01" style="width: 100%;">
                </div>
                <div class="cts-rate-row">
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">Triple ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][trp]" value="<?php echo esc_attr($d[$k]['trp']??''); ?>" step="0.01" style="width: 100%;">
                </div>
            </div>
            
            <hr style="margin: 20px 0;">
            
            <div style="margin-bottom: 15px;">
                <small style="display: block; margin-bottom: 5px; font-weight: bold; color: #666;">Date Range 1</small>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">Start Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d1_start]" 
                               value="<?php echo esc_attr($d[$k]['d1_start']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="1" 
                               data-type="start"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">End Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d1_end]" 
                               value="<?php echo esc_attr($d[$k]['d1_end']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="1" 
                               data-type="end"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 15px;">
                <small style="display: block; margin-bottom: 5px; font-weight: bold; color: #666;">Date Range 2 (Optional)</small>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">Start Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d2_start]" 
                               value="<?php echo esc_attr($d[$k]['d2_start']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="2" 
                               data-type="start"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">End Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d2_end]" 
                               value="<?php echo esc_attr($d[$k]['d2_end']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="2" 
                               data-type="end"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 15px;">
                <small style="display: block; margin-bottom: 5px; font-weight: bold; color: #666;">Date Range 3 (Optional)</small>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">Start Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d3_start]" 
                               value="<?php echo esc_attr($d[$k]['d3_start']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="3" 
                               data-type="start"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div style="flex: 1;">
                        <label style="font-size: 12px;">End Date:</label>
                        <input type="date" name="hs[<?php echo $k; ?>][d3_end]" 
                               value="<?php echo esc_attr($d[$k]['d3_end']??''); ?>" 
                               class="season-date" 
                               data-season="<?php echo $k; ?>" 
                               data-range="3" 
                               data-type="end"
                               style="width: 100%;"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
            </div>
            
            <div id="date-validation-<?php echo $k; ?>" style="margin-top: 10px; font-size: 12px; color: #666;"></div>
        </div>
    <?php endforeach; ?>
    
    <script>
    jQuery(document).ready(function($) {
        // Date validation and progression logic
        $('.season-date').on('change', function() {
            var season = $(this).data('season');
            var range = $(this).data('range');
            var type = $(this).data('type');
            var currentDate = $(this).val();
            var validationDiv = $('#date-validation-' + season);
            
            // Prevent past dates
            var today = new Date().toISOString().split('T')[0];
            if (currentDate < today) {
                alert('Cannot select past dates!');
                $(this).val('');
                return;
            }
            
            // Logic for end dates after start dates
            if (type === 'start') {
                var endSelector = '.season-date[data-season="' + season + '"][data-range="' + range + '"][data-type="end"]';
                var endDate = $(endSelector).val();
                
                if (endDate && currentDate > endDate) {
                    alert('Start date cannot be after end date!');
                    $(this).val('');
                    return;
                }
                
                // Set minimum for corresponding end date
                if (currentDate) {
                    $(endSelector).attr('min', currentDate);
                }
            }
            
            if (type === 'end') {
                var startSelector = '.season-date[data-season="' + season + '"][data-range="' + range + '"][data-type="start"]';
                var startDate = $(startSelector).val();
                
                if (startDate && currentDate < startDate) {
                    alert('End date cannot be before start date!');
                    $(this).val('');
                    return;
                }
                
                // Set maximum for next range start date if exists
                var nextRange = parseInt(range) + 1;
                var nextStartSelector = '.season-date[data-season="' + season + '"][data-range="' + nextRange + '"][data-type="start"]';
                if ($(nextStartSelector).length) {
                    $(nextStartSelector).attr('min', currentDate);
                }
            }
            
            // Update validation message
            updateValidationMessage(season);
        });
        
        function updateValidationMessage(season) {
            var validationDiv = $('#date-validation-' + season);
            var messages = [];
            
            // Check each range
            for (var r = 1; r <= 3; r++) {
                var start = $('.season-date[data-season="' + season + '"][data-range="' + r + '"][data-type="start"]').val();
                var end = $('.season-date[data-season="' + season + '"][data-range="' + r + '"][data-type="end"]').val();
                
                if (start || end) {
                    if (!start) messages.push('Range ' + r + ': Missing start date');
                    if (!end) messages.push('Range ' + r + ': Missing end date');
                    if (start && end && start > end) messages.push('Range ' + r + ': Start date after end date');
                }
            }
            
            if (messages.length > 0) {
                validationDiv.html('<strong>Validation Issues:</strong><br>' + messages.join('<br>')).css('color', '#e74c3c');
            } else {
                validationDiv.html('<span style="color: #27ae60;">✓ All date ranges are valid</span>');
            }
        }
        
        // Initialize validation on page load
        <?php foreach($seasons as $k => $season_data): ?>
        updateValidationMessage('<?php echo $k; ?>');
        <?php endforeach; ?>
    });
    </script>
    <style>
    .cts-season-box {
        background: #fff;
        border: 1px solid #ddd;
        padding: 20px;
        margin-bottom: 20px;
        border-radius: 4px;
        border-left: 4px solid #2271b1;
    }
    .cts-rate-row {
        margin-bottom: 10px;
    }
    .season-date {
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    </style>
    <?php
}

// D. FACILITIES META BOX
function cts_hotel_facilities_meta($post) {
    wp_nonce_field('cts_facilities_nonce', 'facilities_nonce');
    $saved_facilities = get_post_meta($post->ID, '_hotel_facilities', true);
    if (!is_array($saved_facilities)) $saved_facilities = [];
    
    // Categorize facilities
    $categories = [
        'Most Popular' => ['airport_shuttle', 'breakfast'],
        'Great for Your Stay' => ['restaurant', 'private_bathroom', 'parking', 'free_wifi', 'bbq_facilities', 'family_rooms', 'room_service', 'non_smoking_rooms', 'airport_shuttle_free', 'free_parking'],
        'Bathroom' => ['toilet_paper', 'towels', 'towels_sheets_extra', 'bathtub_shower', 'slippers', 'shared_toilet', 'private_bathroom', 'toilet', 'free_toiletries', 'shower'],
        'Bedroom' => ['linens'],
        'View' => ['garden_view'],
        'Outdoors' => ['outdoor_fireplace', 'picnic_area', 'outdoor_furniture', 'bbq_facilities', 'terrace', 'garden'],
        'Room Amenities' => ['socket_near_bed'],
        'Activities' => ['tour_local_culture', 'walking_tours', 'game_drives', 'badminton_equipment', 'hiking'],
        'Food & Drink' => ['fruit', 'kid_friendly_buffet', 'bar', 'restaurant'],
        'Internet' => ['free_wifi'],
        'Parking' => ['free_parking', 'parking'],
        'Front Desk Services' => ['invoice_provided', 'private_checkin', 'tour_desk', 'currency_exchange', 'express_checkin', '24hr_front_desk'],
        'Entertainment & Family Services' => ['outdoor_play_equipment', 'board_games'],
        'Cleaning Services' => ['daily_housekeeping', 'ironing_service', 'laundry'],
        'Business Facilities' => ['meeting_banquet'],
        'Safety & Security' => ['fire_extinguishers', '24hr_security'],
        'General' => ['shared_lounge', 'mosquito_net', 'wakeup_service', 'tile_marble_floor', 'private_entrance', 'car_rental', 'packed_lunches', 'family_rooms', 'airport_shuttle', 'non_smoking_rooms', 'wakeup_alarm', 'room_service'],
        'Spa' => ['full_body_massage', 'massage'],
        'Languages Spoken' => ['english_spoken']
    ];
    
    echo '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; max-height: 600px; overflow-y: auto; padding: 10px;">';
    
    foreach ($categories as $category => $facility_keys) {
        echo '<div style="border: 1px solid #ddd; border-radius: 4px; padding: 15px; background: #f9f9f9;">';
        echo '<h4 style="margin-top: 0; border-bottom: 1px solid #ccc; padding-bottom: 8px; color: #2c3e50;">' . esc_html($category) . '</h4>';
        
        foreach ($facility_keys as $key) {
            if (isset(CTS_FACILITIES_LIST[$key])) {
                $checked = in_array($key, $saved_facilities) ? 'checked' : '';
                echo '<label style="display: block; margin-bottom: 8px; font-size: 13px; cursor: pointer;">';
                echo '<input type="checkbox" name="hotel_facilities[]" value="' . esc_attr($key) . '" ' . $checked . '> ';
                echo esc_html(CTS_FACILITIES_LIST[$key]);
                
                // Add "Additional charge" badge for specific facilities
                if (in_array($key, ['bbq_facilities', 'towels_sheets_extra', 'tour_local_culture', 'walking_tours', 'hiking', 'laundry', 'massage'])) {
                    echo ' <span style="background: #ff9900; color: white; padding: 1px 6px; border-radius: 3px; font-size: 10px; margin-left: 5px;">Additional charge</span>';
                }
                
                echo '</label>';
            }
        }
        
        echo '</div>';
    }
    
    echo '</div>';
    echo '<p class="description" style="margin-top: 15px;">Check all facilities available at this accommodation.</p>';
}

// E. AREA INFO META BOX (WITH TABLE EDITOR)
function cts_hotel_area_info_meta($post) {
    wp_nonce_field('cts_area_info_nonce', 'area_info_nonce');
    
    // Get saved data
    $area_title = get_post_meta($post->ID, '_area_title', true);
    $area_description = get_post_meta($post->ID, '_area_description', true);
    $area_map_code = get_post_meta($post->ID, '_area_map_code', true);
    $nearby_places = get_post_meta($post->ID, '_nearby_places', true);
    $closest_airports = get_post_meta($post->ID, '_closest_airports', true);
    
    if (!is_array($nearby_places)) $nearby_places = [['place' => '', 'distance' => '']];
    if (!is_array($closest_airports)) $closest_airports = [['airport' => '', 'distance' => '']];
    
    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
    
    // Left Column: What's Nearby
    echo '<div>';
    echo '<h3>What\'s Nearby</h3>';
    echo '<div id="nearby-places-container">';
    
    foreach ($nearby_places as $index => $place) {
        echo '<div class="nearby-place-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">';
        echo '<input type="text" name="nearby_places[' . $index . '][place]" value="' . esc_attr($place['place']) . '" placeholder="Place name" style="flex: 2;">';
        echo '<input type="text" name="nearby_places[' . $index . '][distance]" value="' . esc_attr($place['distance']) . '" placeholder="Distance (km)" style="flex: 1;">';
        echo '<button type="button" class="button remove-nearby" style="background: #dc3232; color: white;">×</button>';
        echo '</div>';
    }
    
    echo '</div>';
    echo '<button type="button" id="add-nearby-place" class="button" style="margin-top: 10px;">+ Add Nearby Place</button>';
    echo '</div>';
    
    // Right Column: Closest Airports
    echo '<div>';
    echo '<h3>Closest Airports</h3>';
    echo '<div id="airports-container">';
    
    foreach ($closest_airports as $index => $airport) {
        echo '<div class="airport-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">';
        echo '<input type="text" name="closest_airports[' . $index . '][airport]" value="' . esc_attr($airport['airport']) . '" placeholder="Airport name" style="flex: 2;">';
        echo '<input type="text" name="closest_airports[' . $index . '][distance]" value="' . esc_attr($airport['distance']) . '" placeholder="Distance (km)" style="flex: 1;">';
        echo '<button type="button" class="button remove-airport" style="background: #dc3232; color: white;">×</button>';
        echo '</div>';
    }
    
    echo '</div>';
    echo '<button type="button" id="add-airport" class="button" style="margin-top: 10px;">+ Add Airport</button>';
    echo '</div>';
    
    echo '</div>';
    
    echo '<div style="margin-top: 20px;">';
    echo '<h3>Location Description</h3>';
    echo '<textarea name="area_description" rows="3" style="width: 100%;" placeholder="Brief description of the area...">' . esc_textarea($area_description) . '</textarea>';
    echo '</div>';
    
    // JavaScript for dynamic rows
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Nearby Places
        $('#add-nearby-place').click(function() {
            var index = $('.nearby-place-row').length;
            var html = '<div class="nearby-place-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">' +
                       '<input type="text" name="nearby_places[' + index + '][place]" placeholder="Place name" style="flex: 2;">' +
                       '<input type="text" name="nearby_places[' + index + '][distance]" placeholder="Distance (km)" style="flex: 1;">' +
                       '<button type="button" class="button remove-nearby" style="background: #dc3232; color: white;">×</button>' +
                       '</div>';
            $('#nearby-places-container').append(html);
        });
        
        // Airports
        $('#add-airport').click(function() {
            var index = $('.airport-row').length;
            var html = '<div class="airport-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">' +
                       '<input type="text" name="closest_airports[' + index + '][airport]" placeholder="Airport name" style="flex: 2;">' +
                       '<input type="text" name="closest_airports[' + index + '][distance]" placeholder="Distance (km)" style="flex: 1;">' +
                       '<button type="button" class="button remove-airport" style="background: #dc3232; color: white;">×</button>' +
                       '</div>';
            $('#airports-container').append(html);
        });
        
        // Remove buttons
        $(document).on('click', '.remove-nearby, .remove-airport', function() {
            if (confirm('Remove this item?')) {
                $(this).closest('.nearby-place-row, .airport-row').remove();
            }
        });
    });
    </script>
    <style>
    .nearby-place-row input, .airport-row input {
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    </style>
    <?php
}

// F. LOCATION META BOX
function cts_hotel_location_meta($post) {
    wp_nonce_field('cts_location_nonce', 'location_nonce');
    
    $location_code = get_post_meta($post->ID, '_location_code', true);
    $coordinates = get_post_meta($post->ID, '_coordinates', true);
    $address = get_post_meta($post->ID, '_address', true);
    
    echo '<div style="display: grid; gap: 15px;">';
    
    echo '<div>';
    echo '<label style="display: block; margin-bottom: 5px; font-weight: bold;">Google Maps Embed Code</label>';
    echo '<textarea name="location_code" rows="6" style="width: 100%; font-family: monospace;" placeholder="Paste Google Maps iframe code here...">' . esc_textarea($location_code) . '</textarea>';
    echo '<p class="description">Get the embed code from Google Maps → Share → Embed a map</p>';
    echo '</div>';
    
    echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">';
    echo '<div>';
    echo '<label style="display: block; margin-bottom: 5px; font-weight: bold;">Coordinates (Lat, Long)</label>';
    echo '<input type="text" name="coordinates" value="' . esc_attr($coordinates) . '" style="width: 100%;" placeholder="e.g., -1.2921, 36.8219">';
    echo '</div>';
    
    echo '<div>';
    echo '<label style="display: block; margin-bottom: 5px; font-weight: bold;">Full Address</label>';
    echo '<textarea name="address" rows="3" style="width: 100%;" placeholder="Physical address...">' . esc_textarea($address) . '</textarea>';
    echo '</div>';
    echo '</div>';
    
    echo '</div>';
}

// G. FAQ META BOX WITH TABLE EDITOR
function cts_hotel_faq_meta($post) {
    wp_nonce_field('cts_faq_nonce', 'faq_nonce');
    
    $faqs = get_post_meta($post->ID, '_accommodation_faqs', true);
    if (!is_array($faqs) || empty($faqs)) {
        $faqs = [['question' => '', 'answer' => '']];
    }
    
    echo '<div id="faq-container">';
    
    foreach ($faqs as $index => $faq) {
        echo '<div class="faq-row" style="border: 1px solid #ddd; border-radius: 4px; padding: 15px; margin-bottom: 15px; background: #fff;">';
        
        echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">';
        echo '<strong style="color: #2c3e50;">FAQ #' . ($index + 1) . '</strong>';
        echo '<button type="button" class="button remove-faq" style="background: #dc3232; color: white; padding: 2px 8px;">Remove</button>';
        echo '</div>';
        
        echo '<div style="margin-bottom: 10px;">';
        echo '<label style="display: block; margin-bottom: 5px; font-size: 13px;">Question</label>';
        echo '<input type="text" name="faqs[' . $index . '][question]" value="' . esc_attr($faq['question']) . '" style="width: 100%; padding: 8px;" placeholder="Enter question...">';
        echo '</div>';
        
        echo '<div>';
        echo '<label style="display: block; margin-bottom: 5px; font-size: 13px;">Answer</label>';
        
        // Use WP Editor for rich text answers
        $editor_id = 'faq_answer_' . $index;
        $content = isset($faq['answer']) ? wp_kses_post($faq['answer']) : '';
        
        wp_editor($content, $editor_id, [
            'textarea_name' => "faqs[$index][answer]",
            'textarea_rows' => 4,
            'media_buttons' => false,
            'teeny' => true,
            'quicktags' => true
        ]);
        
        echo '</div>';
        echo '</div>';
    }
    
    echo '</div>';
    
    echo '<button type="button" id="add-faq" class="button button-primary" style="margin-top: 10px;">+ Add New FAQ</button>';
    
    // JavaScript for dynamic FAQ management
    ?>
    <script>
    jQuery(document).ready(function($) {
        var faqCount = <?php echo count($faqs); ?>;
        
        $('#add-faq').click(function() {
            faqCount++;
            
            var html = '<div class="faq-row" style="border: 1px solid #ddd; border-radius: 4px; padding: 15px; margin-bottom: 15px; background: #fff;">' +
                       '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">' +
                       '<strong style="color: #2c3e50;">FAQ #' + faqCount + '</strong>' +
                       '<button type="button" class="button remove-faq" style="background: #dc3232; color: white; padding: 2px 8px;">Remove</button>' +
                       '</div>' +
                       '<div style="margin-bottom: 10px;">' +
                       '<label style="display: block; margin-bottom: 5px; font-size: 13px;">Question</label>' +
                       '<input type="text" name="faqs[' + (faqCount - 1) + '][question]" style="width: 100%; padding: 8px;" placeholder="Enter question...">' +
                       '</div>' +
                       '<div>' +
                       '<label style="display: block; margin-bottom: 5px; font-size: 13px;">Answer</label>' +
                       '<textarea name="faqs[' + (faqCount - 1) + '][answer]" rows="4" style="width: 100%;" placeholder="Enter answer..."></textarea>' +
                       '</div>' +
                       '</div>';
            
            $('#faq-container').append(html);
        });
        
        $(document).on('click', '.remove-faq', function() {
            if (confirm('Remove this FAQ?')) {
                $(this).closest('.faq-row').remove();
                // Re-index FAQ numbers
                $('.faq-row').each(function(index) {
                    $(this).find('strong').text('FAQ #' + (index + 1));
                    // Update input names
                    $(this).find('input, textarea').each(function() {
                        var name = $(this).attr('name');
                        if (name) {
                            name = name.replace(/faqs\[\d+\]/, 'faqs[' + index + ']');
                            $(this).attr('name', name);
                        }
                    });
                });
                faqCount = $('.faq-row').length;
            }
        });
    });
    </script>
    <style>
    .faq-row textarea {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-family: inherit;
    }
    </style>
    <?php
}

// H. ACCOMMODATION GALLERY META BOX
function cts_hotel_gallery_meta($post) {
    $ids = get_post_meta($post->ID, '_accommodation_gallery_ids', true);
    ?>
    <div class="cts-gallery-admin-section">
        <div id="cts_hotel_gallery_container" class="cts-gallery-wrapper">
            <?php if($ids): 
                $id_array = explode(',', $ids); 
                foreach($id_array as $id): 
                    if(empty($id)) continue;
                    $url = wp_get_attachment_image_url($id, 'thumbnail'); 
                    if($url): ?>
                    <div class="cts-gallery-item" data-id="<?php echo esc_attr($id); ?>">
                        <img src="<?php echo esc_url($url); ?>"><span class="cts-gallery-remove">×</span>
                    </div>
                <?php endif; endforeach; endif; ?>
        </div>
        <input type="hidden" name="accommodation_gallery" id="accommodation_gallery_input" value="<?php echo esc_attr($ids); ?>">
        <div style="margin-top: 15px;">
            <button type="button" class="button button-primary" id="cts_add_hotel_gallery">+ Add Images</button>
            <button type="button" class="button" id="cts_clear_hotel_gallery" style="margin-left: 10px;">Clear</button>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('#cts_hotel_gallery_container').sortable({ update: function() {
            var ids = []; $('#cts_hotel_gallery_container .cts-gallery-item').each(function(){ ids.push($(this).data('id')); });
            $('#accommodation_gallery_input').val(ids.join(','));
        }});
        
        $('#cts_add_hotel_gallery').click(function(e){
            e.preventDefault(); 
            var frame = wp.media({ 
                title: 'Select Gallery Images', 
                multiple: true 
            }).on('select', function(){
                var currentIds = $('#accommodation_gallery_input').val() ? $('#accommodation_gallery_input').val().split(',') : [];
                frame.state().get('selection').map(function(att){ 
                    att = att.toJSON();
                    if($.inArray(att.id.toString(), currentIds) === -1){
                        currentIds.push(att.id);
                        $('#cts_hotel_gallery_container').append(
                            '<div class="cts-gallery-item" data-id="'+att.id+'">' +
                            '<img src="'+att.sizes.thumbnail.url+'">' +
                            '<span class="cts-gallery-remove">×</span>' +
                            '</div>'
                        );
                    }
                });
                $('#accommodation_gallery_input').val(currentIds.join(','));
            }).open();
        });
        
        $(document).on('click', '.cts-gallery-remove', function(){
            $(this).parent().fadeOut(300, function(){ 
                $(this).remove(); 
                var ids = []; 
                $('#cts_hotel_gallery_container .cts-gallery-item').each(function(){ 
                    ids.push($(this).data('id')); 
                });
                $('#accommodation_gallery_input').val(ids.join(','));
            });
        });
        
        $('#cts_clear_hotel_gallery').click(function(){
            if(confirm('Clear all gallery images?')) { 
                $('#cts_hotel_gallery_container').empty(); 
                $('#accommodation_gallery_input').val(''); 
            }
        });
    });
    </script>
    <?php
}

// I. TOUR: HELPERS
function cts_tour_overview($p){ 
    $overview = get_post_meta($p->ID, '_tour_overview', true);
    wp_editor($overview, 'to', ['textarea_name'=>'t_over', 'editor_height'=>200]); 
}

function cts_tour_pricing($p){
    echo '<h4>Inclusions</h4>'; 
    $inclusions = get_post_meta($p->ID, '_tour_inclusions', true);
    wp_editor($inclusions, 'ti', ['textarea_name'=>'t_inc', 'editor_height'=>100]);
    echo '<h4>Exclusions</h4>'; 
    $exclusions = get_post_meta($p->ID, '_tour_exclusions', true);
    wp_editor($exclusions, 'te', ['textarea_name'=>'t_exc', 'editor_height'=>100]);
    $base_price = get_post_meta($p->ID, '_base_price_adult', true);
    echo '<p>Base Price: <input type="number" name="base_price_adult" value="'.esc_attr($base_price).'" step="0.01"></p>';
}

/* ==========================================================================
   7. ENHANCED SAVE POST LOGIC (Includes all new meta data) - FIXED: Added proper sanitization
   ========================================================================== */
add_action('save_post', function($pid){
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $pid)) return;

    // 1. TOUR SAVES
    if (isset($_POST['itinerary']) && is_array($_POST['itinerary'])) {
        $sanitized_itinerary = [];
        foreach ($_POST['itinerary'] as $day => $data) {
            $clean = [];
            // Text fields
            foreach(['title','desc','pickup_loc','dropoff_loc','destination_id','day_image_id','meal_plan'] as $k) {
                if($k === 'desc') {
                    $clean[$k] = isset($data[$k]) ? wp_kses_post($data[$k]) : '';
                } else {
                    $clean[$k] = isset($data[$k]) ? sanitize_text_field($data[$k]) : '';
                }
            }
            // Array fields (Hotels & Activities)
            foreach($data as $k => $v) {
                if(strpos($k, 'hotel_') === 0 || $k === 'activities') {
                    $clean[$k] = array_map('sanitize_text_field', (array)$v);
                }
            }
            $sanitized_itinerary[$day] = $clean;
        }
        update_post_meta($pid, '_tour_itinerary_data', $sanitized_itinerary);
    }

    if (isset($_POST['td'])) update_post_meta($pid, '_tour_days', intval($_POST['td']));
    if (isset($_POST['tour_gallery'])) update_post_meta($pid, '_tour_gallery_ids', sanitize_text_field($_POST['tour_gallery']));
    if (isset($_POST['t_over'])) update_post_meta($pid, '_tour_overview', wp_kses_post($_POST['t_over']));
    if (isset($_POST['t_inc'])) update_post_meta($pid, '_tour_inclusions', wp_kses_post($_POST['t_inc']));
    if (isset($_POST['t_exc'])) update_post_meta($pid, '_tour_exclusions', wp_kses_post($_POST['t_exc']));
    if (isset($_POST['base_price_adult'])) update_post_meta($pid, '_base_price_adult', floatval($_POST['base_price_adult']));

    // 2. ACTIVITY SAVE
    if (isset($_POST['an']) && wp_verify_nonce($_POST['an'], 'sa')) {
        if (isset($_POST['activity_price'])) update_post_meta($pid, '_activity_price', floatval($_POST['activity_price']));
    }

    // 3. VEHICLE SAVE - UPDATED: Handles Dates & Rates
    if (isset($_POST['vn']) && wp_verify_nonce($_POST['vn'], 'sv')) {
        if (isset($_POST['cap'])) update_post_meta($pid, '_capacity', intval($_POST['cap']));
        
        if (isset($_POST['vs']) && is_array($_POST['vs'])) {
            $vehicle_data = [];
            foreach ($_POST['vs'] as $season => $data) {
                // Sanitize Rate
                $vehicle_data[$season]['rate_usd'] = isset($data['rate_usd']) ? floatval($data['rate_usd']) : 0;
                
                // Sanitize 3 Date Ranges
                for($i=1; $i<=3; $i++) {
                    $vehicle_data[$season]["d{$i}_start"] = isset($data["d{$i}_start"]) ? sanitize_text_field($data["d{$i}_start"]) : '';
                    $vehicle_data[$season]["d{$i}_end"]   = isset($data["d{$i}_end"]) ? sanitize_text_field($data["d{$i}_end"]) : '';
                }
            }
            update_post_meta($pid, '_vehicle_season_data', $vehicle_data);
        }
        
        // Vehicle tabs (Description, etc)
        foreach(['_veh_overview','_veh_why_choose','_veh_specs','_veh_ideal','_veh_includes'] as $f) {
            if (isset($_POST[$f])) update_post_meta($pid, $f, wp_kses_post($_POST[$f]));
        }
    }

    // 4. ENHANCED HOTEL SAVE WITH ALL NEW META DATA
    if (isset($_POST['hn']) && wp_verify_nonce($_POST['hn'], 'sh')) {
        if (isset($_POST['hs']) && is_array($_POST['hs'])) {
            $hotel_data = [];
            foreach ($_POST['hs'] as $season => $d) {
                $hotel_data[$season] = [
                    'pps' => isset($d['pps']) ? floatval($d['pps']) : 0,
                    'sgl' => isset($d['sgl']) ? floatval($d['sgl']) : 0,
                    'trp' => isset($d['trp']) ? floatval($d['trp']) : 0,
                    'd1_start' => isset($d['d1_start']) ? sanitize_text_field($d['d1_start']) : '',
                    'd1_end'   => isset($d['d1_end']) ? sanitize_text_field($d['d1_end']) : '',
                    'd2_start' => isset($d['d2_start']) ? sanitize_text_field($d['d2_start']) : '',
                    'd2_end'   => isset($d['d2_end']) ? sanitize_text_field($d['d2_end']) : '',
                    'd3_start' => isset($d['d3_start']) ? sanitize_text_field($d['d3_start']) : '',
                    'd3_end'   => isset($d['d3_end']) ? sanitize_text_field($d['d3_end']) : '',
                ];
            }
            update_post_meta($pid, '_season_data', $hotel_data);
        }
    }
    
    // 5. Save Facilities
    if (isset($_POST['facilities_nonce']) && wp_verify_nonce($_POST['facilities_nonce'], 'cts_facilities_nonce')) {
        $facilities = isset($_POST['hotel_facilities']) ? array_map('sanitize_text_field', $_POST['hotel_facilities']) : [];
        update_post_meta($pid, '_hotel_facilities', $facilities);
    }
    
    // 6. Save Area Info
    if (isset($_POST['area_info_nonce']) && wp_verify_nonce($_POST['area_info_nonce'], 'cts_area_info_nonce')) {
        if (isset($_POST['nearby_places'])) {
            $nearby_places = [];
            foreach ($_POST['nearby_places'] as $place) {
                if (!empty($place['place'])) {
                    $nearby_places[] = [
                        'place' => sanitize_text_field($place['place']),
                        'distance' => sanitize_text_field($place['distance'])
                    ];
                }
            }
            update_post_meta($pid, '_nearby_places', $nearby_places);
        }
        
        if (isset($_POST['closest_airports'])) {
            $airports = [];
            foreach ($_POST['closest_airports'] as $airport) {
                if (!empty($airport['airport'])) {
                    $airports[] = [
                        'airport' => sanitize_text_field($airport['airport']),
                        'distance' => sanitize_text_field($airport['distance'])
                    ];
                }
            }
            update_post_meta($pid, '_closest_airports', $airports);
        }
        
        if (isset($_POST['area_description'])) {
            update_post_meta($pid, '_area_description', sanitize_textarea_field($_POST['area_description']));
        }
    }
    
    // 7. Save Location
    if (isset($_POST['location_nonce']) && wp_verify_nonce($_POST['location_nonce'], 'cts_location_nonce')) {
        if (isset($_POST['location_code'])) {
            update_post_meta($pid, '_location_code', wp_kses_post($_POST['location_code']));
        }
        if (isset($_POST['coordinates'])) {
            update_post_meta($pid, '_coordinates', sanitize_text_field($_POST['coordinates']));
        }
        if (isset($_POST['address'])) {
            update_post_meta($pid, '_address', sanitize_textarea_field($_POST['address']));
        }
    }
    
    // 8. Save FAQ
    if (isset($_POST['faq_nonce']) && wp_verify_nonce($_POST['faq_nonce'], 'cts_faq_nonce')) {
        if (isset($_POST['faqs'])) {
            $faqs = [];
            foreach ($_POST['faqs'] as $faq) {
                if (!empty($faq['question'])) {
                    $faqs[] = [
                        'question' => sanitize_text_field($faq['question']),
                        'answer' => wp_kses_post($faq['answer'])
                    ];
                }
            }
            update_post_meta($pid, '_accommodation_faqs', $faqs);
        }
    }
    
    // 9. Save Gallery
    if (isset($_POST['accommodation_gallery'])) {
        update_post_meta($pid, '_accommodation_gallery_ids', sanitize_text_field($_POST['accommodation_gallery']));
    }
});

/* ==========================================================================
   8. FRONTEND DISPLAY FUNCTIONS FOR ACCOMMODATION DETAILS
   ========================================================================== */

// A. DISPLAY HOTEL FACILITIES
function cts_display_hotel_facilities($post_id) {
    $facilities = get_post_meta($post_id, '_hotel_facilities', true);
    if (empty($facilities) || !is_array($facilities)) return '';
    
    ob_start();
    ?>
    <div class="cts-facilities-section" style="margin: 30px 0; padding: 20px; background: #f9f9f9; border-radius: 8px;">
        <h3 style="color: #2c3e50; margin-top: 0; border-bottom: 2px solid #846429; padding-bottom: 10px;">Most popular facilities</h3>
        <div class="cts-facilities-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px; margin-top: 15px;">
            <?php 
            $displayed = [];
            foreach ($facilities as $key) {
                if (isset(CTS_FACILITIES_LIST[$key]) && !in_array($key, $displayed)) {
                    echo '<div class="cts-facility-item" style="display: flex; align-items: center; gap: 10px; padding: 10px; background: white; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
                    echo '<span style="color: #27ae60; font-weight: bold;">✓</span> ';
                    echo '<span>' . esc_html(CTS_FACILITIES_LIST[$key]) . '</span>';
                    
                    if (in_array($key, ['bbq_facilities', 'towels_sheets_extra', 'tour_local_culture', 'walking_tours', 'hiking', 'laundry', 'massage'])) {
                        echo ' <span style="background: #ff9900; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-left: auto;">Additional charge</span>';
                    }
                    
                    echo '</div>';
                    $displayed[] = $key;
                }
            }
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// B. DISPLAY AREA INFO
function cts_display_area_info($post_id) {
    $nearby = get_post_meta($post_id, '_nearby_places', true);
    $airports = get_post_meta($post_id, '_closest_airports', true);
    $description = get_post_meta($post_id, '_area_description', true);
    
    if (empty($nearby) && empty($airports) && empty($description)) return '';
    
    ob_start();
    ?>
    <div class="cts-area-info-section" style="margin: 30px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h3 style="color: #2c3e50; margin-top: 0; border-bottom: 2px solid #846429; padding-bottom: 10px;">Area info</h3>
        
        <?php if ($description): ?>
        <p class="area-description" style="font-size: 16px; color: #555; line-height: 1.6; margin-bottom: 20px;"><?php echo esc_html($description); ?></p>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 20px;">
            
            <?php if (!empty($nearby) && is_array($nearby)): ?>
            <div class="whats-nearby">
                <h4 style="color: #2c3e50; margin-bottom: 15px;">What's nearby</h4>
                <table class="cts-info-table" style="width: 100%; border-collapse: collapse;">
                    <tbody>
                        <?php foreach ($nearby as $place): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px; font-size: 15px;"><?php echo esc_html($place['place']); ?></td>
                            <td style="padding: 10px; text-align: right; color: #666; font-weight: bold;"><?php echo esc_html($place['distance']); ?> km</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($airports) && is_array($airports)): ?>
            <div class="closest-airports">
                <h4 style="color: #2c3e50; margin-bottom: 15px;">Closest airports</h4>
                <table class="cts-info-table" style="width: 100%; border-collapse: collapse;">
                    <tbody>
                        <?php foreach ($airports as $airport): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px; font-size: 15px;">✈️ <?php echo esc_html($airport['airport']); ?></td>
                            <td style="padding: 10px; text-align: right; color: #666; font-weight: bold;"><?php echo esc_html($airport['distance']); ?> km</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// C. DISPLAY LOCATION
function cts_display_location($post_id) {
    $map_code = get_post_meta($post_id, '_location_code', true);
    $coordinates = get_post_meta($post_id, '_coordinates', true);
    $address = get_post_meta($post_id, '_address', true);
    
    if (empty($map_code) && empty($address)) return '';
    
    ob_start();
    ?>
    <div class="cts-location-section" style="margin: 30px 0;">
        <h3 style="color: #2c3e50; margin-top: 0; border-bottom: 2px solid #846429; padding-bottom: 10px;">Location</h3>
        
        <?php if ($address): ?>
        <div class="location-address" style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px;">
            <p style="margin: 0 0 10px 0;"><strong style="color: #2c3e50;">Address:</strong> <?php echo esc_html($address); ?></p>
            <?php if ($coordinates): ?>
            <p style="margin: 0;"><strong style="color: #2c3e50;">Coordinates:</strong> <?php echo esc_html($coordinates); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($map_code): ?>
        <div class="location-map" style="margin-top: 20px;">
            <?php echo wp_kses($map_code, [
                'iframe' => [
                    'src' => [],
                    'width' => [],
                    'height' => [],
                    'style' => [],
                    'frameborder' => [],
                    'allowfullscreen' => [],
                    'loading' => []
                ]
            ]); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// D. DISPLAY FAQ
function cts_display_faq($post_id) {
    $faqs = get_post_meta($post_id, '_accommodation_faqs', true);
    if (empty($faqs) || !is_array($faqs)) return '';
    
    ob_start();
    ?>
    <div class="cts-faq-section" style="margin: 30px 0;">
        <h3 style="color: #2c3e50; margin-top: 0; border-bottom: 2px solid #846429; padding-bottom: 10px;">Frequently Asked Questions</h3>
        <div class="cts-faq-accordion" style="margin-top: 20px;">
            <?php foreach ($faqs as $index => $faq): ?>
            <div class="cts-faq-item" style="border: 1px solid #ddd; border-radius: 8px; margin-bottom: 10px; overflow: hidden;">
                <div class="cts-faq-question" style="padding: 15px; background: #f9f9f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                    <h4 style="margin: 0; font-size: 16px; color: #2c3e50;"><?php echo esc_html($faq['question']); ?></h4>
                    <span class="cts-faq-toggle" style="font-size: 20px; font-weight: bold; color: #846429;">+</span>
                </div>
                <div class="cts-faq-answer" style="padding: 0 15px; max-height: 0; overflow: hidden; transition: max-height 0.3s ease;">
                    <div style="padding: 15px 0; border-top: 1px solid #eee; color: #555; line-height: 1.6;">
                        <?php echo wp_kses_post(wpautop($faq['answer'])); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('.cts-faq-question').click(function() {
            var $item = $(this).closest('.cts-faq-item');
            var $answer = $item.find('.cts-faq-answer');
            var $toggle = $item.find('.cts-faq-toggle');
            
            if ($item.hasClass('active')) {
                $answer.css('max-height', '0');
                $toggle.text('+');
            } else {
                $answer.css('max-height', $answer[0].scrollHeight + 'px');
                $toggle.text('-');
            }
            
            $item.toggleClass('active');
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

// E. DISPLAY GALLERY
function cts_display_hotel_gallery($post_id) {
    $ids = get_post_meta($post_id, '_accommodation_gallery_ids', true);
    if (empty($ids)) return '';
    
    $id_array = explode(',', $ids);
    ob_start();
    ?>
    <div class="cts-hotel-gallery" style="margin: 30px 0;">
        <h3 style="color: #2c3e50; margin-top: 0; border-bottom: 2px solid #846429; padding-bottom: 10px;">Gallery</h3>
        <div class="cts-gallery-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
            <?php foreach ($id_array as $id): 
                if (empty($id)) continue;
                $full_url = wp_get_attachment_image_url($id, 'large');
                $thumb_url = wp_get_attachment_image_url($id, 'medium');
                if ($full_url):
            ?>
            <div class="cts-gallery-thumb" style="overflow: hidden; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); transition: transform 0.3s;">
                <a href="<?php echo esc_url($full_url); ?>" data-lightbox="hotel-gallery" style="display: block;">
                    <img src="<?php echo esc_url($thumb_url); ?>" alt="Gallery Image" style="width: 100%; height: 200px; object-fit: cover; transition: transform 0.3s;">
                </a>
            </div>
            <?php endif; endforeach; ?>
        </div>
    </div>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
    lightbox.option({
        'resizeDuration': 200,
        'wrapAround': true,
        'albumLabel': 'Image %1 of %2'
    });
    </script>
    <?php
    return ob_get_clean();
}

// F. SHORTCODE FOR FRONTEND DISPLAY
add_shortcode('cts_accommodation_details', 'cts_accommodation_details_shortcode');

function cts_accommodation_details_shortcode($atts) {
    $atts = shortcode_atts([
        'id' => get_the_ID(),
        'show_facilities' => 'yes',
        'show_area' => 'yes',
        'show_location' => 'yes',
        'show_faq' => 'yes',
        'show_gallery' => 'yes'
    ], $atts);
    
    $post_id = $atts['id'];
    $output = '';
    
    if ($atts['show_facilities'] === 'yes') {
        $output .= cts_display_hotel_facilities($post_id);
    }
    
    if ($atts['show_area'] === 'yes') {
        $output .= cts_display_area_info($post_id);
    }
    
    if ($atts['show_location'] === 'yes') {
        $output .= cts_display_location($post_id);
    }
    
    if ($atts['show_faq'] === 'yes') {
        $output .= cts_display_faq($post_id);
    }
    
    if ($atts['show_gallery'] === 'yes') {
        $output .= cts_display_hotel_gallery($post_id);
    }
    
    return $output;
}

/* ==========================================================================
   9. AJAX HANDLERS & CALCULATOR ENGINE (The Pricing Brain)
   ========================================================================== */

// --- A. THE CALCULATOR ENGINE ---
if (!class_exists('CTS_Pricing_Engine')) {
    class CTS_Pricing_Engine {
        
        public static function generate_quote($args) {
            $defaults = [
                'nationality' => 'non_resident', 
                'adults' => 2, 
                'children' => 0, 
                'vehicle_id' => 0,
                'itinerary_daily_plan' => [], 
                'tier_key' => 'hotel_mid_range',
                'tour_id' => 0
            ];
            $args = wp_parse_args($args, $defaults);
            
            $total = 0;
            $adults = intval($args['adults']);
            $children = intval($args['children']);
            $people = $adults + $children;
            
            if($people == 0) return ['total'=>0, 'adult_pps'=>0, 'child_pps'=>0, 'breakdown'=>[]];

            $breakdown = ['vehicle'=>0, 'accom'=>0, 'park'=>0, 'activities'=>0];

            // 1. VEHICLE COST
            $v_meta = get_post_meta($args['vehicle_id'], '_vehicle_season_data', true);
            $v_rate = (is_array($v_meta) && isset($v_meta['high']['rate_usd'])) ? floatval($v_meta['high']['rate_usd']) : 0;
            $days = count($args['itinerary_daily_plan']);
            $total_vehicle = $v_rate * $days;
            $total += $total_vehicle;
            $breakdown['vehicle'] = $total_vehicle;

            // 2. DAILY COSTS
            foreach ($args['itinerary_daily_plan'] as $day) {
                // A. Park Fees
                $dest_id = $day['destination_id'] ?? 0;
                if ($dest_id) {
                    $fee_adult = floatval(get_term_meta($dest_id, 'pf_high_adult', true));
                    $fee_child = floatval(get_term_meta($dest_id, 'pf_high_child', true));
                    $park_cost = ($fee_adult * $adults) + ($fee_child * $children);
                    
                    $total += $park_cost;
                    $breakdown['park'] += $park_cost;
                }

                // B. Hotel Cost
                $tier_key = $args['tier_key']; 
                $hid = 0;
                if(isset($day['raw'][$tier_key])) {
                    $raw = $day['raw'][$tier_key];
                    $hid = is_array($raw) ? ($raw[0] ?? 0) : $raw;
                }

                if ($hid) {
                    $h_meta = get_post_meta($hid, '_season_data', true);
                    $pps = 0; $sgl = 0; $trp = 0;
                    if(is_array($h_meta) && isset($h_meta['peak']['pps'])) {
                        $pps = floatval($h_meta['peak']['pps']);
                        $sgl = floatval($h_meta['peak']['sgl']);
                        $trp = floatval($h_meta['peak']['trp']);
                    }
                    
                    $accom_cost = 0;
                    if($adults == 1) $accom_cost += $sgl;
                    elseif ($adults == 3) $accom_cost += ($trp * 3);
                    else $accom_cost += ($pps * $adults);
                    
                    $accom_cost += (($pps * 0.5) * $children); 
                    
                    $total += $accom_cost;
                    $breakdown['accom'] += $accom_cost;
                }

                // C. ACTIVITY COST (NEW)
                // We access the 'activities' array passed in the raw data
                $acts = isset($day['raw']['activities']) ? $day['raw']['activities'] : [];
                if(!empty($acts)) {
                    foreach($acts as $act_id) {
                        $price = floatval(get_post_meta($act_id, '_activity_price', true));
                        $act_total = $price * $people; // Price is per person
                        $total += $act_total;
                        $breakdown['activities'] += $act_total;
                    }
                }
            }

            // 3. MARKUP (12%)
            $opts = get_option('cts_settings');
            $markup = isset($opts['comm']) ? floatval($opts['comm']) / 100 : 0.12;
            
            $total_with_markup = $total * (1 + $markup);
            $adult_pps = $total_with_markup / $people;
            
            return [
                'total' => round($total_with_markup, 2),
                'adult_pps' => round($adult_pps, 2),
                'child_pps' => round($adult_pps * 0.6, 2),
                'breakdown' => $breakdown
            ];
        }
    }
}

// --- B. AJAX: CALCULATE PRICE ---
add_action('wp_ajax_cts_calculate_frontend_price', 'cts_calculate_frontend_price');
add_action('wp_ajax_nopriv_cts_calculate_frontend_price', 'cts_calculate_frontend_price');

function cts_calculate_frontend_price() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    
    $pid = intval($_POST['post_id']);
    $adults = intval($_POST['adults']);
    $children = intval($_POST['children']);
    $tier = sanitize_text_field($_POST['tier_key']);
    $date = sanitize_text_field($_POST['start_date']);
    $nationality = sanitize_text_field($_POST['nationality'] ?? 'non_resident');
    
    // Collect custom hotel selections
    $custom_hotels = [];
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'custom_hotel_group') === 0) {
            $custom_hotels[$key] = sanitize_text_field($value);
        }
    }

    $itinerary = get_post_meta($pid, '_tour_itinerary_data', true);
    if (!$itinerary) { wp_send_json_error(['message' => 'Itinerary data missing']); return; }

    $v_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>1, 'fields'=>'ids']);
    $v_id = !empty($v_posts) ? $v_posts[0] : 0;

    // Build Plan (Includes Activities)
    $plan = [];
    foreach($itinerary as $day) {
        $raw_hotel = $day[$tier] ?? 0;
        $hid = is_array($raw_hotel) ? ($raw_hotel[0] ?? 0) : $raw_hotel;
        
        $plan[] = [
            'date' => $date, 
            'destination_id' => $day['destination_id'] ?? 0, 
            'raw' => [
                $tier => $hid,
                'activities' => $day['activities'] ?? [] // Pass Saved Activities to Calculator
            ]
        ];
    }

    // Run Main Calculation
    $res = CTS_Pricing_Engine::generate_quote([
        'nationality' => $nationality, 'adults' => $adults, 'children' => $children,
        'vehicle_id' => $v_id, 'itinerary_daily_plan' => $plan, 'tier_key' => $tier, 'tour_id' => $pid
    ]);

    // Generate Comparative Matrix
    ob_start();
    ?>
    <table style="width:100%; font-size:12px; border-collapse:collapse;">
        <tr style="background:#f0f0f1; text-align:left;">
            <th style="padding:8px;">Tier Option</th>
            <th style="padding:8px;">Total Price</th>
            <th style="padding:8px;">Hotels Used</th>
        </tr>
        <?php 
        $tiers = get_terms(['taxonomy'=>'accommodation_tier', 'hide_empty'=>false]);
        if($tiers && !is_wp_error($tiers)):
            foreach($tiers as $t):
                $t_slug = 'hotel_' . str_replace(['-', ' '], '_', strtolower($t->slug));
                $t_plan = [];
                $hotel_names = [];
                
                foreach($itinerary as $day_data) {
                    $raw = $day_data[$t_slug] ?? 0;
                    $hid = is_array($raw) ? ($raw[0] ?? 0) : $raw;
                    if($hid) $hotel_names[] = get_the_title($hid);
                    
                    $t_plan[] = [
                        'date'=>$date, 'destination_id'=>$day_data['destination_id']??0, 
                        'raw'=>[
                            $t_slug => $hid,
                            'activities' => $day_data['activities'] ?? [] // Keep activities consistent
                        ]
                    ];
                }
                
                $t_res = CTS_Pricing_Engine::generate_quote([
                    'nationality' => $nationality, 'adults' => $adults, 'children' => $children,
                    'vehicle_id' => $v_id, 'itinerary_daily_plan' => $t_plan, 'tier_key' => $t_slug, 'tour_id' => $pid
                ]);
                
                $style = ($t_slug === $tier) ? 'background:#e7f5ff; font-weight:bold;' : 'border-bottom:1px solid #eee;';
                $hotels_str = implode(', ', array_unique($hotel_names));
                if(strlen($hotels_str) > 40) $hotels_str = substr($hotels_str, 0, 40) . '...';
                
                if($t_res['total'] > 0): ?>
                <tr style="<?php echo $style; ?>">
                    <td style="padding:8px;"><?php echo esc_html($t->name); ?></td>
                    <td style="padding:8px;">$<?php echo number_format($t_res['total']); ?></td>
                    <td style="padding:8px; font-size:11px; color:#666;"><?php echo esc_html($hotels_str ?: 'N/A'); ?></td>
                </tr>
        <?php endif; endforeach; endif; ?>
    </table>
    <?php
    $matrix_html = ob_get_clean();

    // Generate PDF URL with custom hotels
    $pdf_args = [
        'tour_id' => $pid,
        'date' => $date,
        'adults' => $adults,
        'children' => $children,
        'total_price' => $res['total'],
        'adult_pps' => $res['adult_pps'],
        'child_pps' => $res['child_pps'],
        'tier' => $tier,
        'nationality' => $nationality,
        'custom_hotels' => json_encode($custom_hotels) // Add custom hotels
    ];
    
    $pdf_url = add_query_arg($pdf_args, home_url('/print/'));

    wp_send_json_success([
        'total_cost' => number_format($res['total'], 2), 
        'adult_cost' => number_format($res['adult_pps'], 2),
        'matrix_html'=> $matrix_html,
        'pdf_url'    => $pdf_url
    ]);
}

// --- C. AJAX: GET FRONTEND HOTELS ---
add_action('wp_ajax_cts_get_front_hotels', 'cts_get_front_hotels');
add_action('wp_ajax_nopriv_cts_get_front_hotels', 'cts_get_front_hotels');

function cts_get_front_hotels() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    $post_id = intval($_POST['post_id']);
    $tier = sanitize_text_field($_POST['tier_key']);
    $itinerary = get_post_meta($post_id, '_tour_itinerary_data', true);
    $days_count = intval(get_post_meta($post_id, '_tour_days', true));
    
    if (!$itinerary || $days_count < 1) { wp_send_json_success(['html' => '<p>No hotels found.</p>']); return; }
    
    $html = '<div class="cts-hotel-selector">';
    $groups = [];
    $current_group = null;

    for ($i = 1; $i <= $days_count; $i++) {
        if ($i == $days_count && $days_count > 1) continue; 
        $day_data = $itinerary[$i] ?? [];
        $dest_id = $day_data['destination_id'] ?? 0;
        $hotels = isset($day_data[$tier]) ? array_filter((array)$day_data[$tier]) : [];
        if (empty($hotels)) continue;

        if (!$current_group) {
            $current_group = ['start' => $i, 'end' => $i, 'dest' => $dest_id, 'hotels' => $hotels];
        } elseif ($current_group['dest'] == $dest_id) {
            $current_group['end'] = $i;
        } else {
            $groups[] = $current_group;
            $current_group = ['start' => $i, 'end' => $i, 'dest' => $dest_id, 'hotels' => $hotels];
        }
    }
    if ($current_group) $groups[] = $current_group;

    foreach ($groups as $grp) {
        $range_label = ($grp['start'] == $grp['end']) ? "Day " . $grp['start'] : "Days " . $grp['start'] . "–" . $grp['end'];
        $dest_name = get_term($grp['dest'])->name ?? 'Location';
        $group_key = $grp['start'] . '_' . $grp['end'];

        $html .= '<div class="cts-day-selection" style="margin-bottom:10px;">';
        $html .= '<label style="display:block;font-weight:bold; font-size:11px; margin-bottom:3px;">' . esc_html($range_label) . ': ' . esc_html($dest_name) . '</label>';
        $html .= '<select name="custom_hotel_group[' . esc_attr($group_key) . ']" style="width:100%; font-size:13px; padding:8px; border:1px solid #ddd; border-radius:4px;">';
        $html .= '<option value="">-- Standard Option --</option>';
        foreach ($grp['hotels'] as $hid) { 
            $html .= '<option value="' . esc_attr($hid) . '">' . esc_html(get_the_title($hid)) . '</option>'; 
        }
        $html .= '</select></div>';
    }
    $html .= '</div>';
    wp_send_json_success(['html' => $html]);
}
/* ==========================================================================
   10. CTS CONTROL PANEL (Settings & Configuration)
   ========================================================================== */
function cts_register_settings() {
    register_setting('cts_grp', 'cts_settings');
    
    // Top Level Menu with Icon
    add_menu_page(
        'CTS', 
        'CTS Settings', 
        'manage_options', 
        'cts-settings', 
        'cts_render_settings_page', 
        'dashicons-palmtree', // Safari Icon
        2 // Position (Top)
    );

    // Submenu for Settings
    add_submenu_page(
        'cts-settings',
        'System Settings',
        'Settings',
        'manage_options',
        'cts-settings',
        'cts_render_settings_page'
    );
}
add_action('admin_menu', 'cts_register_settings');

function cts_render_settings_page() {
    $opts = get_option('cts_settings', []);
    $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
    ?>
    <div class="wrap cts-admin-wrapper">
        <h1 class="wp-heading-inline">Custom Tour Booking System</h1>
        <hr class="wp-header-end">

        <style>
            .cts-admin-wrapper { font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; }
            .cts-nav-tabs { border-bottom: 1px solid #c3c4c7; margin-bottom: 20px; display: flex; gap: 5px; }
            .cts-nav-tab { text-decoration: none; color: #2c3e50; padding: 10px 20px; background: #e5e5e5; border-radius: 5px 5px 0 0; border: 1px solid #c3c4c7; border-bottom: none; font-weight: 500; transition: 0.2s; display: flex; align-items: center; gap: 8px; }
            .cts-nav-tab.active { background: #fff; border-bottom: 1px solid #fff; margin-bottom: -1px; color: #846429; font-weight: bold; }
            .cts-nav-tab .dashicons { font-size: 18px; width: 18px; height: 18px; }
            .cts-card { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 25px; max-width: 900px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 20px; }
            .cts-card h3 { margin-top: 0; padding-bottom: 15px; border-bottom: 1px solid #f0f0f1; color: #2c3e50; font-size: 1.2em; display: flex; align-items: center; gap: 10px; }
            .form-table th { width: 220px; color: #555; }
            .cts-col-row { display: flex; align-items: center; gap: 10px; }
            .cts-logo-preview { max-width: 150px; max-height: 80px; display: block; margin-top: 10px; border: 1px dashed #ccc; padding: 5px; background: #fafafa; }
            .button-primary { background: #846429 !important; border-color: #846429 !important; transition: 0.3s !important; }
            .button-primary:hover { background: #2c3e50 !important; border-color: #2c3e50 !important; }
        </style>

        <div class="cts-nav-tabs">
            <a href="?page=cts-settings&tab=general" class="cts-nav-tab <?php echo $tab=='general'?'active':''; ?>">
                <span class="dashicons dashicons-admin-home"></span> General & Contact
            </a>
            <a href="?page=cts-settings&tab=branding" class="cts-nav-tab <?php echo $tab=='branding'?'active':''; ?>">
                <span class="dashicons dashicons-art"></span> Branding & Styling
            </a>
            <a href="?page=cts-settings&tab=finance" class="cts-nav-tab <?php echo $tab=='finance'?'active':''; ?>">
                <span class="dashicons dashicons-money-alt"></span> Finance & Legal
            </a>
            <a href="?page=cts-settings&tab=integrations" class="cts-nav-tab <?php echo $tab=='integrations'?'active':''; ?>">
                <span class="dashicons dashicons-share"></span> Integrations
            </a>
        </div>

        <form method="post" action="options.php" enctype="multipart/form-data">
            <?php settings_fields('cts_grp'); ?>

            <div style="display:<?php echo $tab=='general'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-id"></span> Company Identity</h3>
                    <table class="form-table">
                        <tr><th>Company Name</th><td><input type="text" name="cts_settings[company_name]" value="<?php echo esc_attr($opts['company_name'] ?? ''); ?>" class="regular-text" placeholder="e.g. xyz Tours & Travel"></td></tr>
                        <tr><th>Tagline / Slogan</th><td><input type="text" name="cts_settings[slogan]" value="<?php echo esc_attr($opts['slogan'] ?? ''); ?>" class="regular-text" placeholder="e.g. Experience the Wild"></td></tr>
                        <tr><th>Admin Email</th><td><input type="email" name="cts_settings[email]" value="<?php echo esc_attr($opts['email'] ?? get_option('admin_email')); ?>" class="regular-text"><p class="description">Used for sending quotes and receiving notifications.</p></td></tr>
                        <tr><th>Phone Number</th><td><input type="text" name="cts_settings[phone]" value="<?php echo esc_attr($opts['phone'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Physical Address</th><td><textarea name="cts_settings[address]" rows="3" class="large-text"><?php echo esc_textarea($opts['address'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
                
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-networking"></span> Social Media Links</h3>
                    <table class="form-table">
                        <tr><th>Facebook URL</th><td><input type="url" name="cts_settings[fb]" value="<?php echo esc_attr($opts['fb'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Instagram URL</th><td><input type="url" name="cts_settings[ig]" value="<?php echo esc_attr($opts['ig'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>TripAdvisor URL</th><td><input type="url" name="cts_settings[tripadvisor]" value="<?php echo esc_attr($opts['tripadvisor'] ?? ''); ?>" class="regular-text"></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='branding'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-format-image"></span> Logos & Colors</h3>
                    <p class="description">These settings affect your PDF Invoices, Vouchers, and User Dashboard.</p>
                    <table class="form-table">
                        <tr>
                            <th>Company Logo</th>
                            <td>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <input type="text" name="cts_settings[logo]" id="cts_logo_url" value="<?php echo esc_attr($opts['logo'] ?? ''); ?>" class="regular-text">
                                    <button type="button" class="button" id="cts_upload_logo_btn">Select Image</button>
                                </div>
                                <?php if(!empty($opts['logo'])): ?>
                                    <img src="<?php echo esc_url($opts['logo']); ?>" class="cts-logo-preview" id="cts_logo_preview">
                                <?php else: ?>
                                    <img src="" class="cts-logo-preview" id="cts_logo_preview" style="display:none;">
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Primary Color</th>
                            <td>
                                <input type="text" name="cts_settings[primary_color]" value="<?php echo esc_attr($opts['primary_color'] ?? '#846429'); ?>" class="cts-color-field" data-default-color="#846429">
                                <p class="description">Used for Buttons, Highlights, and Accents.</p>
                            </td>
                        </tr>
                        <tr>
                            <th>Secondary Color</th>
                            <td>
                                <input type="text" name="cts_settings[secondary_color]" value="<?php echo esc_attr($opts['secondary_color'] ?? '#2c3e50'); ?>" class="cts-color-field" data-default-color="#2c3e50">
                                <p class="description">Used for Headers, Footers, and Dark text.</p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-editor-textcolor"></span> Typography</h3>
                    <table class="form-table">
                        <tr>
                            <th>Heading Font</th>
                            <td>
                                <select name="cts_settings[heading_font]">
                                    <?php 
                                    $fonts = ['Playfair Display', 'Merriweather', 'Oswald', 'Roboto Slab', 'Montserrat'];
                                    foreach($fonts as $f) echo '<option value="'.$f.'" '.selected($opts['heading_font']??'Playfair Display', $f, false).'>'.$f.'</option>';
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Body Font</th>
                            <td>
                                <select name="cts_settings[body_font]">
                                    <?php 
                                    $b_fonts = ['Lato', 'Open Sans', 'Roboto', 'Helvetica Neue', 'Poppins'];
                                    foreach($b_fonts as $f) echo '<option value="'.$f.'" '.selected($opts['body_font']??'Lato', $f, false).'>'.$f.'</option>';
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Heading Base Size</th>
                            <td>
                                <input type="text" name="cts_settings[heading_size]" value="<?php echo esc_attr($opts['heading_size'] ?? '32px'); ?>" class="small-text"> 
                                <span class="description">e.g. 32px or 2.5rem</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Body Text Size</th>
                            <td>
                                <input type="text" name="cts_settings[body_size]" value="<?php echo esc_attr($opts['body_size'] ?? '16px'); ?>" class="small-text">
                                <span class="description">e.g. 16px or 1rem</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='finance'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-bank"></span> Financial Settings</h3>
                    <table class="form-table">
                        <tr><th>Currency Symbol</th><td><input type="text" name="cts_settings[currency_symbol]" value="<?php echo esc_attr($opts['currency_symbol'] ?? '$'); ?>" class="small-text"></td></tr>
                        <tr><th>Default Markup (%)</th><td><input type="number" name="cts_settings[comm]" value="<?php echo esc_attr($opts['comm'] ?? '12'); ?>" step="0.1" class="small-text"></td></tr>
                        <tr><th>Bank Account Details</th><td><textarea name="cts_settings[pay_details]" rows="5" class="large-text" placeholder="Bank Name: &#10;Account No: &#10;Swift Code:"><?php echo esc_textarea($opts['pay_details'] ?? ''); ?></textarea><p class="description">Appears on Invoices.</p></td></tr>
                    </table>
                </div>
                <h3><span class="dashicons dashicons-shield"></span> PesaPal Integration (v3.0)</h3>
<table class="form-table">
    <tr>
        <th>Environment</th>
        <td>
            <select name="cts_settings[pesapal_env]">
                <option value="sandbox" <?php selected($opts['pesapal_env'] ?? 'sandbox', 'sandbox'); ?>>Sandbox (Testing)</option>
                <option value="live" <?php selected($opts['pesapal_env'] ?? 'sandbox', 'live'); ?>>Live (Production)</option>
            </select>
        </td>
    </tr>
    <tr>
        <th>Consumer Key</th>
        <td><input type="text" name="cts_settings[pesapal_key]" value="<?php echo esc_attr($opts['pesapal_key'] ?? ''); ?>" class="regular-text"></td>
    </tr>
    <tr>
        <th>Consumer Secret</th>
        <td><input type="password" name="cts_settings[pesapal_secret]" value="<?php echo esc_attr($opts['pesapal_secret'] ?? ''); ?>" class="regular-text"></td>
    </tr>
    <tr>
        <th>IPN ID</th>
        <td>
            <input type="text" name="cts_settings[pesapal_ipn_id]" value="<?php echo esc_attr($opts['pesapal_ipn_id'] ?? ''); ?>" class="regular-text">
            <p class="description">Register your IPN URL first to get this ID. <a href="#" id="cts_reg_ipn">Register IPN Now</a></p>
            <div id="cts_ipn_msg"></div>
        </td>
    </tr>
</table>
<script>
jQuery('#cts_reg_ipn').click(function(e){
    e.preventDefault();
    jQuery(this).text('Registering...');
    jQuery.post(ajaxurl, {action:'cts_register_pesapal_ipn'}, function(res){
        if(res.success) { 
            jQuery('input[name="cts_settings[pesapal_ipn_id]"]').val(res.data.ipn_id); 
            jQuery('#cts_ipn_msg').css('color','green').text('Success! IPN ID Saved. Click "Save Changes" below.');
        } else {
            jQuery('#cts_ipn_msg').css('color','red').text('Error: ' + res.data.message);
        }
    });
});
</script>

                <div class="cts-card">
                    <h3><span class="dashicons dashicons-gavel"></span> Legal & Terms</h3>
                    <table class="form-table">
                        <tr><th>Payment Terms</th><td><textarea name="cts_settings[pay_terms]" rows="4" class="large-text"><?php echo esc_textarea($opts['pay_terms'] ?? ''); ?></textarea></td></tr>
                        <tr><th>Cancellation Policy</th><td><textarea name="cts_settings[cancel_policy]" rows="4" class="large-text"><?php echo esc_textarea($opts['cancel_policy'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='integrations'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3><span class="dashicons dashicons-whatsapp"></span> WhatsApp Automation (Twilio)</h3>
                    <p class="description">Enter your Twilio API credentials to send automated WhatsApp itineraries to clients.</p>
                    <table class="form-table">
                        <tr><th>Account SID</th><td><input type="text" name="cts_settings[twilio_sid]" value="<?php echo esc_attr($opts['twilio_sid'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Auth Token</th><td><input type="password" name="cts_settings[twilio_token]" value="<?php echo esc_attr($opts['twilio_token'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Sender Number</th><td><input type="text" name="cts_settings[twilio_phone]" value="<?php echo esc_attr($opts['twilio_phone'] ?? ''); ?>" class="regular-text" placeholder="+1..."></td></tr>
                    </table>
                </div>
                
                <div class="notice notice-info" style="margin-top:20px; border-left-color:#846429;">
                    <p><strong>Need Help?</strong> Contact <a href="mailto:jskenyacomputersltd@gmail.com">jskenyacomputersltd@gmail.com</a> for API integration assistance.</p>
                </div>
            </div>

            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button button-primary button-hero" value="Save Changes">
            </p>
        </form>
        
        <div style="margin-top:40px; border-top:1px solid #ccc; padding-top:20px;">
            <h3>🚀 Quick Setup Actions</h3>
            <a href="<?php echo admin_url('admin.php?page=cts-settings&cts_setup_pages=1'); ?>" class="button" onclick="return confirm('Create default pages now?');">Import Demo Pages</a>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($){
        // Init Color Picker
        $('.cts-color-field').wpColorPicker();

        // Media Uploader Logic
        $('#cts_upload_logo_btn').click(function(e) {
            e.preventDefault();
            var image = wp.media({ 
                title: 'Upload Company Logo',
                multiple: false
            }).open().on('select', function(e){
                var uploaded_image = image.state().get('selection').first();
                var image_url = uploaded_image.toJSON().url;
                $('#cts_logo_url').val(image_url);
                $('#cts_logo_preview').attr('src', image_url).show();
            });
        });
    });
    </script>
    <?php
}
/* ==========================================================================
   11. PRINT ITINERARY TEMPLATE HOOK (Fixed Path & Validation)
   ========================================================================== */
add_action('template_redirect', function() {
    // Check for our print trigger
    if (isset($_GET['cts_print']) && $_GET['cts_print'] == '1') {
        
        // 1. FIX PATH: Use the Plugin Directory, NOT the Theme Directory
        $base_path = defined('CTS_PLUGIN_PATH') ? CTS_PLUGIN_PATH : plugin_dir_path(__FILE__);
        $path = $base_path . 'templates/print-itinerary.php';

        if (file_exists($path)) { 
            // 2. LOAD TEMPLATE
            include($path); 
            exit; // Stop WordPress from loading the theme headers/footers
        } else { 
            // Debugging output to help you see if the file is missing
            wp_die("Error: Print template not found.<br>Looking in: " . esc_html($path)); 
        }
    }
}, 1);

/* ==========================================================================
   12. BULK RATE MANAGER (Manage All Hotels on One Screen)
   ========================================================================== */
add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=accommodation', 
        'Bulk Rate Manager', 
        'Bulk Rate Manager', 
        'manage_options', 
        'cts-bulk-rates', 
        'cts_render_bulk_rates_page'
    );
});

function cts_render_bulk_rates_page() {
    // 1. Handle Saving
    if (isset($_POST['cts_bulk_save']) && check_admin_referer('cts_bulk_nonce')) {
        $season = isset($_POST['active_season']) ? sanitize_text_field($_POST['active_season']) : 'peak';
        $count = 0;
        
        if (isset($_POST['hotels']) && is_array($_POST['hotels'])) {
            foreach ($_POST['hotels'] as $pid => $data) {
                $pid = intval($pid);
                if (!$pid) continue;
                
                // Get existing data to avoid wiping other seasons
                $current_meta = get_post_meta($pid, '_season_data', true);
                if (!is_array($current_meta)) $current_meta = [];
                
                // Update only the current season's data
                $current_meta[$season] = [
                    'pps'      => isset($data['pps']) ? floatval($data['pps']) : 0,
                    'sgl'      => isset($data['sgl']) ? floatval($data['sgl']) : 0,
                    'trp'      => isset($data['trp']) ? floatval($data['trp']) : 0,
                    'd1_start' => isset($data['d1_start']) ? sanitize_text_field($data['d1_start']) : '',
                    'd1_end'   => isset($data['d1_end']) ? sanitize_text_field($data['d1_end']) : '',
                    'd2_start' => isset($data['d2_start']) ? sanitize_text_field($data['d2_start']) : '',
                    'd2_end'   => isset($data['d2_end']) ? sanitize_text_field($data['d2_end']) : '',
                ];
                
                update_post_meta($pid, '_season_data', $current_meta);
                $count++;
            }
            echo '<div class="notice notice-success is-dismissible"><p>Successfully updated ' . $count . ' hotels for ' . esc_html(ucfirst($season)) . ' season.</p></div>';
        }
    }

    // 2. Setup View
    $active_season = isset($_GET['season']) ? sanitize_text_field($_GET['season']) : 'peak';
    $seasons = ['peak' => 'Peak Season', 'mid' => 'Mid Season', 'green' => 'Green Season'];
    $hotels = get_posts([
        'post_type' => 'accommodation', 
        'numberposts' => -1, 
        'post_status' => 'publish', 
        'orderby' => 'title', 
        'order' => 'ASC'
    ]);
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-building"></span> Bulk Rate Manager</h1>
        <p>Manage rates and dates for all accommodations in one place.</p>
        
        <h2 class="nav-tab-wrapper">
            <?php foreach($seasons as $key => $label): ?>
                <a href="?post_type=accommodation&page=cts-bulk-rates&season=<?php echo esc_attr($key); ?>" class="nav-tab <?php echo ($active_season == $key) ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <form method="post" action="">
            <?php wp_nonce_field('cts_bulk_nonce'); ?>
            <input type="hidden" name="active_season" value="<?php echo esc_attr($active_season); ?>">
            
            <div style="background:#fff; padding:15px; margin:15px 0; border:1px solid #ccd0d4; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <strong>Pro Tip:</strong> Enter dates for the first hotel, then click 
                    <button type="button" class="button" id="cts-copy-dates">⬇ Copy Dates to All</button>
                </div>
                <?php submit_button('Save All Changes', 'primary', 'cts_bulk_save', false); ?>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:200px;">Hotel Name</th>
                        <th>Date Range 1</th>
                        <th>Date Range 2 (Optional)</th>
                        <th style="width:80px;">PPS ($)</th>
                        <th style="width:80px;">SGL ($)</th>
                        <th style="width:80px;">TRP ($)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($hotels as $hotel): 
                        $pid = $hotel->ID;
                        $meta = get_post_meta($pid, '_season_data', true);
                        $d = isset($meta[$active_season]) ? $meta[$active_season] : [];
                    ?>
                    <tr class="cts-hotel-row">
                        <td><strong><?php echo esc_html($hotel->post_title); ?></strong><br><small>ID: <?php echo $pid; ?></small></td>
                        
                        <td>
                            <div style="display:flex; gap:5px; align-items:center;">
                                <input type="date" class="d1_start" name="hotels[<?php echo $pid; ?>][d1_start]" value="<?php echo esc_attr($d['d1_start'] ?? ''); ?>" style="width:130px;">
                                <span>to</span>
                                <input type="date" class="d1_end" name="hotels[<?php echo $pid; ?>][d1_end]" value="<?php echo esc_attr($d['d1_end'] ?? ''); ?>" style="width:130px;">
                            </div>
                        </td>

                        <td>
                            <div style="display:flex; gap:5px; align-items:center;">
                                <input type="date" class="d2_start" name="hotels[<?php echo $pid; ?>][d2_start]" value="<?php echo esc_attr($d['d2_start'] ?? ''); ?>" style="width:130px;">
                                <span>to</span>
                                <input type="date" class="d2_end" name="hotels[<?php echo $pid; ?>][d2_end]" value="<?php echo esc_attr($d['d2_end'] ?? ''); ?>" style="width:130px;">
                            </div>
                        </td>

                        <td><input type="number" name="hotels[<?php echo $pid; ?>][pps]" value="<?php echo esc_attr($d['pps'] ?? ''); ?>" step="0.01" style="width:70px;"></td>
                        <td><input type="number" name="hotels[<?php echo $pid; ?>][sgl]" value="<?php echo esc_attr($d['sgl'] ?? ''); ?>" step="0.01" style="width:70px;"></td>
                        <td><input type="number" name="hotels[<?php echo $pid; ?>][trp]" value="<?php echo esc_attr($d['trp'] ?? ''); ?>" step="0.01" style="width:70px;"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <p style="margin-top:20px;">
                <?php submit_button('Save All Changes', 'primary', 'cts_bulk_save', false); ?>
            </p>
        </form>
    </div>

    <script>
    jQuery(document).ready(function($){
        // "Copy Dates to All" Logic
        $('#cts-copy-dates').click(function(){
            if(!confirm('This will copy the Date Ranges from the FIRST hotel to ALL other hotels in the list. Proceed?')) return;
            
            // Get values from first row
            var firstRow = $('.cts-hotel-row').first();
            var d1_s = firstRow.find('.d1_start').val();
            var d1_e = firstRow.find('.d1_end').val();
            var d2_s = firstRow.find('.d2_start').val();
            var d2_e = firstRow.find('.d2_end').val();
            
            // Apply to all other rows
            $('.cts-hotel-row').each(function(){
                $(this).find('.d1_start').val(d1_s);
                $(this).find('.d1_end').val(d1_e);
                $(this).find('.d2_start').val(d2_s);
                $(this).find('.d2_end').val(d2_e);
            });
        });
    });
    </script>
    <?php
}

/* ==========================================================================
   13. EXCEL/CSV RATE IMPORTER (With Description)
   ========================================================================== */
add_action('admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=accommodation', 
        'Import Rates via CSV', 
        'Import Rates', 
        'manage_options', 
        'cts-rate-importer', 
        'cts_render_importer_page'
    );
});

function cts_render_importer_page() {
    // 1. HANDLE UPLOAD
    if (isset($_POST['cts_import_csv']) && check_admin_referer('cts_import_nonce')) {
        if (!empty($_FILES['csv_file']['tmp_name']) && isset($_FILES['csv_file']['type'])) {
            // Validate file type
            $file_type = wp_check_filetype($_FILES['csv_file']['name'], ['csv' => 'text/csv']);
            if ($file_type['ext'] !== 'csv') {
                echo '<div class="notice notice-error is-dismissible"><p>Invalid file type. Please upload a CSV file.</p></div>';
            } else {
                // Allow PHP to detect Mac/Excel line endings
                ini_set('auto_detect_line_endings', true);
                set_time_limit(0); 

                $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
                if ($handle === false) {
                    echo '<div class="notice notice-error is-dismissible"><p>Cannot open CSV file.</p></div>';
                } else {
                    $row_count = 0;
                    $new_hotels = 0;
                    $updated_hotels = 0;
                    $rates_updated = 0;

                    echo '<div class="wrap"><div class="card" style="padding:20px; margin-bottom:20px;"><h3>Import Progress</h3><ul>';

                    $max_rows = 1000; // Prevent infinite loops
                    while (($data = fgetcsv($handle, 2000, ",")) !== FALSE && $row_count < $max_rows) {
                        // Skip empty rows
                        if (empty($data[0])) {
                            $row_count++;
                            continue;
                        }
                        
                        // Skip Header
                        if ($row_count === 0 && (strtolower($data[0]) === 'hotel name' || strtolower($data[0]) === 'hotel_name')) {
                            $row_count++;
                            continue;
                        }

                        // MAP COLUMNS (Now including Description at index 9)
                        // 0: Name | 1: Destination | 2: Tier | 3: Season | 4: Start | 5: End | 6: PPS | 7: SGL | 8: TRP | 9: Desc
                        $name       = isset($data[0]) ? sanitize_text_field(trim($data[0])) : '';
                        $dest_name  = isset($data[1]) ? sanitize_text_field(trim($data[1])) : '';
                        $tier_name  = isset($data[2]) ? sanitize_text_field(trim($data[2])) : ''; 
                        $season     = isset($data[3]) ? strtolower(sanitize_text_field(trim($data[3]))) : ''; 
                        $d1_start   = isset($data[4]) ? sanitize_text_field(trim($data[4])) : '';
                        $d1_end     = isset($data[5]) ? sanitize_text_field(trim($data[5])) : '';
                        $pps        = isset($data[6]) ? floatval(trim($data[6])) : 0;
                        $sgl        = isset($data[7]) ? floatval(trim($data[7])) : 0;
                        $trp        = isset($data[8]) ? floatval(trim($data[8])) : 0;
                        $desc       = isset($data[9]) ? wp_kses_post(trim($data[9])) : ''; // NEW: Description

                        if (empty($name)) {
                            $row_count++;
                            continue;
                        }

                        // 1. FIND OR CREATE HOTEL
                        $hotel = get_page_by_title($name, OBJECT, 'accommodation');
                        
                        if (!$hotel) {
                            // Create New Hotel with Description
                            $hotel_id = wp_insert_post([
                                'post_title'   => $name,
                                'post_content' => $desc, // Save Description
                                'post_type'    => 'accommodation',
                                'post_status'  => 'publish'
                            ]);
                            if (!is_wp_error($hotel_id)) {
                                $new_hotels++;
                            }
                        } else {
                            $hotel_id = $hotel->ID;
                            // Update Description if provided in CSV
                            if (!empty($desc)) {
                                wp_update_post([
                                    'ID'           => $hotel_id,
                                    'post_content' => $desc
                                ]);
                            }
                            $updated_hotels++;
                        }

                        if (is_wp_error($hotel_id) || !$hotel_id) {
                            $row_count++;
                            continue;
                        }

                        // 2. SET DESTINATION
                        if ($dest_name) {
                            $term = term_exists($dest_name, 'destination');
                            if (!$term) {
                                $term = wp_insert_term($dest_name, 'destination');
                            }
                            if (!is_wp_error($term)) {
                                $term_id = is_array($term) ? $term['term_id'] : $term;
                                wp_set_object_terms($hotel_id, (int)$term_id, 'destination', false);
                            }
                        }

                        // 3. SET TIER
                        if ($tier_name) {
                            $tier_term = term_exists($tier_name, 'accommodation_tier');
                            if (!$tier_term) {
                                $tier_term = wp_insert_term($tier_name, 'accommodation_tier');
                            }
                            if (!is_wp_error($tier_term)) {
                                $tier_id = is_array($tier_term) ? $tier_term['term_id'] : $tier_term;
                                wp_set_object_terms($hotel_id, (int)$tier_id, 'accommodation_tier', false);
                            }
                        }

                        // 4. UPDATE RATES & DATES
                        if (in_array($season, ['peak', 'mid', 'green'])) {
                            $meta = get_post_meta($hotel_id, '_season_data', true);
                            if (!is_array($meta)) $meta = [];

                            $meta[$season] = [
                                'pps'      => $pps,
                                'sgl'      => $sgl,
                                'trp'      => $trp,
                                'd1_start' => (!empty($d1_start)) ? date('Y-m-d', strtotime($d1_start)) : ($meta[$season]['d1_start'] ?? ''),
                                'd1_end'   => (!empty($d1_end)) ? date('Y-m-d', strtotime($d1_end)) : ($meta[$season]['d1_end'] ?? ''),
                                'd2_start' => $meta[$season]['d2_start'] ?? '', 
                                'd2_end'   => $meta[$season]['d2_end'] ?? ''
                            ];
                            update_post_meta($hotel_id, '_season_data', $meta);
                            $rates_updated++;
                        }
                        
                        $row_count++;
                    }
                    fclose($handle);
                    
                    echo '</ul>';
                    echo '<p><strong>Summary:</strong> Processed ' . $row_count . ' rows.</p>';
                    echo '<p style="color:green;">Created ' . $new_hotels . ' new hotels.</p>';
                    echo '<p style="color:blue;">Updated ' . $updated_hotels . ' existing hotels (Description updated if provided).</p>';
                    echo '<p style="color:#d63638;">Updated Rates for ' . $rates_updated . ' rows.</p>';
                    echo '</div></div>';
                }
            }
        } else {
            echo '<div class="notice notice-error is-dismissible"><p>Please select a CSV file to upload.</p></div>';
        }
    }
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-upload"></span> Import Rates</h1>
        <div class="card" style="max-width: 600px; padding: 20px; margin-top: 20px;">
            <p>Upload a <strong>.CSV</strong> file. <br><em>Note: This tool creates Hotels, Destinations, and Tiers automatically.</em></p>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('cts_import_nonce'); ?>
                <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                <p class="description" style="margin: 15px 0;">
                    <strong>Required Column Order:</strong><br>
                    1. Hotel Name<br>
                    2. Destination<br>
                    3. Tier<br>
                    4. Season (peak, mid, green)<br>
                    5. Start Date<br>
                    6. End Date<br>
                    7. PPS Rate<br>
                    8. Single Rate<br>
                    9. Triple Rate<br>
                    <strong>10. Description (New!)</strong>
                </p>
                <?php submit_button('Run Importer', 'primary', 'cts_import_csv'); ?>
            </form>
        </div>
    </div>
    <?php
}

/* ==========================================================================
   14. LEAD MANAGEMENT (Auto-Send Email & WhatsApp)
   ========================================================================== */
// 1. Register "Leads" Post Type
add_action('init', function() {
    register_post_type('lead', [
        'labels' => [
            'name' => 'Download Leads', 
            'singular_name' => 'Lead',
            'menu_name' => 'Leads / Downloads'
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 26,
        'menu_icon' => 'dashicons-groups',
        'supports' => ['title', 'custom-fields'],
        'capabilities' => [
            'create_posts' => false,
            'edit_posts' => 'manage_options',
            'delete_posts' => 'manage_options'
        ],
        'map_meta_cap' => true
    ]);
});

// 2. Add Columns to Admin List
add_filter('manage_lead_posts_columns', function($cols) {
    return [
        'cb' => '<input type="checkbox" />',
        'title' => 'Name', 
        'email' => 'Email', 
        'phone' => 'Phone', 
        'tour' => 'Tour', 
        'date' => 'Date'
    ];
});

add_action('manage_lead_posts_custom_column', function($col, $id) {
    switch($col) {
        case 'email':
            echo esc_html(get_post_meta($id, '_lead_email', true));
            break;
        case 'phone':
            echo esc_html(get_post_meta($id, '_lead_phone', true));
            break;
        case 'tour':
            echo esc_html(get_post_meta($id, '_lead_tour', true));
            break;
    }
}, 10, 2);

// 3. AJAX Handler to Save Lead & Send Messages
add_action('wp_ajax_cts_save_lead', 'cts_save_lead');
add_action('wp_ajax_nopriv_cts_save_lead', 'cts_save_lead');

function cts_save_lead() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    
    $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $tour = isset($_POST['tour_name']) ? sanitize_text_field($_POST['tour_name']) : '';
    $pdf_link = isset($_POST['pdf_url']) ? esc_url_raw($_POST['pdf_url']) : '';
    
    if(!$email || !$name) { 
        wp_send_json_error(['message' => 'Missing details']); 
        return;
    }

    // A. SAVE LEAD TO DB
    $lead_id = wp_insert_post([
        'post_title' => $name . ' - ' . $tour,
        'post_type' => 'lead',
        'post_status' => 'publish'
    ]);
    
    if (is_wp_error($lead_id)) {
        wp_send_json_error(['message' => 'Failed to save lead']);
        return;
    }
    
    update_post_meta($lead_id, '_lead_email', $email);
    update_post_meta($lead_id, '_lead_phone', $phone);
    update_post_meta($lead_id, '_lead_tour', $tour);
    
    $opts = get_option('cts_settings', []);
    $company = isset($opts['company_name']) ? $opts['company_name'] : 'Safari Team';
    $sender = isset($opts['email']) ? $opts['email'] : get_bloginfo('admin_email');

    // B. SEND EMAIL TO CLIENT
    $subject = "Your Safari Itinerary: $tour";
    $headers = ['Content-Type: text/html; charset=UTF-8', "From: $company <$sender>"];
    $message = "
    <html><body>
        <h3>Jambo $name!</h3>
        <p>Thank you for inquiring about <strong>$tour</strong>.</p>
        <p>You can download your detailed itinerary PDF using the link below:</p>
        <p><a href='$pdf_link' style='background:#d63638; color:#fff; padding:10px 20px; text-decoration:none; border-radius:4px;'>Download Itinerary PDF</a></p>
        <p>Or copy this link: <br> $pdf_link</p>
        <p>We will be in touch shortly to finalize your booking.</p>
        <p>Best Regards,<br>$company</p>
    </body></html>
    ";
    
    wp_mail($email, $subject, $message, $headers);

    // C. SEND WHATSAPP TO CLIENT (VIA TWILIO)
    if (!empty($opts['twilio_sid']) && !empty($opts['twilio_token']) && !empty($phone)) {
        $sid    = $opts['twilio_sid'];
        $token  = $opts['twilio_token'];
        $from   = isset($opts['twilio_phone']) ? $opts['twilio_phone'] : '';
        
        if ($from && $sid && $token) {
            // Ensure numbers have "whatsapp:" prefix
            $to_wa = "whatsapp:" . $phone;
            if(strpos($from, 'whatsapp:') === false) $from = "whatsapp:" . $from;

            $wa_body = "Jambo $name! 🐘\nHere is your requested itinerary for *$tour*.\n\nDownload PDF: $pdf_link\n\n- $company";

            $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
            $data = ['From' => $from, 'To' => $to_wa, 'Body' => $wa_body];
            
            $post = http_build_query($data);
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_exec($ch);
            curl_close($ch);
        }
    }

    // D. NOTIFY ADMIN
    $admin_msg = "New Lead:\nName: $name\nPhone: $phone\nEmail: $email\nTour: $tour\nLink: $pdf_link";
    wp_mail($sender, "New Lead: $name", $admin_msg);

    wp_send_json_success(['message' => 'Sent']);
}

/* ==========================================================================
   15. MODERN USER DASHBOARD & DOCUMENT HANDLER
   ========================================================================== */

// A. DOCUMENT LISTENER (Handles URL requests for Docs)
add_action('template_redirect', 'cts_document_handler');
function cts_document_handler() {
    if (isset($_GET['cts_doc_type'])) {
        $base_path = defined('CTS_PLUGIN_PATH') ? CTS_PLUGIN_PATH : plugin_dir_path(__FILE__);
        $template_path = $base_path . 'templates/print-itinerary.php';
        
        if (!file_exists($template_path)) {
            $template_path = get_template_directory() . '/templates/print-itinerary.php';
        }

        if (file_exists($template_path)) {
            if(isset($_GET['cts_tour_id'])) $_GET['tour_id'] = $_GET['cts_tour_id'];
            if(isset($_GET['cts_id']))      $_GET['id']      = $_GET['cts_id'];
            $_GET['doc_type'] = sanitize_text_field($_GET['cts_doc_type']); 
            include $template_path;
            exit;
        }
    }
}

// B. PREVENT WP-ADMIN ACCESS
add_action('admin_init', function() {
    global $pagenow;
    if ($pagenow === 'admin-post.php' || wp_doing_ajax()) return; 
    
    if (is_user_logged_in() && !current_user_can('edit_posts') && !defined('DOING_CRON')) {
        wp_safe_redirect(home_url('/my-dashboard/')); 
        exit;
    }
});

// C. DASHBOARD SHORTCODE
add_shortcode('cts_dashboard', 'cts_render_dashboard');
function cts_render_dashboard() {
    // 1. AUTHENTICATION VIEW (If NOT logged in)
    if (!is_user_logged_in()) {
        ob_start();
        ?>
        <div class="cts-auth-container" style="display:flex; justify-content:center; align-items:center; min-height:80vh; background:#f4f6f8; padding:20px;">
            <div class="cts-auth-box" style="background:#fff; padding:40px; border-radius:12px; box-shadow:0 15px 35px rgba(0,0,0,0.08); width:100%; max-width:450px;">
                
                <div id="cts-view-login">
                    <div style="text-align:center; margin-bottom:30px;">
                        <h2 style="margin:0; color:#2c3e50; font-family:'Playfair Display',serif;">Welcome Back</h2>
                        <p style="color:#777; font-size:14px;">Log in to manage your safaris.</p>
                    </div>
                    <form id="cts-login-form">
                        <input type="text" name="log" placeholder="Email Address" class="cts-input" required>
                        <input type="password" name="pwd" placeholder="Password" class="cts-input" required>
                        
                        <div class="cts-msg" style="display:none; margin-bottom:10px; font-size:13px; text-align:center;"></div>
                        
                        <button type="submit" class="button button-hero">Secure Login</button>
                    </form>
                    <div style="text-align:center; margin-top:20px; font-size:13px; color:#666;">
                        New here? <a href="#" onclick="toggleAuth('signup'); return false;" style="font-weight:bold; color:#846429;">Create an Account</a>
                        <br><a href="<?php echo esc_url(wp_lostpassword_url()); ?>" style="font-size:12px; color:#999;">Forgot Password?</a>
                    </div>
                </div>

                <div id="cts-view-signup" style="display:none;">
                    <div style="text-align:center; margin-bottom:20px;">
                        <h2 style="margin:0; color:#2c3e50; font-family:'Playfair Display',serif;">Create Account</h2>
                        <p style="color:#777; font-size:14px;">Join us to start planning.</p>
                    </div>
                    
                    <form id="cts-signup-form">
                        <div style="margin-bottom:15px; background:#f1f1f1; padding:5px; border-radius:6px; display:flex;">
                            <label style="flex:1; text-align:center; cursor:pointer; padding:8px;">
                                <input type="radio" name="user_role_select" value="traveler" checked onchange="setRole('traveler')">
                                <span style="font-weight:600; font-size:13px; color:#333;">Traveler</span>
                            </label>
                            <label style="flex:1; text-align:center; cursor:pointer; padding:8px;">
                                <input type="radio" name="user_role_select" value="agent" onchange="setRole('agent')">
                                <span style="font-weight:600; font-size:13px; color:#333;">Travel Agent</span>
                            </label>
                        </div>
                        
                        <input type="hidden" name="user_type" id="hidden_user_type" value="traveler">

                        <input type="text" name="name" placeholder="Full Name" class="cts-input" required>
                        <div id="agent-fields" style="display:none;">
                            <input type="text" name="company_name" placeholder="Agency / Company Name" class="cts-input">
                        </div>
                        <input type="email" name="email" placeholder="Email Address" class="cts-input" required>
                        <input type="tel" name="phone" placeholder="Phone Number" class="cts-input" required>
                        <input type="password" name="password" placeholder="Create Password" class="cts-input" required>
                        
                        <div class="cts-msg" style="display:none; margin-bottom:10px; font-size:13px; text-align:center;"></div>
                        <button type="submit" class="button button-hero">Sign Up</button>
                    </form>
                    <div style="text-align:center; margin-top:20px; font-size:13px; color:#666;">
                        Already have an account? <a href="#" onclick="toggleAuth('login'); return false;" style="font-weight:bold; color:#846429;">Login</a>
                    </div>
                </div>

            </div>
        </div>
        <style>
            .cts-input { width:100%; padding:12px; margin-bottom:15px; border:1px solid #ddd; border-radius:6px; font-size:14px; box-sizing:border-box; } 
            .button-hero { width:100%; padding:12px; background:#846429; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:bold; transition:0.3s; } 
            .button-hero:hover { background:#2c3e50; }
        </style>
        <script>
        function toggleAuth(view) { 
            jQuery('.cts-msg').hide();
            if(view === 'signup') { jQuery('#cts-view-login').hide(); jQuery('#cts-view-signup').fadeIn(); } 
            else { jQuery('#cts-view-signup').hide(); jQuery('#cts-view-login').fadeIn(); } 
        }

        function setRole(role) {
            document.getElementById('hidden_user_type').value = role;
            if(role === 'agent') jQuery('#agent-fields').slideDown();
            else jQuery('#agent-fields').slideUp();
        }

        jQuery(document).ready(function($){
            // --- ROBUST LOGIN HANDLER ---
            $('#cts-login-form').submit(function(e){ 
                e.preventDefault(); 
                var btn = $(this).find('button'), msg = $(this).find('.cts-msg'); 
                
                btn.css('opacity','0.7').text('Verifying...'); 
                msg.hide();
                
                $.post(cts_vars.ajax_url, {
                    log: $(this).find('input[name="log"]').val(),
                    pwd: $(this).find('input[name="pwd"]').val(),
                    action: 'cts_custom_login',
                    security: cts_vars.nonce
                }, function(res){ 
                    if(res.success){ 
                        msg.css('color','green').text('Login successful! Redirecting...').show();
                        btn.text('Success!');
                        
                        // FIX: Force browser to load the new URL immediately
                        setTimeout(function(){ 
                            if(res.data.redirect) {
                                window.location.assign(res.data.redirect); 
                            } else {
                                window.location.reload(true); 
                            }
                        }, 1000); 
                    } else { 
                        msg.css('color','red').text(res.data.message || 'Login failed').show(); 
                        btn.css('opacity','1').text('Secure Login'); 
                    } 
                }).fail(function() {
                    msg.css('color','red').text('Connection issue. Please refresh.').show();
                    btn.css('opacity','1').text('Secure Login');
                }); 
            });
            
            // --- SIGNUP HANDLER ---
            $('#cts-signup-form').submit(function(e){ 
                e.preventDefault(); 
                var btn = $(this).find('button'), msg = $(this).find('.cts-msg'); 
                btn.prop('disabled',true).text('Creating Account...'); 
                msg.hide();
                
                $.post(cts_vars.ajax_url, {
                    name: $(this).find('input[name="name"]').val(),
                    email: $(this).find('input[name="email"]').val(),
                    phone: $(this).find('input[name="phone"]').val(),
                    password: $(this).find('input[name="password"]').val(),
                    user_type: $('#hidden_user_type').val(),
                    company_name: $(this).find('input[name="company_name"]').val(),
                    action: 'cts_register_user',
                    nonce: cts_vars.nonce
                }, function(res){ 
                    if(res.success){ 
                        msg.css('color','green').text(res.data.message).show(); 
                        setTimeout(function(){ 
                            if(res.data.redirect) window.location.assign(res.data.redirect);
                            else window.location.reload(true);
                        }, 1000); 
                    } else { 
                        msg.css('color','red').text(res.data.message).show(); 
                        btn.prop('disabled',false).text('Sign Up'); 
                    } 
                }); 
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
    // 2. DASHBOARD DATA - REAL TIME INTEGRATION
    $uid = get_current_user_id();
    $u = get_userdata($uid);

    // --- SECURITY REDIRECT FOR AGENTS ---
    // If user is an Agent, they should NOT be here. Send them to Agent Portal.
    if ( in_array( 'travel_agent', (array) $u->roles ) || in_array( 'administrator', (array) $u->roles ) ) {
        // 1. PHP Redirect (cleaner if headers not sent)
        if ( ! headers_sent() ) {
            wp_redirect( home_url( '/agent-portal/' ) );
            exit;
        } 
        // 2. JS Redirect (fallback if headers already sent)
        else {
            echo "<script>window.location.assign('" . home_url( '/agent-portal/' ) . "');</script>";
            return; // Stop execution of this dashboard
        }
    }

    // --- [LOCK LOGIC START] ---
    $status = get_user_meta($uid, '_cts_account_status', true);
    // User is approved if status is 'approved' OR if they are an Admin testing the view
    $is_approved = ($status === 'approved' || in_array('administrator', (array)$u->roles));
    // --- [LOCK LOGIC END] ---

    // Get real quotes from user meta
    $all_quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
    $negotiations = []; 
    $invoices_pending = []; 
    $confirmed_safaris = [];
    
    if ( is_array( $all_quotes ) ) {
        foreach($all_quotes as $q) {
            if (!is_array($q)) continue;
            
            $st = isset($q['status']) ? $q['status'] : 'pending';
            
            if ($st == 'pending') {
                $negotiations[] = $q;
            } elseif ($st == 'confirmed') {
                $invoices_pending[] = $q;
            } elseif (strpos($st, 'paid') !== false) {
                // Catches 'paid_partial' and 'paid_full'
                $confirmed_safaris[] = $q;
            }
        }
    }
    
    $count_neg = count($negotiations); $count_inv = count($invoices_pending); $count_conf = count($confirmed_safaris);
    $avatar_id = get_user_meta($uid, '_cts_user_avatar', true);
    $avatar_url = $avatar_id ? wp_get_attachment_image_url($avatar_id, 'thumbnail') : '';
    
    // Fetch Transfer Rates & Icons from real options
    $transfer_vehicles = get_option('cts_transfer_vehicles', []);
    $transfer_routes = get_option('cts_transfer_routes', []);
    
    // Get company details for print header
    $opts = get_option('cts_settings', []);
    $comp_name = !empty($opts['company_name']) ? $opts['company_name'] : 'Safari Company';
    $comp_phone = !empty($opts['phone']) ? $opts['phone'] : '+254 XXX XXX XXX';
    $comp_email = !empty($opts['email']) ? $opts['email'] : '';
    $logo_url = !empty($opts['logo']) ? $opts['logo'] : '';

    ob_start();
    ?>
    <style>
/* ===== CTS DASH (GROUPED + COMPRESSED) ===== */
:root{--p:#846429;--s:#2c3e50;--a:#27ae60;--bg:#f8f9fa;--card:#fff;--td:#2c3e50;--tl:#64748b;--bd:#e2e8f0;--sh:0 4px 6px -1px rgba(0,0,0,.1),0 2px 4px -1px rgba(0,0,0,.06);--r:12px}
*{box-sizing:border-box;margin:0;padding:0}

/* Layout */
.cts-dash-wrap{display:flex;min-height:100vh;background:var(--bg);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen,Ubuntu,sans-serif;position:relative}

/* Sidebar */
.cts-sidebar{width:280px;background:var(--s);color:#fff;display:flex;flex-direction:column;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;z-index:100;box-shadow:2px 0 10px rgba(0,0,0,.1)}
.cts-profile-mini{padding:30px 20px;text-align:center;border-bottom:1px solid rgba(255,255,255,.1);background:rgba(0,0,0,.1)}
.cts-avatar-wrap{position:relative;width:80px;height:80px;margin:0 auto 15px;border-radius:50%;overflow:hidden;border:3px solid var(--p);background:var(--p);cursor:pointer;transition:transform .3s}
.cts-avatar-wrap:hover{transform:scale(1.05)}
.cts-avatar-img{width:100%;height:100%;object-fit:cover}
.cts-avatar-initial{font-size:32px;color:#fff;line-height:80px;font-weight:700;text-align:center}
.profile-name{font-size:16px;font-weight:600;margin-bottom:5px}
.profile-role{font-size:12px;opacity:.8;text-transform:uppercase;letter-spacing:.5px}
.nav-menu{flex:1;padding:20px 0;overflow-y:auto}
.nav-link{padding:16px 25px;color:rgba(255,255,255,.8);cursor:pointer;display:flex;align-items:center;gap:15px;text-decoration:none;transition:.3s;font-size:15px;font-weight:500;border-left:4px solid transparent;position:relative}
.nav-link:hover,.nav-link.active{background:rgba(255,255,255,.08);color:#fff;border-left-color:var(--p)}
.nav-link:hover{background:rgba(255,255,255,.05)}
.nav-link.disabled{opacity:.5;cursor:not-allowed;pointer-events:none}
.nav-link .dashicons{font-size:20px;width:20px;height:20px;transition:transform .3s}
.nav-link:hover .dashicons{transform:translateX(3px)}
.nav-badge{background:var(--p);color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px;margin-left:auto;min-width:24px;text-align:center}
.nav-logout{margin-top:auto;border-top:1px solid rgba(255,255,255,.1);background:rgba(0,0,0,.2)}
.nav-logout:hover{background:rgba(255,255,255,.1)}

/* Main + Header */
.cts-main{flex:1;padding:0;overflow:hidden;position:relative}
.cts-header{background:var(--card);padding:25px 40px;border-bottom:1px solid var(--bd);box-shadow:var(--sh);position:sticky;top:0;z-index:90;display:flex;justify-content:space-between;align-items:center}
.header-left h2{font-size:24px;color:var(--td);margin:0 0 5px;font-weight:700}
.header-left p{color:var(--tl);font-size:14px;margin:0}
.header-right{text-align:right}
#cts-clock{font-size:24px;font-weight:700;color:var(--p);margin-bottom:5px;font-family:"Courier New",monospace}
.current-date{font-size:13px;color:var(--tl);text-transform:uppercase;letter-spacing:.5px}

/* Notice */
.pending-notice{background:#fff3cd;color:#856404;padding:20px;margin:30px 40px 0;border-radius:8px;border:1px solid #ffeeba;display:flex;align-items:center;gap:15px}

/* Tabs + Scrollbars */
.cts-tab-content{display:none;height:calc(100vh - 120px);overflow-y:auto;padding:40px;animation:fadeIn .4s;scrollbar-width:thin;scrollbar-color:var(--p) #f1f1f1}
.cts-tab-content.active{display:block}
.cts-tab-content::-webkit-scrollbar{width:6px}
.cts-tab-content::-webkit-scrollbar-track{background:#f1f1f1;border-radius:3px}
.cts-tab-content::-webkit-scrollbar-thumb{background:var(--p);border-radius:3px}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

/* Quote cards */
.quote-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:25px;margin-top:20px}
.cts-quote-card{background:var(--card);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden;transition:.3s;box-shadow:var(--sh);position:relative}
.cts-quote-card:hover{transform:translateY(-5px);box-shadow:0 10px 25px rgba(0,0,0,.1);border-color:var(--p)}
.cts-quote-image{height:150px;width:100%;object-fit:cover;display:block}
.cts-quote-content{padding:20px}
.cts-quote-title{font-size:16px;font-weight:600;color:var(--td);margin:0 0 10px;line-height:1.4}
.cts-quote-meta{font-size:12px;color:var(--tl);margin-bottom:15px;border-bottom:1px solid var(--bd);padding-bottom:12px}
.cts-quote-details{font-size:13px;color:var(--td);margin-bottom:15px;display:grid;gap:5px}
.cts-quote-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(100px,1fr));gap:10px}
.btn-quote{background:var(--p);color:#fff;border:0;padding:10px 15px;border-radius:6px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:.3s;font-size:13px;text-decoration:none;text-align:center}
.btn-quote:hover{background:var(--s);transform:translateY(-2px)}
.btn-invoice{background:#3498db}
.btn-pay{background:#27ae60}
.btn-receipt{background:#e67e22}
.btn-voucher{background:#8e44ad}
.status-badge{position:absolute;top:10px;right:10px;padding:4px 12px;border-radius:20px;font-size:10px;font-weight:700;text-transform:uppercase;box-shadow:0 2px 5px rgba(0,0,0,.2);z-index:10}
.status-pending{background:#f39c12;color:#fff}
.status-confirmed{background:#3498db;color:#fff}
.status-paid{background:#27ae60;color:#fff}

/* Transfer rates */
.cts-transfer-section{background:var(--card);border-radius:var(--r);padding:30px;margin-bottom:30px;box-shadow:var(--sh);border:1px solid var(--bd)}
.cts-transfer-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;padding-bottom:20px;border-bottom:2px solid var(--p)}
.cts-transfer-title{margin:0;color:var(--td);display:flex;align-items:center;gap:12px;font-size:22px;font-weight:700}
.section-subtitle{color:var(--tl);font-size:15px;margin-top:5px}
.cts-transfer-vehicles{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:20px;margin-bottom:30px}
.cts-vehicle-card{background:var(--card);border:1px solid var(--bd);border-radius:var(--r);padding:20px;text-align:center;transition:.3s;cursor:pointer;position:relative;overflow:hidden}
.cts-vehicle-card:hover{transform:translateY(-5px);box-shadow:0 10px 25px rgba(0,0,0,.1);border-color:var(--p)}
.cts-vehicle-icon{width:60px;height:60px;object-fit:contain;margin:0 auto 15px;display:block;transition:transform .3s}
.cts-vehicle-card:hover .cts-vehicle-icon{transform:scale(1.1)}
.cts-vehicle-name{font-weight:600;font-size:14px;color:var(--td);margin-bottom:8px;line-height:1.3}
.cts-vehicle-cap{font-size:12px;color:var(--tl);background:#f1f5f9;padding:4px 10px;border-radius:20px;display:inline-block;font-weight:500}
.cts-rates-table{width:100%;border-collapse:separate;border-spacing:0;margin-top:20px;border-radius:var(--r);overflow:hidden;box-shadow:0 2px 4px rgba(0,0,0,.05)}
.cts-rates-table th{background:var(--s);color:#fff;padding:16px 20px;text-align:left;font-size:13px;text-transform:uppercase;font-weight:600;letter-spacing:.5px}
.cts-rates-table td{padding:16px 20px;border-bottom:1px solid var(--bd);vertical-align:middle;font-size:14px}
.cts-rates-table tr{background:var(--card);transition:background .3s}
.cts-rates-table tr:hover{background:#f8fafc}
.cts-route-icon{width:35px;height:35px;object-fit:contain;vertical-align:middle;margin-right:12px;border-radius:6px;background:#f1f5f9;padding:5px}
.cts-route-cost{font-weight:700;color:var(--a);font-size:16px}
.cts-no-rates{text-align:center;padding:60px 40px;color:var(--tl);background:#f8fafc;border-radius:var(--r);border:2px dashed var(--bd)}
.btn-print,.btn-view-all{border-radius:8px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:.3s;font-size:14px}
.btn-print{background:var(--p);color:#fff;border:0;padding:12px 24px}
.btn-print:hover{background:var(--s);transform:translateY(-2px);box-shadow:0 4px 12px rgba(132,100,41,.2)}
.btn-view-all{background:transparent;color:var(--p);border:2px solid var(--p);padding:10px 20px}
.btn-view-all:hover{background:var(--p);color:#fff;transform:translateY(-2px)}

/* Responsive */
@media (max-width:1200px){.cts-transfer-vehicles{grid-template-columns:repeat(auto-fill,minmax(130px,1fr))}}
@media (max-width:992px){
  .cts-dash-wrap{flex-direction:column}
  .cts-sidebar{width:100%;height:auto;position:fixed;bottom:0;top:auto;left:0;right:0;z-index:1000;box-shadow:0 -2px 10px rgba(0,0,0,.1);padding:0}
  .cts-profile-mini{display:none}
  .nav-menu{display:flex;padding:0;overflow-x:auto;scrollbar-width:none}
  .nav-menu::-webkit-scrollbar{display:none}
  .nav-link{flex-direction:column;padding:12px 10px;min-width:80px;text-align:center;border-left:0;border-top:3px solid transparent;font-size:11px;gap:8px}
  .nav-link:hover,.nav-link.active{border-top-color:var(--p);background:rgba(255,255,255,.05)}
  .nav-link .dashicons{font-size:18px;margin-bottom:5px}
  .nav-badge{position:absolute;top:5px;right:5px;font-size:9px;padding:1px 5px;min-width:18px}
  .cts-main{margin-bottom:70px}
  .cts-header{padding:20px;flex-direction:column;gap:15px;text-align:center}
  .header-left,.header-right{text-align:center;width:100%}
  .cts-tab-content{height:calc(100vh - 200px);padding:25px}
  .quote-grid{grid-template-columns:repeat(auto-fill,minmax(280px,1fr))}
}
@media (max-width:768px){
  .cts-transfer-vehicles{grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:15px}
  .cts-transfer-header{flex-direction:column;gap:15px;text-align:center}
  .cts-transfer-title{font-size:20px}
  .cts-tab-content{padding:20px}
  .quote-grid{grid-template-columns:1fr;gap:20px}
  .cts-rates-table{display:block;overflow-x:auto;white-space:nowrap}
}
@media (max-width:576px){
  .cts-transfer-vehicles{grid-template-columns:repeat(2,1fr)}
  .nav-link{min-width:70px;padding:10px 5px;font-size:10px}
  .nav-link .dashicons{font-size:16px}
  .cts-quote-actions{grid-template-columns:1fr}
}

/* Print */
.print-header{display:none}
@media print{
  .cts-sidebar,.cts-header,.cts-transfer-header button,.btn-print,.btn-view-all,.nav-logout{display:none!important}
  .cts-dash-wrap{display:block}
  .cts-main{margin:0;padding:0}
  .cts-tab-content{height:auto;padding:20px;overflow:visible}
  .print-header{display:block;text-align:center;margin-bottom:30px;padding-bottom:20px;border-bottom:3px solid var(--p)}
  .print-logo{max-height:60px;margin-bottom:15px}
  .print-company-name{font-size:22px;font-weight:700;color:var(--td);margin-bottom:5px}
  .print-company-details{font-size:13px;color:var(--tl);margin-bottom:5px}
  .print-title{font-size:24px;color:var(--p);margin:20px 0;text-transform:uppercase;font-weight:700}
  .cts-transfer-section{box-shadow:none;border:1px solid #ddd;page-break-inside:avoid}
  .cts-vehicle-card,.cts-rates-table{border:1px solid #ddd}
}
</style>
    <div class="cts-dash-wrap">
        <!-- Desktop Sidebar -->
        <div class="cts-sidebar">
            <div class="cts-profile-mini">
                <div class="cts-avatar-wrap" onclick="jQuery('#profile-pic-input').click();">
                    <?php if($avatar_url): ?>
                        <img src="<?php echo esc_url($avatar_url); ?>" class="cts-avatar-img" id="sidebar-avatar-preview">
                    <?php else: ?>
                        <div class="cts-avatar-initial" id="sidebar-avatar-initial"><?php echo esc_html(strtoupper(substr($u->first_name?:$u->display_name,0,1))); ?></div>
                        <img src="" class="cts-avatar-img" id="sidebar-avatar-preview" style="display:none;">
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?php echo esc_html($u->first_name.' '.$u->last_name); ?></div>
                <div class="profile-role">Client Dashboard</div>
                
                <!-- ADDED: Account status indicator from Code Two -->
                <div style="font-size:10px; margin-top:5px;">
                    <?php echo $is_approved ? '<span style="color:#2ecc71">● Active</span>' : '<span style="color:#f1c40f">● Pending Approval</span>'; ?>
                </div>
            </div>
            
            <div class="nav-menu">
                <!-- UPDATED: Added disabled class logic for non-approved users -->
                <div class="nav-link <?php echo $is_approved ? 'active' : 'disabled'; ?>" onclick="ctsDashTab('dashboard', this)">
                    <span class="dashicons dashicons-dashboard"></span>
                    <span>Dashboard <?php if(!$is_approved) echo '🔒'; ?></span>
                </div>
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('plan_safari', this)">
    <span class="dashicons dashicons-edit"></span> 
    <span>Plan A Safari</span>
</div>
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('negotiation', this)">
                    <span class="dashicons dashicons-edit"></span>
                    <span>Negotiations</span>
                    <?php if($count_neg > 0 && $is_approved): ?>
                        <span class="nav-badge"><?php echo $count_neg; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('invoices', this)">
                    <span class="dashicons dashicons-clipboard"></span>
                    <span>Pending Payment</span>
                    <?php if($count_inv > 0 && $is_approved): ?>
                        <span class="nav-badge"><?php echo $count_inv; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('confirmed', this)">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <span>Confirmed Safaris</span>
                    <?php if($count_conf > 0 && $is_approved): ?>
                        <span class="nav-badge"><?php echo $count_conf; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('transfers', this)">
                    <span class="dashicons dashicons-car"></span>
                    <span>Transfer Rates</span>
                </div>
                
                <div class="nav-link <?php echo $is_approved ? '' : 'disabled'; ?>" onclick="ctsDashTab('packages', this)">
                    <span class="dashicons dashicons-palmtree"></span>
                    <span>Packages</span>
                </div>
                
                <div class="nav-link <?php echo !$is_approved ? 'active' : ''; ?>" onclick="ctsDashTab('profile', this)">
                    <span class="dashicons dashicons-admin-users"></span>
                    <span>Profile</span>
                </div>
                
                <a href="<?php echo esc_url(wp_logout_url(home_url('/my-dashboard/'))); ?>" class="nav-link nav-logout">
    <span class="dashicons dashicons-migrate"></span>
    <span>Log Out</span>
</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="cts-main">
            <div class="cts-header">
                <div class="header-left">
                    <h2>Jambo, <?php echo esc_html($u->first_name ?: $u->display_name); ?>!</h2>
                    <p>Your Safari Command Center</p>
                </div>
                <div class="header-right">
                    <div id="cts-clock"></div>
                    <div class="current-date"><?php echo date('l, F j, Y'); ?></div>
                </div>
            </div>

            <?php if(!$is_approved): ?>
                <div class="pending-notice">
                    <span class="dashicons dashicons-lock" style="font-size:32px;"></span>
                    <div>
                        <h3 style="margin:0 0 5px 0;">Account Under Review</h3>
                        <p style="margin:0; font-size:14px;">Thank you for registering. An administrator will approve your account shortly. While you wait, please ensure your profile details are up to date.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Dashboard Tab -->
            <div id="dashboard" class="cts-tab-content <?php echo $is_approved ? 'active' : ''; ?>">
                <?php if($is_approved): ?>
                    <!-- Quick Stats Dashboard -->
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:20px; margin-bottom:30px;">
                        <div style="background:#fff; padding:25px; border-radius:var(--radius); box-shadow:var(--shadow); border-top:4px solid #ff6b6b;">
                            <div style="display:flex; align-items:center; gap:15px; margin-bottom:15px;">
                                <span class="dashicons dashicons-edit" style="font-size:32px; color:#ff6b6b;"></span>
                                <div>
                                    <h3 style="margin:0 0 5px 0; color:var(--text-dark); font-size:20px;"><?php echo $count_neg; ?></h3>
                                    <p style="margin:0; color:var(--text-light); font-size:14px;">Active Negotiations</p>
                                </div>
                            </div>
                            <button type="button" class="btn-view-all" onclick="ctsDashTab('negotiation', this)" style="width:100%; justify-content:center; margin-top:10px;">
                                <span class="dashicons dashicons-arrow-right-alt"></span> View Details
                            </button>
                        </div>
                        
                        <div style="background:#fff; padding:25px; border-radius:var(--radius); box-shadow:var(--shadow); border-top:4px solid #4ecdc4;">
                            <div style="display:flex; align-items:center; gap:15px; margin-bottom:15px;">
                                <span class="dashicons dashicons-clipboard" style="font-size:32px; color:#4ecdc4;"></span>
                                <div>
                                    <h3 style="margin:0 0 5px 0; color:var(--text-dark); font-size:20px;"><?php echo $count_inv; ?></h3>
                                    <p style="margin:0; color:var(--text-light); font-size:14px;">Pending Invoices</p>
                                </div>
                            </div>
                            <button type="button" class="btn-view-all" onclick="ctsDashTab('invoices', this)" style="width:100%; justify-content:center; margin-top:10px;">
                                <span class="dashicons dashicons-arrow-right-alt"></span> Make Payment
                            </button>
                        </div>
                        
                        <div style="background:#fff; padding:25px; border-radius:var(--radius); box-shadow:var(--shadow); border-top:4px solid var(--accent-color);">
                            <div style="display:flex; align-items:center; gap:15px; margin-bottom:15px;">
                                <span class="dashicons dashicons-yes-alt" style="font-size:32px; color:var(--accent-color);"></span>
                                <div>
                                    <h3 style="margin:0 0 5px 0; color:var(--text-dark); font-size:20px;"><?php echo $count_conf; ?></h3>
                                    <p style="margin:0; color:var(--text-light); font-size:14px;">Confirmed Safaris</p>
                                </div>
                            </div>
                            <button type="button" class="btn-view-all" onclick="ctsDashTab('confirmed', this)" style="width:100%; justify-content:center; margin-top:10px;">
                                <span class="dashicons dashicons-arrow-right-alt"></span> View Itineraries
                            </button>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-update"></span> Recent Activity
                            </h3>
                            <p class="section-subtitle">Your latest safari interactions and updates</p>
                        </div>
                        
                        <?php if($all_quotes): 
                            $recent = array_slice(array_reverse($all_quotes), 0, 3);
                        ?>
                            <div class="quote-grid">
                                <?php foreach($recent as $index => $quote): ?>
                                    <?php cts_render_quote_card_real_time($quote, $index); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Safari Activity Yet</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">Start by exploring our safari packages and creating your first quote!</p>
                                <a href="<?php echo home_url('/tours/'); ?>" class="btn-print" style="display:inline-flex; text-decoration:none; margin-top:15px;">
                                    <span class="dashicons dashicons-external"></span> Browse Safari Packages
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Transfer Rates Preview from Code Two -->
                    <?php if(!empty($transfer_vehicles) && !empty($transfer_routes)): ?>
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <div>
                                <h3 class="cts-transfer-title">
                                    <span class="dashicons dashicons-car"></span> Available Transfer Services
                                </h3>
                                <p class="section-subtitle">Professional ground transportation for all your travel needs</p>
                            </div>
                            <button type="button" class="btn-view-all" onclick="ctsDashTab('transfers', this)">
                                <span class="dashicons dashicons-external"></span> View All Rates
                            </button>
                        </div>
                        
                        <h4 style="color:var(--text-dark); margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                            <span class="dashicons dashicons-location"></span> Popular Transfer Routes
                        </h4>
                        
                        <table class="cts-rates-table">
                            <thead>
                                <tr>
                                    <th width="35%">Vehicle</th>
                                    <th width="25%">From</th>
                                    <th width="25%">To</th>
                                    <th width="15%">Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $preview_routes = array_slice($transfer_routes, 0, 5);
                                foreach($preview_routes as $route): 
                                    $vehicle_key = $route['vehicle'] ?? '';
                                    $vehicle = isset($transfer_vehicles[$vehicle_key]) ? $transfer_vehicles[$vehicle_key] : null;
                                ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <?php if($vehicle && !empty($vehicle['icon'])): ?>
                                                <img src="<?php echo esc_url($vehicle['icon']); ?>" class="cts-route-icon" alt="<?php echo esc_attr($vehicle['name']); ?>">
                                            <?php endif; ?>
                                            <span style="font-weight:500;"><?php echo $vehicle ? esc_html($vehicle['name']) : 'N/A'; ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo esc_html($route['from'] ?? 'N/A'); ?></td>
                                    <td><?php echo esc_html($route['to'] ?? 'N/A'); ?></td>
                                    <td class="cts-route-cost">KSH <?php echo number_format(esc_html($route['cost'] ?? '0')); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div id="plan_safari" class="cts-tab-content">
                <div class="section-container">
                    <div class="section-header">
                        <h3><span class="dashicons dashicons-edit"></span> Plan Your Safari</h3>
                        <p style="color:#666; font-size:14px; margin-top:5px;">Build your custom itinerary. We will generate an instant estimate.</p>
                    </div>
                    
                    <form id="client-quote-form">
    <div class="form-grid">
        <div class="form-group"><label>Start Date</label><input type="date" id="cq_start" class="cts-input" min="<?php echo date('Y-m-d'); ?>" required></div>
        <div class="form-group"><label>Days</label><input type="number" id="cq_days" class="cts-input" value="3" min="1" required></div>
        <div class="form-group"><label>Adults</label><input type="number" id="cq_adults" class="cts-input" value="2" min="1" required></div>
        <div class="form-group"><label>Children</label><input type="number" id="cq_kids" class="cts-input" value="0" min="0"></div>
    </div>

    <div id="child-ages-container" style="display:none; background:#fff3cd; padding:15px; border-radius:8px; margin-bottom:20px;">
        <label style="display:block; margin-bottom:10px; font-weight:bold; color:#856404;">Enter Ages for Children:</label>
        <div id="child-ages-inputs" style="display:flex; gap:10px; flex-wrap:wrap;"></div>
    </div>

    <div class="itinerary-builder-wrapper">
        <h4 style="margin:25px 0 15px; border-bottom:2px solid #eee; padding-bottom:10px;">Daily Itinerary & Activities</h4>
        <div id="client-itinerary-rows"></div>
    </div>

    <div class="form-footer" style="margin-top:25px; text-align:right;">
        <span id="cq_loading" style="display:none; margin-right:15px; font-weight:bold; color:#846429;">Calculating...</span>
        <button type="submit" class="button-hero">Get Cost Estimate</button>
    </div>

    <div id="quote-result-area" style="display:none; margin-top:20px; padding:20px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px;">
        <h3 style="color:#166534; margin:0 0 15px;">Estimated Cost Breakdown</h3>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; margin-bottom:20px; text-align:center;">
            <div style="background:#fff; padding:10px; border-radius:8px;">
                <small style="color:#666;">Adult PP</small>
                <div id="disp_adult_pp" style="font-weight:bold; font-size:16px;">$0</div>
            </div>
            <div style="background:#fff; padding:10px; border-radius:8px;">
                <small style="color:#666;">Child PP</small>
                <div id="disp_child_pp" style="font-weight:bold; font-size:16px;">$0</div>
            </div>
            <div style="background:#dcfce7; padding:10px; border-radius:8px;">
                <small style="color:#166534;">Total</small>
                <div id="disp_total" style="font-weight:800; font-size:18px; color:#166534;">$0</div>
            </div>
        </div>
        <div style="text-align:center; display:flex; gap:10px; justify-content:center;">
            <a href="#" id="cq_pdf_btn" target="_blank" class="live-support-btn" style="background:#2c3e50;">Print Itinerary</a>
            <a href="#" id="cq_wa_btn" target="_blank" class="live-support-btn" style="background:#25D366;">Share on WhatsApp</a>
        </div>
    </div>
</form>
                </div>
            </div>
            <?php if($is_approved): ?>
                <!-- Negotiations Tab -->
                <div id="negotiation" class="cts-tab-content">
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-edit"></span> Active Negotiations
                            </h3>
                            <p class="section-subtitle">Review and respond to your safari proposals</p>
                        </div>
                        
                        <?php if($count_neg > 0): ?>
                            <div class="quote-grid">
                                <?php foreach($negotiations as $index => $quote): ?>
                                    <?php cts_render_quote_card_real_time($quote, $index); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-edit" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Active Negotiations</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">All your safari proposals have been finalized.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Invoices Tab -->
                <div id="invoices" class="cts-tab-content">
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-clipboard"></span> Pending Payments
                            </h3>
                            <p class="section-subtitle">Complete payment to confirm your safari</p>
                        </div>
                        
                        <?php if($count_inv > 0): ?>
                            <div class="quote-grid">
                                <?php foreach($invoices_pending as $index => $quote): ?>
                                    <?php cts_render_quote_card_real_time($quote, $index); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-clipboard" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Pending Payments</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">All your invoices have been settled.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Confirmed Safaris Tab -->
                <div id="confirmed" class="cts-tab-content">
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-yes-alt"></span> Confirmed Safaris
                            </h3>
                            <p class="section-subtitle">Your upcoming and completed safari adventures</p>
                        </div>
                        
                        <?php if($count_conf > 0): ?>
                            <div class="quote-grid">
                                <?php foreach($confirmed_safaris as $index => $quote): ?>
                                    <?php cts_render_quote_card_real_time($quote, $index); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-yes-alt" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Confirmed Safaris</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">Complete a payment to get your first safari confirmed!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Transfer Rates Tab - UPDATED with Code Two's enhanced table -->
                <div id="transfers" class="cts-tab-content">
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <div>
                                <h3 class="cts-transfer-title">
                                    <span class="dashicons dashicons-car"></span> Complete Transfer Rates
                                </h3>
                                <p class="section-subtitle">Professional ground transportation for all Kenya & Tanzania routes</p>
                            </div>
                            <button type="button" class="btn-print" onclick="window.print()">
                                <span class="dashicons dashicons-printer"></span> Print Rates
                            </button>
                        </div>
                        
                        <!-- Print Header (only shows when printing) -->
                        <div class="print-header">
                            <?php if($logo_url): ?>
                                <img src="<?php echo esc_url($logo_url); ?>" class="print-logo" alt="<?php echo esc_attr($comp_name); ?>">
                            <?php endif; ?>
                            <div class="print-company-name"><?php echo esc_html($comp_name); ?></div>
                            <div class="print-company-details">
                                <?php if($comp_phone): ?>Tel: <?php echo esc_html($comp_phone); ?><br><?php endif; ?>
                                <?php if($comp_email): ?>Email: <?php echo esc_html($comp_email); ?><br><?php endif; ?>
                            </div>
                            <h2 class="print-title">Transfer Rates Schedule</h2>
                            <div style="font-size:12px; color:var(--text-light); margin-bottom:20px;">
                                Valid from <?php echo date('F Y'); ?> | All rates in Kenya Shillings (KSH)
                            </div>
                        </div>
                        
                        <?php if(!empty($transfer_vehicles)): ?>
                            <h4 style="color:var(--text-dark); margin-bottom:25px; padding-bottom:15px; border-bottom:2px solid var(--border-color); display:flex; align-items:center; gap:10px;">
                                <span class="dashicons dashicons-groups"></span> Our Professional Fleet
                            </h4>
                            
                            <div class="cts-transfer-vehicles">
                                <?php foreach($transfer_vehicles as $key => $vehicle): ?>
                                    <div class="cts-vehicle-card">
                                        <?php if(!empty($vehicle['icon'])): ?>
                                            <img src="<?php echo esc_url($vehicle['icon']); ?>" class="cts-vehicle-icon" alt="<?php echo esc_attr($vehicle['name']); ?>">
                                        <?php else: ?>
                                            <div style="width:60px; height:60px; background:#f1f5f9; border-radius:10px; margin:0 auto 15px; display:flex; align-items:center; justify-content:center;">
                                                <span class="dashicons dashicons-car" style="font-size:28px; color:var(--primary-color);"></span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cts-vehicle-name"><?php echo esc_html($vehicle['name']); ?></div>
                                        <div class="cts-vehicle-cap">Max <?php echo esc_html($vehicle['cap']); ?> Pax</div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($transfer_routes)): ?>
                            <h4 style="color:var(--text-dark); margin-bottom:25px; padding-bottom:15px; border-bottom:2px solid var(--border-color); display:flex; align-items:center; gap:10px;">
                                <span class="dashicons dashicons-location"></span> Complete Transfer Rates Table
                            </h4>
                            
                            <table class="cts-rates-table">
                                <thead>
                                    <tr>
                                        <th width="25%">Vehicle</th>
                                        <th width="20%">From</th>
                                        <th width="20%">To</th>
                                        <th width="15%">Distance</th>
                                        <th width="20%">Cost (KSH)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Group routes by from-to for better organization (from Code Two)
                                    $grouped_routes = [];
                                    foreach($transfer_routes as $route) {
                                        $key = $route['from'] . '|' . $route['to'];
                                        if(!isset($grouped_routes[$key])) {
                                            $grouped_routes[$key] = [];
                                        }
                                        $grouped_routes[$key][] = $route;
                                    }
                                    
                                    foreach($grouped_routes as $group_key => $routes):
                                        $first_route = $routes[0];
                                    ?>
                                    <tr>
                                        <td colspan="5" style="background:#f8fafc; font-weight:600; color:var(--text-dark); padding:12px 20px;">
                                            <span class="dashicons dashicons-arrow-right-alt" style="color:var(--primary-color);"></span>
                                            <?php echo esc_html($first_route['from'] ?? ''); ?> → <?php echo esc_html($first_route['to'] ?? ''); ?>
                                            <span style="float:right; font-size:12px; font-weight:normal; color:var(--text-light);">
                                                <?php echo esc_html($first_route['duration'] ?? 'N/A'); ?> hours
                                            </span>
                                        </td>
                                    </tr>
                                    
                                    <?php foreach($routes as $route): 
                                        $vehicle_key = $route['vehicle'] ?? '';
                                        $vehicle = isset($transfer_vehicles[$vehicle_key]) ? $transfer_vehicles[$vehicle_key] : null;
                                    ?>
                                    <tr>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:12px;">
                                                <?php if($vehicle && !empty($vehicle['icon'])): ?>
                                                    <img src="<?php echo esc_url($vehicle['icon']); ?>" class="cts-route-icon" alt="<?php echo esc_attr($vehicle['name']); ?>">
                                                <?php endif; ?>
                                                <span style="font-weight:500;"><?php echo $vehicle ? esc_html($vehicle['name']) : 'N/A'; ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo esc_html($route['from'] ?? 'N/A'); ?></td>
                                        <td><?php echo esc_html($route['to'] ?? 'N/A'); ?></td>
                                        <td><?php echo esc_html($route['distance'] ?? 'N/A'); ?> km</td>
                                        <td class="cts-route-cost" style="font-size:16px;"><?php echo number_format(esc_html($route['cost'] ?? '0')); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <!-- Important Notes from Code Two -->
                            <div style="margin-top:30px; padding:20px; background:#f8fafc; border-radius:var(--radius); border-left:4px solid var(--primary-color);">
                                <h5 style="color:var(--text-dark); margin-bottom:10px; display:flex; align-items:center; gap:8px;">
                                    <span class="dashicons dashicons-info"></span> Important Notes
                                </h5>
                                <ul style="margin:0; padding-left:20px; color:var(--text-light); font-size:13px; line-height:1.6;">
                                    <li>All rates are in Kenya Shillings (KSH) and include driver allowance</li>
                                    <li>Additional charges may apply for night transfers (after 8 PM)</li>
                                    <li>Waiting time beyond 30 minutes: KSH 1,000 per hour</li>
                                    <li>Park entry fees and accommodation not included unless specified</li>
                                    <li>Rates valid for <?php echo date('F Y'); ?> only</li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-car" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Transfer Rates Available</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">Contact us directly for ground transportation services and rates.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Packages Tab -->
                <div id="packages" class="cts-tab-content">
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-palmtree"></span> Safari Packages
                            </h3>
                            <p class="section-subtitle">Browse and book our curated safari experiences</p>
                        </div>
                        
                        <!-- Real tours from CPT -->
                        <?php 
                        $tours = get_posts([
                            'post_type' => 'tours',
                            'posts_per_page' => 6,
                            'post_status' => 'publish'
                        ]);
                        
                        if($tours):
                        ?>
                            <div class="quote-grid">
                                <?php foreach($tours as $tour): 
                                    $img = get_the_post_thumbnail_url($tour->ID, 'medium');
                                    $tour_price = get_post_meta($tour->ID, '_tour_price', true);
                                    $tour_duration = get_post_meta($tour->ID, '_tour_duration', true);
                                ?>
                                    <div class="cts-quote-card">
                                        <?php if($img): ?>
                                            <img src="<?php echo esc_url($img); ?>" class="cts-quote-image" alt="<?php echo esc_attr($tour->post_title); ?>">
                                        <?php else: ?>
                                            <div style="height:150px; background:#f1f5f9; display:flex; align-items:center; justify-content:center;">
                                                <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--primary-color);"></span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cts-quote-content">
                                            <h4 class="cts-quote-title"><?php echo esc_html($tour->post_title); ?></h4>
                                            <div class="cts-quote-meta">
                                                <?php if($tour_duration): ?>
                                                    <div style="display:flex; align-items:center; gap:5px; margin-bottom:5px;">
                                                        <span class="dashicons dashicons-calendar" style="font-size:14px; color:var(--primary-color);"></span>
                                                        <span><?php echo esc_html($tour_duration); ?> days</span>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if($tour_price): ?>
                                                    <div style="display:flex; align-items:center; gap:5px;">
                                                        <span class="dashicons dashicons-money" style="font-size:14px; color:var(--accent-color);"></span>
                                                        <span style="font-weight:600; color:var(--text-dark);">$<?php echo number_format(floatval($tour_price)); ?></span> per person
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="cts-quote-actions">
                                                <a href="<?php echo esc_url(get_permalink($tour->ID)); ?>" class="btn-quote" style="grid-column:span 2;">
                                                    <span class="dashicons dashicons-visibility"></span> View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div style="text-align:center; margin-top:30px;">
                                <a href="<?php echo home_url('/tours/'); ?>" class="btn-print">
                                    <span class="dashicons dashicons-external"></span> View All Safari Packages
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">Safari Packages Coming Soon</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">Our collection of safari packages is being updated. Please check back soon!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Profile Tab -->
<div id="profile" class="cts-tab-content <?php echo !$is_approved ? 'active' : ''; ?>">
    <div class="cts-transfer-section">
        <div class="cts-transfer-header">
            <h3 class="cts-transfer-title">
                <span class="dashicons dashicons-admin-users"></span> My Profile
            </h3>
            <p class="section-subtitle">Manage your account details and preferences</p>
        </div>
        
        <!-- Main container with responsive grid -->
        <div class="profile-layout-container">
            <!-- Avatar Section -->
            <div class="profile-avatar-section">
                <div class="cts-avatar-wrap" onclick="jQuery('#profile-pic-input').click();">
                    <?php if($avatar_url): ?>
                        <img src="<?php echo esc_url($avatar_url); ?>" class="cts-avatar-img" id="profile-avatar-preview">
                        <div class="cts-avatar-initial" id="profile-avatar-initial" style="display:none;"></div>
                    <?php else: ?>
                        <div class="cts-avatar-initial" id="profile-avatar-initial"><?php echo esc_html(strtoupper(substr($u->first_name?:$u->display_name,0,1))); ?></div>
                        <img src="" class="cts-avatar-img" id="profile-avatar-preview" style="display:none;">
                    <?php endif; ?>
                </div>
                <input type="file" id="profile-pic-input" accept="image/*" style="display:none;" onchange="ctsUploadAvatar(this)">
                <div class="avatar-upload-info">Click avatar to upload (max 2MB)</div>
                <div id="avatar-upload-msg" class="avatar-upload-message"></div>
            </div>
            
            <!-- Profile Form - Styled Version -->
            <div class="cts-profile-container">
                <form id="cts-profile-form" class="cts-profile-form">
                    <!-- Form content remains exactly the same -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="dashicons dashicons-admin-users"></span>
                            Personal Information
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-full">
                                <label class="form-label">
                                    <span class="label-text">Full Name</span>
                                    <span class="required">*</span>
                                </label>
                                <input type="text" name="display_name" value="<?php echo esc_attr($u->display_name); ?>" 
                                       class="form-input" placeholder="Enter your full name" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">First Name</span>
                                </label>
                                <input type="text" name="first_name" value="<?php echo esc_attr($u->first_name); ?>" 
                                       class="form-input" placeholder="First name">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">Last Name</span>
                                </label>
                                <input type="text" name="last_name" value="<?php echo esc_attr($u->last_name); ?>" 
                                       class="form-input" placeholder="Last name">
                            </div>
                            
                            <div class="form-full">
                                <label class="form-label">
                                    <span class="label-text">Email Address</span>
                                    <span class="required">*</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-email"></span>
                                    <input type="email" name="email" value="<?php echo esc_attr($u->user_email); ?>" 
                                           class="form-input" placeholder="your.email@example.com" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">Phone Number</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-phone"></span>
                                    <input type="tel" name="phone" value="<?php echo esc_attr(get_user_meta($uid, 'phone_number', true)); ?>" 
                                           class="form-input" placeholder="+1 (555) 123-4567">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">Nationality</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-location"></span>
                                    <input type="text" name="nationality" value="<?php echo esc_attr(get_user_meta($uid, 'nationality', true)); ?>" 
                                           class="form-input" placeholder="Your nationality">
                                </div>
                            </div>
                            
                            <div class="form-full">
                                <label class="form-label">
                                    <span class="label-text">Address</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-location-alt"></span>
                                    <textarea name="address" class="form-input form-textarea" 
                                              placeholder="Enter your full address"><?php echo esc_textarea(get_user_meta($uid, 'address', true)); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section password-section">
                        <div class="section-header">
                            <h3 class="section-title">
                                <span class="dashicons dashicons-lock"></span>
                                Change Password
                            </h3>
                            <p class="section-subtitle">Leave password fields blank to keep current password</p>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">New Password</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-admin-network"></span>
                                    <input type="password" name="new_password" class="form-input" 
                                           placeholder="Enter new password">
                                </div>
                                <div class="form-hint">Minimum 8 characters</div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <span class="label-text">Confirm Password</span>
                                </label>
                                <div class="input-with-icon">
                                    <span class="input-icon dashicons dashicons-yes"></span>
                                    <input type="password" name="confirm_password" class="form-input" 
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <div id="profile-msg" class="form-message"></div>
                        <button type="submit" class="btn-primary">
                            <span class="dashicons dashicons-update"></span>
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.profile-layout-container{display:grid;grid-template-columns:280px 1fr;gap:40px;align-items:start}
.profile-avatar-section{text-align:center}
.cts-avatar-wrap{width:180px;height:180px;margin:0 auto 20px;cursor:pointer;border-radius:50%;overflow:hidden;border:4px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,.1);transition:.3s}
.cts-avatar-wrap:hover{transform:scale(1.03);box-shadow:0 6px 16px rgba(0,0,0,.15)}
.cts-avatar-img{width:100%;height:100%;object-fit:cover}
.cts-avatar-initial{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#4361ee,#3a0ca3);color:#fff;font-size:64px;font-weight:700;border-radius:50%}
.avatar-upload-info{margin-top:10px;font-size:13px;color:var(--text-light)}
.avatar-upload-message{margin-top:10px;font-size:12px;min-height:20px}

.cts-profile-container{--primary-color:#4361ee;--primary-hover:#3a56d4;--text-dark:#2d3748;--text-light:#718096;--border-color:#e2e8f0;--bg-light:#f8fafc;--bg-white:#fff;--success-color:#10b981;--error-color:#ef4444;--warning-color:#f59e0b;--shadow-sm:0 1px 3px rgba(0,0,0,.12);--shadow-md:0 4px 6px -1px rgba(0,0,0,.1);--radius:8px;--radius-lg:12px;--transition:.2s}
.cts-profile-form{max-width:100%;margin:0}
.form-section{background:var(--bg-white);border-radius:var(--radius-lg);padding:30px;margin-bottom:25px;box-shadow:var(--shadow-sm);border:1px solid var(--border-color)}
.password-section{border-left:4px solid var(--primary-color);background:linear-gradient(135deg,var(--bg-white),#f8fafc)}
.section-header{margin-bottom:25px}
.section-title{color:var(--text-dark);font-size:18px;font-weight:600;margin:0 0 8px;display:flex;align-items:center;gap:10px}
.section-title .dashicons{color:var(--primary-color);font-size:20px;width:20px;height:20px}
.section-subtitle{color:var(--text-light);font-size:14px;margin:0;font-style:italic}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:24px}
.form-group,.form-full{margin-bottom:5px}
.form-full{grid-column:1/-1}
.form-label{display:flex;align-items:center;gap:4px;margin-bottom:8px;font-weight:500;color:var(--text-dark)}
.label-text{font-size:14px}
.required{color:var(--error-color);font-size:18px;line-height:1}
.form-input,.form-textarea{width:100%;padding:12px 16px 12px 40px;border:2px solid var(--border-color);border-radius:var(--radius);font-size:14px;color:var(--text-dark);background:var(--bg-white);transition:var(--transition);box-sizing:border-box}
.form-textarea{min-height:100px;resize:vertical}
.form-input:focus,.form-textarea:focus{outline:0;border-color:var(--primary-color);box-shadow:0 0 0 3px rgba(67,97,238,.1)}
.input-with-icon{position:relative}
.input-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-light);font-size:18px;width:18px;height:18px;pointer-events:none}
.form-textarea+.input-icon{top:20px;transform:none}
.form-hint{font-size:12px;color:var(--text-light);margin-top:4px;font-style:italic}
.form-actions{background:var(--bg-white);border-radius:var(--radius-lg);padding:25px 30px;margin-top:10px;text-align:right;box-shadow:var(--shadow-sm);border:1px solid var(--border-color)}
.btn-primary{background:var(--primary-color);color:#fff;border:0;border-radius:var(--radius);padding:14px 32px;font-size:15px;font-weight:600;cursor:pointer;transition:var(--transition);display:inline-flex;align-items:center;gap:8px;box-shadow:0 2px 4px rgba(67,97,238,.3)}
.btn-primary:hover{background:var(--primary-hover);transform:translateY(-1px);box-shadow:0 4px 8px rgba(67,97,238,.3)}
.btn-primary:active{transform:none}
.btn-primary .dashicons{font-size:18px;width:18px;height:18px}
.form-message{padding:12px 16px;border-radius:var(--radius);margin-bottom:20px;font-size:14px;display:none;text-align:left;animation:slideDown .3s}

@keyframes slideDown{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:none}}

@media(max-width:1024px){.profile-layout-container{gap:30px}.form-section{padding:25px}}
@media(max-width:768px){
.profile-layout-container{grid-template-columns:1fr;gap:30px}
.profile-avatar-section{order:-1;max-width:250px;margin:0 auto}
.cts-avatar-wrap{width:150px;height:150px}
.cts-avatar-initial{font-size:48px}
.form-section{padding:20px}
.form-grid{grid-template-columns:1fr;gap:20px}
.form-actions{padding:20px;text-align:center}
.btn-primary{width:100%;justify-content:center}
}
@media(max-width:480px){
.profile-avatar-section{max-width:200px}
.cts-avatar-wrap{width:120px;height:120px}
.cts-avatar-initial{font-size:36px}
.section-title{font-size:16px}
.form-input,.form-textarea{padding:10px 14px 10px 36px;font-size:13px}
.input-icon{font-size:16px;left:10px}
.avatar-upload-info{font-size:12px}
}
@media(max-width:360px){
.profile-avatar-section{max-width:180px}
.cts-avatar-wrap{width:100px;height:100px}
.cts-avatar-initial{font-size:32px}
.form-section{padding:15px}
}
/* --- BETTER FORM STYLING --- */
        .form-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        
        .cts-input { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid #e2e8f0; 
            border-radius: 8px; 
            font-size: 14px; 
            color: #334155; 
            background: #fff;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            appearance: none; /* Removes default OS styling */
        }
        
        .cts-input:focus { 
            border-color: #846429; 
            box-shadow: 0 0 0 3px rgba(132, 100, 41, 0.15); 
            outline: none; 
        }

        /* ITINERARY ROWS (RESPONSIVE) */
        .itinerary-row { 
            background: #f8fafc; 
            border: 1px solid #e2e8f0; 
            border-radius: 10px; 
            padding: 15px; 
            margin-bottom: 15px; 
            display: flex; 
            align-items: center; 
            gap: 15px;
            transition: 0.2s;
        }
        
        .itinerary-row:hover {
            border-color: #cbd5e1;
            background: #fff;
        }

        .day-label {
            background: #2c3e50;
            color: #fff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            min-width: 60px;
            text-align: center;
        }

        .row-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            flex: 1;
        }

        .input-wrap label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 4px;
        }

        /* MOBILE FIXES */
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr 1fr; }
            
            .itinerary-row { 
                flex-direction: column; 
                align-items: flex-start; 
                padding: 20px;
            }
            
            .row-inputs {
                width: 100%;
                grid-template-columns: 1fr; /* Stack drop-downs vertically on mobile */
                gap: 10px;
            }
            
            .button-hero { width: 100% !important; }
        }
</style>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Hidden file input for avatar upload -->
    <input type="file" id="profile-pic-input-hidden" accept="image/*" style="display:none;">
    
    <!-- Payment Success Message (hidden by default, shows when returning from PesaPal) -->
    <?php if(isset($_GET['OrderTrackingId']) && isset($_GET['OrderMerchantReference'])): ?>
    <div id="cts-payment-success" style="display:none; position:fixed; top:20px; right:20px; z-index:9999; max-width:400px;">
        <div style="background:#d4edda; color:#155724; padding:20px; border-left:5px solid #28a745; border-radius:4px; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin:0 0 5px 0; color:#155724; font-size:16px; display:flex; align-items:center; gap:10px;">
                <span class="dashicons dashicons-yes-alt" style="color:#28a745;"></span> Payment Successful!
            </h3>
            <p style="margin:0; font-size:14px;">Thank you. Your payment is being verified and your receipt is generating...</p>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('#cts-payment-success').fadeIn();
        setTimeout(function(){ 
            $('#cts-payment-success').fadeOut();
            // Clean URL without refresh
            window.history.replaceState({}, document.title, window.location.pathname);
        }, 5000);
    });
    </script>
    <?php endif; ?>

    <script>
    jQuery(document).ready(function($) {
        // Update clock every second
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            $('#cts-clock').text(timeStr);
        }
        updateClock();
        setInterval(updateClock, 1000);
        
        // Profile form submission
        $('#cts-profile-form').submit(function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = form.find('button[type="submit"]');
            var msg = $('#profile-msg');
            
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Updating...');
            msg.html('').removeClass('success error');
            
            $.post(cts_vars.ajax_url, {
                action: 'cts_update_profile',
                data: form.serialize(),
                nonce: cts_vars.nonce
            }, function(response) {
                if(response.success) {
                    msg.html('<span style="color:var(--accent-color);">✓ Profile updated successfully!</span>').addClass('success');
                } else {
                    msg.html('<span style="color:#ff6b6b;">✗ ' + response.data.message + '</span>').addClass('error');
                }
                btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Update Profile');
            }).fail(function() {
                msg.html('<span style="color:#ff6b6b;">✗ An error occurred. Please try again.</span>').addClass('error');
                btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Update Profile');
            });
        });
        
        // Avatar upload
        window.ctsUploadAvatar = function(input) {
            var file = input.files[0];
            if (!file) return;
            
            // Validate file size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                $('#avatar-upload-msg').html('<span style="color:#ff6b6b;">File too large. Maximum size is 2MB.</span>');
                return;
            }
            
            // Validate file type
            if (!file.type.match('image.*')) {
                $('#avatar-upload-msg').html('<span style="color:#ff6b6b;">Please select an image file.</span>');
                return;
            }
            
            var formData = new FormData();
            formData.append('action', 'cts_upload_avatar');
            formData.append('nonce', cts_vars.nonce);
            formData.append('avatar', file);
            
            $('#avatar-upload-msg').html('<span style="color:var(--primary-color);">Uploading...</span>');
            
            $.ajax({
                url: cts_vars.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#avatar-upload-msg').html('<span style="color:var(--accent-color);">✓ Avatar updated!</span>');
                        
                        // Update all avatar previews
                        $('#sidebar-avatar-preview').attr('src', response.data.url).show();
                        $('#sidebar-avatar-initial').hide();
                        $('#profile-avatar-preview').attr('src', response.data.url).show();
                        $('#profile-avatar-initial').hide();
                    } else {
                        $('#avatar-upload-msg').html('<span style="color:#ff6b6b;">✗ ' + response.data.message + '</span>');
                    }
                },
                error: function() {
                    $('#avatar-upload-msg').html('<span style="color:#ff6b6b;">✗ Upload failed. Please try again.</span>');
                }
            });
        };
        
        // PesaPal Pay Now Button Handler
        $(document).on('click', '.cts-pay-btn', function(e){
            e.preventDefault();
            var btn = $(this);
            var originalText = btn.html();
            btn.html('<span class="dashicons dashicons-update" style="animation:spin 1s linear infinite;"></span> Processing...').prop('disabled', true);
            
            // Add spinner CSS if not present
            if (!$('#spin-css').length) {
                $('head').append('<style id="spin-css">@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>');
            }
            
            $.post(cts_vars.ajax_url, {
                action: 'cts_init_payment',
                quote_id: btn.data('qid'),
                nonce: cts_vars.nonce
            }, function(res){
                if(res.success) {
                    window.location.href = res.data.redirect_url; // Redirect to PesaPal
                } else {
                    alert(res.data.message);
                    btn.html(originalText).prop('disabled', false);
                }
            }).fail(function(){
                alert('Network error. Please try again.');
                btn.html(originalText).prop('disabled', false);
            });
        });
    });
    
    // Dashboard tab switching
    window.ctsDashTab = function(tabId, clickedElement) {
        // Check if element is disabled (for non-approved users)
        if(jQuery(clickedElement).hasClass('disabled')) return;
        
        // Update active states
        jQuery('.nav-link').removeClass('active');
        jQuery(clickedElement).addClass('active');
        
        // Show selected tab
        jQuery('.cts-tab-content').removeClass('active');
        jQuery('#' + tabId).addClass('active');
        
        // Scroll to top of content
        jQuery('.cts-tab-content.active')[0].scrollTop = 0;
        
        // Update URL hash
        history.pushState(null, null, '#' + tabId);
    };
// 1. Pass PHP Data to JS (Destinations List)
    var ctsDests = <?php echo json_encode($dests); ?>;

jQuery(document).ready(function($){
    // 1. Tab Switcher
    window.ctsDashTab = function(t, el){
        $('.nav-link').removeClass('active'); $(el).addClass('active');
        $('.cts-tab-content').removeClass('active'); $('#'+t).addClass('active');
    };

    // 2. Render Daily Rows
    function renderRows() {
        var days = parseInt($('#cq_days').val()) || 1;
        var html = '';
        var dOpts = '<option value="">-- Select Destination --</option>';
        if(ctsDests) ctsDests.forEach(function(d){ dOpts += `<option value="${d.term_id}">${d.name}</option>`; });

        for(var i=1; i<=days; i++) {
            html += `
            <div class="itinerary-row" style="background:#fff; border:1px solid #ddd; padding:15px; margin-bottom:15px; border-radius:8px;">
                <div style="font-weight:bold; margin-bottom:10px; color:#2c3e50;">Day ${i}</div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div>
                        <label style="font-size:11px; font-weight:bold; color:#666;">DESTINATION</label>
                        <select class="cts-input dest-select" name="days[${i}][dest]" required>${dOpts}</select>
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:bold; color:#666;">ACCOMMODATION</label>
                        <select class="cts-input hotel-select" name="days[${i}][hotel]" required disabled><option>Select Dest First</option></select>
                    </div>
                </div>
                <div class="activities-wrapper" style="margin-top:10px; padding-top:10px; border-top:1px dashed #eee;">
                    <label style="font-size:11px; font-weight:bold; color:#666;">AVAILABLE ACTIVITIES (Select Multiple)</label>
                    <div class="activities-checkboxes" style="display:flex; flex-wrap:wrap; gap:10px; margin-top:5px; font-size:13px; color:#555;">
                        <em style="color:#999;">Select a destination to see activities...</em>
                    </div>
                </div>
            </div>`;
        }
        $('#client-itinerary-rows').html(html);
    }
    $('#cq_days').on('change', renderRows);
    renderRows(); 

    // 3. Child Ages Logic
    $('#cq_kids').on('change keyup', function(){
        var count = parseInt($(this).val()) || 0;
        var box = $('#child-ages-container');
        var inputs = $('#child-ages-inputs');
        inputs.html('');
        
        if(count > 0) {
            box.slideDown();
            for(var k=1; k<=count; k++) {
                inputs.append(`<input type="number" name="child_ages[]" class="cts-input" placeholder="Age Child ${k}" style="width:100px;" required>`);
            }
        } else {
            box.slideUp();
        }
    });

    // 4. Load Hotels AND Activities (The Fix)
    $(document).on('change', '.dest-select', function(){
        var destId = $(this).val();
        var row = $(this).closest('.itinerary-row');
        var hSel = row.find('.hotel-select');
        var actDiv = row.find('.activities-checkboxes');
        var dayIndex = row.index() + 1;

        if(!destId) return;

        hSel.html('<option>Loading...</option>').prop('disabled', true);
        actDiv.html('Loading activities...');

        $.post(cts_vars.ajax_url, {
            action: 'cts_client_get_dest_data', // New backend function
            dest_id: destId,
            nonce: cts_vars.nonce
        }, function(res){
            if(res.success) {
                // Populate Hotels
                var hOpts = '<option value="">-- Select Hotel --</option>';
                res.data.hotels.forEach(function(h){ hOpts += `<option value="${h.id}">${h.name}</option>`; });
                hSel.html(hOpts).prop('disabled', false);

                // Populate Activities Checkboxes
                var actHtml = '';
                if(res.data.activities.length > 0) {
                    res.data.activities.forEach(function(a){
                        actHtml += `<label style="display:flex; align-items:center; gap:5px; background:#f8f9fa; padding:5px 10px; border-radius:15px; border:1px solid #ddd;">
                            <input type="checkbox" name="days[${dayIndex}][activities][]" value="${a.id}"> ${a.name}
                        </label>`;
                    });
                } else {
                    actHtml = 'No activities found.';
                }
                actDiv.html(actHtml);
            }
        });
    });

    // 5. Submit Quote
    $('#client-quote-form').submit(function(e){
        e.preventDefault();
        $('#cq_loading').show();
        $('#quote-result-area').hide();

        // Gather Rows
        var itinerary = [];
        $('#client-itinerary-rows .itinerary-row').each(function(idx){
            var dayIdx = idx + 1;
            var acts = [];
            $(this).find('input[type="checkbox"]:checked').each(function(){ acts.push($(this).val()); });
            
            itinerary.push({
                dest: $(this).find('.dest-select').val(),
                hotel: $(this).find('.hotel-select').val(),
                activities: acts
            });
        });

        // Gather Ages
        var ages = [];
        $('input[name="child_ages[]"]').each(function(){ ages.push($(this).val()); });

        var data = {
            action: 'cts_client_save_quote',
            nonce: cts_vars.nonce,
            start: $('#cq_start').val(),
            days: $('#cq_days').val(),
            adults: $('#cq_adults').val(),
            kids: $('#cq_kids').val(),
            child_ages: ages,
            itinerary: itinerary
        };

        $.post(cts_vars.ajax_url, data, function(res){
            $('#cq_loading').hide();
            if(res.success){
                $('#disp_adult_pp').text('$' + res.data.pp_adult);
                $('#disp_child_pp').text('$' + res.data.pp_child);
                $('#disp_total').text('$' + res.data.total);
                $('#cq_pdf_btn').attr('href', res.data.pdf_link);
                $('#cq_wa_btn').attr('href', res.data.wa_link);
                $('#quote-result-area').fadeIn();
            } else { alert(res.data.message); }
        });
    });
});
    // Handle hash on page load
    jQuery(document).ready(function($) {
        if (window.location.hash) {
            var tabId = window.location.hash.substring(1);
            var navLink = $('.nav-link').filter(function() {
                return $(this).text().toLowerCase().includes(tabId.toLowerCase());
            }).first();
            
            if (navLink.length) {
                setTimeout(function() {
                    navLink.click();
                }, 100);
            }
        }
    });

    </script>
    <?php
    return ob_get_clean();
}

// D. REAL-TIME QUOTE CARD RENDERER (Merged with your real-time data)
function cts_render_quote_card_real_time($q, $index) {
    if (!is_array($q)) return;
    
    $pid = isset($q['tour_id']) ? intval($q['tour_id']) : 0;
    $tour = $pid ? get_post($pid) : null;
    if(!$tour) return;
    
    $img = get_the_post_thumbnail_url($pid, 'medium');
    $st = isset($q['status']) ? $q['status'] : 'pending';
    
    // TIME & CLIENT INFO
    $created_time = isset($q['created_at']) ? date('M j, Y g:i A', $q['created_at']) : 'N/A';
    $client_name = isset($q['client_name']) ? $q['client_name'] : 'Guest';
    $client_email = isset($q['client_email']) ? $q['client_email'] : '';

    // Status Logic
    $status_class = "status-pending";
    $status_label = "Negotiation";
    $show_invoice = false;
    $show_receipt = false;
    $show_conf = false;
    $show_voucher = false;
    $show_pay = false;
    
    if ($st == 'pending') {
        $status_class = "status-pending";
        $status_label = "Negotiation";
    } elseif ($st == 'confirmed') {
        $status_class = "status-confirmed";
        $status_label = "Payment Due";
        $show_invoice = true;
        $show_pay = true;
    } elseif ($st == 'paid_partial') {
        $status_class = "status-paid";
        $status_label = "Deposit Paid";
        $show_invoice = true;
        $show_conf = true;
        $show_pay = true;
    } elseif ($st == 'paid_full') {
        $status_class = "status-paid";
        $status_label = "Confirmed Safari";
        $show_receipt = true;
        $show_conf = true;
        $show_voucher = true;
    }
    
    // Links
    $base_url = home_url('/');
    $quote_url = add_query_arg(['cts_doc_type'=>'quote', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $inv_url = add_query_arg(['cts_doc_type'=>'invoice', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $rec_url = add_query_arg(['cts_doc_type'=>'receipt', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $conf_url = add_query_arg(['cts_doc_type'=>'confirmation', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $vouch_url = add_query_arg(['cts_doc_type'=>'voucher', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $itinerary_url = add_query_arg(['cts_doc_type'=>'itinerary', 'qid'=>$q['id'], 'cts_tour_id'=>$pid], $base_url);
    $edit_url = add_query_arg(['travel_date' => $q['date'] ?? ''], get_permalink($pid));
    
    // Format price
    $total_price = isset($q['total']) ? floatval($q['total']) : 0;
    $formatted_price = '$' . number_format($total_price, 2);
    ?>
    <div class="cts-quote-card">
        <div style="position:relative;">
            <?php if($img): ?>
                <img src="<?php echo esc_url($img); ?>" class="cts-quote-image" alt="<?php echo esc_attr($tour->post_title); ?>">
            <?php else: ?>
                <div style="height:150px; background:#f1f5f9; display:flex; align-items:center; justify-content:center;">
                    <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--primary-color);"></span>
                </div>
            <?php endif; ?>
            <span class="status-badge <?php echo $status_class; ?>"><?php echo esc_html($status_label); ?></span>
        </div>
        <div class="cts-quote-content">
            <h4 class="cts-quote-title"><?php echo esc_html($tour->post_title); ?></h4>
            <div class="cts-quote-meta">
                <div style="display:flex; align-items:center; gap:5px; margin-bottom:5px;">
                    <span class="dashicons dashicons-calendar" style="font-size:12px; color:var(--primary-color);"></span>
                    <span>Created: <?php echo $created_time; ?></span>
                </div>
                <div style="display:flex; align-items:center; gap:5px;">
                    <span class="dashicons dashicons-admin-users" style="font-size:12px; color:var(--primary-color);"></span>
                    <span><?php echo esc_html($client_name); ?></span>
                </div>
            </div>
            <div class="cts-quote-details">
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:var(--text-light);">Travel Date:</span>
                    <span style="font-weight:500;"><?php echo isset($q['date']) ? esc_html($q['date']) : 'N/A'; ?></span>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:var(--text-light);">Total Cost:</span>
                    <span style="font-weight:700; color:var(--accent-color); font-size:16px;"><?php echo $formatted_price; ?></span>
                </div>
            </div>
            <div class="cts-quote-actions">
                <a href="<?php echo esc_url($quote_url); ?>" target="_blank" class="btn-quote">
                    <span class="dashicons dashicons-visibility"></span> Quote
                </a>
                
                <?php if($show_invoice): ?>
                    <a href="<?php echo esc_url($inv_url); ?>" target="_blank" class="btn-quote btn-invoice">
                        <span class="dashicons dashicons-media-document"></span> Invoice
                    </a>
                <?php endif; ?>
                
                <?php if($show_receipt): ?>
                    <a href="<?php echo esc_url($rec_url); ?>" target="_blank" class="btn-quote btn-receipt">
                        <span class="dashicons dashicons-money-alt"></span> Receipt
                    </a>
                <?php endif; ?>
                
                <?php if($show_conf): ?>
                    <a href="<?php echo esc_url($conf_url); ?>" target="_blank" class="btn-quote" style="background:#e67e22;">
                        <span class="dashicons dashicons-yes-alt"></span> Confirmation
                    </a>
                <?php endif; ?>
                
                <?php if($show_voucher): ?>
                    <a href="<?php echo esc_url($vouch_url); ?>" target="_blank" class="btn-quote btn-voucher">
                        <span class="dashicons dashicons-tickets-alt"></span> Voucher
                    </a>
                <?php endif; ?>
                
                <?php if($show_pay): ?>
                    <button type="button" class="btn-quote btn-pay cts-pay-btn" data-qid="<?php echo esc_attr($q['id']); ?>" style="grid-column:span 2;">
                        <span class="dashicons dashicons-cart"></span> Pay Now
                    </button>
                <?php endif; ?>
                
                <?php if($st == 'pending'): ?>
                    <a href="<?php echo esc_url($edit_url); ?>" class="btn-quote" style="background:transparent; color:var(--primary-color); border:2px solid var(--primary-color);">
                        <span class="dashicons dashicons-edit"></span> Edit
                    </a>
                <?php endif; ?>
                
                <a href="<?php echo esc_url($itinerary_url); ?>" target="_blank" class="btn-quote" style="background:transparent; color:var(--secondary-color); border:2px solid var(--secondary-color);">
                    <span class="dashicons dashicons-calendar-alt"></span> Itinerary
                </a>
            </div>
        </div>
    </div>
    <?php
}

// E. AJAX HANDLERS FOR DASHBOARD (Merged with your real-time handlers)
add_action('wp_ajax_cts_custom_login', 'cts_custom_login_handler');
add_action('wp_ajax_nopriv_cts_custom_login', 'cts_custom_login_handler');
function cts_custom_login_handler() {
    check_ajax_referer('cts_dashboard_nonce', 'security');
    
    $creds = array(
        'user_login'    => sanitize_user($_POST['log']),
        'user_password' => $_POST['pwd'],
        'remember'      => true
    );
    
    $user = wp_signon($creds, is_ssl());
    
    if (is_wp_error($user)) {
        wp_send_json_error(array('message' => 'Invalid email or password'));
    }
    
    wp_send_json_success();
}

add_action('wp_ajax_cts_register_user', 'cts_register_user_handler');
add_action('wp_ajax_nopriv_cts_register_user', 'cts_register_user_handler');
function cts_register_user_handler() {
    // First check if nonce exists
    if (!isset($_POST['nonce'])) {
        wp_send_json_error(array('message' => 'Security token missing.'));
    }
    
    $nonce = sanitize_text_field($_POST['nonce']);
    
    // Verify nonce with correct action
    if (!wp_verify_nonce($nonce, 'cts_dashboard_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed. Please refresh the page.'));
    }
    
    $email = sanitize_email($_POST['email']);
    $password = sanitize_text_field($_POST['password']);
    $name = sanitize_text_field($_POST['name']);
    $phone = sanitize_text_field($_POST['phone']);
    
    // Validate inputs
    if (!is_email($email)) {
        wp_send_json_error(array('message' => 'Please enter a valid email address.'));
    }
    
    if (strlen($password) < 6) {
        wp_send_json_error(array('message' => 'Password must be at least 6 characters long.'));
    }
    
    if (username_exists($email) || email_exists($email)) {
        wp_send_json_error(array('message' => 'Email already registered. Please use a different email or login.'));
    }
    
    $user_id = wp_create_user($email, $password, $email);
    
    if (is_wp_error($user_id)) {
        wp_send_json_error(array('message' => $user_id->get_error_message()));
    }
    
    // Update user meta
    $name_parts = explode(' ', $name, 2);
    wp_update_user(array(
        'ID' => $user_id,
        'first_name' => $name_parts[0],
        'last_name' => isset($name_parts[1]) ? $name_parts[1] : '',
        'display_name' => $name,
        'role' => 'traveler'
    ));
    
    update_user_meta($user_id, 'phone_number', $phone);
    
    // Auto login
    $creds = array(
        'user_login' => $email,
        'user_password' => $password,
        'remember' => true
    );
    
    $user = wp_signon($creds, is_ssl());
    
    if (is_wp_error($user)) {
        wp_send_json_error(array('message' => 'Account created but login failed. Please try logging in manually.'));
    }
    
    wp_send_json_success(array(
        'redirect' => home_url('/my-dashboard/'),
        'message' => 'Account created successfully!'
    ));
}

add_action('wp_ajax_cts_update_profile', 'cts_update_profile_handler');
function cts_update_profile_handler() {
    check_ajax_referer('cts_dashboard_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
    }
    
    $user_id = get_current_user_id();
    parse_str($_POST['data'], $data);
    
    // Update basic user data
    $userdata = array('ID' => $user_id);
    
    if (!empty($data['display_name'])) {
        $userdata['display_name'] = sanitize_text_field($data['display_name']);
    }
    
    if (!empty($data['first_name'])) {
        $userdata['first_name'] = sanitize_text_field($data['first_name']);
    }
    
    if (!empty($data['last_name'])) {
        $userdata['last_name'] = sanitize_text_field($data['last_name']);
    }
    
    if (!empty($data['email']) && $data['email'] !== wp_get_current_user()->user_email) {
        if (email_exists($data['email']) && email_exists($data['email']) !== $user_id) {
            wp_send_json_error(array('message' => 'Email already in use'));
        }
        $userdata['user_email'] = sanitize_email($data['email']);
    }
    
    wp_update_user($userdata);
    
    // Update user meta
    $meta_fields = array('phone', 'nationality', 'address');
    foreach ($meta_fields as $field) {
        if (isset($data[$field])) {
            update_user_meta($user_id, $field, sanitize_text_field($data[$field]));
        }
    }
    
    // Also update phone_number (for compatibility with your system)
    if (isset($data['phone'])) {
        update_user_meta($user_id, 'phone_number', sanitize_text_field($data['phone']));
    }
    
    // Update password if provided
    if (!empty($data['new_password']) && $data['new_password'] === $data['confirm_password']) {
        wp_set_password($data['new_password'], $user_id);
    } elseif (!empty($data['new_password']) && $data['new_password'] !== $data['confirm_password']) {
        wp_send_json_error(array('message' => 'Passwords do not match'));
    }
    
    wp_send_json_success();
}

add_action('wp_ajax_cts_upload_avatar', 'cts_upload_avatar_handler');
function cts_upload_avatar_handler() {
    check_ajax_referer('cts_dashboard_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
    }
    
    if (!function_exists('wp_handle_upload')) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
    }
    
    $uploadedfile = $_FILES['avatar'];
    $upload_overrides = array('test_form' => false);
    
    $movefile = wp_handle_upload($uploadedfile, $upload_overrides);
    
    if ($movefile && !isset($movefile['error'])) {
        $user_id = get_current_user_id();
        
        // Delete old avatar if exists
        $old_avatar = get_user_meta($user_id, '_cts_user_avatar', true);
        if ($old_avatar) {
            wp_delete_attachment($old_avatar, true);
        }
        
        // Create attachment
        $filename = $movefile['file'];
        $filetype = wp_check_filetype(basename($filename), null);
        $attachment = array(
            'post_mime_type' => $filetype['type'],
            'post_title' => 'Avatar for user ' . $user_id,
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attach_id = wp_insert_attachment($attachment, $filename);
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attach_data = wp_generate_attachment_metadata($attach_id, $filename);
        wp_update_attachment_metadata($attach_id, $attach_data);
        
        // Update user meta
        update_user_meta($user_id, '_cts_user_avatar', $attach_id);
        
        wp_send_json_success(array('url' => wp_get_attachment_image_url($attach_id, 'thumbnail')));
    } else {
        wp_send_json_error(array('message' => $movefile['error']));
    }
}

// PesaPal Payment Handler (Your existing function - keep as is)
add_action('wp_ajax_cts_init_payment', 'cts_init_payment_handler');
add_action('wp_ajax_nopriv_cts_init_payment', 'cts_init_payment_handler');
function cts_init_payment_handler() {
    check_ajax_referer('cts_dashboard_nonce', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Not logged in'));
    }
    
    $quote_id = sanitize_text_field($_POST['quote_id']);
    $user_id = get_current_user_id();
    $all_quotes = get_user_meta($user_id, '_cts_saved_quotes', true) ?: [];
    
    // Find the quote
    $quote = null;
    foreach ($all_quotes as $q) {
        if (isset($q['id']) && $q['id'] == $quote_id) {
            $quote = $q;
            break;
        }
    }
    
    if (!$quote) {
        wp_send_json_error(array('message' => 'Quote not found'));
    }
    
    // Your existing PesaPal integration code here
    // This should return the redirect URL to PesaPal
    
    // Example structure:
    $redirect_url = 'https://pesapal.com/payment/...'; // Your PesaPal redirect URL
    
    wp_send_json_success(array('redirect_url' => $redirect_url));
}

// Save Quote for Logged-in User (Your existing function)
add_action('wp_ajax_cts_save_quote_logged_in', 'cts_save_quote_logged_in');
function cts_save_quote_logged_in() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    $uid = get_current_user_id();
    $u = get_userdata($uid);
    
    // Get custom hotels from POST
    $custom_hotels = [];
    if(isset($_POST['custom_hotels']) && !empty($_POST['custom_hotels'])) {
        $custom_hotels_raw = json_decode(stripslashes($_POST['custom_hotels']), true);
        if(is_array($custom_hotels_raw)) {
            $custom_hotels = $custom_hotels_raw;
        }
    }
    
    // Prepare Data Array
    $q_data = [
        'id' => uniqid(),
        'tour_id' => intval($_POST['tour_id']),
        'pdf_link' => esc_url_raw($_POST['pdf_url']),
        'date' => sanitize_text_field($_POST['travel_date']),
        'total' => sanitize_text_field($_POST['total_cost']),
        'status' => 'pending',
        'created_at' => time(),
        
        // SNAPSHOT CLIENT DATA (The Fix)
        'client_name' => $u->display_name,
        'client_email' => $u->user_email,
        
        // NEW: Save tier and custom hotels
        'tier_key' => isset($_POST['tier_key']) ? sanitize_text_field($_POST['tier_key']) : 'hotel_mid_range',
        'custom_hotels' => $custom_hotels,
        'adults' => isset($_POST['adults']) ? intval($_POST['adults']) : 2,
        'children' => isset($_POST['children']) ? intval($_POST['children']) : 0,
        'nationality' => isset($_POST['nationality']) ? sanitize_text_field($_POST['nationality']) : 'non_resident',
        'adult_pps' => isset($_POST['adult_pps']) ? floatval($_POST['adult_pps']) : 0
    ];
    
    $q = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
    $q[] = $q_data;
    
    update_user_meta($uid, '_cts_saved_quotes', $q);
    wp_send_json_success(['redirect_url'=>home_url('/my-dashboard/')]);
}

// F. ENQUEUE SCRIPTS & STYLES
add_action('wp_enqueue_scripts', function() {
    if (has_shortcode(get_post()->post_content, 'cts_dashboard')) {
        wp_enqueue_script('jquery');
        wp_enqueue_style('dashicons');
        
        // Enqueue Inter font from Google Fonts
        wp_enqueue_style('cts-inter-font', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap');
        
        wp_localize_script('jquery', 'cts_vars', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cts_dashboard_nonce')
        ));
        // Add this to your agent portal code where you enqueue scripts
wp_localize_script('jquery', 'ctsAjaxVars', [
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('cts_agent_action')
]);
    }
});

// G. DEFAULT DASHBOARD PAGE CREATION (Runs on plugin activation)
register_activation_hook(__FILE__, 'cts_create_dashboard_page');
function cts_create_dashboard_page() {
    if (!get_page_by_path('my-dashboard')) {
        $page_data = array(
            'post_title'    => 'My Dashboard',
            'post_name'     => 'my-dashboard',
            'post_content'  => '[cts_dashboard]',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_author'   => 1,
            'menu_order'    => 0
        );
        wp_insert_post($page_data);
    }
}
/* ==========================================================================
   16. ADMIN BOOKING MANAGER (Negotiation & Payment Updates)
   ========================================================================== */
add_action('admin_menu', function() {
    add_menu_page(
        'Manage Bookings', 
        'Safari Bookings', 
        'manage_options', 
        'cts-bookings', 
        'cts_render_bookings_page', 
        'dashicons-calendar-alt', 
        31
    );
});

function cts_render_bookings_page() {
    // 1. SAVE UPDATES & EMAIL CLIENT
    if (isset($_POST['cts_update_booking']) && check_admin_referer('cts_admin_booking_nonce')) {
        $uid = isset($_POST['uid']) ? intval($_POST['uid']) : 0;
        $qid = isset($_POST['qid']) ? sanitize_text_field($_POST['qid']) : '';
        $new_status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if ($uid && $qid && $new_status) {
            $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
            if (is_array($quotes)) {
                $found = false;
                
                // Update Data
                foreach($quotes as &$q) {
                    if (isset($q['id']) && $q['id'] === $qid) {
                        $q['status'] = $new_status;
                        
                        // UPDATE PAYMENT
                        $q['paid_amount'] = isset($_POST['paid_amount']) ? floatval($_POST['paid_amount']) : 0;
                        
                        // UPDATE NEGOTIATED TOTAL (OVERRIDE)
                        if(isset($_POST['negotiated_total']) && floatval($_POST['negotiated_total']) > 0) {
                            $q['total'] = floatval($_POST['negotiated_total']);
                        }

                        $q['hotel_refs'] = isset($_POST['hotel_refs']) ? sanitize_textarea_field($_POST['hotel_refs']) : '';
                        
                        // Generate Invoice Number if missing
                        if (($new_status == 'confirmed' || strpos($new_status, 'paid') !== false) && empty($q['invoice_no'])) {
                            $q['invoice_no'] = 'INV-' . strtoupper(substr(md5($qid), 0, 6));
                        }
                        
                        $found = true;
                        break;
                    }
                }
                
                if($found) {
                    update_user_meta($uid, '_cts_saved_quotes', $quotes);
                    
                    // --- EMAIL NOTIFICATION LOGIC ---
                    $client = get_userdata($uid);
                    if ($client) {
                        $company_opts = get_option('cts_settings', []);
                        $company = isset($company_opts['company_name']) ? $company_opts['company_name'] : 'Safari Team';
                        $dash_url = home_url('/my-dashboard/');
                        $subject = ""; 
                        $msg = "";
                        
                        if($new_status == 'confirmed') {
                            $subject = "Safari Confirmed - Invoice Ready";
                            $msg = "Jambo {$client->first_name},\n\nWe have confirmed your booking details. Your Invoice is now ready.\n\nPlease login to your dashboard to view and download it:\n$dash_url\n\n- $company";
                        } 
                        elseif($new_status == 'paid_partial') {
                            $subject = "Payment Received - Confirmation Voucher";
                            $msg = "Jambo {$client->first_name},\n\nWe have received your deposit. Your Confirmation Voucher is ready to download.\n\nAccess it here:\n$dash_url\n\n- $company";
                        }
                        elseif($new_status == 'paid_full') {
                            $subject = "Payment Complete - Booking Voucher";
                            $msg = "Jambo {$client->first_name},\n\nThank you for your full payment! Your Final Booking Voucher is ready.\n\nDownload it here:\n$dash_url\n\n- $company";
                        }

                        if($subject) {
                            wp_mail($client->user_email, $subject, $msg);
                            echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> Booking updated and Email sent to ' . esc_html($client->user_email) . '.</p></div>';
                        } else {
                            echo '<div class="notice notice-success is-dismissible"><p>Booking updated successfully.</p></div>';
                        }
                    }
                }
            }
        }
    }

    // 2. LIST VIEW
    $users = get_users(['meta_key' => '_cts_saved_quotes']);
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-calendar-alt"></span> Safari Operations</h1>
        <br>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Tour</th>
                    <th>Date</th>
                    <th>Financials</th>
                    <th>Stage</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($users)): ?>
                    <tr><td colspan="6">No bookings yet.</td></tr>
                <?php endif; ?>
                <?php 
                foreach($users as $user): 
                    $quotes = get_user_meta($user->ID, '_cts_saved_quotes', true);
                    if(!is_array($quotes) || empty($quotes)) continue;
                    
                    foreach(array_reverse($quotes) as $q): 
                        if (!is_array($q)) continue;
                        
                        $tour_id = isset($q['tour_id']) ? $q['tour_id'] : 0;
                        $tour = $tour_id ? get_post($tour_id) : null;
                        $tour_title = $tour ? $tour->post_title : 'Unknown Tour';
                        
                        $st = isset($q['status']) ? $q['status'] : 'pending';
                        $paid = $q['paid_amount'] ?? 0;
                        $total = $q['total'] ?? 0;
                        $bal = floatval($total) - floatval($paid);
                        
                        $badges = [
                            'pending' => ['#f39c12', 'Negotiation'],
                            'confirmed' => ['#3498db', 'Confirmed'],
                            'paid_partial' => ['#9b59b6', 'Deposit Paid'],
                            'paid_full' => ['#27ae60', 'Fully Paid']
                        ];
                        $bg = isset($badges[$st]) ? $badges[$st][0] : '#777';
                        $lbl = isset($badges[$st]) ? $badges[$st][1] : $st;
                ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($user->display_name); ?></strong><br>
                        <a href="mailto:<?php echo esc_attr($user->user_email); ?>"><?php echo esc_html($user->user_email); ?></a><br>
                        <?php echo esc_html(get_user_meta($user->ID, 'phone_number', true)); ?>
                    </td>
                    <td><?php echo esc_html($tour_title); ?></td>
                    <td><?php echo isset($q['date']) ? esc_html($q['date']) : 'N/A'; ?></td>
                    <td>
                        Total: <strong>$<?php echo number_format(floatval($total), 2); ?></strong><br>
                        Paid: <span style="color:green;">$<?php echo number_format(floatval($paid), 2); ?></span><br>
                        <small style="color:red;">Bal: $<?php echo number_format($bal, 2); ?></small>
                    </td>
                    <td><span style="background:<?php echo esc_attr($bg); ?>; color:#fff; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:bold;"><?php echo esc_html($lbl); ?></span></td>
                    <td>
                        <button class="button button-primary cts-manage-btn" 
                            data-uid="<?php echo $user->ID; ?>" 
                            data-qid="<?php echo isset($q['id']) ? esc_attr($q['id']) : ''; ?>"
                            data-status="<?php echo esc_attr($st); ?>"
                            data-total="<?php echo esc_attr($total); ?>" 
                            data-paid="<?php echo esc_attr($paid); ?>"
                            data-refs="<?php echo isset($q['hotel_refs']) ? esc_attr($q['hotel_refs']) : ''; ?>">
                            Manage
                        </button> 
                        <?php if (isset($q['pdf_link'])): ?>
                            <a href="<?php echo esc_url($q['pdf_link']); ?>" target="_blank" class="button">PDF</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="cts-admin-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;">
        <div style="background:#fff; width:500px; margin:80px auto; padding:30px; border-radius:8px; box-shadow:0 10px 25px rgba(0,0,0,0.2);">
            <h2 style="margin-top:0;">Update Booking & Finances</h2>
            <form method="post">
                <?php wp_nonce_field('cts_admin_booking_nonce'); ?>
                <input type="hidden" name="uid" id="modal-uid">
                <input type="hidden" name="qid" id="modal-qid">
                
                <table class="form-table">
                    <tr>
                        <th>Status</th>
                        <td>
                            <select name="status" id="modal-status" style="width:100%;">
                                <option value="pending">Negotiation (Show Tiers)</option>
                                <option value="confirmed">Confirmed (Hide Tiers - Send Invoice)</option>
                                <option value="paid_partial">Partial Payment (Send Conf. Voucher)</option>
                                <option value="paid_full">Full Payment (Send Booking Voucher)</option>
                            </select>
                        </td>
                    </tr>
                    <tr style="background:#fffcf0;">
                        <th>Negotiated Total ($)</th>
                        <td>
                            <input type="number" name="negotiated_total" id="modal-total" style="width:100%;" step="0.01">
                            <p class="description">Changing this locks the final price on the itinerary.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Amount Paid ($)</th>
                        <td><input type="number" name="paid_amount" id="modal-paid" style="width:100%;" step="0.01"></td>
                    </tr>
                    <tr>
                        <th>Hotel Ref Codes</th>
                        <td>
                            <textarea name="hotel_refs" id="modal-refs" rows="4" style="width:100%;" placeholder="e.g. Sarova Mara: REF123..."></textarea>
                        </td>
                    </tr>
                </table>
                <div style="margin-top:20px; text-align:right;">
                    <button type="button" class="button" onclick="jQuery('#cts-admin-modal').hide();">Cancel</button>
                    <button type="submit" name="cts_update_booking" class="button button-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($){
        $('.cts-manage-btn').click(function(){
            $('#modal-uid').val($(this).data('uid'));
            $('#modal-qid').val($(this).data('qid'));
            $('#modal-status').val($(this).data('status'));
            $('#modal-total').val($(this).data('total')); // Pre-fill current total
            $('#modal-paid').val($(this).data('paid'));
            $('#modal-refs').val($(this).data('refs'));
            $('#cts-admin-modal').fadeIn();
        });
        
        // Close modal when clicking outside
        $(document).click(function(e) {
            if ($(e.target).attr('id') == 'cts-admin-modal') {
                $('#cts-admin-modal').hide();
            }
        });
    });
    </script>
    <?php
}
/* ==========================================================================
   17. AUTOMATED REMINDERS (Daily Cron Job)
   ========================================================================== */
if (!wp_next_scheduled('cts_daily_reminder_event')) {
    wp_schedule_event(time(), 'daily', 'cts_daily_reminder_event');
}

add_action('cts_daily_reminder_event', function() {
    $users = get_users(['meta_key' => '_cts_saved_quotes']);
    $today = new DateTime();
    $company_opts = get_option('cts_settings', []);
    $company = isset($company_opts['company_name']) ? $company_opts['company_name'] : 'Safari Team';
    $sender = get_option('admin_email');

    foreach ($users as $user) {
        if (!$user || is_wp_error($user)) continue;
        
        $quotes = get_user_meta($user->ID, '_cts_saved_quotes', true);
        if(!is_array($quotes)) continue;

        foreach ($quotes as $q) {
            if (!is_array($q)) continue;
            
            // Only remind confirmed/paid trips
            $status = isset($q['status']) ? $q['status'] : '';
            if (!in_array($status, ['confirmed', 'paid_partial', 'paid_full'])) continue;

            $trip_date_str = isset($q['date']) ? $q['date'] : '';
            if (empty($trip_date_str)) continue;
            
            try {
                $trip_date = new DateTime($trip_date_str);
                $interval = $today->diff($trip_date);
                $days = $interval->days;

                // Trigger on specific days (e.g., 30, 7, 1 days before)
                if ($interval->invert == 0 && in_array($days, [30, 7, 1])) {
                    $tour_id = isset($q['tour_id']) ? $q['tour_id'] : 0;
                    $tour_title = $tour_id ? get_the_title($tour_id) : 'Your Safari';
                    
                    $subject = "Upcoming Safari Reminder: $days Days to Go!";
                    $msg = "Jambo {$user->first_name}!\n\nThis is a reminder that your safari '{$tour_title}' starts in $days days.\n\nPlease check your dashboard for any pending items or vouchers.\n\nSee you soon!\n$company";
                    wp_mail($user->user_email, $subject, $msg, ['From: '.$company.' <'.$sender.'>']);
                }
            } catch (Exception $e) {
                // Date parsing error, skip this quote
                continue;
            }
        }
    }
});

/* ==========================================================================
   18. DYNAMIC THEME STYLING (Injects User Colors)
   ========================================================================== */
add_action('wp_head', 'cts_dynamic_theme_css');
function cts_dynamic_theme_css() {
    $opts = get_option('cts_settings', []);
    
    // Fetch Settings or Defaults
    $prim = isset($opts['primary_color']) ? $opts['primary_color'] : '#846429';
    $sec  = isset($opts['secondary_color']) ? $opts['secondary_color'] : '#2c3e50';
    $bg   = isset($opts['bg_color']) ? $opts['bg_color'] : '#f4f6f8';
    $text = isset($opts['text_color']) ? $opts['text_color'] : '#444444';
    $h_font = isset($opts['heading_font']) ? $opts['heading_font'] : 'Playfair Display';
    $b_font = isset($opts['body_font']) ? $opts['body_font'] : 'Lato';
    $h1_sz  = (isset($opts['h1_size']) ? $opts['h1_size'] : '38') . 'px';

    // Google Fonts Import
    $h_font_safe = urlencode($h_font);
    $b_font_safe = urlencode($b_font);
    $fonts = "$h_font_safe:400,700|$b_font_safe:300,400,700";
    ?>
    <link href='https://fonts.googleapis.com/css?family=<?php echo $fonts; ?>&display=swap' rel='stylesheet'>
    <style>
/* THEME (COMPRESSED + FIXED) */
body{font-family:'<?php echo esc_js($b_font); ?>',sans-serif;color:<?php echo esc_attr($text); ?>;background:<?php echo esc_attr($bg); ?>}
h1,h2,h3,h4,h5,h6{font-family:'<?php echo esc_js($h_font); ?>',serif;color:<?php echo esc_attr($sec); ?>}
h1{font-size:<?php echo esc_attr($h1_sz); ?>}

a{color:<?php echo esc_attr($prim); ?>;text-decoration:none}
a:hover{color:<?php echo esc_attr($sec); ?>}

.button,.cts-btn,button[type=submit]{background:<?php echo esc_attr($prim); ?>!important;color:#fff!important;border:0;border-radius:4px;font-family:'<?php echo esc_js($b_font); ?>',sans-serif;text-transform:uppercase;font-weight:700;transition:.3s}
.button:hover,.cts-btn:hover,button[type=submit]:hover{background:<?php echo esc_attr($sec); ?>!important;transform:translateY(-2px)}

.cts-sidebar{background:<?php echo esc_attr($sec); ?>} /* FIXED: was empty */
.cts-nav-item.active{border-left-color:<?php echo esc_attr($prim); ?>!important;background:rgba(255,255,255,.05)}
.cts-nav-item:hover{color:<?php echo esc_attr($prim); ?>!important}
.cts-avatar-wrap{background:<?php echo esc_attr($prim); ?>!important}

.cts-hero h1{color:#fff}
.cts-timeline-dot{border-color:<?php echo esc_attr($prim); ?>!important}
.cts-day-card{border-left-color:<?php echo esc_attr($prim); ?>!important}
.cts-price-tag{color:<?php echo esc_attr($sec); ?>!important}

.cts-tab.active{border-bottom-color:<?php echo esc_attr($prim); ?>!important;color:<?php echo esc_attr($prim); ?>!important}

input:focus,select:focus,textarea:focus{border-color:<?php echo esc_attr($prim); ?>!important;outline:0}
</style>
    <?php
}
/* ==========================================================================
   19. SUPER ADMIN DASHBOARD LOGIC (Unified Management)
   ========================================================================== */
add_shortcode('cts_super_admin_logic', 'cts_render_super_admin');

function cts_render_super_admin() {
    if (!current_user_can('edit_posts')) return '<div style="padding:20px; color:red;">Access Denied</div>';
    
    // --- 1. HANDLE FORM SUBMISSIONS ---
    // A. Update Booking Status
    if (isset($_POST['cts_update_booking']) && check_admin_referer('cts_sa_nonce')) {
        $uid = intval($_POST['uid']);
        $qid = sanitize_text_field($_POST['qid']);
        $new_status = sanitize_text_field($_POST['status']);
        $quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        $found = false;
        
        foreach($quotes as &$q) {
            if($q['id'] === $qid) {
                $q['status'] = $new_status;
                $q['paid_amount'] = floatval($_POST['paid_amount']);
                $q['hotel_refs'] = sanitize_textarea_field($_POST['hotel_refs']);
                
                if (($new_status == 'confirmed' || strpos($new_status, 'paid') !== false) && empty($q['invoice_no'])) {
                    $q['invoice_no'] = 'INV-' . strtoupper(substr(md5($qid), 0, 6));
                }
                $found = true; break;
            }
        }
        if($found) {
            update_user_meta($uid, '_cts_saved_quotes', $quotes);
            echo '<div style="background:#d4edda; color:#155724; padding:15px; border-radius:4px; margin-bottom:20px; border:1px solid #c3e6cb;">Booking Updated Successfully!</div>';
        }
    }

    // B. Save Global Settings
    if (isset($_POST['cts_save_settings']) && check_admin_referer('cts_sa_nonce')) {
        $settings = [];
        foreach($_POST['cts_settings'] as $key => $val) { $settings[$key] = wp_kses_post($val); }
        update_option('cts_settings', $settings);
        echo '<div style="background:#d4edda; color:#155724; padding:15px; border-radius:4px; margin-bottom:20px; border:1px solid #c3e6cb;">System Settings Saved!</div>';
    }

    // --- 2. GATHER DATA ---
    $users = get_users();
    $tours = get_posts(['post_type'=>'tours', 'numberposts'=>-1, 'post_status'=>'publish']);
    $hotels = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1, 'post_status'=>'publish']);
    $cars = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1, 'post_status'=>'publish']);
    
    $total_bookings = 0;
    $total_revenue = 0;
    foreach($users as $u) {
        $qs = get_user_meta($u->ID, '_cts_saved_quotes', true);
        if(is_array($qs)) {
            $total_bookings += count($qs);
            foreach($qs as $q) $total_revenue += floatval($q['paid_amount'] ?? 0);
        }
    }
    
    ob_start();
    ?>
    
    <div id="panel-dashboard" class="cts-panel cts-default-panel">
        <div class="cts-admin-header">
            <h2 class="cts-admin-title">Overview</h2>
            <span style="color:#777; font-weight:bold;"><?php echo date('F j, Y'); ?></span>
        </div>
        
        <div class="stats-grid">
            <div class="stat-box"><span class="stat-num"><?php echo count($tours); ?></span><span class="stat-label">Active Packages</span></div>
            <div class="stat-box"><span class="stat-num"><?php echo $total_bookings; ?></span><span class="stat-label">Total Quotes</span></div>
            <div class="stat-box"><span class="stat-num"><?php echo count($users); ?></span><span class="stat-label">Clients</span></div>
            <div class="stat-box" style="border-bottom-color:#27ae60;"><span class="stat-num" style="color:#27ae60;">$<?php echo number_format($total_revenue); ?></span><span class="stat-label">Revenue</span></div>
        </div>

        <div class="cts-card">
            <h3 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:15px;">Latest Activity</h3>
            <?php cts_render_booking_table_frontend(5); ?>
        </div>
    </div>

    <div id="panel-bookings" class="cts-panel">
        <div class="cts-admin-header"><h2 class="cts-admin-title">Manage Bookings</h2></div>
        <div class="cts-card">
            <?php cts_render_booking_table_frontend(-1); ?>
        </div>
    </div>

    <div id="panel-tours" class="cts-panel">
        <div class="cts-admin-header">
            <h2 class="cts-admin-title">Safari Packages</h2>
            <a href="<?php echo admin_url('post-new.php?post_type=tours'); ?>" target="_blank" class="btn-action btn-green">+ New Package</a>
        </div>
        <div class="cts-card">
            <table class="cts-table">
                <thead><tr><th>Package Name</th><th>Duration</th><th>Start Price</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($tours as $t): $d = get_post_meta($t->ID, '_tour_days', true); $p = get_post_meta($t->ID, '_base_price_adult', true); ?>
                    <tr>
                        <td><strong><?php echo esc_html($t->post_title); ?></strong></td>
                        <td><?php echo $d; ?> Days</td>
                        <td>$<?php echo number_format((float)$p); ?></td>
                        <td><a href="<?php echo get_edit_post_link($t->ID); ?>" target="_blank" class="btn-action btn-blue">Edit</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-accomm" class="cts-panel">
        <div class="cts-admin-header">
            <h2 class="cts-admin-title">Hotels & Lodges</h2>
            <a href="<?php echo admin_url('post-new.php?post_type=accommodation'); ?>" target="_blank" class="btn-action btn-green">+ New Hotel</a>
        </div>
        <div class="cts-card">
            <table class="cts-table">
                <thead><tr><th>Name</th><th>Location</th><th>Tier</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($hotels as $h): $loc = wp_get_post_terms($h->ID, 'destination', ['fields'=>'names']); $tier = wp_get_post_terms($h->ID, 'accommodation_tier', ['fields'=>'names']); ?>
                    <tr>
                        <td><strong><?php echo esc_html($h->post_title); ?></strong></td>
                        <td><?php echo implode(', ', $loc); ?></td>
                        <td><?php echo implode(', ', $tier); ?></td>
                        <td><a href="<?php echo get_edit_post_link($h->ID); ?>" target="_blank" class="btn-action btn-blue">Edit</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-vehicles" class="cts-panel">
        <div class="cts-admin-header">
            <h2 class="cts-admin-title">Vehicle Fleet</h2>
            <a href="<?php echo admin_url('post-new.php?post_type=vehicle'); ?>" target="_blank" class="btn-action btn-green">+ New Vehicle</a>
        </div>
        <div class="cts-card">
            <table class="cts-table">
                <thead><tr><th>Vehicle</th><th>Capacity</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($cars as $c): $cap = get_post_meta($c->ID, '_capacity', true); ?>
                    <tr>
                        <td><strong><?php echo esc_html($c->post_title); ?></strong></td>
                        <td><?php echo $cap; ?> Pax</td>
                        <td><a href="<?php echo get_edit_post_link($c->ID); ?>" target="_blank" class="btn-action btn-blue">Edit</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-users" class="cts-panel">
        <div class="cts-admin-header"><h2 class="cts-admin-title">Registered Clients</h2></div>
        <div class="cts-card">
            <table class="cts-table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td><?php echo esc_html($u->display_name); ?></td>
                        <td><?php echo esc_html($u->user_email); ?></td>
                        <td><?php echo esc_html(get_user_meta($u->ID, 'phone_number', true)); ?></td>
                        <td><?php echo implode(', ', $u->roles); ?></td>
                        <td><a href="<?php echo edit_user_link($u->ID); ?>" target="_blank" class="btn-action btn-dark">Edit</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="panel-settings" class="cts-panel">
        <div class="cts-admin-header"><h2 class="cts-admin-title">Global Settings</h2></div>
        <div class="cts-card">
            <form method="post">
                <?php wp_nonce_field('cts_sa_nonce'); ?>
                <?php $opts = get_option('cts_settings'); ?>
                
                <div class="cts-form-row"><div class="cts-form-label">Company Name</div><input type="text" name="cts_settings[company_name]" value="<?php echo esc_attr($opts['company_name']??''); ?>" class="cts-form-input"></div>
                <div class="cts-form-row"><div class="cts-form-label">Email</div><input type="text" name="cts_settings[email]" value="<?php echo esc_attr($opts['email']??''); ?>" class="cts-form-input"></div>
                <div class="cts-form-row"><div class="cts-form-label">Phone</div><input type="text" name="cts_settings[phone]" value="<?php echo esc_attr($opts['phone']??''); ?>" class="cts-form-input"></div>
                
                <div class="cts-form-row"><div class="cts-form-label">Bank Details</div><textarea name="cts_settings[pay_details]" class="cts-form-textarea"><?php echo esc_textarea($opts['pay_details']??''); ?></textarea></div>
                
                <button type="submit" name="cts_save_settings" class="btn-action btn-green" style="font-size:14px; padding:10px 25px;">Save Settings</button>
            </form>
        </div>
    </div>

    <div id="cts-sa-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:#fff; width:500px; padding:30px; border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
            <h3 style="margin-top:0; color:#2c3e50;">Manage Booking</h3>
            <form method="post">
                <?php wp_nonce_field('cts_sa_nonce'); ?>
                <input type="hidden" name="uid" id="sa-uid">
                <input type="hidden" name="qid" id="sa-qid">
                
                <label style="display:block; margin-bottom:5px; font-weight:bold;">Status:</label>
                <select name="status" id="sa-status" class="cts-form-select" style="margin-bottom:15px;">
                    <option value="pending">Negotiation (Pending)</option>
                    <option value="confirmed">Confirmed (Invoice)</option>
                    <option value="paid_partial">Partial Payment</option>
                    <option value="paid_full">Fully Paid</option>
                </select>
                
                <label style="display:block; margin-bottom:5px; font-weight:bold;">Total Paid ($):</label>
                <input type="number" name="paid_amount" id="sa-paid" class="cts-form-input" style="margin-bottom:15px;" step="0.01">
                
                <label style="display:block; margin-bottom:5px; font-weight:bold;">Internal Notes / Ref Codes:</label>
                <textarea name="hotel_refs" id="sa-refs" class="cts-form-textarea" style="margin-bottom:20px; height:100px;"></textarea>
                
                <div style="text-align:right;">
                    <button type="button" class="btn-action btn-red" onclick="window.closeSaModal()">Close</button>
                    <button type="submit" name="cts_update_booking" class="btn-action btn-green">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// HELPER TO RENDER TABLE (Shared by Dashboard & Bookings Panel)
function cts_render_booking_table_frontend($limit = -1) {
    $users = get_users(['meta_key' => '_cts_saved_quotes']);
    echo '<table class="cts-table"><thead><tr><th>Client</th><th>Tour</th><th>Date</th><th>Status</th><th>Payment</th><th>Action</th></tr></thead><tbody>';
    
    $count = 0;
    $has_data = false;
    
    foreach($users as $user) {
        $quotes = get_user_meta($user->ID, '_cts_saved_quotes', true);
        if(!is_array($quotes)) continue;
        
        foreach(array_reverse($quotes) as $q) {
            if($limit > 0 && $count >= $limit) break;
            
            $tour = get_post($q['tour_id']);
            $st = $q['status'] ?? 'pending';
            $paid = $q['paid_amount'] ?? 0;
            
            // Badge Logic
            $col = '#777'; $bg = '#eee';
            if($st=='confirmed') { $col='#fff'; $bg='#3498db'; }
            if($st=='pending')   { $col='#fff'; $bg='#f39c12'; }
            if($st=='paid_full') { $col='#fff'; $bg='#27ae60'; }
            
            echo '<tr>';
            echo '<td><strong>'.esc_html($user->display_name).'</strong><br><small style="color:#888;">'.esc_html($user->user_email).'</small></td>';
            echo '<td>'.esc_html($tour->post_title ?? 'Deleted').'</td>';
            echo '<td>'.esc_html($q['date']).'</td>';
            echo '<td><span style="background:'.$bg.'; color:'.$col.'; padding:4px 8px; border-radius:4px; font-size:10px; font-weight:bold; text-transform:uppercase;">'.$st.'</span></td>';
            echo '<td>Total: <strong>$'.$q['total'].'</strong><br><span style="color:green">Paid: $'.number_format((float)$paid).'</span></td>';
            echo '<td>';
            
            // The "Manage" button now calls the global window function
            echo '<button type="button" class="btn-action btn-dark" onclick="window.openSaModal('.$user->ID.', \''.$q['id'].'\', \''.$st.'\', \''.esc_attr($paid).'\', \''.esc_attr($q['hotel_refs']??'').'\')">Manage</button> ';
            
            echo '<a href="'.esc_url($q['pdf_link']).'" target="_blank" class="btn-action btn-blue">PDF</a>';
            echo '</td>';
            echo '</tr>';
            
            $count++;
            $has_data = true;
        }
    }
    
    if(!$has_data) echo '<tr><td colspan="6" style="text-align:center; padding:30px; color:#999;">No bookings found.</td></tr>';
    echo '</tbody></table>';
}
/* ==========================================================================
   20. INVOICE SYSTEM (Generator + History)
   ========================================================================== */

// A. ADMIN MENU REGISTRATION
add_action('admin_menu', 'cts_register_invoice_menus');
if (!function_exists('cts_register_invoice_menus')) {
    function cts_register_invoice_menus() {
        add_submenu_page('cts-bookings', 'Generate Manual Invoice', 'Generate Invoice', 'manage_options', 'cts-invoice-gen', 'cts_render_invoice_gen_page');
        add_submenu_page('cts-bookings', 'Manage Invoices', 'Invoice History', 'manage_options', 'cts-invoice-list', 'cts_render_invoice_list_page');
    }
}

// B. REGISTER INVOICE POST TYPE
add_action('init', 'cts_register_invoice_cpt');
if (!function_exists('cts_register_invoice_cpt')) {
    function cts_register_invoice_cpt(){
        register_post_type('manual_invoice', ['public'=>false, 'label'=>'Invoices', 'supports'=>['title','custom-fields']]);
    }
}

// C. AJAX: SAVE MANUAL INVOICE
add_action('wp_ajax_cts_save_manual_invoice', 'cts_save_manual_invoice');
if (!function_exists('cts_save_manual_invoice')) {
    function cts_save_manual_invoice() {
        check_ajax_referer('cts_inv_nonce', 'nonce');
        
        $data = $_POST;
        unset($data['action'], $data['nonce']); 
        
        $client = isset($data['client_name']) ? sanitize_text_field($data['client_name']) : 'Client';
        $service = isset($data['service_type']) ? ucfirst($data['service_type']) : 'Service';
        $title = $client . ' - ' . $service;
        
        $pid = wp_insert_post([
            'post_title'  => $title,
            'post_type'   => 'manual_invoice',
            'post_status' => 'publish'
        ]);
        
        if(is_wp_error($pid)) wp_send_json_error(['message' => 'Save Failed']);

        foreach($data as $key => $val) {
            update_post_meta($pid, '_cts_'.$key, $val);
        }
        
        $inv_num = 'INV-' . strtoupper(date('M')) . '-' . $pid;
        update_post_meta($pid, '_cts_invoice_no', $inv_num);
        update_post_meta($pid, '_cts_payment_status', 'unpaid');

        // FIX: Return correct print URL
        $print_url = home_url('/?cts_print=1&doc_type=manual_invoice&id='.$pid);
        
        wp_send_json_success(['id' => $pid, 'url' => $print_url]);
    }
}

// D. RENDER: INVOICE GENERATOR PAGE
if (!function_exists('cts_render_invoice_gen_page')) {
    function cts_render_invoice_gen_page() {
        $destinations = get_terms(['taxonomy'=>'destination', 'hide_empty'=>false]);
        $hotels = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
        ?>
        <div class="wrap">
            <h1><span class="dashicons dashicons-media-spreadsheet"></span> Generate Invoice</h1>
            
            <datalist id="list_destinations"><?php if(!is_wp_error($destinations)) foreach($destinations as $d) echo '<option value="'.esc_attr($d->name).'">'; ?></datalist>
            <datalist id="list_hotels"><?php if($hotels) foreach($hotels as $h) echo '<option value="'.esc_attr($h->post_title).'">'; ?></datalist>

            <div class="card" style="max-width: 1000px; padding: 25px; margin-top: 20px;">
                <form id="cts-inv-form">
                    <?php wp_nonce_field('cts_inv_nonce', 'inv_nonce'); ?>
                    
                    <h2 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:10px;">1. Client Information</h2>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
                        <div><label>Client Name</label><br><input type="text" name="client_name" class="widefat" required></div>
                        <div><label>Country</label><br><input type="text" name="client_country" class="widefat"></div>
                        <div>
                            <label>Phone & Email</label><br>
                            <div style="display:flex; gap:5px;">
                                <input type="text" name="phone_code" value="+254" style="width:70px;">
                                <input type="text" name="client_phone" class="widefat" placeholder="Phone">
                            </div>
                            <input type="email" name="client_email" class="widefat" placeholder="Email" style="margin-top:5px;">
                        </div>
                        <div><label>Invoice Date</label><br><input type="date" name="inv_date" value="<?php echo date('Y-m-d'); ?>" class="widefat"></div>
                    </div>

                    <div style="background:#f9f9f9; padding:20px; border:1px solid #ddd; margin-bottom:30px;">
                        <h3 style="margin-top:0;">2. Cost Breakdown</h3>
                        <table class="wp-list-table widefat fixed striped" style="border:none;">
                            <thead><tr><th>Item Description</th><th style="width:10%;">Qty</th><th style="width:15%;">Currency</th><th style="width:15%;">Rate</th><th style="width:5%;"></th></tr></thead>
                            <tbody id="cost-rows"></tbody>
                        </table>
                        <button type="button" class="button" onclick="addCostRow()" style="margin-top:10px;">+ Add Item</button>
                    </div>

                    <h2 style="border-bottom:1px solid #eee; padding-bottom:10px;">3. Service Details</h2>
                    <select name="service_type" id="cts-service-selector" style="width: 300px; margin-bottom:20px;">
                        <option value="safari">Safari / Day Trip</option>
                        <option value="car_hire">Car Hire</option>
                        <option value="air_ticketing">Air Ticketing</option>
                        <option value="transfer">Transfer</option>
                        <option value="visa">Visa</option>
                    </select>

                    <div class="cts-service-group" id="group-safari">
                        <div style="margin-bottom:15px; background:#fff; padding:10px; border:1px solid #ccc;">
                            <label style="margin-right:20px;"><input type="radio" name="saf_mode" value="multi" checked onchange="toggleSafariMode(this.value)"> Multi-Day</label>
                            <label><input type="radio" name="saf_mode" value="daytrip" onchange="toggleSafariMode(this.value)"> Day Trip</label>
                        </div>
                        <p><label>Safari Title:</label><br><input type="text" name="saf_title" class="large-text"></p>
                        <div style="display:flex; gap:20px; margin-bottom:15px;">
                            <div style="flex:1;"><label>Start:</label><input type="date" name="saf_start_date" class="widefat"></div>
                            <div style="flex:1;" id="saf-end-wrapper"><label>End:</label><input type="date" name="saf_end_date" class="widefat"></div>
                        </div>
                        <div style="border:1px solid #ccc; padding:10px; background:#fff;">
                            <strong>Itinerary & Description</strong>
                            <div id="safari-rows"></div>
                            <button type="button" class="button" onclick="addSafariRow()">+ Add Day</button>
                        </div>
                    </div>

                    <div class="cts-service-group" id="group-car_hire" style="display:none;">
                        <p><label>Vehicle:</label> <select name="car_model" class="widefat"><option>Tour Landcruiser</option><option>Tour Van</option><option>Prado Tx</option><option>V8</option><option>Noah</option><option>Note</option></select></p>
                        <div style="display:flex; gap:20px;">
                            <p style="flex:1;"><label>Start:</label><input type="date" name="car_start" class="widefat"></p>
                            <p style="flex:1;"><label>End:</label><input type="date" name="car_end" class="widefat"></p>
                        </div>
                        <div style="display:flex; gap:20px;">
                            <p style="flex:1;"><label>Pickup:</label><input type="text" name="car_pickup" class="widefat"></p>
                            <p style="flex:1;"><label>Dropoff:</label><input type="text" name="car_dropoff" class="widefat"></p>
                        </div>
                    </div>
                    <div class="cts-service-group" id="group-air_ticketing" style="display:none;"><p><label>Details (Airline, Flight No, Dates):</label><br><textarea name="air_details" rows="4" class="large-text"></textarea></p></div>
                    <div class="cts-service-group" id="group-transfer" style="display:none;"><p><label>Details (Pickup, Dropoff, Time):</label><br><textarea name="trans_details" rows="4" class="large-text"></textarea></p></div>
                    <div class="cts-service-group" id="group-visa" style="display:none;"><p><label>Details (Passport, Country):</label><br><textarea name="visa_details" rows="4" class="large-text"></textarea></p></div>

                    <hr style="margin:30px 0;">
                    <button type="submit" id="btn-save-inv" class="button button-primary button-hero">Save & Generate Invoice</button>
                </form>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($){
            $('#cts-service-selector').change(function(){ $('.cts-service-group').hide(); $('#group-'+$(this).val()).show(); });
            window.toggleSafariMode = function(m){ if(m=='daytrip') { $('#saf-end-wrapper').hide(); $('.saf-accom').hide(); } else { $('#saf-end-wrapper').show(); $('.saf-accom').show(); } };
            window.addCostRow = function(){
                var h = '<tr><td><input type="text" name="items_desc[]" class="widefat" required></td><td><input type="number" name="items_qty[]" class="widefat" value="1"></td><td><select name="items_curr[]"><option>USD</option><option>KES</option></select></td><td><input type="number" name="items_rate[]" class="widefat" required step="0.01"></td><td><span class="dashicons dashicons-trash" onclick="$(this).closest(\'tr\').remove()" style="color:red;cursor:pointer;"></span></td></tr>';
                $('#cost-rows').append(h);
            }; addCostRow();
            var d=0;
            window.addSafariRow = function(){ d++;
                var isDay = $('input[name="saf_mode"]:checked').val()=='daytrip';
                var st = isDay ? 'display:none' : '';
                var h = '<div style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px;"><strong>Day '+d+'</strong>: <input type="text" name="saf_dest[]" list="list_destinations" placeholder="Destination" style="width:25%"> <input type="text" name="saf_accom[]" list="list_hotels" placeholder="Accommodation" class="saf-accom" style="width:25%; '+st+'"> <select name="saf_meal[]"><option>BB</option><option>HB</option><option>FB</option><option>Lunch</option></select><br><textarea name="saf_desc[]" placeholder="Description for Day '+d+'..." rows="2" class="large-text" style="margin-top:5px;"></textarea></div>';
                $('#safari-rows').append(h);
            }; addSafariRow();

            $('#cts-inv-form').submit(function(e){
                e.preventDefault();
                var btn = $('#btn-save-inv'); btn.text('Saving...').prop('disabled',true);
                $.post(ajaxurl, $(this).serialize()+'&action=cts_save_manual_invoice&nonce='+$('#inv_nonce').val(), function(res){
                    if(res.success) { window.open(res.data.url, '_blank'); window.location.href = 'admin.php?page=cts-invoice-list'; }
                    else { alert(res.data.message || 'Error saving invoice.'); btn.text('Save & Generate').prop('disabled',false); }
                });
            });
        });
        </script>
        <?php
    }
}

// E. RENDER: INVOICE LIST PAGE (With Receipt Logic Restored)
if (!function_exists('cts_render_invoice_list_page')) {
    function cts_render_invoice_list_page() {
        if(isset($_GET['mark_paid']) && check_admin_referer('pay_inv')) {
            update_post_meta(intval($_GET['mark_paid']), '_cts_payment_status', 'paid');
            echo '<div class="notice notice-success is-dismissible"><p>Invoice marked as PAID.</p></div>';
        }

        $invoices = get_posts(['post_type'=>'manual_invoice', 'numberposts'=>-1, 'orderby'=>'date', 'order'=>'DESC']);
        ?>
        <div class="wrap">
            <h1>Invoice History</h1>
            <table class="wp-list-table widefat fixed striped">
                <thead><tr><th>Invoice #</th><th>Client</th><th>Service</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if($invoices): foreach($invoices as $inv): 
                        $meta = get_post_meta($inv->ID);
                        $status = $meta['_cts_payment_status'][0] ?? 'unpaid';
                        $no = $meta['_cts_invoice_no'][0] ?? 'INV-'.$inv->ID;
                        $client = $meta['_cts_client_name'][0] ?? 'Unknown';
                        $svc = ucfirst($meta['_cts_service_type'][0] ?? 'Service');
                        $date = $meta['_cts_inv_date'][0] ?? '';
                        
                        // FIX: Links point to Universal Print Template with trigger
                        $inv_link = home_url('/?cts_print=1&doc_type=manual_invoice&id='.$inv->ID);
                        $rec_link = home_url('/?cts_print=1&doc_type=receipt&id='.$inv->ID);
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($no); ?></strong></td>
                        <td><?php echo esc_html($client); ?></td>
                        <td><?php echo esc_html($svc); ?></td>
                        <td><?php echo esc_html($date); ?></td>
                        <td>
                            <?php if($status=='paid'): ?>
                                <span style="color:white; background:green; padding:3px 8px; border-radius:4px; font-weight:bold; font-size:11px;">PAID</span>
                            <?php else: ?>
                                <span style="color:white; background:orange; padding:3px 8px; border-radius:4px; font-weight:bold; font-size:11px;">PENDING</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo esc_url($inv_link); ?>" target="_blank" class="button">View Invoice</a>
                            
                            <?php if($status == 'paid'): ?>
                                <a href="<?php echo esc_url($rec_link); ?>" target="_blank" class="button button-primary" style="background:#27ae60; border-color:#27ae60;">View Receipt</a>
                            <?php else: ?>
                                <a href="<?php echo wp_nonce_url('admin.php?page=cts-invoice-list&mark_paid='.$inv->ID, 'pay_inv'); ?>" class="button" onclick="return confirm('Mark this invoice as PAID?')">Mark Paid</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6">No invoices found. <a href="admin.php?page=cts-invoice-gen">Generate one now</a>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
/* ==========================================================================
   21. BACKEND COST CALCULATOR (SMART QUOTING ENGINE)
   ========================================================================== */

// 1. Register the "Quotes" Post Type
add_action('init', function() {
    register_post_type('safari_quote', [
        'labels' => [
            'name' => 'Cost Calculator',
            'singular_name' => 'Quote',
            'menu_name' => 'Cost Calculator',
            'add_new' => 'New Calculation',
            'add_new_item' => 'Create New Quote'
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 2,
        'menu_icon' => 'dashicons-calculator',
        'supports' => ['title'] // We only need the title for the Client Name
    ]);
});

// 2. Add The Calculator Interface
add_action('add_meta_boxes', function() {
    add_meta_box('cts_quote_engine', 'Safari Cost Calculator', 'cts_render_quote_engine', 'safari_quote', 'normal', 'high');
});

function cts_render_quote_engine($post) {
    // Get existing data
    $meta = get_post_meta($post->ID, '_quote_data', true);
    $meta = is_array($meta) ? $meta : [];

    // Fetch Lists
    $destinations = get_terms(['taxonomy'=>'destination', 'hide_empty'=>false]);
    $hotels = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
    $activities = get_posts(['post_type'=>'activity', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);

    // Prepare Hotel Data
    $hotel_db = [];
    foreach($hotels as $h) {
        $hotel_db[$h->ID] = [
            'name' => $h->post_title,
            'dest' => wp_get_post_terms($h->ID, 'destination', ['fields'=>'ids']),
            'rates' => get_post_meta($h->ID, '_season_data', true)
        ];
    }
    
    // Prepare Activity Data (Simple List)
    $act_db = [];
    foreach($activities as $a) {
        // You can add a custom field '_price' to activities later if you want auto-pricing
        // For now we just list them
        $act_db[$a->ID] = $a->post_title;
    }
    
    // Prepare Park Data
    $park_db = [];
    foreach($destinations as $d) {
        $term_meta = get_term_meta($d->term_id);
        $park_db[$d->term_id] = [
            'name' => $d->name,
            'fees' => [
                'high_adult' => $term_meta['pf_high_adult'][0] ?? 0,
                'high_child' => $term_meta['pf_high_child'][0] ?? 0,
            ]
        ];
    }
    ?>
    <style>
        .qc-section { background: #fff; padding: 20px; border: 1px solid #ccd0d4; margin-bottom: 20px; border-radius: 4px; }
        .qc-header { font-size: 14px; font-weight: bold; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; color: #2c3e50; text-transform: uppercase; }
        .qc-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; }
        .qc-label { display: block; font-size: 12px; margin-bottom: 5px; font-weight: 600; }
        .qc-input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .qc-table { width: 100%; border-collapse: collapse; border: 1px solid #ddd; }
        .qc-table th { background: #2c3e50; color: #fff; padding: 10px; text-align: left; font-size: 13px; }
        .qc-table td { padding: 10px; border-bottom: 1px solid #eee; }
        .qc-total-box { background: #e7f5ff; padding: 20px; border: 1px solid #b3d7ff; text-align: right; }
        .qc-grand { font-size: 24px; font-weight: bold; color: #2c3e50; border-top: 2px solid #ccc; margin-top: 10px; padding-top: 10px; }
    </style>

    <div id="cts-calculator-app">
        <div class="qc-section">
            <div class="qc-header">1. Client Details</div>
            <div class="qc-grid">
                <div><label class="qc-label">Client Name</label><input type="text" name="q_data[client_name]" value="<?php echo esc_attr($meta['client_name'] ?? ''); ?>" class="qc-input"></div>
                <div><label class="qc-label">Phone</label><input type="text" name="q_data[client_phone]" value="<?php echo esc_attr($meta['client_phone'] ?? ''); ?>" class="qc-input"></div>
                <div><label class="qc-label">Email</label><input type="email" name="q_data[client_email]" value="<?php echo esc_attr($meta['client_email'] ?? ''); ?>" class="qc-input"></div>
                <div><label class="qc-label">Country</label><input type="text" name="q_data[client_country]" value="<?php echo esc_attr($meta['client_country'] ?? ''); ?>" class="qc-input"></div>
            </div>
        </div>

        <div class="qc-section" style="border-left: 4px solid #846429;">
            <div class="qc-header">2. Trip Parameters</div>
            <div class="qc-grid">
                <div><label class="qc-label">Start Date</label><input type="date" id="q_start_date" name="q_data[start_date]" value="<?php echo esc_attr($meta['start_date'] ?? date('Y-m-d')); ?>" class="qc-input"></div>
                <div><label class="qc-label">Duration (Days)</label><input type="number" id="q_days" name="q_data[days]" value="<?php echo esc_attr($meta['days'] ?? 1); ?>" class="qc-input" min="1"></div>
                <div><label class="qc-label">Adults</label><input type="number" id="q_adults" name="q_data[adults]" value="<?php echo esc_attr($meta['adults'] ?? 2); ?>" class="qc-input" min="1"></div>
                <div><label class="qc-label">Children</label><input type="number" id="q_kids" name="q_data[kids]" value="<?php echo esc_attr($meta['kids'] ?? 0); ?>" class="qc-input" min="0"></div>
                <div><button type="button" class="button button-primary" id="btn-generate-days" style="width:100%; margin-top:20px;">Update Days</button></div>
            </div>
        </div>

        <div class="qc-section">
            <div class="qc-header">3. Itinerary & Costs</div>
            <table class="qc-table">
                <thead>
                    <tr>
                        <th style="width:60px;">Day</th>
                        <th style="width:110px;">Date</th>
                        <th style="width:180px;">Destination</th>
                        <th>Accommodation</th>
                        <th style="width:180px;">Activity</th>
                        <th style="width:100px;">Act. Cost ($)</th>
                        <th style="width:100px; text-align:right;">Daily Total</th>
                    </tr>
                </thead>
                <tbody id="qc-days-body"></tbody>
            </table>
        </div>

        <div class="qc-total-box">
            <div>Accommodations: <span id="sum-accom">0.00</span></div>
            <div>Park Fees: <span id="sum-park">0.00</span></div>
            <div>Activities: <span id="sum-act">0.00</span></div>
            
            <div style="margin-top:10px; padding-top:10px; border-top:1px solid #ccc; display:flex; justify-content:flex-end; gap:10px; align-items:center;">
                <label><strong>Vehicle Rate (Per Day):</strong></label>
                <input type="number" id="q_vehicle_rate" name="q_data[vehicle_rate]" value="<?php echo esc_attr($meta['vehicle_rate'] ?? 0); ?>" style="width:100px; text-align:right;" step="0.01">
                <span>x <span id="disp-days">0</span> Days = <strong><span id="sum-vehicle">0.00</span></strong></span>
            </div>
            
             <div style="margin-top:5px; display:flex; justify-content:flex-end; gap:10px; align-items:center;">
                <label><strong>Markup (%):</strong></label>
                <input type="number" id="q_markup" name="q_data[markup]" value="<?php echo esc_attr($meta['markup'] ?? 20); ?>" style="width:80px; text-align:right;" step="0.1">
            </div>

            <div class="qc-grand">TOTAL: $<span id="sum-grand">0.00</span></div>
            <div style="font-size:12px; color:#777; margin-top:5px;">Adult: $<span id="sum-adult">0.00</span> | Child: $<span id="sum-child">0.00</span></div>
            
            <div style="margin-top:20px;">
                <input type="hidden" name="cts_print_action" value="1">
                <input type="hidden" name="q_data[calc_adult_price]" id="h_adult_price" value="">
                <input type="hidden" name="q_data[calc_child_price]" id="h_child_price" value="">
                <input type="hidden" name="q_data[calc_grand_total]" id="h_grand_total" value="">
                <button type="button" id="btn-print-quote" class="button button-secondary button-large">🖨️ Download / Print Quote PDF</button>
            </div>
        </div>
    </div>

    <script>
        var hotelDB = <?php echo json_encode($hotel_db); ?>;
        var actDB = <?php echo json_encode($act_db); ?>; // Pass Activities to JS
        var parkDB = <?php echo json_encode($park_db); ?>;
        var savedRows = <?php echo json_encode($meta['rows'] ?? []); ?>;
        
        jQuery(document).ready(function($){
            
            // Print Trigger
            $('#btn-print-quote').click(function(e){
                e.preventDefault();
                var form = $('<form target="_blank" method="post" action="<?php echo admin_url('admin-post.php'); ?>"></form>');
                form.append('<input type="hidden" name="action" value="cts_print_quote_pdf">');
                $('#cts-calculator-app :input').each(function(){
                    var clone = $(this).clone();
                    if($(this).is('select')) clone.val($(this).val());
                    form.append(clone);
                });
                $('body').append(form);
                form.submit();
                form.remove();
            });

            function calculateDate(start, daysToAdd) {
                var d = new Date(start); d.setDate(d.getDate() + daysToAdd);
                return d.toISOString().split('T')[0];
            }

            function getHotelRate(hotelId, date) {
                if(!hotelId || !hotelDB[hotelId]) return 0;
                var h = hotelDB[hotelId];
                var rates = h.rates;
                if(rates.peak && isDateInRange(date, rates.peak.d1_start, rates.peak.d1_end)) return rates.peak;
                if(rates.mid && isDateInRange(date, rates.mid.d1_start, rates.mid.d1_end)) return rates.mid;
                if(rates.green && isDateInRange(date, rates.green.d1_start, rates.green.d1_end)) return rates.green;
                return rates.peak || {pps:0, sgl:0}; 
            }

            function isDateInRange(check, start, end) {
                if(!start || !end) return false;
                var c = new Date(check).getTime(); var s = new Date(start).getTime(); var e = new Date(end).getTime();
                return c >= s && c <= e;
            }

            function renderRows() {
                var days = parseInt($('#q_days').val()) || 1;
                var start = $('#q_start_date').val();
                var tbody = $('#qc-days-body');
                tbody.empty();

                for(var i=0; i<days; i++) {
                    var currentDate = calculateDate(start, i);
                    var saved = savedRows[i] || {};
                    var isLastDay = (i === days - 1);
                    
                    // Accom Dropdown
                    var hotelHtml = '';
                    if (isLastDay && !saved.hotel) {
                        hotelHtml = `<div class="last-day-msg" style="color:#777; font-style:italic;">🏁 Drop-off <a href="#" class="add-day-room" style="font-size:10px;">[+Room]</a><input type="hidden" name="q_data[rows][${i}][hotel]" value="" class="qc-hotel-select"></div>`;
                    } else {
                        hotelHtml = `<select name="q_data[rows][${i}][hotel]" class="qc-hotel-select qc-input" onchange="calcTotal()"><option value="">-- Select Dest First --</option></select>`;
                    }
                    
                    // Activity Dropdown (New!)
                    var actOptions = '<option value="">-- None --</option>';
                    $.each(actDB, function(id, name){
                        var sel = (saved.activity == id) ? 'selected' : '';
                        actOptions += `<option value="${id}" ${sel}>${name}</option>`;
                    });

                    var row = `<tr class="qc-day-row" data-idx="${i}">
                        <td><strong>Day ${i+1}</strong></td>
                        <td>${currentDate}<input type="hidden" name="q_data[rows][${i}][date]" value="${currentDate}"></td>
                        <td>
                            <select name="q_data[rows][${i}][dest]" class="qc-dest-select qc-input" onchange="filterHotels(this)">
                                <option value="">-- Select --</option>
                                <?php foreach($destinations as $d): ?>
                                <option value="<?php echo $d->term_id; ?>" ${saved.dest == '<?php echo $d->term_id; ?>' ? 'selected' : ''}><?php echo esc_js($d->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="hotel-cell">${hotelHtml}</td>
                        
                        <td>
                             <select name="q_data[rows][${i}][activity]" class="qc-input" onchange="calcTotal()">${actOptions}</select>
                        </td>
                        
                        <td>
                            <input type="number" name="q_data[rows][${i}][act_cost]" value="${saved.act_cost || 0}" class="qc-input" onchange="calcTotal()">
                        </td>
                        
                        <td style="text-align:right; font-weight:bold; color:#27ae60;">
                            <span class="row-cost">0.00</span>
                        </td>
                    </tr>`;
                    
                    tbody.append(row);
                    var destSelect = tbody.find(`tr:last .qc-dest-select`);
                    var hotelSelect = tbody.find(`tr:last .qc-hotel-select`);
                    if(hotelSelect.is('select')) filterHotels(destSelect[0], saved.hotel);
                }
                calcTotal();
            }

            $(document).on('click', '.add-day-room', function(e){
                e.preventDefault();
                var row = $(this).closest('tr');
                var cell = $(this).closest('.hotel-cell');
                var i = row.data('idx');
                cell.html(`<select name="q_data[rows][${i}][hotel]" class="qc-hotel-select qc-input" onchange="calcTotal()"><option value="">-- Select Dest First --</option></select>`);
                filterHotels(row.find('.qc-dest-select')[0]);
            });

            window.filterHotels = function(select, preSelectId) {
                var destId = $(select).val();
                var row = $(select).closest('tr');
                var hotelSel = row.find('.qc-hotel-select');
                if(!hotelSel.is('select')) return;
                hotelSel.empty().append('<option value="">-- Select Hotel --</option>');
                if(destId) {
                    $.each(hotelDB, function(id, data){
                         if(data.dest && data.dest.map(String).includes(String(destId))) {
                             var sel = (preSelectId && String(preSelectId) === String(id)) ? 'selected' : '';
                             hotelSel.append(`<option value="${id}" ${sel}>${data.name}</option>`);
                         }
                    });
                }
            };

            window.calcTotal = function() {
                var days = parseInt($('#q_days').val()) || 1;
                var adults = parseInt($('#q_adults').val()) || 1;
                var kids = parseInt($('#q_kids').val()) || 0;
                var markup = parseFloat($('#q_markup').val()) || 0;
                var vehicleRate = parseFloat($('#q_vehicle_rate').val()) || 0;
                
                var totalPax = adults + kids;
                var totalVehicle = vehicleRate * days;
                var vehiclePerPax = totalPax > 0 ? (totalVehicle / totalPax) : 0;
                
                var totalAccom = 0; var totalPark = 0; var totalAct = 0;
                var adultBaseSum = 0; var childBaseSum = 0;

                $('.qc-day-row').each(function(){
                    var row = $(this);
                    var date = row.find('input[type="hidden"]').val();
                    var destId = row.find('.qc-dest-select').val();
                    var hotelId = row.find('.qc-hotel-select').val();
                    var actCostTotal = parseFloat(row.find('input[name*="act_cost"]').val()) || 0; 
                    var actPerPax = totalPax > 0 ? (actCostTotal / totalPax) : 0;

                    var rateAdult = 0; var rateChild = 0;
                    if(hotelId && hotelId !== "") {
                        var rates = getHotelRate(hotelId, date);
                        var pps = parseFloat(rates.pps) || 0;
                        rateAdult = pps;
                        rateChild = pps * 0.5; 
                    }
                    totalAccom += (adults * rateAdult) + (kids * rateChild);

                    var parkAdult = 0; var parkChild = 0;
                    if(destId && parkDB[destId]) {
                        var fees = parkDB[destId].fees;
                        parkAdult = parseFloat(fees.high_adult) || 0;
                        parkChild = parseFloat(fees.high_child) || 0;
                    }
                    totalPark += (adults * parkAdult) + (kids * parkChild);

                    totalAct += actCostTotal;
                    adultBaseSum += (rateAdult + parkAdult + vehiclePerPax + actPerPax);
                    childBaseSum += (rateChild + parkChild + vehiclePerPax + actPerPax);
                    
                    var rowTotal = ((adults * rateAdult) + (kids * rateChild)) + ((adults * parkAdult) + (kids * parkChild)) + actCostTotal;
                    row.find('.row-cost').text(rowTotal.toFixed(2));
                });

                var multiplier = 1 + (markup / 100);
                var finalAdultPrice = adultBaseSum * multiplier;
                var finalChildPrice = childBaseSum * multiplier;
                var grandTotal = (finalAdultPrice * adults) + (finalChildPrice * kids);

                $('#sum-accom').text(totalAccom.toFixed(2));
                $('#sum-park').text(totalPark.toFixed(2));
                $('#sum-act').text(totalAct.toFixed(2));
                $('#sum-vehicle').text(totalVehicle.toFixed(2));
                $('#disp-days').text(days);

                $('#sum-grand').text(grandTotal.toFixed(2));
                $('#sum-adult').text(finalAdultPrice.toFixed(2));
                $('#sum-child').text(finalChildPrice.toFixed(2));
                
                $('#h_adult_price').val(finalAdultPrice.toFixed(2));
                $('#h_child_price').val(finalChildPrice.toFixed(2));
                $('#h_grand_total').val(grandTotal.toFixed(2));
            };

            $('#btn-generate-days').click(renderRows);
            $('#q_vehicle_rate, #q_markup, #q_adults, #q_kids, #q_days').on('change keyup', calcTotal);
            if(savedRows.length > 0) renderRows();
        });
    </script>
    <?php
}

// 3. Save Logic
add_action('save_post', function($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['q_data'])) return;
    
    // Save the array of data
    update_post_meta($post_id, '_quote_data', $_POST['q_data']);
});
/* ==========================================================================
   22. QUOTE PRINT HANDLER (Neat Layout + Rooming)
   ========================================================================== */
add_action('admin_post_cts_print_quote_pdf', 'cts_handle_quote_print');

function cts_handle_quote_print() {
    $d = [];
    
    // 1. DATA FETCHING
    if (isset($_GET['qid'])) {
        $qid = intval($_GET['qid']);
        $meta = get_post_meta($qid, '_cts_quote_data', true);
        if (!$meta) wp_die('Quote data not found.');

        $d = [
            'client_name' => $meta['client']['name'],
            'client_email' => $meta['client']['email'],
            'client_phone' => $meta['client']['phone'],
            'start_date' => $meta['trip']['start'],
            'adults' => intval($meta['client']['adults']),
            'kids' => intval($meta['client']['children']),
            'rooming' => isset($meta['pricing']['rooming_summary']) ? $meta['pricing']['rooming_summary'] : 'N/A',
            'rows' => $meta['itinerary'],
            'calc_adult_price' => floatval($meta['pricing']['price_pp_adult']),
            'calc_child_price' => floatval($meta['pricing']['price_pp_child']),
            'calc_grand_total' => floatval($meta['pricing']['final_total'])
        ];
    } elseif (isset($_POST['q_data'])) {
        $d = $_POST['q_data'];
        // For live preview, rooming is passed in a hidden field in pricing array
        $d['rooming'] = $_POST['rooming_summary_hidden'] ?? 'Calculated on Save'; 
    } else {
        wp_die('No quote data submitted.');
    }

    $rows = isset($d['rows']) ? $d['rows'] : [];
    
    // Header Logic
    $opts = get_option('cts_settings', []);
    $comp_name = !empty($opts['company_name']) ? $opts['company_name'] : 'Rhino Trek Expeditions'; 
    $comp_phone = !empty($opts['phone']) ? $opts['phone'] : '+254 720 524 693';
    $comp_desc = get_bloginfo('description');
    $site_url = parse_url(home_url(), PHP_URL_HOST);
    $logo_url = !empty($opts['logo']) ? $opts['logo'] : '';

    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Quote: <?php echo esc_html($d['client_name']); ?></title>
        <style>
            body { font-family: 'Helvetica', sans-serif; padding: 40px; color: #333; max-width: 900px; margin: 0 auto; line-height: 1.5; }
            .header { text-align: center; border-bottom: 3px solid #846429; padding-bottom: 20px; margin-bottom: 40px; }
            .logo { max-height: 90px; margin-bottom: 10px; }
            .client-box { background: #f9f9f9; padding: 20px; border-radius: 4px; display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; border-left: 5px solid #2c3e50; }
            .client-label { font-size: 10px; text-transform: uppercase; color: #777; font-weight: bold; margin-bottom: 2px; }
            .client-val { font-size: 14px; font-weight: 600; margin-bottom: 10px; color:#333; }
            
            /* NEAT TABLE LAYOUT */
            .table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 13px; }
            .table th { background: #2c3e50; color: #fff; padding: 10px; text-align: left; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
            .table td { border: 1px solid #eee; padding: 10px; vertical-align: top; }
            
            /* The Description Row Style */
            .desc-row td { background: #fcfcfc; padding: 15px 15px 25px 15px; color: #555; line-height: 1.6; border-bottom: 2px solid #ddd; }
            .day-meta-row td { background: #f0f4f8; font-weight: 600; color: #2c3e50; border-bottom: none; }
            
            .cost-summary { float: right; width: 400px; background: #fffbf2; border: 1px solid #e0d0b0; padding: 20px; border-radius: 4px; }
            .cost-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #eee; }
            .cost-row.total { border-top: 2px solid #846429; border-bottom: none; font-weight: bold; font-size: 18px; color: #846429; margin-top: 10px; padding-top: 15px; }
            
            .footer { clear: both; margin-top: 60px; font-size: 11px; text-align: center; color: #999; border-top: 1px solid #eee; padding-top: 20px; }
            .btn-print { background: #2c3e50; color: #fff; padding: 12px 25px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: bold; float:right; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body>
        <div class="no-print" style="margin-bottom:20px; overflow:hidden;">
            <a href="#" onclick="window.print()" class="btn-print">🖨️ Print Quote</a>
        </div>
        
        <div class="header">
            <?php if($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>" class="logo"><br><?php endif; ?>
            <div style="font-size: 26px; font-weight: bold; color: #846429; text-transform: uppercase;"><?php echo esc_html($comp_name); ?></div>
            <div style="font-size: 12px; margin-top: 5px;">www.<?php echo esc_html($site_url); ?> | <?php echo esc_html($comp_phone); ?></div>
        </div>

        <div class="client-box">
            <div>
                <div class="client-label">Prepared For</div>
                <div class="client-val"><?php echo esc_html($d['client_name']); ?></div>
                <div class="client-label">Guests</div>
                <div class="client-val"><?php echo $d['adults']; ?> Adults, <?php echo $d['kids']; ?> Children</div>
                <div class="client-label">Rooming Configuration</div>
                <div class="client-val" style="color:#27ae60;"><?php echo esc_html($d['rooming']); ?></div>
            </div>
            <div style="text-align:right;">
                <div class="client-label">Travel Date</div>
                <div class="client-val"><?php echo date('d M Y', strtotime($d['start_date'])); ?></div>
                <div class="client-label">Reference</div>
                <div class="client-val"><?php echo isset($_GET['qid']) ? 'QT-' . $_GET['qid'] : 'New Quote'; ?></div>
            </div>
        </div>

        <h3>Safari Itinerary</h3>
        <table class="table">
            <thead>
                <tr>
                    <th width="10%">Day</th>
                    <th width="15%">Date</th>
                    <th width="25%">Destination</th>
                    <th width="35%">Accommodation</th>
                    <th width="15%">Meal Plan</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $start_date_obj = new DateTime($d['start_date']);
                $day_counter = 1;
                $total_days = count($rows);

                foreach($rows as $i => $r):
                    $current_date = clone $start_date_obj;
                    $current_date->modify('+' . ($day_counter - 1) . ' days');
                    
                    // Destination
                    $dest_name = '-';
                    if (!empty($r['dest'])) {
                        if (strpos($r['dest'], 'air_') === 0) {
                            $aid = intval(str_replace('air_', '', $r['dest']));
                            $airport_post = get_post($aid);
                            if ($airport_post) $dest_name = '✈️ ' . $airport_post->post_title;
                        } else {
                            $term = get_term($r['dest']);
                            if ($term && !is_wp_error($term)) $dest_name = $term->name;
                        }
                    }

                    // Hotel
                    $hotel_name = '-';
                    if (!empty($r['hotel'])) {
                        $hotel_name = get_the_title($r['hotel']);
                    } else {
                        $hotel_name = '<span style="color:#777; font-style:italic;">Drop-off / Departure</span>';
                    }

                    // Meal Plan (Default to FB if not set)
                    $meal_plan = !empty($r['meal']) ? $r['meal'] : 'Full Board';
                    if($day_counter == $total_days) $meal_plan = 'Breakfast & Lunch'; // Smart default for last day

                    // Description Logic (Auto-fill Last Day)
                    $description = !empty($r['desc']) ? wp_kses_post($r['desc']) : '';
                    if ($day_counter == $total_days && empty($description)) {
                        $prev_day = isset($rows[$i-1]) ? $rows[$i-1] : null; 
                        $prev_dest_name = "the Reserve"; 
                        if ($prev_day && !empty($prev_day['dest']) && !strpos($prev_day['dest'], 'air_')) {
                             $prev_term = get_term($prev_day['dest']);
                             if ($prev_term && !is_wp_error($prev_term)) $prev_dest_name = $prev_term->name;
                        }
                        $drop_name = strip_tags($dest_name);
                        $description = "After breakfast, check out and bid farewell to <strong>{$prev_dest_name}</strong>. Enjoy a short en-route game drive as you exit. You then begin the return journey to Nairobi with brief stops along the way. Arrival in the afternoon where you are dropped at <strong>{$drop_name}</strong> or your preferred location, marking the end of a memorable safari.";
                    }
                ?>
                <tr class="day-meta-row">
                    <td>Day <?php echo $day_counter; ?></td>
                    <td><?php echo $current_date->format('d M Y'); ?></td>
                    <td><?php echo esc_html($dest_name); ?></td>
                    <td><?php echo wp_kses_post($hotel_name); ?></td>
                    <td><?php echo esc_html($meal_plan); ?></td>
                </tr>
                <tr class="desc-row">
                    <td colspan="5">
                        <?php echo wpautop($description); ?>
                    </td>
                </tr>
                <?php 
                $day_counter++;
                endforeach; 
                ?>
            </tbody>
        </table>

        <div class="cost-summary">
            <h4 style="margin:0 0 15px 0; color:#2c3e50;">Quote Summary</h4>
            <div class="cost-row">
                <span>Per Adult (x<?php echo $d['adults']; ?>):</span>
                <span>$<?php echo number_format((float)$d['calc_adult_price'], 2); ?></span>
            </div>
            <?php if($d['kids'] > 0): ?>
            <div class="cost-row">
                <span>Per Child (x<?php echo $d['kids']; ?>):</span>
                <span>$<?php echo number_format((float)$d['calc_child_price'], 2); ?></span>
            </div>
            <?php endif; ?>
            <div class="cost-row total">
                <span>TOTAL:</span>
                <span>$<?php echo number_format((float)$d['calc_grand_total'], 2); ?></span>
            </div>
        </div>
        
        <div class="footer">
            <p>Rates are subject to availability. Terms and conditions apply.</p>
            <p>Generated on <?php echo date('F j, Y'); ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
/* ==========================================================================
   23. TRANSFER RATE MANAGER & SHEET GENERATOR
   ========================================================================== */

// 1. Add Menu Page
add_action('admin_menu', function() {
    add_menu_page(
        'Transfer Rates', 
        'Transfer Rates', 
        'manage_options', 
        'cts-transfers', 
        'cts_render_transfer_page', 
        'dashicons-car', 
        32
    );
});

// 2. Render the Admin Page (Updated with "Add Vehicle" Feature)
function cts_render_transfer_page() {
    // Save Logic
    if (isset($_POST['cts_save_transfers']) && check_admin_referer('cts_trans_nonce')) {
        // Save Vehicle Types & Icons
        if(isset($_POST['vehicles'])) {
            // Remove any vehicles marked for deletion or empty
            $clean_vehicles = [];
            foreach($_POST['vehicles'] as $key => $v) {
                if(!empty($v['name'])) {
                    $clean_vehicles[$key] = array_map('sanitize_text_field', $v);
                }
            }
            update_option('cts_transfer_vehicles', $clean_vehicles);
        }
        
        // Save Routes
        if(isset($_POST['routes'])) {
            $clean_routes = [];
            foreach($_POST['routes'] as $r) {
                if(!empty($r['from']) && !empty($r['to'])) {
                    $clean_routes[] = array_map('sanitize_text_field', $r);
                }
            }
            update_option('cts_transfer_routes', $clean_routes);
        }
        echo '<div class="notice notice-success is-dismissible"><p>Transfer Rates Saved!</p></div>';
    }

    // Get Data (With Defaults if empty)
    $vehicles = get_option('cts_transfer_vehicles', [
        'van' => ['name'=>'Safari Van', 'cap'=>'8', 'icon'=>''],
        'noah' => ['name'=>'Noah / Voxy', 'cap'=>'6', 'icon'=>''],
        'coaster' => ['name'=>'Coaster Bus', 'cap'=>'22', 'icon'=>'']
    ]);
    
    $routes = get_option('cts_transfer_routes', []);
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-car"></span> Transfer Rate Manager</h1>
        
        <form method="post">
            <?php wp_nonce_field('cts_trans_nonce'); ?>
            
            <div style="display:flex; gap:20px; flex-wrap:wrap;">
                
                <div style="flex:1; min-width:350px; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px;">
                    <h3>1. Setup Vehicles & Icons</h3>
                    <p class="description">Define your fleet. Upload icons (PNG/JPG) for the rate sheet.</p>
                    
                    <table class="widefat striped" id="vehicle-table">
                        <thead>
                            <tr>
                                <th>Vehicle Name</th>
                                <th style="width:60px;">Cap</th>
                                <th>Icon</th>
                                <th style="width:20px;"></th>
                            </tr>
                        </thead>
                        <tbody id="vehicle-rows">
                            <?php foreach($vehicles as $key => $v): ?>
                            <tr class="vehicle-row">
                                <td>
                                    <input type="text" name="vehicles[<?php echo esc_attr($key); ?>][name]" value="<?php echo esc_attr($v['name']); ?>" style="width:100%; font-weight:bold;" placeholder="Name">
                                </td>
                                <td>
                                    <input type="number" name="vehicles[<?php echo esc_attr($key); ?>][cap]" value="<?php echo esc_attr($v['cap']); ?>" style="width:100%;">
                                </td>
                                <td>
                                    <div style="display:flex; gap:5px;">
                                        <input type="text" name="vehicles[<?php echo esc_attr($key); ?>][icon]" id="icon_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($v['icon']); ?>" style="width:100%; font-size:10px;" placeholder="Image URL">
                                        <button type="button" class="button cts-upload-btn" data-target="icon_<?php echo esc_attr($key); ?>"><span class="dashicons dashicons-upload"></span></button>
                                    </div>
                                </td>
                                <td>
                                    <span class="dashicons dashicons-trash" style="color:#d63638; cursor:pointer; margin-top:5px;" onclick="removeRow(this)"></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <button type="button" class="button" onclick="addVehicle()" style="margin-top:10px;">+ Add New Vehicle</button>
                </div>

                <div style="flex:2; min-width:400px; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px; border-left:4px solid #846429;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <h3>2. Manage Routes & Prices</h3>
                        <a href="<?php echo admin_url('admin-post.php?action=cts_print_transfer_sheet'); ?>" target="_blank" class="button button-primary">🖨️ Download Rate Sheet</a>
                    </div>
                    
                    <table class="widefat" id="cts-route-table">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Total Cost</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="route-rows">
                            <?php if(empty($routes)): ?>
                                <tr class="route-row">
                                    <td>
                                        <select name="routes[0][vehicle]">
                                            <?php foreach($vehicles as $k=>$v) echo '<option value="'.$k.'">'.$v['name'].'</option>'; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" name="routes[0][from]" placeholder="e.g. JKIA"></td>
                                    <td><input type="text" name="routes[0][to]" placeholder="e.g. Nairobi"></td>
                                    <td><input type="text" name="routes[0][cost]" placeholder="5000"></td>
                                    <td><span class="dashicons dashicons-trash" style="color:red; cursor:pointer;" onclick="removeRow(this)"></span></td>
                                </tr>
                            <?php else: 
                                foreach($routes as $i => $r): ?>
                                <tr class="route-row">
                                    <td>
                                        <select name="routes[<?php echo $i; ?>][vehicle]">
                                            <?php foreach($vehicles as $k=>$v) echo '<option value="'.$k.'" '.selected($r['vehicle'] ?? '', $k, false).'>'.$v['name'].'</option>'; ?>
                                        </select>
                                    </td>
                                    <td><input type="text" name="routes[<?php echo $i; ?>][from]" value="<?php echo esc_attr($r['from']); ?>"></td>
                                    <td><input type="text" name="routes[<?php echo $i; ?>][to]" value="<?php echo esc_attr($r['to']); ?>"></td>
                                    <td><input type="text" name="routes[<?php echo $i; ?>][cost]" value="<?php echo esc_attr($r['cost']); ?>"></td>
                                    <td><span class="dashicons dashicons-trash" style="color:red; cursor:pointer;" onclick="removeRow(this)"></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    <button type="button" class="button" onclick="addRoute()" style="margin-top:10px;">+ Add Route</button>
                </div>
            </div>
            
            <p class="submit"><input type="submit" name="cts_save_transfers" id="submit" class="button button-primary button-hero" value="Save All Changes"></p>
        </form>
    </div>

    <script>
    jQuery(document).ready(function($){
        // Image Upload
        $(document).on('click', '.cts-upload-btn', function(e) {
            e.preventDefault();
            var btn = $(this);
            var target = $('#' + btn.data('target'));
            var frame = wp.media({title:'Select Icon', multiple:false}).on('select', function(){
                var att = frame.state().get('selection').first().toJSON();
                target.val(att.url);
            }).open();
        });

        // Add Vehicle
        window.addVehicle = function() {
            var id = 'v_' + Date.now(); // Unique ID
            var html = `
                <tr class="vehicle-row">
                    <td><input type="text" name="vehicles[${id}][name]" style="width:100%; font-weight:bold;" placeholder="New Vehicle"></td>
                    <td><input type="number" name="vehicles[${id}][cap]" style="width:100%;" value="4"></td>
                    <td>
                        <div style="display:flex; gap:5px;">
                            <input type="text" name="vehicles[${id}][icon]" id="icon_${id}" style="width:100%; font-size:10px;" placeholder="Image URL">
                            <button type="button" class="button cts-upload-btn" data-target="icon_${id}"><span class="dashicons dashicons-upload"></span></button>
                        </div>
                    </td>
                    <td><span class="dashicons dashicons-trash" style="color:#d63638; cursor:pointer; margin-top:5px;" onclick="removeRow(this)"></span></td>
                </tr>
            `;
            $('#vehicle-rows').append(html);
        }

        // Add Route Row
        window.addRoute = function() {
            var count = $('.route-row').length + 1; // Ensure mostly unique index
            var timestamp = Date.now(); // Better uniqueness
            var index = count + '_' + timestamp;
            
            // Build dropdown from current vehicle table rows to ensure sync
            var options = '';
            $('.vehicle-row').each(function(){
                var nameVal = $(this).find('input[type="text"]').first().val();
                // We need to grab the ID from the name attribute: vehicles[ID][name]
                var nameAttr = $(this).find('input[type="text"]').first().attr('name'); 
                var vId = nameAttr.match(/\[(.*?)\]/)[1];
                
                if(nameVal) options += `<option value="${vId}">${nameVal}</option>`;
            });

            var html = `
                <tr class="route-row">
                    <td><select name="routes[${index}][vehicle]">${options}</select></td>
                    <td><input type="text" name="routes[${index}][from]" placeholder="From"></td>
                    <td><input type="text" name="routes[${index}][to]" placeholder="To"></td>
                    <td><input type="text" name="routes[${index}][cost]" placeholder="Cost"></td>
                    <td><span class="dashicons dashicons-trash" style="color:red; cursor:pointer;" onclick="removeRow(this)"></span></td>
                </tr>
            `;
            $('#route-rows').append(html);
        }

        window.removeRow = function(el) {
            if(confirm('Delete this row?')) {
                $(el).closest('tr').remove();
            }
        }
    });
    </script>
    <?php
}

// 3. Generate the Printable PDF View
add_action('admin_post_cts_print_transfer_sheet', 'cts_print_transfer_sheet');

function cts_print_transfer_sheet() {
    // Get Data
    $vehicles = get_option('cts_transfer_vehicles', []);
    $routes = get_option('cts_transfer_routes', []);
    
    // Company Header Data
    $opts = get_option('cts_settings', []);
    $comp_name = !empty($opts['company_name']) ? $opts['company_name'] : 'xyz Tours & Travel';
    $comp_phone = !empty($opts['phone']) ? $opts['phone'] : '+254 720 524 693';
    $comp_email = !empty($opts['email']) ? $opts['email'] : '';
    $logo_url = !empty($opts['logo']) ? $opts['logo'] : ''; // Ensure you have a logo saved in settings
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Transfer Rates - <?php echo esc_html($comp_name); ?></title>
        <style>
            body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding: 40px; color: #333; max-width: 900px; margin: 0 auto; }
            .header { text-align: center; border-bottom: 4px solid #846429; padding-bottom: 20px; margin-bottom: 40px; }
            .logo-img { max-height: 80px; margin-bottom: 10px; }
            .comp-name { font-size: 28px; font-weight: bold; color: #2c3e50; text-transform: uppercase; }
            .comp-meta { color: #666; font-size: 13px; margin-top: 5px; }
            
            h2 { text-align: center; color: #846429; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 30px; }
            
            table { width: 100%; border-collapse: collapse; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
            th { background: #2c3e50; color: #fff; padding: 15px; text-align: left; text-transform: uppercase; font-size: 12px; }
            td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: middle; }
            tr:nth-child(even) { background: #f9f9f9; }
            
            .vehicle-col { display: flex; align-items: center; gap: 15px; }
            .v-icon { width: 50px; height: 30px; object-fit: contain; }
            .v-name { font-weight: bold; font-size: 14px; color: #2c3e50; }
            .v-cap { font-size: 11px; color: #777; background: #eee; padding: 2px 6px; border-radius: 3px; }
            
            .cost { font-weight: bold; color: #27ae60; font-size: 15px; }
            
            .footer { margin-top: 50px; text-align: center; font-size: 11px; color: #999; border-top: 1px solid #eee; padding-top: 20px; }
            
            .print-btn { position: fixed; bottom: 20px; right: 20px; background: #846429; color: #fff; padding: 15px 30px; border-radius: 50px; text-decoration: none; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
            @media print { .print-btn { display: none; } }
        </style>
    </head>
    <body>
        <div class="header">
            <?php if($logo_url): ?>
                <img src="<?php echo esc_url($logo_url); ?>" class="logo-img">
            <?php endif; ?>
            <div class="comp-name"><?php echo esc_html($comp_name); ?></div>
            <div class="comp-meta"><?php echo esc_html($comp_phone); ?> | <?php echo esc_html($comp_email); ?></div>
        </div>

        <h2>Official Transfer Rates</h2>

        <table>
            <thead>
                <tr>
                    <th width="35%">Vehicle Type</th>
                    <th width="25%">From</th>
                    <th width="25%">To</th>
                    <th width="15%">Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($routes as $r): 
                    $v_key = $r['vehicle'];
                    $v_data = isset($vehicles[$v_key]) ? $vehicles[$v_key] : ['name'=>'Unknown', 'cap'=>'-', 'icon'=>''];
                ?>
                <tr>
                    <td>
                        <div class="vehicle-col">
                            <?php if(!empty($v_data['icon'])): ?>
                                <img src="<?php echo esc_url($v_data['icon']); ?>" class="v-icon">
                            <?php endif; ?>
                            <div>
                                <div class="v-name"><?php echo esc_html($v_data['name']); ?></div>
                                <span class="v-cap">Max <?php echo esc_html($v_data['cap']); ?> Pax</span>
                            </div>
                        </div>
                    </td>
                    <td><?php echo esc_html($r['from']); ?></td>
                    <td><?php echo esc_html($r['to']); ?></td>
                    <td class="cost"><?php echo esc_html($r['cost']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="footer">
            Rates are subject to availability and fuel price fluctuations. Terms & Conditions Apply.<br>
            Generated by <?php echo esc_html($comp_name); ?> System.
        </div>

        <a href="#" onclick="window.print()" class="print-btn">🖨️ Print Rate Sheet</a>
    </body>
    </html>
    <?php
    exit;
}
/* ==========================================================================
   24. DOCUMENT HANDLER (Vouchers & Invoices)
   ========================================================================== */
add_action('template_redirect', 'cts_render_documents');

function cts_render_documents() {
    // Check if we are on the documents endpoint
    if (isset($_GET['type']) && isset($_GET['qid']) && isset($_GET['uid'])) {
        
        $type = sanitize_text_field($_GET['type']); // 'confirmation', 'invoice', 'voucher'
        $uid = intval($_GET['uid']);
        $qid = sanitize_text_field($_GET['qid']);
        
        // Security: Ensure current user owns this doc or is admin
        $current_u = get_current_user_id();
        if (!current_user_can('manage_options') && $current_u != $uid) {
            wp_die('Unauthorized access to this document.');
        }

        // 1. Fetch Quote Data
        $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
        $q = null;
        if (is_array($quotes)) {
            foreach($quotes as $quote) {
                if ($quote['id'] === $qid) { $q = $quote; break; }
            }
        }
        
        if (!$q) wp_die('Booking record not found.');

        // 2. Fetch Tour & Client Details
        $tour_id = $q['tour_id'];
        $tour = get_post($tour_id);
        $client = get_userdata($uid);
        $meta_client = get_user_meta($uid); // Phone, etc.
        
        // Company Settings
        $opts = get_option('cts_settings', []);
        $comp_name = !empty($opts['company_name']) ? $opts['company_name'] : 'xyz Tours & Travel';
        $comp_phone = !empty($opts['phone']) ? $opts['phone'] : '+254 720 524 693';
        $site_url = parse_url(home_url(), PHP_URL_HOST);
        $logo_url = !empty($opts['logo']) ? $opts['logo'] : '';

        // 3. RENDER CONFIRMATION VOUCHER
        if ($type === 'confirmation') {
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <title>Confirmation Voucher - <?php echo esc_html($client->display_name); ?></title>
                <style>
                    body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding: 40px; color: #333; max-width: 850px; margin: 0 auto; background:#fff; }
                    
                    /* HEADER */
                    .header-table { width: 100%; border-bottom: 4px solid #846429; padding-bottom: 20px; margin-bottom: 30px; }
                    .logo-img { max-height: 80px; }
                    .comp-info { text-align: right; font-size: 12px; line-height: 1.6; }
                    .doc-title { font-size: 28px; font-weight: 800; color: #846429; text-transform: uppercase; letter-spacing: 1px; margin-top: 10px; }
                    .ref-no { font-size: 14px; color: #777; font-weight: bold; }

                    /* CLIENT BOX */
                    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; background: #f9f9f9; padding: 20px; border-radius: 6px; border: 1px solid #eee; }
                    .info-label { font-size: 10px; text-transform: uppercase; color: #888; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 3px; }
                    .info-val { font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 12px; }

                    /* ROUTE TABLE */
                    .route-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    .route-table th { background: #2c3e50; color: #fff; padding: 12px 15px; text-align: left; font-size: 11px; text-transform: uppercase; }
                    .route-table td { padding: 15px; border-bottom: 1px solid #eee; font-size: 13px; vertical-align: middle; }
                    .route-table tr:nth-child(even) { background: #fdfdfd; }

                    /* STAMP STYLE */
                    .stamp-box {
                        display: inline-block;
                        padding: 5px 10px;
                        border: 2px solid #27ae60; /* Green Border */
                        color: #27ae60;
                        font-weight: bold;
                        font-size: 10px;
                        text-transform: uppercase;
                        border-radius: 4px;
                        transform: rotate(-5deg); /* Tilted Effect */
                        opacity: 0.8;
                    }

                    /* FOOTER */
                    .footer { margin-top: 50px; font-size: 11px; color: #999; text-align: center; border-top: 1px solid #eee; padding-top: 20px; }
                    .print-btn { background: #2c3e50; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-size: 12px; position: fixed; bottom: 20px; right: 20px; }
                    @media print { .print-btn { display: none; } body { padding: 0; } }
                </style>
            </head>
            <body>
                <table class="header-table">
                    <tr>
                        <td valign="top">
                            <?php if($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>" class="logo-img"><?php endif; ?>
                            <div class="doc-title">Confirmation Voucher</div>
                            <div class="ref-no">REF: <?php echo esc_html($qid); ?></div>
                        </td>
                        <td valign="top" class="comp-info">
                            <strong><?php echo esc_html($comp_name); ?></strong><br>
                            Nairobi, Kenya<br>
                            <?php echo esc_html($site_url); ?><br>
                            <?php echo esc_html($comp_phone); ?>
                        </td>
                    </tr>
                </table>

                <div class="info-grid">
                    <div>
                        <div class="info-label">Guest Name</div>
                        <div class="info-val"><?php echo esc_html($client->display_name); ?></div>
                        
                        <div class="info-label">Contact</div>
                        <div class="info-val"><?php echo esc_html($client->user_email); ?><br><?php echo esc_html($meta_client['phone_number'][0] ?? ''); ?></div>
                    </div>
                    <div>
                        <div class="info-label">Safari Package</div>
                        <div class="info-val"><?php echo esc_html($tour->post_title); ?></div>
                        
                        <div class="info-label">Travel Dates</div>
                        <div class="info-val"><?php echo esc_html($q['date']); ?></div>
                    </div>
                </div>

                <h3 style="color:#2c3e50; border-bottom:1px solid #ddd; padding-bottom:10px;">Itinerary & Accommodation Routing</h3>
                
                <table class="route-table">
                    <thead>
                        <tr>
                            <th width="10%">Day</th>
                            <th width="25%">Destination</th>
                            <th width="30%">Accommodation</th>
                            <th width="15%">Meal Plan</th>
                            <th width="20%" style="text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Fetch Itinerary Data
                        $itin_data = get_post_meta($tour_id, '_tour_itinerary_data', true);
                        $days = get_post_meta($tour_id, '_tour_days', true);
                        
                        if(is_array($itin_data)):
                            for($i=1; $i<=$days; $i++):
                                $day = isset($itin_data[$i]) ? $itin_data[$i] : [];
                                $dest_id = isset($day['destination_id']) ? $day['destination_id'] : 0;
                                $dest_name = $dest_id ? get_term($dest_id)->name : 'Travel / Transit';
                                
                                // Determine Accommodation Name
                                // We check if a specific hotel was selected in the quote, otherwise use the itinerary default
                                // For simplicity here, we assume the itinerary default "Standard" tier logic or just "As per Itinerary"
                                // A robust system would save the specific hotel ID in the $q data. 
                                // Assuming $q['hotel_refs'] or just generic for now:
                                
                                // Logic: Look for the first hotel saved in the itinerary builder for this day
                                $hotel_name = "Pending Assignment";
                                // Check tiered data
                                foreach(['hotel_luxury','hotel_midrange','hotel_budget'] as $tier) {
                                    if(!empty($day[$tier])) {
                                        $hid = is_array($day[$tier]) ? $day[$tier][0] : $day[$tier];
                                        $hotel_name = get_the_title($hid);
                                        break; 
                                    }
                                }
                                if($i == $days) $hotel_name = "Drop-off (No Accommodation)";

                                // Meal Plan Logic (Simple Default)
                                $meal = ($i==$days) ? 'Breakfast & Lunch' : 'Full Board (FB)';
                        ?>
                        <tr>
                            <td><strong>Day <?php echo $i; ?></strong></td>
                            <td><?php echo esc_html($dest_name); ?></td>
                            <td><?php echo esc_html($hotel_name); ?></td>
                            <td><?php echo $meal; ?></td>
                            <td align="center">
                                <div class="stamp-box">CONFIRMED</div>
                            </td>
                        </tr>
                        <?php endfor; endif; ?>
                    </tbody>
                </table>

                <div style="margin-top:30px; background:#f0f4f8; padding:15px; border-radius:4px; font-size:12px; color:#555;">
                    <strong>Note:</strong> Please present this voucher upon check-in at lodges and to your driver guide. All park fees and game drives are included as per your itinerary.
                </div>

                <div class="footer">
                    Valid for the dates shown above. Non-transferable.<br>
                    Generated by <?php echo esc_html($comp_name); ?>
                </div>

                <a href="#" onclick="window.print()" class="print-btn">🖨️ Print / Save PDF</a>
            </body>
            </html>
            <?php
            exit;
        }
        
        // ... (Invoice and other types would go here) ...
    }
}
/* ==========================================================================
   25. HERO SEARCH WIDGET SHORTCODE (Updated: Date & Pax)
   ========================================================================== */
add_shortcode('cts_search_bar', 'cts_render_search_bar');

function cts_render_search_bar($atts) {
    // Get Destinations for Dropdown
    $dests = get_terms(['taxonomy' => 'destination', 'hide_empty' => true]);
    $archive_url = get_post_type_archive_link('tours'); 
    
    ob_start();
    ?>
    <style>
/* SEARCH BAR (COMPRESSED + CLEAN) */
.cts-search-wrap{background:rgba(255,255,255,.95);padding:20px;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.1);max-width:1100px;margin:0 auto;position:relative;z-index:10}
.cts-search-form{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr auto;gap:15px;align-items:end}
.cts-field-group label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;color:#846429;margin-bottom:5px;letter-spacing:.5px}
.cts-search-input,.cts-search-select{width:100%;padding:12px;border:1px solid #ddd;border-radius:4px;font-size:14px;background:#fff;color:#333}
.cts-search-btn{background:#846429;color:#fff;padding:12px 30px;border:0;border-radius:4px;font-weight:700;cursor:pointer;text-transform:uppercase;font-size:13px;transition:.3s;height:42px;white-space:nowrap}
.cts-search-btn:hover{background:#2c3e50}
.pax-group{display:flex;gap:5px}

@media(max-width:900px){
  .cts-search-form{grid-template-columns:1fr 1fr}
  .cts-search-btn{grid-column:1/-1;width:100%}
}
@media(max-width:600px){
  .cts-search-form{grid-template-columns:1fr}
}
</style>
    <div class="cts-search-wrap">
        <form action="<?php echo esc_url($archive_url); ?>" method="GET" class="cts-search-form">
            
            <div class="cts-field-group">
                <label><span class="dashicons dashicons-location"></span> Destination</label>
                <select name="destination_id" class="cts-search-select">
                    <option value="">Any Destination</option>
                    <?php foreach($dests as $d): ?>
                        <option value="<?php echo esc_attr($d->term_id); ?>"><?php echo esc_html($d->name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cts-field-group">
                <label><span class="dashicons dashicons-clock"></span> Duration</label>
                <select name="duration" class="cts-search-select">
                    <option value="">Any Days</option>
                    <option value="short">Short (1-3 Days)</option>
                    <option value="medium">Classic (4-7 Days)</option>
                    <option value="long">Long (8+ Days)</option>
                </select>
            </div>

            <div class="cts-field-group">
                <label><span class="dashicons dashicons-calendar-alt"></span> Start Date</label>
                <input type="date" name="travel_date" class="cts-search-input" min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="cts-field-group">
                <label><span class="dashicons dashicons-groups"></span> Travelers</label>
                <div class="pax-group">
                    <select name="adults" class="cts-search-select" style="padding-right:0;">
                        <option value="2">2 Adl</option>
                        <?php for($i=1; $i<=10; $i++) echo "<option value='$i'>$i Adl</option>"; ?>
                    </select>
                    <select name="children" class="cts-search-select" style="padding-right:0;">
                        <option value="0">0 Chd</option>
                        <?php for($i=1; $i<=6; $i++) echo "<option value='$i'>$i Chd</option>"; ?>
                    </select>
                </div>
            </div>

            <div class="cts-field-group">
                <button type="submit" class="cts-search-btn">Find Safari</button>
            </div>

        </form>
    </div>
    <?php
    return ob_get_clean();
}
function cts_setup_theme() {
    register_nav_menus( array(
        'primary' => __( 'Primary Menu', 'cts-safari' ),
    ) );
}
add_action( 'after_setup_theme', 'cts_setup_theme' );
/* ==========================================================================  26. CTS THEME SETTINGS (With Image Uploader)
   ========================================================================== */

// 1. Load WordPress Media Uploader Scripts
function cts_load_admin_media_scripts($hook) {
    // Only load on our specific theme options page
    if ($hook != 'appearance_page_cts-theme-options') {
        return;
    }
    wp_enqueue_media(); // Core WP Media Uploader
}
add_action('admin_enqueue_scripts', 'cts_load_admin_media_scripts');

// 2. Create the Menu Item
function cts_add_theme_menu() {
    add_theme_page(
        'CTS Theme Options', 
        'Theme Options', 
        'manage_options', 
        'cts-theme-options', 
        'cts_render_theme_options'
    );
}
add_action('admin_menu', 'cts_add_theme_menu');

// 3. Register the Settings
function cts_register_theme_settings() {
    register_setting('cts_theme_group', 'cts_theme_opts');

    // Section 1: Branding
    add_settings_section('cts_brand_sec', 'Branding & Logo', null, 'cts-theme-options');
    add_settings_field('cts_logo', 'Logo', 'cts_field_logo', 'cts-theme-options', 'cts_brand_sec');
    add_settings_field('cts_favicon', 'Favicon', 'cts_field_favicon', 'cts-theme-options', 'cts_brand_sec');

    // Section 2: Contact Info
    add_settings_section('cts_contact_sec', 'Company Details', null, 'cts-theme-options');
    add_settings_field('cts_phone', 'Phone Number', 'cts_field_phone', 'cts-theme-options', 'cts_contact_sec');
    add_settings_field('cts_email', 'Email Address', 'cts_field_email', 'cts-theme-options', 'cts_contact_sec');
    add_settings_field('cts_address', 'Physical Address', 'cts_field_address', 'cts-theme-options', 'cts_contact_sec');

    // Section 3: Style
    add_settings_section('cts_style_sec', 'Style & Typography', null, 'cts-theme-options');
    add_settings_field('cts_primary_color', 'Primary Brand Color', 'cts_field_color_pri', 'cts-theme-options', 'cts_style_sec');
    add_settings_field('cts_sec_color', 'Secondary Color', 'cts_field_color_sec', 'cts-theme-options', 'cts_style_sec');
    add_settings_field('cts_font_body', 'Body Font', 'cts_field_font_body', 'cts-theme-options', 'cts_style_sec');
    add_settings_field('cts_font_heading', 'Heading Font', 'cts_field_font_head', 'cts-theme-options', 'cts_style_sec');

    // Section 4: Custom CSS
    add_settings_section('cts_code_sec', 'Custom Code', null, 'cts-theme-options');
    add_settings_field('cts_custom_css', 'Custom CSS', 'cts_field_css', 'cts-theme-options', 'cts_code_sec');
}
add_action('admin_init', 'cts_register_theme_settings');

// --- Field Callbacks (Updated with Upload Buttons) ---

function cts_field_logo() { 
    $opts = get_option('cts_theme_opts'); 
    $val = esc_attr($opts['logo_url'] ?? '');
    echo '<div style="display:flex; gap:10px; align-items:center;">
            <input type="text" name="cts_theme_opts[logo_url]" value="' . $val . '" class="regular-text cts-img-input">
            <button type="button" class="button cts-upload-btn">Upload Logo</button>
          </div>
          <div class="cts-preview" style="margin-top:10px;">';
    if($val) echo '<img src="'.$val.'" style="max-height:60px; border:1px solid #ccc; padding:3px;">';
    echo '</div>'; 
}

function cts_field_favicon() { 
    $opts = get_option('cts_theme_opts'); 
    $val = esc_attr($opts['favicon_url'] ?? '');
    echo '<div style="display:flex; gap:10px; align-items:center;">
            <input type="text" name="cts_theme_opts[favicon_url]" value="' . $val . '" class="regular-text cts-img-input">
            <button type="button" class="button cts-upload-btn">Upload Favicon</button>
          </div>
          <div class="cts-preview" style="margin-top:10px;">';
    if($val) echo '<img src="'.$val.'" style="max-height:32px; border:1px solid #ccc; padding:3px;">';
    echo '</div>'; 
}

function cts_field_phone() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<input type="text" name="cts_theme_opts[phone]" value="' . esc_attr($opts['phone'] ?? '') . '" class="regular-text">'; 
}
function cts_field_email() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<input type="text" name="cts_theme_opts[email]" value="' . esc_attr($opts['email'] ?? '') . '" class="regular-text">'; 
}
function cts_field_address() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<textarea name="cts_theme_opts[address]" rows="3" class="large-text">' . esc_textarea($opts['address'] ?? '') . '</textarea>'; 
}
function cts_field_color_pri() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<input type="color" name="cts_theme_opts[primary_color]" value="' . esc_attr($opts['primary_color'] ?? '#846429') . '">'; 
}
function cts_field_color_sec() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<input type="color" name="cts_theme_opts[sec_color]" value="' . esc_attr($opts['sec_color'] ?? '#2c3e50') . '">'; 
}
function cts_field_font_body() { 
    $opts = get_option('cts_theme_opts'); 
    $fonts = ['Helvetica Neue', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins'];
    echo '<select name="cts_theme_opts[font_body]">';
    foreach($fonts as $f) { $sel = ($opts['font_body']??'')==$f ? 'selected' : ''; echo "<option value='$f' $sel>$f</option>"; }
    echo '</select>';
}
function cts_field_font_head() { 
    $opts = get_option('cts_theme_opts'); 
    $fonts = ['Helvetica Neue', 'Playfair Display', 'Merriweather', 'Roboto Slab', 'Oswald'];
    echo '<select name="cts_theme_opts[font_head]">';
    foreach($fonts as $f) { $sel = ($opts['font_head']??'')==$f ? 'selected' : ''; echo "<option value='$f' $sel>$f</option>"; }
    echo '</select>';
}
function cts_field_css() { 
    $opts = get_option('cts_theme_opts'); 
    echo '<textarea name="cts_theme_opts[custom_css]" rows="10" class="large-text code">' . esc_textarea($opts['custom_css'] ?? '') . '</textarea>'; 
}

// 4. Render the Admin Page (With Inline JS for the Uploader)
function cts_render_theme_options() {
    ?>
    <div class="wrap">
        <h1>Custom Tours Booking System Theme Options</h1>
        <form method="post" action="options.php">
            <?php settings_fields('cts_theme_group'); ?>
            <?php do_settings_sections('cts-theme-options'); ?>
            <?php submit_button(); ?>
        </form>
    </div>

    <script>
    jQuery(document).ready(function($){
        $('.cts-upload-btn').click(function(e) {
            e.preventDefault();
            var button = $(this);
            var custom_uploader = wp.media({
                title: 'Select Image',
                button: { text: 'Use this Image' },
                multiple: false
            }).on('select', function() {
                var attachment = custom_uploader.state().get('selection').first().toJSON();
                // Insert URL into the input field next to the button
                button.prev('.cts-img-input').val(attachment.url);
                
                // Optional: Update Preview immediately
                var previewDiv = button.parent().next('.cts-preview');
                previewDiv.html('<img src="' + attachment.url + '" style="max-height:60px; border:1px solid #ccc; padding:3px;">');
            }).open();
        });
    });
    </script>
    <?php
}

// 5. APPLY THE STYLES
function cts_apply_theme_customizations() {
    $opts = get_option('cts_theme_opts');
    $p_color = $opts['primary_color'] ?? '#846429';
    $s_color = $opts['sec_color'] ?? '#2c3e50';
    $body_font = $opts['font_body'] ?? 'Helvetica Neue';
    $head_font = $opts['font_head'] ?? 'Helvetica Neue';
    $custom_css = $opts['custom_css'] ?? '';
    
    // Favicon
    if(!empty($opts['favicon_url'])) {
        echo '<link rel="icon" href="'.esc_url($opts['favicon_url']).'" type="image/x-icon" />';
    }

    if(in_array($body_font, ['Roboto','Open Sans','Lato','Montserrat','Poppins'])) {
        echo '<link href="https://fonts.googleapis.com/css2?family='.urlencode($body_font).':wght@400;700&display=swap" rel="stylesheet">';
    }
    if(in_array($head_font, ['Playfair Display','Merriweather','Roboto Slab','Oswald']) && $head_font != $body_font) {
        echo '<link href="https://fonts.googleapis.com/css2?family='.urlencode($head_font).':wght@400;700&display=swap" rel="stylesheet">';
    }

    echo "<style>
        body { font-family: '$body_font', sans-serif !important; }
        h1, h2, h3, h4, h5, h6, .cts-logo, .cts-hero-title { font-family: '$head_font', serif !important; }
        
        .cts-header-btn, .cts-btn, .cts-btn-gold, .cts-pk-btn, .cts-search-btn { background-color: $p_color !important; border-color: $p_color !important; }
        .cts-logo span, .cts-brand-color, .cts-price, .cts-price-val { color: $p_color !important; }
        .cts-nav-menu > li:hover > a { color: $p_color !important; }
        .cts-nav-menu .sub-menu { border-top-color: $p_color !important; }
        .cts-footer { background-color: $s_color !important; }
        
        $custom_css
    </style>";
}
add_action('wp_head', 'cts_apply_theme_customizations');
/* ==========================================================================
   27. HOMEPAGE CUSTOMIZER SETTINGS (Layout Manager)
   ========================================================================== */
function cts_register_homepage_customizer($wp_customize) {
    // 1. Create a "Homepage Layout" Section
    $wp_customize->add_section('cts_home_layout_sec', [
        'title'    => 'Homepage Layout Manager',
        'priority' => 30,
        'description' => 'Select the design style for each section on the homepage.'
    ]);

    // 2. Define the Sections and their Options
    $sections = [
        'hero'           => 'Hero Section',
        'destinations'   => 'Top Destinations',
        'featured_tours' => 'Featured Tours',
        'why_choose_us'  => 'Why Choose Us',
        'testimonials'   => 'Client Reviews',
        'faq'            => 'FAQ Section',
        'gallery'        => 'Photo Gallery',
        'partners'       => 'Trade Partners'
    ];

    foreach ($sections as $id => $label) {
        // Add Setting (Database Saver)
        $wp_customize->add_setting("cts_home_{$id}_style", [
            'default'   => 'style-1',
            'transport' => 'refresh', // Refreshes page to show change
            'capability' => 'edit_theme_options',
        ]);

        // Add Control (Dropdown UI)
        $wp_customize->add_control("cts_home_{$id}_style", [
            'label'    => $label . ' Style',
            'section'  => 'cts_home_layout_sec',
            'type'     => 'select',
            'choices'  => [
                'style-1' => 'Style 1 (Classic)',
                'style-2' => 'Style 2 (Modern)',
                'style-3' => 'Style 3 (Bold)',
                'style-4' => 'Style 4 (Minimal)',
                'none'    => 'Hide Section' 
            ],
        ]);
    }
}
add_action('customize_register', 'cts_register_homepage_customizer');
/* ==========================================================================
   28. FEATURED TOUR TOGGLE (For Homepage)
   ========================================================================== */

// 1. Add the Checkbox to the Tour Editor
function cts_add_featured_meta_box() {
    add_meta_box('cts_featured_tour', 'Homepage Feature', 'cts_render_featured_box', 'tours', 'side', 'high');
}
add_action('add_meta_boxes', 'cts_add_featured_meta_box');

// 2. Render the HTML for the Checkbox
function cts_render_featured_box($post) {
    // Get existing value
    $val = get_post_meta($post->ID, '_is_featured', true);
    ?>
    <label>
        <input type="checkbox" name="cts_is_featured" value="1" <?php checked($val, '1'); ?>>
        <strong>Feature on Homepage</strong>
    </label>
    <p class="description" style="margin-top:5px; color:#666; font-style:italic;">
        Check this box to pin this tour to the "Featured Safaris" section on the front page.
    </p>
    <?php
}

// 3. Save the Checkbox Value
function cts_save_featured_tour($post_id) {
    // Security checks (Autosave, Permissions)
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    
    // Save or Delete logic
    if (isset($_POST['cts_is_featured'])) {
        update_post_meta($post_id, '_is_featured', '1');
    } else {
        // If unchecked, delete the key so queries are cleaner
        delete_post_meta($post_id, '_is_featured');
    }
}
add_action('save_post', 'cts_save_featured_tour');
/* ==========================================================================
   29. TEMPLATE MANAGER & PAGE BUILDER INTEGRATION
   ========================================================================== */

// 1. Define Constants (Crucial Fix: Added CTS_PLUGIN_URL)
if ( ! defined( 'CTS_PLUGIN_PATH' ) ) {
    define( 'CTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'CTS_PLUGIN_URL' ) ) {
    define( 'CTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// 2. Load Core Template System
if ( file_exists( CTS_PLUGIN_PATH . 'includes/template-manager.php' ) ) {
    require_once CTS_PLUGIN_PATH . 'includes/template-manager.php';
}
if ( file_exists( CTS_PLUGIN_PATH . 'includes/template-shortcodes.php' ) ) {
    require_once CTS_PLUGIN_PATH . 'includes/template-shortcodes.php';
}

// 3. Initialize Managers
add_action('init', function() {
    if (class_exists('CTS_Template_Shortcodes')) { CTS_Template_Shortcodes::init(); }
    if (class_exists('CTS_Template_Manager')) { CTS_Template_Manager::get_instance(); }
});

// 4. Load Page Builder Integrations (Elementor/Beaver/Gutenberg)
add_action('plugins_loaded', function() {
    
    // Elementor: Load only when Elementor is ready
    add_action('elementor/init', function() {
        if ( file_exists( CTS_PLUGIN_PATH . 'includes/integrations/elementor/init.php' ) ) {
            require_once CTS_PLUGIN_PATH . 'includes/integrations/elementor/init.php';
        }
    });
    
    // Gutenberg Blocks (Native Editor)
    if (function_exists('register_block_type')) {
        // We check for the file first to prevent errors
        if ( file_exists( CTS_PLUGIN_PATH . 'includes/blocks/template-blocks.php' ) ) {
            require_once CTS_PLUGIN_PATH . 'includes/blocks/template-blocks.php';
        }
    }
});
/* ==========================================================================
   30. DEMO DATA IMPORTER (One-Click Setup)
   ========================================================================== */
add_action('admin_init', 'cts_run_demo_setup');

function cts_run_demo_setup() {
    // Only run if the button was clicked
    if (!isset($_GET['cts_setup_pages']) || !current_user_can('manage_options')) {
        return;
    }

    // 1. Define the Pages to Create
    $pages = [
        'Home' => [
            'slug'    => 'home',
            'content' => '', // Content is handled by front-page.php template
            'template'=> ''  // Theme automatically picks front-page.php
        ],
        'My Dashboard' => [
            'slug'    => 'my-dashboard',
            'content' => '[cts_dashboard]', // The shortcode we built earlier
            'template'=> 'page-dashboard.php' // Matches your theme file
        ],
        'Destinations' => [
            'slug'    => 'destinations',
            'content' => '',
            'template'=> 'page-destinations.php'
        ],
        'Our Services' => [
            'slug'    => 'services',
            'content' => '',
            'template'=> 'page-services.php'
        ],
        'Contact Us' => [
            'slug'    => 'contact',
            'content' => '<p>Contact form goes here...</p>',
            'template'=> 'page-contact.php'
        ]
    ];

    $created = [];

    // 2. Loop and Create
    foreach ($pages as $title => $data) {
        $exists = get_page_by_path($data['slug']);
        
        if (!$exists) {
            $pid = wp_insert_post([
                'post_title'   => $title,
                'post_name'    => $data['slug'],
                'post_content' => $data['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page'
            ]);

            if ($pid && !is_wp_error($pid)) {
                // Set Page Template if defined
                if (!empty($data['template'])) {
                    update_post_meta($pid, '_wp_page_template', $data['template']);
                }
                
                // If this is Home, set it as Front Page
                if ($data['slug'] === 'home') {
                    update_option('show_on_front', 'page');
                    update_option('page_on_front', $pid);
                }

                $created[] = $title;
            }
        }
    }

    // 3. Create Primary Menu (Optional)
    $menu_name = 'Main Menu';
    $menu_exists = wp_get_nav_menu_object($menu_name);
    
    if (!$menu_exists) {
        $menu_id = wp_create_nav_menu($menu_name);
        
        // Add pages to menu
        foreach ($pages as $title => $data) {
            $p = get_page_by_path($data['slug']);
            if ($p) {
                wp_update_nav_menu_item($menu_id, 0, [
                    'menu-item-title'  => $title,
                    'menu-item-object' => 'page',
                    'menu-item-object-id' => $p->ID,
                    'menu-item-type' => 'post_type',
                    'menu-item-status' => 'publish'
                ]);
            }
        }
        
        // Assign to 'primary' location
        $locations = get_theme_mod('nav_menu_locations');
        $locations['primary'] = $menu_id;
        set_theme_mod('nav_menu_locations', $locations);
    }

    // Redirect with success message
    wp_redirect(admin_url('admin.php?page=cts-settings&setup_done=1'));
    exit;
}
/* ==========================================================================
   31. TEMPLATE LOADER (Universal Print Fix)
   ========================================================================== */

add_filter('template_include', 'cts_load_plugin_templates');
if (!function_exists('cts_load_plugin_templates')) {
    function cts_load_plugin_templates($template) {
        
        // Safety: Define path locally if constant is missing
        $path = defined('CTS_PLUGIN_PATH') ? CTS_PLUGIN_PATH : plugin_dir_path(__FILE__);

        // 0. PRINT TRIGGER (The Fix)
        // We route ALL print types (manual_invoice, receipt, quote) to ONE file: print-itinerary.php
        if (isset($_GET['cts_print']) && $_GET['cts_print'] == '1') {
            
            $universal_template = $path . 'templates/print-itinerary.php';
            
            if (file_exists($universal_template)) {
                return $universal_template;
            } else {
                // Debugging fallback: helps you see if the path is wrong
                wp_die('Error: Print template missing at ' . $universal_template);
            }
        }

        // 1. Dashboard Page
        if (is_page_template('page-dashboard.php') || is_page('my-dashboard')) {
            $dash_file = $path . 'templates/page-dashboard.php';
            if (file_exists($dash_file)) return $dash_file;
        }

        // 2. Single Tour
        if (is_singular('tours')) {
            return $path . 'templates/single-tours.php';
        }

        // 3. Tour Archive
        if (is_post_type_archive('tours')) {
            return $path . 'templates/archive-tours.php';
        }

        // 4. Single Accommodation
        if (is_singular('accommodation')) {
            return $path . 'templates/single-accommodation.php';
        }

        // 5. Accommodation Archive
        if (is_post_type_archive('accommodation')) {
            return $path . 'templates/archive-accommodation.php';
        }

        // 6. Single Vehicle
        if (is_singular('vehicle')) {
            return $path . 'templates/single-vehicle.php';
        }

        // 7. Destination Taxonomy
        if (is_tax('destination')) {
            return $path . 'templates/taxonomy-destination.php';
        }

        return $template;
    }
}
// Handler to fetch Tour Details for Agent Modal
// Handler to fetch Tour Details for Agent Modal
add_action('wp_ajax_cts_agent_get_tour_details', 'cts_agent_get_tour_details_handler');

function cts_agent_get_tour_details_handler() {
    // Security Check
    check_ajax_referer('cts_agent_action', 'nonce');
    
    $tour_id = intval($_POST['tour_id']);
    if (!$tour_id) wp_send_json_error(['message' => 'Invalid Tour ID']);

    $tour = get_post($tour_id);
    if (!$tour) wp_send_json_error(['message' => 'Tour not found']);

    // Fetch Meta Data
    $days = get_post_meta($tour_id, '_tour_days', true);
    $price = get_post_meta($tour_id, '_base_price_adult', true);
    
    // FIX: Check custom field FIRST, otherwise use standard Post Content
    $overview_meta = get_post_meta($tour_id, '_tour_overview', true);
    $overview = !empty($overview_meta) ? $overview_meta : $tour->post_content;

    $itinerary = get_post_meta($tour_id, '_tour_itinerary_data', true);
    $inclusions = get_post_meta($tour_id, '_tour_inclusions', true);
    $exclusions = get_post_meta($tour_id, '_tour_exclusions', true);
    $gallery_ids = get_post_meta($tour_id, '_tour_gallery_ids', true);
    $img_url = get_the_post_thumbnail_url($tour_id, 'large');

    // Start Output Buffering
    ob_start();
    ?>
    <div class="cts-agent-preview">
        <div class="preview-hero" style="background-image: url('<?php echo esc_url($img_url); ?>');">
            <div class="preview-overlay">
                <h2><?php echo esc_html($tour->post_title); ?></h2>
                <div class="preview-meta">
                    <span><span class="dashicons dashicons-clock"></span> <?php echo $days; ?> Days</span>
                    <span><span class="dashicons dashicons-money"></span> From $<?php echo number_format((float)$price); ?></span>
                </div>
            </div>
        </div>

        <div class="preview-tabs">
            <button class="p-tab active" onclick="switchPreviewTab('p-overview', this)">Overview</button>
            <button class="p-tab" onclick="switchPreviewTab('p-itinerary', this)">Itinerary</button>
            <button class="p-tab" onclick="switchPreviewTab('p-inclusions', this)">Inclusions</button>
            <button class="p-tab" onclick="switchPreviewTab('p-gallery', this)">Gallery</button>
        </div>

        <div class="preview-content">
            
            <div id="p-overview" class="p-pane active">
                <h3>Tour Overview</h3>
                <div class="text-content" style="line-height: 1.6; color: #444;">
                    <?php 
                    // Process content to add paragraphs and shortcodes
                    echo wpautop(do_shortcode($overview)); 
                    ?>
                </div>
            </div>

            <div id="p-itinerary" class="p-pane">
                <h3>Daily Itinerary</h3>
                <div class="timeline">
                    <?php if($itinerary && is_array($itinerary)): foreach($itinerary as $i => $day): 
                        $d_img = isset($day['day_image_id']) ? wp_get_attachment_image_url($day['day_image_id'], 'medium') : '';
                    ?>
                    <div class="timeline-item">
                        <div class="day-badge">Day <?php echo $i; ?></div>
                        <div class="day-content">
                            <h4><?php echo esc_html($day['title']); ?></h4>
                            <?php if($d_img): ?><img src="<?php echo esc_url($d_img); ?>" class="day-thumb"><?php endif; ?>
                            
                            <div class="day-desc-short">
                                <?php echo wp_trim_words($day['desc'], 30); ?>
                                <a href="#" onclick="jQuery(this).parent().hide().next().show(); return false;" style="font-size:12px;">Read More</a>
                            </div>
                            <div class="day-desc-full" style="display:none;">
                                <?php echo wpautop($day['desc']); ?>
                            </div>

                            <div class="day-meta">
                                <strong>Dest:</strong> <?php echo get_term($day['destination_id'])->name ?? '-'; ?> | 
                                <strong>Stay:</strong> 
                                <?php 
                                    $hid = $day['hotel_mid_range'] ?? ($day['hotel_luxury'] ?? 0); 
                                    echo $hid ? get_the_title(is_array($hid)?$hid[0]:$hid) : 'TBA'; 
                                ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div id="p-inclusions" class="p-pane">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div style="background:#f0fdf4; padding:15px; border-radius:6px;">
                        <h4 style="color:green; margin-top:0;">Included</h4>
                        <?php echo wpautop($inclusions); ?>
                    </div>
                    <div style="background:#fef2f2; padding:15px; border-radius:6px;">
                        <h4 style="color:red; margin-top:0;">Excluded</h4>
                        <?php echo wpautop($exclusions); ?>
                    </div>
                </div>
            </div>

            <div id="p-gallery" class="p-pane">
                <div class="gallery-grid">
                    <?php if($gallery_ids): foreach(explode(',', $gallery_ids) as $gid): 
                        $thumb = wp_get_attachment_image_url($gid, 'medium');
                        if($thumb): ?>
                        <img src="<?php echo esc_url($thumb); ?>" style="width:100%; height:120px; object-fit:cover; border-radius:4px;">
                    <?php endif; endforeach; endif; ?>
                </div>
            </div>

        </div>
        
        <div class="preview-footer">
            <button class="btn-pkg" onclick="openQuoteModal('<?php echo $tour_id; ?>', '<?php echo esc_attr($tour->post_title); ?>'); closeTourModal();">
                Request Quote for this Safari
            </button>
        </div>
    </div>
    <?php
    $html = ob_get_clean();
    wp_send_json_success(['html' => $html]);
}
/* ==========================================================================
   32. PESAPAL PAYMENT GATEWAY (Fixed Auth)
   ========================================================================== */

if (!class_exists('CTS_PesaPal')) {
    class CTS_PesaPal {
        private $key;
        private $secret;
        private $env;
        private $api_url;

        public function __construct() {
            $opts = get_option('cts_settings');
            $this->key = $opts['pesapal_key'] ?? '';
            $this->secret = $opts['pesapal_secret'] ?? '';
            $this->env = $opts['pesapal_env'] ?? 'sandbox';
            
            // PesaPal v3.0 Endpoints
            $this->api_url = ($this->env == 'live') 
                ? 'https://pay.pesapal.com/v3/api' 
                : 'https://cybqa.pesapal.com/pesapalv3/api';
        }

        private function get_token() {
            $response = wp_remote_post($this->api_url . '/Auth/RequestToken', [
                'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
                'body'    => json_encode(['consumer_key' => $this->key, 'consumer_secret' => $this->secret]),
                'timeout' => 45,
                'sslverify' => false // FIX: Bypasses SSL issues on Sandbox
            ]);
            
            if (is_wp_error($response)) return false;
            
            $body = json_decode(wp_remote_retrieve_body($response));
            return $body->token ?? false;
        }

        public function register_ipn() {
            $token = $this->get_token();
            if (!$token) return ['error' => 'Auth Failed. Check Key/Secret or Environment.'];

            $ipn_url = home_url('/?cts_pesapal_ipn=1'); 

            $response = wp_remote_post($this->api_url . '/URLSetup/RegisterIPN', [
                'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
                'body'    => json_encode(['url' => $ipn_url, 'ipn_notification_type' => 'GET']),
                'timeout' => 45,
                'sslverify' => false
            ]);

            $body = json_decode(wp_remote_retrieve_body($response));
            if (isset($body->ipn_id)) {
                return ['success' => true, 'ipn_id' => $body->ipn_id];
            }
            return ['error' => $body->error->message ?? 'IPN Registration Failed'];
        }

        public function submit_order($quote_id, $amount, $email, $first_name, $last_name, $phone, $desc, $user_id) {
            $token = $this->get_token();
            $opts = get_option('cts_settings');
            $ipn_id = $opts['pesapal_ipn_id'] ?? '';
            $currency = $opts['currency_code'] ?? 'USD'; 

            if (!$token) return ['error' => 'Token Error'];
            if (!$ipn_id) return ['error' => 'IPN ID Missing. Register IPN in settings.'];

            $unique_ref = $quote_id . '-' . $user_id . '-' . time(); 

            $payload = [
                "id" => $unique_ref, 
                "currency" => $currency,
                "amount" => $amount,
                "description" => substr($desc, 0, 100),
                "callback_url" => home_url('/my-dashboard/'),
                "notification_id" => $ipn_id,
                "billing_address" => [
                    "email_address" => $email,
                    "phone_number" => $phone,
                    "country_code" => "KE",
                    "first_name" => $first_name,
                    "last_name" => $last_name,
                    "line_1" => "Nairobi",
                    "city" => "Nairobi"
                ]
            ];

            $response = wp_remote_post($this->api_url . '/Transactions/SubmitOrderRequest', [
                'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
                'body'    => json_encode($payload),
                'timeout' => 45,
                'sslverify' => false
            ]);

            $body = json_decode(wp_remote_retrieve_body($response));
            
            if (isset($body->redirect_url)) {
                return ['success' => true, 'url' => $body->redirect_url];
            } else {
                return ['success' => false, 'message' => $body->error->message ?? 'Payment Request Failed'];
            }
        }

        public function get_transaction_status($tracking_id) {
            $token = $this->get_token();
            if (!$token) return false;

            $response = wp_remote_get($this->api_url . '/Transactions/GetTransactionStatus?orderTrackingId=' . $tracking_id, [
                'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
                'timeout' => 45,
                'sslverify' => false
            ]);

            if (is_wp_error($response)) return false;
            return json_decode(wp_remote_retrieve_body($response)); 
        }
    }
}

// --- AJAX HANDLERS ---
add_action('wp_ajax_cts_init_payment', 'cts_init_payment');
add_action('wp_ajax_nopriv_cts_init_payment', 'cts_init_payment');

function cts_init_payment() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    $qid = sanitize_text_field($_POST['quote_id']);
    $uid = get_current_user_id();
    if(!$uid) { wp_send_json_error(['message' => 'Please login to pay.']); return; }
    
    $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    $target_quote = null;
    if(is_array($quotes)) { foreach($quotes as $q) { if($q['id'] === $qid) { $target_quote = $q; break; } } }
    
    if(!$target_quote) { wp_send_json_error(['message' => 'Quote not found']); return; }
    
    $u = get_userdata($uid);
    $phone = get_user_meta($uid, 'phone_number', true) ?? '';
    $pp = new CTS_PesaPal();
    $res = $pp->submit_order($qid, floatval($target_quote['total']), $u->user_email, $u->first_name, $u->last_name, $phone, "Safari Payment: " . $qid, $uid);

    if($res['success'] ?? false) wp_send_json_success(['redirect_url' => $res['url']]);
    else wp_send_json_error(['message' => $res['message'] ?? 'Connection Error']);
}

add_action('wp_ajax_cts_register_pesapal_ipn', function() {
    if(!current_user_can('manage_options')) wp_send_json_error();
    $pp = new CTS_PesaPal();
    $res = $pp->register_ipn();
    if(isset($res['success'])) {
        $opts = get_option('cts_settings', []);
        $opts['pesapal_ipn_id'] = $res['ipn_id'];
        update_option('cts_settings', $opts);
        wp_send_json_success(['ipn_id' => $res['ipn_id'], 'message' => 'IPN Registered!']);
    } else {
        wp_send_json_error(['message' => $res['error'] ?? 'Unknown Error']);
    }
});

// --- LISTENER ---
add_action('init', 'cts_pesapal_ipn_listener');
function cts_pesapal_ipn_listener() {
    if (isset($_GET['cts_pesapal_ipn']) && isset($_GET['OrderTrackingId'])) {
        $tracking_id = sanitize_text_field($_GET['OrderTrackingId']);
        $ref = sanitize_text_field($_GET['OrderMerchantReference']);
        
        $pp = new CTS_PesaPal();
        $status_data = $pp->get_transaction_status($tracking_id);
        
        if ($status_data && isset($status_data->payment_status_description) && strtoupper($status_data->payment_status_description) === 'COMPLETED') {
            $parts = explode('-', $ref);
            if(count($parts) >= 2) {
                $real_quote_id = $parts[0];
                $target_user_id = intval($parts[1]);
                if($target_user_id > 0) {
                    $quotes = get_user_meta($target_user_id, '_cts_saved_quotes', true);
                    if (is_array($quotes)) {
                        $updated = false;
                        foreach ($quotes as &$q) {
                            if ($q['id'] === $real_quote_id) {
                                $q['status'] = 'paid_full';
                                $q['payment_ref'] = $tracking_id;
                                $q['payment_date'] = date('Y-m-d H:i:s');
                                $updated = true;
                                break;
                            }
                        }
                        if ($updated) update_user_meta($target_user_id, '_cts_saved_quotes', $quotes);
                    }
                }
            }
        }
        header("Content-Type: application/json");
        echo json_encode(["orderNotificationType" => "IPNCHANGE", "orderTrackingId" => $tracking_id, "orderMerchantReference" => $ref, "status" => 200]);
        exit;
    }
}
/* ==========================================================================
   33. STANDALONE AGENT PORTAL (True Standalone - No Theme)
   ========================================================================== */

// 1. PAGE SETUP & REDIRECTS
add_action('init', 'cts_register_portal_rewrite');
function cts_register_portal_rewrite() {
    add_rewrite_rule('^agent-portal/?$', 'index.php?cts_agent_portal=1', 'top');
    add_rewrite_tag('%cts_agent_portal%', '([^&]+)');
    // IMPORTANT: Flush rewrite rules ONCE manually (visit Permalinks page) after adding this.
}

// 2. TEMPLATE LOADER (Hijacks the page before Theme loads)
add_action('template_redirect', 'cts_load_agent_portal_template');
function cts_load_agent_portal_template() {

    if ((int) get_query_var('cts_agent_portal') !== 1) return;

    // A. Security Check
    if (!is_user_logged_in()) {
        wp_redirect(home_url('/my-dashboard/'));
        exit;
    }

    $u = wp_get_current_user();

    // B. Role Check
    if (!in_array('travel_agent', (array) $u->roles, true) && !in_array('administrator', (array) $u->roles, true)) {
        wp_die(
            '<div style="font-family:sans-serif; text-align:center; padding:50px;">
                <h1>⛔ Access Denied</h1>
                <p>This portal is for authorized Travel Agents only.</p>
                <a href="' . esc_url(home_url('/')) . '">Return Home</a>
            </div>'
        );
    }

    // C. LOAD DATA
    $status      = get_user_meta($u->ID, '_cts_account_status', true);
    $is_approved = ($status === 'approved' || in_array('administrator', (array) $u->roles, true));

    $ag_pic     = get_user_meta($u->ID, '_cts_agent_profile_pic', true);
    $ag_company = get_user_meta($u->ID, '_cts_agent_company_name', true);
    if (!$ag_company) $ag_company = $u->display_name;

    // Fetch Stats
    $total_sales = (float) get_user_meta($u->ID, '_cts_total_sales', true);
    $commission  = (float) get_user_meta($u->ID, '_cts_total_commission', true);

    // Fetch Bookings (Quotes)
    $all_quotes = get_user_meta($u->ID, '_cts_saved_quotes', true);
    if (!is_array($all_quotes)) $all_quotes = [];
    $bookings_count = count($all_quotes);

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Agent Portal - <?php echo esc_html($ag_company); ?></title>

        <?php
        wp_enqueue_media();
        wp_enqueue_script('jquery');
        wp_head();
        ?>

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dashicons/4.6.3/css/dashicons.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">

        <script>var ctsAjaxUrl = "<?php echo esc_js(admin_url('admin-ajax.php')); ?>";</script>

        <style>
        /* Base / Reset */
        html,body{margin:0;padding:0;height:100%;font-family:Inter,sans-serif;background:#f3f4f6;color:#333;-webkit-text-size-adjust:100%}
        *{box-sizing:border-box}
        #wpadminbar{display:none!important}
        html{margin-top:0!important}
        body{padding-bottom:env(safe-area-inset-bottom,0)}

        /* Layout */
        .ag-wrap{display:flex;height:100vh;overflow:hidden;position:relative}
        .ag-sidebar{width:260px;background:#2c3e50;color:#fff;display:flex;flex-direction:column;flex-shrink:0;position:relative;z-index:100}
        .ag-main{flex:1;padding:30px;overflow-y:auto;position:relative;background:#f8fafc}

        /* Sidebar Profile */
        .ag-profile{padding:30px 20px;text-align:center;border-bottom:1px solid rgba(255,255,255,.1)}
        .ag-avatar{width:70px;height:70px;border-radius:50%;margin:0 auto 15px;background:#846429;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:24px;color:#fff;object-fit:cover;border:3px solid rgba(255,255,255,.2)}
        .ag-avatar[style*="cursor:pointer"]{transition:all .3s ease}
        .ag-avatar[style*="cursor:pointer"]:hover{transform:scale(1.05);box-shadow:0 5px 15px rgba(0,0,0,.1)}

        /* Menu */
        .ag-menu{padding:20px;flex:1}
        .ag-link{display:flex;align-items:center;gap:12px;padding:14px 20px;color:#cbd5e1;text-decoration:none;border-radius:6px;margin-bottom:5px;transition:.2s;font-size:14px;font-weight:500;cursor:pointer}
        .ag-link:hover,.ag-link.active{background:rgba(255,255,255,.1);color:#fff;border-left:4px solid #846429}
        .ag-menu a.ag-link[href*="logout"]{color:#ef4444!important}
        .ag-menu a.ag-link[href*="logout"] span.dashicons{color:#ef4444!important}

        /* Cards / Stats */
        .ag-card,.ag-stat{background:#fff;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,.03)}
        .ag-card{padding:25px;margin-bottom:25px}
        .ag-stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:30px}
        .ag-stat{padding:25px;border-top:4px solid #846429}
        .ag-stat h4{margin:0 0 10px;font-size:13px;color:#64748b;text-transform:uppercase;letter-spacing:.5px}
        .ag-stat .val{font-size:28px;font-weight:700;color:#1e293b}

        /* Tabs */
        .ag-tab{display:none;animation:fadeIn .3s ease}
        .ag-tab.active{display:block}
        @keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

        /* Packages */
        .pkg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px}
        .pkg-card{background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05);transition:.3s;border:1px solid #eee}
        .pkg-card:hover{transform:translateY(-5px);box-shadow:0 10px 20px rgba(0,0,0,.1)}
        .pkg-img{height:180px;width:100%;object-fit:cover}
        .pkg-body{padding:20px}
        .pkg-title{font-size:16px;font-weight:700;margin:0 0 10px;color:#2c3e50}
        .pkg-meta{font-size:13px;color:#666;display:flex;justify-content:space-between;margin-bottom:15px}
        .pkg-price{color:#846429;font-weight:700;font-size:15px}
        .btn-pkg{width:100%;padding:10px;background:#2c3e50;color:#fff;border:0;border-radius:4px;cursor:pointer;font-weight:600;transition:.2s}
        .btn-pkg:hover{background:#846429}

        /* Tables + Badges */
        .bk-table{width:100%;border-collapse:collapse;font-size:14px}
        .bk-table th{text-align:left;padding:15px;background:#f8fafc;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;white-space:nowrap}
        .bk-table td{padding:15px;border-bottom:1px solid #e2e8f0;color:#333;vertical-align:middle}
        .st-badge{padding:6px 12px;border-radius:20px;font-size:12px;font-weight:700;text-transform:uppercase;display:inline-block}
        .st-pending{background:#fff3cd;color:#b45309}
        .st-confirmed{background:#dbeafe;color:#1e40af}
        .st-paid{background:#dcfce7;color:#15803d}

        /* Modal */
        .cts-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center}
        .cts-modal{background:#fff;width:100%;max-width:500px;padding:30px;border-radius:8px;position:relative;animation:slideDown .3s ease}
        .close-modal{position:absolute;top:15px;right:15px;cursor:pointer;font-size:20px;color:#999}
        @keyframes slideDown{from{transform:translateY(-20px);opacity:0}to{transform:translateY(0);opacity:1}}
        @keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}

        /* Forms + Messages */
        .form-group{margin-bottom:15px}
        .form-group label{display:block;margin-bottom:5px;font-weight:600;color:#2c3e50;font-size:13px}
        .form-control{width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:14px;transition:border-color .3s}
        .form-control:focus{outline:0;border-color:#846429;box-shadow:0 0 0 3px rgba(132,100,41,.1)}
        button:disabled{opacity:.7;cursor:not-allowed}
        #profileMsg,#mobileLogoMsg,#desktopLogoMsg{min-height:20px;transition:all .3s;font-size:13px;text-align:center;margin:10px 0}
        .loading-message{color:#846429;font-weight:700}
        .success-message{color:#27ae60;background:#d4edda;padding:8px 12px;border-radius:4px;border:1px solid #c3e6cb;font-weight:700}
        .error-message{color:#e74c3c;background:#f8d7da;padding:8px 12px;border-radius:4px;border:1px solid #f5c6cb;font-weight:700}

        /* Profile Layout Helpers */
        .profile-form-container{display:block;width:100%}
        .desktop-profile-form{display:grid;grid-template-columns:250px 1fr;gap:30px}
        .mobile-profile-form{display:none}
        .form-fields-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin-bottom:20px}
        .form-group.full-width{grid-column:1/-1}
        .agency-bio-section{margin-top:20px;padding-top:20px;border-top:1px solid #eee}
        .agency-bio-section h4{margin:0 0 15px;color:#2c3e50}
        .field-description{font-size:11px;color:#888;margin-top:5px}
        .form-actions{margin-top:30px;text-align:right}
        .save-profile-btn{background:#27ae60!important;min-width:200px}

        /* Preview Modal */
        .preview-tabs{display:flex;border-bottom:1px solid #ddd;padding:10px 20px 0;background:#f9f9f9}
        .p-tab{padding:10px 15px;background:0;border:0;cursor:pointer;border-bottom:3px solid transparent;font-weight:600;color:#666}
        .p-tab.active{border-bottom-color:#846429;color:#846429}
        .p-pane{display:none}
        .p-pane.active{display:block;animation:fadeIn .3s}
        .gallery-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}

        /* ====== FIX BROKEN TOUR MODAL FORMATTING (NO CHANGE TO LOADING LOGIC) ====== */
        #tourModalContent{overflow:auto!important; padding:20px!important; background:#fff!important}
        #tourModalContent img, #tourModalContent iframe, #tourModalContent video{max-width:100%!important;height:auto!important}
        #tourModalContent .alignleft,#tourModalContent .alignright,
        #tourModalContent img.alignleft,#tourModalContent img.alignright,
        #tourModalContent .wp-caption{float:none!important;display:block!important;margin:0 0 15px!important}
        #tourModalContent *{max-width:100%}
        #tourModalContent::after{content:"";display:block;clear:both}
        /* Tour modal gallery images */
#tourModalContent .gallery-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:10px;
}

#tourModalContent .gallery-grid img{
  width:100%;
  height:160px;
  object-fit:cover;
  border-radius:10px;
}

@media (max-width:768px){
  #tourModalContent .gallery-grid{grid-template-columns:repeat(2,minmax(0,1fr));}
  #tourModalContent .gallery-grid img{height:140px;}
}
        /* Responsive */
        @media (max-width:1024px){
          .desktop-profile-form{grid-template-columns:220px 1fr;gap:25px}
          .form-fields-grid{grid-template-columns:1fr 1fr}
        }
        @media (max-width:768px){
          .ag-wrap{flex-direction:column;height:auto;min-height:100vh;padding-bottom:70px}
          .ag-sidebar{position:fixed!important;left:0!important;bottom:0!important;width:100%!important;height:auto!important;min-height:60px;flex-direction:row;justify-content:space-around;padding:8px 10px!important;z-index:9999;box-shadow:0 -4px 20px rgba(0,0,0,.15);background:#2c3e50!important;border-top:1px solid rgba(255,255,255,.1)}
          .ag-profile{display:none!important}
          .ag-menu{padding:0!important;display:flex!important;width:100%!important;justify-content:space-around!important;align-items:center!important;margin:0!important;flex-direction:row!important}
          .ag-link{flex-direction:column!important;padding:8px 5px!important;margin:0!important;border-radius:6px!important;font-size:11px!important;text-align:center!important;background:transparent!important;color:#94a3b8!important;border-left:0!important;min-width:60px!important;min-height:50px!important}
          .ag-link span.dashicons{font-size:20px!important;width:20px!important;height:20px!important;margin:0 auto 4px!important;display:block!important}
          .ag-link.active{color:#fff!important;border-top:3px solid #846429!important;background:rgba(255,255,255,.1)!important}
          .ag-main{padding:20px 15px 100px!important;width:100%!important;overflow-x:hidden!important;flex:none!important;height:auto!important}
          .desktop-profile-form{display:none}
          .mobile-profile-form{display:block}
          .form-fields-grid{grid-template-columns:1fr;gap:15px}
          .form-actions{text-align:center}
          .save-profile-btn{width:100%;max-width:300px}
        }

        /* iOS 100vh fix */
        @supports(-webkit-touch-callout:none){
          .ag-wrap,.ag-main{min-height:-webkit-fill-available;height:-webkit-fill-available}
        }
        /* Account info row (3 columns) */
.account-info-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:15px;
  margin-top:15px;
}

.info-item{
  padding:14px;
  background:#f8f9fa;
  border-radius:10px;
}

.info-label{
  color:#888;
  font-size:11px;
  margin-bottom:6px;
  text-transform:uppercase;
  letter-spacing:.4px;
}

.info-value{
  font-weight:600;
  color:#2c3e50;
  font-size:14px;
}

/* Mobile fallback */
@media (max-width:768px){
  .account-info-grid{grid-template-columns:1fr;}
}

        </style>
    </head>
    <body>

    <div class="ag-wrap">
        <aside class="ag-sidebar">
            <div class="ag-profile">
                <div class="ag-avatar" id="sidebarLogo" onclick="document.getElementById('logoUpload').click();" style="cursor:pointer;">
                    <?php
                    $ag_logo_id  = get_user_meta($u->ID, '_cts_agent_profile_pic', true);
                    $ag_logo_url = '';

                    if ($ag_logo_id && is_numeric($ag_logo_id)) {
                        $ag_logo_url = wp_get_attachment_image_url((int)$ag_logo_id, 'thumbnail');
                    } elseif ($ag_logo_id && filter_var($ag_logo_id, FILTER_VALIDATE_URL)) {
                        $ag_logo_url = $ag_logo_id;
                    }

                    if ($ag_logo_url):
                    ?>
                        <img src="<?php echo esc_url($ag_logo_url); ?>"
                             id="sidebarLogoImg"
                             style="width:100%;height:100%;object-fit:cover;border-radius:50%;"
                             onerror="this.style.display='none'; document.getElementById('sidebarLogoInitial').style.display='block';">
                        <span id="sidebarLogoInitial" style="display:none; font-size:28px; line-height:74px;">
                            <?php echo esc_html(strtoupper(substr($ag_company, 0, 1))); ?>
                        </span>
                    <?php else: ?>
                        <span id="sidebarLogoInitial" style="font-size:28px; line-height:74px;">
                            <?php echo esc_html(strtoupper(substr($ag_company, 0, 1))); ?>
                        </span>
                        <img src="" id="sidebarLogoImg" style="display:none; width:100%;height:100%;object-fit:cover;border-radius:50%;">
                    <?php endif; ?>
                </div>

                <div style="font-weight:600; font-size:16px; margin-bottom:5px;" id="sidebarCompanyName"><?php echo esc_html($ag_company); ?></div>
                <div style="font-size:12px; opacity:0.6; text-transform:uppercase;">Agent Portal</div>
            </div>

            <div class="ag-menu">
                <div class="ag-link active" onclick="switchTab('overview', this)">
                    <span class="dashicons dashicons-chart-area"></span> Overview
                </div>
                <div class="ag-link" onclick="switchTab('safaris', this)">
                    <span class="dashicons dashicons-palmtree"></span> Safari Packages
                </div>
                <div class="ag-link" onclick="switchTab('bookings', this)">
                    <span class="dashicons dashicons-groups"></span> My Bookings
                </div>
                <div class="ag-link" onclick="switchTab('profile', this)">
                    <span class="dashicons dashicons-admin-users"></span> My Profile
                </div>
                <a href="<?php echo esc_url(wp_logout_url(home_url('/my-dashboard/'))); ?>" class="ag-link" style="margin-top:20px; color:#ff8888;">
                    <span class="dashicons dashicons-migrate"></span> Log Out
                </a>
            </div>
        </aside>

        <main class="ag-main">

            <div id="overview" class="ag-tab active">
                <h1>Dashboard Overview</h1>
                <div class="ag-stat-grid">
                    <div class="ag-stat"><h4>Total Sales</h4><div class="val">$<?php echo number_format($total_sales, 2); ?></div></div>
                    <div class="ag-stat" style="border-top-color:#27ae60;"><h4>Commission</h4><div class="val" style="color:#27ae60;">$<?php echo number_format($commission, 2); ?></div></div>
                    <div class="ag-stat" style="border-top-color:#3498db;"><h4>Bookings</h4><div class="val"><?php echo (int)$bookings_count; ?></div></div>
                </div>
            </div>

            <div id="safaris" class="ag-tab">
                <h1 style="margin-bottom: 20px;">Available Safari Packages</h1>
                <div class="pkg-grid">
                    <?php
                    $tours = get_posts([
                        'post_type'   => 'tours',
                        'numberposts' => -1,
                        'post_status' => 'publish'
                    ]);

                    if ($tours):
                        foreach ($tours as $tour):
                            $days  = get_post_meta($tour->ID, '_tour_days', true);
                            $price = get_post_meta($tour->ID, '_base_price_adult', true);
                            $img   = get_the_post_thumbnail_url($tour->ID, 'full'); // or 'large'
                        ?>
                            <div class="pkg-card">
                                <?php if ($img): ?><img src="<?php echo esc_url($img); ?>" class="pkg-img" alt=""><?php endif; ?>
                                <div class="pkg-body">
                                    <h3 class="pkg-title"><?php echo esc_html($tour->post_title); ?></h3>
                                    <div class="pkg-meta">
                                        <span><span class="dashicons dashicons-calendar-alt" style="font-size:14px;"></span> <?php echo esc_html($days); ?> Days</span>
                                        <span class="pkg-price">Fr. $<?php echo number_format((float) $price); ?></span>
                                    </div>
                                    <button class="btn-pkg" style="background:#fff; color:#2c3e50; border:1px solid #2c3e50;"
                                            onclick="viewTourInModal(<?php echo (int)$tour->ID; ?>)">
                                        View Details
                                    </button>
                                </div>
                            </div>
                        <?php
                        endforeach;
                    else:
                        echo '<p>No safari packages found.</p>';
                    endif;
                    ?>
                </div>
            </div>

            <div id="bookings" class="ag-tab">
                <h1>My Bookings</h1>
                <div class="ag-card" style="padding: 0; overflow: hidden;">
                    <?php if (!empty($all_quotes)): ?>
                        <table class="bk-table">
                            <thead><tr><th>Ref #</th><th>Tour</th><th>Client</th><th>Date</th><th>Status</th><th>Total</th></tr></thead>
                            <tbody>
                            <?php foreach (array_reverse($all_quotes) as $q):
                                $tour_name = isset($q['tour_id']) ? get_the_title((int)$q['tour_id']) : '';
                                $statusVal = isset($q['status']) ? sanitize_key($q['status']) : 'pending';
                                $st_class  = 'st-' . $statusVal;
                                $ref       = isset($q['id']) ? sanitize_text_field($q['id']) : '';
                                ?>
                                <tr>
                                    <td>#<?php echo esc_html(substr($ref, -6)); ?></td>
                                    <td><?php echo esc_html($tour_name); ?></td>
                                    <td><?php echo esc_html($q['client_name'] ?? ''); ?></td>
                                    <td><?php echo esc_html($q['date'] ?? ''); ?></td>
                                    <td><span class="st-badge <?php echo esc_attr($st_class); ?>"><?php echo esc_html(ucfirst($statusVal)); ?></span></td>
                                    <td>$<?php echo number_format((float) ($q['total'] ?? 0), 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div style="padding: 40px; text-align: center; color: #999;">No bookings found. Request a quote to get started!</div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="profile" class="ag-tab">
                <h1>My Agency Profile</h1>

                <div class="ag-stat-grid" style="margin-bottom:30px;">
                    <div class="ag-stat">
                        <h4>Profile Completion</h4>
                        <div class="val" id="profileCompletion">0%</div>
                    </div>
                    <div class="ag-stat" style="border-top-color:#3498db;">
                        <h4>Account Status</h4>
                        <div class="val" style="color:#3498db;">
                            <?php echo $is_approved ? 'Active ✅' : 'Pending Review ⏳'; ?>
                        </div>
                    </div>
                </div>

                <div class="ag-card">
                    <h3 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">
                        <span class="dashicons dashicons-building"></span> Company Details
                    </h3>

                    <!-- Mobile Layout -->
                    <div class="mobile-profile-form" style="display:none;">
                        <div style="text-align:center; margin-bottom:25px;">
                            <div id="mobileLogoPreview" class="ag-avatar" style="cursor:pointer; margin:0 auto 15px; width:120px; height:120px;"
                                 onclick="document.getElementById('logoUpload').click();">
                                <?php
                                $mobile_logo = '';
                                if ($ag_logo_id && is_numeric($ag_logo_id)) $mobile_logo = wp_get_attachment_image_url((int)$ag_logo_id, 'thumbnail');
                                if ($mobile_logo):
                                ?>
                                    <img src="<?php echo esc_url($mobile_logo); ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" id="mobileLogoPreviewImg" alt="">
                                    <span id="mobileLogoPreviewInitial" style="display:none; font-size:40px; line-height:114px;"><?php echo esc_html(strtoupper(substr($ag_company,0,1))); ?></span>
                                <?php else: ?>
                                    <span id="mobileLogoPreviewInitial" style="font-size:40px; line-height:114px;"><?php echo esc_html(strtoupper(substr($ag_company,0,1))); ?></span>
                                    <img src="" id="mobileLogoPreviewImg" style="display:none; width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                                <?php endif; ?>
                            </div>

                            <!-- FIXED BUTTON (was broken by stray quote) -->
                            <button type="button" class="button" onclick="triggerLogoUpload();" style="width:100%; max-width:200px;">
                                <span class="dashicons dashicons-upload"></span> Upload Logo
                            </button>

                            <div id="mobileLogoMsg" style="margin-top:10px; font-size:12px; color:#666;"></div>
                        </div>
                    </div>

                    <form id="agentProfileForm" class="profile-form-container">

                        <div class="desktop-profile-form">
                            <div class="logo-column">
                                <div id="desktopLogoPreview" class="ag-avatar" style="cursor:pointer; margin:0 auto 15px;"
                                     onclick="document.getElementById('logoUpload').click();">
                                    <?php
                                    $desk_logo = '';
                                    if ($ag_logo_id && is_numeric($ag_logo_id)) $desk_logo = wp_get_attachment_image_url((int)$ag_logo_id, 'thumbnail');
                                    if ($desk_logo):
                                    ?>
                                        <img src="<?php echo esc_url($desk_logo); ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" id="desktopLogoPreviewImg" alt="">
                                        <span id="desktopLogoPreviewInitial" style="display:none; font-size:28px; line-height:74px;"><?php echo esc_html(strtoupper(substr($ag_company,0,1))); ?></span>
                                    <?php else: ?>
                                        <span id="desktopLogoPreviewInitial" style="font-size:28px; line-height:74px;"><?php echo esc_html(strtoupper(substr($ag_company,0,1))); ?></span>
                                        <img src="" id="desktopLogoPreviewImg" style="display:none; width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                                    <?php endif; ?>
                                </div>

                                <button type="button" class="button" onclick="document.getElementById('logoUpload').click();" style="width:100%;">
                                    <span class="dashicons dashicons-upload"></span> Upload Logo
                                </button>

                                <div id="desktopLogoMsg" style="margin-top:10px; font-size:12px; color:#666;"></div>
                            </div>

                            <div class="form-fields-column">

                                <div class="form-fields-grid">
                                    <div class="form-group">
                                        <label>Company Name *</label>
                                        <input type="text" name="company_name" class="form-control" value="<?php echo esc_attr($ag_company); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Contact Person</label>
                                        <input type="text" name="contact_person" class="form-control" value="<?php echo esc_attr($u->display_name); ?>">
                                    </div>

                                    <div class="form-group">
                                        <label>Business Email *</label>
                                        <input type="email" name="business_email" class="form-control" value="<?php echo esc_attr($u->user_email); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Phone Number *</label>
                                        <input type="tel" name="business_phone" class="form-control"
                                               value="<?php echo esc_attr(get_user_meta($u->ID, 'phone_number', true) ?: get_user_meta($u->ID, '_cts_business_phone', true)); ?>"
                                               required>
                                    </div>

                                    <div class="form-group full-width">
                                        <label>Address</label>
                                        <textarea name="business_address" class="form-control" rows="3"><?php echo esc_textarea(get_user_meta($u->ID, '_cts_business_address', true)); ?></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label>Website</label>
                                        <input type="url" name="website" class="form-control" value="<?php echo esc_url(get_user_meta($u->ID, '_cts_website', true)); ?>">
                                    </div>

                                    <div class="form-group">
                                        <label>License Number</label>
                                        <input type="text" name="license_number" class="form-control" value="<?php echo esc_attr(get_user_meta($u->ID, '_cts_license_number', true)); ?>">
                                    </div>
                                </div>

                                <div class="agency-bio-section">
                                    <h4>About Your Agency</h4>
                                    <textarea name="agency_bio" class="form-control" rows="4"
                                              placeholder="Tell clients about your agency, experience, specialties..."><?php echo esc_textarea(get_user_meta($u->ID, '_cts_agency_bio', true)); ?></textarea>
                                    <div class="field-description">This will appear on quotes you generate.</div>
                                </div>

                                <div class="form-actions">
                                    <div id="profileMsg"></div>
                                    <button type="submit" class="btn-pkg save-profile-btn">
                                        <span class="dashicons dashicons-saved"></span> Save Profile Changes
                                    </button>
                                </div>

                            </div>
                        </div>
                    </form>
                </div>

                <div class="ag-card">
                    <h4><span class="dashicons dashicons-info"></span> Account Information</h4>
                    <div class="account-info-grid">
                        <div class="info-item"><div class="info-label">User ID</div><div class="info-value"><?php echo (int)$u->ID; ?></div></div>
                        <div class="info-item"><div class="info-label">Member Since</div><div class="info-value"><?php echo esc_html(date('F j, Y', strtotime($u->user_registered))); ?></div></div>
                        <div class="info-item"><div class="info-label">Last Login</div><div class="info-value"><?php
                            $last_login = get_user_meta($u->ID, 'last_login', true);
                            echo $last_login ? esc_html(date('F j, Y', (int)$last_login)) : 'Just Now';
                        ?></div></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="quoteModal" class="cts-modal-overlay">
        <div class="cts-modal">
            <span class="close-modal" onclick="closeQuoteModal()">&times;</span>
            <h2 style="margin-top:0;">Request Quote</h2>
            <p style="margin-bottom:20px; color:#666;">For: <strong id="modalTourName"></strong></p>

            <form id="agentQuoteForm">
                <input type="hidden" name="tour_id" id="modalTourID">
                <input type="hidden" name="action" value="cts_agent_request_quote">
                <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('cts_agent_quote')); ?>">

                <div class="form-group">
                    <label>Client Name</label>
                    <input type="text" name="client_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Travel Date</label>
                    <input type="date" name="travel_date" class="form-control" required min="<?php echo esc_attr(date('Y-m-d')); ?>">
                </div>
                <div style="display:flex; gap:15px;">
                    <div class="form-group" style="flex:1;">
                        <label>Adults</label>
                        <input type="number" name="adults" class="form-control" value="2" min="1">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Children</label>
                        <input type="number" name="children" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Additional Notes (Optional)</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>

                <div id="quoteMsg" style="margin-bottom:10px; font-size:13px;"></div>
                <button type="submit" class="btn-pkg" style="background:#846429;">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- TOUR DETAILS MODAL (UNCHANGED LOADING METHOD) -->
    <div id="tourDetailsModal" class="cts-modal-overlay" style="z-index: 2000;">
        <div class="cts-modal" style="max-width: 800px; width: 95%; height: 85vh; padding: 0; overflow: hidden; display: flex; flex-direction: column;">
            <div style="padding: 10px 20px; background: #2c3e50; color: #fff; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin:0; color:#fff; font-size:16px;">Package Details</h3>
                <span style="cursor: pointer; font-size: 24px;" onclick="closeTourModal()">&times;</span>
            </div>

            <div id="tourModalContent" style="flex:1; overflow:hidden; position:relative;">
                <div id="tourLoading" style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center;">
                    <span class="dashicons dashicons-update" style="font-size:40px; animation:spin 1s linear infinite; color:#ccc;"></span>
                    <p style="color:#999;">Loading Package...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
    (() => {
        const $ = window.jQuery;
        const nonce = '<?php echo esc_js(wp_create_nonce("cts_agent_action")); ?>';
        const id = (i) => document.getElementById(i);
        const q = (s, r = document) => r.querySelector(s);
        const qa = (s, r = document) => [...r.querySelectorAll(s)];

        // ===== Profile completion (FIXED + TALLIES CORRECTLY)
        const completionFields = [
            {sel:'[name="company_name"]',  weight:1},
            {sel:'[name="business_email"]', weight:1},
            {sel:'[name="business_phone"]', weight:1},
            {sel:'[name="business_address"]', weight:1},
            {sel:'[name="website"]', weight:1},
            {sel:'[name="license_number"]', weight:1},
            {sel:'[name="agency_bio"]', weight:1},
            {logo:true, weight:1},
        ];

        const hasLogo = () => {
            const candidates = ['desktopLogoPreviewImg','mobileLogoPreviewImg','sidebarLogoImg'];
            for (const cid of candidates) {
                const el = id(cid);
                if (el && el.getAttribute('src') && el.getAttribute('src').trim().length > 10) return true;
            }
            return false;
        };

        const calcCompletion = () => {
            let total = 0, done = 0;
            completionFields.forEach(f => {
                total += f.weight;
                if (f.logo) {
                    if (hasLogo()) done += f.weight;
                    return;
                }
                const el = q(f.sel);
                const val = el ? (el.value || '').trim() : '';
                if (val) done += f.weight;
            });

            const pct = total ? Math.round((done / total) * 100) : 0;
            const out = id('profileCompletion');
            if (out) {
                out.textContent = pct + '%';
                out.style.color = pct < 50 ? '#e74c3c' : (pct < 80 ? '#f39c12' : '#27ae60');
            }
        };

        const showLogoMsg = (msg, type) => {
            ['mobileLogoMsg','desktopLogoMsg'].forEach(mid => {
                const el = id(mid);
                if (!el) return;
                el.innerHTML = `<span class="${type}-message">${msg}</span>`;
                if (type !== 'loading') setTimeout(() => { if (el.innerHTML.includes(msg)) el.innerHTML = ''; }, 3000);
            });
        };

        const setLogoEverywhere = (url) => {
            const targets = [
                {img:'sidebarLogoImg',   initial:'sidebarLogoInitial'},
                {img:'desktopLogoPreviewImg', initial:'desktopLogoPreviewInitial'},
                {img:'mobileLogoPreviewImg',  initial:'mobileLogoPreviewInitial'},
            ];
            const bust = url + '?t=' + Date.now();

            targets.forEach(t => {
                const img = id(t.img);
                const init = id(t.initial);
                if (img) {
                    img.src = bust;
                    img.style.display = 'block';
                }
                if (init) init.style.display = 'none';
            });

            calcCompletion();
        };

        window.uploadLogo = (input) => {
            const file = input?.files?.[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                showLogoMsg('File too large (max 2MB)', 'error');
                input.value = '';
                return;
            }
            if (!/^image\//.test(file.type)) {
                showLogoMsg('Please select an image file', 'error');
                input.value = '';
                return;
            }

            const fd = new FormData();
            fd.append('action', 'cts_upload_agent_logo');
            fd.append('nonce', nonce);
            fd.append('logo', file);

            showLogoMsg('Uploading...', 'loading');
            input.disabled = true;

            fetch(ctsAjaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        showLogoMsg('✓ Logo uploaded successfully', 'success');
                        setLogoEverywhere(d.data.url);
                    } else {
                        showLogoMsg('✗ ' + (d.data?.message || 'Upload failed'), 'error');
                    }
                })
                .catch(() => showLogoMsg('✗ Upload failed. Please try again.', 'error'))
                .finally(() => { input.disabled = false; input.value = ''; });
        };

        window.triggerLogoUpload = () => id('logoUpload')?.click();

        // ===== Tabs + Quote modal
        window.switchTab = (tab, el) => {
            $('.ag-tab').removeClass('active');
            $('#' + tab).addClass('active');
            $('.ag-link').removeClass('active');
            $(el).addClass('active');
        };

        window.openQuoteModal = (idv, title) => {
            $('#modalTourID').val(idv);
            $('#modalTourName').text(title);
            $('#quoteModal').css('display','flex');
        };

        window.closeQuoteModal = () => $('#quoteModal').hide();

        // ===== Tour details modal (UNCHANGED loading approach)
        window.viewTourInModal = (tourId) => {
            const modal = id('tourDetailsModal');
            const content = id('tourModalContent');
            const loader = id('tourLoading');

            if (modal) modal.style.display = 'flex';
            if (loader) loader.style.display = 'block';

            if (content) {
                content.innerHTML = '';
                if (loader) content.appendChild(loader);
            }

            $.post(ctsAjaxUrl, {
                action: 'cts_agent_get_tour_details',
                tour_id: tourId,
                nonce: '<?php echo esc_js(wp_create_nonce('cts_agent_action')); ?>'
            }, (res) => {
                if (res && res.success) content.innerHTML = res.data.html;
                else content.innerHTML = '<div style="padding:40px;text-align:center;color:red;">Error loading package.</div>';
            });
        };

        window.closeTourModal = () => {
            const m = id('tourDetailsModal');
            if (m) m.style.display = 'none';
        };

        // ===== FIX: make sure preview tab function exists globally (inline onclick needs it)
        window.switchPreviewTab = (pane, btn) => {
            $('.p-pane').removeClass('active');
            $('#' + pane).addClass('active');
            $('.p-tab').removeClass('active');
            $(btn).addClass('active');
        };

        document.addEventListener('DOMContentLoaded', () => {

            // Ensure logo input exists
            if (!id('logoUpload')) {
                const fi = document.createElement('input');
                fi.type = 'file';
                fi.id = 'logoUpload';
                fi.accept = 'image/*';
                fi.style.display = 'none';
                fi.onchange = () => fi.files?.[0] && window.uploadLogo(fi);
                document.body.appendChild(fi);
            }

            // Live update profile completion when typing
            const form = id('agentProfileForm');
            if (form) {
                form.addEventListener('input', () => calcCompletion());
                form.addEventListener('change', () => calcCompletion());
            }

            // Profile submit
            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();

                    const fd = new FormData(form);
                    fd.append('action', 'cts_update_agent_profile');
                    fd.append('nonce', nonce);

                    const btn = form.querySelector('.save-profile-btn');
                    if (!btn) return;

                    const old = btn.innerHTML;
                    btn.innerHTML = '<span class="dashicons dashicons-update" style="animation:spin 1s linear infinite;"></span> Saving...';
                    btn.disabled = true;

                    fetch(ctsAjaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                        .then(r => r.json())
                        .then(d => {
                            const msg = id('profileMsg');
                            if (!msg) return;

                            msg.innerHTML = d.success
                                ? `<div class="success-message">✓ ${(d.data?.message || 'Profile updated successfully')}</div>`
                                : `<div class="error-message">✗ ${(d.data?.message || 'Update failed')}</div>`;

                            if (d.success) {
                                const name = fd.get('company_name');
                                if (name && id('sidebarCompanyName')) id('sidebarCompanyName').textContent = name;
                                calcCompletion();
                            }

                            setTimeout(() => { msg.innerHTML = ''; }, 3000);
                        })
                        .catch(() => {
                            const msg = id('profileMsg');
                            if (msg) msg.innerHTML = '<div class="error-message">✗ Network error. Please try again.</div>';
                        })
                        .finally(() => {
                            btn.innerHTML = old;
                            btn.disabled = false;
                        });
                });
            }

            // Screen size swap (desktop/mobile profile form)
            const check = () => {
                const mob = q('.mobile-profile-form');
                const desk = q('.desktop-profile-form');
                if (!mob || !desk) return;

                if (window.innerWidth <= 768) {
                    mob.style.display = 'block';
                    desk.style.display = 'none';
                } else {
                    mob.style.display = 'none';
                    desk.style.display = 'grid';
                }
            };
            check();
            window.addEventListener('resize', check);

            // Quote form
            $('#agentQuoteForm').on('submit', function(e){
                e.preventDefault();
                const $f = $(this), $btn = $f.find('button'), $msg = $('#quoteMsg');
                $btn.text('Submitting...').css('opacity', .7); $msg.html('');
                $.post(ctsAjaxUrl, $f.serialize(), (res) => {
                    if (res && res.success) {
                        $msg.html('<span style="color:green;">' + res.data.message + '</span>');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        $msg.html('<span style="color:red;">Error: ' + (res?.data?.message || 'Failed') + '</span>');
                        $btn.text('Submit Request').css('opacity', 1);
                    }
                });
            });

            // Initial calc
            calcCompletion();
        });

    })();
    </script>

    <input type="file" id="logoUpload" accept="image/*" style="display:none;" onchange="uploadLogo(this)">

    </body>
    </html>
    <?php
    exit;
}

/* =========================================================
   CTS: Agent Logo Upload + Profile Update + Quote Request
   ========================================================= */

/* ---------- LOGO UPLOAD ---------- */
add_action('wp_ajax_cts_upload_agent_logo','cts_upload_agent_logo_handler');
function cts_upload_agent_logo_handler(){
    if (empty($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_agent_action')) {
        wp_send_json_error(['message'=>'Security check failed.']);
    }
    if (!is_user_logged_in() || !current_user_can('upload_files')) {
        wp_send_json_error(['message'=>'Not authorized.']);
    }
    if (empty($_FILES['logo']) || !empty($_FILES['logo']['error'])) {
        wp_send_json_error(['message'=>'No file uploaded or upload error']);
    }

    $f = $_FILES['logo'];
    if ((int)$f['size'] > 2*1024*1024) wp_send_json_error(['message'=>'File too large (max 2MB)']);

    $check = wp_check_filetype_and_ext($f['tmp_name'], $f['name']);
    $ok_ext  = ['jpg','jpeg','png','gif','webp'];
    $ok_mime = ['image/jpeg','image/png','image/gif','image/webp'];

    if (empty($check['ext']) || empty($check['type'])
        || !in_array(strtolower($check['ext']), $ok_ext, true)
        || !in_array(strtolower($check['type']), $ok_mime, true)) {
        wp_send_json_error(['message'=>'Please select an image file (JPG, PNG, GIF, WEBP)']);
    }

    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/image.php';

    $uid = get_current_user_id();

    $up = wp_handle_upload($f, ['test_form'=>false]);
    if (!empty($up['error'])) wp_send_json_error(['message'=>$up['error']]);

    $file_path = $up['file'];
    $file_url  = $up['url'];
    $mime      = wp_check_filetype(basename($file_path), null);

    $attach_id = wp_insert_attachment([
        'post_mime_type' => $mime['type'],
        'post_title'     => sanitize_file_name(basename($file_path)),
        'post_content'   => '',
        'post_status'    => 'inherit',
        'post_author'    => $uid,
    ], $file_path);

    if (is_wp_error($attach_id) || !$attach_id) wp_send_json_error(['message'=>'Failed to create attachment']);

    $meta = wp_generate_attachment_metadata($attach_id, $file_path);
    if ($meta) wp_update_attachment_metadata($attach_id, $meta);

    $old = (int) get_user_meta($uid, '_cts_agent_profile_pic', true);
    if ($old) wp_delete_attachment($old, true);

    update_user_meta($uid, '_cts_agent_profile_pic', $attach_id);

    $thumb = wp_get_attachment_image_url($attach_id, 'thumbnail') ?: $file_url;
    $full  = wp_get_attachment_image_url($attach_id, 'full') ?: $file_url;

    wp_send_json_success([
        'message'       => 'Logo uploaded successfully',
        'url'           => $thumb,
        'full_url'      => $full,
        'attachment_id' => $attach_id
    ]);
}

/* ---------- PROFILE UPDATE ---------- */
add_action('wp_ajax_cts_update_agent_profile','cts_update_agent_profile_handler');
function cts_update_agent_profile_handler(){
    check_ajax_referer('cts_agent_action', 'nonce');
    if (!is_user_logged_in() || !current_user_can('read')) wp_send_json_error(['message'=>'Not authorized']);

    $uid  = get_current_user_id();
    $user = get_userdata($uid);
    $userdata = ['ID' => $uid];

    if (isset($_POST['company_name'])) {
        $company = sanitize_text_field(wp_unslash($_POST['company_name']));
        if ($company !== '') {
            $userdata['display_name'] = $company;
            update_user_meta($uid, '_cts_agent_company_name', $company);
        }
    }

    if (isset($_POST['contact_person'])) {
        $cp = trim(sanitize_text_field(wp_unslash($_POST['contact_person'])));
        if ($cp !== '') {
            $parts = preg_split('/\s+/', $cp, 2);
            $userdata['first_name'] = $parts[0] ?? '';
            $userdata['last_name']  = $parts[1] ?? '';
        }
    }

    if (!empty($_POST['business_email'])) {
        $new = sanitize_email(wp_unslash($_POST['business_email']));
        if ($new && (!email_exists($new) || (int)email_exists($new) === $uid) && $user && $new !== $user->user_email) {
            $userdata['user_email'] = $new;
        }
    }

    $r = wp_update_user($userdata);
    if (is_wp_error($r)) wp_send_json_error(['message'=>$r->get_error_message()]);

    if (isset($_POST['business_phone'])) {
        $phone = sanitize_text_field(wp_unslash($_POST['business_phone']));
        update_user_meta($uid, 'phone_number', $phone);
        update_user_meta($uid, '_cts_business_phone', $phone);
    }

    $map = [
        'business_address' => '_cts_business_address',
        'website'          => '_cts_website',
        'license_number'   => '_cts_license_number',
        'agency_bio'       => '_cts_agency_bio'
    ];

    foreach ($map as $post_key => $meta_key) {
        if (isset($_POST[$post_key])) {
            $raw = wp_unslash($_POST[$post_key]);
            $val = ($post_key === 'website') ? esc_url_raw($raw) : sanitize_textarea_field($raw);
            update_user_meta($uid, $meta_key, $val);
        }
    }

    wp_send_json_success(['message'=>'Profile updated successfully']);
}

/* ---------- AGENT QUOTE REQUEST ---------- */
add_action('wp_ajax_cts_agent_request_quote','cts_agent_request_quote_handler');
function cts_agent_request_quote_handler(){
    check_ajax_referer('cts_agent_quote', 'nonce');

    $uid = get_current_user_id();
    if (!$uid) wp_send_json_error(['message'=>'Not logged in']);

    $tour_id = isset($_POST['tour_id']) ? absint($_POST['tour_id']) : 0;
    if (!$tour_id || get_post_status($tour_id) !== 'publish') wp_send_json_error(['message'=>'Invalid tour']);

    $client = sanitize_text_field(wp_unslash($_POST['client_name'] ?? ''));
    $date   = sanitize_text_field(wp_unslash($_POST['travel_date'] ?? ''));
    $adults = max(0, (int) ($_POST['adults'] ?? 0));
    $kids   = max(0, (int) ($_POST['children'] ?? 0));

    if ($client === '' || $date === '' || $adults < 1) wp_send_json_error(['message'=>'Please fill required fields']);

    $base  = (float) get_post_meta($tour_id, '_base_price_adult', true);
    $total = ($base * $adults) + ($base * 0.5 * $kids);

    $quote = [
        'id'          => 'qt_' . wp_generate_uuid4(),
        'tour_id'     => $tour_id,
        'client_name' => $client,
        'date'        => $date,
        'adults'      => $adults,
        'children'    => $kids,
        'total'       => round($total, 2),
        'status'      => 'pending',
        'created_at'  => time(),
    ];

    $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    if (!is_array($quotes)) $quotes = [];
    $quotes[] = $quote;

    update_user_meta($uid, '_cts_saved_quotes', $quotes);

    $count = (int) get_user_meta($uid, '_cts_total_bookings', true);
    update_user_meta($uid, '_cts_total_bookings', $count + 1);

    wp_send_json_success(['message'=>'Quote requested successfully! Check "My Bookings".']);
}

/* ==========================================================================
   34. ADVANCED AGENT & USER MANAGEMENT (Approvals Included)
   ========================================================================== */

// 1. REGISTER ADMIN MENU
add_action('admin_menu', function() {
    add_submenu_page('cts-settings', 'Agent Management', '👤 User Approvals', 'manage_options', 'cts-agent-admin', 'cts_render_agent_admin_panel');
});

// 2. RENDER PANEL
function cts_render_agent_admin_panel() {
    // 1. Handle Approval Action
    if (isset($_GET['approve_user']) && check_admin_referer('cts_approve_nonce')) {
        $uid = intval($_GET['approve_user']);
        update_user_meta($uid, '_cts_account_status', 'approved');
        
        // Optional: Email the agent
        $u = get_userdata($uid);
        $subject = 'Account Approved';
        $message = "Hello " . $u->display_name . ",\n\nYour Travel Agent account has been approved! You can now login to the portal.\n\nLogin here: " . home_url('/agent-portal/');
        wp_mail($u->user_email, $subject, $message);
        
        echo '<div class="notice notice-success is-dismissible"><p>User approved successfully.</p></div>';
    }

    // 2. FAIL-SAFE DATA FETCHING
    // Get ALL agents first
    $all_agents = get_users(['role' => 'travel_agent', 'orderby' => 'registered', 'order' => 'DESC']);
    
    // Manually filter them to ensure accuracy
    $pending_users = [];
    foreach($all_agents as $agent) {
        $status = get_user_meta($agent->ID, '_cts_account_status', true);
        // If status is NOT 'approved', we treat it as pending
        if($status !== 'approved') {
            $pending_users[] = $agent;
        }
    }
    ?>
    <div class="wrap">
        <h1>Agent Management</h1>
        
        <div class="card" style="margin-top:20px; padding:0; max-width: 100%;">
            <h2 style="padding:15px; margin:0; background:#fff3cd; border-bottom:1px solid #f0c36d; color:#856404;">
                ⚠️ Pending Approvals (<?php echo count($pending_users); ?>)
            </h2>
            
            <?php if(empty($pending_users)): ?>
                <div style="padding:20px; color:#46b450; font-weight:bold;">
                    ✓ All caught up! No pending agent applications.
                </div>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped" style="border:none;">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Company</th>
                            <th>Date Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pending_users as $u): 
                            $company = get_user_meta($u->ID, '_cts_agent_company_name', true) ?: '-';
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($u->display_name); ?></strong>
                                <br><small>ID: <?php echo $u->ID; ?></small>
                            </td>
                            <td><a href="mailto:<?php echo esc_attr($u->user_email); ?>"><?php echo esc_html($u->user_email); ?></a></td>
                            <td><?php echo esc_html($company); ?></td>
                            <td><?php echo date('M j, Y', strtotime($u->user_registered)); ?></td>
                            <td>
                                <a href="<?php echo wp_nonce_url('admin.php?page=cts-agent-admin&approve_user='.$u->ID, 'cts_approve_nonce'); ?>" class="button button-primary">Approve Agent</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <br><hr><br>

        <h3>All Registered Agents</h3>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Company</th>
                    <th>Status</th>
                    <th>Sales</th>
                    <th>Action</th> </tr>
            </thead>
            <tbody>
                <?php foreach($all_agents as $ag): 
                    $st = get_user_meta($ag->ID, '_cts_account_status', true);
                    $co = get_user_meta($ag->ID, '_cts_agent_company_name', true) ?: '-';
                    $sales = get_user_meta($ag->ID, '_cts_total_sales', true) ?: 0;
                    $is_pending = ($st !== 'approved');
                ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php echo get_avatar($ag->ID, 32); ?>
                            <strong><?php echo esc_html($ag->display_name); ?></strong>
                        </div>
                    </td>
                    <td><?php echo esc_html($ag->user_email); ?></td>
                    <td><?php echo esc_html($co); ?></td>
                    <td>
                        <?php if(!$is_pending): ?>
                            <span style="background:#d4edda; color:#155724; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:bold;">Active</span>
                        <?php else: ?>
                            <span style="background:#fff3cd; color:#856404; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:bold;">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>$<?php echo number_format((float)$sales, 2); ?></td>
                    <td>
                        <?php if($is_pending): ?>
                            <a href="<?php echo wp_nonce_url('admin.php?page=cts-agent-admin&approve_user='.$ag->ID, 'cts_approve_nonce'); ?>" class="button button-small">Approve</a>
                        <?php else: ?>
                            <a href="<?php echo get_edit_user_link($ag->ID); ?>" class="button button-small">Edit</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
// 1. Add "Agent Status" Column to Users Table
add_filter('manage_users_columns', function($columns) {
    $columns['agent_status'] = 'Agent Status';
    return $columns;
});

// 2. Populate the Column
add_action('manage_users_custom_column', function($value, $column_name, $user_id) {
    if ('agent_status' === $column_name) {
        // Only relevant for agents
        $user = get_userdata($user_id);
        if (in_array('travel_agent', (array)$user->roles)) {
            $status = get_user_meta($user_id, '_cts_account_status', true);
            if ($status === 'approved') {
                return '<span style="color:green; font-weight:bold;">Active</span>';
            } else {
                // Create a nonce-protected approval link
                $approve_url = wp_nonce_url(
                    add_query_arg(['action' => 'cts_quick_approve', 'user_id' => $user_id], admin_url('users.php')),
                    'cts_quick_approve_nonce'
                );
                return '<a href="' . esc_url($approve_url) . '" class="button button-small button-primary">Approve Now</a>';
            }
        }
        return '-';
    }
    return $value;
}, 10, 3);

// 3. Handle the Approval Action
add_action('admin_init', function() {
    if (isset($_GET['action']) && $_GET['action'] === 'cts_quick_approve' && isset($_GET['user_id'])) {
        
        check_admin_referer('cts_quick_approve_nonce');
        
        if (!current_user_can('edit_users')) {
            wp_die('Unauthorized');
        }

        $uid = intval($_GET['user_id']);
        update_user_meta($uid, '_cts_account_status', 'approved');
        
        // Redirect back to users page with success message
        wp_redirect(add_query_arg('message', 'agent_approved', admin_url('users.php')));
        exit;
    }
});

// 4. Show Admin Notice
add_action('admin_notices', function() {
    if (isset($_GET['message']) && $_GET['message'] === 'agent_approved') {
        echo '<div class="notice notice-success is-dismissible"><p>Agent approved successfully!</p></div>';
    }
});
/* ==========================================================================
   35. AUTHENTICATION HANDLERS (Fixes for Login & Registration)
   ========================================================================== */

// 1. UNIFIED LOGIN HANDLER
if (!function_exists('cts_custom_login_handler')) {
    function cts_custom_login_handler() {
        // Verify Nonce
        check_ajax_referer('cts_dashboard_nonce', 'security');

        $creds = array(
            'user_login'    => sanitize_text_field($_POST['log']),
            'user_password' => $_POST['pwd'],
            'remember'      => true
        );

        $user = wp_signon($creds, is_ssl());

        if (is_wp_error($user)) {
            wp_send_json_error(array('message' => 'Invalid email or password.'));
        }

        // --- INTELLIGENT REDIRECT LOGIC ---
        // Default to the unified dashboard page
        $redirect_url = home_url('/my-dashboard/'); 

        // If it's an Agent or Admin, send them to the Agent Portal
        if (in_array('travel_agent', (array)$user->roles) || in_array('administrator', (array)$user->roles)) {
            $redirect_url = home_url('/agent-portal/');
        }

        wp_send_json_success(array('redirect' => $redirect_url));
    }
}
add_action('wp_ajax_cts_custom_login', 'cts_custom_login_handler');
add_action('wp_ajax_nopriv_cts_custom_login', 'cts_custom_login_handler');

// 2. UNIFIED REGISTRATION HANDLER
if (!function_exists('cts_register_user_handler')) {
    function cts_register_user_handler() {
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cts_dashboard_nonce')) wp_send_json_error(['message'=>'Security fail']);

        $email = sanitize_email($_POST['email']);
        $password = $_POST['password'];
        $name = sanitize_text_field($_POST['name']);
        $phone = sanitize_text_field($_POST['phone']);
        $type = sanitize_text_field($_POST['user_type']); // 'traveler' or 'agent'
        $company = isset($_POST['company_name']) ? sanitize_text_field($_POST['company_name']) : '';

        if(email_exists($email)) wp_send_json_error(['message'=>'Email exists. Login instead.']);

        $user_id = wp_create_user($email, $password, $email);
        if (is_wp_error($user_id)) wp_send_json_error(['message'=>$user_id->get_error_message()]);

        // Meta Data
        $user_data = ['ID' => $user_id, 'display_name' => $name, 'first_name' => $name];
        update_user_meta($user_id, 'phone_number', $phone);

        // --- ROLE LOGIC ---
        if ($type === 'agent') {
            $user_data['role'] = 'travel_agent';
            update_user_meta($user_id, '_cts_account_status', 'pending'); // AGENTS ARE PENDING
            update_user_meta($user_id, '_cts_agent_company_name', $company);
            
            $redirect = home_url('/agent-portal/');
            $msg = 'Agent account created! Redirecting to Portal...';
        } else {
            $user_data['role'] = 'traveler';
            update_user_meta($user_id, '_cts_account_status', 'approved'); // TRAVELERS AUTO-APPROVED
            
            $redirect = home_url('/my-dashboard/');
            $msg = 'Account created! Redirecting...';
        }

        wp_update_user($user_data);
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        wp_send_json_success(['message' => $msg, 'redirect' => $redirect]);
    }
}
add_action('wp_ajax_cts_register_user', 'cts_register_user_handler');
add_action('wp_ajax_nopriv_cts_register_user', 'cts_register_user_handler');

// 3. PROFILE UPDATE HANDLER
if (!function_exists('cts_update_profile_handler')) {
    function cts_update_profile_handler() {
        check_ajax_referer('cts_dashboard_nonce', 'security');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }
        
        $user_id = get_current_user_id();
        
        if(isset($_POST['display_name'])) {
            wp_update_user(['ID' => $user_id, 'display_name' => sanitize_text_field($_POST['display_name'])]);
        }
        
        if(isset($_POST['phone'])) {
            update_user_meta($user_id, 'phone_number', sanitize_text_field($_POST['phone']));
        }
        
        wp_send_json_success();
    }
}
add_action('wp_ajax_cts_update_profile', 'cts_update_profile_handler');
/* ==========================================================================
   36. ADVANCED QUOTE GENERATOR ENGINE (ERP MODULE) - FINAL
   ========================================================================== */

// 1. ADD MENU ITEM
add_action('admin_menu', 'cts_register_quote_builder_menu');
function cts_register_quote_builder_menu() {
    add_submenu_page('cts-bookings', 'Quote Builder', '⚡ Quote Builder', 'manage_options', 'cts-quote-builder', 'cts_render_quote_builder_page');
}

// 2. RENDER THE BUILDER INTERFACE
function cts_render_quote_builder_page() {
    
    // --- LOAD SAVED DATA (Edit Mode) ---
    $edit_mode = false; $q_meta = []; $saved_rows_json = '[]'; $qid = 0;
    if (isset($_GET['quote_id'])) {
        $qid = intval($_GET['quote_id']);
        $q_meta = get_post_meta($qid, '_cts_quote_data', true);
        if ($q_meta) {
            $edit_mode = true;
            $saved_rows_json = json_encode($q_meta['itinerary']);
        }
    }

    // --- PREPARE DATA ---
    $vehicles_raw = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1]);
    $vehicles_data = [];
    foreach($vehicles_raw as $v) {
        $meta = get_post_meta($v->ID, '_vehicle_season_data', true);
        $capacity = get_post_meta($v->ID, '_capacity', true) ?: 7;
        $vehicles_data[] = ['id' => $v->ID, 'name' => $v->post_title, 'rates' => $meta, 'cap' => $capacity];
    }
    $dests_raw = get_terms(['taxonomy'=>'destination', 'hide_empty'=>false]);
    $dests_data = [];
    foreach($dests_raw as $d) {
        $adult_fee = get_term_meta($d->term_id, 'pf_high_adult', true) ?: 0;
        $child_fee = get_term_meta($d->term_id, 'pf_high_child', true) ?: 0;
        $desc_arr = get_term_meta($d->term_id, '_cts_desc_arrival', true) ?: '';
        $desc_full = get_term_meta($d->term_id, '_cts_desc_full', true) ?: '';
        $dests_data[] = ['id' => $d->term_id, 'name' => $d->name, 'fees' => ['adult' => $adult_fee, 'child' => $child_fee], 'templates' => ['arr' => $desc_arr, 'full' => $desc_full]];
    }
    $airports_raw = get_posts(['post_type'=>'airport', 'numberposts'=>-1]);
    $airports_data = [];
    foreach($airports_raw as $a) { $airports_data[] = ['id' => 'air_' . $a->ID, 'name' => '✈️ ' . $a->post_title, 'fees' => ['adult' => 0, 'child' => 0]]; }
    $hotels_raw = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1]);
    $hotels_data = [];
    foreach($hotels_raw as $h) {
        $rates = get_post_meta($h->ID, '_season_data', true);
        $locs = wp_get_post_terms($h->ID, 'destination', ['fields'=>'ids']);
        $hotels_data[$h->ID] = ['name' => $h->post_title, 'destinations' => $locs, 'rates' => $rates];
    }

    // --- SAVE LOGIC (WITH BOOKING SYNC) ---
    $saved_id = 0;
    if (isset($_POST['cts_save_quote']) && check_admin_referer('cts_quote_nonce')) {
        $client_name = sanitize_text_field($_POST['client_name']);
        $client_email = sanitize_email($_POST['client_email']);
        $client_phone = sanitize_text_field($_POST['client_phone']);
        // Use current_time for correct timezone date
        $title = $client_name . ' - ' . current_time('d M Y');
        
        $quote_data = [
            'client' => [
                'name' => $client_name,
                'email' => $client_email,
                'phone' => $client_phone,
                'country' => sanitize_text_field($_POST['client_country']),
                'adults' => intval($_POST['pax_adults']),
                'children' => intval($_POST['pax_children']),
                'child_ages' => sanitize_text_field($_POST['q_child_ages_str']),
            ],
            'trip' => [
                'start' => sanitize_text_field($_POST['trip_start']),
                'days' => intval($_POST['trip_days']),
                'vehicle' => intval($_POST['vehicle_id']),
            ],
            'itinerary' => [],
            'pricing' => [
                'currency' => sanitize_text_field($_POST['currency']),
                'net_cost' => floatval($_POST['net_cost_hidden']),
                'markup' => floatval($_POST['markup_percent']),
                'final_total' => floatval($_POST['final_total_hidden']),
                'price_pp_adult' => floatval($_POST['price_pp_adult_hidden']),
                'price_pp_child' => floatval($_POST['price_pp_child_hidden']),
                'rooming_summary' => sanitize_text_field($_POST['rooming_summary_hidden']),
                'vehicles_used' => intval($_POST['vehicles_used_hidden'])
            ]
        ];

        // Sanitize Itinerary Array
        if(isset($_POST['itinerary']) && is_array($_POST['itinerary'])) {
            foreach($_POST['itinerary'] as $day_k => $day_v) {
                $quote_data['itinerary'][$day_k] = [
                    'dest' => sanitize_text_field($day_v['dest']),
                    'hotel' => sanitize_text_field($day_v['hotel']),
                    'meal' => sanitize_text_field($day_v['meal']),
                    'extra' => floatval($day_v['extra']),
                    'desc' => wp_kses_post($day_v['desc'])
                ];
            }
        }

        // 1. Create/Update Quote Post
        if (isset($_POST['editing_quote_id']) && $_POST['editing_quote_id']) {
            $pid = intval($_POST['editing_quote_id']);
            wp_update_post(['ID' => $pid, 'post_title' => $title]);
        } else {
            $pid = wp_insert_post(['post_type' => 'safari_quote', 'post_title' => $title, 'post_status' => 'draft']);
        }

        if($pid) {
            update_post_meta($pid, '_cts_quote_data', $quote_data);
            update_post_meta($pid, '_cts_quote_status', 'draft');
            $saved_id = $pid;

            // 2. AUTO-SYNC TO SAFARI BOOKINGS (Admin Booking Manager)
            // Find or create user to attach booking to
            $user = get_user_by('email', $client_email);
            if (!$user) {
                $password = wp_generate_password(12, false);
                $user_id = wp_create_user($client_email, $password, $client_email);
                if (!is_wp_error($user_id)) {
                    wp_update_user(['ID' => $user_id, 'display_name' => $client_name, 'role' => 'traveler']);
                    update_user_meta($user_id, 'phone_number', $client_phone);
                }
            } else {
                $user_id = $user->ID;
            }

            if ($user_id && !is_wp_error($user_id)) {
                $existing_quotes = get_user_meta($user_id, '_cts_saved_quotes', true) ?: [];
                $unique_ref = 'QB-' . $pid;
                
                // Remove existing if updating
                foreach($existing_quotes as $k => $q) {
                    if(isset($q['id']) && $q['id'] == $unique_ref) unset($existing_quotes[$k]);
                }

                // Add to booking list
                $booking_entry = [
                    'id' => $unique_ref,
                    'tour_id' => $pid, 
                    'tour_title' => $title,
                    'client_name' => $client_name,
                    'client_email' => $client_email,
                    'date' => $quote_data['trip']['start'],
                    'total' => $quote_data['pricing']['final_total'],
                    'status' => 'pending', 
                    'paid_amount' => 0,
                    'pdf_link' => admin_url('admin-post.php?action=cts_admin_print_quote&uid='.$user_id.'&qid='.$unique_ref),
                    'created_at' => current_time('timestamp')
                ];
                
                $existing_quotes[] = $booking_entry;
                update_user_meta($user_id, '_cts_saved_quotes', array_values($existing_quotes));
            }

            echo '<div class="notice notice-success is-dismissible"><p>Quote Saved & Added to Safari Bookings! ID: #'.$pid.'</p></div>';
            $q_meta = $quote_data;
            $edit_mode = true;
            $saved_rows_json = json_encode($quote_data['itinerary']);
            $qid = $pid;
        }
    }
    ?>

    <div class="wrap">
        <h1 class="wp-heading-inline"><span class="dashicons dashicons-calculator"></span> <?php echo $edit_mode ? 'Edit Quote #'.$qid : 'Smart Quote Builder'; ?></h1>
        <?php if($saved_id || $edit_mode): ?>
            <a href="<?php echo admin_url('admin-post.php?action=cts_print_quote_pdf&qid='.($saved_id ?: $qid)); ?>" target="_blank" class="page-title-action" style="background:#27ae60; color:#fff;">Download PDF</a>
        <?php endif; ?>
        <hr class="wp-header-end">
        
        <form method="post" id="cts-quote-engine-form">
            <?php wp_nonce_field('cts_quote_nonce'); ?>
            <?php if($edit_mode): ?><input type="hidden" name="editing_quote_id" value="<?php echo $qid; ?>"><?php endif; ?>
            
            <div class="cts-app-layout">
                <div class="cts-app-sidebar">
                    <div class="cts-box">
                        <div class="cts-box-header">1. Client & Dates</div>
                        <div class="cts-box-body">
                            <div class="form-row"><label>Client Name</label><input type="text" name="client_name" required value="<?php echo esc_attr($q_meta['client']['name'] ?? ''); ?>"></div>
                            <div class="form-grid-2">
                                <div><label>Email</label><input type="email" name="client_email" value="<?php echo esc_attr($q_meta['client']['email'] ?? ''); ?>"></div>
                                <div><label>Phone</label><input type="text" name="client_phone" value="<?php echo esc_attr($q_meta['client']['phone'] ?? ''); ?>"></div>
                            </div>
                            <div class="form-row"><label>Client Country</label><input type="text" name="client_country" value="<?php echo esc_attr($q_meta['client']['country'] ?? ''); ?>"></div>
                            <div class="form-row"><label>Start Date</label><input type="date" id="trip_start" name="trip_start" required value="<?php echo esc_attr($q_meta['trip']['start'] ?? current_time('Y-m-d')); ?>"></div>
                            <div class="form-row"><label>Nights</label><input type="number" id="trip_days" name="trip_days" value="<?php echo esc_attr($q_meta['trip']['days'] ?? 3); ?>" min="1"></div>
                        </div>
                    </div>

                    <div class="cts-box">
                        <div class="cts-box-header">2. Pax & Transport</div>
                        <div class="cts-box-body">
                            <div class="form-grid-2">
                                <div><label>Adults</label><input type="number" id="pax_adults" name="pax_adults" value="<?php echo esc_attr($q_meta['client']['adults'] ?? 2); ?>" min="1"></div>
                                <div><label>Children</label><input type="number" id="pax_children" name="pax_children" value="<?php echo esc_attr($q_meta['client']['children'] ?? 0); ?>" min="0"></div>
                            </div>
                            <div class="form-row" id="child_ages_wrapper" style="display:<?php echo ($q_meta['client']['children']??0) > 0 ? 'block' : 'none'; ?>; background:#fff3e0; padding:10px; border-radius:4px;">
                                <label style="color:#e65100;">Child Ages (Comma sep):</label>
                                <input type="text" id="q_child_ages_str" name="q_child_ages_str" placeholder="e.g. 5, 13" value="<?php echo esc_attr($q_meta['client']['child_ages'] ?? ''); ?>">
                            </div>
                            <div class="form-row" style="background:#e3f2fd; padding:10px; border-radius:4px; margin-bottom:10px;">
                                <label style="color:#1976d2;">Room Configuration:</label>
                                <div id="room_config_display" style="font-weight:bold; font-size:12px; color:#333;">Calc...</div>
                            </div>
                            <div class="form-row">
                                <label>Vehicle</label>
                                <select name="vehicle_id" id="vehicle_select"><option value="">-- No Vehicle --</option></select>
                                <div id="vehicle_logic_display" style="font-size:11px; color:#2c3e50; background:#f1f1f1; padding:5px; margin-top:5px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cts-app-main">
                    <div class="cts-box">
                        <div class="cts-box-header">3. Itinerary Builder</div>
                        <div class="cts-box-body" style="padding:0;">
                            <table class="cts-wiz-table">
                                <thead><tr><th width="40">Day</th><th width="150">Dest</th><th width="150">Accom</th><th width="100">Meal</th><th width="60">Extra($)</th></tr></thead>
                                <tbody id="itinerary_rows"></tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="cts-box">
                        <div class="cts-box-header">4. Margins & Totals</div>
                        <div class="cts-box-body">
                             <div class="cts-totals-bar">
                                <div class="total-item"><small>Accom</small><div id="disp_accom">0</div></div>
                                <div class="total-item"><small>Trans</small><div id="disp_trans">0</div></div>
                                <div class="total-item"><small>Park</small><div id="disp_park">0</div></div>
                                <div class="total-item highlight"><small>Net</small><div id="disp_net">0</div></div>
                                <div class="total-item" style="flex:2; display:flex; align-items:center; gap:5px; padding:5px;">
                                    <label style="margin:0;">Margin %</label>
                                    <input type="number" id="markup_percent" name="markup_percent" value="<?php echo esc_attr($q_meta['pricing']['markup'] ?? 16); ?>" step="0.5" style="width:60px;">
                                    <label style="margin:0;">Comm $</label>
                                    <input type="number" id="agent_commission" name="agent_commission" value="0" style="width:60px;">
                                </div>
                                <div class="total-item grand"><small>TOTAL</small><div id="disp_grand">0</div></div>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-top:10px; background:#f9f9f9; padding:10px;">
                                <div><strong>Adult PP:</strong> $<span id="disp_pp_adult">0.00</span></div>
                                <div><strong>Child PP:</strong> $<span id="disp_pp_child">0.00</span></div>
                            </div>
                            <button type="submit" name="cts_save_quote" class="button button-primary button-hero" style="width:100%; margin-top:10px;">Save Quote & Add to Bookings</button>
                        </div>
                    </div>

                    <input type="hidden" name="net_cost_hidden" id="val_net">
                    <input type="hidden" name="final_total_hidden" id="val_grand">
                    <input type="hidden" name="price_pp_adult_hidden" id="val_pp_adult">
                    <input type="hidden" name="price_pp_child_hidden" id="val_pp_child">
                    <input type="hidden" name="rooming_summary_hidden" id="val_rooming_summary">
                    <input type="hidden" name="vehicles_used_hidden" id="val_vehicles_used">
                    <input type="hidden" name="currency" value="USD">
                </div>
            </div>
        </form>
    </div>

    <style>
        .cts-app-layout{display:grid;grid-template-columns:280px 1fr;gap:20px;margin-top:20px}
        .cts-box{background:#fff;border:1px solid #ccd0d4;border-radius:4px;margin-bottom:20px}
        .cts-box-header{background:#f8f9fa;padding:10px;font-weight:700;border-bottom:1px solid #eee;font-size:13px;color:#2c3e50;text-transform:uppercase}
        .cts-box-body{padding:15px}
        .form-row{margin-bottom:12px} label{display:block;font-size:11px;font-weight:700;color:#555;margin-bottom:3px;text-transform:uppercase}
        input,select,textarea{width:100%;font-size:13px;border:1px solid #ddd;border-radius:3px;padding:5px}
        .cts-wiz-table{width:100%;border-collapse:collapse} .cts-wiz-table th{background:#2c3e50;color:#fff;padding:8px;font-size:11px;text-align:left} .cts-wiz-table td{border-bottom:1px solid #eee;padding:8px;vertical-align:top}
        .cts-totals-bar{display:flex;gap:1px;background:#ddd;border:1px solid #ccc;border-radius:4px;overflow:hidden}
        .total-item{background:#fff;padding:8px;text-align:center;flex:1} .total-item small{display:block;color:#999;font-size:10px} .total-item div{font-weight:700;font-size:13px}
        .total-item.grand{background:#2c3e50;color:#fff} .total-item.grand div{color:#fff}
    </style>

    <script>
    jQuery(document).ready(function($){
        const vehicles=<?php echo json_encode($vehicles_data); ?>;
        const destinations=<?php echo json_encode($dests_data); ?>;
        const airports=<?php echo json_encode($airports_data); ?>;
        const hotels=<?php echo json_encode($hotels_data); ?>;
        const savedRows=<?php echo $saved_rows_json; ?>;
        const savedVehicleId="<?php echo esc_js($q_meta['trip']['vehicle'] ?? ''); ?>";

        let vOptions='<option value="">-- No Vehicle --</option>';
        vehicles.forEach(v=>{let s=(v.id==savedVehicleId)?'selected':'';vOptions+=`<option value="${v.id}" ${s}>${v.name}</option>`;});
        $('#vehicle_select').html(vOptions);

        function renderItinerary(){
            const nights=parseInt($('#trip_days').val())||1; const days=nights+1; const tbody=$('#itinerary_rows'); tbody.empty();
            let dOptions='<option value="">Select</option>'; destinations.forEach(d=>{dOptions+=`<option value="${d.id}">${d.name}</option>`;});
            let aOptions='<option value="">Drop-off</option>'; airports.forEach(a=>{aOptions+=`<option value="${a.id}">${a.name}</option>`;});
            
            for(let i=1;i<=days;i++){
                let saved=savedRows[i]||{}; let isLast=(i===days);
                let destSel=isLast?`<select name="itinerary[${i}][dest]" class="dest-select is-airport" style="background:#fffbe6">${aOptions}</select>`:`<select name="itinerary[${i}][dest]" class="dest-select">${dOptions}</select>`;
                if(saved.dest) destSel=destSel.replace(`value="${saved.dest}"`,`value="${saved.dest}" selected`);
                
                let accSel=isLast?`<span style="color:#999;font-style:italic">Drop-off</span><input type="hidden" name="itinerary[${i}][hotel]" value="">`:`<select name="itinerary[${i}][hotel]" class="hotel-select" data-selected="${saved.hotel||''}"><option value="">Select Dest.</option></select>`;
                
                // MEAL PLAN
                let m=saved.meal||'FB';
                let mealSel=`<select name="itinerary[${i}][meal]" style="width:100%"><option ${m=='FB'?'selected':''}>FB</option><option ${m=='HB'?'selected':''}>HB</option><option ${m=='BB'?'selected':''}>BB</option><option ${m=='AI'?'selected':''}>AI</option></select>`;
                let descVal=saved.desc?saved.desc.replace(/"/g,'&quot;'):'';

                let html=`<tr>
                    <td><strong>D${i}</strong></td>
                    <td>${destSel}</td>
                    <td>${accSel}<textarea name="itinerary[${i}][desc]" class="day-desc" rows="1" placeholder="Desc..." style="margin-top:3px;display:none;">${descVal}</textarea></td>
                    <td>${mealSel}</td>
                    <td><input type="number" name="itinerary[${i}][extra]" class="extra-cost" placeholder="0" value="${saved.extra||0}"></td>
                </tr>`;
                tbody.append(html);
            }
            $('.dest-select').trigger('change'); setTimeout(calc,200);
        }

        $(document).on('change','.dest-select',function(){
            if($(this).hasClass('is-airport')){calc();return;}
            const destId=$(this).val(), row=$(this).closest('tr'), hotelSel=row.find('.hotel-select'), descArea=row.find('.day-desc'), savedHotel=hotelSel.data('selected');
            hotelSel.empty().append('<option value="">Select</option>');
            if(destId){
                $.each(hotels,function(id,data){
                    if(data.destinations&&data.destinations.map(String).includes(destId)){
                        let s=(id==savedHotel)?'selected':''; hotelSel.append(`<option value="${id}" ${s}>${data.name}</option>`);
                    }
                });
                if(destId && descArea.val()===''){
                    const dObj=destinations.find(x=>x.id==destId);
                    if(dObj && dObj.templates){
                        let prevVal=(row.index()>0)?$('#itinerary_rows tr').eq(row.index()-1).find('.dest-select').val():'';
                        descArea.val(row.index()===0?dObj.templates.arr:(prevVal==destId?dObj.templates.full:dObj.templates.arr));
                    }
                }
            }
            calc();
        });

        // FIXED: SHOW AGE INPUT AUTOMATICALLY WHEN CHILDREN > 0
        $('#pax_children').on('change keyup', function(){
            const count = parseInt($(this).val()) || 0;
            if(count > 0) {
                $('#child_ages_wrapper').slideDown();
            } else {
                $('#child_ages_wrapper').slideUp();
                $('#q_child_ages_str').val(''); // Clear ages if no children
            }
            calc();
        });

        function calc(){
            const adults=parseInt($('#pax_adults').val())||1, children=parseInt($('#pax_children').val())||0, ageStr=$('#q_child_ages_str').val();
            let ages=[]; if(children>0 && ageStr) ages=ageStr.split(',').map(s=>parseInt(s.trim())).filter(n=>!isNaN(n));
            if(ages.length<children) for(let k=ages.length;k<children;k++) ages.push(8);
            let realAdults=adults, payingKids=0, infants=0;
            ages.forEach(a=>{if(a>=13)realAdults++; else if(a>=4)payingKids++; else infants++;});
            
            const totalSeats=realAdults+payingKids+infants, vId=$('#vehicle_select').val(), nights=parseInt($('#trip_days').val())||1;
            let vCap=7, vTotal=0, numV=0;
            const start=new Date($('#trip_start').val()); let m=start.getMonth()+1, season=(m>=7&&m<=10)?'peak':((m>=4&&m<=6)?'green':'mid');

            if(vId){
                const v=vehicles.find(x=>x.id==vId); if(v&&v.cap) vCap=parseInt(v.cap);
                numV=Math.ceil(totalSeats/vCap);
                let rKey=(season=='peak')?'high':(season=='green'?'low':'mid');
                let daily=parseFloat(v.rates[rKey]?.rate_usd||0);
                vTotal=daily*(nights+1)*numV;
                $('#vehicle_logic_display').html(`<strong>${numV} Vehicle(s)</strong> ($${daily}/day)`);
                $('#val_vehicles_used').val(numV);
            }

            let accAd=0, accCh=0, park=0, extra=0;
            // Rooming
            let ra=realAdults, rk=payingKids, rm={sgl:0,dbl:0,trp:0,fam:0,k_sgl:0,k_dbl:0,k_trp:0};
            while(ra>=2&&rk>0){rm.fam++; ra-=2; if(rk>=2){rk-=2;rm.fk=rm.fk?rm.fk+2:2;}else{rk-=1;rm.fk=rm.fk?rm.fk+1:1;}}
            while(ra>0){if(ra>=3&&(ra%2!=0)){rm.trp++;ra-=3;}else if(ra>=2){rm.dbl++;ra-=2;}else{rm.sgl++;ra-=1;}}
            while(rk>0){if(rk>=3){rm.k_trp++;rk-=3;}else if(rk==2){rm.k_dbl++;rk-=2;}else{rm.k_sgl++;rk-=1;}}
            
            let txt=[]; if(rm.dbl)txt.push(rm.dbl+' Dbl'); if(rm.sgl)txt.push(rm.sgl+' Sgl'); if(rm.trp)txt.push(rm.trp+' Trp'); if(rm.fam)txt.push(rm.fam+' Fam'); if(rm.k_dbl)txt.push(rm.k_dbl+' Twin(Ch)');
            $('#room_config_display').text(txt.join(', ')); $('#val_rooming_summary').val(txt.join(', '));

            $('#itinerary_rows tr').each(function(i){
                let isLast=(i===nights), dest=$(this).find('.dest-select').val(), hotel=$(this).find('.hotel-select').val(), ex=parseFloat($(this).find('.extra-cost').val())||0;
                extra+=ex;
                if(dest&&!dest.toString().startsWith('air_')){
                    let d=destinations.find(x=>x.id==dest);
                    if(d) park+=(parseFloat(d.fees.adult)*realAdults)+(parseFloat(d.fees.child)*payingKids);
                }
                if(!isLast&&hotel&&hotels[hotel]){
                    let h=hotels[hotel], r=h.rates[season]||{}, dbl=parseFloat(r.pps||0), sgl=parseFloat(r.sgl||0), trp=parseFloat(r.trp||dbl*1.5);
                    accAd+=(rm.sgl*sgl)+(rm.dbl*dbl)+(rm.trp*trp)+(rm.fam*dbl);
                    let shareK=rm.fk||0;
                    accCh+=(shareK*(dbl/2*0.5))+(rm.k_sgl*sgl)+(rm.k_dbl*dbl*0.75)+(rm.k_trp*trp*0.75);
                }
            });

            let net=vTotal+extra+park+accAd+accCh, mark=parseFloat($('#markup_percent').val())||0, comm=parseFloat($('#agent_commission').val())||0;
            let profit=net*(mark/100), sell=net+profit+comm;
            
            // PP Logic
            let adNet=accAd+(park*(realAdults/(realAdults+payingKids||1)))+vTotal+extra;
            let chNet=accCh+(park*(payingKids/(realAdults+payingKids||1)));
            let adSell=adNet*(1+mark/100)+(comm*(realAdults/(realAdults+payingKids||1)));
            let chSell=chNet*(1+mark/100)+(comm*(payingKids/(realAdults+payingKids||1)));
            let ppAd=realAdults>0?adSell/realAdults:0, ppCh=payingKids>0?chSell/payingKids:0;

            $('#disp_accom').text(Math.round(accAd+accCh)); $('#disp_trans').text(Math.round(vTotal)); $('#disp_park').text(Math.round(park));
            $('#disp_net').text(Math.round(net)); $('#disp_profit').text(Math.round(profit)); $('#disp_grand').text(Math.round(sell));
            $('#disp_pp_adult').text(ppAd.toFixed(2)); $('#disp_pp_child').text(ppCh.toFixed(2));

            $('#val_net').val(net); $('#val_grand').val(sell); $('#val_pp_adult').val(ppAd); $('#val_pp_child').val(ppCh);
        }

        $('#trip_days').change(renderItinerary);
        $('#pax_adults,#trip_start,#vehicle_select,#markup_percent,#agent_commission').on('change keyup',calc);
        $(document).on('change keyup','.hotel-select,.dest-select,.extra-cost',calc);
        $('#q_child_ages_str').on('change keyup',function(){
            let v=$(this).val(); 
            // Only update children count if the user types here, otherwise the dedicated input handles it
            // $('#pax_children').val(v?v.split(',').length:0); 
            calc();
        });
        renderItinerary();
    });
    </script>
    <?php
}
/* ==========================================================================
   37. SMART ITINERARY TEMPLATES & DESTINATION IMAGES (With Coordinates)
   ========================================================================== */

// 1. Add Fields to "Add New Destination"
add_action('destination_add_form_fields', function() {
    ?>
    <div class="form-field">
        <label>Featured Image</label>
        <div style="display:flex; gap:10px;">
            <input type="text" name="dest_image" id="dest_image_url" style="width:100%;">
            <button type="button" class="button cts-upload-btn" data-target="dest_image_url">Upload</button>
        </div>
        <p>This image will appear on Quotes and Itineraries.</p>
    </div>
    
    <div class="form-field">
        <label>Coordinates (For Route Map)</label>
        <div style="display:flex; gap:20px;">
            <div style="flex:1;">
                <input type="text" name="dest_lat" placeholder="Latitude (e.g. -1.2921)">
                <p class="description">Latitude</p>
            </div>
            <div style="flex:1;">
                <input type="text" name="dest_lng" placeholder="Longitude (e.g. 36.8219)">
                <p class="description">Longitude</p>
            </div>
        </div>
    </div>

    <div class="form-field">
        <label>Arrival Description</label>
        <textarea name="desc_arrival" rows="3" placeholder="e.g. Arrive in time for lunch. Afternoon game drive..."></textarea>
        <p>Used for Day 1 or when traveling into this location.</p>
    </div>
    <div class="form-field">
        <label>Full Day Description</label>
        <textarea name="desc_full" rows="3" placeholder="e.g. Spend the entire day exploring..."></textarea>
        <p>Used when staying multiple nights.</p>
    </div>
    <div class="form-field">
        <label>Exit / Departure Description</label>
        <textarea name="desc_exit" rows="3" placeholder="e.g. Early morning game drive, then depart for Nairobi..."></textarea>
        <p>Used on the last day of the safari.</p>
    </div>
    <?php
});

// 2. Add Fields to "Edit Destination"
add_action('destination_edit_form_fields', function($term) {
    $img = get_term_meta($term->term_id, '_cts_dest_image', true);
    $lat = get_term_meta($term->term_id, '_cts_dest_lat', true);
    $lng = get_term_meta($term->term_id, '_cts_dest_lng', true);
    $arr = get_term_meta($term->term_id, '_cts_desc_arrival', true);
    $full = get_term_meta($term->term_id, '_cts_desc_full', true);
    $exit = get_term_meta($term->term_id, '_cts_desc_exit', true);
    ?>
    <tr class="form-field">
        <th scope="row"><label>Featured Image</label></th>
        <td>
            <div style="display:flex; gap:10px; align-items:center;">
                <input type="text" name="dest_image" id="edit_dest_image" value="<?php echo esc_url($img); ?>" style="width:100%;">
                <button type="button" class="button cts-upload-btn" data-target="edit_dest_image">Upload</button>
            </div>
            <?php if($img): ?><img src="<?php echo esc_url($img); ?>" style="margin-top:10px; max-width:150px; border:1px solid #ccc; padding:3px;"><?php endif; ?>
        </td>
    </tr>
    
    <tr class="form-field">
        <th scope="row"><label>Coordinates</label></th>
        <td>
            <div style="display:flex; gap:20px;">
                <div style="flex:1;">
                    <input type="text" name="dest_lat" value="<?php echo esc_attr($lat); ?>" placeholder="Latitude">
                    <p class="description">Latitude (e.g. -1.2921)</p>
                </div>
                <div style="flex:1;">
                    <input type="text" name="dest_lng" value="<?php echo esc_attr($lng); ?>" placeholder="Longitude">
                    <p class="description">Longitude (e.g. 36.8219)</p>
                </div>
            </div>
            <p class="description">Required for generating the dynamic route map on itineraries.</p>
        </td>
    </tr>

    <tr class="form-field">
        <th scope="row"><label>Arrival Description</label></th>
        <td><textarea name="desc_arrival" rows="3"><?php echo esc_textarea($arr); ?></textarea></td>
    </tr>
    <tr class="form-field">
        <th scope="row"><label>Full Day Description</label></th>
        <td><textarea name="desc_full" rows="3"><?php echo esc_textarea($full); ?></textarea></td>
    </tr>
    <tr class="form-field">
        <th scope="row"><label>Exit Description</label></th>
        <td><textarea name="desc_exit" rows="3"><?php echo esc_textarea($exit); ?></textarea></td>
    </tr>
    <?php
});

// 3. Save Fields
add_action('edited_destination', 'cts_save_dest_meta');
add_action('create_destination', 'cts_save_dest_meta');

function cts_save_dest_meta($term_id) {
    if (isset($_POST['dest_image'])) update_term_meta($term_id, '_cts_dest_image', esc_url_raw($_POST['dest_image']));
    if (isset($_POST['dest_lat'])) update_term_meta($term_id, '_cts_dest_lat', sanitize_text_field($_POST['dest_lat']));
    if (isset($_POST['dest_lng'])) update_term_meta($term_id, '_cts_dest_lng', sanitize_text_field($_POST['dest_lng']));
    if (isset($_POST['desc_arrival'])) update_term_meta($term_id, '_cts_desc_arrival', sanitize_textarea_field($_POST['desc_arrival']));
    if (isset($_POST['desc_full'])) update_term_meta($term_id, '_cts_desc_full', sanitize_textarea_field($_POST['desc_full']));
    if (isset($_POST['desc_exit'])) update_term_meta($term_id, '_cts_desc_exit', sanitize_textarea_field($_POST['desc_exit']));
}
/* ==========================================================================
   38. CLIENT SIDE QUOTE HANDLERS (New Feature)
   ========================================================================== */

// A. Get Hotels via AJAX
add_action('wp_ajax_cts_client_get_hotels', function() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    $dest_id = intval($_POST['dest_id']);
    
    $hotels = get_posts([
        'post_type' => 'accommodation',
        'numberposts' => -1,
        'tax_query' => [[
            'taxonomy' => 'destination',
            'field' => 'term_id',
            'terms' => $dest_id
        ]]
    ]);
    
    $data = [];
    foreach($hotels as $h) { $data[] = ['id'=>$h->ID, 'name'=>$h->post_title]; }
    wp_send_json_success($data);
});

// B. Calculate & Save Client Quote
add_action('wp_ajax_cts_client_save_quote', function() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    $uid = get_current_user_id();
    if(!$uid) wp_send_json_error(['message' => 'Login required']);

    // --- 1. CALCULATION LOGIC ---
    $cost = 0;
    $markup_percent = 16; // 16% Markup
    
    $days = intval($_POST['days']);
    $adults = intval($_POST['adults']);
    $kids = intval($_POST['kids']);
    $pax = $adults + $kids;
    $itinerary = $_POST['itinerary'] ?? [];
    
    // Vehicle Cost (Est. $200/day)
    $vehicle_rate = 200; 
    $cost += ($vehicle_rate * $days);

    // Loop through days for Park Fees & Hotels
    foreach($itinerary as $row) {
        $did = intval($row['dest']);
        $hid = intval($row['hotel']);
        
        // Park Fees
        $fee_a = (float) get_term_meta($did, 'pf_high_adult', true);
        $fee_c = (float) get_term_meta($did, 'pf_high_child', true);
        $cost += ($fee_a * $adults) + ($fee_c * $kids);
        
        // Hotel Rates (Silent Calculation)
        if($hid) {
            $rates = get_post_meta($hid, '_season_data', true);
            // Default to 'peak' season PPS if specific date logic isn't applied here for simplicity
            $pps = (float) ($rates['peak']['pps'] ?? 0);
            $cost += ($pps * $adults) + ($pps * 0.5 * $kids); 
        }
    }

    // Apply Markup
    $final_total = $cost * (1 + ($markup_percent / 100));
    
    // --- 2. SAVE TO USER META (Syncs with Safari Bookings) ---
    $u = get_userdata($uid);
    $quote_id = 'CQ-' . time(); // Unique ID for Client Quote
    
    // Generate Links
    $pdf_link = admin_url('admin-post.php?action=cts_admin_print_quote&uid='.$uid.'&qid='.$quote_id);
    
    // WhatsApp Logic
    $wa_msg = "Hello, I have generated a quote (Ref: $quote_id). \nDuration: $days Days \nPax: $adults Adults, $kids Kids \nTotal Estimate: $" . number_format($final_total, 2) . "\n\nI would like to discuss this.";
    $wa_link = "https://wa.me/254720524693?text=" . urlencode($wa_msg);

    $booking_entry = [
        'id' => $quote_id,
        'tour_title' => 'Custom Safari (' . $days . ' Days)',
        'client_name' => $u->display_name,
        'client_email' => $u->user_email,
        'date' => sanitize_text_field($_POST['start_date']),
        'total' => $final_total,
        'status' => 'pending', 
        'paid_amount' => 0,
        'pdf_link' => $pdf_link,
        'created_at' => current_time('timestamp'),
        'rows' => $itinerary // Save details for PDF reconstruction
    ];
    
    $existing = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
    $existing[] = $booking_entry;
    update_user_meta($uid, '_cts_saved_quotes', array_values($existing));

    // --- 3. RETURN DATA TO FRONTEND ---
    wp_send_json_success([
        'total' => number_format($final_total, 2),
        'pdf_link' => $pdf_link,
        'wa_link' => $wa_link
    ]);
});