<?php
get_header();
?>

<!-- Hero Section -->
<div class="hero-section">
    <div class="container">
        <h1 class="hero-title">Experience the Wild</h1>
        <p class="hero-description">Unforgettable safari adventures curated just for you.</p>
        <a href="<?php echo esc_url( get_post_type_archive_link( 'tours' ) ); ?>" class="button hero-button">Find Your Safari</a>
    </div>
</div>

<div class="container home-section-container">

    <!-- Featured Safaris -->
    <section class="featured-safaris">
        <h2 class="section-title">Featured Safaris</h2>

        <?php
        $args = array(
            'post_type'      => 'tours',
            'posts_per_page' => 3,
            'post_status'    => 'publish',
        );
        $tours_query = new WP_Query( $args );

        if ( $tours_query->have_posts() ) :
            ?>
            <div class="tour-grid">
                <?php
                while ( $tours_query->have_posts() ) :
                    $tours_query->the_post();
                    $days = get_post_meta( get_the_ID(), '_tour_days', true );
                    $price = get_post_meta( get_the_ID(), '_base_price_adult', true );
                    ?>
                    <div class="tour-card">
                        <div class="tour-image-wrap">
                            <a href="<?php the_permalink(); ?>">
                                <?php if ( has_post_thumbnail() ) : ?>
                                    <?php the_post_thumbnail( 'medium_large', array( 'class' => 'tour-image' ) ); ?>
                                <?php else : ?>
                                    <div class="tour-image-placeholder">No Image</div>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="tour-content">
                            <h3 class="tour-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <div class="tour-meta">
                                <?php if ( $days ) : ?>
                                    <span><span class="dashicons dashicons-clock"></span> <?php echo esc_html( $days ); ?> Days</span>
                                <?php endif; ?>
                            </div>
                            <?php if ( $price ) : ?>
                                <div class="tour-price">From $<?php echo number_format( $price ); ?></div>
                            <?php endif; ?>
                            <a href="<?php the_permalink(); ?>" class="button tour-card-button">View Itinerary</a>
                        </div>
                    </div>
                    <?php
                endwhile;
                ?>
            </div>
            <div class="view-all-wrapper">
                <a href="<?php echo esc_url( get_post_type_archive_link( 'tours' ) ); ?>" class="button button-outline">View All Safaris</a>
            </div>
            <?php
            wp_reset_postdata();
        else :
            ?>
            <p class="text-center">No safaris found yet.</p>
            <?php
        endif;
        ?>
    </section>

    <!-- Destinations -->
    <section class="destinations-section">
        <h2 class="section-title">Top Destinations</h2>

        <?php
        $destinations = get_terms( array(
            'taxonomy'   => 'destination',
            'hide_empty' => true,
            'number'     => 4,
        ) );

        if ( ! empty( $destinations ) && ! is_wp_error( $destinations ) ) :
            ?>
            <div class="destinations-grid">
                <?php foreach ( $destinations as $term ) : ?>
                    <a href="<?php echo esc_url( get_term_link( $term ) ); ?>" class="destination-card">
                        <h3 class="destination-title"><?php echo esc_html( $term->name ); ?></h3>
                        <p class="destination-count"><?php echo esc_html( $term->count ); ?> Tours</p>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php
        endif;
        ?>
    </section>

</div>

<?php
get_footer();
