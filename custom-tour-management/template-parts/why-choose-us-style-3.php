<?php 
$brand = get_query_var('brand_color'); 
?>
<style>
    .cts-why-s3 { 
        padding: 100px 20px; 
        background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1920&q=80') fixed center/cover;
        color: #fff; text-align: center;
    }
    .cts-s3-grid { max-width: 1000px; margin: 50px auto 0; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 40px; }
    .cts-s3-item { flex: 1; min-width: 200px; }
    .cts-s3-icon { width: 80px; height: 80px; border: 2px solid rgba(255,255,255,0.3); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 30px; color: <?php echo $brand; ?>; transition: 0.3s; }
    .cts-s3-item:hover .cts-s3-icon { background: <?php echo $brand; ?>; color: #fff; border-color: <?php echo $brand; ?>; }
</style>

<section class="cts-why-s3">
    <h2 style="font-size:42px; margin-bottom:10px;">Why Choose Urban Jay?</h2>
    <div style="width:60px; height:4px; background:<?php echo $brand; ?>; margin:0 auto;"></div>
    
    <div class="cts-s3-grid">
        <div class="cts-s3-item">
            <div class="cts-s3-icon"><span class="dashicons dashicons-awards"></span></div>
            <h3>Award Winning</h3>
            <p style="opacity:0.8;">Recognized for excellence in service.</p>
        </div>
        <div class="cts-s3-item">
            <div class="cts-s3-icon"><span class="dashicons dashicons-admin-users"></span></div>
            <h3>Local Guides</h3>
            <p style="opacity:0.8;">Born and raised in the African bush.</p>
        </div>
        <div class="cts-s3-item">
            <div class="cts-s3-icon"><span class="dashicons dashicons-money"></span></div>
            <h3>Best Price</h3>
            <p style="opacity:0.8;">Direct operator rates, no middlemen.</p>
        </div>
    </div>
</section>