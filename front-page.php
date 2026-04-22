<?php
/**
 * Template Homepage Awor Coffee — Redesign "Editorial Luxury"
 * UX Flow: Preloader (Site Logo) → Full Video Hero → Photo Collage → Promo Slider 21:9 → New Arrivals → Marketplace → Events → Outlets → Discover (Blog) → Service CTA
 * Fitur Ekstra: Page Transition, Scroll Reveal Animations, Fluid Typography, Modal Outlet Maps, Snap Scroll, CSS Terpusat.
 *
 * @package AworCoffeeTheme
 */

get_header();

// ─── PENCEGAHAN ERROR WOOCOMMERCE & DATABASE (ANTI-WSOD) ────────────────────────
$woo_active = class_exists( 'WooCommerce' );

// ─── MENGAMBIL LOGO UTAMA UNTUK PRELOADER ────────────────────────
$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : '';

// ─── CUSTOMIZER SETTINGS (HERO VIDEO & GALLERY) ────────────────────────
$hero_video_id  = get_theme_mod( 'awor_hero_video_file', '' );
$hero_video_url = '';
if ( $hero_video_id && is_numeric( $hero_video_id ) ) {
    $video_attachment = wp_get_attachment_url( $hero_video_id );
    if ( $video_attachment ) {
        $hero_video_url = $video_attachment;
    }
} elseif ( filter_var( $hero_video_id, FILTER_VALIDATE_URL ) ) {
    $hero_video_url = $hero_video_id;
}

$hero_poster = get_theme_mod( 'awor_hero_video_poster', 'https://placehold.co/1920x1080/1a1a1a/d4a373?text=Awor+Video+Poster' );
$gallery_1   = get_theme_mod( 'awor_hero_gallery_1', 'https://placehold.co/800x800/1a1a1a/ffffff?text=Gallery+1+(Large)' );
$gallery_2   = get_theme_mod( 'awor_hero_gallery_2', 'https://placehold.co/400x400/2a2a2a/ffffff?text=Gallery+2' );
$gallery_3   = get_theme_mod( 'awor_hero_gallery_3', 'https://placehold.co/400x400/3a3a3a/ffffff?text=Gallery+3' );
$gallery_4   = get_theme_mod( 'awor_hero_gallery_4', 'https://placehold.co/400x400/4a4a4a/ffffff?text=Gallery+4' );
$gallery_5   = get_theme_mod( 'awor_hero_gallery_5', 'https://placehold.co/400x400/5a5a5a/ffffff?text=Gallery+5' );

$hero_title         = get_theme_mod( 'awor_hero_title', 'Your Other Half' );
$hero_subtitle      = get_theme_mod( 'awor_hero_subtitle', 'Specialty coffee crafted with passion and precision' );
$hero_kicker        = get_theme_mod( 'awor_hero_kicker', 'Est. 2013 · Specialty Coffee' );
$hero_btn_shop_text = get_theme_mod( 'awor_hero_btn_text', 'Explore Menu' );
$hero_btn_shop_link = get_theme_mod( 'awor_hero_btn_link', $woo_active && function_exists('wc_get_page_permalink') ? wc_get_page_permalink( 'shop' ) : home_url('/shop/') );

// ─── PROMO BANNER 21:9 (2 MARKETING, 2 SALES) ──────────────────────
$promo_mkt_1 = get_option('awor_promo_mkt_1', '');
$promo_mkt_2 = get_option('awor_promo_mkt_2', '');
$promo_sls_1 = get_option('awor_promo_sls_1', '');
$promo_sls_2 = get_option('awor_promo_sls_2', '');

$promo_banners = array_filter([$promo_mkt_1, $promo_mkt_2, $promo_sls_1, $promo_sls_2]);
if ( empty($promo_banners) ) {
    $promo_banners = [
        'https://placehold.co/2100x900/1a1a1a/d4a373?text=Promo+Marketing+1+(21:9)',
        'https://placehold.co/2100x900/1a1a1a/d4a373?text=Promo+Marketing+2+(21:9)',
        'https://placehold.co/2100x900/f5f5f5/1a1a1a?text=Promo+Sales+1+(21:9)',
        'https://placehold.co/2100x900/f5f5f5/1a1a1a?text=Promo+Sales+2+(21:9)',
    ];
}

