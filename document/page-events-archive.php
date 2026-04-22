<?php
/**
 * Template Name: Awor Event Archive Page
 * Description: Template khusus untuk halaman utama / katalog event Awor Coffee
 * * Cara Penggunaan:
 * 1. Simpan file ini di dalam folder theme WordPress Anda.
 * 2. Masuk ke wp-admin, buka Page "Awor Caffeinated Connection".
 * 3. Di panel sebelah kanan (Page Attributes / Template), ubah dari 'Default Template' menjadi 'Awor Event Archive Page'.
 */

get_header(); 
?>

<style>
    /* =========================================================
       AWOR COFFEE: EVENT ARCHIVE STYLE (Monokrom, Modern & Fixed Grid)
       ========================================================= */
    :root {
        --awor-black: #111111;
        --awor-dark: #333333;
        --awor-gray: #f9f9f9;
        --awor-border: #eaeaea;
        --awor-radius: 12px; /* Menggunakan sedikit radius agar lebih modern */
    }

    .awor-event-archive-wrapper {
        max-width: 1200px;
        margin: 0 auto;
        padding: 60px 20px;
        background-color: #ffffff;
    }

    /* --- HEADER --- */
    .awor-archive-header {
        text-align: center;
        margin-bottom: 50px;
    }

    .awor-archive-title {
        font-family: 'Playfair Display', serif;
        font-size: 2.8rem;
        font-weight: 800;
        color: var(--awor-black);
        border-bottom: 3px solid var(--awor-black);
        display: inline-block;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }

    /* --- OVERRIDE MAGE EVENTPRESS: NAVIGASI & FILTER --- */
    .mep-filter-nav ul {
        display: flex !important;
        justify-content: center !important;
        flex-wrap: wrap;
        gap: 15px !important;
        margin-bottom: 40px !important;
        padding: 0;
    }
    
    .mep-filter-nav ul li a {
        background-color: transparent !important;
        color: var(--awor-black) !important;
        border: 1px solid var(--awor-border) !important;
        border-radius: 30px !important; /* Pill style */
        padding: 8px 25px !important;
        font-size: 0.9rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        transition: all 0.3s ease;
    }
    
    .mep-filter-nav ul li a.active,
    .mep-filter-nav ul li a:hover {
        background-color: var(--awor-black) !important;
        color: #ffffff !important;
        border-color: var(--awor-black) !important;
    }

    .mep-search-filter-wrap {
        background: var(--awor-gray) !important;
        padding: 20px !important;
        border: 1px solid var(--awor-border) !important;
        border-radius: var(--awor-radius) !important;
        margin-bottom: 40px !important;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .mep-search-filter-wrap input,
    .mep-search-filter-wrap select {
        border: 1px solid #cccccc !important;
        border-radius: 8px !important;
        padding: 12px 15px !important;
        font-family: inherit !important;
        color: var(--awor-dark);
        flex: 1;
        min-width: 200px;
    }

    .mep-search-filter-wrap input:focus,
    .mep-search-filter-wrap select:focus {
        border-color: var(--awor-black) !important;
        outline: none;
    }

    /* --- OVERRIDE MAGE EVENTPRESS: GRID & CARD FIX --- */
    
    /* 1. Perbaikan Grid & Mencegah Terpotong */
    .awor-archive-content .mep-events-wrapper,
    .awor-archive-content .mep-event-grid-wrap {
        display: grid !important;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)) !important;
        gap: 30px !important;
        padding: 10px 0 40px 0 !important;
        overflow: visible !important; 
    }

    /* 2. Styling Kartu Event */
    .mep-event-grid-item,
    .mep-event-item {
        background: #ffffff !important;
        border: 1px solid var(--awor-border) !important;
        border-radius: var(--awor-radius) !important;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03) !important;
        transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease !important;
        display: flex !important;
        flex-direction: column !important;
        height: 100% !important; /* Tinggi seragam */
        margin: 0 !important; 
        overflow: hidden !important;
        position: relative;
    }

    .mep-event-grid-item:hover,
    .mep-event-item:hover {
        border-color: var(--awor-black) !important;
        transform: translateY(-5px) !important;
        box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important;
    }

    /* 3. Area Gambar (Thumbnail) Fix */
    .mep-event-image,
    .mep-thumbnail-wrapper {
        position: relative !important;
        width: 100% !important;
        height: 240px !important; /* Fixed height agar rapi */
        background-color: var(--awor-gray) !important;
        border-bottom: 1px solid var(--awor-border) !important;
    }

    .mep-event-image img,
    .mep-thumbnail-wrapper img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 0 !important; 
    }

    /* Menyamarkan teks "IMAGE" abu-abu bawaan jika kosong */
    .mep-event-image svg,
    .mep-thumbnail-wrapper svg {
        opacity: 0.1 !important;
        width: 60px !important;
        height: 60px !important;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

    /* 4. Badge Tanggal */
    .mep-event-date-badge,
    .mep-date-box {
        position: absolute !important;
        top: 15px !important;
        left: 15px !important;
        background: var(--awor-black) !important;
        color: #ffffff !important;
        padding: 10px 15px !important;
        border-radius: 8px !important;
        text-align: center !important;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15) !important;
        z-index: 2;
    }

    .mep-event-date-badge .mep-date,
    .mep-date-box .date {
        font-weight: 800 !important;
        font-size: 1.4rem !important;
        display: block !important;
        line-height: 1 !important;
        margin-bottom: 2px !important;
    }

    .mep-event-date-badge .mep-month,
    .mep-date-box .month {
        font-size: 0.75rem !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
        font-weight: 600 !important;
        color: #cccccc !important;
    }

    /* 5. Konten & Tipografi */
    .mep-event-content,
    .mep-content-wrapper {
        padding: 25px !important;
        display: flex !important;
        flex-direction: column !important;
        flex-grow: 1 !important;
    }

    .mep-event-content h3.mep-event-title,
    .mep-event-title a,
    .mep-title a {
        font-family: 'Playfair Display', serif !important;
        font-size: 1.5rem !important;
        font-weight: 700 !important;
        line-height: 1.3 !important;
        margin-bottom: 15px !important;
        color: var(--awor-black) !important;
        text-decoration: none !important;
        display: block;
    }

    /* Info Lokasi & Waktu di bawah judul */
    .mep-event-meta,
    .mep-meta-info {
        font-size: 0.85rem !important;
        color: #666666 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        margin-top: auto !important; /* Mendorong ke bawah */
        border-top: 1px dashed var(--awor-border);
        padding-top: 15px;
    }

    .mep-event-meta span,
    .mep-meta-info div {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
    }

    .mep-event-meta i,
    .mep-meta-info i {
        color: var(--awor-black) !important;
        width: 16px !important;
        text-align: center;
    }
</style>

<main class="awor-event-archive-wrapper">
    <header class="awor-archive-header">
        <h1 class="awor-archive-title">Awor Caffeinated Connection</h1>
        <p style="color: #666; font-size: 1.1rem;">Eksplorasi kelas, <em>workshop</em>, dan agenda komunitas seputar dunia kopi.</p>
    </header>

    <div class="awor-archive-content">
        <?php
        /**
         * Memanggil EventPress langsung dari PHP.
         * column='3' membagi grid menjadi 3 kolom.
         * show='12' membatasi 12 event per halaman sebelum pagination muncul.
         */
        echo do_shortcode("[event-list style='grid' column='3' show='12' pagination='yes' search-filter='yes' cat-filter='yes']");
        ?>
    </div>
</main>

<?php 
get_footer(); 
?>