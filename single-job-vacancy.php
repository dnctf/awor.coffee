<?php
/**
 * Template untuk menampilkan halaman detail job vacancy.
 * Modal form lamaran dengan vanilla JS & fetch API.
 */
get_header();
?>

<div class="site-main">
    <div class="container">
        <?php while ( have_posts() ) : the_post();
            $job_id = get_the_ID();
            $department = get_post_meta( $job_id, 'job_department', true );
            $job_type   = get_post_meta( $job_id, 'job_type', true );
            $location   = get_post_meta( $job_id, 'job_location', true );
            if ( function_exists('get_field') ) {
                $department = get_field('job_department', $job_id) ?: $department;
                $job_type   = get_field('job_type', $job_id) ?: $job_type;
                $location   = get_field('job_location', $job_id) ?: $location;
            }
        ?>
        <div class="single-job-container">
            <article class="job-detail-card">
                <header class="job-detail-header">
                    <h1><?php the_title(); ?></h1>
                    <div class="job-detail-meta">
                        <?php if ($department) : ?>
                            <span><i class="fas fa-building"></i> <?php echo esc_html($department); ?></span>
                        <?php endif; ?>
                        <?php if ($location) : ?>
                            <span><i class="fas fa-map-marker-alt"></i> <?php echo esc_html($location); ?></span>
                        <?php endif; ?>
                        <?php if ($job_type) : ?>
                            <span><i class="fas fa-briefcase"></i> <?php echo esc_html($job_type); ?></span>
                        <?php endif; ?>
                    </div>
                </header>
                <div class="entry-content">
                    <?php the_content(); ?>
                </div>
                <footer style="text-align: center; padding-top: 1.5rem;">
                    <button type="button" class="btn-apply" data-job-title="<?php echo esc_attr(get_the_title()); ?>" data-job-id="<?php echo esc_attr($job_id); ?>">
                        Lamar Sekarang
                    </button>
                </footer>
            </article>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- MODAL (Bootstrap 5) -->
