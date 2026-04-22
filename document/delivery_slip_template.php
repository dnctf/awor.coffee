<?php
$order_id = intval($_GET['view']);
$items = get_post_meta($order_id, '_supply_multi_items', true);
$outlet_name = get_post_meta($order_id, '_outlet_name', true);
$shipping_address = get_post_meta($order_id, '_shipping_address', true);
$order_date = get_the_date('d/m/Y', $order_id);
$status = get_post_meta($order_id, '_status_supply', true);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Delivery Slip #<?php echo $order_id; ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; padding: 30px; }
        .slip { max-width: 800px; margin: auto; border: 1px solid #ccc; padding: 20px; border-radius: 12px; }
        .header { text-align: center; border-bottom: 2px solid #d4a373; margin-bottom: 20px; }
        .info { margin-bottom: 20px; }
        .info td { padding: 4px 8px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
        .sign { margin-top: 40px; display: flex; justify-content: space-between; }
        @media print { body { margin: 0; padding: 0; } .no-print { display: none; } }
        .btn-print { background: #d4a373; color: white; border: none; padding: 10px 20px; cursor: pointer; border-radius: 6px; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="slip">
    <div class="header">
        <h2>DELIVERY SLIP</h2>
        <p><strong>Nomor Order:</strong> #<?php echo $order_id; ?> | <strong>Tanggal:</strong> <?php echo $order_date; ?></p>
    </div>
    <div class="info">
        <table style="border: none;">
            <tr><td style="border: none;"><strong>Outlet / Customer:</strong></td><td style="border: none;"><?php echo esc_html($outlet_name); ?></td></tr>
            <tr><td style="border: none;"><strong>Alamat Kirim:</strong></td><td style="border: none;"><?php echo nl2br(esc_html($shipping_address)); ?></td></tr>
            <tr><td style="border: none;"><strong>Status:</strong></td><td style="border: none;"><?php echo esc_html($status); ?></td></tr>
        </table>
    </div>
    
    <table>
        <thead>
            <tr><th>Produk</th><th>Qty Dipesan</th><th>Qty Dikirim</th><th>Satuan</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): 
            $product = get_the_title($item['id']);
            $qty_req = $item['qty'];
            $qty_sent = $item['qty_verified'] ?? $qty_req;
        ?>
            <tr><td><?php echo esc_html($product); ?></td><td><?php echo $qty_req; ?></td><td><?php echo $qty_sent; ?></td><td><?php echo esc_html($item['unit']); ?></td><td></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="sign">
        <div>Diterima oleh:<br><br><br>(......................)</div>
        <div>Staff Gudang:<br><br><br>(......................)</div>
    </div>
    <div class="footer">
        <p>Harap tanda tangan setelah barang diterima dalam keadaan baik. Slip ini harus dikembalikan ke bagian logistik.</p>
    </div>
</div>
<button class="btn-print no-print" onclick="window.print();">🖨️ Cetak / Simpan PDF</button>
</body>
</html>