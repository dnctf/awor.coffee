<?php
/**
 * Template untuk menampilkan halaman 404 (Not Found).
 * FIX: Menghapus ketergantungan pada ACF (get_field) → pakai get_post_meta.
 * Fallback ke teks default agar tidak pernah blank.
 *
 * @package AworCoffeeTheme
 */

$settings_page_id = 65;

// FIX: get_field() diganti get_post_meta() agar tidak Fatal Error jika ACF tidak aktif
$bg_image_url = get_post_meta( $settings_page_id, '404_background_image', true );
$heading      = get_post_meta( $settings_page_id, '404_main_heading', true ) ?: '404';
$subtext      = get_post_meta( $settings_page_id, '404_sub_text', true ) ?: 'Maaf, halaman yang Anda cari tidak dapat ditemukan.';
$button_text  = get_post_meta( $settings_page_id, '404_button_text', true ) ?: 'Kembali ke Beranda';

// Fallback jika ACF memang aktif — gunakan get_field sebagai prioritas utama
if ( function_exists( 'get_field' ) ) {
    $bg_image_url = get_field( '404_background_image', $settings_page_id ) ?: $bg_image_url;
    $heading      = get_field( '404_main_heading', $settings_page_id ) ?: $heading;
    $subtext      = get_field( '404_sub_text', $settings_page_id ) ?: $subtext;
    $button_text  = get_field( '404_button_text', $settings_page_id ) ?: $button_text;
}

get_header();
?>

<div class="site-main">
    <div class="not-found-container" style="
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        text-align: center;
        <?php echo $bg_image_url ? 'background-image: url(\'' . esc_url( $bg_image_url ) . '\'); background-size: cover; background-position: center;' : 'background-color: var(--light-grey);'; ?>
    ">
        <?php if ( $bg_image_url ) : ?>
            <div class="not-found-overlay" style="position:absolute;inset:0;background:rgba(0,0,0,0.5);"></div>
        <?php endif; ?>

        <div class="not-found-content" style="position:relative;z-index:2;padding:2rem;">
            <h1 class="not-found-heading" style="font-size:8rem;font-weight:900;line-height:1;color:<?php echo $bg_image_url ? '#fff' : 'var(--primary)'; ?>;">
                <?php echo esc_html( $heading ); ?>
            </h1>
            <p class="not-found-subtext" style="font-size:1.2rem;margin-bottom:2rem;color:<?php echo $bg_image_url ? 'rgba(255,255,255,0.85)' : 'var(--medium-grey)'; ?>;">
                <?php echo esc_html( $subtext ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--primary" style="padding:1rem 2.5rem;font-size:1rem;">
                <?php echo esc_html( $button_text ); ?>
            </a>
        </div>
    </div>
</div>

<?php get_footer();
