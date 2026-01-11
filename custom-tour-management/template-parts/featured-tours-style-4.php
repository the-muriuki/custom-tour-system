<?php $sec = get_query_var('sec_color'); ?>
<style>
    .cts-t4-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 40px; padding: 80px 20px; max-width:1200px; margin:0 auto; }
    .cts-t4-card { border: 1px solid #ddd; padding: 15px; transition: 0.3s; text-align: center; }
    .cts-t4-card:hover { border-color: <?php echo $sec; ?>; }
    .cts-t4-img { height: 200px; width: 100%; object-fit: cover; margin-bottom: 15px; }
</style>
<section>
    <div class="cts-t4-grid">
        <?php $tours = new WP_Query(['post_type'=>'tours', 'posts_per_page'=>3]);
        while($tours->have_posts()): $tours->the_post(); ?>
        <div class="cts-t4-card">
            <?php the_post_thumbnail('medium', ['class'=>'cts-t4-img']); ?>
            <h3 style="font-size:18px; margin:0 0 10px;"><?php the_title(); ?></h3>
            <a href="<?php the_permalink(); ?>" style="text-transform:uppercase; font-size:12px; font-weight:bold; color:<?php echo $sec; ?>; text-decoration:none; border-bottom:1px solid;">Discover</a>
        </div>
        <?php endwhile; wp_reset_postdata(); ?>
    </div>
</section>