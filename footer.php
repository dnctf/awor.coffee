<?php
/**
 * The template for displaying the footer (Awor Coffee - Final Responsive)
 * - Link Footer Responsif murni (Ditumpuk ke bawah, TANPA dropdown/akordion).
 * - Integrasi CSS Single Product & My Account Dashboard yang rapi tanpa duplikasi.
 * - Integrasi Modals.
 *
 * @package AworCoffeeTheme
 */
?>
</main> <style>
/* ==============================================
   FOOTER STYLES - RESPONSIVE STACKING LAYOUT
   ============================================== */
.site-footer {
    background-color: <?php echo esc_attr(get_theme_mod('awor_footer_bg', '#2a2a2a')); ?>;
    color: <?php echo esc_attr(get_theme_mod('awor_footer_text', '#ffffff')); ?>;
    padding: <?php echo esc_attr(get_theme_mod('awor_footer_padding_v', '3')); ?>rem 0 1rem;
    position: relative;
    z-index: 10;
}
.footer-container {
    max-width: <?php echo esc_attr(get_theme_mod('awor_container_max_width', '1320')); ?>px;
    margin: 0 auto;
    padding: 0 24px;
}
.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 40px;
    margin-bottom: 40px;
}
.footer-widget__title { 
    color: #fff; 
    font-size: 1.1rem; 
    font-weight: 700; 
    margin-top: 0;
    margin-bottom: 20px; 
    text-transform: uppercase; 
    letter-spacing: 1px; 
}
.footer-widget__list { 
    list-style: none; 
    padding: 0; 
    margin: 0; 
    display: flex; 
    flex-direction: column; 
    gap: 12px; 
}
.footer-widget__list a, .footer__social a, .contact-item a {
    color: <?php echo esc_attr(get_theme_mod('awor_footer_link', '#888888')); ?>;
    text-decoration: none;
    transition: 0.2s;
    font-size: 0.95rem;
    display: inline-block; 
    padding: 2px 0;
}
.footer-widget__list a:hover, .footer__social a:hover, .contact-item a:hover {
    color: <?php echo esc_attr(get_theme_mod('awor_footer_link_hover', '#ffffff')); ?>;
}
.footer-contact-info { margin-top: 15px; font-size: 0.95rem; color: #aaa; line-height: 1.6; }
.contact-item { margin-bottom: 10px; }
.footer__social { display: flex; flex-direction: column; gap: 15px; }
.footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 20px;
    text-align: center;
    font-size: 0.85rem;
    color: #888;
}

