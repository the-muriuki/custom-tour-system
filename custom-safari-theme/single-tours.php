<?php get_header(); ?>

<div class="container" style="margin-top: 40px; margin-bottom: 60px;">
    <?php while (have_posts()) : the_post();
        $days = get_post_meta(get_the_ID(), '_tour_days', true);
        $gallery_ids = get_post_meta(get_the_ID(), '_tour_gallery_ids', true);
        $overview = get_post_meta(get_the_ID(), '_tour_overview', true);
        $inclusions = get_post_meta(get_the_ID(), '_tour_inclusions', true);
        $exclusions = get_post_meta(get_the_ID(), '_tour_exclusions', true);
        $itinerary = get_post_meta(get_the_ID(), '_tour_itinerary_data', true);
    ?>

    <h1><?php the_title(); ?> <span style="font-size: 0.6em; color: #666;"><?php echo esc_html($days); ?> Days</span></h1>

    <?php if (has_post_thumbnail()) : ?>
        <div class="featured-image" style="margin-bottom: 30px;">
            <?php the_post_thumbnail('large', ['style' => 'width:100%; height:auto; border-radius: 8px;']); ?>
        </div>
    <?php endif; ?>

    <div class="tour-layout" style="display: grid; grid-template-columns: 2fr 1fr; gap: 40px;">
        <div class="main-content">
            <?php if ($overview) : ?>
                <section id="overview" style="margin-bottom: 40px;">
                    <h2>Overview</h2>
                    <?php echo wp_kses_post($overview); ?>
                </section>
            <?php endif; ?>

            <?php if ($itinerary && is_array($itinerary)) : ?>
                <section id="itinerary" style="margin-bottom: 40px;">
                    <h2>Itinerary</h2>
                    <div class="timeline">
                        <?php foreach ($itinerary as $day_num => $day_data) :
                            $day_title = isset($day_data['title']) ? $day_data['title'] : "Day $day_num";
                            $day_desc = isset($day_data['desc']) ? $day_data['desc'] : '';
                            $dest_id = isset($day_data['destination_id']) ? $day_data['destination_id'] : '';
                            $dest_obj = $dest_id ? get_term($dest_id) : null;
                            $dest_name = ($dest_obj && !is_wp_error($dest_obj)) ? $dest_obj->name : '';
                        ?>
                            <div class="day-item" style="margin-bottom: 20px; border-left: 3px solid #846429; padding-left: 20px;">
                                <h3>Day <?php echo esc_html($day_num); ?>: <?php echo esc_html($day_title); ?></h3>
                                <?php if ($dest_name) : ?>
                                    <p style="font-weight: bold; color: #666;">Destination: <?php echo esc_html($dest_name); ?></p>
                                <?php endif; ?>
                                <div class="day-desc">
                                    <?php echo wp_kses_post($day_desc); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($inclusions || $exclusions) : ?>
                <section id="inc-exc" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <?php if ($inclusions) : ?>
                        <div class="inclusions">
                            <h3>Inclusions</h3>
                            <?php echo wp_kses_post($inclusions); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($exclusions) : ?>
                        <div class="exclusions">
                            <h3>Exclusions</h3>
                            <?php echo wp_kses_post($exclusions); ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

        <div class="sidebar">
            <div class="book-card" style="background: #f9f9f9; padding: 20px; border-radius: 8px; position: sticky; top: 20px;">
                <h3>Book This Safari</h3>
                <p>Contact us to customize this itinerary.</p>
                <a href="#contact" class="btn" style="width: 100%; text-align: center;">Inquire Now</a>

                <?php if ($gallery_ids) :
                    $ids = explode(',', $gallery_ids);
                ?>
                    <div class="mini-gallery" style="margin-top: 20px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px;">
                        <?php foreach ($ids as $img_id) :
                             echo wp_get_attachment_image($img_id, 'thumbnail', false, ['style' => 'width:100%; height:60px; object-fit:cover;']);
                        endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
