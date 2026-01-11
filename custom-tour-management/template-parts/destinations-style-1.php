<?php 
// Destinations Style 1 - Circle Grid (6 in a Row)
if ( ! defined( 'ABSPATH' ) ) { exit; }

// 1. Recover Args
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }

// 2. Setup Variables
$title    = $args['title'] ?? 'Top Destinations';
$subtitle = $args['subtitle'] ?? 'Where To Go';
$limit    = $args['limit'] ?? 6; // Default to 6 items
$col      = $args['columns'] ?? 6; // Default to 6 columns (One Row)
$brand    = $args['brandColor'] ?? '#846429';
$sec      = $args['secColor'] ?? '#2c3e50';

// 3. Query
$terms = get_terms([
    'taxonomy'   => 'destination',
    'hide_empty' => true,
    'number'     => $limit,
    'orderby'    => $args['orderby'] ?? 'count',
    'order'      => $args['order'] ?? 'DESC'
]);
?>

<style>
    .cts-dest-section { padding: 60px 20px; background: #fff; }
    
    .cts-dest-header { text-align: center; margin-bottom: 40px; }
    .cts-dest-header h2 { color: <?php echo $sec; ?>; font-size: 32px; margin: 0; }
    .cts-dest-header span { color: <?php echo $brand; ?>; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; font-size: 12px; }
    
    /* THE GRID LAYOUT */
    .cts-dest-grid { 
        display: grid; 
        /* Dynamic columns based on settings (Defaults to 6) */
        grid-template-columns: repeat(<?php echo $col; ?>, 1fr); 
        gap: 20px; 
        max-width: 1400px; /* Made wider to fit 6 items comfortably */
        margin: 0 auto;
    }
    
    .cts-dest-item { 
        position: relative; 
        border-radius: 50%; 
        overflow: hidden; 
        aspect-ratio: 1/1; /* Keeps them perfectly circular */
        text-align: center; 
        box-shadow: 0 5px 15px rgba(0,0,0,0.1); 
        transition: 0.3s; 
    }
    .cts-dest-item:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
    
    .cts-dest-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-dest-item:hover .cts-dest-img { transform: scale(1.1); }
    
    .cts-dest-overlay { 
        position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
        background: linear-gradient(to top, rgba(0,0,0,0.7), transparent); 
        display: flex; flex-direction: column; justify-content: flex-end; padding: 15px; 
        color: #fff; box-sizing: border-box; 
    }
    .cts-dest-title { font-size: 16px; font-weight: bold; margin: 0; color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5); }
    .cts-dest-count { font-size: 11px; opacity: 0.8; }

    /* RESPONSIVE: Break down gracefully on smaller screens */
    @media(max-width: 1024px) { .cts-dest-grid { grid-template-columns: repeat(3, 1fr); } } /* Tablet: 3 per row */
    @media(max-width: 600px) { .cts-dest-grid { grid-template-columns: repeat(2, 1fr); } }  /* Mobile: 2 per row */
</style>

<div class="cts-dest-section">
    <div class="cts-dest-header">
        <span><?php echo esc_html($subtitle); ?></span>
        <h2><?php echo esc_html($title); ?></h2>
    </div>

    <div class="cts-dest-grid">
        <?php if ( ! empty($terms) && ! is_wp_error($terms) ) : ?>
            <?php foreach ( $terms as $term ) : 
                $img_id = get_term_meta( $term->term_id, 'thumbnail_id', true ); 
                // Default placeholder if no image set
                $img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : 'https://via.placeholder.com/400x400.png?text=' . urlencode($term->name);
            ?>
            <a href="<?php echo esc_url( get_term_link( $term ) ); ?>" class="cts-dest-item">
                <img src="<?php echo esc_url($img_url); ?>" class="cts-dest-img" alt="<?php echo esc_attr($term->name); ?>">
                <div class="cts-dest-overlay">
                    <h3 class="cts-dest-title"><?php echo esc_html($term->name); ?></h3>
                    <span class="cts-dest-count"><?php echo $term->count; ?> Tours</span>
                </div>
            </a>
            <?php endforeach; ?>
        <?php else : ?>
            <p style="text-align:center; grid-column: 1/-1;">No destinations found. Please go to <strong>Safari Packages > Destinations</strong> and add images.</p>
        <?php endif; ?>
    </div>
</div>