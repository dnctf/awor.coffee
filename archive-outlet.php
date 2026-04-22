<?php
/**
 * The template for displaying Outlet Archives (Bento Edition)
 * - FIX: Menyamakan meta_key dengan functions.php (alamat_outlet, nomor_outlet, link_gmaps)
 * - FIX: Menambahkan "Empty State / Placeholder" agar tinggi card tetap seragam meski data kosong.
 * - FIX: Layout Flexbox diperbaiki (flex-shrink-0) agar tombol tidak terdorong/tertutup.
 * - NEW: Filter Provinsi Otomatis (Membaca dari teks alamat yang terinput).
 * - NEW: Ditambahkan Preloader Logo & Efek Transisi Mulus.
 */
get_header(); 

// Mengambil Logo Tema untuk Preloader
$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_preloader = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : 'http://54.255.172.22/wp-content/uploads/2026/04/Picsart_26-04-10_08-13-12-838-1-scaled.png';

// Mapping Kata Kunci Provinsi (Untuk membaca teks bebas dari user)
$prov_mapping = [
    'Yogyakarta' => 'Yogyakarta', 'Jogja' => 'Yogyakarta', 'DIY' => 'Yogyakarta', 'D.I. Yogyakarta' => 'Yogyakarta', 'Sleman' => 'Yogyakarta', 'Bantul' => 'Yogyakarta',
    'Jawa Tengah' => 'Jawa Tengah', 'Jateng' => 'Jawa Tengah', 'Semarang' => 'Jawa Tengah', 'Magelang' => 'Jawa Tengah', 'Solo' => 'Jawa Tengah', 'Tulungagung' => 'Jawa Timur', // Info: Seringkali kota spesifik juga bisa di map
    'Jawa Timur' => 'Jawa Timur', 'Jatim' => 'Jawa Timur', 'Surabaya' => 'Jawa Timur', 'Malang' => 'Jawa Timur',
    'Jawa Barat' => 'Jawa Barat', 'Jabar' => 'Jawa Barat', 'Bandung' => 'Jawa Barat', 'Bogor' => 'Jawa Barat',
    'Jakarta' => 'DKI Jakarta', 'DKI' => 'DKI Jakarta',
    'Banten' => 'Banten', 'Tangerang' => 'Banten',
    'Bali' => 'Bali', 'Denpasar' => 'Bali',
    'Lampung' => 'Lampung'
];
?>

<style>
/* PRELOADER STYLES */
#awor-page-preloader {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    background: #ffffff; z-index: 999999;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    transition: opacity 0.5s ease-out, visibility 0.5s ease-out;
}
#awor-page-preloader.fade-out {
    opacity: 0; visibility: hidden;
}
.awor-loader-logo {
    width: 100px; height: auto;
    animation: pulseLogo 1.5s infinite alternate;
}
.awor-loader-text {
    margin-top: 20px; font-family: 'Quicksand', sans-serif;
    font-weight: 700; color: #2a2a2a; letter-spacing: 1px;
    font-size: 0.9rem; text-transform: uppercase;
}

@keyframes pulseLogo {
    0% { transform: scale(0.9); opacity: 0.7; }
    100% { transform: scale(1.1); opacity: 1; }
}

/* CSS KHUSUS OUTLET ARCHIVE */
.outlet-archive-container {
    min-height: 100vh;
}
.bento-card {
    border-radius: 24px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.bento-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.08) !important;
}
.outlet-image-wrapper {
    position: relative;
    overflow: hidden;
}
.outlet-image-wrapper::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; width: 100%; height: 50%;
    background: linear-gradient(to top, rgba(255,255,255,1), transparent);
}
.modal.fade .modal-dialog {
    transform: scale(0.95);
    transition: transform 0.3s ease-out;
}
.modal.show .modal-dialog {
    transform: scale(1);
}

/* Animasi untuk Filter */
.outlet-item {
    transition: opacity 0.4s ease, transform 0.4s ease;
}
.outlet-filters .btn {
    border-width: 2px;
    transition: all 0.3s ease;
}
.outlet-filters .btn.active {
    background-color: #2a2a2a;
    color: #fff;
    border-color: #2a2a2a;
}
</style>

<div id="awor-page-preloader">
    <img src="<?php echo esc_url($logo_preloader); ?>" alt="Awor Coffee" class="awor-loader-logo">
    <div class="awor-loader-text">Memuat Lokasi...</div>
</div>

