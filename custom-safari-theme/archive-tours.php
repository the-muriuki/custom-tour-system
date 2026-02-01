<?php get_header(); ?>

<div class="container" style="margin-top: 50px; margin-bottom: 50px;">
    <h1>All Safaris</h1>
    <div class="tours-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; margin-top: 30px;">
        <?php
        if (have_posts()) :
            while (have_posts()) : the_post();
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
        else :
            echo '<p>No tours found.</p>';
        endif;
        ?>
    </div>
    <div class="pagination">
        <?php the_posts_pagination(); ?>
    </div>
</div>

<?php get_footer(); ?>
