<?php 
// Style 1: Clean Grid Layout
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
?>

<style>
    .cts-test-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
    .cts-test-card { 
        background: #fff; padding: 30px; border-radius: 12px; 
        box-shadow: 0 5px 20px rgba(0,0,0,0.05); text-align: left; 
        border: 1px solid #f0f0f0; transition: 0.3s;
    }
    .cts-test-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    
    .cts-test-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
    .cts-test-img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; background: #eee; }
    .cts-test-name { font-weight: bold; color: #2c3e50; font-size: 16px; margin: 0; }
    .cts-test-loc { font-size: 12px; color: #888; text-transform: uppercase; }
    .cts-test-text { color: #555; font-style: italic; line-height: 1.6; font-size: 15px; }
    .cts-stars { color: #f39c12; font-size: 12px; margin-top: 5px; }
</style>

<section style="padding: 60px 20px; background: #f9f9f9;">
    <?php if(!empty($args['title'])): ?>
        <h2 style="text-align:center; margin-bottom: 50px; color:#2c3e50;"><?php echo esc_html($args['title']); ?></h2>
    <?php endif; ?>

    <div class="cts-test-grid">
        <?php if(!empty($args['items'])): foreach($args['items'] as $item): 
            $img = !empty($item['image']['url']) ? $item['image']['url'] : 'https://www.gravatar.com/avatar/?d=mp';
        ?>
        <div class="cts-test-card">
            <div class="cts-test-header">
                <img src="<?php echo esc_url($img); ?>" class="cts-test-img">
                <div>
                    <h4 class="cts-test-name"><?php echo esc_html($item['name']); ?></h4>
                    <div class="cts-test-loc"><?php echo esc_html($item['location']); ?></div>
                    <div class="cts-stars">★★★★★</div>
                </div>
            </div>
            <p class="cts-test-text">"<?php echo esc_html($item['review']); ?>"</p>
        </div>
        <?php endforeach; endif; ?>
    </div>
</section>