// ─── OTHER SECTIONS ──────────────────────────────────────────────
$tokopedia_link = get_theme_mod( 'awor_tokopedia_url', '' );
$shopee_link    = get_theme_mod( 'awor_shopee_url', '' );
$market_banner  = get_theme_mod( 'awor_marketplace_banner_image', '' );
$market_heading = get_theme_mod( 'awor_marketplace_heading', 'Find Us on Marketplaces' );
$market_subtext = get_theme_mod( 'awor_marketplace_subtext', 'Buy your favorite coffee products easier and safer.' );

$events_title       = get_theme_mod( 'awor_events_title', 'Upcoming Events' );
$events_count       = absint( get_theme_mod( 'awor_events_count', 6 ) );
$outlet_title       = get_theme_mod( 'awor_outlet_title', 'Our Outlets' );
$new_arrivals_title = get_theme_mod( 'awor_new_arrivals_title', 'New Arrivals' );
$new_arrivals_count = absint( get_theme_mod( 'awor_new_arrivals_count', 4 ) );

$show_events      = get_theme_mod( 'awor_show_events', '1' );
$show_outlets     = get_theme_mod( 'awor_show_product_cats', '1' ); 
$show_categories  = get_theme_mod( 'awor_show_new_arrivals', '1' );
$show_market      = get_theme_mod( 'awor_show_marketplace', '1' );

// ─── SAFE HELPER: SECTION HEADING ───────────────────────────────
if ( ! function_exists( 'awor_section_head' ) ) {
    function awor_section_head( $label, $title, $sub = '', $align = 'left' ) {
        $t = esc_html( $title );
        if ( strpos( $title, ' ' ) !== false ) {
            $parts = explode( ' ', $title, 2 );
            $t = '<em class="fp-title-em">' . esc_html( $parts[0] ) . '</em> ' . esc_html( $parts[1] );
        }
        $cls = ( $align === 'center' ) ? 'fp-section-head--center' : '';
        $sub_html = $sub ? '<p class="fp-section-sub">' . esc_html( $sub ) . '</p>' : '';
        
        return "<div class='fp-section-head {$cls} reveal'><span class='fp-label'>" . esc_html( $label ) . "</span><h2 class='fp-heading'>{$t}</h2><div class='fp-bar'></div>{$sub_html}</div>";
    }
}

wp_enqueue_style( 'swiper', 'https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css', [], '10' );
wp_enqueue_style( 'awor-gfonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,500;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap', [], null );
?>

<div id="awor-preloader">
    <div class="preloader-logo-wrap">
        <?php if ( $logo_preloader ) : ?>
            <img src="<?php echo esc_url($logo_preloader); ?>" alt="Loading" style="height:100%; width:auto; object-fit:contain;">
        <?php else : ?>
            <div style="display:flex; align-items:center; justify-content:center; width:80px; height:80px; background:var(--accent, #d4a373); border-radius:15px;">
                <span class="preloader-logo-text" style="color:#fff; font-weight:bold; font-size:2rem;">A</span>
            </div>
        <?php endif; ?>
    </div>
    <div class="preloader-bar-container">
        <div class="preloader-bar"></div>
    </div>
</div>

<script>
    // Fail-safe manual trigger if JS errors out later
    setTimeout(function() {
        var p = document.getElementById('awor-preloader');
        if (p && p.style.display !== 'none') { p.style.opacity = '0'; setTimeout(function() { p.style.display = 'none'; }, 600); }
    }, 1500);
</script>

