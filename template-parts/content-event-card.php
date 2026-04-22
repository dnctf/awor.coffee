<?php
/**
 * Template Part untuk menampilkan item event tunggal di halaman arsip.
 * VERSI BARU: Menggunakan layout dua kolom dengan efek zigzag.
 *
 * @package AworCoffeeTheme
 */

// Mengambil data custom field
$event_date = get_field('event_date');
$location = get_field('location');

// Logika untuk layout zigzag
$event_index = get_query_var('event_index', 0); // Ambil index dari archive-event.php
$is_even = ($event_index + 1) % 2 === 0;
$layout_class = $is_even ? 'layout-even' : 'layout-odd';
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('event-detail-card ' . $layout_class); ?>>

    <div class="event-detail__image-wrapper">
        <a href="<?php the_permalink(); ?>">
            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('awor-large'); ?>
            <?php endif; ?>
        </a>
    </div>

    <div class="event-detail__content-wrapper">
        <header class="event-detail-header">
            <h2 class="event-detail-title">
                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </h2>
            <div class="event-detail-meta">
                <?php if ($event_date) : ?>
                    <span class="meta-item"><i class="fas fa-calendar-alt"></i> <?php echo esc_html($event_date); ?></span>
                <?php endif; ?>
                <?php if ($location) : ?>
                    <span class="meta-item"><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($location); ?></span>
                <?php endif; ?>
            </div>
        </header>

        <div class="event-detail-content entry-content">
            <?php the_excerpt(); // Tampilkan ringkasan saja di halaman arsip ?>
        </div>
        
        <footer class="event-detail-footer">
            <a href="<?php the_permalink(); ?>" class="btn btn--primary">
                Lihat Detail Selengkapnya
            </a>
        </footer>
    </div>
</article>