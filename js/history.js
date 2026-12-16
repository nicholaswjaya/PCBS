// ==========================================
// FITUR: Riwayat Booking, Detail Modal & Filter
// LOKASI: user_pages/history-user.php
// HISTORY_DETAILS diisi dari database oleh PHP.
// Pembatalan diproses oleh proses/booking_batal.php
// ==========================================
function initBookingHistory() {
    const table = document.querySelector('.history-table');
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const tabs = document.querySelectorAll('.status-tab');
    const searchInput = document.getElementById('history-search');
    const dateSelect = document.getElementById('history-date-filter');
    const resetBtn = document.getElementById('history-reset-btn');
    const recordSummary = document.getElementById('history-record-summary');
    const modal = document.getElementById('booking-detail-modal');

    let activeTab = 'all';

    function setText(id, text) {
        document.getElementById(id).textContent = text;
    }

    function applyHistoryFilters() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedDate = dateSelect.value;
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesTab = activeTab === 'all' || row.dataset.status === activeTab;
            const matchesDate = selectedDate === 'all' || row.dataset.date === selectedDate;
            const matchesKeyword = keyword === '' || row.dataset.search.toLowerCase().includes(keyword);

            row.hidden = !(matchesTab && matchesDate && matchesKeyword);
            if (!row.hidden) visibleCount += 1;
        });

        recordSummary.textContent = `Showing ${visibleCount} of ${rows.length} records`;
    }

    // Warna dan keterangan di modal untuk tiap status
    const STATUS_CONFIG = {
        approved: { label: 'Approved', alert: 'alert alert-success', icon: 'check-circle-green-icon.svg', note: 'Your time slot is reserved.' },
        pending: { label: 'Pending', alert: 'alert alert-warning', icon: 'info-amber-icon.svg', note: 'Your request is waiting for an Admin BM decision.' },
        rejected: { label: 'Rejected', alert: 'alert alert-danger', icon: 'alert-circle-red-icon.svg', note: 'This request was rejected. The time slot has been released.' },
        cancelled: { label: 'Cancelled', alert: 'alert alert-info', icon: 'info-blue-icon.svg', note: 'This request was cancelled. The time slot has been released.' }
    };

    function openDetailModal(row) {
        const detail = HISTORY_DETAILS[row.dataset.id];
        const config = STATUS_CONFIG[row.dataset.status];
        if (!detail || !config) return;

        setText('modal-booking-id', row.dataset.id);
        setText('modal-facility', detail.facility);
        setText('modal-location', detail.location);
        setText('modal-date', detail.date);
        setText('modal-time', detail.time);
        setText('modal-submitted', detail.submitted);
        setText('modal-reviewer', detail.reviewer);
        setText('modal-purpose', detail.purpose);
        setText('modal-status-badge', config.label);
        // Kalau admin menulis catatan, tampilkan catatannya
        setText('modal-notes-title', detail.note ? 'Admin BM note' : 'Request status');
        setText('modal-notes-text', detail.note || config.note);

        document.getElementById('modal-status-badge').className = `badge badge-${row.dataset.status}`;
        document.getElementById('modal-notes-alert').className = config.alert;
        document.getElementById('modal-notes-icon').src = `../images/${config.icon}`;

        // Tombol batal hanya muncul untuk status Pending
        document.getElementById('modal-booking-input').value = detail.bookingId;
        document.getElementById('modal-cancel-booking-btn').hidden = row.dataset.status !== 'pending';

        modal.hidden = false;
    }

    function closeDetailModal() {
        modal.hidden = true;
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeTab = tab.dataset.filter;
            applyHistoryFilters();
        });
    });

    searchInput.addEventListener('input', applyHistoryFilters);
    dateSelect.addEventListener('change', applyHistoryFilters);

    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        dateSelect.value = 'all';
        activeTab = 'all';
        tabs.forEach((t) => t.classList.toggle('active', t.dataset.filter === 'all'));
        applyHistoryFilters();
    });

    table.addEventListener('click', (event) => {
        // Klik tombol Cancel jangan sampai ikut membuka modal
        if (event.target.closest('form')) return;

        const row = event.target.closest('tbody tr');
        if (row) openDetailModal(row);
    });

    document.getElementById('modal-close-btn').addEventListener('click', closeDetailModal);
    document.getElementById('modal-footer-close-btn').addEventListener('click', closeDetailModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeDetailModal();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeDetailModal();
    });

    applyHistoryFilters();
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingHistory();
});
