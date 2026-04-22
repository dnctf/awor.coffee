<?php
/**
 * Template Name: Awor Bio Link (Frontend Khusus)
 * Deskripsi: Halaman depan untuk Link in Bio, tersinkronisasi Penuh dengan Dashboard Marketing Awor.
 */

// ============================================================
// 1. MENGAMBIL DATA GLOBAL DARI DATABASE (DASHBOARD MARKETING)
// ============================================================
$bio_name      = get_option('awor_bio_name', get_bloginfo('name'));
$bio_desc      = get_option('awor_bio_desc', 'Katalog & Info Terbaru');
$bg_type       = get_option('awor_bio_bg_type', 'solid');
$bg_color      = get_option('awor_bio_bg_color', '#1a1a2e');
$bg_image      = get_option('awor_bio_bg_image_url', '');
$profile_img   = get_option('awor_bio_profile_img', '');

// Opsi Visual Baru
$profile_shape = get_option('awor_bio_profile_shape', 'circle'); // circle, rounded, square
$bio_layout    = get_option('awor_bio_layout', 'list'); // list, bento, small

// Opsi Social Link
$soc_ig  = get_option('awor_bio_soc_ig', '');
$soc_wa  = get_option('awor_bio_soc_wa', '');
$soc_tt  = get_option('awor_bio_soc_tt', '');
$soc_web = get_option('awor_bio_soc_web', '');

// Token IG & API URL
$ig_token = get_option('awor_ig_access_token', '');
$api_ig_url = home_url('/?awor_api=ig_feed'); // Endpoint bawaan dari Dashboard Marketing

