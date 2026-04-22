<?php
/**
 * Template Name: Dashboard Supply Logistik (Lengkap) - Revisi Bulk Delete & Finance Detail
 * Fitur: Katalog produk (CRUD, Live Search, Bulk CSV, Quick Edit), Verifikasi Order, Ekspor Mekari Jurnal,
 *        Bulk Delete Order, Validasi Finance dengan Detail & Upload Bukti Bayar, Feedback ke Gudang
 */
if ( ! is_user_logged_in() ) { wp_redirect( wp_login_url( get_permalink() ) ); exit; }

$current_user = wp_get_current_user();
$user_role    = $current_user->roles[0] ?? 'subscriber';
$is_admin     = current_user_can('administrator');
$is_gudang    = in_array($user_role, ['staff_gudang', 'operasional_manager']) || $is_admin;
$is_finance   = in_array($user_role, ['finance_awor']) || $is_admin;

if ( !$is_gudang && !$is_finance && !$is_admin ) wp_die('Akses ditolak. Halaman ini khusus Tim Supply & Logistik.');

$halaman = sanitize_text_field($_GET['halaman'] ?? 'beranda');
$view_id = intval($_GET['view'] ?? 0);
$message = '';

$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : '';
// Helper functions
if ( ! function_exists('awor_sdash_alert') ) {
    function awor_sdash_alert($t, $m) { return "<div class='sd-alert sd-alert-{$t}'><i class='fas fa-info-circle'></i> {$m}</div>"; }
}
if ( ! function_exists('awor_sdash_badge') ) {
    function awor_sdash_badge($st) {
        $map = [
            'Menunggu Verifikasi' => 'badge-warning', 'Proses Verifikasi' => 'badge-warning',
            'Diproses' => 'badge-info', 'Dikirim' => 'badge-primary',
            'Sudah Dibayar' => 'badge-teal', 'Selesai' => 'badge-success',
            'Dibatalkan' => 'badge-danger', 'Tersedia' => 'badge-teal', 'Habis' => 'badge-danger'
        ];
        $col = $map[$st] ?? 'badge-secondary';
        return "<span class='sd-badge {$col}'>" . esc_html($st) . "</span>";
    }
}
if ( ! function_exists('awor_sdash_rp') ) {
    function awor_sdash_rp($v) { return 'Rp ' . number_format(floatval($v), 0, ',', '.'); }
}

// ======================== EKSPOR KE MEKARI JURNAL (XLSX/CSV) ========================
if ( ! function_exists('awor_export_mekari_xlsx_supply') ) {
    function awor_export_mekari_xlsx_supply($order_id, $type = 'sales_order') {
        $order = get_post($order_id);
        if (!$order || $order->post_type != 'supply_request') return false;
        
        $items = get_post_meta($order_id, '_supply_multi_items', true);
        if (!is_array($items) || empty($items)) return false;
        
        // Auto-Sync Data Outlet
        $outlet_id        = get_post_meta($order_id, '_outlet_id', true);
        $outlet_name      = get_post_meta($order_id, '_outlet_name', true) ?: get_the_title($outlet_id);
        $outlet_email     = get_post_meta($order_id, '_outlet_email', true) ?: get_the_author_meta('user_email', $order->post_author);
        
        // Tarik otomatis alamat dari Master Data Outlet jika kosong
        $alamat_master    = $outlet_id ? get_post_meta($outlet_id, 'alamat_outlet', true) : '';
        $billing_addr     = get_post_meta($order_id, '_billing_address', true) ?: ($alamat_master ?: "Alamat Outlet " . $outlet_name);
        $shipping_addr    = get_post_meta($order_id, '_shipping_address', true) ?: ($alamat_master ?: "Alamat Outlet " . $outlet_name);
        
        $order_date       = get_the_date('Y-m-d', $order_id);
        $due_date         = get_post_meta($order_id, '_due_date', true) ?: date('Y-m-d', strtotime('+30 days'));
        $shipping_date    = get_post_meta($order_id, '_shipping_date', true);
        $ship_via         = get_post_meta($order_id, '_ship_via', true);
        $tracking_no      = get_post_meta($order_id, '_tracking_no', true);
        $customer_ref_no  = get_post_meta($order_id, '_customer_ref_no', true);
        $order_number     = 'SO-' . $order_id;
        $invoice_number   = 'INV-' . $order_id;
        $quote_number     = 'QT-' . $order_id;
        $message_order    = get_post_meta($order_id, '_message_order', true);
        $memo             = get_post_meta($order_id, '_memo', true);
        $order_discount   = get_post_meta($order_id, '_order_discount', true);
        $tax_rate         = get_post_meta($order_id, '_tax_rate', true) ?: 11;
        $shipping_fee     = get_post_meta($order_id, '_shipping_fee', true) ?: 0;
        $paid_status      = get_post_meta($order_id, '_paid_status', true) ?: 'no';
        $payment_method   = get_post_meta($order_id, '_payment_method', true) ?: 'Transfer';
        $paid_to_account  = get_post_meta($order_id, '_paid_to_account_code', true) ?: '1-0000';
        $tags             = get_post_meta($order_id, '_tags', true);
        $warehouse_name   = get_post_meta($order_id, '_warehouse_name', true);
        $currency         = 'IDR';
        $custom_fields    = get_post_meta($order_id, '_custom_fields', true);
        
        if ($type === 'sales_invoice') {
            $headers = [
                '*Customer', 'Email', 'BillingAddress', 'ShippingAddress', '*InvoiceDate', '*DueDate',
                'ShippingDate', 'ShipVia', 'TrackingNo', 'CustomerRefNo', '*InvoiceNumber', 'Message',
                'Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice',
                'ProductDiscountRate(%)', 'InvoiceDiscount(value or %)', 'TaxName', 'TaxRate(%)',
                'ShippingFee', 'WitholdingAccountCode', 'WitholdingAmount(value or %)', '#paid?(yes/no)',
                '#PaymentMethod', '#PaidToAccountCode', 'Tags (use ; to separate tags)', 'WarehouseName',
                '#currency code(example: IDR, USD, CAD)', 'Custom_Fields_[Nama_Fields]'
            ];
        } elseif ($type === 'sales_quote') {
            $headers = [
                '*Customer', 'Email', 'BillingAddress', '*QuoteDate', '*ExpiryDate',
                'ShippingDate', 'ShipVia', 'CustomerRefNo', '*QuoteNumber', 'Message',
                'Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice',
                'ProductDiscountRate(%)', 'QuoteDiscount(value or %)', 'TaxName', 'TaxRate(%)',
                'ShippingFee', 'Tags (use ; to separate tags)', '#currency code(example: IDR,USD,CAD)',
                'Custom_Fields_[Nama_Fields]'
            ];
        } else {
            $headers = [
                '*Customer', 'Email', 'BillingAddress', 'ShippingAddress', '*OrderDate', '*DueDate',
                'ShippingDate', 'ShipVia', 'TrackingNo', 'CustomerRefNo', '*OrderNumber', 'Message',
                'Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice',
                'ProductDiscountRate(%)', 'OrderDiscount(value or %)', 'TaxName', 'TaxRate(%)',
                'ShippingFee', '#paid?(yes/no)', '#PaymentMethod', '#PaidToAccountCode',
                'Tags (use ; to separate tags)', 'WarehouseName', '#currency code(example: IDR,USD,CAD)',
                'Custom_Fields_[Nama_Fields]'
            ];
        }
        
        $filename = sprintf('%s_%s_%s.xlsx', $type, $order_number, date('Ymd'));
        $use_spreadsheet = class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet');
        
        if ($use_spreadsheet) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col++ . '1', $header);
            }
        } else {
            $filename = str_replace('.xlsx', '.csv', $filename);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers);
        }

        $row_idx = 2;
        foreach ($items as $item) {
            $product_name = get_the_title($item['id']);
            $qty_verified = isset($item['qty_verified']) ? $item['qty_verified'] : $item['qty'];
            $price = isset($item['unit_price_after_discount']) ? $item['unit_price_after_discount'] : ($item['price'] ?? 0);
            $discount_percent = $item['discount_percent'] ?? 0;
            $unit = $item['unit'] ?? 'pcs';
            $description = $item['description'] ?? '';
            
            if ($type === 'sales_invoice') {
                $row_data = [
                    $outlet_name, $outlet_email, $billing_addr, $shipping_addr, $order_date, $due_date,
                    $shipping_date, $ship_via, $tracking_no, $customer_ref_no, $invoice_number,
                    $message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,
                    $discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,
                    '', '', ($paid_status == 'yes' ? 'yes' : 'no'), $payment_method, $paid_to_account,
                    $tags, $warehouse_name, $currency, $custom_fields
                ];
            } elseif ($type === 'sales_quote') {
                $row_data = [
                    $outlet_name, $outlet_email, $billing_addr, $order_date, $due_date,
                    $shipping_date, $ship_via, $customer_ref_no, $quote_number,
                    $message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,
                    $discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,
                    $tags, $currency, $custom_fields
                ];
            } else {
                $row_data = [
                    $outlet_name, $outlet_email, $billing_addr, $shipping_addr, $order_date, $due_date,
                    $shipping_date, $ship_via, $tracking_no, $customer_ref_no, $order_number,
                    $message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,
                    $discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,
                    ($paid_status == 'yes' ? 'yes' : 'no'), $payment_method, $paid_to_account,
                    $tags, $warehouse_name, $currency, $custom_fields
                ];
            }

            if ($use_spreadsheet) {
                $colIdx = 'A';
                foreach ($row_data as $value) {
                    $sheet->setCellValue($colIdx++ . $row_idx, $value);
                }
                $row_idx++;
            } else {
                fputcsv($output, $row_data);
            }
        }

        if ($use_spreadsheet) {
            foreach (range('A', $sheet->getHighestDataColumn()) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        } else {
            fclose($output);
        }
        exit;
    }
}

