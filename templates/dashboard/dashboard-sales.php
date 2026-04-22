<?php
/**
 * Template Name: Dashboard Sales Online (Enhanced - FIXED with Add Product)
 * Deskripsi: Panel IT Support / Sales — Pengelola WooCommerce Lengkap. Kompatibel dengan HPOS WooCommerce.
 */
if ( ! is_user_logged_in() ) { wp_redirect( wp_login_url( get_permalink() ) ); exit; }

$current_user = wp_get_current_user();
$user_role    = $current_user->roles[0] ?? 'subscriber';
$is_admin     = current_user_can('administrator');
$is_it        = in_array($user_role, ['it_support','shop_manager']) || $is_admin;

if ( !$is_it ) wp_die('Akses ditolak. Halaman ini khusus Manajemen Web Store (IT Support / Sales Manager).');

$halaman = sanitize_text_field($_GET['halaman'] ?? 'dashboard');
$message = '';

$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : '';
/* ======================================================
   HELPER FUNCTIONS
====================================================== */
if ( ! function_exists('awor_sdash_alert') ) {
    function awor_sdash_alert($t, $m) {
        $icons = ['success'=>'fa-check-circle','danger'=>'fa-times-circle','info'=>'fa-info-circle','warning'=>'fa-exclamation-triangle'];
        $ic = $icons[$t] ?? 'fa-info-circle';
        return "<div class='sd-alert sd-alert-{$t}'><i class='fas {$ic}'></i> {$m}</div>";
    }
}
if ( ! function_exists('awor_sdash_rp') ) {
    function awor_sdash_rp($v) { return 'Rp ' . number_format(floatval($v), 0, ',', '.'); }
}
if ( ! function_exists('awor_sdash_badge') ) {
    function awor_sdash_badge($st) {
        $map = [
            'Menunggu'            => 'badge-warning',
            'Penjadwalan'         => 'badge-info',
            'Proses'              => 'badge-primary',
            'Selesai'             => 'badge-success',
            'Dibatalkan'          => 'badge-danger',
            'Menunggu Verifikasi' => 'badge-warning',
            'Diproses'            => 'badge-info',
            'Dikirim'             => 'badge-primary',
            'Sudah Dibayar'       => 'badge-teal',
            'Selesai (Diterima)'  => 'badge-success',
        ];
        $class = $map[$st] ?? 'badge-secondary';
        return "<span class='badge $class'>" . esc_html($st) . "</span>";
    }
}

/* ======================================================
   GALLERY UPLOAD HANDLER
====================================================== */
function awor_woo_handle_gallery_upload($file_array, $post_id) {
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );
    $attachment_ids = [];
    foreach ($file_array['name'] as $key => $value) {
        if ($file_array['name'][$key]) {
            $file = [
                'name'     => $file_array['name'][$key],
                'type'     => $file_array['type'][$key],
                'tmp_name' => $file_array['tmp_name'][$key],
                'error'    => $file_array['error'][$key],
                'size'     => $file_array['size'][$key]
            ];
            $_FILES = ["upload_gallery" => $file];
            $att_id = media_handle_upload("upload_gallery", $post_id);
            if (!is_wp_error($att_id)) $attachment_ids[] = $att_id;
        }
    }
    return implode(',', $attachment_ids);
}

