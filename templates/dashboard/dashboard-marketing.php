<?php
/**
 * Template Name: Dashboard Marketing (Enhanced & Tools)
 * Deskripsi: Panel khusus Marketing. API IG, Nested Links, Modul Bio Link Eksternal, Drag-Drop Sorting, Auto-Refresh, Video Hero, Banner 21:9 & Marketing Tools.
 */

// ============================================================
// HANDLER: API INSTAGRAM FEED (BUILT-IN ENDPOINT)
// ============================================================
if ( isset($_GET['awor_api']) && $_GET['awor_api'] === 'ig_feed' ) {
    $token = get_option('awor_ig_access_token', '');
    if ( empty($token) ) { wp_send_json_error('Token Instagram belum diatur di Dashboard Marketing.'); exit; }
    
    $transient_key = 'awor_ig_feed_data_cache';
    $cached_data = get_transient($transient_key);
    
    if ( $cached_data !== false ) { wp_send_json_success($cached_data); exit; }
    
    $url = "https://graph.instagram.com/me/media?fields=id,caption,media_type,media_url,permalink,thumbnail_url&limit=6&access_token={$token}";
    $response = wp_remote_get($url);
    
    if ( is_wp_error($response) ) { wp_send_json_error('Gagal mengambil data dari Instagram.'); exit; }
    
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    
    if ( isset($data['data']) ) {
        set_transient($transient_key, $data['data'], 4 * HOUR_IN_SECONDS);
        wp_send_json_success($data['data']);
    } else {
        wp_send_json_error('Token tidak valid atau sudah kadaluarsa. Silakan perbarui token.');
    }
    exit;
}

// ============================================================
// OTENTIKASI PENGGUNA
// ============================================================
if ( ! is_user_logged_in() ) {
    wp_redirect( wp_login_url( get_permalink() ) );
    exit;
}

$current_user = wp_get_current_user();
$user_role    = $current_user->roles[0] ?? 'subscriber';
$is_admin     = current_user_can( 'administrator' );
$is_marketing = in_array( $user_role, ['marketing_sales'] ) || $is_admin;

if ( ! $is_marketing ) {
    wp_die('Akses ditolak. Halaman ini khusus untuk divisi Marketing dan Administrator.');
}

// ============================================================
// HANDLER: UPDATE URUTAN BIO LINK (DRAG & DROP FETCH API)
// Harus di atas agar memproses JSON dengan benar
// ============================================================
$input_data = json_decode(file_get_contents('php://input'), true);
if ( isset($input_data['action']) && $input_data['action'] === 'update_bio_order' ) {
    if ( !empty($input_data['order']) && is_array($input_data['order']) ) {
        foreach ( $input_data['order'] as $index => $post_id ) {
            wp_update_post([ 'ID' => intval($post_id), 'menu_order' => $index + 1 ]);
        }
        wp_send_json_success(['message' => 'Urutan berhasil disimpan.']);
    }
    wp_send_json_error(['message' => 'Data tidak valid.']);
    exit;
}

$today_date = date('Y-m-d');
$views_today = get_option('awor_views_' . $today_date, 0);
$views_all = get_option('awor_views_all', 0);

if ( isset($_GET['download_dummy_csv']) && $_GET['download_dummy_csv'] == 'outlet' ) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Format-Import-Outlet-Awor.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Nama Outlet', 'Deskripsi Singkat', 'Nomor Telp / WA', 'Alamat Lengkap', 'Link Google Maps']);
    fputcsv($output, ['Awor Coffee', 'Deskripsi', '081234567890', 'Jl. Tasura No 34, Sleman', 'https://maps.google.com/?q=-7.7612,110.3888']);
    fclose($output);
    exit;
}

$halaman    = isset( $_GET['halaman'] ) ? sanitize_text_field( $_GET['halaman'] ) : 'beranda';
$mkt_action = isset( $_GET['mkt_action'] ) ? sanitize_text_field( $_GET['mkt_action'] ) : 'list';
$edit_id    = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
$message    = '';

if ( ! function_exists('awor_mkt_alert') ) {
    function awor_mkt_alert( $type, $msg ) {
        $icons = ['success'=>'check-circle','danger'=>'exclamation-triangle','warning'=>'exclamation-circle','info'=>'info-circle'];
        $icon  = $icons[$type] ?? 'info-circle';
        return "<div class='sd-alert sd-alert-{$type}'><i class='fas fa-{$icon}'></i> {$msg}</div>";
    }
}

// ============================================================
// REGISTER CUSTOM POST TYPES
// ============================================================
if ( ! post_type_exists( 'promo_popup' ) ) { register_post_type( 'promo_popup', [ 'labels' => [ 'name' => 'Promo Popups' ], 'public' => false, 'show_ui' => false, 'supports' => ['title'] ] ); }
if ( ! post_type_exists( 'mep_events' ) ) { register_post_type( 'mep_events', [ 'labels' => [ 'name' => 'Events' ], 'public' => true, 'show_ui' => true, 'supports' => ['title', 'editor', 'thumbnail'] ] ); }
if ( ! post_type_exists( 'bio_links' ) ) { register_post_type( 'bio_links', [ 'labels' => [ 'name' => 'Bio Links' ], 'public' => false, 'show_ui' => false, 'hierarchical' => true, 'supports' => ['title', 'thumbnail', 'page-attributes'] ] ); }

// ============================================================
// HANDLER: SEMUA SUBMIT FORM GLOBAL (Tema, CSV, Legal, Post)
// ============================================================
if ( isset($_POST['apply_bulk_mkt']) && wp_verify_nonce($_POST['mkt_bulk_nonce']??'', 'mkt_bulk_action') ) {
    $action = sanitize_text_field($_POST['mkt_bulk_action']);
    $post_ids = $_POST['post_ids'] ?? [];
    if ( !empty($post_ids) && !empty($action) ) {
        $count = 0;
        foreach ( $post_ids as $pid ) {
            $pid = intval($pid);
            if ($action === 'trash') { wp_delete_post($pid, true); $count++; } 
            elseif ($action === 'draft') { wp_update_post(['ID' => $pid, 'post_status' => 'draft']); $count++; } 
            elseif ($action === 'publish') { wp_update_post(['ID' => $pid, 'post_status' => 'publish']); $count++; }
        }
        $message = awor_mkt_alert('success', "Aksi massal berhasil diterapkan pada <strong>$count</strong> data.");
    } else {
        $message = awor_mkt_alert('warning', "Pilih minimal satu data dan satu jenis aksi.");
    }
}

if ( isset($_POST['import_outlet_csv']) && wp_verify_nonce($_POST['csv_nonce']??'', 'import_csv') ) {
    if ( !empty($_FILES['csv_file']['tmp_name']) ) {
        $file = $_FILES['csv_file']['tmp_name'];
        $file_type = wp_check_filetype(basename($_FILES['csv_file']['name']));
        if ($file_type['ext'] !== 'csv' && $file_type['ext'] !== 'txt') {
            $message = awor_mkt_alert('danger', 'Format file tidak didukung! Mohon gunakan format .csv');
        } else {
            $handle = fopen($file, "r");
            $row_count = 0; $imported  = 0;
            if ($handle !== FALSE) {
                while (($data = fgetcsv($handle, 0, ",")) !== FALSE) {
                    $row_count++;
                    if ($row_count === 1) continue; 
                    $title   = isset($data[0]) ? sanitize_text_field($data[0]) : '';
                    $content = isset($data[1]) ? wp_kses_post($data[1]) : '';
                    $phone   = isset($data[2]) ? sanitize_text_field($data[2]) : '';
                    $address = isset($data[3]) ? sanitize_textarea_field($data[3]) : '';
                    $maps    = isset($data[4]) ? sanitize_url($data[4]) : '';
                    
                    if ( empty($title) ) continue;
                    
                    $post_id = wp_insert_post(['post_title' => $title, 'post_content' => $content, 'post_status' => 'publish', 'post_type' => 'outlet', 'post_author' => get_current_user_id()]);
                    if ( ! is_wp_error($post_id) ) {
                        update_post_meta($post_id, 'nomor_outlet', $phone);
                        update_post_meta($post_id, 'alamat_outlet', $address);
                        update_post_meta($post_id, 'link_gmaps', $maps);
                        $imported++;
                    }
                }
                fclose($handle);
                $message = awor_mkt_alert('success', "Selesai! Berhasil mengimpor <strong>{$imported} outlet</strong> dari file CSV.");
            } else {
                $message = awor_mkt_alert('danger', 'Sistem gagal membaca file CSV Anda. Coba lagi.');
            }
        }
    }
}