<div class="outlet-archive-container py-5 bg-light" style="display:none;" id="mainOutletContent">
    <div class="container">
        
        <header class="archive-header mb-5 text-center">
            <h1 class="fw-bold display-4 mb-3">Our Outlets</h1>
            <p class="text-muted mx-auto" style="max-width: 600px;">Temukan suasana kopi terbaik kami di berbagai lokasi pilihan di Yogyakarta dan sekitarnya.</p>
        </header>

        <?php 
        // 1. BUFFERING & EXTRACTION DATA PROVINSI
        ob_start();
        $found_provinces = [];

        if ( have_posts() ) : while ( have_posts() ) : the_post(); 
            $address   = get_post_meta(get_the_ID(), 'alamat_outlet', true);
            $phone     = get_post_meta(get_the_ID(), 'nomor_outlet', true);
            $maps_link = get_post_meta(get_the_ID(), 'link_gmaps', true);
            $thumbnail = get_the_post_thumbnail_url(get_the_ID(), 'awor-medium');
            $excerpt   = get_the_excerpt(); 

            // Cek Provinsi dari Alamat
            $outlet_prov = 'Lainnya';
            if ($address) {
                foreach ($prov_mapping as $keyword => $prov_name) {
                    if (stripos($address, $keyword) !== false) {
                        $outlet_prov = $prov_name;
                        break;
                    }
                }
            }
            $found_provinces[$outlet_prov] = true;
        ?>
            <div class="col-md-6 col-lg-4 outlet-item" data-province="<?php echo esc_attr($outlet_prov); ?>">
                <div class="bento-card h-100 p-0 overflow-hidden shadow-sm border-0 bg-white d-flex flex-column">
                    
                    <div class="outlet-image-wrapper flex-shrink-0">
                        <?php if ($thumbnail) : ?>
                            <img src="<?php echo esc_url($thumbnail); ?>" class="w-100" style="height: 220px; object-fit: cover;" alt="<?php the_title_attribute(); ?>">
                        <?php else : ?>
                            <div class="w-100 d-flex align-items-center justify-content-center" style="height: 220px; background: #f1f5f9; color: #cbd5e1;">
                                <i class="fas fa-store" style="font-size: 4rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <h3 class="fw-bold h5 mb-2"><?php the_title(); ?></h3>
                        
                        <p class="text-muted small mb-4 flex-grow-1">
                            <?php if ($address) : ?>
                                <i class="fas fa-map-marker-alt me-2 text-primary"></i> <?php echo esc_html($address); ?>
                            <?php else : ?>
                                <i class="fas fa-info-circle me-2 text-warning"></i> <span class="fst-italic">Detail alamat sedang dalam pembaruan.</span>
                            <?php endif; ?>
                        </p>

                        <div class="outlet-actions d-grid gap-2 mt-auto flex-shrink-0">
                            <?php if ($phone) : ?>
                                <a href="https://wa.me/<?php echo esc_attr(preg_replace('/[^+0-9]/', '', $phone)); ?>" 
                                   class="btn btn-dark btn-sm rounded-pill py-2 fw-bold" target="_blank" style="background-color:#2a2a2a; border:none;">
                                    <i class="fab fa-whatsapp me-2"></i> Hubungi Outlet
                                </a>
                            <?php else : ?>
                                <button class="btn btn-light btn-sm rounded-pill py-2 fw-bold text-muted" disabled style="background-color:#f8f9fa; border:1px solid #ddd;">
                                    <i class="fab fa-whatsapp me-2"></i> WA Belum Tersedia
                                </button>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-outline-dark btn-sm rounded-pill py-2 fw-bold" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#outletDetailModal"
                                    data-title="<?php echo esc_attr(get_the_title()); ?>"
                                    data-address="<?php echo esc_attr($address); ?>"
                                    data-excerpt="<?php echo esc_attr($excerpt); ?>"
                                    data-maps="<?php echo esc_url($maps_link); ?>">
                                Detail Lokasi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; endif; 
        
        $cards_html = ob_get_clean(); 
        // 1. END BUFFERING
        
        // 2. RENDER TOMBOL FILTER PROVINSI JIKA ADA
        if ( !empty($found_provinces) ) {
            $provinces = array_keys($found_provinces);
            sort($provinces); // Urutkan sesuai abjad
            
            echo '<div class="outlet-filters text-center mb-5 d-flex flex-wrap justify-content-center gap-2">';
            echo '<button class="btn btn-dark rounded-pill fw-bold filter-btn active" data-filter="all">Semua Lokasi</button>';
            
            foreach ($provinces as $prov) {
                echo '<button class="btn btn-outline-dark rounded-pill fw-bold filter-btn" data-filter="' . esc_attr($prov) . '">' . esc_html($prov) . '</button>';
            }
            echo '</div>';
        }
        ?>

        <div class="row g-4" id="outletGrid">
            <?php echo $cards_html; ?>
        </div>

    </div>
</div>

