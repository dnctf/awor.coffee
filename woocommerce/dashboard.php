<?php
/**
 * Enhanced My account dashboard
 *
 * @package AworCoffeeTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$allowed_html = array(
    'a' => array(
        'href' => array(),
    ),
);
?>

<div class="awor-dashboard-wrapper">
    <div class="dashboard-header">
        <div class="user-welcome">
            <h2><?php printf( esc_html__( 'Hello %1$s', 'woocommerce' ), '<strong>' . esc_html( $current_user->display_name ) . '</strong>' ); ?></h2>
            <p class="user-since">
                <?php printf( esc_html__( 'Member since %s', 'awor-coffee' ), date_i18n( get_option( 'date_format' ), strtotime( $current_user->user_registered ) ) ); ?>
            </p>
        </div>
        
        <div class="user-avatar">
            <?php echo get_avatar( $current_user->ID, 80 ); ?>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?php echo esc_html( wc_get_customer_order_count( get_current_user_id() ) ); ?></span>
                <span class="stat-label"><?php esc_html_e( 'Total Orders', 'awor-coffee' ); ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?php echo wp_kses_post( wc_price( wc_get_customer_total_spent( get_current_user_id() ) ) ); ?></span>
                <span class="stat-label"><?php esc_html_e( 'Total Spent', 'awor-coffee' ); ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-heart"></i>
            </div>
            <div class="stat-content">
                <?php
                $wishlist_count = 0;
                $user_wishlist = get_user_meta( get_current_user_id(), 'awor_wishlist', true );
                if ( is_array( $user_wishlist ) ) {
                    $wishlist_count = count( $user_wishlist );
                }
                ?>
                <span class="stat-number"><?php echo esc_html( $wishlist_count ); ?></span>
                <span class="stat-label"><?php esc_html_e( 'Wishlist Items', 'awor-coffee' ); ?></span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-content">
                <?php
                $loyalty_points = get_user_meta( get_current_user_id(), 'awor_loyalty_points', true );
                $loyalty_points = $loyalty_points ? $loyalty_points : 0;
                ?>
                <span class="stat-number"><?php echo esc_html( $loyalty_points ); ?></span>
                <span class="stat-label"><?php esc_html_e( 'Loyalty Points', 'awor-coffee' ); ?></span>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="dashboard-section">
        <div class="section-header">
            <h3><?php esc_html_e( 'Recent Orders', 'awor-coffee' ); ?></h3>
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>" class="view-all-link">
                <?php esc_html_e( 'View All Orders', 'awor-coffee' ); ?>
            </a>
        </div>
        
        <div class="recent-orders">
            <?php
            $customer_orders = wc_get_orders( array(
                'customer' => get_current_user_id(),
                'limit'    => 3,
                'orderby'  => 'date',
                'order'    => 'DESC',
            ) );

            if ( $customer_orders ) {
                foreach ( $customer_orders as $order ) {
                    ?>
                    <div class="order-item">
                        <div class="order-info">
                            <div class="order-number">
                                <strong><?php printf( esc_html__( 'Order #%s', 'awor-coffee' ), $order->get_order_number() ); ?></strong>
                            </div>
                            <div class="order-date">
                                <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo esc_attr( $order->get_status() ); ?>">
                                    <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
                                </span>
                            </div>
                        </div>
                        <div class="order-total">
                            <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
                        </div>
                        <div class="order-actions">
                            <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="btn btn-small btn-outline">
                                <?php esc_html_e( 'View', 'awor-coffee' ); ?>
                            </a>
                            <?php if ( $order->has_status( 'completed' ) && $order->is_download_permitted() ) : ?>
                                <a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="btn btn-small btn-primary">
                                    <?php esc_html_e( 'Download', 'awor-coffee' ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="no-orders">
                    <i class="fas fa-shopping-bag"></i>
                    <p><?php esc_html_e( 'No orders have been made yet.', 'woocommerce' ); ?></p>
                    <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn-primary">
                        <?php esc_html_e( 'Start Shopping', 'awor-coffee' ); ?>
                    </a>
                </div>
                <?php
            }
            ?>
        </div>
    </div>

    <!-- Wishlist Preview -->
    <div class="dashboard-section">
        <div class="section-header">
            <h3><?php esc_html_e( 'My Wishlist', 'awor-coffee' ); ?></h3>
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'wishlist' ) ); ?>" class="view-all-link">
                <?php esc_html_e( 'View All', 'awor-coffee' ); ?>
            </a>
        </div>
        
        <div class="wishlist-preview">
            <?php
            $user_wishlist = get_user_meta( get_current_user_id(), 'awor_wishlist', true );
            if ( is_array( $user_wishlist ) && !empty( $user_wishlist ) ) {
                $wishlist_products = array_slice( $user_wishlist, 0, 4 );
                foreach ( $wishlist_products as $product_id ) {
                    $product = wc_get_product( $product_id );
                    if ( $product ) {
                        ?>
                        <div class="wishlist-item">
                            <a href="<?php echo esc_url( $product->get_permalink() ); ?>">
                                <?php echo wp_get_attachment_image( get_post_thumbnail_id( $product_id ), 'thumbnail' ); ?>
                                <span class="product-name"><?php echo esc_html( $product->get_name() ); ?></span>
                                <span class="product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
                            </a>
                            <button class="btn btn-small btn-primary quick-add-to-cart" data-product-id="<?php echo esc_attr( $product_id ); ?>">
                                <?php esc_html_e( 'Add to Cart', 'awor-coffee' ); ?>
                            </button>
                        </div>
                        <?php
                    }
                }
            } else {
                ?>
                <div class="no-wishlist">
                    <i class="fas fa-heart"></i>
                    <p><?php esc_html_e( 'Your wishlist is empty.', 'awor-coffee' ); ?></p>
                </div>
                <?php
            }
            ?>
        </div>
    </div>

    <!-- Loyalty Program -->
    <div class="dashboard-section">
        <div class="section-header">
            <h3><?php esc_html_e( 'Loyalty Program', 'awor-coffee' ); ?></h3>
        </div>
        
        <div class="loyalty-program">
            <div class="loyalty-card">
                <div class="loyalty-header">
                    <h4><?php esc_html_e( 'Coffee Lover Rewards', 'awor-coffee' ); ?></h4>
                    <div class="current-tier">
                        <?php
                        $total_spent = wc_get_customer_total_spent( get_current_user_id() );
                        $tier = 'Bronze';
                        if ( $total_spent >= 1000000 ) $tier = 'Platinum';
                        elseif ( $total_spent >= 500000 ) $tier = 'Gold';
                        elseif ( $total_spent >= 250000 ) $tier = 'Silver';
                        ?>
                        <span class="tier-badge tier-<?php echo esc_attr( strtolower( $tier ) ); ?>">
                            <?php echo esc_html( $tier ); ?> Member
                        </span>
                    </div>
                </div>
                
                <div class="loyalty-points">
                    <div class="points-balance">
                        <span class="points-number"><?php echo esc_html( $loyalty_points ); ?></span>
                        <span class="points-label"><?php esc_html_e( 'Points Available', 'awor-coffee' ); ?></span>
                    </div>
                    
                    <div class="points-next-reward">
                        <?php
                        $next_reward = 1000 - ( $loyalty_points % 1000 );
                        ?>
                        <p><?php printf( esc_html__( '%d points to next reward', 'awor-coffee' ), $next_reward ); ?></p>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo esc_attr( ( $loyalty_points % 1000 ) / 10 ); ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="loyalty-benefits">
                    <h5><?php esc_html_e( 'Your Benefits', 'awor-coffee' ); ?></h5>
                    <ul>
                        <li><i class="fas fa-check"></i> <?php esc_html_e( 'Free shipping on orders over Rp500.000', 'awor-coffee' ); ?></li>
                        <li><i class="fas fa-check"></i> <?php esc_html_e( 'Early access to new products', 'awor-coffee' ); ?></li>
                        <li><i class="fas fa-check"></i> <?php esc_html_e( 'Birthday discount 15%', 'awor-coffee' ); ?></li>
                        <?php if ( $tier !== 'Bronze' ) : ?>
                        <li><i class="fas fa-check"></i> <?php esc_html_e( 'Priority customer support', 'awor-coffee' ); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="dashboard-section">
        <div class="section-header">
            <h3><?php esc_html_e( 'Quick Actions', 'awor-coffee' ); ?></h3>
        </div>
        
        <div class="quick-actions">
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="action-content">
                    <h4><?php esc_html_e( 'Manage Addresses', 'awor-coffee' ); ?></h4>
                    <p><?php esc_html_e( 'Update your billing and shipping addresses', 'awor-coffee' ); ?></p>
                </div>
            </a>
            
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'payment-methods' ) ); ?>" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="action-content">
                    <h4><?php esc_html_e( 'Payment Methods', 'awor-coffee' ); ?></h4>
                    <p><?php esc_html_e( 'Manage your saved payment methods', 'awor-coffee' ); ?></p>
                </div>
            </a>
            
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="action-content">
                    <h4><?php esc_html_e( 'Account Details', 'awor-coffee' ); ?></h4>
                    <p><?php esc_html_e( 'Update your personal information', 'awor-coffee' ); ?></p>
                </div>
            </a>
            
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'downloads' ) ); ?>" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-download"></i>
                </div>
                <div class="action-content">
                    <h4><?php esc_html_e( 'Downloads', 'awor-coffee' ); ?></h4>
                    <p><?php esc_html_e( 'Access your digital purchases', 'awor-coffee' ); ?></p>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="dashboard-section">
        <div class="section-header">
            <h3><?php esc_html_e( 'Recent Activity', 'awor-coffee' ); ?></h3>
        </div>
        
        <div class="recent-activity">
            <?php
            // Get recent activity (orders, reviews, etc.)
            $activities = array();
            
            // Recent orders
            $recent_orders = wc_get_orders( array(
                'customer' => get_current_user_id(),
                'limit'    => 3,
                'orderby'  => 'date',
                'order'    => 'DESC',
            ) );
            
            foreach ( $recent_orders as $order ) {
                $activities[] = array(
                    'type' => 'order',
                    'date' => $order->get_date_created(),
                    'content' => sprintf( __( 'Order #%s was %s', 'awor-coffee' ), $order->get_order_number(), wc_get_order_status_name( $order->get_status() ) ),
                    'icon' => 'fas fa-shopping-bag'
                );
            }
            
            // Sort by date
            usort( $activities, function( $a, $b ) {
                return $b['date']->getTimestamp() - $a['date']->getTimestamp();
            });
            
            if ( !empty( $activities ) ) {
                foreach ( array_slice( $activities, 0, 5 ) as $activity ) {
                    ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="<?php echo esc_attr( $activity['icon'] ); ?>"></i>
                        </div>
                        <div class="activity-content">
                            <p><?php echo esc_html( $activity['content'] ); ?></p>
                            <span class="activity-date"><?php echo esc_html( human_time_diff( $activity['date']->getTimestamp() ) ); ?> ago</span>
                        </div>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="no-activity">
                    <p><?php esc_html_e( 'No recent activity.', 'awor-coffee' ); ?></p>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</div>

<p>
    <?php
    printf(
        wp_kses( __( 'From your account dashboard you can view your <a href="%1$s">recent orders</a>, manage your <a href="%2$s">shipping and billing addresses</a>, and <a href="%3$s">edit your password and account details</a>.', 'woocommerce' ), $allowed_html ),
        esc_url( wc_get_endpoint_url( 'orders' ) ),
        esc_url( wc_get_endpoint_url( 'edit-address' ) ),
        esc_url( wc_get_endpoint_url( 'edit-account' ) )
    );
    ?>
</p>