<main class="fp-main" id="main-content">

    <section class="fp-hero-video-section">
        <?php if ( ! empty( $hero_video_url ) ) : ?>
            <video class="fp-hero-video-bg" id="heroVideoBg" playsinline autoplay muted loop disablePictureInPicture poster="<?php echo esc_url( $hero_poster ); ?>">
                <source src="<?php echo esc_url( $hero_video_url ); ?>" type="video/mp4">
            </video>
        <?php else : ?>
            <img src="<?php echo esc_url( $hero_poster ); ?>" class="fp-hero-video-bg" id="heroVideoBg" alt="Awor Hero">
        <?php endif; ?>
        
        <div class="fp-hero-overlay-dark"></div>
        
        <div class="fp-hero-content-centered">
            <span class="fp-hero-kicker-center"><?php echo esc_html( $hero_kicker ); ?></span>
            <h1 class="fp-hero-title-center"><?php echo esc_html( $hero_title ); ?></h1>
            <p class="fp-hero-sub-center"><?php echo esc_html( $hero_subtitle ); ?></p>
            <div class="fp-hero-btns">
                <a href="<?php echo esc_url( $hero_btn_shop_link ); ?>" class="fp-btn-luxury fp-btn-luxury--primary transition-link"><?php echo esc_html( $hero_btn_shop_text ); ?> <i class="fas fa-arrow-right" style="margin-left:8px;"></i></a>
                <a href="#discover" class="fp-btn-luxury fp-btn-luxury--ghost">Discover Stories</a>
            </div>
        </div>
    </section>

    <section class="fp-collage-section reveal">
        <div class="awor-collage-grid">
            <div class="collage-img-box cb-1"><img src="<?php echo esc_url( $gallery_1 ); ?>" alt="Awor Gallery 1" loading="lazy"></div>
            <div class="collage-img-box cb-2"><img src="<?php echo esc_url( $gallery_2 ); ?>" alt="Awor Gallery 2" loading="lazy"></div>
            <div class="collage-img-box cb-3"><img src="<?php echo esc_url( $gallery_3 ); ?>" alt="Awor Gallery 3" loading="lazy"></div>
            <div class="collage-img-box cb-4"><img src="<?php echo esc_url( $gallery_4 ); ?>" alt="Awor Gallery 4" loading="lazy"></div>
            <div class="collage-img-box cb-5"><img src="<?php echo esc_url( $gallery_5 ); ?>" alt="Awor Gallery 5" loading="lazy"></div>
        </div>
    </section>

    <section class="fp-promo-section reveal reveal-zoom">
        <div class="swiper fp-promo-swiper">
            <div class="swiper-wrapper">
                <?php foreach($promo_banners as $banner_img): if(!empty($banner_img)): ?>
                    <div class="swiper-slide">
                        <img src="<?php echo esc_url($banner_img); ?>" alt="Promo Banner" loading="lazy">
                    </div>
                <?php endif; endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </section>

    <?php if ( $show_categories && $woo_active ) : ?>
    <section class="fp-section reveal">
        <div class="fp-wrap">
            <div class="fp-head-row">
                <?php echo awor_section_head( 'New', $new_arrivals_title, 'Latest collection ready to delight your palate' ); ?>
                <a href="<?php echo esc_url( function_exists('wc_get_page_permalink') ? wc_get_page_permalink( 'shop' ) . '?orderby=date' : home_url('/shop/?orderby=date') ); ?>" class="fp-link-all transition-link">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php
            $new_products = new WP_Query( [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => $new_arrivals_count,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'meta_query'     => [ [ 'key' => '_stock_status', 'value' => 'instock' ] ]
            ] );
            
            if ( $new_products->have_posts() ) : ?>
            <div class="fp-cat-grid fp-cat-grid--<?php echo esc_attr( $new_arrivals_count ); ?>col">
                <?php $idx = 0; while ( $new_products->have_posts() ) : $new_products->the_post(); 
                    
                    $img_url = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
                    if ( ! $img_url ) { 
                        $img_url = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('medium') : 'https://placehold.co/400x400/2a2a2a/ffffff?text=Awor+Coffee'; 
                    }
                    
                    $price_html = '';
                    if ( function_exists('wc_get_product') ) {
                        $_product = wc_get_product( get_the_ID() );
                        if ( $_product && is_object($_product) ) {
                            $price_html = $_product->get_price_html();
                        }
                    }

                    $is_featured = ( $idx === 0 );
                    $is_new = ( strtotime( get_the_date('Y-m-d H:i:s') ) > strtotime( '-30 days' ) );
                    $delay_class = 'delay-' . min($idx, 3);
                ?>
                <a href="<?php echo esc_url( get_permalink() ); ?>" class="fp-cat-card transition-link reveal reveal-zoom <?php echo $delay_class; ?> <?php echo $is_featured ? ' fp-cat-card--featured' : ''; ?>">
                    <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" class="fp-cat-img" loading="lazy">
                    <div class="fp-cat-overlay">
                        <h3 class="fp-cat-name"><?php echo esc_html( get_the_title() ); ?></h3>
                        <span class="fp-cat-count"><?php echo wp_kses_post( $price_html ); ?></span>
                        <?php if ( $is_new ) : ?><span class="fp-new-badge">New</span><?php endif; ?>
                        <span class="fp-cat-cta">View Product <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
                <?php $idx++; endwhile; wp_reset_postdata(); ?>
            </div>
            <?php else : ?>
                <p class="fp-empty reveal">No new products yet.</p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $show_market ) : ?>
    <section class="fp-section fp-section--tinted reveal">
        <div class="fp-wrap">
            <div class="fp-market-card shadow-sm border-0">
                <div class="fp-market-text">
                    <span class="fp-label">Online Shopping</span>
                    <h2 class="fp-heading"><?php echo esc_html( $market_heading ); ?></h2>
                    <p class="fp-market-sub"><?php echo esc_html( $market_subtext ); ?></p>
                    <div class="fp-market-btns">
                        <?php if ( $woo_active ) : ?><a href="<?php echo esc_url( function_exists('wc_get_page_permalink') ? wc_get_page_permalink( 'shop' ) : home_url('/shop/') ); ?>" class="fp-btn fp-btn--outline transition-link"><i class="fas fa-globe"></i> Web Store</a><?php endif; ?>
                        <?php if ( $tokopedia_link ) : ?><a href="<?php echo esc_url( $tokopedia_link ); ?>" target="_blank" class="fp-btn fp-btn--toko"><i class="fas fa-shopping-bag"></i> Tokopedia</a><?php endif; ?>
                        <?php if ( $shopee_link ) : ?><a href="<?php echo esc_url( $shopee_link ); ?>" target="_blank" class="fp-btn fp-btn--shopee"><i class="fas fa-shopping-cart"></i> Shopee</a><?php endif; ?>
                    </div>
                </div>
                <div class="fp-market-visual">
                    <?php if ( $market_banner ) : ?><img src="<?php echo esc_url( $market_banner ); ?>" alt="Marketplace Banner" class="fp-market-img" loading="lazy"><?php else : ?><div class="fp-market-placeholder"><i class="fas fa-box-open"></i></div><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $show_events ) : ?>
    <section class="fp-section reveal">
        <div class="fp-wrap">
            <div class="fp-head-row">
                <?php echo awor_section_head( 'Events', $events_title ); ?>
                <div class="fp-nav-group"><button class="fp-nav-btn fp-events-prev"><i class="fas fa-chevron-left"></i></button><button class="fp-nav-btn fp-events-next"><i class="fas fa-chevron-right"></i></button></div>
            </div>
            <div class="swiper fp-events-swiper fp-slider reveal-delay-1">
                <div class="swiper-wrapper">
                    <?php $events_q = new WP_Query( [ 'post_type' => 'mep_events', 'posts_per_page' => $events_count, 'meta_key' => 'event_date', 'orderby' => 'meta_value', 'order' => 'ASC' ] );
                    if ( $events_q->have_posts() ) : while ( $events_q->have_posts() ) : $events_q->the_post(); 
                        $ev_img = get_the_post_thumbnail_url( get_the_ID(), 'awor-medium' ) ?: 'https://placehold.co/640x400/f5f0e8/8a7560?text=Event'; 
                        $ev_date = get_post_meta( get_the_ID(), 'event_date', true ); 
                    ?>
                    <div class="swiper-slide">
                        <a href="<?php the_permalink(); ?>" class="fp-event-card transition-link">
                            <div class="fp-event-img-wrap">
                                <img src="<?php echo esc_url( $ev_img ); ?>" alt="<?php the_title_attribute(); ?>" class="fp-event-img" loading="lazy">
                                <?php if ( $ev_date ) : ?>
                                    <div class="fp-event-date-badge">
                                        <span class="fp-event-day"><?php echo date_i18n( 'd', strtotime( $ev_date ) ); ?></span>
                                        <span class="fp-event-month"><?php echo date_i18n( 'M', strtotime( $ev_date ) ); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="fp-event-body">
                                <h4 class="fp-event-title"><?php the_title(); ?></h4>
                                <span class="fp-event-cta">View Details <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </a>
                    </div>
                    <?php endwhile; wp_reset_postdata(); else : ?><div class="swiper-slide"><p class="fp-empty">No upcoming events.</p></div><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( $show_outlets ) : ?>
    <section class="fp-section fp-section--tinted reveal">
        <div class="fp-wrap">
            <div class="fp-head-row">
                <?php echo awor_section_head( 'Visit Us', $outlet_title, 'Enjoy the coffee experience directly at our outlets' ); ?>
                <div class="fp-nav-group"><button class="fp-nav-btn fp-outlets-prev"><i class="fas fa-chevron-left"></i></button><button class="fp-nav-btn fp-outlets-next"><i class="fas fa-chevron-right"></i></button></div>
            </div>
            <div class="swiper fp-outlets-swiper fp-slider reveal-delay-1">
                <div class="swiper-wrapper">
                    <?php $outlets_q = new WP_Query( [ 'post_type' => 'outlet', 'posts_per_page' => -1 ] );
                    if ( $outlets_q->have_posts() ) : while ( $outlets_q->have_posts() ) : $outlets_q->the_post(); 
                        $ol_img   = get_the_post_thumbnail_url( get_the_ID(), 'awor-medium' ) ?: 'https://placehold.co/600x400/eee/999?text=Outlet'; 
                        $ol_addr  = get_post_meta( get_the_ID(), 'alamat_outlet', true ); 
                        $ol_maps  = get_post_meta( get_the_ID(), 'link_gmaps', true ); 
                        $ol_phone = get_post_meta( get_the_ID(), 'nomor_outlet', true );
                        $ol_excerpt = get_the_excerpt();
                      ?>
                    <div class="swiper-slide h-auto">
                        <div class="fp-outlet-card d-flex flex-column h-100">
                            <div class="fp-outlet-img-wrap flex-shrink-0">
                                <img src="<?php echo esc_url( $ol_img ); ?>" alt="<?php the_title_attribute(); ?>" class="fp-outlet-img" loading="lazy">
                            </div>
                            <div class="fp-outlet-body d-flex flex-column flex-grow-1">
                                <h4 class="fp-outlet-name fw-bold mb-2"><?php the_title(); ?></h4>
                                <p class="fp-outlet-addr text-muted small flex-grow-1 mb-4"><i class="fas fa-map-marker-alt text-primary"></i> <?php echo esc_html( $ol_addr ?: 'Alamat belum diatur' ); ?></p>
                                
                                <div class="fp-outlet-actions flex-shrink-0">
                                    <?php if ( $ol_phone ) : ?>
                                        <a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', $ol_phone ) ); ?>" class="fp-btn fp-btn--wa" target="_blank"><i class="fab fa-whatsapp"></i> Hubungi</a>
                                    <?php endif; ?>
                                    <button type="button" class="fp-btn fp-btn--outline" data-bs-toggle="modal" data-bs-target="#outletDetailModal" data-title="<?php echo esc_attr(get_the_title()); ?>" data-address="<?php echo esc_attr($ol_addr); ?>" data-excerpt="<?php echo esc_attr($ol_excerpt); ?>" data-maps="<?php echo esc_url($ol_maps); ?>">
                                        Lokasi
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; wp_reset_postdata(); else : ?>
                        <div class="swiper-slide"><p class="fp-empty">No outlet data yet.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section id="discover" class="fp-section reveal">
        <div class="fp-wrap">
            <div class="fp-head-row">
                <?php echo awor_section_head( 'From Awor\'s Kitchen', 'Discover Stories', 'Stories, tips, and inspiration from the coffee world' ); ?>
                <div class="fp-nav-group"><button class="fp-nav-btn fp-blog-prev"><i class="fas fa-chevron-left"></i></button><button class="fp-nav-btn fp-blog-next"><i class="fas fa-chevron-right"></i></button></div>
            </div>
            <div class="swiper fp-blog-swiper fp-slider reveal-delay-1">
                <div class="swiper-wrapper">
                    <?php $blog_q = new WP_Query( [ 'post_type' => 'post', 'posts_per_page' => 8, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ] );
                    if ( $blog_q->have_posts() ) : while ( $blog_q->have_posts() ) : $blog_q->the_post(); $bl_img = get_the_post_thumbnail_url( get_the_ID(), 'awor-medium' ) ?: 'https://placehold.co/640x480/f5f0e8/8a7560?text=Awor+Coffee'; $bl_cats = get_the_category(); ?>
                    <div class="swiper-slide">
                        <article class="fp-blog-card">
                            <div class="fp-blog-img-wrap">
                                <img src="<?php echo esc_url( $bl_img ); ?>" alt="<?php the_title_attribute(); ?>" class="fp-blog-img" loading="lazy">
                                <div class="fp-blog-date-pill"><i class="far fa-calendar"></i> <?php echo get_the_date( 'd M Y' ); ?></div>
                            </div>
                            <div class="fp-blog-body">
                                <?php if ( ! empty( $bl_cats ) ) : ?><span class="fp-blog-cat"><?php echo esc_html( $bl_cats[0]->name ); ?></span><?php endif; ?>
                                <h3 class="fp-blog-title"><a href="<?php the_permalink(); ?>" class="transition-link"><?php the_title(); ?></a></h3>
                                <p class="fp-blog-excerpt"><?php echo wp_trim_words( get_the_excerpt(), 18, '…' ); ?></p>
                                <a href="<?php the_permalink(); ?>" class="fp-blog-read transition-link">Read More <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </article>
                    </div>
                    <?php endwhile; wp_reset_postdata(); else : ?><div class="swiper-slide"><p class="fp-empty">No articles yet.</p></div><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="fp-cta-section reveal">
        <div class="fp-wrap">
            <div class="fp-cta-card shadow-lg">
                <div class="fp-cta-text">
                    <span class="fp-label fp-label--light">Technical Support</span>
                    <h2 class="fp-cta-title">Coffee Machine Issues?</h2>
                    <p class="fp-cta-sub">Our certified technicians are ready to handle repairs & maintenance of your espresso machine. Track service progress in real-time.</p>
                </div>
                <div class="fp-cta-actions">
                    <a href="<?php echo esc_url( site_url( '/service-request' ) ); ?>" class="fp-btn fp-btn--gold fp-btn--lg transition-link"><i class="fas fa-tools"></i> Book Service</a>
                    <a href="<?php echo esc_url( site_url( '/kontak' ) ); ?>" class="fp-btn fp-btn--ghost-light transition-link">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

