<?php
/**
 * Module: Dashboard Bio Link & URL Shortener
 * Dipanggil via include di dashboard-marketing.php
 */

// Menarik Logo Tema untuk Preloader
$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png';

// ============================================================
// HANDLER: URL SHORTENER
// ============================================================
if ( isset($_POST['save_shortlink']) && wp_verify_nonce($_POST['shortlink_nonce']??'', 'save_shortlink') ) {
    $long_url = esc_url_raw($_POST['sl_long_url']);
    $custom_slug = sanitize_title($_POST['sl_custom_alias']);
    
    // Generate random 6 character string if alias is empty
    $slug = $custom_slug ? $custom_slug : substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 6);
    
    // Cek apakah slug sudah terpakai
    $exists = get_posts(['name' => $slug, 'post_type' => 'awor_shortlinks', 'post_status' => 'publish', 'numberposts' => 1]);
    
    if ( $exists ) {
        echo awor_mkt_alert('danger', 'Gagal! Alias / Custom Slug tersebut sudah digunakan. Silakan ganti yang lain.');
    } else {
        $sl_id = wp_insert_post([
            'post_title'  => $slug,
            'post_name'   => $slug,
            'post_type'   => 'awor_shortlinks',
            'post_status' => 'publish'
        ]);
        if ( ! is_wp_error($sl_id) ) {
            update_post_meta($sl_id, 'sl_original_url', $long_url);
            update_post_meta($sl_id, 'sl_clicks', 0);
            echo awor_mkt_alert('success', 'URL Shortener berhasil dibuat!');
            echo '<script>setTimeout(function(){ document.getElementById("bio-preloader").classList.add("active"); window.location.reload(); }, 1000);</script>';
        }
    }
}

if ( isset($_GET['del_sl']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_sl_'.intval($_GET['del_sl'])) ) {
    wp_delete_post(intval($_GET['del_sl']), true);
    echo awor_mkt_alert('success', 'Shortlink berhasil dihapus permanen.');
    echo '<script>setTimeout(function(){ document.getElementById("bio-preloader").classList.add("active"); window.location = "?halaman=biolink&tab=shortener"; }, 1000);</script>';
}

// ============================================================
// HANDLER: PENGATURAN BIO LINK GLOBAL
// ============================================================
if ( isset($_POST['save_bio_global']) && wp_verify_nonce($_POST['bio_global_nonce']??'', 'save_bio_global') ) {
    update_option('awor_bio_name', sanitize_text_field($_POST['awor_bio_name']));
    update_option('awor_bio_desc', sanitize_text_field($_POST['awor_bio_desc']));
    update_option('awor_bio_bg_type', sanitize_text_field($_POST['awor_bio_bg_type']));
    update_option('awor_bio_bg_color', sanitize_hex_color($_POST['awor_bio_bg_color']));
    update_option('awor_bio_profile_shape', sanitize_text_field($_POST['awor_bio_profile_shape']));
    update_option('awor_bio_layout', sanitize_text_field($_POST['awor_bio_layout']));
    update_option('awor_bio_soc_ig', esc_url_raw($_POST['awor_bio_soc_ig']));
    update_option('awor_bio_soc_wa', esc_url_raw($_POST['awor_bio_soc_wa']));
    update_option('awor_bio_soc_tt', esc_url_raw($_POST['awor_bio_soc_tt']));
    update_option('awor_bio_soc_web', esc_url_raw($_POST['awor_bio_soc_web']));
    update_option('awor_ig_access_token', sanitize_text_field($_POST['awor_ig_access_token']));

    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );

    if ( ! empty($_FILES['awor_bio_profile']['name']) ) {
        $_FILES['custom_upload'] = $_FILES['awor_bio_profile'];
        $attach_id = media_handle_upload('custom_upload', 0);
        if ( ! is_wp_error($attach_id) ) update_option('awor_bio_profile_img', wp_get_attachment_url($attach_id));
    }
    
    if ( ! empty($_FILES['awor_bio_bg_image']['name']) ) {
        $_FILES['custom_upload'] = $_FILES['awor_bio_bg_image'];
        $attach_id = media_handle_upload('custom_upload', 0);
        if ( ! is_wp_error($attach_id) ) update_option('awor_bio_bg_image_url', wp_get_attachment_url($attach_id));
    }

    echo awor_mkt_alert('success', 'Pengaturan Settings Bio Link berhasil disimpan!');
    echo '<script>setTimeout(function(){ document.getElementById("bio-preloader").classList.add("active"); window.location.reload(); }, 1000);</script>';
}

