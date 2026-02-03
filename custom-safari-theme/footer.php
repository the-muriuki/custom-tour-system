    <footer id="colophon" class="site-footer">
        <div class="container">
            <div class="site-info">
                <a href="<?php echo esc_url( __( 'https://wordpress.org/', 'custom-safari-theme' ) ); ?>">
                    <?php
                    /* translators: %s: CMS Name, i.e. WordPress. */
                    printf( esc_html__( 'Proudly powered by %s', 'custom-safari-theme' ), 'WordPress' );
                    ?>
                </a>
                <span class="sep"> | </span>
                <?php
                /* translators: 1: Theme name, 2: Theme author. */
                printf( esc_html__( 'Theme: %1$s by %2$s.', 'custom-safari-theme' ), 'Custom Safari Theme', 'Jules' );
                ?>
            </div><!-- .site-info -->
        </div>
    </footer><!-- #colophon -->

<?php wp_footer(); ?>

</body>
</html>
