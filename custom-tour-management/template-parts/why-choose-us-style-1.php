<?php 
$brand = get_query_var('brand_color'); 
$sec   = get_query_var('sec_color');
?>
<style>
    .cts-why-s1 { padding: 90px 20px; max-width: 1240px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
    .cts-why-s1-img { height: 600px; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); object-fit: cover; width: 100%; }
    .cts-route-item { display: flex; gap: 20px; margin-bottom: 40px; }
    .cts-route-icon { width: 60px; height: 60px; border: 2px solid <?php echo $brand; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: <?php echo $brand; ?>; font-size: 24px; }
    @media(max-width:900px){ .cts-why-s1 { grid-template-columns: 1fr; } }
</style>

<section class="cts-why-s1">
    <img src="https://images.unsplash.com/photo-1534759846116-5799c33ce22a?auto=format&fit=crop&w=800&q=80" class="cts-why-s1-img">
    <div>
        <h2 style="font-size:42px; color:<?php echo $sec; ?>; margin-bottom:30px;">Why Travel With Us?</h2>
        <div class="cts-route-item">
            <div class="cts-route-icon"><span class="dashicons dashicons-location"></span></div>
            <div><h3 style="margin:0; font-size:20px;">Local Expertise</h3><p>Kenyan-born guides who know the hidden gems.</p></div>
        </div>
        <div class="cts-route-item">
            <div class="cts-route-icon"><span class="dashicons dashicons-groups"></span></div>
            <div><h3 style="margin:0; font-size:20px;">Gold Certified Guides</h3><p>Expert naturalists for the best wildlife encounters.</p></div>
        </div>
        <div class="cts-route-item">
            <div class="cts-route-icon"><span class="dashicons dashicons-car"></span></div>
            <div><h3 style="margin:0; font-size:20px;">Custom 4x4 Cruisers</h3><p>Extended fleet with charging ports and fridges.</p></div>
        </div>
    </div>
</section>