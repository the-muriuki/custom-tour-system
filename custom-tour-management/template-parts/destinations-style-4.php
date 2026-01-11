<?php $sec = get_query_var('sec_color'); ?>
<style>
    .cts-d4-list { max-width: 800px; margin: 0 auto; padding: 80px 20px; }
    .cts-d4-item { display: flex; align-items: center; justify-content: space-between; padding: 20px; border-bottom: 1px solid #eee; transition: 0.3s; text-decoration: none; }
    .cts-d4-item:hover { background: #f9f9f9; padding-left: 30px; }
    .cts-d4-left { display: flex; align-items: center; gap: 20px; }
    .cts-d4-img { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; }
    .cts-d4-name { font-size: 18px; font-weight: 700; color: <?php echo $sec; ?>; }
</style>
<section>
    <div class="cts-d4-list">
        <h2 style="margin-bottom:30px; text-align:center;">Popular Parks</h2>
        <?php foreach(get_terms(['taxonomy'=>'destination', 'number'=>6]) as $d): ?>
        <a href="<?php echo get_term_link($d); ?>" class="cts-d4-item">
            <div class="cts-d4-left">
                <img src="https://source.unsplash.com/100x100/?safari,<?php echo $d->slug; ?>" class="cts-d4-img">
                <span class="cts-d4-name"><?php echo esc_html($d->name); ?></span>
            </div>
            <span class="dashicons dashicons-arrow-right-alt2" style="color:#ccc;"></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>