<?php
/**
 * Core Theme Functions - Awor Coffee (Premium Edition v16.1 Final Master)
 * FIX: Hapus duplikasi Enqueue Script & Bentrok Nonce AJAX.
 * FIX: Pencegahan PHP 8 Fatal Error pada Option RajaOngkir.
 * FIX: Penggabungan override woocommerce_checkout_fields.
 * FIX: Customizer Blank Screen (Sanitization & Filter Conflict Fix).
 * FIX: Register CPT 'bio_links' dengan hirarki agar fitur Folder & Order berfungsi.
 * NEW: Customizer Lengkap untuk Hero Editorial Luxury.
 * NEW: Form Registrasi WooCommerce Custom.
 * UPDATE: Semua fungsi Supply, Role, & Akses dipertahankan.
 * REMOVED: Seluruh integrasi RajaOngkir (Shipping Method, AJAX City, Dropdown Provinsi/Kota).
 * REMOVED: Sistem Event Bawaan Lama (CPT mep_events, Metabox Event, AJAX Event Booking, Woo Event Ticket).
 * ADDED: Custom Shop Logo & Ukuran via Customizer.
 *
 * @package AworCoffeeTheme
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// ============================================================
// === 1. KONSTANTA & SETUP TEMA
// ============================================================
define( 'AWOR_THEME_URI', get_template_directory_uri() );
define( 'AWOR_THEME_DIR', get_template_directory() );

function awor_theme_setup() {
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'custom-logo' );
    add_theme_support( 'woocommerce' );
    add_image_size( 'awor-medium', 600, 400, true );
    add_image_size( 'awor-large', 1200, 800, true );
    add_image_size( 'awor-promo-banner', 2100, 900, true );

    register_nav_menus( [
        'primary'     => 'Primary Menu',
        'footer'      => 'Footer Menu (Privacy)',
        'footer_help' => 'Footer Menu (Help/Services)',
    ] );

    add_theme_support( 'customize-selective-refresh-widgets' );
}
add_action( 'after_setup_theme', 'awor_theme_setup' );

// MENGIZINKAN UPLOAD FILE FONT & VIDEO KE MEDIA LIBRARY
add_filter( 'upload_mimes', 'awor_allow_font_uploads' );
function awor_allow_font_uploads( $mimes ) {
    $mimes['ttf']   = 'font/ttf';
    $mimes['woff']  = 'font/woff';
    $mimes['woff2'] = 'font/woff2';
    $mimes['otf']   = 'font/otf';
    $mimes['mp4']   = 'video/mp4';
    $mimes['webm']  = 'video/webm';
    return $mimes;
}

// BYPASS PENGECEKAN KEAMANAN WORDPRESS YANG MEMBLOKIR UPLOAD FONT
add_filter( 'wp_check_filetype_and_ext', 'awor_correct_font_filetype', 10, 4 );
function awor_correct_font_filetype( $data, $file, $filename, $mimes ) {
    $ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
    if ( in_array( $ext, [ 'ttf', 'otf', 'woff', 'woff2' ] ) ) {
        $data['ext']  = $ext;
        $data['type'] = 'font/' . $ext;
    }
    return $data;
}

// FILTER UNTUK MENGUBAH ID CROP IMAGE MENJADI URL SECARA OTOMATIS (Aman untuk Customizer)
add_action('init', function() {
    if ( is_admin() || is_customize_preview() ) return;
    
    $crop_mods = ['awor_hero_video_poster', 'awor_hero_gallery_1', 'awor_hero_gallery_2', 'awor_hero_gallery_3', 'awor_hero_gallery_4', 'awor_hero_gallery_5'];
    foreach ($crop_mods as $mod) {
        add_filter("theme_mod_{$mod}", function($value) {
            if ( is_numeric($value) && $value > 0 ) {
                $url = wp_get_attachment_url($value);
                return $url ? $url : $value;
            }
            return $value;
        });
    }
});


// ============================================================
// === 2. REGISTER CUSTOM POST TYPES & TAXONOMIES
// ============================================================
add_action( 'init', 'awor_register_all_custom_post_types' );
function awor_register_all_custom_post_types() {
    // 1. Outlets
    register_post_type( 'outlet', [
        'labels'      => [ 'name' => 'Outlets', 'singular_name' => 'Outlet' ],
        'public'      => true,
        'has_archive' => true,
        'rewrite'     => [ 'slug' => 'outlets' ],
        'supports'    => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
        'menu_icon'   => 'dashicons-store',
    ] );

    // 2. Job Vacancies
    register_post_type( 'job-vacancy', [
        'labels'      => [ 'name' => 'Job Vacancies', 'singular_name' => 'Job Vacancy' ],
        'public'      => true,
        'has_archive' => true,
        'rewrite'     => [ 'slug' => 'careers' ],
        'supports'    => [ 'title', 'editor' ],
        'menu_icon'   => 'dashicons-businessperson',
    ] );

    // 3. Bio Links (Linktree Clone - DIPERBAIKI)
    register_post_type('bio_links', [
        'labels'             => [
            'name'           => 'Bio Links',
            'singular_name'  => 'Bio Link',
            'add_new'        => 'Tambah Link Baru',
            'add_new_item'   => 'Tambah Link Baru',
            'all_items'      => 'Semua Link',
        ],
        'public'             => true,
        'has_archive'        => false,
        'hierarchical'       => true, // PENTING: Agar fitur Parent/Folder berfungsi
        'menu_icon'          => 'dashicons-share',
        'supports'           => ['title', 'custom-fields', 'page-attributes', 'thumbnail'], // page-attributes untuk menu_order
        'exclude_from_search'=> true,
        'publicly_queryable' => false,
    ]);

    // 4. Storage CPTs (Internal)
    $storage_cpts = [
        'job_application' => [ 'name' => 'Lamaran Masuk', 'icon' => 'dashicons-id-alt', 'supports' => [ 'title', 'editor' ] ],
        'service_request' => [ 'name' => 'Permintaan Servis', 'icon' => 'dashicons-admin-generic', 'supports' => [ 'title', 'editor', 'author' ] ],
    ];
    foreach ( $storage_cpts as $cpt => $data ) {
        register_post_type( $cpt, [
            'labels'       => [ 'name' => $data['name'], 'singular_name' => $data['name'] ],
            'public'       => true,
            'show_ui'      => true,
            'show_in_menu' => true,
            'menu_icon'    => $data['icon'],
            'supports'     => isset($data['supports']) ? $data['supports'] : [ 'title', 'editor' ],
            'capabilities' => [ 'create_posts' => 'do_not_allow' ],
            'map_meta_cap' => true,
        ] );
    }

    // Taxonomy: Template Perbaikan (Untuk Service Request)
    register_taxonomy( 'template_perbaikan', 'service_request', [
        'labels'       => [ 
            'name' => 'Template Perbaikan', 
            'singular_name' => 'Template Perbaikan', 
            'add_new_item' => 'Tambah Template Baru' 
        ],
        'hierarchical' => true,
        'show_ui'      => true,
        'show_admin_column' => true,
        'show_in_rest' => true,
    ] );
}

// ============================================================
// === 3. ENQUEUE ASSETS (CSS & JS)
// ============================================================
function awor_enqueue_assets() {
    $font_body      = get_theme_mod( 'awor_font_body', 'Quicksand' );
    $font_heading   = get_theme_mod( 'awor_font_heading', 'Lato' );
    $custom_body    = get_theme_mod( 'awor_custom_font_body_upload', '' );
    $custom_heading = get_theme_mod( 'awor_custom_font_heading_upload', '' );

    $gfonts = [];
    if ( empty( $custom_body ) && ! in_array( $font_body, ['System Default', 'Arial', 'Helvetica', 'Times New Roman'] ) ) {
        $gfonts[] = str_replace( ' ', '+', $font_body ) . ':wght@300;400;500;600;700';
    }
    if ( empty( $custom_heading ) && ! in_array( $font_heading, ['System Default', 'Arial', 'Helvetica', 'Times New Roman'] ) && $font_heading !== $font_body ) {
        $gfonts[] = str_replace( ' ', '+', $font_heading ) . ':wght@300;400;500;600;700;800;900';
    }

    if ( ! empty( $gfonts ) ) {
        $gfonts_url = 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $gfonts ) . '&display=swap';
        wp_enqueue_style( 'awor-google-fonts', $gfonts_url, [], null );
    }

    wp_enqueue_style( 'bootstrap', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css', [], '5.3.0' );
    wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', [], '6.4.0' );
    wp_enqueue_style( 'awor-style', get_stylesheet_uri(), [ 'bootstrap' ], wp_get_theme()->get( 'Version' ) );

    wp_enqueue_script( 'jquery' );
    wp_enqueue_script( 'bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js', [ 'jquery' ], '5.3.0', true );
    wp_enqueue_script( 'awor-js', AWOR_THEME_URI . '/main.js', [ 'jquery', 'bootstrap-js' ], wp_get_theme()->get( 'Version' ), true );

    // INI ADALAH JEMBATAN PENGHUBUNG AJAX UTAMA
    wp_localize_script( 'awor-js', 'awor_ajax', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'awor_nonce' ),
    ] );
}
add_action( 'wp_enqueue_scripts', 'awor_enqueue_assets' );

// ============================================================
// === 4. CUSTOMIZER — PANEL LENGKAP
// ============================================================
add_action( 'customize_register', 'awor_full_customizer' );
function awor_full_customizer( $wp_customize ) {

    $add = function( $id, $label, $section, $type = 'text', $default = '', $extra = [] ) use ( $wp_customize ) {
        
        // Auto-detect sanitization terbaik agar Customizer tidak pecah
        $sanitize = 'sanitize_text_field';
        if ( $type === 'color' ) $sanitize = 'sanitize_hex_color';
        if ( $type === 'textarea' ) $sanitize = 'sanitize_textarea_field';
        if ( $type === 'url' ) $sanitize = 'esc_url_raw';
        if ( $type === 'image' || $type === 'upload' ) $sanitize = 'esc_url_raw'; 
        if ( $type === 'media' || $type === 'video' ) $sanitize = 'absint';
        
        $setting_args = array_merge( [
            'default'           => $default,
            'sanitize_callback' => $sanitize,
            'transport'         => 'postMessage',
        ], isset($extra['setting']) ? $extra['setting'] : [] );

        $wp_customize->add_setting( $id, $setting_args );

        $control_args = array_merge( [
            'label'   => $label,
            'section' => $section,
            'type'    => $type,
        ], isset($extra['control']) ? $extra['control'] : [] );

        if ( $type === 'color' ) {
            $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, $control_args ) );
        } elseif ( $type === 'image' ) {
            $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $id, $control_args ) );
        } elseif ( $type === 'media' || $type === 'video' ) {
            $wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $control_args ) );
        } elseif ( $type === 'upload' ) {
            $wp_customize->add_control( new WP_Customize_Upload_Control( $wp_customize, $id, $control_args ) );
        } else {
            $wp_customize->add_control( $id, $control_args );
        }
    };

    $all_google_fonts = [
        'System Default' => 'System Default', 'Arial' => 'Arial', 'Quicksand' => 'Quicksand', 'Lato' => 'Lato', 
        'Manrope' => 'Manrope', 'Poppins' => 'Poppins', 'Inter' => 'Inter', 'Roboto' => 'Roboto', 
        'Playfair Display' => 'Playfair Display', 'Open Sans' => 'Open Sans', 'Montserrat' => 'Montserrat', 
        'Cormorant Garamond' => 'Cormorant Garamond', 'DM Sans' => 'DM Sans'
    ];
    ksort($all_google_fonts);

    // --- PANEL 1: GLOBAL DESIGN ---
    $wp_customize->add_panel( 'awor_global', [ 'title' => '🎨 Global Design', 'priority' => 20 ] );
    $wp_customize->add_section( 'awor_colors', [ 'title' => 'Color Palette', 'panel' => 'awor_global' ] );
    $add( 'awor_color_primary',     'Primary Color',  'awor_colors', 'color', '#2a2a2a' );
    $add( 'awor_color_accent',      'Accent Color',  'awor_colors', 'color', '#d4a373' );
    $add( 'awor_color_light_grey',  'Light Grey',   'awor_colors', 'color', '#f4f4f4' );
    $add( 'awor_color_bg_light',    'Page Background', 'awor_colors', 'color', '#fafafa' );

    $wp_customize->add_section( 'awor_typography', [ 'title' => 'Typography', 'panel' => 'awor_global' ] );
    $add( 'awor_font_body', 'Google Font Body', 'awor_typography', 'select', 'DM Sans', [ 'control' => [ 'choices' => $all_google_fonts ], 'setting' => [ 'transport' => 'refresh' ] ] );
    $add( 'awor_font_heading', 'Google Font Heading', 'awor_typography', 'select', 'Cormorant Garamond', [ 'control' => [ 'choices' => $all_google_fonts ], 'setting' => [ 'transport' => 'refresh' ] ] );

    // --- PANEL 2: HEADER ---
    $wp_customize->add_panel( 'awor_header_panel', [ 'title' => '🔝 Header', 'priority' => 30 ] );
    $wp_customize->add_section( 'awor_header_logo', [ 'title' => 'Logo & Layout', 'panel' => 'awor_header_panel' ] );
    $add( 'awor_logo_max_height','Logo Max Height (px)', 'awor_header_logo', 'range', '45', [ 'control' => [ 'input_attrs' => [ 'min' => 20, 'max' => 100 ] ] ] );

    // --- PANEL 3: HOMEPAGE ---
    $wp_customize->add_panel( 'awor_homepage_panel', [ 'title' => '🏠 Homepage', 'priority' => 40 ] );
    $wp_customize->add_section( 'awor_hero_text', [ 'title' => 'Hero Text & Buttons', 'panel' => 'awor_homepage_panel' ] );
    $add( 'awor_hero_kicker', 'Hero Kicker', 'awor_hero_text', 'text', 'Est. 2013 · Specialty Coffee' );
    $add( 'awor_hero_title', 'Hero Title', 'awor_hero_text', 'text', 'Your Other Half' );
    $add( 'awor_hero_subtitle', 'Hero Subtitle', 'awor_hero_text', 'textarea', 'Specialty coffee crafted with passion and precision' );
    $add( 'awor_hero_btn_text', 'Button Text', 'awor_hero_text', 'text', 'Explore Menu' );
    $add( 'awor_hero_btn_link', 'Button Link', 'awor_hero_text', 'url', '/shop' );

    $wp_customize->add_section( 'awor_hero_media', [ 'title' => 'Hero Media & Collage', 'panel' => 'awor_homepage_panel' ] );
    
    $wp_customize->add_setting( 'awor_hero_video_file', [ 'default' => '', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'awor_hero_video_file', [
        'label' => 'Upload Full Video Hero (MP4)', 'section' => 'awor_hero_media', 'mime_type' => 'video',
    ] ) );
    
    $add( 'awor_hero_video_poster', 'Video Poster / Fallback Image', 'awor_hero_media', 'image', '' );
    $add( 'awor_hero_gallery_1', 'Collage Image 1 (Kiri Besar)', 'awor_hero_media', 'image', '' );
    $add( 'awor_hero_gallery_2', 'Collage Image 2 (Atas Tengah)', 'awor_hero_media', 'image', '' );
    $add( 'awor_hero_gallery_3', 'Collage Image 3 (Atas Kanan)', 'awor_hero_media', 'image', '' );
    $add( 'awor_hero_gallery_4', 'Collage Image 4 (Bawah Tengah)', 'awor_hero_media', 'image', '' );
    $add( 'awor_hero_gallery_5', 'Collage Image 5 (Bawah Kanan)', 'awor_hero_media', 'image', '' );

    $wp_customize->add_section( 'awor_hp_sections', [ 'title' => 'Toggle Sections', 'panel' => 'awor_homepage_panel' ] );
    $add( 'awor_show_events', 'Tampilkan Seksi Events', 'awor_hp_sections', 'checkbox', '1' );
    $add( 'awor_show_product_cats', 'Tampilkan Seksi Outlets', 'awor_hp_sections', 'checkbox', '1' );
    $add( 'awor_show_new_arrivals', 'Tampilkan Seksi Shop', 'awor_hp_sections', 'checkbox', '1' );
    $add( 'awor_show_marketplace', 'Tampilkan Seksi Marketplace', 'awor_hp_sections', 'checkbox', '1' );

    // --- PANEL 4: SHOP / WOOCOMMERCE ---
    $wp_customize->add_panel( 'awor_shop_panel', [ 'title' => '🛍️ Shop / WooCommerce', 'priority' => 50 ] );
    $wp_customize->add_section( 'awor_shop_layout', [ 'title' => 'Shop Layout', 'panel' => 'awor_shop_panel' ] );
    $add( 'awor_shop_products_per_page', 'Produk per Halaman', 'awor_shop_layout', 'range', '12', [ 'control' => [ 'input_attrs' => [ 'min' => 4, 'max' => 48, 'step' => 4 ] ] ] );

    // --- NEW: Shop Header Logo Section ---
    $wp_customize->add_section( 'awor_shop_header', [ 
        'title' => 'Shop Header Logo', 
        'panel' => 'awor_shop_panel',
        'description' => 'Pengaturan logo khusus untuk halaman Shop (Archive Produk)'
    ] );
    
    $add( 'awor_shop_logo', 'Logo Khusus Shop', 'awor_shop_header', 'image', '' );
    $add( 'awor_shop_logo_max_height', 'Tinggi Maksimal Logo Shop (px)', 'awor_shop_header', 'range', '45', [ 
        'control' => [ 'input_attrs' => [ 'min' => 20, 'max' => 120, 'step' => 1 ] ] 
    ] );

    // --- PANEL 5: FOOTER ---
    $wp_customize->add_panel( 'awor_footer_panel', [ 'title' => '📌 Footer', 'priority' => 60 ] );
    $wp_customize->add_section( 'awor_footer_logo_sec', [ 'title' => 'Logo & Info', 'panel' => 'awor_footer_panel' ] );
    $add( 'awor_footer_logo', 'Logo Khusus Footer', 'awor_footer_logo_sec', 'image', '' );
    $add( 'awor_contact_address', 'Alamat Kantor', 'awor_footer_logo_sec', 'textarea', '' );
    $add( 'awor_contact_phone', 'No. Telepon', 'awor_footer_logo_sec', 'text', '' );
}

// ============================================================
// === 5. DYNAMIC CSS DARI CUSTOMIZER
// ============================================================
add_action( 'wp_head', 'awor_output_customizer_css' );
function awor_output_customizer_css() {
    $c = [
        'primary'         => get_theme_mod( 'awor_color_primary', '#2a2a2a' ),
        'accent'          => get_theme_mod( 'awor_color_accent', '#d4a373' ),
        'bg_light'        => get_theme_mod( 'awor_color_bg_light', '#fafafa' ),
        'font_body'       => get_theme_mod( 'awor_font_body', 'DM Sans' ),
        'font_heading'    => get_theme_mod( 'awor_font_heading', 'Cormorant Garamond' ),
        'custom_body'     => get_theme_mod( 'awor_custom_font_body_upload', '' ),
        'custom_heading'  => get_theme_mod( 'awor_custom_font_heading_upload', '' ),
        'logo_max_height' => get_theme_mod( 'awor_logo_max_height', '45' ),
        'shop_logo_max_height' => get_theme_mod( 'awor_shop_logo_max_height', '45' ),
    ];
    foreach ( $c as $k => $v ) { $c[ $k ] = esc_attr( $v ); }

    $font_face_css = "";
    if ( ! empty( $c['custom_body'] ) ) {
        $font_face_css .= "@font-face { font-family: 'AworCustomBody'; src: url('{$c['custom_body']}'); }\n";
        $final_font_body = "'AworCustomBody', sans-serif";
    } else {
        $final_font_body = "'{$c['font_body']}', sans-serif";
    }

    if ( ! empty( $c['custom_heading'] ) ) {
        $font_face_css .= "@font-face { font-family: 'AworCustomHeading'; src: url('{$c['custom_heading']}'); }\n";
        $final_font_heading = "'AworCustomHeading', sans-serif";
    } else {
        $final_font_heading = "'{$c['font_heading']}', serif";
    }

    echo "<style id='awor-customizer-css'>
        {$font_face_css}
        :root {
            --primary:        {$c['primary']}; 
            --accent:         {$c['accent']}; 
            --bg-light:       {$c['bg_light']};
            --font-main:      {$final_font_body}; 
            --font-heading:   {$final_font_heading};
        }
        body { font-family: var(--font-main); background-color: var(--bg-light); }
        h1, h2, h3, h4, h5, h6 { font-family: var(--font-heading); }
        .header-logo img { max-height: {$c['logo_max_height']}px; }
        /* Shop specific logo height */
        body.woocommerce-page .header-logo img.shop-logo,
        body.post-type-archive-product .header-logo img.shop-logo { 
            max-height: {$c['shop_logo_max_height']}px !important; 
        }
    </style>\n";
}

