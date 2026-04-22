<?php
/**
 * WooCommerce Integration Functions
 * @package AworCoffee
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Add Quick View button to product loop.
 */
function awor_add_quick_view_button() {
    global $product;
    // The button is now added directly in content-product.php
    // This function might be redundant if content-product.php is always used.
    // Keeping it here as a fallback or if you want to add it elsewhere.
    // echo '<button class="button quick-view-button" data-product-id="' . $product->get_id() . '">Quick View</button>';
}
add_action( 'woocommerce_after_shop_loop_item', 'awor_add_quick_view_button', 15 );

// Removed awor_quick_view_ajax_handler as it's now handled by awor_ajax_quick_view_product in functions.php

// Removed awor_enqueue_wc_cart_fragments as it's now handled in functions.php
