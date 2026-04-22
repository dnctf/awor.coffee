document.addEventListener('DOMContentLoaded', function() {
    
    // 1. INJEKSI HTML PRELOADER & TOAST OTOMATIS (Supaya PHP Bersih)
    if (!document.getElementById('awor-global-preloader')) {
        // Ambil logo dari lokalisasi PHP atau gunakan CSS spinner standar
        let logoHtml = `<div class="preloader-logo"></div>`;
        if (window.aworDashObj && window.aworDashObj.logoUrl) {
            logoHtml = `<img src="${window.aworDashObj.logoUrl}" alt="Loading" style="width:90px; animation: pulse 1.5s infinite;">`;
        }
        document.body.insertAdjacentHTML('beforeend', `
            <div id="awor-global-preloader">
                ${logoHtml}
                <div style="margin-top: 15px; font-weight: 700; color: var(--primary);">Memproses Data...</div>
            </div>
            <div id="awor-toast">
                <i id="awor-toast-icon" class="fas fa-check-circle" style="font-size:1.5rem; color:#10b981;"></i>
                <span id="awor-toast-msg">Notifikasi berhasil diproses.</span>
            </div>
        `);
    }

    // 2. VARIABEL UI
    const preloader = document.getElementById('awor-global-preloader');
    const toast = document.getElementById('awor-toast');
    const toastMsg = document.getElementById('awor-toast-msg');
    const toastIcon = document.getElementById('awor-toast-icon');

    window.showPreloader = function() { if(preloader) preloader.classList.add('active'); }
    window.hidePreloader = function() { if(preloader) preloader.classList.remove('active'); }
    window.showToast = function(message, type = 'success') {
        if(!toast) return;
        toastMsg.innerHTML = message;
        if(type === 'success') {
            toast.style.borderLeftColor = '#10b981';
            toastIcon.className = 'fas fa-check-circle';
            toastIcon.style.color = '#10b981';
        } else {
            toast.style.borderLeftColor = '#ef4444';
            toastIcon.className = 'fas fa-exclamation-triangle';
            toastIcon.style.color = '#ef4444';
        }
        toast.classList.add('show');
        setTimeout(() => { toast.classList.remove('show'); }, 3000);
    }

    // 3. SIDEBAR MOBILE TOGGLE (Mengcover semua dashboard)
    const sidebar = document.getElementById('sdashSidebar') || document.querySelector('.it-sidebar') || document.getElementById('mainSidebar') || document.getElementById('sidebar');
    const menuToggle = document.getElementById('mobileMenuToggle') || document.querySelector('.menu-toggle');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('mobile-active');
            sidebar.classList.toggle('open'); // Untuk Dashboard Supply
            if(overlay) overlay.classList.toggle('mobile-active');
            document.body.style.overflow = sidebar.classList.contains('mobile-active') ? 'hidden' : '';
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-active');
            sidebar.classList.remove('open');
            overlay.classList.remove('mobile-active');
            document.body.style.overflow = '';
        });
    }

    // 4. TOGGLES CARD HEADER
    document.addEventListener('click', function(e) {
        const header = e.target.closest('.toggle-header');
        if(header && !e.target.closest('a') && !e.target.closest('button') && !e.target.closest('select')) {
            const body = header.nextElementSibling;
            const icon = header.querySelector('.toggle-icon');
            if (body) {
                if (body.style.display === 'none') {
                    body.style.display = 'block';
                    if(icon) icon.style.transform = 'rotate(0deg)';
                } else {
                    body.style.display = 'none';
                    if(icon) icon.style.transform = 'rotate(180deg)';
                }
            }
        }
    });

    // 5. PENANGKAP ALERT PHP STATIS (Saat Load Awal)
    const existingAlerts = document.querySelectorAll('#php-alert-container .sd-alert, .it-content > .it-alert');
    existingAlerts.forEach(alertBox => {
        alertBox.style.display = 'none'; 
        const isSuccess = alertBox.classList.contains('sd-alert-success') || alertBox.classList.contains('it-alert-success');
        showToast(alertBox.innerText, isSuccess ? 'success' : 'error');
    });

    // 6. FUNGSI EKSEKUSI RESPON AJAX (SPA)
    function processAjaxResponse(html, pushUrl = null) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        // Tarik Notifikasi dari response HTML
        const alertBox = doc.querySelector('.sd-alert, .it-alert');
        if (alertBox) {
            const isSuccess = alertBox.classList.contains('sd-alert-success') || alertBox.classList.contains('it-alert-success');
            showToast(alertBox.innerText, isSuccess ? 'success' : 'error');
        } else {
            showToast('Tindakan berhasil diproses.', 'success');
        }

        // Replace Area Konten Utama
        const newMain = doc.querySelector('.sdash-main, .it-content');
        const mainContainer = document.querySelector('.sdash-main, .it-content');
        
        if (newMain && mainContainer) {
            mainContainer.innerHTML = newMain.innerHTML;
            
            // Re-evaluate inline Scripts
            const scripts = mainContainer.querySelectorAll('script');
            scripts.forEach(oldScript => {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            if (pushUrl) window.history.pushState({}, '', pushUrl);
        }
        hidePreloader();
    }

    // 7. INTERCEPTOR FORM (SUBMIT TANPA REFRESH)
    document.addEventListener('submit', async function(e) {
        const form = e.target.closest('form.sdash-form, form.it-form, form');
        // Jangan intercept form search/filter biasa yang butuh GET refresh
        if(form && form.method.toLowerCase() === 'post') {
            e.preventDefault();

            // Cek konfirmasi tombol
            const submitBtn = e.submitter;
            if (submitBtn && submitBtn.hasAttribute('onclick')) {
                // Biarkan event onclick bawaan jalan (jika return false, batalkan)
            } else if (submitBtn && submitBtn.hasAttribute('data-confirm')) {
                if (!confirm(submitBtn.getAttribute('data-confirm'))) return;
            }

            // Integrasi TinyMCE
            if (typeof tinyMCE !== 'undefined') tinyMCE.triggerSave();
            
            showPreloader();

            try {
                const formData = new FormData(form);
                if (submitBtn && submitBtn.name) {
                    formData.append(submitBtn.name, submitBtn.value || '1');
                }

                const response = await fetch(window.location.href, { method: 'POST', body: formData });
                const html = await response.text();
                
                // Set parameter URL agar tetap di halaman yang sama
                const urlParams = new URLSearchParams(window.location.search);
                const currentTab = urlParams.get('halaman') || urlParams.get('tab') || 'beranda';
                const key = urlParams.has('tab') ? 'tab' : 'halaman';
                const targetUrl = window.location.pathname + '?' + key + '=' + currentTab;

                processAjaxResponse(html, targetUrl);

            } catch (error) {
                showToast('Gagal memproses data. Periksa koneksi internet.', 'error');
                hidePreloader();
            }
        }
    });

    // 8. INTERCEPTOR DELETE & ACTION LINKS (HREF)
    document.addEventListener('click', async function(e) {
        const actionLink = e.target.closest('.action-delete-link, .btn-sdash-danger[href*="del_"], .it-btn-danger[href*="del_"]');
        if (actionLink) {
            e.preventDefault();
            // Cek apakah ada onclick confirm bawaan atau data-confirm
            if(actionLink.hasAttribute('onclick')) {
                // Di-handle oleh onclick bawaan
            } else {
                const msg = actionLink.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini secara permanen?';
                if (!confirm(msg)) return;
            }

            showPreloader();
            try {
                const response = await fetch(actionLink.href);
                const html = await response.text();
                
                const urlParams = new URLSearchParams(window.location.search);
                const currentTab = urlParams.get('halaman') || urlParams.get('tab') || 'beranda';
                const key = urlParams.has('tab') ? 'tab' : 'halaman';
                const targetUrl = window.location.pathname + '?' + key + '=' + currentTab;

                processAjaxResponse(html, targetUrl);
            } catch (error) {
                showToast('Gagal memproses penghapusan.', 'error');
                hidePreloader();
            }
        }
    });

    // 9. CHECKBOX MASTER
    document.addEventListener('change', function(e) {
        if (e.target.id === 'selectAllMkt' || e.target.id === 'masterCheckbox') {
            document.querySelectorAll('.mkt-checkbox, .bulk-checkbox').forEach(cb => cb.checked = e.target.checked);
        }
    });
});