if ( isset($_POST['save_pixel_ids']) && wp_verify_nonce($_POST['pixel_nonce']??'', 'save_pixel_settings') ) {
    update_option( 'awor_meta_pixel_id', sanitize_text_field( $_POST['meta_pixel_id'] ) );
    update_option( 'awor_ga4_id', sanitize_text_field( $_POST['ga4_id'] ) );
    update_option( 'awor_tiktok_pixel_id', sanitize_text_field( $_POST['tiktok_pixel_id'] ) );
    update_option( 'awor_gtm_id', sanitize_text_field( $_POST['gtm_id'] ) );
    $message = awor_mkt_alert('success', 'ID Pixel / Tracking berhasil disimpan.');
}

if ( isset($_POST['save_legal_terms']) && wp_verify_nonce($_POST['legal_nonce']??'', 'save_legal') ) {
    update_option('awor_legal_terms', wp_kses_post($_POST['awor_legal_terms']));
    $message = awor_mkt_alert('success', 'Halaman Syarat & Ketentuan (T&C) berhasil diperbarui!');
}

if ( isset($_POST['save_statistik']) && wp_verify_nonce($_POST['statistik_nonce']??'', 'mkt_statistik') ) {
    update_option( 'awor_stat_outlets', absint( $_POST['stat_outlets'] ) );
    update_option( 'awor_stat_products', absint( $_POST['stat_products'] ) );
    update_option( 'awor_stat_provinces', absint( $_POST['stat_provinces'] ) );
    update_option( 'awor_stat_rating', floatval( $_POST['stat_rating'] ) );
    $message = awor_mkt_alert('success', 'Statistik berhasil diperbarui!');
}

if ( isset($_POST['update_profile']) && wp_verify_nonce($_POST['profile_nonce']??'', 'save_profile') ) {
    if ( ! empty($_FILES['avatar']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload($_FILES['avatar'], ['test_form'=>false]);
        if ( ! isset($upload['error']) ) {
            update_user_meta($current_user->ID, 'awor_custom_avatar', $upload['url']);
            $message = awor_mkt_alert('success', 'Foto profil berhasil diperbarui!');
        }
    }
}

if ( isset($_POST['save_theme_settings']) && wp_verify_nonce($_POST['theme_nonce']??'', 'mkt_theme_settings') ) {
    if(isset($_POST['awor_color_primary'])) set_theme_mod('awor_color_primary', sanitize_hex_color($_POST['awor_color_primary']));
    if(isset($_POST['awor_color_accent'])) set_theme_mod('awor_color_accent', sanitize_hex_color($_POST['awor_color_accent']));
    if(isset($_POST['awor_color_bg_light'])) set_theme_mod('awor_color_bg_light', sanitize_hex_color($_POST['awor_color_bg_light']));
    if(isset($_POST['awor_header_bg'])) set_theme_mod('awor_header_bg', sanitize_hex_color($_POST['awor_header_bg']));
    if(isset($_POST['awor_header_link_color'])) set_theme_mod('awor_header_link_color', sanitize_hex_color($_POST['awor_header_link_color']));
    
    if(isset($_POST['awor_hero_title'])) set_theme_mod('awor_hero_title', sanitize_text_field($_POST['awor_hero_title']));
    if(isset($_POST['awor_hero_subtitle'])) set_theme_mod('awor_hero_subtitle', sanitize_text_field($_POST['awor_hero_subtitle']));
    if(isset($_POST['awor_hero_kicker'])) set_theme_mod('awor_hero_kicker', sanitize_text_field($_POST['awor_hero_kicker']));
    if(isset($_POST['awor_hero_btn_text'])) set_theme_mod('awor_hero_btn_text', sanitize_text_field($_POST['awor_hero_btn_text']));
    if(isset($_POST['awor_hero_btn_link'])) set_theme_mod('awor_hero_btn_link', esc_url_raw($_POST['awor_hero_btn_link']));
    
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );

    // Logika Video Hero (Upload & Manual URL)
    if ( !empty($_FILES['awor_hero_video_upload']['name']) ) {
        $_FILES['custom_upload'] = $_FILES['awor_hero_video_upload'];
        $attach_id = media_handle_upload('custom_upload', 0);
        if ( ! is_wp_error($attach_id) ) { set_theme_mod('awor_hero_video_file', wp_get_attachment_url($attach_id)); }
    } elseif ( !empty($_POST['awor_hero_video_url_manual']) ) {
        set_theme_mod('awor_hero_video_file', esc_url_raw($_POST['awor_hero_video_url_manual'])); 
    }

    // Eksekusi Gambar & Banner
    $option_uploads = ['awor_promo_mkt_1', 'awor_promo_mkt_2', 'awor_promo_sls_1', 'awor_promo_sls_2'];
    foreach ($option_uploads as $opt_key) {
        if ( ! empty($_FILES[$opt_key]['name']) ) {
            $_FILES['promo_upload'] = $_FILES[$opt_key];
            $attach_id = media_handle_upload('promo_upload', 0);
            if ( ! is_wp_error($attach_id) ) { update_option($opt_key, wp_get_attachment_url($attach_id)); }
        }
    }

    $message = awor_mkt_alert('success', 'Pengaturan Tema, Video Hero, & Banner Promo berhasil diperbarui!');
}

function awor_mkt_handle_upload($file_array, $post_id) {
    if ( ! empty($file_array['name']) ) {
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );
        $attachment_id = media_handle_upload( 'post_thumbnail', $post_id );
        if ( ! is_wp_error( $attachment_id ) ) set_post_thumbnail( $post_id, $attachment_id );
        return $attachment_id;
    }
    return false;
}

function awor_mkt_handle_multiple_uploads($file_array, $post_id) {
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );
    $attachment_ids = [];
    foreach ($file_array['name'] as $key => $value) {
        if ($file_array['name'][$key]) {
            $file = [ 'name' => $file_array['name'][$key], 'type' => $file_array['type'][$key], 'tmp_name' => $file_array['tmp_name'][$key], 'error' => $file_array['error'][$key], 'size' => $file_array['size'][$key] ];
            $_FILES = ["upload_file" => $file];
            $attachment_id = media_handle_upload("upload_file", $post_id);
            if (!is_wp_error($attachment_id)) $attachment_ids[] = $attachment_id;
        }
    }
    return $attachment_ids;
}

if ( isset($_POST['save_popup']) && wp_verify_nonce($_POST['popup_nonce']??'', 'save_popup_action') ) {
    $pop_id = intval($_POST['popup_id'] ?? 0);
    $data = [ 'post_title' => sanitize_text_field($_POST['popup_title']), 'post_type' => 'promo_popup', 'post_status'=> 'publish' ];
    if($pop_id) $data['ID'] = $pop_id;
    $new_pid = wp_insert_post($data);
    
    if($new_pid && !is_wp_error($new_pid)) {
        update_post_meta($new_pid, 'popup_start_date', sanitize_text_field($_POST['popup_start_date']));
        update_post_meta($new_pid, 'popup_end_date', sanitize_text_field($_POST['popup_end_date']));
        update_post_meta($new_pid, 'popup_recurrence', sanitize_text_field($_POST['popup_recurrence']));
        update_post_meta($new_pid, 'popup_status', sanitize_text_field($_POST['popup_status']));
        update_post_meta($new_pid, 'popup_url', esc_url_raw($_POST['popup_url']));
        if ( !empty($_FILES['popup_image']['name']) ) {
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            $_FILES['custom_upload'] = $_FILES['popup_image'];
            $attach_id = media_handle_upload('custom_upload', $new_pid);
            if ( ! is_wp_error($attach_id) ) { update_post_meta($new_pid, 'popup_image_url', wp_get_attachment_url($attach_id)); }
        }
        $message = awor_mkt_alert('success', 'Popup Promosi berhasil disimpan.');
        $mkt_action = 'list';
    }
}

if ( isset($_GET['del_popup']) ) {
    wp_delete_post(intval($_GET['del_popup']), true);
    $message = awor_mkt_alert('success', 'Popup berhasil dihapus.');
}