// Jika kosong, gunakan inisial huruf pertama sebagai fallback
if (empty($profile_img)) {
    $profile_img = 'https://ui-avatars.com/api/?name=' . urlencode($bio_name) . '&background=random&color=fff&size=150';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo esc_html($bio_name); ?> - Link in Bio</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            /* Menentukan warna teks berdasarkan tipe background agar selalu kontras */
            --primary-text: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? '#ffffff' : '#2a2a2a'; ?>;
            --muted-text: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? 'rgba(255, 255, 255, 0.75)' : 'rgba(0, 0, 0, 0.6)'; ?>;
            
            /* Warna Kartu (Card) dengan efek FROSTED GLASS (Glassmorphism) */
            --glass-bg: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? 'rgba(255, 255, 255, 0.1)' : 'rgba(255, 255, 255, 0.4)'; ?>;
            --glass-border: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? 'rgba(255, 255, 255, 0.15)' : 'rgba(0, 0, 0, 0.05)'; ?>;
            --glass-hover: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? 'rgba(255, 255, 255, 0.2)' : 'rgba(255, 255, 255, 0.7)'; ?>;
            --glass-shadow: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? '0 8px 32px 0 rgba(0, 0, 0, 0.3)' : '0 8px 32px 0 rgba(31, 38, 135, 0.15)'; ?>;
            
            --trans: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; -webkit-tap-highlight-color: transparent; }

        body {
            color: var(--primary-text);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            position: relative;
            
            <?php if ($bg_type === 'image' && !empty($bg_image)) : ?>
                background-image: url('<?php echo esc_url($bg_image); ?>');
                background-size: cover;
                background-position: center;
                background-attachment: fixed;
            <?php else : ?>
                background-color: <?php echo esc_attr($bg_color); ?>;
            <?php endif; ?>
        }

        /* Overlay gelap/terang hanya jika pakai background gambar */
        <?php if ($bg_type === 'image') : ?>
        .bg-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.7) 100%);
            z-index: 1; pointer-events: none;
        }
        <?php endif; ?>

        .bio-container {
            width: 100%; max-width: 480px; padding: 50px 25px;
            position: relative; z-index: 2;
            display: flex; flex-direction: column; align-items: center;
            animation: fadeIn 0.8s ease-out forwards;
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        /* --- Header Profil --- */
        .profile-wrapper { position: relative; margin-bottom: 20px; }
        
        .profile-img {
            width: 110px; height: 110px; object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.3);
            box-shadow: var(--glass-shadow);
            padding: 4px; background: var(--glass-bg);
            backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        }
        .shape-circle { border-radius: 50%; }
        .shape-rounded { border-radius: 24px; }
        .shape-square { border-radius: 8px; }

        .verified-badge {
            position: absolute; bottom: 5px; right: 5px;
            background: #1DA1F2; color: white; border-radius: 50%;
            width: 24px; height: 24px; display: flex; justify-content: center; align-items: center;
            font-size: 12px; border: 2px solid #fff;
        }

        .bio-title { font-size: 1.4rem; font-weight: 700; margin-bottom: 8px; text-align: center; <?php if($bg_type==='image') echo 'text-shadow: 0 2px 10px rgba(0,0,0,0.5);'; ?> }
        .bio-desc { font-size: 0.95rem; color: var(--muted-text); text-align: center; margin-bottom: 35px; line-height: 1.5; <?php if($bg_type==='image') echo 'text-shadow: 0 1px 5px rgba(0,0,0,0.5);'; ?> }

        /* --- Layout Control --- */
        .links-wrapper { width: 100%; display: grid; gap: 16px; }
        
        /* Layout: List Standar */
        .layout-list { grid-template-columns: 1fr; }
        
        /* Layout: Bento Box (2 Kolom rata) */
        .layout-bento { grid-template-columns: 1fr 1fr; }
        .layout-bento .link-card { flex-direction: column; text-align: center; padding: 20px 15px; border-radius: 24px; }
        .layout-bento .link-thumbnail, .layout-bento .link-icon-placeholder { margin: 0 0 15px 0; width: 60px; height: 60px; border-radius: 50%; }
        .layout-bento .link-action { display: none; } 
        .layout-bento .link-subtitle { display: none; } 
        
        /* Layout: Small Grid (3 Kolom Icon Saja) */
        .layout-small { grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .layout-small .link-card { flex-direction: column; text-align: center; padding: 15px 10px; border-radius: 18px; }
        .layout-small .link-thumbnail, .layout-small .link-icon-placeholder { margin: 0 0 10px 0; width: 45px; height: 45px; }
        .layout-small .link-title { font-size: 0.75rem; white-space: normal; overflow: visible; line-height: 1.2; }
        .layout-small .link-subtitle, .layout-small .link-action { display: none; }

        /* --- Link Card Base (FROSTED GLASS EFFECT) --- */
        .link-card {
            display: flex; align-items: center;
            background: var(--glass-bg); 
            border: 1px solid var(--glass-border);
            border-top: 1px solid rgba(255,255,255,0.3); /* Pantulan cahaya di ujung atas */
            border-left: 1px solid rgba(255,255,255,0.3); /* Pantulan cahaya di ujung kiri */
            border-radius: 20px; padding: 12px 16px;
            text-decoration: none; color: var(--primary-text);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            transition: var(--trans);
            box-shadow: var(--glass-shadow); 
            cursor: pointer; overflow: hidden;
            position: relative;
        }
        
        /* Efek kilauan kaca halus saat hover */
        .link-card::before {
            content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.15) 50%, rgba(255,255,255,0) 100%);
            transform: skewX(-20deg); transition: 0.5s; z-index: 1; pointer-events: none;
        }
        .link-card:hover::before { left: 150%; }
        
        .link-card:hover { transform: translateY(-4px) scale(1.02); background: var(--glass-hover); border-color: rgba(255, 255, 255, 0.5); }
        .link-card:active { transform: scale(0.98); }

        .link-thumbnail { width: 55px; height: 55px; border-radius: 14px; object-fit: cover; margin-right: 16px; flex-shrink: 0; background: rgba(255,255,255,0.1); position: relative; z-index: 2; }
        .link-icon-placeholder { width: 55px; height: 55px; border-radius: 14px; margin-right: 16px; flex-shrink: 0; background: rgba(255,255,255,0.15); display: flex; justify-content: center; align-items: center; font-size: 24px; color: var(--primary-text); opacity: 0.9; position: relative; z-index: 2; }

        .link-content { flex-grow: 1; display: flex; flex-direction: column; justify-content: center; overflow: hidden; text-align: left; position: relative; z-index: 2; }
        .link-title { font-size: 1.05rem; font-weight: 600; margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .link-subtitle { font-size: 0.8rem; color: var(--muted-text); font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .link-action { font-size: 0.8rem; font-weight: 600; background: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? 'rgba(255,255,255,0.9)' : 'rgba(0,0,0,0.8)'; ?>; color: <?php echo ($bg_type === 'image' || hexdec(substr($bg_color,1,2)) < 128) ? '#000000' : '#ffffff'; ?>; padding: 8px 16px; border-radius: 30px; margin-left: 10px; flex-shrink: 0; transition: background 0.3s; position: relative; z-index: 2; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        /* Modifikasi Tampilan Tipe Khusus */
        .type-product .link-action { background: #f59e0b; color: white; }
        .type-pdf .link-action { background: #ef4444; color: white; }
        .type-video .link-action { background: #ff0000; color: white; }
        
        .type-text { flex-direction: column; text-align: center; padding: 20px; align-items: center; background: var(--glass-bg); border: 1px solid var(--glass-border); cursor: default; }
        .type-text:hover { transform: none; background: var(--glass-bg); }
        .type-text::before { display: none; }
        .type-text .link-title { font-size: 1.2rem; margin-bottom: 10px; white-space: normal; }
        .type-text .text-content { font-size: 0.9rem; color: var(--muted-text); line-height: 1.6; }

        /* --- Sistem Folder (Nested Glass) --- */
        .folder-wrapper {
            background: rgba(255,255,255,0.03); /* Dasar transparan */
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--glass-border);
            box-shadow: var(--glass-shadow);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            margin-bottom: 16px;
        }
        .folder-card { border: none; background: var(--glass-bg); border-radius: 0; margin-bottom: 0; box-shadow:none; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .folder-card:hover { transform:none; background: var(--glass-hover); border-color:transparent; box-shadow:none; }
        
        .folder-content { max-height: 0; overflow: hidden; transition: max-height 0.4s ease-out; background: rgba(0,0,0,0.15); }
        .folder-content.open { max-height: 2000px; padding: 15px; }
        
        .folder-content .link-card { 
            margin-bottom: 12px; border-radius: 16px; padding: 10px 12px; 
            background: rgba(255,255,255,0.08); /* Sedikit lebih transparan dari induk */
            border-top: 1px solid rgba(255,255,255,0.2); 
            border-left: 1px solid rgba(255,255,255,0.2); 
        }
        .folder-content .link-card:last-child { margin-bottom: 0; }
        .folder-content .link-thumbnail, .folder-content .link-icon-placeholder { width: 45px; height: 45px; margin-right: 12px; font-size:18px;}
        .folder-content .link-title { font-size: 0.95rem; }
        .folder-content .link-action { display:none; } /* Sembunyikan button di dalam folder agar rapi */

        /* --- Instagram Feed Widget --- */
        .ig-widget { width: 100%; margin-top: 40px; }
        .ig-title { font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: var(--muted-text); margin-bottom: 15px; text-align: center; }
        .ig-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .ig-item { aspect-ratio: 1/1; background: var(--card-bg); border-radius: 12px; overflow: hidden; display: block; position: relative; transition: var(--trans); border: 1px solid var(--glass-border); }
        .ig-item img { width: 100%; height: 100%; object-fit: cover; transition: 0.3s; }
        .ig-item:hover { transform: scale(1.05); z-index: 5; box-shadow: 0 10px 20px rgba(0,0,0,0.3); }
        .ig-item:hover img { transform: scale(1.1); }

        /* --- Footer & Socials --- */
        .social-row { display: flex; gap: 20px; margin-top: 45px; margin-bottom: 20px; justify-content: center; }
        .social-icon { color: var(--primary-text); font-size: 1.8rem; text-decoration: none; opacity: 0.7; transition: var(--trans); <?php if($bg_type==='image') echo 'text-shadow: 0 2px 10px rgba(0,0,0,0.5);'; ?> }
        .social-icon:hover { opacity: 1; transform: translateY(-3px) scale(1.1); }

        .watermark { font-size: 0.75rem; color: var(--muted-text); margin-top: 30px; text-decoration: none; text-align: center; width: 100%; display: block; padding-bottom: 30px;}
        .watermark strong { color: var(--primary-text); font-weight: 700; }

    </style>
</head>
<body>

    <?php if ($bg_type === 'image') : ?><div class="bg-overlay"></div><?php endif; ?>

    <div class="bio-container">
        
        <div class="profile-wrapper">
            <img src="<?php echo esc_url($profile_img); ?>" alt="<?php echo esc_attr($bio_name); ?>" class="profile-img shape-<?php echo esc_attr($profile_shape); ?>">
            <div class="verified-badge"><i class="fas fa-check"></i></div>
        </div>

        <h1 class="bio-title"><?php echo esc_html($bio_name); ?></h1>
        <p class="bio-desc"><?php echo nl2br(esc_html($bio_desc)); ?></p>

        <div class="links-wrapper layout-<?php echo esc_attr($bio_layout); ?>">
            <?php
            // Kumpulkan semua Parent Links (yang post_parent nya 0)
            $parents_query = new WP_Query([
                'post_type'      => 'bio_links',
                'post_parent'    => 0,
                'posts_per_page' => -1,
                'orderby'        => 'menu_order', 
                'order'          => 'ASC',
                'post_status'    => 'publish'
            ]);

            if ($parents_query->have_posts()) :
                while ($parents_query->have_posts()) : $parents_query->the_post();
                    
                    $post_id   = get_the_ID();
                    $title     = get_the_title();
                    $subtitle  = get_post_meta($post_id, 'link_subtitle', true);
                    $action    = get_post_meta($post_id, 'link_action', true);
                    $type      = get_post_meta($post_id, 'link_type', true) ?: 'url';
                    $url       = get_post_meta($post_id, 'link_url', true) ?: '#';
                    
                    $has_thumb = has_post_thumbnail($post_id);
                    $thumb_url = $has_thumb ? get_the_post_thumbnail_url($post_id, 'thumbnail') : '';

                    // Mapping Icon berdasarkan tipe
                    $icon_class = 'fa-link';
                    if ($type === 'video') $icon_class = 'fa-play';
                    if ($type === 'pdf') $icon_class = 'fa-file-pdf';
                    if ($type === 'folder') $icon_class = 'fa-folder';
                    if ($type === 'contact') {
                        $c_type = get_post_meta($post_id, 'link_contact_type', true);
                        if($c_type === 'whatsapp') $icon_class = 'fab fa-whatsapp';
                        elseif($c_type === 'email') $icon_class = 'fas fa-envelope';
                        else $icon_class = 'fas fa-phone';
                    }
                    if ($type === 'product') $icon_class = 'fa-shopping-bag';
                    if ($type === 'location') $icon_class = 'fa-map-marker-alt';
                    if ($type === 'event') $icon_class = 'fa-calendar-alt';
                    
                    // Fallback cek string URL untuk icon sosmed otomatis jika tipenya "social" atau "url"
                    if($type === 'social' || $type === 'url') {
                        if (strpos($url, 'instagram.com') !== false) $icon_class = 'fab fa-instagram';
                        if (strpos($url, 'tiktok.com') !== false) $icon_class = 'fab fa-tiktok';
                        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) $icon_class = 'fab fa-youtube';
                        if (strpos($url, 'shopee.') !== false) $icon_class = 'fas fa-shopping-cart';
                        if (strpos($url, 'tokopedia.com') !== false) $icon_class = 'fas fa-store';
                    }
                    
                    // JIKA TIPE = FOLDER (NESTED LINK)
                    if ( $type === 'folder' ) :
                        // Ambil sub-links yang parent-nya adalah Folder ini
                        $child_query = new WP_Query([
                            'post_type' => 'bio_links', 'post_parent' => $post_id, 'posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC'
                        ]);
            ?>
                        <div class="folder-wrapper" style="<?php if($bio_layout!=='list') echo 'grid-column: 1 / -1;'; ?>">
                            <div class="link-card folder-card type-folder mkt-track" data-folder-id="<?php echo $post_id; ?>" data-title="<?php echo esc_attr($title); ?>">
                                <?php if ($has_thumb) : ?>
                                    <img src="<?php echo esc_url($thumb_url); ?>" class="link-thumbnail">
                                <?php else : ?>
                                    <div class="link-icon-placeholder"><i class="fas <?php echo $icon_class; ?>"></i></div>
                                <?php endif; ?>
                                <div class="link-content">
                                    <div class="link-title"><?php echo esc_html($title); ?></div>
                                    <?php if (!empty($subtitle)) : ?><div class="link-subtitle"><?php echo esc_html($subtitle); ?></div><?php endif; ?>
                                </div>
                                <div class="link-action"><i class="fas fa-chevron-down"></i></div>
                            </div>
                            
                            <div class="folder-content" id="folder-<?php echo $post_id; ?>">
                                <?php 
                                if ($child_query->have_posts()) : while ($child_query->have_posts()) : $child_query->the_post(); 
                                    $c_id = get_the_ID(); 
                                    $c_type = get_post_meta($c_id, 'link_type', true) ?: 'url';
                                    $c_url = get_post_meta($c_id, 'link_url', true) ?: '#';
                                    
                                    $c_icon = 'fa-link';
                                    if ($c_type === 'video') $c_icon = 'fa-play';
                                    if ($c_type === 'pdf') $c_icon = 'fa-file-pdf';
                                    if ($c_type === 'product') $c_icon = 'fa-shopping-bag';
                                    if ($c_type === 'contact') $c_icon = 'fa-address-book';
                                ?>
                                    <a href="<?php echo esc_url($c_url); ?>" class="link-card type-<?php echo esc_attr($c_type); ?> mkt-track" target="_blank" data-title="<?php echo esc_attr(get_the_title()); ?>">
                                        <?php if(has_post_thumbnail($c_id)): ?>
                                            <img src="<?php echo esc_url(get_the_post_thumbnail_url($c_id, 'thumbnail')); ?>" class="link-thumbnail">
                                        <?php else: ?>
                                            <div class="link-icon-placeholder"><i class="fas <?php echo $c_icon; ?>"></i></div>
                                        <?php endif; ?>
                                        <div class="link-content">
                                            <div class="link-title"><?php the_title(); ?></div>
                                            <div class="link-subtitle"><?php echo esc_html(get_post_meta($c_id, 'link_subtitle', true)); ?></div>
                                        </div>
                                    </a>
                                <?php endwhile; wp_reset_postdata(); else: ?>
                                    <div style="font-size:0.8rem; color:var(--muted-text); text-align:center; padding:10px;">Folder ini kosong.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    
            <?php   
                    // JIKA TIPE = TEXT BLOCK (Bukan tombol link)
                    elseif ( $type === 'text' ) :
                        $text_content = get_post_meta($post_id, 'link_text_content', true);
            ?>
                        <div class="link-card type-text" style="<?php if($bio_layout!=='list') echo 'grid-column: 1 / -1;'; ?>">
                            <div class="link-title"><?php echo esc_html($title); ?></div>
                            <div class="text-content"><?php echo wp_kses_post($text_content); ?></div>
                        </div>

            <?php   
                    // JIKA TIPE = STANDAR (URL, PDF, PRODUCT, CONTACT, DLL)
                    else: 
            ?>
                        <a href="<?php echo esc_url($url); ?>" class="link-card type-<?php echo esc_attr($type); ?> mkt-track" target="_blank" data-title="<?php echo esc_attr($title); ?>">
                            <?php if ($has_thumb) : ?>
                                <img src="<?php echo esc_url($thumb_url); ?>" class="link-thumbnail">
                            <?php else : ?>
                                <div class="link-icon-placeholder"><i class="fas <?php echo $icon_class; ?>"></i></div>
                            <?php endif; ?>

                            <div class="link-content">
                                <div class="link-title"><?php echo esc_html($title); ?></div>
                                
                                <?php if ($type === 'product' && get_post_meta($post_id, 'link_price', true)): ?>
                                    <div class="link-subtitle" style="color:#f59e0b; font-weight:700;">Rp <?php echo esc_html(get_post_meta($post_id, 'link_price', true)); ?></div>
                                <?php elseif (!empty($subtitle)): ?>
                                    <div class="link-subtitle"><?php echo esc_html($subtitle); ?></div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($action)) : ?>
                                <div class="link-action"><?php echo esc_html($action); ?></div>
                            <?php elseif ($bio_layout === 'list') : ?>
                                <div class="link-action" style="padding: 8px 12px; background: rgba(255,255,255,0.2);"><i class="fas fa-chevron-right"></i></div>
                            <?php endif; ?>
                        </a>
            <?php
                    endif; // Akhir blok tipe khusus
                endwhile; wp_reset_postdata();
            else :
            ?>
                <div style="grid-column: 1 / -1; text-align:center; padding: 20px; color: var(--muted-text); font-size:0.9rem; background: var(--card-bg); border-radius:15px; border:1px dashed var(--card-border);">
                    Belum ada tautan. Silakan atur di Dashboard Admin.
                </div>
            <?php endif; ?>
        </div> <?php if(!empty($ig_token)): ?>
            <div class="ig-widget">
                <div class="ig-title"><i class="fab fa-instagram"></i> Postingan Terbaru</div>
                <div class="ig-grid" id="ig-feed-container">
                    <div class="ig-item" style="animation: pulse 1.5s infinite; background: rgba(255,255,255,0.2);"></div>
                    <div class="ig-item" style="animation: pulse 1.5s infinite; background: rgba(255,255,255,0.2);"></div>
                    <div class="ig-item" style="animation: pulse 1.5s infinite; background: rgba(255,255,255,0.2);"></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="social-row">
            <?php if($soc_ig): ?><a href="<?php echo esc_url($soc_ig); ?>" target="_blank" class="social-icon"><i class="fab fa-instagram"></i></a><?php endif; ?>
            <?php if($soc_tt): ?><a href="<?php echo esc_url($soc_tt); ?>" target="_blank" class="social-icon"><i class="fab fa-tiktok"></i></a><?php endif; ?>
            <?php if($soc_wa): ?><a href="<?php echo esc_url($soc_wa); ?>" target="_blank" class="social-icon"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
            <?php if($soc_web): ?><a href="<?php echo esc_url($soc_web); ?>" target="_blank" class="social-icon"><i class="fas fa-globe"></i></a><?php endif; ?>
        </div>

        <a href="<?php echo home_url(); ?>" class="watermark">Powered by <strong>Awor Coffee</strong></a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            // 1. Animasi Masuk Link Card (Staggered FadeIn)
            const cards = document.querySelectorAll('.links-wrapper > a, .folder-wrapper, .type-text');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1)';
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0) scale(1)';
                }, 100 + (index * 100)); 
            });

            // 2. Logika Folder Accordion
            document.querySelectorAll('.folder-card').forEach(folder => {
                folder.addEventListener('click', function(e) {
                    e.preventDefault();
                    const folderId = this.getAttribute('data-folder-id');
                    const content = document.getElementById('folder-' + folderId);
                    const icon = this.querySelector('.link-action i');
                    
                    if(content.classList.contains('open')) {
                        // Tutup
                        content.classList.remove('open');
                        icon.style.transform = 'rotate(0deg)';
                    } else {
                        // Tutup folder lain yang terbuka agar rapi
                        document.querySelectorAll('.folder-content').forEach(c => c.classList.remove('open'));
                        document.querySelectorAll('.folder-card .link-action i').forEach(i => i.style.transform = 'rotate(0deg)');

                        // Buka
                        content.classList.add('open');
                        icon.style.transform = 'rotate(180deg)';
                        icon.style.transition = 'transform 0.3s';
                    }
                });
            });

            // 3. Auto Fetch API Instagram
            <?php if(!empty($ig_token)): ?>
            fetch('<?php echo $api_ig_url; ?>')
                .then(res => res.json())
                .then(response => {
                    const container = document.getElementById('ig-feed-container');
                    if(response.success && response.data.length > 0) {
                        let html = '';
                        // Ambil max 6 postingan
                        response.data.slice(0, 6).forEach(item => {
                            // Cek apakah video (ambil thumbnail) atau gambar biasa
                            let imgUrl = (item.media_type === 'VIDEO') ? item.thumbnail_url : item.media_url;
                            html += `<a href="${item.permalink}" target="_blank" class="ig-item"><img src="${imgUrl}" alt="IG Post"></a>`;
                        });
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = '<div style="grid-column: 1/-1; text-align:center; font-size:0.8rem; color:var(--muted-text);">Gagal memuat feed / Token expire.</div>';
                    }
                })
                .catch(err => {
                    document.getElementById('ig-feed-container').innerHTML = '';
                    console.error('IG API Error:', err);
                });
            <?php endif; ?>

            // 4. Sistem Pelacakan Klik Google Analytics (Opsional)
            document.querySelectorAll('.mkt-track').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const linkTitle = this.getAttribute('data-title');
                    if (typeof gtag === 'function') {
                        gtag('event', 'click', { 'event_category': 'Bio Link', 'event_label': linkTitle });
                    }
                });
            });
            
        });
        
        // CSS tambahan untuk animasi loading IG
        const style = document.createElement('style');
        style.innerHTML = `@keyframes pulse { 0% { opacity: 0.5; } 50% { opacity: 0.8; } 100% { opacity: 0.5; } }`;
        document.head.appendChild(style);
    </script>
</body>
</html>