/* ======================================================
   SAVE PRODUK (simple, variable, external)
====================================================== */
if ( isset($_POST['submit_woo']) && wp_verify_nonce($_POST['woo_nonce']??'', 'woo_save') ) {
    $title      = sanitize_text_field($_POST['woo_title']);
    $desc       = wp_kses_post($_POST['woo_desc']);
    $excerpt    = wp_kses_post($_POST['woo_excerpt']);
    $prod_type  = sanitize_text_field($_POST['product_type']);
    $status     = sanitize_text_field($_POST['post_status'] ?? 'publish');
    $featured   = isset($_POST['_featured']) ? 'yes' : 'no';

    $pid = wp_insert_post([
        'post_title'   => $title,
        'post_content' => $desc,
        'post_excerpt' => $excerpt,
        'post_status'  => $status,
        'post_type'    => 'product'
    ]);

    if ( $pid ) {
        wp_set_object_terms($pid, $prod_type, 'product_type');

        if ( $prod_type === 'simple' ) {
            $reg_price = sanitize_text_field($_POST['_regular_price']);
            $sal_price = sanitize_text_field($_POST['_sale_price']);
            update_post_meta($pid, '_regular_price', $reg_price);
            update_post_meta($pid, '_sale_price', $sal_price);
            update_post_meta($pid, '_price', !empty($sal_price) ? $sal_price : $reg_price);
            $manage_stock = isset($_POST['_manage_stock']) ? 'yes' : 'no';
            update_post_meta($pid, '_manage_stock', $manage_stock);
            if ($manage_stock === 'yes') {
                update_post_meta($pid, '_stock', intval($_POST['_stock']));
                update_post_meta($pid, '_stock_status', intval($_POST['_stock']) > 0 ? 'instock' : 'outofstock');
                update_post_meta($pid, '_low_stock_amount', intval($_POST['_low_stock_amount'] ?? 2));
            } else {
                update_post_meta($pid, '_stock_status', sanitize_text_field($_POST['_stock_status']));
            }
            update_post_meta($pid, '_backorders', sanitize_text_field($_POST['_backorders'] ?? 'no'));
        } elseif ( $prod_type === 'external' ) {
            $reg_price = sanitize_text_field($_POST['_regular_price']);
            update_post_meta($pid, '_regular_price', $reg_price);
            update_post_meta($pid, '_price', $reg_price);
            update_post_meta($pid, '_product_url', esc_url_raw($_POST['_product_url'] ?? ''));
            update_post_meta($pid, '_button_text', sanitize_text_field($_POST['_button_text'] ?? 'Buy Product'));
        }

        update_post_meta($pid, '_tax_status', sanitize_text_field($_POST['_tax_status']));
        update_post_meta($pid, '_tax_class', sanitize_text_field($_POST['_tax_class'] ?? ''));
        update_post_meta($pid, '_sku', sanitize_text_field($_POST['_sku']));
        update_post_meta($pid, '_sold_individually', isset($_POST['_sold_individually']) ? 'yes' : 'no');
        update_post_meta($pid, '_virtual', isset($_POST['_virtual']) ? 'yes' : 'no');
        update_post_meta($pid, '_downloadable', isset($_POST['_downloadable']) ? 'yes' : 'no');
        update_post_meta($pid, '_featured', $featured);
        update_post_meta($pid, '_purchase_note', sanitize_textarea_field($_POST['_purchase_note'] ?? ''));
        update_post_meta($pid, '_weight', sanitize_text_field($_POST['_weight']));
        update_post_meta($pid, '_length', sanitize_text_field($_POST['_length']));
        update_post_meta($pid, '_width', sanitize_text_field($_POST['_width']));
        update_post_meta($pid, '_height', sanitize_text_field($_POST['_height']));
        update_post_meta($pid, '_shipping_class', sanitize_text_field($_POST['_shipping_class'] ?? ''));
        update_post_meta($pid, '_visibility', sanitize_text_field($_POST['_catalog_visibility'] ?? 'visible'));
        update_post_meta($pid, '_upsell_ids', []);
        update_post_meta($pid, '_crosssell_ids', []);

        // ==========================================
        // ATRIBUT & VARIASI (SISTEM BARU - AUTO GENERATE)
        // ==========================================
        $attributes = [];
        $pos = 0;
        
        // 1. Simpan Atribut Global
        if ( !empty($_POST['attr_names']) ) {
            for($i = 0; $i < count($_POST['attr_names']); $i++) {
                $a_name = sanitize_text_field($_POST['attr_names'][$i]);
                $a_val  = sanitize_text_field($_POST['attr_values'][$i]);
                $a_vis  = isset($_POST['attr_visible'][$i]) ? 1 : 0;
                $a_var  = isset($_POST['attr_is_variation'][$i]) ? 1 : 0;
                
                if($a_name && $a_val) {
                    $attributes[sanitize_title($a_name)] = [
                        'name' => $a_name, 
                        'value' => $a_val, 
                        'position' => $pos++,
                        'is_visible' => $a_vis, 
                        'is_variation' => $a_var, 
                        'is_taxonomy' => 0
                    ];
                }
            }
        }
        
        update_post_meta($pid, '_product_attributes', $attributes);

        // 2. VARIASI - SISTEM BARU (dari generated variations)
        if ( $prod_type === 'variable' && !empty($_POST['generated_variations']) ) {
            $variations_data = json_decode(stripslashes($_POST['generated_variations']), true);
            $min_price = PHP_INT_MAX;

            if (is_array($variations_data)) {
                foreach ($variations_data as $var_data) {
                    if (empty($var_data['price']) || floatval($var_data['price']) <= 0) continue;

                    $combination_string = $var_data['combination'];
                    $v_price    = floatval($var_data['price']);
                    $v_saleprice= floatval($var_data['sale_price'] ?? 0);
                    $v_stock    = intval($var_data['stock'] ?? 0);
                    $v_sku      = sanitize_text_field($var_data['sku'] ?? '');
                    $v_weight   = sanitize_text_field($var_data['weight'] ?? '');

                    $variation_post = [
                        'post_title'   => $title . ' - ' . $combination_string,
                        'post_status'  => 'publish',
                        'post_parent'  => $pid,
                        'post_type'    => 'product_variation'
                    ];
                    $var_id = wp_insert_post($variation_post);

                    if ($var_id) {
                        // Parse attributes dari combination
                        $combo_parts = array_map('trim', explode(' | ', $combination_string));
                        $attr_index = 0;
                        
                        foreach ($attributes as $slug => $attr_data) {
                            if ($attr_data['is_variation'] == 1) {
                                $val_to_save = isset($combo_parts[$attr_index]) ? $combo_parts[$attr_index] : '';
                                if ($val_to_save) {
                                    update_post_meta($var_id, 'attribute_' . $slug, $val_to_save);
                                }
                                $attr_index++;
                            }
                        }

                        $effective_price = ($v_saleprice > 0) ? $v_saleprice : $v_price;
                        update_post_meta($var_id, '_price', $effective_price);
                        update_post_meta($var_id, '_regular_price', $v_price);
                        update_post_meta($var_id, '_sale_price', $v_saleprice > 0 ? $v_saleprice : '');
                        update_post_meta($var_id, '_manage_stock', 'yes');
                        update_post_meta($var_id, '_stock', $v_stock);
                        update_post_meta($var_id, '_stock_status', $v_stock > 0 ? 'instock' : 'outofstock');
                        if($v_sku)    update_post_meta($var_id, '_sku', $v_sku);
                        if($v_weight) update_post_meta($var_id, '_weight', $v_weight);
                        
                        if ($effective_price < $min_price) $min_price = $effective_price;
                    }
                }
            }
            
            if ($min_price !== PHP_INT_MAX) update_post_meta($pid, '_price', $min_price);
        }

        // KATEGORI, TAGS, GAMBAR
        if ( !empty($_POST['product_cat']) ) {
            wp_set_object_terms($pid, array_map('intval', $_POST['product_cat']), 'product_cat');
        }
        if ( !empty($_POST['product_tags']) ) {
            wp_set_object_terms($pid, sanitize_text_field($_POST['product_tags']), 'product_tag');
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        if ( !empty($_FILES['woo_img']['name']) ) {
            $att = media_handle_upload('woo_img', $pid);
            if (!is_wp_error($att)) set_post_thumbnail($pid, $att);
        }
        if ( !empty($_FILES['woo_gallery']['name'][0]) ) {
            $gallery_ids = awor_woo_handle_gallery_upload($_FILES['woo_gallery'], $pid);
            if ($gallery_ids) update_post_meta($pid, '_product_image_gallery', $gallery_ids);
        }

        if (!empty($_POST['_upsell_ids'])) {
            $ids = array_map('intval', explode(',', $_POST['_upsell_ids']));
            update_post_meta($pid, '_upsell_ids', $ids);
        }

        $message = awor_sdash_alert('success', "Produk <strong>$title</strong> berhasil disimpan ke Web Store!");
        $halaman = 'produk';
    }
}

/* ======================================================
   QUICK EDIT PRODUK
====================================================== */
if ( isset($_POST['quick_edit_product']) && wp_verify_nonce($_POST['qe_nonce']??'', 'qe_save') && class_exists('WooCommerce') ) {
    $pid = intval($_POST['qe_product_id']);
    $product = wc_get_product($pid);
    if ($product) {
        $product->set_regular_price(sanitize_text_field($_POST['qe_regular_price']));
        $product->set_sale_price(sanitize_text_field($_POST['qe_sale_price']));
        
        $manage_stock = isset($_POST['qe_manage_stock']) ? 'yes' : 'no';
        $product->set_manage_stock($manage_stock === 'yes');
        if ($manage_stock === 'yes') {
            $product->set_stock_quantity(intval($_POST['qe_stock']));
        } else {
            $product->set_stock_status(sanitize_text_field($_POST['qe_stock_status']));
        }
        
        // Update Foto (Jika ada)
        if ( !empty($_FILES['qe_image']['name']) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $att_id = media_handle_upload('qe_image', $pid);
            if (!is_wp_error($att_id)) {
                $product->set_image_id($att_id);
            }
        }
        $product->save();
        $message = awor_sdash_alert('success', "Produk <strong>{$product->get_name()}</strong> berhasil di-update via Quick Edit.");
    }
}

/* ======================================================
   HAPUS PRODUK
====================================================== */
if ( isset($_GET['del_id']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_woo_'.intval($_GET['del_id'])) ) {
    wp_delete_post(intval($_GET['del_id']), true);
    $message = awor_sdash_alert('info', "Produk berhasil dihapus permanen.");
    $halaman = 'produk';
}

/* ======================================================
   TAMBAH KATEGORI
====================================================== */
if ( isset($_POST['submit_cat']) && wp_verify_nonce($_POST['cat_nonce']??'', 'cat_save') ) {
    $cat_name  = sanitize_text_field($_POST['cat_name']);
    $cat_slug  = sanitize_title($_POST['cat_slug'] ?: $cat_name);
    $cat_desc  = sanitize_textarea_field($_POST['cat_desc']);
    $cat_parent= intval($_POST['cat_parent'] ?? 0);
    $term      = wp_insert_term($cat_name, 'product_cat', [
        'slug'        => $cat_slug,
        'description' => $cat_desc,
        'parent'      => $cat_parent
    ]);
    if (!is_wp_error($term)) {
        if (!empty($_FILES['cat_image']['name'])) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $att_id = media_handle_upload('cat_image', 0);
            if (!is_wp_error($att_id)) {
                update_term_meta($term['term_id'], 'thumbnail_id', $att_id);
            }
        }
        $message = awor_sdash_alert('success', "Kategori <strong>$cat_name</strong> berhasil dibuat.");
    } else {
        $message = awor_sdash_alert('danger', "Gagal membuat kategori: " . $term->get_error_message());
    }
}

/* ======================================================
   EDIT KATEGORI
====================================================== */
if ( isset($_POST['edit_cat']) && wp_verify_nonce($_POST['cat_nonce']??'', 'cat_save') ) {
    $term_id = intval($_POST['term_id']);
    $cat_name  = sanitize_text_field($_POST['cat_name']);
    $cat_slug  = sanitize_title($_POST['cat_slug']);
    $cat_desc  = sanitize_textarea_field($_POST['cat_desc']);
    
    $result = wp_update_term($term_id, 'product_cat', [
        'name' => $cat_name,
        'slug' => $cat_slug,
        'description' => $cat_desc
    ]);
    
    if (!is_wp_error($result)) {
        $message = awor_sdash_alert('success', "Kategori berhasil diupdate.");
    } else {
        $message = awor_sdash_alert('danger', "Gagal: " . $result->get_error_message());
    }
}

/* ======================================================
   HAPUS KATEGORI
====================================================== */
if ( isset($_GET['del_cat']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_cat_'.intval($_GET['del_cat'])) ) {
    wp_delete_term(intval($_GET['del_cat']), 'product_cat');
    $message = awor_sdash_alert('info', "Kategori berhasil dihapus.");
    $halaman = 'kategori';
}

/* ======================================================
   TAMBAH TAG
====================================================== */
if ( isset($_POST['submit_tag']) && wp_verify_nonce($_POST['tag_nonce']??'', 'tag_save') ) {
    $tag_name = sanitize_text_field($_POST['tag_name']);
    $tag_slug = sanitize_title($_POST['tag_slug'] ?: $tag_name);
    $tag_desc = sanitize_textarea_field($_POST['tag_desc']);
    $term     = wp_insert_term($tag_name, 'product_tag', ['slug' => $tag_slug, 'description' => $tag_desc]);
    if (!is_wp_error($term))
        $message = awor_sdash_alert('success', "Tag <strong>$tag_name</strong> berhasil ditambahkan.");
    else
        $message = awor_sdash_alert('danger', "Gagal: " . $term->get_error_message());
}

/* ======================================================
   HAPUS TAG
====================================================== */
if ( isset($_GET['del_tag']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_tag_'.intval($_GET['del_tag'])) ) {
    wp_delete_term(intval($_GET['del_tag']), 'product_tag');
    $message = awor_sdash_alert('info', "Tag berhasil dihapus.");
    $halaman = 'tags';
}

/* ======================================================
   UPDATE STATUS ORDER (Manual)
====================================================== */
if ( isset($_POST['update_order_status']) && wp_verify_nonce($_POST['order_nonce']??'', 'order_update') ) {
    $order_id = intval($_POST['order_id']);
    $new_status = sanitize_text_field($_POST['order_status']);
    $order = wc_get_order($order_id);
    if ($order) {
        $order->update_status($new_status);
        $message = awor_sdash_alert('success', "Status order #{$order_id} diubah menjadi {$new_status}.");
    }
}

/* ======================================================
   GENERATE AWB VIA AGENSHIPPING / RESI MANUAL
====================================================== */
if ( isset($_POST['generate_airwaybill']) && wp_verify_nonce($_POST['awb_nonce']??'', 'awb_gen') ) {
    $order_id = intval($_POST['order_id']);
    $awb_number = sanitize_text_field($_POST['awb_number'] ?? '');
    $courier = sanitize_text_field($_POST['courier'] ?? 'jne');
    
    $api_key = get_option('agenshipping_api_key', '');
    if ( empty($awb_number) && !empty($api_key) ) {
        $order = wc_get_order($order_id);
        if ($order) {
            $data = [
                'api_key'    => $api_key,
                'courier'    => $courier,
                'origin'     => get_option('woocommerce_store_address_city', 'Jakarta'),
                'destination'=> $order->get_shipping_city(),
                'weight'     => 1, 
                'order_id'   => $order_id
            ];
            $response = wp_remote_post('https://api.agenshipping.com/v1/create_waybill', [
                'body' => $data,
                'timeout' => 15
            ]);
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200) {
                $body = json_decode(wp_remote_retrieve_body($response), true);
                $awb_number = $body['awb_number'] ?? '';
            }
        }
    }
    if ( empty($awb_number) ) {
        $awb_number = 'AWR-' . strtoupper(uniqid());
    }
    
    // Simpan Resi dengan Kompatibilitas HPOS
    $order = wc_get_order($order_id);
    if ($order) {
        $order->update_meta_data('_awb_number', $awb_number);
        $order->update_meta_data('_courier', $courier);
        $order->save();
        $message = awor_sdash_alert('success', "Nomor resi untuk order #{$order_id} : {$awb_number}");
    }
}

/* ======================================================
   BUAT REQUEST SERVICE BARU (SALES)
====================================================== */
if ( isset($_POST['create_service_request']) && wp_verify_nonce($_POST['service_nonce']??'', 'service_create') ) {
    $nama_pic = sanitize_text_field($_POST['nama_pic']);
    $nama_cafe = sanitize_text_field($_POST['nama_cafe']);
    $mesin = sanitize_text_field($_POST['mesin']);
    $kendala = sanitize_textarea_field($_POST['kendala']);
    $no_hp = sanitize_text_field($_POST['no_hp']);

    $post_title = "Servis - " . $nama_cafe . " - " . $mesin;
    $post_content = "Nama: $nama_pic\nCafe: $nama_cafe\nMesin: $mesin\nKendala: $kendala\nNomor Hp: $no_hp";

    $sid = wp_insert_post([
        'post_title' => $post_title,
        'post_content' => $post_content,
        'post_type' => 'service_request',
        'post_status' => 'publish'
    ]);

    if ($sid) {
        update_post_meta($sid, 'awor_service_status', 'Menunggu');
        update_post_meta($sid, 'awor_service_nama_pic', $nama_pic);
        update_post_meta($sid, 'awor_service_nama_cafe', $nama_cafe);
        $message = awor_sdash_alert('success', "Service Request baru berhasil dibuat! (ID: #$sid)");
    } else {
        $message = awor_sdash_alert('danger', "Gagal membuat Service Request.");
    }
}

/* ======================================================
   UPDATE SERVICE REQUEST (SINKRONISASI STATUS)
====================================================== */
if ( isset($_POST['update_service_request']) && wp_verify_nonce($_POST['service_nonce']??'', 'service_update') ) {
    $service_id   = intval($_POST['service_id']);
    $new_status   = sanitize_text_field($_POST['service_status']);
    $template_id  = intval($_POST['service_template']);
    $estimasi_min = intval($_POST['estimasi_min']);
    $estimasi_max = intval($_POST['estimasi_max']);
    
    $feedback     = sanitize_textarea_field($_POST['awor_service_feedback'] ?? '');
    $sched_dt     = sanitize_text_field($_POST['awor_service_schedule_datetime'] ?? '');
    $technician   = sanitize_text_field($_POST['awor_service_technician'] ?? '');
    $sched_notes  = sanitize_textarea_field($_POST['awor_service_schedule_notes'] ?? '');

    if ( $service_id ) {
        update_post_meta( $service_id, 'awor_service_status', $new_status );
        
        if ( $template_id > 0 ) {
            wp_set_object_terms( $service_id, $template_id, 'template_perbaikan' );
        }
        
        update_post_meta( $service_id, 'awor_service_estimasi_min', $estimasi_min );
        update_post_meta( $service_id, 'awor_service_estimasi_max', $estimasi_max );
        update_post_meta( $service_id, 'awor_service_feedback', $feedback );
        update_post_meta( $service_id, 'awor_service_schedule_datetime', $sched_dt );
        update_post_meta( $service_id, 'awor_service_technician', $technician );
        update_post_meta( $service_id, 'awor_service_schedule_notes', $sched_notes );

        // AUTO SYNC: Jika ada jadwal diisi, otomatis set status Penjadwalan
        if (!empty($sched_dt) && $new_status === 'Menunggu') {
            update_post_meta( $service_id, 'awor_service_status', 'Penjadwalan' );
            $new_status = 'Penjadwalan';
        }

        $message = awor_sdash_alert('success', "Service request #{$service_id} berhasil diperbarui (Status: {$new_status}).");
    } else {
        $message = awor_sdash_alert('danger', "ID service tidak valid.");
    }
}

/* ======================================================
   AKSI CEPAT SERVICE: MULAI PERJALANAN & SELESAI
====================================================== */
if ( isset($_GET['action_service']) && isset($_GET['service_id']) && wp_verify_nonce($_GET['_wpnonce']??'', 'service_action_'.intval($_GET['service_id'])) ) {
    $service_id = intval($_GET['service_id']);
    $action = sanitize_text_field($_GET['action_service']);
    $current_status = get_post_meta($service_id, 'awor_service_status', true) ?: 'Menunggu';
    $now = current_time('mysql');

    if ($action === 'start_trip') {
        update_post_meta($service_id, 'awor_service_departure_time', $now);
        if ($current_status !== 'Proses') {
            update_post_meta($service_id, 'awor_service_status', 'Proses');
        }
        $message = awor_sdash_alert('success', "Teknisi mulai perjalanan. Status diubah menjadi 'Proses'.");
    } elseif ($action === 'finish_job') {
        update_post_meta($service_id, 'awor_service_completion_time', $now);
        update_post_meta($service_id, 'awor_service_status', 'Selesai');
        $message = awor_sdash_alert('success', "Pekerjaan selesai. Status diubah menjadi 'Selesai'.");
    }

    $halaman = 'service';
}

/* ======================================================
   SIMPAN PENGATURAN PEMBAYARAN
====================================================== */
if ( isset($_POST['submit_payment']) && wp_verify_nonce($_POST['pay_nonce']??'', 'pay_save') ) {
    $gateways = ['bacs','cheque','cod','paypal','midtrans','xendit'];
    foreach ($gateways as $gw) {
        if (isset($_POST["gw_enable_{$gw}"])) {
            update_option("woocommerce_{$gw}_settings", array_merge(
                get_option("woocommerce_{$gw}_settings", []),
                [
                    'enabled'      => 'yes',
                    'title'        => sanitize_text_field($_POST["gw_title_{$gw}"] ?? ''),
                    'description'  => sanitize_textarea_field($_POST["gw_desc_{$gw}"] ?? ''),
                    'instructions' => sanitize_textarea_field($_POST["gw_instructions_{$gw}"] ?? ''),
                ]
            ));
        } else {
            $current = get_option("woocommerce_{$gw}_settings", []);
            $current['enabled'] = 'no';
            update_option("woocommerce_{$gw}_settings", $current);
        }
        
        // Kompatibilitas Khusus Midtrans Plugin
        if ($gw === 'midtrans') {
            $midtrans_settings = get_option('woocommerce_midtrans_settings', []);
            if (!empty($_POST['midtrans_server_key'])) {
                $server_key = sanitize_text_field($_POST['midtrans_server_key']);
                $client_key = sanitize_text_field($_POST['midtrans_client_key']);
                $is_prod = isset($_POST['midtrans_is_production']) ? 'production' : 'sandbox';
                $midtrans_settings['server_key'] = $server_key;
                $midtrans_settings['client_key'] = $client_key;
                $midtrans_settings['server_key_v2'] = $server_key;
                $midtrans_settings['client_key_v2'] = $client_key;
                $midtrans_settings['environment'] = $is_prod;
                $midtrans_settings['select_midtrans_environment'] = $is_prod;
            }
            $midtrans_settings['enabled'] = isset($_POST['gw_enable_midtrans']) ? 'yes' : 'no';
            update_option('woocommerce_midtrans_settings', $midtrans_settings);
        }
        
        if ($gw === 'xendit' && !empty($_POST['xendit_api_key'])) {
            update_option('xendit_api_key', sanitize_text_field($_POST['xendit_api_key']));
        }
    }
    if (!empty($_POST['woocommerce_currency']))        update_option('woocommerce_currency', sanitize_text_field($_POST['woocommerce_currency']));
    if (!empty($_POST['woocommerce_currency_pos']))    update_option('woocommerce_currency_pos', sanitize_text_field($_POST['woocommerce_currency_pos']));
    if (!empty($_POST['woocommerce_price_thousand_sep'])) update_option('woocommerce_price_thousand_sep', sanitize_text_field($_POST['woocommerce_price_thousand_sep']));
    if (!empty($_POST['woocommerce_price_decimal_sep']))  update_option('woocommerce_price_decimal_sep', sanitize_text_field($_POST['woocommerce_price_decimal_sep']));
    if (!empty($_POST['woocommerce_price_num_decimals']))  update_option('woocommerce_price_num_decimals', intval($_POST['woocommerce_price_num_decimals']));

    $message = awor_sdash_alert('success', "Pengaturan pembayaran & mata uang berhasil disimpan.");
}

/* ======================================================
   ANALYTICS DATA (Kombinasi Raw SQL & WP Query HPOS)
====================================================== */
$total_products = wp_count_posts('product')->publish ?? 0;
$out_of_stock   = (int) (new WP_Query(['post_type'=>'product','posts_per_page'=>-1,'meta_query'=>[['key'=>'_stock_status','value'=>'outofstock']]]))->found_posts;
$total_cats     = wp_count_terms(['taxonomy'=>'product_cat']);
$total_tags     = wp_count_terms(['taxonomy'=>'product_tag']);

global $wpdb;
$sales_30d = $wpdb->get_results("
    SELECT DATE(p.post_date) as order_date, 
           COUNT(p.ID) as total_orders,
           SUM(pm.meta_value) as total_revenue
    FROM {$wpdb->posts} p
    JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_order_total')
    WHERE p.post_type = 'shop_order'
      AND p.post_status IN ('wc-completed','wc-processing')
      AND p.post_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(p.post_date)
    ORDER BY order_date ASC
");
$revenue_month = $wpdb->get_var("
    SELECT SUM(pm.meta_value)
    FROM {$wpdb->posts} p
    JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_order_total')
    WHERE p.post_type = 'shop_order'
      AND p.post_status IN ('wc-completed','wc-processing')
      AND MONTH(p.post_date) = MONTH(NOW()) AND YEAR(p.post_date) = YEAR(NOW())
") ?? 0;
$orders_month = $wpdb->get_var("
    SELECT COUNT(*) FROM {$wpdb->posts}
    WHERE post_type = 'shop_order'
      AND post_status IN ('wc-completed','wc-processing')
      AND MONTH(post_date) = MONTH(NOW()) AND YEAR(post_date) = YEAR(NOW())
") ?? 0;

$top_products = $wpdb->get_results("
    SELECT p.post_title, SUM(oim.meta_value) as total_sold
    FROM {$wpdb->posts} p
    JOIN {$wpdb->prefix}woocommerce_order_items oi ON oi.order_item_name = p.post_title
    JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON (oim.order_item_id = oi.order_item_id AND oim.meta_key = '_qty')
    GROUP BY p.post_title
    ORDER BY total_sold DESC
    LIMIT 5
");

$chart_labels   = [];
$chart_revenue  = [];
$chart_orders   = [];
foreach ($sales_30d as $row) {
    $chart_labels[]  = date('d/m', strtotime($row->order_date));
    $chart_revenue[] = floatval($row->total_revenue);
    $chart_orders[]  = intval($row->total_orders);
}

$paged_orders = max(1, intval($_GET['opaged']??1));

$service_query_all = new WP_Query([
    'post_type'      => 'service_request',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
]);
$total_services = $service_query_all->found_posts;

get_header(); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
/* ============================================================
   DESIGN SYSTEM — AWOR COFFEE WEB STORE PORTAL
============================================================ */
:root {
  --bg:          #f8f9fc;
  --bg-panel:    #ffffff;
  --bg-card:     #ffffff;
  --bg-input:    #f2f4f8;
  --border:      #e2e8f0;
  --border-lite: #edf2f7;
  --text:        #1a202c;
  --text-muted:  #4a5568;
  --text-dim:    #718096;
  --gold:        #b8865a;
  --gold-light:  #d4a373;
  --gold-dim:    rgba(184,134,90,0.1);
  --green:       #2c7a4d;
  --green-dim:   rgba(44,122,77,0.08);
  --red:         #c53030;
  --red-dim:     rgba(197,48,48,0.08);
  --blue:        #2b6cb0;
  --blue-dim:    rgba(43,108,176,0.08);
  --yellow:      #d69e2e;
  --yellow-dim:  rgba(214,158,46,0.08);
  --radius:      10px;
  --radius-sm:   6px;
  --shadow:      0 4px 12px rgba(0,0,0,0.05);
  --font:        'Outfit', sans-serif;
  --font-mono:   'JetBrains Mono', monospace;
  --sidebar-w:   250px;
  --header-h:    58px;
}

*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }

body.page-template-dashboard-sales-online {
  margin: 0; padding: 0;
  font-family: var(--font);
  background: var(--bg);
  color: var(--text);
  font-size: 14px;
  line-height: 1.6;
}

/* Pastikan container full width (Override Tema) */
.site-main, .content-area, .site-content, .container, .page-wrapper, .entry-content, .post-content, .wrapper, main, article {
    max-width: 100% !important;
    width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
}
.entry-header, .page-header, .post-header, .page-title, .entry-title { display: none !important; }

::-webkit-scrollbar { width: 5px; height: 5px; }
::-webkit-scrollbar-track { background: #f1f1f1; }
::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 4px; }

.sdash-root { display: flex; min-height: 100vh; overflow-x: hidden; }

/* SIDEBAR */
.sdash-sidebar {
  width: var(--sidebar-w);
  flex-shrink: 0;
  background: var(--bg-panel);
  border-right: 1px solid var(--border);
  position: fixed;
  top: 0; left: 0; bottom: 0;
  display: flex; flex-direction: column;
  overflow-y: auto; z-index: 200;
  box-shadow: 2px 0 8px rgba(0,0,0,0.02);
  transition: transform 0.3s ease;
}
.sdash-logo {
  padding: 20px 18px 16px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 12px;
}
.sdash-logo-mark {
  width: 34px; height: 34px; border-radius: 8px;
  background: var(--gold); display: flex;
  align-items: center; justify-content: center;
  color: #fff; font-weight: 800; font-size: 16px;
}
.sdash-logo-text { font-size: .88rem; font-weight: 700; line-height: 1.2; color: var(--text); }
.sdash-logo-text small { font-size: .68rem; color: var(--text-muted); font-weight: 400; }

.sdash-user {
  padding: 14px 16px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 10px;
}
.sdash-avatar {
  width: 34px; height: 34px; border-radius: 50%;
  background: linear-gradient(135deg, var(--gold), #9c6b3e);
  color: #fff; display: flex; align-items: center;
  justify-content: center; font-weight: 800; font-size: 14px;
}
.sdash-user-info .u-name { font-size: .82rem; font-weight: 600; line-height: 1.2; color: var(--text); }
.sdash-user-info .u-role {
  font-size: .65rem; color: var(--gold);
  text-transform: uppercase; letter-spacing: 1px;
}

.sdash-section-label {
  padding: 16px 16px 6px;
  font-size: .62rem; text-transform: uppercase; letter-spacing: 2px;
  color: var(--text-dim); font-weight: 700;
}
.sdash-nav { padding: 0 8px; }
.sdash-nav-link {
  display: flex; align-items: center; gap: 10px;
  padding: 9px 10px; border-radius: var(--radius-sm);
  color: var(--text-muted); text-decoration: none;
  font-weight: 500; font-size: .83rem;
  transition: all .15s; margin-bottom: 1px;
}
.sdash-nav-link:hover { background: rgba(0,0,0,0.04); color: var(--text); }
.sdash-nav-link.active { background: var(--gold-dim); color: var(--gold); font-weight: 600; }
.sdash-nav-link .nav-icon { width: 16px; text-align: center; font-size: .8rem; }

.sdash-sidebar-footer {
  margin-top: auto; padding: 12px 8px;
  border-top: 1px solid var(--border);
}
.sdash-sidebar-footer a {
  display: flex; align-items: center; gap: 8px;
  color: var(--text-muted); font-size: .8rem;
  text-decoration: none; padding: 7px 10px;
  border-radius: var(--radius-sm);
}
.sdash-sidebar-footer a:hover { background: rgba(0,0,0,0.04); color: var(--text); }

/* MAIN WRAP */
.sdash-main-wrap {
  flex: 1;
  margin-left: var(--sidebar-w);
  display: flex; flex-direction: column;
  min-height: 100vh;
  min-width: 0;
}

/* Fix Header Overlap */
.sdash-header {
  min-height: var(--header-h);
  height: auto;
  background: var(--bg-panel);
  border-bottom: 1px solid var(--border);
  padding: 10px 28px;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; 
  gap: 15px;
  position: sticky; top: 0; z-index: 100;
  box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}
.sdash-header h1 { font-size: .92rem; font-weight: 700; margin: 0; color: var(--text); display: flex; align-items: center; }
.sdash-header .breadcrumb { font-size: .72rem; color: var(--text-muted); margin-top: 1px; }
.header-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    font-size: 1.2rem;
    color: var(--text);
    cursor: pointer;
    padding: 0;
    margin-right: 15px;
}

.sdash-main { flex: 1; padding: 24px 28px; overflow-x: hidden; }

/* ALERTS */
.sd-alert {
  padding: 11px 14px; border-radius: var(--radius-sm);
  margin-bottom: 18px; font-size: .83rem; font-weight: 500;
  display: flex; align-items: flex-start; gap: 9px; border-left: 3px solid;
}
.sd-alert-success { background: #e6f7e6; color: #2c7a4d; border-color: #2c7a4d; }
.sd-alert-danger  { background: #ffe6e6; color: #c53030; border-color: #c53030; }
.sd-alert-info    { background: #e6f0ff; color: #2b6cb0; border-color: #2b6cb0; }
.sd-alert-warning { background: #fff4e6; color: #d69e2e; border-color: #d69e2e; }

/* BUTTONS */
.btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 16px; border-radius: var(--radius-sm);
  font-family: var(--font); font-weight: 600; font-size: .8rem;
  border: none; cursor: pointer; text-decoration: none;
  transition: all .15s; white-space: nowrap;
}
.btn-primary   { background: var(--gold); color: #fff; }
.btn-primary:hover { background: #9c6b3e; }
.btn-info      { background: #3b82f6; color: #fff; }
.btn-info:hover{ background: #2563eb; }
.btn-dark      { background: #e2e8f0; color: var(--text); border: 1px solid var(--border); }
.btn-dark:hover{ background: #cbd5e0; }
.btn-danger    { background: #ffe6e6; color: #c53030; border: 1px solid #feb2b2; }
.btn-danger:hover { background: #fed7d7; }
.btn-success   { background: #e6f7e6; color: #2c7a4d; border: 1px solid #b2f0b2; }
.btn-outline   { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
.btn-outline:hover { color: var(--text); border-color: var(--gold); }
.btn-sm        { padding: 5px 10px; font-size: .74rem; }
.btn-lg        { padding: 11px 22px; font-size: .9rem; }
.btn-block     { width: 100%; justify-content: center; }

/* CARDS */
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  margin-bottom: 20px;
  box-shadow: var(--shadow);
}
.card-header {
  padding: 14px 18px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.card-header h2 { font-size: .88rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 8px; color: var(--text); }
.card-header h2 i { color: var(--gold); font-size: .82rem; }
.card-body { padding: 18px; }

/* Toggles Header */
.toggle-header { cursor: pointer; transition: background 0.3s; user-select: none; }
.toggle-header:hover { background: #f8fafc; }
.toggle-icon { transition: transform 0.3s; }

/* STAT CARDS */
.stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px; margin-bottom: 22px; }
.stat-card {
  background: var(--bg-card); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 16px 18px;
  position: relative; overflow: hidden;
  box-shadow: var(--shadow);
}
.stat-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0;
  height: 2px; background: var(--accent-color, var(--gold));
}
.stat-card .sc-icon {
  width: 36px; height: 36px; border-radius: 8px;
  background: var(--accent-dim, var(--gold-dim));
  color: var(--accent-color, var(--gold));
  display: flex; align-items: center; justify-content: center;
  font-size: .9rem; margin-bottom: 12px;
}
.stat-card .sc-value { font-size: 1.55rem; font-weight: 800; line-height: 1; font-family: var(--font-mono); color: var(--text); }
.stat-card .sc-label { font-size: .72rem; color: var(--text-muted); margin-top: 4px; font-weight: 500; }

/* CHARTS */
.chart-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 18px; margin-bottom: 22px; }
.chart-wrap { position: relative; height: 240px; }

/* TABLES */
.sdash-table { width: 100%; border-collapse: collapse; font-size: .82rem; min-width: 700px; }
.sdash-table th {
  text-align: left; padding: 10px 14px;
  border-bottom: 1px solid var(--border);
  color: var(--text-muted); font-size: .68rem;
  text-transform: uppercase; letter-spacing: 1px; font-weight: 600;
}
.sdash-table td { padding: 11px 14px; border-bottom: 1px solid var(--border-lite); vertical-align: middle; color: var(--text); }
.sdash-table tr:hover td { background: rgba(0,0,0,0.02); }
.table-scroll { overflow-x: auto; width: 100%; }

.prod-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
.prod-thumb-empty { width: 50px; height: 50px; background: var(--bg-input); border-radius: 6px; display: flex; align-items: center; justify-content: center; color: var(--text-dim); }
.stock-pill { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: .75rem; font-weight: 700; background: rgba(0,0,0,0.05); }

/* BADGES */
.badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 2px 8px; border-radius: 20px;
  font-size: .67rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
}
.badge-green  { background: var(--green); color: #fff; }
.badge-red    { background: var(--red); color: #fff; }
.badge-yellow { background: var(--yellow); color: #fff; }
.badge-blue   { background: var(--blue); color: #fff; }
.badge-gold   { background: var(--gold); color: #fff; }
.badge-warning{ background: #f59e0b; color: #fff; }
.badge-info   { background: #3b82f6; color: #fff; }
.badge-primary{ background: #2b6cb0; color: #fff; }
.badge-success{ background: #2c7a4d; color: #fff; }
.badge-danger { background: #c53030; color: #fff; }
.badge-teal   { background: #0d9488; color: #fff; }
.badge-secondary { background: #6b7280; color: #fff; }

/* FORM CONTROLS */
.sdash-form label { display: block; font-size: .73rem; font-weight: 600; color: var(--text-muted); margin-bottom: 5px; }
.sdash-form .form-control, .form-control {
  background: var(--bg-input); border: 1px solid var(--border);
  border-radius: var(--radius-sm); padding: 8px 12px;
  font-family: var(--font); font-size: .83rem; color: var(--text);
  width: 100%; margin-bottom: 14px; transition: border-color .15s;
}
.sdash-form .form-control:focus, .form-control:focus { border-color: var(--gold); outline: none; color: var(--text); background: #fff; }

.row-g { display: grid; gap: 15px; }
.row-g-2 { grid-template-columns: 1fr 1fr; }
.row-g-3 { grid-template-columns: repeat(3, 1fr); }
.row-g-4 { grid-template-columns: repeat(4, 1fr); }

/* MODALS */
.sdash-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; }
.sdash-modal-dialog { background: var(--bg-card); border-radius: var(--radius); width: 90%; max-width: 600px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
.sdash-modal-content { display: flex; flex-direction: column; }
.sdash-modal-header { padding: 15px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.sdash-modal-header h5 { margin: 0; font-size: 1rem; font-weight: 700; color: var(--text); }
.sdash-btn-close { background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-muted); }
.sdash-modal-body { padding: 20px; max-height: 70vh; overflow-y: auto; }
.sdash-modal-footer { padding: 15px 20px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; background: #f8fafc; }

/* WOOCOMMERCE METABOX STYLE */
.woo-layout { display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start; }
.woo-metabox { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 18px; overflow: hidden; }
.woo-metabox-header { background: #fafbfc; padding: 12px 16px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 12px; font-size: .83rem; font-weight: 600; color: var(--text); }
.woo-metabox-header select { padding: 4px 8px; border-radius: 4px; border: 1px solid var(--border); background: var(--bg-input); font-size: .8rem; }
.woo-metabox-body { display: flex; min-height: 320px; }
.woo-tabs { width: 160px; flex-shrink: 0; background: #fafbfc; border-right: 1px solid var(--border); margin: 0; padding: 8px 0; list-style: none; }
.woo-tabs li { padding: 9px 14px; font-size: .78rem; font-weight: 500; color: var(--text-muted); cursor: pointer; display: flex; align-items: center; gap: 7px; transition: all .15s; position: relative; }
.woo-tabs li:hover { background: rgba(0,0,0,0.02); color: var(--text); }
.woo-tabs li.active { color: var(--gold); background: var(--gold-dim); border-left: 2px solid var(--gold); }
.woo-tab-content { flex: 1; padding: 18px; display: none; overflow-y: auto; }
.woo-tab-content.active { display: block; }
.woo-field-row { display: flex; align-items: center; margin-bottom: 14px; gap: 12px; }
.woo-field-row > label { width: 160px; flex-shrink: 0; font-size: .75rem; font-weight: 600; color: var(--text-muted); margin: 0; }
.woo-field-row > .form-control { flex: 1; margin: 0; }
.checkbox-wrap { font-size: .8rem; display: flex; align-items: center; gap: 6px; font-weight: normal; margin-bottom: 8px; }

/* SIDE PANELS */
.side-panel { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 15px; margin-bottom: 15px; box-shadow: var(--shadow); }
.side-panel h3 { margin: 0 0 12px; font-size: .82rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; border-bottom: 1px solid var(--border); padding-bottom: 9px; }

/* CAT CHECKLIST */
.cat-checklist { max-height: 200px; overflow-y: auto; }

/* VARIATION MATRIX */
.variation-generator-wrap { background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 15px; margin-top: 15px; }
.variation-generator-wrap h4 { margin: 0 0 12px; font-size: .9rem; color: var(--gold); display: flex; align-items: center; gap: 8px; }
.variation-matrix-table { width: 100%; border-collapse: collapse; font-size: .78rem; margin-top: 12px; }
.variation-matrix-table th { background: #f8fafc; padding: 8px 10px; text-align: left; font-weight: 600; border: 1px solid var(--border); color: var(--text-muted); font-size: .7rem; }
.variation-matrix-table td { padding: 6px 8px; border: 1px solid var(--border); }
.variation-matrix-table input[type="number"], .variation-matrix-table input[type="text"] { width: 100%; padding: 4px 6px; border: 1px solid var(--border); border-radius: 4px; font-size: .75rem; }
.var-combo-label { font-weight: 600; color: var(--text); background: #f0f4f8; padding: 6px 10px; border-radius: 4px; }

.progress { height: 6px; background: #e2e8f0; border-radius: 10px; overflow: hidden; }
.progress-bar { height: 100%; background: linear-gradient(90deg, var(--gold), var(--gold-light)); transition: width .3s; }

/* RESPONSIVE */
@media (max-width: 1100px) { .woo-layout { grid-template-columns: 1fr; } }
@media (max-width: 992px) { 
  .mobile-menu-btn { display: block; }
  .sdash-sidebar { transform: translateX(-100%); }
  .sdash-sidebar.show { transform: translateX(0); }
  .sdash-main-wrap { margin-left: 0; }
  .header-actions { width: 100%; justify-content: flex-start; }
}
@media (max-width: 700px) {
  .chart-grid { grid-template-columns: 1fr; } 
  .stat-grid { grid-template-columns: repeat(2,1fr); }
  .row-g-2, .row-g-3, .row-g-4 { grid-template-columns: 1fr; }
  .woo-metabox-body { flex-direction: column; }
  .woo-tabs { width: 100%; display: flex; flex-wrap: wrap; border-right: none; border-bottom: 1px solid var(--border); }
}
</style>

<div class="sdash-root">
<aside class="sdash-sidebar" id="mainSidebar">
    <div class="sdash-logo">
        <div class="sdash-logo-mark">A</div>
        <div class="sdash-logo-text">Awor Coffee<small>Web Store Portal</small></div>
    </div>
    <div class="sdash-user">
        <div class="sdash-avatar"><?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?></div>
        <div class="sdash-user-info">
            <div class="u-name"><?php echo esc_html($current_user->display_name); ?></div>
            <div class="u-role">IT & Web Support</div>
        </div>
    </div>
    <nav class="sdash-nav">
        <div class="sdash-section-label">Utama</div>
        <a href="?halaman=dashboard" class="sdash-nav-link <?php echo $halaman==='dashboard'?'active':''; ?>"><i class="fas fa-gauge-high nav-icon"></i> Dashboard</a>
        <div class="sdash-section-label">Katalog</div>
        <a href="?halaman=produk" class="sdash-nav-link <?php echo $halaman==='produk'?'active':''; ?>"><i class="fas fa-boxes nav-icon"></i> Semua Produk</a>
        <a href="?halaman=tambah" class="sdash-nav-link <?php echo $halaman==='tambah'?'active':''; ?>"><i class="fas fa-plus-circle nav-icon"></i> Upload Produk</a>
        <a href="?halaman=kategori" class="sdash-nav-link <?php echo $halaman==='kategori'?'active':''; ?>"><i class="fas fa-folder nav-icon"></i> Kategori</a>
        <a href="?halaman=tags" class="sdash-nav-link <?php echo $halaman==='tags'?'active':''; ?>"><i class="fas fa-tags nav-icon"></i> Tags</a>
        <div class="sdash-section-label">Penjualan</div>
        <a href="?halaman=orders" class="sdash-nav-link <?php echo $halaman==='orders'?'active':''; ?>"><i class="fas fa-shopping-cart nav-icon"></i> Pesanan</a>
        <a href="?halaman=service" class="sdash-nav-link <?php echo $halaman==='service'?'active':''; ?>"><i class="fas fa-tools nav-icon"></i> Service Request</a>
        <div class="sdash-section-label">Analitik</div>
        <a href="?halaman=laporan" class="sdash-nav-link <?php echo $halaman==='laporan'?'active':''; ?>"><i class="fas fa-chart-line nav-icon"></i> Laporan Penjualan</a>
        <div class="sdash-section-label">Pengaturan</div>
        <a href="?halaman=pembayaran" class="sdash-nav-link <?php echo $halaman==='pembayaran'?'active':''; ?>"><i class="fas fa-credit-card nav-icon"></i> Pembayaran</a>
    </nav>
    <div class="sdash-sidebar-footer">
        <a href="<?php echo home_url(); ?>"><i class="fas fa-arrow-left"></i> Kembali ke Website</a>
        <a href="<?php echo admin_url(); ?>"><i class="fas fa-tachometer-alt"></i> WP Admin</a>
        <a href="<?php echo wp_logout_url(home_url()); ?>"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</aside>

<div class="sdash-main-wrap">
    <header class="sdash-header">
        <div style="display:flex; align-items:center;">
            <button id="mobile-menu-btn" class="mobile-menu-btn"><i class="fas fa-bars"></i></button>
            <div>
                <h1><?php 
                $page_title_map = [
                    'dashboard'   => 'Dashboard',
                    'produk'      => 'Semua Produk',
                    'tambah'      => 'Upload Produk',
                    'kategori'    => 'Kategori Produk',
                    'tags'        => 'Tags Produk',
                    'orders'      => 'Pesanan',
                    'service'     => 'Service Request',
                    'laporan'     => 'Laporan Penjualan',
                    'pembayaran'  => 'Pengaturan Pembayaran',
                ];
                echo esc_html($page_title_map[$halaman] ?? ucfirst($halaman)); 
                ?></h1>
                <div class="breadcrumb">Awor Coffee › Web Store › <?php echo esc_html($page_title_map[$halaman] ?? ucfirst($halaman)); ?></div>
            </div>
        </div>
        <div class="header-actions">
            <?php if ($halaman === 'produk') : ?>
            <a href="?halaman=tambah" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Produk</a>
            <?php elseif ($halaman === 'kategori') : ?>
            <a href="#form-kategori" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Kategori</a>
            <?php elseif ($halaman === 'tags') : ?>
            <a href="#form-tags" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Tag</a>
            <?php elseif ($halaman === 'service') : ?>
            <button type="button" class="btn btn-success" onclick="document.getElementById('form-create-service').style.display='block'"><i class="fas fa-plus"></i> Buat Request Servis</button>
            <a href="?halaman=service" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Refresh</a>
            <?php endif; ?>
            <span style="color:var(--text-dim);font-size:.75rem;"><?php echo date('d M Y'); ?></span>
        </div>
    </header>
    <main class="sdash-main">
        <?php echo $message; ?>

        <?php // ========================================== DASHBOARD ========================================== ?>
        <?php if ($halaman === 'dashboard') : ?>
        <div class="stat-grid">
            <div class="stat-card" style="--accent-color:var(--gold);--accent-dim:var(--gold-dim);"><div class="sc-icon"><i class="fas fa-coins"></i></div><div class="sc-value"><?php echo 'Rp '.number_format($revenue_month,0,',','.'); ?></div><div class="sc-label">Pendapatan Bulan Ini</div></div>
            <div class="stat-card" style="--accent-color:var(--green);--accent-dim:var(--green-dim);"><div class="sc-icon"><i class="fas fa-shopping-bag"></i></div><div class="sc-value"><?php echo number_format($orders_month); ?></div><div class="sc-label">Order Bulan Ini</div></div>
            <div class="stat-card" style="--accent-color:var(--blue);--accent-dim:var(--blue-dim);"><div class="sc-icon"><i class="fas fa-boxes"></i></div><div class="sc-value"><?php echo $total_products; ?></div><div class="sc-label">Total Produk Live</div></div>
            <div class="stat-card" style="--accent-color:var(--red);--accent-dim:var(--red-dim);"><div class="sc-icon"><i class="fas fa-exclamation-triangle"></i></div><div class="sc-value"><?php echo $out_of_stock; ?></div><div class="sc-label">Stok Habis</div></div>
        </div>
        <div class="chart-grid">
            <div class="card">
                <div class="card-header toggle-header">
                    <h2><i class="fas fa-chart-area"></i> Pendapatan & Order — 30 Hari Terakhir</h2>
                    <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
                </div>
                <div class="card-body"><div class="chart-wrap"><canvas id="revenueChart"></canvas></div></div>
            </div>
            <div class="card">
                <div class="card-header toggle-header">
                    <h2><i class="fas fa-trophy"></i> Produk Terlaris</h2>
                    <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
                </div>
                <div class="card-body">
                    <?php $max_sold = !empty($top_products) ? max(array_column((array)$top_products, 'total_sold')) : 1; foreach ($top_products as $tp): $pct = ($max_sold > 0) ? round(($tp->total_sold / $max_sold) * 100) : 0; ?>
                    <div style="margin-bottom:14px;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;"><span style="font-size:.8rem;font-weight:600;"><?php echo esc_html($tp->post_title); ?></span><span class="badge badge-gold"><?php echo $tp->total_sold; ?> terjual</span></div><div class="progress"><div class="progress-bar" style="width:<?php echo $pct; ?>%"></div></div></div>
                    <?php endforeach; if (empty($top_products)) echo '<p style="color:var(--text-muted);text-align:center;">Belum ada data penjualan.</p>'; ?>
                </div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const GOLD='#d4a373', GREEN='#34d399', gridColor='rgba(0,0,0,0.05)';
            Chart.defaults.color='#9ca3af'; Chart.defaults.font.family='Outfit, sans-serif';
            const rCtx=document.getElementById('revenueChart'); if(rCtx){
                new Chart(rCtx,{type:'bar',data:{labels:<?php echo json_encode($chart_labels); ?>,datasets:[{label:'Pendapatan (Rp)',data:<?php echo json_encode($chart_revenue); ?>,backgroundColor:'rgba(212,163,115,.25)',borderColor:GOLD,borderWidth:2,borderRadius:4,yAxisID:'y'},{label:'Jumlah Order',data:<?php echo json_encode($chart_orders); ?>,type:'line',borderColor:GREEN,backgroundColor:'rgba(52,211,153,.1)',borderWidth:2,pointRadius:3,fill:true,tension:0.4,yAxisID:'y1'}]},options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},plugins:{legend:{position:'top',labels:{boxWidth:10,font:{size:11}}}},scales:{x:{grid:{color:gridColor},ticks:{font:{size:10}}},y:{position:'left',grid:{color:gridColor},ticks:{font:{size:10},callback:v=>'Rp'+(v>=1000000?(v/1000000).toFixed(1)+'jt':(v/1000).toFixed(0)+'rb')}},y1:{position:'right',grid:{display:false},ticks:{font:{size:10}}}}})}
        });
        </script>

        <?php // ========================================== PRODUK LIST + QUICK EDIT ========================================== ?>
        <?php elseif ($halaman === 'produk') : ?>
        
        <?php
        // Handler Quick Edit (dipisah ke sini agar lebih terorganisir)
        if ( isset($_POST['quick_edit_product']) && wp_verify_nonce($_POST['woo_nonce']??'', 'woo_save') ) {
            $pid = intval($_POST['product_id']);
            $product = wc_get_product($pid);
            if ($product) {
                $product->set_regular_price(sanitize_text_field($_POST['_regular_price']));
                $product->set_sale_price(sanitize_text_field($_POST['_sale_price']));
                $manage_stock = isset($_POST['_manage_stock']) ? 'yes' : 'no';
                $product->set_manage_stock($manage_stock === 'yes');
                if ($manage_stock === 'yes') {
                    $product->set_stock_quantity(intval($_POST['_stock']));
                } else {
                    $product->set_stock_status(sanitize_text_field($_POST['_stock_status']));
                }
                $product->save();
                echo awor_sdash_alert('success', "Produk {$product->get_name()} berhasil diupdate cepat.");
            }
        }
        ?>

        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-boxes"></i> Semua Produk (<?php echo $total_products; ?>)</h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-scroll">
                    <table class="sdash-table">
                        <thead><tr><th>Img</th><th>Nama Produk</th><th>SKU</th><th>Tipe</th><th>Harga</th><th>Stok</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php 
                        $q=new WP_Query(['post_type'=>'product','posts_per_page'=>-1,'post_status'=>['publish','draft']]); 
                        if($q->have_posts()): while($q->have_posts()): $q->the_post(); 
                            $w_pid=get_the_ID(); 
                            $p_type=wp_get_post_terms($w_pid,'product_type'); $p_type=!empty($p_type)?$p_type[0]->name:'simple'; 
                            $stock_status=get_post_meta($w_pid,'_stock_status',true); 
                            $manage_stock=get_post_meta($w_pid,'_manage_stock',true); 
                            $stock_qty=($manage_stock==='yes')?get_post_meta($w_pid,'_stock',true):null; 
                            $price=get_post_meta($w_pid,'_price',true); 
                            $cats=wp_get_post_terms($w_pid,'product_cat'); $cat_names=!empty($cats)?implode(', ',array_map(fn($c)=>$c->name,$cats)):'—'; 
                            $sku=get_post_meta($w_pid,'_sku',true)?:'—'; 
                            $featured=get_post_meta($w_pid,'_featured',true)==='yes'; 
                            $_reg_price = get_post_meta($w_pid,'_regular_price',true);
                            $_sale_price = get_post_meta($w_pid,'_sale_price',true);
                        ?>
                        <tr>
                            <td><?php if(has_post_thumbnail()):?><img src="<?php echo get_the_post_thumbnail_url($w_pid,'thumbnail'); ?>" class="prod-thumb"><?php else:?><div class="prod-thumb-empty"><i class="fas fa-image"></i></div><?php endif;?></td>
                            <td><strong><?php the_title(); ?></strong><?php if($featured) echo ' <i class="fas fa-star" style="color:var(--gold);font-size:.7rem;" title="Featured"></i>';?></td>
                            <td><code><?php echo esc_html($sku); ?></code></td>
                            <td><span class="badge badge-gold"><?php echo esc_html($p_type); ?></span></td>
                            <td style="color:var(--gold);font-weight:600;"><?php echo awor_sdash_rp($price); ?></td>
                            <td><?php if($stock_qty!==null):?><span class="stock-pill" style="color:<?php echo intval($stock_qty)>0?'var(--green)':'var(--red)';?>"><?php echo intval($stock_qty); ?></span><?php else:?><span class="badge <?php echo $stock_status==='instock'?'badge-green':'badge-red';?>"><?php echo $stock_status==='instock'?'In Stock':'Out';?></span><?php endif;?></td>
                            <td style="font-size:.76rem;"><?php echo esc_html($cat_names); ?></td>
                            <td><span class="badge <?php echo get_post_status()==='publish'?'badge-green':'badge-yellow';?>"><?php echo get_post_status(); ?></span></td>
                            <td>
                                <div style="display:flex;gap:5px;">
                                    <button type="button" class="btn btn-info btn-sm" onclick="toggleQE('<?php echo $w_pid; ?>')"><i class="fas fa-bolt"></i></button>
                                    <a href="<?php echo get_edit_post_link($w_pid); ?>" class="btn btn-dark btn-sm" title="Edit Full"><i class="fas fa-edit"></i></a>
                                    <a href="<?php echo get_permalink($w_pid); ?>" class="btn btn-dark btn-sm" target="_blank" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="?halaman=produk&del_id=<?php echo $w_pid; ?>&_wpnonce=<?php echo wp_create_nonce('del_woo_'.$w_pid); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus permanen?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <tr id="qe-<?php echo $w_pid; ?>" style="display:none; background: #f8fafc;">
                            <td colspan="9" style="padding: 20px;">
                                <form method="post" class="sdash-form" style="background: #fff; padding: 15px; border: 1px dashed var(--gold); border-radius: var(--radius-sm);">
                                    <?php wp_nonce_field('woo_save', 'woo_nonce'); ?>
                                    <input type="hidden" name="quick_edit_product" value="1">
                                    <input type="hidden" name="product_id" value="<?php echo $w_pid; ?>">
                                    <div class="row-g row-g-4">
                                        <div><label>Harga Regular (Rp)</label><input type="number" name="_regular_price" class="form-control" value="<?php echo esc_attr($_reg_price); ?>"></div>
                                        <div><label>Harga Diskon (Rp)</label><input type="number" name="_sale_price" class="form-control" value="<?php echo esc_attr($_sale_price); ?>"></div>
                                        <div>
                                            <label>Kelola Stok?</label>
                                            <div style="display:flex; align-items:center; gap:10px; height: 36px;">
                                                <input type="checkbox" name="_manage_stock" value="1" <?php checked($manage_stock, 'yes'); ?>> Ya
                                            </div>
                                        </div>
                                        <div>
                                            <label>Jml Stok / Status</label>
                                            <div style="display:flex; gap:5px;">
                                                <input type="number" name="_stock" class="form-control" value="<?php echo esc_attr($stock_qty); ?>" placeholder="Qty" style="width:50%;">
                                                <select name="_stock_status" class="form-control" style="width:50%;">
                                                    <option value="instock" <?php selected($stock_status, 'instock'); ?>>In Stock</option>
                                                    <option value="outofstock" <?php selected($stock_status, 'outofstock'); ?>>Out of Stock</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div style="display:flex; gap:10px; justify-content:flex-end;">
                                        <button type="button" class="btn btn-outline" onclick="toggleQE('<?php echo $w_pid; ?>')">Batal</button>
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; wp_reset_postdata(); else:?><tr><td colspan="9" style="text-align:center;">Belum ada produk.</td></tr><?php endif;?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <script>
            function toggleQE(id) {
                var el = document.getElementById('qe-' + id);
                if(el.style.display === 'none') { el.style.display = 'table-row'; } else { el.style.display = 'none'; }
            }
        </script>

        <?php // ========================================== FORM TAMBAH PRODUK ========================================== ?>
        <?php elseif ($halaman === 'tambah') : ?>
        <form method="post" enctype="multipart/form-data" class="sdash-form" id="woo-product-form">
            <?php wp_nonce_field('woo_save', 'woo_nonce'); ?>
            <div class="woo-layout">
                <div>
                    <input type="text" name="woo_title" class="form-control prod-title-input" required placeholder="Nama Produk (Misal: Awor Signature Blend)" style="font-size:1.1rem;font-weight:700;">
                    <label style="margin-top:15px;">Deskripsi Lengkap Produk</label>
                    <?php wp_editor('', 'woo_desc', ['textarea_name'=>'woo_desc','textarea_rows'=>10,'media_buttons'=>true]); ?>
                    
                    <div class="woo-metabox mt-3">
                        <div class="woo-metabox-header toggle-header">
                            <strong>Product Data —</strong>
                            <select name="product_type" id="product-type">
                                <option value="simple">Simple product</option>
                                <option value="variable">Variable product</option>
                                <option value="grouped">Grouped product</option>
                                <option value="external">External/Affiliate product</option>
                            </select>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s; margin-left:auto;"></i>
                        </div>
                        <div class="woo-metabox-body">
                            <ul class="woo-tabs">
                                <li class="active" data-tab="tab-general"><i class="fas fa-wrench"></i> General</li>
                                <li data-tab="tab-inventory"><i class="fas fa-box"></i> Inventory</li>
                                <li data-tab="tab-shipping" id="nav-shipping"><i class="fas fa-truck"></i> Shipping</li>
                                <li data-tab="tab-attributes"><i class="fas fa-list"></i> Attributes</li>
                                <li data-tab="tab-variations" id="nav-variations" style="display:none;"><i class="fas fa-layer-group"></i> Variations</li>
                            </ul>

                            <div id="tab-general" class="woo-tab-content active">
                                <div id="simple-price-fields">
                                    <div class="woo-field-row"><label>Regular price (Rp)</label><input type="number" name="_regular_price" class="form-control" id="reg_price_input"></div>
                                    <div class="woo-field-row"><label>Sale price (Rp)</label><input type="number" name="_sale_price" class="form-control"></div>
                                </div>
                                <div id="external-fields" style="display:none;">
                                    <div class="woo-field-row"><label>Product URL</label><input type="url" name="_product_url" class="form-control"></div>
                                    <div class="woo-field-row"><label>Button text</label><input type="text" name="_button_text" class="form-control"></div>
                                </div>
                                <hr>
                                <div class="woo-field-row"><label>Tax status</label><select name="_tax_status" class="form-control"><option value="taxable">Taxable</option><option value="none">None</option></select></div>
                            </div>

                            <div id="tab-inventory" class="woo-tab-content">
                                <div class="woo-field-row"><label>SKU</label><input type="text" name="_sku" class="form-control" placeholder="AWR-BLD-250"></div>
                                <div id="inv-simple-options">
                                    <hr>
                                    <label class="checkbox-wrap"><input type="checkbox" name="_manage_stock" id="manage_stock" value="yes"> Manage stock level</label>
                                    <div class="woo-field-row stock-qty-row" style="display:none;"><label>Stock quantity</label><input type="number" name="_stock" class="form-control" value="0"></div>
                                    <div class="woo-field-row stock-status-row"><label>Stock status</label><select name="_stock_status" class="form-control"><option value="instock">In stock</option><option value="outofstock">Out of stock</option></select></div>
                                </div>
                                <hr>
                                <label class="checkbox-wrap"><input type="checkbox" name="_sold_individually" value="yes"> Sold individually</label>
                            </div>

                            <div id="tab-shipping" class="woo-tab-content">
                                <div class="woo-field-row"><label>Weight (kg)</label><input type="text" name="_weight" class="form-control"></div>
                                <div class="woo-field-row"><label>Dimensions (L×W×H cm)</label><div style="display:flex;gap:6px;flex:1;"><input type="text" name="_length" placeholder="L"><input type="text" name="_width" placeholder="W"><input type="text" name="_height" placeholder="H"></div></div>
                            </div>

                            <div id="tab-attributes" class="woo-tab-content">
                                <p style="font-size:.8rem;color:var(--text-muted);">Daftarkan atribut global untuk produk ini. Jika ini Variable Product, centang "Gunakan sbg Variasi".</p>
                                <div id="attr-wrap"></div>
                                <button type="button" class="btn btn-outline btn-sm mt-2" id="btn-add-attr"><i class="fas fa-plus"></i> Tambah Atribut</button>
                            </div>

                            <div id="tab-variations" class="woo-tab-content">
                                <div class="variation-generator-wrap">
                                    <h4><i class="fas fa-magic"></i> Generate Kombinasi Variasi Otomatis</h4>
                                    <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:10px;">Sistem akan otomatis membuat kombinasi dari atribut yang Anda tandai sebagai "Untuk Variasi".</p>
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-generate-variations"><i class="fas fa-bolt"></i> Generate Variasi</button>
                                </div>
                                
                                <div id="variations-matrix-container" style="display:none; margin-top:20px;">
                                    <h4 style="font-size:.9rem; margin-bottom:10px;"><i class="fas fa-table"></i> Matrix Variasi (Isi harga & stok untuk setiap kombinasi)</h4>
                                    <div class="table-scroll">
                                        <table class="variation-matrix-table" id="variation-matrix-table">
                                            <thead><tr><th>Kombinasi</th><th>Harga (Rp)</th><th>Harga Sale (Rp)</th><th>Stok</th><th>SKU</th><th>Berat (kg)</th></tr></thead>
                                            <tbody id="variations-tbody"></tbody>
                                        </table>
                                    </div>
                                </div>
                                
                                <input type="hidden" name="generated_variations" id="generated_variations_input">
                            </div>

                        </div>
                    </div>
                    <label>Product Short Description</label><?php wp_editor('', 'woo_excerpt', ['textarea_name'=>'woo_excerpt','textarea_rows'=>4,'media_buttons'=>false]); ?>
                </div>
                
                <div>
                    <div class="side-panel">
                        <div class="toggle-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 12px;">
                            <h3 style="border:none; padding:0; margin:0;"><i class="fas fa-rocket"></i> Publish</h3>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888;"></i>
                        </div>
                        <div>
                            <label>Status</label>
                            <select name="post_status" class="form-control">
                                <option value="publish">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                            <button type="submit" name="submit_woo" class="btn btn-primary btn-block btn-lg"><i class="fas fa-globe"></i> Publish Product</button>
                        </div>
                    </div>
                    <div class="side-panel">
                        <div class="toggle-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 12px;">
                            <h3 style="border:none; padding:0; margin:0;"><i class="fas fa-folder"></i> Categories</h3>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888;"></i>
                        </div>
                        <div class="cat-checklist">
                            <?php $cats=get_terms(['taxonomy'=>'product_cat','hide_empty'=>false]); foreach($cats as $c) echo "<label class='checkbox-wrap'><input type='checkbox' name='product_cat[]' value='{$c->term_id}'> " . esc_html($c->name) . "</label>"; ?>
                        </div>
                    </div>
                    <div class="side-panel">
                        <div class="toggle-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 12px;">
                            <h3 style="border:none; padding:0; margin:0;"><i class="fas fa-tags"></i> Tags</h3>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888;"></i>
                        </div>
                        <div>
                            <input type="text" name="product_tags" class="form-control" placeholder="Pisahkan koma">
                        </div>
                    </div>
                    <div class="side-panel">
                        <div class="toggle-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 12px;">
                            <h3 style="border:none; padding:0; margin:0;"><i class="fas fa-image"></i> Gambar Utama</h3>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888;"></i>
                        </div>
                        <div>
                            <input type="file" name="woo_img" class="form-control" accept="image/*" required style="padding:0;">
                        </div>
                    </div>
                    <div class="side-panel">
                        <div class="toggle-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid var(--border); padding-bottom: 9px; margin-bottom: 12px;">
                            <h3 style="border:none; padding:0; margin:0;"><i class="fas fa-images"></i> Product Gallery</h3>
                            <i class="fas fa-chevron-up toggle-icon" style="color:#888;"></i>
                        </div>
                        <div>
                            <input type="file" name="woo_gallery[]" multiple accept="image/*" class="form-control" style="padding:0;">
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded',function(){
            // TABS
            document.querySelectorAll('.woo-tabs li').forEach(t=>t.addEventListener('click',()=>{
                document.querySelectorAll('.woo-tabs li').forEach(t=>t.classList.remove('active'));
                document.querySelectorAll('.woo-tab-content').forEach(c=>c.classList.remove('active'));
                t.classList.add('active');
                document.getElementById(t.dataset.tab).classList.add('active');
            }));

            // PRODUCT TYPE
            const pt=document.getElementById('product-type'); 
            const navVar=document.getElementById('nav-variations'); 
            const navShip=document.getElementById('nav-shipping'); 
            const simplePriceFields=document.getElementById('simple-price-fields'); 
            const externalFields=document.getElementById('external-fields'); 
            const invSimpleOpts=document.getElementById('inv-simple-options');

            function applyType(v){ 
                const isVar=v==='variable'; 
                navVar.style.display=isVar?'flex':'none'; 
                navShip.style.display=v==='external'?'none':'flex'; 
                simplePriceFields.style.display=(v==='external'||v==='grouped')?'none':'block'; 
                externalFields.style.display=v==='external'?'block':'none'; 
                invSimpleOpts.style.display=isVar?'none':'block'; 
                if(!isVar) document.getElementById('reg_price_input').setAttribute('required','required'); 
                else document.getElementById('reg_price_input').removeAttribute('required'); 
            }
            pt.addEventListener('change',()=>applyType(pt.value));
            applyType(pt.value); // initial

            // STOCK
            const msCb=document.getElementById('manage_stock'); 
            if(msCb) msCb.addEventListener('change',function(){ 
                document.querySelectorAll('.stock-qty-row').forEach(r=>r.style.display=this.checked?'flex':'none'); 
                document.querySelectorAll('.stock-status-row').forEach(r=>r.style.display=this.checked?'none':'flex'); 
            });

            // ADD ATTRIBUTE
            document.getElementById('btn-add-attr').addEventListener('click',()=>{ 
                let d=document.createElement('div'); d.className='woo-field-row attr-row align-items-start'; 
                d.innerHTML=`<div style="flex:1;"><input type="text" name="attr_names[]" class="form-control" placeholder="Cth: Ukuran Kemasan"></div>
                             <div style="flex:2;"><input type="text" name="attr_values[]" class="form-control" placeholder="Cth: 250g | 1kg (pisahkan dengan pipe | )"></div>
                             <div style="flex:1; display:flex; flex-direction:column; gap:5px;">
                                <label class="checkbox-wrap" style="margin:0;"><input type="checkbox" name="attr_visible[]" value="1" checked> Visible</label>
                                <label class="checkbox-wrap" style="margin:0;"><input type="checkbox" name="attr_is_variation[]" value="1"> Untuk Variasi</label>
                             </div>
                             <button type="button" class="btn btn-danger btn-sm btn-remove-attr"><i class="fas fa-times"></i></button>`; 
                d.querySelector('.btn-remove-attr').addEventListener('click',()=>{ d.remove(); }); 
                document.getElementById('attr-wrap').appendChild(d); 
            });

            // GENERATE VARIATIONS
            document.getElementById('btn-generate-variations').addEventListener('click', function() {
                const attrRows = document.querySelectorAll('.attr-row');
                let variationAttributes = [];
                
                attrRows.forEach(row => {
                    const nameInput = row.querySelector('input[name="attr_names[]"]');
                    const valInput = row.querySelector('input[name="attr_values[]"]');
                    const isVarCb = row.querySelector('input[name="attr_is_variation[]"]');
                    
                    if (nameInput && valInput && isVarCb && isVarCb.checked) {
                        const name = nameInput.value.trim();
                        const values = valInput.value.split('|').map(v => v.trim()).filter(v => v);
                        if (name && values.length > 0) variationAttributes.push({ name, values });
                    }
                });
                
                if (variationAttributes.length === 0) {
                    alert('Silakan tandai minimal 1 atribut sebagai "Untuk Variasi" dan isi nilai-nilainya.'); return;
                }
                
                function cartesian(arrays) {
                    if (arrays.length === 0) return [[]];
                    const [first, ...rest] = arrays;
                    const restCombinations = cartesian(rest);
                    return first.flatMap(value => restCombinations.map(combo => [value, ...combo]));
                }
                
                const attributeValueArrays = variationAttributes.map(attr => attr.values);
                const combinations = cartesian(attributeValueArrays);
                const tbody = document.getElementById('variations-tbody');
                tbody.innerHTML = '';
                
                combinations.forEach((combo, idx) => {
                    const comboString = combo.join(' | ');
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><span class="var-combo-label">${comboString}</span></td>
                        <td><input type="number" class="var-price" data-combo="${comboString}" placeholder="0" step="1000" required></td>
                        <td><input type="number" class="var-sale-price" data-combo="${comboString}" placeholder="Optional" step="1000"></td>
                        <td><input type="number" class="var-stock" data-combo="${comboString}" placeholder="0" value="0"></td>
                        <td><input type="text" class="var-sku" data-combo="${comboString}" placeholder="SKU-${idx+1}"></td>
                        <td><input type="text" class="var-weight" data-combo="${comboString}" placeholder="0.25"></td>
                    `;
                    tbody.appendChild(tr);
                });
                
                document.getElementById('variations-matrix-container').style.display = 'block';
            });

            // BEFORE SUBMIT: Collect variation data
            document.getElementById('woo-product-form').addEventListener('submit', function(e) {
                const pt_val = document.getElementById('product-type').value;
                if (pt_val === 'variable') {
                    const rows = document.querySelectorAll('#variations-tbody tr');
                    let variations = [];
                    rows.forEach(row => {
                        const combo = row.querySelector('.var-price').dataset.combo;
                        const price = parseFloat(row.querySelector('.var-price').value) || 0;
                        const sale_price = parseFloat(row.querySelector('.var-sale-price').value) || 0;
                        const stock = parseInt(row.querySelector('.var-stock').value) || 0;
                        const sku = row.querySelector('.var-sku').value.trim();
                        const weight = row.querySelector('.var-weight').value.trim();
                        
                        if (price > 0) variations.push({ combination: combo, price: price, sale_price: sale_price, stock: stock, sku: sku, weight: weight });
                    });
                    
                    if (variations.length === 0) {
                        alert('Silakan isi harga untuk minimal 1 variasi sebelum publish.'); e.preventDefault(); return false;
                    }
                    document.getElementById('generated_variations_input').value = JSON.stringify(variations);
                }
            });
        });
        </script>

        <?php // ========================================== HALAMAN KATEGORI ========================================== ?>
        <?php elseif ($halaman === 'kategori') : 
            $edit_cat_id = isset($_GET['edit_cat']) ? intval($_GET['edit_cat']) : 0;
            $is_edit_cat = ($edit_cat_id > 0);
            if ($is_edit_cat) {
                $edit_term = get_term($edit_cat_id, 'product_cat');
                if (!$edit_term || is_wp_error($edit_term)) {
                    echo awor_sdash_alert('danger', 'Kategori tidak ditemukan.');
                    $is_edit_cat = false;
                }
            }
        ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-folder"></i> Kelola Kategori Produk (<?php echo $total_cats; ?>)</h2>
                <div style="display:flex; align-items:center; gap:15px;">
                    <?php if ($is_edit_cat) : ?>
                    <a href="?halaman=kategori" class="btn btn-outline btn-sm">← Kembali</a>
                    <?php endif; ?>
                    <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                </div>
            </div>
            <div class="card-body">
                <?php if (!$is_edit_cat) : ?>
                <div class="row-g row-g-2">
                    <div>
                        <h3 style="margin-top:0;" id="form-kategori"><i class="fas fa-plus-circle"></i> Tambah Kategori Baru</h3>
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('cat_save', 'cat_nonce'); ?>
                            <label>Nama Kategori *</label>
                            <input type="text" name="cat_name" class="form-control" required placeholder="Cth: Kopi Arabica">
                            
                            <label>Slug (URL-friendly)</label>
                            <input type="text" name="cat_slug" class="form-control" placeholder="kopi-arabica (kosongkan untuk otomatis)">
                            
                            <label>Deskripsi</label>
                            <textarea name="cat_desc" class="form-control" rows="3" placeholder="Deskripsi singkat kategori..."></textarea>
                            
                            <label>Parent Category</label>
                            <select name="cat_parent" class="form-control">
                                <option value="0">— None (Top level) —</option>
                                <?php 
                                $all_cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
                                foreach ($all_cats as $cat) {
                                    echo '<option value="'.$cat->term_id.'">'.esc_html($cat->name).'</option>';
                                }
                                ?>
                            </select>
                            
                            <label>Gambar Kategori</label>
                            <input type="file" name="cat_image" class="form-control" accept="image/*">
                            
                            <button type="submit" name="submit_cat" class="btn btn-primary btn-lg mt-2"><i class="fas fa-save"></i> Simpan Kategori</button>
                        </form>
                    </div>
                    
                    <div>
                        <h3 style="margin-top:0;"><i class="fas fa-list"></i> Daftar Kategori</h3>
                        <div class="table-scroll">
                            <table class="sdash-table">
                                <thead><tr><th>Nama</th><th>Slug</th><th>Count</th><th>Aksi</th></tr></thead>
                                <tbody>
                                <?php 
                                $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
                                if (!empty($categories)) :
                                    foreach ($categories as $cat) :
                                ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($cat->name); ?></strong></td>
                                        <td><code><?php echo esc_html($cat->slug); ?></code></td>
                                        <td><span class="badge badge-gold"><?php echo $cat->count; ?> produk</span></td>
                                        <td>
                                            <a href="?halaman=kategori&edit_cat=<?php echo $cat->term_id; ?>" class="btn btn-dark btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                            <a href="?halaman=kategori&del_cat=<?php echo $cat->term_id; ?>&_wpnonce=<?php echo wp_create_nonce('del_cat_'.$cat->term_id); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kategori ini?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; else : ?>
                                    <tr><td colspan="4" style="text-align:center;">Belum ada kategori.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <?php else : ?>
                <h3 style="margin-top:0;"><i class="fas fa-edit"></i> Edit Kategori: <?php echo esc_html($edit_term->name); ?></h3>
                <form method="post" class="sdash-form">
                    <?php wp_nonce_field('cat_save', 'cat_nonce'); ?>
                    <input type="hidden" name="term_id" value="<?php echo $edit_cat_id; ?>">
                    
                    <label>Nama Kategori *</label>
                    <input type="text" name="cat_name" class="form-control" required value="<?php echo esc_attr($edit_term->name); ?>">
                    
                    <label>Slug</label>
                    <input type="text" name="cat_slug" class="form-control" value="<?php echo esc_attr($edit_term->slug); ?>">
                    
                    <label>Deskripsi</label>
                    <textarea name="cat_desc" class="form-control" rows="3"><?php echo esc_textarea($edit_term->description); ?></textarea>
                    
                    <button type="submit" name="edit_cat" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Update Kategori</button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <?php // ========================================== HALAMAN TAGS ========================================== ?>
        <?php elseif ($halaman === 'tags') : ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-tags"></i> Kelola Tags Produk (<?php echo $total_tags; ?>)</h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body">
                <div class="row-g row-g-2">
                    <div>
                        <h3 style="margin-top:0;" id="form-tags"><i class="fas fa-plus-circle"></i> Tambah Tag Baru</h3>
                        <form method="post" class="sdash-form">
                            <?php wp_nonce_field('tag_save', 'tag_nonce'); ?>
                            <label>Nama Tag *</label>
                            <input type="text" name="tag_name" class="form-control" required placeholder="Cth: Best Seller">
                            
                            <label>Slug</label>
                            <input type="text" name="tag_slug" class="form-control" placeholder="best-seller">
                            
                            <label>Deskripsi</label>
                            <textarea name="tag_desc" class="form-control" rows="2"></textarea>
                            
                            <button type="submit" name="submit_tag" class="btn btn-primary btn-lg mt-2"><i class="fas fa-save"></i> Simpan Tag</button>
                        </form>
                    </div>
                    
                    <div>
                        <h3 style="margin-top:0;"><i class="fas fa-list"></i> Daftar Tags</h3>
                        <div class="table-scroll">
                            <table class="sdash-table">
                                <thead><tr><th>Nama</th><th>Slug</th><th>Count</th><th>Aksi</th></tr></thead>
                                <tbody>
                                <?php 
                                $tags = get_terms(['taxonomy' => 'product_tag', 'hide_empty' => false]);
                                if (!empty($tags)) :
                                    foreach ($tags as $tag) :
                                ?>
                                    <tr>
                                        <td><strong><?php echo esc_html($tag->name); ?></strong></td>
                                        <td><code><?php echo esc_html($tag->slug); ?></code></td>
                                        <td><span class="badge badge-info"><?php echo $tag->count; ?> produk</span></td>
                                        <td>
                                            <a href="?halaman=tags&del_tag=<?php echo $tag->term_id; ?>&_wpnonce=<?php echo wp_create_nonce('del_tag_'.$tag->term_id); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tag ini?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; else : ?>
                                    <tr><td colspan="4" style="text-align:center;">Belum ada tags.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php // ========================================== HALAMAN PESANAN (ORDERS) ========================================== ?>
        <?php elseif ($halaman === 'orders') : 
        // Menggunakan wc_get_orders agar kompatibel dengan fitur HPOS (High-Performance Order Storage) WooCommerce terbaru
        $args = array(
            'limit' => 20,
            'paged' => $paged_orders,
            'orderby' => 'date',
            'order' => 'DESC',
            'paginate' => true,
        );
        $results = wc_get_orders( $args );
        $orders = $results->orders;
        $total_orders_count = $results->total;
        ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-shopping-cart"></i> Manajemen Pesanan <span class="badge badge-gold" style="margin-left:8px;">Total: <?php echo $total_orders_count; ?></span></h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-scroll">
                    <table class="sdash-table">
                        <thead><tr><th>ID Order</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Kurir</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php if (!empty($orders)) : foreach ($orders as $order) : 
                            $order_id = $order->get_id();
                            $customer = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
                            if (empty($customer)) $customer = 'Guest';
                            $status = $order->get_status();
                            
                            // Mendapatkan Nama Metode Pembayaran dan ID Transaksi dari Gateway
                            $payment_method = $order->get_payment_method_title() ?: 'Belum dibayar';
                            $transaction_id = $order->get_transaction_id() ?: '-';

                            // Kompatibilitas untuk HPOS menggunakan $order->get_meta()
                            $awb = $order->get_meta('_awb_number');
                            $courier = $order->get_meta('_courier') ?: 'Belum dipilih';
                            ?>
                            <tr>
                                <td><strong>#<?php echo $order_id; ?></strong></td>
                                <td><?php echo esc_html($customer); ?></td>
                                <td><?php echo $order->get_date_created() ? $order->get_date_created()->date_i18n('d M Y H:i') : '-'; ?></td>
                                <td style="color:var(--gold);font-weight:600;"><?php echo wc_price($order->get_total()); ?></td>
                                <td>
                                    <form method="post" style="display:inline-block;">
                                        <?php wp_nonce_field('order_update', 'order_nonce'); ?>
                                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                                        <select name="order_status" class="form-control" style="width:auto;display:inline-block;margin:0;padding:4px 8px;font-size:.75rem;">
                                            <?php foreach (wc_get_order_statuses() as $key => $label) : ?>
                                                <option value="<?php echo esc_attr(substr($key,3)); ?>" <?php selected($status, substr($key,3)); ?>><?php echo esc_html($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_order_status" class="btn btn-dark btn-sm">Update</button>
                                    </form>
                                </td>
                                <td style="white-space:nowrap;">
                                    <strong><?php echo esc_html($payment_method); ?></strong><br>
                                    <small style="color:var(--text-dim);"><?php echo esc_html($transaction_id); ?></small>
                                </td>
                                <td><?php echo esc_html($courier); ?><br><?php echo $awb ? '<code>'.esc_html($awb).'</code>' : '<small style="color:var(--text-muted);">Belum ada resi</small>'; ?></td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="openAwbModal(<?php echo $order_id; ?>, '<?php echo esc_js($awb); ?>')"><i class="fas fa-truck"></i> Update Resi</button>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="8" style="text-align:center;">Belum ada pesanan.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="awbModal" class="sdash-modal">
            <div class="sdash-modal-dialog">
                <div class="sdash-modal-content">
                    <div class="sdash-modal-header">
                        <h5>Nomor Resi Pengiriman</h5>
                        <button type="button" class="sdash-btn-close" onclick="closeAwbModal()"><i class="fas fa-times"></i></button>
                    </div>
                    <form method="post" id="awbForm">
                        <div class="sdash-modal-body">
                            <?php wp_nonce_field('awb_gen', 'awb_nonce'); ?>
                            <input type="hidden" name="order_id" id="awb_order_id">
                            <label>Pilih Kurir</label>
                            <select name="courier" id="awb_courier" class="form-control" required>
                                <option value="jne">JNE</option>
                                <option value="tiki">TIKI</option>
                                <option value="pos">POS Indonesia</option>
                                <option value="jnt">J&T Express</option>
                            </select>
                            <label>Nomor Resi</label>
                            <input type="text" name="awb_number" id="awb_number" class="form-control" placeholder="cth: AWR-123456">
                        </div>
                        <div class="sdash-modal-footer">
                            <button type="button" class="btn btn-outline" onclick="closeAwbModal()">Batal</button>
                            <button type="submit" name="generate_airwaybill" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        function openAwbModal(id, awb) { document.getElementById('awbModal').style.display='flex'; document.getElementById('awb_order_id').value=id; document.getElementById('awb_number').value=awb||''; }
        function closeAwbModal() { document.getElementById('awbModal').style.display='none'; }
        </script>

        <?php // ========================================== HALAMAN SERVICE REQUEST ========================================== ?>
        <?php elseif ($halaman === 'service') : 
            
            // Cek Tambah Service Request 
            if ( isset($_POST['create_service_request']) && wp_verify_nonce($_POST['service_nonce']??'', 'service_create') ) {
                $nama_pic = sanitize_text_field($_POST['nama_pic']);
                $nama_cafe = sanitize_text_field($_POST['nama_cafe']);
                $mesin = sanitize_text_field($_POST['mesin']);
                $kendala = sanitize_textarea_field($_POST['kendala']);
                $no_hp = sanitize_text_field($_POST['no_hp']);

                $post_title = "Servis - " . $nama_cafe . " - " . $mesin;
                $post_content = "Nama: $nama_pic\nCafe: $nama_cafe\nMesin: $mesin\nKendala: $kendala\nNomor Hp: $no_hp";

                $sid = wp_insert_post([
                    'post_title' => $post_title,
                    'post_content' => $post_content,
                    'post_type' => 'service_request',
                    'post_status' => 'publish'
                ]);

                if ($sid) {
                    update_post_meta($sid, 'awor_service_status', 'Menunggu');
                    update_post_meta($sid, 'awor_service_nama_pic', $nama_pic);
                    update_post_meta($sid, 'awor_service_nama_cafe', $nama_cafe);
                    echo awor_sdash_alert('success', "Service Request baru berhasil dibuat!");
                    // Refresh data
                    $service_query_all = new WP_Query([
                        'post_type'      => 'service_request',
                        'posts_per_page' => -1,
                        'post_status'    => 'publish',
                        'orderby'        => 'date',
                        'order'          => 'DESC',
                    ]);
                }
            }

            $edit_service_id = isset($_GET['edit_service']) ? intval($_GET['edit_service']) : 0;
            $is_edit = ($edit_service_id > 0);
            if ( $is_edit ) {
                $service_post = get_post($edit_service_id);
                if ( !$service_post || $service_post->post_type !== 'service_request' ) {
                    echo awor_sdash_alert('danger', 'Service request tidak ditemukan.');
                    $is_edit = false;
                }
            }
        ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-tools"></i> Daftar Permintaan Servis (<?php echo $total_services; ?>)</h2>
                <div style="display:flex; align-items:center; gap:15px;">
                    <?php if ($is_edit) : ?>
                        <a href="?halaman=service" class="btn btn-outline btn-sm">← Kembali ke Daftar</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-success" onclick="document.getElementById('form-create-service').style.display='block'"><i class="fas fa-plus"></i> Buat Request Servis</button>
                    <?php endif; ?>
                    <i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i>
                </div>
            </div>
            <div class="card-body">
                
                <?php if ( !$is_edit ) : ?>
                <div id="form-create-service" style="display:none; margin-bottom:20px; background: #f9f9f9; padding:20px; border:1px dashed var(--gold); border-radius:var(--radius-sm);">
                    <h3 style="margin-top:0;"><i class="fas fa-plus"></i> Input Form Servis</h3>
                    <form method="post" class="sdash-form row-g row-g-2">
                        <?php wp_nonce_field('service_create', 'service_nonce'); ?>
                        <div><label>Nama PIC *</label><input type="text" name="nama_pic" class="form-control" required></div>
                        <div><label>Nama Cafe/Outlet *</label><input type="text" name="nama_cafe" class="form-control" required></div>
                        <div><label>Nomor WhatsApp *</label><input type="text" name="no_hp" class="form-control" required></div>
                        <div><label>Tipe Mesin *</label><input type="text" name="mesin" class="form-control" required></div>
                        <div style="grid-column: 1 / -1;"><label>Kendala/Keluhan *</label><textarea name="kendala" class="form-control" rows="3" required></textarea></div>
                        <div style="grid-column: 1 / -1; display:flex; gap:10px;">
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('form-create-service').style.display='none'">Batal</button>
                            <button type="submit" name="create_service_request" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Kirim Request</button> 
                        </div>
                    </form>
                </div>

                <div class="table-scroll">
                    <table class="sdash-table">
                        <thead><tr><th>ID</th><th>Nama Cafe</th><th>Mesin</th><th>Status</th><th>Estimasi (Min-Max)</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php 
                        $services = $service_query_all->posts;
                        if ($total_services > 0) : foreach ($services as $svc) : 
                            $status = get_post_meta($svc->ID, 'awor_service_status', true) ?: 'Menunggu';
                            $estimasi_min = get_post_meta($svc->ID, 'awor_service_estimasi_min', true);
                            $estimasi_max = get_post_meta($svc->ID, 'awor_service_estimasi_max', true);
                            $estimasi_display = ($estimasi_min || $estimasi_max) ? 'Rp ' . number_format($estimasi_min,0,',','.') . ' - Rp ' . number_format($estimasi_max,0,',','.') : 'Belum ditentukan';
                            $title_parts = explode(' - ', $svc->post_title);
                            $cafe_name = isset($title_parts[1]) ? trim($title_parts[1]) : $svc->post_title;
                            $mesin = isset($title_parts[2]) ? trim($title_parts[2]) : '';
                            
                            // Ambil data untuk Modal WA
                            $content = $svc->post_content;
                            preg_match('/Nomor Hp:\s*(.*)/i', $content, $m_hp);
                            $no_hp_val = trim($m_hp[1] ?? '');
                            $sched_dt = get_post_meta($svc->ID, 'awor_service_schedule_datetime', true);
                            $technician = get_post_meta($svc->ID, 'awor_service_technician', true);
                            $catatan = get_post_meta($svc->ID, 'awor_teknisi_catatan', true);
                        ?>
                            <tr>
                                <td><strong>#<?php echo $svc->ID; ?></strong></td>
                                <td><?php echo esc_html($cafe_name); ?></td>
                                <td><?php echo esc_html($mesin); ?></td>
                                <td><?php echo awor_sdash_badge($status); ?></td>
                                <td><?php echo $estimasi_display; ?></td>
                                <td><?php echo get_the_date('d/m/Y', $svc); ?></td>
                                <td>
                                    <div style="display:flex;gap:5px;">
                                        <a href="?halaman=service&edit_service=<?php echo $svc->ID; ?>" class="btn btn-primary btn-sm" title="Kelola"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn btn-info btn-sm" onclick="document.getElementById('modal-detail-<?php echo $svc->ID; ?>').style.display='flex'" title="Detail & WA"><i class="fab fa-whatsapp"></i> / <i class="fas fa-file-pdf"></i></button>
                                    </div>

                                    <div id="modal-detail-<?php echo $svc->ID; ?>" class="sdash-modal">
                                        <div class="sdash-modal-dialog">
                                            <div class="sdash-modal-content">
                                                <div class="sdash-modal-header">
                                                    <h5><i class="fas fa-file-alt"></i> Detail Service #<?php echo $svc->ID; ?></h5>
                                                    <button type="button" class="sdash-btn-close" onclick="document.getElementById('modal-detail-<?php echo $svc->ID; ?>').style.display='none'"><i class="fas fa-times"></i></button>
                                                </div>
                                                <div class="sdash-modal-body">
                                                    <?php
                                                    $wa_text = "*DETAIL SERVICE AWOR COFFEE*\n\n";
                                                    $wa_text .= "*ID Tiket:* #" . $svc->ID . "\n";
                                                    $wa_text .= "*Nama Cafe:* " . $cafe_name . "\n";
                                                    $wa_text .= "*Mesin:* " . $mesin . "\n";
                                                    $wa_text .= "*Status:* " . $status . "\n";
                                                    $wa_text .= "*Estimasi Biaya:* " . $estimasi_display . "\n";
                                                    $wa_text .= "*Jadwal:* " . ($sched_dt ? date('d M Y H:i', strtotime($sched_dt)) : '-') . "\n";
                                                    $wa_text .= "*Teknisi:* " . ($technician ?: '-') . "\n";
                                                    $wa_text .= "*Catatan Teknisi:* " . ($catatan ?: '-') . "\n";
                                                    ?>
                                                    <label>Format Pesan (Teks WA / PDF):</label>
                                                    <textarea id="wa-text-<?php echo $svc->ID; ?>" class="form-control" rows="10" readonly style="font-family:var(--font-mono); font-size:12px;"><?php echo esc_textarea($wa_text); ?></textarea>
                                                    <div style="display:flex;gap:10px;margin-top:10px;">
                                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $no_hp_val); ?>?text=<?php echo rawurlencode($wa_text); ?>" target="_blank" class="btn btn-success" style="flex:1;"><i class="fab fa-whatsapp"></i> Kirim WA</a>
                                                        <button type="button" class="btn btn-dark" style="flex:1;" onclick="printService(<?php echo $svc->ID; ?>)"><i class="fas fa-file-pdf"></i> Save PDF / Print</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; else : ?>
                            <tr><td colspan="7" style="text-align:center;">Belum ada permintaan servis.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <script>
                function printService(id) {
                    var text = document.getElementById('wa-text-'+id).value;
                    var printWindow = window.open('', '_blank');
                    printWindow.document.write('<html><head><title>Print Service #'+id+'</title><style>body{font-family:sans-serif;line-height:1.6;padding:20px;white-space:pre-wrap;}</style></head><body>');
                    printWindow.document.write('<h2>Awor Coffee - Laporan Servis</h2>');
                    printWindow.document.write(text);
                    printWindow.document.write('</body></html>');
                    printWindow.document.close();
                    printWindow.print();
                }
                </script>

                <?php else : 
                    $svc = get_post($edit_service_id);
                    $status = get_post_meta($edit_service_id, 'awor_service_status', true) ?: 'Menunggu';
                    $current_template = wp_get_object_terms($edit_service_id, 'template_perbaikan', ['fields' => 'ids']);
                    $current_template_id = !empty($current_template) ? $current_template[0] : 0;
                    $estimasi_min = get_post_meta($edit_service_id, 'awor_service_estimasi_min', true);
                    $estimasi_max = get_post_meta($edit_service_id, 'awor_service_estimasi_max', true);
                    
                    $feedback = get_post_meta($edit_service_id, 'awor_service_feedback', true);
                    $sched_dt = get_post_meta($edit_service_id, 'awor_service_schedule_datetime', true);
                    $technician = get_post_meta($edit_service_id, 'awor_service_technician', true);
                    $sched_notes = get_post_meta($edit_service_id, 'awor_service_schedule_notes', true);
                    
                    $departure_time = get_post_meta($edit_service_id, 'awor_service_departure_time', true);
                    $completion_time = get_post_meta($edit_service_id, 'awor_service_completion_time', true);

                    $content = $svc->post_content;
                    preg_match('/Nama:\s*(.*)/i', $content, $nama_match);
                    preg_match('/Cafe:\s*(.*)/i', $content, $cafe_match);
                    preg_match('/Mesin:\s*(.*)/i', $content, $mesin_match);
                    
                    $nama = $nama_match[1] ?? '';
                    $cafe = $cafe_match[1] ?? '';
                    $mesin = $mesin_match[1] ?? '';
                    $no_hp_val = get_user_meta($svc->post_author, 'awor_saved_nomor_hp', true) ?: '';
                ?>
                    <h3 style="margin-top:0;">Edit Service Request #<?php echo $edit_service_id; ?></h3>
                    
                    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
                        <?php if ( in_array($status, ['Menunggu', 'Penjadwalan']) ) : ?>
                        <a href="?halaman=service&edit_service=<?php echo $edit_service_id; ?>&action_service=start_trip&_wpnonce=<?php echo wp_create_nonce('service_action_'.$edit_service_id); ?>" class="btn btn-success" onclick="return confirm('Konfirmasi teknisi mulai perjalanan? Status akan diubah menjadi Proses.')"><i class="fas fa-motorcycle"></i> Mulai Perjalanan Teknisi</a>
                        <?php endif; ?>
                        
                        <?php if ( in_array($status, ['Proses']) ) : ?>
                        <a href="?halaman=service&edit_service=<?php echo $edit_service_id; ?>&action_service=finish_job&_wpnonce=<?php echo wp_create_nonce('service_action_'.$edit_service_id); ?>" class="btn btn-primary" onclick="return confirm('Konfirmasi pekerjaan selesai? Status akan diubah menjadi Selesai dan waktu selesai dicatat.')"><i class="fas fa-check-circle"></i> Selesai Pengerjaan</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($departure_time) : ?>
                    <div class="sd-alert sd-alert-info"><i class="fas fa-clock"></i> Teknisi mulai perjalanan: <?php echo date('d M Y H:i', strtotime($departure_time)); ?></div>
                    <?php endif; ?>
                    <?php if ($completion_time) : ?>
                    <div class="sd-alert sd-alert-success"><i class="fas fa-check-circle"></i> Pekerjaan selesai pada: <?php echo date('d M Y H:i', strtotime($completion_time)); ?></div>
                    <?php endif; ?>

                    <form method="post" class="sdash-form" id="serviceForm">
                        <?php wp_nonce_field('service_update', 'service_nonce'); ?>
                        <input type="hidden" name="service_id" value="<?php echo $edit_service_id; ?>">
                        
                        <div class="row-g row-g-2" style="margin-bottom:15px;">
                            <div><label>Nama PIC</label><input type="text" class="form-control" value="<?php echo esc_attr($nama); ?>" disabled></div>
                            <div><label>Nama Cafe</label><input type="text" class="form-control" value="<?php echo esc_attr($cafe); ?>" disabled></div>
                        </div>
                        <div class="row-g row-g-2" style="margin-bottom:15px;">
                            <div><label>Tipe Mesin</label><input type="text" class="form-control" value="<?php echo esc_attr($mesin); ?>" disabled></div>
                            <div><label>WhatsApp Pelanggan</label>
                                <div style="display:flex;gap:10px;">
                                    <input type="text" class="form-control" value="<?php echo esc_attr($no_hp_val); ?>" disabled style="margin-bottom:0;">
                                    <?php if ($no_hp_val): ?><a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $no_hp_val); ?>" target="_blank" class="btn btn-success"><i class="fab fa-whatsapp"></i> Chat</a><?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="row-g row-g-2" style="margin-bottom:15px;">
                            <div><label>Status Servis</label>
                                <select name="service_status" id="service_status" class="form-control">
                                    <option value="Menunggu" <?php selected($status, 'Menunggu'); ?>>Menunggu</option>
                                    <option value="Penjadwalan" <?php selected($status, 'Penjadwalan'); ?>>Penjadwalan</option>
                                    <option value="Proses" <?php selected($status, 'Proses'); ?>>Proses</option>
                                    <option value="Selesai" <?php selected($status, 'Selesai'); ?>>Selesai</option>
                                    <option value="Dibatalkan" <?php selected($status, 'Dibatalkan'); ?>>Dibatalkan</option>
                                </select>
                            </div>
                            <div><label>Template Perbaikan</label>
                                <select name="service_template" class="form-control">
                                    <option value="0">-- Pilih --</option>
                                    <?php $templates = get_terms(['taxonomy' => 'template_perbaikan', 'hide_empty' => false]);
                                    foreach ($templates as $term) echo '<option value="'.$term->term_id.'" '.selected($current_template_id, $term->term_id, false).'>'.esc_html($term->name).'</option>'; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row-g row-g-2" style="margin-bottom:15px;">
                            <div><label>Estimasi Min (Rp)</label><input type="number" name="estimasi_min" class="form-control" value="<?php echo esc_attr($estimasi_min); ?>" step="10000" min="0"></div>
                            <div><label>Estimasi Max (Rp)</label><input type="number" name="estimasi_max" class="form-control" value="<?php echo esc_attr($estimasi_max); ?>" step="10000" min="0"></div>
                        </div>

                        <div style="margin-bottom:15px;">
                            <label>Feedback Pelanggan</label>
                            <textarea name="awor_service_feedback" class="form-control" rows="3"><?php echo esc_textarea($feedback); ?></textarea>
                        </div>

                        <div style="margin-bottom:15px; padding:15px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                            <h4 style="margin-top:0; font-size:1rem;"><i class="fas fa-calendar-alt"></i> Info Penjadwalan</h4>
                            <?php if($sched_dt): ?>
                                <p style="margin:5px 0;"><strong>Jadwal:</strong> <?php echo date('d M Y H:i', strtotime($sched_dt)); ?><br><strong>Teknisi:</strong> <?php echo esc_html($technician ?: '-'); ?></p>
                            <?php else: ?>
                                <p style="margin:5px 0; color:var(--text-muted);">Belum ada jadwal.</p>
                            <?php endif; ?>
                            <button type="button" class="btn btn-info btn-sm mt-2" onclick="document.getElementById('schedulingModal').style.display='flex';"><i class="fas fa-calendar-plus"></i> Atur Penjadwalan</button>
                        </div>
                        
                        <button type="submit" name="update_service_request" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Simpan Perubahan</button>

                        <div id="schedulingModal" class="sdash-modal">
                            <div class="sdash-modal-dialog">
                                <div class="sdash-modal-content">
                                    <div class="sdash-modal-header">
                                        <h5><i class="fas fa-calendar-alt"></i> Penjadwalan #<?php echo $edit_service_id; ?></h5>
                                        <button type="button" class="sdash-btn-close" onclick="document.getElementById('schedulingModal').style.display='none';"><i class="fas fa-times"></i></button>
                                    </div>
                                    <div class="sdash-modal-body">
                                        <div style="margin-bottom:15px;"><label>Tanggal & Waktu</label><input type="datetime-local" name="awor_service_schedule_datetime" id="schedule_datetime_input" class="form-control" value="<?php echo esc_attr($sched_dt); ?>"></div>
                                        <div style="margin-bottom:15px;"><label>Teknisi</label><input type="text" name="awor_service_technician" class="form-control" value="<?php echo esc_attr($technician); ?>"></div>
                                        <div style="margin-bottom:15px;"><label>Catatan Penjadwalan</label><textarea name="awor_service_schedule_notes" class="form-control" rows="3"><?php echo esc_textarea($sched_notes); ?></textarea></div>
                                    </div>
                                    <div class="sdash-modal-footer">
                                        <button type="button" class="btn btn-outline" onclick="document.getElementById('schedulingModal').style.display='none';">Tutup</button>
                                        <button type="button" class="btn btn-primary" id="applyScheduleBtn"><i class="fas fa-check"></i> Terapkan</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </form>
                    
                    <script>
                    document.getElementById('applyScheduleBtn').addEventListener('click', function() {
                        const schedInput = document.getElementById('schedule_datetime_input');
                        const statusSelect = document.getElementById('service_status');
                        
                        if (schedInput.value && statusSelect.value === 'Menunggu') {
                            statusSelect.value = 'Penjadwalan';
                        }
                        
                        document.getElementById('schedulingModal').style.display = 'none';
                    });
                    </script>
                <?php endif; ?>
            </div>
        </div>

        <?php // ========================================== HALAMAN LAPORAN ========================================== ?>
        <?php elseif ($halaman === 'laporan') : 
            $monthly_reports = $wpdb->get_results("
                SELECT 
                    DATE_FORMAT(post_date, '%Y-%m') as month,
                    COUNT(ID) as total_orders,
                    SUM(pm.meta_value) as total_revenue
                FROM {$wpdb->posts} p
                JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_order_total')
                WHERE p.post_type = 'shop_order'
                  AND p.post_status IN ('wc-completed','wc-processing')
                GROUP BY DATE_FORMAT(post_date, '%Y-%m')
                ORDER BY month DESC
                LIMIT 12
            ");
            
            $top_selling = $wpdb->get_results("
                SELECT 
                    oi.order_item_name as product_name,
                    SUM(oim.meta_value) as qty_sold,
                    SUM(oim2.meta_value) as total_revenue
                FROM {$wpdb->prefix}woocommerce_order_items oi
                JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id AND oim.meta_key = '_qty'
                JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim2 ON oi.order_item_id = oim2.order_item_id AND oim2.meta_key = '_line_total'
                JOIN {$wpdb->posts} p ON p.ID = oi.order_id
                WHERE p.post_status IN ('wc-completed','wc-processing')
                GROUP BY oi.order_item_name
                ORDER BY qty_sold DESC
                LIMIT 10
            ");
        ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-chart-bar"></i> Laporan Penjualan Bulanan</h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body">
                <div class="table-scroll">
                    <table class="sdash-table">
                        <thead><tr><th>Bulan</th><th>Jumlah Order</th><th>Total Pendapatan</th><th>Rata-rata per Order</th></tr></thead>
                        <tbody>
                        <?php foreach ($monthly_reports as $row): 
                            $avg = $row->total_orders > 0 ? $row->total_revenue / $row->total_orders : 0;
                        ?>
                            <tr>
                                <td><?php echo date('F Y', strtotime($row->month . '-01')); ?></td>
                                <td><?php echo $row->total_orders; ?></td>
                                <td><?php echo wc_price($row->total_revenue); ?></td>
                                <td><?php echo wc_price($avg); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-crown"></i> Top 10 Produk Terlaris</h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body">
                <div class="table-scroll">
                    <table class="sdash-table">
                        <thead><tr><th>Nama Produk</th><th>Qty Terjual</th><th>Total Pendapatan</th></tr></thead>
                        <tbody>
                        <?php foreach ($top_selling as $item): ?>
                            <tr>
                                <td><?php echo esc_html($item->product_name); ?></td>
                                <td><?php echo $item->qty_sold; ?></td>
                                <td><?php echo wc_price($item->total_revenue); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php // ========================================== HALAMAN PENGATURAN PEMBAYARAN ========================================== ?>
        <?php elseif ($halaman === 'pembayaran') : ?>
        <div class="card">
            <div class="card-header toggle-header">
                <h2><i class="fas fa-credit-card"></i> Pengaturan Pembayaran & Mata Uang</h2>
                <div style="display:flex; align-items:center; gap:15px;"><i class="fas fa-chevron-up toggle-icon" style="color:#888; transition:0.3s;"></i></div>
            </div>
            <div class="card-body">
                <form method="post" class="sdash-form">
                    <?php wp_nonce_field('pay_save', 'pay_nonce'); ?>
                    
                    <h3 style="margin-top:0;"><i class="fas fa-coins"></i> Pengaturan Umum</h3>
                    <div class="row-g row-g-2">
                        <div><label>Mata Uang</label>
                            <select name="woocommerce_currency" class="form-control">
                                <?php $currencies = get_woocommerce_currencies(); $current_currency = get_option('woocommerce_currency', 'IDR');
                                foreach ($currencies as $code => $name) echo '<option value="'.$code.'" '.selected($current_currency, $code, false).'>'.$name.' ('.$code.')</option>'; ?>
                            </select>
                        </div>
                        <div><label>Posisi Simbol Mata Uang</label>
                            <select name="woocommerce_currency_pos" class="form-control">
                                <?php $pos = get_option('woocommerce_currency_pos', 'left');
                                $options = ['left' => 'Kiri (Rp100)', 'right' => 'Kanan (100Rp)', 'left_space' => 'Kiri dengan spasi (Rp 100)', 'right_space' => 'Kanan dengan spasi (100 Rp)'];
                                foreach ($options as $val => $label) echo '<option value="'.$val.'" '.selected($pos, $val, false).'>'.$label.'</option>'; ?>
                            </select>
                        </div>
                        <div><label>Pemisah Ribuan</label><input type="text" name="woocommerce_price_thousand_sep" class="form-control" value="<?php echo get_option('woocommerce_price_thousand_sep', '.'); ?>"></div>
                        <div><label>Pemisah Desimal</label><input type="text" name="woocommerce_price_decimal_sep" class="form-control" value="<?php echo get_option('woocommerce_price_decimal_sep', ','); ?>"></div>
                        <div><label>Jumlah Digit Desimal</label><input type="number" name="woocommerce_price_num_decimals" class="form-control" value="<?php echo get_option('woocommerce_price_num_decimals', 0); ?>" min="0" max="4"></div>
                    </div>
                    
                    <h3 style="margin-top:30px;"><i class="fas fa-cash-register"></i> Gateway Pembayaran</h3>
                    <?php 
                    $gateways_list = [
                        'bacs' => 'Transfer Bank (BACS)',
                        'cheque' => 'Cek',
                        'cod' => 'Bayar di Tempat (COD)',
                        'paypal' => 'PayPal',
                        'midtrans' => 'Midtrans',
                        'xendit' => 'Xendit',
                    ];
                    foreach ($gateways_list as $gw_key => $gw_label):
                        $settings = get_option("woocommerce_{$gw_key}_settings", []);
                        $enabled = ($settings['enabled'] ?? 'no') === 'yes';
                    ?>
                    <div style="border:1px solid var(--border); border-radius:var(--radius); padding:15px; margin-bottom:15px;">
                        <label class="checkbox-wrap" style="font-size:1rem; margin-bottom:15px;">
                            <input type="checkbox" name="gw_enable_<?php echo $gw_key; ?>" value="1" <?php checked($enabled); ?>> 
                            <strong><?php echo $gw_label; ?></strong>
                        </label>
                        <div class="row-g row-g-2">
                            <div><label>Judul</label><input type="text" name="gw_title_<?php echo $gw_key; ?>" class="form-control" value="<?php echo esc_attr($settings['title'] ?? ''); ?>"></div>
                            <div><label>Deskripsi</label><input type="text" name="gw_desc_<?php echo $gw_key; ?>" class="form-control" value="<?php echo esc_attr($settings['description'] ?? ''); ?>"></div>
                            <div class="full-width"><label>Instruksi</label><textarea name="gw_instructions_<?php echo $gw_key; ?>" class="form-control" rows="2"><?php echo esc_textarea($settings['instructions'] ?? ''); ?></textarea></div>
                        </div>
                        <?php if ($gw_key === 'midtrans'): 
                            $midtrans_opts = get_option('woocommerce_midtrans_settings', []);
                        ?>
                        <hr><h4>Konfigurasi Midtrans</h4>
                        <div class="row-g row-g-2">
                            <div><label>Server Key</label><input type="text" name="midtrans_server_key" class="form-control" value="<?php echo esc_attr($midtrans_opts['server_key_v2'] ?? ($midtrans_opts['server_key'] ?? '')); ?>"></div>
                            <div><label>Client Key</label><input type="text" name="midtrans_client_key" class="form-control" value="<?php echo esc_attr($midtrans_opts['client_key_v2'] ?? ($midtrans_opts['client_key'] ?? '')); ?>"></div>
                            <div><label class="checkbox-wrap"><input type="checkbox" name="midtrans_is_production" value="1" <?php checked(($midtrans_opts['environment'] ?? 'sandbox'), 'production'); ?>> Mode Production</label></div>
                        </div>
                        <?php elseif ($gw_key === 'xendit'): ?>
                        <hr><h4>Konfigurasi Xendit</h4>
                        <div><label>API Key</label><input type="text" name="xendit_api_key" class="form-control" value="<?php echo get_option('xendit_api_key', ''); ?>"></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" name="submit_payment" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Simpan Semua Pengaturan</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // SCRIPT MENU MOBILE (SIDEBAR TOGGLE)
        const btn = document.getElementById('mobile-menu-btn');
        const sidebar = document.querySelector('.sdash-sidebar');
        if(btn && sidebar) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                sidebar.classList.toggle('show');
            });
        }
        document.addEventListener('click', function(e) {
            if(sidebar && sidebar.classList.contains('show') && !sidebar.contains(e.target) && e.target !== btn) {
                sidebar.classList.remove('show');
            }
        });

        // TOGGLE CARDS (Buka/Tutup Panel)
        document.querySelectorAll('.toggle-header').forEach(header => {
            header.addEventListener('click', function(e) {
                // Jangan toggle jika mengklik tombol, link, atau checkbox di dalam header
                if(e.target.closest('a') || e.target.closest('button') || e.target.closest('input')) return;
                
                const body = this.nextElementSibling;
                const icon = this.querySelector('.toggle-icon');
                
                if (body && body.style.display === 'none') {
                    body.style.display = 'block';
                    if(icon) icon.style.transform = 'rotate(0deg)';
                } else if (body) {
                    body.style.display = 'none';
                    if(icon) icon.style.transform = 'rotate(180deg)';
                }
            });
        });

        // AUTO-REFRESH SCRIPT (Mencegah Double Submit)
        const successAlert = document.querySelector('.sd-alert-success');
        if (successAlert) {
            let seconds = 2;
            const timerSpan = document.createElement('span');
            timerSpan.style.marginLeft = '10px';
            timerSpan.style.fontSize = '0.85em';
            timerSpan.style.fontWeight = 'normal';
            timerSpan.innerHTML = `(Refresh otomatis dalam ${seconds} detik...)`;
            successAlert.appendChild(timerSpan);

            const countdown = setInterval(() => {
                seconds--;
                timerSpan.innerHTML = `(Refresh otomatis dalam ${seconds} detik...)`;
                if (seconds <= 0) {
                    clearInterval(countdown);
                    const urlParams = new URLSearchParams(window.location.search);
                    const currentHalaman = urlParams.get('halaman') || 'dashboard';
                    // Refresh hanya ke param halaman, menghapus sisa GET param (edit, del, dll)
                    window.location.href = window.location.pathname + '?halaman=' + currentHalaman;
                }
            }, 1000);
        }
    });
</script>

<?php get_footer(); ?>