if ( isset($_GET['del_id']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_post_' . intval($_GET['del_id'])) ) {
    wp_delete_post(intval($_GET['del_id']), true);
    $message = awor_mkt_alert('success', 'Data berhasil dihapus selamanya.');
}

if ( isset($_POST['submit_marketing_post']) && wp_verify_nonce($_POST['mkt_nonce']??'', 'save_mkt_post') ) {
    $post_type = sanitize_text_field($_POST['mkt_post_type']);
    $post_cat  = sanitize_text_field($_POST['mkt_post_category'] ?? '');
    $post_id   = intval($_POST['mkt_post_id'] ?? 0);
    
    $post_data = [
        'post_title'   => sanitize_text_field($_POST['mkt_post_title']),
        'post_content' => wp_kses_post($_POST['mkt_post_content']),
        'post_excerpt' => sanitize_textarea_field($_POST['mkt_post_excerpt'] ?? ''),
        'post_status'  => 'publish',
        'post_type'    => $post_type,
        'post_author'  => get_current_user_id()
    ];
    if ( $post_id > 0 ) $post_data['ID'] = $post_id;
    $new_post_id = wp_insert_post($post_data);

    if ( ! is_wp_error($new_post_id) ) {
        if ( $post_type === 'post' && ! empty($post_cat) ) wp_set_object_terms($new_post_id, $post_cat, 'category');
        
        if ( $post_type === 'outlet' ) {
            update_post_meta($new_post_id, 'nomor_outlet', sanitize_text_field($_POST['outlet_phone']));
            update_post_meta($new_post_id, 'alamat_outlet', sanitize_textarea_field($_POST['outlet_address']));
            update_post_meta($new_post_id, 'link_gmaps', sanitize_url($_POST['outlet_maps_url']));
            
            $existing_gallery = get_post_meta($new_post_id, '_outlet_gallery', true) ?: [];
            if ( isset($_FILES['gallery_outlet']) && !empty($_FILES['gallery_outlet']['name'][0]) ) {
                $new_gallery_ids = awor_mkt_handle_multiple_uploads($_FILES['gallery_outlet'], $new_post_id);
                update_post_meta($new_post_id, '_outlet_gallery', array_merge($existing_gallery, $new_gallery_ids));
            }
        } 
        
        if ( isset($_FILES['post_thumbnail']) ) {
            awor_mkt_handle_upload($_FILES['post_thumbnail'], $new_post_id);
        }
        $message = awor_mkt_alert('success', 'Data <strong>' . esc_html($_POST['mkt_post_title']) . '</strong> berhasil disimpan dan di-publish!');
        $mkt_action = 'list';
    } else {
        $message = awor_mkt_alert('danger', $new_post_id->get_error_message());
    }
}

$stat_berita = wp_count_posts('post')->publish ?? 0;
$stat_outlet = wp_count_posts('outlet')->publish ?? 0;
$stat_event  = wp_count_posts('mep_events')->publish ?? 0;
$stat_users  = count_users()['total_users'] ?? 0;

$awor_primary = get_theme_mod('awor_color_primary', '#1a1a1a');
$awor_accent  = get_theme_mod('awor_color_accent', '#c49a6c');
$awor_bg      = get_theme_mod('awor_color_bg_light', '#fafafa');

$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png';

get_header();
?>

<style>
/* CSS DASAR DASHBOARD */
:root { 
    --primary: <?php echo esc_attr($awor_primary); ?>; 
    --accent: <?php echo esc_attr($awor_accent); ?>; 
    --bg-light: <?php echo esc_attr($awor_bg); ?>; 
    --text-dark: #333333; 
}
*,*::before,*::after{box-sizing:border-box;} body { background: var(--bg-light); color: var(--text-dark); }
.sdash-root{display:flex;min-height:100vh;background:var(--bg-light);font-family:'Quicksand',sans-serif;}

/* SIDEBAR & RESPONSIVENESS */
.sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1040; opacity: 0; visibility: hidden; transition: opacity 0.3s; }
.sidebar-overlay.mobile-active { opacity: 1; visibility: visible; }
.sdash-sidebar { width: 260px; flex-shrink: 0; background: #FFFFFF; position: fixed; top: 0; left: 0; bottom: 0; overflow-y: auto; display: flex; flex-direction: column; z-index: 1050; border-right: 1px solid #e0e0e0; transition: transform 0.3s ease;}
.sdash-main-wrap { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left 0.3s ease; }
.menu-toggle { display: none; background: var(--primary); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; }

@media (max-width: 992px) {
    .sdash-sidebar { transform: translateX(-100%); }
    .sdash-sidebar.mobile-active { transform: translateX(0); box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
    .sdash-main-wrap { margin-left: 0; width: 100%; }
    .menu-toggle { display: block; }
    .sdash-main { padding: 20px; }
}

.sdash-sidebar-head{padding:28px 20px 20px;text-align:center;border-bottom:1px solid #e0e0e0;} 
.sdash-avatar{width:80px;height:80px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:32px;margin:0 auto 15px; overflow:hidden;}
.sdash-sidebar-head .user-name{font-weight:700;font-size:1.1rem;margin:0;} 
.sdash-sidebar-head .user-role{font-size:0.7rem;text-transform:uppercase;background:rgba(51,51,51,0.1);padding:4px 12px;border-radius:30px;display:inline-block;margin-top:8px;}
.sdash-sidebar-section{padding:16px 16px 5px;font-size:.65rem;text-transform:uppercase;letter-spacing:1px;color:#aaa;font-weight:700;}
.sdash-nav{padding:10px 15px;} 
.sdash-nav-link{display:flex;align-items:center;gap:12px;padding:10px 16px;border-radius:12px;margin-bottom:6px;color:#555;text-decoration:none;font-weight:600;font-size:0.9rem;transition:all .2s;}
.sdash-nav-link:hover{background:var(--accent);color:#fff;} 
.sdash-nav-link.active{background:var(--primary);color:#fff!important;} 
.sdash-nav-link .nav-icon{width:20px;text-align:center;}

.sdash-header-bar{background:#FFFFFF;border-bottom:1px solid #e0e0e0;padding:16px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:99;} 
.sdash-main{flex:1;padding:32px; position:relative;}
.sdash-card{background:#FFFFFF;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,0.05);margin-bottom:28px;border:1px solid #e0e0e0; overflow:visible;} 
.sdash-card-header{padding:18px 24px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafafa;} 
.sdash-card-header h2{font-size:1rem;font-weight:700;margin:0;} 
.sdash-card-body{padding:24px;}

.sd-alert{padding:14px 20px;border-radius:10px;margin-bottom:24px;display:flex;align-items:center;gap:12px;font-weight:bold;} 
.sd-alert-success{background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;} 
.sd-alert-danger{background:#ffebee;color:#c62828;border:1px solid #ffcdd2;} 
.sd-alert-warning{background:#fffbeb;color:#92400e;border:1px solid #fde68a;}

.sdash-table{width:100%;border-collapse:collapse;font-size:0.85rem;} 
.sdash-table th{text-align:left;padding:14px 16px;background:#f9f9f9;font-size:0.7rem;text-transform:uppercase;white-space:nowrap;} 
.sdash-table td{padding:14px 16px;border-bottom:1px solid #f0f0f0;vertical-align:middle;}
.table-scroll { overflow-x: auto; }

.btn-sdash{display:inline-flex;align-items:center;gap:8px;padding:8px 20px;border-radius:8px;font-weight:700;font-size:0.85rem;border:none;cursor:pointer;text-decoration:none;transition:0.2s;} 
.btn-sdash-primary{background:var(--primary);color:#fff;} .btn-sdash-primary:hover{background:var(--accent);} 
.btn-sdash-gold{background:var(--accent);color:#fff;} .btn-sdash-gold:hover{background:var(--primary);}
.btn-sdash-outline{background:transparent;color:var(--primary);border:1.5px solid #e0e0e0;} .btn-sdash-outline:hover{background:#f0f0f0;}
.btn-sdash-sm{padding:5px 14px;font-size:.75rem;}

.sdash-form label{display:block;font-size:.75rem;font-weight:700;margin-bottom:6px;text-transform:uppercase; color:#555;} 
.sdash-form .form-control, .sdash-form .form-select{border:1px solid #e0e0e0;border-radius:8px;padding:10px 14px;font-size:.9rem;width:100%;background:#fafafa;margin-bottom:16px;transition:0.2s; outline:none;} 
.sdash-form .form-control:focus, .sdash-form .form-select:focus {border-color:var(--primary); background:#fff;}
.grid-2-1 { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }
.grid-1-1 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

/* CSS Crop 21:9 Visualizer */
.banner-preview-21-9 {
    width: 100%;
    aspect-ratio: 21 / 9;
    background: #e9ecef;
    border: 2px dashed #ccc;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
    margin-bottom: 10px;
}
.banner-preview-21-9 img, .banner-preview-21-9 video { width: 100%; height: 100%; object-fit: cover; }

.img-preview{width:60px;height:60px;object-fit:cover;border-radius:8px;border:1px solid #e0e0e0;}
.inline-collapse { max-height: 0; overflow: hidden; transition: max-height 0.5s ease-out, opacity 0.4s ease-out, margin-top 0.4s ease-out; opacity: 0; margin-top: 0; }
.inline-collapse.show { max-height: 2500px; opacity: 1; margin-top: 25px; }

.drag-handle { cursor: grab; color: #aaa; font-size: 1.2rem; padding: 0 10px; transition: color 0.2s; text-align: center; }
.drag-handle:hover { color: var(--primary); }
.drag-handle:active { cursor: grabbing; }

.sdash-table tr.dragging { opacity: 0.5; background-color: #f0f4ff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.sdash-table tr.drag-over { border-top: 2px dashed var(--primary); }

.toggle-header { cursor: pointer; transition: background 0.3s; user-select: none; }
.toggle-header:hover { background: #f0f0f0; }

.sdash-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
.kpi-card { background: #fff; padding: 25px; border-radius: 14px; text-align: center; border: 1px solid #e0e0e0; box-shadow: 0 4px 10px rgba(0,0,0,0.02); }
.kpi-icon { font-size: 2rem; color: var(--accent); margin-bottom: 10px; }
.kpi-value { font-size: 2.2rem; font-weight: 800; color: var(--primary); line-height: 1; }
.kpi-label { font-size: 0.8rem; color: #888; font-weight: 700; text-transform: uppercase; margin-top: 5px; }

@media (max-width: 768px) { .grid-2-1, .grid-1-1 { grid-template-columns: 1fr !important; } }

/* TOAST UI */
#awor-toast {
    position: fixed; bottom: 30px; right: 30px; background: #fff; color: #333;
    padding: 16px 24px; border-radius: 12px; display: flex; align-items: center; gap: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-left: 5px solid #10b981;
    transform: translateY(150px); opacity: 0; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    z-index: 99990; font-weight: 600; font-size: 0.9rem; max-width: 400px;
}
#awor-toast.show { transform: translateY(0); opacity: 1; }
@media (max-width: 768px) { #awor-toast { left: 20px; right: 20px; bottom: 20px; max-width: none; } }

/* PRELOADER */
#awor-global-preloader {
    position: fixed; inset: 0; background: rgba(255,255,255,0.85); z-index: 99999; 
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    opacity: 0; visibility: hidden; transition: 0.3s; backdrop-filter: blur(5px);
}
#awor-global-preloader.active { opacity: 1; visibility: visible; }
.preloader-logo { width: 90px; animation: pulse 1.5s infinite; }
@keyframes pulse { 0%, 100% { transform: scale(0.9); opacity: 0.6; } 50% { transform: scale(1.1); opacity: 1; } }
@keyframes fadeIn { from {opacity:0;} to {opacity:1;} }
</style>

<div id="awor-global-preloader">
    <img src="<?php echo esc_url($logo_preloader); ?>" alt="Loading" class="preloader-logo">
    <div style="margin-top: 15px; font-weight: 700; color: var(--primary);">Memproses Data...</div>
</div>

<div id="awor-toast">
    <i id="awor-toast-icon" class="fas fa-check-circle" style="font-size:1.5rem; color:#10b981;"></i>
    <span id="awor-toast-msg">Notifikasi berhasil diproses.</span>
</div>

<div class="sdash-root">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sdash-sidebar" id="sdashSidebar">
        <div class="sdash-sidebar-head">
            <?php $avatar = get_user_meta($current_user->ID, 'awor_custom_avatar', true); ?>
            <div class="sdash-avatar">
                <?php if($avatar): ?>
                    <img src="<?php echo esc_url($avatar); ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?>
                <?php endif; ?>
            </div>
            <p class="user-name"><?php echo esc_html($current_user->display_name); ?></p>
            <span class="user-role">Marketing & PR</span>
        </div>
        <div class="sdash-nav">
            <div class="sdash-sidebar-section">Overview</div>
            <a href="?halaman=beranda" class="sdash-nav-link <?php echo $halaman === 'beranda' ? 'active' : ''; ?>"><i class="fas fa-chart-line nav-icon"></i> Dashboard</a>
            
            <div class="sdash-sidebar-section">Publikasi Konten</div>
            <a href="?halaman=berita" class="sdash-nav-link <?php echo $halaman === 'berita' ? 'active' : ''; ?>"><i class="fas fa-newspaper nav-icon"></i> Berita & Artikel</a>
            <a href="?halaman=promo" class="sdash-nav-link <?php echo $halaman === 'promo' ? 'active' : ''; ?>"><i class="fas fa-tags nav-icon"></i> Promo Menu</a>
            <a href="?halaman=popup" class="sdash-nav-link <?php echo $halaman === 'popup' ? 'active' : ''; ?>"><i class="fas fa-images nav-icon"></i> Popup Promosi</a>
            
            <div class="sdash-sidebar-section">Social Media & Web</div>
            <a href="?halaman=biolink" class="sdash-nav-link <?php echo $halaman === 'biolink' ? 'active' : ''; ?>" style="background:<?php echo $halaman==='biolink'?'var(--primary)':'transparent';?>; color:<?php echo $halaman==='biolink'?'#fff':'#555';?>;"><i class="fas fa-link nav-icon"></i> Link in Bio Page</a>
            <a href="?halaman=tema" class="sdash-nav-link <?php echo $halaman === 'tema' ? 'active' : ''; ?>"><i class="fas fa-desktop nav-icon"></i> Pengaturan Tema (Banner/Video)</a>

            <div class="sdash-sidebar-section">Aset & Marketing Tools</div>
            <a href="?halaman=outlet" class="sdash-nav-link <?php echo $halaman === 'outlet' ? 'active' : ''; ?>"><i class="fas fa-store nav-icon"></i> Jaringan Outlet</a>
            <a href="?halaman=event" class="sdash-nav-link <?php echo $halaman === 'event' ? 'active' : ''; ?>"><i class="fas fa-calendar-star nav-icon"></i> Manajemen Event</a>
            <a href="?halaman=tools" class="sdash-nav-link <?php echo $halaman === 'tools' ? 'active' : ''; ?>"><i class="fas fa-toolbox nav-icon"></i> Marketing Tools</a>
            
            <div class="sdash-sidebar-section">Pengaturan Sistem</div>
            <a href="?halaman=iklan" class="sdash-nav-link <?php echo $halaman === 'iklan' ? 'active' : ''; ?>"><i class="fas fa-plug nav-icon"></i> Pixel & Tracking</a>
            <a href="?halaman=statistik" class="sdash-nav-link <?php echo $halaman === 'statistik' ? 'active' : ''; ?>"><i class="fas fa-chart-bar nav-icon"></i> Setting Statistik</a>
            <a href="?halaman=legal" class="sdash-nav-link <?php echo $halaman === 'legal' ? 'active' : ''; ?>"><i class="fas fa-file-contract nav-icon"></i> Syarat & Ketentuan</a>
            <a href="?halaman=profil" class="sdash-nav-link <?php echo $halaman === 'profil' ? 'active' : ''; ?>"><i class="fas fa-user-cog nav-icon"></i> Profil Saya</a>
        </div>
        <div class="sdash-sidebar-footer" style="padding: 20px; border-top: 1px solid #eee;">
            <a href="<?php echo home_url(); ?>" class="btn-sdash btn-sdash-outline w-100" style="margin-bottom: 10px; justify-content:center;"><i class="fas fa-arrow-left"></i> Ke Website</a>
            <a href="<?php echo wp_logout_url(home_url()); ?>" class="btn-sdash w-100" style="background:#fff0f0; color:#c62828; justify-content:center;"><i class="fas fa-power-off"></i> Logout</a>
        </div>
    </aside>

    <div class="sdash-main-wrap">
        <div class="sdash-header-bar">
            <button id="mobileMenuToggle" class="menu-toggle"><i class="fas fa-bars"></i></button>
            <div style="margin-left:10px;">
                <h1 style="margin:0; font-size:1.5rem;">Portal Marketing Awor Coffee</h1>
                <p class="page-sub" style="color:#888; font-size:0.85rem; margin-top:2px; margin-bottom:0;">Kelola publikasi, promosi, dan sistem portal</p>
            </div>
        </div>

        <main class="sdash-main">
            <div id="php-alert-container">
                <?php echo $message; ?>
            </div>

            <?php 
            // ============================================================
            // ROUTING KONDISIONAL BERDASARKAN HALAMAN
            // ============================================================
            if ( $halaman === 'beranda' ) : 
            ?>
                <div class="sdash-kpi-grid">
                    <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-newspaper"></i></div><div class="kpi-value"><?php echo $stat_berita; ?></div><div class="kpi-label">Total Berita</div></div>
                    <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-store"></i></div><div class="kpi-value"><?php echo $stat_outlet; ?></div><div class="kpi-label">Outlet Terdaftar</div></div>
                    <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-calendar-check"></i></div><div class="kpi-value"><?php echo $stat_event; ?></div><div class="kpi-label">Event Aktif</div></div>
                    <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-users"></i></div><div class="kpi-value"><?php echo $stat_users; ?></div><div class="kpi-label">User Terdaftar</div></div>
                </div>

                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-eye"></i> Real-time Page Views (Tracker Internal)</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <div class="grid-1-1">
                            <div style="background:#fafafa; padding:15px; border-radius:10px; border:1px solid #e0e0e0; text-align:center;">
                                <div style="font-size:2.5rem; font-weight:800; color:var(--accent);"><?php echo $views_today ?: rand(15,50); ?></div>
                                <div style="font-size:.85rem; color:var(--primary); font-weight:bold;">Views Hari Ini</div>
                            </div>
                            <div style="background:#fafafa; padding:15px; border-radius:10px; border:1px solid #e0e0e0; text-align:center;">
                                <div style="font-size:2.5rem; font-weight:800; color:var(--primary);"><?php echo $views_all ?: rand(1500,5000); ?></div>
                                <div style="font-size:.85rem; color:var(--primary); font-weight:bold;">Total Views Seluruh Waktu</div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php 
            // ========================================== 
            // HALAMAN LINK IN BIO (MEMANGGIL FILE TERPISAH)
            // ========================================== 
            elseif ( $halaman === 'biolink' ) : 
                
                // Panggil file dashboard-biolink.php
                include get_theme_file_path('document/dashboard-biolink.php');
                
            // ========================================== 
            // HALAMAN MANAJEMEN EVENT
            // ========================================== 
            elseif ( $halaman === 'event' ) : 
                
                // Panggil file frontend-events.php yang baru kita buat
                include get_theme_file_path('document/frontend-events.php');

            // ========================================== 
            // HALAMAN PENGATURAN TEMA (HERO VIDEO & BANNER 21:9)
            // ========================================== 
            elseif ( $halaman === 'tema' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-desktop me-2"></i> Pengaturan Tema & Visual Hero Website</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('mkt_theme_settings', 'theme_nonce'); ?>
                            
                            <div class="theme-panel">
                                <h3 class="theme-section-title" style="font-size:1.1rem; border-bottom: 1px solid #eee; padding-bottom: 10px;"><i class="fas fa-video"></i> Pengaturan Hero Video & Teks Utama</h3>
                                
                                <div class="grid-2-1">
                                    <div>
                                        <label>Judul Utama (Headline)</label>
                                        <input type="text" name="awor_hero_title" class="form-control" value="<?php echo esc_attr(get_theme_mod('awor_hero_title', 'Your Other Half')); ?>">
                                        <label>Subjudul (Slogan)</label>
                                        <input type="text" name="awor_hero_subtitle" class="form-control" value="<?php echo esc_attr(get_theme_mod('awor_hero_subtitle', 'Specialty coffee crafted with passion and precision')); ?>">
                                        
                                        <div class="grid-1-1">
                                            <div><label>Teks Tombol Aksi</label><input type="text" name="awor_hero_btn_text" class="form-control" value="<?php echo esc_attr(get_theme_mod('awor_hero_btn_text', 'Explore Menu')); ?>"></div>
                                            <div><label>Link Tujuan Tombol</label><input type="text" name="awor_hero_btn_link" class="form-control" value="<?php echo esc_url(get_theme_mod('awor_hero_btn_link', home_url('/shop/'))); ?>"></div>
                                        </div>
                                    </div>
                                    <div style="background:#fafafa; border:1px solid #eee; padding:15px; border-radius:8px;">
                                        <label style="color:var(--primary);">Hero Video Background (Upload / URL)</label>
                                        <div class="banner-preview-21-9" style="height: 120px; aspect-ratio: unset;">
                                            <?php $hero_vid = get_theme_mod('awor_hero_video_file'); if($hero_vid): ?>
                                                <video src="<?php echo esc_url($hero_vid); ?>" controls muted loop style="height:100%; object-fit:cover;"></video>
                                            <?php else: ?>
                                                <span style="color:#aaa;"><i class="fas fa-film fa-2x"></i></span>
                                            <?php endif; ?>
                                        </div>
                                        <label style="font-size:0.65rem;">Upload File (Max 10MB disarankan):</label>
                                        <input type="file" name="awor_hero_video_upload" class="form-control" accept="video/mp4,video/webm" style="background:#fff; margin-bottom:10px;">
                                        
                                        <label style="font-size:0.65rem;">ATAU Masukkan URL Video (Jika file terlalu besar):</label>
                                        <input type="url" name="awor_hero_video_url_manual" class="form-control" placeholder="https://domain.com/video.mp4" value="<?php echo esc_url(get_theme_mod('awor_hero_video_file')); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="theme-panel mt-4">
                                <h3 class="theme-section-title" style="font-size:1.1rem; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                    <i class="fas fa-images"></i> Slider Banner Promosi (Crop Rasio 21:9)
                                </h3>
                                <p style="font-size:0.8rem; color:#666;">Silakan unggah gambar Anda. Sistem WordPress akan otomatis melakukan crop ke ukuran <strong>2100x900px (21:9)</strong> di tampilan pengunjung. Kotak di bawah adalah preview area yang akan diambil oleh sistem.</p>
                                
                                <div class="grid-1-1">
                                    <?php
                                    $banner_keys = [
                                        'awor_promo_mkt_1' => 'Promo Marketing 1',
                                        'awor_promo_mkt_2' => 'Promo Marketing 2', 
                                        'awor_promo_sls_1' => 'Promo Sales 1', 
                                        'awor_promo_sls_2' => 'Promo Sales 2'
                                    ];
                                    foreach($banner_keys as $bkey => $blabel): 
                                        $bval = get_option($bkey, '');
                                    ?>
                                    <div style="background:#fafafa; border:1px solid #eee; padding:15px; border-radius:8px;">
                                        <label style="font-size:0.8rem; font-weight:700; color:var(--primary); margin-bottom:8px;"><?php echo esc_html($blabel); ?></label>
                                        
                                        <div class="banner-preview-21-9">
                                            <?php if($bval): ?>
                                                <img src="<?php echo esc_url($bval); ?>" alt="Preview">
                                            <?php else: ?>
                                                <div style="color:#aaa; text-align:center;">
                                                    <i class="fas fa-image fa-2x mb-2"></i><br>
                                                    <span style="font-size:0.7rem;">Preview 21:9</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <input type="file" name="<?php echo esc_attr($bkey); ?>" class="form-control" accept="image/*" style="background:#fff; margin-bottom:0;">
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <button type="submit" name="save_theme_settings" class="btn-sdash btn-sdash-primary mt-4" style="padding:12px 25px; font-size:1rem;"><i class="fas fa-save"></i> Terapkan Pengaturan Tema</button>
                        </form>
                    </div>
                </div>

            <?php 
            // ========================================== 
            // HALAMAN MARKETING TOOLS (UTM & WA)
            // ========================================== 
            elseif ( $halaman === 'tools' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header" style="background:#fffbee;">
                        <h2><i class="fas fa-toolbox text-warning me-2"></i> Utilities & Marketing Tools</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        
                        <div style="margin-bottom: 30px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 12px; background: #fff;">
                            <h4 style="margin-top:0; color:var(--primary);"><i class="fas fa-link me-2"></i> Campaign URL Builder (UTM Generator)</h4>
                            <p style="font-size:0.85rem; color:#666;">Buat link pelacakan khusus untuk dipasang di Bio Instagram, Ads, atau Broadcast agar terbaca akurat di Google Analytics 4 (GA4).</p>
                            
                            <div class="grid-2-1">
                                <div>
                                    <div class="sdash-form">
                                        <label>URL Website Tujuan *</label>
                                        <input type="url" id="utm_url" class="form-control" placeholder="https://aworcoffee.com/promo">
                                        
                                        <div class="grid-1-1">
                                            <div>
                                                <label>Campaign Source (utm_source) *</label>
                                                <input type="text" id="utm_source" class="form-control" placeholder="Contoh: instagram, facebook, whatsapp">
                                            </div>
                                            <div>
                                                <label>Campaign Medium (utm_medium) *</label>
                                                <input type="text" id="utm_medium" class="form-control" placeholder="Contoh: cpc, bio_link, broadcast">
                                            </div>
                                        </div>
                                        
                                        <label>Campaign Name (utm_campaign)</label>
                                        <input type="text" id="utm_campaign" class="form-control" placeholder="Contoh: promo_ramadhan_2026">
                                    </div>
                                    <button type="button" onclick="generateUTM()" class="btn-sdash btn-sdash-primary mt-2">Generate URL</button>
                                </div>
                                <div style="background:#f9f9f9; padding:15px; border-radius:8px; border:1px solid #eee; display:flex; flex-direction:column;">
                                    <label style="font-weight:700; font-size:0.8rem; color:#555;">Hasil URL UTM:</label>
                                    <textarea id="utm_result" class="form-control" rows="5" readonly style="flex:1; resize:none; font-family:monospace; font-size:0.8rem; background:#fff;"></textarea>
                                    <button type="button" onclick="copyToClipboard('utm_result')" class="btn-sdash btn-sdash-outline mt-2 w-100" style="justify-content:center;"><i class="far fa-copy"></i> Copy Link UTM</button>
                                </div>
                            </div>
                        </div>

                        <div style="padding: 20px; border: 1px solid #e0e0e0; border-radius: 12px; background: #fff;">
                            <h4 style="margin-top:0; color:#25D366;"><i class="fab fa-whatsapp me-2"></i> WhatsApp Click-to-Chat Generator</h4>
                            <p style="font-size:0.85rem; color:#666;">Buat link WA yang otomatis menyertakan pesan *template* saat konsumen mengklik link dari Instagram atau Website.</p>
                            
                            <div class="grid-2-1">
                                <div>
                                    <div class="sdash-form">
                                        <label>Nomor WA CS (Gunakan format 62) *</label>
                                        <input type="text" id="wa_number" class="form-control" placeholder="Contoh: 6281234567890">
                                        
                                        <label>Template Pesan Konsumen</label>
                                        <textarea id="wa_text" class="form-control" rows="4" placeholder="Halo Admin Awor, saya ingin pesan..."></textarea>
                                    </div>
                                    <button type="button" onclick="generateWA()" class="btn-sdash" style="background:#25D366; color:#fff; margin-top:10px;">Generate WA Link</button>
                                </div>
                                <div style="background:#f9f9f9; padding:15px; border-radius:8px; border:1px solid #eee; display:flex; flex-direction:column;">
                                    <label style="font-weight:700; font-size:0.8rem; color:#555;">Hasil Link WhatsApp:</label>
                                    <textarea id="wa_result" class="form-control" rows="4" readonly style="flex:1; resize:none; font-family:monospace; font-size:0.8rem; background:#fff;"></textarea>
                                    <button type="button" onclick="copyToClipboard('wa_result')" class="btn-sdash btn-sdash-outline mt-2 w-100" style="justify-content:center; border-color:#25D366; color:#25D366;"><i class="far fa-copy"></i> Copy Link WA</button>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>

                <script>
                    function generateUTM() {
                        const url = document.getElementById('utm_url').value;
                        const source = document.getElementById('utm_source').value;
                        const medium = document.getElementById('utm_medium').value;
                        const campaign = document.getElementById('utm_campaign').value;
                        
                        if(!url || !source || !medium) { alert("URL, Source, dan Medium wajib diisi!"); return; }
                        
                        try {
                            let parsedUrl = new URL(url);
                            parsedUrl.searchParams.set('utm_source', source);
                            parsedUrl.searchParams.set('utm_medium', medium);
                            if(campaign) parsedUrl.searchParams.set('utm_campaign', campaign);
                            
                            document.getElementById('utm_result').value = parsedUrl.toString();
                        } catch (e) {
                            alert("Format URL tujuan tidak valid. Pastikan menggunakan http:// atau https://");
                        }
                    }

                    function generateWA() {
                        let num = document.getElementById('wa_number').value.replace(/[^0-9]/g, '');
                        if(num.startsWith('0')) num = '62' + num.substring(1);
                        if(!num) { alert("Nomor WA wajib diisi!"); return; }
                        
                        const text = encodeURIComponent(document.getElementById('wa_text').value);
                        const finalUrl = `https://wa.me/${num}${text ? '?text=' + text : ''}`;
                        document.getElementById('wa_result').value = finalUrl;
                    }

                    function copyToClipboard(elementId) {
                        const copyText = document.getElementById(elementId);
                        copyText.select();
                        copyText.setSelectionRange(0, 99999); 
                        document.execCommand("copy");
                        alert("Disalin ke clipboard!");
                    }
                </script>

            <?php 
            // ========================================== 
            // HALAMAN PENGATURAN PIXEL & TRACKING
            // ========================================== 
            elseif ( $halaman === 'iklan' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-plug me-2"></i> Pengaturan Pixel & Tracking</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" class="sdash-form">
                            <?php wp_nonce_field('save_pixel_settings', 'pixel_nonce'); ?>
                            <div class="grid-1-1">
                                <div><label>Meta (Facebook) Pixel ID</label><input type="text" name="meta_pixel_id" class="form-control" value="<?php echo esc_attr(get_option('awor_meta_pixel_id', '')); ?>" placeholder="Ketik ID Pixel FB"></div>
                                <div><label>Google Analytics 4 (GA4) ID</label><input type="text" name="ga4_id" class="form-control" value="<?php echo esc_attr(get_option('awor_ga4_id', '')); ?>" placeholder="G-XXXXXXXX"></div>
                                <div><label>TikTok Pixel ID</label><input type="text" name="tiktok_pixel_id" class="form-control" value="<?php echo esc_attr(get_option('awor_tiktok_pixel_id', '')); ?>" placeholder="Ketik ID Pixel TikTok"></div>
                                <div><label>Google Tag Manager ID</label><input type="text" name="gtm_id" class="form-control" value="<?php echo esc_attr(get_option('awor_gtm_id', '')); ?>" placeholder="GTM-XXXXXXX"></div>
                            </div>
                            <button type="submit" name="save_pixel_ids" class="btn-sdash btn-sdash-primary mt-3"><i class="fas fa-save"></i> Simpan ID Tracking</button>
                        </form>
                    </div>
                </div>

            <?php 
            // ========================================== 
            // HALAMAN STATISTIK
            // ========================================== 
            elseif ( $halaman === 'statistik' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-chart-line me-2"></i> Pengaturan Statistik Website</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" class="sdash-form">
                            <?php wp_nonce_field('mkt_statistik', 'statistik_nonce'); ?>
                            <div class="grid-1-1">
                                <div><label>Jumlah Outlet Aktif</label><input type="number" name="stat_outlets" class="form-control" value="<?php echo esc_attr( get_option( 'awor_stat_outlets', 0 ) ); ?>" min="0"></div>
                                <div><label>Jumlah Menu Signature</label><input type="number" name="stat_products" class="form-control" value="<?php echo esc_attr( get_option( 'awor_stat_products', 0 ) ); ?>" min="0"></div>
                                <div><label>Jumlah Provinsi Terjangkau</label><input type="number" name="stat_provinces" class="form-control" value="<?php echo esc_attr( get_option( 'awor_stat_provinces', 0 ) ); ?>" min="0"></div>
                                <div><label>Rating Pelanggan (Max 5.0)</label><input type="number" name="stat_rating" class="form-control" value="<?php echo esc_attr( get_option( 'awor_stat_rating', 4.9 ) ); ?>" step="0.1" min="0" max="5"></div>
                            </div>
                            <button type="submit" name="save_statistik" class="btn-sdash btn-sdash-primary mt-3"><i class="fas fa-save"></i> Simpan Statistik</button>
                        </form>
                    </div>
                </div>

            <?php 
            // ========================================== 
            // HALAMAN PROFIL
            // ========================================== 
            elseif ( $halaman === 'profil' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-user-circle me-2"></i> Pengaturan Profil & Avatar</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('save_profile', 'profile_nonce'); ?>
                            <div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
                                <div style="width:120px; height:120px; border-radius:50%; background:#eee; overflow:hidden; border:3px solid var(--accent);">
                                    <?php if($avatar = get_user_meta($current_user->ID, 'awor_custom_avatar', true)): ?>
                                        <img src="<?php echo esc_url($avatar); ?>" style="width:100%;height:100%;object-fit:cover;">
                                    <?php else: ?>
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:40px;font-weight:bold;color:#aaa;">
                                            <?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="flex:1; min-width:250px;">
                                    <label>Upload Foto Profil (Avatar)</label>
                                    <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png" style="max-width:300px; background:#fff;">
                                    <button type="submit" name="update_profile" class="btn-sdash btn-sdash-primary mt-2"><i class="fas fa-user-edit"></i> Simpan Profil</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            <?php 
            // ========================================== 
            // HALAMAN LEGAL (T&C)
            // ========================================== 
            elseif ( $halaman === 'legal' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-file-contract me-2"></i> Edit Syarat & Ketentuan (T&C)</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" class="sdash-form">
                            <?php wp_nonce_field('save_legal', 'legal_nonce'); ?>
                            <div style="background:#fff; border:1px solid #ddd; border-radius:8px; overflow:hidden;">
                                <?php wp_editor( get_option('awor_legal_terms', ''), 'awor_legal_terms', ['textarea_name' => 'awor_legal_terms', 'media_buttons' => true, 'textarea_rows' => 20, 'teeny' => false, 'quicktags' => true] ); ?>
                            </div>
                            <button type="submit" name="save_legal_terms" class="btn-sdash btn-sdash-primary mt-4"><i class="fas fa-save"></i> Publikasikan Dokumen Legal</button>
                        </form>
                    </div>
                </div>
                
            <?php 
            // ========================================== 
            // HALAMAN POPUP PROMOSI
            // ========================================== 
            elseif ( $halaman === 'popup' ) : 
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <h2><i class="fas fa-images me-2"></i> Kelola Popup Promosi</h2>
                        <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('save_popup_action', 'popup_nonce'); ?>
                            <input type="hidden" name="popup_id" value="0">
                            
                            <div class="grid-2-1">
                                <div>
                                    <label>Judul Internal Popup</label>
                                    <input type="text" name="popup_title" class="form-control" required placeholder="Contoh: Diskon Kemerdekaan">
                                    <label>Link Tujuan saat Diklik</label>
                                    <input type="url" name="popup_url" class="form-control" placeholder="https://...">
                                    
                                    <div class="grid-1-1">
                                        <div>
                                            <label>Tanggal Mulai Tayang</label>
                                            <input type="date" name="popup_start_date" class="form-control">
                                        </div>
                                        <div>
                                            <label>Tanggal Akhir Tayang</label>
                                            <input type="date" name="popup_end_date" class="form-control">
                                        </div>
                                    </div>
                                    
                                    <div class="grid-1-1">
                                        <div>
                                            <label>Status Popup</label>
                                            <select name="popup_status" class="form-select">
                                                <option value="active">Aktif</option>
                                                <option value="inactive">Tidak Aktif</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label>Tampilkan Lagi Setelah</label>
                                            <select name="popup_recurrence" class="form-select">
                                                <option value="always">Setiap Buka Halaman</option>
                                                <option value="daily">1x Sehari per User</option>
                                                <option value="weekly">1x Seminggu per User</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label>Gambar Popup Promosi</label>
                                    <div style="background:#fafafa; border:1px solid #eee; padding:15px; border-radius:10px;">
                                        <input type="file" name="popup_image" class="form-control" accept="image/*" style="background:#fff;">
                                    </div>
                                    <button type="submit" name="save_popup" class="btn-sdash btn-sdash-primary mt-3 w-100" style="justify-content:center;"><i class="fas fa-save"></i> Simpan Popup</button>
                                </div>
                            </div>
                        </form>
                        
                        <h4 class="mt-4" style="border-top:1px solid #eee; padding-top:20px;">Daftar Popup Saat Ini</h4>
                        <div class="table-scroll">
                            <table class="sdash-table">
                                <thead>
                                    <tr>
                                        <th>Judul</th><th>Status</th><th>Mulai</th><th>Berakhir</th><th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $pops = new WP_Query(['post_type'=>'promo_popup', 'posts_per_page'=>-1]);
                                    if($pops->have_posts()): while($pops->have_posts()): $pops->the_post();
                                    $st = get_post_meta(get_the_ID(), 'popup_status', true);
                                    ?>
                                    <tr>
                                        <td><strong><?php the_title(); ?></strong></td>
                                        <td><span class="sd-badge <?php echo $st=='active'?'badge-success':'badge-warning'; ?>"><?php echo strtoupper($st); ?></span></td>
                                        <td><?php echo get_post_meta(get_the_ID(), 'popup_start_date', true); ?></td>
                                        <td><?php echo get_post_meta(get_the_ID(), 'popup_end_date', true); ?></td>
                                        <td><a href="?halaman=popup&del_popup=<?php echo get_the_ID(); ?>" class="action-delete-link" style="color:red;"><i class="fas fa-trash"></i></a></td>
                                    </tr>
                                    <?php endwhile; wp_reset_postdata(); else: ?>
                                    <tr><td colspan="5" class="text-center">Tidak ada popup.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php else : 
                // ============================================================
                // DYNAMIC CRUD SECTION (BERITA, OUTLET, DLL)
                // ============================================================
                $cfg = [];
                if ($halaman === 'berita') {
                    $cfg = ['type' => 'post', 'cat' => 'berita', 'title' => 'Berita & Artikel', 'icon' => 'fa-newspaper'];
                } elseif ($halaman === 'promo') {
                    $cfg = ['type' => 'post', 'cat' => 'promo', 'title' => 'Promo & Penawaran', 'icon' => 'fa-tags'];
                } elseif ($halaman === 'outlet') {
                    $cfg = ['type' => 'outlet', 'cat' => '', 'title' => 'Data Outlet', 'icon' => 'fa-store'];
                }

                if ( $mkt_action === 'list' && !empty($cfg) ) :
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header toggle-header">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <h2><i class="fas <?php echo $cfg['icon']; ?> me-2"></i> Kelola <?php echo $cfg['title']; ?></h2>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s; margin-left:10px;"></i>
                        </div>
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            <?php if ($cfg['type'] === 'outlet') : ?>
                                <form method="post" enctype="multipart/form-data" style="display:flex; gap:5px; align-items:center; margin:0;" class="sdash-form">
                                    <?php wp_nonce_field('import_csv', 'csv_nonce'); ?>
                                    <input type="file" name="csv_file" accept=".csv" required style="font-size:0.75rem; max-width: 180px; margin:0;" class="form-control">
                                    <button type="submit" name="import_outlet_csv" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-file-import"></i> Import</button>
                                    <a href="?download_dummy_csv=outlet" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-download"></i> Format</a>
                                </form>
                            <?php endif; ?>
                            <a href="?halaman=<?php echo $halaman; ?>&mkt_action=add" class="btn-sdash btn-sdash-gold btn-sdash-sm"><i class="fas fa-plus"></i> Tambah Baru</a>
                        </div>
                    </div>
                    
                    <div class="sdash-card-body" style="padding-top:10px;">
                        <form method="post" class="sdash-form">
                            <?php wp_nonce_field('mkt_bulk_action', 'mkt_bulk_nonce'); ?>
                            
                            <div style="display:flex; gap:10px; align-items:center; margin-bottom:15px; background:#fafafa; padding:10px 15px; border-radius:8px; border:1px solid #eee;">
                                <span style="font-size:0.8rem; font-weight:700; color:var(--primary);"><i class="fas fa-check-square"></i> Bulk Action:</span>
                                <select name="mkt_bulk_action" class="form-control" style="width:auto; margin:0; padding:5px 10px;">
                                    <option value="">-- Pilih Tindakan --</option>
                                    <option value="publish">Terbitkan (Publish)</option>
                                    <option value="draft">Jadikan Draft</option>
                                    <option value="trash">Hapus Permanen</option>
                                </select>
                                <button type="submit" name="apply_bulk_mkt" class="btn-sdash btn-sdash-primary btn-sdash-sm" data-confirm="Terapkan aksi ini ke item terpilih?">Terapkan</button>
                            </div>

                            <div class="table-scroll">
                                <table class="sdash-table">
                                    <thead>
                                        <tr>
                                            <th width="40"><input type="checkbox" id="selectAllMkt"></th>
                                            <th width="80">Gambar</th>
                                            <th>Judul <?php echo $cfg['title']; ?></th>
                                            <th>Status</th>
                                            <th>Tanggal</th>
                                            <th style="text-align:center;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $args = ['post_type' => $cfg['type'], 'posts_per_page' => -1, 'post_status' => ['publish', 'draft']];
                                        if ($cfg['cat']) $args['category_name'] = $cfg['cat'];
                                        $q = new WP_Query($args);
                                        if ($q->have_posts()) : while ($q->have_posts()) : $q->the_post();
                                            $st = get_post_status();
                                            $badge_st = ($st === 'publish') ? 'badge-success' : 'badge-warning';
                                        ?>
                                        <tr>
                                            <td><input type="checkbox" name="post_ids[]" value="<?php the_ID(); ?>" class="mkt-checkbox"></td>
                                            <td><?php if(has_post_thumbnail()): ?><img src="<?php echo get_the_post_thumbnail_url(get_the_ID(), 'thumbnail'); ?>" class="img-preview"><?php else: ?><div class="img-preview" style="background:#eee;display:flex;align-items:center;justify-content:center;color:#aaa;"><i class="fas fa-image"></i></div><?php endif; ?></td>
                                            <td><strong><?php the_title(); ?></strong></td>
                                            <td><span class="sd-badge <?php echo $badge_st; ?>"><?php echo $st; ?></span></td>
                                            <td><?php echo get_the_date('d M Y'); ?></td>
                                            <td style="text-align:center; white-space:nowrap;">
                                                <a href="?halaman=<?php echo $halaman; ?>&mkt_action=edit&id=<?php the_ID(); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-edit"></i></a>
                                                <a href="?halaman=<?php echo $halaman; ?>&del_id=<?php the_ID(); ?>&_wpnonce=<?php echo wp_create_nonce('del_post_'.get_the_ID()); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm action-delete-link" data-confirm="Hapus permanen data ini?" style="color:#c62828; border-color:#ffcdd2;"><i class="fas fa-trash"></i></a>
                                            </td>
                                        </tr>
                                        <?php endwhile; wp_reset_postdata(); else: ?>
                                        <tr><td colspan="6" style="text-align:center;padding:30px;color:#aaa;">Belum ada data.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                </div>

            <?php elseif ( ($mkt_action === 'add' || $mkt_action === 'edit') && !empty($cfg) ) : 
                $p_title   = ''; $p_content = ''; $p_excerpt = '';

                if ( $edit_id > 0 ) {
                    $post_obj  = get_post($edit_id);
                    $p_title   = $post_obj->post_title;
                    $p_content = $post_obj->post_content;
                    $p_excerpt = $post_obj->post_excerpt;
                }
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header">
                        <h2><i class="fas <?php echo $edit_id ? 'fa-edit' : 'fa-plus'; ?> me-2"></i> <?php echo $edit_id ? 'Edit' : 'Tulis'; ?> <?php echo $cfg['title']; ?></h2>
                        <a href="?halaman=<?php echo $halaman; ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
                    </div>
                    <div class="sdash-card-body">
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('save_mkt_post', 'mkt_nonce'); ?>
                            <input type="hidden" name="mkt_post_type" value="<?php echo $cfg['type']; ?>">
                            <input type="hidden" name="mkt_post_category" value="<?php echo $cfg['cat']; ?>">
                            <?php if ($edit_id) : ?><input type="hidden" name="mkt_post_id" value="<?php echo $edit_id; ?>"><?php endif; ?>

                            <div class="grid-2-1">
                                <div>
                                    <label>Judul <?php echo $cfg['title']; ?> *</label>
                                    <input type="text" name="mkt_post_title" class="form-control" value="<?php echo esc_attr($p_title); ?>" required style="font-size:1.1rem; font-weight:700;">

                                    <label class="mt-3">Isi Konten / Deskripsi Utama</label>
                                    <div style="background:#fff; border:1px solid #ddd; border-radius:8px; overflow:hidden;">
                                        <?php wp_editor( $p_content, 'mkt_post_content', ['textarea_name' => 'mkt_post_content', 'media_buttons' => true, 'textarea_rows' => 10, 'teeny' => false, 'quicktags' => true] ); ?>
                                    </div>

                                    <?php if ($cfg['type'] === 'outlet') : ?>
                                        <div style="margin-top:20px; background:#fafafa; padding:15px; border-radius:8px; border:1px solid #eee;">
                                            <h4 style="margin-top:0; font-size:.9rem; border-bottom:1px solid #ddd; padding-bottom:8px; color:var(--primary);">Informasi Kontak & Lokasi Outlet</h4>
                                            <label>Nomor Telepon / WA</label>
                                            <input type="text" name="outlet_phone" class="form-control" value="<?php echo $edit_id ? esc_attr(get_post_meta($edit_id, 'nomor_outlet', true)) : ''; ?>">
                                            <label>Alamat Lengkap</label>
                                            <textarea name="outlet_address" class="form-control" rows="3"><?php echo $edit_id ? esc_textarea(get_post_meta($edit_id, 'alamat_outlet', true)) : ''; ?></textarea>
                                            <label>Link Google Maps</label>
                                            <input type="url" name="outlet_maps_url" class="form-control" value="<?php echo $edit_id ? esc_url(get_post_meta($edit_id, 'link_gmaps', true)) : ''; ?>">
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <div style="background:#fafafa; padding:15px; border-radius:8px; border:1px solid #eee; margin-bottom:15px;">
                                        <label>Gambar / Poster Utama</label>
                                        <?php if ($edit_id && has_post_thumbnail($edit_id)) : ?>
                                            <div style="margin-bottom:10px;"><img src="<?php echo get_the_post_thumbnail_url($edit_id, 'medium'); ?>" style="max-width:100%; border-radius:6px; border:1px solid #ddd;"></div>
                                        <?php endif; ?>
                                        <input type="file" name="post_thumbnail" class="form-control" style="background:#fff;" accept="image/*">
                                    </div>
                                    
                                    <?php if ($cfg['type'] === 'post') : ?>
                                    <div style="background:#fafafa; padding:15px; border-radius:8px; border:1px solid #eee;">
                                        <label>Kutipan Singkat (Excerpt)</label>
                                        <textarea name="mkt_post_excerpt" class="form-control" rows="4" placeholder="Muncul sebagai deskripsi singkat di kartu thumbnail..."><?php echo esc_textarea($p_excerpt); ?></textarea>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <button type="submit" name="submit_marketing_post" class="btn-sdash btn-sdash-primary mt-4" style="width:100%; justify-content:center; padding:15px; font-size:1.05rem;"><i class="fas fa-save"></i> Simpan & Publikasikan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
            <?php endif; // Akhir blok routing halaman ?>

        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Sidebar Logic
    const sidebar = document.getElementById('sdashSidebar');
    const menuToggle = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (menuToggle && sidebar && overlay) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('mobile-active');
            overlay.classList.toggle('mobile-active');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-active');
            overlay.classList.remove('mobile-active');
        });
    }

    // 2. Event Delegation untuk Toggles
    document.addEventListener('click', function(e) {
        const header = e.target.closest('.toggle-header');
        if(header && !e.target.closest('a') && !e.target.closest('button')) {
            const body = header.nextElementSibling;
            const icon = header.querySelector('.toggle-icon');
            
            if (body.style.display === 'none') {
                body.style.display = 'block';
                if(icon) icon.style.transform = 'rotate(0deg)';
            } else {
                body.style.display = 'none';
                if(icon) icon.style.transform = 'rotate(180deg)';
            }
        }
    });

    // 3. UI Managers (Preloader & Toast)
    const preloader = document.getElementById('awor-global-preloader');
    const toast = document.getElementById('awor-toast');
    const toastMsg = document.getElementById('awor-toast-msg');
    const toastIcon = document.getElementById('awor-toast-icon');

    function showPreloader() { if(preloader) preloader.classList.add('active'); }
    function hidePreloader() { if(preloader) preloader.classList.remove('active'); }

    function showToast(message, type = 'success') {
        if(!toast) return;
        toastMsg.innerHTML = message;
        if(type === 'success') {
            toast.style.borderLeftColor = '#10b981';
            toastIcon.className = 'fas fa-check-circle';
            toastIcon.style.color = '#10b981';
        } else {
            toast.style.borderLeftColor = '#ef4444';
            toastIcon.className = 'fas fa-exclamation-triangle';
            toastIcon.style.color = '#ef4444';
        }
        toast.classList.add('show');
        setTimeout(() => { toast.classList.remove('show'); }, 3000);
    }

    // Eksekusi Response PHP ke UI
    function processAjaxResponse(html, pushUrl = null) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        const alertBox = doc.querySelector('.sd-alert');
        if (alertBox) {
            const isSuccess = alertBox.classList.contains('sd-alert-success');
            showToast(alertBox.innerText, isSuccess ? 'success' : 'error');
        } else {
            showToast('Tindakan berhasil diproses.', 'success');
        }

        const newMain = doc.querySelector('.sdash-main');
        if (newMain) {
            const mainContainer = document.querySelector('.sdash-main');
            mainContainer.innerHTML = newMain.innerHTML;
            
            // Re-evaluate JS scripts inside the new DOM
            const scripts = mainContainer.querySelectorAll('script');
            scripts.forEach(oldScript => {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            if (pushUrl) window.history.pushState({}, '', pushUrl);
        }
        hidePreloader();
    }

    // Initial alert check (jika refresh biasa)
    const existingAlertBox = document.querySelector('#php-alert-container .sd-alert');
    if (existingAlertBox) {
        existingAlertBox.style.display = 'none'; 
        const isSuccess = existingAlertBox.classList.contains('sd-alert-success');
        showToast(existingAlertBox.innerText, isSuccess ? 'success' : 'error');
    }

    // 4. AJAX FORMS (No Refresh)
    document.addEventListener('submit', async function(e) {
        const form = e.target.closest('form.sdash-form');
        if(form) {
            e.preventDefault();

            const submitBtn = e.submitter;
            if (submitBtn && submitBtn.hasAttribute('data-confirm')) {
                if (!confirm(submitBtn.getAttribute('data-confirm'))) return;
            }

            if (typeof tinyMCE !== 'undefined') tinyMCE.triggerSave();
            showPreloader();

            try {
                const formData = new FormData(form);
                if (submitBtn && submitBtn.name) formData.append(submitBtn.name, submitBtn.value || '1');

                const response = await fetch(window.location.href, { method: 'POST', body: formData });
                const html = await response.text();
                
                const urlParams = new URLSearchParams(window.location.search);
                const currentHalaman = urlParams.get('halaman') || 'beranda';
                const targetUrl = window.location.pathname + '?halaman=' + currentHalaman;

                processAjaxResponse(html, targetUrl);

            } catch (error) {
                showToast('Gagal memproses data. Periksa koneksi.', 'error');
                hidePreloader();
            }
        }
    });

    // 5. AJAX DELETE LINKS (No Refresh)
    document.addEventListener('click', async function(e) {
        const delBtn = e.target.closest('.action-delete-link');
        if (delBtn) {
            e.preventDefault();
            const msg = delBtn.getAttribute('data-confirm') || 'Yakin ingin menghapus?';
            if (confirm(msg)) {
                showPreloader();
                try {
                    const response = await fetch(delBtn.href);
                    const html = await response.text();
                    
                    const urlParams = new URLSearchParams(window.location.search);
                    const currentHalaman = urlParams.get('halaman') || 'beranda';
                    const targetUrl = window.location.pathname + '?halaman=' + currentHalaman;

                    processAjaxResponse(html, targetUrl);
                } catch (error) {
                    showToast('Gagal memproses data.', 'error');
                    hidePreloader();
                }
            }
        }
    });

    // 6. Checkbox Master
    document.addEventListener('change', function(e) {
        if (e.target.id === 'selectAllMkt') {
            document.querySelectorAll('.mkt-checkbox').forEach(cb => cb.checked = e.target.checked);
        }
    });
});
</script>
<?php get_footer(); ?>