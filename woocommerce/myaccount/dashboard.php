<?php
/**
 * My Account Dashboard - with Internal Staff Portal Integration
 * Memisahkan tampilan antara customer biasa dan staf internal
 *
 * @package AworCoffeeTheme
 */

if (!defined('ABSPATH')) exit;

$current_user = wp_get_current_user();
$user_roles   = (array) $current_user->roles;

// ============================================================
// IDENTIFIKASI HAK AKSES PORTAL INTERNAL
// ============================================================
$internal_roles = [
    'administrator',
    'it_support',
    'operasional_manager',
    'staff_gudang',
    'finance_awor',
    'hrd',
    'barista',
    'manager_outlet',
    'sales',
    'teknisi',
    'marketing_sales'
];
$is_internal_staff = !empty(array_intersect($internal_roles, $user_roles));

// Cek endpoint aktif
global $wp;
$current_endpoint = WC()->query->get_current_endpoint();
$is_dashboard     = empty($current_endpoint) && empty($wp->query_vars['page']);
$is_awor_internal = isset($wp->query_vars['awor-internal']);
?>

<div class="awor-account-dashboard">
    <?php if ( $is_internal_staff ) : ?>
        <!-- ========== TAMPILAN KHUSUS STAF INTERNAL ========== -->
        <?php if ( $is_dashboard ) : ?>
            <div class="internal-dashboard-header" style="margin-bottom: 30px;">
                <h2 style="margin-bottom: 5px;"><i class="fas fa-id-card" style="color: #d4a373; margin-right: 10px;"></i> Portal Staf Internal</h2>
                <p style="color: #666;">Selamat datang, <?php echo esc_html($current_user->display_name); ?>. Pilih portal sesuai divisi Anda.</p>
            </div>

            <div class="dashboard-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <?php
                $is_admin     = in_array('administrator', $user_roles);
                $is_marketing = in_array('marketing_sales', $user_roles) || $is_admin;
                $is_it        = in_array('it_support', $user_roles) || $is_admin;
                $is_supply    = in_array('staff_gudang', $user_roles) || in_array('finance_awor', $user_roles) || in_array('operasional_manager', $user_roles) || $is_admin;
                $is_outlet    = in_array('barista', $user_roles) || in_array('manager_outlet', $user_roles) || in_array('operasional_manager', $user_roles) || $is_admin;
                $is_hrd       = in_array('hrd', $user_roles) || $is_admin;
                ?>

                <?php if ( $is_outlet || $is_hrd || $is_supply ) : ?>
                <a href="<?php echo esc_url(wc_get_account_endpoint_url('awor-internal')); ?>" class="dashboard-card" style="background: linear-gradient(145deg, #ffffff 0%, #fdf8f3 100%); border: 1px solid #eaddd0; border-radius: 16px; padding: 25px 20px; text-decoration: none; color: #333; box-shadow: 0 6px 12px rgba(0,0,0,0.03); transition: transform 0.2s, box-shadow 0.2s;">
                    <i class="fas fa-store-alt" style="font-size: 2.5rem; color: #d4a373; margin-bottom: 20px;"></i>
                    <h4 style="margin: 0 0 10px; font-size: 1.3rem;">Portal Operasional</h4>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">Request Supply, Maintenance, Rekrutmen, & Laporan Outlet</p>
                </a>
                <?php endif; ?>

                <?php if ( $is_marketing ) : ?>
                <a href="<?php echo esc_url(home_url('/awor-marketing/')); ?>" class="dashboard-card" style="background: #fff; border: 1px solid #ffd8c4; border-radius: 16px; padding: 25px 20px; text-decoration: none; color: #333; box-shadow: 0 6px 12px rgba(0,0,0,0.03);">
                    <i class="fas fa-bullhorn" style="font-size: 2.5rem; color: #e85d04; margin-bottom: 20px;"></i>
                    <h4 style="margin: 0 0 10px; font-size: 1.3rem;">Portal Marketing</h4>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">Publikasi Berita, Promo & Event</p>
                </a>
                <?php endif; ?>

                <?php if ( $is_it ) : ?>
                <a href="<?php echo esc_url(home_url('/awor-sales/')); ?>" class="dashboard-card" style="background: #fff; border: 1px solid #bae6fd; border-radius: 16px; padding: 25px 20px; text-decoration: none; color: #333;">
                    <i class="fas fa-laptop-code" style="font-size: 2.5rem; color: #0284c7; margin-bottom: 20px;"></i>
                    <h4 style="margin: 0 0 10px; font-size: 1.3rem;">Portal Web Store</h4>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">Upload Produk WooCommerce</p>
                </a>
                <?php endif; ?>

                <?php if ( $is_supply ) : ?>
                <a href="<?php echo esc_url(home_url('/awor-supply/')); ?>" class="dashboard-card" style="background: #fff; border: 1px solid #cbd5e1; border-radius: 16px; padding: 25px 20px; text-decoration: none; color: #333;">
                    <i class="fas fa-warehouse" style="font-size: 2.5rem; color: #334155; margin-bottom: 20px;"></i>
                    <h4 style="margin: 0 0 10px; font-size: 1.3rem;">Portal Logistik</h4>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">Katalog & Verifikasi Gudang</p>
                </a>
                <?php endif; ?>

                <?php if ( $is_admin ) : ?>
                <a href="<?php echo esc_url(admin_url()); ?>" class="dashboard-card" style="background: #fff; border: 1px solid #cbd5e1; border-radius: 16px; padding: 25px 20px; text-decoration: none; color: #333;">
                    <i class="fas fa-cogs" style="font-size: 2.5rem; color: #555; margin-bottom: 20px;"></i>
                    <h4 style="margin: 0 0 10px; font-size: 1.3rem;">WP Admin</h4>
                    <p style="margin: 0; color: #666; font-size: 0.9rem;">Administrasi Situs</p>
                </a>
                <?php endif; ?>
            </div>

            <div style="margin-top: 40px; text-align: right;">
                <a href="<?php echo esc_url(wp_logout_url(wc_get_page_permalink('myaccount'))); ?>" class="btn btn--outline" style="padding: 10px 20px; border: 1px solid #ccc; border-radius: 8px; text-decoration: none; color: #555;">
                    <i class="fas fa-sign-out-alt" style="margin-right: 6px;"></i> Logout
                </a>
            </div>

        <?php elseif ( $is_awor_internal ) : ?>
            <div class="awor-internal-dashboard-wrapper">
                <?php
                $internal_page = get_page_by_path('awor-internal');
                if ($internal_page && $internal_page->post_status === 'publish') {
                    echo apply_filters('the_content', $internal_page->post_content);
                } else {
                    echo '<div class="woocommerce-Message woocommerce-Message--info">Halaman portal internal tidak ditemukan. Pastikan halaman dengan slug <code>/awor-internal/</code> sudah dibuat.</div>';
                }
                ?>
            </div>
        <?php else : ?>
            <div class="awor-account-content">
                <?php do_action('woocommerce_account_content'); ?>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <!-- ========== TAMPILAN CUSTOMER BIASA (NON-INTERNAL) ========== -->
        <?php if ( $is_dashboard ) : ?>
            <div class="dashboard-header">
                <div class="dashboard-header__welcome">
                    <h3>Halo, <?php echo esc_html($current_user->display_name); ?>!</h3>
                    <p>Selamat datang di dashboard akun Anda. Silakan gunakan menu di bawah untuk mengelola pesanan, alamat, dan detail akun Anda.</p>
                </div>
            </div>

            <div class="dashboard-cards">
                <a href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>" class="dashboard-card">
                    <i class="fas fa-box-open"></i>
                    <h4>Pesanan Saya</h4>
                    <p>Lacak, kembalikan, atau beli lagi</p>
                </a>
                <a href="<?php echo esc_url(wc_get_endpoint_url('edit-address')); ?>" class="dashboard-card">
                    <i class="fas fa-map-marker-alt"></i>
                    <h4>Alamat Saya</h4>
                    <p>Ubah alamat & detail kontak</p>
                </a>
                <a href="<?php echo esc_url(wc_get_endpoint_url('payment-methods')); ?>" class="dashboard-card">
                    <i class="fas fa-credit-card"></i>
                    <h4>Metode Pembayaran</h4>
                    <p>Kelola metode pembayaran</p>
                </a>
                <a href="<?php echo esc_url(wc_get_endpoint_url('edit-account')); ?>" class="dashboard-card">
                    <i class="fas fa-user-circle"></i>
                    <h4>Detail Akun</h4>
                    <p>Ubah password Anda</p>
                </a>
            </div>

            <div class="dashboard-actions" style="margin-top: 3rem;">
                <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn--primary"><i class="fas fa-shopping-cart" style="margin-right: 6px;"></i> Mulai Berbelanja</a>
                <a href="<?php echo esc_url( wp_logout_url( wc_get_page_permalink( 'myaccount' ) ) ); ?>" class="btn btn--outline" style="margin-left: 1rem;"><i class="fas fa-sign-out-alt" style="margin-right: 6px;"></i> Logout</a>
            </div>

        <?php else : ?>
            <div class="awor-account-content">
                <?php do_action( 'woocommerce_account_content' ); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>