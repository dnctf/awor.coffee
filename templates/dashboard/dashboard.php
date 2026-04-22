<?php
/**
 * Template Name: Dashboard Operasional + Integrasi Mekari Jurnal
 * Fitur: Request Supply, Ekspor XLSX, Approval, Laporan, Rekrutmen, Service & Maintenance, Responsif + Sync Outlet
 * Versi: 2.0.0
 */

if ( ! is_user_logged_in() ) { wp_redirect( wp_login_url( get_permalink() ) ); exit; }

$current_user = wp_get_current_user();
$user_role    = $current_user->roles[0] ?? 'subscriber';

$is_admin = current_user_can('administrator') || in_array($user_role, ['it_support', 'operasional_manager']);
$is_barista = in_array($user_role, ['barista', 'manager_outlet']);
$is_hrd = in_array($user_role, ['hrd']);
$is_finance = in_array($user_role, ['finance_awor']);
$is_store_manager = ($user_role === 'manager_outlet'); 
$is_sales_teknisi = in_array($user_role, ['sales', 'teknisi']);

$allowed_portal_roles = ['administrator', 'it_support', 'operasional_manager', 'barista', 'manager_outlet', 'hrd', 'finance_awor', 'sales', 'teknisi'];
if ( ! array_intersect((array) $current_user->roles, $allowed_portal_roles) ) {
    wp_die('Akses ditolak. Portal ini khusus untuk staf internal operasional Awor Coffee.');
}

// AMBIL DATA OUTLET YANG DITUGASKAN
$assigned_outlet_id = intval(get_user_meta($current_user->ID, 'awor_assigned_outlet', true));
$assigned_outlet_name = $assigned_outlet_id ? get_the_title($assigned_outlet_id) : 'Kantor Pusat / Gudang';
$assigned_outlet_province = $assigned_outlet_id ? get_post_meta($assigned_outlet_id, '_outlet_province', true) : '';

$default_tab = 'beranda';
if ( $is_finance && !$is_admin ) $default_tab = 'riwayat';
if ( $is_hrd && !$is_admin ) $default_tab = 'lamaran-masuk';

$halaman = sanitize_text_field($_GET['halaman'] ?? $default_tab);
$view_id = intval($_GET['view'] ?? 0);
$message = '';

function awor_sdash_alert($t, $m) { return "<div class='sd-alert sd-alert-{$t}'><i class='fas fa-info-circle'></i> {$m}</div>"; }
function awor_sdash_badge($st) {
    $c = ['Menunggu Verifikasi'=>'badge-warning','Diproses'=>'badge-info','Dikirim'=>'badge-primary','Sudah Dibayar'=>'badge-teal','Selesai (Diterima)'=>'badge-success','Dibatalkan'=>'badge-danger', 'Draft'=>'badge-secondary', 'Baru'=>'badge-info', 'Lolos HRD'=>'badge-success', 'Tidak Lolos'=>'badge-danger', 'Lanjut'=>'badge-success', 'Ditolak Outlet'=>'badge-danger', 'Request Masuk'=>'badge-warning', 'Dijadwalkan'=>'badge-info', 'Selesai Maintenance'=>'badge-success'];
    $col = $c[$st] ?? 'badge-secondary';
    return "<span class='sd-badge {$col}'>" . esc_html($st) . "</span>";
}
function awor_sdash_rp($v) { return 'Rp ' . number_format(floatval($v), 0, ',', '.'); }

// ========== REGISTER CPT ==========
if ( ! post_type_exists( 'job_application' ) ) {
    register_post_type( 'job_application', [ 'labels' => [ 'name' => 'Job Applications' ], 'public' => false, 'show_ui' => false, 'supports' => ['title', 'author'] ] );
}
if ( ! post_type_exists( 'service_request' ) ) {
    register_post_type( 'service_request', [ 'labels' => [ 'name' => 'Service Requests' ], 'public' => false, 'show_ui' => false, 'supports' => ['title', 'author'] ] );
}
if ( ! post_type_exists( 'service_schedule' ) ) {
    register_post_type( 'service_schedule', [ 'labels' => [ 'name' => 'Service Schedules' ], 'public' => false, 'show_ui' => false, 'supports' => ['title'] ] );
}
if ( ! post_type_exists( 'job_vacancy' ) ) {
    register_post_type( 'job_vacancy', [ 'labels' => [ 'name' => 'Job Vacancies' ], 'public' => true, 'has_archive' => true, 'show_in_rest' => true, 'supports' => ['title', 'editor', 'thumbnail'] ] );
}

// ========== DELETE REQUEST BARANG ==========
if ( isset($_GET['delete_request']) && is_numeric($_GET['delete_request']) && wp_verify_nonce($_GET['_wpnonce']??'', 'delete_req_'.$_GET['delete_request']) ) {
    $req_id = intval($_GET['delete_request']);
    $req = get_post($req_id);
    if ( $req && $req->post_type === 'supply_request' && ( current_user_can('delete_post', $req_id) || $is_admin ) ) {
        if ( get_post_meta($req_id, '_status_supply', true) === 'Menunggu Verifikasi' ) {
            wp_delete_post($req_id, true);
            $message = awor_sdash_alert('success', 'Request #'.$req_id.' berhasil dihapus.');
        } else {
            $message = awor_sdash_alert('danger', 'Hanya request dengan status "Menunggu Verifikasi" yang dapat dihapus.');
        }
    }
}

// ========== FUNGSI EKSPOR XLSX (MEKARI JURNAL) ==========
if ( ! function_exists('awor_export_mekari_xlsx_outlet') ) {
    function awor_export_mekari_xlsx_outlet($order_id = 0, $type = 'sales_order', $is_template = false) {
        $items = [];
        $outlet_name = ''; $outlet_email = ''; $billing_addr = ''; $shipping_addr = '';
        $order_date = date('Y-m-d'); $due_date = date('Y-m-d', strtotime('+30 days'));
        $shipping_date = ''; $ship_via = ''; $tracking_no = ''; $customer_ref_no = '';
        $order_number = ''; $invoice_number = ''; $quote_number = '';
        $message_order = ''; $memo = ''; $order_discount = ''; $tax_rate = 11;
        $shipping_fee = 0; $paid_status = 'no'; $payment_method = 'Transfer';
        $paid_to_account = '1-0000'; $tags = ''; $warehouse_name = ''; $currency = 'IDR';
        $custom_fields = '';

        if (!$is_template) {
            $order = get_post($order_id);
            if (!$order || $order->post_type != 'supply_request') return false;
            
            $items = get_post_meta($order_id, '_supply_multi_items', true);
            if (!is_array($items) || empty($items)) return false;
            
            $outlet_id        = get_post_meta($order_id, '_outlet_id', true);
            $outlet_name      = get_post_meta($order_id, '_outlet_name', true) ?: get_the_title($outlet_id);
            $outlet_email     = get_post_meta($order_id, '_outlet_email', true) ?: get_the_author_meta('user_email', $order->post_author);
            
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
            $custom_fields    = get_post_meta($order_id, '_custom_fields', true);
        }

        if ($type === 'sales_invoice') {
            $headers = ['*Customer', 'Email', 'BillingAddress', 'ShippingAddress', '*InvoiceDate', '*DueDate','ShippingDate', 'ShipVia', 'TrackingNo', 'CustomerRefNo', '*InvoiceNumber', 'Message','Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice','ProductDiscountRate(%)', 'InvoiceDiscount(value or %)', 'TaxName', 'TaxRate(%)','ShippingFee', 'WitholdingAccountCode', 'WitholdingAmount(value or %)', '#paid?(yes/no)','#PaymentMethod', '#PaidToAccountCode', 'Tags (use ; to separate tags)', 'WarehouseName','#currency code(example: IDR, USD, CAD)', 'Custom_Fields_[Nama_Fields]'];
        } elseif ($type === 'sales_quote') {
            $headers = ['*Customer', 'Email', 'BillingAddress', '*QuoteDate', '*ExpiryDate','ShippingDate', 'ShipVia', 'CustomerRefNo', '*QuoteNumber', 'Message','Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice','ProductDiscountRate(%)', 'QuoteDiscount(value or %)', 'TaxName', 'TaxRate(%)','ShippingFee', 'Tags (use ; to separate tags)', '#currency code(example: IDR,USD,CAD)','Custom_Fields_[Nama_Fields]'];
        } else {
            $headers = ['*Customer', 'Email', 'BillingAddress', 'ShippingAddress', '*OrderDate', '*DueDate','ShippingDate', 'ShipVia', 'TrackingNo', 'CustomerRefNo', '*OrderNumber', 'Message','Memo', '*ProductName', 'Description', '*Quantity', '*Unit', '*UnitPrice','ProductDiscountRate(%)', 'OrderDiscount(value or %)', 'TaxName', 'TaxRate(%)','ShippingFee', '#paid?(yes/no)', '#PaymentMethod', '#PaidToAccountCode','Tags (use ; to separate tags)', 'WarehouseName', '#currency code(example: IDR,USD,CAD)','Custom_Fields_[Nama_Fields]'];
        }

        $filename = sprintf('%s_%s_%s.xlsx', $type, $is_template ? 'Template' : $order_number, date('Ymd'));
        $use_spreadsheet = class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet');

        if ($use_spreadsheet) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $col = 'A';
            foreach ($headers as $header) { $sheet->setCellValue($col++ . '1', $header); }
        } else {
            $filename = str_replace('.xlsx', '.csv', $filename);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers);
        }

        if (!$is_template) {
            $row_idx = 2;
            foreach ($items as $item) {
                $product_name = get_the_title($item['id']);
                $qty_verified = isset($item['qty_verified']) ? $item['qty_verified'] : $item['qty'];
                $price = isset($item['unit_price_after_discount']) ? $item['unit_price_after_discount'] : ($item['price'] ?? 0);
                $discount_percent = $item['discount_percent'] ?? 0;
                $unit = $item['unit'] ?? 'pcs';
                $description = $item['description'] ?? '';
                
                if ($type === 'sales_invoice') {
                    $row_data = [$outlet_name, $outlet_email, $billing_addr, $shipping_addr, $order_date, $due_date,$shipping_date, $ship_via, $tracking_no, $customer_ref_no, $invoice_number,$message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,$discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,'', '', ($paid_status == 'yes' ? 'yes' : 'no'), $payment_method, $paid_to_account,$tags, $warehouse_name, $currency, $custom_fields];
                } elseif ($type === 'sales_quote') {
                    $row_data = [$outlet_name, $outlet_email, $billing_addr, $order_date, $due_date,$shipping_date, $ship_via, $customer_ref_no, $quote_number,$message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,$discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,$tags, $currency, $custom_fields];
                } else {
                    $row_data = [$outlet_name, $outlet_email, $billing_addr, $shipping_addr, $order_date, $due_date,$shipping_date, $ship_via, $tracking_no, $customer_ref_no, $order_number,$message_order, $memo, $product_name, $description, $qty_verified, $unit, $price,$discount_percent, $order_discount, 'PPN', $tax_rate, $shipping_fee,($paid_status == 'yes' ? 'yes' : 'no'), $payment_method, $paid_to_account,$tags, $warehouse_name, $currency, $custom_fields];
                }

                if ($use_spreadsheet) {
                    $colIdx = 'A'; foreach ($row_data as $value) { $sheet->setCellValue($colIdx++ . $row_idx, $value); }
                    $row_idx++;
                } else { fputcsv($output, $row_data); }
            }
        }

        if ($use_spreadsheet) {
            foreach (range('A', $sheet->getHighestDataColumn()) as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        } else { fclose($output); }
        exit;
    }
}

