<?php
/**
 * Template Name: Accommodation Archive
 * Description: Displays a filterable grid of all lodges/camps.
 * * LOGIC:
 * 1. Checks if a page with slug 'accommodations' exists.
 * 2. If yes, uses that page's Featured Image as the Hero Background.
 * 3. Uses that page's Title as the Hero Title.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Security Check
get_header(); 

// --- 1. SETTINGS & COLORS ---
$opts = get_option('cts_settings');
$brand_color = $opts['primary_color'] ?? '#846429';

// --- 2. DYNAMIC HERO LOGIC ---
// Default Fallback
$bg_img = CTS_PLUGIN_URL . 'assets/images/safari-default.jpg'; 
$hero_title = 'Safari Lodges & Camps';

// Check if a page named 'accommodations' exists to grab its image/title
$page = get_page_by_path('accommodations');
if (!$page) $page = get_page_by_path('accommodation'); // Try singular

if ($page) {
    $hero_title = $page->post_title;
    if (has_post_thumbnail($page->ID)) {
        $bg_img = get_the_post_thumbnail_url($page->ID, 'full');
    }
}
?>

<style>
    /* HERO SECTION */
    .cts-arch-hero {
        height: 400px;
        background: url('<?php echo esc_url($bg_img); ?>') no-repeat center center/cover;
        position: relative;
        display: flex; align-items: center; justify-content: center;
        margin-top: -20px; /* Pull up behind transparent headers if needed */
    }
    .cts-arch-overlay { 
        position: absolute; top:0; left:0; width:100%; height:100%; 
        background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,0,0,0.6)); 
    }
    .cts-arch-title { 
        position: relative; z-index: 2; color: #fff; 
        font-size: 48px; font-weight: 800; text-transform: uppercase; 
        letter-spacing: 2px; text-shadow: 0 4px 10px rgba(0,0,0,0.4);
        text-align: center;
    }

    /* MAIN LAYOUT */
    .cts-wrap { max-width: 1200px; margin: 60px auto; padding: 0 20px; }

    /* TABS NAV */
    .cts-tabs-nav { 
        display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 40px; 
    }
    .cts-tab-btn {
        padding: 12px 30px; border: 1px solid #e0e0e0; background: #fff; 
        color: #555; font-size: 13px; font-weight: 700; text-transform: uppercase; 
        cursor: pointer; border-radius: 50px; transition: 0.3s;
    }
    .cts-tab-btn:hover, .cts-tab-btn.active { 
        background: <?php echo $brand_color; ?>; 
        color: #fff; border-color: <?php echo $brand_color; ?>; 
        transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    /* GRID SYSTEM */
    .cts-hotel-grid {
        display: none; /* Hidden until activated */
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px;
        animation: fadeInUp 0.5s ease-out;
    }
    .cts-hotel-grid.active { display: grid; }

    /* CARD DESIGN */
    .cts-hotel-card {
        background: #fff; border-radius: 10px; overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: 0.3s;
        text-decoration: none; display: flex; flex-direction: column;
        border: 1px solid #f0f0f0; height: 100%;
    }
    .cts-hotel-card:hover { transform: translateY(-7px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }

    .cts-hotel-img-wrap { height: 220px; width: 100%; position: relative; overflow: hidden; }
    .cts-hotel-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-hotel-card:hover .cts-hotel-img { transform: scale(1.1); }

    .cts-hotel-body { padding: 25px; flex-grow: 1; display: flex; flex-direction: column; text-align: center; }
    .cts-hotel-name { margin: 0 0 10px 0; font-size: 20px; color: #2c3e50; font-weight: 700; line-height: 1.3; }
    .cts-hotel-meta { font-size: 11px; color: #888; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 15px; }
    
    .cts-hotel-btn { 
        margin-top: auto; align-self: center;
        padding: 10px 30px; border: 1px solid <?php echo $brand_color; ?>; 
        color: <?php echo $brand_color; ?>; border-radius: 50px; 
        font-size: 12px; font-weight: bold; text-transform: uppercase; transition: 0.3s;
    }
    .cts-hotel-card:hover .cts-hotel-btn { background: <?php echo $brand_color; ?>; color: #fff; }

    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @media(max-width: 768px) { .cts-arch-title { font-size: 32px; } }
</style>

<div class="cts-arch-hero">
    <div class="cts-arch-overlay"></div>
    <h1 class="cts-arch-title"><?php echo esc_html($hero_title); ?></h1>
</div>

<div class="cts-wrap">
    
    <?php 
    // 1. Get All Destinations that have hotels
    $destinations = get_terms([
        'taxonomy' => 'destination',
        'hide_empty' => true,
        'orderby' => 'name',
        'order' => 'ASC'
    ]);
    ?>

    <div class="cts-tabs-nav">
        <button class="cts-tab-btn active" onclick="ctsOpenTab(event, 'all')">All Locations</button>
        <?php foreach ($destinations as $dest): ?>
            <button class="cts-tab-btn" onclick="ctsOpenTab(event, 'dest-<?php echo $dest->term_id; ?>')">
                <?php echo esc_html($dest->name); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div id="all" class="cts-hotel-grid active">
        <?php 
        $all_hotels = new WP_Query(['post_type'=>'accommodation', 'posts_per_page'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
        if($all_hotels->have_posts()): while($all_hotels->have_posts()): $all_hotels->the_post(); 
            cts_render_hotel_card($brand_color);
        endwhile; endif; wp_reset_postdata(); 
        ?>
    </div>

    <?php foreach ($destinations as $dest): ?>
    <div id="dest-<?php echo $dest->term_id; ?>" class="cts-hotel-grid">
        <?php 
        $hotels = new WP_Query([
            'post_type' => 'accommodation',
            'posts_per_page' => -1,
            'tax_query' => [[ 'taxonomy' => 'destination', 'field' => 'term_id', 'terms' => $dest->term_id ]]
        ]);
        if($hotels->have_posts()): while($hotels->have_posts()): $hotels->the_post(); 
            cts_render_hotel_card($brand_color);
        endwhile; else: echo '<p style="text-align:center; width:100%; color:#999;">No hotels found in this location.</p>'; endif; 
        wp_reset_postdata(); 
        ?>
    </div>
    <?php endforeach; ?>

</div>

<script>
function ctsOpenTab(evt, tabId) {
    // Hide all grids
    var grids = document.getElementsByClassName("cts-hotel-grid");
    for (var i = 0; i < grids.length; i++) { grids[i].classList.remove("active"); }
    
    // Deactivate buttons
    var btns = document.getElementsByClassName("cts-tab-btn");
    for (var i = 0; i < btns.length; i++) { btns[i].classList.remove("active"); }

    // Show target & Activate button
    document.getElementById(tabId).classList.add("active");
    evt.currentTarget.classList.add("active");
}
</script>

<?php 
get_footer(); 

// --- HELPER FUNCTION TO RENDER CARDS ---
// This keeps the loop clean and reusable
function cts_render_hotel_card($brand_color) {
    // 1. Get Featured Image (Fallback to placeholder if missing)
    $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url(get_the_ID(), 'medium_large') : 'https://via.placeholder.com/600x400?text=Safari+Lodge';
    
    // 2. Get Tier (Luxury, Midrange, etc.)
    $tiers = wp_get_post_terms(get_the_ID(), 'accommodation_tier', ['fields'=>'names']);
    $tier = !empty($tiers) ? $tiers[0] : 'Safari Lodge';
    
    // 3. Get Destination Name
    $dests = wp_get_post_terms(get_the_ID(), 'destination', ['fields'=>'names']);
    $dest_name = !empty($dests) ? $dests[0] : '';
    ?>
    <a href="<?php the_permalink(); ?>" class="cts-hotel-card">
        <div class="cts-hotel-img-wrap">
            <img src="<?php echo esc_url($img_url); ?>" class="cts-hotel-img" alt="<?php the_title(); ?>">
        </div>
        <div class="cts-hotel-body">
            <div class="cts-hotel-meta">
                <span style="color:<?php echo $brand_color; ?>"><?php echo esc_html($dest_name); ?></span> • <?php echo esc_html($tier); ?>
            </div>
            <h3 class="cts-hotel-name"><?php the_title(); ?></h3>
            <span class="cts-hotel-btn">View Lodge</span>
        </div>
    </a>
    <?php
}
?>