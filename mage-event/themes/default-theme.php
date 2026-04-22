<?php
	// Template Name: Default Theme
	// Settings Value :::::::::::::::::::::::::::::::::::::::;
	$event_id    = $event_id ?? 0;
	$event_infos = $event_infos ?? MPWEM_Functions::get_all_info( $event_id );
	if ( ! is_array( $event_infos ) ) {
		$event_infos = [];
	}
	$all_dates                 = array_key_exists( 'all_date', $event_infos ) ? $event_infos['all_date'] : [];
	$all_times                 = array_key_exists( 'all_time', $event_infos ) ? $event_infos['all_time'] : [];
	$upcoming_date             = array_key_exists( 'upcoming_date', $event_infos ) ? $event_infos['upcoming_date'] : '';
	$event_type                = array_key_exists( 'mep_event_type', $event_infos ) ? $event_infos['mep_event_type'] : 'offline';
	$mep_enable_recurring      = array_key_exists( 'mep_enable_recurring', $event_infos ) ? $event_infos['mep_enable_recurring'] : 'no';
	$speaker_title             = array_key_exists( 'mep_speaker_title', $event_infos ) ? $event_infos['mep_speaker_title'] : __( "Speaker", "mage-eventpress" );
	$speaker_icon              = array_key_exists( 'mep_event_speaker_icon', $event_infos ) ? $event_infos['mep_event_speaker_icon'] : '';
	$speaker_lists             = array_key_exists( 'mep_event_speakers_list', $event_infos ) ? $event_infos['mep_event_speakers_list'] : [];
	$speaker_lists             = is_array( $speaker_lists ) ? $speaker_lists : explode( ',', $speaker_lists );
	$_single_event_setting_sec = array_key_exists( 'single_event_setting_sec', $event_infos ) ? $event_infos['single_event_setting_sec'] : [];
	$single_event_setting_sec  = is_array( $_single_event_setting_sec ) && ! empty( $_single_event_setting_sec ) ? $_single_event_setting_sec : [];
	$hide_date_list            = array_key_exists( 'mep_event_hide_event_schedule_details', $single_event_setting_sec ) ? $single_event_setting_sec['mep_event_hide_event_schedule_details'] : 'no';
	$speaker_status            = array_key_exists( 'mep_enable_speaker_list', $single_event_setting_sec ) ? $single_event_setting_sec['mep_enable_speaker_list'] : 'no';
	$icon_setting_sec          = array_key_exists( 'icon_setting_sec', $event_infos ) ? $event_infos['icon_setting_sec'] : [];
	$icon_setting_sec          = empty( $icon_setting_sec ) && ! is_array( $icon_setting_sec ) ? [] : $icon_setting_sec;
	$event_location_icon       = array_key_exists( 'mep_event_location_icon', $icon_setting_sec ) ? $icon_setting_sec['mep_event_location_icon'] : 'fas fa-map-marker-alt';
	$event_organizer_icon      = array_key_exists( 'mep_event_organizer_icon', $icon_setting_sec ) ? $icon_setting_sec['mep_event_organizer_icon'] : 'far fa-list-alt';

    // AWOR: Menarik Warna Tema Langsung dari Customizer
    $awor_primary = get_theme_mod('awor_color_primary', '#1a1a1a');
    $awor_accent  = get_theme_mod('awor_color_accent', '#c49a6c');
    $awor_bg      = get_theme_mod('awor_color_bg_light', '#fafafa');
?>

