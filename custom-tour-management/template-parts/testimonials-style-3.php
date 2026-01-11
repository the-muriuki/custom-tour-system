<?php 
// Style 3: Minimal Vertical List
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
?>

<style>
    .cts-test-list-wrap { max-width: 800px; margin: 0 auto; }
    .cts-list-item { 
        display: flex; gap: 20px; padding-bottom: 30px; margin-bottom: 30px; 
        border-bottom: 1px solid #eee; align-items: flex-start;
    }
    .cts-list-item:last-child { border: none; }
    
    .cts-list-img { width: 60px; height: 60px; border-radius: 4px; object-fit: cover; background: #eee; flex-shrink: 0; }
    
    .cts-list-content h4 { margin: 0 0 5px 0; color: #2c3e50; }
    .cts-list-content p { margin: 0; color: #666; line-height: 1.5; }
    .cts-list-date { font-size: 11px; color: #999; text-transform: uppercase; margin-top: 5px; display: block; }
</style>

<section style="padding: 60px 20px; background: #fff;">
    <div class="cts-test-list-wrap">
        <?php if(!empty($args['title'])): ?>
            <h3 style="border-left: 4px solid #846429; padding-left: 15px; margin-bottom: 40px; color:#2c3e50; text-transform:uppercase; letter-spacing:1px;">
                <?php echo esc_html($args['title']); ?>
            </h3>
        <?php endif; ?>

        <?php if(!empty($args['items'])): foreach($args['items'] as $item): 
            $img = !empty($item['image']['url']) ? $item['image']['url'] : 'https://www.gravatar.com/avatar/?d=mp';
        ?>
        <div class="cts-list-item">
            <img src="<?php echo esc_url($img); ?>" class="cts-list-img">
            <div class="cts-list-content">
                <h4><?php echo esc_html($item['name']); ?> <span style="font-weight:normal; font-size:12px; color:#888;">from <?php echo esc_html($item['location']); ?></span></h4>
                <p>"<?php echo esc_html($item['review']); ?>"</p>
                <span class="cts-list-date">Verified Traveler</span>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</section>