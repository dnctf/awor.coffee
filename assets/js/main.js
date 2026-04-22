/**
 * Main JavaScript File for Awor Coffee Theme (VERSION 12.1 - EVENT VARIANTS & RAJAONGKIR)
 * Integrasi: UI Core, WooCommerce, Toast System, AJAX Event Booking, & Shipping AJAX.
 */
(function($) {
    'use strict';

    // --- 1. UTILITIES ---
    const debounce = (func, wait, immediate) => {
        let timeout;
        return function() {
            const context = this, args = arguments;
            const later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func.apply(context, args);
        };
    };

    function fadeToImage(mainImageElement, newImageUrl) {
        if (!mainImageElement || !newImageUrl || mainImageElement.src === newImageUrl) return;
        mainImageElement.style.opacity = '0.3';
        const preloader = new Image();
        preloader.src = newImageUrl;
        preloader.onload = function() {
            mainImageElement.src = newImageUrl;
            mainImageElement.style.opacity = '1';
        };
    }

    // --- 2. PREMIUM TOAST SYSTEM (DENGAN PROGRESS BAR) ---
    function showAworToast(message, type = 'success') {
        const container = document.getElementById('awor-toast-container');
        const template = document.getElementById('toast-template');
        const toastDelay = 5000; 

        if (!container || !template) return;

        const toastNode = template.content.cloneNode(true).querySelector('.toast');
        const messageSpan = toastNode.querySelector('.toast-message');
        const icon = toastNode.querySelector('.toast-icon');
        const progressBar = toastNode.querySelector('.toast-progress-bar');

        messageSpan.textContent = message;
        
        if (type === 'success') {
            toastNode.style.background = 'linear-gradient(135deg, #27ae60, #2ecc71)';
            icon.className = 'toast-icon fas fa-check-circle me-2';
        } else {
            toastNode.style.background = 'linear-gradient(135deg, #c0392b, #e74c3c)';
            icon.className = 'toast-icon fas fa-exclamation-triangle me-2';
        }

        if (progressBar) {
            progressBar.style.animationDuration = `${toastDelay}ms`;
        }

        container.appendChild(toastNode);

        const bsToast = new bootstrap.Toast(toastNode, { 
            autohide: true, 
            delay: toastDelay,
            animation: false 
        });
        
        bsToast.show();

        toastNode.addEventListener('hidden.bs.toast', () => {
            toastNode.remove();
        });
    }

    // --- 3. CORE THEME FUNCTIONS ---
    function initAworTheme() {
        const body = $('body');

        // 3.1 AJAX EVENT BOOKING
        $(document).on('submit', '#event-booking-form', function(e) {
            e.preventDefault();
            const $form = $(this);
            const $btn = $form.find('button[type="submit"]');
            const formData = new FormData(this);
            
            formData.append('action', 'awor_book_event');
            formData.append('nonce', awor_ajax.nonce);

            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memproses...');

            $.ajax({
                url: awor_ajax.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res.success) {
                        if (res.data.redirect) {
                            window.location.href = res.data.redirect;
                        } else {
                            showAworToast(res.data.message, 'success');
                            $form[0].reset();
                        }
                    } else {
                        showAworToast(res.data.message || 'Terjadi kesalahan', 'error');
                    }
                },
                error: function() {
                    showAworToast('Server Error. Silakan coba lagi.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('BELI TIKET & BAYAR');
                }
            });
        });

        // 3.2 Variasi Produk
        $(document).on('click', '.awor-swatch-item', function(e) {
            e.preventDefault();
            const $item = $(this);
            const val = $item.attr('data-value');
            const $container = $item.closest('.awor-variation-container');
            const $select = $container.find('select');
            const $form = $item.closest('form.variations_form');

            if ($select.length) {
                $item.addClass('selected').siblings().removeClass('selected');
                $select.val(val).trigger('change');
                $form.trigger('check_variations');
                const variationId = $form.find('.variation_id').val();
                if (variationId > 0) { $form.trigger('found_variation', [variationId]); }
            }
        });

        // 3.3 Pop-up Cart Header
        $(document).on('click', '.cart-trigger', function(e) {
            e.preventDefault();
            const cartElement = document.getElementById('offcanvasCart');
            if (cartElement) {
                bootstrap.Offcanvas.getOrCreateInstance(cartElement).show();
            }
        });

        // 3.4 Pop-up Iklan Homepage
        if (body.hasClass('home')) {
            const hasSeenAd = sessionStorage.getItem('awor_ad_seen');
            if (!hasSeenAd) {
                setTimeout(() => {
                    const promoModalElement = document.getElementById('promoModal');
                    if (promoModalElement) {
                        new bootstrap.Modal(promoModalElement).show();
                        sessionStorage.setItem('awor_ad_seen', 'true');
                    }
                }, 3000);
            }
        }

        // 3.5 Mobile Navigation
        const $mobileToggle = $('#mobile-nav-toggle-btn');
        const $mobileNav = $('#mobile-nav-menu');
        if ($mobileToggle.length) {
            $mobileToggle.on('click', () => {
                $mobileNav.addClass('is-open');
                body.addClass('mobile-menu-is-open');
            });
            $('#mobile-nav-close-btn, [data-bs-toggle="modal"]').on('click', () => {
                $mobileNav.removeClass('is-open');
                body.removeClass('mobile-menu-is-open');
            });
        }

        // 3.6 Header Scroll
        let lastScrollTop = 0;
        const $header = $('#site-header');
        $(window).on('scroll', debounce(() => {
            let st = $(window).scrollTop();
            if (st > lastScrollTop && st > 200) { $header.addClass('header-hidden'); } 
            else { $header.removeClass('header-hidden'); }
            lastScrollTop = st <= 0 ? 0 : st;
        }, 10));

        // 3.7 AJAX Search
        $('#ajax-search-input').on('keyup', debounce(function() {
            const term = $(this).val();
            const $results = $('#ajax-search-results');
            if (term.length >= 3) {
                $results.html('<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Mencari...</div>');
                $.post(awor_ajax.ajax_url, {
                    action: 'awor_ajax_search',
                    nonce: awor_ajax.nonce,
                    search_term: term
                }, (res) => $results.html(res));
            } else { $results.empty(); }
        }, 300));

        // 3.8 Quantity Buttons
        $(document).on('click', '.qty-plus, .qty-minus', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $input = $btn.closest('.quantity').find('.qty');
            let val = parseInt($input.val()) || 0;
            const step = parseInt($input.attr('step')) || 1;
            const max = parseInt($input.attr('max'));
            if ($btn.hasClass('qty-plus')) {
                if (isNaN(max) || val < max) $input.val(val + step);
            } else { if (val > 0) $input.val(val - step); }
            $input.trigger('change');
        });

        // 3.9 Sliders (Draggable)
        function initDraggableSlider(wrapperId, trackId) {
            const wrapper = document.getElementById(wrapperId);
            const track = document.getElementById(trackId);
            if (!wrapper || !track) return;
            let isDown = false, startX, scrollLeft;
            wrapper.addEventListener('mousedown', (e) => { 
                isDown = true; startX = e.pageX - track.offsetLeft; scrollLeft = track.scrollLeft; 
                $(wrapper).addClass('active');
            });
            wrapper.addEventListener('mouseleave', () => { isDown = false; $(wrapper).removeClass('active'); });
            wrapper.addEventListener('mouseup', () => { isDown = false; $(wrapper).removeClass('active'); });
            wrapper.addEventListener('mousemove', (e) => {
                if(!isDown) return;
                e.preventDefault();
                const x = e.pageX - track.offsetLeft;
                const walk = (x - startX) * 2;
                track.scrollLeft = scrollLeft - walk;
            });
        }
        initDraggableSlider('kategori-pilihan-wrapper', 'kategori-pilihan-track');
        initDraggableSlider('acara-slider-wrapper', 'acara-slider-track');

        // 3.10 CHECKOUT & SHIPPING (RAJAONGKIR AJAX)
        $(document.body).on('change', 'select#billing_state', function() {
            var province_id = $(this).val();
            var city_dropdown = $('select#billing_city');

            if (!province_id) return;

            // Tampilkan state loading
            city_dropdown.html('<option value="">Memuat Kota...</option>');

            $.ajax({
                url: awor_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'awor_get_cities',
                    province_id: province_id
                },
                success: function(response) {
                    if (response.success) {
                        var options = '<option value="">-- Pilih Kota/Kabupaten --</option>';
                        $.each(response.data, function(index, city) {
                            options += '<option value="' + city.id + '">' + city.name + '</option>';
                        });
                        // Isi dropdown dan paksa WooCommerce memperbarui kalkulasi checkout
                        city_dropdown.html(options).trigger('change');
                    }
                }
            });
        });
    }