/* FIX MOBILE RESPONSIVE FOOTER (Tanpa Dropdown, Susun Rapi 1 Kolom) */
@media (max-width: 992px) {
    .footer-grid { grid-template-columns: 1fr 1fr; gap: 30px; }
}
@media (max-width: 576px) {
    .footer-grid {
        display: flex;
        flex-direction: column;
        gap: 30px;
    }
    .footer-widget {
        border-bottom: 1px solid rgba(255,255,255,0.05);
        padding-bottom: 25px;
    }
    .footer-widget:last-child { border-bottom: none; padding-bottom: 0; }
    .footer-widget__title { margin-bottom: 15px; font-size: 1.2rem; color: #fff; }
    .footer-widget__list a, .footer__social a { padding: 6px 0; font-size: 1rem; display: block; }
}

/* FAB WhatsApp */
.whatsapp-fab {
    position: fixed; bottom: 25px; right: 25px; background-color: #25d366; color: #fff;
    width: 55px; height: 55px; border-radius: 50%; display: flex; align-items: center;
    justify-content: center; font-size: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    z-index: 100; transition: transform 0.2s; text-decoration: none;
}
.whatsapp-fab:hover { transform: scale(1.1); color: #fff; }


/* ==============================================
   CSS WOOCOMMERCE: SINGLE PRODUCT & MY ACCOUNT
   ============================================== */

/* SINGLE PRODUCT */
.awor-single-product .product-container {
    display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start;
    background: #fff; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 2rem; margin-bottom: 2rem;
}
.awor-single-product .product-gallery { position: relative; }
.awor-single-product .product-badges { position: absolute; top: 16px; left: 16px; z-index: 10; display: flex; flex-direction: column; gap: 8px; }
.awor-single-product .badge { padding: 6px 14px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border-radius: 40px; background: #fff; color: #333; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.awor-single-product .badge.sale { background: #ef4444; color: #fff; }
.awor-single-product .badge.new { background: #10b981; color: #fff; }
.awor-single-product .product-title { font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--primary, #2a2a2a); }
.awor-single-product .product-price { font-size: 1.8rem; font-weight: 700; margin: 0.5rem 0 1rem; color: var(--accent, #c49a6c); }
.awor-single-product .product-short-description { margin: 1rem 0; line-height: 1.6; color: #555; }
.awor-single-product .single_add_to_cart_button { padding: 0.8rem 2rem; background: var(--accent, #c49a6c); border-radius: 40px; font-weight: 700; border:none; color:#fff; transition: all 0.2s; }
.awor-single-product .single_add_to_cart_button:hover { background: var(--primary, #2a2a2a); transform: translateY(-2px); color:#fff; }
@media (max-width: 768px) {
    .awor-single-product .product-container { grid-template-columns: 1fr; padding: 1.5rem; }
    .awor-single-product .product-title { font-size: 1.6rem; }
    .awor-single-product .product-price { font-size: 1.5rem; }
}

/* MY ACCOUNT DASHBOARD */
.awor-account-dashboard { font-family: var(--font-main); color: var(--primary); max-width: 1280px; margin: 0 auto; padding: 20px 0; }
.dashboard-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; margin: 30px 0; }
.dashboard-card { background: #fff; border-radius: 12px; padding: 24px 20px; text-decoration: none; color: var(--primary); border: 1px solid #eee; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05); transition: 0.25s; position: relative; overflow: hidden; }
.dashboard-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--accent); transform: scaleX(0); transform-origin: left; transition: transform 0.3s ease; }
.dashboard-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08); border-color: var(--accent); }
.dashboard-card:hover::before { transform: scaleX(1); }
.dashboard-card i { font-size: 2.2rem; margin-bottom: 16px; color: var(--accent); transition: 0.25s; }
.dashboard-card h4 { font-size: 1.2rem; font-weight: 700; margin: 0 0 6px; }
.dashboard-card p { font-size: 0.85rem; color: #666; margin: 0; line-height: 1.4; }
.awor-account-content { background: #fff; border-radius: 12px; padding: 30px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05); border: 1px solid #eee; }
.awor-account-content input, .awor-account-content select, .awor-account-content textarea { width: 100%; padding: 12px 16px; border: 1px solid #eee; border-radius: 8px; font-size: 0.95rem; transition: 0.25s; }
.awor-account-content input:focus { border-color: var(--accent); outline: none; }
.awor-account-content button[type="submit"], .awor-account-content .button { background: var(--accent); color: white; border: none; padding: 14px 32px; border-radius: 40px; font-weight: 600; cursor: pointer; transition: 0.25s; }
.awor-account-content button[type="submit"]:hover { background: var(--primary); transform: translateY(-2px); }
@media (max-width: 768px) {
    .dashboard-cards { grid-template-columns: 1fr 1fr; }
    .awor-account-content { padding: 20px 16px; }
}
@media (max-width: 480px) {
    .dashboard-cards { grid-template-columns: 1fr; }
}
</style>

<footer id="colophon" class="site-footer">
    <div class="footer-container">
        <div class="footer-grid">
            
            <?php // WIDGET 1: LOGO & KONTAK ?>
            <div class="footer-widget">
                <div class="footer-widget__logo mb-3">
                    <?php
                    $footer_logo = get_theme_mod('awor_footer_logo'); 
                    $footer_logo_height = get_theme_mod('awor_footer_logo_height', '35'); 

                    if ($footer_logo) {
                        echo '<a href="'.esc_url(home_url('/')).'"><img src="'.esc_url($footer_logo).'" alt="'.get_bloginfo('name').'" style="height: '.esc_attr($footer_logo_height).'px; width: auto; max-height: none; display:block;"></a>';
                    } elseif (has_custom_logo()) {
                        $custom_logo_id = get_theme_mod( 'custom_logo' );
                        $logo_url = wp_get_attachment_image_url( $custom_logo_id , 'full' );
                        echo '<a href="'.esc_url(home_url('/')).'"><img src="'.esc_url($logo_url).'" alt="'.get_bloginfo('name').'" style="height: '.esc_attr($footer_logo_height).'px; width: auto; max-height: none; display:block;"></a>';
                    } else {
                        echo '<a href="'.esc_url(home_url('/')).'" style="font-size:1.8rem; font-weight:800; color:#fff; text-decoration:none;">'.get_bloginfo('name').'</a>';
                    }
                    ?>
                </div>

                <div class="footer-contact-info">
                    <?php
                    $address = get_theme_mod('awor_contact_address');
                    $phone   = get_theme_mod('awor_contact_phone');

                    if ($address) : ?>
                        <div class="contact-item address"><i class="fas fa-map-marker-alt me-2"></i> <?php echo nl2br(esc_html($address)); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($phone) : ?>
                        <div class="contact-item phone">
                            <i class="fas fa-phone-alt me-2"></i> 
                            <a href="https://wa.me/<?php echo esc_attr(preg_replace('/[^+0-9]/', '', $phone)); ?>">
                                <?php echo esc_html($phone); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php $payment_img = get_theme_mod('awor_payment_img'); if ($payment_img) : ?>
                    <div style="margin-top: 20px;">
                        <img src="<?php echo esc_url($payment_img); ?>" alt="Metode Pembayaran" style="max-height: 35px; width: auto; opacity:0.9;">
                    </div>
                <?php endif; ?>
            </div>

            <?php // WIDGET 2: QUICK LINKS ?>
            <div class="footer-widget">
                <h4 class="footer-widget__title">Informasi</h4>
                <?php
                if (has_nav_menu('footer_help')) { 
                    wp_nav_menu([
                        'theme_location' => 'footer_help',
                        'menu_class'     => 'footer-widget__list',
                        'container'      => false,
                        'depth'          => 1, // Memastikan tidak ada dropdown bertingkat
                    ]);
                } else {
                    echo '<p style="color:#888; font-size:0.85rem;">Set menu di wp-admin > Appearance > Menus (Footer Menu Help)</p>';
                }
                ?>
            </div>

            <?php // WIDGET 3: TENTANG KAMI ?>
            <div class="footer-widget">
                <h4 class="footer-widget__title">Awor Coffee</h4>
                <ul class="footer-widget__list">
                    <li><a href="<?php echo esc_url(home_url('/outlets')); ?>">Lokasi Store</a></li>
                    <li><a href="<?php echo esc_url(home_url('/events')); ?>">Events & Promo</a></li>
                    <li><a href="<?php echo esc_url(home_url('/careers')); ?>">Karir / Lowongan</a></li>
                </ul>
            </div>

            <?php // WIDGET 4: SOCIAL MEDIA ?>
            <div class="footer-widget">
                 <h4 class="footer-widget__title">Ikuti Kami</h4>
                 <div class="footer__social">
                    <?php
                    $instagram = get_theme_mod('awor_instagram_url');
                    $facebook  = get_theme_mod('awor_facebook_url');
                    $tiktok    = get_theme_mod('awor_tiktok_url');
                    ?>
                    <?php if ($instagram) : ?><a href="<?php echo esc_url($instagram); ?>" target="_blank"><i class="fab fa-instagram me-2"></i> Instagram</a><?php endif; ?>
                    <?php if ($facebook) : ?><a href="<?php echo esc_url($facebook); ?>" target="_blank"><i class="fab fa-facebook-f me-2"></i> Facebook</a><?php endif; ?>
                    <?php if ($tiktok) : ?><a href="<?php echo esc_url($tiktok); ?>" target="_blank"><i class="fab fa-tiktok me-2"></i> TikTok</a><?php endif; ?>
                 </div>
            </div>

        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> <?php echo esc_html(get_theme_mod('awor_footer_copyright', get_bloginfo('name') . '. All Rights Reserved.')); ?></p>
        </div>
    </div>
</footer>

<?php // ============================================================
      // MODALS (Search, Promo, Account, Cart) & Toast
      // ============================================================ ?>

<div class="modal fade" id="searchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold">Cari Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <input type="text" id="ajax-search-input" class="form-control w-100" placeholder="Ketik nama kopi..." name="s" autocomplete="off" style="padding: 15px; border-radius: 12px; border: 2px solid #eee; background:#fafafa; font-size:1.1rem;" />
                    <input type="hidden" name="post_type" value="product" />
                    <button type="submit" class="btn btn-dark w-100 mt-3 py-3" style="border-radius:12px; font-weight:bold; background:var(--primary); color:#fff; border:none;">CARI SEKARANG</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ( is_front_page() ) : 
    $ad_image = get_theme_mod('awor_marketplace_banner_image'); 
    if ( $ad_image ) : ?>
    <div class="modal fade" id="promoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 overflow-hidden" style="border-radius: 20px;">
                <div class="modal-body p-0 position-relative">
                    <button type="button" class="btn-close position-absolute top-0 end-0 m-3 z-3" data-bs-dismiss="modal" style="filter: invert(1); background-color: rgba(255,255,255,0.8); padding: 10px; border-radius: 50%; box-shadow:0 2px 5px rgba(0,0,0,0.2);"></button>
                    <img src="<?php echo esc_url($ad_image); ?>" class="w-100" style="height: auto; max-height:400px; object-fit: cover; display:block;">
                    <div class="p-4 text-center bg-white">
                        <h4 class="fw-bold" style="color:var(--primary);">Spesial Hari Ini!</h4>
                        <p class="text-muted small mb-4">Cek koleksi produk terbaru kami yang baru saja restock hari ini.</p>
                        <a href="<?php echo wc_get_page_permalink('shop'); ?>" class="btn w-100 py-3 fw-bold" style="border-radius: 12px; background:var(--primary); color:#fff; text-decoration:none; display:inline-block;">BELANJA SEKARANG</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; 
endif; ?>

<?php if (class_exists('WooCommerce')) : ?>
<div class="modal fade" id="accountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px; overflow: hidden; border:none; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
            <?php if ( is_user_logged_in() ) : $user = wp_get_current_user(); ?>
                <div class="modal-header border-0 p-4 pb-0" style="background:var(--bg-light);">
                    <div class="d-flex align-items-center">
                        <?php echo get_avatar($user->ID, 60, '', '', ['class' => 'rounded-circle me-3', 'style' => 'border:2px solid var(--accent);']); ?>
                        <div>
                            <h5 class="fw-bold mb-0" style="color:var(--primary);"><?php echo esc_html($user->display_name); ?></h5>
                            <small class="text-muted"><?php echo esc_html($user->user_email); ?></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" style="background:var(--bg-light);">
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                        <?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : if($endpoint == 'customer-logout') continue; ?>
                            <li>
                                <a href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>" class="d-flex justify-content-between align-items-center p-3 text-decoration-none bg-white shadow-sm" style="border-radius:10px; color:var(--primary); font-weight:600; border:1px solid #eee;">
                                    <?php echo esc_html($label); ?> <i class="fas fa-chevron-right small text-muted"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="modal-footer border-0 p-4 pt-0" style="background:var(--bg-light);">
                    <a href="<?php echo esc_url(wp_logout_url(home_url())); ?>" class="btn w-100 py-3 fw-bold" style="border-radius:12px; background:#ef4444; color:#fff; text-decoration:none; display:inline-block; text-align:center;">KELUAR AKUN <i class="fas fa-sign-out-alt ms-2"></i></a>
                </div>
            <?php else : ?>
                <div class="modal-body p-4 p-md-5 position-relative bg-white">
                    <button type="button" class="btn-close position-absolute top-0 end-0 m-4" data-bs-dismiss="modal"></button>
                    <div class="text-center">
                        <h3 class="fw-bold mb-4" style="color:var(--primary);">Selamat Datang</h3>
                        <ul class="nav nav-pills nav-justified mb-4" id="loginTab" role="tablist" style="background:#f3f4f6; border-radius:12px; padding:5px;">
                            <li class="nav-item" role="presentation"><button class="nav-link active fw-bold w-100" data-bs-toggle="pill" data-bs-target="#panel-masuk" type="button" style="border-radius:8px; color:var(--primary);">Masuk</button></li>
                            <li class="nav-item" role="presentation"><button class="nav-link fw-bold w-100" data-bs-toggle="pill" data-bs-target="#panel-daftar" type="button" style="border-radius:8px; color:var(--primary);">Daftar</button></li>
                        </ul>
                        <style>.nav-pills .nav-link.active { background-color: #fff !important; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }</style>
                        <div class="tab-content text-start" id="loginTabContent">
                            <div class="tab-pane fade show active" id="panel-masuk">
                                <?php woocommerce_login_form(); ?>
                            </div>
                            <div class="tab-pane fade" id="panel-daftar">
                                <form method="post" class="woocommerce-form woocommerce-form-register register">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-muted">Email Address *</label>
                                        <input type="email" name="email" class="form-control p-3 bg-light" style="border-radius:10px; border:1px solid #eee;" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-muted">Password *</label>
                                        <input type="password" name="password" class="form-control p-3 bg-light" style="border-radius:10px; border:1px solid #eee;" required>
                                    </div>
                                    <button type="submit" name="register" class="btn w-100 py-3 fw-bold border-0" style="border-radius:12px; background:var(--primary); color:#fff;">Daftar Sekarang</button>
                                    <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="cartModalCentered" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold" style="color:var(--primary);"><i class="fas fa-shopping-bag me-2"></i> Keranjang Belanja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="widget_shopping_cart_content">
                    <?php if(class_exists('WooCommerce')) woocommerce_mini_cart(); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $wa_phone = get_theme_mod('awor_contact_phone'); ?>
<a href="https://wa.me/<?php echo esc_attr(preg_replace('/[^+0-9]/', '', $wa_phone ? $wa_phone : '6282334296701')); ?>" class="whatsapp-fab" target="_blank" rel="noopener">
    <i class="fab fa-whatsapp"></i>
</a>

<div id="awor-toast-container" class="position-fixed bottom-0 end-0 p-3" style="z-index: 1060; pointer-events: none;"></div>
<template id="toast-template">
    <div class="toast awor-toast-animate align-items-center text-white border-0 shadow-lg mb-3" role="alert" aria-live="assertive" aria-atomic="true" style="border-radius: 12px; overflow: hidden; pointer-events: auto; position: relative;">
        <div class="d-flex p-3 align-items-center">
            <i class="toast-icon fs-4 me-3"></i>
            <div class="toast-body ps-0" style="font-weight: 600; font-size: 0.95rem; line-height: 1.4;"><span class="toast-message"></span></div>
            <button type="button" class="btn-close btn-close-white ms-auto flex-shrink-0" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-progress-track" style="height: 4px; width: 100%; background: rgba(255,255,255,0.2); position: absolute; bottom: 0; left: 0;">
            <div class="toast-progress-bar" style="height: 100%; width: 100%; background: rgba(255,255,255,0.7);"></div>
        </div>
    </div>
</template>

<?php
$has_auth_error = false;
$auth_error_msg = '';
if ( isset($_POST['login']) && !is_user_logged_in() ) {
    $has_auth_error = true;
    $auth_error_msg = 'Username atau Password salah. Silakan periksa kembali.';
} elseif ( isset($_POST['register']) && !is_user_logged_in() ) {
    $has_auth_error = true;
    $auth_error_msg = 'Pendaftaran gagal. Email mungkin sudah terdaftar.';
}
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function showAworToast(message, type = 'error') {
        const container = document.getElementById('awor-toast-container');
        const template = document.getElementById('toast-template');
        if (!container || !template) return;
        const clone = template.content.cloneNode(true);
        const toastEl = clone.querySelector('.toast');
        const msgEl = clone.querySelector('.toast-message');
        const iconEl = clone.querySelector('.toast-icon');
        msgEl.innerHTML = message;
        if (type === 'error') {
            toastEl.classList.add('bg-danger'); iconEl.classList.add('fas', 'fa-exclamation-circle');
        } else if (type === 'success') {
            toastEl.classList.add('bg-success'); iconEl.classList.add('fas', 'fa-check-circle');
        }
        container.appendChild(toastEl);
        const bsToast = new bootstrap.Toast(toastEl, { delay: 4000 });
        bsToast.show();
        const progressBar = toastEl.querySelector('.toast-progress-bar');
        if (progressBar) {
            progressBar.style.transition = 'width 4s linear';
            setTimeout(() => { progressBar.style.width = '0%'; }, 50);
        }
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }
    <?php if ( $has_auth_error ) : ?>
        showAworToast('<?php echo addslashes($auth_error_msg); ?>', 'error');
        const accountModalEl = document.getElementById('accountModal');
        if (accountModalEl) {
            const accountModal = new bootstrap.Modal(accountModalEl);
            accountModal.show();
        }
    <?php endif; ?>
});
</script>
<?php wp_footer(); ?>
</body>
</html>