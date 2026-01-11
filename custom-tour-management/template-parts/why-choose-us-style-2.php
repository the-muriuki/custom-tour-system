<?php 
$brand = get_query_var('brand_color'); 
$sec   = get_query_var('sec_color');
?>
<style>
    .cts-why-s2 { padding: 90px 20px; background: #f9f9f9; text-align: center; }
    .cts-s2-grid { max-width: 1200px; margin: 50px auto 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
    .cts-s2-card { background: #fff; padding: 40px 30px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: 0.3s; border-bottom: 4px solid transparent; }
    .cts-s2-card:hover { transform: translateY(-10px); border-bottom-color: <?php echo $brand; ?>; }
    .cts-s2-icon { font-size: 40px; color: <?php echo $brand; ?>; margin-bottom: 20px; display: block; }
</style>

<section class="cts-why-s2">
    <h2 style="font-size:36px; color:<?php echo $sec; ?>;">The Urban Jay Difference</h2>
    <p>We don't just take you there, we make you belong.</p>
    
    <div class="cts-s2-grid">
        <div class="cts-s2-card">
            <span class="dashicons dashicons-heart cts-s2-icon"></span>
            <h3>Tailor Made</h3>
            <p>Every itinerary is built from scratch around your specific interests and budget.</p>
        </div>
        <div class="cts-s2-card">
            <span class="dashicons dashicons-shield cts-s2-icon"></span>
            <h3>100% Secure</h3>
            <p>We are fully licensed by KATO and insured. Your booking is financially protected.</p>
        </div>
        <div class="cts-s2-card">
            <span class="dashicons dashicons-clock cts-s2-icon"></span>
            <h3>24/7 Support</h3>
            <p>From the moment you land until you leave, our team is one phone call away.</p>
        </div>
    </div>
</section>