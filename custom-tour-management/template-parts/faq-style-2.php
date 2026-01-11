<?php $brand = get_query_var('brand_color'); ?>
<style>
    .cts-f2-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; padding: 60px 20px; max-width:1000px; margin:0 auto; }
    .cts-f2-item { background: #fff; padding: 25px; border-radius: 8px; border-left: 4px solid <?php echo $brand; ?>; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
    .cts-f2-q { font-weight: bold; margin-bottom: 10px; font-size: 18px; }
</style>
<section class="cts-bg-light">
    <div class="cts-f2-grid">
        <div class="cts-f2-item"><div class="cts-f2-q">Best time to visit?</div><p>Dry seasons: June-Oct & Jan-Feb.</p></div>
        <div class="cts-f2-item"><div class="cts-f2-q">Visa required?</div><p>Yes, apply for eTA online.</p></div>
        <div class="cts-f2-item"><div class="cts-f2-q">Malaria safe?</div><p>Most areas are low risk, but take precautions.</p></div>
        <div class="cts-f2-item"><div class="cts-f2-q">What to pack?</div><p>Neutral colors, hat, camera, sunscreen.</p></div>
    </div>
</section>