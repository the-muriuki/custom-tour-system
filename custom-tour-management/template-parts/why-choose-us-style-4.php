<?php $brand = get_query_var('brand_color'); ?>
<style>
    .cts-why-s4 { padding: 80px 20px; background: #fff; max-width: 1000px; margin: 0 auto; display: flex; align-items: center; gap: 50px; }
    .cts-s4-list { list-style: none; padding: 0; margin: 0; }
    .cts-s4-list li { margin-bottom: 20px; display: flex; align-items: flex-start; gap: 15px; font-size: 18px; color: #333; }
    .cts-s4-check { color: #fff; background: <?php echo $brand; ?>; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; margin-top: 3px; }
    @media(max-width:768px){ .cts-why-s4 { flex-direction: column; } }
</style>

<section class="cts-why-s4">
    <div style="flex:1;">
        <h2 style="font-size:32px; margin-top:0;">We Make Safari Simple.</h2>
        <p style="color:#666; line-height:1.8;">Planning a trip to Africa can be complex. We handle the logistics, bookings, and transfers so you can just enjoy the view.</p>
        <a href="/contact" style="background:<?php echo $brand; ?>; color:#fff; padding:12px 30px; border-radius:50px; text-decoration:none; font-weight:bold; display:inline-block; margin-top:20px;">Start Planning</a>
    </div>
    <div style="flex:1;">
        <ul class="cts-s4-list">
            <li><span class="cts-s4-check">✔</span> Custom Itineraries</li>
            <li><span class="cts-s4-check">✔</span> 4x4 Land Cruiser Fleet</li>
            <li><span class="cts-s4-check">✔</span> AMREF Flying Doctor Cover</li>
            <li><span class="cts-s4-check">✔</span> 24/7 On-Ground Support</li>
        </ul>
    </div>
</section>