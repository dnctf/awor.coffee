<?php
/**
 * Template untuk menampilkan halaman Toko (Archive) dan Detail Produk.
 * Terintegrasi dengan AJAX Live Filter, Custom Sorting, dan Bento CSS.
 *
 * @package AworCoffeeTheme
 */

defined( 'ABSPATH' ) || exit;

// =========================================================================
// 1. HOOKS PENGURUTAN (SORTING) A-Z & Z-A WOOCOMMERCE
// =========================================================================
if ( ! function_exists( 'awor_custom_shop_sorting_args' ) ) {
    add_filter( 'woocommerce_get_catalog_ordering_args', 'awor_custom_shop_sorting_args' );
    function awor_custom_shop_sorting_args( $args ) {
        $orderby_value = isset( $_GET['orderby'] ) ? wc_clean( $_GET['orderby'] ) : '';
        if ( 'title-asc' == $orderby_value ) {
            $args['orderby'] = 'title';
            $args['order'] = 'ASC';
        } elseif ( 'title-desc' == $orderby_value ) {
            $args['orderby'] = 'title';
            $args['order'] = 'DESC';
        }
        return $args;
    }

    add_filter( 'woocommerce_default_catalog_orderby_options', 'awor_custom_shop_sorting_options' );
    add_filter( 'woocommerce_catalog_orderby', 'awor_custom_shop_sorting_options' );
    function awor_custom_shop_sorting_options( $sortby ) {
        $sortby['title-asc'] = 'Abjad (A - Z)';
        $sortby['title-desc'] = 'Abjad (Z - A)';
        return $sortby;
    }
}

// Menonaktifkan sidebar & filter default bawaan WooCommerce agar tidak dobel
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );

get_header(); 
?>

<style>
/* ==========================================================================
   CSS KHUSUS HALAMAN SHOP & AJAX FILTER
   ========================================================================== */

/* Hapus padding bawaan jika ada */
ul.products::before, ul.products::after { display: none !important; }

/* Grid Produk Utama */
.awor-ajax-wrapper {
    position: relative;
    min-height: 400px;
    transition: opacity 0.3s ease;
}
.awor-ajax-wrapper.is-loading {
    opacity: 0.4;
    pointer-events: none;
}
.awor-loading-spinner {
    position: absolute;
    top: 100px;
    left: 50%;
    transform: translateX(-50%);
    width: 50px;
    height: 50px;
    border: 5px solid rgba(196,154,108,0.2);
    border-top-color: var(--accent, #c49a6c);
    border-radius: 50%;
    animation: aworspin 1s linear infinite;
    z-index: 10;
    display: none;
}
.awor-ajax-wrapper.is-loading .awor-loading-spinner {
    display: block;
}
@keyframes aworspin {
    to { transform: translateX(-50%) rotate(360deg); }
}

/* Sidebar Bento Layout */
.shop-sidebar-bento {
    background: #ffffff;
    border-radius: 24px;
    padding: 30px;
    border: 1px solid #f0f0f0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.04);
}

.filter-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f9f9f9;
}