// TANGKAP TRIGGER DOWNLOAD EXPORT
if (isset($_GET['export_mekari']) && in_array($_GET['export_mekari'], ['sales_order','sales_invoice','sales_quote'])) {
    $vid = intval($_GET['view'] ?? 0);
    if ($vid) { awor_export_mekari_xlsx_supply($vid, sanitize_text_field($_GET['export_mekari'])); }
}

// ======================== HANDLER KATALOG ========================
if ( $halaman === 'katalog' && $is_gudang ) {
    
    // Hapus Produk
    if ( isset($_GET['del_item']) && wp_verify_nonce($_GET['_wpnonce'], 'del_supply_'.intval($_GET['del_item'])) ) {
        wp_delete_post(intval($_GET['del_item']), true);
        $message = awor_sdash_alert('success', 'Produk berhasil dihapus.');
    }
    
    // Simpan Produk (Tambah/Edit Full)
    if ( isset($_POST['save_item']) && wp_verify_nonce($_POST['supply_nonce'], 'supply_save') ) {
        $id = intval($_POST['item_id'] ?? 0);
        $post_data = [
            'post_title' => sanitize_text_field($_POST['item_name']),
            'post_type'  => 'supply_item',
            'post_status'=> 'publish',
        ];
        if ( $id ) $post_data['ID'] = $id;
        $pid = wp_insert_post($post_data);
        if ( $pid && !is_wp_error($pid) ) {
            update_post_meta($pid, '_sku', sanitize_text_field($_POST['sku']));
            update_post_meta($pid, '_brand', sanitize_text_field($_POST['brand']));
            update_post_meta($pid, '_unit', sanitize_text_field($_POST['unit']));
            update_post_meta($pid, '_price', floatval($_POST['price']));
            update_post_meta($pid, '_supplier', sanitize_text_field($_POST['supplier']));
            update_post_meta($pid, '_description', sanitize_textarea_field($_POST['description']));
            update_post_meta($pid, '_stock_status', sanitize_text_field($_POST['stock_status'])); // Tersedia / Habis
            if ( !empty($_POST['category']) ) {
                $cat_id = intval($_POST['category']);
                wp_set_object_terms($pid, $cat_id, 'supply_cat');
            }
            $message = awor_sdash_alert('success', 'Produk berhasil disimpan.');
        } else {
            $message = awor_sdash_alert('danger', 'Gagal menyimpan produk.');
        }
    }
    
    // Simpan Quick Edit
    if ( isset($_POST['quick_edit_item']) && wp_verify_nonce($_POST['supply_nonce'], 'supply_save') ) {
        $id = intval($_POST['item_id'] ?? 0);
        if ( $id ) {
            wp_update_post(['ID' => $id, 'post_title' => sanitize_text_field($_POST['item_name'])]);
            update_post_meta($id, '_sku', sanitize_text_field($_POST['sku']));
            update_post_meta($id, '_stock_status', sanitize_text_field($_POST['stock_status']));
            $message = awor_sdash_alert('success', 'Perubahan cepat berhasil disimpan.');
        }
    }

    // Bulk Upload CSV
    if ( isset($_POST['upload_csv_catalog']) && wp_verify_nonce($_POST['supply_nonce'], 'upload_csv_catalog') ) {
        if ( !empty($_FILES['csv_file']['name']) ) {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            $headers = fgetcsv($handle);
            if ( $headers ) {
                $headers[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $headers[0]); // Clear BOM
                $col_name  = array_search('*ProductName', $headers);
                $col_sku   = array_search('ProductCode', $headers);
                if ($col_sku === false) $col_sku = array_search('*ProductCode', $headers);
                $col_unit  = array_search('Unit', $headers);
                $col_price = array_search('BuyUnitPrice', $headers);
                if ($col_price === false) $col_price = array_search('SellUnitPrice', $headers);
                
                if ( $col_name !== false ) {
                    $count = 0;
                    while ( ($row = fgetcsv($handle)) !== false ) {
                        $pname = trim($row[$col_name] ?? '');
                        if (empty($pname)) continue;
                        
                        $sku   = $col_sku !== false ? trim($row[$col_sku]) : '';
                        $unit  = $col_unit !== false ? trim($row[$col_unit]) : 'pcs';
                        $price = $col_price !== false ? floatval($row[$col_price]) : 0;
                        
                        // Cek apakah produk sudah ada
                        $exists = get_posts(['post_type' => 'supply_item', 'title' => $pname, 'post_status' => 'publish']);
                        if ( empty($exists) ) {
                            $pid = wp_insert_post(['post_title' => $pname, 'post_type' => 'supply_item', 'post_status' => 'publish']);
                            if ($pid) {
                                update_post_meta($pid, '_sku', $sku);
                                update_post_meta($pid, '_unit', $unit);
                                update_post_meta($pid, '_price', $price);
                                update_post_meta($pid, '_stock_status', 'Tersedia');
                                $count++;
                            }
                        }
                    }
                    $message = awor_sdash_alert('success', "$count produk baru berhasil diimpor dari CSV.");
                } else {
                    $message = awor_sdash_alert('danger', 'Format CSV salah. Kolom <strong>*ProductName</strong> wajib ada.');
                }
            }
            fclose($handle);
        }
    }
}

// ======================== BULK DELETE ORDER ========================
if ( isset($_POST['bulk_delete_orders']) && wp_verify_nonce($_POST['bulk_nonce'] ?? '', 'bulk_delete_orders') && $is_gudang ) {
    $order_ids = $_POST['order_ids'] ?? [];
    if ( !empty($order_ids) && is_array($order_ids) ) {
        $deleted = 0;
        foreach ($order_ids as $oid) {
            $oid = intval($oid);
            $status = get_post_meta($oid, '_status_supply', true);
            // Hanya boleh hapus jika status Menunggu Verifikasi atau Dibatalkan
            if ( in_array($status, ['Menunggu Verifikasi', 'Dibatalkan']) ) {
                wp_delete_post($oid, true);
                $deleted++;
            }
        }
        $message = awor_sdash_alert('success', "$deleted order berhasil dihapus.");
    }
}

// ======================== HANDLER VERIFIKASI ORDER ========================
if ( isset($_POST['update_order_status']) && $view_id && wp_verify_nonce($_POST['supply_nonce'], 'supply_verif_'.$view_id) ) {
    $status = sanitize_text_field($_POST['status_verif'] ?? 'Proses Verifikasi');
    
    // Batasi gudang tidak bisa mengubah ke status Selesai atau Sudah Dibayar
    if ( $is_gudang && !$is_admin && in_array($status, ['Selesai', 'Sudah Dibayar']) ) {
        $message = awor_sdash_alert('danger', 'Gudang tidak diizinkan mengubah status menjadi Selesai atau Sudah Dibayar. Silakan serahkan ke Finance.');
    } else {
        $verify_qty = $_POST['verify_qty'] ?? [];
        $discount_percent = $_POST['discount_percent'] ?? [];
        $items = get_post_meta($view_id, '_supply_multi_items', true);
        $updated = false;
        if ( is_array($items) ) {
            foreach ( $items as $idx => &$item ) {
                if ( isset($verify_qty[$idx]) ) {
                    $item['qty_verified'] = intval($verify_qty[$idx]);
                }
                if ( isset($discount_percent[$idx]) ) {
                    $disc_pct = floatval($discount_percent[$idx]);
                    $item['discount_percent'] = $disc_pct;
                    $price = floatval($item['price'] ?? 0);
                    $disc_amount = $price * ($disc_pct / 100);
                    $item['discount_amount'] = $disc_amount;
                    $item['unit_price_after_discount'] = $price - $disc_amount;
                }
                $updated = true;
            }
            if ( $updated ) {
                update_post_meta($view_id, '_supply_multi_items', $items);
                $total = 0;
                foreach ( $items as $it ) {
                    $qty = intval($it['qty_verified'] ?? $it['qty']);
                    $price = floatval($it['unit_price_after_discount'] ?? $it['price'] ?? 0);
                    $total += $price * $qty;
                }
                update_post_meta($view_id, '_total_estimasi', $total);
            }
        }
        
        // Simpan data pengiriman
        update_post_meta($view_id, '_status_supply', $status);
        if ( $status === 'Dikirim' && empty(get_post_meta($view_id, '_shipping_date', true)) ) {
            update_post_meta($view_id, '_shipping_date', current_time('Y-m-d'));
        }
        update_post_meta($view_id, '_ship_via', sanitize_text_field($_POST['ship_via'] ?? ''));
        update_post_meta($view_id, '_tracking_no', sanitize_text_field($_POST['tracking_no'] ?? ''));
        update_post_meta($view_id, '_customer_ref_no', sanitize_text_field($_POST['customer_ref_no'] ?? ''));
        update_post_meta($view_id, '_message_order', sanitize_textarea_field($_POST['message_order'] ?? ''));
        update_post_meta($view_id, '_memo', sanitize_textarea_field($_POST['memo'] ?? ''));
        update_post_meta($view_id, '_order_discount', sanitize_text_field($_POST['order_discount'] ?? ''));
        update_post_meta($view_id, '_tax_rate', floatval($_POST['tax_rate'] ?? 11));
        update_post_meta($view_id, '_shipping_fee', floatval($_POST['shipping_fee'] ?? 0));
        update_post_meta($view_id, '_paid_status', sanitize_text_field($_POST['paid_status'] ?? 'no'));
        update_post_meta($view_id, '_payment_method', sanitize_text_field($_POST['payment_method'] ?? ''));
        update_post_meta($view_id, '_paid_to_account_code', sanitize_text_field($_POST['paid_to_account_code'] ?? ''));
        
        update_post_meta($view_id, '_tags', sanitize_text_field($_POST['tags'] ?? ''));
        update_post_meta($view_id, '_warehouse_name', sanitize_text_field($_POST['warehouse_name'] ?? ''));
        update_post_meta($view_id, '_custom_fields', sanitize_textarea_field($_POST['custom_fields'] ?? ''));
        
        if ( !empty($_FILES['inv_gudang']['name']) && $is_gudang ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $up = wp_handle_upload($_FILES['inv_gudang'], ['test_form'=>false]);
            if ( !isset($up['error']) ) update_post_meta($view_id, '_file_invoice_gudang', $up['url']);
        }
        // Hapus bagian upload bukti bayar untuk gudang
        // if ( !empty($_FILES['bukti_bayar']['name']) && $is_finance ) { ... } tidak ada di sini
        
        if ( isset($_POST['catatan_internal']) ) {
            update_post_meta($view_id, '_catatan_gudang', sanitize_textarea_field($_POST['catatan_internal']));
        }
        if ( $status === 'Selesai' ) { 
            update_post_meta($view_id, '_completed_date', current_time('mysql')); 
            update_post_meta($view_id, '_finance_verified', current_time('mysql')); // Tandai tervalidasi
        }
        
        $message = awor_sdash_alert('success', "Order #$view_id berhasil diperbarui.");
    }
}

