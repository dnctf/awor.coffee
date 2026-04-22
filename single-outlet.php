<?php
/**
 * Template untuk menampilkan halaman detail Outlet.
 * FIX: Menambahkan get_header() dan get_footer() yang sebelumnya tidak ada.
 *
 * @package AworCoffeeTheme
 */

get_header();

while ( have_posts() ) :
    the_post();
    $address = get_post_meta( get_the_ID(), 'outlet_address', true );
    $phone   = get_post_meta( get_the_ID(), 'outlet_phone', true );
    $maps    = get_post_meta( get_the_ID(), 'outlet_maps_url', true );
?>

<div class="site-main">
    <div class="container">
        <div class="single-outlet-wrapper" style="max-width:900px;margin:0 auto;">

            <header class="outlet-header mb-4">
                <?php the_post_thumbnail( 'awor-large', [
                    'style' => 'width:100%;height:400px;object-fit:cover;border-radius:var(--bento-radius);margin-bottom:2rem;',
                ] ); ?>
                <h1 class="fw-bold"><?php the_title(); ?></h1>
                <div class="outlet-meta d-flex flex-wrap gap-3 text-muted mb-4">
                    <?php if ( $address ) : ?>
                        <span><i class="fas fa-map-marker-alt text-primary me-2"></i><?php echo esc_html( $address ); ?></span>
                    <?php endif; ?>
                    <?php if ( $phone ) : ?>
                        <a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', $phone ) ); ?>" class="text-success fw-bold">
                            <i class="fab fa-whatsapp me-2"></i><?php echo esc_html( $phone ); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="outlet-actions d-flex gap-2 flex-wrap mb-4">
                    <?php if ( $maps ) : ?>
                        <a href="<?php echo esc_url( $maps ); ?>" target="_blank" class="btn btn--primary">
                            <i class="fas fa-location-arrow me-2"></i> Buka di Google Maps
                        </a>
                    <?php endif; ?>
                    <?php if ( $phone ) : ?>
                        <a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', $phone ) ); ?>" target="_blank" class="btn btn--brown">
                            <i class="fab fa-whatsapp me-2"></i> Chat Outlet
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <div class="outlet-gallery-section">
                <h2 class="gallery-title fw-bold mb-3">Galeri Venue &amp; Menu</h2>
                <div class="outlet-gallery-grid-wrapper entry-content">
                    <?php
                    /**
                     * Tambahkan blok "Galeri" standar WordPress ke konten pos Outlet.
                     * JavaScript (main.js) akan membuatnya dapat diklik untuk lightbox popup.
                     */
                    the_content();
                    ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php
endwhile;

get_footer();