<div class="modal fade" id="jobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Form Lamaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="jobApplicationForm" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'job_application_nonce', 'job_nonce' ); ?>
                    <input type="hidden" name="action" value="submit_job_application">
                    <input type="hidden" name="job_vacancy_id" id="modal_job_id">
                    <input type="hidden" name="job_vacancy_title" id="modal_job_title">

                    <div class="row">
                        <div class="col-md-6 mb-2"><label>Nama Lengkap *</label><input type="text" name="full_name" class="form-control" required></div>
                        <div class="col-md-6 mb-2"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label>Nomor HP *</label><input type="text" name="phone" class="form-control" required></div>
                        <div class="col-md-6 mb-2"><label>Foto (JPG/PNG)</label><input type="file" name="photo" class="form-control" accept="image/jpeg,image/png"></div>
                    </div>
                    <div class="mb-2"><label>Alamat KTP</label><textarea name="ktp_address" class="form-control" rows="2"></textarea></div>
                    <div class="mb-2"><label>Alamat Domisili</label><textarea name="domicile_address" class="form-control" rows="2"></textarea></div>
                    <div class="mb-2"><label>Motivasi</label><textarea name="motivation" class="form-control" rows="3"></textarea></div>

                    <h5 class="mt-3">Riwayat Pekerjaan</h5>
                    <div id="workHistoryContainer">
                        <div class="dynamic-row work-row">
                            <input type="text" name="work_position[]" placeholder="Posisi">
                            <input type="text" name="work_company[]" placeholder="Perusahaan">
                            <input type="text" name="work_start[]" placeholder="Mulai">
                            <input type="text" name="work_end[]" placeholder="Selesai">
                            <button type="button" class="remove-row">Hapus</button>
                        </div>
                    </div>
                    <button type="button" id="addWorkRow" class="btn-sm btn-secondary">+ Tambah Riwayat</button>

                    <h5 class="mt-3">Pencapaian</h5>
                    <div id="achievementContainer">
                        <div class="dynamic-row achieve-row">
                            <input type="text" name="achievement_year[]" placeholder="Tahun">
                            <input type="text" name="achievement_desc[]" placeholder="Deskripsi">
                            <button type="button" class="remove-row">Hapus</button>
                        </div>
                    </div>
                    <button type="button" id="addAchieveRow" class="btn-sm btn-secondary">+ Tambah Pencapaian</button>

                    <h5 class="mt-3">Media Sosial</h5>
                    <div class="row">
                        <div class="col-md-4"><input type="text" name="instagram" class="form-control" placeholder="Instagram"></div>
                        <div class="col-md-4"><input type="text" name="linkedin" class="form-control" placeholder="LinkedIn"></div>
                        <div class="col-md-4"><input type="text" name="facebook" class="form-control" placeholder="Facebook"></div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Kirim Lamaran</button>
                        <span class="spinner-border spinner-border-sm d-none" id="formSpinner"></span>
                    </div>
                    <div id="formMessage" class="mt-2"></div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.job-detail-card { background: #fff; border-radius: 12px; padding: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin: 2rem 0; }
.job-detail-meta { display: flex; gap: 1rem; margin: 1rem 0; color: #666; }
.btn-apply { background: #000; color: #fff; border: none; padding: 12px 30px; border-radius: 30px; font-weight: bold; cursor: pointer; }
.dynamic-row { display: flex; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; align-items: center; }
.dynamic-row input { flex: 1; min-width: 120px; padding: 6px; }
.remove-row { background: #fee2e2; border: none; border-radius: 6px; padding: 4px 10px; cursor: pointer; }
.btn-sm { font-size: 0.8rem; padding: 4px 12px; margin-top: 5px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ambil modal element
    var modalEl = document.getElementById('jobModal');
    var bsModal = null;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bsModal = new bootstrap.Modal(modalEl);
    } else {
        // Fallback sederhana: tampilkan modal dengan class show jika bootstrap tidak ada
        window.showModalFallback = function() {
            modalEl.classList.add('show');
            modalEl.style.display = 'block';
            modalEl.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
            var backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            document.body.appendChild(backdrop);
        };
        window.hideModalFallback = function() {
            modalEl.classList.remove('show');
            modalEl.style.display = 'none';
            modalEl.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            var backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(b => b.remove());
        };
    }

    // Tombol Lamar
    document.querySelectorAll('.btn-apply').forEach(btn => {
        btn.addEventListener('click', function() {
            var jobId = this.dataset.jobId;
            var jobTitle = this.dataset.jobTitle;
            document.getElementById('modal_job_id').value = jobId;
            document.getElementById('modal_job_title').value = jobTitle;
            if (bsModal) bsModal.show();
            else window.showModalFallback();
        });
    });

    // Dynamic rows
    function addWorkRow() {
        var container = document.getElementById('workHistoryContainer');
        var clone = container.querySelector('.work-row').cloneNode(true);
        clone.querySelectorAll('input').forEach(i => i.value = '');
        container.appendChild(clone);
        attachRemoveEvents();
    }
    function addAchieveRow() {
        var container = document.getElementById('achievementContainer');
        var clone = container.querySelector('.achieve-row').cloneNode(true);
        clone.querySelectorAll('input').forEach(i => i.value = '');
        container.appendChild(clone);
        attachRemoveEvents();
    }
    function attachRemoveEvents() {
        document.querySelectorAll('.remove-row').forEach(btn => {
            btn.removeEventListener('click', handleRemove);
            btn.addEventListener('click', handleRemove);
        });
    }
    function handleRemove(e) {
        var row = e.target.closest('.dynamic-row');
        var container = row.parentNode;
        if (container.querySelectorAll('.dynamic-row').length > 1) row.remove();
    }
    document.getElementById('addWorkRow').addEventListener('click', addWorkRow);
    document.getElementById('addAchieveRow').addEventListener('click', addAchieveRow);
    attachRemoveEvents();

    // Submit form via fetch
    var form = document.getElementById('jobApplicationForm');
    var submitBtn = form.querySelector('button[type="submit"]');
    var spinner = document.getElementById('formSpinner');
    var msgDiv = document.getElementById('formMessage');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(form);
        var ajaxurl = '<?php echo admin_url("admin-ajax.php"); ?>';
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
        msgDiv.innerHTML = '';
        fetch(ajaxurl, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
            if (data.success) {
                msgDiv.innerHTML = '<div class="alert alert-success">' + data.data.message + '</div>';
                form.reset();
                setTimeout(() => {
                    if (bsModal) bsModal.hide();
                    else window.hideModalFallback();
                    msgDiv.innerHTML = '';
                }, 2000);
            } else {
                msgDiv.innerHTML = '<div class="alert alert-danger">' + (data.data.message || 'Terjadi kesalahan.') + '</div>';
            }
        })
        .catch(err => {
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
            msgDiv.innerHTML = '<div class="alert alert-danger">Gagal menghubungi server.</div>';
            console.error(err);
        });
    });
});
</script>

<?php get_footer(); ?>