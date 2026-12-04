// ==========================================
// FITUR: Riwayat Booking, Detail Modal, Filter Tab & Pembatalan
// LOKASI HTML: frontend/user/history.php
//
// Baris tabel & data detail dirender PHP dari database (window.PCBS_HISTORY).
// JS menangani: filter tab/kata kunci/bulan, modal detail, dan konfirmasi
// sebelum form pembatalan dikirim ke backend/actions/booking_cancel.php.
// ==========================================
const HISTORY_DETAILS = window.PCBS_HISTORY || {};

const STATUS_VIEW = {
    approved: {
        badgeCls: 'badge badge-approved',
        badgeLabel: 'Approved',
        alertCls: 'alert alert-success',
        icon: '../assets/images/check-circle-green-icon.svg',
        noteTitle: 'Admin BM note',
        emptyNote: 'Approved without an additional note. Please use the facility on the scheduled time.'
    },
    pending: {
        badgeCls: 'badge badge-pending',
        badgeLabel: 'Pending',
        alertCls: 'alert alert-warning',
        icon: '../assets/images/info-amber-icon.svg',
        noteTitle: 'Request status',
        emptyNote: 'Your request is currently under review by Admin BM. Notes from Admin BM will appear here once a decision has been made.'
    },
    rejected: {
        badgeCls: 'badge badge-rejected',
        badgeLabel: 'Rejected',
        alertCls: 'alert alert-danger',
        icon: '../assets/images/alert-circle-red-icon.svg',
        noteTitle: 'Admin BM note · Reason for rejection',
        emptyNote: 'Admin BM did not add a reason. You can submit a new request for another time or facility.'
    },
    cancelled: {
        badgeCls: 'badge badge-cancelled',
        badgeLabel: 'Cancelled',
        alertCls: 'alert alert-info',
        icon: '../assets/images/info-blue-icon.svg',
        noteTitle: 'Cancellation note',
        emptyNote: 'You cancelled this request while it was still Pending. The time slot has been released.'
    }
};

function confirmCancel(code) {
    return window.confirm(`Cancel ${code}?\n\nThe request becomes Cancelled and the time slot is released. This cannot be undone.`);
}

function initBookingHistory() {
    const table = document.querySelector('.history-table');
    if (!table) return;

    const tabs = document.querySelectorAll('.status-tab');
    const searchInput = document.getElementById('history-search');
    const monthSelect = document.getElementById('history-date-filter');
    const resetBtn = document.getElementById('history-reset-btn');
    const recordSummary = document.getElementById('history-record-summary');
    const emptyRow = document.getElementById('history-empty-row');

    // Modal elements
    const modalBackdrop = document.getElementById('booking-detail-modal');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalFooterCloseBtn = document.getElementById('modal-footer-close-btn');
    const modalCancelForm = document.getElementById('modal-cancel-form');
    const modalCancelId = document.getElementById('modal-cancel-booking-id');
    const modalBookingId = document.getElementById('modal-booking-id');
    const modalStatusBadge = document.getElementById('modal-status-badge');
    const modalFacility = document.getElementById('modal-facility');
    const modalLocation = document.getElementById('modal-location');
    const modalDate = document.getElementById('modal-date');
    const modalTime = document.getElementById('modal-time');
    const modalSubmitted = document.getElementById('modal-submitted');
    const modalReviewer = document.getElementById('modal-reviewer');
    const modalPurpose = document.getElementById('modal-purpose');
    const modalNotesAlert = document.getElementById('modal-notes-alert');
    const modalNotesIcon = document.getElementById('modal-notes-icon');
    const modalNotesTitle = document.getElementById('modal-notes-title');
    const modalNotesText = document.getElementById('modal-notes-text');

    let activeTab = 'all';
    let openedCode = '';

    function getRows() {
        return Array.from(table.querySelectorAll('tbody tr[data-id]'));
    }

    function applyHistoryFilters() {
        const rows = getRows();
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedMonth = monthSelect ? monthSelect.value : 'all';
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesTab = activeTab === 'all' || row.dataset.status === activeTab;
            const matchesMonth = selectedMonth === 'all' || row.dataset.month === selectedMonth;
            const matchesKeyword = keyword === '' || (row.dataset.search || '').toLowerCase().includes(keyword);

            const isVisible = matchesTab && matchesMonth && matchesKeyword;
            row.hidden = !isVisible;
            if (isVisible) visibleCount += 1;
        });

        if (emptyRow && rows.length > 0) emptyRow.hidden = visibleCount > 0;
        if (recordSummary && rows.length > 0) {
            recordSummary.textContent = `Showing ${visibleCount} of ${rows.length} records`;
        }
    }

    function openDetailModal(row) {
        const detail = HISTORY_DETAILS[row.dataset.id];
        if (!modalBackdrop || !detail) return;

        const view = STATUS_VIEW[detail.status] || STATUS_VIEW.pending;
        openedCode = detail.code;

        modalBookingId.textContent = detail.code;
        modalFacility.textContent = detail.facility;
        modalLocation.textContent = detail.location;
        modalDate.textContent = detail.date;
        modalTime.textContent = detail.time;
        modalSubmitted.textContent = detail.submitted;
        modalReviewer.textContent = detail.decidedAt ? `${detail.reviewer} · ${detail.decidedAt}` : detail.reviewer;
        modalPurpose.textContent = detail.purpose; // textContent: aman dari XSS

        modalStatusBadge.className = view.badgeCls;
        modalStatusBadge.textContent = view.badgeLabel;
        modalNotesAlert.className = view.alertCls;
        modalNotesIcon.src = view.icon;
        modalNotesTitle.textContent = view.noteTitle;
        modalNotesText.textContent = detail.note || view.emptyNote;

        if (modalCancelForm) {
            modalCancelForm.hidden = detail.status !== 'pending';
            modalCancelId.value = row.dataset.id;
        }

        modalBackdrop.hidden = false;
    }

    function closeDetailModal() {
        if (modalBackdrop) modalBackdrop.hidden = true;
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeTab = tab.dataset.filter || 'all';
            applyHistoryFilters();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyHistoryFilters);
    if (monthSelect) monthSelect.addEventListener('change', applyHistoryFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (monthSelect) monthSelect.value = 'all';
            activeTab = 'all';
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.filter === 'all'));
            applyHistoryFilters();
        });
    }

    // Konfirmasi pembatalan dari tombol Cancel di baris tabel
    table.querySelectorAll('.history-cancel-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!confirmCancel(form.dataset.code)) event.preventDefault();
        });
    });

    // Klik baris / tombol Details -> buka modal (kecuali klik tombol Cancel)
    table.addEventListener('click', (event) => {
        if (event.target.closest('.history-cancel-form')) return;
        const row = event.target.closest('tbody tr[data-id]');
        if (row) openDetailModal(row);
    });

    if (modalCancelForm) {
        modalCancelForm.addEventListener('submit', (event) => {
            if (!confirmCancel(openedCode)) event.preventDefault();
        });
    }

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeDetailModal);
    if (modalFooterCloseBtn) modalFooterCloseBtn.addEventListener('click', closeDetailModal);
    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', (event) => {
            if (event.target === modalBackdrop) closeDetailModal();
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modalBackdrop && !modalBackdrop.hidden) closeDetailModal();
    });

    applyHistoryFilters();
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingHistory();
});
