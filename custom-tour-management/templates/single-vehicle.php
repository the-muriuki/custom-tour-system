<?php
/**
 * Template Name: Single Vehicle (Tabbed)
 * Description: Tabbed details on Left, Sticky Sidebar on Right.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } 
get_header(); 

// 1. SETTINGS
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';
$sec_color   = $opts['secondary_color'] ?? '#2c3e50';
$phone = $opts['phone'] ?? '';
$email = $opts['email'] ?? '';
$clean_phone = preg_replace('/[^0-9]/', '', $phone);

// 2. GET DATA
$post_id = get_the_ID();
$capacity = get_post_meta($post_id, '_capacity', true);
$rates = get_post_meta($post_id, '_vehicle_season_data', true);
$img_url = get_the_post_thumbnail_url($post_id, 'full') ?: CTS_PLUGIN_URL . 'assets/images/vehicle-placeholder.jpg';

// Fetch New Meta Fields
$content_overview = get_post_meta($post_id, '_veh_overview', true) ?: get_the_content(); // Fallback to main content
$content_why      = get_post_meta($post_id, '_veh_why_choose', true);
$content_specs    = get_post_meta($post_id, '_veh_specs', true);
$content_ideal    = get_post_meta($post_id, '_veh_ideal', true);
$content_includes = get_post_meta($post_id, '_veh_includes', true);

// Build Tabs Array
$tabs = [
    'overview' => ['label' => 'Overview', 'icon' => 'dashicons-info', 'content' => $content_overview],
    'specs'    => ['label' => 'Specifications', 'icon' => 'dashicons-dashboard', 'content' => $content_specs],
    'why'      => ['label' => 'Why Choose It', 'icon' => 'dashicons-star-filled', 'content' => $content_why],
    'ideal'    => ['label' => 'Ideal For', 'icon' => 'dashicons-groups', 'content' => $content_ideal],
    'includes' => ['label' => 'What\'s Included', 'icon' => 'dashicons-yes', 'content' => $content_includes],
];
?>

<style>
    /* LAYOUT BASICS */
    .cts-veh-wrap { max-width: 1200px; margin: 40px auto; padding: 0 20px; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
    .cts-veh-grid { display: grid; grid-template-columns: 68% 30%; gap: 2%; align-items: start; }
    
    /* HEADER & IMAGE */
    .cts-veh-header { margin-bottom: 20px; }
    .cts-veh-title { font-size: 34px; color: <?php echo $sec_color; ?>; margin: 0 0 5px 0; font-weight: 800; }
    .cts-veh-meta { font-size: 14px; color: #777; display: flex; gap: 20px; align-items: center; }
    
    .cts-veh-img-box { position: relative; border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.08); margin-bottom: 30px; }
    .cts-veh-img { width: 100%; height: auto; display: block; }
    .cts-cap-badge { position: absolute; top: 15px; left: 15px; background: <?php echo $brand_color; ?>; color: #fff; padding: 5px 12px; border-radius: 4px; font-weight: bold; font-size: 11px; text-transform: uppercase; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }

    /* === TABS SYSTEM === */
    .cts-tabs-nav { display: flex; border-bottom: 2px solid #eee; margin-bottom: 25px; gap: 5px; flex-wrap: wrap; }
    .cts-tab-link { 
        padding: 12px 20px; 
        background: #f9f9f9; 
        cursor: pointer; 
        font-weight: 600; 
        color: #555; 
        border-radius: 5px 5px 0 0; 
        font-size: 14px; 
        transition: 0.2s;
        display: flex; align-items: center; gap: 8px;
    }
    .cts-tab-link:hover { background: #eee; color: #333; }
    .cts-tab-link.active { background: <?php echo $brand_color; ?>; color: #fff; }
    
    .cts-tab-content { display: none; animation: fadeIn 0.4s ease; line-height: 1.8; color: #444; font-size: 15px; }
    .cts-tab-content.active { display: block; }
    
    /* TABLE STYLING WITHIN TABS (Crucial for Specs) */
    .cts-tab-content table { width: 100%; border-collapse: collapse; margin: 15px 0; border: 1px solid #eee; }
    .cts-tab-content th { background: <?php echo $sec_color; ?>; color: #fff; padding: 10px; text-align: left; border: 1px solid #ddd; }
    .cts-tab-content td { padding: 10px; border: 1px solid #eee; }
    .cts-tab-content tr:nth-child(even) { background: #f9f9f9; }
    .cts-tab-content h3 { color: <?php echo $sec_color; ?>; border-bottom: 2px solid <?php echo $brand_color; ?>; padding-bottom: 10px; margin-top: 0; }

    /* SIDEBAR (Sticky & Scrollable) */
    .cts-sidebar { position: sticky; top: 20px; z-index: 10; }
    .cts-sidebar-card { 
        background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 5px 25px rgba(0,0,0,0.08); border: 1px solid #eee;
        max-height: 85vh; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #ddd #f9f9f9;
    }
    .cts-rate-head { font-size: 18px; font-weight: bold; color: <?php echo $sec_color; ?>; margin-bottom: 15px; display: block; border-bottom: 2px solid <?php echo $brand_color; ?>; padding-bottom: 10px; }
    .cts-rate-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px dashed #eee; font-size: 14px; }
    .cts-rate-price { font-weight: 800; color: <?php echo $sec_color; ?>; font-size: 16px; }
    
    /* BUTTONS */
    .cts-btn { display: block; padding: 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 13px; text-transform: uppercase; text-align: center; margin-top: 10px; }
    .btn-book { background: <?php echo $brand_color; ?>; color: #fff; }
    .btn-book:hover { background: <?php echo $sec_color; ?>; color: #fff; }
    .btn-whatsapp { background: #fff; color: #25D366; border: 2px solid #25D366; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-whatsapp:hover { background: #25D366; color: #fff; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    @media(max-width: 900px) { 
        .cts-veh-grid { grid-template-columns: 1fr; gap: 30px; } 
        .cts-sidebar { position: static; } 
        .cts-tabs-nav { flex-direction: column; gap: 0; }
        .cts-tab-link { border-radius: 0; border-bottom: 1px solid #ddd; }
    }
</style>

<div class="cts-veh-wrap">
    
    <div style="margin-bottom:20px; font-size:12px; color:#888; text-transform:uppercase;">
        <a href="<?php echo home_url(); ?>" style="color:#888; text-decoration:none;">Home</a> &raquo; 
        <span>Fleet</span> &raquo; 
        <span style="color:<?php echo $brand_color; ?>; font-weight:bold;"><?php the_title(); ?></span>
    </div>

    <div class="cts-veh-grid">
        
        <div class="cts-main-content">
            
            <div class="cts-veh-header">
                <h1 class="cts-veh-title"><?php the_title(); ?></h1>
                <div class="cts-veh-meta">
                    <span><span class="dashicons dashicons-groups"></span> <?php echo esc_html($capacity); ?> Pax</span>
                    <span><span class="dashicons dashicons-location-alt"></span> 4x4 Ready</span>
                    <span><span class="dashicons dashicons-admin-settings"></span> AC Available</span>
                </div>
            </div>

            <div class="cts-veh-img-box">
                <img src="<?php echo esc_url($img_url); ?>" class="cts-veh-img" alt="<?php the_title(); ?>">
                <div class="cts-cap-badge"><?php echo esc_html($capacity); ?> Seater</div>
            </div>

            <div class="cts-tabs-nav">
                <?php 
                $first = true;
                foreach($tabs as $key => $tab): 
                    if(empty(strip_tags($tab['content']))) continue; // Skip empty tabs
                ?>
                    <div class="cts-tab-link <?php echo $first ? 'active' : ''; ?>" onclick="openVehTab('<?php echo $key; ?>', this)">
                        <span class="dashicons <?php echo $tab['icon']; ?>"></span> <?php echo $tab['label']; ?>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>

            <?php 
            $first = true;
            foreach($tabs as $key => $tab): 
                if(empty(strip_tags($tab['content']))) continue; 
            ?>
                <div id="tab-<?php echo $key; ?>" class="cts-tab-content <?php echo $first ? 'active' : ''; ?>">
                    <?php echo wpautop($tab['content']); // Ensures paragraphs & shortcodes render ?>
                </div>
            <?php $first = false; endforeach; ?>

        </div>

        <div class="cts-sidebar">
            <div class="cts-sidebar-card">
                <span class="cts-rate-head">Daily Hire Rates</span>
                
                <?php if ( !empty($rates) && ( !empty($rates['high']['rate_usd']) || !empty($rates['mid']['rate_usd']) ) ) : ?>
                    <?php 
                    $seasons = [
                        'high' => ['label' => 'High Season', 'dates' => 'Jul-Oct, Dec-Mar'],
                        'mid'  => ['label' => 'Mid Season',  'dates' => 'Nov, Jun'],
                        'low'  => ['label' => 'Low Season',  'dates' => 'Apr, May']
                    ];
                    foreach($seasons as $key => $info): 
                        $rate = $rates[$key]['rate_usd'] ?? 0;
                        if(empty($rate)) continue; 
                    ?>
                    <div class="cts-rate-row">
                        <div>
                            <strong style="color:#555; display:block;"><?php echo $info['label']; ?></strong>
                            <span style="font-size:11px; color:#999;"><?php echo $info['dates']; ?></span>
                        </div>
                        <div>
                            <span class="cts-rate-price">$<?php echo number_format((float)$rate); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div style="background:#f0f8ff; padding:10px; font-size:11px; color:#555; margin:15px 0; border-radius:4px; border-left:3px solid #2c3e50;">
                        <strong>Note:</strong> Rates include driver & fuel. Park fees excluded.
                    </div>
                <?php else: ?>
                    <p style="color:#777; font-style:italic;">Contact us for rates.</p>
                <?php endif; ?>

                <a href="mailto:<?php echo esc_attr($email); ?>?subject=Inquiry: <?php the_title(); ?>" class="cts-btn btn-book">Request Quote</a>
                <a href="https://wa.me/<?php echo esc_attr($clean_phone); ?>?text=Inquiry: <?php the_title(); ?>" target="_blank" class="cts-btn btn-whatsapp"><span class="dashicons dashicons-whatsapp"></span> Chat on WhatsApp</a>
            </div>
        </div>

    </div>
</div>

<script>
function openVehTab(tabId, element) {
    // Hide all contents
    var contents = document.querySelectorAll('.cts-tab-content');
    contents.forEach(function(content) { content.classList.remove('active'); });
    
    // Remove active class from all tabs
    var tabs = document.querySelectorAll('.cts-tab-link');
    tabs.forEach(function(tab) { tab.classList.remove('active'); });
    
    // Activate selected
    document.getElementById('tab-' + tabId).classList.add('active');
    element.classList.add('active');
}
</script>

<?php get_footer(); ?>