<?php $brand = get_query_var('brand_color'); ?>
<style>
    .cts-d3-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; grid-template-rows: 250px 250px; gap: 15px; padding: 80px 20px; max-width:1200px; margin:0 auto; }
    .cts-d3-item { position: relative; overflow: hidden; border-radius: 8px; }
    .cts-d3-item:first-child { grid-row: span 2; } /* First item is big */
    .cts-d3-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .cts-d3-item:hover .cts-d3-img { transform: scale(1.1); filter: brightness(0.7); }
    .cts-d3-label { position: absolute; bottom: 20px; left: 20px; color: #fff; font-size: 18px; font-weight: bold; text-shadow: 0 2px 5px rgba(0,0,0,0.5); }
    @media(max-width:768px){ .cts-d3-grid { grid-template-columns: 1fr; grid-template-rows: auto; } }
</style>
<section>
    <div class="cts-d3-grid">
        <?php foreach(get_terms(['taxonomy'=>'destination', 'number'=>5, 'orderby'=>'count', 'order'=>'DESC']) as $d): ?>
        <a href="<?php echo get_term_link($d); ?>" class="cts-d3-item">
            <img src="https://source.unsplash.com/800x800/?safari,<?php echo $d->slug; ?>" class="cts-d3-img">
            <span class="cts-d3-label"><?php echo esc_html($d->name); ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>