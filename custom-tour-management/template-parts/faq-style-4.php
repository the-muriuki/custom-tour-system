<?php $sec = get_query_var('sec_color'); ?>
<style>
    .cts-f4 { background: <?php echo $sec; ?>; color: #fff; padding: 60px 20px; }
    .cts-f4-wrap { max-width: 800px; margin: 0 auto; }
    .cts-f4-details { margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; }
    .cts-f4-summary { font-weight: bold; cursor: pointer; list-style: none; }
</style>
<section class="cts-f4">
    <div class="cts-f4-wrap">
        <h2>FAQ</h2>
        <details class="cts-f4-details"><summary class="cts-f4-summary">Do you handle flights?</summary><p>We handle domestic flights, not international.</p></details>
        <details class="cts-f4-details"><summary class="cts-f4-summary">Is food included?</summary><p>Yes, full board on safari.</p></details>
    </div>
</section>