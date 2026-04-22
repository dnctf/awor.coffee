/**
 * JavaScript for Hiring Page & Application Form
 */
document.addEventListener('DOMContentLoaded', function() {
    const appModal = document.getElementById('jobApplicationModal');

    if (appModal) {
        // 1. Mengisi data ke dalam modal saat akan ditampilkan
        appModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const jobTitle = button.getAttribute('data-job-title');
            const formUrl = button.getAttribute('data-form-url');

            const form = appModal.querySelector('#google-form-application');
            const jobTitleInput = appModal.querySelector('#job-position');
            
            // Set action URL dan judul posisi
            form.setAttribute('data-form-url', formUrl);
            jobTitleInput.value = jobTitle;
        });

        // 2. Menangani submit form
        const jobForm = document.getElementById('google-form-application');
        jobForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const formUrl = this.getAttribute('data-form-url');
            if (!formUrl) {
                alert('Form URL is missing!');
                return;
            }

            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const feedbackDiv = this.querySelector('#form-feedback');
            const originalBtnText = submitBtn.textContent;

            // Tampilkan status loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
            feedbackDiv.innerHTML = '';

            // Kirim data ke Google Form menggunakan fetch
            fetch(formUrl, {
                method: 'POST',
                mode: 'no-cors', // Penting untuk submit ke Google Form
                body: new URLSearchParams(formData)
            }).then(() => {
                // Karena 'no-cors', kita tidak bisa membaca response.
                // Kita asumsikan berhasil jika tidak ada error.
                feedbackDiv.innerHTML = '<div class="alert alert-success">Terima kasih! Lamaran Anda telah berhasil dikirim.</div>';
                jobForm.reset();
            }).catch(error => {
                console.error('Error submitting form:', error);
                feedbackDiv.innerHTML = '<div class="alert alert-danger">Maaf, terjadi kesalahan. Silakan coba lagi.</div>';
            }).finally(() => {
                // Kembalikan tombol ke kondisi semula
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            });
        });
    }
});