// ======================== HANDLER UPLOAD DELIVERY SLIP ========================
if ( isset($_POST['upload_verified_slip']) && $view_id && wp_verify_nonce($_POST['supply_nonce'], 'supply_verif_'.$view_id) ) {
    if ( !empty($_FILES['verified_slip']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $up = wp_handle_upload($_FILES['verified_slip'], ['test_form'=>false]);
        if ( !isset($up['error']) ) {
            update_post_meta($view_id, '_delivery_slip_verified_file', $up['url']);
            update_post_meta($view_id, '_delivery_verified_date', current_time('mysql'));
            $message = awor_sdash_alert('success', 'Delivery slip terverifikasi berhasil diupload.');
        } else {
            $message = awor_sdash_alert('danger', 'Gagal upload file: ' . $up['error']);
        }
    }
}

// ======================== HANDLER FINANCE VALIDASI (DENGAN UPLOAD BUKTI & MEMO) ========================
if ( isset($_POST['finance_validate']) && wp_verify_nonce($_POST['finance_nonce'], 'finance_validate_'.intval($_POST['order_id'])) ) {
    $fid = intval($_POST['order_id']);
    $status_baru = sanitize_text_field($_POST['new_status'] ?? 'Selesai');
    
    // Upload bukti bayar jika ada
    if ( !empty($_FILES['bukti_bayar_finance']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $up = wp_handle_upload($_FILES['bukti_bayar_finance'], ['test_form'=>false]);
        if ( !isset($up['error']) ) {
            update_post_meta($fid, '_file_bukti_bayar', $up['url']);
        }
    }
    
    // Simpan memo feedback ke gudang
    if ( isset($_POST['finance_memo']) ) {
        update_post_meta($fid, '_finance_feedback_memo', sanitize_textarea_field($_POST['finance_memo']));
        // Tambahkan juga ke catatan internal agar gudang bisa melihat
        $catatan_lama = get_post_meta($fid, '_catatan_gudang', true);
        $new_catatan = $catatan_lama . "\n\n[Finance Feedback: " . current_time('d/m/Y H:i') . "] " . sanitize_textarea_field($_POST['finance_memo']);
        update_post_meta($fid, '_catatan_gudang', $new_catatan);
    }
    
    update_post_meta($fid, '_finance_verified', current_time('mysql'));
    update_post_meta($fid, '_status_supply', $status_baru);
    if ( $status_baru === 'Selesai' || $status_baru === 'Sudah Dibayar' ) {
        update_post_meta($fid, '_paid_status', 'yes');
    }
    if ( $status_baru === 'Selesai' ) {
        update_post_meta($fid, '_completed_date', current_time('mysql'));
    }
    
    $message = awor_sdash_alert('success', "Order #$fid telah divalidasi finance. Status: $status_baru.");
}

// ======================== HANDLER HAPUS SINGLE ORDER (DARI DETAIL) ========================
if ( isset($_GET['delete_order']) && is_numeric($_GET['delete_order']) && wp_verify_nonce($_GET['_wpnonce']??'', 'delete_order_'.$_GET['delete_order']) ) {
    $oid = intval($_GET['delete_order']);
    $status = get_post_meta($oid, '_status_supply', true);
    if ( in_array($status, ['Menunggu Verifikasi', 'Dibatalkan']) && ($is_gudang || $is_admin) ) {
        wp_delete_post($oid, true);
        $message = awor_sdash_alert('success', "Order #$oid berhasil dihapus.");
        wp_redirect(add_query_arg('halaman', 'verifikasi'));
        exit;
    } else {
        $message = awor_sdash_alert('danger', 'Order tidak dapat dihapus.');
    }
}

// Data untuk statistik (realtime)
$pending_q = new WP_Query(['post_type'=>'supply_request','post_status'=>'publish','posts_per_page'=>-1,'meta_query'=>[['key'=>'_status_supply','value'=>['Menunggu Verifikasi','Proses Verifikasi'],'compare'=>'IN']]]);
$selesai_q = new WP_Query(['post_type'=>'supply_request','post_status'=>'publish','posts_per_page'=>-1,'meta_query'=>[['key'=>'_status_supply','value'=>'Selesai']]]);
$total_items = wp_count_posts('supply_item')->publish ?? 0;

get_header(); 
$primary_color = get_theme_mod('primary_color', '#333333');
$accent_color = get_theme_mod('accent_color', '#B3B4B1');
?>
<style>
:root { 
    --primary: <?php echo esc_attr($primary_color); ?>; 
    --accent: <?php echo esc_attr($accent_color); ?>; 
    --bg-light: #FFFFFF; 
    --text-dark: #333333; 
}
*,*::before,*::after{box-sizing:border-box;} body { background: var(--bg-light); color: var(--text-dark); }
.sdash-root{display:flex;min-height:100vh;background:var(--bg-light);font-family:'Quicksand',sans-serif;}
.sdash-sidebar{width:260px;flex-shrink:0;background:#FFFFFF;color:var(--text-dark);position:fixed;top:0;left:0;bottom:0;overflow-y:auto;z-index:1000;transition:transform 0.3s ease; border-right:1px solid #e0e0e0;}
.sdash-main-wrap{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh; transition:margin-left 0.3s ease;}
.sdash-header-bar{background:#FFFFFF;border-bottom:1px solid #e0e0e0;padding:16px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:99;}
.sdash-main{padding:32px;}
.sdash-sidebar-head{padding:28px 20px 20px;text-align:center;border-bottom:1px solid #e0e0e0;}
.sdash-avatar{width:80px;height:80px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:32px;margin:0 auto 15px;overflow:hidden;}
.sdash-sidebar-head .user-name{font-weight:700;font-size:1.1rem;margin:0; color:var(--text-dark);}
.sdash-sidebar-head .user-role{font-size:0.7rem;text-transform:uppercase;background:rgba(51,51,51,0.1);color:var(--text-dark);padding:4px 12px;border-radius:30px;display:inline-block;margin-top:8px; font-weight:bold;}
.sdash-nav{padding:20px 15px;}
.sdash-nav-link{display:flex;align-items:center;gap:12px;padding:10px 16px;border-radius:12px;margin-bottom:6px;color:#555;text-decoration:none;font-weight:600;font-size:0.9rem;transition:all 0.2s;}
.sdash-nav-link:hover{background:var(--accent);color:#fff;}
.sdash-nav-link.active{background:var(--primary);color:#fff!important;}
.sdash-sidebar-footer{margin-top:auto;padding:20px;border-top:1px solid #e0e0e0;}
.sdash-sidebar-footer a{display:flex;align-items:center;gap:10px;color:#555;font-size:0.85rem;text-decoration:none;padding:8px 12px;border-radius:10px;}
.sdash-sidebar-footer a:hover{background:var(--accent);color:#fff;}
.sdash-card{background:#FFFFFF;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,0.05);margin-bottom:28px;overflow:hidden;border:1px solid #e0e0e0;}
.sdash-card-header{padding:18px 24px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafafa;}
.sdash-card-header h2{font-size:1rem;font-weight:700;margin:0;color:var(--primary);}
.sdash-card-body{padding:24px;}
.sdash-kpi-grid{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:24px;margin-bottom:32px;}
.kpi-card{background:#FFFFFF;border-radius:14px;padding:24px;box-shadow:0 4px 15px rgba(0,0,0,0.05);border-top:4px solid var(--accent); border-left:1px solid #e0e0e0; border-right:1px solid #e0e0e0; border-bottom:1px solid #e0e0e0;}
.kpi-value{font-size:2rem;font-weight:800;color:var(--primary);}
.sd-alert{padding:14px 20px;border-radius:10px;margin-bottom:24px;display:flex;align-items:center;gap:12px; font-weight:bold;}
.sd-alert-success{background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;}
.sd-alert-danger{background:#ffebee;color:#c62828;border:1px solid #ffcdd2;}
.sdash-table{width:100%;border-collapse:collapse;font-size:0.85rem;}
.sdash-table th{text-align:left;padding:14px 16px;background:#f9f9f9;color:var(--primary);font-size:0.7rem;text-transform:uppercase; white-space:nowrap;}
.sdash-table td{padding:14px 16px;border-bottom:1px solid #f0f0f0; vertical-align:middle;}
.sd-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:700;text-transform:uppercase; white-space:nowrap;}
.badge-warning{background:#fff3e0;color:#ef6c00;}
.badge-primary{background:#e8eaf6;color:#3949ab;}
.badge-teal{background:#e0f2f1;color:#00796b;}
.badge-success{background:#e8f5e9;color:#2e7d32;}
.badge-danger{background:#ffebee;color:#c62828;}
.btn-sdash{display:inline-flex;align-items:center;gap:8px;padding:8px 20px;border-radius:8px;font-weight:700;font-size:0.85rem;border:none;cursor:pointer;text-decoration:none; white-space:nowrap; transition:0.2s;}
.btn-sdash-primary{background:var(--primary);color:#fff;}
.btn-sdash-primary:hover{background:var(--accent);color:#fff;}
.btn-sdash-gold{background:var(--accent);color:#fff;}
.btn-sdash-gold:hover{background:var(--primary);color:#fff;}
.btn-sdash-outline{background:transparent;color:var(--primary);border:1.5px solid #e0e0e0;}
.btn-sdash-outline:hover{border-color:var(--primary); background:#f9f9f9;}
.btn-sdash-sm{padding:5px 14px;font-size:0.75rem;}
.btn-sdash-danger{background:#c62828;color:#fff;}
.btn-sdash-danger:hover{background:#b71c1c;}
.sdash-form label{display:block;font-size:0.7rem;font-weight:700;color:var(--primary);margin-bottom:6px;text-transform:uppercase;}
.sdash-form .form-control, .sdash-form .form-select{border:1px solid #e0e0e0;border-radius:8px;padding:10px 14px;font-size:0.9rem;width:100%;background:#fafafa;margin-bottom:16px; transition:0.2s;}
.sdash-form .form-control:focus, .sdash-form .form-select:focus{border-color:var(--accent); outline:none; box-shadow:0 0 0 3px rgba(179,180,177,0.2); background:#fff;}
.text-right{text-align:right;}
.text-center{text-align:center;}

.menu-toggle{display:none;background:var(--primary);color:#fff;border:none;padding:8px 15px;border-radius:8px;cursor:pointer;}
@media (max-width: 992px) {
    .sdash-sidebar { transform: translateX(-100%); }
    .sdash-main-wrap { margin-left: 0; width: 100%; }
    .sdash-sidebar.open { transform: translateX(0); box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
    .menu-toggle { display: block; }
    .sdash-header-bar { padding: 12px 20px; }
    .sdash-main { padding: 20px; }
}
.table-scroll { overflow-x: auto; width: 100%; }

/* Style untuk dynamic Tag Input */
.tag-container { display: flex; flex-wrap: wrap; gap: 8px; border: 1px solid #e0e0e0; border-radius: 8px; padding: 6px 14px; background: #fafafa; min-height: 44px; align-items: center; margin-bottom: 16px; transition: 0.2s; }
.tag-container:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(179,180,177,0.2); background:#fff;}
.tag-pill { background: var(--accent); color: #fff; border-radius: 20px; padding: 4px 12px; font-size: 0.75rem; display: flex; align-items: center; gap: 6px; font-weight: bold; }
.tag-pill span { cursor: pointer; background: rgba(255,255,255,0.3); border-radius: 50%; width: 16px; height: 16px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; }
.tag-pill span:hover { background: rgba(255,255,255,0.6); color: #111; }
.tag-input { border: none; outline: none; background: transparent; flex: 1; min-width: 100px; font-size: 0.9rem; color: var(--primary); padding: 4px 0; }

/* Checkbox bulk */
.bulk-checkbox { width: 20px; height: 20px; cursor: pointer; }
@media (max-width: 768px) {
    #mediaViewerModal > div {
        width: 95% !important;
        height: 90% !important;
    }
}

</style>

<div class="sdash-root">
<aside class="sdash-sidebar" id="sidebar">
    <div class="sdash-sidebar-head">
        <div class="sdash-avatar"><?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?></div>
        <p class="user-name"><?php echo esc_html($current_user->display_name); ?></p>
        <span class="user-role"><?php echo str_replace('_', ' ', $user_role); ?></span>
    </div>
    <div class="sdash-nav">
        <div style="font-size:0.7rem; padding-left:16px; margin-bottom:8px; color:#aaa;">Logistik & Gudang</div>
        <a href="?halaman=beranda" class="sdash-nav-link <?php echo $halaman === 'beranda' ? 'active' : ''; ?>"><i class="fas fa-chart-pie nav-icon"></i> Dashboard</a>
        <a href="?halaman=katalog" class="sdash-nav-link <?php echo $halaman === 'katalog' ? 'active' : ''; ?>"><i class="fas fa-boxes nav-icon"></i> Katalog Produk</a>
        <a href="?halaman=verifikasi" class="sdash-nav-link <?php echo $halaman === 'verifikasi' ? 'active' : ''; ?>"><i class="fas fa-clipboard-check nav-icon"></i> Verifikasi Order</a>
        <?php if ($is_finance) : ?>
        <a href="?halaman=finance" class="sdash-nav-link <?php echo $halaman === 'finance' ? 'active' : ''; ?>"><i class="fas fa-coins nav-icon"></i> Validasi Finance</a>
        <?php endif; ?>
    </div>
    <div class="sdash-sidebar-footer">
        <a href="<?php echo home_url(); ?>"><i class="fas fa-arrow-left"></i> Kembali ke Web</a>
        <a href="<?php echo wp_logout_url(home_url()); ?>"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</aside>

<div class="sdash-main-wrap">
    <div class="sdash-header-bar">
        <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i> Menu</button>
        <div style="margin-left:10px;">
            <h1 style="font-size:1.2rem; margin:0; color:var(--text-dark);">Portal Logistik & Supply</h1>
            <p class="page-sub" style="color:#888; font-size:0.8rem; margin:0;"><?php echo date_i18n('l, j F Y'); ?></p>
        </div>
        <div style="flex:1;"></div>
    </div>
    <main class="sdash-main">
        <?php echo $message; ?>

        <?php if ($halaman === 'beranda') : ?>
            <div class="sdash-kpi-grid">
                <div class="kpi-card"><div class="kpi-value"><?php echo $pending_q->found_posts; ?></div><div class="kpi-label">Perlu Verifikasi</div></div>
                <div class="kpi-card"><div class="kpi-value"><?php echo $selesai_q->found_posts; ?></div><div class="kpi-label">Selesai</div></div>
                <div class="kpi-card"><div class="kpi-value"><?php echo $total_items; ?></div><div class="kpi-label">Total Produk</div></div>
            </div>
            <div class="sdash-card">
                <div class="sdash-card-header"><h2>⚠️ Order Butuh Verifikasi</h2><a href="?halaman=verifikasi" class="btn-sdash btn-sdash-outline btn-sdash-sm">Lihat Semua</a></div>
                <div class="table-scroll"><table class="sdash-table"><thead><tr><th>ID</th><th>Outlet</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                <?php if ($pending_q->have_posts()) : while($pending_q->have_posts()) : $pending_q->the_post(); ?>
                <tr><td>#<?php echo get_the_ID(); ?></td><td><?php echo esc_html(get_post_meta(get_the_ID(),'_outlet_name',true)); ?></td><td><?php echo get_the_date('d/m/Y'); ?></td><td><?php echo awor_sdash_badge(get_post_meta(get_the_ID(),'_status_supply',true)); ?></td><td><a href="?halaman=detail-request&view=<?php the_ID(); ?>" class="btn-sdash btn-sdash-primary btn-sdash-sm">Proses</a></td></tr>
                <?php endwhile; wp_reset_postdata(); else: ?><tr><td colspan="5" class="text-center">Semua order sudah diproses.</td></tr><?php endif; ?>
                </tbody></table></div>
            </div>

        <?php elseif ($halaman === 'katalog') : ?>
            <?php if ( $is_gudang ) : ?>
            <!-- ... Bagian katalog tetap sama seperti sebelumnya ... -->
            <div class="sdash-card"><div class="sdash-card-header"><h2><i class="fas fa-file-csv"></i> Bulk Upload Produk CSV (Mekari)</h2></div><div class="sdash-card-body">
                <form method="post" enctype="multipart/form-data" class="sdash-form" style="display:flex; gap:15px; align-items:center; flex-wrap:wrap;">
                    <?php wp_nonce_field('upload_csv_catalog', 'supply_nonce'); ?>
                    <input type="file" name="csv_file" class="form-control" accept=".csv" style="width:auto; margin:0;" required>
                    <button type="submit" name="upload_csv_catalog" class="btn-sdash btn-sdash-gold"><i class="fas fa-upload"></i> Proses Import</button>
                    <span style="font-size:0.75rem; color:#888;">(Wajib ada kolom *ProductName & ProductCode/SKU)</span>
                </form>
            </div></div>

            <div class="sdash-card"><div class="sdash-card-header"><h2><?php echo isset($_GET['edit']) ? 'Edit Produk' : 'Tambah Produk Manual'; ?></h2></div><div class="sdash-card-body">
                <?php $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0; $product = $edit_id ? get_post($edit_id) : null; ?>
                <form method="post" class="sdash-form"><?php wp_nonce_field('supply_save', 'supply_nonce'); ?><input type="hidden" name="item_id" value="<?php echo $edit_id; ?>"><div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:20px;"><div><label>Nama Produk *</label><input type="text" name="item_name" class="form-control" value="<?php echo $product ? esc_attr($product->post_title) : ''; ?>" required></div><div><label>SKU</label><input type="text" name="sku" class="form-control" value="<?php echo $edit_id ? esc_attr(get_post_meta($edit_id,'_sku',true)) : ''; ?>"></div><div><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo $edit_id ? esc_attr(get_post_meta($edit_id,'_brand',true)) : ''; ?>"></div><div><label>Satuan</label><select name="unit" class="form-select"><option value="pcs">pcs</option><option value="kg">kg</option><option value="gram">gram</option><option value="liter">liter</option><option value="pack">pack</option></select></div><div><label>Harga Satuan (Rp)</label><input type="number" name="price" class="form-control" value="<?php echo $edit_id ? esc_attr(get_post_meta($edit_id,'_price',true)) : 0; ?>" min="0"></div>
                <div><label>Status Ketersediaan</label>
                    <select name="stock_status" class="form-select">
                        <option value="Tersedia" <?php selected(($edit_id ? get_post_meta($edit_id,'_stock_status',true) : ''), 'Tersedia'); ?>>Tersedia</option>
                        <option value="Habis" <?php selected(($edit_id ? get_post_meta($edit_id,'_stock_status',true) : ''), 'Habis'); ?>>Habis</option>
                    </select>
                </div>
                <div><label>Supplier</label><input type="text" name="supplier" class="form-control" value="<?php echo $edit_id ? esc_attr(get_post_meta($edit_id,'_supplier',true)) : ''; ?>"></div></div><div><label>Deskripsi</label><textarea name="description" class="form-control" rows="3"><?php echo $edit_id ? esc_textarea(get_post_meta($edit_id,'_description',true)) : ''; ?></textarea></div><div><label>Kategori</label><select name="category" class="form-select"><?php $cats = get_terms(['taxonomy'=>'supply_cat','hide_empty'=>false]); foreach($cats as $c) echo "<option value='{$c->term_id}'".($edit_id && has_term($c->term_id,'supply_cat',$edit_id)?' selected':'').">{$c->name}</option>"; ?></select></div><button type="submit" name="save_item" class="btn-sdash btn-sdash-primary"><i class="fas fa-save"></i> Simpan Produk</button><?php if($edit_id) echo '<a href="?halaman=katalog" class="btn-sdash btn-sdash-outline">Batal</a>'; ?></form>
            </div></div>
            
            <div class="sdash-card">
                <div class="sdash-card-header">
                    <h2>📦 Katalog Semua Produk</h2>
                    <a href="?halaman=katalog&edit=0" class="btn-sdash btn-sdash-gold btn-sdash-sm"><i class="fas fa-plus"></i> Tambah</a>
                </div>
                <div class="sdash-card-body" style="padding-top:10px;">
                    <div style="margin-bottom: 15px;">
                        <input type="text" id="liveSearchProduct" class="form-control" placeholder="🔍 Cari nama atau SKU produk..." style="max-width: 350px;">
                    </div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>Nama</th><th>SKU</th><th>Satuan</th><th>Harga</th><th>Ketersediaan</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php 
                            $items = get_posts(['post_type'=>'supply_item','numberposts'=>-1]); 
                            foreach($items as $p): 
                                $sku = get_post_meta($p->ID,'_sku',true); 
                                $unit = get_post_meta($p->ID,'_unit',true); 
                                $price = get_post_meta($p->ID,'_price',true); 
                                $stock_status = get_post_meta($p->ID,'_stock_status',true) ?: 'Tersedia';
                                $search_string = strtolower($p->post_title . ' ' . $sku);
                            ?>
                            <tr class="product-row" data-search="<?php echo esc_attr($search_string); ?>">
                                <td><strong><?php echo esc_html($p->post_title); ?></strong></td>
                                <td><code><?php echo esc_html($sku); ?></code></td>
                                <td><?php echo esc_html($unit); ?></td>
                                <td><?php echo awor_sdash_rp($price); ?></td>
                                <td><?php echo awor_sdash_badge($stock_status); ?></td>
                                <td>
                                    <button type="button" class="btn-sdash btn-sdash-primary btn-sdash-sm" onclick="toggleQuickEdit(<?php echo $p->ID; ?>)"><i class="fas fa-bolt"></i> Quick Edit</button>
                                    <a href="?halaman=katalog&edit=<?php echo $p->ID; ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-edit"></i></a> 
                                    <a href="?halaman=katalog&del_item=<?php echo $p->ID; ?>&_wpnonce=<?php echo wp_create_nonce('del_supply_'.$p->ID); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="color:#c62828; border-color:#ffcdd2;" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <tr id="quick-edit-<?php echo $p->ID; ?>" class="quick-edit-row" style="display:none; background:#f9f9f9;">
                                <td colspan="6" style="padding: 15px;">
                                    <form method="post" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:0;" class="sdash-form">
                                        <?php wp_nonce_field('supply_save', 'supply_nonce'); ?>
                                        <input type="hidden" name="item_id" value="<?php echo $p->ID; ?>">
                                        <input type="text" name="item_name" class="form-control" value="<?php echo esc_attr($p->post_title); ?>" style="margin:0; width:200px;" required>
                                        <input type="text" name="sku" class="form-control" value="<?php echo esc_attr($sku); ?>" style="margin:0; width:120px;" placeholder="SKU">
                                        <select name="stock_status" class="form-select" style="margin:0; width:130px;">
                                            <option value="Tersedia" <?php selected($stock_status, 'Tersedia'); ?>>Tersedia</option>
                                            <option value="Habis" <?php selected($stock_status, 'Habis'); ?>>Habis</option>
                                        </select>
                                        <button type="submit" name="quick_edit_item" class="btn-sdash btn-sdash-primary btn-sdash-sm">Simpan</button>
                                        <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="toggleQuickEdit(<?php echo $p->ID; ?>)">Batal</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <script>
                // Fungsi Toggle Quick Edit
                function toggleQuickEdit(id) {
                    var el = document.getElementById('quick-edit-' + id);
                    if(el.style.display === 'none' || el.style.display === '') {
                        el.style.display = 'table-row';
                    } else {
                        el.style.display = 'none';
                    }
                }
                
                // Live Search Produk
                document.addEventListener('DOMContentLoaded', function() {
                    const searchInput = document.getElementById('liveSearchProduct');
                    if(searchInput) {
                        searchInput.addEventListener('input', function() {
                            const filter = this.value.toLowerCase();
                            const rows = document.querySelectorAll('.product-row');
                            
                            rows.forEach(row => {
                                const searchData = row.getAttribute('data-search');
                                const qEditRow = row.nextElementSibling;
                                
                                if (searchData.includes(filter)) {
                                    row.style.display = '';
                                } else {
                                    row.style.display = 'none';
                                    if(qEditRow && qEditRow.classList.contains('quick-edit-row')) {
                                        qEditRow.style.display = 'none';
                                    }
                                }
                            });
                        });
                    }
                });
            </script>
            <?php else: echo awor_sdash_alert('danger', 'Akses ditolak.'); endif; ?>

        <?php elseif ($halaman === 'verifikasi') : 
            $filter_outlet = isset($_GET['filter_outlet']) ? intval($_GET['filter_outlet']) : 0;
            $filter_date   = isset($_GET['filter_date']) ? sanitize_text_field($_GET['filter_date']) : '';
            
            $args = [
                'post_type' => 'supply_request',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'orderby' => 'date',
                'order' => 'DESC'
            ];
            
            $meta_query = [];
            if ($filter_outlet) {
                $meta_query[] = [ 'key' => '_outlet_id', 'value' => $filter_outlet ];
            }
            if (!empty($meta_query)) {
                $args['meta_query'] = $meta_query;
            }
            
            if ($filter_date) {
                $args['date_query'] = [
                    [
                        'year'  => date('Y', strtotime($filter_date)),
                        'month' => date('m', strtotime($filter_date)),
                        'day'   => date('d', strtotime($filter_date)),
                    ]
                ];
            }
            $all_orders = new WP_Query($args);
        ?>
            <div class="sdash-card">
                <div class="sdash-card-header">
                    <h2>📋 Semua Order Supply</h2>
                </div>
                
                <div class="sdash-card-body" style="background:#fafafa; border-bottom:1px solid #f0f0f0; padding:15px 24px;">
                    <form method="get" class="sdash-form" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap; margin:0;">
                        <input type="hidden" name="halaman" value="verifikasi">
                        
                        <div style="flex:1; min-width:200px;">
                            <label>Filter Outlet</label>
                            <select name="filter_outlet" class="form-select" style="margin-bottom:0;">
                                <option value="">-- Semua Outlet --</option>
                                <?php foreach(get_posts(['post_type'=>'outlet','numberposts'=>-1]) as $o): ?>
                                    <option value="<?php echo $o->ID; ?>" <?php selected($filter_outlet, $o->ID); ?>><?php echo esc_html($o->post_title); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div style="flex:1; min-width:200px;">
                            <label>Filter Tanggal Request</label>
                            <input type="date" name="filter_date" class="form-control" value="<?php echo esc_attr($filter_date); ?>" style="margin-bottom:0;">
                        </div>
                        
                        <div style="display:flex; gap:10px;">
                            <button type="submit" class="btn-sdash btn-sdash-primary"><i class="fas fa-filter"></i> Terapkan</button>
                            <?php if($filter_outlet || $filter_date): ?>
                                <a href="?halaman=verifikasi" class="btn-sdash btn-sdash-outline">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Form Bulk Delete -->
                <form method="post" id="bulkDeleteForm">
                    <?php wp_nonce_field('bulk_delete_orders', 'bulk_nonce'); ?>
                    <input type="hidden" name="bulk_delete_orders" value="1">
                    
                    <div style="padding:10px 24px; background:#fff; border-bottom:1px solid #f0f0f0; display:flex; align-items:center; gap:15px;">
                        <button type="button" id="selectAllBtn" class="btn-sdash btn-sdash-outline btn-sdash-sm">Pilih Semua</button>
                        <button type="submit" class="btn-sdash btn-sdash-danger btn-sdash-sm" onclick="return confirm('Yakin hapus order yang dipilih? Hanya order dengan status Menunggu Verifikasi atau Dibatalkan yang akan dihapus.')"><i class="fas fa-trash"></i> Hapus Terpilih</button>
                    </div>
                    
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead>
                                <tr>
                                    <th style="width:30px;"><input type="checkbox" id="masterCheckbox" class="bulk-checkbox"></th>
                                    <th>ID Order</th><th>Outlet</th><th>Pemohon</th><th>Tanggal</th><th>Status</th><th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while($all_orders->have_posts()): $all_orders->the_post(); 
                                $status = get_post_meta(get_the_ID(), '_status_supply', true);
                                $can_delete = in_array($status, ['Menunggu Verifikasi', 'Dibatalkan']);
                            ?>
                                <tr>
                                    <td><input type="checkbox" name="order_ids[]" value="<?php the_ID(); ?>" class="order-checkbox bulk-checkbox" <?php echo $can_delete ? '' : 'disabled'; ?>></td>
                                    <td>#<?php echo get_the_ID(); ?></td>
                                    <td><?php echo esc_html(get_post_meta(get_the_ID(),'_outlet_name',true)); ?></td>
                                    <td><?php the_author(); ?></td>
                                    <td><?php echo get_the_date('d/m/Y'); ?></td>
                                    <td><?php echo awor_sdash_badge($status); ?></td>
                                    <td>
                                        <a href="?halaman=detail-request&view=<?php the_ID(); ?>" class="btn-sdash btn-sdash-primary btn-sdash-sm">Detail</a>
                                        <?php if ($can_delete && ($is_gudang || $is_admin)): ?>
                                            <a href="<?php echo wp_nonce_url(add_query_arg(['delete_order'=>get_the_ID()]), 'delete_order_'.get_the_ID()); ?>" class="btn-sdash btn-sdash-danger btn-sdash-sm" onclick="return confirm('Hapus order ini?')"><i class="fas fa-trash"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; wp_reset_postdata(); ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
            
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const masterCheckbox = document.getElementById('masterCheckbox');
                const checkboxes = document.querySelectorAll('.order-checkbox:not([disabled])');
                const selectAllBtn = document.getElementById('selectAllBtn');
                
                function updateMaster() {
                    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                    masterCheckbox.checked = allChecked;
                }
                
                if (masterCheckbox) {
                    masterCheckbox.addEventListener('change', function() {
                        checkboxes.forEach(cb => cb.checked = this.checked);
                    });
                }
                
                checkboxes.forEach(cb => cb.addEventListener('change', updateMaster));
                
                if (selectAllBtn) {
                    selectAllBtn.addEventListener('click', function() {
                        checkboxes.forEach(cb => cb.checked = true);
                        updateMaster();
                    });
                }
            });
            </script>

        <?php elseif ($halaman === 'detail-request') : 
            $order_id = $view_id;
            $items = get_post_meta($order_id, '_supply_multi_items', true);
            $status = get_post_meta($order_id, '_status_supply', true) ?: 'Menunggu Verifikasi';
            $outlet_name = get_post_meta($order_id, '_outlet_name', true);
            $catatan_gudang = get_post_meta($order_id, '_catatan_gudang', true);
            $inv_gudang = get_post_meta($order_id, '_file_invoice_gudang', true);
            // $bukti_bayar tidak diperlukan di sini
            $request_date = get_the_date('d/m/Y H:i', $order_id);
            $author_name = get_the_author_meta('display_name', get_post_field('post_author', $order_id));
            $delivery_verified_file = get_post_meta($order_id, '_delivery_slip_verified_file', true);
            
            // Data pengiriman
            $shipping_date = get_post_meta($order_id, '_shipping_date', true);
            $ship_via = get_post_meta($order_id, '_ship_via', true);
            $tracking_no = get_post_meta($order_id, '_tracking_no', true);
            $customer_ref_no = get_post_meta($order_id, '_customer_ref_no', true);
            $message_order = get_post_meta($order_id, '_message_order', true);
            $memo = get_post_meta($order_id, '_memo', true);
            $order_discount = get_post_meta($order_id, '_order_discount', true);
            $tax_rate = get_post_meta($order_id, '_tax_rate', true) ?: 11;
            $shipping_fee = get_post_meta($order_id, '_shipping_fee', true) ?: 0;
            $paid_status = get_post_meta($order_id, '_paid_status', true);
            $payment_method = get_post_meta($order_id, '_payment_method', true);
            $paid_to_account = get_post_meta($order_id, '_paid_to_account_code', true);
            $tags = get_post_meta($order_id, '_tags', true);
            $warehouse_name = get_post_meta($order_id, '_warehouse_name', true);
            $custom_fields = get_post_meta($order_id, '_custom_fields', true);
            
            // Status yang diizinkan untuk gudang (tidak termasuk Selesai/Sudah Dibayar)
            $allowed_status_gudang = ['Proses Verifikasi', 'Diproses', 'Dikirim', 'Dibatalkan'];
            
            if (isset($_GET['print_delivery_slip'])) {
                $o_id = get_post_meta($order_id, '_outlet_id', true);
                $alamat_cetak = $o_id ? get_post_meta($o_id, 'alamat_outlet', true) : get_post_meta($order_id,'_shipping_address',true);
                ?>
                <!DOCTYPE html><html><head><title>Delivery Slip #<?php echo $order_id; ?></title><style>body{font-family:sans-serif;padding:30px;}.slip{max-width:800px;margin:auto;border:1px solid #ccc;padding:20px;}.header{text-align:center;border-bottom:2px solid #d4a373;}.sign{margin-top:40px;display:flex;justify-content:space-between;}@media print{.btn-print{display:none;}}</style></head><body><div class="slip"><div class="header"><h2>DELIVERY SLIP</h2><p>Order #<?php echo $order_id; ?> | Tanggal: <?php echo get_the_date('d/m/Y'); ?></p></div><div><strong>Outlet:</strong> <?php echo esc_html($outlet_name); ?><br><strong>Alamat Kirim:</strong> <?php echo nl2br(esc_html($alamat_cetak)); ?></div><table border="1" cellpadding="8" style="width:100%;margin:20px 0;border-collapse:collapse;"><thead><tr><th>Produk</th><th>Qty Dipesan</th><th>Qty Dikirim</th><th>Satuan</th></tr></thead><tbody><?php foreach($items as $item): $prod = get_the_title($item['id']); $qty_req = $item['qty']; $qty_sent = $item['qty_verified'] ?? $qty_req; ?><tr><td><?php echo esc_html($prod); ?></td><td><?php echo $qty_req; ?></td><td><?php echo $qty_sent; ?></td><td><?php echo esc_html($item['unit']); ?></td></tr><?php endforeach; ?></tbody></table><div class="sign"><div>Diterima oleh:<br><br><br>(......................)</div><div>Staff Gudang:<br><br><br>(......................)</div></div></div><button class="btn-print" onclick="window.print();">Cetak PDF</button></body></html>
                <?php exit;
            }
        ?>
            <div class="sdash-card">
                <div class="sdash-card-header">
                    <h2>📄 Detail Order #<?php echo $order_id; ?></h2>
                    <div>
                        <a href="?halaman=verifikasi" class="btn-sdash btn-sdash-outline btn-sdash-sm">Kembali</a>
                        <?php if (in_array($status, ['Menunggu Verifikasi', 'Dibatalkan']) && ($is_gudang || $is_admin)): ?>
                            <a href="<?php echo wp_nonce_url(add_query_arg(['delete_order'=>$order_id]), 'delete_order_'.$order_id); ?>" class="btn-sdash btn-sdash-danger btn-sdash-sm" onclick="return confirm('Hapus order ini?')"><i class="fas fa-trash"></i> Hapus</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sdash-card-body">
                    <div style="display:flex; flex-wrap:wrap; gap:15px; background:#f9f9f9; padding:12px; border-radius:8px; margin-bottom:20px;">
                        <div><strong>Outlet:</strong> <?php echo esc_html($outlet_name); ?></div>
                        <div><strong>Pemohon:</strong> <?php echo esc_html($author_name); ?></div>
                        <div><strong>Tanggal Request:</strong> <?php echo $request_date; ?></div>
                        <div><strong>Status:</strong> <?php echo awor_sdash_badge($status); ?></div>
                    </div>
                    
                    <form method="post" enctype="multipart/form-data" class="sdash-form">
                        <?php wp_nonce_field('supply_verif_'.$order_id, 'supply_nonce'); ?>
                        <h3>Daftar Item Request</h3>
                        <div class="table-scroll">
                            <table class="sdash-table">
                                <thead><tr><th>Produk</th><th>Satuan</th><th>Harga Satuan</th><th>Qty Request</th><th>Qty Dikirim</th><th>Diskon (%)</th><th>Harga setelah Diskon</th><th>Subtotal</th></tr></thead>
                                <tbody>
                                <?php $grand_total = 0; 
                                if(is_array($items)) foreach($items as $idx => $it): 
                                    $product_title = get_the_title($it['id']); 
                                    $unit = $it['unit'] ?? get_post_meta($it['id'], '_unit', true); 
                                    $price = floatval($it['price'] ?? get_post_meta($it['id'], '_price', true)); 
                                    $qty_request = intval($it['qty']); 
                                    $qty_verified = intval($it['qty_verified'] ?? $qty_request); 
                                    $discount_percent = floatval($it['discount_percent'] ?? 0); 
                                    $price_after = $price - ($price * $discount_percent / 100); 
                                    $subtotal = $price_after * $qty_verified; 
                                    $grand_total += $subtotal; 
                                ?>
                                <tr>
                                    <td><?php echo esc_html($product_title); ?></td>
                                    <td><?php echo esc_html($unit); ?></td>
                                    <td><?php echo awor_sdash_rp($price); ?></td>
                                    <td class="text-center"><?php echo $qty_request; ?></td>
                                    <td><input type="number" name="verify_qty[]" value="<?php echo $qty_verified; ?>" class="form-control" style="width:80px;" min="0" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></td>
                                    <td><input type="number" name="discount_percent[]" value="<?php echo $discount_percent; ?>" class="form-control" style="width:80px;" min="0" max="100" step="1" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></td>
                                    <td><?php echo awor_sdash_rp($price_after); ?></td>
                                    <td class="subtotal-row"><?php echo awor_sdash_rp($subtotal); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot><tr><td colspan="7" class="text-right"><strong>Total Estimasi:</strong></td><td><strong id="total-estimasi"><?php echo awor_sdash_rp($grand_total); ?></strong></td></tr></tfoot>
                            </table>
                        </div>
                        
                        <h3>Data Pengiriman & Invoice</h3>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));gap:20px;">
                            <div><label>Shipping Date (otomatis saat Dikirim)</label><input type="date" name="shipping_date" class="form-control" value="<?php echo esc_attr($shipping_date); ?>" readonly></div>
                            <div><label>Ship Via (Kurir)</label><input type="text" name="ship_via" class="form-control" value="<?php echo esc_attr($ship_via); ?>" placeholder="JNE, J&T, SiCepat, dll" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Tracking Number</label><input type="text" name="tracking_no" class="form-control" value="<?php echo esc_attr($tracking_no); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Customer Ref No</label><input type="text" name="customer_ref_no" class="form-control" value="<?php echo esc_attr($customer_ref_no); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Message (untuk customer)</label><textarea name="message_order" class="form-control" rows="2" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>><?php echo esc_textarea($message_order); ?></textarea></div>
                            <div><label>Memo (internal)</label><textarea name="memo" class="form-control" rows="2" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>><?php echo esc_textarea($memo); ?></textarea></div>
                            <div><label>Order Discount (value or %)</label><input type="text" name="order_discount" class="form-control" value="<?php echo esc_attr($order_discount); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Tax Rate (%)</label><input type="number" name="tax_rate" class="form-control" step="0.1" value="<?php echo esc_attr($tax_rate); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Shipping Fee (luar kota)</label><input type="number" name="shipping_fee" class="form-control" step="1000" value="<?php echo esc_attr($shipping_fee); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Paid? (yes/no)</label>
                                <select name="paid_status" class="form-select" <?php echo $is_finance && !$is_gudang ? 'disabled' : ''; ?>>
                                    <option value="no" <?php selected($paid_status,'no'); ?>>No</option>
                                    <option value="yes" <?php selected($paid_status,'yes'); ?>>Yes</option>
                                </select>
                            </div>
                            <div><label>Payment Method</label><input type="text" name="payment_method" class="form-control" value="<?php echo esc_attr($payment_method); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            <div><label>Paid To Account Code</label><input type="text" name="paid_to_account_code" class="form-control" value="<?php echo esc_attr($paid_to_account); ?>" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>></div>
                            
                            <div>
                                <label>Tags</label>
                                <div class="tag-container" id="tagContainer">
                                    <input type="text" class="tag-input" id="tagInput" placeholder="Ketik tag lalu Enter..." <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>>
                                </div>
                                <input type="hidden" name="tags" id="hiddenTags" value="<?php echo esc_attr($tags); ?>">
                            </div>
                            
                            <div>
                                <label>Warehouse Name</label>
                                <select name="warehouse_name" class="form-select" <?php echo $is_finance && !$is_gudang ? 'disabled' : ''; ?>>
                                    <option value="">-- Pilih Warehouse --</option>
                                    <option value="Gudang Pusat" <?php selected($warehouse_name, 'Gudang Pusat'); ?>>Gudang Pusat</option>
                                    <optgroup label="Seluruh Outlet">
                                    <?php foreach(get_posts(['post_type'=>'outlet','numberposts'=>-1]) as $out) {
                                        echo '<option value="'.esc_attr($out->post_title).'" '.selected($warehouse_name, $out->post_title, false).'>'.esc_html($out->post_title).'</option>';
                                    } ?>
                                    </optgroup>
                                </select>
                            </div>
                            
                            <div><label>Custom Fields (JSON atau teks)</label><textarea name="custom_fields" class="form-control" rows="2" <?php echo $is_finance && !$is_gudang ? 'readonly' : ''; ?>><?php echo esc_textarea($custom_fields); ?></textarea></div>
                        </div>
                        
                        <div style="margin-top:20px;">
                            <label>Update Status Order</label>
                            <select name="status_verif" class="form-select" <?php echo $is_finance && !$is_gudang ? 'disabled' : ''; ?>>
                                <?php
                                $status_options = $is_gudang ? $allowed_status_gudang : ['Proses Verifikasi', 'Diproses', 'Dikirim', 'Sudah Dibayar', 'Selesai', 'Dibatalkan'];
                                foreach($status_options as $opt) {
                                    echo '<option value="'.$opt.'" '.selected($status, $opt, false).'>'.$opt.'</option>';
                                }
                                ?>
                            </select>
                            <?php if ($is_gudang) echo '<small style="color:#888;">Gudang hanya dapat mengubah hingga status "Dikirim".</small>'; ?>
                        </div>
                        
                        <?php if ($is_gudang) : ?>
                            <div><label>Upload Sales Invoice</label><input type="file" name="inv_gudang" class="form-control"><?php if($inv_gudang) echo '<p><button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-view-media" data-url="'.esc_url($inv_gudang).'" data-type="application/pdf"><i class="fas fa-eye"></i> Lihat Invoice</button></p>'; ?></div>
                        <?php endif; ?>
                        
                        <?php // Tidak ada upload bukti bayar untuk gudang ?>
                        
                        <div><label>Catatan Internal</label><textarea name="catatan_internal" class="form-control" rows="3"><?php echo esc_textarea($catatan_gudang); ?></textarea></div>
                        
                        <button type="submit" name="update_order_status" class="btn-sdash btn-sdash-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                        
                        <div style="margin: 20px 0; display: flex; gap: 10px; flex-wrap: wrap; padding: 15px; background: #fafafa; border: 1px solid #e0e0e0; border-radius: 8px;">
                            <span style="display:block; width:100%; font-weight:bold; margin-bottom:5px; color:var(--primary);">Export XLSX ke Mekari Jurnal:</span>
                            <a href="<?php echo add_query_arg('export_mekari', 'sales_order'); ?>" class="btn-sdash btn-sdash-primary"><i class="fas fa-file-download"></i> Sales Order (XLSX)</a>
                            <a href="<?php echo add_query_arg('export_mekari', 'sales_invoice'); ?>" class="btn-sdash btn-sdash-primary"><i class="fas fa-file-invoice"></i> Sales Invoice (XLSX)</a>
                            <a href="<?php echo add_query_arg('export_mekari', 'sales_quote'); ?>" class="btn-sdash btn-sdash-primary"><i class="fas fa-file-alt"></i> Sales Quote (XLSX)</a>
                            <a href="?halaman=detail-request&view=<?php echo $order_id; ?>&print_delivery_slip=1" target="_blank" class="btn-sdash btn-sdash-gold"><i class="fas fa-print"></i> Print Delivery Slip</a>
                        </div>
                    </form>
                    
                    <div class="sdash-card" style="margin-top:20px;">
                        <div class="sdash-card-header"><h2>📎 Konfirmasi Penerimaan dari Outlet</h2></div>
                        <div class="sdash-card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?php wp_nonce_field('supply_verif_'.$order_id, 'supply_nonce'); ?>
                                <div><label>Upload Delivery Slip yang sudah ditandatangani outlet</label><input type="file" name="verified_slip" class="form-control" accept=".pdf,.jpg,.png"><?php if ($delivery_verified_file) echo '<p><a href="'.esc_url($delivery_verified_file).'" target="_blank">Lihat file</a></p>'; ?></div>
                                <button type="submit" name="upload_verified_slip" class="btn-sdash btn-sdash-gold"><i class="fas fa-upload"></i> Upload Bukti Terima</button>
                            </form>
                        </div>
                    </div>
                    <?php if ($status === 'Selesai') : ?><div class="sd-alert sd-alert-success">Order ini sudah selesai.</div><?php endif; ?>
                </div>
            </div>
            
            <script>
                (function(){
                    const qtyInputs = document.querySelectorAll('input[name="verify_qty[]"]');
                    const discInputs = document.querySelectorAll('input[name="discount_percent[]"]');
                    function updateTotals() {
                        let grand = 0;
                        document.querySelectorAll('.subtotal-row').forEach((td, index) => {
                            const row = td.closest('tr');
                            const priceText = row.cells[2].innerText.replace(/[^\d]/g, '');
                            const price = parseFloat(priceText) || 0;
                            const qty = parseInt(qtyInputs[index]?.value) || 0;
                            const disc = parseFloat(discInputs[index]?.value) || 0;
                            const after = price * (1 - disc/100);
                            const subtotal = after * qty;
                            td.innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
                            grand += subtotal;
                        });
                        document.getElementById('total-estimasi').innerText = 'Rp ' + grand.toLocaleString('id-ID');
                    }
                    qtyInputs.forEach(el => el.addEventListener('input', updateTotals));
                    discInputs.forEach(el => el.addEventListener('input', updateTotals));
                    
                    // Tags
                    const tagInput = document.getElementById('tagInput');
                    const tagContainer = document.getElementById('tagContainer');
                    const hiddenTags = document.getElementById('hiddenTags');
                    let tags = hiddenTags.value ? hiddenTags.value.split(';').map(t => t.trim()).filter(t => t) : [];
                    function renderTags() {
                        document.querySelectorAll('.tag-pill').forEach(el => el.remove());
                        tags.forEach((tag, i) => {
                            const pill = document.createElement('div');
                            pill.className = 'tag-pill';
                            pill.innerHTML = `${tag} <span onclick="removeTag(${i})">&times;</span>`;
                            tagContainer.insertBefore(pill, tagInput);
                        });
                        hiddenTags.value = tags.join(';');
                    }
                    window.removeTag = function(i) { tags.splice(i,1); renderTags(); };
                    tagInput?.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            const val = this.value.trim().replace(/;/g,'');
                            if (val && !tags.includes(val)) { tags.push(val); this.value = ''; renderTags(); }
                        }
                    });
                    renderTags();
                })();
            </script>

        <?php elseif ($halaman === 'finance') : 
            if (!$is_finance) echo awor_sdash_alert('danger', 'Akses khusus finance.');
            else {
                // Order yang perlu divalidasi finance (status Dikirim atau Sudah Dibayar, belum diverifikasi)
                $finance_orders = new WP_Query([
                    'post_type'=>'supply_request',
                    'post_status'=>'publish',
                    'posts_per_page'=>-1,
                    'meta_query' => [
                        'relation' => 'AND',
                        ['key'=>'_status_supply', 'value'=>['Dikirim', 'Sudah Dibayar'], 'compare'=>'IN'],
                        ['key'=>'_finance_verified', 'compare'=>'NOT EXISTS']
                    ]
                ]);
                ?>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2>💰 Validasi Pembayaran & Invoice</h2></div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>ID Order</th><th>Outlet</th><th>Total Tagihan</th><th>Status</th><th>Invoice</th><th>Bukti Bayar</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php while($finance_orders->have_posts()): $finance_orders->the_post(); 
                                $total = get_post_meta(get_the_ID(), '_total_estimasi', true); 
                                $inv_url = get_post_meta(get_the_ID(), '_file_invoice_gudang', true); 
                                $payment_url = get_post_meta(get_the_ID(), '_file_bukti_bayar', true); 
                                $verified = get_post_meta(get_the_ID(), '_finance_verified', true); 
                            ?>
                                <tr>
                                    <td>#<?php the_ID(); ?></td>
                                    <td><?php echo esc_html(get_post_meta(get_the_ID(), '_outlet_name', true)); ?></td>
                                    <td><?php echo awor_sdash_rp($total); ?></td>
                                    <td><?php echo awor_sdash_badge(get_post_meta(get_the_ID(), '_status_supply', true)); ?></td>
                                    <td>
                                        <?php if($inv_url): ?>
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-view-media" data-url="<?php echo esc_url($inv_url); ?>" data-type="application/pdf"><i class="fas fa-eye"></i> Lihat</button>
                                        <?php else: echo '-'; endif; ?>
                                    </td>
                                    <td>
                                        <?php if($payment_url): ?>
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-view-media" data-url="<?php echo esc_url($payment_url); ?>" data-type="image"><i class="fas fa-eye"></i> Lihat</button>
                                        <?php else: echo '-'; endif; ?>
                                    </td>
                                    <td>
                                        <a href="?halaman=finance-detail&view=<?php the_ID(); ?>" class="btn-sdash btn-sdash-primary btn-sdash-sm">Detail & Validasi</a>
                                    </td>
                                </tr>
                            <?php endwhile; wp_reset_postdata(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } ?>
            
        <?php elseif ($halaman === 'finance-detail' && $view_id && $is_finance) : 
            $order_id = $view_id;
            $items = get_post_meta($order_id, '_supply_multi_items', true);
            $status = get_post_meta($order_id, '_status_supply', true);
            $outlet_name = get_post_meta($order_id, '_outlet_name', true);
            $inv_gudang = get_post_meta($order_id, '_file_invoice_gudang', true);
            $bukti_bayar = get_post_meta($order_id, '_file_bukti_bayar', true);
            $request_date = get_the_date('d/m/Y H:i', $order_id);
            $shipping_date = get_post_meta($order_id, '_shipping_date', true);
            $completed_date = get_post_meta($order_id, '_completed_date', true);
            $finance_feedback = get_post_meta($order_id, '_finance_feedback_memo', true);
            $total = get_post_meta($order_id, '_total_estimasi', true);
            $paid_status = get_post_meta($order_id, '_paid_status', true);
            ?>
            <div class="sdash-card">
                <div class="sdash-card-header">
                    <h2>🔍 Detail Validasi Finance - Order #<?php echo $order_id; ?></h2>
                    <a href="?halaman=finance" class="btn-sdash btn-sdash-outline btn-sdash-sm">Kembali</a>
                </div>
                <div class="sdash-card-body">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                        <div>
                            <strong>Outlet:</strong> <?php echo esc_html($outlet_name); ?><br>
                            <strong>Tanggal Request:</strong> <?php echo $request_date; ?><br>
                            <strong>Tanggal Dikirim:</strong> <?php echo $shipping_date ? date('d/m/Y', strtotime($shipping_date)) : '-'; ?><br>
                            <strong>Tanggal Diterima (Outlet):</strong> <?php echo $completed_date ? date('d/m/Y H:i', strtotime($completed_date)) : '-'; ?>
                        </div>
                        <div>
                            <strong>Status Saat Ini:</strong> <?php echo awor_sdash_badge($status); ?><br>
                            <strong>Total Tagihan:</strong> <?php echo awor_sdash_rp($total); ?><br>
                            <strong>Status Pembayaran:</strong> <?php echo $paid_status === 'yes' ? 'Sudah Dibayar' : 'Belum Dibayar'; ?>
                        </div>
                    </div>
                    
                    <h3>Daftar Item yang Dikirim</h3>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>Produk</th><th>Qty Dikirim</th><th>Harga Satuan</th><th>Diskon</th><th>Subtotal</th></tr></thead>
                            <tbody>
                            <?php 
                            $grand = 0;
                            if(is_array($items)) foreach($items as $it): 
                                $prod = get_the_title($it['id']);
                                $qty = $it['qty_verified'] ?? $it['qty'];
                                $price = $it['unit_price_after_discount'] ?? $it['price'];
                                $disc = $it['discount_percent'] ?? 0;
                                $sub = $price * $qty;
                                $grand += $sub;
                            ?>
                                <tr>
                                    <td><?php echo esc_html($prod); ?></td>
                                    <td><?php echo $qty; ?> <?php echo $it['unit']; ?></td>
                                    <td><?php echo awor_sdash_rp($it['price']); ?></td>
                                    <td><?php echo $disc; ?>%</td>
                                    <td><?php echo awor_sdash_rp($sub); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr><td colspan="4" class="text-right"><strong>Total</strong></td><td><strong><?php echo awor_sdash_rp($grand); ?></strong></td></tr></tfoot>
                        </table>
                    </div>
                    
                    <div style="margin-top:20px; display:flex; gap:20px; flex-wrap:wrap;">
                        <div style="flex:1;">
                            <strong>Sales Invoice (dari Gudang):</strong><br>
                            <?php if($inv_gudang): ?>
                                <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-view-media" data-url="<?php echo esc_url($inv_gudang); ?>" data-type="application/pdf"><i class="fas fa-file-pdf"></i> Lihat Invoice</button>
                            <?php else: echo '-'; endif; ?>
                        </div>
                        <div style="flex:1;">
                            <strong>Bukti Pembayaran:</strong><br>
                            <?php if($bukti_bayar): ?>
                                <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-view-media" data-url="<?php echo esc_url($bukti_bayar); ?>" data-type="image"><i class="fas fa-image"></i> Lihat Bukti</button>
                            <?php else: echo '-'; endif; ?>
                        </div>
                    </div>
                    
                    <hr style="margin:20px 0;">
                    
                    <form method="post" enctype="multipart/form-data" class="sdash-form">
                        <?php wp_nonce_field('finance_validate_'.$order_id, 'finance_nonce'); ?>
                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                        
                        <div class="two-columns" style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                            <div>
                                <label>Upload Bukti Bayar (jika belum ada)</label>
                                <input type="file" name="bukti_bayar_finance" class="form-control" accept=".jpg,.png,.pdf">
                            </div>
                            <div>
                                <label>Status Baru</label>
                                <select name="new_status" class="form-select">
                                    <option value="Sudah Dibayar" <?php selected($status, 'Sudah Dibayar'); ?>>Sudah Dibayar</option>
                                    <option value="Selesai" <?php selected($status, 'Selesai'); ?>>Selesai (Lunas & Closed)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label>Memo / Feedback ke Gudang</label>
                            <textarea name="finance_memo" class="form-control" rows="3" placeholder="Contoh: Pembayaran sudah diterima, atau ada catatan untuk gudang..."><?php echo esc_textarea($finance_feedback); ?></textarea>
                        </div>
                        
                        <button type="submit" name="finance_validate" class="btn-sdash btn-sdash-gold"><i class="fas fa-check-circle"></i> Validasi & Update Status</button>
                    </form>
                </div>
            </div>
            
        <?php endif; ?>
    </main>
</div>
</div>

<!-- Modal Pop-up untuk Lihat Media -->
<div id="mediaViewerModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:99999; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; width:90%; max-width:900px; height:80%; border-radius:12px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
        <div style="padding:12px 20px; background:var(--primary); color:#fff; display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0;"><i class="fas fa-eye"></i> <span id="modalTitle">Pratinjau</span></h3>
            <button id="closeModalBtn" style="background:transparent; border:none; color:#fff; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div id="modalContent" style="flex:1; padding:20px; overflow:auto; background:#f5f5f5; display:flex; align-items:center; justify-content:center;">
            <!-- Konten akan diisi oleh JavaScript -->
        </div>
    </div>
</div>

<script>
// Toggle Sidebar Mobile
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('open');
        });
    }
    document.addEventListener('click', function(event) {
        if (sidebar && sidebar.classList.contains('open')) {
            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('open');
            }
        }
    });
});

// Modal Viewer
(function(){
    const modal = document.getElementById('mediaViewerModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalContent = document.getElementById('modalContent');
    const closeBtn = document.getElementById('closeModalBtn');

    function openModal(url, type) {
        modalTitle.innerText = type === 'application/pdf' ? 'Invoice PDF' : 'Bukti Pembayaran';
        modalContent.innerHTML = '';
        
        if (type === 'application/pdf') {
            // Tampilkan PDF menggunakan iframe
            const iframe = document.createElement('iframe');
            iframe.src = url;
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.border = 'none';
            iframe.style.background = '#fff';
            modalContent.appendChild(iframe);
        } else {
            // Tampilkan gambar
            const img = document.createElement('img');
            img.src = url;
            img.style.maxWidth = '100%';
            img.style.maxHeight = '100%';
            img.style.objectFit = 'contain';
            img.style.borderRadius = '8px';
            img.style.boxShadow = '0 4px 10px rgba(0,0,0,0.1)';
            modalContent.appendChild(img);
        }
        
        modal.style.display = 'flex';
    }

    function closeModal() {
        modal.style.display = 'none';
        modalContent.innerHTML = '';
    }

    // Event listener untuk semua tombol dengan class btn-view-media
    document.querySelectorAll('.btn-view-media').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.dataset.url;
            const type = this.dataset.type || 'image';
            openModal(url, type);
        });
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
    });
})();
</script>
<?php get_footer(); ?>