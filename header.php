<?php
/**
 * The header for our theme (Redesign "Coffeo" - v15.7 Final)
 * - FIX: Mengembalikan posisi icon ke kanan.
 * - FIX: Mengaktifkan fungsi Hamburger / Burger Button untuk Mobile Menu.
 * - Terintegrasi penuh dengan Customizer.
 *
 * @package AworCoffeeTheme
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?php wp_head(); ?>

    <style>
        /* ==============================================
           HEADER STYLES (Terintegrasi Customizer)
           ============================================== */
        .site-header {
            position: relative;
            width: 100%;
            z-index: 1000;
            transition: all 0.3s ease;
            border-bottom: 1px solid;
            background-color: <?php echo esc_attr( get_theme_mod( 'awor_header_bg', '#ffffff' ) ); ?>;
            border-bottom-color: <?php echo esc_attr( get_theme_mod( 'awor_header_border', '#eaeaea' ) ); ?>;
            padding-top: <?php echo esc_attr( get_theme_mod( 'awor_header_padding_v', '1.2' ) ); ?>rem;
            padding-bottom: <?php echo esc_attr( get_theme_mod( 'awor_header_padding_v', '1.2' ) ); ?>rem;
        }
        .site-header.is-sticky {
            position: fixed;
            top: 0;
            left: 0;
            background: rgba(255,255,255,0.98);
            backdrop-filter: blur(10px);
            animation: slideDown 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        @keyframes slideDown {
            from { transform: translateY(-100%); }
            to   { transform: translateY(0); }
        }
        .header-container {
            max-width: <?php echo esc_attr( get_theme_mod( 'awor_container_max_width', '1320' ) ); ?>px;
            margin: 0 auto;
            padding: 0 24px;
        }
        .header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }
        
        /* 1. LOGO (KIRI) */
        .header-logo { flex-shrink: 0; }
        .header-logo img {
            max-height: <?php echo esc_attr( get_theme_mod( 'awor_logo_max_height', '45' ) ); ?>px;
            width: auto;
            display: block;
        }
        .header-logo .site-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            text-decoration: none;
        }
        
        /* 2. DESKTOP NAVIGATION (TENGAH) */
        .header-nav.desktop-nav {
            flex: 1;
            display: flex;
            justify-content: center;
        }
        .header-nav .primary-menu {
            display: flex;
            gap: 32px;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .header-nav .primary-menu a {
            font-weight: 600;
            font-size: 0.95rem;
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            text-decoration: none;
            transition: color 0.2s ease;
            padding: 8px 0;
        }
        .header-nav .primary-menu a:hover {
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_hover', '#888888' ) ); ?>;
        }
        
        /* Dropdown Menu Desktop */
        .header-nav .menu-item-has-children { position: relative; }
        .header-nav .sub-menu {
            position: absolute;
            top: 100%;
            left: 0;
            background: <?php echo esc_attr( get_theme_mod( 'awor_header_bg', '#ffffff' ) ); ?>;
            border: 1px solid <?php echo esc_attr( get_theme_mod( 'awor_header_border', '#eaeaea' ) ); ?>;
            border-radius: 8px;
            padding: 12px 0;
            min-width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.2s ease;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .header-nav .menu-item-has-children:hover > .sub-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .header-nav .sub-menu li { padding: 0; }
        .header-nav .sub-menu a { display: block; padding: 8px 20px; font-size: 0.85rem; }

        /* 3. ACTIONS & BURGER ICON (KANAN) */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        .header-action {
            background: none;
            border: none;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 1.2rem;
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            transition: background 0.2s ease;
            text-decoration: none;
            position: relative;
        }
        .header-action:hover {
            background: rgba(0,0,0,0.05);
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_hover', '#888888' ) ); ?>;
        }
        .cart-count {
            position: absolute;
            top: -2px;
            right: -2px;
            background: <?php echo esc_attr( get_theme_mod( 'awor_color_accent', '#d4a373' ) ); ?>;
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            min-width: 18px;
            height: 18px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
        }
        .language-switcher select {
            background: transparent;
            border: none;
            font-size: 0.85rem;
            cursor: pointer;
            padding: 6px;
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
        }

        /* Burger Button Styles */
        .mobile-toggle {
            display: none; /* Disembunyikan di Desktop */
            background: none;
            border: none;
            cursor: pointer;
            width: 40px;
            height: 40px;
            padding: 0;
            margin-left: 5px;
            align-items: center;
            justify-content: center;
        }
        .hamburger {
            display: block;
            width: 24px;
            height: 2px;
            background: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            position: relative;
            transition: all 0.3s ease;
        }
        .hamburger::before, .hamburger::after {
            content: '';
            position: absolute;
            width: 24px;
            height: 2px;
            background: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            transition: all 0.3s ease;
            left: 0;
        }
        .hamburger::before { top: -8px; }
        .hamburger::after { bottom: -8px; }

        /* ==============================================
           MOBILE MENU PANEL (SIDEBAR OFFCANVAS)
           ============================================== */
        .mobile-panel {
            position: fixed;
            top: 0;
            right: 0;
            width: 300px;
            max-width: 80%;
            height: 100vh;
            background: <?php echo esc_attr( get_theme_mod( 'awor_header_bg', '#ffffff' ) ); ?>;
            z-index: 1002;
            transform: translateX(100%);
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
            box-shadow: -5px 0 20px rgba(0,0,0,0.1);
        }
        .mobile-panel.is-open { transform: translateX(0); }
        .mobile-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0,0,0,0.5); z-index: 1001;
            opacity: 0; visibility: hidden; transition: all 0.3s ease;
        }
        .mobile-overlay.is-visible { opacity: 1; visibility: visible; }
        body.mobile-menu-is-open { overflow: hidden; } /* Kunci scroll body */
        
        .mobile-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 20px; border-bottom: 1px solid <?php echo esc_attr( get_theme_mod( 'awor_header_border', '#eaeaea' ) ); ?>;
        }
        .mobile-close {
            background: none; border: none; font-size: 1.5rem; cursor: pointer; color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
        }
        .mobile-body { flex: 1; overflow-y: auto; padding: 20px; }
        .mobile-menu { list-style: none; margin: 0; padding: 0; }
        .mobile-menu li { margin-bottom: 15px; }
        .mobile-menu a {
            display: block; font-weight: 700; font-size: 1.1rem;
            color: <?php echo esc_attr( get_theme_mod( 'awor_header_link_color', '#2a2a2a' ) ); ?>;
            text-decoration: none; border-bottom: 1px solid <?php echo esc_attr( get_theme_mod( 'awor_header_border', '#eaeaea' ) ); ?>;
            padding-bottom: 10px;
        }
        .mobile-menu .sub-menu { padding-left: 15px; margin-top: 10px; border-left: 2px solid <?php echo esc_attr( get_theme_mod( 'awor_color_accent', '#d4a373' ) ); ?>; }
        .mobile-menu .sub-menu a { font-size: 0.95rem; font-weight: 600; border: none; padding-bottom: 5px; }

        /* ==============================================
           RESPONSIVE BREAKPOINTS
           ============================================== */
        @media (max-width: 992px) {
            .desktop-nav { display: none !important; } /* Sembunyikan menu tengah di HP */
            .mobile-toggle { display: inline-flex; } /* Munculkan tombol burger di HP */
        }
        @media (max-width: 576px) {
            .header-container { padding: 0 16px; }
            .header-action { width: 36px; height: 36px; font-size: 1.1rem; }
            .header-logo img { max-height: 35px !important; }
        }
    </style>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'awor-coffee' ); ?></a>