if (isset($_GET['export_mekari']) && in_array($_GET['export_mekari'], ['sales_order','sales_invoice','sales_quote'])) {
    $vid = intval($_GET['view'] ?? 0);
    if ($vid) { awor_export_mekari_xlsx_outlet($vid, sanitize_text_field($_GET['export_mekari']), false); }
}
if (isset($_GET['export_template']) && in_array($_GET['export_template'], ['sales_order','sales_invoice','sales_quote'])) {
    awor_export_mekari_xlsx_outlet(0, sanitize_text_field($_GET['export_template']), true);
}

// ========== PROFILE UPDATE ==========
if ( isset($_POST['update_profile']) && wp_verify_nonce($_POST['profile_nonce']??'', 'save_profile') ) {
    if ( ! empty($_FILES['avatar']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload($_FILES['avatar'], ['test_form'=>false]);
        if ( ! isset($upload['error']) ) {
            update_user_meta($current_user->ID, 'awor_custom_avatar', $upload['url']);
            $message = awor_sdash_alert('success', 'Foto profil berhasil diperbarui!');
        } else {
            $message = awor_sdash_alert('danger', 'Gagal upload foto: ' . $upload['error']);
        }
    }
}

// ========== GOOGLE SHEETS API (ADMIN) ==========
if ( isset($_POST['save_gsheets_api']) && wp_verify_nonce($_POST['gsheets_nonce']??'', 'save_gsheets') && $is_admin ) {
    update_option('awor_gsheets_url', esc_url_raw($_POST['gsheets_url']));
    $message = awor_sdash_alert('success', 'URL Web App Google Sheets berhasil disimpan!');
}

// ========== UPLOAD CSV & BUAT REQUEST (OUTLET) ==========
if ( isset($_POST['upload_csv_request']) && wp_verify_nonce($_POST['csv_nonce']??'', 'upload_csv_supply') && ($is_barista || $is_admin) ) {
    if ( ! empty($_FILES['csv_file']['name']) && strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION)) == 'csv' ) {
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        $headers = fgetcsv($handle);
        if ( ! $headers ) {
            $message = awor_sdash_alert('danger', 'File CSV tidak valid.');
        } else {
            $headers[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $headers[0]);
            
            $col_product = array_search('*ProductName', $headers);
            $col_qty = array_search('*Quantity', $headers);
            $col_unit = array_search('*Unit', $headers);
            $col_price = array_search('*UnitPrice', $headers);
            
            if ( $col_product === false || $col_qty === false ) {
                $message = awor_sdash_alert('danger', 'Format CSV tidak sesuai. Wajib memiliki kolom *ProductName dan *Quantity.');
            } else {
                $items = [];
                $outlet_id = $is_admin ? intval($_POST['req_outlet_id_csv'] ?? 0) : $assigned_outlet_id;
                $outlet_name = $outlet_id ? get_the_title($outlet_id) : 'Kantor Pusat / Gudang';
                $catatan = sanitize_textarea_field($_POST['req_catatan_csv'] ?? '');
                
                while ( ($row = fgetcsv($handle)) !== false ) {
                    $product_name = trim($row[$col_product] ?? '');
                    if ( empty($product_name) ) continue;
                    $qty = intval($row[$col_qty] ?? 1);
                    $unit = ($col_unit !== false) ? sanitize_text_field($row[$col_unit]) : 'pcs';
                    $price = ($col_price !== false) ? floatval($row[$col_price]) : 0;
                    
                    $found_product = get_posts(['post_type' => 'supply_item', 'title' => $product_name, 'posts_per_page' => 1, 'post_status' => 'publish']);
                    if ( empty($found_product) ) {
                        $message .= awor_sdash_alert('warning', "Produk '$product_name' tidak ditemukan, dilewati.");
                        continue;
                    }
                    $pid = $found_product[0]->ID;
                    if ($price == 0) $price = floatval(get_post_meta($pid, '_price', true));
                    $items[] = ['id' => $pid, 'qty' => $qty, 'unit' => $unit, 'price' => $price, 'subtotal' => $price * $qty, 'discount_percent' => 0, 'tax_percent' => 0, 'line_total' => $price * $qty];
                }
                fclose($handle);
                
                if ( empty($items) ) {
                    $message = awor_sdash_alert('danger', 'Tidak ada item valid yang ditemukan dalam CSV.');
                } else {
                    $total_est = array_sum(array_column($items, 'line_total'));
                    $req_id = wp_insert_post(['post_title' => 'Request #'.date('YmdHi'), 'post_type' => 'supply_request', 'post_status' => 'publish', 'post_author' => $current_user->ID]);
                    if ( $req_id ) {
                        update_post_meta($req_id, '_supply_multi_items', $items);
                        update_post_meta($req_id, '_status_supply', 'Menunggu Verifikasi');
                        update_post_meta($req_id, '_outlet_id', $outlet_id);
                        update_post_meta($req_id, '_outlet_name', $outlet_name);
                        update_post_meta($req_id, '_total_estimasi', $total_est);
                        update_post_meta($req_id, '_request_datetime', current_time('mysql'));
                        update_post_meta($req_id, '_catatan_request', $catatan);
                        
                        $outlet_address = get_post_meta($outlet_id, 'alamat_outlet', true) ?: "Alamat Outlet " . $outlet_name;
                        update_post_meta($req_id, '_billing_address', $outlet_address);
                        update_post_meta($req_id, '_shipping_address', $outlet_address);
                        update_post_meta($req_id, '_outlet_email', $current_user->user_email);
                        
                        $message = awor_sdash_alert('success', "Order <strong>#$req_id</strong> berhasil dibuat dari upload CSV."); 
                        $_GET['halaman'] = 'riwayat'; $halaman = 'riwayat';
                    } else {
                        $message = awor_sdash_alert('danger', 'Gagal membuat order.');
                    }
                }
            }
        }
    } else {
        $message = awor_sdash_alert('danger', 'Silakan upload file CSV dengan format yang benar.');
    }
}

// ========== HANDLER SUBMIT REQUEST MANUAL ==========
if ( isset($_POST['submit_request']) && wp_verify_nonce($_POST['supply_nonce']??'', 'supply_submit_request') && ($is_barista || $is_admin) ) {
    $item_ids   = $_POST['selected_item'] ?? [];
    $qtys       = $_POST['qty'] ?? [];
    $discounts  = $_POST['discount'] ?? [];
    $taxes      = $_POST['tax'] ?? [];
    $units      = $_POST['unit'] ?? [];
    $prices     = $_POST['price'] ?? [];
    
    if ( !empty($item_ids) ) {
        $data_items = []; $total_est = 0;
        foreach ( $item_ids as $idx => $pid ) {
            $pid = intval($pid); if ( ! $pid ) continue;
            $qty    = intval($qtys[$idx] ?? 1);
            $price  = floatval($prices[$idx] ?? 0);
            $unit   = sanitize_text_field($units[$idx] ?? 'pcs');
            $disc   = floatval($discounts[$idx] ?? 0);
            $tax    = floatval($taxes[$idx] ?? 0);
            $subtotal = $price * $qty;
            $line_total = $subtotal * (1 - $disc/100) * (1 + $tax/100);
            $data_items[] = ['id' => $pid, 'qty' => $qty, 'unit' => $unit, 'price' => $price, 'subtotal' => $subtotal, 'discount_percent' => $disc, 'tax_percent' => $tax, 'line_total' => $line_total];
            $total_est += $line_total;
        }
        
        $oid = $is_admin ? intval($_POST['req_outlet_id'] ?? 0) : $assigned_outlet_id;
        $outlet_title = $oid ? get_the_title($oid) : 'Kantor Pusat / Gudang';
        
        $req_id = wp_insert_post(['post_title' => 'Request #'.date('YmdHi'), 'post_type' => 'supply_request', 'post_status' => 'publish', 'post_author' => $current_user->ID]);
        if ( $req_id ) {
            update_post_meta($req_id, '_supply_multi_items', $data_items);
            update_post_meta($req_id, '_status_supply', 'Menunggu Verifikasi');
            update_post_meta($req_id, '_outlet_id', $oid);
            update_post_meta($req_id, '_outlet_name', $outlet_title);
            update_post_meta($req_id, '_total_estimasi', $total_est);
            update_post_meta($req_id, '_request_datetime', current_time('mysql'));
            update_post_meta($req_id, '_catatan_request', sanitize_textarea_field($_POST['req_catatan'] ?? ''));
            if(isset($_POST['is_urgent'])) update_post_meta($req_id, '_is_urgent', '1');
            
            $outlet_address = get_post_meta($oid, 'alamat_outlet', true) ?: "Alamat Outlet " . $outlet_title;
            update_post_meta($req_id, '_billing_address', $outlet_address);
            update_post_meta($req_id, '_shipping_address', $outlet_address);
            update_post_meta($req_id, '_outlet_email', $current_user->user_email);
            
            $message = awor_sdash_alert('success', "Order <strong>#$req_id</strong> berhasil dikirim!"); 
            $_GET['halaman'] = 'riwayat'; $halaman = 'riwayat';
        }
    }
}

// ========== UPLOAD BUKTI TERIMA (BARISTA) ==========
if ( isset($_POST['konfirmasi_terima']) && $view_id && wp_verify_nonce($_POST['supply_nonce']??'', 'supply_verif_'.$view_id) && ($is_barista || $is_admin) ) {
    if ( ! empty($_FILES['inv_ttd']['name']) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $up = wp_handle_upload($_FILES['inv_ttd'], ['test_form'=>false]);
        if (!isset($up['error'])) { 
            update_post_meta($view_id, '_file_invoice_ttd', $up['url']); 
            update_post_meta($view_id, '_status_supply', 'Selesai (Diterima)'); 
            update_post_meta($view_id, '_received_by', $current_user->ID); 
            update_post_meta($view_id, '_received_date', current_time('mysql'));
            $message = awor_sdash_alert('success', 'Bukti berhasil diupload. Order dinyatakan <strong>Selesai</strong>!'); 
        }
    }
}

