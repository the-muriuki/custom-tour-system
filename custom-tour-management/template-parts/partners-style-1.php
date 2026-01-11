<?php 
// Style 1: Clean Grid
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }
?>

<section style="padding: 60px 20px; background: #fff; text-align: center;">
    <?php if(!empty($args['title'])): ?>
        <h3 style="color: #ccc; text-transform: uppercase; letter-spacing: 2px; font-size: 14px; margin-bottom: 40px;">
            <?php echo esc_html($args['title']); ?>
        </h3>
    <?php endif; ?>

    <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 40px; align-items: center;">
        <?php if ( ! empty( $args['gallery'] ) ) : foreach ( $args['gallery'] as $img ) : ?>
            <div style="width: 150px; height: 80px; display: flex; align-items: center; justify-content: center;">
                <img src="<?php echo esc_url($img['url']); ?>" 
                     alt="Partner" 
                     style="max-width: 100%; max-height: 100%; filter: grayscale(100%); opacity: 0.7; transition: 0.3s;"
                     onmouseover="this.style.filter='grayscale(0)'; this.style.opacity='1'" 
                     onmouseout="this.style.filter='grayscale(100%)'; this.style.opacity='0.7'">
            </div>
        <?php endforeach; else: ?>
            <p style="color:#999;">Please add logos in the widget settings.</p>
        <?php endif; ?>
    </div>
</section>