// ============================================================
// === 5b. FILTER UNTUK MENGGANTI LOGO DI HALAMAN SHOP
// ============================================================
add_filter( 'get_custom_logo', 'awor_shop_custom_logo', 10, 2 );
function awor_shop_custom_logo( $html, $blog_id ) {
    if ( ! did_action( 'wp' ) ) return $html;

    if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_category() || is_product_tag() || is_product() ) ) {
        $shop_logo_url = get_theme_mod( 'awor_shop_logo' );
        
        if ( ! empty( $shop_logo_url ) ) {
            $custom_logo_attr = [
                'class'   => 'custom-logo shop-logo',
                'loading' => false,
            ];
            
            $shop_logo_id = attachment_url_to_postid( $shop_logo_url );
            if ( $shop_logo_id ) {
                $image = wp_get_attachment_image( $shop_logo_id, 'full', false, $custom_logo_attr );
            } else {
                $image = '<img src="' . esc_url($shop_logo_url) . '" class="custom-logo shop-logo" alt="Shop Logo">';
            }
            
            if ( $image ) {
                $html = sprintf(
                    '<a href="%1$s" class="custom-logo-link" rel="home">%2$s</a>',
                    esc_url( home_url( '/' ) ),
                    $image
                );
            }
        }
    }
    return $html;
}


// ============================================================
// === 6. AJAX HANDLERS
// ============================================================

