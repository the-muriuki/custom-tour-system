<?php
/**
 * Plugin Name: Custom Tour Booking System
 * Description: Custom Tour Booking System is a powerful all-in-one travel management solution built specifically for safari and tour operators, acting as the central brain of your travel business by automating complex pricing logic, itinerary creation, and document generation. Unlike standard booking plugins, CTS is powered by a smart pricing engine designed for real safari operations, intelligently handling vehicle capacities, seasonal park fees, tiered accommodations from budget to luxury, and complex rooming configurations with accuracy and ease..
 * Version: 1.6.0
 * Author: James Bundi Muriuki
 * Text Domain: custom-tour-booking-system
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Tested up to: 6.6
 */
add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), 'cts_add_plugin_action_links' );

function cts_add_plugin_action_links( $links ) {
    // 1. Link to your Settings Page
    $settings_link = '<a href="' . admin_url( 'admin.php?page=cts-settings' ) . '" style="font-weight:bold; color:#846429;">Settings</a>';
    
    // 2. Link to Support (Optional)
    $support_link = '<a href="https://wa.me/254720524693" target="_blank">Support</a>';
    
    // Add to the beginning of the array
    array_unshift( $links, $settings_link, $support_link );
    
    return $links;
}
// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) { exit; }
/* ============================================================
   Disable WordPress Admin Bar on Agent Portal
   ============================================================ */
add_action('init', function () {
    if (is_admin()) return;

    // Detect agent portal
    if (get_query_var('cts_agent_portal') == 1) {
        show_admin_bar(false);
    }
});

/* ============================================================
   2. INITIALIZATION & ASSETS
   ============================================================ */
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
add_filter('query_vars', function($vars){
    $vars[] = 'cts_doc_type';
    $vars[] = 'qid';
    $vars[] = 'uid';
    $vars[] = 'doc_type';
    return $vars;
});
// FRONTEND ASSETS ONLY
function cts_frontend_assets() {

    if (!is_singular('tours') && !is_page('my-dashboard') && !is_singular('accommodation')) {
        return;
    }

    wp_enqueue_script('jquery');

    // ✅ Create your own frontend handle
    wp_enqueue_script(
        'cts-frontend',
        plugin_dir_url(__FILE__) . 'assets/js/cts-frontend.js',
        ['jquery'],
        '1.0.0',
        true
    );

    // ✅ Localize onto YOUR handle (reliable)
    wp_localize_script('cts-frontend', 'cts_vars', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('cts_ajax_nonce'), // CHANGED to cts_ajax_nonce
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
    $domain = 'custom-tour-booking-system'; 

    $types = [
        'tours'         => ['name' => __('Safari Packages', $domain), 'singular' => __('Safari Package', $domain), 'pos' => 21, 'icon' => 'dashicons-palmtree'],
        'vehicle'       => ['name' => __('Vehicles', $domain),        'singular' => __('Vehicle', $domain),        'pos' => 22, 'icon' => 'dashicons-car'],
        'accommodation' => ['name' => __('Accommodations', $domain),  'singular' => __('Accommodation', $domain),  'pos' => 23, 'icon' => 'dashicons-building'],
        'activity'      => ['name' => __('Activities', $domain),      'singular' => __('Activity', $domain),       'pos' => 24, 'icon' => 'dashicons-location-alt'],
        // CHANGE 1: Renamed 'Airports' to 'Drop-off Points'
        'airport'       => ['name' => __('Drop-off Points', $domain), 'singular' => __('Drop-off Point', $domain), 'pos' => 25, 'icon' => 'dashicons-location-alt']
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
            // CHANGE 2: Added 'airport' to the list of types that support 'destination'
            'taxonomies' => in_array($slug, ['tours','accommodation','activity','airport']) ? ['destination'] : []
        ]);
    }
    
    // Ensure destination taxonomy is registered for all relevant types including airport
    register_taxonomy('destination', ['tours', 'accommodation', 'activity', 'airport'], [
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
    
    // --- UPDATED: Fetch Drop-offs with Destinations ---
    $all_dropoffs = get_posts(['post_type' => 'airport', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
    $dropoff_map = [];
    foreach($all_dropoffs as $do) {
        $terms = get_the_terms($do->ID, 'destination');
        $dest_ids = [];
        if($terms && !is_wp_error($terms)) {
            foreach($terms as $t) $dest_ids[] = $t->term_id;
        }
        $dropoff_map[] = [
            'name' => $do->post_title,
            'dests' => empty($dest_ids) ? 'global' : implode(',', $dest_ids)
        ];
    }
    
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
        $meal_plan = isset($d['meal_plan']) ? $d['meal_plan'] : 'FB';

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
                            <input type="text" name="itinerary[<?php echo $i; ?>][pickup_loc]" value="<?php echo esc_attr($d['pickup_loc'] ?? ''); ?>" style="width:100%;">
                        </div>
                        <?php endif; ?>

                        <div class='cts-day-field'>
                            <label>Day Title:</label>
                            <input type="text" name="itinerary[<?php echo $i; ?>][title]" value="<?php echo esc_attr($d['title'] ?? ''); ?>" style="width:100%;">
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
                                <select name="itinerary[<?php echo $i; ?>][dropoff_loc]" class="cts-dropoff-select" style="width:100%;">
                                    <option value="">-- Select Drop-off --</option>
                                    <option value="Nairobi Hotel" data-dests="global" <?php selected(isset($d['dropoff_loc']) ? $d['dropoff_loc'] : '', 'Nairobi Hotel'); ?>>🏨 Nairobi Hotel / Residence</option>
                                    <?php foreach($dropoff_map as $dm): ?>
                                        <option value="<?php echo esc_attr($dm['name']); ?>" 
                                                data-dests="<?php echo esc_attr($dm['dests']); ?>"
                                                <?php selected(isset($d['dropoff_loc']) ? $d['dropoff_loc'] : '', $dm['name']); ?>>
                                            📍 <?php echo esc_html($dm['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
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

        // --- NEW: Handle Smart Drop-off Filtering ---
        var dropSelect = container.find('.cts-dropoff-select');
        if(dropSelect.length > 0) {
            dropSelect.find('option').each(function(){
                var dests = jQuery(this).data('dests');
                // Show if global, or if current destId is in the list
                if(dests === 'global' || !destId || (dests && dests.toString().split(',').includes(destId))) {
                    jQuery(this).show();
                } else {
                    jQuery(this).hide();
                }
            });
            // Optional: Select 'default' if current is hidden
            if(dropSelect.find('option:selected').css('display') === 'none') {
                dropSelect.val('');
            }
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
        
        // Trigger update on load for all selects to set initial state
        $('.cts-dest-select').each(function(){ ctsUpdateDayOptions(this); });
    });
    </script>
    <?php
}

/* ==========================================================================
   6. POST META & RATES
   ========================================================================== */

// A. ACTIVITY RATES
function cts_activity_meta($p) {
    $price = get_post_meta($p->ID, '_activity_price', true);
    wp_nonce_field('sa', 'an'); 
    echo '<p><label><strong>Cost per Person (USD):</strong></label><br>';
    echo '<input type="number" name="activity_price" value="'.esc_attr($price).'" step="0.01" style="width:100%"></p>';
}

// B. VEHICLE RATES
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
        'peak'  => ['name' => 'Peak Season',  'color' => '#e74c3c'],
        'mid'   => ['name' => 'Mid Season',   'color' => '#f39c12'],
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
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">Single Room ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][sgl]" value="<?php echo esc_attr($d[$k]['sgl']??''); ?>" step="0.01" style="width: 100%;">
                    <small style="color:#888; font-size:11px;">Price for 1 Person</small>
                </div>

                <div class="cts-rate-row">
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">Double Room ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][pps]" value="<?php echo esc_attr($d[$k]['pps']??''); ?>" step="0.01" style="width: 100%;">
                    <small style="color:#888; font-size:11px;">Total Price for 2 Pax</small>
                </div>

                <div class="cts-rate-row">
                    <label style="width: 100px; font-weight: bold; display: block; margin-bottom: 5px;">Triple Room ($):</label>
                    <input type="number" name="hs[<?php echo $k; ?>][trp]" value="<?php echo esc_attr($d[$k]['trp']??''); ?>" step="0.01" style="width: 100%;">
                    <small style="color:#888; font-size:11px;">Total Price for 3 Pax</small>
                </div>
            </div>
            
            <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
            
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
   VEHICLES: Tabs UI + Editors that support formatted TABLES
   - Uses WP Editor for each tab
   - Enables TinyMCE table button
   - Saves safely while allowing table markup
   - Prevents "Overview" duplication on the frontend
   ========================================================================== */

/** 1) Add Vehicle Tabs meta box */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'cts_vehicle_tabs_box',
        __('Vehicle Tabs Content', 'custom-tour-booking-system'),
        'cts_vehicle_tabs_metabox',
        'vehicle',
        'normal',
        'high'
    );
});

function cts_vehicle_tabs_metabox($post) {
    wp_nonce_field('cts_vehicle_tabs_save', 'cts_vehicle_tabs_nonce');

    $fields = [
        '_veh_overview'   => ['label' => 'Overview',        'editor_id' => 'veh_overview_editor'],
        '_veh_specs'      => ['label' => 'Specifications',  'editor_id' => 'veh_specs_editor'],
        '_veh_why_choose' => ['label' => 'Why Choose It',   'editor_id' => 'veh_why_editor'],
        '_veh_ideal'      => ['label' => 'Ideal For',       'editor_id' => 'veh_ideal_editor'],
        '_veh_includes'   => ['label' => "What's Included", 'editor_id' => 'veh_includes_editor'],
    ];

    // Simple admin tabs header
    echo '<style>
        .cts-veh-tabs{display:flex; gap:8px; border-bottom:1px solid #e5e5e5; padding-bottom:10px; margin-bottom:12px;}
        .cts-veh-tabs button{border:1px solid #dcdcde; background:#f6f7f7; padding:7px 10px; border-radius:6px; cursor:pointer;}
        .cts-veh-tabs button.active{background:#2271b1; border-color:#2271b1; color:#fff;}
        .cts-veh-panel{display:none;}
        .cts-veh-panel.active{display:block;}
        .cts-veh-panel h3{margin:10px 0;}
    </style>';

    echo '<div class="cts-veh-tabs" role="tablist" aria-label="Vehicle Tabs">';
    $i = 0;
    foreach ($fields as $meta_key => $cfg) {
        $active = $i === 0 ? 'active' : '';
        echo '<button type="button" class="cts-veh-tab-btn '.$active.'" data-target="'.$cfg['editor_id'].'">'.$cfg['label'].'</button>';
        $i++;
    }
    echo '</div>';

    // Panels (each uses WP Editor)
    foreach ($fields as $meta_key => $cfg) {
        $content = get_post_meta($post->ID, $meta_key, true);
        $panel_active = ($cfg['editor_id'] === 'veh_overview_editor') ? 'active' : '';
        echo '<div class="cts-veh-panel '.$panel_active.'" id="'.$cfg['editor_id'].'_panel">';
        echo '<h3 style="margin-top:0;">'.esc_html($cfg['label']).'</h3>';

        wp_editor(
            $content,
            $cfg['editor_id'],
            [
                'textarea_name' => $meta_key, // IMPORTANT: matches $_POST keys you save
                'textarea_rows' => 10,
                'media_buttons' => true,
                'teeny'         => false,     // teeny often removes table tools
                'quicktags'     => true,
                'tinymce'       => [
                    // Keep WP defaults, but ensure a strong toolbar
                    'toolbar1' => 'formatselect,bold,italic,underline,blockquote,alignleft,aligncenter,alignright,bullist,numlist,link,unlink,wp_more,spellchecker,fullscreen,wp_adv',
                    'toolbar2' => 'table,hr,removeformat,charmap,outdent,indent,pastetext,undo,redo',
                ],
            ]
        );

        echo '</div>';
    }

    // Tab switch JS
    echo '<script>
        (function($){
            $(document).on("click",".cts-veh-tab-btn",function(){
                $(".cts-veh-tab-btn").removeClass("active");
                $(this).addClass("active");

                $(".cts-veh-panel").removeClass("active");
                var targetEditor = $(this).data("target");
                $("#" + targetEditor + "_panel").addClass("active");
            });
        })(jQuery);
    </script>';
}

/** 2) Enable TinyMCE TABLE plugin + button in WP editor (admin) */
add_filter('mce_external_plugins', function($plugins){
    // WP includes table plugin internally in many builds, but this guarantees it.
    // If your WP already has it, no harm.
    // NOTE: We do NOT add external URLs here for security/portability.
    return $plugins;
});

add_filter('mce_buttons', function($buttons){
    if (!in_array('table', $buttons, true)) {
        $buttons[] = 'table';
    }
    return $buttons;
});

add_filter('tiny_mce_before_init', function($init){
    // Make sure the table plugin is available in the plugins list
    if (!empty($init['plugins']) && is_string($init['plugins'])) {
        if (strpos($init['plugins'], 'table') === false) $init['plugins'] .= ',table';
    } else {
        $init['plugins'] = 'table';
    }
    return $init;
});

/** 3) Save Vehicle Tabs (allow tables safely) */
add_action('save_post_vehicle', function($pid){
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['cts_vehicle_tabs_nonce']) || !wp_verify_nonce($_POST['cts_vehicle_tabs_nonce'], 'cts_vehicle_tabs_save')) return;
    if (!current_user_can('edit_post', $pid)) return;

    $allowed = cts_allowed_vehicle_table_html();

    foreach (['_veh_overview','_veh_why_choose','_veh_specs','_veh_ideal','_veh_includes'] as $f) {
        if (isset($_POST[$f])) {
            $clean = wp_kses((string) $_POST[$f], $allowed);
            update_post_meta($pid, $f, $clean);
        }
    }
});

/** Allow table markup + common formatting while still sanitizing */
function cts_allowed_vehicle_table_html() {
    // Start from WP’s default post allowlist
    $allowed = wp_kses_allowed_html('post');

    // Ensure table tags exist + allow common attributes
    $table_tags = [
        'table'    => ['class'=>true,'style'=>true,'border'=>true,'cellpadding'=>true,'cellspacing'=>true,'width'=>true],
        'thead'    => ['class'=>true,'style'=>true],
        'tbody'    => ['class'=>true,'style'=>true],
        'tfoot'    => ['class'=>true,'style'=>true],
        'tr'       => ['class'=>true,'style'=>true],
        'th'       => ['class'=>true,'style'=>true,'colspan'=>true,'rowspan'=>true,'scope'=>true,'width'=>true,'align'=>true],
        'td'       => ['class'=>true,'style'=>true,'colspan'=>true,'rowspan'=>true,'width'=>true,'align'=>true],
        'caption'  => ['class'=>true,'style'=>true],
        'colgroup' => ['class'=>true,'style'=>true],
        'col'      => ['class'=>true,'style'=>true,'span'=>true,'width'=>true],
    ];

    foreach ($table_tags as $tag => $attrs) {
        $allowed[$tag] = isset($allowed[$tag])
            ? array_merge($allowed[$tag], $attrs)
            : $attrs;
    }

    return $allowed;
}

/* ==========================================================================
   4) FRONTEND: Prevent Overview duplication
   - If you previously showed BOTH post_content AND _veh_overview, use this helper.
   ========================================================================== */
function cts_get_vehicle_overview_html($vehicle_id) {
    $meta_overview = get_post_meta($vehicle_id, '_veh_overview', true);
    if (!empty(trim(wp_strip_all_tags($meta_overview)))) {
        return apply_filters('the_content', $meta_overview);
    }
    $post = get_post($vehicle_id);
    return $post ? apply_filters('the_content', $post->post_content) : '';
}


/* =========================================================
   TinyMCE table button: only enable if plugin exists
   ========================================================= */

function cts_has_core_tinymce_table_plugin() {
    $path = ABSPATH . 'wp-includes/js/tinymce/plugins/table/plugin.min.js';
    return file_exists($path);
}

add_filter('mce_buttons', function($buttons){
    if (cts_has_core_tinymce_table_plugin()) {
        if (!in_array('table', $buttons, true)) $buttons[] = 'table';
    }
    return $buttons;
});

add_filter('tiny_mce_before_init', function($init){
    // DO NOT force table plugin if WP doesn't have it
    if (!cts_has_core_tinymce_table_plugin()) {
        return $init;
    }

    // If it exists, safely add it
    if (!empty($init['plugins']) && is_string($init['plugins'])) {
        if (strpos($init['plugins'], 'table') === false) $init['plugins'] .= ',table';
    } else {
        $init['plugins'] = 'table';
    }

    return $init;
});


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
   9. AJAX HANDLERS & CALCULATOR ENGINE (Unified Pricing Brain)
   ========================================================================== */

/**
 * 1. THE CORE CALCULATOR CLASS (Source of Truth)
 */
if (!class_exists('CTS_Calculator')) {
    class CTS_Calculator {

        public static function calculate( $args ) {

            $defaults = [
                'adults'     => 2,
                'children'   => 0,
                'infants'    => 0, // This is usually passed as count, but we rely on child_ages array now
                'days'       => 1,
                'start_date' => date('Y-m-d'),
                'vehicle_id' => 0,
                'markup'     => null,
                'itinerary'  => [],
                'child_ages' => [] // Array of ages: [2, 5, 14]
            ];
            $args = wp_parse_args( $args, $defaults );

            // --- 1. SORT PASSENGERS BY AGE ---
            $adults_count = max(1, intval($args['adults']));
            $raw_child_count = max(0, intval($args['children']));
            
            // Analyze Ages
            $infants_0_3 = 0;
            $kids_4_12   = 0;
            $teens_13_18 = 0;

            // If ages array is provided, use it. If not, fallback to treating all "children" as 4-12 for safety.
            if (!empty($args['child_ages']) && is_array($args['child_ages'])) {
                foreach ($args['child_ages'] as $age) {
                    $age = intval($age);
                    if ($age <= 3) {
                        $infants_0_3++;
                    } elseif ($age >= 4 && $age <= 12) {
                        $kids_4_12++;
                    } elseif ($age >= 13) {
                        $teens_13_18++;
                    }
                }
            } else {
                // Fallback if no ages provided
                $kids_4_12 = $raw_child_count; 
            }

            // TOTAL SEATS NEEDED (Everyone needs a seat, even infants)
            $total_seats_needed = $adults_count + $teens_13_18 + $kids_4_12 + $infants_0_3;
            
            // PAYING GROUPS
            // 1. Accommodation Paying Adults (Adults + Teens)
            $accom_paying_adults = $adults_count + $teens_13_18;
            // 2. Accommodation Paying Children (4-12 only)
            $accom_paying_children = $kids_4_12;

            $days = max(1, intval($args['days']));

            // Markup
            $markup = $args['markup'];
            if ($markup === null || $markup === '' ) {
                $opts = get_option('cts_settings');
                $markup = isset($opts['comm']) ? floatval($opts['comm']) : 12;
            }
            $markup = floatval($markup);

            $itinerary_clean = array_values((array)$args['itinerary']);
            
            // Track Net Costs
            $net_total_adult_group = 0; // For original Adults
            $net_total_child_group = 0; // For original "Children" input (which includes teens/infants logic)

            $breakdown = ['vehicle'=>0, 'accommodation'=>0, 'park_fees'=>0, 'activities'=>0];
            $rooming_log = "";

            // --- A. VEHICLE LOGIC ---
            // Rule: Everyone gets a seat, but only Adults (original count) pay for the vehicle.
            // Teens/Kids/Infants ride FREE on the vehicle cost.
            $vehicle_id = intval($args['vehicle_id']);
            $num_vehicles = 0;
            
            if ( $vehicle_id > 0 ) {
                $v_cap = intval(get_post_meta($vehicle_id, '_capacity', true));
                if ($v_cap < 1) $v_cap = 7;
                $num_vehicles = (int) ceil( $total_seats_needed / $v_cap );
            }

            // --- B. DAILY LOOP ---
            foreach ( $itinerary_clean as $index => $day ) {
                $current_date = date('Y-m-d', strtotime($args['start_date'] . " + $index days"));
                $is_departure_day = ($index + 1) == $days;

                // 1. VEHICLE COST
                if ( $vehicle_id > 0 ) {
                    $v_rate_data = self::get_seasonal_rate($vehicle_id, $current_date, 'vehicle');
                    $daily_rate = floatval($v_rate_data['rate_usd'] ?? 0);
                    $total_daily_v = $daily_rate * $num_vehicles;

                    $breakdown['vehicle'] += $total_daily_v;
                    
                    // Split ONLY among original Adults
                    if ($adults_count > 0) {
                        $share = $total_daily_v / $adults_count;
                        $net_total_adult_group += ($share * $adults_count);
                    }
                }

                // 2. ACTIVITIES
                // Rule: Infants usually free, but let's assume everyone > 3 pays
                // or just standard: Adults pay adult price, Kids/Teens pay child price? 
                // Adjusting to: Adults pay, Teens pay, Kids Pay. Infants Free.
                if ( !empty($day['activities']) && is_array($day['activities']) ) {
                    foreach($day['activities'] as $act_id) {
                        $price = floatval(get_post_meta($act_id, '_activity_price', true));
                        
                        // Adults pay
                        $net_total_adult_group += ($price * $adults_count);
                        
                        // Children Input Group (Teens + Kids) pay. Infants Free.
                        // Since 'children' input included Teens + Kids + Infants:
                        $paying_minors = $teens_13_18 + $kids_4_12;
                        $net_total_child_group += ($price * $paying_minors);

                        $breakdown['activities'] += ($price * ($adults_count + $paying_minors));
                    }
                }

                if ( $is_departure_day ) continue; 

                // 3. PARK FEES
                // Rule: 
                // Adults (19+) -> Adult Fee
                // Teens (13-18) -> Child Fee
                // Kids (4-12) -> Child Fee
                // Infants (0-3) -> Free
                if ( !empty($day['dest']) ) {
                    $dest_id = intval($day['dest']);
                    if($dest_id > 0) {
                        $term_meta = get_term_meta($dest_id);
                        $season_type = self::get_season_type_for_date($current_date);
                        $is_low = ($season_type === 'low');

                        $pf_adult_rate = floatval($term_meta[$is_low ? 'pf_low_adult' : 'pf_high_adult'][0] ?? 0);
                        if($pf_adult_rate == 0) $pf_adult_rate = floatval($term_meta['pf_high_adult'][0] ?? 0);

                        $pf_child_rate = floatval($term_meta[$is_low ? 'pf_low_child' : 'pf_high_child'][0] ?? 0);
                        if($pf_child_rate == 0) $pf_child_rate = floatval($term_meta['pf_high_child'][0] ?? 0);

                        // Calculate
                        // Actual Adults pay Adult Rate
                        $net_total_adult_group += ($pf_adult_rate * $adults_count);
                        $breakdown['park_fees'] += ($pf_adult_rate * $adults_count);

                        // Teens & Kids pay Child Rate (Infants $0)
                        $minors_paying_child_rate = $teens_13_18 + $kids_4_12;
                        $net_total_child_group += ($pf_child_rate * $minors_paying_child_rate);
                        $breakdown['park_fees'] += ($pf_child_rate * $minors_paying_child_rate);
                    }
                }

                // 4. ACCOMMODATION
                // Rule:
                // Adults & Teens -> Pay Adult Rate (Grouped for rooming)
                // Kids (4-12) -> Pay Child Rate (50%)
                // Infants (0-3) -> Free
                if ( !empty($day['hotel']) ) {
                    $hotel_id = intval($day['hotel']);
                    if ($hotel_id > 0) {
                        $rates = self::get_seasonal_rate($hotel_id, $current_date, 'hotel');

                        $r_double = floatval($rates['pps'] ?? ($rates['dbl'] ?? 0));
                        $r_single = floatval($rates['sgl'] ?? ($rates['single'] ?? 0));
                        $r_triple = floatval($rates['trp'] ?? ($rates['triple'] ?? 0));

                        // Optimize Rooms for "Accommodation Adults" (Adults + Teens)
                        $room_calc = self::optimize_rooms($accom_paying_adults, $r_single, $r_double, $r_triple);
                        
                        // Add cost to Adult Net Total (Split by original adults count)
                        // Note: If Teens are present, their portion of the room cost goes into the "Child Price" bucket output
                        // But wait, the user output usually expects "Adult Price" and "Child Price".
                        // Standard practice: 
                        // "Adult Price" = Cost for a full adult.
                        // "Child Price" = Cost for the minor.
                        
                        // We need to know how much one "Accom Adult" costs on average
                        $avg_accom_cost_per_pax = ($accom_paying_adults > 0) ? ($room_calc['cost'] / $accom_paying_adults) : 0;

                        // Apply to Original Adults
                        $net_total_adult_group += ($avg_accom_cost_per_pax * $adults_count);
                        
                        // Apply to Teens (They are in the "Children" input group but pay adult accom prices)
                        $net_total_child_group += ($avg_accom_cost_per_pax * $teens_13_18);

                        $breakdown['accommodation'] += $room_calc['cost'];

                        // Kids (4-12) Calculation (50% of Adult Share in Double)
                        if ( $accom_paying_children > 0 ) {
                            $adult_share = ($r_double > 0) ? ($r_double / 2) : 0;
                            $child_cost = $adult_share * 0.50; 
                            
                            $net_total_child_group += ($child_cost * $accom_paying_children);
                            $breakdown['accommodation'] += ($child_cost * $accom_paying_children);
                        }
                        // Infants = $0

                        if($index == 0) $rooming_log = $room_calc['desc'];
                    }
                }
            }

            // C. CALCULATE SELLING PRICE
            
            // 1. Net Per Person
            // Avoid division by zero
            $net_pp_adult = ($adults_count > 0) ? ($net_total_adult_group / $adults_count) : 0;
            
            // For children, we average the cost across ALL children entered (including infants who are free)
            // This gives an "Average Child Price". 
            // Alternatively, if you want "Per Paying Child", divide by ($teens + kids).
            // Usually, quotes show "Per Child" assuming the count entered in the form.
            $net_pp_child = ($raw_child_count > 0) ? ($net_total_child_group / $raw_child_count) : 0;

            // 2. Apply Commission
            $markup_multiplier = 1 + ($markup / 100);
            
            $selling_pp_adult_raw = $net_pp_adult * $markup_multiplier;
            $selling_pp_child_raw = $net_pp_child * $markup_multiplier;

            // 3. Round to Nearest 10
            $selling_adult = self::round_up_to_ten($selling_pp_adult_raw);
            $selling_child = self::round_up_to_ten($selling_pp_child_raw);

            // 4. Grand Total
            $grand_total = ($selling_adult * $adults_count) + ($selling_child * $raw_child_count);

            return [
                'total'         => $grand_total,
                'subtotal'      => array_sum($breakdown),
                'pp_adult'      => $selling_adult,
                'pp_child'      => $selling_child,
                'vehicles_used' => $num_vehicles,
                'breakdown'     => $breakdown,
                'rooming_note'  => $rooming_log,
                'debug_counts'  => "Ad:$adults_count, Tn:$teens_13_18, Kd:$kids_4_12, Inf:$infants_0_3"
            ];
        }

        // --- OPTIMIZER ---
        private static function optimize_rooms($pax, $sgl, $dbl, $trp) {
            if ($pax <= 0) return ['cost'=>0, 'desc'=>''];
            
            $best_cost = PHP_FLOAT_MAX;
            $best_desc = "";
            $max_trp = floor($pax / 3);
            
            for ($z = 0; $z <= $max_trp; $z++) { 
                $remainder_after_trp = $pax - ($z * 3);
                $max_dbl = floor($remainder_after_trp / 2);
                
                for ($y = 0; $y <= $max_dbl; $y++) { 
                    $remainder_final = $remainder_after_trp - ($y * 2);
                    $x = $remainder_final; 

                    $current_cost = ($x * $sgl) + ($y * $dbl) + ($z * $trp);

                    if ($current_cost < $best_cost) {
                        $best_cost = $current_cost;
                        $parts = [];
                        if ($y > 0) $parts[] = "$y Dbl";
                        if ($z > 0) $parts[] = "$z Trp";
                        if ($x > 0) $parts[] = "$x Sgl";
                        $best_desc = implode(' + ', $parts);
                    }
                }
            }
            return ['cost' => $best_cost, 'desc' => $best_desc];
        }

        private static function get_season_type_for_date($date) {
            $month = intval(date('m', strtotime($date)));
            return ($month >= 1 && $month <= 6) ? 'low' : 'high';
        }

        private static function round_up_to_ten($n) { 
            return ceil($n / 10) * 10; 
        }

        private static function normalize_date_to_ts($date_str) {
            if (!$date_str) return 0;
            $date_str = trim((string)$date_str);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_str)) return strtotime($date_str . ' 12:00:00');
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date_str)) {
                list($m,$d,$y) = explode('/', $date_str);
                return strtotime(sprintf('%04d-%02d-%02d 12:00:00', $y, $m, $d));
            }
            $ts = strtotime($date_str);
            return $ts ? $ts : 0;
        }

        private static function get_seasonal_rate($post_id, $date, $type) {
            $meta_key = ($type === 'vehicle') ? '_vehicle_season_data' : '_season_data';
            $all_rates = get_post_meta($post_id, $meta_key, true);
            if (!is_array($all_rates)) return [];

            $target_ts = self::normalize_date_to_ts($date);

            foreach ($all_rates as $season_key => $data) {
                if (!is_array($data)) continue;
                for ($i = 1; $i <= 3; $i++) {
                    $sVal = $data["d{$i}_start"] ?? '';
                    $eVal = $data["d{$i}_end"] ?? '';
                    if ($sVal && $eVal) {
                        $s = self::normalize_date_to_ts($sVal);
                        $e = self::normalize_date_to_ts($eVal);
                        if ($s && $e && $target_ts >= $s && $target_ts <= $e) return $data;
                    }
                }
            }
            $fb = ($type === 'vehicle') ? 'high' : 'peak';
            if (isset($all_rates[$fb])) return $all_rates[$fb];
            return [];
        }
    }
}

/**
 * 2. PRICING ENGINE ADAPTER (For Frontend)
 */
if (!class_exists('CTS_Pricing_Engine')) {
    class CTS_Pricing_Engine {
        public static function generate_quote($args) {
            $calc_args = [
                'adults' => intval($args['adults']),
                'children' => intval($args['children']),
                'infants' => intval($args['infants']),
                'days' => count($args['itinerary_daily_plan']),
                'start_date' => $args['itinerary_daily_plan'][0]['date'] ?? date('Y-m-d'),
                'vehicle_id' => intval($args['vehicle_id']),
                'markup' => null,
                'itinerary' => [],
                'child_ages' => $args['child_ages'] ?? [] // Use new age array
            ];

            foreach ($args['itinerary_daily_plan'] as $day) {
                $hid = 0;
                $tier_key = $args['tier_key'];
                if(!empty($day['raw'][$tier_key])) {
                    $hid = is_array($day['raw'][$tier_key]) ? $day['raw'][$tier_key][0] : $day['raw'][$tier_key];
                }
                $calc_args['itinerary'][] = [
                    'dest' => $day['destination_id'] ?? 0,
                    'hotel' => $hid,
                    'activities' => $day['raw']['activities'] ?? []
                ];
            }

            $res = CTS_Calculator::calculate($calc_args);

            return [
                'total' => $res['total'],
                'adult_pps' => $res['pp_adult'],
                'child_pps' => $res['pp_child'],
                'breakdown' => $res['breakdown']
            ];
        }
    }
}

/**
 * 3. AJAX: CALCULATE PRICE
 */
if (!function_exists('cts_calculate_frontend_price')) {
    add_action('wp_ajax_cts_calculate_frontend_price', 'cts_calculate_frontend_price');
    add_action('wp_ajax_nopriv_cts_calculate_frontend_price', 'cts_calculate_frontend_price');

    function cts_calculate_frontend_price() {
        check_ajax_referer('cts_ajax_nonce', 'nonce');
        
        $pid = intval($_POST['post_id']);
        $adults = intval($_POST['adults']);
        $children = intval($_POST['children']);
        $infants = intval($_POST['infants'] ?? 0);
        $selected_tier = sanitize_text_field($_POST['tier_key']);
        $date = sanitize_text_field($_POST['start_date']);
        $v_id = intval($_POST['vehicle_id'] ?? 0);

        // Fallback for ages if not passed (though frontend should pass it)
        // For simple matrix we might assume all kids are 4-12
        $child_ages = [];
        if ($children > 0) {
             for($i=0; $i<$children; $i++) $child_ages[] = 8; // Default to 'Kid'
        }

        if ($v_id === 0) {
            $v_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>1, 'fields'=>'ids']);
            $v_id = !empty($v_posts) ? $v_posts[0] : 0;
        }

        $itinerary = get_post_meta($pid, '_tour_itinerary_data', true);
        if (!$itinerary) { wp_send_json_error(['message' => 'Itinerary data missing']); return; }

        $build_plan = function($target_tier) use ($itinerary, $date) {
            $plan = [];
            foreach($itinerary as $day) {
                $raw_data = [
                    'hotel_mid_range' => $day['hotel_mid_range'] ?? 0,
                    'hotel_luxury'    => $day['hotel_luxury'] ?? 0,
                    'hotel_budget'    => $day['hotel_budget'] ?? 0,
                    'activities'      => $day['activities'] ?? []
                ];
                $hid = $day[$target_tier] ?? 0;
                if(is_array($hid)) $hid = $hid[0] ?? 0;
                if ($hid > 0) $raw_data[$target_tier] = $hid;
                
                $plan[] = [
                    'date' => $date,
                    'destination_id' => $day['destination_id'] ?? 0,
                    'raw' => $raw_data
                ];
            }
            return $plan;
        };

        $main_plan = $build_plan($selected_tier);

        $res = CTS_Pricing_Engine::generate_quote([
            'adults' => $adults, 'children' => $children, 'infants' => $infants,
            'vehicle_id' => $v_id, 'itinerary_daily_plan' => $main_plan, 'tier_key' => $selected_tier, 'tour_id' => $pid,
            'child_ages' => $child_ages
        ]);

        wp_send_json_success([
            'total_cost' => number_format($res['total']),
            'adult_cost' => number_format($res['adult_pps']),
            'child_cost' => number_format($res['child_pps'])
        ]);
    }
}

/**
 * 4. CLIENT SAVE QUOTE (Dashboard)
 */
if (!function_exists('cts_client_save_quote')) {
    add_action('wp_ajax_cts_client_save_quote', 'cts_client_save_quote');
    add_action('wp_ajax_nopriv_cts_client_save_quote', 'cts_client_save_quote');

    function cts_client_save_quote() {
        check_ajax_referer('cts_ajax_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'Please login to save.']);

        $uid = get_current_user_id();
        // Sanitization
        $start_date_str = sanitize_text_field($_POST['start_date']);
        $days_count = intval($_POST['days']);
        $adults = intval($_POST['adults']);
        $children = intval($_POST['kids']);
        $selected_vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        $child_ages = isset($_POST['child_ages']) ? array_map('intval', $_POST['child_ages']) : [];

        // Fallback for vehicle
        if ($selected_vehicle_id === 0) {
            $v_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>1, 'fields'=>'ids']);
            $selected_vehicle_id = !empty($v_posts) ? $v_posts[0] : 0;
        }

        $itinerary = isset($_POST['itinerary']) ? $_POST['itinerary'] : [];

        // Run Calculation
        $calc_args = [
            'adults' => $adults, 'children' => $children, 'days' => $days_count,
            'start_date' => $start_date_str, 'vehicle_id' => $selected_vehicle_id,
            'markup' => null, 'itinerary' => $itinerary, 'child_ages' => $child_ages
        ];

        $math = CTS_Calculator::calculate($calc_args);
        
        // Save Quote
        $quote_id = 'CQ-' . strtoupper(substr(md5(uniqid()), 0, 6));
        $client_name = wp_get_current_user()->display_name;
        
        $pdf_link = add_query_arg(['cts_doc_type' => 'client_quote', 'qid' => $quote_id, 'uid' => $uid], home_url('/print-itinerary/'));
        $wa_link = 'https://wa.me/?text=' . urlencode("New Safari Request: $quote_id");

        $new_quote = [
            'id' => $quote_id, 'tour_title' => 'Custom Safari Plan', 'client_name' => $client_name,
            'date' => $start_date_str, 'total' => $math['total'], 'pp_adult' => $math['pp_adult'], 'pp_child' => $math['pp_child'],
            'status' => 'pending', 'created_at' => current_time('timestamp'),
            'rows' => $itinerary, 'days' => $days_count, 'adults' => $adults, 'children' => $children,
            'vehicle_id' => $selected_vehicle_id, 'pdf_link' => $pdf_link, 'wa_link' => $wa_link,
            // Save logic details for future reference
            'rooming_note' => $math['rooming_note'],
            'vehicles_used' => $math['vehicles_used']
        ];

        $existing_quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        array_unshift($existing_quotes, $new_quote);
        update_user_meta($uid, '_cts_saved_quotes', array_slice($existing_quotes, 0, 50));

        $sent = false;
        if(function_exists('cts_send_quote_email_to_client')) {
             $sent = cts_send_quote_email_to_client($quote_id, $uid, $new_quote);
        }

        // ✅ DATA RESPONSE updated to include Rooming & Vehicles
        wp_send_json_success([
            'total' => number_format($math['total']),
            'pp_adult' => number_format($math['pp_adult']),
            'pp_child' => number_format($math['pp_child']),
            'rooming'  => $math['rooming_note'],
            'vehicles' => $math['vehicles_used'],
            'pdf_link' => $pdf_link,
            'quote_id' => $quote_id,
            'email_sent' => $sent,
            'email_message' => $sent ? 'Sent to email' : 'Email failed'
        ]);
    }
}
/* ==========================================================================
   FIXED: HOTEL LOADER (With Last Day Drop-off Logic)
   Paste this into urban-jay-core.php, replacing the previous version
   ========================================================================== */
if (!function_exists('cts_get_front_hotels_fixed')) {
    // Hooks
    remove_action('wp_ajax_cts_get_front_hotels', 'cts_get_front_hotels');
    remove_action('wp_ajax_nopriv_cts_get_front_hotels', 'cts_get_front_hotels');
    add_action('wp_ajax_cts_get_front_hotels', 'cts_get_front_hotels_fixed');
    add_action('wp_ajax_nopriv_cts_get_front_hotels', 'cts_get_front_hotels_fixed');

    function cts_get_front_hotels_fixed() {
        // 1. Security & Data
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_ajax_nonce')) {
            wp_send_json_error(['html' => '']);
        }

        $post_id = intval($_POST['post_id']);
        $tier_key = sanitize_text_field($_POST['tier_key']); // e.g., 'hotel_luxury'
        
        // Convert 'hotel_mid_range' -> 'mid-range' for the taxonomy query
        $tier_slug = str_replace('hotel_', '', $tier_key);
        $tier_slug = str_replace('_', '-', $tier_slug);

        $itinerary = get_post_meta($post_id, '_tour_itinerary_data', true);
        if (!$itinerary || !is_array($itinerary)) {
            wp_send_json_error(['html' => '<p style="font-size:12px; color:red;">No itinerary found.</p>']);
        }

        // 2. Drop-off Options (Last Day)
        $airports = get_posts(['post_type' => 'airport', 'numberposts' => -1, 'post_status' => 'publish']);
        $dropoff_options = '<option value="Hotel / Residence">🏨 Nairobi Hotel / Residence</option>';
        foreach($airports as $a) {
            $dropoff_options .= '<option value="'.esc_attr($a->post_title).'">✈️ '.esc_html($a->post_title).'</option>';
        }

        $last_day_index = array_key_last($itinerary);

        // 3. Group Consecutive Days
        $grouped_itinerary = [];
        $current_group = null;

        foreach ($itinerary as $k => $day) {
            $dest_id = $day['destination_id'] ?? 0;
            
            // Get the default hotel specific to this tier from the backend data
            // This ensures if you picked "Luxury", we try to pre-select the "Luxury" hotel set in the tour builder
            $raw_default = $day[$tier_key] ?? 0;
            $current_tier_default_hid = is_array($raw_default) ? ($raw_default[0]??0) : $raw_default;

            if (!$current_group || $current_group['dest_id'] != $dest_id) {
                if ($current_group) $grouped_itinerary[] = $current_group; 
                
                $current_group = [
                    'dest_id' => $dest_id,
                    'start_day' => $k,
                    'end_day' => $k,
                    'default_hid' => $current_tier_default_hid
                ];
            } else {
                $current_group['end_day'] = $k;
            }
        }
        if ($current_group) $grouped_itinerary[] = $current_group; 

        // 4. Generate HTML
        $html = '<div class="cts-custom-hotels">';
        $html .= '<p style="font-size:10px; font-weight:700; color:#846429; text-transform:uppercase; border-bottom:1px solid #eee; padding-bottom:5px; margin-bottom:10px;">Customize Accommodation:</p>';

        foreach ($grouped_itinerary as $group) {
            $is_last_group = ($group['end_day'] == $last_day_index);
            
            // Logic for Labels
            if ($group['dest_id']) {
                $term = get_term($group['dest_id']);
                $dest_name = ($term && !is_wp_error($term)) ? $term->name : 'Destination';
            } else {
                $dest_name = 'Departure';
            }

            $label = ($group['start_day'] == $group['end_day']) 
                ? "Day {$group['start_day']}: $dest_name" 
                : "Day {$group['start_day']} - {$group['end_day']}: $dest_name";

            $field_name = "custom_hotel_group[{$group['start_day']}_{$group['end_day']}]";

            if ($is_last_group) {
                // LAST DAY: Show Dropoff
                $html .= '<div style="margin-bottom:12px;">';
                $html .= '<label style="font-size:11px; display:block; color:#d35400; font-weight:700; margin-bottom:3px;">🛑 Day '.$group['end_day'].': Drop-off Location</label>';
                $html .= '<select name="custom_dropoff_location" class="cts-input" style="margin:0; padding:6px; font-size:12px; height:auto; background:#fffbf0; border-color:#f39c12;">';
                $html .= '<option value="">-- Select Drop-off --</option>';
                $html .= $dropoff_options;
                $html .= '</select>';
                $html .= '</div>';
            } 
            elseif ($group['dest_id']) {
                // NORMAL DAY: Show Hotels (FILTERED BY TIER)
                
                $args = [
                    'post_type' => 'accommodation',
                    'numberposts' => -1,
                    'tax_query' => [
                        'relation' => 'AND', // Must match BOTH
                        [
                            'taxonomy' => 'destination',
                            'field' => 'term_id',
                            'terms' => $group['dest_id']
                        ],
                        [
                            'taxonomy' => 'accommodation_tier',
                            'field' => 'slug',
                            'terms' => $tier_slug // The Fix: Filter by 'luxury', 'mid-range', etc.
                        ]
                    ],
                    'orderby' => 'title',
                    'order' => 'ASC'
                ];
                
                $hotels = get_posts($args);

                if ($hotels) {
                    $html .= '<div style="margin-bottom:12px;">';
                    $html .= '<label style="font-size:11px; display:block; color:#555; font-weight:600; margin-bottom:3px;">' . esc_html($label) . '</label>';
                    $html .= '<select name="' . esc_attr($field_name) . '" class="cts-input" style="margin:0; padding:6px; font-size:12px; height:auto;">';
                    
                    foreach ($hotels as $h) {
                        $selected = ($h->ID == $group['default_hid']) ? 'selected' : '';
                        $html .= '<option value="' . $h->ID . '" ' . $selected . '>' . esc_html($h->post_title) . '</option>';
                    }
                    
                    $html .= '</select>';
                    $html .= '</div>';
                } else {
                    // Fallback if no hotels exist in that specific tier for this location
                    $html .= '<div style="margin-bottom:12px;">';
                    $html .= '<label style="font-size:11px; display:block; color:#999; margin-bottom:3px;">' . esc_html($label) . '</label>';
                    $html .= '<span style="font-size:11px; color:#d63638; font-style:italic;">No '.esc_html($tier_slug).' options available here.</span>';
                    $html .= '</div>';
                }
            }
        }
        $html .= '</div>';

        wp_send_json_success(['html' => $html]);
    }
}

/* ==========================================================================
   FIXED: CALCULATOR HANDLER (Clean Display - No Price Breakdown Table)
   ========================================================================== */
if (!function_exists('cts_calculate_frontend_price_fixed')) {

    // 1. Remove old hooks
    remove_action('wp_ajax_cts_calculate_frontend_price', 'cts_calculate_frontend_price_fixed');
    remove_action('wp_ajax_nopriv_cts_calculate_frontend_price', 'cts_calculate_frontend_price_fixed');
    remove_action('wp_ajax_cts_calculate_frontend_price', 'cts_calculate_frontend_price');
    remove_action('wp_ajax_nopriv_cts_calculate_frontend_price', 'cts_calculate_frontend_price');

    // 2. Add hooks
    add_action('wp_ajax_cts_calculate_frontend_price', 'cts_calculate_frontend_price_fixed');
    add_action('wp_ajax_nopriv_cts_calculate_frontend_price', 'cts_calculate_frontend_price_fixed');

    function cts_calculate_frontend_price_fixed() {
        ob_start();

        // --- SECURITY ---
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_ajax_nonce')) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Security Error. Reload page.']);
            return;
        }

        // --- TOUR ID ---
        $pid = intval($_POST['tour_id'] ?? 0);
        if (!$pid) $pid = intval($_POST['post_id'] ?? 0); // Fallback
        
        if (!$pid) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Tour ID Missing']);
            return;
        }

        // --- LOAD ENGINE ---
        if (!class_exists('CTS_Calculator')) {
            $file = plugin_dir_path(__FILE__) . 'includes/class-cts-calculator.php';
            if (file_exists($file)) require_once $file;
            
            if (!class_exists('CTS_Calculator')) {
                ob_end_clean();
                wp_send_json_error(['message' => 'Calculator Engine Missing']);
                return;
            }
        }

        // --- GATHER INPUTS ---
        $adults        = intval($_POST['adults'] ?? 1);
        $children      = intval($_POST['children'] ?? 0);
        $selected_tier = sanitize_text_field($_POST['tier_key'] ?? '');
        $date          = sanitize_text_field($_POST['start_date'] ?? '');
        $v_id          = intval($_POST['vehicle_id'] ?? 0);
        $child_ages    = isset($_POST['child_ages']) ? array_map('intval', (array)$_POST['child_ages']) : [];

        // --- CUSTOM HOTELS ---
        $custom_map = [];
        if (isset($_POST['custom_hotel_group']) && is_array($_POST['custom_hotel_group'])) {
            foreach ($_POST['custom_hotel_group'] as $range => $hid) {
                if (strpos($range, '_') !== false) {
                    [$start, $end] = array_map('intval', explode('_', $range));
                    for ($i = $start; $i <= $end; $i++) $custom_map[$i] = intval($hid);
                } else {
                    $custom_map[intval($range)] = intval($hid);
                }
            }
        }

        // --- GET ITINERARY ---
        $itinerary = get_post_meta($pid, '_tour_itinerary_data', true);
        if (empty($itinerary)) $itinerary = get_post_meta($pid, 'tour_itinerary_data', true); // Fallback key
        
        // Handle stringified JSON if needed
        if (is_string($itinerary)) {
            $maybe = json_decode($itinerary, true);
            if (is_array($maybe)) $itinerary = $maybe;
        }

        if (!is_array($itinerary) || empty($itinerary)) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Itinerary Data Missing']);
            return;
        }

        // --- BUILD PLAN ---
        $build_plan = function($target_tier) use ($itinerary, $custom_map, $selected_tier) {
            $plan = [];
            foreach ($itinerary as $k => $day) {
                $hid = 0;
                if ($target_tier === $selected_tier && isset($custom_map[$k])) {
                    $hid = $custom_map[$k];
                } elseif (!empty($day[$target_tier])) {
                    $hid = is_array($day[$target_tier]) ? ($day[$target_tier][0] ?? 0) : $day[$target_tier];
                }
                $plan[] = [
                    'dest' => $day['destination_id'] ?? 0,
                    'hotel' => intval($hid),
                    'activities' => $day['activities'] ?? []
                ];
            }
            return $plan;
        };

        // --- CALCULATE ---
        $main_args = [
            'adults'     => $adults,
            'children'   => $children,
            'child_ages' => $child_ages,
            'days'       => count($itinerary),
            'start_date' => $date,
            'vehicle_id' => $v_id,
            'itinerary'  => $build_plan($selected_tier)
        ];

        try {
            $res = CTS_Calculator::calculate($main_args);
        } catch (Throwable $e) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Error: ' . $e->getMessage()]);
            return;
        }

        // --- MATRIX ---
        $matrix_html = '';
        $tiers_to_check = ['hotel_budget'=>'Budget', 'hotel_mid_range'=>'Mid Range', 'hotel_luxury'=>'Luxury'];
        foreach ($tiers_to_check as $key => $label) {
            if ($key === $selected_tier) continue;
            try {
                $comp_res = CTS_Calculator::calculate(array_merge($main_args, ['itinerary' => $build_plan($key)]));
                $diff = $comp_res['total'] - $res['total'];
                $color = ($diff > 0) ? '#d63638' : '#27ae60';
                $matrix_html .= "<div style='display:flex; justify-content:space-between; padding:5px 0; border-bottom:1px dashed #eee; font-size:11px;'><span>If <strong>$label</strong>:</span><span style='color:$color; font-weight:bold;'>".($diff>0?'+':'-')." $".number_format(abs($diff))."</span></div>";
            } catch (Throwable $e) { continue; }
        }

        // --- GENERATE NOTE (CLEAN VERSION) ---
        $note  = '<div style="background:#f0fdf4; border:1px solid #bbf7d0; padding:12px; border-radius:6px; font-size:12px; color:#166534; margin-top:10px;">';
        
        // 1. Logistics Line (Vehicles & Rooms)
        $note .= '<div style="margin-bottom:8px; border-bottom:1px solid #bbf7d0; padding-bottom:5px;">';
        $note .= '<strong>🚙 Vehicles:</strong> ' . ($res['vehicles_used'] ?? 1) . ' &nbsp;|&nbsp; <strong>🛏 Rooms:</strong> ' . ($res['rooming_summary'] ?? 'Standard');
        $note .= '</div>';

        // 2. Child Breakdown (Only if kids exist)
        if (!empty($child_ages)) {
            $note .= '<div style="margin-top:8px;">';
            $note .= '<strong style="font-size:11px;">Guest Summary:</strong>';
            $note .= '<ul style="margin:5px 0 0 15px; padding:0; font-size:11px; color:#555;">';
            foreach ($child_ages as $age) {
                $age = intval($age);
                if ($age <= 3) {
                    $note .= "<li>Child ($age yrs): <strong style='color:#d35400;'>FREE (FOC)</strong></li>";
                } else {
                    $note .= "<li>Child ($age yrs): Reduced Child Rate</li>";
                }
            }
            $note .= '</ul></div>';
        }

        // 3. Footer Note
        $note .= '<div style="margin-top:8px; font-style:italic; font-size:10px; color:#666; border-top:1px dashed #bbf7d0; padding-top:5px;">* Note: Adults cover full vehicle cost.</div>';
        $note .= '</div>';

        // --- SEND RESPONSE ---
        ob_end_clean();

        wp_send_json_success([
            'total_cost'  => number_format($res['total']),
            'total_raw'   => $res['total'],
            'adult_cost'  => number_format($res['pp_adult']),
            'child_cost'  => number_format($res['pp_child']),
            'matrix_html' => $matrix_html,
            'calc_note'   => $note,
            'console_log' => $res['debug_data'] ?? []
        ]);
    }
}
/* ==========================================================================
   10. CTS CONTROL PANEL (Settings & Configuration)
   ========================================================================== */
function cts_register_settings() {
    register_setting('cts_grp', 'cts_settings');
    register_setting('cts_grp', 'cts_theme_opts'); // Register Theme Options here too
    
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
    $theme = get_option('cts_theme_opts', []);
    $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
    ?>
    <div class="wrap cts-admin-wrapper">
        <h1 class="wp-heading-inline">Custom Tour Booking System</h1>
        <hr class="wp-header-end">

        <style>
            .cts-admin-wrapper { font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; }
            .cts-nav-tabs { border-bottom: 1px solid #c3c4c7; margin-bottom: 20px; display: flex; gap: 5px; flex-wrap: wrap; }
            .cts-nav-tab { text-decoration: none; color: #2c3e50; padding: 10px 20px; background: #e5e5e5; border-radius: 5px 5px 0 0; border: 1px solid #c3c4c7; border-bottom: none; font-weight: 500; transition: 0.2s; display: flex; align-items: center; gap: 8px; }
            .cts-nav-tab.active { background: #fff; border-bottom: 1px solid #fff; margin-bottom: -1px; color: #846429; font-weight: bold; }
            .cts-card { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 25px; max-width: 900px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 20px; }
            .cts-card h3 { margin-top: 0; padding-bottom: 15px; border-bottom: 1px solid #f0f0f1; color: #2c3e50; font-size: 1.2em; display: flex; align-items: center; gap: 10px; }
            .form-table th { width: 220px; color: #555; font-weight: 600; vertical-align: top; }
            .cts-logo-preview { max-width: 150px; max-height: 80px; display: block; margin-top: 10px; border: 1px dashed #ccc; padding: 5px; background: #fafafa; }
            .button-primary { background: #846429 !important; border-color: #846429 !important; transition: 0.3s !important; }
            .button-primary:hover { background: #2c3e50 !important; border-color: #2c3e50 !important; }
            .cts-img-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; margin-top: 15px; }
            .cts-img-item { width: 100%; height: 100px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
            .wp-picker-container { display: inline-block; vertical-align: middle; }
        </style>

        <div class="cts-nav-tabs">
            <a href="?page=cts-settings&tab=general" class="cts-nav-tab <?php echo $tab=='general'?'active':''; ?>"><span class="dashicons dashicons-admin-home"></span> General</a>
            <a href="?page=cts-settings&tab=branding" class="cts-nav-tab <?php echo $tab=='branding'?'active':''; ?>"><span class="dashicons dashicons-art"></span> Branding & Colors</a>
            <a href="?page=cts-settings&tab=inclusions" class="cts-nav-tab <?php echo $tab=='inclusions'?'active':''; ?>"><span class="dashicons dashicons-list-view"></span> Inclusions</a>
            <a href="?page=cts-settings&tab=media" class="cts-nav-tab <?php echo $tab=='media'?'active':''; ?>"><span class="dashicons dashicons-images-alt2"></span> Theme Images</a>
            <a href="?page=cts-settings&tab=finance" class="cts-nav-tab <?php echo $tab=='finance'?'active':''; ?>"><span class="dashicons dashicons-money-alt"></span> Finance</a>
            <a href="?page=cts-settings&tab=promotions" class="cts-nav-tab <?php echo $tab=='promotions'?'active':''; ?>"><span class="dashicons dashicons-megaphone"></span> Popups</a>
            <a href="?page=cts-settings&tab=integrations" class="cts-nav-tab <?php echo $tab=='integrations'?'active':''; ?>"><span class="dashicons dashicons-share"></span> Integrations</a>
        </div>

        <form method="post" action="options.php" enctype="multipart/form-data">
            <?php settings_fields('cts_grp'); ?>

            <div style="display:<?php echo $tab=='general'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Company Identity</h3>
                    <table class="form-table">
                        <tr><th>Company Name</th><td><input type="text" name="cts_settings[company_name]" value="<?php echo esc_attr($opts['company_name'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Tagline / Slogan</th><td><input type="text" name="cts_settings[slogan]" value="<?php echo esc_attr($opts['slogan'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Admin Email</th><td><input type="email" name="cts_settings[email]" value="<?php echo esc_attr($opts['email'] ?? get_option('admin_email')); ?>" class="regular-text"></td></tr>
                        <tr><th>Phone Number</th><td><input type="text" name="cts_settings[phone]" value="<?php echo esc_attr($opts['phone'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Physical Address</th><td><textarea name="cts_settings[address]" rows="3" class="large-text"><?php echo esc_textarea($opts['address'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
                
                <div class="cts-card">
                    <h3>Social Media</h3>
                    <table class="form-table">
                        <tr><th>Facebook URL</th><td><input type="url" name="cts_settings[fb]" value="<?php echo esc_attr($opts['fb'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Instagram URL</th><td><input type="url" name="cts_settings[ig]" value="<?php echo esc_attr($opts['ig'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>TripAdvisor URL</th><td><input type="url" name="cts_settings[tripadvisor]" value="<?php echo esc_attr($opts['tripadvisor'] ?? ''); ?>" class="regular-text"></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='branding'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Logos</h3>
                    <table class="form-table">
                        <tr>
                            <th>Company Logo</th>
                            <td>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <input type="text" name="cts_settings[logo]" id="cts_logo_url" value="<?php echo esc_attr($opts['logo'] ?? ''); ?>" class="regular-text">
                                    <button type="button" class="button cts-upload-btn" data-target="cts_logo_url">Select</button>
                                </div>
                                <img src="<?php echo esc_url($opts['logo'] ?? ''); ?>" class="cts-logo-preview" id="cts_logo_preview" style="<?php echo empty($opts['logo']) ? 'display:none;' : ''; ?>">
                            </td>
                        </tr>
                        <tr>
                            <th>Favicon</th>
                            <td>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <input type="text" name="cts_theme_opts[favicon_url]" id="cts_favicon_url" value="<?php echo esc_attr($theme['favicon_url'] ?? ''); ?>" class="regular-text">
                                    <button type="button" class="button cts-upload-btn" data-target="cts_favicon_url">Select</button>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="cts-card">
                    <h3>Style & Typography (RESTORED)</h3>
                    <table class="form-table">
                        <tr><th>Primary Color</th><td><input type="text" name="cts_theme_opts[primary_color]" value="<?php echo esc_attr($theme['primary_color'] ?? '#846429'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Secondary Color</th><td><input type="text" name="cts_theme_opts[sec_color]" value="<?php echo esc_attr($theme['sec_color'] ?? '#2c3e50'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Gradient Start</th><td><input type="text" name="cts_theme_opts[grad_start]" value="<?php echo esc_attr($theme['grad_start'] ?? '#846429'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Gradient End</th><td><input type="text" name="cts_theme_opts[grad_end]" value="<?php echo esc_attr($theme['grad_end'] ?? '#a37b3b'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Link Color</th><td><input type="text" name="cts_theme_opts[link_color]" value="<?php echo esc_attr($theme['link_color'] ?? '#846429'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Heading Color</th><td><input type="text" name="cts_theme_opts[head_color]" value="<?php echo esc_attr($theme['head_color'] ?? '#2c3e50'); ?>" class="cts-color-field"></td></tr>
                        <tr><th>Heading Font</th><td>
                            <select name="cts_theme_opts[heading_font]">
                                <?php $fonts = ['Playfair Display', 'Merriweather', 'Oswald', 'Roboto Slab', 'Montserrat'];
                                foreach($fonts as $f) echo '<option value="'.$f.'" '.selected($theme['heading_font']??'Playfair Display', $f, false).'>'.$f.'</option>'; ?>
                            </select>
                        </td></tr>
                        <tr><th>Heading Size (H1)</th><td><input type="text" name="cts_theme_opts[h1_size]" value="<?php echo esc_attr($theme['h1_size'] ?? '32px'); ?>" class="small-text"></td></tr>
                        <tr><th>Body Font</th><td>
                            <select name="cts_theme_opts[body_font]">
                                <?php $b_fonts = ['Lato', 'Open Sans', 'Roboto', 'Helvetica Neue', 'Poppins'];
                                foreach($b_fonts as $f) echo '<option value="'.$f.'" '.selected($theme['body_font']??'Lato', $f, false).'>'.$f.'</option>'; ?>
                            </select>
                        </td></tr>
                        <tr><th>Body Size</th><td><input type="text" name="cts_theme_opts[body_size]" value="<?php echo esc_attr($theme['body_size'] ?? '16px'); ?>" class="small-text"></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='inclusions'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Standard Lists</h3>
                    <table class="form-table">
                        <tr><th>Inclusions</th><td><textarea name="cts_settings[std_inclusions]" rows="6" class="large-text"><?php echo esc_textarea($opts['std_inclusions'] ?? ''); ?></textarea></td></tr>
                        <tr><th>Exclusions</th><td><textarea name="cts_settings[std_exclusions]" rows="6" class="large-text"><?php echo esc_textarea($opts['std_exclusions'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='media'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Global Cover Image Pool</h3>
                    <input type="hidden" name="cts_settings[theme_pool_ids]" id="theme_pool_ids" value="<?php echo esc_attr($opts['theme_pool_ids'] ?? ''); ?>">
                    <div class="cts-img-grid" id="pool_preview">
                        <?php 
                        $ids = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
                        foreach($ids as $id) { if($id) echo wp_get_attachment_image($id, 'thumbnail', false, ['class'=>'cts-img-item']); }
                        ?>
                    </div>
                    <div style="margin-top:15px;">
                        <button type="button" class="button button-primary" id="btn_manage_pool">+ Manage Pool Images</button>
                        <button type="button" class="button" onclick="jQuery('#theme_pool_ids').val(''); jQuery('#pool_preview').empty();">Clear All</button>
                    </div>
                </div>
            </div>

            <div style="display:<?php echo $tab=='finance'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Financial & PesaPal</h3>
                    <table class="form-table">
                        <tr><th>Currency Symbol</th><td><input type="text" name="cts_settings[currency_symbol]" value="<?php echo esc_attr($opts['currency_symbol'] ?? '$'); ?>" class="small-text"></td></tr>
                        <tr><th>Default Markup (%)</th><td><input type="number" name="cts_settings[comm]" value="<?php echo esc_attr($opts['comm'] ?? '12'); ?>" step="0.1" class="small-text"></td></tr>
                        <tr><th>PesaPal Environment</th><td>
                            <select name="cts_settings[pesapal_env]">
                                <option value="sandbox" <?php selected($opts['pesapal_env']??'sandbox','sandbox'); ?>>Sandbox</option>
                                <option value="live" <?php selected($opts['pesapal_env']??'sandbox','live'); ?>>Live</option>
                            </select>
                        </td></tr>
                        <tr><th>PesaPal Key</th><td><input type="text" name="cts_settings[pesapal_key]" value="<?php echo esc_attr($opts['pesapal_key']??''); ?>" class="regular-text"></td></tr>
                        <tr><th>PesaPal Secret</th><td><input type="password" name="cts_settings[pesapal_secret]" value="<?php echo esc_attr($opts['pesapal_secret']??''); ?>" class="regular-text"></td></tr>
                        <tr>
                            <th>IPN ID</th>
                            <td>
                                <input type="text" name="cts_settings[pesapal_ipn_id]" value="<?php echo esc_attr($opts['pesapal_ipn_id']??''); ?>" class="regular-text">
                                <a href="#" id="cts_reg_ipn" style="margin-left:10px;">Register IPN</a><span id="cts_ipn_msg"></span>
                            </td>
                        </tr>
                        <tr><th>Bank Account Details</th><td><textarea name="cts_settings[pay_details]" rows="5" class="large-text"><?php echo esc_textarea($opts['pay_details'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
                <div class="cts-card">
                    <h3>Legal & Policies</h3>
                    <table class="form-table">
                        <tr><th>Payment Terms</th><td><textarea name="cts_settings[pay_terms]" rows="4" class="large-text"><?php echo esc_textarea($opts['pay_terms'] ?? ''); ?></textarea></td></tr>
                        <tr><th>Cancellation Policy</th><td><textarea name="cts_settings[cancel_policy]" rows="4" class="large-text"><?php echo esc_textarea($opts['cancel_policy'] ?? ''); ?></textarea></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='promotions'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>Dashboard Promotional Popup</h3>
                    <table class="form-table">
                        <tr><th>Enable Popup</th><td><input type="checkbox" name="cts_settings[promo_active]" value="1" <?php checked($opts['promo_active'] ?? 0, 1); ?>></td></tr>
                        <tr><th>Popup Title</th><td><input type="text" name="cts_settings[promo_title]" value="<?php echo esc_attr($opts['promo_title'] ?? 'Special Safari Offer!'); ?>" class="regular-text"></td></tr>
                        <tr><th>Promo Image</th><td>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <input type="text" name="cts_settings[promo_img]" id="promo_img_url" value="<?php echo esc_attr($opts['promo_img'] ?? ''); ?>" class="regular-text">
                                <button type="button" class="button cts-upload-btn" data-target="promo_img_url">Select Image</button>
                            </div>
                        </td></tr>
                        <tr><th>Message</th><td><textarea name="cts_settings[promo_msg]" rows="5" class="large-text"><?php echo esc_textarea($opts['promo_msg'] ?? ''); ?></textarea></td></tr>
                        <tr><th>Button Text</th><td><input type="text" name="cts_settings[promo_btn_text]" value="<?php echo esc_attr($opts['promo_btn_text'] ?? 'View Offer'); ?>" class="regular-text"></td></tr>
                        <tr><th>Button Link</th><td><input type="url" name="cts_settings[promo_link]" value="<?php echo esc_attr($opts['promo_link'] ?? ''); ?>" class="regular-text"></td></tr>
                    </table>
                </div>
            </div>

            <div style="display:<?php echo $tab=='integrations'?'block':'none'; ?>;">
                <div class="cts-card">
                    <h3>WhatsApp (Twilio)</h3>
                    <table class="form-table">
                        <tr><th>Account SID</th><td><input type="text" name="cts_settings[twilio_sid]" value="<?php echo esc_attr($opts['twilio_sid'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Auth Token</th><td><input type="password" name="cts_settings[twilio_token]" value="<?php echo esc_attr($opts['twilio_token'] ?? ''); ?>" class="regular-text"></td></tr>
                        <tr><th>Sender Number</th><td><input type="text" name="cts_settings[twilio_phone]" value="<?php echo esc_attr($opts['twilio_phone'] ?? ''); ?>" class="regular-text" placeholder="+1..."></td></tr>
                    </table>
                </div>
            </div>

            <p class="submit">
                <input type="submit" name="submit" id="submit" class="button button-primary button-hero" value="Save All Changes">
            </p>
        </form>
    </div>

    <script>
    jQuery(document).ready(function($){
        if($.isFunction($.fn.wpColorPicker)) { $('.cts-color-field').wpColorPicker(); }

        $('.cts-upload-btn').click(function(e) {
            e.preventDefault();
            var btn = $(this), target = $('#' + btn.data('target'));
            var frame = wp.media({title: 'Select Image', multiple: false}).on('select', function(){
                var url = frame.state().get('selection').first().toJSON().url;
                target.val(url);
                if(btn.data('target') == 'cts_logo_url') { $('#cts_logo_preview').attr('src', url).show(); }
            }).open();
        });

        $('#btn_manage_pool').click(function(e){
            e.preventDefault();
            var frame = wp.media({title: 'Select Theme Images', multiple: true, library: {type: 'image'}}).on('select', function(){
                var ids = []; $('#pool_preview').empty();
                frame.state().get('selection').map(function(att){
                    att = att.toJSON(); ids.push(att.id);
                    $('#pool_preview').append('<img src="'+att.sizes.thumbnail.url+'" class="cts-img-item">');
                });
                $('#theme_pool_ids').val(ids.join(','));
            }).open();
        });

        $('#cts_reg_ipn').click(function(e){
            e.preventDefault();
            $(this).text('Registering...');
            $.post(ajaxurl, {action:'cts_register_pesapal_ipn'}, function(res){
                if(res.success) { 
                    $('input[name="cts_settings[pesapal_ipn_id]"]').val(res.data.ipn_id); 
                    $('#cts_ipn_msg').css('color','green').text(' Success!');
                } else {
                    $('#cts_ipn_msg').css('color','red').text(' Error: ' + res.data.message);
                }
                $('#cts_reg_ipn').text('Register IPN');
            });
        });
    });
    </script>
    <?php
}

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
            // ✅ Support client quote printing (qid/uid)
            if (isset($_GET['qid'])) $_GET['qid'] = sanitize_text_field($_GET['qid']);
            if (isset($_GET['uid'])) $_GET['uid'] = intval($_GET['uid']);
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
            $st = strtolower(trim($q['status'] ?? 'pending'));

            if (in_array($st, ['pending','negotiation'], true)) {
                $negotiations[] = $q;
            } elseif (in_array($st, ['confirmed','invoice_pending'], true)) {
                $invoices_pending[] = $q;
            } elseif (strpos($st, 'paid') !== false) {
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
    // ✅ Destinations for Plan a Safari dropdown (needed by inline JS later)
    $dests_terms = get_terms([
        'taxonomy'   => 'destination',
        'hide_empty' => false,
    ]);

    $dests = [];
    if (!is_wp_error($dests_terms) && !empty($dests_terms)) {
        foreach ($dests_terms as $t) {
            $dests[] = ['term_id' => (int)$t->term_id, 'name' => $t->name];
        }
    }
    // --- FIX: Fetch Vehicles & Airports for Dashboard ---
    $vehicles_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1, 'post_status'=>'publish']);
    
    $airports_posts = get_posts(['post_type'=>'airport', 'numberposts'=>-1, 'post_status'=>'publish']);
    $airport_list = [];
    foreach($airports_posts as $ap) {
        // We use the Post Title as the name
        $airport_list[] = ['id' => $ap->post_title, 'name' => $ap->post_title]; 
    }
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

/* ✅ EMAIL BUTTONS & NOTIFICATIONS */
.btn-email{background:#3498db!important;color:#fff!important}
.btn-email:hover{background:#2980b9!important;transform:translateY(-2px)!important}
.btn-email-resend{background:#2ecc71!important;color:#fff!important}
.btn-email-resend:hover{background:#27ae60!important;transform:translateY(-2px)!important}
.cts-email-notice{animation:slideInRight .3s ease}
.cts-email-success{animation:slideInRight .3s ease;border-left:5px solid #27ae60}
.cts-email-warning{animation:slideInRight .3s ease;border-left:5px solid #f39c12}
@keyframes slideInRight{from{opacity:0;transform:translateX(30px)}to{opacity:1;transform:translateX(0)}}
.email-status{font-size:10px;padding:2px 8px;border-radius:10px;display:inline-flex;align-items:center;gap:4px}
.email-status.sent{background:#d5f4e6;color:#27ae60}
.email-status.pending{background:#fef9e7;color:#f39c12}
.email-timestamp{font-size:10px;color:#7f8c8d;font-style:italic;margin-left:5px}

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
  /* ===============================
   ACTION BUTTONS – ESTIMATE AREA
================================ */

.live-support-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 22px;
    font-size: 14px;
    font-weight: 700;
    border-radius: 999px;
    text-decoration: none;
    cursor: pointer;
    letter-spacing: .3px;
    transition: all .25s ease;
    box-shadow: 0 6px 18px rgba(0,0,0,.08);
    border: none;
}

.live-support-btn span.dashicons {
    font-size: 18px;
}

/* Print */
.btn-print {
    background: linear-gradient(135deg, #2c3e50, #34495e);
    color: #fff;
}

.btn-print:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 24px rgba(44,62,80,.35);
}

/* WhatsApp */
.btn-whatsapp {
    background: linear-gradient(135deg, #25D366, #1EBE5D);
    color: #fff;
}

.btn-whatsapp:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 24px rgba(37,211,102,.35);
}

/* Optional: disabled look (if you disable before calculation) */
.live-support-btn.disabled,
.live-support-btn[aria-disabled="true"] {
    opacity: .6;
    pointer-events: none;
    box-shadow: none;
}
.estimate-action-row {
    display: flex;
    justify-content: center;
    gap: 14px;
    margin-top: 18px;
    flex-wrap: wrap;
}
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
                    <span class="dashicons dashicons-airplane"></span> 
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

<div id="dashboard" class="cts-tab-content <?php echo $is_approved ? 'active' : ''; ?>">
                <?php if($is_approved): ?>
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
                    
                    <div class="cts-transfer-section">
                        <div class="cts-transfer-header">
                            <h3 class="cts-transfer-title">
                                <span class="dashicons dashicons-update"></span> Recent Activity
                            </h3>
                            <p class="section-subtitle">Your latest safari interactions and updates</p>
                        </div>
                        
                        <?php 
                        if ($all_quotes && is_array($all_quotes)) {
                            // Sort by created_at desc (Newest First)
                            usort($all_quotes, function($a, $b) {
                                $t1 = isset($a['created_at']) ? $a['created_at'] : 0;
                                $t2 = isset($b['created_at']) ? $b['created_at'] : 0;
                                return $t2 - $t1;
                            });

                            // Slice top 3
                            $recent = array_slice($all_quotes, 0, 3);
                        ?>
                            <div class="quote-grid">
                                <?php foreach($recent as $index => $quote): ?>
                                    <?php cts_render_quote_card_real_time($quote, $index); ?>
                                <?php endforeach; ?>
                            </div>

                        <?php } else { ?>

                            <div class="cts-no-rates">
                                <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--text-light); display:block; margin-bottom:20px;"></span>
                                <h4 style="color:var(--text-dark); margin-bottom:10px;">No Safari Activity Yet</h4>
                                <p style="color:var(--text-light); max-width:400px; margin:0 auto;">Start by exploring our safari packages and creating your first quote!</p>
                                <a href="<?php echo home_url('/tours/'); ?>" class="btn-print" style="display:inline-flex; text-decoration:none; margin-top:15px;">
                                    <span class="dashicons dashicons-external"></span> Browse Safari Packages
                                </a>
                            </div>

                        <?php } ?>
                    </div>
                    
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
                                    <td class="cts-route-cost">KSH <?php echo number_format(floatval($route['cost'] ?? '0')); ?></td>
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
                            <div class="form-group">
                                <label>Vehicle</label>
                                <select id="cq_vehicle" name="vehicle_id" class="cts-input">
                                    <?php foreach($vehicles_posts as $v): ?>
                                        <option value="<?php echo esc_attr($v->ID); ?>"><?php echo esc_html($v->post_title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div id="child-ages-container" style="display:none; background:#fff3cd; padding:15px; border-radius:8px; margin-bottom:20px;">
                            <label style="display:block; margin-bottom:10px; font-weight:bold; color:#856404;">Enter Ages for Children:</label>
                            <div id="child-ages-inputs" style="display:flex; gap:10px; flex-wrap:wrap;"></div>
                        </div>

                        <div class="itinerary-builder-wrapper">
                            <h4 style="margin:25px 0 15px; border-bottom:2px solid #eee; padding-bottom:10px;">Daily Itinerary & Activities</h4>
                            <div id="client-itinerary-rows"></div>
                        </div>

                        <div class="form-footer">
    <div id="cq_loading" style="display:none;">
        <span class="dashicons dashicons-update spin-icon"></span>
        <span>Calculating Estimate...</span>
    </div>
    
    <button type="submit" class="button-hero">
        <span>GET COST ESTIMATE</span>
        <span class="dashicons dashicons-arrow-right-alt2"></span>
    </button>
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
                            <div style="background:#fff; padding:15px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px; font-size:13px; color:#475569;">
        <div style="display:flex; justify-content:space-between; border-bottom:1px dashed #cbd5e1; padding-bottom:8px; margin-bottom:8px;">
            <span><strong>Vehicles:</strong> <span id="disp_vehicles">1</span> (7 Seater)</span>
            <span><strong>Rooms:</strong> <span id="disp_rooming">-</span></span>
        </div>
        
        <p style="margin:0 0 5px 0; color:#d97706;">
            <strong>NB:</strong> Transport fee is catered by adults unless advised otherwise (Family Rate).
        </p>
        <p style="margin:0; color:#16a34a;">
            <strong>Note:</strong> Children 0-3 years are Free of Charge (FOC).
        </p>
    </div>
                            <div class="estimate-action-row">
                                <div style="text-align:center; display:flex; gap:10px; justify-content:center;">
                                    <a href="#" id="cq_pdf_btn" target="_blank" class="live-support-btn btn-print">
                                        <span class="dashicons dashicons-printer"></span>
                                        Print Itinerary
                                    </a>

                                    <a href="#" id="cq_wa_btn" target="_blank" class="live-support-btn btn-whatsapp">
                                        <span class="dashicons dashicons-whatsapp"></span>
                                        Share on WhatsApp
                                    </a>
                                </div>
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
/* Centered Layout */
.form-footer {
    display: flex;
    flex-direction: column; /* Stack loading text above button */
    align-items: center;    /* Center horizontally */
    justify-content: center;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f1f1f1;
}

/* Modern Hero Button */
.button-hero {
    background: linear-gradient(135deg, #846429, #a37b3b); /* Gold Gradient */
    color: #ffffff;
    border: none;
    padding: 16px 40px; /* Larger, clickable area */
    font-size: 16px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-radius: 50px; /* Modern Pill Shape */
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(132, 100, 41, 0.25); /* Soft Shadow */
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    min-width: 260px; /* Ensure consistent width */
}

/* Hover Effect */
.button-hero:hover {
    background: linear-gradient(135deg, #2c3e50, #34495e); /* Dark Blue transition */
    transform: translateY(-2px); /* Slight lift */
    box-shadow: 0 10px 25px rgba(44, 62, 80, 0.3);
}

/* Active/Click Effect */
.button-hero:active {
    transform: translateY(1px);
    box-shadow: 0 2px 10px rgba(44, 62, 80, 0.2);
}

/* Loading Container Styling */
#cq_loading {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 600;
    color: #846429;
    background: #fffcf5;
    padding: 10px 25px;
    border-radius: 30px;
    border: 1px solid #e0d0b0;
    animation: fadeIn 0.4s ease; /* Smooth entry */
}

/* Spinner Animation */
.spin-icon {
    font-size: 20px;
    width: 20px;
    height: 20px;
    color: #846429;
    animation: cts-spin 1s linear infinite; /* The actual rotation */
}

/* Keyframes for Rotation */
@keyframes cts-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Keyframes for Fade In */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-5px); }
    to { opacity: 1; transform: translateY(0); }
}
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
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:20px;margin-bottom:30px}
.cts-input{width:100%;padding:12px 15px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;color:#334155;background:#fff;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.05);appearance:none}
.cts-input:focus{border-color:#846429;box-shadow:0 0 0 3px rgba(132,100,41,.15);outline:none}

/* ITINERARY ROWS (RESPONSIVE) */
.itinerary-row{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:15px;margin-bottom:15px;display:flex;align-items:center;gap:15px;transition:.2s}
.itinerary-row:hover{border-color:#cbd5e1;background:#fff}
.day-label{background:#2c3e50;color:#fff;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:700;white-space:nowrap;min-width:60px;text-align:center}
.row-inputs{display:grid;grid-template-columns:1fr 1fr;gap:15px;flex:1}
.input-wrap label{display:block;font-size:11px;text-transform:uppercase;color:#64748b;font-weight:700;margin-bottom:4px}

/* MOBILE FIXES */
@media (max-width:768px){
  .form-grid{grid-template-columns:1fr 1fr}
  .itinerary-row{flex-direction:column;align-items:flex-start;padding:20px}
  .row-inputs{width:100%;grid-template-columns:1fr;gap:10px}
  .button-hero{width:100%!important}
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
        const urlParams = new URLSearchParams(window.location.search);
        const editQuoteId = urlParams.get('edit_quote');

        if(editQuoteId) {
            // 1. Switch to the 'Plan a Safari' tab automatically
            $('.nav-link').removeClass('active');
            // Assuming the 2nd link is Plan Safari based on your menu order
            $('.nav-link').eq(1).addClass('active'); 
            $('.cts-tab-content').removeClass('active');
            $('#plan_safari').addClass('active');

            // 2. Fetch Data
            $.post(cts_vars.ajax_url, {
                action: 'cts_get_quote_for_edit',
                quote_id: editQuoteId,
                nonce: cts_vars.nonce
            }, function(res) {
                if(res.success) {
                    var q = res.data;

                    // 3. Populate Basic Fields
                    $('#cq_start').val(q.date);
                    $('#cq_days').val(q.days);
                    $('#cq_adults').val(q.adults);
                    $('#cq_kids').val(q.children);
                    
                    // Trigger change events to update UI (like child age boxes)
                    $('#cq_kids').trigger('change'); 

                    // 4. Render the Rows (Wait for drop-downs to initialize)
                    // Force a re-render based on the new 'days' value
                    $('#cq_days').trigger('change'); 

                    // 5. Populate Itinerary Rows (Delayed slightly to allow DOM build)
                    setTimeout(function(){
                        if(q.rows && q.rows.length > 0) {
                            q.rows.forEach(function(row, index) {
                                var dayNum = index + 1; 
                                var $row = $('.itinerary-row').eq(index);
                                
                                if($row.length) {
                                    // Set Destination
                                    $row.find('.dest-select').val(row.destination_id).trigger('change');
                                    
                                    // Store saved hotel/activities to be picked up by the change handler
                                    var hotelKey = Object.keys(row).find(k => k.startsWith('hotel_')) || 'hotel';
                                    $row.data('savedHotel', row[hotelKey]);
                                    
                                    // Convert activity IDs to strings for comparison
                                    if(row.activities) {
                                        var acts = Array.isArray(row.activities) ? row.activities : [row.activities];
                                        $row.data('savedActs', acts.map(String));
                                    }

                                    // Set Dropoff (if last day)
                                    if(row.dropoff_airport_id) {
                                        $row.find('.dropoff-select').val(row.dropoff_airport_id);
                                    }
                                }
                            });
                            
                            // Second pass: After destinations trigger hotel loads, set the values
                            setTimeout(function(){
                                $('.itinerary-row').each(function(index){
                                    var $row = $(this);
                                    var savedHotel = $row.data('savedHotel');
                                    var savedActs = $row.data('savedActs');
                                    
                                    if(savedHotel) {
                                        $row.find('.hotel-select').val(savedHotel);
                                    }
                                    
                                    if(savedActs) {
                                        $row.find('input[type="checkbox"]').each(function(){
                                            if(savedActs.includes($(this).val())) {
                                                $(this).prop('checked', true);
                                            }
                                        });
                                    }
                                });
                            }, 1500); 
                        }
                    }, 500); 
                    
                    // Scroll to top
                    $('html, body').animate({ scrollTop: $("#client-quote-form").offset().top - 100 }, 500);
                }
            });
        }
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

   // ✅ EMAIL FUNCTIONS (FIXED SCOPE + NO JS BREAKS)

// Email sending function
window.ctsSendQuoteEmail = function(quoteId) {

    var btn = jQuery('.btn-email[data-qid="' + quoteId + '"]');
    var originalText = btn.length ? btn.html() : '';

    if (btn.length) {
        btn.html('<span class="dashicons dashicons-update" style="animation:spin 1s linear infinite;"></span> Sending...')
           .prop('disabled', true);
    }

    // Add spinner CSS once
    if (!jQuery('#spin-css').length) {
        jQuery('head').append('<style id="spin-css">@keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}</style>');
    }

    jQuery.post(cts_vars.ajax_url, {
        action: 'cts_send_quote_email',
        quote_id: quoteId,
        nonce: cts_vars.nonce
    })
.done(function(res) {
        if (res && res.success) {

            // --- NEW CODE START: Update UI Immediately ---
            var cardContent = btn.closest('.cts-quote-content');
            
            // 1. Remove any old status to prevent duplicates
            cardContent.find('.cts-email-sent-msg').remove();

            // 2. Create the HTML for the timestamp (Matches your PHP render style)
            var timeHtml = '<div class="cts-email-sent-msg" style="font-size: 10px; color: #27ae60; margin-top: 5px; display: flex; align-items: center; gap: 5px;">' +
                           '<span class="dashicons dashicons-email" style="font-size: 12px;"></span>' +
                           'Sent ' + res.data.timestamp + 
                           '</div>';

            // 3. Insert it BEFORE the action buttons container
            cardContent.find('.cts-quote-actions').before(timeHtml);
            // --- NEW CODE END ---

            // Show popup notification
            jQuery('<div class="cts-email-notice cts-email-success" style="position:fixed; top:20px; right:20px; background:#2ecc71; color:#fff; padding:15px 20px; border-radius:6px; z-index:9999; box-shadow:0 4px 12px rgba(0,0,0,0.15);">'
                + '<span class="dashicons dashicons-yes" style="margin-right:8px;"></span>'
                + (res.data && res.data.message ? res.data.message : 'Email sent!')
                + '</div>')
                .appendTo('body')
                .hide()
                .fadeIn(200);

            setTimeout(function() {
                jQuery('.cts-email-notice').fadeOut(200, function(){ jQuery(this).remove(); });
            }, 5000);

            if (btn.length) {
                // Change button style to look like "Resend"
                btn.removeClass('btn-email').addClass('btn-quote btn-email btn-email-resend');
                btn.html('<span class="dashicons dashicons-email-alt"></span> Resend');
                btn.prop('disabled', false); // Re-enable so they can click again if needed
            }

            // Optional refresh to update email_sent flag in UI
            setTimeout(function(){ window.location.reload(); }, 1200);

        } else {
            var msg = (res && res.data && res.data.message) ? res.data.message : 'Email failed.';
            alert(msg);
            if (btn.length) btn.html(originalText).prop('disabled', false);
        }
    })
    .fail(function(xhr) {
        console.log('AJAX FAILED:', xhr.status, xhr.responseText);
        alert('Network error: ' + xhr.status + '. Check console for details.');
        if (btn.length) btn.html(originalText).prop('disabled', false);
    });
};

// Email resend function
window.ctsResendQuoteEmail = function(quoteId) {
    if (confirm('Resend this quote to your email?')) {
        window.ctsSendQuoteEmail(quoteId);
    }
};

// Auto-show email success after quote creation
window.ctsShowEmailSuccess = function(quoteId, emailSent, emailMessage) {

    // remove older popups to avoid stacking
    jQuery('.cts-email-success, .cts-email-warning').remove();

    if (emailSent) {
        jQuery('<div class="cts-email-success" style="position:fixed; top:20px; right:20px; background:#2ecc71; color:white; padding:20px 25px; border-radius:8px; z-index:9999; box-shadow:0 6px 20px rgba(0,0,0,0.15); max-width:400px;">'
            + '<h4 style="margin:0 0 8px 0; display:flex; align-items:center; gap:10px;">'
            + '<span class="dashicons dashicons-yes-alt"></span> Quote Saved & Emailed!'
            + '</h4>'
            + '<p style="margin:0; font-size:14px; opacity:0.9;">' + (emailMessage || 'A copy has been sent to your email.') + '</p>'
            + (quoteId ? '<div style="margin-top:10px; font-size:12px; opacity:0.8;">Quote ID: ' + quoteId + '</div>' : '')
            + '</div>').appendTo('body').hide().fadeIn(200);

        setTimeout(function() {
            jQuery('.cts-email-success').fadeOut(200, function(){ jQuery(this).remove(); });
        }, 7000);

    } else if (emailMessage) {
        jQuery('<div class="cts-email-warning" style="position:fixed; top:20px; right:20px; background:#f39c12; color:white; padding:20px 25px; border-radius:8px; z-index:9999; box-shadow:0 6px 20px rgba(0,0,0,0.15); max-width:400px;">'
            + '<h4 style="margin:0 0 8px 0; display:flex; align-items:center; gap:10px;">'
            + '<span class="dashicons dashicons-warning"></span> Quote Saved'
            + '</h4>'
            + '<p style="margin:0; font-size:14px; opacity:0.9;">' + emailMessage + '</p>'
            + '</div>').appendTo('body').hide().fadeIn(200);

        setTimeout(function() {
            jQuery('.cts-email-warning').fadeOut(200, function(){ jQuery(this).remove(); });
        }, 5000);
    }
};
// 1. Pass PHP Data to JS directly (Fixes connection issues)
    var ctsDests = <?php echo wp_json_encode($dests); ?> || [];
    var ctsAirports = <?php echo wp_json_encode($airport_list); ?> || [];

    jQuery(document).ready(function($){
        
        // OPTIMIZATION: Build dropdown strings ONCE (Prevents freezing)
        var dOpts = '<option value="">-- Select Destination --</option>';
        if(ctsDests) {
            ctsDests.forEach(function(d){ 
                dOpts += '<option value="' + d.term_id + '">' + d.name + '</option>'; 
            });
        }

        var aOpts = '<option value="">-- Select Drop Off Airport --</option>';
        aOpts += '<option value="Nairobi Hotel">🏨 Nairobi Hotel / Residence</option>';
        if(ctsAirports && ctsAirports.length){
            ctsAirports.forEach(function(a){
                // Use ID if available, else Name
                var val = a.id ? a.id : a.name;
                aOpts += '<option value="' + val + '">✈️ ' + a.name + '</option>';
            });
        }
        aOpts += '<option value="other">Other (Specify)</option>';

        // 2. Render Daily Rows (Optimized)
        function renderRows() {
            var days = parseInt($('#cq_days').val()) || 1;
            
            // FIX: Safety Cap to prevent browser freeze
            if(days > 60) { days = 60; $('#cq_days').val(60); }

            var rowsArray = [];

            for(var i=1; i<=days; i++) {
                var isLast = (i === days);
                
                var rowHtml = 
                '<div class="itinerary-row" style="background:#fff; border:1px solid #ddd; padding:15px; margin-bottom:15px; border-radius:8px;">' +
                    '<div style="font-weight:bold; margin-bottom:10px; color:#2c3e50;">Day ' + i + '</div>' +
                    '<div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">' +
                        '<div>' +
                            '<label style="font-size:11px; font-weight:bold; color:#666;">DESTINATION</label>' +
                            '<select class="cts-input dest-select" name="days[' + i + '][dest]" required>' + dOpts + '</select>' +
                        '</div>' +
                        
                        (isLast ? 
                        '<div>' +
                            '<label style="font-size:11px; font-weight:bold; color:#666;">DROP OFF</label>' +
                            '<select class="cts-input dropoff-select" name="days[' + i + '][dropoff]" required>' + aOpts + '</select>' +
                            '<input type="text" class="cts-input dropoff-other" name="days[' + i + '][dropoff_other]" placeholder="Type drop-off place" style="margin-top:10px; display:none;">' +
                        '</div>' 
                        : 
                        '<div>' +
                            '<label style="font-size:11px; font-weight:bold; color:#666;">ACCOMMODATION</label>' +
                            '<select class="cts-input hotel-select" name="days[' + i + '][hotel]" required disabled>' +
                                '<option>Select Dest First</option>' +
                            '</select>' +
                        '</div>') +
                        
                    '</div>' +
                    '<div class="activities-wrapper" style="margin-top:10px; padding-top:10px; border-top:1px dashed #eee;">' +
                        '<label style="font-size:11px; font-weight:bold; color:#666;">AVAILABLE ACTIVITIES (Select Multiple)</label>' +
                        '<div class="activities-checkboxes" style="display:flex; flex-wrap:wrap; gap:10px; margin-top:5px; font-size:13px; color:#555;">' +
                            '<em style="color:#999;">Select a destination to see activities...</em>' +
                        '</div>' +
                    '</div>' +
                '</div>';
                
                rowsArray.push(rowHtml);
            }
            
            // Single DOM Update (Much Faster)
            $('#client-itinerary-rows').html(rowsArray.join(''));
        }

        // Initialize Events (Use .off() to prevent duplicate triggers)
        $('#cq_days').off('change').on('change', renderRows);
        
        // Show text field if drop-off = Other
        $(document).off('change', '.dropoff-select').on('change', '.dropoff-select', function(){
            var row = $(this).closest('.itinerary-row');
            var other = row.find('.dropoff-other');
            if($(this).val() === 'other') other.show().prop('required', true);
            else other.hide().prop('required', false).val('');
        });

        // Child Ages Logic
        $('#cq_kids').off('change keyup').on('change keyup', function(){
            var count = parseInt($(this).val()) || 0;
            var box = $('#child-ages-container');
            var inputs = $('#child-ages-inputs');
            
            // Limit child inputs to prevent UI freeze
            if(count > 10) { count = 10; $(this).val(10); }

            inputs.html('');
            if(count > 0) {
                box.slideDown();
                var ageHTML = [];
                for(var k=1; k<=count; k++) {
                    ageHTML.push('<input type="number" name="child_ages[]" class="cts-input" placeholder="Age Child ' + k + '" style="width:100px;" required>');
                }
                inputs.html(ageHTML.join(''));
            } else {
                box.slideUp();
            }
        });

        // Load Hotels & Activities
        $(document).off('change', '.dest-select').on('change', '.dest-select', function(){
            var destId = $(this).val();
            var row = $(this).closest('.itinerary-row');
            var hSel = row.find('.hotel-select');
            var actDiv = row.find('.activities-checkboxes');
            var dayIndex = row.index() + 1;

            if(!destId) return;
            if(hSel.length) hSel.html('<option>Loading...</option>').prop('disabled', true);
            actDiv.html('Loading activities...');

            $.post(cts_vars.ajax_url, {
                action: 'cts_client_get_dest_data',
                dest_id: destId,
                nonce: cts_vars.nonce
            }, function(res){
                if(res.success) {
                    var hOpts = '<option value="">-- Select Hotel --</option>';
                    res.data.hotels.forEach(function(h){ hOpts += '<option value="' + h.id + '">' + h.name + '</option>'; });
                    if(hSel.length) hSel.html(hOpts).prop('disabled', false);

                    var actHtml = '';
                    if(res.data.activities.length > 0) {
                        res.data.activities.forEach(function(a){
                            actHtml += '<label style="display:flex; align-items:center; gap:5px; background:#f8f9fa; padding:5px 10px; border-radius:15px; border:1px solid #ddd;">' +
                                '<input type="checkbox" name="days[' + dayIndex + '][activities][]" value="' + a.id + '"> ' + a.name +
                            '</label>';
                        });
                    } else {
                        actHtml = 'No activities found.';
                    }
                    actDiv.html(actHtml);
                }
            });
        });

        // 5. SUBMIT HANDLER (Non-Blocking)
        $('#client-quote-form').off('submit').on('submit', function(e){
            e.preventDefault();
            $('#cq_loading').show();
            $('#quote-result-area').hide();

            // Gather Rows efficiently
            var itinerary = [];
            $('#client-itinerary-rows .itinerary-row').each(function(idx){
                var acts = [];
                $(this).find('input[type="checkbox"]:checked').each(function(){ acts.push($(this).val()); });
                
                var hotelVal = $(this).find('.hotel-select').length ? $(this).find('.hotel-select').val() : '';
                var dropVal  = $(this).find('.dropoff-select').length ? $(this).find('.dropoff-select').val() : '';
                var dropOther = $(this).find('.dropoff-other').length ? $(this).find('.dropoff-other').val() : '';

                itinerary.push({
                    dest: $(this).find('.dest-select').val(),
                    hotel: hotelVal,
                    dropoff: dropVal,
                    dropoff_other: dropOther,
                    is_departure: $(this).find('.dropoff-select').length ? 1 : 0,
                    activities: acts
                });
            });

            var ages = [];
            $('input[name="child_ages[]"]').each(function(){ ages.push($(this).val()); });

            var dropoff_airport_id = (itinerary.length && itinerary[itinerary.length - 1].dropoff)
                ? itinerary[itinerary.length - 1].dropoff : '';

            var data = {
                action: 'cts_client_save_quote',
                nonce: cts_vars.nonce,
                start_date: $('#cq_start').val(),
                days: $('#cq_days').val(),
                adults: $('#cq_adults').val(),
                kids: $('#cq_kids').val(),
                vehicle_id: $('#cq_vehicle').val(), // ✅ Vehicle Fix Included
                child_ages: ages,
                itinerary: itinerary,
                dropoff_airport_id: dropoff_airport_id
            };

            $.post(cts_vars.ajax_url, data, function(res){
                $('#cq_loading').hide();
                if(res.success){
                    $('#disp_adult_pp').text('$' + res.data.pp_adult);
                    $('#disp_child_pp').text('$' + res.data.pp_child);
                    $('#disp_total').text('$' + res.data.total);
                    
                    // ✅ UPDATE NEW FIELDS
                    $('#disp_rooming').text(res.data.rooming);
                    $('#disp_vehicles').text(res.data.vehicles);
                    
                    $('#cq_pdf_btn').attr('href', res.data.pdf_link);
                    $('#cq_wa_btn').attr('href', res.data.wa_link);
                    $('#quote-result-area').fadeIn();
                    
                    if(res.data.email_sent !== undefined && window.ctsShowEmailSuccess) {
                        ctsShowEmailSuccess(res.data.quote_id, res.data.email_sent, res.data.email_message);
                    }
                } else { 
                    alert(res.data.message); 
                }
            }).fail(function() {
                $('#cq_loading').hide();
                alert('Network error. Please try again.');
            });
        });

        // 6. Initial Render Call
        renderRows();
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

// D. REAL-TIME QUOTE CARD RENDERER (Supports Tours + Custom Client Quotes)
function cts_render_quote_card_real_time($q, $index) {
    if (!is_array($q)) return;

    $qid = isset($q['id']) ? sanitize_text_field($q['id']) : '';
    if (!$qid) return;

    // Detect package quote vs custom client quote
    $pid  = isset($q['tour_id']) ? intval($q['tour_id']) : 0;
    $tour = $pid ? get_post($pid) : null;

    $is_custom = false;
    if (!$tour || ($tour && $tour->post_type !== 'tours')) {
        // If it has rows OR CQ- prefix, treat as custom
        $is_custom = (!empty($q['rows']) && is_array($q['rows'])) || (strpos($qid, 'CQ-') === 0);
        $tour = null;
        $pid  = 0;
    }

    // Image
    $img = '';
    if ($pid) $img = get_the_post_thumbnail_url($pid, 'medium');

    // Status
    $st = isset($q['status']) ? $q['status'] : 'pending';

    // TIME & CLIENT INFO
    $created_time = isset($q['created_at']) ? date('M j, Y g:i A', intval($q['created_at'])) : 'N/A';
    $client_name  = isset($q['client_name']) ? $q['client_name'] : 'Guest';
    
    // Title
    $title = '';
    if ($tour) {
        $title = $tour->post_title;
    } else {
        $title = isset($q['tour_title']) ? sanitize_text_field($q['tour_title']) : 'Custom Safari Quote';
    }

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
        $show_voucher = true;
    }

    // Base url for printing
    $base_url = home_url('/');

    // ---------------------------------------------------------
    // ✅ SMART LINK LOGIC (Differentiates Package vs Custom)
    // ---------------------------------------------------------
    if (!$is_custom) {
        // [SCENARIO A: PACKAGE QUOTE]
        // View/Print -> Standard Template
        $view_url = add_query_arg(['cts_doc_type'=>'itinerary', 'qid'=>$qid, 'cts_tour_id'=>$pid], $base_url);
        
        $inv_url   = add_query_arg(['cts_doc_type'=>'invoice', 'qid'=>$qid, 'cts_tour_id'=>$pid], $base_url);
        $rec_url   = add_query_arg(['cts_doc_type'=>'receipt', 'qid'=>$qid, 'cts_tour_id'=>$pid], $base_url);
        $vouch_url = add_query_arg(['cts_doc_type'=>'voucher', 'qid'=>$qid, 'cts_tour_id'=>$pid], $base_url);
        $conf_url  = add_query_arg(['cts_doc_type'=>'confirmation', 'qid'=>$qid, 'cts_tour_id'=>$pid], $base_url);
        
        // EDIT LINK: Send parameters to Single Tour Page so it pre-fills
        $edit_url = add_query_arg([
            'start_date' => $q['date'] ?? '',
            'adults'     => $q['adults'] ?? 2,
            'children'   => $q['children'] ?? 0
        ], get_permalink($pid));

    } else {
        // [SCENARIO B: CUSTOM QUOTE]
        // View/Print -> Client Quote Template
        $uid = get_current_user_id();
        $view_url = add_query_arg(['cts_doc_type'=>'client_quote', 'qid'=>$qid, 'uid'=>$uid], home_url('/print-itinerary/'));
        
        $inv_url   = add_query_arg(['cts_doc_type'=>'invoice', 'qid'=>$qid, 'uid'=>$uid], home_url('/print-itinerary/'));
        $rec_url   = add_query_arg(['cts_doc_type'=>'receipt', 'qid'=>$qid, 'uid'=>$uid], home_url('/print-itinerary/'));
        $vouch_url = add_query_arg(['cts_doc_type'=>'voucher', 'qid'=>$qid, 'uid'=>$uid], home_url('/print-itinerary/'));
        $conf_url  = add_query_arg(['cts_doc_type'=>'confirmation', 'qid'=>$qid, 'uid'=>$uid], home_url('/print-itinerary/'));
        
        // EDIT LINK: Send to Dashboard Builder with ID
        $edit_url = add_query_arg(['edit_quote' => $qid], home_url('/my-dashboard/')); 
    }

    // Format price
    $total_price = isset($q['total']) ? floatval($q['total']) : 0;
    $formatted_price = '$' . number_format($total_price, 2);
    ?>
    <div class="cts-quote-card">
        <div style="position:relative;">
            <?php if($img): ?>
                <img src="<?php echo esc_url($img); ?>" class="cts-quote-image" alt="<?php echo esc_attr($title); ?>">
            <?php else: ?>
                <div style="height:150px; background:#f1f5f9; display:flex; align-items:center; justify-content:center;">
                    <span class="dashicons dashicons-palmtree" style="font-size:48px; color:var(--primary-color);"></span>
                </div>
            <?php endif; ?>
            <span class="status-badge <?php echo $status_class; ?>"><?php echo esc_html($status_label); ?></span>
        </div>

        <div class="cts-quote-content">
            <h4 class="cts-quote-title"><?php echo esc_html($title); ?></h4>

            <div class="cts-quote-meta">
                <div style="display:flex; align-items:center; gap:5px; margin-bottom:5px;">
                    <span class="dashicons dashicons-calendar" style="font-size:12px; color:var(--primary-color);"></span>
                    <span>Created: <?php echo esc_html($created_time); ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-top:5px;">
                     <span style="color:var(--text-light);">Travel Date: <strong><?php echo isset($q['date']) ? esc_html($q['date']) : 'N/A'; ?></strong></span>
                     <span style="font-weight:700; color:var(--accent-color); font-size:15px;"><?php echo $formatted_price; ?></span>
                </div>
            </div>

            <?php if(!empty($q['email_sent'])): ?>
            <div class="cts-email-sent-msg" style="font-size: 10px; color: #27ae60; margin: 10px 0 5px; display: flex; align-items: center; gap: 5px;">
                <span class="dashicons dashicons-email" style="font-size: 12px;"></span>
                Sent <?php echo isset($q['last_email_sent']) ? esc_html($q['last_email_sent']) : date('M j, g:i A', intval($q['email_sent'])); ?>
            </div>
            <?php endif; ?>

            <div class="cts-quote-actions">
                
                <a href="<?php echo esc_url($view_url); ?>" target="_blank" class="btn-quote" style="background:#2c3e50;">
                    <span class="dashicons dashicons-visibility"></span> View Plan
                </a>

<button type="button" class="btn-quote" 
        style="background:#f1f1f1; color:#999; cursor:help; border:1px solid #ddd;" 
        onclick="alert('Premium feature... coming soon. Please contact admin to receive your quote via email.');">
    <span class="dashicons dashicons-email"></span> Email
</button>

                <?php if($show_invoice): ?>
                    <a href="<?php echo esc_url($inv_url); ?>" target="_blank" class="btn-quote btn-invoice">
                        <span class="dashicons dashicons-media-document"></span> Invoice
                    </a>
                <?php endif; ?>

                <?php if($show_pay): ?>
                    <button type="button" class="btn-quote btn-pay cts-pay-btn" data-qid="<?php echo esc_attr($qid); ?>">
                        <span class="dashicons dashicons-cart"></span> Pay Now
                    </button>
                <?php endif; ?>

                <?php if($show_receipt): ?>
                    <a href="<?php echo esc_url($rec_url); ?>" target="_blank" class="btn-quote btn-receipt">
                        <span class="dashicons dashicons-money-alt"></span> Receipt
                    </a>
                <?php endif; ?>
                
                <?php if($show_conf): ?>
                     <a href="<?php echo esc_url($conf_url); ?>" target="_blank" class="btn-quote" style="background:#e67e22;">
                        <span class="dashicons dashicons-yes-alt"></span> Confirm
                    </a>
                <?php endif; ?>

                <?php if($show_voucher): ?>
                    <a href="<?php echo esc_url($vouch_url); ?>" target="_blank" class="btn-quote btn-voucher">
                        <span class="dashicons dashicons-tickets-alt"></span> Voucher
                    </a>
                <?php endif; ?>

                <?php if($st == 'pending'): ?>
                    <a href="<?php echo esc_url($edit_url); ?>" class="btn-quote" style="background:transparent; color:var(--primary-color); border:2px solid var(--primary-color);">
                        <span class="dashicons dashicons-edit"></span> Edit
                    </a>
                <?php endif; ?>

            </div>
            
            <?php if($is_custom): ?>
                <div style="font-size:10px; color:#999; margin-top:8px; text-align:right;">
                    Ref: <?php echo esc_html($qid); ?> • Custom
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

// E. AJAX HANDLERS FOR DASHBOARD (Merged with your real-time handlers)
add_action('wp_ajax_cts_custom_login', 'cts_custom_login_handler');
add_action('wp_ajax_nopriv_cts_custom_login', 'cts_custom_login_handler');
function cts_custom_login_handler() {
    check_ajax_referer('cts_ajax_nonce', 'security'); // CHANGED

    $creds = array(
        'user_login'    => sanitize_user($_POST['log']),
        'user_password' => $_POST['pwd'],
        'remember'      => true
    );

    $user = wp_signon($creds, is_ssl());

    if (is_wp_error($user)) {
        wp_send_json_error(array('message' => 'Invalid email or password'));
    }

    // ✅ Redirect immediately based on role
    $redirect = home_url('/my-dashboard/');
    $roles = (array) $user->roles;
    if (in_array('travel_agent', $roles, true) || in_array('administrator', $roles, true)) {
        $redirect = home_url('/agent-portal/');
    }

    wp_send_json_success(['redirect' => $redirect]);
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
    if (!wp_verify_nonce($nonce, 'cts_ajax_nonce')) { // CHANGED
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
    
       // Update user
    wp_update_user(array(
        'ID'           => $user_id,
        'display_name' => $name,
        'first_name'   => $name
    ));

    // Save phone + company if provided
    update_user_meta($user_id, 'phone_number', $phone);

    $user_type = isset($_POST['user_type']) ? sanitize_text_field($_POST['user_type']) : 'traveler';
    $company_name = isset($_POST['company_name']) ? sanitize_text_field($_POST['company_name']) : '';

    // Set role
    if ($user_type === 'agent') {
        $uobj = new WP_User($user_id);
        $uobj->set_role('travel_agent');
        if (!empty($company_name)) update_user_meta($user_id, 'agent_company', $company_name);

        // Agents go to agent portal (but still can be pending approval if you use lock logic elsewhere)
        update_user_meta($user_id, '_cts_account_status', 'pending');
        $redirect = home_url('/agent-portal/');
    } else {
        $uobj = new WP_User($user_id);
        $uobj->set_role('traveler');

        // Travelers default pending (your lock logic uses this)
        update_user_meta($user_id, '_cts_account_status', 'pending');
        $redirect = home_url('/my-dashboard/');
    }

    // Auto-login after signup
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);

    wp_send_json_success([
        'message'  => 'Account created successfully! Redirecting...',
        'redirect' => $redirect
    ]);
}

/**
 * PROFILE UPDATE (Client Dashboard)
 */
add_action('wp_ajax_cts_update_profile', 'cts_update_profile_handler');
function cts_update_profile_handler() {
    check_ajax_referer('cts_ajax_nonce', 'nonce'); // CHANGED

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Not logged in']);
    }

    parse_str($_POST['data'] ?? '', $data);
    $uid = get_current_user_id();

    $display_name = sanitize_text_field($data['display_name'] ?? '');
    $first_name   = sanitize_text_field($data['first_name'] ?? '');
    $last_name    = sanitize_text_field($data['last_name'] ?? '');
    $email        = sanitize_email($data['email'] ?? '');

    if (empty($display_name) || !is_email($email)) {
        wp_send_json_error(['message' => 'Please provide a valid name and email.']);
    }

    // Prevent email conflicts
    $existing = email_exists($email);
    if ($existing && intval($existing) !== intval($uid)) {
        wp_send_json_error(['message' => 'That email is already in use.']);
    }

    $upd = wp_update_user([
        'ID'           => $uid,
        'display_name' => $display_name,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'user_email'   => $email
    ]);

    if (is_wp_error($upd)) {
        wp_send_json_error(['message' => $upd->get_error_message()]);
    }

    // Meta
    update_user_meta($uid, 'phone_number', sanitize_text_field($data['phone'] ?? ''));
    update_user_meta($uid, 'nationality', sanitize_text_field($data['nationality'] ?? ''));
    update_user_meta($uid, 'address', sanitize_textarea_field($data['address'] ?? ''));

    // Password (optional)
    $new_password = $data['new_password'] ?? '';
    $confirm_pass = $data['confirm_password'] ?? '';

    if (!empty($new_password) || !empty($confirm_pass)) {
        if ($new_password !== $confirm_pass) {
            wp_send_json_error(['message' => 'Passwords do not match.']);
        }
        if (strlen($new_password) < 8) {
            wp_send_json_error(['message' => 'Password must be at least 8 characters.']);
        }
        wp_set_password($new_password, $uid);
        // keep logged in after change
        wp_set_auth_cookie($uid, true);
    }

    wp_send_json_success(['message' => 'Profile updated']);
}

/**
 * AVATAR UPLOAD (Client Dashboard)
 * Fixed: Nonce now matches the frontend 'cts_ajax_nonce'
 */
add_action('wp_ajax_cts_upload_avatar', 'cts_upload_avatar_handler');

function cts_upload_avatar_handler() {
    // 1. Security Check: Must match the name defined in cts_frontend_assets()
    check_ajax_referer('cts_ajax_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Not logged in']);
    }

    if (empty($_FILES['avatar'])) {
        wp_send_json_error(['message' => 'No file uploaded']);
    }

    $file = $_FILES['avatar'];

    // 2. Handle File Upload
    if (!function_exists('wp_handle_upload')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    $overrides = ['test_form' => false];
    $movefile = wp_handle_upload($file, $overrides);

    if (isset($movefile['error'])) {
        wp_send_json_error(['message' => $movefile['error']]);
    }

    // 3. Create Attachment in Media Library
    $filename = $movefile['file'];
    $filetype = wp_check_filetype(basename($filename), null);

    $attachment = [
        'post_mime_type' => $filetype['type'],
        'post_title'     => sanitize_file_name(basename($filename)),
        'post_content'   => '',
        'post_status'    => 'inherit'
    ];

    $attach_id = wp_insert_attachment($attachment, $filename);

    if (!function_exists('wp_generate_attachment_metadata')) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }

    $attach_data = wp_generate_attachment_metadata($attach_id, $filename);
    wp_update_attachment_metadata($attach_id, $attach_data);

    // 4. Save to User Meta
    update_user_meta(get_current_user_id(), '_cts_user_avatar', $attach_id);

    // 5. Return the URL for immediate preview
    $url = wp_get_attachment_image_url($attach_id, 'thumbnail');
    wp_send_json_success(['url' => $url]);
}
/**
 * ✅ GET AIRPORTS (used by Plan a Safari drop-off)
 * Requires your existing airports storage; adjust if yours differs.
 */
add_action('wp_ajax_cts_get_airports', 'cts_get_airports_handler');
add_action('wp_ajax_nopriv_cts_get_airports', 'cts_get_airports_handler');
function cts_get_airports_handler() {
    check_ajax_referer('cts_ajax_nonce', 'nonce');
    // If you already store airports somewhere else, keep your original.
    $airports = get_option('cts_airports', []);
    $out = [];

    if (is_array($airports)) {
        foreach ($airports as $a) {
            if (!is_array($a)) continue;
            $out[] = [
                'id'   => isset($a['id']) ? $a['id'] : (isset($a['code']) ? $a['code'] : ''),
                'name' => isset($a['name']) ? $a['name'] : (isset($a['label']) ? $a['label'] : '')
            ];
        }
    }

    wp_send_json_success($out);
}

/**
 * ✅ DEST DATA: FIXED VERSION - Proper destination-specific filtering
 */
add_action('wp_ajax_cts_client_get_dest_data', 'cts_client_get_dest_data_handler');
add_action('wp_ajax_nopriv_cts_client_get_dest_data', 'cts_client_get_dest_data_handler');
function cts_client_get_dest_data_handler() {
    // CHANGED to cts_ajax_nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_ajax_nonce')) {
        wp_send_json_error(['message' => 'Security check failed']);
    }
    $dest_id = isset($_POST['dest_id']) ? intval($_POST['dest_id']) : 0;
    if (!$dest_id) {
        wp_send_json_error(['message' => 'Invalid destination ID']);
    }

    $hotels = [];
    $activities = [];

    // Get ACCOMMODATION posts with destination taxonomy
    $accommodation_posts = get_posts([
        'post_type'      => 'accommodation',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => [
            'relation' => 'AND',
            [
                'taxonomy' => 'destination',
                'field'    => 'term_id',
                'terms'    => [$dest_id],
            ]
        ],
        'orderby' => 'title',
        'order' => 'ASC'
    ]);

    foreach ($accommodation_posts as $accom) {
        $tiers = wp_get_post_terms($accom->ID, 'accommodation_tier');
        $tier_name = !empty($tiers) ? $tiers[0]->name : 'Standard';
        
        $hotels[] = [
            'id' => $accom->ID,
            'name' => $accom->post_title,
            'tier' => $tier_name,
        ];
    }

    // Get ACTIVITY posts with destination taxonomy
    $activity_posts = get_posts([
        'post_type' => 'activity',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'tax_query' => [
            [
                'taxonomy' => 'destination',
                'field' => 'term_id',
                'terms' => [$dest_id]
            ]
        ],
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    foreach ($activity_posts as $activity) {
        $activities[] = [
            'id' => $activity->ID,
            'name' => $activity->post_title,
        ];
    }

    // If no activities found, show empty array (not fallback activities)
    wp_send_json_success([
        'hotels' => $hotels,
        'activities' => $activities
    ]);
}

/* --------------------------------------------------------------------------
   16. CLIENT SAVE QUOTE (Now uses Unified CTS_Calculator Engine)
   -------------------------------------------------------------------------- */
if (!function_exists('cts_client_save_quote')) {
    add_action('wp_ajax_cts_client_save_quote', 'cts_client_save_quote');

    function cts_client_save_quote() {
        // 1. Security
        check_ajax_referer('cts_ajax_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'Not logged in']);

        // 2. Gather Inputs
        $uid = get_current_user_id();
        $start_date_str = sanitize_text_field($_POST['start_date']); 
        $days_count = intval($_POST['days']);
        $base_adults = intval($_POST['adults']); // Base input count
        $total_kids_input = intval($_POST['kids']); // Base input count
        $selected_vehicle_id = intval($_POST['vehicle_id'] ?? 0);
        
        // Fallback for vehicle
        if ($selected_vehicle_id === 0) {
            $v_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>1, 'fields'=>'ids']);
            $selected_vehicle_id = !empty($v_posts) ? $v_posts[0] : 0;
        }

        $itinerary = isset($_POST['itinerary']) ? $_POST['itinerary'] : [];
        $child_ages = isset($_POST['child_ages']) ? array_map('intval', $_POST['child_ages']) : [];

        // 3. Settings (Fetch Markup)
        $opts = get_option('cts_settings');
        $markup_percent = isset($opts['comm']) ? floatval($opts['comm']) : 12;
        $raw_phone = isset($opts['phone']) ? $opts['phone'] : '';
        $company_phone = preg_replace('/[^0-9]/', '', $raw_phone); 

        // 4. UNIFIED LOGIC: Sort Ages for Billing (Match Agent Portal)
        $infants_count = 0; 
        $kids_mid_count = 0; 
        $teens_count = 0; 

        // If ages are provided, use them. If not (legacy), treat all as 'kids' (fallback)
        if (!empty($child_ages)) {
            foreach ($child_ages as $age) {
                if ($age <= 3) { $infants_count++; } 
                elseif ($age >= 4 && $age <= 12) { $kids_mid_count++; } 
                else { $teens_count++; }
            }
        } else {
             // Fallback if no ages passed (rare, but safe)
             $kids_mid_count = $total_kids_input;
        }

        // Prepare Calc Args: Teens -> Adults, Infants -> Ignored
        $calc_adults = $base_adults + $teens_count;
        $calc_children = $kids_mid_count;

        if (!class_exists('CTS_Calculator')) {
             wp_send_json_error(['message' => 'Calculator Engine not found.']);
        }

        $calc_args = [
            'adults'      => $calc_adults,
            'children'    => $calc_children,
            'days'        => $days_count,
            'start_date'  => $start_date_str,
            'vehicle_id'  => $selected_vehicle_id,
            'markup'      => $markup_percent,
            'itinerary'   => $itinerary 
        ];

        // 5. Run Calculation
        $math = CTS_Calculator::calculate($calc_args);

        // 6. Recalculate Totals Based on Real Groups
        $pp_adult_rate = floatval($math['pp_adult']);
        $pp_child_rate = floatval($math['pp_child']);

        $total_base_adults = $base_adults * $pp_adult_rate;
        $total_teens       = $teens_count * $pp_adult_rate; // Teens pay adult price
        $total_kids_mid    = $kids_mid_count * $pp_child_rate; // Kids pay child price
        $total_infants     = 0; // FOC

        $grand_total = $total_base_adults + $total_teens + $total_kids_mid + $total_infants;

        // -------------------------------------------------------
        // 7. Save Quote
        // -------------------------------------------------------
        $quote_id = 'CQ-' . strtoupper(substr(md5(uniqid()), 0, 6));
        $client_name = wp_get_current_user()->display_name;
        $pdf_link = add_query_arg(['cts_doc_type'=>'client_quote', 'qid'=>$quote_id, 'uid'=>$uid], home_url('/print-itinerary/'));

        // WhatsApp Link
        $wa_msg  = "*New Safari Plan Request*\n";
        $wa_msg .= "Ref: $quote_id\n";
        $wa_msg .= "Client: $client_name\n";
        $wa_msg .= "Date: $start_date_str\n";
        $wa_msg .= "Total: $" . number_format($grand_total) . "\n";
        $wa_msg .= "Link: $pdf_link";
        $wa_link = 'https://wa.me/' . $company_phone . '?text=' . urlencode($wa_msg);

        // Build Data Array
        $new_quote = [
            'id'            => $quote_id,
            'tour_title'    => 'Custom Safari Plan',
            'client_name'   => $client_name,
            'date'          => $start_date_str,
            'total'         => $grand_total, 
            'pp_adult'      => $pp_adult_rate, // Save unit prices
            'pp_child'      => $pp_child_rate,
            'status'        => 'pending',
            'created_at'    => current_time('timestamp'),
            'rows'          => $itinerary,
            'days'          => $days_count,
            'adults'        => $base_adults,
            'children'      => $total_kids_input, // Save raw input count
            'child_ages'    => $child_ages,       // Save specific ages
            'vehicle_id'    => $selected_vehicle_id,
            'pdf_link'      => $pdf_link,
            'wa_link'       => $wa_link,
            // Logic details for debugging/display
            'rooming_note'  => $math['rooming_summary'],
            'vehicles_used' => $math['vehicles_used'],
            'breakdown'     => [ // Detailed breakdown for UI
                'adults'  => $base_adults,
                'teens'   => $teens_count,
                'kids'    => $kids_mid_count,
                'infants' => $infants_count
            ]
        ];

        // Save to User Meta
        $existing_quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        array_unshift($existing_quotes, $new_quote);
        update_user_meta($uid, '_cts_saved_quotes', $existing_quotes);

        // Clear Cache
        clean_user_cache($uid); 
        wp_cache_delete($uid, 'user_meta');

        // Send Response
        $sent = false;
        if(function_exists('cts_send_quote_email_to_client')) {
             $sent = cts_send_quote_email_to_client($quote_id, $uid, $new_quote);
        }

        wp_send_json_success([
            'total'         => number_format($grand_total), 
            'pp_adult'      => number_format($pp_adult_rate),
            'pp_child'      => number_format($pp_child_rate),
            'pdf_link'      => $pdf_link,
            'wa_link'       => $wa_link,
            'quote_id'      => $quote_id,
            'email_sent'    => $sent,
            'rooming'       => $math['rooming_summary'],
            'vehicles'      => $math['vehicles_used'],
            'email_message' => 'Quote Saved'
        ]);
    }
}

/* ==========================================================================
   16. ADMIN BOOKING MANAGER (Final Unabridged Fix)
   ========================================================================== */

// 1. Register Menu
if (!has_action('admin_menu', 'cts_register_booking_menu')) {
    function cts_register_booking_menu() {
        add_menu_page('Manage Bookings', 'Safari Bookings', 'manage_options', 'cts-bookings', 'cts_render_bookings_page', 'dashicons-calendar-alt', 31);
    }
    add_action('admin_menu', 'cts_register_booking_menu');
}

// 2. Main Page Render
function cts_render_bookings_page() {
    // --- A. SINGLE UPDATE HANDLER (Restored Agreed Amount Logic) ---
    if (isset($_POST['cts_update_booking']) && check_admin_referer('cts_admin_booking_nonce')) {
        $uid = intval($_POST['uid']);
        $qid = sanitize_text_field($_POST['qid']);
        $agreed = floatval($_POST['agreed_amount']);
        $quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        foreach($quotes as &$q) {
            if ($q['id'] === $qid) {
                $q['status'] = sanitize_text_field($_POST['status']);
                $q['paid_amount'] = floatval($_POST['paid_amount']);
                $q['hotel_refs'] = sanitize_textarea_field($_POST['hotel_refs']);
                if($agreed > 0) { $q['total'] = $agreed; }
                break;
            }
        }
        update_user_meta($uid, '_cts_saved_quotes', $quotes);
        echo '<div class="notice notice-success is-dismissible"><p>Booking updated successfully.</p></div>';
    }

    // --- B. TAB & DATA LOGIC ---
    $users = get_users(['meta_key' => '_cts_saved_quotes']);
    $all_quotes = [];
    foreach($users as $u) {
        $qs = get_user_meta($u->ID, '_cts_saved_quotes', true) ?: [];
        if(!is_array($qs)) continue;
        foreach($qs as $q) {
            $q['user_obj'] = $u;
            $q['user_type'] = in_array('travel_agent', (array)$u->roles) ? 'agent' : 'client';
            $all_quotes[] = $q;
        }
    }
    // Sort Newest First
    usort($all_quotes, function($a, $b) { return ($b['created_at'] ?? 0) - ($a['created_at'] ?? 0); });

    $active_tab = $_GET['subtab'] ?? 'agent_pending';
    $base_type = (strpos($active_tab, 'agent') !== false) ? 'agent' : 'client';
    ?>
    <style>
        .cts-booking-tabs { border-bottom: 1px solid #ccc; margin: 20px 0; display: flex; gap: 5px; }
        .cts-booking-tab { padding: 8px 15px; text-decoration: none; color: #555; background: #e5e5e5; border-radius: 4px 4px 0 0; font-weight: 600; }
        .cts-booking-tab.active { background: #fff; border: 1px solid #ccc; border-bottom-color: #fff; color: #846429; margin-bottom: -1px; }
        .summary-note-box { background: #fdf6e3; border-left: 4px solid #b58900; padding: 12px; font-size: 12px; line-height: 1.5; color: #586e75; border-radius: 4px; }
        .action-btn-group { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    </style>

    <div class="wrap">
        <h1>Safari Bookings</h1>

        <div class="cts-booking-tabs">
            <a href="?page=cts-bookings&subtab=agent_pending" class="cts-booking-tab <?php echo $base_type == 'agent' ? 'active' : ''; ?>">Agents</a>
            <a href="?page=cts-bookings&subtab=client_pending" class="cts-booking-tab <?php echo $base_type == 'client' ? 'active' : ''; ?>">Direct Clients</a>
        </div>

        <ul class="subsubsub">
            <?php 
            $statuses = ['pending' => 'Pending', 'negotiation' => 'Negotiation', 'confirmed' => 'Confirmed', 'paid_full' => 'Paid', 'trash' => 'Trash'];
            foreach($statuses as $slug => $label): 
                $full_slug = $base_type . '_' . $slug;
                $count = 0;
                foreach($all_quotes as $tmp) { if($tmp['user_type'] == $base_type && ($tmp['status'] ?? 'pending') == $slug) $count++; }
            ?>
                <li><a href="?page=cts-bookings&subtab=<?php echo $full_slug; ?>" class="<?php echo $active_tab == $full_slug ? 'current' : ''; ?>"><?php echo $label; ?> <span class="count">(<?php echo $count; ?>)</span></a> <?php echo $slug !== 'trash' ? '|' : ''; ?></li>
            <?php endforeach; ?>
        </ul>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th width="120px">Date / Ref</th>
                    <th width="180px">User Info</th>
                    <th>Booking Summary (Note)</th>
                    <th width="140px">Financials</th>
                    <th width="160px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $found = false;
                foreach($all_quotes as $q):
                    $st = $q['status'] ?? 'pending';
                    if($q['user_type'] !== $base_type || $base_type.'_'.$st !== $active_tab) continue;
                    $found = true; $u = $q['user_obj'];

                    // --- CRITICAL ERROR FIX: Note Generator ---
                    $dests = []; $acts = []; $dropoff = 'N/A';
                    if(!empty($q['rows']) && is_array($q['rows'])){
                        foreach($q['rows'] as $r){
                            if(!empty($r['dest'])) {
                                $term = get_term($r['dest']);
                                if($term && !is_wp_error($term)) $dests[] = $term->name;
                            }
                            if(!empty($r['activities'])) {
                                foreach((array)$r['activities'] as $aid) {
                                    $title = get_the_title($aid);
                                    if($title) $acts[] = $title;
                                }
                            }
                            if(!empty($r['dropoff'])) $dropoff = $r['dropoff'];
                        }
                    }
                    $dest_str = !empty($dests) ? implode(' → ', array_unique($dests)) : 'N/A';
                    
                    $note = "Hey @{$u->display_name} has requested a quote for <strong>".esc_html($q['date']??'TBD')."</strong>.<br>";
                    $note .= "Pax: ".($q['adults']??0)." Adults, ".($q['kids']??0)." Child. Transport: ". (isset($q['vehicle_id']) ? get_the_title($q['vehicle_id']) : 'Standard').".<br>";
                    $note .= "Route: ".esc_html($dest_str).".<br>";
                    $note .= "<strong>TOTAL: $".number_format(floatval($q['total']??0))."</strong>";
                ?>
                <tr>
                    <td><strong><?php echo date('M j, Y', $q['created_at']); ?></strong><br><small>#<?php echo $q['id']; ?></small></td>
                    <td><strong><?php echo esc_html($u->display_name); ?></strong><br><small><?php echo esc_html($u->user_email); ?></small></td>
                    <td><div class="summary-note-box"><?php echo $note; ?></div></td>
                    <td>Total: $<?php echo number_format(floatval($q['total']??0)); ?><br>Paid: $<?php echo number_format(floatval($q['paid_amount']??0)); ?></td>
                    <td>
                        <div class="action-btn-group">
                            <button type="button" class="button button-small cts-manage-btn" 
                                    data-uid="<?php echo $u->ID; ?>" 
                                    data-qid="<?php echo $q['id']; ?>" 
                                    data-status="<?php echo $st; ?>" 
                                    data-total="<?php echo floatval($q['total']??0); ?>" 
                                    data-paid="<?php echo floatval($q['paid_amount']??0); ?>" 
                                    data-refs="<?php echo esc_attr($q['hotel_refs']??''); ?>">Edit</button>
                            
                            <?php if(!empty($q['pdf_link'])): ?>
                                <a href="<?php echo esc_url($q['pdf_link']); ?>" target="_blank" class="button button-small">
                                    <span class="dashicons dashicons-pdf" style="margin-top:3px;"></span> PDF
                                </a>
                            <?php endif; ?>

                            <?php if($st !== 'trash'): ?>
                                <button type="button" class="button button-secondary cts-send-mail" 
                                        data-uid="<?php echo $u->ID; ?>" 
                                        data-qid="<?php echo $q['id']; ?>">
                                    <span class="dashicons dashicons-email-alt" style="margin-top:3px;"></span> Email
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; 
                if(!$found) echo '<tr><td colspan="5" style="padding:20px; text-align:center;">No records in this category.</td></tr>';
                ?>
            </tbody>
        </table>

        <div id="cts-admin-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; justify-content:center; align-items:center;">
            <div style="background:#fff; width:450px; padding:25px; border-radius:8px; box-shadow:0 10px 25px rgba(0,0,0,0.2);">
                <h3 style="margin-top:0;">Update Booking</h3>
                <form method="post">
                    <?php wp_nonce_field('cts_admin_booking_nonce'); ?>
                    <input type="hidden" name="uid" id="modal-uid">
                    <input type="hidden" name="qid" id="modal-qid">
                    <table class="form-table">
                        <tr><th>Status</th><td><select name="status" id="modal-status" style="width:100%;"><option value="pending">Pending</option><option value="negotiation">Negotiation</option><option value="confirmed">Confirmed</option><option value="paid_full">Paid</option></select></td></tr>
                        <tr><th>Agreed Total ($)</th><td><input type="number" name="agreed_amount" id="modal-agreed" style="width:100%;" step="0.01"></td></tr>
                        <tr><th>Amount Paid ($)</th><td><input type="number" name="paid_amount" id="modal-paid" style="width:100%;" step="0.01"></td></tr>
                        <tr><th>Notes</th><td><textarea name="hotel_refs" id="modal-refs" style="width:100%;" rows="3"></textarea></td></tr>
                    </table>
                    <div style="text-align:right; margin-top:15px;">
                        <button type="button" class="button" onclick="jQuery('#cts-admin-modal').hide();">Cancel</button>
                        <button type="submit" name="cts_update_booking" class="button button-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($){
            // 1. EVENT DELEGATION: Fixed Edit Button
            $(document).on('click', '.cts-manage-btn', function(e){
                e.preventDefault();
                $('#modal-uid').val($(this).data('uid'));
                $('#modal-qid').val($(this).data('qid'));
                $('#modal-status').val($(this).data('status'));
                $('#modal-paid').val($(this).data('paid'));
                $('#modal-agreed').val($(this).data('total'));
                $('#modal-refs').val($(this).data('refs'));
                $('#cts-admin-modal').css('display','flex').hide().fadeIn();
            });

            // 2. EVENT DELEGATION: Fixed Email Confirmation
            $(document).on('click', '.cts-send-mail', function(e){
                e.preventDefault();
                var btn = $(this);
                if(!confirm("Are you sure you want to send this quote via email?")) return;

                btn.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: cts-spin 2s linear infinite;"></span> Sending...');

                $.post(ajaxurl, {
                    action: 'cts_admin_send_quote_mail',
                    uid: btn.data('uid'),
                    qid: btn.data('qid'),
                    nonce: '<?php echo wp_create_nonce("cts_admin_booking_nonce"); ?>'
                }, function(res){
                    if(res.success) {
                        alert("Success: " + res.data.message);
                        btn.text('Sent!').addClass('button-disabled');
                    } else {
                        alert("Error: " + (res.data.message || "Unknown error."));
                        btn.prop('disabled', false).html('<span class="dashicons dashicons-email-alt"></span> Email');
                    }
                });
            });

            if (!$('#cts-admin-styles').length) {
                $('head').append('<style id="cts-admin-styles">@keyframes cts-spin { 100% { transform:rotate(360deg); } }</style>');
            }
        });
        </script>
    </div>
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
   22. PRO WEB-QUOTE & PDF HANDLER (Interactive & Print Ready)
   ========================================================================== */
add_action('admin_post_cts_print_quote_pdf', 'cts_handle_quote_print');

function cts_handle_quote_print() {
    $d = [];
    $qid = isset($_GET['qid']) ? sanitize_text_field($_GET['qid']) : 0;
    $uid = isset($_GET['uid']) ? intval($_GET['uid']) : 0;

    // --- 1. DATA FETCHING (Same Robust Logic) ---
    if ($uid > 0 && strpos($qid, 'CQ-') === 0) {
        $quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        foreach ($quotes as $q) {
            if ($q['id'] === $qid) {
                $d = [
                    'client_name' => $q['client_name'],
                    'title' => $q['tour_title'] ?? 'Custom Safari Experience',
                    'start_date' => $q['date'],
                    'adults' => intval($q['adults']),
                    'kids' => intval($q['children']),
                    'rooming' => $q['rooming_note'] ?? 'Calculated',
                    'vehicles_used' => $q['vehicles_used'] ?? 1,
                    'rows' => $q['rows'],
                    'calc_grand_total' => floatval($q['total']),
                    'inclusions' => '', 
                    'exclusions' => ''
                ];
                break;
            }
        }
    } 
    elseif (is_numeric($qid)) {
        $meta = get_post_meta($qid, '_cts_quote_data', true);
        if ($meta) {
            $d = [
                'client_name' => $meta['client']['name'],
                'title' => get_the_title($qid),
                'start_date' => $meta['trip']['start'],
                'adults' => intval($meta['client']['adults']),
                'kids' => intval($meta['client']['children']),
                'rooming' => $meta['pricing']['rooming_summary'] ?? '',
                'vehicles_used' => $meta['pricing']['vehicles_used'] ?? 1,
                'rows' => $meta['itinerary'],
                'calc_grand_total' => floatval($meta['pricing']['final_total']),
                'inclusions' => '', 
                'exclusions' => ''
            ];
        }
    }

    if (empty($d)) wp_die('Quote data not found.');

    // --- 2. SETTINGS & BRANDING ---
    $opts = get_option('cts_settings', []);
    $comp_name = !empty($opts['company_name']) ? $opts['company_name'] : 'Rhino Trek Expeditions'; 
    $comp_phone = !empty($opts['phone']) ? $opts['phone'] : '+254 720 524 693';
    $comp_email = !empty($opts['email']) ? $opts['email'] : 'info@rhinotrek.com';
    $logo_url = !empty($opts['logo']) ? $opts['logo'] : '';

    $theme = get_option('cts_theme_opts', []);
    $pri = !empty($theme['primary_color']) ? $theme['primary_color'] : '#846429'; 
    $sec = !empty($theme['sec_color']) ? $theme['sec_color'] : '#2c3e50'; 
    
    // Inclusions Logic (Bullet Points)
    $std_inc = !empty($opts['std_inclusions']) ? $opts['std_inclusions'] : "Full Board Accommodation\nPark Entrance Fees\nTransport in 4x4 Cruiser\nProfessional Guide\nMineral Water";
    $std_exc = !empty($opts['std_exclusions']) ? $opts['std_exclusions'] : "International Flights\nTips & Gratuities\nVisas\nPersonal Insurance";
    
    $inc_list = array_filter(array_map('trim', explode("\n", $std_inc)));
    $exc_list = array_filter(array_map('trim', explode("\n", $std_exc)));

    // --- 3. SMART IMAGE LOGIC (No Duplicates) ---
    $pool_ids = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
    shuffle($pool_ids); // Randomize order once
    
    // Function to pop a unique image
    $get_unique_image = function() use (&$pool_ids) {
        if(empty($pool_ids)) return 'https://source.unsplash.com/1600x900/?safari,wildlife';
        $id = array_shift($pool_ids); // Take one out
        array_push($pool_ids, $id);   // Put it back at end (cycle)
        return wp_get_attachment_image_url($id, 'full');
    };

    $get_day_image = function($row) use (&$get_unique_image) {
        // 1. Destination Image
        if(!empty($row['dest'])) {
            $term = get_term($row['dest']);
            if ($term && !is_wp_error($term)) {
                $img = get_term_meta($term->term_id, '_cts_dest_image', true);
                if($img) return $img;
            }
        }
        // 2. Fallback to Unique Pool Image
        return $get_unique_image();
    };

    // --- SMART IMAGE LOGIC ---
    $pool_ids = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
    shuffle($pool_ids); 
    
    // 1. Cover Image Logic: Priority = Tour Featured Image -> Theme Pool -> Default
    $cover_bg = '';
    
    // If quote is linked to a specific Tour ID (saved in meta or passed via $qid if $qid is Post ID)
    $tour_id_for_cover = 0;
    
    // Logic to find Tour ID from Quote ID
    if (is_numeric($qid)) {
        $tour_id_for_cover = $qid; // It's a direct tour ID print (rare)
    } elseif (strpos($qid, 'CQ-') === 0 && $uid > 0) {
        // Find user quote to get Tour ID
        $quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
        foreach($quotes as $q) {
            if($q['id'] === $qid && !empty($q['tour_id'])) {
                $tour_id_for_cover = $q['tour_id'];
                break;
            }
        }
    }

    // Try fetching featured image
    if ($tour_id_for_cover) {
        $cover_bg = get_the_post_thumbnail_url($tour_id_for_cover, 'full');
    }

    // Fallback if no featured image
    if (!$cover_bg) {
        if(!empty($pool_ids)) {
            $rand_id = $pool_ids[array_rand($pool_ids)];
            $cover_bg = wp_get_attachment_image_url($rand_id, 'full');
        } else {
            $cover_bg = 'https://source.unsplash.com/1600x900/?safari,wildlife';
        }
    }
    
    // Confirmation Links Data
    $wa_msg = "Hello $comp_name, I would like to CONFIRM my safari: " . $d['title'] . " (Ref: $qid). Please proceed with booking.";
    $email_sub = "Confirmation: " . $d['title'] . " (" . $qid . ")";
    $email_body = "Dear Team,%0D%0A%0D%0AI am writing to confirm the safari quote " . $qid . ".%0D%0A%0D%0ADetails:%0D%0AClient: " . $d['client_name'] . "%0D%0ADates: " . $d['start_date'] . "%0D%0AGuests: " . $d['adults'] . " Adl, " . $d['kids'] . " Chd%0D%0A%0D%0APlease send the invoice.";

    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title><?php echo esc_html($d['title']); ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/dashicons/4.6.3/css/dashicons.min.css" rel="stylesheet">
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Playfair+Display:wght@700&display=swap');
            
            :root { --pri: <?php echo $pri; ?>; --sec: <?php echo $sec; ?>; }
            body { font-family: 'Lato', sans-serif; color: #444; margin: 0; background: #fff; }
            
            /* --- LAYOUT --- */
            .page-container { max-width: 900px; margin: 0 auto; box-shadow: 0 0 50px rgba(0,0,0,0.1); background: #fff; min-height: 100vh; }
            .content-wrap { padding: 50px; }

            /* --- COVER PAGE --- */
            .cover-page { 
                height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center;
                background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.6)), url('<?php echo esc_url($cover_bg); ?>'); 
                background-size: cover; background-position: center; color: #fff; position: relative;
            }
            .cover-box { background: rgba(255,255,255,0.95); padding: 50px; border-radius: 4px; max-width: 600px; color: #333; border-bottom: 5px solid var(--pri); animation: fadeInUp 1s ease; }
            .cover-title { font-family: 'Playfair Display', serif; font-size: 42px; margin: 0 0 15px; color: var(--sec); line-height: 1.1; }
            .cover-meta { font-size: 14px; text-transform: uppercase; letter-spacing: 3px; color: var(--pri); font-weight: bold; margin-bottom: 20px; display: block; }
            .scroll-btn { margin-top: 30px; background: var(--pri); color: #fff; padding: 15px 35px; border-radius: 50px; text-decoration: none; font-weight: bold; display: inline-block; cursor: pointer; transition: transform 0.2s; }
            .scroll-btn:hover { transform: translateY(-3px); }

            /* --- INTRO & SUMMARY --- */
            .intro-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 40px; margin-bottom: 50px; border-bottom: 1px solid #eee; padding-bottom: 30px; }
            .intro-text h2 { font-family: 'Playfair Display'; color: var(--sec); font-size: 26px; margin-bottom: 10px; }
            .fact-box { background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid var(--pri); }
            .fact-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; border-bottom: 1px dashed #ddd; padding-bottom: 4px; }
            .fact-label { font-weight: bold; color: #777; text-transform: uppercase; font-size: 10px; }

            /* --- TIMELINE --- */
            .day-row { display: flex; gap: 30px; margin-bottom: 40px; page-break-inside: avoid; }
            .day-img { width: 220px; height: 160px; object-fit: cover; border-radius: 6px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); flex-shrink: 0; }
            .day-body { flex: 1; }
            .day-num { display: inline-block; background: var(--pri); color: #fff; font-size: 10px; font-weight: bold; padding: 4px 10px; border-radius: 4px; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px; }
            .day-title { font-family: 'Playfair Display'; font-size: 20px; color: var(--sec); margin: 0 0 10px; }
            .day-text { font-size: 14px; line-height: 1.6; color: #555; margin-bottom: 15px; }
            .day-badges { display: flex; gap: 10px; font-size: 11px; font-weight: bold; color: #666; }
            .badge { background: #eee; padding: 5px 10px; border-radius: 4px; display: flex; align-items: center; gap: 5px; }

            /* --- PRICING & POLICIES --- */
            .price-section { background: var(--sec); color: #fff; padding: 40px; border-radius: 8px; margin-top: 40px; text-align: center; position: relative; overflow: hidden; }
            .price-total { font-size: 42px; font-weight: bold; margin: 10px 0; color: var(--pri); }
            .policy-box { margin-top: 30px; padding: 20px; background: #fffcf5; border: 1px solid #e0d0b0; border-radius: 6px; color: #555; font-size: 13px; text-align: left; }
            
            /* --- INCLUSIONS --- */
            .terms-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 40px; page-break-inside: avoid; }
            .term-box h3 { font-size: 14px; border-bottom: 2px solid #eee; padding-bottom: 8px; color: var(--sec); text-transform: uppercase; letter-spacing: 1px; }
            .term-list { list-style: none; padding: 0; margin: 0; font-size: 13px; }
            .term-list li { margin-bottom: 8px; padding-left: 20px; position: relative; }
            .term-list li::before { content: ''; position: absolute; left: 0; top: 6px; width: 6px; height: 6px; border-radius: 50%; }
            .inc li::before { background: #27ae60; } .exc li::before { background: #c0392b; }

            /* --- CONFIRMATION BAR --- */
            .confirm-bar { margin-top: 50px; text-align: center; padding: 30px; background: #f9f9f9; border-top: 1px solid #eee; }
            .btn-confirm { background: var(--pri); color: #fff; padding: 15px 40px; border-radius: 50px; font-size: 16px; font-weight: bold; border: none; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; gap: 10px; }
            .btn-confirm:hover { background: var(--sec); transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }

            /* --- POPUP MODAL --- */
            .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 9999; justify-content: center; align-items: center; backdrop-filter: blur(5px); }
            .modal-box { background: #fff; padding: 40px; border-radius: 8px; width: 90%; max-width: 450px; text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.3); animation: zoomIn 0.3s; }
            .modal-btn { display: block; width: 100%; padding: 15px; margin: 10px 0; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; transition: 0.2s; }
            .btn-wa { background: #25D366; color: #fff; } .btn-wa:hover { background: #1ebd56; }
            .btn-em { background: var(--sec); color: #fff; } .btn-em:hover { background: #1a2530; }
            .close-modal { margin-top: 15px; color: #999; cursor: pointer; font-size: 12px; display: inline-block; }

            /* --- ANIMATIONS & PRINT --- */
            @keyframes fadeInUp { from{opacity:0;transform:translateY(20px);} to{opacity:1;transform:translateY(0);} }
            @keyframes zoomIn { from{transform:scale(0.9);opacity:0;} to{transform:scale(1);opacity:1;} }
            
            @media print { 
                .no-print, .scroll-btn, .confirm-bar, .modal-overlay { display: none !important; }
                .cover-page { height: 100vh; page-break-after: always; -webkit-print-color-adjust: exact; }
                .page-container { box-shadow: none; max-width: 100%; }
                .content-wrap { padding: 20px; }
            }
        </style>
    </head>
    <body>

        <div class="cover-page">
            <div class="cover-box">
                <?php if($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>" style="max-height:80px; margin-bottom:25px;"><?php endif; ?>
                <span class="cover-meta">Proposed Itinerary For</span>
                <h1 class="cover-title"><?php echo esc_html($d['client_name']); ?></h1>
                <hr style="border:0; border-top:2px solid var(--pri); width:60px; margin: 25px auto;">
                <div style="font-size:18px;">
                    <strong><?php echo count($d['rows']); ?> Days Safari Experience</strong><br>
                    <span style="opacity:0.7; font-size:15px;"><?php echo date('F j, Y', strtotime($d['start_date'])); ?></span>
                </div>
                <div class="no-print">
                    <a href="#itinerary-start" class="scroll-btn">View Whole Itinerary ↓</a>
                </div>
            </div>
        </div>

        <div class="page-container" id="itinerary-start">
            <div class="content-wrap">
                
                <div class="intro-grid">
                    <div class="intro-text">
                        <h2>Your Safari Overview</h2>
                        <p>Jambo <strong><?php echo esc_html($d['client_name']); ?></strong>! We are delighted to present this custom itinerary crafted just for you. Get ready for an unforgettable journey through the heart of the wild.</p>
                    </div>
                    <div class="fact-box">
                        <div class="fact-row"><span class="fact-label">Ref No:</span> <span><?php echo esc_html($qid); ?></span></div>
                        <div class="fact-row"><span class="fact-label">Guests:</span> <span><?php echo $d['adults']; ?> Adl, <?php echo $d['kids']; ?> Chd</span></div>
                        <div class="fact-row"><span class="fact-label">Rooming:</span> <span><?php echo esc_html($d['rooming']); ?></span></div>
                        <div class="fact-row"><span class="fact-label">Transport:</span> <span><?php echo intval($d['vehicles_used']); ?> x 4x4</span></div>
                    </div>
                </div>

                <?php 
                $start_date_obj = new DateTime($d['start_date']);
                $day_counter = 1;
                $total_days = count($d['rows']);

                foreach($d['rows'] as $r):
                    $current_date = clone $start_date_obj;
                    $current_date->modify('+' . ($day_counter - 1) . ' days');
                    
                    // Destination & Hotel Logic
                    $dest_name = 'Transit';
                    if (!empty($r['dest'])) {
                        if (strpos($r['dest'], 'air_') === 0) {
                            $aid = intval(str_replace('air_', '', $r['dest']));
                            $airport_post = get_post($aid);
                            if ($airport_post) $dest_name = 'Transfer: ' . $airport_post->post_title;
                        } else {
                            $term = get_term($r['dest']);
                            if ($term && !is_wp_error($term)) $dest_name = $term->name;
                        }
                    }

                    $hotel_name = !empty($r['hotel']) ? get_the_title($r['hotel']) : 'Pending Allocation';
                    if ($day_counter == $total_days) $hotel_name = 'Drop-off (End of Safari)';

                    $image_url = $get_day_image($r);
                    
                    $desc = !empty($r['desc']) ? $r['desc'] : "Enjoy a full day exploring $dest_name...";
                    if ($day_counter == $total_days && empty($r['desc'])) {
                        $desc = "Today marks your last day with us. After breakfast, we check out and enjoy an en-route game drive as we exit the reserve. Arrive in Nairobi in the afternoon for drop-off at your hotel or airport. Thank you for choosing <strong>$comp_name</strong>!";
                    }
                ?>

                <div class="day-row">
                    <img src="<?php echo esc_url($image_url); ?>" class="day-img">
                    <div class="day-body">
                        <span class="day-num">Day <?php echo $day_counter; ?> • <?php echo $current_date->format('M j'); ?></span>
                        <h3 class="day-title"><?php echo esc_html($dest_name); ?></h3>
                        <div class="day-text"><?php echo wpautop(wp_kses_post($desc)); ?></div>
                        <div class="day-badges">
                            <div class="badge"><span class="dashicons dashicons-building"></span> <?php echo esc_html($hotel_name); ?></div>
                            <div class="badge"><span class="dashicons dashicons-food"></span> <?php echo esc_html($r['meal']??'FB'); ?></div>
                        </div>
                    </div>
                </div>

                <?php $day_counter++; endforeach; ?>

                <div style="page-break-inside: avoid;">
                    <div class="price-section">
                        <div style="font-size:13px; text-transform:uppercase; letter-spacing:2px; opacity:0.8;">Total Safari Investment</div>
                        <div class="price-total">$<?php echo number_format($d['calc_grand_total'], 2); ?></div>
                        
                        <div class="policy-box">
                            <strong>Note on Pricing:</strong>
                            <ul style="margin:5px 0 0 15px; padding:0;">
                                <li>Children aged <strong>0 - 3 years</strong> are Free of Charge (FOC).</li>
                                <li>Transport cost is shared by adults unless otherwise advised (Family Rate).</li>
                                <li>All rates are subject to availability at time of booking.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="terms-grid">
                        <div class="term-box">
                            <h3 style="color:#27ae60;">Included</h3>
                            <ul class="term-list inc">
                                <?php foreach($inc_list as $item) echo '<li>' . esc_html($item) . '</li>'; ?>
                            </ul>
                        </div>
                        <div class="term-box">
                            <h3 style="color:#c0392b;">Excluded</h3>
                            <ul class="term-list exc">
                                <?php foreach($exc_list as $item) echo '<li>' . esc_html($item) . '</li>'; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="confirm-bar no-print">
                    <button class="btn-confirm" onclick="document.getElementById('confirmModal').style.display='flex'">
                        <span class="dashicons dashicons-yes-alt"></span> Confirm Safari Now
                    </button>
                    <p style="margin-top:10px; font-size:12px; color:#999;">Ready to book? Click above to contact us instantly.</p>
                </div>
                
                <div class="footer">
                    <?php echo esc_html($comp_name); ?> | <?php echo esc_html($comp_phone); ?> | <?php echo esc_html($comp_email); ?>
                </div>

            </div>
        </div>

        <div id="confirmModal" class="modal-overlay">
            <div class="modal-box">
                <h3 style="margin-top:0; color:var(--sec);">How would you like to confirm?</h3>
                <p style="color:#666; margin-bottom:20px;">We are ready to secure your booking.</p>
                
                <a href="<?php echo $wa_link; ?>" target="_blank" class="modal-btn btn-wa">
                    <span class="dashicons dashicons-whatsapp"></span> Confirm via WhatsApp
                </a>
                
                <a href="mailto:<?php echo esc_attr($comp_email); ?>?subject=<?php echo urlencode($email_sub); ?>&body=<?php echo $email_body; ?>" target="_blank" class="modal-btn btn-em">
                    <span class="dashicons dashicons-email-alt"></span> Confirm via Email
                </a>
                
                <span class="close-modal" onclick="document.getElementById('confirmModal').style.display='none'">Close</span>
            </div>
        </div>
        
        <div class="no-print" style="position:fixed; bottom:20px; right:20px;">
             <button onclick="window.print()" style="background:var(--pri); color:#fff; padding:15px; border-radius:50%; width:60px; height:60px; border:none; box-shadow:0 4px 15px rgba(0,0,0,0.3); cursor:pointer; font-size:24px;">🖨️</button>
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
add_action('wp_ajax_cts_agent_get_tour_details', 'cts_agent_get_tour_details_handler');

function cts_agent_get_tour_details_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    
    $tour_id = intval($_POST['tour_id']);
    $tour = get_post($tour_id);
    if (!$tour) wp_send_json_error(['message' => 'Tour not found']);

    // Fetch Meta
    $days = get_post_meta($tour_id, '_tour_days', true);
    $price = get_post_meta($tour_id, '_base_price_adult', true);
    $overview_meta = get_post_meta($tour_id, '_tour_overview', true);
    $overview = !empty($overview_meta) ? $overview_meta : $tour->post_content;
    $itinerary = get_post_meta($tour_id, '_tour_itinerary_data', true);
    $inclusions = get_post_meta($tour_id, '_tour_inclusions', true);
    $img_url = get_the_post_thumbnail_url($tour_id, 'full');
    if(!$img_url) $img_url = 'https://source.unsplash.com/1200x600/?safari,landscape'; // Fallback

    ob_start();
    ?>
    <style>
        /* Modal Wrapper */
        .cts-modal-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #2c3e50; }
        
        /* Hero Section */
        .cts-hero { 
            height: 250px; 
            background-size: cover; 
            background-position: center; 
            position: relative; 
            border-radius: 12px 12px 0 0; 
            overflow: hidden;
            display: flex;
            align-items: flex-end;
        }
        .cts-hero-overlay { 
            position: absolute; inset: 0; 
            background: linear-gradient(to bottom, rgba(0,0,0,0) 0%, rgba(0,0,0,0.8) 100%); 
        }
        .cts-hero-content { 
            position: relative; z-index: 2; padding: 25px; color: #fff; width: 100%; 
            display: flex; justify-content: space-between; align-items: flex-end;
        }
        .cts-hero-title { margin: 0; font-size: 28px; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.3); line-height: 1.2; }
        .cts-hero-meta { display: flex; gap: 15px; font-size: 14px; font-weight: 500; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius: 20px; backdrop-filter: blur(5px); }

        /* Layout Grid */
        .cts-modal-body { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; padding: 30px; background: #fff; }
        
        /* Timeline Itinerary */
        .cts-timeline { position: relative; padding-left: 20px; border-left: 2px solid #e2e8f0; margin-top: 10px; }
        .cts-day-item { position: relative; margin-bottom: 30px; padding-left: 25px; }
        .cts-day-item:last-child { margin-bottom: 0; }
        .cts-day-dot { 
            position: absolute; left: -31px; top: 0; 
            width: 20px; height: 20px; 
            background: #846429; color: #fff; 
            border-radius: 50%; 
            text-align: center; line-height: 20px; font-size: 10px; font-weight: bold; 
            border: 4px solid #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        .cts-day-title { font-size: 16px; font-weight: 700; color: #2c3e50; margin: 0 0 8px; }
        .cts-day-desc { font-size: 14px; color: #555; line-height: 1.6; margin-bottom: 10px; }
        .cts-day-meta { font-size: 12px; color: #777; background: #f8f9fa; padding: 6px 10px; border-radius: 4px; display: inline-block; }

        /* Sidebar Cards */
        .cts-card { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #eee; }
        .cts-card h4 { margin: 0 0 15px; font-size: 14px; text-transform: uppercase; color: #846429; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; }
        .cts-overview-text { font-size: 13px; color: #555; line-height: 1.6; }
        
        /* Inclusions List */
        .cts-check-list ul { list-style: none; padding: 0; margin: 0; }
        .cts-check-list li { 
            font-size: 13px; color: #444; margin-bottom: 8px; 
            padding-left: 22px; position: relative; 
        }
        .cts-check-list li::before { 
            content: '\2713'; /* Checkmark */
            position: absolute; left: 0; top: 0; 
            color: #27ae60; font-weight: bold; 
        }

        /* Action Button */
        .cts-modal-btn { 
            width: 100%; display: block; text-align: center; 
            background: #846429; color: #fff; 
            padding: 14px; border: none; border-radius: 6px; 
            font-weight: 700; cursor: pointer; transition: 0.2s; 
            font-size: 15px; text-decoration: none;
        }
        .cts-modal-btn:hover { background: #2c3e50; }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .cts-modal-body { grid-template-columns: 1fr; padding: 20px; }
            .cts-hero { height: 200px; }
            .cts-hero-content { flex-direction: column; align-items: flex-start; gap: 10px; }
            .cts-hero-title { font-size: 22px; }
        }
    </style>

    <div class="cts-modal-wrap">
        <div class="cts-hero" style="background-image: url('<?php echo esc_url($img_url); ?>');">
            <div class="cts-hero-overlay"></div>
            <div class="cts-hero-content">
                <h2 class="cts-hero-title"><?php echo esc_html($tour->post_title); ?></h2>
                <div class="cts-hero-meta">
                    <span><span class="dashicons dashicons-clock"></span> <?php echo esc_html($days); ?> Days</span>
                    <span style="border-left:1px solid rgba(255,255,255,0.4); padding-left:15px;">
                        From $<?php echo number_format((float)$price); ?> pp
                    </span>
                </div>
            </div>
        </div>

        <div class="cts-modal-body">
            <div class="cts-main-col">
                <h3 style="margin-top:0; color:#2c3e50;">Day-by-Day Itinerary</h3>
                <div class="cts-timeline">
                    <?php if($itinerary && is_array($itinerary)): 
                        $d_count = 1;
                        foreach($itinerary as $day): 
                            $hid = $day['hotel_mid_range'] ?? ($day['hotel_luxury'] ?? 0);
                            $hotel_name = $hid ? get_the_title(is_array($hid)?$hid[0]:$hid) : 'Accommodation TBC';
                    ?>
                    <div class="cts-day-item">
                        <div class="cts-day-dot"><?php echo $d_count++; ?></div>
                        <h4 class="cts-day-title"><?php echo esc_html($day['title']); ?></h4>
                        <div class="cts-day-desc"><?php echo wpautop($day['desc']); ?></div>
                        <div class="cts-day-meta">
                            <strong><span class="dashicons dashicons-building"></span> Stay:</strong> <?php echo esc_html($hotel_name); ?> 
                            &nbsp;|&nbsp; 
                            <strong><span class="dashicons dashicons-carrot"></span> Meal Plan:</strong> <?php echo esc_html($day['meal'] ?? 'Full Board'); ?>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                        <p style="color:#777; font-style:italic;">Itinerary details coming soon.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cts-sidebar-col">
                <div class="cts-card">
                    <h4>Overview</h4>
                    <div class="cts-overview-text">
                        <?php echo wp_trim_words(strip_tags($overview), 50, '...'); ?>
                    </div>
                </div>

                <?php if(!empty($inclusions)): ?>
                <div class="cts-card">
                    <h4>What's Included</h4>
                    <div class="cts-check-list">
                        <?php echo wpautop($inclusions); ?> 
                    </div>
                </div>
                <?php endif; ?>

                <button class="cts-modal-btn" onclick="openQuoteModal('<?php echo $tour_id; ?>', '<?php echo esc_attr($tour->post_title); ?>'); jQuery('#tourModal').fadeOut();">
                    <span class="dashicons dashicons-edit"></span> Request Quote For a similar Safari
                </button>
            </div>
        </div>
    </div>
    <?php
    wp_send_json_success(['html' => ob_get_clean()]);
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

// --- UNIFIED AJAX HANDLER: Handles both Client & Agent Payments ---
add_action('wp_ajax_cts_init_payment', 'cts_init_payment');
add_action('wp_ajax_nopriv_cts_init_payment', 'cts_init_payment');

function cts_init_payment() {
    // 1. Unified Security Check: Accepts either Client or Agent nonces
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'cts_ajax_nonce') && !wp_verify_nonce($nonce, 'cts_agent_action')) {
        wp_send_json_error(['message' => 'Security verification failed. Please refresh.']);
        return;
    }

    $qid = sanitize_text_field($_POST['quote_id']);
    $uid = get_current_user_id();
    if (!$uid) { 
        wp_send_json_error(['message' => 'Please login to process payment.']); 
        return; 
    }
    
    // 2. Fetch User Quotes
    $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    $target_quote = null;

    if (is_array($quotes)) { 
        foreach ($quotes as $q) { 
            if (isset($q['id']) && $q['id'] === $qid) { 
                $target_quote = $q; 
                break; 
            } 
        } 
    }
    
    if (!$target_quote) {
        wp_send_json_error(['message' => 'Quote record not found.']);
        return;
    }

    // 3. Prepare PesaPal Request
    $u = get_userdata($uid);
    
    // Logic: Try standard phone first, then agent mobile, then default empty
    $phone = get_user_meta($uid, 'phone_number', true);
    if (!$phone) {
        $phone = get_user_meta($uid, '_cts_agent_phone_mobile', true) ?: '';
    }
    
    $amount = floatval($target_quote['total']);
    $desc = "Safari Payment Ref: " . $qid;

    $pp = new CTS_PesaPal();
    $res = $pp->submit_order(
        $qid, 
        $amount, 
        $u->user_email, 
        $u->first_name ?: $u->display_name, 
        $u->last_name ?: '', 
        $phone, 
        $desc, 
        $uid
    );

    // 4. Return Redirect URL
    if ($res['success'] ?? false) {
        wp_send_json_success(['redirect_url' => $res['url']]);
    } else {
        wp_send_json_error(['message' => $res['message'] ?? 'PesaPal API Connection Error']);
    }
}

// --- ADMIN: REGISTER IPN HANDLER ---
add_action('wp_ajax_cts_register_pesapal_ipn', function() {
    if (!current_user_can('manage_options')) wp_send_json_error();
    
    $pp = new CTS_PesaPal();
    $res = $pp->register_ipn();
    
    if (isset($res['success'])) {
        $opts = get_option('cts_settings', []);
        $opts['pesapal_ipn_id'] = $res['ipn_id'];
        update_option('cts_settings', $opts);
        wp_send_json_success(['ipn_id' => $res['ipn_id'], 'message' => 'IPN Registered Successfully!']);
    } else {
        wp_send_json_error(['message' => $res['error'] ?? 'Unknown PesaPal Error']);
    }
});

// --- GLOBAL IPN LISTENER: Updates Status Automatically on Payment ---
add_action('init', 'cts_pesapal_ipn_listener');
function cts_pesapal_ipn_listener() {
    if (isset($_GET['cts_pesapal_ipn']) && isset($_GET['OrderTrackingId'])) {
        $tracking_id = sanitize_text_field($_GET['OrderTrackingId']);
        $ref = sanitize_text_field($_GET['OrderMerchantReference']);
        
        $pp = new CTS_PesaPal();
        $status_data = $pp->get_transaction_status($tracking_id);
        
        // Check if status is COMPLETED
        if ($status_data && isset($status_data->payment_status_description) && strtoupper($status_data->payment_status_description) === 'COMPLETED') {
            
            // Reference format used in submit_order: "QUOTEID-TIMESTAMP" or "QUOTEID-USERID-TIMESTAMP"
            $parts = explode('-', $ref);
            if (count($parts) >= 2) {
                $real_quote_id = $parts[0] . '-' . $parts[1]; // Handles AG-XXXXXX or CQ-XXXXXX
                
                // We need to find which user this quote belongs to
                // In a high-traffic system, you'd use a separate 'orders' table, 
                // but for this meta-based system, we'll look for the quote across users if needed, 
                // or use the UID if we passed it in the reference.
                
                $users = get_users(['meta_key' => '_cts_saved_quotes']);
                foreach ($users as $user) {
                    $quotes = get_user_meta($user->ID, '_cts_saved_quotes', true);
                    if (!is_array($quotes)) continue;
                    
                    $updated = false;
                    foreach ($quotes as &$q) {
                        // Match by reference prefix
                        if (strpos($ref, $q['id']) === 0) {
                            $q['status'] = 'paid_full';
                            $q['payment_ref'] = $tracking_id;
                            $q['payment_date'] = current_time('mysql');
                            $q['paid_amount'] = $q['total'];
                            $updated = true;
                            break;
                        }
                    }
                    if ($updated) {
                        update_user_meta($user->ID, '_cts_saved_quotes', $quotes);
                        break; // Stop looking once found and updated
                    }
                }
            }
        }
        
        // PesaPal requires this JSON response to acknowledge the IPN
        header("Content-Type: application/json");
        echo json_encode([
            "orderNotificationType" => "IPNCHANGE", 
            "orderTrackingId" => $tracking_id, 
            "orderMerchantReference" => $ref, 
            "status" => 200
        ]);
        exit;
    }
}
add_action('wp_ajax_cts_admin_send_quote_mail', function() {
    check_ajax_referer('cts_admin_booking_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $uid = intval($_POST['uid']);
    $qid = sanitize_text_field($_POST['qid']);
    
    // 1. Fetch the quote data
    $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    $target = null;
    foreach($quotes as $q) { if($q['id'] === $qid) { $target = $q; break; } }

    if (!$target) wp_send_json_error(['message' => 'Quote not found.']);

    // 2. Prepare the Email
    $u = get_userdata($uid);
    $subject = "Your Safari Quote: " . $qid;
    $message = "Hello " . $u->display_name . ",\n\nYour requested safari quote is ready for review. You can view it here: " . $target['pdf_link'];
    
    // 3. Send via wp_mail (or your SMTP/API provider)
    $sent = wp_mail($u->user_email, $subject, $message);

    if ($sent) {
        wp_send_json_success(['message' => 'Email sent to ' . $u->user_email]);
    } else {
        wp_send_json_error(['message' => 'Mail delivery failed. Check server logs.']);
    }
});
/* ==========================================================================
   33. MODERN AGENT PORTAL (Matches Client Dashboard Design)
   ========================================================================== */

// 1) REWRITE + QUERY VAR
if (!has_action('init', 'cts_register_portal_rewrite')) {
    add_action('init', 'cts_register_portal_rewrite');
    function cts_register_portal_rewrite() {
        add_rewrite_rule('^agent-portal/?$', 'index.php?cts_agent_portal=1', 'top');
        add_rewrite_tag('%cts_agent_portal%', '([0-1]{1})');
    }
}

// 2) PORTAL RENDER
add_action('template_redirect', 'cts_load_agent_portal_template');
function cts_load_agent_portal_template() {
    if ((int) get_query_var('cts_agent_portal') !== 1) return;

    if (!is_user_logged_in()) { wp_redirect(home_url('/my-dashboard/')); exit; }

    $u = wp_get_current_user();
    if (!in_array('travel_agent', (array) $u->roles, true) && !in_array('administrator', (array) $u->roles, true)) {
        wp_die('<div style="text-align:center;padding:50px;"><h1>⛔ Access Denied</h1><p>Restricted to Travel Agents.</p><a href="'.esc_url(home_url()).'">Return Home</a></div>');
    }

    $uid = (int) $u->ID;
    $status = get_user_meta($uid, '_cts_account_status', true);
    // Allow admin to bypass approval check for testing, otherwise check status
    $is_approved = ($status === 'approved' || in_array('administrator', (array) $u->roles, true));
    
    $ag_company = get_user_meta($uid, '_cts_agent_company', true) ?: $u->display_name;

    // Agent Logo
    $ag_logo_id = get_user_meta($uid, '_cts_agent_logo', true);
    $ag_logo_url = '';
    if ($ag_logo_id) {
        $ag_logo_url = wp_get_attachment_image_url($ag_logo_id, 'medium_large');
        if (!$ag_logo_url) $ag_logo_url = wp_get_attachment_url($ag_logo_id);
    }

    // Stats Calculation
    $all_quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    if (!is_array($all_quotes)) $all_quotes = [];

    // SORT: Newest First
    usort($all_quotes, function($a, $b) {
        $t1 = $a['created_at'] ?? 0;
        $t2 = $b['created_at'] ?? 0;
        $t2 - $t1;
    });

    $total_sales = 0;
    $comm_rate = get_user_meta($uid, '_cts_agent_commission_rate', true);
    $commission_percent = $comm_rate ? floatval($comm_rate) : 0.10;
    $total_commission = 0;
    $negotiations = [];
    $confirmed_list = [];

    foreach ($all_quotes as $q) {
        $amt = floatval($q['total'] ?? 0);
        $st = strtolower($q['status'] ?? 'pending');
        if (in_array($st, ['confirmed','paid_full','paid_partial'], true)) {
            $confirmed_list[] = $q;
            $total_sales += $amt;
            $total_commission += ($amt * $commission_percent);
        } else {
            $negotiations[] = $q;
        }
    }

    // Assets
    wp_enqueue_media();
    wp_enqueue_script('jquery');

    // Data for builder
    $dests_terms = get_terms(['taxonomy' => 'destination', 'hide_empty' => false]);
    $dests = [];
    if (!is_wp_error($dests_terms)) {
        foreach ($dests_terms as $t) $dests[] = ['term_id' => (int)$t->term_id, 'name' => $t->name];
    }

    $vehicles_posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1, 'post_status'=>'publish']);

    // Drop-offs
    $dropoffs_raw = get_posts(['post_type'=>'airport', 'numberposts'=>-1, 'post_status'=>'publish']);
    $dropoffs_data = [];
    foreach($dropoffs_raw as $d) {
        $terms = get_the_terms($d->ID, 'destination');
        $dest_ids = [];
        if($terms && !is_wp_error($terms)) foreach($terms as $t) $dest_ids[] = (int)$t->term_id;
        if(empty($dest_ids)) $dest_ids = ['global'];
        $dropoffs_data[] = ['name' => $d->post_title, 'dests' => $dest_ids];
    }

    $agentNonce = wp_create_nonce('cts_agent_action');
    $ajaxUrl = admin_url('admin-ajax.php');

    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Agent Portal - <?php echo esc_html($ag_company); ?></title>
        <?php wp_head(); ?>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dashicons/4.6.3/css/dashicons.min.css">
        <style>
            /* --- 1. GLOBAL RESETS --- */
            #wpadminbar { display: none !important; }
            html { margin-top: 0 !important; }
            body { 
                margin: 0; padding: 0; 
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; 
                background: #f8f9fa; 
                color: #2c3e50; 
                overflow-x: hidden; 
            }
            * { box-sizing: border-box; }

            /* --- 2. LAYOUT STRUCTURE --- */
            .cts-dash-wrap { display: flex; min-height: 100vh; width: 100%; }
            .cts-sidebar { width: 280px; background: #2c3e50; color: #fff; display: flex; flex-direction: column; position: fixed; height: 100%; overflow-y: auto; left: 0; top: 0; z-index: 100; }
            .cts-main { flex: 1; margin-left: 280px; width: calc(100% - 280px); display: flex; flex-direction: column; position: relative; }

            /* Header */
            .cts-header { background: #fff; padding: 20px 40px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 90; width: 100%; }

            /* Tab Content Area */
            .cts-tab-content { display: none; padding: 30px; width: 100%; animation: fadeIn 0.4s; }
            .cts-tab-content.active { display: block; }
            @keyframes fadeIn { from { opacity:0; transform:translateY(5px); } to { opacity:1; transform:translateY(0); } }

            /* --- 3. UI COMPONENTS & GRIDS --- */
            .cts-profile-mini { padding: 30px 20px; text-align: center; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
            .cts-avatar-wrap { width: 80px; height: 80px; margin: 0 auto 15px; border-radius: 50%; border: 3px solid #846429; overflow: hidden; background: #846429; cursor: pointer; position: relative; }
            .cts-avatar-wrap:hover:after { content:'Upload Logo'; position: absolute; bottom: 0; left: 0; width: 100%; background: rgba(0,0,0,0.6); color: #fff; font-size: 9px; padding: 2px 0; text-align: center; }
            .cts-avatar-img { width: 100%; height: 100%; object-fit: cover; }
            .cts-avatar-initial { font-size: 32px; color: #fff; line-height: 80px; font-weight: 700; }
            
            .nav-menu { padding: 20px 0; }
            .nav-link { padding: 16px 25px; color: rgba(255,255,255,0.8); cursor: pointer; display: flex; align-items: center; gap: 15px; transition: 0.2s; font-size: 14px; text-decoration: none; }
            .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: #fff; border-left: 4px solid #846429; }
            .nav-link.locked:hover { background: none; border-left: none; color: rgba(255,255,255,0.5); cursor: not-allowed; }

            /* SECTION CONTAINER (Full Width Fix) */
            .section-container { width: 100%; max-width: none; margin: 0; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.03); }

            /* Grids */
            .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
            .stat-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.04); border-top: 4px solid #846429; }
            .stat-num { font-size: 24px; font-weight: 700; color: #2c3e50; margin-top: 5px; }
            .stat-label { font-size: 11px; text-transform: uppercase; color: #888; font-weight: 600; letter-spacing: 0.5px; }

            .quote-grid, .pkg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
            .quote-card, .pkg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0; transition: 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.02); display: flex; flex-direction: column; overflow: hidden; }
            .quote-card:hover, .pkg-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); border-color: #846429; }
            
            .pkg-img { height: 180px; width: 100%; object-fit: cover; background: #eee; }
            .pkg-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
            .pkg-title { font-size: 16px; font-weight: 700; margin: 0 0 10px; color: #2c3e50; line-height: 1.3; }
            .pkg-meta { display: flex; justify-content: space-between; font-size: 13px; color: #777; margin-bottom: 15px; border-bottom: 1px solid #f0f0f0; padding-bottom: 10px; }
            .pkg-actions { margin-top: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
            
            .btn-pkg { padding: 8px; border: 1px solid #ddd; background: #fff; border-radius: 4px; cursor: pointer; font-weight: 600; color: #444; transition: 0.2s; text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 5px; font-size: 12px; }
            .btn-pkg:hover { background: #f9f9f9; }
            .btn-pkg.primary { background: #2c3e50; color: #fff; border-color: #2c3e50; }
            .btn-pkg.primary:hover { background: #1a252f; }
            .button-hero { background: #846429; color: #fff; padding: 12px 25px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; width: 100%; }

            /* CHAT STYLES (WhatsApp-like) */
            .chat-interface { display: flex; flex-direction: column; height: 650px; background: #e5ddd5; border-radius: 8px; overflow: hidden; position: relative; border: 1px solid #d1d7db; }
            .chat-header { background: #075e54; color: #fff; padding: 10px 15px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.2); z-index: 10; }
            .chat-avatar { width: 40px; height: 40px; border-radius: 50%; background: #075e54; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; font-size: 20px; }
            .chat-info { display: flex; flex-direction: column; }
            .chat-name { font-weight: 600; font-size: 15px; }
            .chat-status { font-size: 12px; opacity: 0.85; }
            
            .chat-messages { flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); /* WA BG */ }
            
            .msg-bubble { max-width: 75%; padding: 6px 7px 8px 9px; border-radius: 7.5px; position: relative; font-size: 14.2px; line-height: 19px; box-shadow: 0 1px 0.5px rgba(0,0,0,0.13); word-wrap: break-word; }
            .msg-sent { align-self: flex-end; background: #dcf8c6; border-top-right-radius: 0; }
            .msg-received { align-self: flex-start; background: #fff; border-top-left-radius: 0; }
            
            /* Message Media */
            .msg-image img { max-width: 100%; border-radius: 6px; cursor: pointer; margin-bottom: 5px; }
            .msg-file { display: flex; align-items: center; gap: 10px; background: rgba(0,0,0,0.05); padding: 10px; border-radius: 6px; text-decoration: none; color: #333; font-weight: 500; font-size: 13px; }
            .msg-file:hover { background: rgba(0,0,0,0.1); }
            .msg-file .dashicons { font-size: 24px; color: #e74c3c; height: 24px; width: 24px; }
            
            .msg-meta { float: right; margin-left: 7px; margin-top: 4px; display: flex; align-items: center; gap: 3px; font-size: 11px; color: rgba(0,0,0,0.45); height: 15px; }
            .tick-icon { font-size: 16px; font-weight: bold; }
            .tick-blue { color: #34b7f1; } .tick-grey { color: #999; }

            /* QUICK QUESTIONS */
            .quick-questions { padding: 10px; background: #f0f0f0; display: flex; gap: 8px; overflow-x: auto; white-space: nowrap; border-top: 1px solid #ddd; -ms-overflow-style: none; scrollbar-width: none; }
            .quick-questions::-webkit-scrollbar { display: none; }
            .quick-chip { background: #fff; border: 1px solid #ccc; border-radius: 15px; padding: 6px 12px; font-size: 12px; color: #54656f; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 5px; }
            .quick-chip:hover { background: #dcf8c6; border-color: #075e54; color: #075e54; }

            .chat-footer { background: #f0f0f0; padding: 10px; display: flex; align-items: center; gap: 10px; z-index: 10; }
            .chat-input { flex: 1; padding: 12px 15px; border-radius: 20px; border: none; outline: none; font-size: 15px; background: #fff; }
            .chat-action-btn { background: none; border: none; cursor: pointer; color: #54656f; font-size: 24px; padding: 5px; transition: 0.2s; }
            .chat-action-btn:hover { color: #075e54; }
            .chat-action-btn.recording { color: #e74c3c; animation: pulse 1.5s infinite; }
            @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
            #chat-file-input { display: none; }

            /* Forms */
            .form-section-title { font-size: 14px; font-weight: 700; color: #846429; margin: 30px 0 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; }
            .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 15px; }
            .cts-input { width: 100%; padding: 12px; border: 1px solid #dfe6e9; border-radius: 6px; box-sizing: border-box; font-size: 14px; transition: 0.2s; }
            .cts-input:focus { border-color: #846429; outline: none; }
            label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: #555; text-transform: uppercase; }
            .itinerary-row { background: #fcfcfc; border: 1px solid #eee; border-radius: 8px; padding: 20px; margin-bottom: 15px; position: relative; }
            .itinerary-row:before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: #ddd; border-top-left-radius: 8px; border-bottom-left-radius: 8px; }

            /* Mobile Elements */
            .cts-mobile-topbar, .cts-overlay, .cts-hamburger { display: none; }

            @media (max-width: 900px) {
                .cts-dash-wrap { display: block !important; }
                .cts-main { display: block !important; margin-left: 0 !important; width: 100% !important; padding-top: 0 !important; }
                .cts-sidebar { transform: translateX(-105%); transition: transform 0.3s ease; z-index: 9999; width: 280px; position: fixed; top: 0; left: 0; bottom: 0; display: flex; }
                body.cts-sidebar-open .cts-sidebar { transform: translateX(0); }
                .cts-mobile-topbar { display: flex !important; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 120; background: #fff; border-bottom: 1px solid #e2e8f0; padding: 10px 15px; }
                .cts-hamburger { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; cursor: pointer; color: #333; font-size: 20px; }
                .cts-overlay { display: block; position: fixed; inset: 0; background: rgba(0,0,0,0.45); opacity: 0; pointer-events: none; transition: 0.2s; z-index: 9000; }
                body.cts-sidebar-open .cts-overlay { opacity: 1; pointer-events: auto; }
                .cts-header { padding: 20px !important; display: block !important; height: auto !important; border-bottom: none !important; }
                .cts-header > div { width: 100% !important; text-align: left !important; margin-bottom: 15px !important; }
                .cts-header div[style*="text-align:right"] { text-align: left !important; align-items: flex-start !important; }
                .cts-tab-content { padding: 15px !important; }
                .section-container { padding: 20px !important; }
                .quote-grid, .pkg-grid, .form-grid { grid-template-columns: 1fr !important; gap: 15px !important; }
                .stat-grid { grid-template-columns: 1fr 1fr !important; gap: 10px !important; }
            }
        </style>
    </head>
    <body>
        <div class="cts-mobile-topbar">
            <button class="cts-hamburger"><span class="dashicons dashicons-menu"></span></button>
            <div style="font-weight:bold; color:#2c3e50;"><?php echo esc_html($ag_company); ?></div>
            <div style="width:44px;"></div>
        </div>
        <div class="cts-overlay"></div>

        <div class="cts-dash-wrap">
            <div class="cts-sidebar">
                <div class="cts-profile-mini">
                    <div class="cts-avatar-wrap" onclick="document.getElementById('logoUpload').click();">
                        <?php if($ag_logo_url): ?>
                            <img src="<?php echo esc_url($ag_logo_url); ?>" class="cts-avatar-img" id="sidebarLogo">
                        <?php else: ?>
                            <div class="cts-avatar-initial" id="sidebarInitial"><?php echo esc_html(strtoupper(substr($ag_company,0,1))); ?></div>
                            <img src="" class="cts-avatar-img" id="sidebarLogo" style="display:none;">
                        <?php endif; ?>
                    </div>
                    <div style="font-weight:bold; font-size:15px; margin-bottom:5px;"><?php echo esc_html($ag_company); ?></div>
                    <div style="font-size:11px; opacity:0.6; text-transform:uppercase; letter-spacing:1px;">Agent ID: <?php echo (int)$uid; ?></div>
                </div>

                <div class="nav-menu">
                    <?php 
                    // Dynamic Menu Construction based on approval status
                    $menu_items = [
                        ['id'=>'dashboard', 'icon'=>'chart-area', 'label'=>'Dashboard'],
                        ['id'=>'packages', 'icon'=>'palmtree', 'label'=>'Safari Packages'],
                        ['id'=>'plan_safari', 'icon'=>'airplane', 'label'=>'Plan Client Safari'],
                        ['id'=>'bookings', 'icon'=>'groups', 'label'=>'All Quotes'],
                        ['id'=>'confirmed_safaris', 'icon'=>'yes-alt', 'label'=>'Confirmed Safaris'],
                        ['id'=>'support_chat', 'icon'=>'whatsapp', 'label'=>'Support Chat'],
                        ['id'=>'profile', 'icon'=>'id', 'label'=>'Agency Profile'],
                    ];

                    foreach($menu_items as $item) {
                        // Logic: If not approved, everything is locked EXCEPT 'profile'.
                        $is_locked = (!$is_approved && $item['id'] !== 'profile');
                        
                        // Active Logic: If approved, dashboard is default. If not, profile is default.
                        $is_active = ($is_approved && $item['id'] === 'dashboard') || (!$is_approved && $item['id'] === 'profile');
                        
                        $cls = $is_active ? 'nav-link active' : 'nav-link';
                        if($is_locked) $cls .= ' locked';
                        
                        // Styles & Events
                        $style = $is_locked ? 'opacity:0.5; cursor:not-allowed;' : '';
                        $onclick = $is_locked ? "alert('Account pending approval. Please complete your profile.'); return false;" : "switchTab('{$item['id']}', this)";
                        
                        // Render
                        echo '<div class="'.esc_attr($cls).'" onclick="'.$onclick.'" style="'.$style.'">';
                        echo '<span class="dashicons dashicons-'.esc_attr($item['icon']).'"></span> '.esc_html($item['label']);
                        if($is_locked) {
                            echo '<span class="dashicons dashicons-lock" style="font-size:16px; margin-left:auto; opacity:0.7;"></span>';
                        }
                        echo '</div>';
                    }
                    ?>
                    <a href="<?php echo esc_url(wp_logout_url(home_url('/agent-portal/'))); ?>" class="nav-link" style="color:#ff6b6b; margin-top:20px;"><span class="dashicons dashicons-migrate"></span> Log Out</a>
                </div>
            </div>

            <div class="cts-main">
                <div class="cts-header">
                    <div>
                        <h2 style="margin:0; color:#2c3e50;">Hello, <?php echo esc_html($u->first_name ?: $u->display_name); ?></h2>
                        <p style="margin:5px 0 0; color:#666; font-size:13px;">Here is your performance overview.</p>
                    </div>
                    
                    <div style="text-align:right; display:flex; flex-direction:column; align-items:flex-end; gap:5px;">
                        <div style="background:#fff; border:1px solid #e2e8f0; padding:5px 10px; border-radius:20px; display:flex; align-items:center; gap:8px; font-size:12px; color:#555;">
                            <span class="dashicons dashicons-clock" style="color:#846429;"></span>
                            <span id="agent-live-clock" style="font-weight:700; font-variant-numeric:tabular-nums;">--:--:--</span>
                            <select id="agent-timezone" style="border:none; background:transparent; font-size:11px; color:#888; cursor:pointer; outline:none;">
                                <option value="Africa/Nairobi">Nairobi (EAT)</option>
                                <option value="UTC">UTC</option>
                                <option value="Europe/London">London (GMT)</option>
                                <option value="America/New_York">New York (EST)</option>
                                <option value="Asia/Dubai">Dubai (GST)</option>
                            </select>
                        </div>
                        <div style="font-weight:bold; color:#846429; font-size:14px; margin-top:4px;">
                            Status: <?php echo $is_approved ? '<span style="color:#27ae60">Active Agent</span>' : '<span style="color:#e67e22">Pending Approval</span>'; ?>
                        </div>
                    </div>
                </div>

                <?php if(!$is_approved): ?>
                <div style="background:#fff3cd; color:#856404; padding:15px; border-bottom:1px solid #ffeeba; display:flex; align-items:center; gap:10px; font-size:14px;">
                    <span class="dashicons dashicons-warning" style="font-size:20px;"></span>
                    <strong>Account Pending Approval:</strong> Your account is currently under review. You can only update your profile details. Please complete your profile to speed up verification.
                </div>
                <?php endif; ?>

                <div id="dashboard" class="cts-tab-content <?php echo $is_approved ? 'active' : ''; ?>">
                    <div class="stat-grid">
                        <div class="stat-card"><div class="stat-label">Total Confirmed Sales</div><div class="stat-num">$<?php echo number_format((float)$total_sales, 2); ?></div></div>
                        <div class="stat-card" style="border-top-color:#27ae60;"><div class="stat-label">Commission Earned</div><div class="stat-num" style="color:#27ae60;">$<?php echo number_format((float)$total_commission, 2); ?></div></div>
                        <div class="stat-card" style="border-top-color:#3498db;"><div class="stat-label">Total Quotes</div><div class="stat-num"><?php echo count($all_quotes); ?></div></div>
                        <div class="stat-card" style="border-top-color:#e74c3c;"><div class="stat-label">Pending Negotiation</div><div class="stat-num"><?php echo count($negotiations); ?></div></div>
                    </div>
                    
                    <div class="section-container" style="margin-bottom:30px; border-left:4px solid #846429;">
                        <h3 style="margin-top:0; color:#2c3e50; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                            <span class="dashicons dashicons-book-alt"></span> Agent Safari Planning Guide
                        </h3>
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:30px;">
                            <div>
                                <h4 style="color:#846429; font-size:14px; margin-bottom:10px;">1. Client Profiling & Logistics</h4>
                                <ul style="font-size:13px; color:#555; list-style:none; padding:0; line-height:1.8;">
                                    <li><strong>💎 Client Type:</strong> Identify if Budget, Mid-Range, Luxury, or Ultra-Luxury.</li>
                                    <li><strong>🎯 Purpose:</strong> Honeymoon? Photography? Family?</li>
                                    <li><strong>🚙 Vehicles:</strong> 4x4 Landcruisers (Max 7, Rec 6).</li>
                                </ul>
                            </div>
                            <div>
                                <h4 style="color:#846429; font-size:14px; margin-bottom:10px;">2. Family & Park Regulations</h4>
                                <ul style="font-size:13px; color:#555; list-style:none; padding:0; line-height:1.8;">
                                    <li><strong>👶 Children (0-3 Yrs):</strong> Baby chair provided free.</li>
                                    <li><strong>🗣️ Language:</strong> Confirm guide language early.</li>
                                    <li><strong>🛑 Park Rules:</strong> No off-roading, no drones.</li>
                                </ul>
                            </div>
                        </div>
                        
                        <?php 
                        $opts = get_option('cts_settings', []); 
                        $pay_methods = $opts['pay_details'] ?? 'Bank Transfer / PesaPal';
                        $cancel_policy = $opts['cancel_policy'] ?? 'Standard cancellation terms apply.';
                        $pay_terms = $opts['pay_terms'] ?? '50% Deposit to confirm, Balance 30 days before travel.';
                        ?>
                        <div style="margin-top:25px; background:#f9f9f9; padding:20px; border-radius:6px; border:1px solid #eee;">
                            <h4 style="color:#2c3e50; font-size:13px; margin:0 0 15px 0;">Finance & Company Policies</h4>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:20px; font-size:12px; color:#666;">
                                <div><strong style="color:#333;">💳 Payment Methods</strong><br><?php echo nl2br(esc_html($pay_methods)); ?></div>
                                <div><strong style="color:#333;">📅 Payment Terms</strong><br><?php echo nl2br(esc_html($pay_terms)); ?></div>
                                <div><strong style="color:#333;">🔄 Refund Policy</strong><br><?php echo nl2br(esc_html($cancel_policy)); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="section-container">
                        <h3 style="margin-top:0;">Recent Activity</h3>
                        <?php if(!empty($all_quotes)): ?>
                            <div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                                <table style="width:100%; min-width:600px; border-collapse:collapse; margin-top:15px; font-size:13px;">
                                    <tr style="text-align:left; color:#888; border-bottom:2px solid #eee;">
                                        <th style="padding:12px; white-space:nowrap;">Ref #</th>
                                        <th style="padding:12px; white-space:nowrap;">Client</th>
                                        <th style="padding:12px; white-space:nowrap;">Date</th>
                                        <th style="padding:12px; white-space:nowrap;">Status</th>
                                        <th style="padding:12px; white-space:nowrap;">Amount</th>
                                        <th style="padding:12px; white-space:nowrap;">Comm.</th>
                                    </tr>
                                    <?php foreach(array_slice(array_reverse($all_quotes), 0, 5) as $q):
                                        $st = strtolower($q['status'] ?? 'negotiation');
                                        $st_bg = (in_array($st, ['confirmed','paid_full','paid_partial'], true)) ? '#d4edda' : '#fff3cd';
                                        $st_col = (in_array($st, ['confirmed','paid_full','paid_partial'], true)) ? '#155724' : '#856404';
                                        $q_total = floatval($q['total'] ?? 0);
                                        $q_comm = $q_total * $commission_percent;
                                    ?>
                                    <tr style="border-bottom:1px solid #f5f5f5;">
                                        <td style="padding:12px; font-weight:bold;"><?php echo esc_html(substr((string)($q['id'] ?? ''), -6)); ?></td>
                                        <td style="padding:12px;"><?php echo esc_html($q['client_name'] ?? '-'); ?></td>
                                        <td style="padding:12px; white-space:nowrap;"><?php echo esc_html($q['date'] ?? '-'); ?></td>
                                        <td style="padding:12px;"><span style="background:<?php echo $st_bg; ?>; color:<?php echo $st_col; ?>; padding:3px 8px; border-radius:10px; font-size:10px; font-weight:bold; text-transform:uppercase; white-space:nowrap;"><?php echo esc_html($st); ?></span></td>
                                        <td style="padding:12px;">$<?php echo number_format((float)$q_total, 2); ?></td>
                                        <td style="padding:12px; color:#666;">$<?php echo number_format((float)$q_comm, 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="padding:30px; text-align:center; color:#999;"><p>No activity yet. Start by planning a safari.</p></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="packages" class="cts-tab-content">
                    <div class="section-container">
                        <h3 style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">Exclusive Agent Packages</h3>
                        <div id="pkg-list" class="pkg-grid">
                            <?php 
                            $pkgs = get_posts(['post_type'=>'tours','posts_per_page'=>6,'post_status'=>'publish']); 
                            if($pkgs): foreach($pkgs as $p): 
                                $img = get_the_post_thumbnail_url($p->ID, 'medium_large');
                                $days = get_post_meta($p->ID, '_tour_days', true);
                                $price = get_post_meta($p->ID, '_base_price_adult', true);
                            ?>
                            <div class="pkg-card">
                                <?php if($img): ?><img src="<?php echo esc_url($img); ?>" class="pkg-img"><?php else: ?><div class="pkg-img" style="background:#eee;"></div><?php endif; ?>
                                <div class="pkg-body">
                                    <div class="pkg-title"><?php echo esc_html($p->post_title); ?></div>
                                    <div class="pkg-meta">
                                        <span><?php echo $days; ?> Days</span>
                                        <span>From <strong>$<?php echo number_format((float)$price); ?></strong></span>
                                    </div>
                                    <div class="pkg-actions">
                                        <button class="btn-pkg" onclick="viewTourDetails(<?php echo $p->ID; ?>)">View Details</button>
                                        <button class="btn-pkg primary" onclick="openQuoteModal('<?php echo $p->ID; ?>', '<?php echo esc_attr($p->post_title); ?>')">Quote This</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; else: echo '<p>No packages found.</p>'; endif; ?>
                        </div>
                        <?php if(count($pkgs) >= 6): ?>
                        <div style="text-align:center; margin-top:30px;"><button id="load-more-pkgs" class="button-hero" style="width:auto;" data-page="1">Load More Packages</button></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="confirmed_safaris" class="cts-tab-content">
                    <div class="section-container">
                        <h3 style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">Confirmed Safaris</h3>
                        <?php if($confirmed_list): 
                            $opts = get_option('cts_settings', []);
                            $pool_ids = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
                            $pool_urls = [];
                            foreach($pool_ids as $pid) { $src = wp_get_attachment_image_url($pid, 'medium_large'); if($src) $pool_urls[] = $src; }
                            if(empty($pool_urls)) $pool_urls[] = 'https://source.unsplash.com/800x600/?safari,wildlife';
                        ?>
                            <div class="quote-grid">
                            <?php foreach($confirmed_list as $q):
                                $qid = $q['id'];
                                $client = $q['client_name'] ?? 'Guest';
                                $tour    = $q['tour_title'] ?? 'Custom Safari';
                                $date    = $q['date'] ?? '-';
                                $total   = number_format((float)($q['total']??0), 2);
                                $st      = strtolower($q['status'] ?? '');
                                $pax     = (int)($q['adults']??0) + (int)($q['kids']??0);
                                
                                $img_src = '';
                                if(!empty($q['tour_id'])) $img_src = get_the_post_thumbnail_url($q['tour_id'], 'medium_large');
                                if(!$img_src) $img_src = $pool_urls[hexdec(substr(md5($qid), 0, 2)) % count($pool_urls)];
                                
                                $base_link = home_url('/?cts_print=1&qid='.$qid.'&uid='.$uid);
                                $view_url  = $base_link . '&doc_type=itinerary';
                                $inv_url   = $base_link . '&doc_type=invoice';
                                $rec_url   = $base_link . '&doc_type=receipt';
                                $vouch_url = $base_link . '&doc_type=voucher';
                                
                                $show_pay = ($st === 'confirmed' || $st === 'paid_partial');
                                $show_receipt = ($st === 'paid_partial' || $st === 'paid_full');
                                $show_voucher = ($st === 'paid_full');
                            ?>
                                <div class="quote-card" style="border-left:5px solid #27ae60; padding:0; overflow:hidden;">
                                    <div style="height:140px; background:url('<?php echo esc_url($img_src); ?>') center/cover; position:relative;">
                                        <div style="position:absolute; top:10px; right:10px; background:rgba(0,128,0,0.9); color:#fff; padding:4px 10px; font-size:10px; font-weight:bold; border-radius:4px; text-transform:uppercase;">Confirmed</div>
                                        <div style="position:absolute; bottom:0; left:0; right:0; background:linear-gradient(transparent, rgba(0,0,0,0.7)); padding:15px; color:#fff;">
                                            <div style="font-weight:bold; font-size:15px;"><?php echo esc_html($client); ?></div>
                                            <div style="font-size:11px; opacity:0.9;"><?php echo esc_html($tour); ?></div>
                                        </div>
                                    </div>
                                    <div style="padding:15px;">
                                        <div style="display:flex; justify-content:space-between; font-size:13px; border-bottom:1px dashed #eee; padding-bottom:10px; margin-bottom:15px;">
                                            <span><?php echo esc_html($date); ?></span>
                                            <span><strong><?php echo $pax; ?> Pax</strong></span>
                                            <strong style="color:#27ae60;">$<?php echo $total; ?></strong>
                                        </div>
                                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                                            <a href="<?php echo esc_url($view_url); ?>" target="_blank" class="btn-pkg" style="display:flex; align-items:center; justify-content:center; gap:4px; border-color:#eee; color:#555;">
                                                <span class="dashicons dashicons-visibility"></span> View
                                            </a>
                                            <a href="<?php echo esc_url($inv_url); ?>" target="_blank" class="btn-pkg primary" style="display:flex; align-items:center; justify-content:center; gap:4px;">
                                                <span class="dashicons dashicons-media-spreadsheet"></span> Invoice
                                            </a>
                                            <?php if($show_pay): ?>
    <button type="button" class="btn-pkg primary cts-pay-btn" 
            data-qid="<?php echo esc_attr($qid); ?>" 
            style="background:#27ae60; border-color:#27ae60; display:flex; align-items:center; justify-content:center; gap:4px;">
        <span class="dashicons dashicons-cart"></span> Pay Now
    </button>
<?php endif; ?>
                                            <?php if($show_receipt): ?>
                                                <a href="<?php echo esc_url($rec_url); ?>" target="_blank" class="btn-pkg" style="background:#f0f0f0; color:#333; border-color:#ccc; display:flex; align-items:center; justify-content:center; gap:4px;">
                                                    <span class="dashicons dashicons-money-alt"></span> Receipt
                                                </a>
                                            <?php endif; ?>
                                            <?php if($show_voucher): ?>
                                                <a href="<?php echo esc_url($vouch_url); ?>" target="_blank" class="btn-pkg" style="background:#e67e22; color:#fff; border-color:#e67e22; grid-column: span 2; display:flex; align-items:center; justify-content:center; gap:4px;">
                                                    <span class="dashicons dashicons-tickets-alt"></span> Download Voucher
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="text-align:center; padding:30px; color:#999;">No confirmed safaris yet.</p>
                        <?php endif; ?>
                </div>
            </div>

            <div id="plan_safari" class="cts-tab-content">
                <div class="section-container">
                    <h3>Create Custom Itinerary</h3>
                    <form id="agent-quote-form">
                        <div class="form-grid">
                            <div class="form-group"><label>Client Name</label><input type="text" name="client_name" class="cts-input" required></div>
                            <div class="form-group"><label>Start Date</label><input type="date" id="cq_start" class="cts-input" required></div>
                            <div class="form-group"><label>Days</label><input type="number" id="cq_days" class="cts-input" value="3" min="1"></div>
                            <div class="form-group"><label>Adults</label><input type="number" id="cq_adults" class="cts-input" value="2" min="1"></div>
                            <div class="form-group"><label>Children</label><input type="number" id="cq_kids" class="cts-input" value="0" min="0"></div>
                            <div class="form-group">
                                <label>Vehicle</label>
                                <select id="cq_vehicle" class="cts-input">
                                    <?php foreach($vehicles_posts as $v) echo '<option value="'.$v->ID.'">'.$v->post_title.'</option>'; ?>
                                </select>
                            </div>
                        </div>
                        <div id="child-ages-container" style="display:none; margin-bottom:20px; padding:15px; background:#fef9c3; border-radius:6px;">
                            <label>Child Ages</label>
                            <div id="child-ages-inputs" style="display:flex; gap:10px; flex-wrap:wrap;"></div>
                        </div>
                        <div class="itinerary-builder-wrapper">
                            <h4 style="margin:20px 0 10px;">Itinerary Details</h4>
                            <div id="client-itinerary-rows"></div>
                        </div>
                        <div class="form-footer" style="margin-top:25px;">
                            <div id="cq_loading" style="display:none; color:#846429;">Processing...</div>
                            <button type="submit" class="button-hero">GENERATE QUOTE</button>
                        </div>
                        <div id="quote-result-area" style="display:none; margin-top:25px; padding:25px; background:#ecfdf5; border:1px solid #6ee7b7; border-radius:8px; text-align:center;">
                            <div style="font-size:18px; color:#065f46; font-weight:bold; margin-bottom:15px;">Quote Saved!</div>
                            <div style="font-size:32px; font-weight:800; color:#065f46; margin-bottom:20px;" id="disp_total">$0.00</div>
                            <a href="#" id="cq_pdf_btn" class="button-hero" style="background:#059669; width:auto;">Download PDF</a>
                        </div>
                    </form>
                </div>
            </div>

<div id="bookings" class="cts-tab-content">
    <div class="section-container">
        <h3 style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">All Quotes History</h3>
        <?php if($all_quotes): 
            $opts = get_option('cts_settings', []);
            $pool_ids = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
            $pool_urls = [];
            foreach($pool_ids as $pid) { $src = wp_get_attachment_image_url($pid, 'medium_large'); if($src) $pool_urls[] = $src; }
            if(empty($pool_urls)) $pool_urls[] = 'https://source.unsplash.com/800x600/?safari,wildlife';
        ?>
            <div class="quote-grid">
            <?php foreach(array_reverse($all_quotes) as $q): 
                $qid = $q['id'];
                $st = strtolower($q['status'] ?? 'negotiation'); 
                $col = ($st == 'confirmed' || $st == 'paid_full') ? '#27ae60' : '#f39c12';
                
                $img_src = '';
                if(!empty($q['tour_id'])) $img_src = get_the_post_thumbnail_url($q['tour_id'], 'medium_large');
                if(!$img_src) $img_src = $pool_urls[hexdec(substr(md5($qid), 0, 2)) % count($pool_urls)];

                $pax = (int)($q['adults']??0) + (int)($q['kids']??0);
            ?>
            <div class="quote-card" style="padding:0; overflow:hidden; border-left:4px solid <?php echo $col; ?>;">
                <div style="height:120px; background:url('<?php echo esc_url($img_src); ?>') center/cover; position:relative;">
                    <div style="position:absolute; top:10px; right:10px; background:<?php echo $col; ?>; color:#fff; padding:3px 10px; font-size:10px; font-weight:bold; border-radius:4px; text-transform:uppercase;"><?php echo esc_html($st); ?></div>
                    <div style="position:absolute; bottom:0; left:0; right:0; background:linear-gradient(transparent, rgba(0,0,0,0.8)); padding:15px; color:#fff;">
                        <div style="font-weight:bold; font-size:15px;"><?php echo esc_html($q['client_name'] ?? 'Client'); ?></div>
                    </div>
                </div>
                <div style="padding:15px;">
                    <div style="font-size:13px; font-weight:600; color:#2c3e50; margin-bottom:5px; height:36px; overflow:hidden;"><?php echo esc_html($q['tour_title'] ?? 'Safari'); ?></div>
                    
                    <div style="font-size:11px; color:#999; margin-bottom:10px; display:flex; align-items:center; gap:5px;">
                        <span class="dashicons dashicons-calendar-alt" style="font-size:14px; width:14px; height:14px;"></span>
                        <span>Created: <?php echo esc_html($q['created_date'] ?? date('M j, Y', $q['created_at'])); ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; border-top:1px dashed #eee; padding-top:10px; margin-top:5px; font-size:12px; color:#666;">
                        <span>Travel: <?php echo esc_html($q['date'] ?? '-'); ?></span>
                        <span><strong><?php echo $pax; ?> Pax</strong></span>
                        <strong style="color:<?php echo $col; ?>;">$<?php echo number_format((float)($q['total']??0), 2); ?></strong>
                    </div>
                    <a href="<?php echo esc_url($q['pdf_link']??'#'); ?>" class="btn-pkg" style="margin-top:15px; display:block; text-align:center;">View Itinerary</a>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center; padding:30px; color:#999;">No quotes generated yet.</p>
        <?php endif; ?>
    </div>
</div>

            <div id="support_chat" class="cts-tab-content">
                <div class="section-container" style="max-width:800px; margin:0 auto;">
                    <div class="chat-interface">
                        <div class="chat-header">
                            <div class="chat-avatar"><span class="dashicons dashicons-headset"></span></div>
                            <div class="chat-info">
                                <div class="chat-name">Admin Support</div>
                                <div class="chat-status" id="chat-typing-status">Online</div>
                            </div>
                        </div>
                        <div class="chat-messages" id="chat-box">
                            <div style="text-align:center; margin-top:20px; color:#777; font-size:12px; background:rgba(255,255,255,0.6); padding:5px; border-radius:10px; display:inline-block; align-self:center;">Messages are end-to-end encrypted.</div>
                        </div>
                        
                        <div class="quick-questions">
                            <div class="quick-chip" onclick="sendQuick('What is my commission rate?')">💰 Commission Rate?</div>
                            <div class="quick-chip" onclick="sendQuick('How do I process a payment?')">💳 How to Pay?</div>
                            <div class="quick-chip" onclick="sendQuick('How to cancel a booking?')">❌ Cancellation Policy?</div>
                            <div class="quick-chip" onclick="sendQuick('When do I get my voucher?')">📄 Voucher Info?</div>
                        </div>

                        <div class="chat-footer">
                            <button class="chat-action-btn" onclick="document.getElementById('chat-file-input').click()">
                                <span class="dashicons dashicons-paperclip"></span>
                            </button>
                            <input type="file" id="chat-file-input" accept="image/png, image/jpeg, application/pdf" style="display:none;">
                            
                            <button class="chat-action-btn" id="btn-record"><span class="dashicons dashicons-microphone"></span></button>
                            <input type="text" class="chat-input" id="chat-input" placeholder="Type a message">
                            <button class="chat-action-btn" id="btn-send"><span class="dashicons dashicons-paperplane"></span></button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="profile" class="cts-tab-content <?php echo !$is_approved ? 'active' : ''; ?>">
                <div class="section-container">
                    <h3 style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">Agency Profile Settings</h3>
                    <form id="agent-profile-form">
                        <div class="form-section-title"><span class="dashicons dashicons-id"></span> 1. Agent Identification</div>
                        <div class="form-grid">
                            <div class="form-group"><label>Agent Full Name</label><input type="text" name="agent_fullname" class="cts-input" value="<?php echo esc_attr(trim(get_user_meta($uid, 'first_name', true).' '.get_user_meta($uid, 'last_name', true))); ?>"></div>
                            <div class="form-group"><label>Company / Trading Name</label><input type="text" name="company_name" class="cts-input" value="<?php echo esc_attr($ag_company); ?>"></div>
                            <div class="form-group"><label>Agent Type</label><?php $type = get_user_meta($uid, '_cts_agent_type', true); ?><select name="agent_type" class="cts-input"><option value="individual" <?php selected($type, 'individual'); ?>>Individual Agent</option><option value="corporate" <?php selected($type, 'corporate'); ?>>Corporate / B2B</option></select></div>
                            <div class="form-group"><label>Tax PIN / VAT</label><input type="text" name="tax_pin" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_tax_pin', true)); ?>"></div>
                            <div class="form-group"><label>Tourism License No.</label><input type="text" name="license_no" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_license', true)); ?>"></div>
                        </div>

                        <div class="form-section-title"><span class="dashicons dashicons-phone"></span> 2. Contact Information</div>
                        <div class="form-grid">
                            <div class="form-group"><label>Primary Email</label><input type="email" class="cts-input" value="<?php echo esc_attr($u->user_email); ?>" readonly style="background:#f5f5f5;"></div>
                            <div class="form-group"><label>Accounts Email</label><input type="email" name="email_accounts" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_email_accounts', true)); ?>"></div>
                            <div class="form-group"><label>Phone (Office)</label><input type="text" name="phone_office" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_phone_office', true)); ?>"></div>
                            <div class="form-group"><label>Mobile / WhatsApp</label><input type="text" name="phone_mobile" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_phone_mobile', true)); ?>"></div>
                            <div class="form-group"><label>Physical Address</label><input type="text" name="address_physical" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_address_physical', true)); ?>"></div>
                            <div class="form-group"><label>Country / City</label><input type="text" name="address_country" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_address_country', true)); ?>"></div>
                        </div>

                        <div class="form-section-title"><span class="dashicons dashicons-art"></span> 3. Branding</div>
                        <div class="form-grid">
                            <div class="form-group"><label>Website URL</label><input type="text" name="website_url" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_website', true)); ?>"></div>
                            <div class="form-group"><label>Brand Color (Hex)</label><input type="color" name="brand_color" class="cts-input" value="<?php echo esc_attr(get_user_meta($uid, '_cts_agent_brand_color', true) ?: '#2c3e50'); ?>" style="height:45px;"></div>
                        </div>

                        <div style="text-align:right; margin-top:30px;">
                            <div id="profile-msg" style="display:inline-block; margin-right:15px; font-weight:bold;"></div>
                            <button type="submit" class="button-hero" style="width:auto;">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <input type="file" id="logoUpload" accept="image/*" style="display:none;">

    <div id="tourModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; overflow-y:auto; backdrop-filter:blur(3px);">
        <div id="modalContent" style="width:90%; max-width:900px; margin:40px auto; background:#fff; border-radius:12px; overflow:hidden; position:relative;"></div>
        <button onclick="jQuery('#tourModal').fadeOut()" style="position:absolute; top:20px; right:30px; color:#fff; font-size:30px; background:none; border:none; cursor:pointer;">&times;</button>
    </div>
    <?php 
$promo = get_option('cts_settings', []);
if (!empty($promo['promo_active'])): ?>
<div id="cts-promo-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:99999; justify-content:center; align-items:center; backdrop-filter:blur(5px);">
    <div style="background:#fff; width:90%; max-width:500px; border-radius:15px; overflow:hidden; position:relative; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
        <button onclick="jQuery('#cts-promo-modal').fadeOut()" style="position:absolute; top:15px; right:15px; border:none; background:#fff; width:30px; height:30px; border-radius:50%; font-size:20px; cursor:pointer; z-index:10; box-shadow:0 2px 5px rgba(0,0,0,0.2);">&times;</button>
        
        <?php if(!empty($promo['promo_img'])): ?>
            <img src="<?php echo esc_url($promo['promo_img']); ?>" style="width:100%; height:220px; object-fit:cover;">
        <?php endif; ?>
        
        <div style="padding:30px; text-align:center;">
            <h2 style="margin:0 0 15px; font-family:'Playfair Display', serif; color:#2c3e50;"><?php echo esc_html($promo['promo_title']); ?></h2>
            <p style="color:#64748b; line-height:1.6; margin-bottom:25px;"><?php echo nl2br(esc_html($promo['promo_msg'])); ?></p>
            
            <a href="<?php echo esc_url($promo['promo_link']); ?>" class="button-hero" style="text-decoration:none; display:inline-block; width:auto; padding:12px 40px; background:#846429; color:#fff; border-radius:6px; font-weight:bold;">
                <?php echo esc_html($promo['promo_btn_text'] ?? 'View Offer'); ?>
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    // --- 1. GLOBAL VARIABLES ---
    var ctsDests = <?php echo wp_json_encode($dests); ?>;
    var ctsDropoffs = <?php echo wp_json_encode($dropoffs_data); ?>;
    var ajaxUrl = "<?php echo $ajaxUrl; ?>";
    var agentNonce = "<?php echo $agentNonce; ?>";
    var currentUid = <?php echo $uid; ?>;
    var isApproved = <?php echo $is_approved ? 'true' : 'false'; ?>;

    // --- 2. TAB & NAVIGATION LOGIC ---
    function switchTab(tabId, el) {
        if(!isApproved && tabId !== 'profile') {
            alert('Account pending approval. Please complete your profile.');
            return false;
        }

        localStorage.setItem('cts_active_tab', tabId);

        jQuery('.nav-link').removeClass('active');
        if(el) {
            jQuery(el).addClass('active');
        } else {
            jQuery('.nav-link').each(function(){
                if(jQuery(this).attr('onclick') && jQuery(this).attr('onclick').includes(tabId)) jQuery(this).addClass('active');
            });
        }
        
        jQuery('.cts-tab-content').removeClass('active');
        jQuery('#'+tabId).addClass('active');
        jQuery('body').removeClass('cts-sidebar-open');
        
        if(tabId === 'support_chat') scrollToBottom();
    }
    
    function scrollToBottom() { 
        var chatBox = document.getElementById('chat-box'); 
        if(chatBox) chatBox.scrollTop = chatBox.scrollHeight; 
    }
    
    function sendQuick(msg) {
        if(!msg) return;
        jQuery('#chat-input').val(msg);
        jQuery('#btn-send').click();
    }

    // --- 3. UI COMPONENTS (CLOCK & TOURS) ---
    function updateAgentClock() {
        var tz = jQuery('#agent-timezone').val() || 'Africa/Nairobi';
        var now = new Date();
        try { 
            jQuery('#agent-live-clock').text(now.toLocaleTimeString('en-US', { 
                timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit' 
            })); 
        } catch(e) { 
            jQuery('#agent-live-clock').text('--:--:--'); 
        }
    }

    function viewTourDetails(id) {
        jQuery('#tourModal').fadeIn();
        jQuery('#modalContent').html('<div style="text-align:center; padding:100px;">Loading...</div>');
        jQuery.post(ajaxUrl, { action:'cts_agent_get_tour_details', tour_id:id, nonce:agentNonce }, function(res){
            jQuery('#modalContent').html(res.success ? res.data.html : 'Error loading details.');
        });
    }

    function openQuoteModal(tourId, title) { 
        switchTab('plan_safari', jQuery('.nav-link').eq(3)); 
    }

    // --- 4. CORE JQUERY READY BLOCK ---
    jQuery(function($){

        // RESTORE LAST TAB LOGIC
        var lastTab = localStorage.getItem('cts_active_tab');
        if(!isApproved) {
            var profileLink = $('.nav-link').filter(function(){ 
                return $(this).attr('onclick') && $(this).attr('onclick').indexOf('switchTab(\'profile\'') !== -1; 
            });
            if(profileLink.length) switchTab('profile', profileLink[0]);
        } 
        else if(lastTab) {
            var link = $('.nav-link').filter(function() {
                return $(this).attr('onclick') && $(this).attr('onclick').indexOf("'" + lastTab + "'") !== -1;
            });
            if(link.length) switchTab(lastTab, link[0]);
        }
        // --- PROMOTIONAL POPUP TRIGGER ---
// We use sessionStorage so the popup only shows once per browser session (until they close the tab)
if(!sessionStorage.getItem('cts_promo_displayed')) {
    // Small delay (2.5 seconds) so the dashboard loads first
    setTimeout(function() {
        $('#cts-promo-modal').css('display', 'flex').hide().fadeIn(500);
        sessionStorage.setItem('cts_promo_displayed', 'true');
    }, 2500);
}
        setInterval(updateAgentClock, 1000); 
        updateAgentClock();
        $('#agent-timezone').on('change', updateAgentClock);
        
        $('.cts-hamburger').click(function(){ $('body').toggleClass('cts-sidebar-open'); });
        $('.cts-overlay').click(function(){ $('body').removeClass('cts-sidebar-open'); });

        // LOAD MORE PACKAGES
        $('#load-more-pkgs').click(function(){
            var btn = $(this); var page = btn.data('page') + 1; btn.text('Loading...');
            $.post(ajaxUrl, { action:'cts_agent_load_packages', page:page, nonce:agentNonce }, function(res){
                if(res.success && res.data.html) { 
                    $('#pkg-list').append(res.data.html); 
                    btn.data('page', page).text('Load More Packages'); 
                    if(!res.data.has_more) btn.hide(); 
                } else { btn.hide(); }
            });
        });

        // --- 5. QUOTE BUILDER LOGIC ---
        var dOpts = '<option value="">-- Select Destination --</option>'; 
        ctsDests.forEach(function(d){ dOpts += '<option value="'+d.term_id+'">'+d.name+'</option>'; });

        function renderRows() {
            var days = parseInt($('#cq_days').val()) || 1; 
            var html = '';
            for(var i=1; i<=days; i++) {
                var isLast = (i===days);
                html += '<div class="itinerary-row">' +
                    '<div style="font-weight:bold; margin-bottom:10px;">Day '+i+'</div>' +
                    '<div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">' +
                        '<div><label>Destination</label><select class="cts-input dest-select" name="days['+i+'][dest]">'+dOpts+'</select></div>' +
                        (isLast ? 
                            '<div><label>Drop Off Point</label><select class="cts-input dropoff-select" name="days['+i+'][dropoff]"><option>Select Dest First</option></select></div>' : 
                            '<div><label>Accommodation</label><select class="cts-input hotel-select" name="days['+i+'][hotel]" disabled><option>Select Dest First</option></select></div>'
                        ) +
                    '</div>' +
                    '<div class="activities-wrapper" style="margin-top:10px;"><div class="activities-checkboxes" style="color:#999; font-size:13px;">Select destination to see activities...</div></div>' +
                '</div>';
            }
            $('#client-itinerary-rows').html(html);
        }

        $('#cq_days').on('change input', renderRows); 
        renderRows();

        $(document).on('change', '.dest-select', function() {
            var destId = $(this).val(); 
            var row = $(this).closest('.itinerary-row');
            var hSel = row.find('.hotel-select'); 
            var actDiv = row.find('.activities-checkboxes'); 
            var idx = row.index()+1;

            if(!destId) return;

            if(hSel.length) {
                hSel.html('<option>Loading Hotels...</option>').prop('disabled', true);
                $.post(ajaxUrl, { action: 'cts_agent_get_dest_data', dest_id: destId, nonce: agentNonce }, function(res){
                    if(res.success) {
                        var hOpts = '<option value="">-- Select Hotel --</option>'; 
                        res.data.hotels.forEach(function(h){ hOpts += '<option value="'+h.id+'">'+h.name+'</option>'; });
                        hSel.html(hOpts).prop('disabled', false);
                        
                        var actHtml = ''; 
                        if(res.data.activities.length) { 
                            res.data.activities.forEach(function(a){ 
                                actHtml += '<label style="display:block; margin-bottom:5px;"><input type="checkbox" value="'+a.id+'"> '+a.name+'</label>'; 
                            }); 
                        } else { actHtml = 'No activities available for this destination.'; }
                        actDiv.html(actHtml);
                    }
                });
            }

            var dSel = row.find('.dropoff-select');
            if(dSel.length){
                var opts = '<option value="">-- Select Drop-off --</option><option value="Nairobi Hotel">🏨 Nairobi Hotel</option>';
                ctsDropoffs.forEach(function(d){ 
                    if(d.dests.includes('global') || d.dests.includes(parseInt(destId))) opts += '<option value="'+d.name+'">📍 '+d.name+'</option>'; 
                });
                dSel.html(opts + '<option value="other">Other Point</option>');
            }
        });

        // --- 6. QUOTE FORM SUBMISSION ---
        $('#agent-quote-form').submit(function(e){
            e.preventDefault(); 

            var kidsCount = parseInt($('#cq_kids').val()) || 0;
            var ages = [];
            var missing = false;
            
            if (kidsCount > 0) {
                $('input[name="child_ages[]"]').each(function() {
                    if ($(this).val() === '') {
                        missing = true;
                        $(this).css('border', '1px solid red');
                    } else {
                        $(this).css('border', '1px solid #dfe6e9');
                        ages.push($(this).val());
                    }
                });
            }

            if (missing) { alert("Please enter ages for all children."); return; }

            $('#cq_loading').show();
            $('#quote-result-area').hide();

            var itin = []; 
            $('#client-itinerary-rows .itinerary-row').each(function(){
                var acts=[]; 
                $(this).find('input[type="checkbox"]:checked').each(function(){ acts.push($(this).val()); });
                itin.push({ 
                    dest: $(this).find('.dest-select').val(), 
                    hotel: $(this).find('.hotel-select').val()||'', 
                    dropoff: $(this).find('.dropoff-select').val()||'', 
                    activities: acts 
                });
            });

            var data = { 
                action: 'cts_agent_save_quote', 
                nonce: agentNonce, 
                client_name: $('input[name="client_name"]').val(), 
                start_date: $('#cq_start').val(), 
                days: $('#cq_days').val(), 
                adults: $('#cq_adults').val(), 
                kids: kidsCount, 
                child_ages: ages, 
                vehicle_id: $('#cq_vehicle').val(), 
                itinerary: itin 
            };

            $.post(ajaxUrl, data, function(res){
                $('#cq_loading').hide();
                if(res.success){ 
                    var d = res.data;
                    var b = d.breakdown;
                    var html = '<div style="font-size:18px; color:#065f46; font-weight:bold; margin-bottom:5px;">Quote Calculated!</div>';
                    
                    var now = new Date();
                    var dateString = now.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + 
                                     now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                    html += '<div style="font-size:11px; color:#666; margin-bottom:15px; font-style:italic;">Generated on: ' + dateString + '</div>';

                    html += '<table style="width:100%; border-collapse:collapse; font-size:13px; margin-bottom:15px;">';
                    html += '<tr style="border-bottom:1px solid #eee;"><td style="padding:8px;">Adults ('+b.adults_count+')</td><td align="right">$'+b.adults_total+'</td></tr>';
                    if(b.teens_count > 0) html += '<tr style="border-bottom:1px solid #eee;"><td style="padding:8px;">Teens ('+b.teens_count+')</td><td align="right">$'+b.teens_total+'</td></tr>';
                    if(b.kids_mid_count > 0) html += '<tr style="border-bottom:1px solid #eee;"><td style="padding:8px;">Children ('+b.kids_mid_count+')</td><td align="right">$'+b.kids_mid_total+'</td></tr>';
                    html += '<tr style="border-top:2px solid #065f46; font-weight:bold;"><td>GRAND TOTAL</td><td align="right" style="color:#065f46; font-size:16px;">$'+d.total+'</td></tr>';
                    html += '</table>';

                    html += '<div style="background:#fff; border:1px solid #eee; padding:10px; border-radius:4px; font-size:12px; display:flex; justify-content:space-around; margin-bottom:20px;">';
                    html += '<div><strong>🚙 Vehicles:</strong> '+d.logistics.vehicles+'</div><div><strong>🛏️ Rooms:</strong> '+d.logistics.rooms+'</div>';
                    html += '</div>';

                    html += '<a href="#" id="cq_pdf_btn" class="button-hero" style="background:#059669;">Download PDF</a>';
                    $('#quote-result-area').html(html).fadeIn();
                    
                    $('#cq_pdf_btn').click(function(ev){ 
                        ev.preventDefault(); 
                        return window.ctsAgentOpenPdfWithMarkup(res.data.pdf_link); 
                    }); 
                } else { alert(res.data.message); }
            });
        });

        // --- 7. PESAPAL PAYMENT HANDLER ---
        $(document).on('click', '.cts-pay-btn', function(e) {
            e.preventDefault();
            var btn = $(this);
            var qid = btn.data('qid');
            var originalHtml = btn.html();

            btn.html('<span class="dashicons dashicons-update" style="animation:cts-spin 1s linear infinite;"></span> Processing...').prop('disabled', true);
            
            if (!$('#cts-pay-styles').length) {
                $('head').append('<style id="cts-pay-styles">@keyframes cts-spin { 100% { transform:rotate(360deg); } }</style>');
            }

            $.post(ajaxUrl, { action: 'cts_init_payment', quote_id: qid, nonce: agentNonce }, function(res) {
                if (res.success && res.data.redirect_url) { window.location.href = res.data.redirect_url; } 
                else { alert("Error: " + (res.data.message || "Failed.")); btn.html(originalHtml).prop('disabled', false); }
            });
        });

        // --- 8. PROFILE & LOGO ---
        $('#agent-profile-form').submit(function(e){
            e.preventDefault(); var fd = new FormData(this); fd.append('action', 'cts_update_agent_profile'); fd.append('nonce', agentNonce);
            $.ajax({ url:ajaxUrl, type:'POST', data:fd, processData:false, contentType:false, success:function(res){ 
                $('#profile-msg').html(res.success ? '<span style="color:green">Saved Successfully!</span>' : '<span style="color:red">Error</span>'); 
            }});
        });

        $('#logoUpload').change(function(){ 
            var fd = new FormData(); fd.append('action', 'cts_upload_agent_logo'); fd.append('nonce', agentNonce); fd.append('logo', this.files[0]); 
            $.ajax({ url:ajaxUrl, type:'POST', data:fd, processData:false, contentType:false, success:function(res){ 
                if(res.success) { $('#sidebarLogo').attr('src', res.data.url).show(); $('#sidebarInitial').hide(); } 
            }}); 
        });

        // --- 9. CHAT SYSTEM ---
        $('#btn-send').click(sendMessage);
        $('#chat-input').keypress(function(e){ if(e.which == 13) sendMessage(); $.post(ajaxUrl, { action:'cts_chat_typing', nonce:agentNonce }); });

        function sendMessage() {
            var msg = $('#chat-input').val().trim();
            if(!msg) return;
            appendMessage(msg, 'sent', 'text');
            $('#chat-input').val('');
            $.post(ajaxUrl, { action:'cts_chat_send', nonce:agentNonce, message:msg });
        }

        $('#chat-file-input').change(function(){
            var file = this.files[0]; if(!file) return;
            var fd = new FormData(); fd.append('action', 'cts_chat_send'); fd.append('nonce', agentNonce); fd.append('chat_file', file);
            appendMessage('Uploading ' + file.name + '...', 'sent', 'text');
            $.ajax({ url: ajaxUrl, type: 'POST', data: fd, processData: false, contentType: false });
        });

        function appendMessage(content, type, format, status='sent') {
            var cls = (type === 'sent') ? 'msg-sent' : 'msg-received';
            var body = content;
            if(format === 'audio') body = '<audio controls src="'+content+'"></audio>';
            else if(format === 'image') body = '<div class="msg-image"><img src="'+content+'"></div>';
            else if(format === 'file') body = '<a href="'+content+'" target="_blank" class="msg-file">📄 '+content.split('/').pop()+'</a>';

            var ticks = (type === 'sent') ? '<span class="dashicons dashicons-yes '+(status==='read'?'tick-blue':'')+'"></span>' : '';
            $('#chat-box').append('<div class="msg-bubble '+cls+'">'+body+'<div class="msg-meta">'+ticks+'</div></div>');
            scrollToBottom();
        }

        setInterval(function(){
            $.post(ajaxUrl, { action:'cts_chat_poll', nonce:agentNonce }, function(res){
                if(res.success) {
                    $('#chat-box').empty(); 
                    res.data.chats.forEach(function(c){ 
                        var dir = (c.sender_id == currentUid) ? 'sent' : 'received';
                        appendMessage(c.message, dir, c.type, c.status);
                    });
                    $('#chat-typing-status').text(res.data.typing ? 'typing...' : 'Online');
                }
            });
        }, 3000);

        // CHILD AGE INPUT GENERATOR
        $('#cq_kids').on('input change', function(){ 
            var k = parseInt($(this).val())||0; var w = $('#child-ages-inputs'); w.empty();
            if(k > 0) { $('#child-ages-container').show(); for(var i=1; i<=k; i++) w.append('<input type="number" name="child_ages[]" class="cts-input" style="width:100px;" placeholder="Age Child '+i+'" required>'); } 
            else { $('#child-ages-container').hide(); } 
        }).trigger('change');

        window.ctsAgentOpenPdfWithMarkup = function(url){ 
            var pct = prompt("Enter Markup % (e.g. 10)", "10"); 
            if(pct !== null) window.open(url + '&markup=' + encodeURIComponent(pct), '_blank'); 
            return false; 
        };
    });
</script>
    </body>
    </html>
    <?php
    exit;
}

/* ==========================================================================
   AGENT PORTAL: AJAX HANDLERS (MUST be outside template HTML)
   ========================================================================== */

// 1) FETCH DESTINATION DATA
add_action('wp_ajax_cts_agent_get_dest_data', 'cts_agent_get_dest_data_handler');
function cts_agent_get_dest_data_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    $dest_id = absint($_POST['dest_id'] ?? 0);
    if (!$dest_id) wp_send_json_error(['message' => 'Invalid Destination']);
    $hotels = [];
    $accom_posts = get_posts(['post_type' => 'accommodation', 'numberposts' => -1, 'post_status' => 'publish', 'tax_query' => [['taxonomy' => 'destination', 'field' => 'term_id', 'terms' => $dest_id]]]);
    foreach ($accom_posts as $p) $hotels[] = ['id' => $p->ID, 'name' => $p->post_title];
    $activities = [];
    $act_posts = get_posts(['post_type' => 'activity', 'numberposts' => -1, 'post_status' => 'publish', 'tax_query' => [['taxonomy' => 'destination', 'field' => 'term_id', 'terms' => $dest_id]]]);
    foreach ($act_posts as $p) $activities[] = ['id' => $p->ID, 'name' => $p->post_title];
    wp_send_json_success(['hotels' => $hotels, 'activities' => $activities]);
}

// 2) SAVE AGENT QUOTE
add_action('wp_ajax_cts_agent_save_quote', 'cts_agent_save_quote_handler');
function cts_agent_save_quote_handler() {
    // 1. Security Check
    check_ajax_referer('cts_agent_action', 'nonce');
    
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Session expired. Please login again.']);
    }

    $uid = get_current_user_id();
    
    // 2. Gather & Sanitize Inputs
    $client_name = sanitize_text_field($_POST['client_name'] ?? '');
    $start_date = sanitize_text_field($_POST['start_date'] ?? '');
    $days = absint($_POST['days'] ?? 0);
    $base_adults = absint($_POST['adults'] ?? 2);
    $total_kids_input = absint($_POST['kids'] ?? 0);
    $vehicle_id = absint($_POST['vehicle_id'] ?? 0);
    $itinerary = $_POST['itinerary'] ?? [];
    
    // Handle Child Ages Array
    $child_ages = [];
    if (isset($_POST['child_ages']) && is_array($_POST['child_ages'])) {
        $child_ages = array_map('intval', $_POST['child_ages']);
    }

    // 3. Validation
    if (!$client_name || !$start_date || $days < 1) {
        wp_send_json_error(['message' => 'Missing required fields (Name, Date, or Days).']);
    }
    
    if (!class_exists('CTS_Calculator')) {
        wp_send_json_error(['message' => 'Calculator Engine Missing. Contact Admin.']);
    }

    // 4. Sort Ages for Logic (Infants Free, etc.)
    $infants_count = 0; 
    $kids_mid_count = 0; 
    $teens_count = 0; 

    foreach ($child_ages as $age) {
        if ($age <= 3) { $infants_count++; } 
        elseif ($age >= 4 && $age <= 12) { $kids_mid_count++; } 
        else { $teens_count++; }
    }

    // 5. Calculate Price
    // Teens count as Adults for billing. Infants ignored (FOC).
    $calc_adults = $base_adults + $teens_count;
    $calc_children = $kids_mid_count; 

    $math = CTS_Calculator::calculate([
        'adults'     => $calc_adults, 
        'children'   => $calc_children, 
        'days'       => $days, 
        'start_date' => $start_date, 
        'vehicle_id' => $vehicle_id, 
        'itinerary'  => $itinerary
    ]);

    // 6. Breakdown Totals
    $pp_adult_rate = floatval($math['pp_adult']);
    $pp_child_rate = floatval($math['pp_child']);

    $total_base_adults = $base_adults * $pp_adult_rate;
    $total_teens       = $teens_count * $pp_adult_rate;
    $total_kids_mid    = $kids_mid_count * $pp_child_rate;
    $total_infants     = 0; // FOC

    $grand_total = $total_base_adults + $total_teens + $total_kids_mid + $total_infants;
    
    // Agent Commission (10%)
    $commission_rate = 0.10; 
    $agent_earnings = $grand_total * $commission_rate;
    
    // 7. Generate IDs & Links
    $quote_id = 'AG-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
    $sig = substr(hash_hmac('sha256', $uid . '|' . $quote_id, wp_salt('auth')), 0, 16);
    $pdf_link = home_url('/?cts_agent_pdf=1&qid=' . rawurlencode($quote_id) . '&uid=' . (int)$uid . '&sig=' . $sig);
    
    // 8. Construct Quote Array
    // Generate the current time for display
    $current_time_display = current_time('M j, Y g:i A'); // e.g., Jan 18, 2026 10:30 AM

    $new_quote = [
        'id'           => $quote_id, 
        'type'         => 'agent_quote', 
        'client_name'  => $client_name, 
        'tour_title'   => 'Custom Agent Itinerary (' . $days . ' Days)', 
        'date'         => $start_date, 
        'adults'       => $base_adults, 
        'kids'         => $total_kids_input, 
        'vehicle_id'   => $vehicle_id, 
        'child_ages'   => $child_ages, 
        'total'        => $grand_total, 
        'commission'   => $agent_earnings, 
        'status'       => 'negotiation', 
        'created_at'   => current_time('timestamp'), // For sorting
        'created_date' => $current_time_display,     // For easy display
        'rows'         => $itinerary, 
        'pdf_link'     => $pdf_link,
        'breakdown_details' => [
            'adults_count' => $base_adults,
            'teens_count'  => $teens_count,
            'kids_count'   => $kids_mid_count,
            'infants_count'=> $infants_count,
            'vehicles'     => $math['vehicles_used'],
            'rooming'      => $math['rooming_summary']
        ]
    ];
    
    // 9. SAVE TO DATABASE (Critical Step)
    $existing = get_user_meta($uid, '_cts_saved_quotes', true);
    if (!is_array($existing)) $existing = [];
    
    // Add new quote to the top of the array
    array_unshift($existing, $new_quote);
    
    // Update the meta field
    $updated = update_user_meta($uid, '_cts_saved_quotes', $existing);
    
    // 10. Return Response
    if ($updated || count($existing) > 0) { // Check if update worked OR if array persists
        wp_send_json_success([
            'total'      => number_format($grand_total, 2),
            'pdf_link'   => $pdf_link,
            'quote_id'   => $quote_id,
            'breakdown'  => [
                'adults_count'     => $base_adults,
                'adults_cost_pp'   => number_format($pp_adult_rate, 2),
                'adults_total'     => number_format($total_base_adults, 2),
                'teens_count'      => $teens_count,
                'teens_cost_pp'    => number_format($pp_adult_rate, 2),
                'teens_total'      => number_format($total_teens, 2),
                'kids_mid_count'   => $kids_mid_count,
                'kids_mid_cost_pp' => number_format($pp_child_rate, 2),
                'kids_mid_total'   => number_format($total_kids_mid, 2),
                'infants_count'    => $infants_count
            ],
            'logistics' => [
                'vehicles' => $math['vehicles_used'],
                'rooms'    => $math['rooming_summary']
            ]
        ]);
    } else {
        wp_send_json_error(['message' => 'Database save failed. Please try again.']);
    }
}

// 3) UPDATE AGENT PROFILE
add_action('wp_ajax_cts_update_agent_profile', 'cts_update_agent_profile_handler');
function cts_update_agent_profile_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    if (!is_user_logged_in()) wp_send_json_error(['message' => 'Not logged in']);
    $uid = get_current_user_id();
    if (isset($_POST['company_name'])) update_user_meta($uid, '_cts_agent_company', sanitize_text_field($_POST['company_name']));
    if (isset($_POST['agent_type'])) update_user_meta($uid, '_cts_agent_type', sanitize_text_field($_POST['agent_type']));
    if (isset($_POST['tax_pin'])) update_user_meta($uid, '_cts_agent_tax_pin', sanitize_text_field($_POST['tax_pin']));
    if (isset($_POST['license_no'])) update_user_meta($uid, '_cts_agent_license', sanitize_text_field($_POST['license_no']));
    if (isset($_POST['email_accounts'])) update_user_meta($uid, '_cts_agent_email_accounts', sanitize_email($_POST['email_accounts']));
    if (isset($_POST['phone_office'])) update_user_meta($uid, '_cts_agent_phone_office', sanitize_text_field($_POST['phone_office']));
    if (isset($_POST['phone_mobile'])) update_user_meta($uid, '_cts_agent_phone_mobile', sanitize_text_field($_POST['phone_mobile']));
    if (isset($_POST['address_physical'])) update_user_meta($uid, '_cts_agent_address_physical', sanitize_text_field($_POST['address_physical']));
    if (isset($_POST['address_country'])) update_user_meta($uid, '_cts_agent_address_country', sanitize_text_field($_POST['address_country']));
    if (isset($_POST['website_url'])) update_user_meta($uid, '_cts_agent_website', esc_url_raw($_POST['website_url']));
    if (isset($_POST['brand_color'])) update_user_meta($uid, '_cts_agent_brand_color', sanitize_hex_color($_POST['brand_color']));
    wp_send_json_success(['message' => 'Profile updated']);
}

// 4) UPLOAD AGENT LOGO (HD)
add_action('wp_ajax_cts_upload_agent_logo', 'cts_upload_agent_logo_handler');
function cts_upload_agent_logo_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    if (!is_user_logged_in()) wp_send_json_error(['message' => 'Not logged in']);
    if (empty($_FILES['logo'])) wp_send_json_error(['message' => 'No file uploaded']);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $file = $_FILES['logo'];
    $movefile = wp_handle_upload($file, ['test_form' => false]);
    if (isset($movefile['error'])) { wp_send_json_error(['message' => $movefile['error']]); }
    $attachment = ['post_mime_type' => $movefile['type'], 'post_title' => sanitize_file_name($file['name']), 'post_content' => '', 'post_status' => 'inherit'];
    $attach_id = wp_insert_attachment($attachment, $movefile['file']);
    if (is_wp_error($attach_id)) wp_send_json_error(['message' => 'Upload failed']);
    $attach_data = wp_generate_attachment_metadata($attach_id, $movefile['file']);
    wp_update_attachment_metadata($attach_id, $attach_data);
    $uid = get_current_user_id();
    update_user_meta($uid, '_cts_agent_logo', $attach_id);
    $url = wp_get_attachment_image_url($attach_id, 'medium_large');
    if (!$url) $url = wp_get_attachment_url($attach_id);
    $url = add_query_arg('v', time(), $url);
    wp_send_json_success(['url' => $url, 'id' => $attach_id]);
}

// 5) PAGINATION HANDLER FOR AGENT PACKAGES
add_action('wp_ajax_cts_agent_load_packages', 'cts_agent_load_packages_handler');
function cts_agent_load_packages_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    $paged = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $args = ['post_type' => 'tours', 'posts_per_page' => 6, 'paged' => $paged, 'post_status' => 'publish'];
    $query = new WP_Query($args);
    $html = '';
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $id = get_the_ID();
            $img = get_the_post_thumbnail_url($id, 'medium_large');
            $days = get_post_meta($id, '_tour_days', true);
            $price = get_post_meta($id, '_base_price_adult', true);
            $html .= '<div class="pkg-card">';
            $html .= $img ? '<img src="'.esc_url($img).'" class="pkg-img">' : '<div class="pkg-img" style="background:#eee;"></div>';
            $html .= '<div class="pkg-body">';
            $html .= '<div class="pkg-title">'.esc_html(get_the_title()).'</div>';
            $html .= '<div class="pkg-meta">';
            $html .= '<span><span class="dashicons dashicons-clock"></span> '.esc_html($days).' Days</span>';
            $html .= '<span>From <strong>$'.number_format((float)$price).'</strong></span>';
            $html .= '</div>';
            $html .= '<div class="pkg-actions">';
            $html .= '<button class="btn-pkg" onclick="viewTourDetails('.$id.')">View Details</button>';
            $html .= '<button class="btn-pkg primary" onclick="openQuoteModal(\''.$id.'\', \''.esc_attr(get_the_title()).'\')">Quote This</button>';
            $html .= '</div></div></div>';
        }
        wp_reset_postdata();
    }
    wp_send_json_success(['html' => $html, 'has_more' => ($paged < $query->max_num_pages)]);
}
/* ==========================================================================
   34. ADVANCED AGENT & USER MANAGEMENT (Styled UI)
   ========================================================================== */

// 1. REGISTER ADMIN MENU
add_action('admin_menu', function() {
    add_submenu_page('cts-settings', 'Agent Management', '👤 Agent Management', 'manage_options', 'cts-agent-admin', 'cts_render_agent_admin_panel');
});

// 2. RENDER PANEL
function cts_render_agent_admin_panel() {
    // --- 1. HANDLE ACTIONS ---
    $nonce_action = 'cts_agent_admin_nonce';

    if (isset($_GET['approve_user']) && check_admin_referer($nonce_action)) {
        update_user_meta(intval($_GET['approve_user']), '_cts_account_status', 'approved');
        echo '<div class="notice notice-success is-dismissible"><p>✅ Agent Approved & Activated.</p></div>';
    }

    if (isset($_GET['suspend_user']) && check_admin_referer($nonce_action)) {
        update_user_meta(intval($_GET['suspend_user']), '_cts_account_status', 'suspended');
        echo '<div class="notice notice-warning is-dismissible"><p>⚠️ Agent Account Suspended.</p></div>';
    }

    if (isset($_GET['delete_user']) && check_admin_referer($nonce_action)) {
        require_once(ABSPATH . 'wp-admin/includes/user.php');
        wp_delete_user(intval($_GET['delete_user']));
        echo '<div class="notice notice-error is-dismissible"><p>🗑️ Agent Account Deleted Permanently.</p></div>';
    }

    // --- 2. DATA FETCHING ---
    $all_agents = get_users(['role' => 'travel_agent', 'orderby' => 'registered', 'order' => 'DESC']);
    
    $pending_users = [];
    foreach($all_agents as $agent) {
        if(get_user_meta($agent->ID, '_cts_account_status', true) !== 'approved') {
            $pending_users[] = $agent;
        }
    }
    ?>
    <style>
        .cts-admin-card { background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-top: 20px; overflow: hidden; }
        .cts-admin-card-header { padding: 15px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .cts-admin-card-header.pending { background: #fff8e1; border-bottom: 1px solid #ffe082; }
        .cts-admin-card-header h2 { margin: 0; font-size: 16px; font-weight: 700; color: #2c3e50; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .cts-status-pill { padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 800; text-transform: uppercase; display: inline-block; }
        .status-approved { background: #e8f5e9; color: #2e7d32; }
        .status-suspended { background: #ffebee; color: #c62828; }
        .status-pending { background: #fff3e0; color: #ef6c00; }

        .agent-table-img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: #eee; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .btn-small-flat { padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 11px; font-weight: 700; transition: 0.2s; display: inline-block; border: 1px solid #ddd; }
        .btn-approve { background: #27ae60; color: #fff; border-color: #27ae60; }
        .btn-suspend { background: #fff; color: #e67e22; border-color: #e67e22; }
        .btn-delete { background: #fff; color: #d63638; border-color: #d63638; }
        .btn-edit { background: #f0f0f1; color: #2c3e50; }
        .btn-small-flat:hover { opacity: 0.8; transform: translateY(-1px); box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    </style>

    <div class="wrap">
        <h1 class="wp-heading-inline">Agent Management Hub</h1>
        <p class="description">Control access levels, verify new registrations, and manage your travel agent network.</p>

        <div class="cts-admin-card">
            <div class="cts-admin-card-header pending">
                <h2>⚠️ Waiting for Approval</h2>
                <span class="nav-badge" style="background:#ef6c00; color:#fff; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:bold;"><?php echo count($pending_users); ?> New</span>
            </div>
            <?php if(empty($pending_users)): ?>
                <div style="padding:40px; text-align:center; color:#999;">
                    <span class="dashicons dashicons-yes-alt" style="font-size:40px; width:40px; height:40px;"></span>
                    <p>All agent applications have been processed.</p>
                </div>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th width="30%">Agent</th><th width="25%">Agency</th><th width="20%">Registered</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pending_users as $u): 
                            $company = get_user_meta($u->ID, '_cts_agent_company', true) ?: '-';
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:12px;">
                                    <?php echo get_avatar($u->ID, 32, '', '', ['class' => 'agent-table-img']); ?>
                                    <div>
                                        <strong><?php echo esc_html($u->display_name); ?></strong><br>
                                        <small style="color:#2271b1;"><?php echo esc_html($u->user_email); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><strong><?php echo esc_html($company); ?></strong></td>
                            <td><?php echo date('M j, Y', strtotime($u->user_registered)); ?></td>
                            <td>
                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cts-agent-admin&approve_user='.$u->ID), $nonce_action); ?>" class="btn-small-flat btn-approve">Approve</a>
                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cts-agent-admin&delete_user='.$u->ID), $nonce_action); ?>" class="btn-small-flat btn-delete" onclick="return confirm('Delete permanently?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <br><br>

        <div class="cts-admin-card">
            <div class="cts-admin-card-header">
                <h2>Verified Travel Agents</h2>
            </div>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="25%">Agent Details</th>
                        <th width="20%">Agency</th>
                        <th width="15%">Account Status</th>
                        <th width="40%">Management Tools</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($all_agents as $ag): 
                        $status = get_user_meta($ag->ID, '_cts_account_status', true) ?: 'pending';
                        $pill_class = 'status-' . $status;
                        $company = get_user_meta($ag->ID, '_cts_agent_company', true) ?: '-';
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <?php echo get_avatar($ag->ID, 32, '', '', ['class' => 'agent-table-img']); ?>
                                <div>
                                    <strong><?php echo esc_html($ag->display_name); ?></strong><br>
                                    <small><?php echo esc_html($ag->user_email); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo esc_html($company); ?></td>
                        <td><span class="cts-status-pill <?php echo $pill_class; ?>"><?php echo esc_html($status); ?></span></td>
                        <td>
                            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                <?php if($status !== 'approved'): ?>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cts-agent-admin&approve_user='.$ag->ID), $nonce_action); ?>" class="btn-small-flat btn-approve">Activate</a>
                                <?php endif; ?>

                                <?php if($status === 'approved'): ?>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cts-agent-admin&suspend_user='.$ag->ID), $nonce_action); ?>" class="btn-small-flat btn-suspend">Suspend</a>
                                <?php endif; ?>

                                <a href="<?php echo get_edit_user_link($ag->ID); ?>" class="btn-small-flat btn-edit">Edit Profile</a>
                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=cts-agent-admin&delete_user='.$ag->ID), $nonce_action); ?>" class="btn-small-flat btn-delete" onclick="return confirm('Delete this agent permanently?')">Remove</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}
/* ==========================================================================
   35. ATOMIC AUTHENTICATION HANDLERS (Fixes Race Condition)
   ========================================================================== */

// --- INTERNAL HELPER TO SAVE QUOTE ---
// Prevents code duplication between Login and Register handlers
function cts_internal_atomic_save_quote($user_id, $data) {
    if (empty($data['tour_id'])) return;

    $tour = get_post($data['tour_id']);
    if (!$tour) return;

    $quote_id = 'QT-' . strtoupper(substr(md5(uniqid()), 0, 6));
    
    $new_quote = [
        'id'           => $quote_id,
        'tour_id'      => intval($data['tour_id']),
        'tour_title'   => $tour->post_title,
        'client_name'  => get_user_by('ID', $user_id)->display_name,
        'date'         => sanitize_text_field($data['travel_date']),
        'total'        => floatval($data['total_cost']),
        'status'       => 'pending',
        'created_at'   => current_time('timestamp'),
        'adults'       => intval($data['adults']),
        'children'     => intval($data['children']),
        'vehicle_id'   => intval($data['vehicle_id'] ?? 0),
        // If your calculator returns the PDF link you can regenerate it here or handle it separately.
        // Usually, the redirect to Dashboard is sufficient as the quote is now in the DB.
        'email_sent'   => false
    ];

    $existing_quotes = get_user_meta($user_id, '_cts_saved_quotes', true);
    if (!is_array($existing_quotes)) $existing_quotes = [];
    
    array_unshift($existing_quotes, $new_quote);
    update_user_meta($user_id, '_cts_saved_quotes', $existing_quotes);
}

// 1. UNIFIED LOGIN HANDLER (Atomic Save)
if (!function_exists('cts_custom_login_handler')) {
    function cts_custom_login_handler() {
        check_ajax_referer('cts_ajax_nonce', 'security');

        $creds = array(
            'user_login'    => sanitize_text_field($_POST['log']),
            'user_password' => $_POST['pwd'],
            'remember'      => true
        );

        $user = wp_signon($creds, is_ssl());

        if (is_wp_error($user)) {
            wp_send_json_error(array('message' => 'Invalid email or password.'));
        }

        // --- ATOMIC SAVE ---
        if (!empty($_POST['tour_id']) && !empty($_POST['total_cost'])) {
            cts_internal_atomic_save_quote($user->ID, $_POST);
        }
        // -------------------

        $redirect_url = home_url('/my-dashboard/'); 
        if (in_array('travel_agent', (array)$user->roles) || in_array('administrator', (array)$user->roles)) {
            $redirect_url = home_url('/agent-portal/');
        }

        wp_send_json_success(array('redirect' => $redirect_url));
    }
}
add_action('wp_ajax_cts_custom_login', 'cts_custom_login_handler');
add_action('wp_ajax_nopriv_cts_custom_login', 'cts_custom_login_handler');

// 2. UNIFIED REGISTRATION HANDLER (Atomic Save)
if (!function_exists('cts_register_user_v2')) {
    function cts_register_user_v2() {
        ob_start();

        // Gentle Security Check
        $nonce = $_POST['nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'cts_ajax_nonce')) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Security token expired. Please refresh.']);
            return;
        }

        $email = sanitize_email($_POST['email']);
        $password = $_POST['password'];
        $name = sanitize_text_field($_POST['name']);
        $phone = sanitize_text_field($_POST['phone']);
        $type = sanitize_text_field($_POST['user_type']); 

        if(email_exists($email)) {
            ob_end_clean();
            wp_send_json_error(['message' => 'Email already exists. Login instead.']);
        }

        $user_id = wp_create_user($email, $password, $email);
        if (is_wp_error($user_id)) {
            ob_end_clean();
            wp_send_json_error(['message' => $user_id->get_error_message()]);
        }

        // Update User Details
        $user_data = ['ID' => $user_id, 'display_name' => $name, 'first_name' => $name];
        wp_update_user($user_data);
        update_user_meta($user_id, 'phone_number', $phone);

        // Assign Role & Redirect
        if ($type === 'agent') {
            $uobj = new WP_User($user_id);
            $uobj->set_role('travel_agent');
            update_user_meta($user_id, '_cts_account_status', 'pending');
            $redirect = home_url('/agent-portal/');
        } else {
            $uobj = new WP_User($user_id);
            $uobj->set_role('traveler');
            update_user_meta($user_id, '_cts_account_status', 'approved');
            $redirect = home_url('/my-dashboard/');
        }

        // FORCE LOGIN
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);

        // --- ATOMIC SAVE ---
        if (!empty($_POST['tour_id']) && !empty($_POST['total_cost'])) {
            cts_internal_atomic_save_quote($user_id, $_POST);
        }
        // -------------------

        ob_end_clean();
        
        wp_send_json_success([
            'message'  => 'Account created!', 
            'redirect' => $redirect
        ]);
    }
}
// Unhook old handlers just in case
remove_action('wp_ajax_cts_register_user', 'cts_register_user_handler');
remove_action('wp_ajax_nopriv_cts_register_user', 'cts_register_user_handler');
// Hook new handler
add_action('wp_ajax_cts_register_user', 'cts_register_user_v2');
add_action('wp_ajax_nopriv_cts_register_user', 'cts_register_user_v2');

/* ==========================================================================
   36. ADVANCED QUOTE GENERATOR ENGINE (ERP MODULE) - FINAL (Corrected Complete)
   - Structure preserved (same UI / save logic / layout)
   - Fixes: Accommodation season-by-date (uses your saved date ranges)
   - Park fee: local-safe dates (no UTC drift)
   - Vehicle: left as you had it (month-based mapping), per your request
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

    // --- PARK FEES (High/Low) ---
    $dests_raw = get_terms(['taxonomy'=>'destination', 'hide_empty'=>false]);
    $dests_data = [];
    foreach($dests_raw as $d) {
        $h_adult = get_term_meta($d->term_id, 'pf_high_adult', true) ?: 0;
        $h_child = get_term_meta($d->term_id, 'pf_high_child', true) ?: 0;

        $l_adult = get_term_meta($d->term_id, 'pf_low_adult', true) ?: 0;
        $l_child = get_term_meta($d->term_id, 'pf_low_child', true) ?: 0;

        $desc_arr = get_term_meta($d->term_id, '_cts_desc_arrival', true) ?: '';
        $desc_full = get_term_meta($d->term_id, '_cts_desc_full', true) ?: '';

        $dests_data[] = [
            'id' => $d->term_id,
            'name' => $d->name,
            'fees' => [
                'high' => ['adult' => $h_adult, 'child' => $h_child],
                'low'  => ['adult' => $l_adult, 'child' => $l_child]
            ],
            'templates' => ['arr' => $desc_arr, 'full' => $desc_full]
        ];
    }

    $airports_raw = get_posts(['post_type'=>'airport', 'numberposts'=>-1]);
    $airports_data = [];
    foreach($airports_raw as $a) {
        $airports_data[] = [
            'id' => 'air_' . $a->ID,
            'name' => '✈️ ' . $a->post_title,
            'fees' => ['high' => ['adult'=>0,'child'=>0], 'low' => ['adult'=>0,'child'=>0]]
        ];
    }

    // --- HOTELS ---
    $hotels_raw = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1]);
    $hotels_data = [];
    foreach($hotels_raw as $h) {
        $rates = get_post_meta($h->ID, '_season_data', true);
        $locs = wp_get_post_terms($h->ID, 'destination', ['fields'=>'ids']);
        $hotels_data[$h->ID] = ['name' => $h->post_title, 'destinations' => $locs, 'rates' => $rates];
    }

    // --- SAVE LOGIC (UNCHANGED) ---
    $saved_id = 0;
    if (isset($_POST['cts_save_quote']) && check_admin_referer('cts_quote_nonce')) {

        $client_name  = sanitize_text_field($_POST['client_name']);
        $client_email = sanitize_email($_POST['client_email']);
        $client_phone = sanitize_text_field($_POST['client_phone']);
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

            $user = get_user_by('email', $client_email);
            if (!$user) {
                 $user_id = wp_create_user($client_email, wp_generate_password(12, false), $client_email);
                 if (!is_wp_error($user_id)) {
                     wp_update_user(['ID' => $user_id, 'display_name' => $client_name, 'role' => 'traveler']);
                     update_user_meta($user_id, 'phone_number', $client_phone);
                 }
            } else { $user_id = $user->ID; }

            if ($user_id && !is_wp_error($user_id)) {
                $existing_quotes = get_user_meta($user_id, '_cts_saved_quotes', true) ?: [];
                $unique_ref = 'QB-' . $pid;
                foreach($existing_quotes as $k => $q) { if(isset($q['id']) && $q['id'] == $unique_ref) unset($existing_quotes[$k]); }
                $booking_entry = [
                    'id' => $unique_ref, 'tour_id' => $pid, 'tour_title' => $title, 'client_name' => $client_name,
                    'client_email' => $client_email, 'date' => $quote_data['trip']['start'], 'total' => $quote_data['pricing']['final_total'],
                    'status' => 'pending', 'paid_amount' => 0, 'created_at' => current_time('timestamp'),
                    'pdf_link' => admin_url('admin-post.php?action=cts_admin_print_quote&uid='.$user_id.'&qid='.$unique_ref)
                ];
                $existing_quotes[] = $booking_entry;
                update_user_meta($user_id, '_cts_saved_quotes', array_values($existing_quotes));
            }

            echo '<div class="notice notice-success is-dismissible"><p>Quote Saved! ID: #'.$pid.'</p></div>';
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
        const vehicles = <?php echo json_encode($vehicles_data); ?>;
        const destinations = <?php echo json_encode($dests_data); ?>;
        const airports = <?php echo json_encode($airports_data); ?>;
        const hotels = <?php echo json_encode($hotels_data); ?>;
        const savedRows = <?php echo $saved_rows_json; ?>;
        const savedVehicleId = "<?php echo esc_js($q_meta['trip']['vehicle'] ?? ''); ?>";

        let vOptions = '<option value="">-- No Vehicle --</option>';
        vehicles.forEach(v => {
            let s = (String(v.id) === String(savedVehicleId)) ? 'selected' : '';
            vOptions += `<option value="${v.id}" ${s}>${v.name}</option>`;
        });
        $('#vehicle_select').html(vOptions);
        
        // =========================
        // DATE HELPERS (NO UTC DRIFT)
        // =========================
        function toYMDLocal(dateObj){
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth()+1).padStart(2,'0');
            const d = String(dateObj.getDate()).padStart(2,'0');
            return `${y}-${m}-${d}`;
        }
        function addDaysYMD(startYMD, days){
            const dt = new Date(startYMD + 'T12:00:00'); // midday prevents timezone edges
            dt.setDate(dt.getDate() + days);
            return toYMDLocal(dt);
        }
        function parseAnyDateToYMD(v){
            if(!v) return '';
            v = String(v).trim();
            // yyyy-mm-dd
            if (/^\d{4}-\d{2}-\d{2}$/.test(v)) return v;
            // mm/dd/yyyy
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(v)) {
                const [mm, dd, yyyy] = v.split('/');
                return `${yyyy}-${mm}-${dd}`;
            }
            // dd/mm/yyyy (rare)
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(v)) {
                // already covered (same regex) - left for clarity
                const [a, b, yyyy] = v.split('/');
                return `${yyyy}-${a}-${b}`;
            }
            return '';
        }

        // =========================
        // PARK FEE SEASON (Your rule)
        // Jan-Jun low, Jul-Dec high
        // =========================
        function getFee(destId, dateStr) {
            let dObj = destinations.find(x => String(x.id) === String(destId));
            if(!dObj) return {adult:0, child:0};

            const dt = new Date(dateStr + 'T12:00:00');
            const m = dt.getMonth() + 1;
            const type = (m >= 1 && m <= 6) ? 'low' : 'high';
            return dObj.fees[type] || {adult:0, child:0};
        }

        // =========================
        // HOTEL SEASON RESOLVER (Robust for your meta)
        // =========================
        function dateInRange(ymd, startYmd, endYmd){
            if(!ymd || !startYmd || !endYmd) return false;
            const d = new Date(ymd + 'T12:00:00');
            const s = new Date(startYmd + 'T12:00:00');
            const e = new Date(endYmd + 'T12:00:00');
            return d >= s && d <= e;
        }

        function extractRangesAny(seasonObj){
            const ranges = [];
            if(!seasonObj || typeof seasonObj !== 'object') return ranges;

            // A) seasonObj.ranges or seasonObj.date_ranges arrays
            const arr = Array.isArray(seasonObj.ranges) ? seasonObj.ranges : (Array.isArray(seasonObj.date_ranges) ? seasonObj.date_ranges : null);
            if(arr){
                arr.forEach(r=>{
                    const st = parseAnyDateToYMD(r.start || r.from || r.start_date || r.startDate);
                    const en = parseAnyDateToYMD(r.end   || r.to   || r.end_date   || r.endDate);
                    if(st && en) ranges.push({start: st, end: en});
                });
                return ranges;
            }

            // B) seasonObj.range_1 = {start,end}
            for (let i=1;i<=5;i++){
                const k = `range_${i}`;
                if(seasonObj[k] && typeof seasonObj[k]==='object'){
                    const st = parseAnyDateToYMD(seasonObj[k].start || seasonObj[k].from || seasonObj[k].start_date);
                    const en = parseAnyDateToYMD(seasonObj[k].end   || seasonObj[k].to   || seasonObj[k].end_date);
                    if(st && en) ranges.push({start: st, end: en});
                }
            }

            // C) Any key pairs containing "start" / "end" with numbers
            const startsByIdx = {};
            const endsByIdx = {};
            Object.keys(seasonObj).forEach(key=>{
                const val = seasonObj[key];
                if(!val) return;
                const low = key.toLowerCase();
                const num = low.match(/(\d+)/);
                const idx = num ? num[1] : '1';

                if(low.includes('start')){
                    const st = parseAnyDateToYMD(val);
                    if(st) startsByIdx[idx] = st;
                }
                if(low.includes('end')){
                    const en = parseAnyDateToYMD(val);
                    if(en) endsByIdx[idx] = en;
                }
            });
            Object.keys(startsByIdx).forEach(idx=>{
                if(endsByIdx[idx]) ranges.push({start: startsByIdx[idx], end: endsByIdx[idx]});
            });

            return ranges;
        }

        function resolveHotelSeasonByDate(dateYmd, hotelRatesObj){
            if(!hotelRatesObj || typeof hotelRatesObj !== 'object') return null;

            // 1) Try date range matching
            for (const seasonKey of Object.keys(hotelRatesObj)) {
                const seasonObj = hotelRatesObj[seasonKey];
                const ranges = extractRangesAny(seasonObj);
                for (const r of ranges) {
                    if (dateInRange(dateYmd, r.start, r.end)) {
                        return { key: seasonKey, data: seasonObj, mode: 'range' };
                    }
                }
            }

            // 2) Fallback to month mapping so accommodation never becomes 0
            const dt = new Date(dateYmd + 'T12:00:00');
            const m = dt.getMonth() + 1;
            let want = (m>=7 && m<=10) ? 'peak' : ((m>=4 && m<=6) ? 'green' : 'mid');

            const keys = Object.keys(hotelRatesObj);
            let picked = keys.find(k => String(k).toLowerCase().includes(want));
            if(!picked) picked = keys[0];
            return picked ? { key: picked, data: hotelRatesObj[picked], mode: 'fallback' } : null;
        }

        function renderItinerary(){
            const nights = parseInt($('#trip_days').val()) || 1;
            const days = nights + 1;
            const tbody = $('#itinerary_rows');
            tbody.empty();

            let dOptions='<option value="">Select</option>';
            destinations.forEach(d=>{ dOptions += `<option value="${d.id}">${d.name}</option>`; });

            let aOptions='<option value="">Drop-off</option>';
            airports.forEach(a=>{ aOptions += `<option value="${a.id}">${a.name}</option>`; });

            for(let i=1;i<=days;i++){
                let saved = savedRows[i] || {};
                let isLast = (i === days);

                let destSel = isLast
                    ? `<select name="itinerary[${i}][dest]" class="dest-select is-airport" style="background:#fffbe6">${aOptions}</select>`
                    : `<select name="itinerary[${i}][dest]" class="dest-select">${dOptions}</select>`;

                if(saved.dest) destSel = destSel.replace(`value="${saved.dest}"`,`value="${saved.dest}" selected`);

                let accSel = isLast
                    ? `<span style="color:#999;font-style:italic">Drop-off</span><input type="hidden" name="itinerary[${i}][hotel]" value="">`
                    : `<select name="itinerary[${i}][hotel]" class="hotel-select" data-selected="${saved.hotel||''}"><option value="">Select Dest.</option></select>`;

                let m = saved.meal || 'FB';
                let mealSel = `<select name="itinerary[${i}][meal]" style="width:100%">
                                <option ${m=='FB'?'selected':''}>FB</option>
                                <option ${m=='HB'?'selected':''}>HB</option>
                                <option ${m=='BB'?'selected':''}>BB</option>
                                <option ${m=='AI'?'selected':''}>AI</option>
                               </select>`;

                let descVal = saved.desc ? saved.desc.replace(/"/g,'&quot;') : '';

                let html = `<tr>
                    <td><strong>D${i}</strong></td>
                    <td>${destSel}</td>
                    <td>${accSel}<textarea name="itinerary[${i}][desc]" class="day-desc" rows="1" placeholder="Desc..." style="margin-top:3px;display:none;">${descVal}</textarea></td>
                    <td>${mealSel}</td>
                    <td><input type="number" name="itinerary[${i}][extra]" class="extra-cost" placeholder="0" value="${saved.extra||0}"></td>
                </tr>`;
                tbody.append(html);
            }

            $('.dest-select').trigger('change');
            setTimeout(calc, 200);
        }

        $(document).on('change','.dest-select',function(){
            if($(this).hasClass('is-airport')){ calc(); return; }

            const destId = $(this).val(),
                  row = $(this).closest('tr'),
                  hotelSel = row.find('.hotel-select'),
                  descArea = row.find('.day-desc'),
                  savedHotel = hotelSel.data('selected');

            hotelSel.empty().append('<option value="">Select</option>');

            if(destId){
                $.each(hotels,function(id,data){
                    if(data.destinations && data.destinations.map(String).includes(String(destId))){
                        let s = (String(id) === String(savedHotel)) ? 'selected' : '';
                        hotelSel.append(`<option value="${id}" ${s}>${data.name}</option>`);
                    }
                });

                if(destId && descArea.val()===''){
                    const dObj = destinations.find(x => String(x.id) === String(destId));
                    if(dObj && dObj.templates){
                        let prevVal = (row.index()>0) ? $('#itinerary_rows tr').eq(row.index()-1).find('.dest-select').val() : '';
                        descArea.val(row.index()===0 ? dObj.templates.arr : (String(prevVal)===String(destId) ? dObj.templates.full : dObj.templates.arr));
                    }
                }
            }
            calc();
        });

        $('#pax_children').on('change keyup', function(){
            const count = parseInt($(this).val()) || 0;
            if(count > 0) { $('#child_ages_wrapper').slideDown(); }
            else { $('#child_ages_wrapper').slideUp(); $('#q_child_ages_str').val(''); }
            calc();
        });

        function calc(){
            const adults = parseInt($('#pax_adults').val()) || 1;
            const children = parseInt($('#pax_children').val()) || 0;
            const ageStr = $('#q_child_ages_str').val();

            let ages = [];
            if(children > 0 && ageStr) ages = ageStr.split(',').map(s=>parseInt(s.trim())).filter(n=>!isNaN(n));
            if(ages.length < children) for(let k=ages.length;k<children;k++) ages.push(8);

            let realAdults = adults, payingKids = 0, infants = 0;
            ages.forEach(a=>{ if(a>=13) realAdults++; else if(a>=4) payingKids++; else infants++; });

            const totalSeats = realAdults + payingKids + infants;
            const vId = $('#vehicle_select').val();
            const nights = parseInt($('#trip_days').val()) || 1;
            const startDateStr = $('#trip_start').val();

            // -------------------------
            // VEHICLE (kept as your current behavior)
            // -------------------------
            let vCap = 7, vTotal = 0, numV = 0;
            const startDateObj = new Date(startDateStr + 'T12:00:00');
            let m = startDateObj.getMonth()+1, season = (m>=7&&m<=10) ? 'peak' : ((m>=4&&m<=6) ? 'green' : 'mid');

            if(vId){
                const v = vehicles.find(x => String(x.id) === String(vId));
                if(v && v.cap) vCap = parseInt(v.cap) || 7;
                numV = Math.ceil(totalSeats / vCap);

                let rKey = (season=='peak') ? 'high' : (season=='green' ? 'low' : 'mid');
                let daily = parseFloat(v?.rates?.[rKey]?.rate_usd || 0);
                vTotal = daily * (nights+1) * numV;

                $('#vehicle_logic_display').html(`<strong>${numV} Vehicle(s)</strong> ($${daily}/day)`);
                $('#val_vehicles_used').val(numV);
            } else {
                $('#vehicle_logic_display').html('');
                $('#val_vehicles_used').val(0);
            }

            let accAd = 0, accCh = 0, park = 0, extra = 0;

            // -------------------------
            // ROOMING (your logic preserved)
            // -------------------------
            let ra = realAdults, rk = payingKids;
            let rm = {sgl:0,dbl:0,trp:0,fam:0,k_sgl:0,k_dbl:0,k_trp:0};
            while(ra>=2 && rk>0){
                rm.fam++; ra-=2;
                if(rk>=2){ rk-=2; rm.fk = rm.fk ? rm.fk+2 : 2; }
                else{ rk-=1; rm.fk = rm.fk ? rm.fk+1 : 1; }
            }
            while(ra>0){
                if(ra>=3 && (ra%2!=0)){ rm.trp++; ra-=3; }
                else if(ra>=2){ rm.dbl++; ra-=2; }
                else{ rm.sgl++; ra-=1; }
            }
            while(rk>0){
                if(rk>=3){ rm.k_trp++; rk-=3; }
                else if(rk==2){ rm.k_dbl++; rk-=2; }
                else{ rm.k_sgl++; rk-=1; }
            }

            let txt=[];
            if(rm.dbl) txt.push(rm.dbl+' Dbl');
            if(rm.sgl) txt.push(rm.sgl+' Sgl');
            if(rm.trp) txt.push(rm.trp+' Trp');
            if(rm.fam) txt.push(rm.fam+' Fam');
            if(rm.k_dbl) txt.push(rm.k_dbl+' Twin(Ch)');
            $('#room_config_display').text(txt.join(', '));
            $('#val_rooming_summary').val(txt.join(', '));

            // -------------------------
            // LOOP ROWS: extras + park fees per day (accurate)
            // -------------------------
            $('#itinerary_rows tr').each(function(i){
                let isLast = (i === nights);
                let dest = $(this).find('.dest-select').val();
                let ex = parseFloat($(this).find('.extra-cost').val()) || 0;
                extra += ex;

                const dateStr = addDaysYMD(startDateStr, i);

                if(dest && !String(dest).startsWith('air_')){
                    let fees = getFee(dest, dateStr);
                    park += (parseFloat(fees.adult) * realAdults) + (parseFloat(fees.child) * payingKids);
                }
            });

            // -------------------------
            // ACCOMMODATION: per NIGHT (0..nights-1) with date-range season match
            // -------------------------
            for(let n=0; n<nights; n++){
                const nightDateStr = addDaysYMD(startDateStr, n);
                const row = $('#itinerary_rows tr').eq(n);
                const hotelId = row.find('.hotel-select').val();

                if(!hotelId || !hotels[hotelId]) continue;

                const hotelRatesObj = hotels[hotelId].rates || {};
                const match = resolveHotelSeasonByDate(nightDateStr, hotelRatesObj);
                if(!match || !match.data) continue;

                const r = match.data;

                // rates can be stored as pps/dbl/double etc. (robust)
                const dbl = parseFloat(r.pps || r.dbl || r.double || r.double_room || 0);
                const sgl = parseFloat(r.sgl || r.single || r.single_room || 0);
                const trp = parseFloat(r.trp || r.triple || r.triple_room || (dbl * 1.5) || 0);

                accAd += (rm.sgl * sgl) + (rm.dbl * dbl) + (rm.trp * trp) + (rm.fam * dbl);

                const shareK = rm.fk || 0;
                accCh += (shareK * (dbl * 0.25)) + (rm.k_sgl * sgl) + (rm.k_dbl * dbl * 0.75) + (rm.k_trp * trp * 0.75);
            }

            // -------------------------
            // TOTALS (your logic preserved)
            // -------------------------
            let net = vTotal + extra + park + accAd + accCh;
            let mark = parseFloat($('#markup_percent').val()) || 0;
            let comm = parseFloat($('#agent_commission').val()) || 0;

            let profit = net * (mark/100);
            let sell = net + profit + comm;

            let denom = (realAdults + payingKids) || 1;
            let adNet = accAd + (park * (realAdults/denom)) + vTotal + extra;
            let chNet = accCh + (park * (payingKids/denom));

            let adSell = adNet*(1+mark/100) + (comm * (realAdults/denom));
            let chSell = chNet*(1+mark/100) + (comm * (payingKids/denom));

            let ppAd = realAdults>0 ? adSell/realAdults : 0;
            let ppCh = payingKids>0 ? chSell/payingKids : 0;

            $('#disp_accom').text(Math.round(accAd+accCh));
            $('#disp_trans').text(Math.round(vTotal));
            $('#disp_park').text(Math.round(park));
            $('#disp_net').text(Math.round(net));
            $('#disp_grand').text(Math.round(sell));
            $('#disp_pp_adult').text(ppAd.toFixed(2));
            $('#disp_pp_child').text(ppCh.toFixed(2));

            $('#val_net').val(net);
            $('#val_grand').val(sell);
            $('#val_pp_adult').val(ppAd);
            $('#val_pp_child').val(ppCh);
        }

        $('#trip_days').change(renderItinerary);
        $('#pax_adults,#trip_start,#vehicle_select,#markup_percent,#agent_commission').on('change keyup',calc);
        $(document).on('change keyup','.hotel-select,.dest-select,.extra-cost',calc);
        $('#q_child_ages_str').on('change keyup', function(){ calc(); });

        renderItinerary();
    });
    </script>
    <?php
}


/* ==========================================================================
   37. SMART ITINERARY TEMPLATES, IMAGES & PARK FEES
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

    <div class="form-field" style="background:#f0f0f1; padding:15px; border:1px solid #ccc;">
        <label style="font-size:1.1em; margin-bottom:10px; display:block;">Park Entry Fees (USD)</label>
        
        <div style="display:flex; gap:15px; margin-bottom:10px; align-items:center;">
            <strong style="width:90px;">High Season:</strong>
            <div style="flex:1;">
                <input type="number" name="pf_high_adult" placeholder="Adult ($)" step="0.01">
                <p class="description" style="margin:2px 0 0;">Adult</p>
            </div>
            <div style="flex:1;">
                <input type="number" name="pf_high_child" placeholder="Child ($)" step="0.01">
                <p class="description" style="margin:2px 0 0;">Child</p>
            </div>
        </div>

        <div style="display:flex; gap:15px; align-items:center;">
            <strong style="width:90px;">Low Season:</strong>
            <div style="flex:1;">
                <input type="number" name="pf_low_adult" placeholder="Adult ($)" step="0.01">
                <p class="description" style="margin:2px 0 0;">Adult</p>
            </div>
            <div style="flex:1;">
                <input type="number" name="pf_low_child" placeholder="Child ($)" step="0.01">
                <p class="description" style="margin:2px 0 0;">Child</p>
            </div>
        </div>
        <p class="description" style="margin-top:10px;">These fees are calculated per day in the itinerary.</p>
    </div>

    <div class="form-field">
        <label>Arrival Description</label>
        <textarea name="desc_arrival" rows="3" placeholder="e.g. Arrive in time for lunch. Afternoon game drive..."></textarea>
    </div>
    <div class="form-field">
        <label>Full Day Description</label>
        <textarea name="desc_full" rows="3" placeholder="e.g. Spend the entire day exploring..."></textarea>
    </div>
    <div class="form-field">
        <label>Exit / Departure Description</label>
        <textarea name="desc_exit" rows="3" placeholder="e.g. Early morning game drive, then depart for Nairobi..."></textarea>
    </div>
    <?php
});

// 2. Add Fields to "Edit Destination"
add_action('destination_edit_form_fields', function($term) {
    // Images & Coords
    $img = get_term_meta($term->term_id, '_cts_dest_image', true);
    $lat = get_term_meta($term->term_id, '_cts_dest_lat', true);
    $lng = get_term_meta($term->term_id, '_cts_dest_lng', true);
    
    // Park Fees
    $pf_ha = get_term_meta($term->term_id, 'pf_high_adult', true);
    $pf_hc = get_term_meta($term->term_id, 'pf_high_child', true);
    $pf_la = get_term_meta($term->term_id, 'pf_low_adult', true);
    $pf_lc = get_term_meta($term->term_id, 'pf_low_child', true);

    // Descriptions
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
                    <p class="description">Latitude</p>
                </div>
                <div style="flex:1;">
                    <input type="text" name="dest_lng" value="<?php echo esc_attr($lng); ?>" placeholder="Longitude">
                    <p class="description">Longitude</p>
                </div>
            </div>
        </td>
    </tr>

    <tr class="form-field">
        <th scope="row"><label>Park Fees (USD)</label></th>
        <td>
            <div style="background:#fff; padding:15px; border:1px solid #ccc; max-width:600px;">
                <div style="display:flex; gap:15px; margin-bottom:10px; align-items:center; border-bottom:1px dashed #eee; padding-bottom:10px;">
                    <strong style="width:100px;">High Season:</strong>
                    <div>
                        <label style="font-size:11px; color:#666; display:block;">Adult ($)</label>
                        <input type="number" name="pf_high_adult" value="<?php echo esc_attr($pf_ha); ?>" step="0.01">
                    </div>
                    <div>
                        <label style="font-size:11px; color:#666; display:block;">Child ($)</label>
                        <input type="number" name="pf_high_child" value="<?php echo esc_attr($pf_hc); ?>" step="0.01">
                    </div>
                </div>

                <div style="display:flex; gap:15px; align-items:center;">
                    <strong style="width:100px;">Low Season:</strong>
                    <div>
                        <label style="font-size:11px; color:#666; display:block;">Adult ($)</label>
                        <input type="number" name="pf_low_adult" value="<?php echo esc_attr($pf_la); ?>" step="0.01">
                    </div>
                    <div>
                        <label style="font-size:11px; color:#666; display:block;">Child ($)</label>
                        <input type="number" name="pf_low_child" value="<?php echo esc_attr($pf_lc); ?>" step="0.01">
                    </div>
                </div>
            </div>
            <p class="description">Used by the calculator to automate park fee costs.</p>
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
    // Images & Coords
    if (isset($_POST['dest_image'])) update_term_meta($term_id, '_cts_dest_image', esc_url_raw($_POST['dest_image']));
    if (isset($_POST['dest_lat'])) update_term_meta($term_id, '_cts_dest_lat', sanitize_text_field($_POST['dest_lat']));
    if (isset($_POST['dest_lng'])) update_term_meta($term_id, '_cts_dest_lng', sanitize_text_field($_POST['dest_lng']));
    
    // Park Fees (Saved as simple meta keys for easy lookup)
    if (isset($_POST['pf_high_adult'])) update_term_meta($term_id, 'pf_high_adult', floatval($_POST['pf_high_adult']));
    if (isset($_POST['pf_high_child'])) update_term_meta($term_id, 'pf_high_child', floatval($_POST['pf_high_child']));
    if (isset($_POST['pf_low_adult']))  update_term_meta($term_id, 'pf_low_adult',  floatval($_POST['pf_low_adult']));
    if (isset($_POST['pf_low_child']))  update_term_meta($term_id, 'pf_low_child',  floatval($_POST['pf_low_child']));

    // Descriptions
    if (isset($_POST['desc_arrival'])) update_term_meta($term_id, '_cts_desc_arrival', sanitize_textarea_field($_POST['desc_arrival']));
    if (isset($_POST['desc_full'])) update_term_meta($term_id, '_cts_desc_full', sanitize_textarea_field($_POST['desc_full']));
    if (isset($_POST['desc_exit'])) update_term_meta($term_id, '_cts_desc_exit', sanitize_textarea_field($_POST['desc_exit']));
}
// 4. Enqueue Media Scripts & Add JS Handler
add_action('admin_enqueue_scripts', function() {
    // This loads the necessary WordPress media library files
    wp_enqueue_media();
});

add_action('admin_footer', function() {
    // Only run this script on the edit-tags.php page (Categories/Destinations)
    global $pagenow;
    if ($pagenow !== 'edit-tags.php' && $pagenow !== 'term.php') return;
    ?>
    <script>
    jQuery(document).ready(function($){
        // Generic handler for any button with class 'cts-upload-btn'
        $('.cts-upload-btn').click(function(e) {
            e.preventDefault();
            var button = $(this);
            var targetId = button.data('target'); // Gets the ID of the input to fill
            
            // Create the media frame
            var custom_uploader = wp.media({
                title: 'Select Destination Image',
                button: { text: 'Use this Image' },
                multiple: false
            });

            // When an image is selected, run a callback
            custom_uploader.on('select', function() {
                var attachment = custom_uploader.state().get('selection').first().toJSON();
                
                // 1. Set the URL into the text input
                $('#' + targetId).val(attachment.url);
                
                // 2. Refresh Preview Image (if it exists)
                // We look for an <img> tag immediately following the button's parent div
                var preview = button.parent().siblings('img');
                if(preview.length) {
                    preview.attr('src', attachment.url).show();
                } else {
                    // Create preview if it doesn't exist (for "Add New" screen)
                    button.parent().after('<img src="' + attachment.url + '" style="margin-top:10px; max-width:150px; border:1px solid #ccc; padding:3px;">');
                }
            });

            // Open the frame
            custom_uploader.open();
        });
    });
    </script>
    <?php
});
/* ==========================================================================
   EMAIL SETTINGS (Admin Panel) + HOOKS + SECTION 38 FIXES (FULL CORRECTED)
   Paste this whole block into your urban-jay-core.php (or your main plugin file)
   ========================================================================== */

/* --------------------------------------------------------------------------
   1) EMAIL SETTINGS SUBMENU + REGISTER SETTINGS
   -------------------------------------------------------------------------- */

add_action('admin_menu', function () {
    // Attach Email Templates under your existing CTS Settings menu slug: cts-settings
    add_submenu_page(
        'cts-settings',
        'Email Settings',
        'Email Templates',
        'manage_options',
        'cts-email-settings',
        'cts_email_settings_page'
    );
});

add_action('admin_init', function () {
    // Register each option used by Section 38
    register_setting('cts_email_settings', 'cts_email_from');
    register_setting('cts_email_settings', 'cts_email_from_name');
    register_setting('cts_email_settings', 'cts_quote_email_subject');
    register_setting('cts_email_settings', 'cts_email_bcc');
    register_setting('cts_email_settings', 'cts_email_footer');
});

function cts_email_settings_page() {
    if (!current_user_can('manage_options')) return;
    ?>
    <div class="wrap">
        <h1>Email Template Settings</h1>

        <form method="post" action="options.php">
            <?php settings_fields('cts_email_settings'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">From Email</th>
                    <td>
                        <input type="email" name="cts_email_from"
                               value="<?php echo esc_attr(get_option('cts_email_from', get_option('admin_email'))); ?>"
                               class="regular-text">
                        <p class="description">Sender email address for all automated emails</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">From Name</th>
                    <td>
                        <input type="text" name="cts_email_from_name"
                               value="<?php echo esc_attr(get_option('cts_email_from_name', get_bloginfo('name'))); ?>"
                               class="regular-text">
                        <p class="description">Sender name for all automated emails</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Quote Email Subject</th>
                    <td>
                        <input type="text" name="cts_quote_email_subject"
                               value="<?php echo esc_attr(get_option('cts_quote_email_subject', 'Your Safari Quote from {company_name}')); ?>"
                               class="regular-text">
                        <p class="description">Available variables: {company_name}, {client_name}, {quote_id}, {total}, {days}, {adults}, {children}, {travel_date}, {date}</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">BCC All Emails To</th>
                    <td>
                        <input type="email" name="cts_email_bcc"
                               value="<?php echo esc_attr(get_option('cts_email_bcc', '')); ?>"
                               class="regular-text">
                        <p class="description">Optional: BCC all quote emails to this address</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Email Footer Text</th>
                    <td>
                        <textarea name="cts_email_footer" rows="4" class="large-text"><?php
                            echo esc_textarea(get_option('cts_email_footer', 'Thank you for choosing us for your safari adventure!'));
                        ?></textarea>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <div style="margin-top: 40px; background: #fff; padding: 20px; border-radius: 5px;">
            <h3>Test Email System</h3>
            <p>Send a test email to verify your configuration:</p>
            <button type="button" class="button button-primary" id="cts-test-email">Send Test Email</button>
            <div id="cts-test-result" style="margin-top: 10px;"></div>
        </div>
    </div>

    <script>
        jQuery(document).ready(function ($) {
            $('#cts-test-email').click(function () {
                $(this).prop('disabled', true).text('Sending...');
                $('#cts-test-result').html('');

                $.post(ajaxurl, {
                    action: 'cts_send_test_email',
                    nonce: '<?php echo wp_create_nonce("cts_email_test"); ?>'
                }, function (response) {
                    if (response.success) {
                        $('#cts-test-result').html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                    } else {
                        $('#cts-test-result').html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                    }
                    $('#cts-test-email').prop('disabled', false).text('Send Test Email');
                });
            });
        });
    </script>
    <?php
}

/* --------------------------------------------------------------------------
   2) TEST EMAIL AJAX HANDLER (Admin)
   -------------------------------------------------------------------------- */

add_action('wp_ajax_cts_send_test_email', function () {
    check_ajax_referer('cts_email_test', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    $from_email = get_option('cts_email_from', get_option('admin_email'));
    $to = is_email($from_email) ? $from_email : get_option('admin_email');

    $subject = 'CTS Test Email - ' . date('Y-m-d H:i:s');
    $message = '<p>This is a test email from your CTS email settings page.</p>';

    $headers = ['Content-Type: text/html; charset=UTF-8'];

    // Optional BCC
    $bcc = get_option('cts_email_bcc', '');
    if (!empty($bcc) && is_email($bcc)) {
        $headers[] = 'Bcc: ' . $bcc;
    }

    $sent = wp_mail($to, $subject, $message, $headers);

    if ($sent) {
        wp_send_json_success(['message' => 'Test email sent successfully to: ' . esc_html($to)]);
    } else {
        wp_send_json_error(['message' => 'Failed to send test email. Check SMTP / mail configuration.']);
    }
});

/* --------------------------------------------------------------------------
   3) GLOBAL WP_MAIL HOOKS (USES YOUR ADMIN SETTINGS)
   IMPORTANT: We DO NOT set "From:" header in wp_mail headers to avoid conflicts.
   -------------------------------------------------------------------------- */

add_filter('wp_mail_from', function ($from) {
    $opt = get_option('cts_email_from', '');
    return is_email($opt) ? $opt : $from;
});

add_filter('wp_mail_from_name', function ($name) {
    $opt = get_option('cts_email_from_name', '');
    return !empty($opt) ? $opt : $name;
});
/* ==========================================================================
   38. CLIENT SIDE QUOTE HANDLERS (Email Quote) - RICH ITINERARY + NO DUPLICATES
   ========================================================================== */

/* --------------------------------------------------------------------------
   ✅ 1. HELPER: Get Domain-Safe Email
   -------------------------------------------------------------------------- */
if (!function_exists('cts_get_site_domain_email')) {
    function cts_get_site_domain_email($local = 'info') {
        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $host = preg_replace('/^www\./', '', strtolower((string) $host));
        if (!$host) $host = 'example.com';
        return sanitize_email($local . '@' . $host);
    }
}

/* --------------------------------------------------------------------------
   ✅ 2. HELPER: Variable Replacer
   -------------------------------------------------------------------------- */
if (!function_exists('cts_replace_email_variables')) {
    function cts_replace_email_variables($template, $data = []) {
        $defaults = [
            'company_name'  => get_option('cts_email_from_name', get_bloginfo('name')),
            'company_email' => get_option('cts_email_from', get_option('admin_email')),
            'date'          => date('F j, Y'),
        ];
        $data = array_merge($defaults, (array) $data);
        $search = []; $replace = [];
        foreach ($data as $k => $v) {
            $k = trim((string) $k, "{} \t\n\r\0\x0B");
            $search[] = '{' . $k . '}'; $replace[] = (string) $v;
            $search[] = $k; $replace[] = (string) $v; 
        }
        return str_replace($search, $replace, (string) $template);
    }
}

/* --------------------------------------------------------------------------
   ✅ 3. HELPER: Email Logging
   -------------------------------------------------------------------------- */
if (!function_exists('cts_log_email_sending')) {
    function cts_log_email_sending($quote_id, $user_id, $email, $subject, $success, $error = '') {
        $log_entry = [
            'timestamp' => current_time('mysql'),
            'quote_id'  => $quote_id,
            'user_id'   => $user_id,
            'email'     => $email,
            'subject'   => $subject,
            'success'   => (bool) $success,
            'error'     => $error
        ];
        $logs = get_option('cts_email_logs', []);
        if (!is_array($logs)) $logs = [];
        $logs[] = $log_entry;
        if (count($logs) > 100) $logs = array_slice($logs, -100);
        update_option('cts_email_logs', $logs);
        return $log_entry;
    }
}

/* --------------------------------------------------------------------------
   ✅ 4. FILTERS: Dynamic From Headers (SMTP Friendly)
   -------------------------------------------------------------------------- */
if (!function_exists('cts_mail_from_filter')) {
    function cts_mail_from_filter($from_email) {
        $set = get_option('cts_email_from', '');
        if ($set && is_email($set)) return $set;
        $fallback = cts_get_site_domain_email('info');
        return is_email($fallback) ? $fallback : $from_email;
    }
}
if (!function_exists('cts_mail_from_name_filter')) {
    function cts_mail_from_name_filter($from_name) {
        $set = get_option('cts_email_from_name', '');
        return !empty($set) ? $set : get_bloginfo('name');
    }
}

/* --------------------------------------------------------------------------
   ✅ 5. CORE FUNCTION: Send Rich Quote Email
   -------------------------------------------------------------------------- */
if (!function_exists('cts_send_quote_email_to_client')) {
    function cts_send_quote_email_to_client($quote_id, $user_id, $quote_data = []) {

        $user = get_userdata($user_id);
        if (!$user) {
            cts_log_email_sending($quote_id, $user_id, '', 'User missing', false, 'ID not found');
            return false;
        }

        $client_email = $user->user_email;
        $client_name  = $user->display_name;

        // Settings
        $opts = get_option('cts_settings', []);
        $company_name = !empty($opts['company_name']) ? $opts['company_name'] : get_bloginfo('name');
        $company_phone = !empty($opts['phone']) ? $opts['phone'] : '';

        // Sender Info
        $email_settings_name = get_option('cts_email_from_name', $company_name);
        $email_settings_from = get_option('cts_email_from', '');
        if (!$email_settings_from || !is_email($email_settings_from)) {
            $email_settings_from = cts_get_site_domain_email('info');
        }

        $footer_text = get_option('cts_email_footer', 'Thank you for choosing us for your safari adventure!');

        // 1. GENERATE RICH ITINERARY TABLE
        $itinerary_html = '';
        if (!empty($quote_data['rows']) && is_array($quote_data['rows'])) {
            $itinerary_html .= '<table style="width:100%; border-collapse: collapse; margin: 20px 0; font-size: 13px; border: 1px solid #eee;">';
            $itinerary_html .= '<tr style="background:#2c3e50; color:#fff; text-align:left;">
                                    <th style="padding:10px;">Day</th>
                                    <th style="padding:10px;">Destination</th>
                                    <th style="padding:10px;">Accommodation</th>
                                    <th style="padding:10px;">Meal Plan</th>
                                </tr>';
            
            $day_count = 0;
            $total_days = count($quote_data['rows']);

            foreach ($quote_data['rows'] as $row) {
                $day_count++;
                
                // Destination Name
                $dest_id = isset($row['dest']) ? intval($row['dest']) : 0;
                $dest_name = $dest_id ? get_term($dest_id)->name : 'Transit / Travel';
                if(isset($row['dest']) && strpos($row['dest'], 'air_') === 0) $dest_name = 'Airport Transfer';

                // Hotel Name
                $hotel_name = "Pending / TBD";
                $hid = 0;
                // Check multiple tier keys to find the selected hotel
                foreach(['hotel_mid_range', 'hotel_luxury', 'hotel_budget', 'hotel'] as $key) {
                     if (!empty($row[$key])) {
                         $hid = is_array($row[$key]) ? $row[$key][0] : $row[$key];
                         break;
                     }
                }
                if ($hid) {
                    $hotel_name = get_the_title($hid);
                } elseif ($day_count == $total_days) {
                    $hotel_name = '<span style="color:#777; font-style:italic;">Drop-off / Departure</span>';
                }

                // Meal Plan
                $meal = isset($row['meal']) ? $row['meal'] : 'FB';
                if ($day_count == $total_days) $meal = 'BB / Lunch';

                // Row Color
                $bg_col = ($day_count % 2 == 0) ? '#f9f9f9' : '#ffffff';

                $itinerary_html .= "<tr style='background:{$bg_col}; border-bottom:1px solid #eee;'>
                                        <td style='padding:10px; font-weight:bold;'>Day {$day_count}</td>
                                        <td style='padding:10px;'>{$dest_name}</td>
                                        <td style='padding:10px;'>{$hotel_name}</td>
                                        <td style='padding:10px;'>{$meal}</td>
                                    </tr>";
            }
            $itinerary_html .= '</table>';
        }

        // Subject
        $subject_tmpl = get_option('cts_quote_email_subject', 'Your Safari Quote from {company_name}');
        
        // Data Prep
        $total    = isset($quote_data['total']) ? '$' . number_format((float) $quote_data['total'], 2) : '$0.00';
        $days     = $quote_data['days'] ?? 0;
        $adults   = $quote_data['adults'] ?? 0;
        $children = $quote_data['children'] ?? 0;
        $t_date   = !empty($quote_data['date']) ? date('F j, Y', strtotime($quote_data['date'])) : 'Flexible';
        $q_title  = $quote_data['tour_title'] ?? 'Custom Safari Plan';

        $vars = [
            'company_name'  => $email_settings_name,
            'client_name'   => $client_name,
            'quote_id'      => $quote_id,
            'total'         => $total,
            'days'          => $days,
            'adults'        => $adults,
            'children'      => $children,
            'travel_date'   => $t_date,
            'date'          => date('F j, Y'),
        ];
        $subject = cts_replace_email_variables($subject_tmpl, $vars);

        // Links
        $quote_link = add_query_arg(['cts_doc_type' => 'client_quote', 'qid' => $quote_id, 'uid' => $user_id], home_url('/print-itinerary/'));

        // 2. HEADERS (Use BCC for Admin to prevent duplicates)
        $admin_email = !empty($opts['email']) ? $opts['email'] : get_option('admin_email');
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            "Reply-To: {$email_settings_name} <{$email_settings_from}>"
        ];
        
        // BCC Admin (This is the fix for "two emails" - only one is sent, admin gets a blind copy)
        if (is_email($admin_email)) {
            $headers[] = 'Bcc: ' . $admin_email;
        }

        // Apply Filters
        add_filter('wp_mail_from', 'cts_mail_from_filter', 999);
        add_filter('wp_mail_from_name', 'cts_mail_from_name_filter', 999);

        // --- EMAIL BODY GENERATION ---
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($subject); ?></title>
        </head>
        <body style="font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f5f5f5;">
            <div style="max-width:650px;margin:20px auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,0.05);">
                <div style="background:#846429;color:#fff;padding:30px;text-align:center;">
                    <h1 style="margin:0;font-size:24px;text-transform:uppercase;letter-spacing:1px;"><?php echo esc_html($q_title); ?></h1>
                    <p style="margin:5px 0 0;opacity:0.9;font-size:14px;">Quote Ref: <?php echo esc_html($quote_id); ?></p>
                </div>

                <div style="padding:40px;">
                    <h2 style="color:#2c3e50;margin-top:0;">Jambo <?php echo esc_html($client_name); ?>,</h2>
                    <p>Thank you for inquiring with <strong><?php echo esc_html($email_settings_name); ?></strong>. We have prepared a customized itinerary for your upcoming safari.</p>
                    
                    <div style="background:#f8f9fa;border-left:4px solid #846429;padding:15px;margin:20px 0;border-radius:4px;">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="padding:5px 0;color:#666;">Travel Date:</td>
                                <td style="padding:5px 0;font-weight:bold;"><?php echo esc_html($t_date); ?></td>
                            </tr>
                            <tr>
                                <td style="padding:5px 0;color:#666;">Travelers:</td>
                                <td style="padding:5px 0;font-weight:bold;"><?php echo esc_html($adults); ?> Adults, <?php echo esc_html($children); ?> Children</td>
                            </tr>
                            <tr>
                                <td style="padding:5px 0;color:#666;">Duration:</td>
                                <td style="padding:5px 0;font-weight:bold;"><?php echo esc_html($days); ?> Days</td>
                            </tr>
                            <tr>
                                <td style="padding:5px 0;color:#666;font-size:16px;"><strong>Total Price:</strong></td>
                                <td style="padding:5px 0;font-size:18px;color:#27ae60;font-weight:bold;"><?php echo esc_html($total); ?></td>
                            </tr>
                        </table>
                    </div>

                    <h3 style="color:#2c3e50; border-bottom:1px solid #eee; padding-bottom:10px; margin-top:30px;">Your Safari Itinerary</h3>
                    <?php echo $itinerary_html; ?>

                    <div style="text-align:center;margin:30px 0;">
                        <a href="<?php echo esc_url($quote_link); ?>" target="_blank" 
                           style="display:inline-block;background:#846429;color:#fff;padding:12px 30px;text-decoration:none;border-radius:50px;font-weight:bold;font-size:14px;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                            Download Full PDF Itinerary
                        </a>
                    </div>

                    <p style="color:#666;font-size:13px;">If you have any questions or wish to customize this plan further, simply reply to this email or call us at <strong><?php echo esc_html($company_phone); ?></strong>.</p>
                    
                    <?php if (!empty($footer_text)) : ?>
                        <div style="margin-top:30px;padding-top:20px;border-top:1px solid #eee;font-style:italic;color:#888;font-size:12px;text-align:center;">
                            <?php echo nl2br(esc_html($footer_text)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div style="background:#f1f1f1;padding:15px;text-align:center;color:#999;font-size:11px;">
                    &copy; <?php echo date('Y'); ?> <?php echo esc_html($email_settings_name); ?>. All rights reserved.
                </div>
            </div>
        </body>
        </html>
        <?php
        $message = ob_get_clean();

        // Send Email (Returns true/false)
        $sent_to_client = wp_mail($client_email, $subject, $message, $headers);

        // Remove Filters
        remove_filter('wp_mail_from', 'cts_mail_from_filter', 999);
        remove_filter('wp_mail_from_name', 'cts_mail_from_name_filter', 999);

        // Log Client Email
        cts_log_email_sending($quote_id, $user_id, $client_email, $subject, $sent_to_client, $sent_to_client?'':'Mail failed');

        return (bool) $sent_to_client;
    }
}

/* --------------------------------------------------------------------------
   ✅ 6. AJAX HANDLER: Trigger Email (Frontend)
   -------------------------------------------------------------------------- */
if (!function_exists('cts_send_quote_email_ajax_handler')) {
    add_action('wp_ajax_cts_send_quote_email', 'cts_send_quote_email_ajax_handler');

    function cts_send_quote_email_ajax_handler() {

        // Nonce verification matches the Calculator now (cts_ajax_nonce)
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_ajax_nonce')) {
            wp_send_json_error(['message' => 'Security token expired. Reload page.'], 403);
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'User not logged in.'], 401);
        }

        $quote_id = sanitize_text_field($_POST['quote_id'] ?? '');
        $user_id = get_current_user_id();

        if (empty($quote_id)) wp_send_json_error(['message' => 'Quote ID missing'], 400);

        // Retrieve Quote
        $all_quotes = get_user_meta($user_id, '_cts_saved_quotes', true);
        if (!is_array($all_quotes)) $all_quotes = [];
        
        $quote_data = null;
        foreach ($all_quotes as $q) {
            if (!empty($q['id']) && $q['id'] === $quote_id) {
                $quote_data = $q;
                break;
            }
        }

        if (!$quote_data) wp_send_json_error(['message' => 'Quote not found in history'], 404);

        // Catch Mail Errors
        $last_error = '';
        $err_handler = function($wp_error) use (&$last_error) {
            if (is_wp_error($wp_error)) $last_error = $wp_error->get_error_message();
        };
        add_action('wp_mail_failed', $err_handler);

        // Send
        $sent = false;
        if (function_exists('cts_send_quote_email_to_client')) {
            $sent = cts_send_quote_email_to_client($quote_id, $user_id, $quote_data);
        }

        remove_action('wp_mail_failed', $err_handler);

        // Update Status in Meta
        if ($sent) {
            foreach ($all_quotes as &$q) {
                if ($q['id'] === $quote_id) {
                    $q['email_sent']      = time();
                    $q['last_email_sent'] = current_time('mysql');
                    $q['email_status']    = 'sent';
                    unset($q['last_email_error']);
                    break;
                }
            }
            update_user_meta($user_id, '_cts_saved_quotes', $all_quotes);
            
            wp_send_json_success([
                'message'   => 'Quote sent successfully!',
                'timestamp' => current_time('mysql'),
                'quote_id'  => $quote_id
            ]);
        } else {
            // Error Handling: Return 200 JSON with success:false to prevent 500 crashes
            $msg = 'Email failed to send.';
            if ($last_error) $msg .= ' Info: ' . $last_error;
            
            wp_send_json_error(['message' => $msg]); 
        }
    }
}

/* --------------------------------------------------------------------------
   ✅ 7. UTILS: Logs & Status
   -------------------------------------------------------------------------- */
add_action('wp_ajax_cts_get_email_logs', function () {
    check_ajax_referer('cts_dashboard_nonce', 'nonce'); // Admin only
    if (!current_user_can('manage_options')) wp_send_json_error();
    $logs = get_option('cts_email_logs', []);
    wp_send_json_success(['logs' => array_reverse($logs)]);
});

add_action('wp_ajax_cts_get_quote_email_status', function () {
    // Frontend status check
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cts_ajax_nonce')) wp_send_json_error([], 403);
    if (!is_user_logged_in()) wp_send_json_error([], 401);

    $quote_id = sanitize_text_field($_POST['quote_id'] ?? '');
    $user_id = get_current_user_id();
    $all = get_user_meta($user_id, '_cts_saved_quotes', true) ?: [];
    
    foreach ($all as $q) {
        if ($q['id'] === $quote_id) {
            wp_send_json_success([
                'email_sent'      => $q['email_sent'] ?? false,
                'last_email_sent' => $q['last_email_sent'] ?? '',
                'email_status'    => $q['email_status'] ?? 'pending'
            ]);
        }
    }
    wp_send_json_error(['message' => 'Not found']);
});
/* --------------------------------------------------------------------------
39. TOUR PAGE SAVE HANDLER (Fixes "Connection Error")
   -------------------------------------------------------------------------- */
add_action('wp_ajax_cts_save_quote_logged_in', 'cts_save_quote_logged_in_handler');

function cts_save_quote_logged_in_handler() {
    check_ajax_referer('cts_ajax_nonce', 'nonce'); // Matches frontend nonce

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Please login to save.']);
    }

    $uid = get_current_user_id();
    $tour_id = intval($_POST['tour_id']);
    $tour = get_post($tour_id);

    if (!$tour) wp_send_json_error(['message' => 'Invalid Tour']);

    // Gather Data
    $date = sanitize_text_field($_POST['travel_date']);
    $total = floatval($_POST['total_cost']);
    $adults = intval($_POST['adults']);
    $children = intval($_POST['children']);
    
    // Generate Quote ID
    $quote_id = 'QT-' . strtoupper(substr(md5(uniqid()), 0, 6));

    // Prepare Quote Array
    $new_quote = [
        'id'           => $quote_id,
        'tour_id'      => $tour_id,
        'tour_title'   => $tour->post_title,
        'client_name'  => wp_get_current_user()->display_name,
        'date'         => $date,
        'total'        => $total,
        'status'       => 'pending',
        'created_at'   => current_time('timestamp'),
        'adults'       => $adults,
        'children'     => $children,
        // Save PDF link if generated
        'pdf_link'     => isset($_POST['pdf_url']) ? esc_url_raw($_POST['pdf_url']) : '',
        'email_sent'   => false
    ];

    // Save to User Meta
    $existing_quotes = get_user_meta($uid, '_cts_saved_quotes', true);
    if (!is_array($existing_quotes)) $existing_quotes = [];
    
    array_unshift($existing_quotes, $new_quote);
    update_user_meta($uid, '_cts_saved_quotes', $existing_quotes);

    // Redirect URL (Dashboard)
    wp_send_json_success([
        'message'      => 'Quote Saved!',
        'redirect_url' => home_url('/my-dashboard/')
    ]);
}
/* ==========================================================================
   40. CONTENT LIBRARY (Unified Admin Hub)
   ========================================================================== */

// 1. Register the Menu Page
add_action('admin_menu', 'cts_register_content_library');

function cts_register_content_library() {
    add_menu_page(
        'Content Library', 
        'Content Library', 
        'manage_options', 
        'cts-content-library', 
        'cts_render_content_library_page', 
        'dashicons-category', 
        3 // Position near top
    );
}

// 2. Render the Page
function cts_render_content_library_page() {
    $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'destinations';
    
    // Base URL for tabs
    $base_url = admin_url('admin.php?page=cts-content-library');
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Your Content Library</h1>
        <p style="color:#666;">Manage all your safari content in one place. This data is used to auto-generate itineraries.</p>
        <hr class="wp-header-end">

        <div class="cts-lib-wrapper">
            <div class="cts-lib-sidebar">
                <div class="lib-group-title">Main Content</div>
                <a href="<?php echo $base_url; ?>&tab=destinations" class="lib-link <?php echo $tab === 'destinations' ? 'active' : ''; ?>">
                    <span class="dashicons dashicons-location"></span> Destinations
                </a>
                <a href="<?php echo $base_url; ?>&tab=accommodations" class="lib-link <?php echo $tab === 'accommodations' ? 'active' : ''; ?>">
                    <span class="dashicons dashicons-building"></span> Accommodations
                </a>
                <a href="<?php echo $base_url; ?>&tab=activities" class="lib-link <?php echo $tab === 'activities' ? 'active' : ''; ?>">
                    <span class="dashicons dashicons-tickets-alt"></span> Activities
                </a>
                
                <div class="lib-group-title" style="margin-top:20px;">Company Content</div>
                <a href="<?php echo $base_url; ?>&tab=vehicles" class="lib-link <?php echo $tab === 'vehicles' ? 'active' : ''; ?>">
                    <span class="dashicons dashicons-car"></span> Vehicles
                </a>
            </div>

            <div class="cts-lib-content">
                <?php 
                switch($tab) {
                    case 'destinations':    cts_render_lib_destinations(); break;
                    case 'accommodations':  cts_render_lib_accommodations(); break;
                    case 'activities':      cts_render_lib_activities(); break;
                    case 'vehicles':        cts_render_lib_vehicles(); break;
                    default:                cts_render_lib_destinations(); break;
                }
                ?>
            </div>
        </div>
    </div>

    <style>
        .cts-lib-wrapper { display: flex; gap: 20px; margin-top: 20px; }
        
        /* Sidebar */
        .cts-lib-sidebar { width: 220px; flex-shrink: 0; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 10px 0; min-height: 500px; }
        .lib-group-title { padding: 10px 15px 5px; font-weight: bold; font-size: 11px; text-transform: uppercase; color: #666; }
        .lib-link { display: flex; align-items: center; gap: 10px; padding: 10px 15px; color: #2c3e50; text-decoration: none; border-left: 3px solid transparent; transition: 0.2s; font-size: 14px; }
        .lib-link:hover { background: #f0f0f1; color: #846429; }
        .lib-link.active { background: #f0f7ff; color: #846429; border-left-color: #846429; font-weight: 600; }
        .lib-link .dashicons { color: #a0a0a0; }
        .lib-link.active .dashicons { color: #846429; }

        /* Content */
        .cts-lib-content { flex: 1; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; }
        
        /* Tables */
        .lib-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .lib-table th { text-align: left; padding: 12px; background: #f8f9fa; border-bottom: 2px solid #ddd; font-size: 13px; color: #555; }
        .lib-table td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: middle; color: #333; }
        .lib-table tr:hover { background: #fafafa; }
        
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: bold; }
        .status-has-content { background: #d4edda; color: #155724; }
        .status-empty { background: #f8d7da; color: #721c24; }
        
        .lib-img-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; background: #eee; }
        
        .lib-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .btn-add-new { background: #2271b1; color: #fff; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 13px; }
        .btn-add-new:hover { background: #135e96; color: #fff; }
    </style>
    <?php
}

/* --- TAB 1: DESTINATIONS --- */
function cts_render_lib_destinations() {
    $terms = get_terms(['taxonomy' => 'destination', 'hide_empty' => false]);
    ?>
    <div class="lib-header-row">
        <h2>Destinations</h2>
        <a href="<?php echo admin_url('edit-tags.php?taxonomy=destination&post_type=tours'); ?>" class="btn-add-new">+ Add New Destination</a>
    </div>

    <table class="lib-table">
        <thead>
            <tr>
                <th width="50">Image</th>
                <th>Destination Name</th>
                <th>Content Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($terms) && !is_wp_error($terms)): foreach($terms as $term): 
                $img = get_term_meta($term->term_id, '_cts_dest_image', true);
                $desc_arr = get_term_meta($term->term_id, '_cts_desc_arrival', true);
                $has_content = !empty($img) && !empty($desc_arr);
            ?>
            <tr>
                <td>
                    <?php if($img): ?>
                        <img src="<?php echo esc_url($img); ?>" class="lib-img-thumb">
                    <?php else: ?>
                        <span class="dashicons dashicons-format-image" style="font-size:24px; color:#ccc; margin:8px;"></span>
                    <?php endif; ?>
                </td>
                <td>
                    <strong><?php echo esc_html($term->name); ?></strong><br>
                    <small style="color:#777;">ID: <?php echo $term->term_id; ?></small>
                </td>
                <td>
                    <?php if($has_content): ?>
                        <span class="status-badge status-has-content">Ready</span>
                    <?php else: ?>
                        <span class="status-badge status-empty">Missing Info</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?php echo admin_url('term.php?taxonomy=destination&tag_ID='.$term->term_id.'&post_type=tours'); ?>" class="button button-small">Edit Content</a>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4">No destinations found. Add one to get started.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}

/* --- TAB 2: ACCOMMODATIONS --- */
function cts_render_lib_accommodations() {
    $posts = get_posts(['post_type'=>'accommodation', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
    ?>
    <div class="lib-header-row">
        <h2>Accommodations</h2>
        <a href="<?php echo admin_url('post-new.php?post_type=accommodation'); ?>" class="btn-add-new">+ Add New Hotel</a>
    </div>

    <table class="lib-table">
        <thead>
            <tr>
                <th width="50">Image</th>
                <th>Accommodation Name</th>
                <th>Linked Destination</th>
                <th>Tier</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($posts): foreach($posts as $p): 
                $thumb = get_the_post_thumbnail_url($p->ID, 'thumbnail');
                $dests = get_the_terms($p->ID, 'destination');
                $dest_name = ($dests && !is_wp_error($dests)) ? $dests[0]->name : '<span style="color:red">Unlinked</span>';
                $tiers = get_the_terms($p->ID, 'accommodation_tier');
                $tier_name = ($tiers && !is_wp_error($tiers)) ? $tiers[0]->name : '-';
            ?>
            <tr>
                <td>
                    <?php if($thumb): ?>
                        <img src="<?php echo esc_url($thumb); ?>" class="lib-img-thumb">
                    <?php else: ?>
                        <div style="width:40px; height:40px; background:#f0f0f0; border-radius:4px;"></div>
                    <?php endif; ?>
                </td>
                <td><strong><?php echo esc_html($p->post_title); ?></strong></td>
                <td><?php echo esc_html($dest_name); ?></td>
                <td><?php echo esc_html($tier_name); ?></td>
                <td>
                    <a href="<?php echo get_edit_post_link($p->ID); ?>" class="button button-small">Edit</a>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5">No accommodations found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}

/* --- TAB 3: ACTIVITIES --- */
function cts_render_lib_activities() {
    $posts = get_posts(['post_type'=>'activity', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
    ?>
    <div class="lib-header-row">
        <h2>Activities</h2>
        <a href="<?php echo admin_url('post-new.php?post_type=activity'); ?>" class="btn-add-new">+ Add New Activity</a>
    </div>

    <table class="lib-table">
        <thead>
            <tr>
                <th>Activity Name</th>
                <th>Linked Destination</th>
                <th>Price (USD)</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($posts): foreach($posts as $p): 
                $dests = get_the_terms($p->ID, 'destination');
                $dest_name = ($dests && !is_wp_error($dests)) ? $dests[0]->name : '<span style="color:red">Unlinked</span>';
                $price = get_post_meta($p->ID, '_activity_price', true);
            ?>
            <tr>
                <td><strong><?php echo esc_html($p->post_title); ?></strong></td>
                <td><?php echo esc_html($dest_name); ?></td>
                <td><?php echo $price ? '$'.number_format($price,2) : '-'; ?></td>
                <td>
                    <a href="<?php echo get_edit_post_link($p->ID); ?>" class="button button-small">Edit</a>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4">No activities found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}

/* --- TAB 4: VEHICLES --- */
function cts_render_lib_vehicles() {
    $posts = get_posts(['post_type'=>'vehicle', 'numberposts'=>-1]);
    ?>
    <div class="lib-header-row">
        <h2>Vehicles</h2>
        <a href="<?php echo admin_url('post-new.php?post_type=vehicle'); ?>" class="btn-add-new">+ Add New Vehicle</a>
    </div>

    <table class="lib-table">
        <thead>
            <tr>
                <th>Vehicle Name</th>
                <th>Capacity</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($posts): foreach($posts as $p): 
                $cap = get_post_meta($p->ID, '_capacity', true);
            ?>
            <tr>
                <td><strong><?php echo esc_html($p->post_title); ?></strong></td>
                <td><?php echo esc_html($cap); ?> Pax</td>
                <td>
                    <a href="<?php echo get_edit_post_link($p->ID); ?>" class="button button-small">Edit</a>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="3">No vehicles found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}
/* ==========================================================================
   40. CTS SMART TOUR IMPORTER (CSV)
   ========================================================================== */

class CTS_Advanced_Importer {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_menu']);
        add_action('admin_init', [__CLASS__, 'handle_upload']);
    }

    public static function add_menu() {
        // Option 1: Add it under the "Tours" Post Type Menu (Recommended)
        add_submenu_page(
            'edit.php?post_type=tours', // This attaches it to your Tours menu
            'Import Tours',
            'Import Tours',
            'manage_options',
            'cts-import',
            [__CLASS__, 'render_page']
        );
    }

    public static function render_page() {
        ?>
        <div class="wrap">
            <h1>🚀 Smart Tour Importer</h1>
            <p>Upload a CSV file to bulk create Safari Packages. The system will automatically link destinations and calculate prices.</p>
            
            <div style="background:#fff; padding:30px; border-left:4px solid #846429; box-shadow:0 1px 3px rgba(0,0,0,0.1); max-width:600px; margin-top:20px;">
                <h3>Step 1: Prepare your CSV</h3>
                <p>Use the <strong>"Row-Per-Day"</strong> format. If a tour has 3 days, it should use 3 rows in Excel.</p>
                <code style="display:block; background:#f0f0f1; padding:15px; margin-bottom:20px;">
                    Column A: Tour Name (e.g. "3 Day Mara Safari")<br>
                    Column B: Day Number (1, 2, 3...)<br>
                    Column C: Day Title (e.g. "Drive to Mara")<br>
                    Column D: Destination Name (Exact match to system)<br>
                    Column E: Description (Full text)<br>
                    Column F: Accommodation Name (Optional)
                </code>

                <h3>Step 2: Upload</h3>
                <form method="post" enctype="multipart/form-data">
                    <input type="file" name="cts_csv_file" accept=".csv" required style="margin-bottom:15px;">
                    <?php wp_nonce_field('cts_import_action', 'cts_import_nonce'); ?>
                    <p class="submit">
                        <input type="submit" name="cts_submit_import" id="submit" class="button button-primary" value="Run Importer">
                    </p>
                </form>
            </div>
        </div>
        <?php
    }

    public static function handle_upload() {
        if (!isset($_POST['cts_submit_import'])) return;
        check_admin_referer('cts_import_action', 'cts_import_nonce');

        if (!empty($_FILES['cts_csv_file']['tmp_name'])) {
            $csvFile = $_FILES['cts_csv_file']['tmp_name'];
            $handle = fopen($csvFile, "r");
            
            // Skip Header Row
            fgetcsv($handle);

            $current_tour_name = "";
            $current_post_id = 0;
            $itinerary_buffer = [];
            $imported_count = 0;

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Map Columns
                $tour_name = sanitize_text_field($data[0]); // Col A
                $day_num   = intval($data[1]);              // Col B
                $day_title = sanitize_text_field($data[2]); // Col C
                $dest_name = sanitize_text_field($data[3]); // Col D
                $desc      = wp_kses_post($data[4]);        // Col E
                $hotel_name= sanitize_text_field($data[5] ?? ''); // Col F

                // Skip empty rows
                if(empty($tour_name)) continue;

                // --- LOGIC: IS THIS A NEW TOUR? ---
                if ($tour_name !== $current_tour_name) {
                    // Save previous tour itinerary before switching
                    if ($current_post_id && !empty($itinerary_buffer)) {
                        update_post_meta($current_post_id, '_tour_itinerary_data', $itinerary_buffer);
                        // Auto-calculate days
                        update_post_meta($current_post_id, '_tour_days', count($itinerary_buffer));
                    }

                    // Create NEW Post
                    $current_tour_name = $tour_name;
                    $imported_count++;
                    $itinerary_buffer = []; // Reset

                    // Check if exists to prevent duplicates
                    $existing = get_page_by_title($tour_name, OBJECT, 'tours');
                    if ($existing) {
                        $current_post_id = $existing->ID;
                    } else {
                        $current_post_id = wp_insert_post([
                            'post_title'  => $tour_name,
                            'post_type'   => 'tours',
                            'post_status' => 'publish'
                        ]);
                    }
                }

                // --- LOOKUP HELPERS ---
                // 1. Find Destination ID by Name
                $dest_id = 0;
                if($dest_name) {
                    $term = get_term_by('name', $dest_name, 'destination');
                    if($term) $dest_id = $term->term_id;
                }

                // 2. Find Hotel ID by Name (Basic fuzzy match)
                $hotel_id = 0;
                if($hotel_name) {
                    $h_post = get_page_by_title($hotel_name, OBJECT, 'accommodation');
                    if($h_post) $hotel_id = $h_post->ID;
                }

                // --- BUILD ITINERARY ROW ---
                // Key matches your system: 1, 2, 3...
                $itinerary_buffer[$day_num] = [
                    'title' => $day_title,
                    'desc'  => $desc,
                    'destination_id' => $dest_id,
                    'hotel_mid_range' => [$hotel_id], // Defaulting to mid-range for import
                    'activities' => [] 
                ];
            }

            // Save the very last tour after loop finishes
            if ($current_post_id && !empty($itinerary_buffer)) {
                update_post_meta($current_post_id, '_tour_itinerary_data', $itinerary_buffer);
                update_post_meta($current_post_id, '_tour_days', count($itinerary_buffer));
            }

            fclose($handle);
            
            // Redirect with success message
            wp_redirect(admin_url('admin.php?page=cts-import&success=1&count='.$imported_count));
            exit;
        }
    }
}

// Initialize
CTS_Advanced_Importer::init();
/* ==========================================================================
   42. DEDICATED AGENT PDF RENDERER (Final Rectified Version)
   ========================================================================== */
add_action('template_redirect', 'cts_render_agent_pdf_direct');

function cts_render_agent_pdf_direct() {
    if (!isset($_GET['cts_agent_pdf']) || $_GET['cts_agent_pdf'] !== '1') return;

    $qid = isset($_GET['qid']) ? sanitize_text_field(wp_unslash($_GET['qid'])) : '';
    $uid = isset($_GET['uid']) ? absint($_GET['uid']) : 0;
    $sig = isset($_GET['sig']) ? sanitize_text_field(wp_unslash($_GET['sig'])) : '';

    if (!$qid || !$uid) wp_die('Error: Missing Quote or Agent ID.');

    // 1. Signature Check
    $expected_sig = substr(hash_hmac('sha256', $uid . '|' . $qid, wp_salt('auth')), 0, 16);
    if (!$sig || !hash_equals($expected_sig, $sig)) wp_die('Invalid link.');

    // 2. Fetch Agent & Branding
    $user_obj = get_user_by('ID', $uid);
    if (!$user_obj) wp_die('Invalid Agent.');

    $ag_company = get_user_meta($uid, '_cts_agent_company', true) ?: $user_obj->display_name;
    $ag_phone   = get_user_meta($uid, '_cts_agent_phone_mobile', true) ?: get_user_meta($uid, '_cts_agent_phone_office', true);
    $ag_email   = get_user_meta($uid, '_cts_agent_email_accounts', true) ?: $user_obj->user_email;
    $brand_col  = get_user_meta($uid, '_cts_agent_brand_color', true) ?: '#846429';
    $logo_id    = get_user_meta($uid, '_cts_agent_logo', true);
    $logo_url   = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium_large') : '';

    // 3. Fetch Quote Data
    $all_quotes = get_user_meta($uid, '_cts_saved_quotes', true) ?: [];
    $quote_data = null;
    foreach ($all_quotes as $q) {
        if (!empty($q['id']) && $q['id'] === $qid) { $quote_data = $q; break; }
    }
    if (!$quote_data) wp_die('Quote not found.');

    // 4. Extract Details & Meta
    $pid         = isset($quote_data['tour_id']) ? intval($quote_data['tour_id']) : 0;
    $client_name = $quote_data['client_name'] ?? 'Guest';
    $tour_title  = $quote_data['tour_title'] ?? 'Custom Safari';
    $start_date  = $quote_data['date'] ?? date('Y-m-d');
    $itinerary   = $quote_data['rows'] ?? [];
    $total_days  = count($itinerary);
    
    // --- CALL INCLUSIONS/EXCLUSIONS PER YOUR DEFINED META ---
    $inclusions = ($pid > 0) ? get_post_meta($pid, '_tour_inclusions', true) : '';
    $exclusions = ($pid > 0) ? get_post_meta($pid, '_tour_exclusions', true) : '';

    // Fallback to basic settings if meta is blank
    if (empty($inclusions) || empty($exclusions)) {
        $opts = get_option('cts_settings', []);
        if (empty($inclusions)) $inclusions = $opts['basic_inclusions'] ?? '';
        if (empty($exclusions)) $exclusions = $opts['basic_exclusions'] ?? '';
    }

    // --- PRICING WITH MARKUP ---
    $markup_pct  = isset($_GET['markup']) ? floatval($_GET['markup']) : 0;
    $markup_mult = 1 + ($markup_pct / 100);
    
    $pp_adult    = (floatval($quote_data['pp_adult'] ?? 0)) * $markup_mult;
    $pp_child    = (floatval($quote_data['pp_child'] ?? 0)) * $markup_mult;
    $total_cost  = (floatval($quote_data['total'] ?? 0)) * $markup_mult;

    // --- IMAGE PULL ---
    $cover_image = ($pid > 0) ? get_the_post_thumbnail_url($pid, 'full') : '';
    if (empty($cover_image)) {
        $opts = get_option('cts_settings', []);
        $pool = !empty($opts['theme_pool_ids']) ? explode(',', $opts['theme_pool_ids']) : [];
        $cover_image = (!empty($pool)) ? wp_get_attachment_image_url($pool[0], 'full') : 'https://images.unsplash.com/photo-1516426122078-c23e76319801?auto=format&fit=crop&w=1600&q=80';
    }

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Itinerary - <?php echo esc_html($client_name); ?></title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;600;700&display=swap');
            body { font-family: 'Inter', sans-serif; color: #334155; margin: 0; background: #f1f5f9; padding: 40px 0; -webkit-print-color-adjust: exact; }
            .page { background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto; padding: 20mm; box-sizing: border-box; box-shadow: 0 10px 25px rgba(0,0,0,0.1); position: relative; }
            header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; border-bottom: 3px solid <?php echo $brand_col; ?>; padding-bottom: 15px; }
            .logo img { max-height: 70px; max-width: 250px; }
            .agent-details { text-align: right; font-size: 11px; color: #64748b; line-height: 1.5; }
            .hero { height: 280px; background: url('<?php echo esc_url($cover_image); ?>') center/cover no-repeat; border-radius: 12px; margin-bottom: 35px; position: relative; display: flex; align-items: flex-end; overflow: hidden; }
            .hero-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.85), transparent); }
            .hero-text { position: relative; z-index: 5; padding: 35px; color: #fff; width: 100%; }
            .hero-text h1 { font-family: 'Playfair Display', serif; margin: 0; font-size: 34px; }
            .hero-text p { margin: 8px 0 0; opacity: 0.95; font-size: 15px; }
            .summary-strip { display: flex; justify-content: space-between; background: #f8fafc; padding: 15px 25px; border-radius: 8px; margin-bottom: 30px; border: 1px solid #e2e8f0; }
            .strip-item label { display: block; font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 700; margin-bottom: 3px; }
            .strip-item span { font-weight: 600; font-size: 14px; color: #1e293b; }
            .pricing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1px; background: #e2e8f0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 35px; }
            .price-box { background: #fff; padding: 15px 20px; }
            .price-box.total { background: #fffdf9; text-align: right; }
            .price-box label { display: block; font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 700; margin-bottom: 5px; }
            .price-box span { font-size: 18px; font-weight: 700; color: #0f172a; }
            .price-box.total span { color: <?php echo $brand_col; ?>; font-size: 22px; }
            h3 { font-family: 'Playfair Display', serif; color: #1e293b; border-bottom: 2px solid <?php echo $brand_col; ?>; display: inline-block; padding-bottom: 5px; margin-bottom: 20px; font-size: 18px; }
            .itin-table { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 40px; }
            .itin-table th { background: #f8fafc; color: #64748b; text-align: left; padding: 12px; border-bottom: 2px solid #e2e8f0; text-transform: uppercase; font-size: 10px; }
            .itin-table td { padding: 15px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; line-height: 1.5; }
            .day-num { font-weight: 700; color: <?php echo $brand_col; ?>; }
            .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
            .meta-section h4 { font-family: 'Playfair Display', serif; font-size: 16px; margin: 0 0 12px; color: <?php echo $brand_col; ?>; }
            .meta-content { font-size: 12px; line-height: 1.7; color: #475569; }
            footer { margin-top: 60px; padding-top: 25px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 11px; color: #94a3b8; }
            .print-btn { position: fixed; bottom: 30px; right: 30px; background: <?php echo $brand_col; ?>; color: #fff; padding: 15px 35px; border-radius: 50px; text-decoration: none; font-weight: 700; box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
            @media print { .print-btn { display: none; } body { padding: 0; background: #fff; } .page { box-shadow: none; margin: 0; width: 100%; } }
        </style>
    </head>
    <body>
        <div class="page">
            <header>
                <div class="logo">
                    <?php if($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>"><?php else: ?><h1><?php echo esc_html($ag_company); ?></h1><?php endif; ?>
                </div>
                <div class="agent-details">
                    <strong><?php echo esc_html($ag_company); ?></strong><br>
                    <?php if($ag_phone) echo esc_html($ag_phone).'<br>'; ?>
                    <?php echo esc_html($ag_email); ?>
                </div>
            </header>

            <div class="hero">
                <div class="hero-overlay"></div>
                <div class="hero-text">
                    <h1><?php echo esc_html($tour_title); ?></h1>
                    <p>Prepared for <strong><?php echo esc_html($client_name); ?></strong></p>
                </div>
            </div>

            <div class="summary-strip">
                <div class="strip-item"><label>Travel Date</label><span><?php echo date('D, M j, Y', strtotime($start_date)); ?></span></div>
                <div class="strip-item"><label>Duration</label><span><?php echo $total_days; ?> Days</span></div>
                <div class="strip-item"><label>Reference</label><span>#<?php echo esc_html($qid); ?></span></div>
            </div>

            <div class="pricing-grid">
                <div class="price-box"><label>Cost Per Adult</label><span>$<?php echo number_format($pp_adult, 2); ?></span></div>
                <?php if($pp_child > 0): ?><div class="price-box"><label>Cost Per Child</label><span>$<?php echo number_format($pp_child, 2); ?></span></div><?php endif; ?>
                <div class="price-box total"><label>Grand Total</label><span>$<?php echo number_format($total_cost, 2); ?></span></div>
            </div>

            <h3>Safari Schedule</h3>
            <table class="itin-table">
                <thead>
                    <tr><th width="10%">Day</th><th width="25%">Destination</th><th width="30%">Accommodation</th><th>Experience</th></tr>
                </thead>
                <tbody>
                    <?php $i=1; foreach($itinerary as $row): 
                        $is_last = ($i == $total_days);
                        $d = !empty($row['dest']) ? get_term($row['dest'])->name : 'Transit';
                        
                        // Accommodation Logic
                        $h = !empty($row['hotel']) ? get_the_title($row['hotel']) : 'Standard Accommodation';
                        if($is_last) $h = "Departure / No Overnight";

                        // Experience Logic: Remove Game Drive on Last Day
                        if($is_last) {
                            $drop_point = !empty($row['dropoff']) ? $row['dropoff'] : 'Airport / Hotel';
                            $a = "Breakfast and checkout. Transfer to " . esc_html($drop_point) . ". End of safari.";
                        } else {
                            $a = !empty($row['activities']) ? implode(', ', array_map('get_the_title', (array)$row['activities'])) : 'Scheduled Game Drives';
                        }
                    ?>
                        <tr>
                            <td class="day-num">Day <?php echo $i; ?></td>
                            <td><strong><?php echo esc_html($d); ?></strong></td>
                            <td><?php echo esc_html($h); ?></td>
                            <td><?php echo esc_html($a); ?></td>
                        </tr>
                    <?php $i++; endforeach; ?>
                </tbody>
            </table>

            <div class="meta-grid">
                <div class="meta-section">
                    <h4>What is Included</h4>
                    <div class="meta-content"><?php echo wpautop($inclusions); ?></div>
                </div>
                <div class="meta-section">
                    <h4>What is Excluded</h4>
                    <div class="meta-content"><?php echo wpautop($exclusions); ?></div>
                </div>
            </div>

            <footer>
                <p>Ref: <?php echo esc_html($qid); ?> | Printed on <?php echo date('Y-m-d'); ?></p>
            </footer>
        </div>
        <a href="javascript:window.print()" class="print-btn">Print Itinerary</a>
    </body>
    </html>
    <?php
    exit;
}
/* 1. CREATE CHAT TABLE ON INIT */
add_action('init', 'cts_create_chat_table');
function cts_create_chat_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cts_chat_messages';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        sender_id mediumint(9) NOT NULL,
        receiver_id mediumint(9) NOT NULL,
        message text,
        type varchar(20) DEFAULT 'text', /* text, audio, image */
        status varchar(20) DEFAULT 'sent', /* sent, delivered, read */
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
// 2) SEND MESSAGE HANDLER (UPDATED WITH AUTO-REPLY BOT)
add_action('wp_ajax_cts_chat_send', 'cts_chat_send_handler');
function cts_chat_send_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    global $wpdb;
    $uid = get_current_user_id();
    $table = $wpdb->prefix . 'cts_chat_messages';
    $admin_id = 1; 

    $msg = sanitize_textarea_field($_POST['message'] ?? '');
    $type = 'text';

    // 1. Handle File Uploads (Images/PDFs/Audio)
    if (!empty($_FILES['chat_file'])) {
        $file = $_FILES['chat_file'];
        $allowed = ['image/jpeg', 'image/png', 'application/pdf', 'audio/webm', 'audio/wav'];
        
        if (in_array($file['type'], $allowed)) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $uploaded = wp_handle_upload($file, ['test_form' => false]);
            
            if (isset($uploaded['url'])) {
                $msg = $uploaded['url'];
                // Determine Type
                if (strpos($file['type'], 'image') !== false) $type = 'image';
                elseif (strpos($file['type'], 'pdf') !== false) $type = 'file';
                elseif (strpos($file['type'], 'audio') !== false) $type = 'audio';
            }
        }
    }
    // Handle Blob Audio (Voice Notes)
    elseif (!empty($_FILES['audio_blob'])) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $uploaded = wp_handle_upload($_FILES['audio_blob'], ['test_form' => false]);
        if (isset($uploaded['url'])) { $msg = $uploaded['url']; $type = 'audio'; }
    }

    if ($msg) {
        $wpdb->insert($table, [
            'sender_id' => $uid, 'receiver_id' => $admin_id, 'message' => $msg, 'type' => $type, 'status' => 'sent', 'created_at' => current_time('mysql')
        ]);
        
        // Auto-reply logic (Only for text)
        if ($type === 'text') {
            $bot_response = '';

            // Keywords to check against the user's message
            if (stripos($msg, 'commission') !== false) {
                $bot_response = "💰 **Commission Rates:**\nWe offer a flat **10% commission** on the base package price. Note: Park fees and flight costs are non-commissionable.";
            } 
            elseif (stripos($msg, 'pay') !== false || stripos($msg, 'payment') !== false) {
                $bot_response = "💳 **How to Pay:**\n1. Go to the **Confirmed Safaris** tab.\n2. Click 'Invoice'.\n3. You can pay via **PesaPal (Card/Mobile)** or use the **Bank Details** listed on the invoice.";
            } 
            elseif (stripos($msg, 'cancel') !== false) {
                $bot_response = "❌ **Cancellation Policy:**\n• More than 60 days: Full Refund\n• 30-60 days: 50% Charge\n• Less than 30 days: Non-refundable.\nPlease email support for urgent cancellations.";
            } 
            elseif (stripos($msg, 'voucher') !== false) {
                $bot_response = "📄 **Vouchers:**\nYour Safari Voucher will be available for download in the **Confirmed Safaris** tab immediately after the booking status changes to **'Paid in Full'**.";
            }

            // If a match was found, insert the Bot Reply (Sender = Admin ID)
            if (!empty($bot_response)) {
                $wpdb->insert($table, [
                    'sender_id' => $admin_id, // Sent by Admin
                    'receiver_id' => $uid,    // To the Agent
                    'message' => $bot_response,
                    'type' => 'text',
                    'status' => 'read', // Auto-read
                    'created_at' => current_time('mysql') // Same second
                ]);
            }
        }
        // --------------------------------

        wp_send_json_success();
    }
    wp_send_json_error();
}

// Poll Messages (Get New + Statuses)
add_action('wp_ajax_cts_chat_poll', 'cts_chat_poll_handler');
function cts_chat_poll_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    global $wpdb;
    $uid = get_current_user_id();
    $admin_id = 1; 
    $table = $wpdb->prefix . 'cts_chat_messages';

    // 1. Mark incoming messages from Admin as READ
    $wpdb->query($wpdb->prepare("UPDATE $table SET status = 'read' WHERE sender_id = %d AND receiver_id = %d AND status != 'read'", $admin_id, $uid));

    // 2. Fetch History
    $chats = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table 
        WHERE (sender_id = %d AND receiver_id = %d) 
           OR (sender_id = %d AND receiver_id = %d) 
        ORDER BY created_at ASC
    ", $uid, $admin_id, $admin_id, $uid));

    // 3. Check if Admin is Typing (Transient set by Admin side)
    $is_typing = get_transient('cts_admin_typing_' . $uid);

    wp_send_json_success(['chats' => $chats, 'uid' => $uid, 'typing' => $is_typing]);
}

// Set Typing Status
add_action('wp_ajax_cts_chat_typing', 'cts_chat_typing_handler');
function cts_chat_typing_handler() {
    check_ajax_referer('cts_agent_action', 'nonce');
    $uid = get_current_user_id();
    set_transient('cts_agent_typing_' . $uid, true, 5); // Expires in 5 sec
    wp_send_json_success();
}
/* ==========================================================================
   ADMIN DASHBOARD CHAT SYSTEM (FIXED)
   ========================================================================== */

// 1. REGISTER ADMIN MENU
add_action('admin_menu', 'cts_register_admin_chat_menu');
function cts_register_admin_chat_menu() {
    add_menu_page('Agent Support Chat', 'Agent Chat', 'manage_options', 'cts-agent-chat', 'cts_render_admin_chat_page', 'dashicons-whatsapp', 25);
}

// 2. RENDER ADMIN CHAT PAGE
function cts_render_admin_chat_page() {
    // FORCE DB CHECK: Ensure table exists when visiting this page
    cts_create_chat_table(); 

    $nonce = wp_create_nonce('cts_admin_chat_action');
    ?>
    <div class="wrap cts-admin-chat-wrap">
        <h1 class="wp-heading-inline">Agent Support Chat</h1>
        <div class="cts-chat-container">
            <div class="cts-chat-sidebar">
                <div class="cts-search-box">
                    <input type="text" id="agent-search" placeholder="Search agents...">
                </div>
                <div id="cts-agent-list">
                    <div style="padding:20px; text-align:center; color:#666;">Loading agents...</div>
                </div>
            </div>

            <div class="cts-chat-main">
                <div class="cts-chat-header" id="chat-header" style="display:none;">
                    <div class="agent-avatar" id="header-avatar"></div>
                    <div class="agent-info">
                        <div class="agent-name" id="header-name">Select an Agent</div>
                        <div class="agent-status" id="header-status">Online</div>
                    </div>
                </div>
                
                <div id="cts-admin-messages" class="cts-chat-body">
                    <div class="cts-empty-state">
                        <span class="dashicons dashicons-whatsapp" style="font-size:60px; color:#ddd; height:60px; width:60px;"></span>
                        <h3>Select an agent to start chatting</h3>
                    </div>
                </div>

                <div class="cts-chat-footer" id="chat-footer" style="display:none;">
                    <button id="admin-attach-btn" style="background:none; border:none; cursor:pointer; color:#54656f;"><span class="dashicons dashicons-paperclip" style="font-size:24px;"></span></button>
                    <input type="file" id="admin-file-input" accept="image/png, image/jpeg, application/pdf" style="display:none;">
                    <input type="text" id="admin-chat-input" placeholder="Type a message...">
                    <button id="admin-send-btn"><span class="dashicons dashicons-paperplane"></span></button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .cts-admin-chat-wrap { margin: 20px 20px 0 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .cts-chat-container { display: flex; height: calc(100vh - 150px); background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 4px rgba(0,0,0,0.05); border-radius: 4px; overflow: hidden; }
        .cts-chat-sidebar { width: 300px; border-right: 1px solid #ddd; background: #fff; display: flex; flex-direction: column; }
        .cts-search-box { padding: 15px; background: #f6f6f6; border-bottom: 1px solid #ddd; }
        #agent-search { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 20px; }
        #cts-agent-list { flex: 1; overflow-y: auto; }
        .agent-item { display: flex; align-items: center; padding: 12px 15px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: 0.2s; }
        .agent-item:hover { background: #f5f5f5; }
        .agent-item.active { background: #e8f5e9; }
        .agent-item .avatar { width: 40px; height: 40px; border-radius: 50%; background: #ccc; margin-right: 12px; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; flex-shrink: 0; }
        .agent-item .details { flex: 1; min-width: 0; }
        .agent-item .name { font-weight: 600; font-size: 14px; color: #333; }
        .agent-item .preview { font-size: 12px; color: #888; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .agent-item .meta { text-align: right; font-size: 11px; color: #999; }
        .unread-badge { background: #25d366; color: #fff; padding: 2px 6px; border-radius: 10px; font-size: 10px; margin-top: 4px; display: inline-block; }
        
        .cts-chat-main { flex: 1; display: flex; flex-direction: column; background: #e5ddd5; position: relative; }
        .cts-chat-header { padding: 10px 20px; background: #f0f0f0; border-bottom: 1px solid #ddd; display: flex; align-items: center; }
        .cts-chat-header .agent-avatar { width: 36px; height: 36px; background: #075e54; border-radius: 50%; margin-right: 10px; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        
        .cts-chat-body { flex: 1; padding: 20px; overflow-y: auto; background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); display: flex; flex-direction: column; gap: 8px; }
        .cts-empty-state { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #888; }
        
        .msg-bubble { max-width: 60%; padding: 8px 12px; border-radius: 8px; font-size: 13px; line-height: 1.4; position: relative; box-shadow: 0 1px 1px rgba(0,0,0,0.1); word-wrap: break-word; }
        .msg-admin { align-self: flex-end; background: #dcf8c6; border-top-right-radius: 0; }
        .msg-agent { align-self: flex-start; background: #fff; border-top-left-radius: 0; }
        .msg-time { font-size: 10px; color: #999; text-align: right; margin-top: 4px; display: block; }
        
        .cts-chat-footer { padding: 10px 15px; background: #f0f0f0; display: flex; align-items: center; gap: 10px; }
        #admin-chat-input { flex: 1; padding: 12px; border-radius: 20px; border: 1px solid #ccc; outline: none; }
        #admin-send-btn { background: #075e54; color: #fff; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        
        /*  */
    </style>

    <script>
    jQuery(document).ready(function($) {
        var activeAgentId = 0;
        var nonce = '<?php echo $nonce; ?>';

        // 1. Load Agent List
        function loadAgents() {
            $.post(ajaxurl, { action: 'cts_admin_get_agents', nonce: nonce }, function(res) {
                if(res.success) {
                    $('#cts-agent-list').html(res.data.html);
                    if(activeAgentId) $('.agent-item[data-id="'+activeAgentId+'"]').addClass('active');
                } else {
                    $('#cts-agent-list').html('<div style="padding:20px; text-align:center;">No agents found.</div>');
                }
            }).fail(function() {
                $('#cts-agent-list').html('<div style="padding:20px; text-align:center; color:red;">Connection Error.</div>');
            });
        }
        loadAgents();
        setInterval(loadAgents, 5000); 

        // 2. Select Agent
        $(document).on('click', '.agent-item', function() {
            activeAgentId = $(this).data('id');
            var name = $(this).find('.name').text();
            var initials = $(this).find('.avatar').text();
            
            $('.agent-item').removeClass('active');
            $(this).addClass('active');
            
            $('#header-name').text(name);
            $('#header-avatar').text(initials);
            $('#chat-header, #chat-footer').show();
            $('#cts-admin-messages').html('<div style="text-align:center; padding:20px;">Loading chat...</div>');
            
            loadMessages(true);
        });

        // 3. Load Messages
        function loadMessages(forceScroll = false) {
            if(!activeAgentId) return;
            $.post(ajaxurl, { action: 'cts_admin_get_messages', agent_id: activeAgentId, nonce: nonce }, function(res) {
                if(res.success) {
                    var box = $('#cts-admin-messages');
                    var isScrolledToBottom = box[0].scrollHeight - box.scrollTop() <= box.outerHeight() + 50;
                    
                    $('#cts-admin-messages').html(res.data.html);
                    
                    if(forceScroll || isScrolledToBottom) {
                        box.scrollTop(box[0].scrollHeight);
                    }
                }
            });
        }
        setInterval(function(){ loadMessages(false); }, 3000);

        // 4. Send Message
        $('#admin-send-btn').click(sendMessage);
        $('#admin-chat-input').keypress(function(e) { if(e.which == 13) sendMessage(); });

        function sendMessage() {
            var msg = $('#admin-chat-input').val().trim();
            if(!msg || !activeAgentId) return;
            
            $('#admin-chat-input').val(''); 
            $.post(ajaxurl, { action: 'cts_admin_send_message', agent_id: activeAgentId, message: msg, nonce: nonce }, function() {
                loadMessages(true);
            });
        }

        // 5. File Upload
        $('#admin-attach-btn').click(function(){ $('#admin-file-input').click(); });
        $('#admin-file-input').change(function(){
            var file = this.files[0];
            if(!file || !activeAgentId) return;

            var fd = new FormData();
            fd.append('action', 'cts_admin_send_message');
            fd.append('nonce', nonce);
            fd.append('agent_id', activeAgentId);
            fd.append('chat_file', file);

            // Temp Bubble
            $('#cts-admin-messages').append('<div class="msg-bubble msg-admin">Uploading...</div>');
            
            $.ajax({
                url: ajaxurl, type: 'POST', data: fd, processData: false, contentType: false,
                success: function() { loadMessages(true); }
            });
            $(this).val('');
        });
    });
    </script>
    <?php
}

// 3. GET LIST OF AGENTS HANDLER (FIXED)
add_action('wp_ajax_cts_admin_get_agents', 'cts_admin_get_agents_handler');
function cts_admin_get_agents_handler() {
    check_ajax_referer('cts_admin_chat_action', 'nonce');
    global $wpdb;
    $table = $wpdb->prefix . 'cts_chat_messages';

    // Verify table exists, if not, create it
    if($wpdb->get_var("SHOW TABLES LIKE '$table'") != $table) {
        cts_create_chat_table();
    }

    $agents = get_users(['role' => 'travel_agent', 'fields' => ['ID', 'display_name']]);
    
    if(empty($agents)) {
        wp_send_json_error(['message' => 'No agents found']);
    }

    $html = '';
    foreach($agents as $agent) {
        // Query adjusted to find last message regardless of Admin ID
        $last_msg = $wpdb->get_row($wpdb->prepare("
            SELECT message, created_at 
            FROM $table 
            WHERE (sender_id = %d OR receiver_id = %d) 
            ORDER BY created_at DESC LIMIT 1
        ", $agent->ID, $agent->ID));

        $unread = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table 
            WHERE sender_id = %d AND status != 'read'
        ", $agent->ID));

        $preview = $last_msg ? wp_trim_words($last_msg->message, 5) : 'No chat history';
        $time = $last_msg ? date('M j', strtotime($last_msg->created_at)) : '';
        $initials = strtoupper(substr($agent->display_name, 0, 2));
        
        $html .= '<div class="agent-item" data-id="'.$agent->ID.'">
            <div class="avatar">'.$initials.'</div>
            <div class="details">
                <div class="name">'.esc_html($agent->display_name).'</div>
                <div class="preview">'.esc_html($preview).'</div>
            </div>
            <div class="meta">
                <div>'.$time.'</div>
                '.($unread > 0 ? '<div class="unread-badge">'.$unread.'</div>' : '').'
            </div>
        </div>';
    }
    wp_send_json_success(['html' => $html]);
}

// 4. GET MESSAGES HANDLER (FIXED FOR ALL ADMINS)
add_action('wp_ajax_cts_admin_get_messages', 'cts_admin_get_messages_handler');
function cts_admin_get_messages_handler() {
    check_ajax_referer('cts_admin_chat_action', 'nonce');
    global $wpdb;
    $agent_id = intval($_POST['agent_id']);
    $table = $wpdb->prefix . 'cts_chat_messages';

    // Mark as read for ANY admin
    $wpdb->update($table, ['status' => 'read'], ['sender_id' => $agent_id]);

    // Fetch entire conversation involving this Agent
    $msgs = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table 
        WHERE sender_id = %d OR receiver_id = %d
        ORDER BY created_at ASC
    ", $agent_id, $agent_id));

    $html = '';
    foreach($msgs as $m) {
        // If sender IS the agent, it's incoming. If sender is NOT agent, it's outgoing (Admin)
        $is_admin_msg = ($m->sender_id != $agent_id);
        $cls = $is_admin_msg ? 'msg-admin' : 'msg-agent';
        $time = date('H:i', strtotime($m->created_at));
        
        $body = esc_html($m->message);
        
        // Format Handling
        if($m->type === 'audio') {
            $body = '<audio controls src="'.esc_url($m->message).'"></audio>';
        } elseif($m->type === 'image') {
            $body = '<div style="max-width:200px;"><img src="'.esc_url($m->message).'" style="width:100%; border-radius:5px; cursor:pointer;" onclick="window.open(this.src)"></div>';
        } elseif($m->type === 'file') {
            $name = basename($m->message);
            $body = '<a href="'.esc_url($m->message).'" target="_blank" style="display:flex; align-items:center; gap:5px; text-decoration:none; color:#333; background:#f0f0f0; padding:8px; border-radius:5px;"><span class="dashicons dashicons-pdf"></span> '.$name.'</a>';
        }

        // Ticks for Admin sent messages
        $ticks = '';
        if($is_admin_msg) {
            $color = ($m->status === 'read') ? '#34b7f1' : '#999';
            $ticks = ' <span class="dashicons dashicons-yes" style="color:'.$color.'; font-size:14px;"></span>';
        }

        $html .= '<div class="msg-bubble '.$cls.'">'.$body.'<span class="msg-time">'.$time . $ticks.'</span></div>';
    }

    if(empty($html)) $html = '<div class="cts-empty-state">No messages yet. Say Hello!</div>';

    wp_send_json_success(['html' => $html]);
}

// 5. SEND MESSAGE HANDLER
add_action('wp_ajax_cts_admin_send_message', 'cts_admin_send_message_handler');
function cts_admin_send_message_handler() {
    check_ajax_referer('cts_admin_chat_action', 'nonce');
    global $wpdb;
    $agent_id = intval($_POST['agent_id']);
    $msg = sanitize_textarea_field($_POST['message'] ?? '');
    $type = 'text';

    if (!empty($_FILES['chat_file'])) {
        $file = $_FILES['chat_file'];
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        $uploaded = wp_handle_upload($file, ['test_form' => false]);
        if (isset($uploaded['url'])) {
            $msg = $uploaded['url'];
            $type = (strpos($file['type'], 'image') !== false) ? 'image' : 'file';
        }
    }

    if($msg) {
        $wpdb->insert($wpdb->prefix . 'cts_chat_messages', [
            'sender_id' => get_current_user_id(),
            'receiver_id' => $agent_id,
            'message' => $msg,
            'type' => $type,
            'status' => 'sent',
            'created_at' => current_time('mysql')
        ]);
        wp_send_json_success();
    }
    wp_send_json_error();
}

/* ==========================================================================
   THE MASTER COMMAND CENTER (STANDALONE ARCHITECTURE) - FULL UPDATED DROP-IN
   - Features: Dashboard, Quote Builder (Advanced ERP), Bookings, Invoices, Agents, etc.
   ========================================================================== */

/* --------------------------------------------------------------------------
   0) HARD GUARDS + HELPERS (UPDATED TO AVOID CONFLICTS)
   -------------------------------------------------------------------------- */

if (!function_exists('cts_cc_pro_require_owner')) {
    function cts_cc_pro_require_owner() {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
            wp_die();
        }
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!$nonce || !wp_verify_nonce($nonce, 'cts_cc_pro_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce'], 403);
            wp_die();
        }
    }
}

if (!function_exists('cts_cc_pro_norm_status')) {
    function cts_cc_pro_norm_status($s) {
        $s = strtolower((string)$s);
        if ($s === 'paid' || $s === 'paid_full' || strpos($s, 'paid') !== false) return 'paid_full';
        if ($s === 'confirmed') return 'confirmed';
        if ($s === 'negotiation') return 'negotiation';
        if ($s === 'trash') return 'trash';
        return 'pending';
    }
}

if (!function_exists('cts_cc_pro_make_id')) {
    function cts_cc_pro_make_id($prefix = 'CC') {
        return $prefix . '-' . strtoupper(substr(md5((string) (microtime(true) . wp_generate_password(6, false))), 0, 8));
    }
}

/* --------------------------------------------------------------------------
   1) OPTIONAL: INVOICE STORAGE CPT (hidden from wp-admin menus)
   -------------------------------------------------------------------------- */

add_action('init', function () {
    if (!post_type_exists('cts_pro_invoice')) {
        register_post_type('cts_pro_invoice', [
            'labels' => [
                'name' => 'CC Invoices',
                'singular_name' => 'CC Invoice'
            ],
            'public' => false,
            'show_ui' => false,
            'show_in_menu' => false,
            'supports' => ['title', 'editor'],
            'capability_type' => 'post',
            'capabilities' => [
                'create_posts' => 'manage_options',
            ],
            'map_meta_cap' => true,
        ]);
    }
}, 1);

/* --------------------------------------------------------------------------
   2) DATA ENGINE (Quotes/Bookings + Agents + Metrics)
   -------------------------------------------------------------------------- */

if (!function_exists('cts_cc_pro_get_all_quotes')) {
    function cts_cc_pro_get_all_quotes() {
        $users = get_users(['meta_key' => '_cts_saved_quotes']);
        $quotes = [];

        foreach ($users as $u) {
            $qs = get_user_meta($u->ID, '_cts_saved_quotes', true);
            if (!is_array($qs)) continue;

            $is_agent = in_array('travel_agent', (array) $u->roles, true);

            foreach ($qs as $q) {
                if (empty($q['id'])) continue;

                $status = cts_cc_pro_norm_status($q['status'] ?? 'pending');

                $q['owner_id'] = (int) $u->ID;
                $q['owner_name'] = $u->display_name;
                $q['owner_email'] = $u->user_email;
                $q['user_type'] = $is_agent ? 'agent' : 'client';
                $q['status'] = $status;
                $q['created_at'] = (int) ($q['created_at'] ?? 0);

                // Keep compatibility: itinerary can be in rows OR itinerary key
                if (empty($q['rows']) && !empty($q['itinerary']) && is_array($q['itinerary'])) {
                    $q['rows'] = $q['itinerary'];
                }

                $quotes[] = $q;
            }
        }

        usort($quotes, function ($a, $b) {
            return ((int)($b['created_at'] ?? 0)) - ((int)($a['created_at'] ?? 0));
        });

        return $quotes;
    }
}

if (!function_exists('cts_cc_pro_counts')) {
    function cts_cc_pro_counts($quotes) {
        $counts = [
            'agent' => ['pending'=>0,'negotiation'=>0,'confirmed'=>0,'paid_full'=>0,'trash'=>0],
            'client'=> ['pending'=>0,'negotiation'=>0,'confirmed'=>0,'paid_full'=>0,'trash'=>0],
        ];
        foreach ($quotes as $q) {
            $t = $q['user_type'] ?? 'client';
            $s = cts_cc_pro_norm_status($q['status'] ?? 'pending');
            if (!isset($counts[$t][$s])) $counts[$t][$s] = 0;
            $counts[$t][$s]++;
        }
        return $counts;
    }
}

if (!function_exists('cts_cc_pro_quote_note')) {
    function cts_cc_pro_quote_note($q) {
        $dests = [];
        $acts = [];
        $dropoff = 'N/A';

        if (!empty($q['rows']) && is_array($q['rows'])) {
            foreach ($q['rows'] as $r) {
                if (!empty($r['dest'])) {
                    $term = get_term($r['dest']);
                    if ($term && !is_wp_error($term)) $dests[] = $term->name;
                }
                if (!empty($r['activities'])) {
                    foreach ((array)$r['activities'] as $aid) {
                        $title = get_the_title((int)$aid);
                        if ($title) $acts[] = $title;
                    }
                }
                if (!empty($r['dropoff'])) $dropoff = $r['dropoff'];
            }
        }

        $dest_str = !empty($dests) ? implode(' → ', array_unique($dests)) : 'N/A';
        $adults = (int)($q['adults'] ?? 0);
        $kids   = (int)($q['kids'] ?? 0);
        $vehicle = !empty($q['vehicle_id']) ? get_the_title((int)$q['vehicle_id']) : 'Standard';
        $travel_date = !empty($q['date']) ? esc_html($q['date']) : 'TBD';
        $total = number_format((float)($q['total'] ?? 0));

        $note  = "Request date: <strong>{$travel_date}</strong><br>";
        $note .= "Pax: {$adults} Adults, {$kids} Child. Transport: " . esc_html($vehicle) . "<br>";
        $note .= "Route: " . esc_html($dest_str) . "<br>";
        $note .= "<strong>TOTAL: $".$total."</strong>";

        return $note;
    }
}

/* --------------------------------------------------------------------------
   3) CHAT TABLE ENSURE (reuses your existing schema with unique name)
   -------------------------------------------------------------------------- */

if (!function_exists('cts_pro_create_chat_table')) {
    add_action('init', function(){
        global $wpdb;
        $table_name = $wpdb->prefix . 'cts_pro_chat_messages';
        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") === $table_name) return;

        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            sender_id mediumint(9) NOT NULL,
            receiver_id mediumint(9) NOT NULL,
            message text,
            type varchar(20) DEFAULT 'text',
            status varchar(20) DEFAULT 'sent',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }, 2);
}

/* --------------------------------------------------------------------------
   4) AJAX: UNIFIED ROUTER + EXTRA ENDPOINTS
   -------------------------------------------------------------------------- */

add_action('wp_ajax_cts_cc_pro_router', function () {
    cts_cc_pro_require_owner();

    $req  = isset($_POST['req']) ? sanitize_text_field(wp_unslash($_POST['req'])) : '';
    $data = $_POST;

    // ----- SAVE SETTINGS -----
    if ($req === 'save_settings') {
        $s = get_option('cts_pro_settings', []);
        if (!is_array($s)) $s = [];

        $s['company_email'] = isset($data['email']) ? sanitize_email($data['email']) : ($s['company_email'] ?? '');
        $s['global_markup'] = isset($data['markup']) ? floatval($data['markup']) : floatval($s['global_markup'] ?? 0);
        $s['basic_inclusions'] = isset($data['basic_inclusions']) ? wp_kses_post($data['basic_inclusions']) : ($s['basic_inclusions'] ?? '');
        $s['basic_exclusions'] = isset($data['basic_exclusions']) ? wp_kses_post($data['basic_exclusions']) : ($s['basic_exclusions'] ?? '');
        $s['theme_pool_ids'] = isset($data['theme_pool_ids']) ? sanitize_text_field($data['theme_pool_ids']) : ($s['theme_pool_ids'] ?? '');

        update_option('cts_pro_settings', $s);
        wp_send_json_success(['message' => 'Settings saved.']);
    }

    // ----- TOGGLE AGENT STATUS -----
    if ($req === 'toggle_agent') {
        $uid = isset($data['uid']) ? absint($data['uid']) : 0;
        $status = isset($data['status']) ? sanitize_text_field($data['status']) : 'pending';
        if (!$uid) wp_send_json_error(['message'=>'Missing agent id']);
        update_user_meta($uid, '_cts_account_status', $status);
        wp_send_json_success(['message' => 'Agent updated.']);
    }

    // ----- UPDATE BOOKING (status + agreed total + paid + notes) -----
    if ($req === 'update_booking') {
        $uid = isset($data['uid']) ? absint($data['uid']) : 0;
        $qid = isset($data['qid']) ? sanitize_text_field($data['qid']) : '';
        if (!$uid || !$qid) wp_send_json_error(['message'=>'Missing uid/qid']);

        $quotes = get_user_meta($uid, '_cts_saved_quotes', true);
        if (!is_array($quotes)) $quotes = [];

        $new_status = isset($data['status']) ? cts_cc_pro_norm_status($data['status']) : 'pending';
        $paid = isset($data['paid']) ? floatval($data['paid']) : null;
        $agreed = isset($data['agreed']) ? floatval($data['agreed']) : null;
        $notes = isset($data['refs']) ? sanitize_textarea_field($data['refs']) : null;

        foreach ($quotes as &$q) {
            if (($q['id'] ?? '') === $qid) {
                $q['status'] = $new_status;
                if ($paid !== null) $q['paid_amount'] = $paid;
                if ($notes !== null) $q['hotel_refs'] = $notes;
                if ($agreed !== null && $agreed > 0) $q['total'] = $agreed;
                break;
            }
        }
        unset($q);

        update_user_meta($uid, '_cts_saved_quotes', $quotes);
        wp_send_json_success(['message' => 'Booking updated.']);
    }

    // ----- SAVE QUOTE (ADVANCED LOGIC FROM SECTION 36) -----
    if ($req === 'save_quote') {
        $target_uid = isset($data['target_uid']) ? absint($data['target_uid']) : 0;
        if (!$target_uid) wp_send_json_error(['message'=>'Choose target (agent/direct client)']);

        $quotes = get_user_meta($target_uid, '_cts_saved_quotes', true);
        if (!is_array($quotes)) $quotes = [];

        // Parse advanced itinerary rows
        $rows = isset($data['rows']) ? json_decode(stripslashes($data['rows']), true) : [];
        if (!is_array($rows)) $rows = [];

        $qid = cts_cc_pro_make_id('ADM');

        $new = [
            'id' => $qid,
            'created_at' => time(),
            'client_name' => isset($data['client_name']) ? sanitize_text_field($data['client_name']) : '',
            'tour_title' => isset($data['tour_title']) ? sanitize_text_field($data['tour_title']) : 'Custom Safari',
            'tour_id' => isset($data['tour_id']) ? absint($data['tour_id']) : 0,
            'date' => isset($data['date']) ? sanitize_text_field($data['date']) : '',
            'adults' => isset($data['adults']) ? absint($data['adults']) : 0,
            'kids' => isset($data['kids']) ? absint($data['kids']) : 0,
            'vehicle_id' => isset($data['vehicle_id']) ? absint($data['vehicle_id']) : 0,
            'rows' => $rows,
            'total' => isset($data['total']) ? floatval($data['total']) : 0,
            'pp_adult' => isset($data['pp_adult']) ? floatval($data['pp_adult']) : 0,
            'pp_child' => isset($data['pp_child']) ? floatval($data['pp_child']) : 0,
            'rooming_note' => isset($data['rooming']) ? sanitize_text_field($data['rooming']) : '',
            'paid_amount' => 0,
            'status' => 'pending',
            'pdf_link' => home_url('/?cts_print=1&doc_type=client_quote&qid='.$qid.'&uid='.$target_uid)
        ];

        array_unshift($quotes, $new);
        update_user_meta($target_uid, '_cts_saved_quotes', $quotes);

        wp_send_json_success(['message'=>'Quote saved.', 'id'=>$qid, 'link'=>$new['pdf_link']]);
    }

    // ----- CONTENT LIBRARY: CREATE POST -----
    if ($req === 'content_create_post') {
        $type = isset($data['type']) ? sanitize_text_field($data['type']) : '';
        $title = isset($data['title']) ? sanitize_text_field($data['title']) : '';
        $allowed = ['tours','accommodation','activity','vehicle'];
        if (!in_array($type, $allowed, true)) wp_send_json_error(['message'=>'Invalid type']);
        if (!$title) wp_send_json_error(['message'=>'Title required']);

        $id = wp_insert_post([
            'post_type' => $type,
            'post_status' => 'publish',
            'post_title' => $title,
            'post_content' => '',
        ]);

        if (!$id || is_wp_error($id)) wp_send_json_error(['message'=>'Create failed']);
        wp_send_json_success(['message'=>'Created','id'=>$id]);
    }

    // ----- CONTENT LIBRARY: UPDATE POST -----
    if ($req === 'content_update_post') {
        $id = isset($data['id']) ? absint($data['id']) : 0;
        $title = isset($data['title']) ? sanitize_text_field($data['title']) : '';
        $content = isset($data['content']) ? wp_kses_post($data['content']) : '';

        if (!$id) wp_send_json_error(['message'=>'Missing id']);
        wp_update_post(['ID'=>$id,'post_title'=>$title,'post_content'=>$content]);
        wp_send_json_success(['message'=>'Saved']);
    }

    // ----- CONTENT LIBRARY: CREATE DESTINATION TERM -----
    if ($req === 'content_create_destination') {
        $name = isset($data['name']) ? sanitize_text_field($data['name']) : '';
        if (!$name) wp_send_json_error(['message'=>'Name required']);
        $r = wp_insert_term($name, 'destination');
        if (is_wp_error($r)) wp_send_json_error(['message'=>$r->get_error_message()]);
        wp_send_json_success(['message'=>'Created','id'=>$r['term_id']]);
    }

    // ----- CONTENT LIBRARY: UPDATE DESTINATION TERM -----
    if ($req === 'content_update_destination') {
        $id = isset($data['id']) ? absint($data['id']) : 0;
        $name = isset($data['name']) ? sanitize_text_field($data['name']) : '';
        $desc = isset($data['desc']) ? wp_kses_post($data['desc']) : '';
        if (!$id) wp_send_json_error(['message'=>'Missing id']);
        wp_update_term($id, 'destination', ['name'=>$name,'description'=>$desc]);
        wp_send_json_success(['message'=>'Saved']);
    }

    // ----- INVOICES: CREATE (manual or from booking) -----
    if ($req === 'invoice_create') {
        $client = isset($data['client']) ? sanitize_text_field($data['client']) : '';
        $email  = isset($data['email']) ? sanitize_email($data['email']) : '';
        $amount = isset($data['amount']) ? floatval($data['amount']) : 0;
        $qid    = isset($data['qid']) ? sanitize_text_field($data['qid']) : '';
        $uid    = isset($data['uid']) ? absint($data['uid']) : 0;
        $items  = isset($data['items']) ? wp_kses_post($data['items']) : '';

        if (!$client || $amount <= 0) wp_send_json_error(['message'=>'Client + amount required']);

        $inv_id = cts_cc_pro_make_id('INV');

        $post_id = wp_insert_post([
            'post_type' => 'cts_pro_invoice',
            'post_status' => 'publish',
            'post_title' => $inv_id . ' - ' . $client,
            'post_content' => $items,
        ]);

        if (!$post_id || is_wp_error($post_id)) wp_send_json_error(['message'=>'Invoice create failed']);

        update_post_meta($post_id, '_inv_id', $inv_id);
        update_post_meta($post_id, '_inv_client', $client);
        update_post_meta($post_id, '_inv_email', $email);
        update_post_meta($post_id, '_inv_amount', $amount);
        update_post_meta($post_id, '_inv_paid', 0);
        update_post_meta($post_id, '_inv_status', 'unpaid');
        update_post_meta($post_id, '_inv_uid', $uid);
        update_post_meta($post_id, '_inv_qid', $qid);
        update_post_meta($post_id, '_inv_created', time());

        wp_send_json_success(['message'=>'Invoice created','inv'=>$inv_id,'post_id'=>$post_id]);
    }

    // ----- INVOICES: UPDATE PAID -----
    if ($req === 'invoice_update_paid') {
        $post_id = isset($data['post_id']) ? absint($data['post_id']) : 0;
        $paid    = isset($data['paid']) ? floatval($data['paid']) : 0;
        if (!$post_id) wp_send_json_error(['message'=>'Missing invoice']);

        $amount = (float) get_post_meta($post_id, '_inv_amount', true);
        update_post_meta($post_id, '_inv_paid', $paid);

        $status = ($paid >= $amount && $amount > 0) ? 'paid' : (($paid > 0) ? 'partial' : 'unpaid');
        update_post_meta($post_id, '_inv_status', $status);

        wp_send_json_success(['message'=>'Updated','status'=>$status]);
    }

    // ----- QUOTE BUILDER: BOOTSTRAP LISTS -----
    if ($req === 'qb_bootstrap') {
        $tours = get_posts(['post_type'=>'tours','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        $vehicles = get_posts(['post_type'=>'vehicle','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        $activities = get_posts(['post_type'=>'activity','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        $hotels = get_posts(['post_type'=>'accommodation','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
        $dest = get_terms(['taxonomy'=>'destination','hide_empty'=>false]);

        // ADDED: Fetch Rates logic for JS calculator
        // We will pass simplified rate objects to the frontend for speed
        $vehicles_data = [];
        foreach($vehicles as $v) {
            $vehicles_data[] = [
                'id' => $v->ID,
                'name' => $v->post_title,
                'rates' => get_post_meta($v->ID, '_vehicle_season_data', true),
                'cap' => get_post_meta($v->ID, '_capacity', true) ?: 7
            ];
        }

        $hotels_data = [];
        foreach($hotels as $h) {
            $hotels_data[$h->ID] = [
                'id' => $h->ID,
                'name' => $h->post_title,
                'rates' => get_post_meta($h->ID, '_season_data', true),
                'destinations' => wp_get_post_terms($h->ID, 'destination', ['fields'=>'ids'])
            ];
        }

        $dests_data = [];
        foreach($dest as $d) {
            $dests_data[] = [
                'id' => $d->term_id,
                'name' => $d->name,
                'fees' => [
                    'high' => [
                        'adult' => get_term_meta($d->term_id, 'pf_high_adult', true) ?: 0,
                        'child' => get_term_meta($d->term_id, 'pf_high_child', true) ?: 0,
                    ],
                    'low' => [
                        'adult' => get_term_meta($d->term_id, 'pf_low_adult', true) ?: 0,
                        'child' => get_term_meta($d->term_id, 'pf_low_child', true) ?: 0,
                    ]
                ]
            ];
        }

        wp_send_json_success([
    'data' => [
        'tours' => array_map(function($p) { 
            return ['id' => $p->ID, 'name' => $p->post_title]; 
        }, $tours),
        'vehicles' => $vehicles_data,
        'activities' => array_map(function($p) { 
            return ['id' => $p->ID, 'name' => $p->post_title]; 
        }, $activities),
        'hotels' => $hotels_data,
        'destinations' => $dests_data,
        'targets' => array_map(function($u) {
            // Get user object with roles
            $user = get_userdata($u->ID);
            return [
                'id' => $u->ID,
                'name' => $u->display_name,
                'email' => $u->user_email,
                'type' => in_array('travel_agent', (array) $user->roles, true) ? 'agent' : 'client'
            ];
        }, get_users(['fields' => ['ID', 'display_name', 'user_email']]))
    ]
]);
    }

    // ----- DEFAULT -----
    wp_send_json_error(['message' => 'Unknown request']);
});

/* --------------------------------------------------------------------------
   5) AJAX: SUPPORT CHAT (OWNER SIDE INSIDE COMMAND CENTER)
   - Reuses wp_cts_pro_chat_messages table
   -------------------------------------------------------------------------- */

add_action('wp_ajax_cts_cc_pro_chat_agents', function () {
    cts_cc_pro_require_owner();
    global $wpdb;
    $table = $wpdb->prefix . 'cts_pro_chat_messages';

    $agents = get_users(['role' => 'travel_agent', 'fields' => ['ID', 'display_name', 'user_email']]);

    $out = [];
    foreach ($agents as $a) {
        $last = $wpdb->get_row($wpdb->prepare("
            SELECT message, type, created_at
            FROM $table
            WHERE sender_id=%d OR receiver_id=%d
            ORDER BY created_at DESC LIMIT 1
        ", $a->ID, $a->ID));

        $unread = (int)$wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table
            WHERE sender_id=%d AND status!='read'
        ", $a->ID));

        $out[] = [
            'id' => (int)$a->ID,
            'name' => $a->display_name,
            'email' => $a->user_email,
            'initials' => strtoupper(substr($a->display_name, 0, 2)),
            'last' => $last ? wp_strip_all_tags($last->message) : '',
            'last_time' => $last ? $last->created_at : '',
            'unread' => $unread,
        ];
    }

    wp_send_json_success(['agents' => $out]);
});

add_action('wp_ajax_cts_cc_pro_chat_messages', function () {
    cts_cc_pro_require_owner();
    global $wpdb;
    $table = $wpdb->prefix . 'cts_pro_chat_messages';

    $agent_id = absint($_POST['agent_id'] ?? 0);
    if (!$agent_id) wp_send_json_error(['message' => 'Missing agent']);

    // Mark incoming as read (agent -> owner)
    $wpdb->query($wpdb->prepare("UPDATE $table SET status='read' WHERE sender_id=%d AND status!='read'", $agent_id));

    $msgs = $wpdb->get_results($wpdb->prepare("
        SELECT id, sender_id, receiver_id, message, type, status, created_at
        FROM $table
        WHERE sender_id=%d OR receiver_id=%d
        ORDER BY created_at ASC
    ", $agent_id, $agent_id));

    $me = get_current_user_id();
    $out = [];
    foreach ($msgs as $m) {
        $out[] = [
            'id' => (int)$m->id,
            'from_me' => ((int)$m->sender_id === (int)$me),
            'message' => $m->message,
            'type' => $m->type,
            'status' => $m->status,
            'time' => $m->created_at,
        ];
    }

    wp_send_json_success(['messages' => $out]);
});

add_action('wp_ajax_cts_cc_pro_chat_send', function () {
    cts_cc_pro_require_owner();
    global $wpdb;
    $table = $wpdb->prefix . 'cts_pro_chat_messages';

    $agent_id = absint($_POST['agent_id'] ?? 0);
    if (!$agent_id) wp_send_json_error(['message' => 'Missing agent']);

    $type = 'text';
    $msg = sanitize_textarea_field($_POST['message'] ?? '');

    // File upload support (image/pdf)
    if (!empty($_FILES['chat_file'])) {
        $file = $_FILES['chat_file'];
        $allowed = ['image/jpeg', 'image/png', 'application/pdf', 'audio/webm', 'audio/wav'];

        if (in_array($file['type'], $allowed, true)) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $uploaded = wp_handle_upload($file, ['test_form' => false]);
            if (!empty($uploaded['url'])) {
                $msg = esc_url_raw($uploaded['url']);
                if (strpos($file['type'], 'image/') === 0) $type = 'image';
                elseif (strpos($file['type'], 'audio/') === 0) $type = 'audio';
                else $type = 'file';
            }
        }
    }

    if (!$msg) wp_send_json_error(['message' => 'Empty message']);

    $wpdb->insert($table, [
        'sender_id' => get_current_user_id(),
        'receiver_id' => $agent_id,
        'message' => $msg,
        'type' => $type,
        'status' => 'sent',
        'created_at' => current_time('mysql')
    ]);

    wp_send_json_success(['message' => 'Sent']);
});

/* --------------------------------------------------------------------------
   6) FRONTEND RENDERER: /command-center/
   -------------------------------------------------------------------------- */

add_action('template_redirect', function () {

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    if (strpos($uri, '/command-center/') === false) return;

    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        wp_die('Access Denied');
    }

    $nonce = wp_create_nonce('cts_cc_pro_nonce');
    $settings = get_option('cts_pro_settings', []);
    if (!is_array($settings)) $settings = [];

    $quotes = cts_cc_pro_get_all_quotes();
    $counts = cts_cc_pro_counts($quotes);

    // Metrics
    $pipeline = 0.0;
    $confirmed = 0;
    foreach ($quotes as $q) {
        $s = $q['status'] ?? 'pending';
        if ($s === 'confirmed' || $s === 'paid_full') {
            $pipeline += (float)($q['total'] ?? 0);
            $confirmed++;
        }
    }

    // Invoices list (latest 200)
    $inv_posts = get_posts([
        'post_type' => 'cts_pro_invoice',
        'numberposts' => 200,
        'orderby' => 'date',
        'order' => 'DESC'
    ]);

    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Safari Command Center</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" id="dashicons-css" href="<?php echo esc_url(includes_url('css/dashicons.min.css')); ?>" media="all" />
  <style>
    :root {
      --slate:#0f172a; --gold:#b48e43; --bg:#f8fafc; --white:#fff; --border:#e2e8f0;
      --text:#334155; --muted:#64748b; --soft:#f1f5f9;
      --greenbg:#dcfce7; --greentx:#166534;
      --ybg:#fef9c3; --ytx:#854d0e;
      --rbg:#fee2e2; --rtx:#991b1b;
    }
    * { box-sizing:border-box; }
    body { margin:0; font-family:'Inter',sans-serif; background:var(--bg); color:var(--text); height:100vh; overflow:hidden; display:flex; flex-direction:column; }
    
    /* Responsive Layout */
    @media (min-width: 900px) {
        body { flex-direction: row; }
        .mobile-header { display:none !important; }
        .sidebar { position:relative; transform:none !important; height:100% !important; width:260px !important; }
    }

    /* Mobile Header */
    .mobile-header { height:60px; background:var(--slate); color:#fff; display:flex; align-items:center; justify-content:space-between; padding:0 20px; flex-shrink:0; z-index:1001; }
    .burger { font-size:24px; cursor:pointer; }
    
    /* Overlay for mobile */
    .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; }
    .overlay.active { display:block; }
    
    /* Sidebar */
    .sidebar { width:260px; background:var(--slate); color:var(--white); display:flex; flex-direction:column; flex-shrink:0; position:fixed; top:60px; bottom:0; left:0; transform:translateX(-100%); transition:transform 0.3s ease; z-index:1000; }
    .sidebar.open { transform:translateX(0); }
    .logo-area { padding:24px; border-bottom:1px solid rgba(255,255,255,.1); font-weight:900; text-transform:uppercase; color:var(--gold); letter-spacing:1px; }
    .nav-links { flex:1; padding:14px 0; overflow-y:auto; }
    .nav-item { padding:13px 20px; cursor:pointer; display:flex; gap:10px; align-items:center; color:#94a3b8; transition:.2s; font-size:14px; user-select:none; }
    .nav-item:hover, .nav-item.active { background:rgba(255,255,255,.06); color:#fff; border-left:3px solid var(--gold); }
    .nav-item small { margin-left:auto; background:rgba(255,255,255,.12); padding:2px 8px; border-radius:999px; font-weight:800; font-size:11px; color:#fff; }

    /* Main Content */
    .main { flex:1; display:flex; flex-direction:column; min-width:0; background:var(--bg); position:relative; height:100%; }
    .header { height:60px; background:var(--white); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:0 26px; }
    .content { flex:1; overflow-y:auto; padding:26px; -webkit-overflow-scrolling: touch; }

    /* Tabs & Views */
    .tab-view { display:none; animation:fadein .25s; }
    .tab-view.active { display:block; }
    @keyframes fadein { from{opacity:0;transform:translateY(5px)} to{opacity:1;transform:translateY(0)} }

    /* Cards */
    .card { background:var(--white); border:1px solid var(--border); border-radius:10px; padding:18px; margin-bottom:16px; box-shadow:0 2px 6px rgba(0,0,0,.03); }
    
    /* Metrics */
    .metrics-row { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; }
    .metric { border-left:4px solid var(--gold); }
    .metric .big { font-size:24px; font-weight:900; margin-top:6px; color:var(--slate); }
    
    /* Tables */
    .c-table { width:100%; border-collapse:collapse; font-size:13px; min-width:600px; }
    .c-table th { text-align:left; padding:12px; background:var(--soft); color:var(--muted); font-weight:800; text-transform:uppercase; font-size:11px; border-bottom:1px solid var(--border); }
    .c-table td { padding:12px; border-bottom:1px solid var(--border); vertical-align:top; }
    
    /* Buttons */
    .btn { padding:9px 14px; border-radius:8px; border:1px solid var(--border); background:var(--white); cursor:pointer; font-size:12px; font-weight:800; }
    .btn-primary { background:var(--gold); color:#fff; border:none; }
    .btn:hover { opacity:0.9; }

    /* Utility */
    .row { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .input, .select { width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; }
    .grid2 { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:12px; }
    .grid3 { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; }
    .muted { color:var(--muted); font-size:12px; }
    .badge { padding:3px 10px; border-radius:999px; font-size:11px; font-weight:900; text-transform:uppercase; }
    .bg-green { background:var(--greenbg); color:var(--greentx); }
    .bg-yellow { background:var(--ybg); color:var(--ytx); }
    
    /* Responsive Fixes */
    @media (max-width: 900px) {
        .metrics-row { grid-template-columns: 1fr; }
        .grid3 { grid-template-columns: 1fr; }
        .header { display:none; }
        .content { padding: 16px; }
    }
    
    /* Modals */
    .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:999; align-items:center; justify-content:center; padding:18px; }
    .modal.open { display:flex; }
    .modal .box { background:#fff; border-radius:14px; width:520px; max-width:100%; padding:18px; box-shadow:0 20px 60px rgba(0,0,0,.25); max-height:90vh; overflow-y:auto; }
    
    /* Quote Builder */
    #qb_child_ages_box { margin-top:10px; }
    .btn-danger { background:#ef4444; color:white; border:none; }
  </style>
</head>
<body>

<div class="mobile-header">
    <div style="font-weight:900; text-transform:uppercase; color:var(--gold);">Safari Command</div>
    <div class="burger" onclick="toggleSidebar()"><span class="dashicons dashicons-menu"></span></div>
</div>
<div class="overlay" onclick="toggleSidebar()"></div>

<div class="sidebar">
  <div class="logo-area">Safari Command</div>
  <div class="nav-links" id="cc-nav">
    <div class="nav-item active" data-tab="dash" data-title="Dashboard"><span class="dashicons dashicons-dashboard"></span> Dashboard</div>
    <div class="nav-item" data-tab="qb" data-title="Quote Builder"><span class="dashicons dashicons-edit"></span> Quote Builder</div>
    <div class="nav-item" data-tab="bookings" data-title="Safari Bookings"><span class="dashicons dashicons-calendar-alt"></span> Bookings <small id="navBookings"><?php echo (int)count($quotes); ?></small></div>
    <div class="nav-item" data-tab="invoices" data-title="Invoices"><span class="dashicons dashicons-media-spreadsheet"></span> Invoices <small id="navInvoices"><?php echo (int)count($inv_posts); ?></small></div>
    <div class="nav-item" data-tab="agents" data-title="Agents"><span class="dashicons dashicons-groups"></span> Agents</div>
    <div class="nav-item" data-tab="leads" data-title="Leads"><span class="dashicons dashicons-megaphone"></span> Leads</div>
    <div class="nav-item" data-tab="content" data-title="Content Library"><span class="dashicons dashicons-book"></span> Content</div>
    <div class="nav-item" data-tab="support" data-title="Support Chat"><span class="dashicons dashicons-whatsapp"></span> Support</div>
    <div class="nav-item" data-tab="settings" data-title="Settings"><span class="dashicons dashicons-admin-settings"></span> Settings</div>
  </div>
</div>

<div class="main">
  <div class="header">
    <h3 id="page-title">Dashboard</h3>
    <a class="btn" href="<?php echo esc_url(home_url('/')); ?>">Exit</a>
  </div>

  <div class="content">

    <div id="dash" class="tab-view active">
      <div class="metrics-row">
        <div class="card metric">
          <div class="muted">Pipeline Value</div>
          <div class="big">$<?php echo number_format($pipeline); ?></div>
        </div>
        <div class="card metric">
          <div class="muted">Confirmed Safaris</div>
          <div class="big"><?php echo (int)$confirmed; ?></div>
        </div>
        <div class="card metric">
          <div class="muted">Total Quotes</div>
          <div class="big"><?php echo (int)count($quotes); ?></div>
        </div>
      </div>
    </div>

    <div id="qb" class="tab-view">
      <div class="card" style="max-width:980px;margin:0 auto;">
        <div class="row" style="justify-content:space-between;">
          <div>
            <h3 style="margin:0;">New Safari Quote</h3>
            <div class="muted">Advanced Calculator: Seasons, Park Fees, Vehicles</div>
          </div>
          <div class="row">
            <button class="btn" type="button" onclick="CC_QB.addDay()">+ Add Day</button>
            <button class="btn btn-primary" type="button" onclick="CC_QB.calculate()">Calculate</button>
            <button class="btn btn-primary" type="button" onclick="CC_QB.save()">Save Quote</button>
          </div>
        </div>

        <div class="grid3" style="margin-top:12px;">
          <div>
            <label class="muted">Target (Agent/Direct)</label>
            <select id="qb_target" class="select"></select>
          </div>
          <div>
            <label class="muted">Tour (optional)</label>
            <select id="qb_tour" class="select"></select>
          </div>
          <div>
            <label class="muted">Travel Date</label>
            <input id="qb_date" class="input" type="date">
          </div>
        </div>

        <div class="grid3" style="margin-top:12px;">
          <div>
            <label class="muted">Client Name / Title</label>
            <input id="qb_client" class="input" placeholder="e.g. Smith Family - 7 Day Migration">
          </div>
          <div>
            <label class="muted">Adults</label>
            <input id="qb_adults" class="input" type="number" value="2" min="1">
          </div>
          <div>
            <label class="muted">Children</label>
            <input id="qb_kids" class="input" type="number" value="0" min="0">
          </div>
        </div>
        
        <div id="qb_child_ages_box" style="display:none; margin-top:10px;">
             <label class="muted">Child Ages (comma separated)</label>
             <input id="qb_child_ages" class="input" placeholder="e.g. 5, 8">
        </div>

        <div class="grid2" style="margin-top:12px;">
          <div>
            <label class="muted">Vehicle</label>
            <select id="qb_vehicle" class="select"></select>
            <small id="qb_veh_cost" class="muted"></small>
          </div>
          <div>
             <label class="muted">Markup %</label>
             <input id="qb_markup" class="input" type="number" value="15" step="0.5">
          </div>
        </div>
        
        <div style="background:#f1f5f9; padding:10px; border-radius:6px; margin:15px 0;">
            <label class="muted">Rooming Calculation</label>
            <div id="qb_rooming" style="font-weight:bold;">-</div>
        </div>

        <div class="card" style="margin-top:14px;background:#fbfdff;">
          <h3 style="margin:0 0 10px 0;">Itinerary Matrix</h3>
          <div id="qb_days"></div>
        </div>

        <div class="card" style="margin-top:14px;background:#fffdf8;">
          <h3 style="margin:0 0 10px 0;">Cost Breakdown</h3>
          <div class="grid3">
            <div><div class="muted">Total (Net)</div><div style="font-weight:900;font-size:18px" id="qb_out_net">$0</div></div>
            <div><div class="muted">Total (Sell)</div><div style="font-weight:900;font-size:18px; color:var(--gold);" id="qb_out_total">$0</div></div>
            <div><div class="muted">Per Person</div><div style="font-weight:900;font-size:18px" id="qb_out_pp">$0</div></div>
          </div>
          <div class="grid3" style="margin-top:10px; border-top:1px dashed #ddd; padding-top:10px;">
              <div><small>Accommodation: <span id="br_acc">$0</span></small></div>
              <div><small>Park Fees: <span id="br_park">$0</span></small></div>
              <div><small>Transport: <span id="br_trans">$0</span></small></div>
          </div>
        </div>
      </div>
    </div>

    <div id="bookings" class="tab-view"><div class="card"><h3>Bookings</h3><p>Load bookings...</p></div></div>
    <div id="invoices" class="tab-view"><div class="card"><h3>Invoices</h3><p>Load invoices...</p></div></div>
    <div id="agents" class="tab-view"><div class="card"><h3>Agents</h3><p>Load agents...</p></div></div>
    <div id="leads" class="tab-view"><div class="card"><h3>Leads</h3><p>Load leads...</p></div></div>
    <div id="content" class="tab-view"><div class="card"><h3>Content</h3><p>Load content...</p></div></div>
    <div id="support" class="tab-view"><div class="card"><h3>Support</h3><p>Load chat...</p></div></div>
    <div id="settings" class="tab-view"><div class="card"><h3>Settings</h3><p>Load settings...</p></div></div>

  </div>
</div>

<script>
/* --------------------------------------------------------------------------
   JS CORE
   -------------------------------------------------------------------------- */
const CC = {
  ajax: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
  nonce: "<?php echo esc_js($nonce); ?>",
  activeTab: "dash",
  lists: {tours:[],vehicles:[],activities:[],hotels:[],destinations:[],targets:[]}
};

const UI = {
  open(id){ const m=document.getElementById(id); if(m){m.classList.add('open');} },
  close(id){ const m=document.getElementById(id); if(m){m.classList.remove('open');} },
  money(v){ const n = Number(v||0); return '$' + n.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}); },
  esc(s){ return (s??'').toString().replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
};

function toggleSidebar(){
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.overlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function postRouter(payload){
  const fd = new FormData();
  fd.append('action','cts_cc_pro_router');
  fd.append('nonce', CC.nonce);
  Object.keys(payload||{}).forEach(k=>fd.append(k,payload[k]));
  return fetch(CC.ajax, {method:'POST', body:fd}).then(r=>r.json());
}

(function tabSwitch(){
  const nav = document.getElementById('cc-nav');
  const titleEl = document.getElementById('page-title');

  function openTab(tabId, navEl){
    tabId=(tabId||'').trim();
    const panel=document.getElementById(tabId);
    if(!panel) return;

    document.querySelectorAll('.tab-view.active').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.nav-item.active').forEach(n=>n.classList.remove('active'));
    panel.classList.add('active');
    navEl.classList.add('active');
    titleEl.textContent = navEl.getAttribute('data-title') || '';
    CC.activeTab = tabId;

    if(tabId==='qb') CC_QB.bootstrap();
    if(window.innerWidth < 900) toggleSidebar();
  }

  nav.addEventListener('click', function(e){
    const item = e.target.closest('.nav-item');
    if(!item) return;
    e.preventDefault();
    openTab(item.getAttribute('data-tab'), item);
  });
})();

/* --------------------------------------------------------------------------
   QUOTE BUILDER (ADVANCED LOGIC FROM SEC 36)
   -------------------------------------------------------------------------- */
const CC_QB = {
  booted:false,
  rows: [],
  
  bootstrap(){
    if(this.booted) return;
    postRouter({req:'qb_bootstrap'}).then(res=>{
      if(!res.success){ alert(res.data?.message||'Error'); return; }
      this.lists = res.data.data || {};
      this.booted = true;
      this.renderInputs();
      this.addDay(); // Start with Day 1
    });
  },

  renderInputs(){
      const selTour = document.getElementById('qb_tour');
      const selVeh  = document.getElementById('qb_vehicle');
      const selTarget = document.getElementById('qb_target');

      selTour.innerHTML = `<option value="0">Custom (No Template)</option>` + (this.lists.tours||[]).map(x=>`<option value="${x.id}">${UI.esc(x.name)}</option>`).join('');
      selVeh.innerHTML  = `<option value="0">Select Vehicle</option>` + (this.lists.vehicles||[]).map(x=>`<option value="${x.id}">${UI.esc(x.name)}</option>`).join('');
      selTarget.innerHTML = `<option value="0">Select User</option>` + (this.lists.targets||[]).map(x=>`<option value="${x.id}">${UI.esc(x.name)} (${UI.esc(x.type)})</option>`).join('');
      
      // Bind Events for Real-time Calc
      ['qb_adults','qb_kids','qb_vehicle','qb_markup'].forEach(id => {
          document.getElementById(id).addEventListener('change', ()=>this.calculate());
      });
      
      // Show child ages if kids > 0
      document.getElementById('qb_kids').addEventListener('change', function(){
          document.getElementById('qb_child_ages_box').style.display = this.value > 0 ? 'block' : 'none';
      });
  },

  addDay(){
    this.rows.push({dest:0, hotel:0, activities:[], cost:0, dropoff:'', meal:'FB'});
    this.renderDays();
  },

  renderDays(){
    const wrap = document.getElementById('qb_days');
    wrap.innerHTML = '';
    
    // Options
    const destOpts = `<option value="0">Select Dest</option>` + (this.lists.destinations||[]).map(d=>`<option value="${d.id}">${UI.esc(d.name)}</option>`).join('');
    const hotelOpts = `<option value="0">Select Hotel</option>` + (Object.values(this.lists.hotels||{}).map(h=>`<option value="${h.id}">${UI.esc(h.name)}</option>`).join(''));

    this.rows.forEach((r, idx)=>{
      const box = document.createElement('div');
      box.className = 'card';
      box.style.margin = '10px 0';
      box.style.border = '1px dashed #cbd5e1';
      box.innerHTML = `
        <div class="row" style="justify-content:space-between; margin-bottom:10px;">
          <div style="font-weight:800;">Day ${idx+1}</div>
          <button class="btn btn-danger" style="padding:4px 8px; font-size:10px;" onclick="CC_QB.remove(${idx})">Remove</button>
        </div>
        <div class="grid2">
          <div><label>Destination</label><select class="select" data-k="dest" data-i="${idx}">${destOpts}</select></div>
          <div><label>Accommodation</label><select class="select" data-k="hotel" data-i="${idx}">${hotelOpts}</select></div>
        </div>
        <div class="grid2" style="margin-top:10px;">
          <div><label>Meal Plan</label><select class="select" data-k="meal" data-i="${idx}"><option value="FB">FB</option><option value="HB">HB</option><option value="BB">BB</option></select></div>
          <div><label>Extra Cost ($)</label><input class="input" type="number" data-k="cost" data-i="${idx}" value="${r.cost}"></div>
        </div>
      `;
      wrap.appendChild(box);
      
      // Set values
      box.querySelector('[data-k="dest"]').value = r.dest;
      box.querySelector('[data-k="hotel"]').value = r.hotel;
      box.querySelector('[data-k="meal"]').value = r.meal;
      
      // Bind changes
      box.querySelectorAll('select, input').forEach(el => el.addEventListener('change', ()=>this.syncFromUI()));
    });
    this.calculate(); // Auto-calc on render
  },

  syncFromUI(){
      document.querySelectorAll('#qb_days [data-k]').forEach(el => {
          const i = parseInt(el.dataset.i);
          const k = el.dataset.k;
          if (!isNaN(i) && this.rows[i]) {
              this.rows[i][k] = el.value;
          }
      });
      this.calculate();
  },
  
  remove(i){
      if (confirm('Remove this day?')) {
          this.rows.splice(i,1);
          this.renderDays();
      }
  },

  calculate(){
      // 1. Get Inputs
      const adults = parseInt(document.getElementById('qb_adults').value)||1;
      const kids = parseInt(document.getElementById('qb_kids').value)||0;
      const vehId = document.getElementById('qb_vehicle').value;
      const markup = parseFloat(document.getElementById('qb_markup').value)||0;
      
      let accTotal = 0, parkTotal = 0, transTotal = 0, extras = 0;

      // 2. Transport Logic
      if(vehId && vehId != '0'){
          const v = this.lists.vehicles.find(v=>v.id==vehId);
          // Use the vehicle rate structure
          let rate = 150; // Default
          if (v && v.rates) {
              // Try high season rate first
              if (v.rates.high && v.rates.high.rate_usd) {
                  rate = parseFloat(v.rates.high.rate_usd);
              } else if (v.rates.peak && v.rates.peak.rate_usd) {
                  rate = parseFloat(v.rates.peak.rate_usd);
              }
          }
          transTotal = rate * (this.rows.length); // Days count
          document.getElementById('qb_veh_cost').textContent = `$${rate}/day`;
      }

      // 3. Loop Rows
      this.rows.forEach(r => {
          extras += parseFloat(r.cost)||0;
          
          // Destination Park Fees
          if(r.dest != '0'){
             const d = this.lists.destinations.find(x=>x.id==r.dest);
             if(d && d.fees && d.fees.high){
                 parkTotal += (parseFloat(d.fees.high.adult)*adults) + (parseFloat(d.fees.high.child)*kids);
             }
          }

          // Accommodation
          if(r.hotel != '0'){
              const h = this.lists.hotels[r.hotel];
              if(h && h.rates){
                  let pps = 0;
                  // Try to get peak rate
                  if (h.rates.peak && h.rates.peak.pps) {
                      pps = parseFloat(h.rates.peak.pps);
                  } else if (h.rates.high && h.rates.high.pps) {
                      pps = parseFloat(h.rates.high.pps);
                  }
                  accTotal += (pps * adults) + (pps * 0.5 * kids); // Kids 50%
              }
          }
      });

      const net = accTotal + parkTotal + transTotal + extras;
      const total = net * (1 + (markup/100));
      const pax = adults + kids;
      const pp = pax > 0 ? total / pax : 0;

      // 4. Update UI
      document.getElementById('qb_out_net').textContent = UI.money(net);
      document.getElementById('qb_out_total').textContent = UI.money(total);
      document.getElementById('qb_out_pp').textContent = UI.money(pp);

      document.getElementById('br_acc').textContent = UI.money(accTotal);
      document.getElementById('br_park').textContent = UI.money(parkTotal);
      document.getElementById('br_trans').textContent = UI.money(transTotal);
      
      // Rooming calculation
      const roomingText = `${adults} Adults, ${kids} Children`;
      document.getElementById('qb_rooming').textContent = roomingText;
      
      // Store for save
      this.calculatedData = { net, total, pp_adult:pp, pp_child:pp, vehicles_used: vehId?1:0 };
  },

  save(){
      const target = document.getElementById('qb_target').value;
      if(!target || target=='0'){ alert('Select a Target User'); return; }

      const clientName = document.getElementById('qb_client').value;
      if(!clientName){ alert('Enter Client Name'); return; }

      const travelDate = document.getElementById('qb_date').value;
      if(!travelDate){ alert('Select Travel Date'); return; }

      const payload = {
          req: 'save_quote',
          target_uid: target,
          client_name: clientName,
          tour_title: clientName,
          tour_id: document.getElementById('qb_tour').value,
          date: travelDate,
          adults: document.getElementById('qb_adults').value,
          kids: document.getElementById('qb_kids').value,
          child_ages: document.getElementById('qb_child_ages').value,
          vehicle_id: document.getElementById('qb_vehicle').value,
          rows: JSON.stringify(this.rows),
          net: this.calculatedData.net,
          markup: document.getElementById('qb_markup').value,
          total: this.calculatedData.total,
          pp_adult: this.calculatedData.pp_adult,
          pp_child: this.calculatedData.pp_child,
          rooming: document.getElementById('qb_rooming').textContent
      };

      postRouter(payload).then(res=>{
          if(res.success){
              alert('Quote Saved! PDF will open in new tab.');
              if(res.data.link) window.open(res.data.link, '_blank');
              // Don't reload - just reset form
              this.rows = [];
              this.renderDays();
              document.getElementById('qb_client').value = '';
              document.getElementById('qb_date').value = '';
          } else {
              alert('Error: ' + (res.data?.message || 'Unknown error'));
          }
      }).catch(err=>{
          alert('Network error: ' + err.message);
      });
  }
};
</script>
</body>
</html>
<?php
    exit;
});
