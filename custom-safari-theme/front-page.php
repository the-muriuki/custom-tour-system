<?php get_header(); ?>

<div class="hero-section" style="background-image: url('https://images.unsplash.com/photo-1516426122078-c23e76319801?auto=format&fit=crop&w=1600&q=80');">
    <div class="container">
        <h1>Experience the Wild</h1>
        <p>Custom Safari Tours crafted just for you.</p>
        <a href="#featured-safaris" class="btn">Explore Safaris</a>
    </div>
</div>

<div class="container" id="featured-safaris" style="padding: 60px 20px;">
    <h2 style="text-align: center; margin-bottom: 40px;">Featured Safaris</h2>

    <div class="grid-3">
        <?php
        $args = [
            'post_type' => 'tours',
            'posts_per_page' => 6,
            'post_status' => 'publish'
        ];
        $safaris = new WP_Query($args);

        if ($safaris->have_posts()) :
            while ($safaris->have_posts()) : $safaris->the_post();
                $days = get_post_meta(get_the_ID(), '_tour_days', true);
                $price = get_post_meta(get_the_ID(), '_base_price_adult', true);
        ?>
            <div class="safari-card">
                <div class="safari-card-img">
                    <a href="<?php the_permalink(); ?>">
                        <?php
                        if (has_post_thumbnail()) {
                            the_post_thumbnail('medium_large');
                        } else {
                            echo '<div style="background:#eee; height:100%; display:flex; align-items:center; justify-content:center;">No Image</div>';
                        }
                        ?>
                    </a>
                </div>
                <div class="safari-card-body">
                    <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                    <div class="safari-meta">
                        <span><span class="dashicons dashicons-clock"></span> <?php echo $days ? $days . ' Days' : 'Flexible'; ?></span>
                    </div>
                    <?php if($price): ?>
                        <span class="safari-price">From $<?php echo number_format((float)$price); ?></span>
                    <?php endif; ?>
                    <a href="<?php the_permalink(); ?>" class="btn" style="width:100%; text-align:center; box-sizing:border-box;">View Itinerary</a>
                </div>
            </div>
        <?php
            endwhile;
            wp_reset_postdata();
        else :
            echo '<p style="text-align:center; grid-column: 1/-1;">No safaris found. Add some in the backend!</p>';
        endif;
        ?>
    </div>
</div>

<?php get_footer(); ?>
