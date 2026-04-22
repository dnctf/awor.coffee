<?php
/**
 * The template for displaying product content in a quick view modal.
 * @package AworCoffee
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
global $product;
?>

<div class="product">
    <div class="quick-view-images">
        <?php echo woocommerce_get_product_thumbnail('woocommerce_single'); ?>
    </div>
    <div class="quick-view-summary">
        <h1 class="product_title entry-title"><?php the_title(); ?></h1>
        <?php woocommerce_template_loop_price(); ?>
        <div class="woocommerce-product-details__short-description">
            <?php the_excerpt(); ?>
        </div>
        <?php woocommerce_template_single_add_to_cart(); ?>
        <a href="<?php the_permalink(); ?>" class="button view-full-details-button"><?php _e('View Full Details', 'aworcoffee'); ?></a>
    </div>
</div>
