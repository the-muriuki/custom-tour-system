<?php $brand = get_query_var('brand_color'); ?>
<style>
    .cts-d2-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; padding: 80px 20px; max-width:1200px; margin:0 auto; }
    .cts-d2-card { height: 350px; position: relative; border-radius: 12px; overflow: hidden; display:flex; align-items: flex-end; text-decoration:none; }
    .cts-d2-bg { position: absolute; top:0; left:0; width:100%; height:100%; object-fit: cover; transition: 0.5s; }
    .cts-d2-card:hover .cts-d2-bg { transform: scale(1.1); }
    .cts-d2-content { position: relative; z-index: 2; padding: 20px; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); width:100%; }
    .cts-d2-title { color: #fff; margin: 0; font-size: 22px; font-weight: 700; }
    .cts-d2-count { color: <?php echo $brand; ?>; font-size: 12px; font-weight: bold; text-transform: uppercase; }
</style>
<section>
    <div class="cts-d2-grid">
        <?php foreach(get_terms(['taxonomy'=>'destination', 'number'=>4, 'orderby'=>'count', 'order'=>'DESC']) as $d): 
            $img = 'https://source.unsplash.com/600x800/?safari,' . $d->slug; ?>
        <a href="<?php echo get_term_link($d); ?>" class="cts-d2-card">
            <img src="<?php echo $img; ?>" class="cts-d2-bg">
            <div class="cts-d2-content">
                <div class="cts-d2-count"><?php echo $d->count; ?> Tours</div>
                <h3 class="cts-d2-title"><?php echo esc_html($d->name); ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>