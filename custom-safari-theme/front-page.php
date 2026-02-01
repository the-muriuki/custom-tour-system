<?php get_header(); ?>

<div class="hero" style="background-color: #333; padding: 100px 0; text-align: center; color: white;">
    <div class="container">
        <h1>Experience the Wild</h1>
        <p>Unforgettable Safaris Tailored for You</p>
        <a href="<?php echo get_post_type_archive_link('tours'); ?>" class="btn">View All Safaris</a>
    </div>
</div>

<div class="container" style="margin-top: 50px;">
    <h2>Featured Safaris</h2>
    <div class="tours-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px;">
        <?php
        $args = [
            'post_type' => 'tours',
            'posts_per_page' => 6,
        ];
        $tours = new WP_Query($args);

        if ($tours->have_posts()) :
            while ($tours->have_posts()) : $tours->the_post();
                $days = get_post_meta(get_the_ID(), '_tour_days', true);
                ?>
                <div class="tour-card" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                    <a href="<?php the_permalink(); ?>">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('medium', ['style' => 'width:100%; height:200px; object-fit:cover;']); ?>
                        <?php else : ?>
                            <div style="width:100%; height:200px; background:#eee;"></div>
                        <?php endif; ?>
                    </a>
                    <div class="content" style="padding: 20px;">
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <p style="color: #666; font-size: 14px;"><?php echo esc_html($days); ?> Days</p>
                        <a href="<?php the_permalink(); ?>" class="btn" style="margin-top: 10px; font-size: 14px;">View Itinerary</a>
                    </div>
                </div>
            <?php
            endwhile;
            wp_reset_postdata();
        else :
            echo '<p>No tours found.</p>';
        endif;
        ?>
    </div>
</div>

<div class="why-choose-us" style="background: #f9f9f9; padding: 50px 0; margin-top: 50px;">
    <div class="container">
        <h2 style="text-align: center;">Why Choose Us</h2>
        <div style="display: flex; gap: 30px; margin-top: 30px; text-align: center;">
            <div style="flex: 1;">
                <h3>Expert Guides</h3>
                <p>Our guides are certified and knowledgeable.</p>
            </div>
            <div style="flex: 1;">
                <h3>Tailored Itineraries</h3>
                <p>We customize every trip to your needs.</p>
            </div>
            <div style="flex: 1;">
                <h3>Best Prices</h3>
                <p>Competitive pricing without compromising quality.</p>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>
