<?php 
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }

$bg_img = !empty($args['bg_image']['url']) ? $args['bg_image']['url'] : 'https://source.unsplash.com/1920x1080/?safari,kenya';
?>
<div style="
    height: 85vh; 
    background: url('<?php echo esc_url($bg_img); ?>') center/cover no-repeat; 
    display: flex; align-items: center; justify-content: center; text-align: center; color: #fff; position: relative;">
    
    <div style="background: rgba(0,0,0,0.4); position: absolute; top:0; left:0; width:100%; height:100%;"></div>
    
    <div style="position: relative; z-index: 2; padding: 20px;">
        <p style="font-size: 18px; text-transform:uppercase; letter-spacing:2px; margin-bottom:10px;"><?php echo esc_html($args['subtitle']); ?></p>
        <h1 style="font-size: 56px; margin-bottom: 30px; text-shadow: 0 3px 10px rgba(0,0,0,0.5); line-height:1.1;"><?php echo esc_html($args['title']); ?></h1>
        
        <?php if(!empty($args['btn_text'])): ?>
        <a href="<?php echo esc_url($args['btn_link']['url']); ?>" style="background: #846429; color: #fff; padding: 15px 40px; text-decoration: none; border-radius: 50px; font-weight: bold; text-transform: uppercase; display:inline-block; transition:0.3s;">
            <?php echo esc_html($args['btn_text']); ?>
        </a>
        <?php endif; ?>
    </div>
</div>