<?php
/**
 * The Template for displaying all single products
 * Custom Override: AWOR Theme - Clean Single Product & Smart Notifications
 *
 * @see         https://docs.woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     1.6.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

get_header( 'shop' ); 

// Get Main Logo for Preloader & Header
$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png';
?>

<style>
    /* ========================================================
       CLEANUP WOOCOMMERCE LAYOUT (SINGLE PRODUCT)
    ======================================================== */
    .site-main { padding: 50px 0 80px; background: var(--bg-light, #fafafa); }
    .awor-single-container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    
    /* Hide Default WooCommerce Notifications to Prevent Layout Shift */
    .woocommerce-message, .woocommerce-error, .woocommerce-info { display: none !important; }

    /* Main Product Layout */
    .woocommerce div.product {
        display: flex; flex-wrap: wrap; gap: 50px; background: #fff; padding: 40px; 
        border-radius: 28px; border: 1px solid #f0e7e0; box-shadow: 0 10px 40px rgba(0,0,0,0.03);
    }
    .woocommerce div.product div.images { width: 45%; margin-bottom: 0; border-radius: 16px; overflow: hidden; }
    .woocommerce div.product div.summary { width: calc(55% - 50px); margin-bottom: 0; }
    
    /* Typography & Price */
    .woocommerce div.product .product_title { font-family: var(--font-heading, serif); font-size: 2.5rem; font-weight: 800; margin-bottom: 15px; color: var(--primary, #1a1a1a); line-height: 1.2; }
    .woocommerce div.product p.price { color: var(--accent, #c49a6c); font-size: 1.8rem; font-weight: 700; margin-bottom: 25px; }
    
    /* Form & Add to Cart Button */
    .woocommerce div.product form.cart { display: flex; gap: 15px; align-items: center; margin-top: 30px; flex-wrap: wrap; }
    .woocommerce div.product form.cart .quantity { margin: 0; }
    .woocommerce div.product form.cart .quantity .qty { width: 70px; height: 50px; border-radius: 50px; border: 1.5px solid #eee; background: #fafafa; text-align: center; font-weight: bold; }
    .woocommerce div.product form.cart .button { 
        background: var(--primary, #1a1a1a); color: #fff; border-radius: 50px; padding: 15px 35px; 
        font-weight: bold; font-size: 1rem; border: none; transition: 0.3s; flex: 1; min-width: 200px;
    }
    .woocommerce div.product form.cart .button:hover { background: var(--accent, #c49a6c); transform: translateY(-3px); box-shadow: 0 10px 20px rgba(196, 154, 108, 0.3); }
    
    /* Meta Data (SKU, Categories) */
    .product_meta { margin-top: 30px; padding-top: 20px; border-top: 1px dashed #eee; font-size: 0.9rem; color: #777; display: flex; flex-direction: column; gap: 8px; }
    .product_meta a { color: var(--primary); text-decoration: none; font-weight: 600; }
    .product_meta a:hover { color: var(--accent); }

    /* Tabs (Description & Reviews) */
    .woocommerce-tabs { margin-top: 50px; background: #fff; padding: 30px; border-radius: 24px; border: 1px solid #f0e7e0; }
    .woocommerce-tabs ul.tabs { list-style: none; padding: 0; margin: 0 0 20px; border-bottom: 2px solid #f5f5f5; display: flex; gap: 20px; }
    .woocommerce-tabs ul.tabs li { background: transparent; border: none; border-radius: 0; margin: 0; padding: 0; }
    .woocommerce-tabs ul.tabs li a { display: block; padding: 10px 0; color: #888; font-weight: 700; text-transform: uppercase; font-size: 0.9rem; text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: 0.3s; }
    .woocommerce-tabs ul.tabs li.active a, .woocommerce-tabs ul.tabs li a:hover { color: var(--primary); border-bottom-color: var(--accent); }
    
    /* ========================================================
       RELATED & UPSELL PRODUCTS GRID ESTETIK
    ======================================================== */
    .related.products, .upsells.products { margin-top: 60px; border-top: 2px solid #f5f5f5; padding-top: 40px; }
    .related.products > h2, .upsells.products > h2 { font-family: var(--font-heading, serif); font-size: 2rem; margin-bottom: 30px; text-align: center; color: var(--primary, #1a1a1a); }
    
    /* Override struktur bawaan WooCommerce */
    .related.products ul.products, .upsells.products ul.products {
        display: grid !important;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)) !important;
        gap: 30px !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    /* Styling Kartu Produk Terkait */
    .related.products ul.products li.product, .upsells.products ul.products li.product {
        width: 100% !important; margin: 0 !important;
        background: #fff; border-radius: 20px; border: 1px solid #f0e7e0;
        padding: 15px; text-align: center; transition: all 0.3s ease;
        display: flex; flex-direction: column;
    }
    .related.products ul.products li.product:hover, .upsells.products ul.products li.product:hover {
        transform: translateY(-8px); box-shadow: 0 15px 35px rgba(0,0,0,0.06); border-color: var(--accent, #c49a6c);
    }
    
    .related.products ul.products li.product img, .upsells.products ul.products li.product img {
        width: 100%; height: auto; aspect-ratio: 1/1; object-fit: cover;
        border-radius: 12px; margin-bottom: 15px;
    }
    
    .related.products ul.products li.product .woocommerce-loop-product__title, 
    .upsells.products ul.products li.product .woocommerce-loop-product__title {
        font-family: var(--font-heading, serif); font-size: 1.1rem; font-weight: 700;
        color: var(--primary, #1a1a1a); margin: 0 0 10px; padding: 0; line-height: 1.3;
    }
    
    .related.products ul.products li.product .price,
    .upsells.products ul.products li.product .price {
        font-size: 1rem; color: var(--accent, #c49a6c); font-weight: 700; margin-bottom: 15px;
    }
    
    .related.products ul.products li.product .button,
    .upsells.products ul.products li.product .button {
        margin-top: auto; padding: 10px 20px; border-radius: 50px;
        background: transparent; color: var(--primary, #1a1a1a); border: 1.5px solid #eee;
        font-size: 0.85rem; font-weight: bold; transition: 0.3s; display: inline-block;
    }
    .related.products ul.products li.product .button:hover,
    .upsells.products ul.products li.product .button:hover {
        background: var(--accent, #c49a6c); color: #fff; border-color: var(--accent, #c49a6c);
    }

    /* Responsif Layout Produk Utama & Terkait */
    @media (max-width: 900px) {
        .woocommerce div.product div.images, .woocommerce div.product div.summary { width: 100%; }
        .woocommerce div.product { padding: 25px; gap: 30px; }
    }
    @media (max-width: 560px) {
        .related.products ul.products, .upsells.products ul.products {
            grid-template-columns: repeat(2, 1fr) !important; gap: 15px !important;
        }
        .related.products ul.products li.product, .upsells.products ul.products li.product { padding: 10px; }
        .related.products ul.products li.product .woocommerce-loop-product__title { font-size: 0.95rem; }
        .related.products ul.products li.product .price { font-size: 0.9rem; }
        .related.products ul.products li.product .button { padding: 8px 12px; font-size: 0.75rem; }
    }

    /* ========================================================
       GLOBAL PRELOADER (AJAX Overlay)
    ======================================================== */
    #awor-global-preloader {
        position: fixed; inset: 0; background: rgba(255,255,255,0.9);
        z-index: 99999; display: flex; flex-direction: column; align-items: center; justify-content: center;
        opacity: 0; visibility: hidden; transition: 0.3s ease-in-out; backdrop-filter: blur(5px);
    }
    #awor-global-preloader.active { opacity: 1; visibility: visible; }
    .preloader-logo { width: 90px; animation: pulse 1.5s infinite; }
    .preloader-text { margin-top: 15px; font-weight: 700; color: var(--primary, #333); letter-spacing: 1px; font-size: 0.9rem; }
    @keyframes pulse { 0%, 100% { transform: scale(0.9); opacity: 0.6; } 50% { transform: scale(1.1); opacity: 1; } }

    /* ========================================================
       TOAST NOTIFICATION (Fallback for Errors)
    ======================================================== */
    #awor-toast {
        position: fixed; bottom: 30px; right: 30px; background: #fff; color: #333;
        padding: 16px 24px; border-radius: 12px; display: flex; align-items: center; gap: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-left: 5px solid #ef4444;
        transform: translateY(150px); opacity: 0; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        z-index: 99990; font-weight: 600; font-size: 0.9rem; max-width: 400px; line-height: 1.4;
    }
    #awor-toast.show { transform: translateY(0); opacity: 1; }
    @media (max-width: 768px) { #awor-toast { left: 20px; right: 20px; bottom: 20px; max-width: none; } }

    /* ========================================================
       SUCCESS CART POPUP MODAL
    ======================================================== */
    .awor-modal-overlay {
        position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 100000;
        display: flex; align-items: center; justify-content: center;
        opacity: 0; visibility: hidden; transition: 0.3s ease; backdrop-filter: blur(4px);
    }
    .awor-modal-overlay.show { opacity: 1; visibility: visible; }
    .awor-modal-box {
        background: #fff; width: 90%; max-width: 450px; padding: 40px 30px; 
        border-radius: 24px; text-align: center; transform: scale(0.95); transition: 0.3s ease;
        box-shadow: 0 20px 50px rgba(0,0,0,0.1); position: relative;
    }
    .awor-modal-overlay.show .awor-modal-box { transform: scale(1); }
    .awor-modal-icon { font-size: 3.5rem; color: #10b981; margin-bottom: 20px; }
    .awor-modal-title { font-family: var(--font-heading, serif); font-size: 1.8rem; margin: 0 0 10px; color: var(--primary, #1a1a1a); }
    .awor-modal-desc { color: #666; font-size: 0.95rem; margin-bottom: 30px; line-height: 1.5; }
    .awor-modal-actions { display: flex; flex-direction: column; gap: 12px; }
    .awor-modal-btn { 
        padding: 14px 20px; border-radius: 50px; font-weight: bold; text-decoration: none; 
        transition: 0.3s; cursor: pointer; display: block; text-align: center; font-size: 0.95rem;
    }
    .awor-modal-btn-primary { background: var(--primary, #1a1a1a); color: #fff; border: none; }
    .awor-modal-btn-primary:hover { background: var(--accent, #c49a6c); transform: translateY(-2px); color: #fff;}
    .awor-modal-btn-secondary { background: transparent; color: var(--primary, #1a1a1a); border: 1.5px solid #e0e0e0; }
    .awor-modal-btn-secondary:hover { background: #fafafa; border-color: #ccc; }
</style>

<div id="awor-global-preloader">
    <img src="<?php echo esc_url($logo_preloader); ?>" alt="Loading" class="preloader-logo">
    <div class="preloader-text">Processing Request...</div>
</div>

<div id="awor-toast">
    <i id="awor-toast-icon" class="fas fa-exclamation-triangle" style="font-size:1.5rem; color:#ef4444;"></i>
    <span id="awor-toast-msg">Action failed.</span>
</div>

<div id="awor-cart-modal" class="awor-modal-overlay">
    <div class="awor-modal-box">
        <div class="awor-modal-icon"><i class="fas fa-check-circle"></i></div>
        <h3 class="awor-modal-title">Added to Cart!</h3>
        <p class="awor-modal-desc">Your selected item has been successfully added to your shopping cart.</p>
        <div class="awor-modal-actions">
            <a href="<?php echo esc_url(wc_get_checkout_url()); ?>" class="awor-modal-btn awor-modal-btn-primary">Proceed to Checkout</a>
            <button type="button" class="awor-modal-btn awor-modal-btn-secondary" id="awor-close-modal">Continue Shopping</button>
        </div>
    </div>
</div>

<div class="site-main">
    <div class="awor-single-container">

        <?php
            /**
             * woocommerce_before_main_content hook.
             *
             * @hooked woocommerce_output_content_wrapper - 10 (outputs opening divs for the content)
             * @hooked woocommerce_breadcrumb - 20
             */
            do_action( 'woocommerce_before_main_content' );
        ?>

            <?php while ( have_posts() ) : ?>
                <?php the_post(); ?>

                <?php wc_get_template_part( 'content', 'single-product' ); ?>

            <?php endwhile; // end of the loop. ?>

        <?php
            /**
             * woocommerce_after_main_content hook.
             *
             * @hooked woocommerce_output_content_wrapper_end - 10 (outputs closing divs for the content)
             */
            do_action( 'woocommerce_after_main_content' );
        ?>

    </div> </div> <script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. UPDATE HEADER LOGO (Sync with Archive Page)
    const headerLogo = document.querySelector('.site-logo img, .header-logo img, .custom-logo');
    if (headerLogo) {
        headerLogo.src = 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png'; 
        headerLogo.srcset = ''; // Prevent WP default srcset fallback
    }

    // 2. UI MANAGERS (Preloader, Toast & Modal)
    const preloader = document.getElementById('awor-global-preloader');
    const toast = document.getElementById('awor-toast');
    const toastMsg = document.getElementById('awor-toast-msg');
    const cartModal = document.getElementById('awor-cart-modal');
    const closeModalBtn = document.getElementById('awor-close-modal');

    function showErrorToast(message) {
        if(!toast) return;
        let cleanMessage = message.replace(/<a[^>]*>.*?<\/a>/ig, '').trim();
        toastMsg.innerHTML = cleanMessage || 'An error occurred. Please try again.';
        toast.classList.add('show');
        setTimeout(() => { toast.classList.remove('show'); }, 4000);
    }

    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', function() {
            cartModal.classList.remove('show');
        });
    }

    // Close modal if clicked outside the box
    if (cartModal) {
        cartModal.addEventListener('click', function(e) {
            if (e.target === cartModal) cartModal.classList.remove('show');
        });
    }

    // 3. FALLBACK INTERCEPTOR: Catch WooCommerce Default Notifications
    // Just in case the AJAX submission fails or a plugin forces a page reload
    const wooSuccess = document.querySelector('.woocommerce-message');
    const wooError = document.querySelector('.woocommerce-error');

    if (wooSuccess && wooSuccess.innerHTML.toLowerCase().includes('added to your cart')) {
        // If the page reloaded and successfully added to cart, show the Modal
        if (cartModal) cartModal.classList.add('show');
    } else if (wooError) {
        showErrorToast(wooError.innerHTML);
    }

    // 4. AJAX ADD TO CART INTERCEPTOR (No Page Reload)
    jQuery('form.cart').on('submit', function(e) {
        e.preventDefault(); // Stop default form submission (prevents redirect to checkout/reload)
        
        var $form = jQuery(this);
        var $btn = $form.find('button[type="submit"]');

        if (preloader) preloader.classList.add('active');

        // Compile form data
        var formData = new FormData($form[0]);
        // Append button data because FormData ignores the submit button
        if ($btn.attr('name')) {
            formData.append($btn.attr('name'), $btn.val() || '1');
        }

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            if (preloader) preloader.classList.remove('active');
            
            // Check if response contains a WooCommerce error
            if (html.indexOf('woocommerce-error') > -1) {
                // Extract error message roughly
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const errElement = doc.querySelector('.woocommerce-error');
                if (errElement) {
                    showErrorToast(errElement.innerHTML);
                } else {
                    showErrorToast('Failed to add product to cart.');
                }
                return;
            }

            // Success! Show Popup Modal
            if(cartModal) cartModal.classList.add('show');
            
            // Trigger WooCommerce to update mini-cart dynamically without refreshing
            jQuery(document.body).trigger('wc_fragment_refresh');
        })
        .catch(error => {
            if (preloader) preloader.classList.remove('active');
            showErrorToast('Connection error. Please try again.');
        });
    });
});
</script>

<?php
get_footer( 'shop' );