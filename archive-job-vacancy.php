<?php
/**
 * The template for displaying archive pages for Job Vacancies
 * Terintegrasi dengan Dashboard Operasional Awor Coffee.
 *
 * @package AworCoffeeTheme
 */

get_header();

$today = date('Ymd');

// 1. Ambil semua lowongan (post_type job-vacancy) yang belum expired
$jobs_query = new WP_Query(array(
    'post_type'      => 'job-vacancy', // ← PERBAIKI: tanda hubung
    'posts_per_page' => -1,
    'orderby'        => 'meta_value_num',
    'meta_key'       => 'job_deadline',
    'order'          => 'ASC',
    'meta_query'     => array(
        'relation' => 'OR',
        array(
            'key'     => 'job_deadline',
            'value'   => $today,
            'compare' => '>=',
            'type'    => 'NUMERIC'
        ),
        array(
            'key'     => 'job_deadline',
            'compare' => 'NOT EXISTS'
        )
    )
));

// 2. Kelompokkan lowongan berdasarkan departemen
$grouped_jobs = [];
if ( $jobs_query->have_posts() ) {
    while ( $jobs_query->have_posts() ) {
        $jobs_query->the_post();

        $job_id      = get_the_ID();
        $job_content = apply_filters('the_content', get_the_content());
        $job_excerpt = wp_trim_words(get_the_content(), 20, '...');

        $department = get_post_meta($job_id, 'job_department', true);
        if ( empty($department) ) {
            $department = 'LAINNYA';
        } else {
            $department = strtoupper($department);
        }

        // Deadline
        $deadline_ymd = get_post_meta($job_id, 'job_deadline', true);
        $deadline_display = '';
        if ($deadline_ymd) {
            $date_obj = DateTime::createFromFormat('Ymd', $deadline_ymd);
            if ($date_obj) {
                $deadline_display = $date_obj->format('d F Y');
            }
        }

        // Lokasi
        $location = get_post_meta($job_id, 'job_location', true);
        if ( empty($location) ) $location = 'Kantor Pusat Awor';

        $grouped_jobs[$department][] = array(
            'id'       => $job_id,
            'title'    => get_the_title(),
            'location' => $location,
            'type'     => get_post_meta($job_id, 'job_type', true),
            'excerpt'  => $job_excerpt,
            'content'  => $job_content,
            'deadline' => $deadline_display,
        );
    }
}
wp_reset_postdata();

// Urutan departemen
$department_order = ['HQ', 'STORE MANAGER', 'BARISTA', 'KITCHEN', 'CV', 'LAINNYA'];

