<?php
/**
 * The front page template file
 */

get_header(); ?>

<div class="hero">
    <div class="container">
        <h1>Experience the Wild</h1>
        <p>Unforgettable Safari Adventures Tailored For You</p>
        <a href="<?php echo esc_url( home_url( '/tours/' ) ); ?>" class="btn">View All Packages</a>
    </div>
</div>

<div class="container">
    <h2 style="text-align: center; margin-top: 60px;">Featured Safaris</h2>
    <div class="tour-grid">
        <?php
        $args = array(
            'post_type'      => 'tours',
            'posts_per_page' => 6,
            'post_status'    => 'publish',
        );
        $tours = new WP_Query( $args );

        if ( $tours->have_posts() ) :
            while ( $tours->have_posts() ) : $tours->the_post();
                $post_id = get_the_ID();
                $img_url = has_post_thumbnail() ? get_the_post_thumbnail_url($post_id, 'medium_large') : 'https://via.placeholder.com/400x300';
                $days = get_post_meta($post_id, '_tour_days', true) ?: 1;
                $price = get_post_meta($post_id, '_base_price_adult', true) ?: 0;
                ?>
                <div class="tour-card">
                    <a href="<?php the_permalink(); ?>">
                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php the_title_attribute(); ?>">
                    </a>
                    <div class="tour-content">
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <p><?php echo wp_trim_words( get_the_excerpt(), 15 ); ?></p>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
                            <span style="font-weight: bold; color: #846429;"><?php echo esc_html( $days ); ?> Days</span>
                            <span style="font-weight: bold; font-size: 18px;">$<?php echo number_format((float)$price); ?></span>
                        </div>
                        <a href="<?php the_permalink(); ?>" class="btn" style="margin-top: 15px; display: block; text-align: center;">View Details</a>
                    </div>
                </div>
                <?php
            endwhile;
            wp_reset_postdata();
        else :
            echo '<p style="text-align:center;">No tours available at the moment.</p>';
        endif;
        ?>
    </div>
</div>

<?php get_footer(); ?>
