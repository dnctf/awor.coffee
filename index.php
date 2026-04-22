<?php
/**
 * Template utama untuk menampilkan arsip postingan (halaman blog).
 * @package AworCoffeeTheme
 */

get_header(); ?>

<div class="site-main">
    <div class="container">
        <header class="page-header section-heading">
            <h1 class="page-title">
                <?php
                if ( is_home() && ! is_front_page() ) {
                    single_post_title();
                } else {
                    echo 'Artikel Terbaru';
                }
                ?>
            </h1>
        </header>
        <?php if ( have_posts() ) : ?>
            <div class="post-grid products-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem;">
                <?php
                while ( have_posts() ) :
                    the_post();
                    ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('card'); ?> style="border: 1px solid var(--border-color); border-radius: var(--border-radius); overflow: hidden;">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <div class="card__image">
                                <a href="<?php the_permalink(); ?>">
                                    <?php the_post_thumbnail('awor-medium', ['style' => 'width: 100%; height: 200px; object-fit: cover;']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <div class="card__body" style="padding: 1.5rem;">
                            <h2 class="post-title" style="font-size: 1.2rem; margin-bottom: 1rem;"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <div class="post-excerpt" style="color: var(--medium-grey); margin-bottom: 1.5rem; font-size: 0.95rem;">
                                <?php the_excerpt(); ?>
                            </div>
                            <a href="<?php the_permalink(); ?>" class="btn btn--primary" style="width: 100%;">Baca Selengkapnya</a>
                        </div>
                    </article>
                    <?php
                endwhile;
                ?>
            </div>
            <div style="margin-top: 3rem; text-align: center;">
                <?php
                the_posts_pagination(array(
                    'prev_text' => '&laquo; Sebelumnya',
                    'next_text' => 'Selanjutnya &raquo;',
                ));
                ?>
            </div>
        <?php else : ?>
            <p style="text-align: center; margin-top: 3rem;">Tidak ada artikel yang ditemukan.</p>
        <?php endif; ?>
    </div>
</div>

<?php
get_footer();
// Karakter '}' yang error sebelumnya di baris ini telah dihapus.
?>