// ========== JOB VACANCY CRUD (HRD/ADMIN) ==========
if ( isset($_POST['submit_job_vacancy']) && wp_verify_nonce($_POST['job_vacancy_nonce']??'', 'manage_job_vacancy') && ($is_hrd || $is_admin) ) {
    $vacancy_id = intval($_POST['vacancy_id'] ?? 0);
    $title      = sanitize_text_field($_POST['job_title'] ?? '');
    $desc       = wp_kses_post($_POST['job_description'] ?? '');
    if ( !empty($title) ) {
        $data = [ 'post_title' => $title, 'post_content' => $desc, 'post_type' => 'job_vacancy', 'post_status' => 'publish' ];
        if ( $vacancy_id ) { $data['ID'] = $vacancy_id; wp_update_post( $data ); } 
        else { $vacancy_id = wp_insert_post( $data ); }
        if ( $vacancy_id ) {
            update_post_meta( $vacancy_id, 'job_department', sanitize_text_field($_POST['job_department'] ?? '') );
            update_post_meta( $vacancy_id, 'job_type', sanitize_text_field($_POST['job_type'] ?? '') );
            update_post_meta( $vacancy_id, 'job_location', sanitize_text_field($_POST['job_location'] ?? '') );
            $message = awor_sdash_alert('success', 'Lowongan berhasil disimpan.');
        }
    }
}
if ( isset($_GET['delete_job']) && is_numeric($_GET['delete_job']) && wp_verify_nonce($_GET['_wpnonce']??'', 'delete_job_'.$_GET['delete_job']) && ($is_hrd || $is_admin) ) {
    wp_delete_post( intval($_GET['delete_job']), true );
    wp_redirect( add_query_arg( 'halaman', 'kelola-lowongan', remove_query_arg( ['delete_job','_wpnonce'] ) ) );
    exit;
}

// ========== UPDATE STATUS LAMARAN (HRD/STORE MANAGER) ==========
if ( isset($_POST['update_application_status']) && wp_verify_nonce($_POST['app_nonce']??'', 'app_status_'.$_POST['app_id']) && ($is_hrd || $is_admin || $is_store_manager) ) {
    $app_id = intval($_POST['app_id']);
    $new_status = sanitize_text_field($_POST['new_status']);
    if ($app_id && $new_status) {
        update_post_meta($app_id, '_application_status', $new_status);
        $message = awor_sdash_alert('success', 'Status lamaran berhasil diperbarui menjadi: <strong>' . $new_status . '</strong>');
    }
}

// ========== AJAX DETAIL LAMARAN ==========
if (isset($_GET['ajax_detail']) && is_numeric($_GET['ajax_detail']) && ($is_hrd || $is_admin || $is_store_manager)) {
    $app_id = intval($_GET['ajax_detail']);
    $app = get_post($app_id);
    if ($app && $app->post_type === 'job_application') {
        $full_name   = get_post_meta($app_id, '_job_full_name', true) ?: $app->post_title;
        $email       = get_post_meta($app_id, '_job_email', true);
        $phone       = get_post_meta($app_id, '_job_phone', true);
        $motivation  = get_post_meta($app_id, '_job_motivation', true) ?: $app->post_content;
        $cv_files    = get_post_meta($app_id, 'applicant_cv_files', true);
        $status      = get_post_meta($app_id, '_application_status', true) ?: 'Baru';
        ?>
        <div style="max-height:70vh; overflow-y:auto; color:#111;">
            <h3 style="margin-top:0; color:var(--primary);"><?php echo esc_html($full_name); ?></h3>
            <strong>Email:</strong> <?php echo esc_html($email); ?><br>
            <strong>Telepon/WA:</strong> <?php echo esc_html($phone); ?><br>
            <strong>Status:</strong> <?php echo awor_sdash_badge($status); ?><br>
            <hr>
            <strong>Pesan/Motivasi:</strong><br><?php echo nl2br(esc_html($motivation)); ?>
            <hr>
            <?php if(!empty($cv_files) && is_array($cv_files)): ?>
                <strong>Lampiran CV:</strong><br>
                <?php foreach($cv_files as $cv): ?>
                    <a href="<?php echo esc_url($cv); ?>" target="_blank" style="display:inline-block; padding:5px 10px; background:var(--accent); color:#fff; border-radius:4px; text-decoration:none; margin-top:5px;"><i class="fas fa-file-pdf"></i> Unduh Document</a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
    }
    exit;
}

// ========== SUBMIT REQUEST MAINTENANCE ==========
if ( isset($_POST['submit_maintenance']) && wp_verify_nonce($_POST['maint_nonce']??'', 'submit_maint') && ($is_barista || $is_admin) ) {
    $outlet_id = $is_admin ? intval($_POST['outlet_id']) : $assigned_outlet_id;
    $outlet_name = $outlet_id ? get_the_title($outlet_id) : 'Kantor Pusat';
    
    $machine_type = sanitize_text_field($_POST['machine_type'] ?? '');
    $machine_brand = sanitize_text_field($_POST['machine_brand'] ?? '');
    $machine_model = sanitize_text_field($_POST['machine_model'] ?? '');
    $request_date = sanitize_text_field($_POST['request_date'] ?? '');
    
    $title = "Maintenance {$outlet_name} - {$machine_brand} " . date('Ymd');
    $m_id = wp_insert_post([
        'post_title' => $title,
        'post_type'  => 'maintenance_req',
        'post_status'=> 'publish',
        'post_author'=> $current_user->ID
    ]);
    
    if ($m_id && !is_wp_error($m_id)) {
        update_post_meta($m_id, '_outlet_id', $outlet_id);
        update_post_meta($m_id, '_outlet_name', $outlet_name);
        update_post_meta($m_id, '_machine_type', $machine_type);
        update_post_meta($m_id, '_machine_brand', $machine_brand);
        update_post_meta($m_id, '_machine_model', $machine_model);
        update_post_meta($m_id, '_request_date', $request_date);
        update_post_meta($m_id, '_issue_detail', sanitize_textarea_field($_POST['problem_detail']));
        update_post_meta($m_id, '_manometer', sanitize_text_field($_POST['manometer']));
        update_post_meta($m_id, '_flow', sanitize_text_field($_POST['flow']));
        update_post_meta($m_id, '_indicator', sanitize_text_field($_POST['indicator']));
        update_post_meta($m_id, '_history', sanitize_textarea_field($_POST['problem_history']));
        update_post_meta($m_id, '_status_service', 'Request Masuk');

        $media_urls = [];
        if ( !empty($_FILES['media_files']['name'][0]) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $files = $_FILES['media_files'];
            foreach ($files['name'] as $key => $value) {
                if ($files['error'][$key] === 0) {
                    $file = [ 'name' => $files['name'][$key], 'type' => $files['type'][$key], 'tmp_name' => $files['tmp_name'][$key], 'error' => $files['error'][$key], 'size' => $files['size'][$key] ];
                    $upload = wp_handle_upload($file, ['test_form' => false]);
                    if ( ! isset($upload['error']) ) { $media_urls[] = $upload['url']; }
                }
            }
            if(!empty($media_urls)) update_post_meta($m_id, '_media_urls', $media_urls);
        }
        $message = awor_sdash_alert('success', 'Request Maintenance berhasil dikirim.');
        $_GET['halaman'] = 'service-riwayat'; $halaman = 'service-riwayat';
    }
}