// --- 6a. Job Application ---
add_action( 'wp_ajax_awor_submit_application', 'awor_handle_job_application' );
add_action( 'wp_ajax_nopriv_awor_submit_application', 'awor_handle_job_application' );
function awor_handle_job_application() {
    check_ajax_referer( 'awor_nonce', 'nonce' );

    $job_id    = absint( $_POST['job_id'] );
    $nama      = sanitize_text_field( $_POST['app_name'] );
    $email     = sanitize_email( $_POST['app_email'] );
    $wa        = sanitize_text_field( $_POST['app_wa'] );
    $job_title = get_the_title( $job_id );

    $app_post_id = wp_insert_post( [
        'post_title'   => "Lamaran: $nama - $job_title",
        'post_content' => "Nama: $nama\nEmail: $email\nWA: $wa\nMelamar untuk: $job_title",
        'post_type'    => 'job_application',
        'post_status'  => 'publish',
    ] );

    if ( ! empty( $_FILES['app_cv']['name'][0] ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $files         = $_FILES['app_cv'];
        $uploaded_urls = [];
        foreach ( $files['name'] as $key => $value ) {
            if ( $files['name'][ $key ] ) {
                $file = [
                    'name'     => $files['name'][ $key ],
                    'type'     => $files['type'][ $key ],
                    'tmp_name' => $files['tmp_name'][ $key ],
                    'error'    => $files['error'][ $key ],
                    'size'     => $files['size'][ $key ],
                ];
                if ( $file['type'] === 'application/pdf' ) {
                    $movefile = wp_handle_upload( $file, [ 'test_form' => false ] );
                    if ( $movefile && ! isset( $movefile['error'] ) ) {
                        $uploaded_urls[] = $movefile['url'];
                    }
                }
            }
        }
        if ( ! empty( $uploaded_urls ) ) {
            update_post_meta( $app_post_id, 'applicant_cv_files', $uploaded_urls );
        }
    }

    wp_send_json_success( [ 'message' => 'Lamaran Anda berhasil dikirim. Semoga sukses! 🙏' ] );
    wp_die();
}

// Handler untuk form lamaran advanced
add_action('wp_ajax_nopriv_submit_job_application', 'handle_job_application_advanced');
add_action('wp_ajax_submit_job_application', 'handle_job_application_advanced');
function handle_job_application_advanced() {
    if ( ! isset($_POST['job_nonce']) || ! wp_verify_nonce($_POST['job_nonce'], 'job_application_nonce') ) {
        wp_send_json_error(['message' => 'Nonce tidak valid. Silakan refresh halaman.']);
    }

    $job_id = intval($_POST['job_vacancy_id']);
    $job_title = sanitize_text_field($_POST['job_vacancy_title']);
    
    // Data diri
    $full_name = sanitize_text_field($_POST['full_name']);
    $email     = sanitize_email($_POST['email']);
    $phone     = sanitize_text_field($_POST['phone']);
    $ktp_addr  = sanitize_textarea_field($_POST['ktp_address']);
    $dom_addr  = sanitize_textarea_field($_POST['domicile_address']);
    $motivation= sanitize_textarea_field($_POST['motivation']);
    
    $photo_url = '';
    if ( ! empty($_FILES['photo']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload($_FILES['photo'], ['test_form' => false]);
        if ( ! isset($upload['error']) ) $photo_url = $upload['url'];
    }
    
    $work_positions = $_POST['work_position'] ?? [];
    $work_companies = $_POST['work_company'] ?? [];
    $work_starts    = $_POST['work_start'] ?? [];
    $work_ends      = $_POST['work_end'] ?? [];
    $work_history = [];
    for ($i = 0; $i < count($work_positions); $i++) {
        if (!empty($work_positions[$i])) {
            $work_history[] = [
                'position' => sanitize_text_field($work_positions[$i]),
                'company'  => sanitize_text_field($work_companies[$i]),
                'start'    => sanitize_text_field($work_starts[$i]),
                'end'      => sanitize_text_field($work_ends[$i]),
            ];
        }
    }
    
    $achieve_years = $_POST['achievement_year'] ?? [];
    $achieve_descs = $_POST['achievement_desc'] ?? [];
    $achievements = [];
    for ($i = 0; $i < count($achieve_years); $i++) {
        if (!empty($achieve_years[$i]) || !empty($achieve_descs[$i])) {
            $achievements[] = [
                'year' => sanitize_text_field($achieve_years[$i]),
                'desc' => sanitize_text_field($achieve_descs[$i]),
            ];
        }
    }
    
    $instagram = sanitize_text_field($_POST['instagram'] ?? '');
    $linkedin  = sanitize_text_field($_POST['linkedin'] ?? '');
    $facebook  = sanitize_text_field($_POST['facebook'] ?? '');
    
    $post_data = [
        'post_title'  => $full_name . ' - ' . $job_title,
        'post_type'   => 'job_application',
        'post_status' => 'publish',
        'post_content'=> $motivation,
    ];
    $app_id = wp_insert_post($post_data);
    if (is_wp_error($app_id)) {
        wp_send_json_error(['message' => 'Gagal menyimpan lamaran.']);
    }
    
    update_post_meta($app_id, '_job_vacancy_id', $job_id);
    update_post_meta($app_id, '_job_vacancy', $job_title);
    update_post_meta($app_id, '_job_full_name', $full_name);
    update_post_meta($app_id, '_job_email', $email);
    update_post_meta($app_id, '_job_phone', $phone);
    update_post_meta($app_id, '_job_location', get_post_meta($job_id, 'job_location', true));
    update_post_meta($app_id, '_application_status', 'Baru');
    update_post_meta($app_id, '_ktp_address', $ktp_addr);
    update_post_meta($app_id, '_domicile_address', $dom_addr);
    if ($photo_url) update_post_meta($app_id, '_applicant_photo', $photo_url);
    update_post_meta($app_id, '_work_history', $work_history);
    update_post_meta($app_id, '_achievements', $achievements);
    update_post_meta($app_id, '_instagram', $instagram);
    update_post_meta($app_id, '_linkedin', $linkedin);
    update_post_meta($app_id, '_facebook', $facebook);
    
    wp_send_json_success(['message' => 'Lamaran berhasil dikirim. Tim HRD akan menghubungi Anda.']);
}

// --- 6b. Service Request ---
add_action( 'wp_ajax_awor_service_request_baru', 'awor_handle_service_request' );
add_action( 'wp_ajax_nopriv_awor_service_request_baru', 'awor_handle_service_request' );
function awor_handle_service_request() {
    if ( ! is_user_logged_in() ) wp_send_json_error( 'Anda harus login untuk melakukan permintaan servis.' );
    if ( ! isset( $_POST['service_nonce'] ) || ! wp_verify_nonce( $_POST['service_nonce'], 'awor_service_request_nonce' ) ) wp_send_json_error( 'Verifikasi keamanan gagal.' );

    $user_id            = get_current_user_id();
    $nama_personal      = sanitize_text_field( $_POST['nama_personal'] ?? '' );
    $nama_cafe          = sanitize_text_field( $_POST['nama_cafe'] ?? '' );
    $alamat             = sanitize_textarea_field( $_POST['alamat'] ?? '' );
    $nomor_hp           = sanitize_text_field( $_POST['nomor_hp'] ?? '' );
    $share_location     = esc_url_raw( $_POST['share_location'] ?? '' );
    $template_id        = absint( $_POST['template_perbaikan'] ?? 0 );
    $type_mesin         = sanitize_text_field( $_POST['type_mesin'] ?? '' );
    $kendala            = sanitize_textarea_field( $_POST['kendala'] ?? '' );
    $jarak_servis       = sanitize_text_field( $_POST['jarak_servis'] ?? '' );
    $riwayat_penggunaan = sanitize_textarea_field( $_POST['riwayat_penggunaan'] ?? '' );
    $riwayat_servis     = sanitize_textarea_field( $_POST['riwayat_servis'] ?? '' );

    if ( empty( $nama_personal ) || empty( $nama_cafe ) || empty( $type_mesin ) || empty( $kendala ) ) {
        wp_send_json_error( 'Harap lengkapi semua field yang wajib diisi (*).' );
    }

    update_user_meta( $user_id, 'awor_saved_nama_personal', $nama_personal );
    update_user_meta( $user_id, 'awor_saved_nama_cafe', $nama_cafe );
    update_user_meta( $user_id, 'awor_saved_alamat_cafe', $alamat );
    update_user_meta( $user_id, 'awor_saved_nomor_hp', $nomor_hp ); 

    $content = "Nama: $nama_personal\nCafe: $nama_cafe\nAlamat: $alamat\nNomor Hp: $nomor_hp\nMaps: $share_location\n"
             . "Mesin: $type_mesin\nKendala: $kendala\nJarak Servis Terakhir: $jarak_servis\nCatatan Servis: $riwayat_servis\nRiwayat Pakai: $riwayat_penggunaan";

    $post_id = wp_insert_post( [
        'post_title'   => "Servis: $nama_cafe - $type_mesin",
        'post_content' => $content,
        'post_type'    => 'service_request',
        'post_status'  => 'publish',
        'post_author'  => $user_id, 
    ] );

    update_post_meta( $post_id, 'awor_service_nama_pic', $nama_personal );
    update_post_meta( $post_id, 'awor_service_nama_cafe', $nama_cafe );

    if ( $template_id > 0 ) wp_set_object_terms( $post_id, $template_id, 'template_perbaikan' );
    update_post_meta( $post_id, 'awor_service_status', 'Menunggu' );
    update_post_meta( $post_id, 'awor_jarak_servis', $jarak_servis );

    if ( ! empty( $_FILES['video_kendala']['name'] ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $file_data = wp_handle_upload( $_FILES['video_kendala'], [ 'test_form' => false ] );
        if ( $file_data && ! isset( $file_data['error'] ) ) {
            update_post_meta( $post_id, 'service_video_url', $file_data['url'] );
        }
    }

    wp_send_json_success( 'Permintaan servis berhasil dikirim! Tim kami akan segera menghubungi Anda.' );
    wp_die();
}


// ============================================================
// === 7. WOOCOMMERCE METADATA & CHECKOUT OVERRIDE
// ============================================================
add_filter( 'woocommerce_checkout_fields' , 'awor_custom_checkout_fields_override' );
function awor_custom_checkout_fields_override( $fields ) {
    // Tambah Field Nomor Referensi (Custom Field)
    $fields['billing']['billing_custom_field'] = array(
        'label'       => __('Nomor Referensi', 'woocommerce'),
        'placeholder' => _x('Opsional', 'placeholder', 'woocommerce'),
        'required'    => false,
        'class'       => array('form-row-wide'),
        'clear'       => true
    );
    
    return $fields;
}

add_filter( 'loop_shop_per_page', function ( $cols ) {
    $val = get_theme_mod( 'awor_shop_products_per_page', '12' );
    return absint( $val ) ?: $cols;
}, 20 );


// ============================================================
// === 8. NATIVE METABOXES (OUTLET & JOB)
// ============================================================
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'awor_outlet_meta', 'Detail Informasi Outlet', 'awor_outlet_meta_html', 'outlet', 'normal', 'high' );
    add_meta_box( 'awor_job_meta', 'Pengaturan Lowongan Kerja', 'awor_job_meta_html', 'job-vacancy', 'normal', 'high' );
} );

// -- Form Outlet --
function awor_outlet_meta_html( $post ) {
    wp_nonce_field( 'awor_save_outlet_meta', 'awor_outlet_nonce' );
    $address = get_post_meta( $post->ID, 'alamat_outlet', true );
    $phone   = get_post_meta( $post->ID, 'nomor_outlet', true );
    $maps    = get_post_meta( $post->ID, 'link_gmaps', true );
    ?>
    <div style="display:flex;flex-direction:column;gap:15px;background:#f9f9f9;padding:15px;border:1px solid #eee;">
        <p><strong>Alamat Lengkap:</strong><br>
            <textarea name="alamat_outlet" rows="2" style="width:100%;max-width:500px;padding:8px;"><?php echo esc_textarea( $address ); ?></textarea>
        </p>
        <p><strong>Nomor WhatsApp (sertakan kode negara):</strong><br>
            <input type="text" name="nomor_outlet" value="<?php echo esc_attr( $phone ); ?>" style="width:100%;max-width:500px;padding:8px;" placeholder="081234567890">
        </p>
        <p><strong>Link Google Maps:</strong><br>
            <input type="url" name="link_gmaps" value="<?php echo esc_attr( $maps ); ?>" style="width:100%;max-width:500px;padding:8px;">
        </p>
        <p><em>*Note: Untuk merubah Foto Gallery Outlet, silakan gunakan Dashboard Marketing Frontend.</em></p>
    </div>
    <?php
}

