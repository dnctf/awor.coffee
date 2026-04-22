<?php
/**
 * Template Name: Legal / Terms & Conditions
 * Deskripsi: Template khusus untuk halaman kebijakan privasi, syarat & ketentuan.
 * Terintegrasi langsung dengan input dari Dashboard Marketing.
 *
 * @package AworCoffeeTheme
 */

get_header();

// Menarik data yang diinput dari Dashboard Marketing
$legal_content = get_option('awor_legal_terms', '<p style="text-align:center; color:#888;">Syarat dan Ketentuan belum diatur. Silakan isi melalui menu Halaman Legal di Dashboard Marketing.</p>');
?>

<style>
    /* STYLING KHUSUS HALAMAN LEGAL/DOKUMEN */
    .legal-hero {
        background-color: var(--primary);
        padding: 60px 20px;
        text-align: center;
        border-bottom: 5px solid var(--accent);
        position: relative;
    }
    .legal-hero::after {
        content: '';
        position: absolute;
        bottom: -20px;
        left: 50%;
        transform: translateX(-50%);
        border-width: 20px 20px 0;
        border-style: solid;
        border-color: var(--primary) transparent transparent transparent;
    }
    .legal-hero h1 {
        margin: 0;
        font-size: 2.5rem;
        color: #ffffff;
        font-weight: 800;
        letter-spacing: 1px;
    }
    .legal-hero p {
        color: rgba(255,255,255,0.7);
        margin-top: 10px;
        font-size: 0.95rem;
    }
    .legal-content-wrapper {
        background-color: var(--bg-light);
        padding: 60px 20px;
    }
    .legal-container {
        max-width: 800px;
        margin: 0 auto;
        background: #ffffff;
        padding: 50px 60px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        color: #4b5563;
        line-height: 1.8;
        font-size: 1.05rem;
    }
    .legal-container h1, .legal-container h2, .legal-container h3, .legal-container h4 {
        color: var(--primary);
        margin-top: 40px;
        margin-bottom: 15px;
        font-weight: 700;
    }
    .legal-container h2 { font-size: 1.6rem; border-bottom: 1px solid #eee; padding-bottom: 10px; }
    .legal-container h3 { font-size: 1.3rem; }
    .legal-container p { margin-bottom: 20px; }
    .legal-container ul, .legal-container ol { margin-bottom: 20px; padding-left: 20px; }
    .legal-container li { margin-bottom: 10px; }
    .legal-container a { color: var(--accent); text-decoration: none; font-weight: 600; transition: 0.2s; }
    .legal-container a:hover { color: var(--primary); text-decoration: underline; }
    .legal-container strong { color: var(--primary); }
    
    @media (max-width: 768px) {
        .legal-container { padding: 30px 25px; font-size: 1rem; }
        .legal-hero { padding: 50px 20px; }
        .legal-hero h1 { font-size: 2rem; }
    }
</style>

<div class="legal-hero">
    <h1>Syarat & Ketentuan</h1>
    <p><i class="far fa-clock"></i> Berlaku mulai: <?php echo date_i18n('F Y'); ?></p>
</div>

<div class="legal-content-wrapper">
    <div class="legal-container">
        <?php 
        // Render konten dari Dashboard
        echo wpautop(do_shortcode($legal_content)); 
        ?>
    </div>
</div>

<?php get_footer(); ?>