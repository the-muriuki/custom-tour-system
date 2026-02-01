<?php get_header(); ?>

<div class="container" style="margin-top: 50px; margin-bottom: 50px;">
    <?php if (have_posts()) : ?>
        <div class="posts-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px;">
            <?php while (have_posts()) : the_post(); ?>
                <div class="post-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 20px;">
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <div class="excerpt">
                        <?php the_excerpt(); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <div class="pagination">
            <?php the_posts_pagination(); ?>
        </div>
    <?php else : ?>
        <p>No content found.</p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
