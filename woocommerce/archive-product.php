<?php
/**
 * The Template for displaying product archives (Shop page)
 * Custom Override: AWOR Theme - Ultimate Shop with Preloader & Smart Cart
 *
 * @package AworCoffeeTheme
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

// Remove default WooCommerce elements
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

get_header( 'shop' );

// Data Preloader Logo (menggunakan logo utama atau fallback)
$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png';

// Filter Data
$terms        = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true ] );
$current_cat  = isset( $_GET['awor_cat'] ) ? sanitize_text_field( $_GET['awor_cat'] ) : '';
$search_query = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$current_sort = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'menu_order';

$shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
?>

<style>
    :root {
        --awor-spacing-cat: 100px;
    }

    html, body { overflow-x: clip !important; }

    /* LAYOUT CONTAINER */
    .awor-shop-container {
        max-width: 1320px; margin: 40px auto 80px; padding: 0 24px;
        display: grid; grid-template-columns: 320px 1fr; gap: 60px; align-items: start;
    }

    /* =========================================
       SIDEBAR
    ========================================= */
    .awor-shop-sidebar {
        position: sticky !important; top: 110px !important;
        background: #fff; border-radius: 28px; padding: 30px;
        border: 1px solid #f0e7e0; box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        overflow: hidden; 
    }

    /* SEARCH WRAPPER */
    .awor-search-wrapper { position: relative; margin-bottom: 25px; }
    .awor-search-input { width: 100%; padding: 15px 20px 15px 50px !important; border-radius: 50px; border: 1.5px solid #eee; background: #fdfdfd; outline: none; transition: 0.3s; }
    .awor-search-input:focus { border-color: var(--accent, #c49a6c); background: #fff; }
    .awor-search-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); opacity: 0.5; pointer-events: none; z-index: 5; }

    /* FILTER GROUPS */
    .awor-filter-group { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1.5px solid #f9f9f9; }
    .awor-filter-group:last-child { border: none; }
    .awor-filter-title { font-weight: 800; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px; color: #333; display: flex; align-items: center; gap: 8px; }

    /* SORT SELECT */
    .awor-sort-select { width: 100%; padding: 12px 18px; border-radius: 50px; border: 1.5px solid #eee; background: #fff; cursor: pointer; font-size: 0.9rem; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23333' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 15px center; background-size: 15px; }

    /* CATEGORY LIST */
    .awor-cat-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; }
    .awor-cat-list label { cursor: pointer; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; transition: 0.2s; }
    .awor-cat-list label:hover { color: var(--accent, #c49a6c); }
    .awor-cat-list input[type="radio"] { appearance: none; width: 18px; height: 18px; border: 2px solid #ddd; border-radius: 50%; transition: 0.2s; }
    .awor-cat-list input[type="radio"]:checked { border-color: var(--accent); background: var(--accent); box-shadow: inset 0 0 0 3px #fff; }

    /* SECTION & GRID */
    .awor-category-section { margin-bottom: var(--awor-spacing-cat); }
    .awor-category-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #f5f5f5; padding-bottom: 15px; }
    .awor-products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 35px; }
    
    /* PRODUCT CARD & QUICK VIEW BTN */
    .awor-product-card { 
        position: relative; background: #fff; border-radius: 24px; border: 1px solid #f2f2f2; 
        padding: 20px; transition: 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); text-align: center; 
        display: flex; flex-direction: column; overflow: hidden; 
    }
    .awor-product-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); border-color: var(--accent); }
    
    .awor-btn-preview {
        position: absolute; top: 15px; right: 15px; background: rgba(255,255,255,0.9); border: none; border-radius: 50%; width: 40px; height: 40px;
        display: flex; align-items: center; justify-content: center; cursor: pointer; opacity: 0; transform: translateY(-10px); transition: 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1); color: var(--primary, #1a1a1a); z-index: 10;
    }
    .awor-product-card:hover .awor-btn-preview { opacity: 1; transform: translateY(0); }
    .awor-btn-preview:hover { background: var(--accent, #c49a6c); color: #fff; }

    /* ========================================================
       REPLACE ADD TO CART DENGAN VIEW CART
    ======================================================== */
    /* Sembunyikan pesan loading bawaan wooCommerce */
    .awor-product-card .added_to_cart { display: none; } 
    
    /* Tombol Add to Cart Asli */
    .awor-product-card .add_to_cart_button {
        margin-top: auto !important;
        background: transparent !important; color: var(--primary, #1a1a1a) !important;
        border: 1.5px solid #eee !important; padding: 10px 20px !important; border-radius: 50px !important;
        font-size: 0.85rem !important; font-weight: bold !important; text-transform: uppercase;
        transition: 0.3s !important; display: inline-block; width: 100%;
    }
    .awor-product-card .add_to_cart_button:hover { background: var(--primary, #1a1a1a) !important; color: #fff !important; border-color: var(--primary, #1a1a1a) !important; }
    
    /* Saat class .added masuk, sembunyikan tombol asli */
    .awor-product-card .add_to_cart_button.added { display: none !important; }
    
    /* Tampilkan tombol View Cart baru dengan gaya Estetik */
    .awor-product-card .added_to_cart.wc-forward {
        display: inline-block !important; margin-top: auto !important; width: 100%;
        background: var(--accent, #c49a6c) !important; color: #fff !important;
        border: 1.5px solid var(--accent, #c49a6c) !important; padding: 10px 20px !important; 
        border-radius: 50px !important; font-size: 0.85rem !important; font-weight: bold !important; 
        text-transform: uppercase; text-decoration: none !important; transition: 0.3s !important;
        animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }
    .awor-product-card .added_to_cart.wc-forward:hover { background: var(--primary, #1a1a1a) !important; border-color: var(--primary, #1a1a1a) !important; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    @keyframes popIn { 0% { transform: scale(0.8); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }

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
       TOAST NOTIFICATION 
    ======================================================== */
    #awor-toast {
        position: fixed; bottom: 30px; right: 30px; background: #fff; color: #333;
        padding: 16px 24px; border-radius: 12px; display: flex; align-items: center; gap: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-left: 5px solid #10b981;
        transform: translateY(150px); opacity: 0; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        z-index: 99990; font-weight: 600; font-size: 0.9rem; max-width: 400px; line-height: 1.4;
    }
    #awor-toast.show { transform: translateY(0); opacity: 1; }

    /* ========================================================
       QUICK VIEW POPUP STYLES
    ======================================================== */
    #awor-quickview-modal {
        position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 100000;
        display: flex; align-items: center; justify-content: center;
        opacity: 0; visibility: hidden; transition: 0.3s ease; backdrop-filter: blur(4px);
    }
    #awor-quickview-modal.show { opacity: 1; visibility: visible; }
    .awor-qv-content {
        background: #fff; border-radius: 28px; width: 90%; max-width: 800px; max-height: 90vh;
        overflow: hidden; display: grid; grid-template-columns: 1fr 1fr; position: relative;
        transform: scale(0.95); transition: 0.3s ease;
    }
    #awor-quickview-modal.show .awor-qv-content { transform: scale(1); }
    .awor-qv-image img { width: 100%; height: 100%; object-fit: cover; }
    .awor-qv-details { padding: 40px; display: flex; flex-direction: column; justify-content: center; }
    .awor-qv-close {
        position: absolute; top: 20px; right: 20px; width: 36px; height: 36px; border-radius: 50%;
        background: #f5f5f5; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;
        transition: 0.2s; z-index: 10;
    }
    .awor-qv-close:hover { background: #ff4d4d; color: #fff; }
    .awor-qv-title { font-family: var(--font-heading, serif); font-size: 2rem; margin: 0 0 10px; color: var(--primary); }
    .awor-qv-price { font-size: 1.4rem; color: var(--accent); font-weight: 700; margin-bottom: 25px; }
    .awor-qv-btn-detail {
        display: inline-block; background: var(--primary, #1a1a1a); color: #fff; padding: 14px 28px;
        border-radius: 50px; text-decoration: none; font-weight: 700; text-align: center; transition: 0.3s;
    }
    .awor-qv-btn-detail:hover { background: var(--accent, #c49a6c); color: #fff; transform: translateY(-3px); }

    @media (max-width: 900px) {
        .awor-shop-container { grid-template-columns: 1fr; }
        .awor-shop-sidebar { position: relative !important; top: 0 !important; }
        .awor-qv-content { grid-template-columns: 1fr; overflow-y: auto; }
        .awor-qv-image { height: 250px; }
        #awor-toast { left: 20px; right: 20px; bottom: 20px; max-width: none; }
    }
</style>

<div id="awor-global-preloader">
    <img src="<?php echo esc_url($logo_preloader); ?>" alt="Loading" class="preloader-logo">
    <div class="preloader-text">Memproses Permintaan...</div>
</div>

<div id="awor-toast">
    <i id="awor-toast-icon" class="fas fa-check-circle" style="font-size:1.5rem; color:#10b981;"></i>
    <span id="awor-toast-msg">Tindakan berhasil.</span>
</div>

<div class="awor-shop-container">
    <aside class="awor-shop-sidebar" data-shop-url="<?php echo esc_url($shop_url); ?>" id="awor-sidebar-data">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h3 style="margin:0; font-family: var(--font-heading);">Filter Menu</h3>
            <button id="awor-reset-btn" style="background:none; border:none; color:var(--accent); cursor:pointer; font-weight:700; font-size:0.8rem;">RESET</button>
        </div>

        <div class="awor-filter-group">
            <div class="awor-filter-title">Pencarian</div>
            <div class="awor-search-wrapper">
                <svg class="awor-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="awor-live-search" class="awor-search-input" placeholder="Cari kopi..." value="<?php echo esc_attr($search_query); ?>">
            </div>
        </div>

        <div class="awor-filter-group">
            <div class="awor-filter-title">Urutkan Berdasarkan</div>
            <select id="awor-sort-filter" class="awor-sort-select">
                <option value="menu_order" <?php selected($current_sort, 'menu_order'); ?>>Default (Terbaru)</option>
                <option value="title" <?php selected($current_sort, 'title'); ?>>Nama (A - Z)</option>
                <option value="title-desc" <?php selected($current_sort, 'title-desc'); ?>>Nama (Z - A)</option>
                <option value="price" <?php selected($current_sort, 'price'); ?>>Harga Terendah</option>
                <option value="price-desc" <?php selected($current_sort, 'price-desc'); ?>>Harga Tertinggi</option>
                <option value="date" <?php selected($current_sort, 'date'); ?>>Paling Lama</option>
            </select>
        </div>

        <div class="awor-filter-group">
            <div class="awor-filter-title">Kategori</div>
            <ul class="awor-cat-list">
                <li><label><input type="radio" name="awor_cat" value="" <?php checked($current_cat, ''); ?>> Semua Menu</label></li>
                <?php foreach($terms as $term): ?>
                    <li><label><input type="radio" name="awor_cat" value="<?php echo $term->slug; ?>" <?php checked($current_cat, $term->slug); ?>> <?php echo $term->name; ?></label></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>

    <main style="position:relative;">
        <div id="awor-ajax-content">
            <?php
            $cat_args = ['taxonomy' => 'product_cat', 'hide_empty' => true];
            if ($current_cat) $cat_args['slug'] = $current_cat; else $cat_args['parent'] = 0;
            $cats = get_terms($cat_args);

            foreach ($cats as $cat):
                $p_args = [
                    'post_type' => 'product',
                    'posts_per_page' => ($current_cat || $search_query) ? -1 : 8,
                    'tax_query' => [['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cat->term_id]]
                ];
                
                // Search & Sort Logic
                if ($search_query) $p_args['s'] = $search_query;
                if ($current_sort == 'price') { $p_args['orderby'] = 'meta_value_num'; $p_args['meta_key'] = '_price'; $p_args['order'] = 'ASC'; }
                elseif ($current_sort == 'price-desc') { $p_args['orderby'] = 'meta_value_num'; $p_args['meta_key'] = '_price'; $p_args['order'] = 'DESC'; }
                elseif ($current_sort == 'title') { $p_args['orderby'] = 'title'; $p_args['order'] = 'ASC'; }
                elseif ($current_sort == 'title-desc') { $p_args['orderby'] = 'title'; $p_args['order'] = 'DESC'; }
                elseif ($current_sort == 'date') { $p_args['orderby'] = 'date'; $p_args['order'] = 'ASC'; }

                $products = new WP_Query($p_args);
                if ($products->have_posts()): ?>
                <section class="awor-category-section">
                    <div class="awor-category-header">
                        <h2 style="margin:0; font-family: var(--font-heading);"><?php echo $cat->name; ?></h2>
                        <?php if(!$current_cat): ?>
                        <a href="<?php echo get_term_link($cat); ?>" style="font-size:0.8rem; color:var(--accent); text-decoration:none; font-weight:700;">LIHAT SEMUA</a>
                        <?php endif; ?>
                    </div>
                    <div class="awor-products-grid">
                        <?php while ($products->have_posts()): $products->the_post(); global $product; ?>
                            <div class="awor-product-card">
                                <button class="awor-btn-preview" aria-label="Preview Produk" 
                                        data-title="<?php echo esc_attr(get_the_title()); ?>"
                                        data-image="<?php echo esc_url(get_the_post_thumbnail_url($product->get_id(), 'large') ?: wc_placeholder_img_src()); ?>"
                                        data-price="<?php echo esc_attr($product->get_price_html()); ?>"
                                        data-link="<?php echo esc_url(get_permalink()); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                                
                                <a href="<?php the_permalink(); ?>" style="text-decoration:none; color:inherit;">
                                    <?php echo woocommerce_get_product_thumbnail(); ?>
                                    <h4 style="margin:15px 0 5px;"><?php the_title(); ?></h4>
                                    <p style="font-weight:700; color:var(--accent); margin-bottom:15px;"><?php echo $product->get_price_html(); ?></p>
                                </a>
                                
                                <div class="awor-cart-btn-wrapper" style="margin-top:auto; width:100%;">
                                    <?php 
                                    // Tombol Add to Cart Bawaan (Akan disembunyikan via CSS saat di-klik)
                                    woocommerce_template_loop_add_to_cart(); 
                                    ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </section>
                <?php endif; wp_reset_postdata();
            endforeach; ?>
        </div>
    </main>
</div>

<div id="awor-quickview-modal">
    <div class="awor-qv-content">
        <button class="awor-qv-close" aria-label="Close">✕</button>
        <div class="awor-qv-image">
            <img src="" alt="Product Preview" id="qv-img">
        </div>
        <div class="awor-qv-details">
            <h2 class="awor-qv-title" id="qv-title"></h2>
            <div class="awor-qv-price" id="qv-price"></div>
            <a href="#" class="awor-qv-btn-detail" id="qv-link">Lihat Detail Produk</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    /*
     * CATATAN PENTING:
     * Logo pada halaman Shop sekarang sepenuhnya dikendalikan oleh Customizer
     * melalui filter `awor_shop_custom_logo` di functions.php.
     * Tidak ada lagi JavaScript yang mengganti logo secara paksa.
     */

    // 1. UI MANAGERS (Preloader, Toast, Quick View)
    const preloader = document.getElementById('awor-global-preloader');
    const toast = document.getElementById('awor-toast');
    const toastMsg = document.getElementById('awor-toast-msg');
    const toastIcon = document.getElementById('awor-toast-icon');

    const qvModal = document.getElementById('awor-quickview-modal');
    const qvImg = document.getElementById('qv-img');
    const qvTitle = document.getElementById('qv-title');
    const qvPrice = document.getElementById('qv-price');
    const qvLink = document.getElementById('qv-link');

    function showToast(message, type = 'success') {
        if(!toast) return;
        toastMsg.innerHTML = message;
        if(type === 'success') {
            toast.style.borderLeftColor = '#10b981';
            toastIcon.className = 'fas fa-check-circle';
            toastIcon.style.color = '#10b981';
        } else {
            toast.style.borderLeftColor = '#ef4444';
            toastIcon.className = 'fas fa-exclamation-triangle';
            toastIcon.style.color = '#ef4444';
        }
        toast.classList.add('show');
        setTimeout(() => { toast.classList.remove('show'); }, 3500);
    }

    // 2. AJAX FILTER LOGIC
    const ajaxContent = document.getElementById('awor-ajax-content');
    const searchInput = document.getElementById('awor-live-search');
    const sortSelect = document.getElementById('awor-sort-filter');
    const resetBtn = document.getElementById('awor-reset-btn');
    const shopUrl = document.getElementById('awor-sidebar-data').dataset.shopUrl;

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    function performFilter() {
        if(preloader) preloader.classList.add('active');
        let url = new URL(shopUrl);
        url.searchParams.set('post_type', 'product');
        if (searchInput.value) url.searchParams.set('s', searchInput.value);
        if (sortSelect.value) url.searchParams.set('orderby', sortSelect.value);
        
        const checkedCat = document.querySelector('input[name="awor_cat"]:checked');
        if (checkedCat && checkedCat.value) {
            url.searchParams.set('awor_cat', checkedCat.value);
        }

        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.getElementById('awor-ajax-content');
                if (newContent) ajaxContent.innerHTML = newContent.innerHTML;
                window.history.pushState({}, '', url.toString());
                if(preloader) preloader.classList.remove('active');
            })
            .catch(err => {
                console.error('Filter error:', err);
                if(preloader) preloader.classList.remove('active');
            });
    }

    searchInput.addEventListener('input', debounce(performFilter, 500));
    sortSelect.addEventListener('change', performFilter);
    document.querySelectorAll('input[name="awor_cat"]').forEach(r => r.addEventListener('change', performFilter));

    resetBtn.addEventListener('click', () => {
        searchInput.value = ''; sortSelect.value = 'menu_order';
        const defaultRadio = document.querySelector('input[name="awor_cat"][value=""]');
        if (defaultRadio) defaultRadio.checked = true;
        performFilter();
    });

    // 3. QUICK VIEW LOGIC (Delegation untuk elemen hasil AJAX)
    document.body.addEventListener('click', function(e) {
        const btn = e.target.closest('.awor-btn-preview');
        if (btn) {
            e.preventDefault();
            qvTitle.textContent = btn.dataset.title;
            qvImg.src = btn.dataset.image;
            qvPrice.innerHTML = btn.dataset.price;
            qvLink.href = btn.dataset.link;
            qvModal.classList.add('show');
        }
        if (e.target === qvModal || e.target.closest('.awor-qv-close')) {
            qvModal.classList.remove('show');
        }
    });

    // 4. SMART AJAX ADD TO CART INTERCEPTOR
    jQuery(document.body).on('adding_to_cart', function(event, button, data) {
        // Tampilkan loading screen saat request ke server sedang berjalan
        if (preloader) preloader.classList.add('active');
    });

    jQuery(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
        // Matikan loading screen
        if (preloader) preloader.classList.remove('active');
        
        // Tampilkan Notifikasi Toast Sukses
        showToast('Produk berhasil ditambahkan ke keranjang!', 'success');
        
        // Ubah Teks link View Cart yang di-generate WooCommerce ke Bahasa Indonesia
        // CSS secara otomatis menyembunyikan tombol "Add to Cart" dan memunculkan tombol "View Cart"
        var $viewCartLink = $button.siblings('.added_to_cart');
        if ($viewCartLink.length > 0) {
            $viewCartLink.text('Lihat Keranjang');
            $viewCartLink.attr('title', 'Lihat Keranjang');
        }
    });
});
</script>

<?php get_footer( 'shop' ); ?>