// ============================================================
// HANDLER: TAMBAH/EDIT LINK BIO ITEM (ADVANCED MODAL)
// ============================================================
if ( isset($_POST['save_bio_link']) && wp_verify_nonce($_POST['bio_link_nonce']??'', 'save_bio_link') ) {
    $link_id   = intval($_POST['bio_link_id'] ?? 0);
    $parent_id = intval($_POST['link_parent'] ?? 0);
    $link_type = sanitize_text_field($_POST['link_type']);
    
    $data = [ 
        'post_title'  => sanitize_text_field($_POST['link_title']), 
        'post_type'   => 'bio_links', 
        'post_status' => 'publish',
        'post_parent' => $parent_id
    ];
    
    if(!$link_id) {
        $count_links = wp_count_posts('bio_links')->publish;
        $data['menu_order'] = $count_links + 1;
    } else {
        $data['ID'] = $link_id;
    }
    
    $new_id = wp_insert_post($data);
    
    if ( ! is_wp_error($new_id) ) {
        update_post_meta($new_id, 'link_subtitle', sanitize_text_field($_POST['link_subtitle']));
        update_post_meta($new_id, 'link_action', sanitize_text_field($_POST['link_action']));
        update_post_meta($new_id, 'link_type', $link_type);
        
        $final_url = esc_url_raw($_POST['link_url']);

        if ( $link_type === 'pdf' ) {
            if ( !empty($_POST['link_cloud_url']) ) {
                $final_url = esc_url_raw($_POST['link_cloud_url']);
            } elseif ( !empty($_FILES['link_pdf_file']['name']) ) {
                require_once( ABSPATH . 'wp-admin/includes/image.php' );
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
                require_once( ABSPATH . 'wp-admin/includes/media.php' );
                $_FILES['pdf_upload'] = $_FILES['link_pdf_file'];
                $pdf_attach = media_handle_upload('pdf_upload', $new_id);
                if ( ! is_wp_error($pdf_attach) ) { $final_url = wp_get_attachment_url($pdf_attach); }
            }
        } elseif ( $link_type === 'product' ) {
            update_post_meta($new_id, 'link_price', sanitize_text_field($_POST['link_price']));
        } elseif ( $link_type === 'text' ) {
            update_post_meta($new_id, 'link_text_content', wp_kses_post($_POST['link_text_content']));
        } elseif ( $link_type === 'contact' ) {
            $contact_type = sanitize_text_field($_POST['link_contact_type']);
            update_post_meta($new_id, 'link_contact_type', $contact_type);
            
            $raw_contact = sanitize_text_field($_POST['link_contact_val']);
            if ( $contact_type === 'email' ) { $final_url = 'mailto:' . $raw_contact; } 
            elseif ( $contact_type === 'whatsapp' ) { $final_url = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $raw_contact); } 
            elseif ( $contact_type === 'phone' ) { $final_url = 'tel:' . preg_replace('/[^0-9+]/', '', $raw_contact); }
            update_post_meta($new_id, 'link_contact_val', $raw_contact);
        }
        
        update_post_meta($new_id, 'link_url', $final_url);
        
        if ( isset($_FILES['link_thumb']) && !empty($_FILES['link_thumb']['name']) ) {
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            $attachment_id = media_handle_upload( 'link_thumb', $new_id );
            if ( ! is_wp_error( $attachment_id ) ) set_post_thumbnail( $new_id, $attachment_id );
        }
        
        echo awor_mkt_alert('success', 'Data Link / Konten berhasil disimpan!');
        echo '<script>setTimeout(function(){ document.getElementById("bio-preloader").classList.add("active"); window.location.reload(); }, 1000);</script>';
    }
}

// Tangkap Parameter Tab Aktif dari URL (Khusus Redirect)
$active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'links';
?>

<style>
/* Preloader Styles */
.bio-preloader { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.85); z-index: 1000000; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0; visibility: hidden; transition: 0.3s ease-in-out; backdrop-filter: blur(4px); }
.bio-preloader.active { opacity: 1; visibility: visible; }
.bio-preloader-logo { width: 80px; height: auto; animation: pulseLoading 1s infinite alternate; }
.bio-preloader-text { margin-top: 15px; font-weight: 700; color: var(--primary); font-size: 1rem; letter-spacing: 1px; }
@keyframes pulseLoading { 0% { transform: scale(0.9); opacity: 0.6; } 100% { transform: scale(1.1); opacity: 1; } }