<?php $header_sticky = get_theme_mod( 'awor_header_sticky', 1 ); ?>

<header id="site-header" class="site-header <?php echo $header_sticky ? 'is-sticky' : ''; ?>">
    <div class="header-container">
        <div class="header-row">

            <div class="header-logo">
                <?php if ( has_custom_logo() ) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-title"><?php bloginfo( 'name' ); ?></a>
                <?php endif; ?>
            </div>

            <nav class="header-nav desktop-nav">
                <?php
                if ( has_nav_menu( 'primary' ) ) {
                    wp_nav_menu( [
                        'theme_location' => 'primary',
                        'menu_class'     => 'primary-menu',
                        'container'      => false,
                        'depth'          => 3,
                    ] );
                }
                ?>
            </nav>

            <div class="header-actions">
                <button class="header-action search-toggle" aria-label="<?php esc_attr_e( 'Search', 'awor-coffee' ); ?>" data-bs-toggle="modal" data-bs-target="#searchModal">
                    <i class="fas fa-search"></i>
                </button>

                <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                    <button class="header-action cart-toggle position-relative" aria-label="<?php esc_attr_e( 'Cart', 'awor-coffee' ); ?>" data-bs-toggle="modal" data-bs-target="#cartModalCentered">
                        <i class="fas fa-shopping-bag"></i>
                        <span class="cart-count"><?php echo WC()->cart->get_cart_contents_count(); ?></span>
                    </button>
                <?php endif; ?>

                <button class="header-action account-toggle" aria-label="<?php echo is_user_logged_in() ? esc_attr__( 'My Account', 'awor-coffee' ) : esc_attr__( 'Login', 'awor-coffee' ); ?>" data-bs-toggle="modal" data-bs-target="#accountModal">
                    <i class="fas fa-user-circle"></i>
                </button>

                <?php if ( function_exists( 'pll_the_languages' ) ) : ?>
                    <div class="language-switcher desktop-only">
                        <?php pll_the_languages( [ 'dropdown' => 1, 'show_flags' => 0, 'display_names_as' => 'slug' ] ); ?>
                    </div>
                <?php endif; ?>

                <button class="mobile-toggle" id="mobile-toggle" aria-label="Menu">
                    <span class="hamburger"></span>
                </button>
            </div>

        </div>
    </div>
