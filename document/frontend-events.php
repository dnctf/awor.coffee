<?php
/**
 * Template Part: Frontend Event Dashboard (Advanced Mage EventPress)
 * Digunakan untuk merender manajemen event komprehensif di halaman frontend.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! is_user_logged_in() ) {
    echo '<div class="alert alert-danger text-center shadow-sm p-4 rounded"><i class="fas fa-lock fs-3 mb-2 d-block"></i> Akses Ditolak. Anda harus login untuk mengatur Event.</div>';
    return;
}

$current_user = wp_get_current_user();
$message = '';

// ============================================================
// PROSES FORM SUBMISSION TAMBAH EVENT ADVANCED
// ============================================================
if ( isset($_POST['awor_submit_event']) && wp_verify_nonce($_POST['awor_event_nonce'], 'awor_create_event') ) {
    $title         = sanitize_text_field($_POST['event_title']);
    $content       = wp_kses_post($_POST['event_content']);
    
    // Data Advance
    $event_type    = sanitize_text_field($_POST['event_type']); // free atau paid
    $event_price   = floatval($_POST['event_price']);
    $event_sku     = sanitize_text_field($_POST['event_sku']);
    $event_qty     = intval($_POST['event_qty']);
    
    // Jadwal
    $start_date    = sanitize_text_field($_POST['event_start_date']); 
    $start_time    = sanitize_text_field($_POST['event_start_time']); 
    $end_date      = sanitize_text_field($_POST['event_end_date']); 
    $end_time      = sanitize_text_field($_POST['event_end_time']); 
    
    // Lokasi
    $location_name = sanitize_text_field($_POST['event_location_name']);
    $location_addr = sanitize_textarea_field($_POST['event_location_address']);

    // Jika role Admin atau Marketing, langsung Publish. Jika Manager/Barista, jadi Pending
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
        // Simpan Meta Data Advance Mage EventPress
        update_post_meta($inserted_id, 'mep_event_type', $event_type);
        update_post_meta($inserted_id, 'mep_event_price', $event_price);
        update_post_meta($inserted_id, 'mep_event_sku', $event_sku);
        update_post_meta($inserted_id, 'mep_event_capacity', $event_qty);
        
        // Simpan Jadwal
        update_post_meta($inserted_id, 'mep_start_date', $start_date);
        update_post_meta($inserted_id, 'mep_start_time', $start_time);
        update_post_meta($inserted_id, 'mep_end_date', $end_date);
        update_post_meta($inserted_id, 'mep_end_time', $end_time);
        
        // Simpan tanggal untuk fallback fix fungsi lama
        update_post_meta($inserted_id, 'upcoming_date', $start_date . ' ' . $start_time);
        
        // Simpan Lokasi
        update_post_meta($inserted_id, 'mep_event_location', $location_name); 
        update_post_meta($inserted_id, 'mep_event_address', $location_addr); 
        
        // Upload Poster / Thumbnail
        if ( !empty($_FILES['event_thumbnail']['name']) ) {
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );
            
            $_FILES['custom_upload'] = $_FILES['event_thumbnail'];
            $attach_id = media_handle_upload('custom_upload', $inserted_id);
            if ( ! is_wp_error($attach_id) ) { 
                set_post_thumbnail($inserted_id, $attach_id); 
            }
        }
        
        $msg_text = $post_status === 'publish' ? 'Event berhasil diterbitkan!' : 'Event berhasil diajukan dan menunggu persetujuan.';
        if ($event_type === 'paid') {
            $msg_text .= ' <strong>(Mohon konfirmasi ke IT untuk sinkronisasi tiket WooCommerce jika belum muncul di halaman Checkout).</strong>';
        }
        $message = '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> ' . $msg_text . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } else {
        $message = '<div class="alert alert-danger">Gagal menyimpan event. Silakan coba lagi.</div>';
    }
}

// ============================================================
// AMBIL DATA EVENT
// ============================================================
$args = [
    'post_type'      => 'mep_events',
    'author'         => $current_user->ID,
    'posts_per_page' => -1,
    'post_status'    => ['publish', 'pending', 'draft']
];
if ( current_user_can('administrator') ) { unset($args['author']); }
$events = get_posts($args);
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
                    <table class="table table-hover align-middle m-0" style="font-size:0.9rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4 py-3" width="60">Poster</th>
                                <th class="px-4 py-3">Nama Event</th>
                                <th class="px-4 py-3">Tipe / Harga</th>
                                <th class="px-4 py-3">Tanggal Mulai</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($events) : ?>
                                <?php foreach ($events as $ev) : 
                                    $ev_start = get_post_meta($ev->ID, 'mep_start_date', true);
                                    $ev_type  = get_post_meta($ev->ID, 'mep_event_type', true) ?: 'free';
                                    $ev_price = get_post_meta($ev->ID, 'mep_event_price', true);
                                    
                                    $status_badge = $ev->post_status == 'publish' ? 'bg-success' : 'bg-warning text-dark';
                                    $status_text  = $ev->post_status == 'publish' ? 'Aktif' : 'Menunggu Review';
                                ?>
                                <tr>
                                    <td class="px-4 py-3">
                                        <?php if(has_post_thumbnail($ev->ID)): ?>
                                            <img src="<?php echo get_the_post_thumbnail_url($ev->ID, 'thumbnail'); ?>" style="width:50px; height:50px; object-fit:cover; border-radius:6px;">
                                        <?php else: ?>
                                            <div style="width:50px; height:50px; background:#eee; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#aaa;"><i class="fas fa-image"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <strong><?php echo esc_html($ev->post_title); ?></strong><br>
                                        <small class="text-muted">Lokasi: <?php echo esc_html(get_post_meta($ev->ID, 'mep_event_location', true) ?: '-'); ?></small>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php if($ev_type === 'paid' && $ev_price > 0): ?>
                                            <span class="badge bg-primary rounded-pill">Berbayar</span><br>
                                            <small class="fw-bold text-dark mt-1 d-block">Rp <?php echo number_format($ev_price, 0, ',', '.'); ?></small>
                                        <?php else: ?>
                                            <span class="badge bg-secondary rounded-pill">Gratis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php echo $ev_start ? date_i18n('d M Y', strtotime($ev_start)) : '<span class="text-muted">-</span>'; ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="badge <?php echo $status_badge; ?> px-2 py-1"><?php echo esc_html($status_text); ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <?php if ($ev->post_status == 'publish') : ?>
                                            <a href="<?php echo get_permalink($ev->ID); ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fas fa-external-link-alt"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-calendar-times fs-2 mb-2 d-block"></i> Belum ada event yang dibuat.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="add" role="tabpanel">
            <form action="" method="POST" enctype="multipart/form-data" class="sdash-form">
                <?php wp_nonce_field('awor_create_event', 'awor_event_nonce'); ?>
                
                <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                    <div class="card-header bg-white py-3 border-bottom"><h5 class="m-0 fw-bold"><i class="fas fa-info-circle me-2 text-primary"></i> 1. Informasi Dasar</h5></div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label>Judul Event / Acara *</label>
                            <input type="text" name="event_title" class="form-control" required placeholder="Contoh: Latte Art Competition 2026">
                        </div>

                        <div class="mb-4">
                            <label>Deskripsi & Detail Event</label>
                            <div class="border rounded bg-light p-2">
                                <?php wp_editor('', 'event_content', ['textarea_name' => 'event_content', 'media_buttons' => true, 'textarea_rows' => 8, 'teeny' => false, 'quicktags' => true]); ?>
                            </div>
                        </div>

                        <div>
                            <label>Poster Utama Event (Thumbnail)</label>
                            <input type="file" name="event_thumbnail" class="form-control bg-white" accept="image/*">
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                    <div class="card-header bg-white py-3 border-bottom"><h5 class="m-0 fw-bold"><i class="fas fa-ticket-alt me-2 text-primary"></i> 2. Tiket & Biaya</h5></div>
                    <div class="card-body p-4">
                        <div class="row g-4 mb-3">
                            <div class="col-md-6">
                                <label>Tipe Event *</label>
                                <select name="event_type" id="event_type_selector" class="form-select border-primary" style="border-width:2px; font-weight:bold;">
                                    <option value="free">🎉 Gratis (Free Entry)</option>
                                    <option value="paid">💳 Berbayar (Berjualan Tiket)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>Total Kuota / Kapasitas Peserta</label>
                                <input type="number" name="event_qty" class="form-control" placeholder="Contoh: 50" min="0">
                                <small class="text-muted" style="font-size:0.7rem;">Kosongkan jika kuota tidak dibatasi.</small>
                            </div>
                        </div>

                        <div id="paid_options" style="display:none; background:#f0f8ff; border:1px dashed #90caf9; padding:20px; border-radius:8px;">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="text-primary">Harga Tiket Reguler (Rp) *</label>
                                    <input type="number" name="event_price" class="form-control border-0" placeholder="150000" min="0" step="1000">
                                </div>
                                <div class="col-md-6">
                                    <label class="text-primary">SKU Tiket (Opsional)</label>
                                    <input type="text" name="event_sku" class="form-control border-0" placeholder="AWR-EVT-001">
                                </div>
                            </div>
                            <p class="text-danger mt-3 mb-0" style="font-size:0.75rem; font-weight:600;"><i class="fas fa-exclamation-circle"></i> Catatan: Karena WooCommerce terintegrasi ketat di Backend, setelah event ini Anda tayangkan, beritahu Tim Admin untuk memverifikasi produk WooCommerce-nya di wp-admin agar checkout berjalan mulus.</p>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                    <div class="card-header bg-white py-3 border-bottom"><h5 class="m-0 fw-bold"><i class="fas fa-calendar-alt me-2 text-primary"></i> 3. Jadwal & Lokasi</h5></div>
                    <div class="card-body p-4">
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label>Tanggal Mulai *</label>
                                <input type="date" name="event_start_date" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label>Waktu Mulai *</label>
                                <input type="time" name="event_start_time" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label>Tanggal Selesai</label>
                                <input type="date" name="event_end_date" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label>Waktu Selesai</label>
                                <input type="time" name="event_end_time" class="form-control">
                            </div>
                        </div>

                        <hr class="text-muted mb-4">

                        <div class="row g-4">
                            <div class="col-md-12">
                                <label>Nama Tempat / Outlet</label>
                                <input type="text" name="event_location_name" class="form-control" placeholder="Contoh: Awor Coffee C. Simanjuntak">
                            </div>
                            <div class="col-md-12">
                                <label>Alamat Lengkap Lokasi</label>
                                <textarea name="event_location_address" class="form-control" rows="3" placeholder="Jl. C. Simanjuntak No..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4 mb-5">
                    <button type="submit" name="awor_submit_event" class="btn btn-lg btn-primary px-5 rounded-pill shadow-sm" style="font-weight:700;">Simpan & Tayangkan Event <i class="fas fa-arrow-right ms-2"></i></button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Tab switching logic
    var triggerTabList = [].slice.call(document.querySelectorAll('#eventTab button'))
    triggerTabList.forEach(function (triggerEl) {
        var tabTrigger = new bootstrap.Tab(triggerEl)
        triggerEl.addEventListener('click', function (event) {
            event.preventDefault()
            tabTrigger.show()
            document.querySelectorAll('#eventTab button').forEach(btn => {
                btn.classList.remove('border-dark', 'border-2', 'text-dark', 'active');
                btn.classList.add('text-muted');
            });
            this.classList.remove('text-muted');
            this.classList.add('border-dark', 'border-2', 'text-dark', 'active');
        })
    });

    // Tampilkan opsi berbayar jika dipilih
    const typeSelector = document.getElementById('event_type_selector');
    const paidOptions = document.getElementById('paid_options');
    
    if(typeSelector && paidOptions) {
        typeSelector.addEventListener('change', function() {
            if(this.value === 'paid') {
                paidOptions.style.display = 'block';
            } else {
                paidOptions.style.display = 'none';
            }
        });
    }
});
</script>