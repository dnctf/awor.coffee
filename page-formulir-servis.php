<?php
/**
 * Template Name: Formulir Servis Mesin
 * UPDATED: Menghilangkan input Estimasi Biaya (Hanya diisi oleh Sales di Dashboard Internal)
 *
 * @package AworCoffeeTheme
 */

get_header();

$layout = get_post_meta( get_the_ID(), 'awor_page_layout', true ) ?: 'default';
$container_class = ( $layout === 'full-width' || $layout === '100-full-width' ) ? 'container-fluid px-4' : 'container';

// Ambil data Taxonomy untuk Template Perbaikan
$templates = get_terms( [ 
    'taxonomy' => 'template_perbaikan', 
    'hide_empty' => false 
] );
?>

<main class="site-main <?php echo esc_attr( $container_class ); ?> my-5">
    
    <?php if ( get_post_meta( get_the_ID(), 'awor_hide_title', true ) !== '1' ) : ?>
        <header class="page-header mb-5 text-center">
            <h1 class="page-title fw-bold" style="color: var(--primary);"><?php the_title(); ?></h1>
            <div class="page-content" style="max-width: 800px; margin: 0 auto; color: var(--medium-grey);">
                <?php the_content(); ?>
            </div>
        </header>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-12 col-xl-11">

            <?php if ( ! is_user_logged_in() ) : ?>
                <div class="alert text-center p-5" style="background: var(--bg-light); border: 1px solid var(--border-color); border-radius: var(--bento-radius);">
                    <i class="fas fa-lock fs-1 mb-3" style="color: var(--medium-grey);"></i>
                    <h3 class="mb-3">Akses Terbatas</h3>
                    <p class="mb-4">Anda harus login untuk melakukan permintaan servis dan melihat riwayat servis kafe Anda.</p>
                    <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="btn btn-dark px-4 py-2 fw-bold" style="border-radius: var(--btn-radius);">Login Sekarang</a>
                </div>

            <?php else : 
                $user_id        = get_current_user_id();
                $saved_personal = get_user_meta( $user_id, 'awor_saved_nama_personal', true );
                $saved_cafe     = get_user_meta( $user_id, 'awor_saved_nama_cafe', true );
                $saved_alamat   = get_user_meta( $user_id, 'awor_saved_alamat_cafe', true );
            ?>

                <div class="service-tracking-section mb-5 p-4 bg-white shadow-sm border" style="border-radius: var(--bento-radius);">
                    <h4 class="mb-4 fw-bold pb-2" style="border-bottom: 2px solid var(--border-color);">Riwayat & Status Servis Anda</h4>
                    <?php echo do_shortcode( '[awor_track_servis]' ); ?>
                </div>

                <div class="service-form-section card p-4 p-md-5 shadow-sm border-0" style="border-radius: var(--bento-radius); background: #fff;">
                    <div class="text-center mb-5">
                        <h3 class="fw-bold" style="color: var(--primary);">Buat Permintaan Servis Baru</h3>
                        <p class="text-muted">Lengkapi detail di bawah ini agar teknisi kami dapat melakukan pengecekan dengan cepat.</p>
                    </div>
                    
                    <form id="awor-service-form" enctype="multipart/form-data">
                        <?php wp_nonce_field( 'awor_service_request_nonce', 'service_nonce' ); ?>
                        <input type="hidden" name="action" value="awor_service_request_baru">

                        <div class="row g-5">
                            <div class="col-md-6">
                                <h5 class="fw-bold mb-4 pb-2 border-bottom"><i class="fas fa-store text-secondary me-2"></i> Data Outlet & Mesin</h5>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Nama PIC / Penanggung Jawab <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_personal" class="form-control bg-light border-0" value="<?php echo esc_attr( $saved_personal ); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Nama Cafe / Brand <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_cafe" class="form-control bg-light border-0" value="<?php echo esc_attr( $saved_cafe ); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Alamat Lengkap Lokasi Mesin <span class="text-danger">*</span></label>
                                    <textarea name="alamat" class="form-control bg-light border-0" rows="3" required><?php echo esc_textarea( $saved_alamat ); ?></textarea>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Link Google Maps (Opsional)</label>
                                    <input type="url" name="share_location" class="form-control bg-light border-0" placeholder="https://maps.app.goo.gl/...">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tipe & Merek Mesin <span class="text-danger">*</span></label>
                                    <input type="text" name="type_mesin" class="form-control bg-light border-0" placeholder="Cth: Rocket Boxer 2 Group" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Nomor WhatsApp / Telepon <span class="text-danger">*</span></label>
                                    <input type="tel" name="nomor_hp" class="form-control bg-light border-0" placeholder="628123456789" value="<?php echo esc_attr( get_user_meta( $user_id, 'awor_saved_nomor_hp', true ) ); ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h5 class="fw-bold mb-4 pb-2 border-bottom"><i class="fas fa-wrench text-secondary me-2"></i> Detail Kendala Mesin</h5>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Pilih Jenis Servis</label>
                                    <select name="template_perbaikan" class="form-select bg-light border-0">
                                        <option value="0">-- Pilih Layanan (Opsional) --</option>
                                        <?php if ( ! is_wp_error($templates) && ! empty($templates) ) : ?>
                                            <?php foreach ( $templates as $term ) : ?>
                                                <option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Detail Kendala / Masalah <span class="text-danger">*</span></label>
                                    <textarea name="kendala" class="form-control bg-light border-0" rows="3" placeholder="Ceritakan sedetail mungkin kendala yang dialami..." required></textarea>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold">Jarak Servis Terakhir</label>
                                        <select name="jarak_servis" class="form-select bg-light border-0">
                                            <option value="Belum Pernah">Belum Pernah</option>
                                            <?php for ($i=1; $i<=12; $i++) : ?>
                                                <option value="<?php echo $i; ?> Bulan"><?php echo $i; ?> Bulan Lalu</option>
                                            <?php endfor; ?>
                                            <option value="Lebih dari 12 Bulan">> 12 Bulan Lalu</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold">Catatan Servis (User)</label>
                                        <textarea name="riwayat_servis" class="form-control bg-light border-0" rows="1" placeholder="Cth: Terakhir ganti seal..."></textarea>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Riwayat Penggunaan Mesin</label>
                                    <textarea name="riwayat_penggunaan" class="form-control bg-light border-0" rows="2" placeholder="Seberapa sering digunakan? Berapa gelas per hari?"></textarea>
                                </div>

                                <div class="mb-4 p-3 rounded" style="background-color: var(--light-grey); border: 1px dashed #ccc;">
                                    <label class="form-label fw-bold mb-1"><i class="fas fa-video text-danger"></i> Upload Video Kendala (Opsional)</label>
                                    <p class="text-muted small mb-2" style="font-size:12px;">Sangat disarankan agar teknisi kami dapat melakukan diagnosa lebih akurat (Maks 10MB).</p>
                                    <input type="file" name="video_kendala" class="form-control form-control-sm border-0" accept="video/mp4,video/x-m4v,video/*">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div id="service-form-alert" class="alert d-none text-center" role="alert"></div>
                                <button type="submit" class="btn w-100 py-3 fw-bold text-white shadow-sm" id="btn-submit-service" style="background-color: var(--primary); font-size: 1.1rem; border-radius: var(--btn-radius); letter-spacing: 0.5px;">
                                    <i class="fas fa-paper-plane me-2"></i> Ajukan Permintaan Servis
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php if ( is_user_logged_in() ) : ?>
<script>
jQuery(document).ready(function($) {
    $('#awor-service-form').on('submit', function(e) {
        e.preventDefault();

        var form = $(this);
        var btn = $('#btn-submit-service');
        var alertBox = $('#service-form-alert');
        var formData = new FormData(this);

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> Sedang Memproses Data...');
        alertBox.addClass('d-none').removeClass('alert-success alert-danger');

        $.ajax({
            url: awor_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alertBox.addClass('alert-success').removeClass('d-none').html('<i class="fas fa-check-circle me-2"></i> ' + response.data);
                    form[0].reset();
                    
                    // Reload agar tabel riwayat servis terupdate
                    setTimeout(function() { location.reload(); }, 2500);
                } else {
                    alertBox.addClass('alert-danger').removeClass('d-none').html('<i class="fas fa-exclamation-triangle me-2"></i> ' + (response.data || 'Terjadi kesalahan pada validasi data.'));
                    btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i> Ajukan Permintaan Servis');
                }
            },
            error: function() {
                alertBox.addClass('alert-danger').removeClass('d-none').html('<i class="fas fa-wifi me-2"></i> Gagal terhubung ke server. Pastikan koneksi stabil.');
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i> Ajukan Permintaan Servis');
            }
        });
    });
});
</script>
<?php endif; ?>

<?php get_footer(); ?>