</header>

<div class="mobile-panel" id="mobile-panel">
    <div class="mobile-header">
        <div class="header-logo">
            <?php if ( has_custom_logo() ) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <span class="site-title"><?php bloginfo( 'name' ); ?></span>
            <?php endif; ?>
        </div>
        <button class="mobile-close" id="mobile-close" aria-label="Close">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="mobile-body">
        <?php
        if ( has_nav_menu( 'primary' ) ) {
            wp_nav_menu( [
                'theme_location' => 'primary',
                'menu_class'     => 'mobile-menu',
                'container'      => 'nav',
                'depth'          => 2, // Batasi kedalaman menu di mobile
            ] );
        }
        ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
            <a href="#" data-bs-toggle="modal" data-bs-target="#accountModal" style="display:block; text-decoration:none; color:var(--primary); font-weight:700; margin-bottom:15px;">
                <i class="fas fa-user-circle me-2"></i> <?php echo is_user_logged_in() ? 'Akun Saya' : 'Login / Daftar'; ?>
            </a>
        </div>
    </div>
</div>
<div class="mobile-overlay" id="mobile-overlay"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('mobile-toggle');
    const closeBtn  = document.getElementById('mobile-close');
    const panel     = document.getElementById('mobile-panel');
    const overlay   = document.getElementById('mobile-overlay');
    const body      = document.body;

    function openMobileMenu() {
        panel.classList.add('is-open');
        overlay.classList.add('is-visible');
        body.classList.add('mobile-menu-is-open');
    }

    function closeMobileMenu() {
        panel.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        body.classList.remove('mobile-menu-is-open');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', openMobileMenu);
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', closeMobileMenu);
    }
    if (overlay) {
        overlay.addEventListener('click', closeMobileMenu);
    }
});
</script>

<main id="main" class="site-main">