.filter-title-main {
    font-size: 1.25rem;
    font-weight: 900;
    margin: 0;
    color: var(--primary, #1a1a1a);
}

/* Tombol Reset Filter */
.btn-reset-filter {
    background: #ffffff;
    color: #ef4444;
    border: 2px solid #fee2e2;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.btn-reset-filter:hover {
    background: #ef4444;
    color: #ffffff;
    border-color: #ef4444;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(239,68,68,0.2);
}

/* Group Filter */
.filter-group {
    margin-bottom: 25px;
}
.filter-label {
    font-size: 0.85rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #888;
    margin-bottom: 12px;
    display: block;
}

/* Search Box */
.search-input-wrap {
    position: relative;
}
.search-input-wrap i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
    font-size: 1rem;
}
.filter-search-input {
    width: 100%;
    padding: 14px 20px 14px 45px;
    border: 2px solid #eee;
    border-radius: 50px;
    background: #f9f9f9;
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--primary, #1a1a1a);
    transition: all 0.3s ease;
    outline: none;
}
.filter-search-input:focus {
    background: #fff;
    border-color: var(--accent, #c49a6c);
    box-shadow: 0 0 0 4px rgba(196,154,108,0.15);
}
.filter-hint {
    font-size: 0.75rem;
    color: #aaa;
    font-style: italic;
    margin-top: 8px;
    display: block;
    padding-left: 15px;
}

/* Custom Select Sort */
.filter-select {
    width: 100%;
    padding: 14px 40px 14px 20px;
    border: 2px solid #eee;
    border-radius: 16px;
    background-color: #f9f9f9;
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--primary, #1a1a1a);
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23888' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    background-size: 18px;
    transition: all 0.3s ease;
    outline: none;
}
.filter-select:focus {
    border-color: var(--accent, #c49a6c);
    background-color: #fff;
}

/* Category Radio List */
.cat-radio-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cat-radio-item {
    display: flex;
    align-items: center;
    position: relative;
}
.cat-radio-input {
    appearance: none;
    -webkit-appearance: none;
    width: 22px;
    height: 22px;
    border: 2px solid #ddd;
    border-radius: 50%;
    margin: 0 12px 0 0;
    cursor: pointer;
    transition: all 0.2s ease;
    background: #fff;
    flex-shrink: 0;
}
.cat-radio-input:checked {
    border-color: var(--accent, #c49a6c);
}
.cat-radio-input:checked::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 11px; /* Posisi di dalam lingkaran */
    transform: translate(-50%, -50%);
    width: 10px;
    height: 10px;
    background: var(--accent, #c49a6c);
    border-radius: 50%;
}
.cat-radio-label {
    font-size: 1rem;
    font-weight: 600;
    color: #555;
    cursor: pointer;
    flex: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: color 0.2s ease;
}
.cat-radio-input:checked ~ .cat-radio-label {
    color: var(--primary, #1a1a1a);
    font-weight: 800;
}
.cat-count-badge {
    background: #f0f0f0;
    color: #888;
    font-size: 0.75rem;
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 700;
}
.cat-radio-input:checked ~ .cat-radio-label .cat-count-badge {
    background: var(--accent, #c49a6c);
    color: #fff;
}

/* --- MAIN CONTENT --- */
.awor-shop-main {
    position: relative;
    min-height: 500px;
}

.awor-shop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.woocommerce-products-header__title {
    font-family: var(--font-heading, 'Playfair Display', serif);
    font-size: 2.5rem;
    font-weight: 900;
    color: var(--primary, #1a1a1a);
    margin: 0;
}

/* Responsif Mobile */
@media (max-width: 992px) {
    .awor-shop-container {
        grid-template-columns: 1fr;
        padding: 20px 0;
    }
    .awor-shop-sidebar {
        position: relative;
        top: 0;
        padding: 20px;
        margin-bottom: 30px;
    }
    .cat-radio-list {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 10px;
    }
    .cat-radio-item {
        background: #f9f9f9;
        border: 1px solid #eee;
        padding: 8px 16px;
        border-radius: 50px;
        transition: all 0.2s ease;
    }
    .cat-radio-input { display: none; } /* Sembunyikan bulatannya di HP */
    .cat-radio-label { margin: 0; font-size: 0.9rem; }
    
    /* Style saat terpilih di HP */
    .cat-radio-item:has(.cat-radio-input:checked) {
        background: var(--primary, #1a1a1a);
        border-color: var(--primary, #1a1a1a);
    }
    .cat-radio-item:has(.cat-radio-input:checked) .cat-radio-label {
        color: #fff;
    }
    .cat-radio-item:has(.cat-radio-input:checked) .cat-count-badge {
        background: rgba(255,255,255,0.2);
        color: #fff;
    }
}

@media (max-width: 576px) {
    .woocommerce-products-header__title { font-size: 2rem; }
}
</style>

<div class="site-main py-5" style="background: var(--bg-light, #fafafa); min-height:80vh;">
    <div class="container">
        
        <?php if ( is_singular( 'product' ) ) : ?>
            
            <div class="row">
                <div class="col-12">
                    <?php woocommerce_content(); ?>
                </div>
            </div>

        <?php else : ?>

            <?php 
                // Ambil query parameter saat ini untuk status filter
                $terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true ] );
                $current_cat  = isset( $_GET['product_cat'] ) ? sanitize_text_field( $_GET['product_cat'] ) : '';
                $current_sort = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'menu_order';
                $search_query = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
            ?>
            <div class="row g-4" style="display: grid; grid-template-columns: 280px 1fr; gap: 40px; align-items: start;">
                
                <aside class="col-lg-3 pe-lg-4" style="grid-column: 1;">
                    <div class="shop-sidebar-bento sticky-top" style="top: 110px;">
                        
                        <div class="filter-header-row">
                            <h3 class="filter-title-main"><i class="fas fa-sliders-h me-2"></i> Filter</h3>
                            <button id="ajax-reset-btn" class="btn-reset-filter">
                                <i class="fas fa-trash-alt"></i> Reset
                            </button>
                        </div>

                        <div class="filter-group">
                            <span class="filter-label">Pencarian Produk</span>
                            <div class="search-input-wrap">
                                <i class="fas fa-search"></i>
                                <input type="text" id="ajax-search-input" class="filter-search-input" placeholder="Cari nama kopi..." value="<?php echo esc_attr($search_query); ?>" autocomplete="off">
                            </div>
                            <span class="filter-hint">Ketik untuk mencari produk secara live.</span>
                        </div>

                        <div class="filter-group">
                            <span class="filter-label">Kategori Kopi</span>
                            <ul class="cat-radio-list" id="awor-cat-filter">
                                <li class="cat-radio-item">
                                    <input type="radio" name="awor_cat" id="cat_all" class="cat-radio-input" value="" <?php checked($current_cat, ''); ?>>
                                    <label for="cat_all" class="cat-radio-label">Semua Kategori</label>
                                </li>
                                <?php foreach($terms as $term): ?>
                                    <li class="cat-radio-item">
                                        <input type="radio" name="awor_cat" id="cat_<?php echo esc_attr($term->slug); ?>" class="cat-radio-input" value="<?php echo esc_attr($term->slug); ?>" <?php checked($current_cat, $term->slug); ?>>
                                        <label for="cat_<?php echo esc_attr($term->slug); ?>" class="cat-radio-label">
                                            <?php echo esc_html($term->name); ?> 
                                            <span class="cat-count-badge"><?php echo $term->count; ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="filter-group" style="margin-bottom:0;">
                            <span class="filter-label">Urutkan Berdasarkan</span>
                            <select id="ajax-sort-select" class="filter-select">
                                <option value="menu_order" <?php selected($current_sort, 'menu_order'); ?>>Default (Rekomendasi)</option>
                                <option value="title-asc" <?php selected($current_sort, 'title-asc'); ?>>Abjad (A - Z)</option>
                                <option value="title-desc" <?php selected($current_sort, 'title-desc'); ?>>Abjad (Z - A)</option>
                                <option value="price" <?php selected($current_sort, 'price'); ?>>Harga (Termurah)</option>
                                <option value="price-desc" <?php selected($current_sort, 'price-desc'); ?>>Harga (Termahal)</option>
                                <option value="date" <?php selected($current_sort, 'date'); ?>>Paling Baru</option>
                            </select>
                        </div>

                    </div>
                </aside>

                <div class="col-lg-9" style="grid-column: 2;">
                    
                    <header class="awor-shop-header">
                        <?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
                            <h1 class="woocommerce-products-header__title"><?php woocommerce_page_title(); ?></h1>
                        <?php endif; ?>
                    </header>

                    <div id="awor-ajax-wrapper" class="awor-ajax-wrapper">
                        <div class="awor-loading-spinner"></div>
                        
                        <div id="awor-ajax-target">
                            <?php
                            do_action( 'woocommerce_shop_loop_header' );

                            if ( woocommerce_product_loop() ) {
                                woocommerce_product_loop_start();

                                if ( wc_get_loop_prop( 'total' ) ) {
                                    while ( have_posts() ) {
                                        the_post();
                                        do_action( 'woocommerce_shop_loop' );
                                        wc_get_template_part( 'content', 'product' );
                                    }
                                }

                                woocommerce_product_loop_end();

                                // Memanggil Pagination Native WooCommerce
                                do_action( 'woocommerce_after_shop_loop' );
                                
                            } else {
                                do_action( 'woocommerce_no_products_found' );
                            }
                            ?>
                        </div>
                    </div>

                </div>

            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const wrapper = document.getElementById('awor-ajax-wrapper');
                const targetArea = document.getElementById('awor-ajax-target');
                
                const searchInput = document.getElementById('ajax-search-input');
                const sortSelect = document.getElementById('ajax-sort-select');
                const catRadios = document.querySelectorAll('.cat-radio-input');
                const resetBtn = document.getElementById('ajax-reset-btn');

                let typingTimer;

                // Fungsi Panggil API / URL Baru
                function fetchProducts(targetUrl = null) {
                    wrapper.classList.add('is-loading');

                    let url;
                    if (targetUrl) {
                        url = new URL(targetUrl);
                    } else {
                        url = new URL(window.location.href);
                        // Reset page number back to 1 if filter changes
                        url.pathname = url.pathname.replace(/\/page\/[0-9]+\/?$/, '/');
                    }

                    // Set Parameters
                    url.searchParams.set('post_type', 'product');

                    // 1. Search
                    if (searchInput.value.trim() !== '') {
                        url.searchParams.set('s', searchInput.value.trim());
                    } else {
                        url.searchParams.delete('s');
                    }

                    // 2. Category
                    const activeCat = document.querySelector('.cat-radio-input:checked');
                    if (activeCat && activeCat.value !== '') {
                        url.searchParams.set('product_cat', activeCat.value);
                    } else {
                        url.searchParams.delete('product_cat');
                    }

                    // 3. Sort
                    if (sortSelect.value !== 'menu_order') {
                        url.searchParams.set('orderby', sortSelect.value);
                    } else {
                        url.searchParams.delete('orderby');
                    }

                    // Fetch data
                    fetch(url.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        
                        const newTarget = doc.getElementById('awor-ajax-target');
                        if (newTarget) {
                            targetArea.innerHTML = newTarget.innerHTML;
                        }

                        // Update Title
                        const newTitle = doc.querySelector('.woocommerce-products-header__title');
                        const currentTitle = document.querySelector('.woocommerce-products-header__title');
                        if(newTitle && currentTitle) { currentTitle.innerHTML = newTitle.innerHTML; }

                        // Push History URL
                        window.history.pushState({path: url.toString()}, '', url.toString());

                        // Sembunyikan loading
                        setTimeout(() => { wrapper.classList.remove('is-loading'); }, 200);
                    })
                    .catch(err => {
                        console.error('AJAX Error:', err);
                        wrapper.classList.remove('is-loading');
                    });
                }

                // Event Listeners
                if(searchInput) {
                    searchInput.addEventListener('input', () => {
                        clearTimeout(typingTimer);
                        typingTimer = setTimeout(() => { fetchProducts(); }, 600);
                    });
                }

                catRadios.forEach(radio => {
                    radio.addEventListener('change', () => { fetchProducts(); });
                });

                if(sortSelect) {
                    sortSelect.addEventListener('change', () => { fetchProducts(); });
                }

                if(resetBtn) {
                    resetBtn.addEventListener('click', () => {
                        searchInput.value = '';
                        sortSelect.value = 'menu_order';
                        document.getElementById('cat_all').checked = true;
                        fetchProducts();
                    });
                }

                // Intercept Klik Pagination
                document.addEventListener('click', function(e) {
                    const pageLink = e.target.closest('.woocommerce-pagination a');
                    if (pageLink) {
                        e.preventDefault();
                        window.scrollTo({
                            top: wrapper.offsetTop - 120,
                            behavior: 'smooth'
                        });
                        fetchProducts(pageLink.href);
                    }
                });

                // Tangani Tombol Back Browser
                window.addEventListener('popstate', function() {
                    window.location.reload(); 
                });
            });
            </script>

            <style>
            /* Inject inline untuk mobile responsif CSS Grid */
            @media (max-width: 992px) {
                .awor-shop-container .row.g-4 {
                    grid-template-columns: 1fr !important;
                }
                .awor-shop-container aside {
                    grid-column: 1 !important;
                }
                .awor-shop-container .col-lg-9 {
                    grid-column: 1 !important;
                }
            }
            </style>

        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>