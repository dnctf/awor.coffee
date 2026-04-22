<?php
/**
 * Template untuk menampilkan konten produk (Redesign "Coffeo").
 * Menggantikan .product-card lama dengan .new-product-card
 *
 * @package AworCoffeeTheme
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility.
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

// Menghapus kelas 'swiper-slide'
$classes = []; 
?>
<li <?php wc_product_class( $classes, $product ); ?>>
	<div class="new-product-card">
        
        <div class="new-product-image">
            <?php
            // Badge Diskon
            if ( $product->is_on_sale() ) {
                echo apply_filters( 'woocommerce_sale_flash', '<span class="badge">% ' . esc_html__( 'OFF', 'awor-coffee' ) . '</span>', $post, $product );
            }
            ?>
            
    		<a href="<?php echo esc_url( get_permalink() ); ?>">
    			<?php
                /**
                 * Hook: woocommerce_before_shop_loop_item_title.
                 * @hooked woocommerce_template_loop_product_thumbnail - 10
                 */
                do_action( 'woocommerce_before_shop_loop_item_title' );
                ?>
    		</a>
            
            <?php // Tombol Wishlist (Placeholder) ?>
            <button class="wishlist-btn" aria-label="Add to wishlist">
                <i class="far fa-heart"></i>
            </button>
        </div>

		<div class="new-product-info">
			<?php
            /**
             * Hook: woocommerce_shop_loop_item_title.
             * @hooked woocommerce_template_loop_product_title - 10
             */
            echo '<h3 class="woocommerce-loop-product__title">';
            do_action( 'woocommerce_shop_loop_item_title' );
            echo '</h3>';

			/**
             * Hook: woocommerce_after_shop_loop_item_title.
             * @hooked woocommerce_template_loop_price - 10
             */
            do_action( 'woocommerce_after_shop_loop_item_title' );
			?>

            <?php
            // "Add to cart" sebagai link (sesuai gambar)
            // Tombol AJAX default disembunyikan oleh CSS
            // Kita gunakan link standar
            ?>
            <a href="<?php echo esc_url($product->add_to_cart_url()); ?>" class="add-to-cart-link link-arrow">
                Add to cart →
            </a>
            
            <?php
            // Ini adalah tombol AJAX asli (disembunyikan oleh CSS, tapi tetap ada untuk fungsionalitas)
            echo '<div class="product-actions">';
            do_action( 'woocommerce_after_shop_loop_item' );
            echo '</div>';
            ?>
		</div>
	</div>
</li>