<style>
    /* ========================================================
       AWOR THEME STYLING OVERRIDE
       Ini menyulap tampilan bawaan Mage Event menjadi modern, 
       grid responsif ala Awor tanpa merusak struktur HTML asli.
    ======================================================== */
    :root {
        --awor-primary: <?php echo esc_attr($awor_primary); ?>;
        --awor-accent: <?php echo esc_attr($awor_accent); ?>;
        --awor-bg: <?php echo esc_attr($awor_bg); ?>;
    }

    body { background-color: var(--awor-bg) !important; }

    /* Wrapper Utama (Pembatas Lebar & Posisi ke Tengah) */
    .default_theme {
        max-width: 1200px !important; margin: 40px auto 80px !important; 
        padding: 0 24px !important; font-family: 'Quicksand', sans-serif !important;
        box-sizing: border-box !important;
    }

    /* Memaksa Layout Flexbox (Kiri-Kanan) */
    .default_theme .content_area {
        display: flex !important; flex-wrap: wrap !important; gap: 40px !important;
        align-items: flex-start !important;
    }

    /* KONTEN KIRI (Gambar, Registrasi, Deskripsi) */
    .default_theme .mep-default-content {
        flex: 1 !important; min-width: 55% !important;
        background: #fff !important; padding: 40px !important;
        border-radius: 24px !important; border: 1px solid #f0e7e0 !important;
        box-shadow: 0 10px 40px rgba(0,0,0,0.03) !important; float: none !important; box-sizing: border-box !important;
    }

    /* KONTEN KANAN (Sidebar) */
    .default_theme .mep-default-sidebar {
        width: 100% !important; max-width: 35% !important; float: none !important; box-sizing: border-box !important;
    }
    
    /* Membekukan (Sticky) Sidebar agar ikut turun saat di-scroll */
    .default_theme .df-sidebar-part {
        background: #fff !important; padding: 30px !important;
        border-radius: 24px !important; border: 1px solid #f0e7e0 !important;
        position: sticky !important; top: 100px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.02) !important;
    }

    /* Tipografi Judul Event */
    .default_theme .mep-default-title { text-align: center !important; margin-bottom: 40px !important; }
    .default_theme h1.mpwem_tile, .default_theme .mep-event-title, .default_theme h1 {
        font-family: 'Playfair Display', serif !important; font-size: 2.8rem !important; 
        color: var(--awor-primary) !important; font-weight: 800 !important; 
        margin-bottom: 0 !important; line-height: 1.2 !important; text-transform: capitalize !important;
    }

    /* Gambar Banner Event */
    .default_theme .mpwem_slider_area { margin-bottom: 30px !important; }
    .default_theme .mpwem_slider_wrapper { border-radius: 16px !important; overflow: hidden !important; border: 1px solid #eee !important;}
    .default_theme .mpwem_slider_wrapper img { width: 100% !important; height: auto !important; display: block !important; }

    /* Info Singkat (Tanggal, Waktu, Lokasi di bawah gambar) */
    .default_theme .date_time_location_short {
        display: flex !important; flex-wrap: wrap !important; gap: 20px !important; 
        background: #fafafa !important; padding: 20px !important; border-radius: 12px !important;
        border: 1px dashed #e0e0e0 !important; margin-bottom: 30px !important;
    }
    .default_theme .mep-default-feature-item { display: flex !important; align-items: center !important; gap: 15px !important; margin: 0 !important; border: none !important; padding: 0 !important; width: auto !important;}
    .default_theme .df-ico { color: var(--awor-accent) !important; font-size: 1.5rem !important; margin: 0 !important; border: none !important; background: transparent !important; height: auto !important; line-height: 1 !important;}
    .default_theme .df-dtl h3 { font-size: 0.75rem !important; color: #888 !important; margin: 0 0 5px 0 !important; text-transform: uppercase !important; font-weight: bold !important; border: none !important; padding: 0 !important; background: transparent !important;}
    .default_theme .df-dtl p, .default_theme .df-dtl span, .default_theme .df-dtl a { margin: 0 !important; font-weight: 700 !important; color: var(--awor-primary) !important; font-size: 1rem !important; text-decoration: none !important;}
    .default_theme .df-dtl a:hover { color: var(--awor-accent) !important; }

    /* Teks Deskripsi Panjang */
    .default_theme .mep-default-feature-content { margin-bottom: 40px !important; line-height: 1.8 !important; color: #444 !important; font-size: 1.05rem !important;}
    .default_theme .mep-default-feature-content h2, .default_theme .mep-default-feature-content h3 { font-family: 'Playfair Display', serif !important; color: var(--awor-primary) !important; margin-top: 30px !important; }

    /* Area Registrasi & Tombol Tiket */
    .default_theme .mep-default-feature-cart-sec { 
        border-top: 2px dashed #f0f0f0 !important; padding-top: 30px !important; margin-top: 30px !important;
    }
    .default_theme .mep-price, .default_theme .mpwem_total { 
        color: var(--awor-accent) !important; font-size: 1.8rem !important; font-weight: 800 !important; display: block !important; margin-bottom: 15px !important;
    }
    .default_theme .mep_ticket_item { 
        background: #fafafa !important; border: 1px solid #eee !important; border-radius: 12px !important; 
        padding: 15px 20px !important; margin-bottom: 10px !important; display: flex !important; align-items: center !important; justify-content: space-between !important; flex-wrap: wrap !important; gap:10px !important;
    }
    .default_theme .mep_ticket_item .ticket-name { font-weight: 700 !important; color: var(--awor-primary) !important; font-size: 1rem !important; }
    .default_theme .mep-qty-input, .default_theme .quantity input.qty { 
        border-radius: 50px !important; border: 2px solid #ddd !important; width: 80px !important; height: 45px !important; text-align: center !important; font-weight: bold !important; font-size: 1rem !important; outline: none !important;
    }
    .default_theme .mep-qty-input:focus, .default_theme .quantity input.qty:focus { border-color: var(--awor-accent) !important; }
    
    /* Tombol Booking */
    .default_theme .mpwem_add_to_cart, .default_theme .mpwem_book_now, .default_theme .mep-btn, .default_theme .single_add_to_cart_button {
        background: var(--awor-primary) !important; color: #fff !important;
        border-radius: 50px !important; padding: 16px 35px !important; font-weight: 800 !important; font-size: 1rem !important;
        text-transform: uppercase !important; width: 100% !important; border: none !important;
        transition: all 0.3s ease !important; cursor: pointer !important; margin-top: 20px !important; display: block !important; text-align: center !important;
    }
    .default_theme .mpwem_add_to_cart:hover, .default_theme .mpwem_book_now:hover, .default_theme .mep-btn:hover, .default_theme .single_add_to_cart_button:hover {
        background: var(--awor-accent) !important; transform: translateY(-3px) !important; box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; color: #fff !important;
    }

    /* Elemen Sidebar (Kanan) */
    .default_theme .df-sidebar-part h5 { 
        font-family: 'Playfair Display', serif !important; font-size: 1.2rem !important; color: var(--awor-primary) !important; 
        margin-bottom: 15px !important; font-weight: 800 !important; display:flex !important; align-items:center !important; gap:10px !important; 
        border: none !important; padding: 0 !important; background: transparent !important;
    }
    .default_theme .df-sidebar-part h5 i, .default_theme .df-sidebar-part h5 span[class*="fa-"] { color: var(--awor-accent) !important; margin: 0 !important;}
    .default_theme .event_date_list_area, .default_theme .event_speaker_list_area, .default_theme .mep-default-sidrbar-social, .default_theme .mep-default-sidebar-address, .default_theme .mep-default-sidrbar-calender-btn { 
        margin-top: 25px !important; padding-top: 25px !important; border-top: 1px dashed #eee !important; 
    }
    
    /* Pop-up Map Override (Peta) */
    body .mpwem_modal_content {
        background: #fff !important; border-radius: 24px !important; padding: 30px !important;
        box-shadow: 0 20px 50px rgba(0,0,0,0.2) !important; border: none !important;
    }
    body .mpwem_modal_close {
        background: #f5f5f5 !important; color: var(--awor-primary) !important; border-radius: 50% !important;
        width: 36px !important; height: 36px !important; line-height: 36px !important; text-align: center !important; transition: 0.3s !important; border: none !important; box-shadow: none !important;
    }
    body .mpwem_modal_close:hover { background: #ff4d4d !important; color: #fff !important; }
    body .mpwem_modal iframe { border-radius: 12px !important; width:100% !important; height: 350px !important; border: none !important;}

    /* Responsif Layar Kecil (Mobile / Tablet) */
    @media (max-width: 992px) {
        .default_theme .content_area { flex-direction: column !important; }
        .default_theme .mep-default-content { width: 100% !important; min-width: 100% !important; padding: 25px !important;}
        .default_theme .mep-default-sidebar { width: 100% !important; max-width: 100% !important; margin-top: 10px !important;}
        .default_theme .df-sidebar-part { position: relative !important; top: 0 !important; }
        .default_theme h1.mpwem_tile, .default_theme .mep-event-title { font-size: 2.2rem !important; }
    }
</style>

<div class="default_theme">
	<div class="mep-default-title">
        <?php do_action( 'mpwem_title', $event_id ); ?>
    </div>
    
    <div class="content_area">
        <div class="mep-default-content">
			<?php do_action( 'mpwem_custom_slider', $event_id, $event_infos ); ?>
            <div class="date_time_location_short">
				<?php do_action( 'mpwem_date_only', $event_id, $event_infos ); ?>
				<?php do_action( 'mpwem_time_only', $event_id, $event_infos ); ?>
				<?php do_action( 'mpwem_location', $event_id, $event_infos,'only' ); ?>
            </div>
			<?php do_action( 'mpwem_description', $event_id, $event_infos ); ?>
			<?php //do_action( 'mpwem_timeline', $event_id ); ?>
	        <?php
		        $reg_status=get_post_meta($event_id,'mep_timeline_status',true)?get_post_meta($event_id,'mep_timeline_status',true):'on';
		        if($reg_status=='on') {
			        do_action( 'mpwem_timeline', $event_id );
		        }

	        ?>
			<?php do_action( 'mpwem_registration', $event_id, $event_infos ); ?>
			<?php
				$reg_status=get_post_meta($event_id,'mep_faq_status',true)?get_post_meta($event_id,'mep_faq_status',true):'on';
                if($reg_status=='on') {
	                do_action( 'mpwem_faq', $event_id, $event_infos );
                }

                ?>
			<?php do_action( 'mpwem_template_footer', $event_id ); ?>
        </div>
        <div class="mep-default-sidebar">
            <div class="df-sidebar-part">
				<?php do_action( 'mpwem_organizer', $event_id, $event_infos ); ?>
				<?php do_action( 'mpwem_seat_status', $event_id, $event_infos ); ?>
				<?php if ( is_array( $all_dates ) && sizeof( $all_dates ) > 0 && $hide_date_list == 'no' ) { ?>
                    <div class="event_date_list_area">
                        <h5 class="_mb_xs"><?php esc_html_e( 'Event Schedule Details', 'mage-eventpress' ) ?></h5>
						<?php do_action( 'mpwem_date_list', $event_id, $event_infos ); ?>
                    </div>
				<?php } ?>
				<?php do_action( 'mpwem_location', $event_id, $event_infos, 'sidebar' ); ?>
				<?php if ( has_term( '', 'mep_tag', $event_id ) ): ?>
                    <div class="mep-default-sidebar-tags">
						<?php do_action( 'mep_event_tags', $event_id ); ?>
                    </div>
				<?php endif; ?>
				<?php do_action( 'mpwem_social', $event_id, $event_infos ); ?>
				<?php if ( $speaker_status == 'yes' && is_array( $speaker_lists ) && sizeof( $speaker_lists ) > 0 ) { ?>
                    <div class="event_speaker_list_area">
                        <h5><span class="<?php echo esc_attr( $speaker_icon ); ?> _mr_xs"></span><?php echo esc_html( $speaker_title ); ?></h5>
						<?php do_action( 'mpwem_speaker', $event_id, $event_infos ); ?>
                    </div>
				<?php } ?>
				<?php do_action( 'mpwem_add_calender', $event_id, $all_dates, $upcoming_date ); ?>
				<?php dynamic_sidebar( 'mep_default_sidebar' ); ?>
            </div>
        </div>
    </div>
	<?php do_action( 'mpwem_related', $event_id,$event_infos ); ?>
	<?php do_action( 'mpwem_template_footer', $event_id ); ?>
</div>