/* Navigasi Tab Ala Linktree */
.bio-tabs-nav { display: flex; gap: 15px; border-bottom: 2px solid #f0f0f0; margin-bottom: 25px; padding-bottom: 10px; overflow-x:auto; }
.bio-tab-btn { background: transparent; border: none; font-size: 1.05rem; font-weight: 700; color: #888; padding: 10px 20px; cursor: pointer; transition: all 0.3s; border-radius: 30px; white-space:nowrap; }
.bio-tab-btn:hover { background: #f9f9f9; color: var(--primary); }
.bio-tab-btn.active { background: var(--primary); color: #fff; }
.bio-tab-content { display: none; animation: fadeIn 0.4s; }
.bio-tab-content.active { display: block; }

/* Setting Cards */
.settings-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 25px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
.settings-card h4 { margin-top: 0; font-size: 1.05rem; color: var(--primary); display: flex; align-items: center; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; }

/* Modal Styles */
.bio-modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; display: none; align-items: center; justify-content: center; backdrop-filter: blur(3px); }
.bio-modal-overlay.active { display: flex; animation: fadeIn 0.2s; }
.bio-modal-container { background: #fff; width: 100%; max-width: 650px; border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.2); display: flex; flex-direction: column; overflow: hidden; max-height: 90vh; }
.bio-modal-header { padding: 20px 25px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; background: #fff; }
.bio-modal-header h3 { margin: 0; font-size: 1.2rem; font-weight: 700; color: #2a2a2a; }
.bio-modal-close { background: #f4f4f4; border: none; width: 35px; height: 35px; border-radius: 50%; cursor: pointer; color: #555; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
.bio-modal-close:hover { background: #e0e0e0; color: #111; }
.bio-modal-body { padding: 30px; overflow-y: auto; background: #fafafa; flex: 1; }

.quick-add-wrapper { position: relative; margin-bottom: 30px; }
.quick-add-input { width: 100%; padding: 18px 20px 18px 50px; background: #fff; border: 1px solid #ddd; border-radius: 30px; font-size: 1rem; box-shadow: 0 5px 15px rgba(0,0,0,0.03); outline: none; transition: 0.3s; }
.quick-add-input:focus { border-color: var(--primary); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
.quick-add-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #888; font-size: 1.1rem; }
.quick-add-btn { position: absolute; right: 8px; top: 8px; bottom: 8px; background: var(--primary); color: #fff; border: none; border-radius: 25px; padding: 0 20px; font-weight: 700; cursor: pointer; transition: 0.2s; }
.quick-add-btn:hover { background: var(--accent); }

.type-section-title { font-size: 0.85rem; text-transform: uppercase; color: #888; font-weight: 700; margin: 0 0 15px; letter-spacing: 0.5px; }
.lt-types-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 15px; margin-bottom: 30px; }
.lt-type-card { background: #fff; border: 1px solid #eaeaea; border-radius: 16px; padding: 20px 10px; text-align: center; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 10px rgba(0,0,0,0.02); display: flex; flex-direction: column; align-items: center; justify-content: center; }
.lt-type-card:hover { border-color: var(--primary); transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
.lt-type-card.active { border-color: var(--primary); background: #f0f4ff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.lt-type-card i { font-size: 1.8rem; margin-bottom: 12px; }
.lt-type-card span { font-size: 0.8rem; font-weight: 700; color: #333; }
.dynamic-field-group { display: none; background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e0e0e0; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.02); }
.dynamic-field-group.active { display: block; animation: fadeIn 0.3s; }

/* QR Code Modal Minimalist */
.qr-modal { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 1000000; display: none; align-items: center; justify-content: center; backdrop-filter: blur(5px); }
.qr-modal.active { display: flex; animation: fadeIn 0.2s; }
.qr-box { background: #fff; padding: 30px; border-radius: 20px; text-align: center; max-width: 300px; width: 100%; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
.qr-box img { width: 200px; height: 200px; margin-bottom: 20px; border: 10px solid #f0f0f0; border-radius: 10px; }
.qr-box h4 { margin: 0 0 5px; color: var(--primary); font-size: 1.1rem; }
.qr-box p { font-size: 0.8rem; color: #888; margin-bottom: 20px; word-break: break-all; }
</style>

<div id="bio-preloader" class="bio-preloader">
    <img src="<?php echo esc_url($logo_preloader); ?>" alt="Loading" class="bio-preloader-logo">
    <div class="bio-preloader-text">Menyimpan Perubahan...</div>
</div>

<div id="qrModal" class="qr-modal">
    <div class="qr-box">
        <img id="qrImage" src="" alt="QR Code">
        <h4 id="qrTitle">QR Code</h4>
        <p id="qrUrl">https://...</p>
        <button class="btn-sdash btn-sdash-outline w-100" onclick="closeQRModal()" style="justify-content:center; border-radius:20px;">Tutup</button>
    </div>
</div>

<div class="sdash-card">
    <div class="sdash-card-body" style="padding: 30px;">
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h2 style="margin:0; font-size:1.4rem; color:var(--primary);"><i class="fas fa-link me-2 text-primary"></i> Link in Bio & Shortener</h2>
            <a href="<?php echo home_url('/link'); ?>" target="_blank" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="border-radius:30px;"><i class="fas fa-external-link-alt"></i> Buka URL Live</a>
        </div>

        <div style="margin-top: 20px;">
            
            <div class="bio-tabs-nav">
                <button type="button" class="bio-tab-btn <?php echo $active_tab=='links'?'active':''; ?>" onclick="switchBioTab('links')"><i class="fas fa-list-ul"></i> Links & Content</button>
                <button type="button" class="bio-tab-btn <?php echo $active_tab=='shortener'?'active':''; ?>" onclick="switchBioTab('shortener')"><i class="fas fa-compress-alt"></i> URL Shortener & QR</button>
                <button type="button" class="bio-tab-btn <?php echo $active_tab=='settings'?'active':''; ?>" onclick="switchBioTab('settings')"><i class="fas fa-cog"></i> Settings</button>
            </div>

            <div style="display: flex; gap: 40px; align-items: flex-start; flex-wrap: wrap;">
                
                <div style="flex: 1; min-width: 320px;">

                    <div id="tab-links" class="bio-tab-content <?php echo $active_tab=='links'?'active':''; ?>">
                        
                        <button type="button" onclick="openBioModal('add_select')" class="btn-sdash btn-sdash-primary w-100" style="justify-content:center; padding:18px; font-size:1.1rem; border-radius:30px; margin-bottom:25px; box-shadow: 0 10px 20px rgba(0,0,0,0.1);">
                            <i class="fas fa-plus"></i> Add Link or Content
                        </button>

                        <div class="table-scroll">
                            <table class="sdash-table" style="font-size:0.85rem;">
                                <tbody id="sortable-bio-list">
                                    <?php
                                    $bio_query = new WP_Query(['post_type' => 'bio_links', 'posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC']);
                                    if ($bio_query->have_posts()) : while ($bio_query->have_posts()) : $bio_query->the_post();
                                        $p_id     = get_the_ID();
                                        $p_type   = get_post_meta($p_id, 'link_type', true) ?: 'url';
                                        $link_url = get_post_meta($p_id, 'link_url', true);
                                        $p_parent = wp_get_post_parent_id($p_id);
                                        
                                        $icons = ['url'=>'fa-link', 'social'=>'fa-hashtag', 'product'=>'fa-shopping-bag', 'pdf'=>'fa-file-pdf', 'contact'=>'fa-address-book', 'event'=>'fa-calendar-alt', 'location'=>'fa-map-marker-alt', 'text'=>'fa-align-left', 'folder'=>'fa-folder'];
                                        $icon  = $icons[$p_type] ?? 'fa-link';
                                        
                                        // Tanda jika anak dari folder
                                        $indent_style = ($p_parent > 0) ? 'margin-left: 30px; border-left: 3px solid #ddd;' : '';
                                        
                                        $js_data = [
                                            'id' => $p_id, 'title' => get_the_title(), 'type' => $p_type, 'url' => $link_url,
                                            'sub' => get_post_meta($p_id, 'link_subtitle', true),
                                            'act' => get_post_meta($p_id, 'link_action', true),
                                            'parent' => $p_parent,
                                            'price' => get_post_meta($p_id, 'link_price', true),
                                            'contact_type' => get_post_meta($p_id, 'link_contact_type', true),
                                            'contact_val' => get_post_meta($p_id, 'link_contact_val', true),
                                            'text_content' => get_post_meta($p_id, 'link_text_content', true)
                                        ];
                                    ?>
                                    <tr class="sortable-row" data-id="<?php echo $p_id; ?>" style="background:#fff; border:1px solid #eee; border-radius:12px; display:flex; align-items:center; margin-bottom:10px; padding:10px; box-shadow:0 2px 8px rgba(0,0,0,0.02); <?php echo $indent_style; ?>">
                                        <td class="drag-handle" style="width:30px; padding:0; border:none;" title="Tahan dan geser"><i class="fas fa-grip-vertical"></i></td>
                                        <td style="padding:0 15px; border:none; font-size:1.4rem;">
                                            <i class="fas <?php echo $icon; ?>" style="color: <?php echo ($p_type=='folder') ? '#8b5cf6' : 'var(--primary)'; ?>;"></i>
                                        </td>
                                        <td style="flex:1; border:none; padding:0;">
                                            <strong style="font-size:1rem; <?php echo ($p_type=='folder') ? 'color:#8b5cf6;' : ''; ?>"><?php the_title(); ?></strong><br>
                                            <small class="text-muted" style="text-transform:uppercase; font-size:0.65rem; background:#f0f0f0; padding:2px 6px; border-radius:4px;"><?php echo $p_type; ?></small>
                                            <?php if($p_parent > 0): ?><small style="color:#aaa; font-size:0.65rem; margin-left:5px;"><i class="fas fa-level-up-alt" style="transform:rotate(90deg);"></i> Sub-link</small><?php endif; ?>
                                            <?php if($p_type === 'url' || $p_type === 'social'): ?><a href="<?php echo esc_url($link_url); ?>" target="_blank" style="display:block; font-size:0.7rem; color:#888; text-decoration:none; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:200px;"><?php echo esc_url($link_url); ?></a><?php endif; ?>
                                        </td>
                                        <td style="border:none; padding:0; text-align:right; display:flex; gap:5px;">
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="border-radius:50%; width:35px; height:35px; padding:0; display:flex; align-items:center; justify-content:center;"
                                                onclick='openBioModal("edit", <?php echo htmlspecialchars(json_encode($js_data), ENT_QUOTES, "UTF-8"); ?>)'>
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <a href="?halaman=biolink&del_id=<?php echo $p_id; ?>&_wpnonce=<?php echo wp_create_nonce('del_post_'.$p_id); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm action-delete-link" style="border-radius:50%; width:35px; height:35px; padding:0; display:flex; align-items:center; justify-content:center; color:#c62828; border-color:#ffcdd2;"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; wp_reset_postdata(); else: ?>
                                    <tr><td colspan="4" style="text-align:center;color:#aaa; border:none; padding:30px;">Belum ada konten link. Silakan klik Add Link.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="tab-settings" class="bio-tab-content <?php echo $active_tab=='settings'?'active':''; ?>">
                        <form method="post" enctype="multipart/form-data" class="sdash-form bio-global-form">
                            <?php wp_nonce_field('save_bio_global', 'bio_global_nonce'); ?>
                            
                            <div class="settings-card">
                                <h4><i class="fas fa-user-circle"></i> Profile & SEO Dasar</h4>
                                
                                <div style="display:flex; gap:20px; align-items:center; margin-bottom:20px;">
                                    <div id="profile-preview-container" style="width:90px; height:90px; border-radius:50%; background:#f0f0f0; overflow:hidden; border:2px solid #e0e0e0; flex-shrink:0;">
                                        <?php $bio_prof = get_option('awor_bio_profile_img'); if($bio_prof): ?>
                                            <img src="<?php echo esc_url($bio_prof); ?>" style="width:100%; height:100%; object-fit:cover;">
                                        <?php else: ?>
                                            <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; font-size:30px; color:#aaa;"><i class="fas fa-image"></i></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex:1;">
                                        <label>Pick an image</label>
                                        <input type="file" name="awor_bio_profile" class="form-control" style="background:#fff; margin-bottom:0;" accept="image/*">
                                    </div>
                                </div>
                                
                                <label>Profile Title (Brand Name)</label>
                                <input type="text" name="awor_bio_name" class="form-control" value="<?php echo esc_attr(get_option('awor_bio_name', 'Awor Coffee')); ?>">
                                
                                <label>Bio Description</label>
                                <textarea name="awor_bio_desc" class="form-control" rows="2"><?php echo esc_textarea(get_option('awor_bio_desc', 'Katalog Penjualan Mesin & Gear')); ?></textarea>
                            </div>

                            <div class="settings-card">
                                <h4><i class="fas fa-palette"></i> Design Integrations</h4>
                                
                                <div class="grid-1-1">
                                    <div>
                                        <label>Tipe Background</label>
                                        <select name="awor_bio_bg_type" class="form-select">
                                            <option value="solid" <?php selected(get_option('awor_bio_bg_type'), 'solid'); ?>>Warna Solid</option>
                                            <option value="image" <?php selected(get_option('awor_bio_bg_type'), 'image'); ?>>Upload Gambar</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label>Warna Background Solid</label>
                                        <input type="color" name="awor_bio_bg_color" class="form-control" style="height:45px; padding:2px;" value="<?php echo esc_attr(get_option('awor_bio_bg_color', '#f4f4f4')); ?>">
                                    </div>
                                </div>
                                
                                <label>Background Image (Jika pilih tipe gambar)</label>
                                <div id="bg-preview-container" style="width:100%; height:80px; border-radius:8px; border:1px dashed #ddd; background:#f9f9f9; margin-bottom:10px; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                                    <?php $bio_bg = get_option('awor_bio_bg_image_url'); if($bio_bg): ?>
                                        <img src="<?php echo esc_url($bio_bg); ?>" style="width:100%; height:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:0.8rem;">Preview Background Image</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="awor_bio_bg_image" class="form-control" style="background:#fff;" accept="image/*">
                                
                                <div class="grid-1-1 mt-2">
                                    <div>
                                        <label>Bentuk Foto Profil</label>
                                        <select name="awor_bio_profile_shape" class="form-select">
                                            <option value="circle" <?php selected(get_option('awor_bio_profile_shape'), 'circle'); ?>>Bulat</option>
                                            <option value="rounded" <?php selected(get_option('awor_bio_profile_shape'), 'rounded'); ?>>Rounded</option>
                                            <option value="square" <?php selected(get_option('awor_bio_profile_shape'), 'square'); ?>>Kotak</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label>Layout Tombol (Buttons)</label>
                                        <select name="awor_bio_layout" class="form-select">
                                            <option value="list" <?php selected(get_option('awor_bio_layout'), 'list'); ?>>List Memanjang</option>
                                            <option value="bento" <?php selected(get_option('awor_bio_layout'), 'bento'); ?>>Bento Box Grid</option>
                                            <option value="small" <?php selected(get_option('awor_bio_layout'), 'small'); ?>>Kotak Kecil</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-card">
                                <h4><i class="fas fa-share-alt"></i> Social Integrations</h4>
                                <p style="font-size:0.8rem; color:#666; margin-bottom:15px;">Ikon akan muncul otomatis di bawah foto profil jika diisi.</p>
                                
                                <div class="grid-1-1">
                                    <div><label><i class="fab fa-instagram text-danger"></i> Instagram</label><input type="url" name="awor_bio_soc_ig" class="form-control" value="<?php echo esc_url(get_option('awor_bio_soc_ig', '')); ?>" placeholder="https://instagram.com/..."></div>
                                    <div><label><i class="fab fa-whatsapp text-success"></i> WhatsApp</label><input type="url" name="awor_bio_soc_wa" class="form-control" value="<?php echo esc_url(get_option('awor_bio_soc_wa', '')); ?>" placeholder="https://wa.me/..."></div>
                                    <div><label><i class="fab fa-tiktok"></i> TikTok</label><input type="url" name="awor_bio_soc_tt" class="form-control" value="<?php echo esc_url(get_option('awor_bio_soc_tt', '')); ?>" placeholder="https://tiktok.com/..."></div>
                                    <div><label><i class="fas fa-globe text-primary"></i> Website Utama</label><input type="url" name="awor_bio_soc_web" class="form-control" value="<?php echo esc_url(get_option('awor_bio_soc_web', '')); ?>" placeholder="https://aworcoffee.com"></div>
                                </div>
                                
                                <label class="mt-2"><i class="fas fa-key"></i> Instagram Graph API Token (Untuk Auto-Feed)</label>
                                <input type="text" name="awor_ig_access_token" class="form-control" value="<?php echo esc_attr(get_option('awor_ig_access_token', '')); ?>" placeholder="IGQWRP...">
                            </div>

                            <button type="submit" name="save_bio_global" class="btn-sdash btn-sdash-primary w-100" style="justify-content:center; padding:15px; font-size:1.1rem; border-radius:30px; box-shadow:0 10px 20px rgba(0,0,0,0.15); margin-bottom:30px;"><i class="fas fa-save"></i> Save Settings</button>
                        </form>
                    </div>

                    <div id="tab-shortener" class="bio-tab-content <?php echo $active_tab=='shortener'?'active':''; ?>">
                        <div class="grid-2-1">
                            
                            <div class="settings-card" style="border-top:4px solid var(--primary); align-self:flex-start;">
                                <h4 style="border-bottom:none; margin-bottom:10px;"><i class="fas fa-compress-alt"></i> Buat Shortlink Baru</h4>
                                <form method="post" class="sdash-form bio-global-form">
                                    <?php wp_nonce_field('save_shortlink', 'shortlink_nonce'); ?>
                                    
                                    <label>URL Asli / Panjang (Tujuan) *</label>
                                    <input type="url" name="sl_long_url" class="form-control" required placeholder="https://longdomain.com/path/to/page">
                                    
                                    <label>Custom Alias / Slug (Opsional)</label>
                                    <div style="display:flex; align-items:center; background:#fafafa; border:1px solid #e0e0e0; border-radius:8px; overflow:hidden; margin-bottom:16px;">
                                        <span style="padding:10px 15px; background:#f0f0f0; color:#555; font-size:0.85rem; border-right:1px solid #e0e0e0;">/go/</span>
                                        <input type="text" name="sl_custom_alias" class="form-control" style="border:none; margin:0; border-radius:0; background:transparent;" placeholder="promo-kopi">
                                    </div>
                                    <p style="font-size:0.7rem; color:#888; margin-top:-10px; margin-bottom:15px;">Biarkan kosong untuk URL acak otomatis (misal: /go/aB3x9).</p>

                                    <button type="submit" name="save_shortlink" class="btn-sdash btn-sdash-primary w-100" style="justify-content:center; border-radius:20px;"><i class="fas fa-magic"></i> Pendekkan URL</button>
                                </form>
                            </div>

                            <div class="settings-card" style="padding:15px; grid-column: span 2;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; padding:0 10px;">
                                    <h4 style="margin:0; border:none; padding:0;"><i class="fas fa-chart-bar text-success"></i> Monitor Tautan Pendek</h4>
                                    <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="window.location.reload()"><i class="fas fa-sync-alt"></i> Auto-Refresh</button>
                                </div>
                                
                                <div class="table-scroll">
                                    <table class="sdash-table" style="font-size:0.85rem;">
                                        <thead style="background:#f4f4f4;">
                                            <tr>
                                                <th>Short Link Alias</th>
                                                <th>Original Tautan</th>
                                                <th style="text-align:center;">Clicks</th>
                                                <th style="text-align:center;">QR Code</th>
                                                <th style="text-align:center;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $sl_query = new WP_Query(['post_type' => 'awor_shortlinks', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC']);
                                            if ($sl_query->have_posts()) : while ($sl_query->have_posts()) : $sl_query->the_post();
                                                $sl_id = get_the_ID();
                                                $sl_slug = $sl_query->post->post_name;
                                                $sl_original = get_post_meta($sl_id, 'sl_original_url', true);
                                                $sl_clicks = (int) get_post_meta($sl_id, 'sl_clicks', true);
                                                $final_short_url = home_url('/go/' . $sl_slug);
                                            ?>
                                            <tr style="border-bottom:1px solid #f0f0f0;">
                                                <td>
                                                    <a href="<?php echo esc_url($final_short_url); ?>" target="_blank" style="color:var(--primary); font-weight:700; text-decoration:none;">
                                                        /go/<?php echo esc_html($sl_slug); ?>
                                                    </a>
                                                    <div style="font-size:0.65rem; color:#aaa; margin-top:3px;"><i class="far fa-clock"></i> <?php echo get_the_date('d M Y, H:i'); ?></div>
                                                </td>
                                                <td>
                                                    <div style="max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:0.75rem; color:#888;">
                                                        <a href="<?php echo esc_url($sl_original); ?>" target="_blank" style="color:#888;"><?php echo esc_html($sl_original); ?></a>
                                                    </div>
                                                </td>
                                                <td style="text-align:center;">
                                                    <span style="background:#e8f5e9; color:#2e7d32; padding:4px 10px; border-radius:20px; font-weight:700; font-size:0.8rem;">
                                                        <i class="fas fa-mouse-pointer"></i> <?php echo $sl_clicks; ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:center;">
                                                    <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="padding:4px 10px;" onclick="openQRModal('<?php echo esc_url($final_short_url); ?>', '<?php echo esc_attr($sl_slug); ?>')">
                                                        <i class="fas fa-qrcode"></i>
                                                    </button>
                                                </td>
                                                <td style="text-align:center; display:flex; gap:5px; justify-content:center;">
                                                    <button type="button" class="btn-sdash btn-sdash-primary btn-sdash-sm" style="padding:4px 10px;" onclick="copySlToClipboard('<?php echo esc_url($final_short_url); ?>')">Copy</button>
                                                    <a href="?halaman=biolink&tab=shortener&del_sl=<?php echo $sl_id; ?>&_wpnonce=<?php echo wp_create_nonce('del_sl_'.$sl_id); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="return confirm('Hapus permanen shortlink ini?');" style="padding:4px 10px; color:#c62828; border-color:#ffcdd2;"><i class="fas fa-trash"></i></a>
                                                </td>
                                            </tr>
                                            <?php endwhile; wp_reset_postdata(); else: ?>
                                            <tr><td colspan="5" style="text-align:center;color:#aaa; padding:20px;">Belum ada shortlink yang dibuat.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            <div id="devicePreviewPanel" style="width: 340px; position: sticky; top: 100px; flex-shrink: 0; align-self: flex-start; display: <?php echo ($active_tab=='shortener') ? 'none' : 'block'; ?>;">
                <div style="background: #2a2a2a; padding: 12px; border-radius: 45px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); border: 4px solid #111; position: relative;">
                    <div style="width: 100%; height: 680px; background: #fff; border-radius: 32px; overflow: hidden; position: relative;">
                        <div style="position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 120px; height: 26px; background: #111; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px; z-index: 10;"></div>
                        <iframe src="<?php echo home_url('/link'); ?>" style="width: 100%; height: 100%; border: none;" id="bioPreviewIframe"></iframe>
                    </div>
                </div>
                <div style="text-align:center; margin-top:20px;">
                    <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="border-radius:20px; background:#fff;" onclick="document.getElementById('bioPreviewIframe').src = document.getElementById('bioPreviewIframe').src">
                        <i class="fas fa-sync-alt"></i> Refresh Preview
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="bio-modal-overlay" id="bioModalOverlay">
    <div class="bio-modal-container">
        
        <div class="bio-modal-header">
            <h3 id="modalTitle">Tambahkan Tautan</h3>
            <button class="bio-modal-close" onclick="closeBioModal()"><i class="fas fa-times"></i></button>
        </div>

        <div class="bio-modal-body">
            
            <div id="modalViewSelector">
                <div class="quick-add-wrapper">
                    <i class="fas fa-search quick-add-icon"></i>
                    <input type="url" id="quickAddUrl" class="quick-add-input" placeholder="Paste or search a link here...">
                    <button type="button" class="quick-add-btn" onclick="submitQuickAdd()">Add</button>
                </div>

                <div class="type-section-title">Collections & Structure</div>
                <div class="lt-types-grid">
                    <div class="lt-type-card" onclick="openEditorView('folder')">
                        <i class="fas fa-folder" style="color:#8b5cf6;"></i>
                        <span>Folder</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('url')">
                        <i class="fas fa-link" style="color:#3b82f6;"></i>
                        <span>Link URL</span>
                    </div>
                </div>

                <div class="type-section-title">Special Features</div>
                <div class="lt-types-grid">
                    <div class="lt-type-card" onclick="openEditorView('product')">
                        <i class="fas fa-tag" style="color:#f59e0b;"></i>
                        <span>Product</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('social')">
                        <i class="fas fa-hashtag" style="color:#e1306c;"></i>
                        <span>Social Media</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('pdf')">
                        <i class="fas fa-file-pdf" style="color:#ef4444;"></i>
                        <span>Document PDF</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('contact')">
                        <i class="fas fa-address-book" style="color:#10b981;"></i>
                        <span>Contact</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('event')">
                        <i class="fas fa-calendar-alt" style="color:#f97316;"></i>
                        <span>Event</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('location')">
                        <i class="fas fa-map-marker-alt" style="color:#14b8a6;"></i>
                        <span>Location</span>
                    </div>
                    <div class="lt-type-card" onclick="openEditorView('text')">
                        <i class="fas fa-align-left text-dark"></i>
                        <span>Text Block</span>
                    </div>
                </div>
            </div>

            <div id="modalViewEditor" style="display:none;">
                <button type="button" id="btnBackToSelector" class="btn-sdash btn-sdash-outline btn-sdash-sm mb-4" onclick="backToSelector()" style="border-radius:20px; font-size:0.75rem;"><i class="fas fa-arrow-left"></i> Kembali ke Pilihan</button>
                
                <form method="post" enctype="multipart/form-data" class="sdash-form bio-link-form" id="advancedBioForm">
                    <?php wp_nonce_field('save_bio_link', 'bio_link_nonce'); ?>
                    <input type="hidden" name="bio_link_id" id="bio_link_id" value="0">
                    <input type="hidden" name="link_type" id="real_link_type" value="url">
                    
                    <label>Judul Tampilan *</label>
                    <input type="text" name="link_title" id="link_title" class="form-control" required placeholder="Tuliskan judul...">
                    
                    <label id="lbl_subtitle">Deskripsi Singkat / Keterangan</label>
                    <input type="text" name="link_subtitle" id="link_subtitle" class="form-control" placeholder="Opsional...">

                    <div id="field_parent">
                        <label><i class="fas fa-folder-open text-primary"></i> Simpan ke dalam Folder (Nested Link)</label>
                        <select name="link_parent" id="link_parent" class="form-select">
                            <option value="0">-- Tidak (Taruh di Utama) --</option>
                            <?php
                            // Filter HANYA tipe Folder
                            $folder_query = new WP_Query([
                                'post_type' => 'bio_links', 'post_parent' => 0, 'posts_per_page' => -1,
                                'meta_query' => [ ['key' => 'link_type', 'value' => 'folder'] ]
                            ]);
                            if($folder_query->have_posts()): while($folder_query->have_posts()): $folder_query->the_post();
                            ?>
                                <option value="<?php echo get_the_ID(); ?>"><?php the_title(); ?></option>
                            <?php endwhile; wp_reset_postdata(); endif; ?>
                        </select>
                    </div>

                    <div id="field_general_url" class="dynamic-field-group">
                        <label><i class="fas fa-globe"></i> URL Tujuan / Link *</label>
                        <input type="url" name="link_url" id="link_url" class="form-control" placeholder="https://...">
                    </div>

                    <div id="field_pdf" class="dynamic-field-group">
                        <label style="color:#ef4444;"><i class="fas fa-cloud-upload-alt"></i> Upload File PDF (Akan Stream di Web)</label>
                        <input type="file" name="link_pdf_file" accept=".pdf" class="form-control" style="background:#fff; margin-bottom:5px;">
                        <div id="pdfCurrentLink" style="font-size:0.8rem; margin-bottom:15px; display:none;">File Saat Ini: <a href="#" target="_blank">Preview PDF</a></div>
                        
                        <div style="text-align:center; font-weight:bold; color:#aaa; margin:10px 0;">ATAU TAUTAN CLOUD</div>
                        
                        <label style="color:#3b82f6;"><i class="fab fa-google-drive"></i> Link Google Drive / Dropbox</label>
                        <input type="url" name="link_cloud_url" id="link_cloud_url" class="form-control" placeholder="https://drive.google.com/file/d/...">
                    </div>

                    <div id="field_product" class="dynamic-field-group">
                        <label><i class="fas fa-tag"></i> Harga Produk (Rp) - Opsional</label>
                        <input type="text" name="link_price" id="link_price" class="form-control" placeholder="Contoh: 150.000">
                    </div>

                    <div id="field_contact" class="dynamic-field-group">
                        <div class="grid-1-1">
                            <div>
                                <label>Tipe Kontak</label>
                                <select name="link_contact_type" id="link_contact_type" class="form-select">
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="email">Email</option>
                                    <option value="phone">Telepon</option>
                                </select>
                            </div>
                            <div>
                                <label>Nomor / Email Tujuan</label>
                                <input type="text" name="link_contact_val" id="link_contact_val" class="form-control" placeholder="62812345...">
                            </div>
                        </div>
                    </div>

                    <div id="field_text" class="dynamic-field-group">
                        <label><i class="fas fa-paragraph"></i> Isi Teks Berita (HTML Support)</label>
                        <textarea name="link_text_content" id="link_text_content" class="form-control" rows="4" placeholder="Tulis deskripsi..."></textarea>
                    </div>

                    <div id="field_location" class="dynamic-field-group">
                        <label><i class="fas fa-map-marked-alt"></i> URL Google Maps *</label>
                        <input type="url" name="link_maps_url" id="link_maps_url" class="form-control" placeholder="http://googleusercontent.com/...">
                    </div>
                    
                    <div class="grid-1-1 mt-3">
                        <div>
                            <label>Teks Aksi (Tombol Kanan)</label>
                            <input type="text" name="link_action" id="link_action" class="form-control" placeholder="Beli / Cek">
                        </div>
                        <div>
                            <label>Upload Ikon Khusus (Opsional)</label>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <div id="link-thumb-preview-container" style="width:45px; height:45px; border-radius:8px; background:#eee; display:flex; justify-content:center; align-items:center; overflow:hidden; flex-shrink:0;">
                                    <i class="fas fa-image text-muted"></i>
                                </div>
                                <input type="file" name="link_thumb" class="form-control" style="background:#fff; margin-bottom:0;" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="save_bio_link" class="btn-sdash btn-sdash-primary mt-4 w-100" style="justify-content:center; padding:15px; border-radius:30px; font-size:1.1rem;"><i class="fas fa-save"></i> Simpan Tautan</button>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    // Tab Controller
    function switchBioTab(tabName) {
        document.querySelectorAll('.bio-tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.bio-tab-btn').forEach(el => {
            el.classList.remove('active');
            el.style.color = '#888';
        });

        document.getElementById('tab-' + tabName).classList.add('active');
        const activeBtn = document.querySelector(`.bio-tab-btn[onclick="switchBioTab('${tabName}')"]`);
        activeBtn.classList.add('active');
        activeBtn.style.color = '#fff';
        
        // Hide/Show Device Preview based on Tab
        if(tabName === 'shortener') {
            document.getElementById('devicePreviewPanel').style.display = 'none';
        } else {
            document.getElementById('devicePreviewPanel').style.display = 'block';
        }
        
        // Update URL parameter without reload (HTML5 History API)
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.pushState({}, '', url);
    }

    // Modal Logic & Form Visibility
    const modal = document.getElementById('bioModalOverlay');
    const viewSelector = document.getElementById('modalViewSelector');
    const viewEditor = document.getElementById('modalViewEditor');
    const modalTitle = document.getElementById('modalTitle');
    const backBtn = document.getElementById('btnBackToSelector');

    const fieldGroups = {
        'url': document.getElementById('field_general_url'),
        'social': document.getElementById('field_general_url'),
        'event': document.getElementById('field_general_url'),
        'product': document.getElementById('field_product'),
        'pdf': document.getElementById('field_pdf'),
        'contact': document.getElementById('field_contact'),
        'text': document.getElementById('field_text'),
        'location': document.getElementById('field_location'),
        'folder': null 
    };

    function resetFields() {
        document.querySelectorAll('.dynamic-field-group').forEach(el => el.classList.remove('active'));
        document.getElementById('link_url').removeAttribute('required');
    }

    function openBioModal(mode, data = null) {
        modal.classList.add('active');
        
        if (mode === 'add_select') {
            viewSelector.style.display = 'block';
            viewEditor.style.display = 'none';
            document.getElementById('quickAddUrl').value = '';
            modalTitle.innerText = 'Tambahkan Tautan Baru';
        } 
        else if (mode === 'edit' && data) {
            viewSelector.style.display = 'none';
            viewEditor.style.display = 'block';
            backBtn.style.display = 'none'; 
            
            document.getElementById('advancedBioForm').reset();
            document.getElementById('bio_link_id').value = data.id;
            document.getElementById('link_title').value = data.title;
            document.getElementById('link_subtitle').value = data.sub;
            document.getElementById('link_action').value = data.act;
            document.getElementById('link_parent').value = data.parent;
            document.getElementById('real_link_type').value = data.type;
            
            if(data.type !== 'folder') document.getElementById('link_url').value = data.url;
            if(data.price) document.getElementById('link_price').value = data.price;
            if(data.contact_type) document.getElementById('link_contact_type').value = data.contact_type;
            if(data.contact_val) document.getElementById('link_contact_val').value = data.contact_val;
            if(data.text_content) document.getElementById('link_text_content').value = data.text_content;
            
            setupEditorVisibility(data.type);
            
            if(data.type === 'pdf' && data.url) {
                if(data.url.includes('drive.google') || data.url.includes('dropbox') || data.url.includes('1drv')) {
                    document.getElementById('link_cloud_url').value = data.url;
                    document.getElementById('pdfCurrentLink').style.display = 'none';
                } else {
                    document.getElementById('pdfCurrentLink').style.display = 'block';
                    document.querySelector('#pdfCurrentLink a').href = data.url;
                }
            }
            
            document.getElementById('link-thumb-preview-container').innerHTML = '<i class="fas fa-image text-muted"></i>';
            modalTitle.innerText = 'Edit ' + data.type.toUpperCase();
        }
    }

    function openEditorView(type) {
        viewSelector.style.display = 'none';
        viewEditor.style.display = 'block';
        backBtn.style.display = 'inline-flex';
        
        document.getElementById('advancedBioForm').reset();
        document.getElementById('bio_link_id').value = '0';
        document.getElementById('real_link_type').value = type;
        document.getElementById('link-thumb-preview-container').innerHTML = '<i class="fas fa-image text-muted"></i>';
        
        const quickUrl = document.getElementById('quickAddUrl').value;
        if(quickUrl && type !== 'folder' && type !== 'text' && type !== 'pdf') {
            document.getElementById('link_url').value = quickUrl;
        }
        
        setupEditorVisibility(type);
        modalTitle.innerText = 'Atur ' + type.toUpperCase();
    }

    function setupEditorVisibility(type) {
        resetFields();
        
        if(type === 'folder') {
            document.getElementById('field_parent').style.display = 'none';
        } else {
            document.getElementById('field_parent').style.display = 'block';
        }

        if(fieldGroups[type]) fieldGroups[type].classList.add('active');
        
        if(type === 'product' || type === 'location') {
            fieldGroups['url'].classList.add('active');
        }
        
        const urlInput = document.getElementById('link_url');
        if(['url', 'social', 'event', 'product', 'location'].includes(type)) {
            urlInput.setAttribute('required', 'required');
        }
    }

    function backToSelector() {
        viewSelector.style.display = 'block';
        viewEditor.style.display = 'none';
        modalTitle.innerText = 'Tambahkan Tautan Baru';
    }

    function closeBioModal() {
        modal.classList.remove('active');
    }

    function submitQuickAdd() {
        const val = document.getElementById('quickAddUrl').value;
        if(!val) { alert('Masukkan link terlebih dahulu!'); return; }
        openEditorView('url');
    }

    // Trigger Preloader saat form disubmit (Form Global Bio Link, Modals Bio Link, Shortlink)
    document.querySelectorAll('.bio-global-form, .bio-link-form').forEach(form => {
        form.addEventListener('submit', function() {
            document.getElementById('bio-preloader').classList.add('active');
        });
    });

    // ==========================================
    // QR CODE MODAL HANDLER
    // ==========================================
    const qrModal = document.getElementById('qrModal');
    function openQRModal(url, slug) {
        document.getElementById('qrImage').src = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=10&data=' + encodeURIComponent(url);
        document.getElementById('qrTitle').innerText = 'Kode QR /go/' + slug;
        document.getElementById('qrUrl').innerText = url;
        qrModal.classList.add('active');
    }
    function closeQRModal() {
        qrModal.classList.remove('active');
    }
    
    function copySlToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Tautan (' + text + ') berhasil disalin ke Clipboard!');
        }).catch(err => {
            // Fallback
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            alert('Tautan (' + text + ') berhasil disalin ke Clipboard!');
        });
    }

    // ==========================================
    // REALTIME LIVE PREVIEW LOKAL & IFRAME
    // ==========================================
    function setupLocalImagePreview(inputSelector, previewContainerId, isIframeBg = false, isIframeAvatar = false) {
        const input = document.querySelector(inputSelector);
        if (!input) return;
        
        input.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const resultData = e.target.result;
                    
                    // Update Local DOM
                    const previewEl = document.getElementById(previewContainerId);
                    if(previewEl) {
                        previewEl.innerHTML = `<img src="${resultData}" style="width:100%; height:100%; object-fit:cover; border-radius:inherit;">`;
                    }

                    // Update Iframe Realtime
                    try {
                        const iframeDoc = document.getElementById('bioPreviewIframe').contentWindow.document;
                        if (isIframeBg) {
                            iframeDoc.body.style.backgroundImage = `url('${resultData}')`;
                            iframeDoc.body.style.backgroundColor = 'transparent';
                        }
                        if (isIframeAvatar) {
                            const avatar = iframeDoc.querySelector('.profile-img');
                            if (avatar) avatar.src = resultData;
                        }
                    } catch (err) {}
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    setupLocalImagePreview('input[name="awor_bio_bg_image"]', 'bg-preview-container', true, false);
    setupLocalImagePreview('input[name="awor_bio_profile"]', 'profile-preview-container', false, true);
    setupLocalImagePreview('input[name="link_thumb"]', 'link-thumb-preview-container', false, false);

    function bindIframeTextUpdate(inputSelector, iframeTargetSelector, isBgColor = false) {
        const inputEl = document.querySelector(inputSelector);
        if(!inputEl) return;
        
        inputEl.addEventListener('input', function() {
            try {
                const iframeDoc = document.getElementById('bioPreviewIframe').contentWindow.document;
                if (isBgColor) {
                    iframeDoc.body.style.backgroundColor = this.value;
                    iframeDoc.body.style.backgroundImage = 'none'; 
                } else {
                    const targetEl = iframeDoc.querySelector(iframeTargetSelector);
                    if (targetEl) targetEl.innerText = this.value;
                }
            } catch(e) {}
        });
    }

    bindIframeTextUpdate('input[name="awor_bio_name"]', '.profile-name');
    bindIframeTextUpdate('textarea[name="awor_bio_desc"]', '.profile-desc');
    bindIframeTextUpdate('input[name="awor_bio_bg_color"]', 'body', true);
</script>