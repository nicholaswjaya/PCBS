// ==========================================
// FITUR: Rekapitulasi Booking & Multi-Filter
// LOKASI HTML: frontend/admin/recap.php
//
// Filter, hitungan status, dan pagination diproses PHP dari database
// (form GET). JS hanya merapikan URL: parameter kosong ("All facilities",
// "All statuses") tidak ikut dikirim, sehingga URL tetap pendek.
// ==========================================
function initBookingRecap() {
    const form = document.getElementById('recap-filter-form');
    if (!form) return;

    form.addEventListener('submit', () => {
        form.querySelectorAll('select').forEach((select) => {
            // Field tanpa name tidak ikut dikirim oleh browser
            if (select.value === '') select.removeAttribute('name');
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingRecap();
});
