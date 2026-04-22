<?php
/**
 * Template untuk Archive Event (Mage EventPress)
 * VERSI 3.0: Grid + Filter Bar (Search, Bulan/Tahun, Status, Lokasi) — Client-side JS.
 * Semua event dimuat sekaligus; filtering real-time tanpa reload halaman.
 *
 * @package AworCoffeeTheme
 */

get_header();

/* =====================================================================
 * 1. QUERY — Muat SEMUA event untuk client-side filtering
 * ===================================================================== */
$events_query = new WP_Query( [
    'post_type'      => 'mep_events',
    'posts_per_page' => -1,
    'meta_key'       => 'mep_event_start_date',
    'orderby'        => 'meta_value',
    'order'          => 'ASC',
] );

$events_data      = [];
$filter_months    = [];
$filter_locations = [];

if ( $events_query->have_posts() ) :
    while ( $events_query->have_posts() ) :
        $events_query->the_post();

        $post_id    = get_the_ID();
        $start_date = get_post_meta( $post_id, 'mep_event_start_date',    true );
        $location   = get_post_meta( $post_id, 'mep_event_location',      true );
        $organizer  = get_post_meta( $post_id, 'mep_event_organizer',     true );
        $is_paid    = get_post_meta( $post_id, 'event_is_paid',            true );
        $woo_id     = get_post_meta( $post_id, 'event_woo_product_id',    true );
        $shortcode  = get_post_meta( $post_id, 'event_booking_shortcode', true );

        $month_key   = $start_date ? date( 'Y-m', strtotime( $start_date ) )      : '';
        $month_label = $start_date ? date_i18n( 'F Y', strtotime( $start_date ) ) : '';

        if ( $month_key && ! array_key_exists( $month_key, $filter_months ) ) {
            $filter_months[ $month_key ] = $month_label;
        }
        if ( $location && ! in_array( $location, $filter_locations, true ) ) {
            $filter_locations[] = $location;
        }

        $events_data[] = [
            'id'         => $post_id,
            'title'      => get_the_title(),
            'start_date' => $start_date,
            'month_key'  => $month_key,
            'location'   => $location,
            'organizer'  => $organizer,
            'is_paid'    => $is_paid,
            'woo_id'     => $woo_id,
            'shortcode'  => $shortcode,
            'content'    => apply_filters( 'the_content', get_the_content() ),
            'status'     => ( $is_paid === 'yes' ) ? 'BERBAYAR' : 'GRATIS',
            'status_bg'  => ( $is_paid === 'yes' ) ? 'bg-dark'  : 'bg-success',
            'btn_text'   => ( $is_paid === 'yes' ) ? 'Beli Tiket' : 'Daftar Gratis',
            'thumbnail'  => has_post_thumbnail() ? get_the_post_thumbnail_url( $post_id, 'awor-large' ) : '',
            'excerpt'    => wp_trim_words( get_the_excerpt(), 15, '...' ),
        ];
    endwhile;
    wp_reset_postdata();
endif;

ksort( $filter_months );
sort( $filter_locations );
$total_events = count( $events_data );
?>