// Enqueue script untuk AJAX
if (!wp_script_is('jquery', 'enqueued')) {
    wp_enqueue_script('jquery');
}
?>
<div class="site-main py-5" style="background: #fafafa; min-height: 80vh;">
    <div class="container job-archive-container">

        <header class="page-header text-center mb-5">
            <h1 class="display-4 fw-bold mb-3">Karir Bersama Awor</h1>
            <p class="text-muted mx-auto" style="max-width: 600px;">Bergabunglah dengan tim kami, mari bertumbuh dan menciptakan pengalaman kopi terbaik bersama-sama.</p>
        </header>

        <?php if ( ! empty($grouped_jobs) ) : ?>

            <?php foreach ( $department_order as $dept_name ) : ?>
                <?php if ( isset($grouped_jobs[$dept_name]) ) : ?>

                    <div class="job-department-section mb-5">
                        <h3 class="job-department-title fw-bold mb-4" style="border-bottom: 3px solid var(--primary); display: inline-block; padding-bottom: 8px;">
                            <?php echo esc_html($dept_name); ?>
                        </h3>

                        <div class="row g-4">
                            <?php foreach ( $grouped_jobs[$dept_name] as $job ) : ?>
                                <div class="col-12 col-lg-6">
                                    <article class="bento-card bg-white p-4 h-100 shadow-sm d-flex flex-column" style="border-radius: 24px; border: 1px solid rgba(0,0,0,0.05); transition: transform 0.3s ease;">

                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <?php if ( ! empty($job['type']) ) : ?>
                                                <span class="badge bg-primary text-white px-3 py-2 rounded-pill fw-bold" style="font-size: 0.8rem;">
                                                    <?php echo esc_html($job['type']); ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if ( ! empty($job['deadline']) ) : ?>
                                                <span class="small text-danger fw-bold">
                                                    <i class="far fa-clock"></i> Ditutup: <?php echo esc_html($job['deadline']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <h3 class="h4 fw-bold mb-2"><?php echo esc_html($job['title']); ?></h3>

                                        <span class="text-muted small d-block mb-3 fw-bold">
                                            <i class="fas fa-store text-primary me-2"></i> <?php echo esc_html($job['location']); ?>
                                        </span>

                                        <div class="text-muted small mb-4 lh-lg flex-grow-1">
                                            <?php echo esc_html($job['excerpt']); ?>
                                        </div>

                                        <div class="mt-auto pt-3 border-top">
                                            <button type="button" class="btn w-100 py-3 text-white shadow-sm fw-bold" style="background: var(--primary); border-radius: 16px;" data-bs-toggle="modal" data-bs-target="#jobModal-<?php echo esc_attr($job['id']); ?>">
                                                LIHAT DETAIL & LAMAR
                                            </button>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php endif; ?>
            <?php endforeach; ?>

        <?php else : ?>
            <div class="no-jobs-found text-center py-5 bento-card bg-white shadow-sm" style="border-radius: 28px;">
                <div class="mb-4 text-muted opacity-25" style="font-size: 5rem;"><i class="fas fa-briefcase"></i></div>
                <h3 class="fw-bold">Belum Ada Lowongan</h3>
                <p class="text-muted">Saat ini belum ada lowongan yang tersedia. Silakan periksa kembali di lain waktu.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
// GENERATE MODALS untuk setiap lowongan (sama seperti kode Anda, tidak diubah)
if ( ! empty($grouped_jobs) ) :
    foreach ( $department_order as $dept_name ) :
        if ( isset($grouped_jobs[$dept_name]) ) :
            foreach ( $grouped_jobs[$dept_name] as $job ) :
?>
<div class="modal fade" id="jobModal-<?php echo esc_attr($job['id']); ?>" tabindex="-1" aria-labelledby="jobModalLabel-<?php echo esc_attr($job['id']); ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg" style="border-radius: 28px; border: none;">

            <div class="modal-header border-0 pb-0 px-4 px-md-5 pt-4 pt-md-5">
                <button type="button" class="btn-close bg-light rounded-circle p-2" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 px-md-5 pb-5 pt-2">

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php if ( ! empty($job['type']) ) : ?>
                        <span class="badge bg-primary rounded-pill px-3 py-2 fw-bold"><?php echo esc_html($job['type']); ?></span>
                    <?php endif; ?>
                    <?php if ( ! empty($job['deadline']) ) : ?>
                        <span class="badge bg-danger rounded-pill px-3 py-2 fw-bold"><i class="far fa-clock me-1"></i> Ditutup: <?php echo esc_html($job['deadline']); ?></span>
                    <?php endif; ?>
                </div>

                <h2 class="fw-bold mb-3" id="jobModalLabel-<?php echo esc_attr($job['id']); ?>"><?php echo esc_html($job['title']); ?></h2>

                <div class="outlet-info p-3 mb-4 rounded-4" style="background: #f8f9fa; border: 1px solid #eee;">
                    <span class="d-block small text-muted mb-1">Penempatan:</span>
                    <strong class="d-block"><i class="fas fa-store text-primary me-2"></i> <?php echo esc_html($job['location']); ?></strong>
                </div>

                <div class="job-content text-muted lh-lg mb-5">
                    <?php echo $job['content']; ?>
                </div>

                <div class="bento-card bg-light p-4 shadow-sm border-0" style="border-radius: 24px; border-top: 5px solid var(--primary) !important;">
                    <h4 class="fw-bold mb-3">Formulir Lamaran</h4>
                    <p class="small text-muted mb-4">Pastikan data diri dan CV Anda sudah benar sebelum mengirimkan lamaran.</p>

                    <form class="form-job-application" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="awor_submit_application">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('awor_nonce'); ?>">
                        <input type="hidden" name="job_id" value="<?php echo esc_attr($job['id']); ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Lengkap</label>
                            <input type="text" name="app_name" class="form-control bg-white" style="border-radius: 12px; border:1px solid #eee; padding: 12px;" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold">Email</label>
                                <input type="email" name="app_email" class="form-control bg-white" style="border-radius: 12px; border:1px solid #eee; padding: 12px;" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-bold">WhatsApp</label>
                                <input type="tel" name="app_wa" class="form-control bg-white" style="border-radius: 12px; border:1px solid #eee; padding: 12px;" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold">Upload CV / Portfolio (Wajib PDF)</label>
                            <input type="file" name="app_cv[]" class="form-control bg-white" accept=".pdf" style="border-radius: 12px; border:1px solid #eee; padding: 10px;" multiple required>
                            <small class="text-muted d-block mt-1">Format: .pdf (Bisa pilih lebih dari 1 file, Maks 5MB/file)</small>
                        </div>

                        <button type="submit" class="btn-submit-app btn btn-dark w-100 py-3 fw-bold shadow" style="border-radius: 16px;">
                            KIRIM LAMARAN SEKARANG
                        </button>
                        <div class="app-msg-response mt-3 text-center fw-bold"></div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
<?php
            endforeach;
        endif;
    endforeach;
endif;
?>

<script type="text/javascript">
var awor_ajax = awor_ajax || {};
awor_ajax.ajax_url = "<?php echo admin_url('admin-ajax.php'); ?>";

jQuery(document).ready(function($) {
    $('.form-job-application').on('submit', function(e) {
        e.preventDefault();

        var form = $(this);
        var formData = new FormData(form[0]);
        var btn = form.find('.btn-submit-app');
        var msgBox = form.find('.app-msg-response');

        btn.html('<i class="fas fa-spinner fa-spin"></i> MENGIRIM...').prop('disabled', true);
        msgBox.html('').removeClass('text-success text-danger');

        $.ajax({
            url: awor_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    msgBox.addClass('text-success').html(response.data.message);
                    form[0].reset();
                    setTimeout(function() {
                        form.closest('.modal').modal('hide');
                        msgBox.html('').removeClass('text-success');
                    }, 3000);
                } else {
                    msgBox.addClass('text-danger').html(response.data.message || 'Terjadi kesalahan. Coba lagi.');
                }
            },
            error: function() {
                msgBox.addClass('text-danger').html('Gagal terhubung ke server. Silakan coba lagi.');
            },
            complete: function() {
                btn.html('KIRIM LAMARAN SEKARANG').prop('disabled', false);
            }
        });
    });
});
</script>

<?php get_footer(); ?>