<?php 
// FAQ Style 1 - Clean Accordion
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! isset( $args ) ) { global $cts_template_args; $args = isset( $cts_template_args ) ? $cts_template_args : []; }

$brand = $args['brandColor'] ?? '#846429';
$text  = $args['textColor'] ?? '#2c3e50';
?>

<style>
    .cts-faq-section { padding: 60px 20px; max-width: 800px; margin: 0 auto; }
    
    .cts-faq-header { text-align: center; margin-bottom: 40px; }
    .cts-faq-header h2 { color: <?php echo $text; ?>; font-size: 32px; margin: 0; }
    .cts-faq-header span { color: <?php echo $brand; ?>; font-weight: bold; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }

    /* Accordion Style */
    .cts-details {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 8px;
        margin-bottom: 15px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    }
    .cts-details[open] {
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border-color: <?php echo $brand; ?>;
    }

    .cts-summary {
        padding: 15px 20px;
        cursor: pointer;
        font-weight: bold;
        color: <?php echo $text; ?>;
        list-style: none; /* Hide default arrow */
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .cts-summary::-webkit-details-marker { display: none; } /* Hide default arrow Chrome */
    
    /* Custom Icon */
    .cts-summary::after {
        content: '+';
        font-size: 20px;
        color: <?php echo $brand; ?>;
        font-weight: bold;
        transition: 0.3s;
    }
    .cts-details[open] .cts-summary::after {
        content: '-';
        transform: rotate(180deg);
    }

    .cts-answer {
        padding: 0 20px 20px 20px;
        color: #666;
        font-size: 15px;
        line-height: 1.6;
        border-top: 1px solid #f9f9f9;
        margin-top: 5px;
    }
    
    /* Animation helper */
    .cts-details[open] .cts-answer {
        animation: fadeIn 0.5s ease;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="cts-faq-section">
    <div class="cts-faq-header">
        <span><?php echo esc_html($args['subtitle']); ?></span>
        <h2><?php echo esc_html($args['title']); ?></h2>
    </div>

    <?php if ( ! empty( $args['faqs'] ) ) : foreach ( $args['faqs'] as $item ) : ?>
        <details class="cts-details">
            <summary class="cts-summary"><?php echo esc_html($item['question']); ?></summary>
            <div class="cts-answer">
                <?php echo wp_kses_post($item['answer']); ?>
            </div>
        </details>
    <?php endforeach; else: ?>
        <p style="text-align:center;">No FAQs added yet.</p>
    <?php endif; ?>
</div>