// ========== STATISTIK ==========
$base_q = ['post_type' => 'supply_request', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids'];
if ($is_barista && !$is_admin) { 
    $base_q['meta_query'] = [['key' => '_outlet_id', 'value' => $assigned_outlet_id]]; 
}
$pending_count = (new WP_Query(array_merge($base_q, ['meta_query' => array_merge($base_q['meta_query'] ?? [], [['key' => '_status_supply', 'value' => 'Menunggu Verifikasi']])])))->found_posts;
$selesai_count = (new WP_Query(array_merge($base_q, ['meta_query' => array_merge($base_q['meta_query'] ?? [], [['key' => '_status_supply', 'value' => 'Selesai (Diterima)']])])))->found_posts;
$dikirim_count = (new WP_Query(array_merge($base_q, ['meta_query' => array_merge($base_q['meta_query'] ?? [], [['key' => '_status_supply', 'value' => 'Dikirim']])])))->found_posts;

get_header(); 
?>

<style>
/* CSS DASAR DASHBOARD */
:root { --primary: #333333; --accent: #B3B4B1; --bg-light: #FFFFFF; --text-dark: #333333; }
*,*::before,*::after{box-sizing:border-box;} body { background: var(--bg-light); color: var(--text-dark); }
.sdash-root{display:flex;min-height:100vh;background:var(--bg-light);font-family:'Quicksand',sans-serif;}

/* SIDEBAR & RESPONSIVENESS */
.sidebar-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1040; opacity: 0; visibility: hidden; transition: opacity 0.3s; }
.sidebar-overlay.mobile-active { opacity: 1; visibility: visible; }

.sdash-sidebar { width: 260px; flex-shrink: 0; background: #FFFFFF; color: var(--text-dark); position: fixed; top: 0; left: 0; bottom: 0; overflow-y: auto; display: flex; flex-direction: column; z-index: 1050; transition: transform 0.3s ease; border-right: 1px solid #e0e0e0; }
.sdash-main-wrap { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left 0.3s ease; }
.menu-toggle { display: none; background: var(--primary); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; }

@media (max-width: 992px) {
    .sdash-sidebar { transform: translateX(-100%); }
    .sdash-sidebar.mobile-active { transform: translateX(0); box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
    .sdash-main-wrap { margin-left: 0; width: 100%; }
    .menu-toggle { display: block; }
    .sdash-header-bar { padding: 12px 20px; }
    .sdash-main { padding: 20px; }
}

.sdash-sidebar-head{padding:28px 20px 20px;text-align:center;border-bottom:1px solid #e0e0e0;} 
.sdash-avatar{width:80px;height:80px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:32px;margin:0 auto 15px; overflow:hidden;}
.sdash-sidebar-head .user-name{font-weight:700;font-size:1.1rem;margin:0;color:var(--text-dark);} 
.sdash-sidebar-head .user-role{font-size:0.7rem;text-transform:uppercase;background:rgba(51,51,51,0.1);color:var(--text-dark);padding:4px 12px;border-radius:30px;display:inline-block;margin-top:8px;font-weight:bold;}
.sdash-sidebar-section{padding:16px 16px 5px;font-size:.65rem;text-transform:uppercase;letter-spacing:1px;color:#aaa;font-weight:700;}
.sdash-nav{padding:10px 15px;} 
.sdash-nav-link{display:flex;align-items:center;gap:12px;padding:10px 16px;border-radius:12px;margin-bottom:6px;color:#555;text-decoration:none;font-weight:600;font-size:0.9rem;transition:all .2s;}
.sdash-nav-link:hover{background:var(--accent);color:#fff;} 
.sdash-nav-link.active{background:var(--primary);color:#fff!important;} 
.sdash-sidebar-footer{margin-top:auto;padding:20px;border-top:1px solid #e0e0e0;} 
.sdash-sidebar-footer a{display:flex;align-items:center;gap:10px;color:#555;font-size:0.85rem;text-decoration:none;padding:8px 12px;border-radius:10px;} 

.sdash-header-bar{background:#FFFFFF;border-bottom:1px solid #e0e0e0;padding:16px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:99;} 
.sdash-main{flex:1;padding:32px;}
.sdash-card{background:#FFFFFF;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,0.05);overflow:hidden;margin-bottom:28px;border:1px solid #e0e0e0;} 
.sdash-card-header{padding:18px 24px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafafa;} 
.sdash-card-header h2{font-size:1rem;font-weight:700;color:var(--primary);margin:0;} 
.sdash-card-body{padding:24px;}

.sdash-kpi-grid{display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:24px;margin-bottom:32px;} 
.kpi-card{background:#FFFFFF;border-radius:14px;padding:24px;box-shadow:0 4px 15px rgba(0,0,0,0.05);border-top:4px solid var(--accent); border:1px solid #e0e0e0;} 
.kpi-value{font-size:2rem;font-weight:800;color:var(--primary);line-height:1;} 
.kpi-label{font-size:.75rem;color:#888;margin-top:8px;font-weight:600;text-transform:uppercase;}

.sd-alert{padding:14px 20px;border-radius:10px;margin-bottom:24px;display:flex;align-items:center;gap:12px;font-weight:bold;} 
.sd-alert-success{background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;} 
.sd-alert-danger{background:#ffebee;color:#c62828;border:1px solid #ffcdd2;} 

.sdash-table{width:100%;border-collapse:collapse;font-size:0.85rem;} 
.sdash-table th{text-align:left;padding:14px 16px;background:#f9f9f9;color:var(--primary);font-size:0.7rem;text-transform:uppercase; white-space:nowrap;} 
.sdash-table td{padding:14px 16px;border-bottom:1px solid #f0f0f0; vertical-align:middle;}
.sd-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:700;text-transform:uppercase; white-space:nowrap;} 
.badge-warning{background:#fff3e0;color:#ef6c00;} .badge-info{background:#e0f2fe;color:#0369a1;} .badge-primary{background:#e0e7ff;color:#1d4ed8;} .badge-success{background:#dcfce7;color:#15803d;} .badge-danger{background:#fee2e2;color:#b91c1c;}

.btn-sdash{display:inline-flex;align-items:center;gap:8px;padding:8px 20px;border-radius:8px;font-weight:700;font-size:0.85rem;border:none;cursor:pointer;text-decoration:none;transition:0.2s;white-space:nowrap;} 
.btn-sdash-primary{background:var(--primary);color:#fff;} .btn-sdash-primary:hover{background:var(--accent);color:#fff;} 
.btn-sdash-gold{background:var(--accent);color:#fff;} .btn-sdash-gold:hover{background:var(--primary);color:#fff;}
.btn-sdash-outline{background:transparent;color:var(--primary);border:1.5px solid #e0e0e0;} .btn-sdash-outline:hover{background:#f9f9f9;}
.btn-sdash-danger{background:#ef4444;color:#fff;} .btn-sdash-danger:hover{background:#dc2626;}
.btn-sdash-sm{padding:5px 14px;font-size:.75rem;}

.sdash-form label{display:block;font-size:.75rem;font-weight:700;color:var(--primary);margin-bottom:6px;text-transform:uppercase;} 
.sdash-form .form-control, .sdash-form .form-select{border:1px solid #e0e0e0;border-radius:8px;padding:10px 14px;font-size:.9rem;width:100%;background:#fafafa;margin-bottom:16px;color:var(--primary);transition:0.2s;} 
.sdash-form .form-control:focus, .sdash-form .form-select:focus{border-color:var(--accent);outline:none;background:#fff;box-shadow:0 0 0 3px rgba(179,180,177,0.2);}

.grid-2-1 { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }
.grid-1-1 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.table-scroll { overflow-x: auto; width: 100%; }
@media (max-width: 768px) { .grid-2-1, .grid-1-1 { grid-template-columns: 1fr !important; gap: 10px; } }
.item-row-table{width:100%;border-collapse:collapse;margin-bottom:15px; min-width:600px;}
.item-row-table th, .item-row-table td{border:1px solid #e5e7eb;padding:8px 10px;vertical-align:middle;}
.item-row-table th{background:#f9fafb;font-size:.7rem;text-align:center;}
.item-row-table input, .item-row-table select{width:100%;border:1px solid #ddd;border-radius:6px;padding:6px 8px;font-size:.8rem;}
.btn-remove-row{background:#fee2e2;border:none;border-radius:6px;padding:6px 12px;color:#b91c1c;cursor:pointer;}
</style>

<?php if ($halaman === 'laporan-finance' && ($is_finance || $is_admin)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php endif; ?>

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
            <span class="user-role"><?php echo str_replace('_', ' ', $user_role); ?></span>
            <?php if($assigned_outlet_id && !$is_admin): ?>
                <div style="font-size:0.65rem; color:#888; margin-top:8px; border-top:1px solid #e0e0e0; padding-top:8px;">
                    <i class="fas fa-map-marker-alt"></i> <?php echo esc_html($assigned_outlet_name); ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="sdash-nav">
            <div class="sdash-sidebar-section">Overview</div>
            <a href="?halaman=beranda" class="sdash-nav-link <?php echo $halaman === 'beranda' ? 'active' : ''; ?>"><i class="fas fa-chart-line nav-icon"></i> Dashboard</a>
            
            <?php if ($is_barista || $is_admin || $is_finance) : ?>
              <div class="sdash-sidebar-section">Logistik & Order</div>
              <a href="?halaman=buat-request" class="sdash-nav-link <?php echo $halaman === 'buat-request' ? 'active' : ''; ?>"><i class="fas fa-box-open nav-icon"></i> Request Barang</a>
              <a href="?halaman=riwayat" class="sdash-nav-link <?php echo $halaman === 'riwayat' ? 'active' : ''; ?>"><i class="fas fa-history nav-icon"></i> Riwayat Order</a>
              <a href="?halaman=stock-opname" class="sdash-nav-link <?php echo $halaman === 'stock-opname' ? 'active' : ''; ?>"><i class="fas fa-clipboard-check nav-icon"></i> Stock Opname</a>
              <?php endif; ?>

            <?php if ($is_barista || $is_admin || $is_sales_teknisi) : ?>
            <div class="sdash-sidebar-section">Maintenance & Servis</div>
            <a href="?halaman=maintenance" class="sdash-nav-link <?php echo $halaman === 'maintenance' ? 'active' : ''; ?>"><i class="fas fa-tools nav-icon"></i> Request Perbaikan</a>
            <a href="?halaman=service-riwayat" class="sdash-nav-link <?php echo $halaman === 'service-riwayat' ? 'active' : ''; ?>"><i class="fas fa-history nav-icon"></i> Riwayat Service</a>
            <?php endif; ?>

            <?php if ($is_hrd || $is_barista || $is_admin) : ?>
            <div class="sdash-sidebar-section">SDM & Rekrutmen</div>
            <?php if ($is_hrd || $is_admin): ?>
                <a href="?halaman=kelola-lowongan" class="sdash-nav-link <?php echo $halaman === 'kelola-lowongan' ? 'active' : ''; ?>"><i class="fas fa-briefcase nav-icon"></i> Kelola Lowongan</a>
            <?php endif; ?>
            <a href="?halaman=lamaran-masuk" class="sdash-nav-link <?php echo $halaman === 'lamaran-masuk' ? 'active' : ''; ?>"><i class="fas fa-inbox nav-icon"></i> Pelamar / Kandidat</a>
            <?php endif; ?>

            <?php if ($is_finance || $is_admin) : ?>
            <div class="sdash-sidebar-section">Keuangan</div>
            <a href="?halaman=laporan-finance" class="sdash-nav-link <?php echo $halaman === 'laporan-finance' ? 'active' : ''; ?>"><i class="fas fa-chart-pie nav-icon"></i> Grafik Laporan</a>
            <?php endif; ?>

            <div class="sdash-sidebar-section">Akun</div>
            <a href="?halaman=profil" class="sdash-nav-link <?php echo $halaman === 'profil' ? 'active' : ''; ?>"><i class="fas fa-user-cog nav-icon"></i> Profil Saya</a>
        </div>
    </aside>

    <div class="sdash-main-wrap">
        <div class="sdash-header-bar">
            <button id="mobileMenuToggle" class="menu-toggle"><i class="fas fa-bars"></i></button>
            <div style="margin-left:10px;">
                <h1 style="font-size:1.2rem; margin:0;">Portal Operasional</h1>
                <p class="page-sub" style="color:#888; font-size:0.85rem; margin-top:2px; margin-bottom:0;">Management Sistem Awor Coffee</p>
            </div>
            <div style="flex:1; display:flex; justify-content:flex-end; gap:10px;">
                <?php if (($is_barista || $is_admin) && $halaman === 'buat-request') : ?>
                    <a href="?halaman=buat-request" class="btn-sdash btn-sdash-gold btn-sdash-sm"><i class="fas fa-plus"></i> Order Baru</a>
                <?php endif; ?>
                <?php if (($is_barista || $is_admin) && $halaman === 'maintenance') : ?>
                    <a href="?halaman=maintenance&action=add" class="btn-sdash btn-sdash-gold btn-sdash-sm"><i class="fas fa-plus"></i> Request Servis</a>
                <?php endif; ?>
            </div>
        </div>

        <main class="sdash-main">
            <?php echo $message; ?>

            <?php if ( $halaman === 'beranda' ) : ?>
                <div class="sdash-kpi-grid">
                    <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-clock"></i></div><div class="kpi-value"><?php echo $pending_count; ?></div><div class="kpi-label">Order Pending</div></div>
                    <div class="kpi-card" style="border-top-color:#10b981;"><div class="kpi-icon" style="color:#10b981;"><i class="fas fa-check-circle"></i></div><div class="kpi-value"><?php echo $selesai_count; ?></div><div class="kpi-label">Order Selesai</div></div>
                    <?php if($is_hrd || $is_admin): ?>
                        <div class="kpi-card" style="border-top-color:#8b5cf6;"><div class="kpi-icon" style="color:#8b5cf6;"><i class="fas fa-users"></i></div><div class="kpi-value"><?php echo wp_count_posts('job_application')->publish ?? 0; ?></div><div class="kpi-label">Total Lamaran</div></div>
                    <?php endif; ?>
                </div>

                <?php if ($is_barista || $is_admin): ?>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2>Aktivitas Order Terakhir</h2><a href="?halaman=riwayat" class="btn-sdash btn-sdash-outline btn-sdash-sm">Lihat Semua</a></div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>ID Order</th><th>Outlet</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php
                            $rq = new WP_Query(array_merge($base_q, ['posts_per_page'=>5]));
                            if ($rq->have_posts()) : while ($rq->have_posts()) : $rq->the_post();
                            ?>
                            <tr>
                                <td><strong>#<?php the_ID(); ?></strong></td>
                                <td><?php echo esc_html(get_post_meta(get_the_ID(), '_outlet_name', true) ?: '—'); ?></td>
                                <td><?php echo get_the_date('d/m/y H:i'); ?></td>
                                <td><?php echo awor_sdash_badge(get_post_meta(get_the_ID(), '_status_supply', true)); ?></td>
                                <td><a href="?halaman=detail-request&view=<?php the_ID(); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm">Detail</a></td>
                            </tr>
                            <?php endwhile; wp_reset_postdata(); else : ?><tr><td colspan="5" style="text-align:center;">Belum ada riwayat order.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

            <?php elseif ( $halaman === 'kelola-lowongan' && ($is_hrd || $is_admin) ) : 
                $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
                $job_title = $job_desc = $job_dept = $job_type = $job_loc = '';
                if($edit_id){ 
                    $job_title = get_the_title($edit_id); 
                    $job_desc = get_post_field('post_content', $edit_id); 
                    $job_dept = get_post_meta($edit_id, 'job_department', true); 
                    $job_type = get_post_meta($edit_id, 'job_type', true); 
                    $job_loc  = get_post_meta($edit_id, 'job_location', true); 
                }
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2><?php echo $edit_id ? 'Edit Lowongan' : 'Buat Lowongan Baru'; ?></h2></div>
                    <div class="sdash-card-body">
                        <form method="post">
                            <?php wp_nonce_field('manage_job_vacancy','job_vacancy_nonce'); ?>
                            <input type="hidden" name="vacancy_id" value="<?php echo $edit_id; ?>">
                            <label>Judul Posisi</label><input type="text" name="job_title" class="form-control" value="<?php echo esc_attr($job_title); ?>" required>
                            <label>Deskripsi & Kualifikasi</label>
                            <div style="background:#fff; border:1px solid #ddd; border-radius:8px; overflow:hidden; margin-bottom:15px;">
                                <?php wp_editor( $job_desc, 'job_description', ['textarea_name' => 'job_description', 'media_buttons' => true, 'textarea_rows' => 6, 'teeny' => false] ); ?>
                            </div>
                            <div class="grid-1-1">
                                <div><label>Departemen</label><input type="text" name="job_department" class="form-control" value="<?php echo esc_attr($job_dept); ?>" placeholder="Marketing / Operasional dll"></div>
                                <div><label>Tipe Pekerjaan</label><select name="job_type" class="form-select"><option <?php selected($job_type,'Full-time'); ?>>Full-time</option><option <?php selected($job_type,'Part-time'); ?>>Part-time</option><option <?php selected($job_type,'Contract'); ?>>Contract</option><option <?php selected($job_type,'Internship'); ?>>Internship</option></select></div>
                            </div>
                            <label>Lokasi Penempatan (Berdasarkan Outlet)</label>
                            <select name="job_location" class="form-select" required>
                                <option value="AWOR HQ" <?php selected($job_loc, 'AWOR HQ'); ?>>AWOR HQ (Headquarter)</option>
                                <?php foreach(get_posts(['post_type'=>'outlet', 'posts_per_page'=>-1]) as $o): ?>
                                    <option value="<?php echo esc_attr($o->post_title); ?>" <?php selected($job_loc, $o->post_title); ?>><?php echo esc_html($o->post_title); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="submit_job_vacancy" class="btn-sdash btn-sdash-primary mt-2">Simpan Lowongan</button>
                        </form>
                    </div>
                </div>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2>Daftar Lowongan Aktif</h2></div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>Judul</th><th>Lokasi</th><th>Tipe</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach(get_posts(['post_type'=>'job_vacancy','posts_per_page'=>-1]) as $vac): ?>
                                <tr>
                                    <td><strong><?php echo esc_html($vac->post_title); ?></strong></td>
                                    <td><?php echo esc_html(get_post_meta($vac->ID,'job_location',true)); ?></td>
                                    <td><?php echo esc_html(get_post_meta($vac->ID,'job_type',true)); ?></td>
                                    <td>
                                        <a href="?halaman=kelola-lowongan&edit=<?php echo $vac->ID; ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm">Edit</a> 
                                        <a href="<?php echo wp_nonce_url(add_query_arg(['halaman'=>'kelola-lowongan','delete_job'=>$vac->ID]), 'delete_job_'.$vac->ID); ?>" class="btn-sdash btn-sdash-danger btn-sdash-sm" onclick="return confirm('Hapus lowongan ini?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ( $halaman === 'lamaran-masuk' && ($is_hrd || $is_barista || $is_admin) ) : 
                $args_app = ['post_type'=>'job_application', 'posts_per_page'=>-1, 'post_status'=>'publish'];
                // STORE MANAGER LOGIC: Hanya melihat yang lolos HRD dan sesuai dengan lokasinya
                if ($is_store_manager && !$is_admin && !$is_hrd) {
                    $args_app['meta_query'] = [
                        'relation' => 'AND',
                        ['key' => '_application_status', 'value' => ['Lolos HRD', 'Lanjut', 'Ditolak Outlet'], 'compare' => 'IN'],
                        ['key' => '_job_location', 'value' => $assigned_outlet_name, 'compare' => '=']
                    ];
                }
                $applications = new WP_Query($args_app);
            ?>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2>Daftar Kandidat & Pelamar</h2></div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>Tanggal</th><th>Nama Kandidat</th><th>Posisi & Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php if($applications->have_posts()): while($applications->have_posts()): $applications->the_post(); 
                                    $app_id = get_the_ID();
                                    $full   = get_post_meta($app_id,'_job_full_name',true) ?: explode(' - ',get_the_title())[0];
                                    $job    = get_post_meta($app_id,'_job_vacancy',true) ?: explode(' - ',get_the_title())[1];
                                    $loc    = get_post_meta($app_id,'_job_location',true);
                                    $phone  = get_post_meta($app_id,'_job_phone',true);
                                    $status = get_post_meta($app_id,'_application_status',true) ?: 'Baru';
                                    
                                    // Keamanan ekstra untuk Manager
                                    if ($is_store_manager && !$is_admin && !$is_hrd) {
                                        if (!in_array($status, ['Lolos HRD', 'Lanjut', 'Ditolak Outlet']) || $loc != $assigned_outlet_name) {
                                            continue; 
                                        }
                                    }
                                ?>
                                <tr>
                                    <td><?php echo get_the_date('d M Y'); ?></td>
                                    <td><strong><?php echo esc_html($full); ?></strong></td>
                                    <td><?php echo esc_html($job); ?><br><small style="color:#888;"><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($loc); ?></small></td>
                                    <td><?php echo awor_sdash_badge($status); ?></td>
                                    <td>
                                        <div style="display:flex; gap:5px;">
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="document.getElementById('action-app-<?php echo $app_id; ?>').style.display='table-row';"><i class="fas fa-cog"></i> Kelola</button>
                                            
                                            <?php if (!empty($phone) && ($is_hrd || $is_admin || in_array($status, ['Lolos HRD', 'Lanjut']))): 
                                                $wa_phone = preg_replace('/^0/', '62', $phone);
                                                $wa_phone = preg_replace('/\D/', '', $wa_phone);
                                                $wa_text = rawurlencode("Halo {$full},\nSaya dari Tim Rekrutmen Awor Coffee menghubungi terkait lamaran Anda untuk posisi {$job} di {$loc}.\n\nApakah ada waktu untuk wawancara?");
                                            ?>
                                                <a href="https://wa.me/<?php echo $wa_phone; ?>?text=<?php echo $wa_text; ?>" target="_blank" class="btn-sdash btn-sdash-sm" style="background:#25D366; color:#fff;" title="Hubungi WA"><i class="fab fa-whatsapp"></i> Chat</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <tr id="action-app-<?php echo $app_id; ?>" style="display:none; background:#fafafa;">
                                    <td colspan="5" style="padding:15px; border-left:3px solid var(--accent);">
                                        <form method="post" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                                            <?php wp_nonce_field('app_status', 'app_status_nonce'); ?>
                                            <input type="hidden" name="app_id" value="<?php echo $app_id; ?>">
                                            <span style="font-weight:bold; font-size:0.8rem;">Update Status:</span>
                                            
                                            <?php if ($is_hrd || $is_admin): ?>
                                                <button type="submit" name="new_status" value="Lolos HRD" class="btn-sdash btn-sdash-sm" style="background:#0ea5e9; color:#fff;">Lolos HRD</button>
                                                <button type="submit" name="new_status" value="Tidak Lolos" class="btn-sdash btn-sdash-danger btn-sdash-sm">Tolak (HRD)</button>
                                            <?php endif; ?>
                                            
                                            <?php if ($is_store_manager || $is_admin): ?>
                                                <button type="submit" name="new_status" value="Lanjut" class="btn-sdash btn-sdash-sm" style="background:#10b981; color:#fff;">Terima (Outlet)</button>
                                                <button type="submit" name="new_status" value="Ditolak Outlet" class="btn-sdash btn-sdash-danger btn-sdash-sm">Tolak (Outlet)</button>
                                            <?php endif; ?>
                                            
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm btn-detail-lamaran" data-id="<?php echo $app_id; ?>"><i class="fas fa-file-pdf"></i> Lihat Berkas</button>
                                            <button type="button" class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="document.getElementById('action-app-<?php echo $app_id; ?>').style.display='none';">Tutup</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; wp_reset_postdata(); else: ?>
                                    <tr><td colspan="5" class="text-center" style="padding:20px;">Belum ada lamaran.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="lamaranModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center;">
                    <div style="background:#fff; width:90%; max-width:600px; border-radius:12px; overflow:hidden;">
                        <div style="padding:20px; background:var(--primary); color:#fff; display:flex; justify-content:space-between; align-items:center;">
                            <h3 style="margin:0; color:#fff;">Detail Kandidat</h3>
                            <button onclick="document.getElementById('lamaranModal').style.display='none'" style="background:transparent; border:none; color:#fff; font-size:1.5rem; cursor:pointer;">&times;</button>
                        </div>
                        <div id="lamaranModalContent" style="padding:20px;">Memuat data...</div>
                    </div>
                </div>
                <script>
                document.querySelectorAll('.btn-detail-lamaran').forEach(btn=>{ 
                    btn.addEventListener('click',function(){ 
                        const id=this.dataset.id; 
                        document.getElementById('lamaranModal').style.display='flex'; 
                        fetch('?halaman=lamaran-masuk&ajax_detail='+id).then(r=>r.text()).then(html=>{ document.getElementById('lamaranModalContent').innerHTML=html; }); 
                    }); 
                });
                </script>

            <?php elseif ( $halaman === 'maintenance' && ($is_barista || $is_sales_teknisi || $is_admin) ) : ?>
                <div class="sdash-card">
                    <div class="sdash-card-header">
                        <h2><i class="fas fa-tools"></i> Request Service & Maintenance Mesin</h2>
                    </div>
                    
                    <?php if (isset($_GET['action']) && $_GET['action'] == 'add' && ($is_barista || $is_admin)): ?>
                        <div class="sdash-card-body">
                            <form method="post" enctype="multipart/form-data" class="sdash-form">
                                <?php wp_nonce_field('submit_maint', 'maint_nonce'); ?>
                                <div class="grid-1-1">
                                    <div>
                                        <label>Jenis Mesin *</label>
                                        <select name="machine_type" class="form-select" required>
                                            <option value="">-- Pilih --</option>
                                            <option value="Espresso Machine">Espresso Machine</option>
                                            <option value="Grinder">Grinder</option>
                                            <option value="Brewer">Brewer</option>
                                            <option value="Water Softener">Water Softener</option>
                                            <option value="Other">Lainnya</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label>Tanggal Rencana Service *</label>
                                        <input type="date" name="request_date" class="form-control" required>
                                    </div>
                                    <div>
                                        <label>Merk Mesin *</label>
                                        <input type="text" name="machine_brand" class="form-control" placeholder="Contoh: La Marzocco" required>
                                    </div>
                                    <div>
                                        <label>Tipe/Model *</label>
                                        <input type="text" name="machine_model" class="form-control" placeholder="Linea PB" required>
                                    </div>
                                </div>
                                <hr>
                                <h4>Detail Kendala Fisik</h4>
                                <div class="grid-1-1" style="grid-template-columns: 1fr 1fr 1fr;">
                                    <div><label>Manometer (tekanan)</label><input type="text" name="manometer" class="form-control" placeholder="Contoh: 9 bar"></div>
                                    <div><label>Flow Air Pulling</label><input type="text" name="flow" class="form-control" placeholder="ml/detik"></div>
                                    <div><label>Lampu Indikator</label><input type="text" name="indicator" class="form-control" placeholder="Menyala / Mati / Berkedip"></div>
                                </div>
                                <label>Deskripsi Kendala Lengkap *</label>
                                <textarea name="problem_detail" class="form-control" rows="4" required placeholder="Jelaskan masalah secara rinci..."></textarea>
                                
                                <label>Riwayat Kerusakan Sebelumnya (Opsional)</label>
                                <textarea name="problem_history" class="form-control" rows="2" placeholder="Kapan terakhir diservis atau masalah serupa..."></textarea>
                                
                                <div style="background:#fafafa; border:1px dashed #ccc; padding:20px; border-radius:10px; margin-bottom:15px;">
                                    <label>Upload Bukti Foto/Video *</label>
                                    <input type="file" name="attachment_file" class="form-control" accept="image/*,video/*" required>
                                    <p style="font-size:0.75rem; color:#888;">Video direkomendasikan dengan suara agar jelas terdengar suara/kendala mesin.</p>
                                </div>
                                <div style="display:flex; gap:10px;">
                                    <button type="submit" name="submit_maintenance" class="btn-sdash btn-sdash-primary"><i class="fas fa-paper-plane"></i> Kirim Request</button>
                                    <a href="?halaman=maintenance" class="btn-sdash btn-sdash-outline">Batal</a>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="sdash-table">
                                <thead><tr><th>Tgl Request</th><th>Outlet</th><th>Mesin</th><th>Status</th><th>Aksi</th></tr></thead>
                                <tbody>
                                    <?php 
                                    $args_m = ['post_type'=>'maintenance_req', 'posts_per_page'=>-1];
                                    if ($is_barista && !$is_admin) $args_m['author'] = $current_user->ID;
                                    $m_query = new WP_Query($args_m);
                                    if($m_query->have_posts()): while($m_query->have_posts()): $m_query->the_post(); 
                                        $m_id = get_the_ID();
                                        $status = get_post_meta($m_id, '_maint_status', true) ?: 'Request Masuk';
                                        $file = get_post_meta($m_id, '_maint_attachment', true);
                                    ?>
                                    <tr>
                                        <td><?php echo esc_html(get_post_meta($m_id, '_maint_date_req', true)); ?></td>
                                        <td><?php echo esc_html(get_post_meta($m_id, '_outlet_name', true)); ?></td>
                                        <td><strong><?php echo esc_html(get_post_meta($m_id, '_machine_brand', true).' '.get_post_meta($m_id, '_machine_model', true)); ?></strong></td>
                                        <td><?php echo awor_sdash_badge($status); ?></td>
                                        <td>
                                            <?php if($file): ?><a href="<?php echo esc_url($file); ?>" target="_blank" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-paperclip"></i> Lihat File</a><?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; wp_reset_postdata(); else: ?>
                                        <tr><td colspan="5" class="text-center">Belum ada request maintenance.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ( $halaman === 'riwayat' && ($is_barista || $is_admin || $is_finance) ) : ?>
                <div class="sdash-card">
                    <div class="sdash-card-header"><h2><i class="fas fa-history"></i> Riwayat Order Barang</h2></div>
                    <div class="table-scroll">
                        <table class="sdash-table">
                            <thead><tr><th>ID Order</th><th>Total Estimasi</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $rq = new WP_Query($base_q); if($rq->have_posts()): while($rq->have_posts()): $rq->the_post(); 
                                    $status = get_post_meta(get_the_ID(), '_status_supply', true);
                                ?>
                                <tr>
                                    <td>#<?php the_ID(); ?></td>
                                    <td><?php echo awor_sdash_rp(get_post_meta(get_the_ID(), '_total_estimasi', true)); ?></td>
                                    <td><?php echo get_the_date('d M Y'); ?></td>
                                    <td><?php echo awor_sdash_badge($status); ?></td>
                                    <td>
                                        <div style="display:flex;gap:5px;">
                                            <a href="?halaman=detail-request&view=<?php the_ID(); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm">Detail</a>
                                            <?php if($status === 'Menunggu Verifikasi'): ?>
                                                <a href="?halaman=riwayat&del_req=<?php the_ID(); ?>&_wpnonce=<?php echo wp_create_nonce('del_req_'.get_the_ID()); ?>" onclick="return confirm('Batalkan dan Hapus request ini?');" class="btn-sdash btn-sdash-danger btn-sdash-sm"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; wp_reset_postdata(); else: ?><tr><td colspan="5" class="text-center">Belum ada riwayat.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ( $halaman === 'buat-request' && ($is_barista || $is_admin) ) : ?>
                <div class="sdash-card">
                    <div class="sdash-card-header">
                        <h2><i class="fas fa-shopping-cart me-2"></i> Buat Permintaan Barang</h2>
                        <div class="btn-group" style="display:flex; gap:5px; flex-wrap:wrap;">
                            <button class="btn-sdash btn-sdash-outline btn-sdash-sm" id="showManualFormBtn"><i class="fas fa-edit"></i> Form Manual</button>
                            <button class="btn-sdash btn-sdash-outline btn-sdash-sm" id="showCsvFormBtn"><i class="fas fa-upload"></i> Upload CSV (Mekari)</button>
                        </div>
                    </div>
                    <div class="sdash-card-body">
                        <div id="manualForm" style="display:block;">
                            <form method="post" class="sdash-form">
                                <?php wp_nonce_field('supply_submit_request', 'supply_nonce'); ?>
                                <div class="two-columns">
                                    <div>
                                        <label>Lokasi Outlet Pengirim *</label>
                                        <?php if ($assigned_outlet_id && !$is_admin): ?>
                                            <input type="hidden" name="req_outlet_id" value="<?php echo $assigned_outlet_id; ?>">
                                            <input type="text" class="form-control" value="<?php echo esc_attr($assigned_outlet_name); ?>" readonly style="background:#f3f4f6; cursor:not-allowed;">
                                        <?php else: ?>
                                            <select name="req_outlet_id" class="form-select" required>
                                                <option value="">-- Tentukan Outlet --</option>
                                                <?php foreach(get_posts(['post_type'=>'outlet','numberposts'=>-1]) as $o): ?>
                                                    <option value="<?php echo $o->ID; ?>" <?php selected($assigned_outlet_id, $o->ID); ?>><?php echo $o->post_title; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display:flex; align-items:center; padding-top:15px;">
                                        <label style="display:flex;align-items:center;gap:8px; cursor:pointer; color:#ef4444;">
                                            <input type="checkbox" name="is_urgent" value="1" style="width:20px; height:20px;"> 
                                            <strong>Tandai Sebagai Order URGENT</strong>
                                        </label>
                                    </div>
                                </div>
                                <hr style="margin:20px 0;">
                                <h4>Daftar Barang</h4>
                                <div style="overflow-x:auto;">
                                    <table id="items-table" class="item-row-table">
                                        <thead style="background:var(--primary); color:#fff;">
                                            <tr><th style="color:#fff;">Produk Logistik</th><th style="color:#fff; width:100px;">Kuantitas</th><th style="color:#fff; width:80px;">Unit</th><th style="color:#fff;">Estimasi Harga</th><th style="color:#fff;">Subtotal</th><th></th></tr>
                                        </thead>
                                        <tbody id="table-body">
                                            <tr class="item-row">
                                                <td><select name="selected_item[]" class="product-select form-select" required><option value="">-- Pilih --</option><?php $all_items = get_posts(['post_type'=>'supply_item','numberposts'=>-1]); foreach($all_items as $it): ?><option value="<?php echo $it->ID; ?>" data-price="<?php echo get_post_meta($it->ID,'_price',true); ?>" data-unit="<?php echo get_post_meta($it->ID,'_unit',true); ?>"><?php echo $it->post_title; ?></option><?php endforeach; ?></select></td>
                                                <td><input type="number" name="qty[]" class="qty form-control" value="1" min="1" style="margin:0;"></td>
                                                <td><input type="text" name="unit[]" class="unit form-control" readonly style="margin:0; background:#f3f4f6;"></td>
                                                <td><input type="number" name="price[]" class="price form-control" step="any" value="0" readonly style="margin:0; background:#f3f4f6;"></td>
                                                <td><input type="text" class="line-total form-control" readonly value="Rp0" style="margin:0; background:#f3f4f6; font-weight:bold;"></td>
                                                <td style="text-align:center;"><button type="button" class="btn-remove-row"><i class="fas fa-times"></i></button></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" id="add-row-btn" class="btn-sdash btn-sdash-outline mt-2"><i class="fas fa-plus"></i> Tambah Baris</button>
                                <div style="background:#fafafa; padding:15px; border-radius:10px; margin-top:20px; display:flex; justify-content:flex-end;">
                                    <div style="font-size:1.2rem;">Total Estimasi: <strong id="grand_total_display" style="color:var(--accent); font-size:1.5rem;">Rp0</strong></div>
                                </div>
                                <div style="margin-top:20px;">
                                    <label>Catatan / Pesan Tambahan</label>
                                    <textarea name="req_catatan" class="form-control" rows="3" placeholder="Tulis instruksi khusus jika ada..."></textarea>
                                </div>
                                <button type="submit" name="submit_request" class="btn-sdash btn-sdash-primary" style="width:100%; justify-content:center; padding:12px;"><i class="fas fa-paper-plane"></i> Kirim Permintaan Ke Gudang</button>
                            </form>
                        </div>

                        <div id="csvForm" style="display:none;">
                            <form method="post" enctype="multipart/form-data" class="sdash-form">
                                <?php wp_nonce_field('upload_csv_supply', 'csv_nonce'); ?>
                                <div class="two-columns">
                                    <div>
                                        <label>Lokasi Outlet Pengirim *</label>
                                        <?php if ($assigned_outlet_id && !$is_admin): ?>
                                            <input type="hidden" name="req_outlet_id_csv" value="<?php echo $assigned_outlet_id; ?>">
                                            <input type="text" class="form-control" value="<?php echo esc_attr($assigned_outlet_name); ?>" readonly style="background:#f3f4f6; cursor:not-allowed;">
                                        <?php else: ?>
                                            <select name="req_outlet_id_csv" class="form-select" required>
                                                <option value="">-- Tentukan Outlet --</option>
                                                <?php foreach(get_posts(['post_type'=>'outlet','numberposts'=>-1]) as $o): ?>
                                                    <option value="<?php echo $o->ID; ?>" <?php selected($assigned_outlet_id, $o->ID); ?>><?php echo $o->post_title; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>
                                    <div></div>
                                </div>
                                <div style="background:#f9fafb; padding:20px; border-radius:10px; margin-bottom:20px;">
                                    <label><i class="fas fa-file-csv"></i> Upload File CSV (format Mekari Jurnal)</label>
                                    <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                                    <p class="text-muted" style="font-size:0.75rem; margin-top:8px;">File harus memiliki kolom minimal: <strong>*ProductName, *Quantity</strong>. <br>Anda dapat mendownload template contoh di bawah (Akan diekspor format XLSX, save as CSV sebelum di upload).</p>
                                    <div style="display:flex; gap:10px; margin-top:10px; flex-wrap:wrap;">
                                        <a href="<?php echo add_query_arg('export_template', 'sales_order'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-download"></i> Download Template Sales Order</a>
                                        <a href="<?php echo add_query_arg('export_template', 'sales_invoice'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-download"></i> Template Sales Invoice</a>
                                        <a href="<?php echo add_query_arg('export_template', 'sales_quote'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm"><i class="fas fa-download"></i> Template Sales Quote</a>
                                    </div>
                                </div>
                                <div><label>Catatan Request (opsional)</label><textarea name="req_catatan_csv" class="form-control" rows="3"></textarea></div>
                                <button type="submit" name="upload_csv_request" class="btn-sdash btn-sdash-gold" style="width:100%;"><i class="fas fa-cloud-upload-alt"></i> Proses Upload CSV & Buat Order</button>
                            </form>
                        </div>
                    </div>
                </div>

                <script>
                    document.getElementById('showManualFormBtn').addEventListener('click', function(e){ e.preventDefault(); document.getElementById('manualForm').style.display='block'; document.getElementById('csvForm').style.display='none'; });
                    document.getElementById('showCsvFormBtn').addEventListener('click', function(e){ e.preventDefault(); document.getElementById('manualForm').style.display='none'; document.getElementById('csvForm').style.display='block'; });
                    
                    const productData = {};
                    <?php foreach($all_items as $it): ?>
                        productData[<?php echo $it->ID; ?>] = { price: <?php echo floatval(get_post_meta($it->ID,'_price',true)); ?>, unit: '<?php echo get_post_meta($it->ID,'_unit',true); ?>' };
                    <?php endforeach; ?>
                    function formatRupiah(angka){ return 'Rp '+new Intl.NumberFormat('id-ID').format(Math.round(angka)); }
                    function hitungBaris(row){
                        let qty=parseFloat(row.querySelector('.qty').value)||0, price=parseFloat(row.querySelector('.price').value)||0;
                        let subtotal=qty*price;
                        row.querySelector('.line-total').value=formatRupiah(subtotal);
                        return subtotal;
                    }
                    function hitungSemua(){
                        let rows=document.querySelectorAll('#table-body .item-row'), grand=0;
                        rows.forEach(row=>{ grand+=hitungBaris(row); });
                        document.getElementById('grand_total_display').innerText=formatRupiah(grand);
                    }
                    function updateProductFields(selectEl,row){
                        let id=selectEl.value;
                        if(id && productData[id]){
                            row.querySelector('.price').value=productData[id].price;
                            row.querySelector('.unit').value=productData[id].unit;
                        } else {
                            row.querySelector('.price').value=0; row.querySelector('.unit').value='pcs';
                        }
                        hitungBaris(row); hitungSemua();
                    }
                    function bindRowEvents(row){
                        row.querySelector('.product-select').addEventListener('change',function(){ updateProductFields(this,row); });
                        row.querySelector('.qty').addEventListener('input',function(){ hitungBaris(row); hitungSemua(); });
                        let rmBtn=row.querySelector('.btn-remove-row');
                        if(rmBtn) rmBtn.onclick=function(){ if(document.querySelectorAll('#table-body .item-row').length>1){row.remove(); hitungSemua();} };
                    }
                    document.querySelectorAll('#table-body .item-row').forEach(row=>bindRowEvents(row));
                    document.getElementById('add-row-btn').addEventListener('click',function(){
                        let tbody=document.getElementById('table-body'), newRow=document.createElement('tr');
                        newRow.className='item-row';
                        newRow.innerHTML=`<td><select name="selected_item[]" class="product-select form-select" required><option value="">-- Pilih --</option><?php foreach($all_items as $it): ?><option value="<?php echo $it->ID; ?>" data-price="<?php echo get_post_meta($it->ID,'_price',true); ?>" data-unit="<?php echo get_post_meta($it->ID,'_unit',true); ?>"><?php echo $it->post_title; ?></option><?php endforeach; ?></select></td>
                        <td><input type="number" name="qty[]" class="qty form-control" value="1" min="1" style="margin:0;"></td>
                        <td><input type="text" name="unit[]" class="unit form-control" readonly style="margin:0; background:#f3f4f6;"></td>
                        <td><input type="number" name="price[]" class="price form-control" step="any" value="0" readonly style="margin:0; background:#f3f4f6;"></td>
                        <td><input type="text" class="line-total form-control" readonly value="Rp0" style="margin:0; background:#f3f4f6; font-weight:bold;"></td>
                        <td style="text-align:center;"><button type="button" class="btn-remove-row"><i class="fas fa-times"></i></button></td>`;
                        tbody.appendChild(newRow); bindRowEvents(newRow); hitungSemua();
                    });
                    hitungSemua();
                </script>

            <?php elseif ($halaman === 'detail-request') : 
                if (!$view_id) wp_die('ID tidak valid.');
                if ($is_barista && !$is_admin && get_post_meta($view_id, '_outlet_id', true) != $assigned_outlet_id && get_post_field('post_author', $view_id) != $current_user->ID) {
                    wp_die('Akses ditolak. Anda tidak berhak melihat order outlet lain.');
                }
                $req_status = get_post_meta($view_id, '_status_supply', true);
                $items = get_post_meta($view_id, '_supply_multi_items', true) ?: [];
            ?>
                <div class="print-header text-center"><h2>Awor Coffee — Laporan Logistik & Supply</h2><p>Order ID: #<?php echo $view_id; ?> | Outlet: <?php echo esc_html(get_post_meta($view_id, '_outlet_name', true)); ?></p></div>
                <div class="sdash-card">
                    <div class="sdash-card-header no-print">
                        <h2>Detail Pesanan #<?php echo $view_id; ?></h2>
                        <div style="display:flex;gap:8px; flex-wrap:wrap;">
                            <div class="dropdown" style="position:relative; display:inline-block;">
                                <button class="btn-sdash btn-sdash-gold btn-sdash-sm dropdown-toggle">Export XLSX <i class="fas fa-caret-down"></i></button>
                                <div class="dropdown-menu" style="display:none; position:absolute; background:#fff; border:1px solid #ddd; z-index:10; right:0; box-shadow:0 4px 6px rgba(0,0,0,0.1); border-radius:8px; overflow:hidden;">
                                    <a href="<?php echo add_query_arg('export_mekari', 'sales_order'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="display:block; margin:0; border:none; border-bottom:1px solid #eee; border-radius:0;">Sales Order</a>
                                    <a href="<?php echo add_query_arg('export_mekari', 'sales_invoice'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="display:block; margin:0; border:none; border-bottom:1px solid #eee; border-radius:0;">Sales Invoice</a>
                                    <a href="<?php echo add_query_arg('export_mekari', 'sales_quote'); ?>" class="btn-sdash btn-sdash-outline btn-sdash-sm" style="display:block; margin:0; border:none; border-radius:0;">Sales Quote</a>
                                </div>
                            </div>
                            <button onclick="window.print()" class="btn-sdash btn-sdash-primary btn-sdash-sm"><i class="fas fa-print"></i> Cetak</button>
                        </div>
                    </div>
                    <div class="sdash-card-body">
                        <div style="display:flex; justify-content:space-between; margin-bottom:15px; background:#f9f9f9; padding:15px; border-radius:8px;"><div>Status: <?php echo awor_sdash_badge($req_status); ?></div><?php if(get_post_meta($view_id, '_is_urgent', true)=='1'): ?><span style="color:#ef4444; font-weight:bold;">URGENT</span><?php endif; ?></div>
                        <div style="overflow-x:auto;">
                            <table class="sdash-table"><thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody><?php $grand=0; foreach($items as $it): $line=$it['line_total']??$it['subtotal']; $grand+=$line; ?><tr><td><?php echo get_the_title($it['id']); ?></td><td><?php echo ($it['qty_verified'] ?? $it['qty']); ?> <?php echo $it['unit']; ?></td><td><?php echo awor_sdash_rp($it['price']); ?></td><td><?php echo awor_sdash_rp($line); ?></td></tr><?php endforeach; ?><tr><td colspan="3" style="text-align:right;"><strong>Total</strong></td><td><strong><?php echo awor_sdash_rp($grand); ?></strong></td></tr></tbody></table>
                        </div>
                        <?php $catatan = get_post_meta($view_id, '_catatan_request', true); if($catatan): ?><div style="margin-top:15px;"><strong>Catatan:</strong> <?php echo nl2br(esc_html($catatan)); ?></div><?php endif; ?>
                        
                        <?php if ( ($req_status === 'Dikirim' || $req_status === 'Parsial') && ($is_barista || $is_admin) ) : ?>
                            <div class="no-print" style="background:#f0fdf4; padding:20px; margin-top:20px; border-radius:8px; border:1px solid #bbf7d0;">
                                <form method="post" enctype="multipart/form-data"><?php wp_nonce_field('supply_verif_'.$view_id, 'supply_nonce'); ?><label>Upload Bukti Terima (Foto/PDF)</label><input type="file" name="inv_ttd" class="form-control" style="background:#fff;" required><button type="submit" name="konfirmasi_terima" class="btn-sdash btn-sdash-primary mt-2">Selesaikan Pesanan</button></form>
                            </div>
                        <?php endif; ?>
                        
                        <?php $ttd = get_post_meta($view_id, '_file_invoice_ttd', true); if($ttd): ?><div style="margin-top:15px;"><a href="<?php echo esc_url($ttd); ?>" target="_blank" class="btn-sdash btn-sdash-outline"><i class="fas fa-file-invoice"></i> Lihat Bukti Terima</a></div><?php endif; ?>
                    </div>
                </div>
                <script>document.querySelector('.dropdown-toggle')?.addEventListener('click', function(e){ e.preventDefault(); this.nextElementSibling.style.display = (this.nextElementSibling.style.display === 'block') ? 'none' : 'block'; });</script>

            <?php elseif ($halaman === 'stock-opname' && ($is_barista || $is_finance || $is_admin || $is_hrd || $is_store_manager)) : 
                    // Tentukan outlet yang akan ditampilkan
                    $selected_outlet_id = 0;
                    $selected_outlet_name = '';
                    $sheet_url = '';
                    
                    // Jika user memiliki assigned outlet (barista/manager) dan bukan admin/operasional_manager
                    if ($assigned_outlet_id && !$is_admin && !$is_finance && !current_user_can('operasional_manager')) {
                        $selected_outlet_id = $assigned_outlet_id;
                        $selected_outlet_name = $assigned_outlet_name;
                        $sheet_url = get_post_meta($assigned_outlet_id, '_outlet_gsheets_url', true);
                    } else {
                        // Admin atau role tinggi: bisa pilih outlet
                        $outlet_list = get_posts(['post_type'=>'outlet', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC']);
                        // Default pilih outlet pertama jika ada
                        if (!empty($outlet_list)) {
                            $selected_outlet_id = $outlet_list[0]->ID;
                            $selected_outlet_name = $outlet_list[0]->post_title;
                            $sheet_url = get_post_meta($selected_outlet_id, '_outlet_gsheets_url', true);
                        }
                        // Cek jika ada parameter GET 'outlet_id'
                        if (isset($_GET['outlet_id'])) {
                            $oid = intval($_GET['outlet_id']);
                            $out = get_post($oid);
                            if ($out && $out->post_type == 'outlet') {
                                $selected_outlet_id = $oid;
                                $selected_outlet_name = $out->post_title;
                                $sheet_url = get_post_meta($oid, '_outlet_gsheets_url', true);
                            }
                        }
                    }
                    
                    // Simpan URL sheet jika admin submit
                    if ($is_admin && isset($_POST['save_outlet_sheet']) && wp_verify_nonce($_POST['sheet_nonce'] ?? '', 'save_outlet_sheet')) {
                        $outlet_id = intval($_POST['outlet_id'] ?? 0);
                        $url = esc_url_raw($_POST['sheet_url'] ?? '');
                        if ($outlet_id && get_post_type($outlet_id) == 'outlet') {
                            update_post_meta($outlet_id, '_outlet_gsheets_url', $url);
                            $message = awor_sdash_alert('success', 'URL Google Sheet untuk outlet berhasil disimpan.');
                            // Refresh sheet_url jika outlet yang diedit sama dengan yang dipilih
                            if ($outlet_id == $selected_outlet_id) {
                                $sheet_url = $url;
                            }
                        }
                    }
                ?>
                    <div class="sdash-card">
                        <div class="sdash-card-header">
                            <h2><i class="fas fa-clipboard-list"></i> Lembar Kerja Stock Opname</h2>
                            <?php if (!$assigned_outlet_id || $is_admin || $is_finance || current_user_can('operasional_manager')): ?>
                            <div style="display:flex; gap:10px;">
                                <form method="get" style="margin:0;">
                                    <input type="hidden" name="halaman" value="stock-opname">
                                    <select name="outlet_id" class="form-select" style="width:auto; display:inline-block; margin:0;" onchange="this.form.submit()">
                                        <?php foreach($outlet_list as $o): ?>
                                            <option value="<?php echo $o->ID; ?>" <?php selected($selected_outlet_id, $o->ID); ?>><?php echo esc_html($o->post_title); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                                <?php if ($is_admin): ?>
                                <button class="btn-sdash btn-sdash-outline btn-sdash-sm" onclick="document.getElementById('sheetConfigPanel').style.display='block'"><i class="fas fa-cog"></i> Atur Sheet</button>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span class="sd-badge badge-teal"><?php echo esc_html($selected_outlet_name); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($is_admin): ?>
                        <!-- Panel Konfigurasi URL Sheet per Outlet -->
                        <div id="sheetConfigPanel" style="display:none; padding:20px; background:#f9f9f9; border-bottom:1px solid #e0e0e0;">
                            <form method="post" class="sdash-form" style="margin:0;">
                                <?php wp_nonce_field('save_outlet_sheet', 'sheet_nonce'); ?>
                                <label>Pilih Outlet</label>
                                <select name="outlet_id" class="form-select" required>
                                    <option value="">-- Pilih Outlet --</option>
                                    <?php foreach(get_posts(['post_type'=>'outlet','numberposts'=>-1]) as $o): ?>
                                        <option value="<?php echo $o->ID; ?>"><?php echo esc_html($o->post_title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label>URL Google Sheet (Web App / Published)</label>
                                <input type="url" name="sheet_url" class="form-control" placeholder="https://docs.google.com/spreadsheets/d/.../edit?usp=sharing" required>
                                <button type="submit" name="save_outlet_sheet" class="btn-sdash btn-sdash-primary mt-2">Simpan</button>
                                <button type="button" class="btn-sdash btn-sdash-outline mt-2" onclick="document.getElementById('sheetConfigPanel').style.display='none'">Batal</button>
                                <p class="text-muted" style="font-size:0.75rem; margin-top:10px;">Pastikan sheet telah dipublikasikan ke web atau menggunakan Google Apps Script Web App.</p>
                            </form>
                        </div>
                        <?php endif; ?>
                        
                        <div class="sdash-card-body" style="padding:0;">
                            <?php if (empty($sheet_url)): ?>
                                <div style="padding:40px; text-align:center;">
                                    <i class="fas fa-plug" style="font-size:3rem;"></i>
                                    <h4>Google Sheet Belum Dikonfigurasi</h4>
                                    <p>Untuk outlet <strong><?php echo esc_html($selected_outlet_name); ?></strong>.</p>
                                    <?php if ($is_admin): ?>
                                        <button class="btn-sdash btn-sdash-primary" onclick="document.getElementById('sheetConfigPanel').style.display='block'">Atur Sekarang</button>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="sheets-container" style="height:600px;">
                                    <iframe src="<?php echo esc_url($sheet_url); ?>" width="100%" height="100%" frameborder="0"></iframe>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

            <?php elseif ($halaman === 'laporan-finance' && ($is_finance || $is_admin)) : 
                global $wpdb;
                $chart_data = []; $chart_labels = [];
                for ($i=5; $i>=0; $i--) {
                    $month = date('Y-m', strtotime("-$i months"));
                    $chart_labels[] = date('M Y', strtotime("-$i months"));
                    $total_month = $wpdb->get_var($wpdb->prepare("SELECT SUM(meta_value) FROM $wpdb->postmeta pm JOIN $wpdb->posts p ON p.ID = pm.post_id WHERE p.post_type = 'supply_request' AND p.post_status = 'publish' AND pm.meta_key = '_total_estimasi' AND p.post_date LIKE %s AND p.ID IN (SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_status_supply' AND meta_value = 'Selesai (Diterima)')", $month . '%'));
                    $chart_data[] = floatval($total_month);
                }
            ?>
                <div class="sdash-kpi-grid"><div class="kpi-card"><div class="chart-container"><canvas id="financeChart"></canvas></div></div></div>
                <script>document.addEventListener('DOMContentLoaded', function(){ new Chart(document.getElementById('financeChart').getContext('2d'), { type:'line', data:{ labels:<?php echo json_encode($chart_labels); ?>, datasets:[{ label:'Total Nilai Barang Selesai (Rp)', data:<?php echo json_encode($chart_data); ?>, borderColor:'#d4a373', backgroundColor:'rgba(212,163,115,0.2)', fill:true }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ ticks:{ callback:function(value){ return 'Rp '+value.toLocaleString('id-ID'); } } } } } }); });</script>
            
            <?php elseif ( $halaman === 'profil' ) : ?>
                <div class="sdash-card" style="max-width:600px;">
                    <div class="sdash-card-header"><h2><i class="fas fa-user-circle me-2"></i> Pengaturan Profil & Avatar</h2></div>
                    <div class="sdash-card-body">
                        <form method="post" enctype="multipart/form-data" class="sdash-form">
                            <?php wp_nonce_field('save_profile', 'profile_nonce'); ?>
                            <div style="display:flex; gap:20px; align-items:center;">
                                <div style="width:100px; height:100px; border-radius:50%; background:#eee; overflow:hidden; border:3px solid var(--accent); flex-shrink:0;">
                                    <?php $avatar = get_user_meta($current_user->ID, 'awor_custom_avatar', true); ?>
                                    <?php if($avatar): ?>
                                        <img src="<?php echo esc_url($avatar); ?>" style="width:100%;height:100%;object-fit:cover;">
                                    <?php else: ?>
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:35px;font-weight:bold;color:#aaa;">
                                            <?php echo strtoupper(substr($current_user->display_name, 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="flex:1;">
                                    <label>Upload Foto Profil Baru</label>
                                    <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png" style="margin-bottom:5px;">
                                    <button type="submit" name="update_profile" class="btn-sdash btn-sdash-primary">Simpan Profil</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            <?php else : ?>
                <div class="sdash-card"><div class="sdash-card-body text-center">Modul sedang dimuat atau halaman tidak valid.</div></div>
            <?php endif; ?>

        </main>
    </div>
</div>

<script>
// Script Toggle Sidebar Mobile (Revisi Lengkap)
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sdashSidebar');
    const menuToggle = document.getElementById('mobileMenuToggle'); // Perbaikan ID
    const overlay = document.getElementById('sidebarOverlay');
    
    // Fungsi buka sidebar
    function openSidebar() {
        if (sidebar) sidebar.classList.add('mobile-active');
        if (overlay) overlay.classList.add('mobile-active');
        document.body.style.overflow = 'hidden'; // Mencegah scroll body
    }
    
    // Fungsi tutup sidebar
    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('mobile-active');
        if (overlay) overlay.classList.remove('mobile-active');
        document.body.style.overflow = ''; // Kembalikan scroll
    }
    
    // Toggle saat tombol burger diklik
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar && sidebar.classList.contains('mobile-active')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }
    
    // Tutup sidebar saat overlay diklik
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }
    
    // Tutup sidebar saat link navigasi di dalam sidebar diklik (opsional)
    if (sidebar) {
        sidebar.querySelectorAll('.sdash-nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    closeSidebar();
                }
            });
        });
    }
    
    // Tutup sidebar saat ukuran layar berubah menjadi > 992px
    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            closeSidebar();
        }
    });
});
</script>
<?php get_footer(); ?>