<div class="site-main event-archive-page" style="background:#fafafa;min-height:80vh;">

    <!-- PAGE HERO -->
    <div class="event-archive-hero">
        <div class="container">
            <h1 class="event-archive-hero__title">Agenda &amp; Event</h1>
            <p class="event-archive-hero__sub">Ikuti berbagai kelas barista, kompetisi <em>latte art</em>, dan acara komunitas kopi bersama Awor Coffee.</p>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="event-filter-bar" id="event-filter-bar">
        <div class="container">

            <div class="event-filter-bar__inner">

                <!-- Search -->
                <div class="event-filter-search">
                    <i class="fas fa-search event-filter-search__icon"></i>
                    <input type="search" id="event-search" class="event-filter-search__input"
                           placeholder="Cari nama event atau lokasi…" autocomplete="off" aria-label="Cari event">
                </div>

                <!-- Bulan -->
                <div class="event-filter-select-wrap">
                    <i class="far fa-calendar-alt event-filter-select-wrap__icon"></i>
                    <select id="filter-month" class="event-filter-select" aria-label="Filter bulan">
                        <option value="">Semua Bulan</option>
                        <?php foreach ( $filter_months as $key => $label ) : ?>
                            <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status -->
                <div class="event-filter-select-wrap">
                    <i class="fas fa-tag event-filter-select-wrap__icon"></i>
                    <select id="filter-status" class="event-filter-select" aria-label="Filter status">
                        <option value="">Semua Tipe</option>
                        <option value="yes">Berbayar</option>
                        <option value="no">Gratis</option>
                    </select>
                </div>

                <!-- Lokasi -->
                <?php if ( ! empty( $filter_locations ) ) : ?>
                <div class="event-filter-select-wrap">
                    <i class="fas fa-map-marker-alt event-filter-select-wrap__icon"></i>
                    <select id="filter-location" class="event-filter-select" aria-label="Filter lokasi">
                        <option value="">Semua Lokasi</option>
                        <?php foreach ( $filter_locations as $loc ) : ?>
                            <option value="<?php echo esc_attr( strtolower( $loc ) ); ?>"><?php echo esc_html( $loc ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <button id="filter-reset" class="event-filter-reset" style="display:none;" aria-label="Reset filter">
                    <i class="fas fa-times me-1"></i> Reset
                </button>
            </div>

            <div class="event-filter-bar__meta">
                <span class="event-result-count">
                    Menampilkan <strong id="event-count"><?php echo esc_html( $total_events ); ?></strong>
                    dari <strong><?php echo esc_html( $total_events ); ?></strong> event
                </span>
                <button class="event-filter-mobile-toggle" id="filter-mobile-toggle"
                        aria-expanded="false" aria-controls="event-filter-drawer">
                    <i class="fas fa-sliders-h me-2"></i> Filter
                    <span class="event-filter-badge" id="filter-active-badge" style="display:none;">0</span>
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Drawer -->
    <div class="event-filter-drawer" id="event-filter-drawer" aria-hidden="true">
        <div class="event-filter-drawer__inner">
            <div class="event-filter-drawer__head">
                <strong>Filter Event</strong>
                <button class="event-filter-drawer__close" id="filter-drawer-close" aria-label="Tutup filter">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="event-filter-drawer__body">
                <div class="mb-3">
                    <label class="event-filter-drawer__label">Cari Event</label>
                    <div class="event-filter-search">
                        <i class="fas fa-search event-filter-search__icon"></i>
                        <input type="search" id="drawer-search" class="event-filter-search__input"
                               placeholder="Nama event atau lokasi…" autocomplete="off">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="event-filter-drawer__label">Bulan / Tahun</label>
                    <div class="event-filter-select-wrap w-100">
                        <i class="far fa-calendar-alt event-filter-select-wrap__icon"></i>
                        <select id="drawer-month" class="event-filter-select w-100">
                            <option value="">Semua Bulan</option>
                            <?php foreach ( $filter_months as $key => $label ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="event-filter-drawer__label">Tipe Event</label>
                    <div class="d-flex gap-2 flex-wrap">
                        <button class="event-pill-btn active" data-status="">Semua</button>
                        <button class="event-pill-btn" data-status="yes">Berbayar</button>
                        <button class="event-pill-btn" data-status="no">Gratis</button>
                    </div>
                </div>
                <?php if ( ! empty( $filter_locations ) ) : ?>
                <div class="mb-4">
                    <label class="event-filter-drawer__label">Lokasi</label>
                    <div class="event-filter-select-wrap w-100">
                        <i class="fas fa-map-marker-alt event-filter-select-wrap__icon"></i>
                        <select id="drawer-location" class="event-filter-select w-100">
                            <option value="">Semua Lokasi</option>
                            <?php foreach ( $filter_locations as $loc ) : ?>
                                <option value="<?php echo esc_attr( strtolower( $loc ) ); ?>"><?php echo esc_html( $loc ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="event-filter-drawer__foot">
                <button class="event-filter-reset w-100 justify-content-center" id="drawer-reset" style="display:none;">
                    <i class="fas fa-times me-1"></i> Reset Semua Filter
                </button>
                <button class="btn btn--primary w-100 mt-2 py-3" id="drawer-apply">Lihat Hasil</button>
            </div>
        </div>
    </div>
    <div class="event-filter-overlay" id="filter-overlay"></div>

    <!-- EVENT GRID -->
    <div class="container event-archive-container py-4">

        <?php if ( ! empty( $events_data ) ) : ?>

            <div class="row g-4" id="event-grid">
                <?php foreach ( $events_data as $event ) : ?>
                    <div class="col-12 col-md-6 col-lg-4 event-card-item"
                         data-title="<?php echo esc_attr( strtolower( $event['title'] ) ); ?>"
                         data-month="<?php echo esc_attr( $event['month_key'] ); ?>"
                         data-paid="<?php echo esc_attr( $event['is_paid'] === 'yes' ? 'yes' : 'no' ); ?>"
                         data-location="<?php echo esc_attr( strtolower( $event['location'] ) ); ?>">

                        <article class="bento-card h-100 bg-white shadow-sm d-flex flex-column overflow-hidden">

                            <div class="event-thumbnail position-relative" style="height:220px;overflow:hidden;flex-shrink:0;">
                                <?php if ( $event['thumbnail'] ) : ?>
                                    <img src="<?php echo esc_url( $event['thumbnail'] ); ?>"
                                         class="w-100 h-100" loading="lazy"
                                         style="object-fit:cover;transition:transform 0.5s ease;"
                                         alt="<?php echo esc_attr( $event['title'] ); ?>">
                                <?php else : ?>
                                    <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-calendar-alt text-muted fa-3x opacity-25"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge <?php echo esc_attr( $event['status_bg'] ); ?> position-absolute shadow-sm"
                                      style="top:15px;right:15px;border-radius:50px;padding:8px 15px;font-weight:800;font-size:0.75rem;">
                                    <?php echo esc_html( $event['status'] ); ?>
                                </span>
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="event-meta mb-3 d-flex justify-content-between align-items-center">
                                    <span class="text-primary fw-bold small">
                                        <i class="far fa-calendar-alt me-1"></i>
                                        <?php echo $event['start_date'] ? date_i18n( 'd M Y', strtotime( $event['start_date'] ) ) : '—'; ?>
                                    </span>
                                </div>
                                <h3 class="h5 fw-bold mb-3"><?php echo esc_html( $event['title'] ); ?></h3>
                                <?php if ( $event['location'] ) : ?>
                                    <span class="text-muted small d-block mb-3 fw-bold">
                                        <i class="fas fa-map-marker-alt text-primary me-2"></i><?php echo esc_html( $event['location'] ); ?>
                                    </span>
                                <?php endif; ?>
                                <div class="text-muted small flex-grow-1 mb-4"><?php echo esc_html( $event['excerpt'] ); ?></div>
                                <div class="mt-auto pt-3 border-top">
                                    <button type="button" class="btn w-100 py-3 shadow-sm text-white fw-bold"
                                            style="background:var(--primary);border-radius:16px;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#eventModal-<?php echo esc_attr( $event['id'] ); ?>">
                                        LIHAT DETAIL &amp; DAFTAR
                                    </button>
                                </div>
                            </div>

                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Empty state -->
            <div id="event-no-results" class="text-center py-5 mt-4" style="display:none;">
                <div class="bento-card bg-white shadow-sm d-inline-block px-5 py-5" style="border-radius:28px;max-width:480px;">
                    <div class="mb-3 text-muted" style="font-size:4rem;opacity:0.15;"><i class="fas fa-search"></i></div>
                    <h4 class="fw-bold mb-2">Tidak Ada Event Ditemukan</h4>
                    <p class="text-muted mb-4">Coba ubah kata kunci atau pilihan filter Anda.</p>
                    <button id="no-results-reset" class="btn btn--primary">
                        <i class="fas fa-undo me-2"></i> Reset Filter
                    </button>
                </div>
            </div>

        <?php else : ?>
            <div class="text-center py-5 bento-card bg-white shadow-sm" style="border-radius:28px;">
                <div class="mb-4 text-muted" style="font-size:5rem;opacity:0.15;"><i class="far fa-calendar-times"></i></div>
                <h3 class="fw-bold">Belum Ada Agenda</h3>
                <p class="text-muted">Pantau terus halaman ini atau media sosial kami untuk update kelas kopi berikutnya!</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php
/* =====================================================================
 * 5. MODALS (tidak berubah dari versi sebelumnya)
 * ===================================================================== */
if ( ! empty( $events_data ) ) :
    foreach ( $events_data as $event ) :
?>
    <div class="modal fade" id="eventModal-<?php echo esc_attr( $event['id'] ); ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content shadow-lg" style="border-radius:28px;border:none;background:#f8f9fa;">
                <div class="modal-header border-0 pb-0 px-4 pt-4 position-absolute w-100" style="z-index:10;">
                    <button type="button" class="btn-close bg-white shadow-sm rounded-circle p-2 ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0">
                        <div class="col-lg-7 p-4 p-md-5 bg-white">
                            <?php if ( $event['thumbnail'] ) : ?>
                                <img src="<?php echo esc_url( $event['thumbnail'] ); ?>" class="w-100 rounded-4 mb-4"
                                     style="height:300px;object-fit:cover;" alt="<?php echo esc_attr( $event['title'] ); ?>">
                            <?php endif; ?>
                            <div class="d-flex gap-2 mb-3">
                                <span class="badge bg-primary rounded-pill px-3 py-2 fw-bold">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?php echo $event['start_date'] ? date_i18n( 'd M Y', strtotime( $event['start_date'] ) ) : '—'; ?>
                                </span>
                                <span class="badge <?php echo esc_attr( $event['status_bg'] ); ?> rounded-pill px-3 py-2 fw-bold">
                                    <?php echo esc_html( $event['status'] ); ?>
                                </span>
                            </div>
                            <h2 class="fw-bold mb-4"><?php echo esc_html( $event['title'] ); ?></h2>
                            <div class="d-flex flex-wrap gap-4 p-3 mb-4 rounded-4" style="background:#f8f9fa;border:1px solid #eee;">
                                <?php if ( $event['organizer'] ) : ?>
                                    <div>
                                        <small class="text-muted d-block mb-1">Penyelenggara</small>
                                        <strong class="small"><i class="fas fa-user-tie text-primary me-2"></i><?php echo esc_html( $event['organizer'] ); ?></strong>
                                    </div>
                                <?php endif; ?>
                                <?php if ( $event['location'] ) : ?>
                                    <div>
                                        <small class="text-muted d-block mb-1">Lokasi</small>
                                        <strong class="small"><i class="fas fa-map-marker-alt text-primary me-2"></i><?php echo esc_html( $event['location'] ); ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted lh-lg mb-4"><?php echo $event['content']; // phpcs:ignore ?></div>
                        </div>
                        <div class="col-lg-5 p-4 p-md-5" style="background:#fafafa;border-left:1px solid #eee;">
                            <h4 class="fw-bold mb-3">Pendaftaran</h4>
                            <p class="small text-muted mb-4">Lengkapi data diri Anda untuk mengikuti event ini.</p>
                            <?php if ( $event['shortcode'] ) : ?>
                                <div class="plugin-shortcode-wrapper"><?php echo do_shortcode( $event['shortcode'] ); ?></div>
                            <?php else : ?>
                                <div class="bento-card bg-white p-4 shadow-sm border-0" style="border-radius:20px;">
                                    <form class="form-event-registration">
                                        <input type="hidden" name="action"   value="awor_book_event">
                                        <input type="hidden" name="nonce"    value="<?php echo wp_create_nonce( 'awor_nonce' ); ?>">
                                        <input type="hidden" name="event_id" value="<?php echo esc_attr( $event['id'] ); ?>">
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Nama Lengkap</label>
                                            <input type="text" name="nama_peserta" class="form-control bg-light border-0 p-3 rounded-4" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-3">
                                                <label class="form-label small fw-bold">Email</label>
                                                <input type="email" name="email_peserta" class="form-control bg-light border-0 p-3 rounded-4" required>
                                            </div>
                                            <div class="col-6 mb-3">
                                                <label class="form-label small fw-bold">WhatsApp</label>
                                                <input type="tel" name="wa_peserta" class="form-control bg-light border-0 p-3 rounded-4" required>
                                            </div>
                                        </div>
                                        <?php
                                        if ( $event['woo_id'] && class_exists( 'WooCommerce' ) ) :
                                            $product = wc_get_product( $event['woo_id'] );
                                            if ( $product && $product->is_type( 'variable' ) ) :
                                                $variations = $product->get_available_variations();
                                        ?>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold text-primary">Pilih Paket Event</label>
                                                    <select name="variation_id" class="form-select border-primary p-3 rounded-4 fw-bold" required>
                                                        <option value="">-- Pilih Paket / Harga --</option>
                                                        <?php foreach ( $variations as $var ) : ?>
                                                            <option value="<?php echo esc_attr( $var['variation_id'] ); ?>">
                                                                <?php echo esc_html( implode( ' - ', $var['attributes'] ) ); ?>
                                                                (<?php echo strip_tags( wc_price( $var['display_price'] ) ); ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                        <?php
                                            endif;
                                        endif;
                                        ?>
                                        <div class="mb-4">
                                            <label class="form-label small fw-bold">Alamat Lengkap</label>
                                            <textarea name="alamat_peserta" class="form-control bg-light border-0 p-3 rounded-4" rows="2"></textarea>
                                        </div>
                                        <button type="submit" class="btn-submit-event btn w-100 py-3 text-white fw-bold shadow"
                                                style="background:var(--primary);border-radius:16px;">
                                            <?php echo esc_html( $event['btn_text'] ); ?>
                                        </button>
                                        <div class="event-msg-response mt-3 text-center fw-bold small"></div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php
    endforeach;
endif;
?>

<script>
(function () {
    'use strict';
    var g = function (id) { return document.getElementById(id); };

    var searchInput    = g('event-search');
    var monthSelect    = g('filter-month');
    var statusSelect   = g('filter-status');
    var locationSelect = g('filter-location');
    var resetBtn       = g('filter-reset');
    var countEl        = g('event-count');
    var noResults      = g('event-no-results');
    var noResultsReset = g('no-results-reset');
    var cards          = document.querySelectorAll('.event-card-item');
    var drawerSearch   = g('drawer-search');
    var drawerMonth    = g('drawer-month');
    var drawerLocation = g('drawer-location');
    var drawerReset    = g('drawer-reset');
    var drawerApply    = g('drawer-apply');
    var mobileToggle   = g('filter-mobile-toggle');
    var drawer         = g('event-filter-drawer');
    var overlay        = g('filter-overlay');
    var drawerClose    = g('filter-drawer-close');
    var filterBadge    = g('filter-active-badge');
    var pillBtns       = document.querySelectorAll('.event-pill-btn');

    var state = { q: '', month: '', status: '', location: '' };

    function applyFilters() {
        var visible = 0;
        cards.forEach(function (card) {
            var title    = card.dataset.title    || '';
            var month    = card.dataset.month    || '';
            var paid     = card.dataset.paid     || '';
            var location = card.dataset.location || '';
            var ok =
                ( !state.q        || title.includes(state.q)        || location.includes(state.q) ) &&
                ( !state.month    || month    === state.month    ) &&
                ( !state.status   || paid     === state.status   ) &&
                ( !state.location || location.includes(state.location) );
            card.classList.toggle('is-hidden', !ok);
            if (ok) visible++;
        });
        if (countEl)   countEl.textContent = visible;
        if (noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
        var hasFilter = !!(state.q || state.month || state.status || state.location);
        if (resetBtn)    resetBtn.style.display    = hasFilter ? 'inline-flex' : 'none';
        if (drawerReset) drawerReset.style.display = hasFilter ? 'block'       : 'none';
        var n = [state.q, state.month, state.status, state.location].filter(Boolean).length;
        if (filterBadge) { filterBadge.textContent = n; filterBadge.style.display = n > 0 ? 'inline-flex' : 'none'; }
    }

    function readDesktop() {
        if (searchInput)    state.q        = searchInput.value.toLowerCase().trim();
        if (monthSelect)    state.month    = monthSelect.value;
        if (statusSelect)   state.status   = statusSelect.value;
        if (locationSelect) state.location = locationSelect.value.toLowerCase().trim();
    }
    function readDrawer() {
        if (drawerSearch)   state.q        = drawerSearch.value.toLowerCase().trim();
        if (drawerMonth)    state.month    = drawerMonth.value;
        if (drawerLocation) state.location = drawerLocation.value.toLowerCase().trim();
    }
    function mirrorToDrawer() {
        if (drawerSearch   && searchInput)    drawerSearch.value   = searchInput.value;
        if (drawerMonth    && monthSelect)    drawerMonth.value    = monthSelect.value;
        if (drawerLocation && locationSelect) drawerLocation.value = locationSelect.value;
        pillBtns.forEach(function (b) { b.classList.toggle('active', b.dataset.status === state.status); });
    }
    function mirrorToDesktop() {
        if (searchInput    && drawerSearch)   searchInput.value    = drawerSearch.value;
        if (monthSelect    && drawerMonth)    monthSelect.value    = drawerMonth.value;
        if (locationSelect && drawerLocation) locationSelect.value = drawerLocation.value;
        if (statusSelect)   statusSelect.value = state.status;
    }
    function doReset() {
        state = { q: '', month: '', status: '', location: '' };
        [searchInput, monthSelect, statusSelect, locationSelect, drawerSearch, drawerMonth, drawerLocation]
            .forEach(function (el) { if (el) el.value = ''; });
        pillBtns.forEach(function (b) { b.classList.toggle('active', b.dataset.status === ''); });
        applyFilters();
    }

    function on(el, ev, fn) { if (el) el.addEventListener(ev, fn); }

    on(searchInput,    'input',  function () { readDesktop(); applyFilters(); mirrorToDrawer(); });
    on(monthSelect,    'change', function () { readDesktop(); applyFilters(); mirrorToDrawer(); });
    on(statusSelect,   'change', function () { readDesktop(); applyFilters(); mirrorToDrawer(); });
    on(locationSelect, 'change', function () { readDesktop(); applyFilters(); mirrorToDrawer(); });
    on(resetBtn,       'click',  doReset);
    on(noResultsReset, 'click',  doReset);

    pillBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            pillBtns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            state.status = btn.dataset.status;
            if (statusSelect) statusSelect.value = state.status;
            applyFilters();
        });
    });

    on(drawerSearch,   'input',  function () { readDrawer(); applyFilters(); });
    on(drawerMonth,    'change', function () { readDrawer(); applyFilters(); });
    on(drawerLocation, 'change', function () { readDrawer(); applyFilters(); });
    on(drawerReset,    'click',  doReset);

    function openDrawer()  {
        mirrorToDrawer();
        drawer.classList.add('is-open'); overlay.classList.add('is-visible');
        drawer.setAttribute('aria-hidden','false'); mobileToggle.setAttribute('aria-expanded','true');
        document.body.classList.add('filter-drawer-open');
    }
    function closeDrawer() {
        mirrorToDesktop();
        drawer.classList.remove('is-open'); overlay.classList.remove('is-visible');
        drawer.setAttribute('aria-hidden','true'); mobileToggle.setAttribute('aria-expanded','false');
        document.body.classList.remove('filter-drawer-open');
    }

    on(mobileToggle, 'click', openDrawer);
    on(drawerClose,  'click', closeDrawer);
    on(overlay,      'click', closeDrawer);
    on(drawerApply,  'click', closeDrawer);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) closeDrawer();
    });

    /* AJAX form submission */
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('.form-event-registration');
        if (!form) return;
        e.preventDefault();
        var btn = form.querySelector('.btn-submit-event');
        var msgBox = form.querySelector('.event-msg-response');
        var origText = btn.textContent.trim();
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> MEMPROSES...';
        btn.disabled = true;
        msgBox.innerHTML = '';
        msgBox.className = 'event-msg-response mt-3 text-center fw-bold small';
        var body = new URLSearchParams(new FormData(form)).toString();
        fetch(typeof awor_ajax !== 'undefined' ? awor_ajax.ajax_url : '/wp-admin/admin-ajax.php', {
            method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body
        })
        .then(function (r) { return r.json(); })
        .then(function (response) {
            if (response.success) {
                if (response.data && response.data.redirect) {
                    window.location.href = response.data.redirect;
                } else {
                    msgBox.classList.add('text-success');
                    msgBox.innerHTML = (response.data && response.data.message) ? response.data.message : 'Pendaftaran berhasil!';
                    form.reset();
                    setTimeout(function () {
                        var modal = form.closest('.modal');
                        if (modal && typeof bootstrap !== 'undefined') {
                            var bsModal = bootstrap.Modal.getInstance(modal);
                            if (bsModal) bsModal.hide();
                        }
                        msgBox.innerHTML = ''; msgBox.className = 'event-msg-response mt-3 text-center fw-bold small';
                    }, 3000);
                }
            } else {
                msgBox.classList.add('text-danger');
                msgBox.innerHTML = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        })
        .catch(function () { msgBox.classList.add('text-danger'); msgBox.innerHTML = 'Gagal terhubung ke server.'; })
        .finally(function () { btn.innerHTML = origText; btn.disabled = false; });
    });

})();
</script>

<?php get_footer(); ?>