// 3.10 CHECKOUT & SHIPPING (RAJAONGKIR AJAX)
$(document.body).on('change', 'select#billing_state', function() {
    var province_id = $(this).val();
    var city_dropdown = $('select#billing_city');

    if (!province_id) return;

    city_dropdown.html('<option value="">Memuat Kota...</option>');

    $.ajax({
        url: awor_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'awor_get_cities',
            province_id: province_id
        },
        success: function(response) {
            if (response.success) {
                var options = '<option value="">-- Pilih Kota/Kabupaten --</option>';
                $.each(response.data, function(index, city) {
                    options += '<option value="' + city.id + '">' + city.name + '</option>';
                });
                city_dropdown.html(options);
                
                // TRIGGER INI PENTING: Agar WooCommerce tahu ada perubahan alamat
                $(document.body).trigger('update_checkout'); 
            }
        }
    });
});

// Tambahkan juga trigger saat kota berubah secara manual
$(document.body).on('change', 'select#billing_city', function() {
    $(document.body).trigger('update_checkout');
});
    // --- 4. WOOCOMMERCE AJAX LISTENERS ---
    $(document.body).on('added_to_cart', function() {
        showAworToast('Produk berhasil masuk keranjang!', 'success');
        const cartElement = document.getElementById('offcanvasCart');
        if (cartElement) { bootstrap.Offcanvas.getOrCreateInstance(cartElement).show(); }
    });

    // --- 5. INTERSECTION OBSERVER (ANIMASI SCROLL) ---
    const observerOptions = {
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
            }
        });
    }, observerOptions);

    // --- 6. INITIALIZE ---
    $(document).ready(function() {
        initAworTheme();
        
        // Setup animasi scroll
        document.querySelectorAll('.bento-card, section, h1').forEach(el => {
            el.classList.add('animate-on-scroll');
            observer.observe(el);
        });
        
        // Post-reload message detection (Notifikasi bawaan WooCommerce diconvert ke Toast Awor)
        if ($('.woocommerce-message').length > 0) {
            let msg = $('.woocommerce-message').text().replace('View cart', '').trim();
            if(msg !== '') showAworToast(msg, 'success');
            $('.woocommerce-message').hide();
        }
        if ($('.woocommerce-error').length > 0) {
            let err = $('.woocommerce-error li').first().text().trim();
            if(err !== '') showAworToast(err, 'error');
            $('.woocommerce-error').hide();
        }
    });

})(jQuery);