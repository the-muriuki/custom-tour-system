<?php get_header(); ?>

<div class="hero">
    <div class="container">
        <h1>Experience the Wild</h1>
        <p>Discover our exclusive safari packages designed for adventure and comfort.</p>
        <a href="#tours" class="button">View Packages</a>
    </div>
</div>

<div id="tours" class="container tour-section">
    <h2>Our Featured Safaris</h2>

    <div class="tour-grid">
        <?php
        $args = [
            'post_type' => 'tours',
            'posts_per_page' => 6,
            'post_status' => 'publish'
        ];
        $query = new WP_Query($args);

        if ($query->have_posts()) :
            while ($query->have_posts()) : $query->the_post();
                $days = get_post_meta(get_the_ID(), '_tour_days', true);
                $thumb = get_the_post_thumbnail_url(get_the_ID(), 'medium_large');
                if (!$thumb) $thumb = 'https://placehold.co/600x400?text=Safari';
                ?>
                <div class="tour-card">
                    <div class="tour-thumb">
                        <img src="<?php echo esc_url($thumb); ?>" alt="<?php the_title(); ?>">
                    </div>
                    <div class="tour-content">
                        <div class="tour-days">
                            <?php echo $days ? $days . ' Days' : 'Custom Duration'; ?>
                        </div>
                        <h3 class="tour-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <p class="tour-excerpt">
                            <?php echo wp_trim_words(get_the_excerpt(), 15); ?>
                        </p>
                        <a href="<?php the_permalink(); ?>" class="tour-link">View Itinerary &rarr;</a>
                    </div>
                </div>
                <?php
            endwhile;
            wp_reset_postdata();
        else :
            echo '<p style="text-align:center;">No tours found. Please check back later.</p>';
        endif;
        ?>
    </div>
</div>

<?php get_footer(); ?>