// -- Form Job --
function awor_job_meta_html( $post ) {
    wp_nonce_field( 'awor_save_job_meta', 'awor_job_nonce' );

    $department      = get_post_meta( $post->ID, 'job_department', true );
    $type            = get_post_meta( $post->ID, 'job_type', true );
    $selected_outlet = get_post_meta( $post->ID, 'job_outlet_id', true );
    $deadline        = get_post_meta( $post->ID, 'job_deadline_display', true );

    $outlets = get_posts( [ 'post_type' => 'outlet', 'numberposts' => -1, 'post_status' => 'publish' ] );
    ?>
    <div style="display:flex;flex-direction:column;gap:15px;background:#f9f9f9;padding:15px;border:1px solid #eee;">
        <p><strong>Departemen:</strong><br>
            <select name="job_department" style="width:100%;max-width:400px;padding:6px;">
                <?php foreach ( [ 'HQ', 'STORE MANAGER', 'BARISTA', 'KITCHEN', 'CV', 'LAINNYA' ] as $dept ) : ?>
                    <option value="<?php echo esc_attr( $dept ); ?>" <?php selected( $department, $dept ); ?>><?php echo esc_html( $dept ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><strong>Tipe Pekerjaan:</strong><br>
            <select name="job_type" style="width:100%;max-width:400px;padding:6px;">
                <?php foreach ( [ 'Full-time', 'Part-time', 'Contract', 'Internship' ] as $jtype ) : ?>
                    <option value="<?php echo esc_attr( $jtype ); ?>" <?php selected( $type, $jtype ); ?>><?php echo esc_html( $jtype ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><strong>Penempatan Outlet:</strong><br>
            <select name="job_outlet_id" style="width:100%;max-width:400px;padding:5px;">
                <option value="">-- Kantor Pusat / Semua Cabang --</option>
                <?php foreach ( $outlets as $outlet ) :
                    $alamat = get_post_meta( $outlet->ID, 'alamat_outlet', true );
                    $label  = $outlet->post_title . ( $alamat ? ' - ' . $alamat : '' );
                ?>
                    <option value="<?php echo esc_attr( $outlet->ID ); ?>" <?php selected( $selected_outlet, $outlet->ID ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><strong>Batas Akhir Lamaran (Deadline):</strong><br>
            <input type="date" name="job_deadline" value="<?php echo esc_attr( $deadline ); ?>" style="width:100%;max-width:400px;padding:5px;">
        </p>
    </div>
    <?php
}

// -- Save All Native Metaboxes --
add_action( 'save_post', function ( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

    // Simpan Outlet
    if ( isset( $_POST['awor_outlet_nonce'] ) && wp_verify_nonce( $_POST['awor_outlet_nonce'], 'awor_save_outlet_meta' ) ) {
        if ( get_post_type( $post_id ) === 'outlet' ) {
            if ( isset( $_POST['alamat_outlet'] ) ) update_post_meta( $post_id, 'alamat_outlet', sanitize_textarea_field( $_POST['alamat_outlet'] ) );
            if ( isset( $_POST['nomor_outlet'] ) ) update_post_meta( $post_id, 'nomor_outlet', sanitize_text_field( $_POST['nomor_outlet'] ) );
            if ( isset( $_POST['link_gmaps'] ) ) update_post_meta( $post_id, 'link_gmaps', esc_url_raw( $_POST['link_gmaps'] ) );
        }
    }

    // Simpan Job
    if ( isset( $_POST['awor_job_nonce'] ) && wp_verify_nonce( $_POST['awor_job_nonce'], 'awor_save_job_meta' ) ) {
        if ( get_post_type( $post_id ) === 'job-vacancy' ) {
            if ( isset( $_POST['job_department'] ) ) update_post_meta( $post_id, 'job_department', sanitize_text_field( $_POST['job_department'] ) );
            if ( isset( $_POST['job_type'] ) ) update_post_meta( $post_id, 'job_type', sanitize_text_field( $_POST['job_type'] ) );
            if ( isset( $_POST['job_outlet_id'] ) ) update_post_meta( $post_id, 'job_outlet_id', sanitize_text_field( $_POST['job_outlet_id'] ) );
            if ( isset( $_POST['job_deadline'] ) ) {
                $raw = sanitize_text_field( $_POST['job_deadline'] );
                update_post_meta( $post_id, 'job_deadline', str_replace( '-', '', $raw ) ); 
                update_post_meta( $post_id, 'job_deadline_display', $raw );                 
            }
        }
    }
} );


// ============================================================
// === 9. METABOX INDIVIDUAL PAGE/POST CONTROL
// ============================================================
add_action( 'add_meta_boxes', 'awor_page_settings_metabox' );
function awor_page_settings_metabox() {
    $screens = [ 'post', 'page', 'product' ];
    foreach ( $screens as $screen ) {
        add_meta_box( 'awor_page_settings', 'Awor Page Settings (Override Global)', 'awor_page_settings_html', $screen, 'side', 'high' );
    }
}

function awor_page_settings_html( $post ) {
    wp_nonce_field( 'awor_save_page_settings', 'awor_page_settings_nonce' );

    $layout        = get_post_meta( $post->ID, 'awor_page_layout', true );
    $hide_header   = get_post_meta( $post->ID, 'awor_hide_header', true );
    $hide_footer   = get_post_meta( $post->ID, 'awor_hide_footer', true );
    $hide_title    = get_post_meta( $post->ID, 'awor_hide_title', true );
    $custom_menu   = get_post_meta( $post->ID, 'awor_custom_menu', true );

    $menus = wp_get_nav_menus();
    ?>
    <div style="padding: 10px 0;">
        <p><strong>Content Layout:</strong><br>
            <select name="awor_page_layout" style="width:100%;">
                <option value="default" <?php selected( $layout, 'default' ); ?>>Default</option>
                <option value="right-sidebar" <?php selected( $layout, 'right-sidebar' ); ?>>Right Sidebar</option>
                <option value="left-sidebar" <?php selected( $layout, 'left-sidebar' ); ?>>Left Sidebar</option>
                <option value="full-width" <?php selected( $layout, 'full-width' ); ?>>Full Width</option>
                <option value="100-full-width" <?php selected( $layout, '100-full-width' ); ?>>100% Full Width</option>
            </select>
        </p>
        <p>
            <label><input type="checkbox" name="awor_hide_header" value="1" <?php checked( $hide_header, '1' ); ?>> Disable Header</label><br>
            <label><input type="checkbox" name="awor_hide_footer" value="1" <?php checked( $hide_footer, '1' ); ?>> Disable Footer</label><br>
            <label><input type="checkbox" name="awor_hide_title" value="1" <?php checked( $hide_title, '1' ); ?>> Disable Page Title</label>
        </p>
        <p><strong>Custom Navigation Menu:</strong><br>
            <select name="awor_custom_menu" style="width:100%;">
                <option value="">Default Menu</option>
                <?php foreach ( $menus as $menu ) : ?>
                    <option value="<?php echo esc_attr( $menu->term_id ); ?>" <?php selected( $custom_menu, $menu->term_id ); ?>><?php echo esc_html( $menu->name ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
    </div>
    <?php
}

add_action( 'save_post', function ( $post_id ) {
    if ( ! isset( $_POST['awor_page_settings_nonce'] ) || ! wp_verify_nonce( $_POST['awor_page_settings_nonce'], 'awor_save_page_settings' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

    update_post_meta( $post_id, 'awor_page_layout', sanitize_text_field( $_POST['awor_page_layout'] ?? 'default' ) );
    update_post_meta( $post_id, 'awor_hide_header', isset( $_POST['awor_hide_header'] ) ? '1' : '0' );
    update_post_meta( $post_id, 'awor_hide_footer', isset( $_POST['awor_hide_footer'] ) ? '1' : '0' );
    update_post_meta( $post_id, 'awor_hide_title', isset( $_POST['awor_hide_title'] ) ? '1' : '0' );
    update_post_meta( $post_id, 'awor_custom_menu', sanitize_text_field( $_POST['awor_custom_menu'] ?? '' ) );
} );

// ============================================================
// === 10. ADMIN SERVICE TRACKING DATABASE & METABOX
// ============================================================
add_action( 'add_meta_boxes', 'awor_service_admin_metabox' );
function awor_service_admin_metabox() {
    add_meta_box( 'awor_service_status_box', 'Service Log & Laporan Teknisi', 'awor_service_status_html', 'service_request', 'normal', 'high' );
}

function awor_service_status_html( $post ) {
    wp_nonce_field( 'awor_save_service_meta', 'awor_service_meta_nonce' );

    $status         = get_post_meta( $post->ID, 'awor_service_status', true ) ?: 'Menunggu';
    $exec_date      = get_post_meta( $post->ID, 'awor_service_exec_date', true );
    $finish_date    = get_post_meta( $post->ID, 'awor_service_finish_date', true );
    $invoice_date   = get_post_meta( $post->ID, 'awor_service_invoice_date', true );
    $invoice_url    = get_post_meta( $post->ID, 'awor_service_invoice_url', true );
    
    $teknisi_catatan = get_post_meta( $post->ID, 'awor_teknisi_catatan', true );
    $teknisi_saran   = get_post_meta( $post->ID, 'awor_teknisi_saran', true );
    
    $estimasi_min = get_post_meta( $post->ID, 'awor_service_estimasi_min', true ) ?: 0;
    $estimasi_max = get_post_meta( $post->ID, 'awor_service_estimasi_max', true ) ?: 0;

    // EKSTRAK DATA OTOMATIS
    $content_post = $post->post_content;
    preg_match('/Nama:\s*(.*)/i', $content_post, $m_nama);
    preg_match('/Cafe:\s*(.*)/i', $content_post, $m_cafe);
    preg_match('/Alamat:\s*(.*?)(?=\nNomor Hp:|\nMaps:|\nMesin:|$)/is', $content_post, $m_alamat);
    preg_match('/Maps:\s*(.*)/i', $content_post, $m_maps);
    preg_match('/Mesin:\s*(.*)/i', $content_post, $m_mesin);
    preg_match('/Kendala:\s*(.*?)(?=\nJarak Servis Terakhir:|\nRiwayat Pakai:|$)/is', $content_post, $m_kendala);
    preg_match('/Nomor Hp:\s*(.*)/i', $content_post, $m_hp);

    $nama_val    = trim($m_nama[1] ?? get_post_meta($post->ID, 'awor_service_nama_pic', true));
    $cafe_val    = trim($m_cafe[1] ?? get_post_meta($post->ID, 'awor_service_nama_cafe', true));
    $alamat_val  = trim($m_alamat[1] ?? '');
    $maps_val    = trim($m_maps[1] ?? '-');
    $mesin_val   = trim($m_mesin[1] ?? '');
    $kendala_val = trim($m_kendala[1] ?? '');
    
    $no_hp_val = trim($m_hp[1] ?? get_user_meta($post->post_author, 'awor_saved_nomor_hp', true));
    if (empty($no_hp_val)) { $no_hp_val = get_user_meta($post->post_author, 'billing_phone', true) ?: '-'; }

    $vid_val = get_post_meta($post->ID, 'service_video_url', true) ?: 'Tidak ada video terlampir';

    $text_to_copy = "Nama: {$nama_val}\n" .
                    "Nama Cafe: {$cafe_val}\n" .
                    "Alamat: {$alamat_val}\n" .
                    "Nomor Hp: {$no_hp_val}\n" .
                    "Google Maps: {$maps_val}\n" .
                    "Merk Mesin: {$mesin_val}\n" . 
                    "Detail Kendala: {$kendala_val}\n" .
                    "Video: {$vid_val}";
    ?>

    <div style="padding:10px 0; display:flex; gap:20px; flex-wrap:wrap;">
        
        <div style="flex:1; min-width:300px; background:#f9f9f9; padding:15px; border:1px solid #ddd;">
            <h4 style="margin-top:0;">Progress & Administrasi Jadwal</h4>
            <p><strong>Status Servis:</strong><br>
                <select name="awor_service_status" style="width:100%;">
                    <option value="Menunggu" <?php selected($status, 'Menunggu'); ?>>🔴 Menunggu Respon</option>
                    <option value="Penjadwalan" <?php selected($status, 'Penjadwalan'); ?>>🟡 Dalam Penjadwalan</option>
                    <option value="Proses" <?php selected($status, 'Proses'); ?>>🔵 Sedang Diproses</option>
                    <option value="Selesai" <?php selected($status, 'Selesai'); ?>>🟢 Selesai</option>
                </select>
            </p>
            
            <p><strong>Estimasi Biaya Servis (Min - Max):</strong><br>
                <div style="display:flex; gap:10px; width:100%;">
                    <input type="number" name="awor_service_estimasi_min" value="<?php echo esc_attr($estimasi_min); ?>" step="10000" min="0" placeholder="Min (Rp)" style="flex:1;">
                    <span style="align-self:center;">-</span>
                    <input type="number" name="awor_service_estimasi_max" value="<?php echo esc_attr($estimasi_max); ?>" step="10000" min="0" placeholder="Max (Rp)" style="flex:1;">
                </div>
            </p>

            <p><strong>Tanggal Eksekusi Perbaikan (Tiba di lokasi):</strong><br>
                <input type="date" name="awor_service_exec_date" value="<?php echo esc_attr($exec_date); ?>" style="width:100%;">
            </p>
            <p><strong>Tanggal Selesai Perbaikan:</strong><br>
                <input type="date" name="awor_service_finish_date" value="<?php echo esc_attr($finish_date); ?>" style="width:100%;">
            </p>
            <p><strong>Tanggal Invoice Terbit:</strong><br>
                <input type="date" name="awor_service_invoice_date" value="<?php echo esc_attr($invoice_date); ?>" style="width:100%;">
            </p>
            <p><strong>Link Invoice (Mekari Jurnal / Link PDF):</strong><br>
                <input type="url" name="awor_service_invoice_url" value="<?php echo esc_attr($invoice_url); ?>" style="width:100%;" placeholder="https://jurnal.id/invoice/...">
            </p>
        </div>

        <div style="flex:1; min-width:300px; background:#f0f8ff; padding:15px; border:1px solid #bce8f1;">
            <h4 style="margin-top:0;">Input Laporan Teknisi</h4>
            <p><strong>Detail Kerusakan (Catatan Teknisi):</strong><br>
                <textarea name="awor_teknisi_catatan" rows="4" style="width:100%;" placeholder="Contoh: Heating element bocor, pressure gauge mati..."><?php echo esc_textarea($teknisi_catatan); ?></textarea>
            </p>
            <p><strong>Saran Perbaikan / Pergantian Parts:</strong><br>
                <textarea name="awor_teknisi_saran" rows="4" style="width:100%;" placeholder="Contoh: Harus ganti heating element 2500W, seal group head wajib ganti..."><?php echo esc_textarea($teknisi_saran); ?></textarea>
            </p>
        </div>

        <div style="flex:100%; background:#e8f5e9; padding:15px; border:1px solid #c8e6c9; margin-top:10px;">
            <h4 style="margin-top:0;"><span class="dashicons dashicons-clipboard" style="margin-top:2px;"></span> Tarik Data Servis (Format Ekspor / WA)</h4>
            <textarea id="awor_format_tarik" rows="9" style="width:100%; font-family:monospace; margin-bottom:10px; background:#fff;" readonly><?php echo esc_textarea($text_to_copy); ?></textarea>
            <button type="button" class="button button-primary" onclick="var copyText = document.getElementById('awor_format_tarik'); copyText.select(); document.execCommand('copy'); alert('✅ Data servis berhasil disalin ke Clipboard!');">📋 Copy Data Servis</button>
        </div>
    </div>
    <?php
}

add_action( 'save_post', function ( $post_id ) {
    if ( ! isset( $_POST['awor_service_meta_nonce'] ) || ! wp_verify_nonce( $_POST['awor_service_meta_nonce'], 'awor_save_service_meta' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( get_post_type( $post_id ) !== 'service_request' ) return;

    if ( isset( $_POST['awor_service_status'] ) ) update_post_meta( $post_id, 'awor_service_status', sanitize_text_field( $_POST['awor_service_status'] ) );
    if ( isset( $_POST['awor_service_exec_date'] ) ) update_post_meta( $post_id, 'awor_service_exec_date', sanitize_text_field( $_POST['awor_service_exec_date'] ) );
    if ( isset( $_POST['awor_service_finish_date'] ) ) update_post_meta( $post_id, 'awor_service_finish_date', sanitize_text_field( $_POST['awor_service_finish_date'] ) );
    if ( isset( $_POST['awor_service_invoice_date'] ) ) update_post_meta( $post_id, 'awor_service_invoice_date', sanitize_text_field( $_POST['awor_service_invoice_date'] ) );
    if ( isset( $_POST['awor_service_invoice_url'] ) ) update_post_meta( $post_id, 'awor_service_invoice_url', esc_url_raw( $_POST['awor_service_invoice_url'] ) );
    
    // Nilai Estimasi Biaya
    if ( isset( $_POST['awor_service_estimasi_min'] ) ) update_post_meta( $post_id, 'awor_service_estimasi_min', intval( $_POST['awor_service_estimasi_min'] ) );
    if ( isset( $_POST['awor_service_estimasi_max'] ) ) update_post_meta( $post_id, 'awor_service_estimasi_max', intval( $_POST['awor_service_estimasi_max'] ) );
    
    if ( isset( $_POST['awor_teknisi_catatan'] ) ) update_post_meta( $post_id, 'awor_teknisi_catatan', sanitize_textarea_field( $_POST['awor_teknisi_catatan'] ) );
    if ( isset( $_POST['awor_teknisi_saran'] ) ) update_post_meta( $post_id, 'awor_teknisi_saran', sanitize_textarea_field( $_POST['awor_teknisi_saran'] ) );
} );

// ============================================================
// === 11. SHORTCODE USER TRACKING PROGRESS (WITH MODAL DETAIL)
// ============================================================
add_shortcode( 'awor_track_servis', 'awor_service_tracking_shortcode' );
function awor_service_tracking_shortcode() {
    if ( ! is_user_logged_in() ) return '<div class="alert alert-warning">Anda harus <strong>login</strong> untuk melihat riwayat servis Anda.</div>';

    $user_id = get_current_user_id();
    $query = new WP_Query( [ 'post_type' => 'service_request', 'author' => $user_id, 'posts_per_page' => -1, 'post_status' => 'publish' ] );

    ob_start();
    // Gunakan variabel ini untuk memindahkan Modal keluar dari area table yang memiliki overflow-x:auto
    $modals_html = ''; 
    ?>
    <div class="awor-service-tracking-wrap" style="overflow-x:auto; margin-bottom: 20px;">
        <table class="table table-bordered table-hover align-middle" style="width:100%; min-width:700px; text-align:left;">
            <thead style="background:var(--primary); color:var(--white);">
                <tr>
                    <th style="padding:15px;">ID & Tipe Mesin</th>
                    <th style="padding:15px;">Tgl. Request</th>
                    <th style="padding:15px;">Estimasi Biaya</th>
                    <th style="padding:15px;">Status</th>
                    <th style="padding:15px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( $query->have_posts() ) : ?>
                    <?php while ( $query->have_posts() ) : $query->the_post(); 
                        $status    = get_post_meta( get_the_ID(), 'awor_service_status', true ) ?: 'Menunggu';
                        $estimasi_min = get_post_meta( get_the_ID(), 'awor_service_estimasi_min', true );
                        $estimasi_max = get_post_meta( get_the_ID(), 'awor_service_estimasi_max', true );
                        
                        if ( $estimasi_min || $estimasi_max ) {
                            $estimasi_display = 'Rp ' . number_format($estimasi_min, 0, ',', '.') . ' - Rp ' . number_format($estimasi_max, 0, ',', '.');
                        } else {
                            $estimasi_display = '<span class="text-muted">Menunggu pengecekan</span>';
                        }

                        $badge_class = 'bg-secondary';
                        if ($status == 'Menunggu') $badge_class = 'bg-danger';
                        if ($status == 'Penjadwalan') $badge_class = 'bg-warning text-dark';
                        if ($status == 'Proses') $badge_class = 'bg-primary';
                        if ($status == 'Selesai') $badge_class = 'bg-success';
                    ?>
                        <tr>
                            <td style="padding:15px;"><strong>#<?php echo get_the_ID(); ?></strong><br><small class="text-muted"><?php echo esc_html( explode(' - ', get_the_title())[1] ?? get_the_title() ); ?></small></td>
                            <td style="padding:15px;"><?php echo get_the_date('d M Y'); ?></td>
                            <td style="padding:15px;">
                                <?php echo $estimasi_display; ?>
                            </td>
                            <td style="padding:15px;"><span class="badge <?php echo $badge_class; ?> p-2 px-3"><?php echo esc_html($status); ?></span></td>
                            <td style="padding:15px; text-align:center;">
                                <button type="button" class="btn btn-sm btn-outline-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalDetail<?php echo get_the_ID(); ?>">
                                    <i class="fas fa-search me-1"></i> Detail
                                </button>
                            </td>
                        </tr>

                        <?php 
                        // ==========================================
                        // RENDER MODAL HTML KE DALAM VARIABEL
                        // ==========================================
                        ob_start();
                        $nama_pic  = get_post_meta( get_the_ID(), 'awor_service_nama_pic', true );
                        $nama_cafe = get_post_meta( get_the_ID(), 'awor_service_nama_cafe', true );
                        $exec      = get_post_meta( get_the_ID(), 'awor_service_exec_date', true );
                        $finish    = get_post_meta( get_the_ID(), 'awor_service_invoice_date', true );
                        $inv_date  = get_post_meta( get_the_ID(), 'awor_service_invoice_date', true );
                        $inv_url   = get_post_meta( get_the_ID(), 'awor_service_invoice_url', true );
                        $catatan   = get_post_meta( get_the_ID(), 'awor_teknisi_catatan', true );
                        $saran     = get_post_meta( get_the_ID(), 'awor_teknisi_saran', true );
                        $feedback  = get_post_meta( get_the_ID(), 'awor_service_feedback', true );
                        $sched_dt  = get_post_meta( get_the_ID(), 'awor_service_schedule_datetime', true );
                        $technician= get_post_meta( get_the_ID(), 'awor_service_technician', true );
                        ?>
                        <div class="modal fade" id="modalDetail<?php echo get_the_ID(); ?>" tabindex="-1" aria-hidden="true" style="z-index: 9999;">
                          <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable text-start">
                            <div class="modal-content shadow border-0" style="border-radius: var(--bento-radius); overflow: hidden;">
                              
                              <div class="modal-header text-white" style="background: var(--primary);">
                                <h5 class="modal-title fw-bold"><i class="fas fa-file-invoice me-2"></i> Laporan Servis #<?php echo get_the_ID(); ?></h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              
                              <div class="modal-body p-0">
                                <div class="p-4 border-bottom bg-light">
                                    <h6 class="fw-bold mb-3 text-secondary"><i class="fas fa-store me-2"></i> Informasi Outlet</h6>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block">Nama Penanggung Jawab (PIC)</small>
                                            <strong class="fs-6"><?php echo esc_html($nama_pic ?: '-'); ?></strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block">Nama Cafe / Brand</small>
                                            <strong class="fs-6"><?php echo esc_html($nama_cafe ?: '-'); ?></strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-4 border-bottom">
                                    <h6 class="fw-bold mb-3 text-secondary"><i class="fas fa-calendar-check me-2"></i> Administrasi & Jadwal</h6>
                                    
                                    <?php if ($status == 'Penjadwalan' && $sched_dt) : ?>
                                    <div class="alert alert-info mb-4" style="background: #e0f2fe; border: 1px solid #bae6fd; color: #0284c7;">
                                        <h6 class="fw-bold mb-1"><i class="fas fa-calendar-alt"></i> Jadwal Kedatangan Teknisi:</h6>
                                        <p class="mb-0"><strong><?php echo date_i18n('l, d F Y - H:i', strtotime($sched_dt)); ?></strong></p>
                                        <?php if ($technician) echo '<p class="mb-0 mt-1 small">Teknisi: ' . esc_html($technician) . '</p>'; ?>
                                    </div>
                                    <?php endif; ?>

                                    <div class="row g-3 mb-3">
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Tgl Request</small>
                                            <span class="badge bg-secondary"><?php echo get_the_date('d M Y'); ?></span>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Mulai Perbaikan</small>
                                            <span class="badge bg-warning text-dark"><?php echo $exec ? date_i18n('d M Y', strtotime($exec)) : '-'; ?></span>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Tgl Selesai</small>
                                            <span class="badge bg-success"><?php echo $finish ? date_i18n('d M Y', strtotime($finish)) : '-'; ?></span>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <small class="text-muted d-block">Invoice Terbit</small>
                                            <span class="badge bg-dark"><?php echo $inv_date ? date_i18n('d M Y', strtotime($inv_date)) : '-'; ?></span>
                                        </div>
                                    </div>
                                    <div class="mt-3 p-3 rounded" style="background: #fefce8; border: 1px solid #fde047;">
                                        <small class="text-muted d-block mb-1">Estimasi Biaya Servis</small>
                                        <strong class="fs-5" style="color: #d4a373;"><?php echo $estimasi_display; ?></strong>
                                    </div>
                                </div>

                                <div class="p-4">
                                    <h6 class="fw-bold mb-3 text-secondary"><i class="fas fa-clipboard-list me-2"></i> Laporan Progress</h6>
                                    
                                    <?php if ( empty($catatan) && empty($saran) && empty($feedback) ) : ?>
                                        <div class="alert alert-light border border-warning text-center text-muted m-0">
                                            <i class="fas fa-tools fs-4 mb-2 d-block text-warning"></i> 
                                            Teknisi belum menginputkan hasil laporan.
                                        </div>
                                    <?php else: ?>
                                        <div class="row g-4">
                                            <?php if ($feedback) : ?>
                                            <div class="col-12">
                                                <h6 class="fw-bold text-info mb-2"><i class="fas fa-comment-dots me-1"></i> Tanggapan Awor Coffee:</h6>
                                                <div class="p-3 bg-light rounded border text-dark" style="font-size:0.95rem;">
                                                    <?php echo wpautop(esc_html($feedback)); ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>

                                            <?php if ($catatan) : ?>
                                            <div class="col-12">
                                                <h6 class="fw-bold text-danger mb-2"><i class="fas fa-exclamation-circle me-1"></i> Detail Kerusakan Mesin:</h6>
                                                <div class="p-3 bg-light rounded border text-dark" style="font-size:0.95rem;">
                                                    <?php echo wpautop(esc_html($catatan)); ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>

                                            <?php if ($saran) : ?>
                                            <div class="col-12 mt-3">
                                                <h6 class="fw-bold text-success mb-2"><i class="fas fa-wrench me-1"></i> Tindakan / Pergantian Parts:</h6>
                                                <div class="p-3 bg-light rounded border text-dark" style="font-size:0.95rem;">
                                                    <?php echo wpautop(esc_html($saran)); ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                              </div>
                              
                              <div class="modal-footer bg-light" style="justify-content: space-between;">
                                <?php if ( $inv_url ) : ?>
                                    <a href="<?php echo esc_url($inv_url); ?>" target="_blank" class="btn fw-bold px-4" style="background-color: var(--accent); color:#fff; border-radius:var(--btn-radius);">
                                        <i class="fas fa-file-invoice-dollar me-2"></i> Unduh Invoice PDF
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted fst-italic" style="font-size:0.9rem;"><i class="fas fa-info-circle"></i> Invoice belum tersedia.</span>
                                <?php endif; ?>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                              </div>
                            </div>
                          </div>
                        </div>
                        <?php $modals_html .= ob_get_clean(); ?>

                    <?php endwhile; wp_reset_postdata(); ?>
                <?php else : ?>
                    <tr><td colspan="5" style="padding:30px;text-align:center;color:var(--medium-grey);">Belum ada riwayat permintaan servis.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php echo $modals_html; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var allModals = document.querySelectorAll('.modal');
        allModals.forEach(function(modal) {
            document.body.appendChild(modal);
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

// ============================================================
// === 12. CUSTOM ROLES & ACCESS CONTROL
// ============================================================

/**
 * 12a. Registrasi Role Baru Awor Coffee
 */
function awor_register_roles() {
    $frontend_capabilities = [ 'read' => true, 'edit_posts' => true, 'upload_files' => true ];

    add_role( 'barista', 'Barista', $frontend_capabilities );
    add_role( 'manager_outlet', 'Manager Outlet', array_merge($frontend_capabilities, ['edit_others_posts' => true]) );
    add_role( 'marketing_sales', 'Marketing & Sales', $frontend_capabilities );
    
    add_role( 'staff_gudang', 'Staff Gudang', [ 'read' => true, 'manage_woocommerce' => true, 'view_admin_dashboard' => true ]);
    add_role( 'finance_awor', 'Finance Awor', [ 'read' => true, 'upload_files' => true ]);
    add_role( 'it_support', 'IT Support', [ 'read' => true, 'manage_options' => true, 'install_plugins' => true ]);
    add_role( 'operasional_manager', 'Operasional Manager', [ 'read' => true, 'edit_posts' => true, 'edit_others_posts' => true, 'delete_posts' => true, 'upload_files' => true, 'manage_options' => false ]);
}
add_action( 'init', 'awor_register_roles' );

/**
 * 12b. Proteksi WP-Admin & Redirect Role Khusus
 */
add_action( 'admin_init', 'awor_restrict_admin_access' );
function awor_restrict_admin_access() {
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;

    if ( is_user_logged_in() ) {
        $user = wp_get_current_user();

        // Biarkan administrator dan IT Support masuk ke backend WordPress (wp-admin)
        if ( current_user_can('administrator') || in_array('it_support', (array) $user->roles) ) {
            return;
        }

        // REDIRECT SELAIN ADMIN/IT SESUAI DENGAN DIVISINYA
        if ( in_array( 'marketing_sales', (array) $user->roles ) ) {
            wp_redirect( home_url( '/dashboard-marketing/' ) );
            exit;
        } elseif ( array_intersect( ['staff_gudang', 'finance_awor', 'operasional_manager'], (array) $user->roles ) ) {
            wp_redirect( home_url( '/dashboard-supply/' ) );
            exit;
        } elseif ( array_intersect( ['barista', 'manager_outlet'], (array) $user->roles ) ) {
            wp_redirect( home_url( '/dashboard/' ) );
            exit;
        } else {
            wp_redirect( home_url() );
            exit;
        }
    }
}

/**
 * 12c. Sembunyikan Admin Bar untuk Role Frontend
 */
add_filter( 'show_admin_bar', function( $show ) {
    if ( is_user_logged_in() ) {
        $user = wp_get_current_user();
        if ( ! current_user_can('administrator') && ! in_array('it_support', (array) $user->roles) ) {
            return false;
        }
    }
    return $show;
});

/**
 * 12d. Keamanan: Hanya Administrator yang bisa melihat/edit role khusus
 */
add_filter( 'editable_roles', 'awor_restrict_editable_roles' );
function awor_restrict_editable_roles( $roles ) {
    if ( ! current_user_can( 'administrator' ) ) {
        unset( $roles['barista'] );
        unset( $roles['manager_outlet'] );
        unset( $roles['staff_gudang'] );
        unset( $roles['it_support'] );
    }
    return $roles;
}


// ============================================================
// === 13. SYSTEM SUPPLY AWOR (GUDANG, BARISTA, FINANCE)
// ============================================================
function awor_register_supply_cpt() {
    // 1. Katalog Produk Supply
    register_post_type( 'supply_item', [
        'labels'      => [ 'name' => 'Katalog Supply', 'singular_name' => 'Produk Supply' ],
        'public'      => false,
        'show_ui'     => true,
        'menu_icon'   => 'dashicons-archive',
        'supports'    => [ 'title', 'excerpt', 'custom-fields' ],
    ]);

    // 2. Transaksi Request Supply
    register_post_type( 'supply_request', [
        'labels'      => [ 'name' => 'Request Supply', 'singular_name' => 'Request' ],
        'public'      => false,
        'show_ui'     => true,
        'menu_icon'   => 'dashicons-cart',
        'supports'    => [ 'title', 'author' ],
    ]);
}
add_action( 'init', 'awor_register_supply_cpt' );

function awor_handle_supply_uploads($file_handler, $request_id, $meta_key) {
    if ( ! empty( $_FILES[$file_handler]['name'] ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload( $_FILES[$file_handler], [ 'test_form' => false ] );
        if ( ! isset( $upload['error'] ) ) {
            update_post_meta( $request_id, $meta_key, $upload['url'] );
            return true;
        }
    }
    return false;
}

// ============================================================
// === 14. ROLE HELPERS (UNTUK DASHBOARD SUPPLY)
// ============================================================
function awor_can_manage_staff() {
    if ( ! is_user_logged_in() ) return false;
    $user = wp_get_current_user();
    return array_intersect( ['administrator', 'operasional_manager'], $user->roles );
}

function awor_user_has_dashboard_access_updated() {
    if ( ! is_user_logged_in() ) return false;
    $user = wp_get_current_user();
    $allowed = [ 'administrator', 'barista', 'manager_outlet', 'marketing_sales', 'staff_gudang', 'finance_awor', 'operasional_manager' ];
    return array_intersect( $allowed, $user->roles );
}

function awor_can_manage_catalog() {
    if ( ! is_user_logged_in() ) return false;
    $user = wp_get_current_user();
    return array_intersect( ['administrator', 'staff_gudang'], $user->roles );
}

function awor_can_request_supply() {
    if ( ! is_user_logged_in() ) return false;
    $user = wp_get_current_user();
    $allowed = ['administrator', 'operasional_manager', 'staff_gudang', 'manager_outlet', 'barista'];
    return array_intersect( $allowed, $user->roles );
}

// ============================================================
// === 15. TAXONOMY & BULK IMPORT FOR SUPPLY ITEMS
// ============================================================
function awor_register_supply_taxonomy() {
    register_taxonomy( 'supply_cat', 'supply_item', [
        'label'        => 'Kategori Supply',
        'rewrite'      => [ 'slug' => 'supply-category' ],
        'hierarchical' => true,
        'show_ui'      => true,
        'show_admin_column' => true,
    ]);
}
add_action( 'init', 'awor_register_supply_taxonomy' );

function awor_handle_csv_import($file_path) {
    if ( ! ($handle = fopen($file_path, "r")) ) return false;

    $header = fgetcsv($handle, 1000, ",");
    $count = 0;

    while ( ($data = fgetcsv($handle, 1000, ",")) !== FALSE ) {
        $name     = sanitize_text_field($data[0]);
        $sku      = sanitize_text_field($data[1]);
        $brand    = sanitize_text_field($data[2]);
        $category = sanitize_text_field($data[3]);

        if ( empty($name) ) continue;

        $post_id = wp_insert_post([
            'post_title'  => $name,
            'post_type'   => 'supply_item',
            'post_status' => 'publish'
        ]);

        if ( $post_id ) {
            update_post_meta($post_id, '_sku', $sku);
            update_post_meta($post_id, '_brand', $brand);
            
            if ( !empty($category) ) {
                $term = term_exists($category, 'supply_cat');
                if ( !$term ) $term = wp_insert_term($category, 'supply_cat');
                $term_id = is_array($term) ? $term['term_id'] : $term;
                wp_set_object_terms($post_id, intval($term_id), 'supply_cat');
            }
            $count++;
        }
    }
    fclose($handle);
    return $count;
}

// ============================================================
// === 16. METABOX EXTENDED UNTUK supply_item DI WP ADMIN
// ============================================================
add_action( 'add_meta_boxes', 'awor_supply_item_extended_metabox' );
function awor_supply_item_extended_metabox() {
    add_meta_box( 'awor_supply_item_ext', '📦 Detail Produk Supply', 'awor_supply_item_ext_html', 'supply_item', 'normal', 'high' );
}

function awor_supply_item_ext_html( $post ) {
    wp_nonce_field( 'awor_save_supply_item_ext', 'awor_supply_item_nonce' );

    $sku      = get_post_meta( $post->ID, '_sku',            true );
    $brand    = get_post_meta( $post->ID, '_brand',          true );
    $unit     = get_post_meta( $post->ID, '_unit',           true );
    $price    = get_post_meta( $post->ID, '_price',          true );
    $min_stk  = get_post_meta( $post->ID, '_min_stock',      true );
    $cur_stk  = get_post_meta( $post->ID, '_current_stock',  true );
    $supplier = get_post_meta( $post->ID, '_supplier',       true );
    $desc     = get_post_meta( $post->ID, '_description',    true );

    $units = [ 'pcs', 'kg', 'gram', 'liter', 'ml', 'pack', 'box', 'karton', 'botol', 'sachet', 'roll', 'lembar' ];
    ?>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;padding:10px 0;">
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">SKU / Kode Produk</label>
            <input type="text" name="i_sku" value="<?php echo esc_attr($sku); ?>" style="width:100%;padding:7px;" placeholder="SUP-001"></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Brand / Merek</label>
            <input type="text" name="i_brand" value="<?php echo esc_attr($brand); ?>" style="width:100%;padding:7px;"></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Satuan</label>
            <select name="i_unit" style="width:100%;padding:7px;">
                <?php foreach ( $units as $u ) : ?><option value="<?php echo $u; ?>" <?php selected($unit, $u); ?>><?php echo $u; ?></option><?php endforeach; ?>
            </select></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Harga Satuan (Rp)</label>
            <input type="number" name="i_price" value="<?php echo esc_attr($price); ?>" style="width:100%;padding:7px;" min="0" step="100"></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Stok Saat Ini</label>
            <input type="number" name="i_current_stock" value="<?php echo esc_attr($cur_stk ?: '0'); ?>" style="width:100%;padding:7px;" min="0"></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Stok Minimum (Alert)</label>
            <input type="number" name="i_min_stock" value="<?php echo esc_attr($min_stk ?: '0'); ?>" style="width:100%;padding:7px;" min="0"></p>
        <p style="grid-column:span 2;"><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Supplier / Vendor</label>
            <input type="text" name="i_supplier" value="<?php echo esc_attr($supplier); ?>" style="width:100%;padding:7px;"></p>
        <p><label style="font-weight:600;font-size:12px;display:block;margin-bottom:4px;">Keterangan</label>
            <textarea name="i_description" style="width:100%;padding:7px;" rows="2"><?php echo esc_textarea($desc); ?></textarea></p>
    </div>
    <?php
}

add_action( 'save_post', 'awor_save_supply_item_ext_meta' );
function awor_save_supply_item_ext_meta( $post_id ) {
    if ( ! isset( $_POST['awor_supply_item_nonce'] ) || ! wp_verify_nonce( $_POST['awor_supply_item_nonce'], 'awor_save_supply_item_ext' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( get_post_type( $post_id ) !== 'supply_item' ) return;

    $fields = [ '_sku' => 'i_sku', '_brand' => 'i_brand', '_unit' => 'i_unit', '_supplier' => 'i_supplier' ];
    foreach ( $fields as $meta => $input ) {
        if ( isset( $_POST[ $input ] ) ) update_post_meta( $post_id, $meta, sanitize_text_field( $_POST[ $input ] ) );
    }
    if ( isset( $_POST['i_price'] ) )         update_post_meta( $post_id, '_price',         floatval( $_POST['i_price'] ) );
    if ( isset( $_POST['i_min_stock'] ) )     update_post_meta( $post_id, '_min_stock',     intval( $_POST['i_min_stock'] ) );
    if ( isset( $_POST['i_current_stock'] ) ) update_post_meta( $post_id, '_current_stock', intval( $_POST['i_current_stock'] ) );
    if ( isset( $_POST['i_description'] ) )   update_post_meta( $post_id, '_description',   sanitize_textarea_field( $_POST['i_description'] ) );
}

// ============================================================
// === 17. KOLOM KUSTOM DI ADMIN TABLE supply_item & supply_request
// ============================================================
add_filter( 'manage_supply_item_posts_columns', function ( $columns ) {
    $columns['supply_sku']   = 'SKU';
    $columns['supply_price'] = 'Harga';
    $columns['supply_stock'] = 'Stok';
    $columns['supply_brand'] = 'Brand';
    return $columns;
} );

add_action( 'manage_supply_item_posts_custom_column', function ( $column, $post_id ) {
    switch ( $column ) {
        case 'supply_sku':
            echo '<code>' . esc_html( get_post_meta( $post_id, '_sku', true ) ) . '</code>';
            break;
        case 'supply_price':
            $price = floatval( get_post_meta( $post_id, '_price', true ) );
            echo $price > 0 ? 'Rp ' . number_format( $price, 0, ',', '.' ) : '—';
            break;
        case 'supply_stock':
            $cur = intval( get_post_meta( $post_id, '_current_stock', true ) );
            $min = intval( get_post_meta( $post_id, '_min_stock', true ) );
            $low = $min > 0 && $cur <= $min;
            $color = $low ? '#ef4444' : '#10b981';
            $icon  = $low ? ' ⚠' : '';
            echo "<span style='color:{$color};font-weight:700;'>{$cur}{$icon}</span>";
            break;
        case 'supply_brand':
            echo esc_html( get_post_meta( $post_id, '_brand', true ) ?: '—' );
            break;
    }
}, 10, 2 );

add_filter( 'manage_supply_request_posts_columns', function ( $columns ) {
    $columns['req_status']  = 'Status';
    $columns['req_outlet']  = 'Outlet';
    $columns['req_urgent']  = 'Urgent';
    $columns['req_total']   = 'Est. Nilai';
    $columns['req_date']    = 'Tanggal';
    return $columns;
} );

add_action( 'manage_supply_request_posts_custom_column', function ( $column, $post_id ) {
    switch ( $column ) {
        case 'req_status':
            $status = get_post_meta( $post_id, '_status_supply', true ) ?: 'Menunggu';
            $colors = [
                'Menunggu Verifikasi' => [ '#f59e0b', '#000' ],
                'Dikirim'             => [ '#3b82f6', '#fff' ],
                'Parsial'             => [ '#8b5cf6', '#fff' ],
                'Dibatalkan'          => [ '#ef4444', '#fff' ],
                'Sudah Dibayar'       => [ '#10b981', '#fff' ],
                'Selesai (Diterima)'  => [ '#059669', '#fff' ],
            ];
            [ $bg, $text ] = $colors[ $status ] ?? [ '#6b7280', '#fff' ];
            echo "<span style='background:{$bg};color:{$text};padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;'>{$status}</span>";
            break;
        case 'req_outlet':
            echo esc_html( get_post_meta( $post_id, '_outlet_name', true ) ?: '—' );
            break;
        case 'req_urgent':
            echo get_post_meta( $post_id, '_is_urgent', true ) === '1' ? '<span style="color:#ef4444;font-weight:700;">⚡ URGENT</span>' : '—';
            break;
        case 'req_total':
            $total = floatval( get_post_meta( $post_id, '_total_estimasi', true ) );
            echo $total > 0 ? 'Rp ' . number_format( $total, 0, ',', '.' ) : '—';
            break;
        case 'req_date':
            $dt = get_post_meta( $post_id, '_request_datetime', true );
            echo $dt ? date_i18n( 'd M Y, H:i', strtotime( $dt ) ) : get_the_date( 'd M Y', $post_id );
            break;
    }
}, 10, 2 );

add_filter( 'manage_edit-supply_request_sortable_columns', function ( $columns ) {
    $columns['req_status'] = '_status_supply';
    return $columns;
} );

// ============================================================
// === 18. WIDGET & HELPERS
// ============================================================
add_shortcode( 'awor_low_stock_widget', function () {
    $items = get_posts( [ 'post_type' => 'supply_item', 'numberposts' => -1 ] );
    $low   = [];
    foreach ( $items as $p ) {
        $cur = intval( get_post_meta( $p->ID, '_current_stock', true ) );
        $min = intval( get_post_meta( $p->ID, '_min_stock', true ) );
        if ( $min > 0 && $cur <= $min ) $low[] = [ 'p' => $p, 'cur' => $cur, 'min' => $min ];
    }

    if ( empty( $low ) ) return '<div class="alert alert-success">✅ Semua stok dalam kondisi aman.</div>';

    ob_start(); ?>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:.9rem;">
            <thead style="background:#1a1a1a;color:#fff;">
                <tr>
                    <th style="padding:10px 14px;text-align:left;">Produk</th>
                    <th style="padding:10px 14px;">Stok Saat Ini</th>
                    <th style="padding:10px 14px;">Min Stok</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $low as $row ) : ?>
                <tr style="border-bottom:1px solid #eee;">
                    <td style="padding:10px 14px;"><strong><?php echo esc_html( $row['p']->post_title ); ?></strong></td>
                    <td style="padding:10px 14px;text-align:center;color:#ef4444;font-weight:700;"><?php echo $row['cur']; ?></td>
                    <td style="padding:10px 14px;text-align:center;color:#888;"><?php echo $row['min']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    return ob_get_clean();
} );

if ( ! function_exists( 'awor_is_supply_day' ) ) {
    function awor_is_supply_day() {
        $hari = date( 'N' ); 
        return ( $hari == 1 || $hari == 4 );
    }
}

// FLUSH REWRITE RULES KETIKA GANTI THEME
add_action( 'after_switch_theme', function () {
    awor_register_all_custom_post_types();
    awor_register_supply_cpt();
    awor_register_supply_taxonomy();
    flush_rewrite_rules();
} );

// ============================================================
// === 19. SHORTCUT ADMIN BAR (IT & OPS DASHBOARD)
// ============================================================
add_action('admin_bar_menu', 'awor_add_it_dashboard_link', 999);
function awor_add_it_dashboard_link($wp_admin_bar) {
    if ( current_user_can('administrator') ) {
        $wp_admin_bar->add_node([
            'id'    => 'awor_it_dashboard',
            'title' => '<span class="ab-icon dashicons-before dashicons-terminal"></span> IT Dashboard',
            'href'  => home_url('/dashboard-it/'),
            'meta'  => [ 'title' => 'Buka Portal IT Support' ]
        ]);
        $wp_admin_bar->add_node([
            'id'    => 'awor_ops_dashboard',
            'title' => '<span class="ab-icon dashicons-before dashicons-store"></span> Ops Dashboard',
            'href'  => home_url('/dashboard-operasional/'),
            'meta'  => [ 'title' => 'Buka Portal Operasional' ]
        ]);
    }
}

// ============================================================
// === 20. WOOCOMMERCE CUSTOM REGISTRATION FORM
// ============================================================
add_action( 'woocommerce_register_form', 'awor_tambah_field_registrasi' );
function awor_tambah_field_registrasi() {
    ?>
    <p class="form-row form-row-first">
        <label for="reg_billing_first_name"><?php _e( 'Nama Depan', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_first_name" id="reg_billing_first_name" value="<?php if ( ! empty( $_POST['billing_first_name'] ) ) esc_attr_e( $_POST['billing_first_name'] ); ?>" required />
    </p>
    <p class="form-row form-row-last">
        <label for="reg_billing_last_name"><?php _e( 'Nama Belakang', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_last_name" id="reg_billing_last_name" value="<?php if ( ! empty( $_POST['billing_last_name'] ) ) esc_attr_e( $_POST['billing_last_name'] ); ?>" required />
    </p>
    <div class="clear"></div>

    <p class="form-row form-row-wide">
        <label for="reg_billing_phone"><?php _e( 'Nomor WhatsApp', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="tel" class="input-text" name="billing_phone" id="reg_billing_phone" value="<?php if ( ! empty( $_POST['billing_phone'] ) ) esc_attr_e( $_POST['billing_phone'] ); ?>" required />
    </p>

    <p class="form-row form-row-wide">
        <label for="reg_billing_address_1"><?php _e( 'Alamat Lengkap', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_address_1" id="reg_billing_address_1" value="<?php if ( ! empty( $_POST['billing_address_1'] ) ) esc_attr_e( $_POST['billing_address_1'] ); ?>" required />
    </p>

    <p class="form-row form-row-wide">
        <label for="reg_billing_city"><?php _e( 'Kota / Kabupaten', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="billing_city" id="reg_billing_city" value="<?php if ( ! empty( $_POST['billing_city'] ) ) esc_attr_e( $_POST['billing_city'] ); ?>" required />
    </p>
    <?php
}

add_action( 'woocommerce_register_post', 'awor_validasi_field_registrasi', 10, 3 );
function awor_validasi_field_registrasi( $username, $email, $validation_errors ) {
    if ( isset( $_POST['billing_first_name'] ) && empty( $_POST['billing_first_name'] ) ) {
        $validation_errors->add( 'billing_first_name_error', __( '<strong>Error</strong>: Nama Depan wajib diisi.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_last_name'] ) && empty( $_POST['billing_last_name'] ) ) {
        $validation_errors->add( 'billing_last_name_error', __( '<strong>Error</strong>: Nama Belakang wajib diisi.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_phone'] ) && empty( $_POST['billing_phone'] ) ) {
        $validation_errors->add( 'billing_phone_error', __( '<strong>Error</strong>: Nomor WhatsApp wajib diisi.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_address_1'] ) && empty( $_POST['billing_address_1'] ) ) {
        $validation_errors->add( 'billing_address_1_error', __( '<strong>Error</strong>: Alamat wajib diisi.', 'woocommerce' ) );
    }
    if ( isset( $_POST['billing_city'] ) && empty( $_POST['billing_city'] ) ) {
        $validation_errors->add( 'billing_city_error', __( '<strong>Error</strong>: Kota wajib diisi.', 'woocommerce' ) );
    }
    return $validation_errors;
}

add_action( 'woocommerce_created_customer', 'awor_simpan_field_registrasi' );
function awor_simpan_field_registrasi( $customer_id ) {
    if ( isset( $_POST['billing_first_name'] ) ) {
        update_user_meta( $customer_id, 'first_name', sanitize_text_field( $_POST['billing_first_name'] ) );
        update_user_meta( $customer_id, 'billing_first_name', sanitize_text_field( $_POST['billing_first_name'] ) );
    }
    if ( isset( $_POST['billing_last_name'] ) ) {
        update_user_meta( $customer_id, 'last_name', sanitize_text_field( $_POST['billing_last_name'] ) );
        update_user_meta( $customer_id, 'billing_last_name', sanitize_text_field( $_POST['billing_last_name'] ) );
    }
    if ( isset( $_POST['billing_phone'] ) ) {
        $phone = sanitize_text_field( $_POST['billing_phone'] );
        update_user_meta( $customer_id, 'billing_phone', $phone );
        update_user_meta( $customer_id, 'awor_saved_nomor_hp', $phone ); 
    }
    if ( isset( $_POST['billing_address_1'] ) ) {
        update_user_meta( $customer_id, 'billing_address_1', sanitize_text_field( $_POST['billing_address_1'] ) );
    }
    if ( isset( $_POST['billing_city'] ) ) {
        update_user_meta( $customer_id, 'billing_city', sanitize_text_field( $_POST['billing_city'] ) );
    }
}

// ============================================================
// === 21. REDIRECT & LOGIN FAIL HELPER
// ============================================================
add_action( 'wp_login_failed', 'custom_modal_login_fail' );
function custom_modal_login_fail( $username ) {
    $referrer = wp_get_referer();
    if ( $referrer && ! strstr( $referrer, 'wp-login' ) && ! strstr( $referrer, 'wp-admin' ) ) {
        wp_redirect( add_query_arg( 'login', 'failed', $referrer ) );
        exit;
    }
}

add_action( 'init', 'block_direct_wp_login_access' );
function block_direct_wp_login_access() {
    $page_viewed = basename( $_SERVER['REQUEST_URI'] );
    if ( strpos( $page_viewed, 'wp-login.php' ) !== false && $_SERVER['REQUEST_METHOD'] == 'GET' && ! is_user_logged_in() ) {
        if ( isset( $_GET['action'] ) && $_GET['action'] == 'logout' ) return;
        wp_redirect( home_url() );
        exit;
    }
}

add_action('wp_logout','custom_logout_redirect');
function custom_logout_redirect(){
    wp_redirect( home_url() );
    exit;
}

// =========================================================================
// === 22. FIX MAGE EVENTPRESS BUG: UNDEFINED FUNCTION
// =========================================================================
if ( ! function_exists( 'mep_get_event_upcomming_date' ) ) {
    function mep_get_event_upcomming_date( $event_id = 0 ) {
        if ( empty( $event_id ) ) $event_id = get_the_ID();
        $upcoming = get_post_meta( $event_id, 'upcoming_date', true );
        
        if ( empty( $upcoming ) && class_exists( 'MPWEM_Functions' ) ) {
            $all_dates = MPWEM_Functions::get_dates( $event_id );
            $all_times = MPWEM_Functions::get_times( $event_id, $all_dates );
            $upcoming  = MPWEM_Functions::get_upcoming_date_time( $event_id, $all_dates, $all_times );
        }
        return $upcoming;
    }
}

// ============================================================
// === 23. SYSTEM URL SHORTENER (AWOR COFFEE)
// ============================================================

// 1. Registrasi Database Shortlink
add_action('init', function() {
    register_post_type('awor_shortlinks', [
        'labels' => ['name' => 'Shortlinks'],
        'public' => false, 'show_ui' => false, 'supports' => ['title']
    ]);
});

// 2. Mesin Redirect & Penghitung Klik Real-time
add_action('template_redirect', function() {
    $req = $_SERVER['REQUEST_URI'];
    // Jika URL mengandung /go/ (contoh: namadomain.com/go/promokopi)
    if (strpos($req, '/go/') !== false) {
        $parts = explode('/go/', current(explode('?', $req)));
        $slug = trim(end($parts), '/');
        
        if (!empty($slug)) {
            $posts = get_posts(['name' => $slug, 'post_type' => 'awor_shortlinks', 'post_status' => 'publish', 'numberposts' => 1]);
            if ($posts) {
                $post_id = $posts[0]->ID;
                $original_url = get_post_meta($post_id, 'sl_original_url', true);
                
                // Tambah counter klik +1
                $clicks = (int) get_post_meta($post_id, 'sl_clicks', true);
                update_post_meta($post_id, 'sl_clicks', $clicks + 1);
                
                // Alihkan (Redirect 301) ke URL Asli
                wp_redirect(esc_url_raw($original_url), 301);
                exit;
            }
        }
    }
});
// ============================================================
// === 24. DASHBOARD FRONTEND MAGE EVENTPRESS (CUSTOM AWOR)
// ============================================================
add_shortcode('awor_frontend_events', 'awor_render_event_dashboard');
function awor_render_event_dashboard() {
    if ( ! is_user_logged_in() ) {
        return '<div class="alert alert-danger text-center shadow-sm p-4 rounded"><i class="fas fa-lock fs-3 mb-2 d-block"></i> Akses Ditolak. Anda harus login untuk mengatur Event.</div>';
    }

    $current_user = wp_get_current_user();
    $message = '';

    // PROSES FORM SUBMISSION TAMBAH EVENT
    if ( isset($_POST['awor_submit_event']) && wp_verify_nonce($_POST['awor_event_nonce'], 'awor_create_event') ) {
        $title    = sanitize_text_field($_POST['event_title']);
        $content  = wp_kses_post($_POST['event_content']);
        $date     = sanitize_text_field($_POST['event_date']); 
        $location = sanitize_text_field($_POST['event_location']);

        // Jika role Admin atau Marketing, langsung Publish. Jika Manager/Barista, jadi Pending (Draft)
        $post_status = ( in_array('administrator', (array)$current_user->roles) || in_array('marketing_sales', (array)$current_user->roles) ) ? 'publish' : 'pending';

        $event_data = [
            'post_title'   => $title,
            'post_content' => $content,
            'post_type'    => 'mep_events',
            'post_status'  => $post_status,
            'post_author'  => $current_user->ID,
        ];

        $inserted_id = wp_insert_post($event_data);

        if ( ! is_wp_error($inserted_id) ) {
            // Simpan Meta Data Dasar Mage EventPress
            update_post_meta($inserted_id, 'upcoming_date', $date);
            update_post_meta($inserted_id, 'mep_event_location', $location); // Contoh mapping lokasi
            
            $msg_text = $post_status === 'publish' ? 'Event berhasil diterbitkan!' : 'Event berhasil diajukan dan menunggu persetujuan (Pending).';
            $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> ' . $msg_text . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            $message = '<div class="alert alert-danger">Gagal menyimpan event. Silakan coba lagi.</div>';
        }
    }

    // AMBIL DATA EVENT MILIK USER
    $args = [
        'post_type'      => 'mep_events',
        'author'         => $current_user->ID,
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'pending', 'draft']
    ];
    // Jika Administrator, tampilkan semua event dari semua orang
    if ( current_user_can('administrator') ) {
        unset($args['author']); 
    }
    $events = get_posts($args);

    // RENDER HTML (Menggunakan Bootstrap 5 bawaan tema)
    ob_start();
    ?>
    <div class="awor-event-dashboard-wrap">
        <?php echo $message; ?>
        
        <ul class="nav nav-tabs mb-4 border-bottom-0" id="eventTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold text-dark border-0 border-bottom border-dark border-2" id="list-tab" data-bs-toggle="tab" data-bs-target="#list" type="button" role="tab" style="background:transparent;"><i class="fas fa-list me-2"></i> Daftar Event</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-muted border-0" id="add-tab" data-bs-toggle="tab" data-bs-target="#add" type="button" role="tab" style="background:transparent;"><i class="fas fa-plus-circle me-2"></i> Buat Event Baru</button>
            </li>
        </ul>

        <div class="tab-content" id="eventTabContent">
            
            <div class="tab-pane fade show active" id="list" role="tabpanel">
                <div class="card shadow-sm border-0" style="border-radius:15px;">
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="px-4 py-3">Nama Event</th>
                                    <th class="px-4 py-3">Tanggal Pelaksanaan</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($events) : ?>
                                    <?php foreach ($events as $ev) : 
                                        $ev_date = get_post_meta($ev->ID, 'upcoming_date', true);
                                        $status_badge = $ev->post_status == 'publish' ? 'bg-success' : 'bg-warning text-dark';
                                        $status_text  = $ev->post_status == 'publish' ? 'Aktif' : 'Menunggu Review';
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3">
                                            <strong><?php echo esc_html($ev->post_title); ?></strong><br>
                                            <small class="text-muted">Dibuat: <?php echo get_the_date('d M Y', $ev->ID); ?></small>
                                        </td>
                                        <td class="px-4 py-3">
                                            <?php echo $ev_date ? date_i18n('d F Y', strtotime($ev_date)) : '<span class="text-muted">-</span>'; ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="badge <?php echo $status_badge; ?> rounded-pill px-3 py-2"><?php echo esc_html($status_text); ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <?php if ($ev->post_status == 'publish') : ?>
                                                <a href="<?php echo get_permalink($ev->ID); ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="fas fa-eye"></i> Lihat</a>
                                            <?php else: ?>
                                                <span class="text-muted small"><em>Belum tayang</em></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fas fa-calendar-times fs-2 mb-2 d-block"></i> Belum ada event yang dibuat.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="add" role="tabpanel">
                <div class="card shadow-sm border-0" style="border-radius:15px;">
                    <div class="card-body p-4 p-md-5">
                        <form action="" method="POST">
                            <?php wp_nonce_field('awor_create_event', 'awor_event_nonce'); ?>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold text-secondary">Judul Event / Acara *</label>
                                <input type="text" name="event_title" class="form-control form-control-lg bg-light border-0" required placeholder="Contoh: Awor Coffee Cupping & Manual Brew Class">
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold text-secondary">Deskripsi & Detail Event</label>
                                <div class="border rounded bg-light p-2">
                                    <?php 
                                    wp_editor('', 'event_content', [
                                        'textarea_name' => 'event_content',
                                        'media_buttons' => false,
                                        'textarea_rows' => 6,
                                        'teeny'         => true,
                                        'quicktags'     => false
                                    ]); 
                                    ?>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-secondary">Tanggal Pelaksanaan</label>
                                    <input type="date" name="event_date" class="form-control form-control-lg bg-light border-0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-secondary">Lokasi / Cabang</label>
                                    <input type="text" name="event_location" class="form-control form-control-lg bg-light border-0" placeholder="Contoh: Awor Coffee C. Simanjuntak">
                                </div>
                            </div>

                            <div class="alert alert-warning border-0 rounded-3 small p-3 d-flex align-items-center mb-4">
                                <i class="fas fa-info-circle fs-4 me-3 text-warning"></i>
                                <div>
                                    <strong>Penting:</strong> Jika event ini berbayar dan membutuhkan tiket digital WooCommerce, pengaturannya (Harga, Kuota Tiket, dsb) tetap harus disesuaikan oleh <strong>Tim IT / Admin</strong> melalui Dashboard Pusat. Form ini hanya untuk publikasi halaman acara.
                                </div>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="awor_submit_event" class="btn btn-lg btn-dark px-5 rounded-pill shadow">Terbitkan Event <i class="fas fa-paper-plane ms-2"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var triggerTabList = [].slice.call(document.querySelectorAll('#eventTab button'))
        triggerTabList.forEach(function (triggerEl) {
            var tabTrigger = new bootstrap.Tab(triggerEl)
            triggerEl.addEventListener('click', function (event) {
                event.preventDefault()
                tabTrigger.show()
                // Ganti styling tab aktif
                document.querySelectorAll('#eventTab button').forEach(btn => {
                    btn.classList.remove('border-dark', 'border-2', 'text-dark', 'active');
                    btn.classList.add('text-muted');
                });
                this.classList.remove('text-muted');
                this.classList.add('border-dark', 'border-2', 'text-dark', 'active');
            })
        })
    });
    </script>
    <?php
    return ob_get_clean();
}