<?php
/**
 * Template Part untuk menampilkan kartu outlet tunggal.
 * Digunakan di Halaman Depan dan halaman arsip outlet.
 *
 * @package AworCoffeeTheme
 */

// Mengambil data custom field dari ACF untuk alamat.
$alamat_outlet = get_field('address');
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('card outlet-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="card__image">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('awor-medium'); ?>
            </a>
        </div>
    <?php endif; ?>
    <div class="card__body">
        <h3 class="post-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        <?php if ($alamat_outlet) : ?>
            <div class="outlet-address">
                <p><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($alamat_outlet); ?></p>
            </div>
        <?php endif; ?>
        <a href="<?php the_permalink(); ?>" class="btn btn--primary">Lihat Detail</a>
    </div>
</article>
