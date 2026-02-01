<?php get_header(); ?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px;">
    <?php while (have_posts()) : the_post(); ?>

    <h1><?php the_title(); ?></h1>

    <?php if (has_post_thumbnail()) : ?>
        <div class="featured-image" style="margin-bottom: 30px;">
            <?php the_post_thumbnail('large', ['style' => 'width:100%; height:auto; border-radius: 8px;']); ?>
        </div>
    <?php endif; ?>

    <div class="accommodation-content">
        <?php the_content(); ?>

        <?php
        // Use the plugin's shortcode to display details
        echo do_shortcode('[cts_accommodation_details id="' . get_the_ID() . '"]');
        ?>
    </div>

    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
