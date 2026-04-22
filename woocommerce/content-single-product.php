<?php
/**
 * The template for displaying product content in the single-product.php template
 * Redesign: Modern & Esthetic (Fixed version)
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
    echo get_the_password_form();
    return;
}

// Get product data
$stock_status     = $product->get_stock_status();
$stock_quantity   = $product->get_stock_quantity();
$is_in_stock      = $product->is_in_stock();
$is_featured      = $product->is_featured();
$average_rating   = $product->get_average_rating();
$rating_count     = $product->get_rating_count();
$is_new           = ( time() - strtotime( $product->get_date_created() ) < 30 * DAY_IN_SECONDS );
$product_id       = $product->get_id();
$product_permalink= $product->get_permalink();
?>

<div id="product-<?php echo esc_attr( $product_id ); ?>" <?php wc_product_class( 'awor-single-product', $product ); ?>>

    <div class="product-container">
        
        <!-- Left Column: Gallery & Badges -->
        <div class="product-gallery">
            <?php do_action( 'woocommerce_before_single_product_summary' ); ?>
            
            <!-- Badges (position absolute inside gallery) -->
            <div class="product-badges">
                <?php if ( $product->is_on_sale() ) : ?>
                    <span class="badge sale"><?php esc_html_e( 'Sale!', 'woocommerce' ); ?></span>
                <?php endif; ?>
                <?php if ( $is_new ) : ?>
                    <span class="badge new"><?php esc_html_e( 'New', 'woocommerce' ); ?></span>
                <?php endif; ?>
                <?php if ( $is_featured ) : ?>
                    <span class="badge featured"><?php esc_html_e( 'Featured', 'woocommerce' ); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Product Info -->
        <div class="product-info">
            
            <!-- Breadcrumb (optional) -->
            <?php if ( function_exists( 'woocommerce_breadcrumb' ) ) : ?>
                <div class="product-breadcrumb">
                    <?php woocommerce_breadcrumb( array( 
                        'delimiter'   => '<i class="fas fa-chevron-right"></i>',
                        'wrap_before' => '<nav class="woocommerce-breadcrumb">',
                        'wrap_after'  => '</nav>'
                    ) ); ?>
                </div>
            <?php endif; ?>

            <!-- Title -->
            <h1 class="product-title"><?php the_title(); ?></h1>

            <!-- Rating & Reviews -->
            <div class="product-rating">
                <?php if ( $average_rating > 0 ) : ?>
                    <div class="star-rating" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %s out of 5', 'woocommerce' ), $average_rating ) ); ?>">
                        <span style="width:<?php echo esc_attr( ( $average_rating / 5 ) * 100 ); ?>%">
                            <?php echo sprintf( __( 'Rated %s out of 5', 'woocommerce' ), '<strong class="rating">' . esc_html( $average_rating ) . '</strong>' ); ?>
                        </span>
                    </div>
                    <a href="#reviews" class="reviews-link">
                        <?php echo sprintf( _n( '%s customer review', '%s customer reviews', $rating_count, 'woocommerce' ), number_format_i18n( $rating_count ) ); ?>
                    </a>
                <?php else : ?>
                    <div class="star-rating no-rating"><?php esc_html_e( 'No reviews yet', 'woocommerce' ); ?></div>
                <?php endif; ?>
            </div>

            <!-- Price -->
            <div class="product-price">
                <?php echo $product->get_price_html(); ?>
                <?php if ( $product->is_on_sale() && $product->get_regular_price() ) : ?>
                    <span class="saved-amount">
                        <?php echo sprintf( __( 'You save %s', 'woocommerce' ), wc_price( $product->get_regular_price() - $product->get_sale_price() ) ); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Short Description -->
            <div class="product-short-description">
                <?php echo apply_filters( 'woocommerce_short_description', $product->get_short_description() ?: '<p>' . __( 'No description available.', 'woocommerce' ) . '</p>' ); ?>
            </div>

            <!-- Stock & Delivery Info -->
            <div class="product-stock-info">
                <div class="stock-status <?php echo $is_in_stock ? 'in-stock' : 'out-of-stock'; ?>">
                    <i class="fas <?php echo $is_in_stock ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $is_in_stock ? __( 'In Stock', 'woocommerce' ) : __( 'Out of Stock', 'woocommerce' ); ?>
                    <?php if ( $is_in_stock && $stock_quantity && $stock_quantity <= 10 ) : ?>
                        <span class="stock-low">(<?php echo sprintf( __( 'Only %s left', 'woocommerce' ), $stock_quantity ); ?>)</span>
                    <?php endif; ?>
                </div>
                <div class="delivery-estimate">
                    <i class="fas fa-truck"></i> 
                    <?php echo __( 'Estimated delivery: 2-4 days', 'woocommerce' ); ?>
                </div>
            </div>

            <!-- Add to Cart Form -->
            <div class="product-add-to-cart">
                <?php woocommerce_template_single_add_to_cart(); ?>
            </div>

            <!-- Meta (SKU, Categories, Tags) -->
            <div class="product-meta">
                <?php do_action( 'woocommerce_product_meta_start' ); ?>
                
                <?php if ( wc_product_sku_enabled() && ( $product->get_sku() || $product->is_type( 'variable' ) ) ) : ?>
                    <div class="meta-item sku">
                        <span class="meta-label"><?php esc_html_e( 'SKU:', 'woocommerce' ); ?></span>
                        <span class="sku-value"><?php echo ( $sku = $product->get_sku() ) ? esc_html( $sku ) : esc_html__( 'N/A', 'woocommerce' ); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="meta-item categories">
                    <span class="meta-label"><?php esc_html_e( 'Categories:', 'woocommerce' ); ?></span>
                    <?php echo wc_get_product_category_list( $product_id, ', ', '<span class="categories-value">', '</span>' ); ?>
                </div>
                
                <div class="meta-item tags">
                    <span class="meta-label"><?php esc_html_e( 'Tags:', 'woocommerce' ); ?></span>
                    <?php echo wc_get_product_tag_list( $product_id, ', ', '<span class="tags-value">', '</span>' ); ?>
                </div>
                
                <?php do_action( 'woocommerce_product_meta_end' ); ?>
            </div>

            <!-- Social Share -->
            <div class="product-share">
                <span class="share-label"><?php esc_html_e( 'Share:', 'woocommerce' ); ?></span>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode( $product_permalink ); ?>" target="_blank" rel="noopener" class="share-icon facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode( get_the_title() ); ?>&url=<?php echo urlencode( $product_permalink ); ?>" target="_blank" rel="noopener" class="share-icon twitter"><i class="fab fa-twitter"></i></a>
                <a href="https://wa.me/?text=<?php echo urlencode( get_the_title() . ' - ' . $product_permalink ); ?>" target="_blank" rel="noopener" class="share-icon whatsapp"><i class="fab fa-whatsapp"></i></a>
                <a href="mailto:?subject=<?php echo urlencode( get_the_title() ); ?>&body=<?php echo urlencode( $product_permalink ); ?>" class="share-icon email"><i class="fas fa-envelope"></i></a>
            </div>

            <!-- Guarantee / Trust Badge -->
            <div class="product-guarantee">
                <div class="guarantee-item">
                    <i class="fas fa-shield-alt"></i>
                    <span><?php esc_html_e( 'Secure Payment', 'woocommerce' ); ?></span>
                </div>
                <div class="guarantee-item">
                    <i class="fas fa-undo-alt"></i>
                    <span><?php esc_html_e( '14 Days Return', 'woocommerce' ); ?></span>
                </div>
                <div class="guarantee-item">
                    <i class="fas fa-medal"></i>
                    <span><?php esc_html_e( '100% Quality', 'woocommerce' ); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Section (Description, Additional Info, Reviews) -->
    <div class="product-tabs-wrapper">
        <?php woocommerce_output_product_data_tabs(); ?>
    </div>

    <!-- Upsells / Related Products -->
    <?php woocommerce_upsell_display( 4, 4 ); ?>
    <?php woocommerce_output_related_products( array( 'posts_per_page' => 4, 'columns' => 4 ) ); ?>

</div>

<?php do_action( 'woocommerce_after_single_product' ); ?>