</main>

<div class="modal fade" id="outletDetailModal" tabindex="-1" aria-hidden="true" style="z-index:99999;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-0 bg-light px-4 pt-4 pb-3">
                <h5 class="modal-title fw-bold fs-4" id="modalOutletTitle" style="font-family:var(--font-heading);">Nama Outlet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="background-color: #e9ecef; border-radius: 50%; padding: 12px;"></button>
            </div>
            <div class="modal-body px-4 pb-4">
                <p id="modalOutletExcerpt" class="text-muted mb-4 lh-lg"></p>
                <div class="d-flex align-items-start mb-3 bg-light p-3 rounded-4 border">
                    <i class="fas fa-map-marker-alt text-primary mt-1 me-3 fs-5"></i>
                    <p id="modalOutletAddress" class="mb-0 fw-medium text-dark"></p>
                </div>
                <div class="rounded-4 overflow-hidden border shadow-sm" style="height: 350px; background: #f4f4f4; position: relative;">
                    <iframe id="modalOutletMaps" width="100%" height="100%" frameborder="0" style="border:0; position:absolute; inset:0;" allowfullscreen loading="lazy"></iframe>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 fw-bold py-2" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="modalOutletDirectLink" target="_blank" class="btn btn-primary rounded-pill px-4 fw-bold py-2" style="background:var(--accent); border:none; color:#fff;">
                    Buka di App Maps <i class="fas fa-external-link-alt ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // 1. Matikan Preloader & Trigger Reveal Check
    const preloader = document.getElementById('awor-preloader');
    const mainContent = document.getElementById('main-content');
    
    function removePreloader() {
        if (preloader) {
            preloader.style.opacity = '0';
            preloader.style.visibility = 'hidden';
            setTimeout(() => { 
                preloader.style.display = 'none'; 
                checkReveal(); // Panggil animasi reveal saat loading selesai
            }, 600);
        }
    }
    window.addEventListener('load', removePreloader);

    // 2. Fix BFCache (Tombol Back di Browser)
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            if (mainContent) mainContent.classList.remove('fade-out-screen');
            removePreloader();
        }
    });

    // 3. SCROLL REVEAL ANIMATION LOGIC (Intersection Observer)
    const revealElements = document.querySelectorAll('.reveal');
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target); // Hanya animasi satu kali
            }
        });
    }, {
        root: null,
        rootMargin: '0px',
        threshold: 0.15 // 15% elemen terlihat baru dipicu
    });

    function checkReveal() {
        revealElements.forEach(el => revealObserver.observe(el));
    }

    // 4. PARALLAX SEDERHANA UNTUK HERO VIDEO
    const heroBg = document.getElementById('heroVideoBg');
    if (heroBg) {
        window.addEventListener('scroll', function() {
            let scrollPos = window.pageYOffset;
            // Geser video/gambar sebesar 30% dari jumlah scroll
            if(scrollPos < window.innerHeight) {
                heroBg.style.transform = 'translateY(' + (scrollPos * 0.3) + 'px)';
            }
        });
    }

    // 5. Transisi Halaman Mulus (Page Fade Out)
    const transitionLinks = document.querySelectorAll('.transition-link, .fp-nav-group a, .fp-blog-title a');
    transitionLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || this.target === '_blank') return; 
            
            // Cek jika link mengarah ke ID anchor dalam halaman (misal: #discover)
            const targetUrl = this.href;
            if(targetUrl.includes('#') && targetUrl.split('#')[0] === window.location.href.split('#')[0]) {
                return; // Biarkan default scroll behavior berjalan
            }

            e.preventDefault();
            if (mainContent) mainContent.classList.add('fade-out-screen');
            if (preloader) {
                preloader.style.display = 'flex';
                void preloader.offsetWidth; // Force reflow
                preloader.style.opacity = '1';
                preloader.style.visibility = 'visible';
            }
            setTimeout(() => { window.location.href = targetUrl; }, 400);
        });
    });

    // 6. Swiper Init
    const baseSwiper = { slidesPerView: 'auto', spaceBetween: 20, grabCursor: true, watchOverflow: true, breakpoints: { 0: { slidesPerView: 1.08, spaceBetween: 14 }, 480: { slidesPerView: 1.55, spaceBetween: 16 }, 768: { slidesPerView: 2.25, spaceBetween: 20 }, 1024: { slidesPerView: 3.1, spaceBetween: 24 }, 1280: { slidesPerView: 3.5, spaceBetween: 24 } } };
    if (document.querySelector('.fp-events-swiper')) new Swiper('.fp-events-swiper', { ...baseSwiper, navigation: { prevEl: '.fp-events-prev', nextEl: '.fp-events-next' } });
    if (document.querySelector('.fp-outlets-swiper')) new Swiper('.fp-outlets-swiper', { ...baseSwiper, navigation: { prevEl: '.fp-outlets-prev', nextEl: '.fp-outlets-next' } });
    if (document.querySelector('.fp-blog-swiper')) new Swiper('.fp-blog-swiper', { ...baseSwiper, navigation: { prevEl: '.fp-blog-prev', nextEl: '.fp-blog-next' } });
    if (document.querySelector('.fp-promo-swiper')) {
        new Swiper('.fp-promo-swiper', { slidesPerView: 1, spaceBetween: 0, loop: true, autoplay: { delay: 4500, disableOnInteraction: false }, pagination: { el: '.swiper-pagination', clickable: true } });
    }

    // 7. Modal Outlet Logic
    var outletModal = document.getElementById('outletDetailModal');
    if (outletModal) {
        outletModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var title   = button.getAttribute('data-title');
            var address = button.getAttribute('data-address');
            var excerpt = button.getAttribute('data-excerpt');
            var mapsUrl = button.getAttribute('data-maps');
            
            document.getElementById('modalOutletTitle').textContent = title;
            document.getElementById('modalOutletExcerpt').innerHTML = excerpt || '<em>Tidak ada deskripsi tersedia.</em>';
            document.getElementById('modalOutletAddress').textContent = address || 'Alamat belum diatur.';
            
            var embedQuery = encodeURIComponent(title + ' ' + (address ? address : ''));
            var embedUrl = 'https://maps.google.com/maps?q=' + embedQuery + '&t=m&z=15&output=embed&iwloc=near';
            document.getElementById('modalOutletMaps').src = embedUrl;
            document.getElementById('modalOutletDirectLink').href = mapsUrl ? mapsUrl : 'https://maps.google.com/maps?q=' + embedQuery;
        });
        outletModal.addEventListener('hidden.bs.modal', function () { document.getElementById('modalOutletMaps').src = ''; });
    }
});
</script>

<?php get_footer(); ?>