<div class="modal fade" id="outletDetailModal" tabindex="-1" aria-labelledby="outletDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 28px; overflow: hidden;">
            
            <div class="modal-header border-0 bg-light px-4 pt-4 pb-3">
                <h5 class="modal-title fw-bold fs-4" id="modalOutletTitle">Nama Outlet</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="background-color: #e9ecef; border-radius: 50%; padding: 12px;"></button>
            </div>
            
            <div class="modal-body px-4 pb-4">
                <p id="modalOutletExcerpt" class="text-muted mb-4 lh-lg"></p>
                
                <div class="d-flex align-items-start mb-3 bg-light p-3 rounded-4 border">
                    <i class="fas fa-map-marker-alt text-primary mt-1 me-3 fs-5"></i>
                    <p id="modalOutletAddress" class="mb-0 fw-medium text-dark"></p>
                </div>
                
                <div class="rounded-4 overflow-hidden border shadow-sm" style="height: 350px; background: #f4f4f4; position: relative;">
                    <iframe id="modalOutletMaps" width="100%" height="100%" frameborder="0" style="border:0; position:absolute; inset:0;" allowfullscreen loading="lazy"></iframe>
                </div>
            </div>
            
            <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-dark rounded-pill px-4 fw-bold py-2" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="modalOutletDirectLink" target="_blank" class="btn btn-primary rounded-pill px-4 fw-bold py-2">
                    Buka di App Maps <i class="fas fa-external-link-alt ms-1"></i>
                </a>
            </div>
            
        </div>
    </div>
</div>

<script>
// Logic Menghilangkan Preloader saat halaman selesai dimuat (DOM Ready)
window.addEventListener('load', function() {
    const preloader = document.getElementById('awor-page-preloader');
    const mainContent = document.getElementById('mainOutletContent');
    
    // Beri jeda kecil agar animasi terlihat mulus (0.5 detik)
    setTimeout(function() {
        if(preloader) preloader.classList.add('fade-out');
        if(mainContent) {
            mainContent.style.display = 'block';
            // Trigger trigger refresh jika ada layout masonry/grid
            window.dispatchEvent(new Event('resize')); 
        }
    }, 500);
});

document.addEventListener('DOMContentLoaded', function () {
    
    // --- LOGIKA FILTER PROVINSI ---
    const filterBtns = document.querySelectorAll('.filter-btn');
    const outletItems = document.querySelectorAll('.outlet-item');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Ubah class Active
            filterBtns.forEach(b => {
                b.classList.remove('active', 'btn-dark');
                b.classList.add('btn-outline-dark');
            });
            this.classList.remove('btn-outline-dark');
            this.classList.add('active', 'btn-dark');

            const filterValue = this.getAttribute('data-filter');

            outletItems.forEach(item => {
                // Efek fade out sekejap
                item.style.opacity = '0';
                item.style.transform = 'scale(0.95)';
                
                setTimeout(() => {
                    if (filterValue === 'all' || item.getAttribute('data-province') === filterValue) {
                        item.style.display = ''; 
                        // Beri jeda sangat kecil agar display:block terender sebelum merubah opacity
                        setTimeout(() => {
                            item.style.opacity = '1';
                            item.style.transform = 'scale(1)';
                        }, 50);
                    } else {
                        item.style.display = 'none';
                    }
                }, 300); // 300ms sesuai durasi transisi CSS
            });
        });
    });


    // --- LOGIKA MODAL OUTLET DETAIL ---
    var outletModal = document.getElementById('outletDetailModal');
    
    if (outletModal) {
        outletModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var title   = button.getAttribute('data-title');
            var address = button.getAttribute('data-address');
            var excerpt = button.getAttribute('data-excerpt');
            var mapsUrl = button.getAttribute('data-maps');
            
            document.getElementById('modalOutletTitle').textContent = title;
            document.getElementById('modalOutletExcerpt').innerHTML = excerpt || '<em>Tidak ada deskripsi tersedia.</em>';
            document.getElementById('modalOutletAddress').textContent = address || 'Alamat belum diatur.';
            
            // GENERATOR GOOGLE MAPS EMBED
            var embedQuery = encodeURIComponent(title + ' ' + (address ? address : ''));
            var embedUrl = 'https://maps.google.com/maps?q=' + embedQuery + '&t=m&z=15&output=embed&iwloc=near';
            
            document.getElementById('modalOutletMaps').src = embedUrl;
            
            // Tombol Direct Link App Maps
            var directLink = mapsUrl ? mapsUrl : 'https://maps.google.com/maps?q=' + embedQuery;
            document.getElementById('modalOutletDirectLink').href = directLink;
        });
        
        // Membersihkan iframe saat modal ditutup agar audio/video map berhenti
        outletModal.addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalOutletMaps').src = '';
        });
    }

    // --- OPSIONAL: Logika Auto-Refresh setiap X menit jika ini adalah layar display (Kios/TV) ---
    // Uncomment baris di bawah jika halaman ini ditaruh di TV Outlet yang perlu refresh otomatis
    /*
    setTimeout(function() {
        document.getElementById('awor-page-preloader').classList.remove('fade-out'); // Munculkan preloader
        setTimeout(() => window.location.reload(), 500); // Refresh setelah animasi preloader menutupi layar
    }, 300000); // Refresh tiap 5 Menit (300.000 ms)
    */

});
</script>

<?php get_footer(); ?>