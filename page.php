<?php
/**
 * Template untuk menampilkan semua Halaman (Pages).
 * @package AworCoffeeTheme
 */

get_header();
?>
<div class="site-main">
    <div class="container">
        <div class="page-content-wrapper" style="background-color: var(--white); padding: var(--space-xl); border-radius: var(--border-radius); box-shadow: var(--shadow-sm); margin-top: 2rem;">
            <?php
            while ( have_posts() ) :
                the_post();
                ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    <header class="entry-header section-heading" style="margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem;">
                        <?php the_title( '<h1 class="entry-title" style="margin-bottom: 0;">', '</h1>' ); ?>
                    </header>
                    <div class="entry-content">
                        <?php
                        the_content();
                        
                        // Menangani jika ada halaman yang di-break menjadi beberapa part (Page Break)
                        wp_link_pages( array(
                            'before' => '<div class="page-links" style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">' . esc_html__( 'Halaman:', 'awor-coffee' ),
                            'after'  => '</div>',
                        ) );
                        ?>
                    </div>
                </article>
                <?php
            endwhile;
            ?>
        </div>
    </div>
</div>
<?php
get_footer();
?>