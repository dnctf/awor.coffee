<?php
/**
 * Template Part untuk menampilkan kartu event tunggal.
 * Digunakan di Halaman Depan dan halaman arsip event.
 *
 * @package AworCoffeeTheme
 */

// Mengambil data custom field dari ACF.
$event_date = get_field('event_date'); // Mengambil tanggal dari field 'event_date'.
$location = get_field('location'); // Mengambil lokasi dari field 'location'.
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('card event-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="card__image">
            <a href="<?php the_permalink(); ?>">
                <?php the_post_thumbnail('awor-medium'); // Menampilkan gambar thumbnail. ?>
            </a>
        </div>
    <?php endif; ?>
    <div class="card__body">
        <?php if ($event_date || $location) : ?>
            <div class="event-card__meta">
                <?php if ($event_date) : ?>
                    <span class="meta-item"><i class="fas fa-calendar-alt"></i> <?php echo esc_html($event_date); ?></span>
                <?php endif; ?>
                <?php if ($location) : ?>
                    <span class="meta-item"><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($location); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <h3 class="post-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        <div class="post-excerpt">
            <?php the_excerpt(); // Menampilkan ringkasan konten. ?>
        </div>
        <a href="<?php the_permalink(); ?>" class="btn btn--primary">Lihat Detail</a>
    </div>
</article>
