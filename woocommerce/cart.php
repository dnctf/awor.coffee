<?php
/**
 * Cart Page Enhanced
 *
 * @package AworCoffeeTheme
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' ); ?>

<div class="awor-cart-wrapper">
    <div class="container">
        <div class="cart-header">
            <h1 class="page-title">Shopping Cart</h1>
            <div class="cart-progress">
                <div class="progress-step active">
                    <span class="step-number">1</span>
                    <span class="step-text">Cart</span>
                </div>
                <div class="progress-step">
                    <span class="step-number">2</span>
                    <span class="step-text">Checkout</span>
                </div>
                <div class="progress-step">
                    <span class="step-number">3</span>
                    <span class="step-text">Complete</span>
                </div>
            </div>
        </div>

        <form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
            <?php do_action( 'woocommerce_before_cart_table' ); ?>

            <div class="cart-layout">
                <div class="cart-items-section">
                    <table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="product-thumbnail">&nbsp;</th>
                                <th class="product-name"><?php esc_html_e( 'Product', 'woocommerce' ); ?></th>
                                <th class="product-price"><?php esc_html_e( 'Price', 'woocommerce' ); ?></th>
                                <th class="product-quantity"><?php esc_html_e( 'Quantity', 'woocommerce' ); ?></th>
                                <th class="product-subtotal"><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></th>
                                <th class="product-remove">&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php do_action( 'woocommerce_before_cart_contents' ); ?>

                            <?php
                            foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
                                $_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
                                $product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

                                if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
                                    $product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
                                    ?>
                                    <tr class="woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>" data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>">

                                        <td class="product-thumbnail">
                                            <?php
                                            $thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key );

                                            if ( ! $product_permalink ) {
                                                echo $thumbnail; // PHPCS: XSS ok.
                                            } else {
                                                printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // PHPCS: XSS ok.
                                            }
                                            ?>
                                        </td>

                                        <td class="product-name" data-title="<?php esc_attr_e( 'Product', 'woocommerce' ); ?>">
                                            <?php
                                            if ( ! $product_permalink ) {
                                                echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) . '&nbsp;' );
                                            } else {
                                                echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $_product->get_name() ), $cart_item, $cart_item_key ) );
                                            }

                                            do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );

                                            // Meta data.
                                            echo wc_get_formatted_cart_item_data( $cart_item ); // PHPCS: XSS ok.

                                            // Backorder notification.
                                            if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
                                                echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>', $product_id ) );
                                            }
                                            ?>
                                            
                                            <div class="cart-item-actions">
                                                <button type="button" class="save-for-later-btn" data-product-id="<?php echo esc_attr( $product_id ); ?>">
                                                    <i class="fas fa-heart"></i> Save for Later
                                                </button>
                                                <button type="button" class="move-to-wishlist-btn" data-product-id="<?php echo esc_attr( $product_id ); ?>">
                                                    <i class="fas fa-star"></i> Move to Wishlist
                                                </button>
                                            </div>
                                        </td>

                                        <td class="product-price" data-title="<?php esc_attr_e( 'Price', 'woocommerce' ); ?>">
                                            <?php
                                                echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ); // PHPCS: XSS ok.
                                            ?>
                                        </td>

                                        <td class="product-quantity" data-title="<?php esc_attr_e( 'Quantity', 'woocommerce' ); ?>">
                                            <div class="quantity-wrapper">
                                                <button type="button" class="qty-btn qty-minus" data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>">-</button>
                                                <?php
                                                if ( $_product->is_sold_individually() ) {
                                                    $min_quantity = 1;
                                                    $max_quantity = 1;
                                                } else {
                                                    $min_quantity = 0;
                                                    $max_quantity = $_product->get_max_purchase_quantity();
                                                }

                                                $product_quantity = woocommerce_quantity_input(
                                                    array(
                                                        'input_name'   => "cart[{$cart_item_key}][qty]",
                                                        'input_value'  => $cart_item['quantity'],
                                                        'max_value'    => $max_quantity,
                                                        'min_value'    => $min_quantity,
                                                        'product_name' => $_product->get_name(),
                                                    ),
                                                    $_product,
                                                    false
                                                );

                                                echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // PHPCS: XSS ok.
                                                ?>
                                                <button type="button" class="qty-btn qty-plus" data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>">+</button>
                                            </div>
                                        </td>

                                        <td class="product-subtotal" data-title="<?php esc_attr_e( 'Subtotal', 'woocommerce' ); ?>">
                                            <?php
                                                echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // PHPCS: XSS ok.
                                            ?>
                                        </td>

                                        <td class="product-remove">
                                            <?php
                                                echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                    'woocommerce_cart_item_remove_link',
                                                    sprintf(
                                                        '<a href="%s" class="remove" aria-label="%s" data-product_id="%s" data-product_sku="%s" data-cart_item_key="%s">&times;</a>',
                                                        esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
                                                        esc_html__( 'Remove this item', 'woocommerce' ),
                                                        esc_attr( $product_id ),
                                                        esc_attr( $_product->get_sku() ),
                                                        esc_attr( $cart_item_key )
                                                    ),
                                                    $cart_item_key
                                                );
                                            ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>

                            <?php do_action( 'woocommerce_cart_contents' ); ?>

                            <tr>
                                <td colspan="6" class="actions">
                                    <div class="cart-actions-wrapper">
                                        <div class="cart-actions-left">
                                            <div class="coupon">
                                                <label for="coupon_code"><?php esc_html_e( 'Coupon:', 'woocommerce' ); ?></label> 
                                                <input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Coupon code', 'woocommerce' ); ?>" /> 
                                                <button type="submit" class="button" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>"><?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?></button>
                                                <?php do_action( 'woocommerce_cart_coupon' ); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="cart-actions-right">
                                            <button type="submit" class="button" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>
                                            <button type="button" class="button clear-cart-btn"><?php esc_html_e( 'Clear cart', 'woocommerce' ); ?></button>
                                        </div>
                                    </div>

                                    <?php do_action( 'woocommerce_cart_actions' ); ?>

                                    <?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
                                </td>
                            </tr>

                            <?php do_action( 'woocommerce_after_cart_contents' ); ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-totals-section">
                    <div class="cart-collaterals">
                        <?php
                        /**
                         * Cart collaterals hook.
                         */
                        do_action( 'woocommerce_cart_collaterals' );
                        ?>
                        
                        <div class="shipping-calculator">
                            <h4><?php esc_html_e( 'Calculate Shipping', 'woocommerce' ); ?></h4>
                            <?php woocommerce_shipping_calculator(); ?>
                        </div>
                        
                        <div class="cart-recommendations">
                            <h4><?php esc_html_e( 'You might also like', 'woocommerce' ); ?></h4>
                            <?php
                            // Get related products based on cart items
                            $product_ids = array();
                            foreach ( WC()->cart->get_cart() as $cart_item ) {
                                $product_ids[] = $cart_item['product_id'];
                            }
                            
                            if ( !empty( $product_ids ) ) {
                                $args = array(
                                    'post_type' => 'product',
                                    'posts_per_page' => 3,
                                    'post__not_in' => $product_ids,
                                    'meta_query' => array(
                                        array(
                                            'key' => '_visibility',
                                            'value' => array('catalog', 'visible'),
                                            'compare' => 'IN'
                                        )
                                    ),
                                    'orderby' => 'rand'
                                );
                                
                                $related_products = new WP_Query( $args );
                                
                                if ( $related_products->have_posts() ) {
                                    echo '<div class="recommended-products">';
                                    while ( $related_products->have_posts() ) {
                                        $related_products->the_post();
                                        global $product;
                                        ?>
                                        <div class="recommended-item">
                                            <a href="<?php the_permalink(); ?>">
                                                <?php echo wp_get_attachment_image( get_post_thumbnail_id(), 'thumbnail' ); ?>
                                                <span class="product-name"><?php the_title(); ?></span>
                                                <span class="product-price"><?php echo $product->get_price_html(); ?></span>
                                            </a>
                                            <button class="btn btn-small quick-add-btn" data-product-id="<?php echo get_the_ID(); ?>">
                                                Quick Add
                                            </button>
                                        </div>
                                        <?php
                                    }
                                    echo '</div>';
                                    wp_reset_postdata();
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php do_action( 'woocommerce_after_cart_table' ); ?>
        </form>

        <div id="saved-for-later" class="saved-items-section" style="display: none;">
            <h3><?php esc_html_e( 'Saved for Later', 'woocommerce' ); ?></h3>
            <div id="saved-items-container">
                </div>
        </div>
    </div>
</div>

<?php do_action( 'woocommerce_after_cart' ); ?>