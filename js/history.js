// ==========================================
// FITUR: Riwayat Booking, Detail Modal, Filter Tab & Pembatalan
// LOKASI HTML: user_pages/history-user.html
// ==========================================
const HISTORY_DETAILS = {
    'PB-261021-015': {
        id: 'PB-261021-015',
        facility: 'Outdoor Multipurpose Court',
        location: 'Outdoor Sports Area \u00B7 Ground level',
        date: 'Friday, 30 Oct 2026',
        time: '16:00\u201318:00 WIB (2 hours)',
        submitted: '21 Oct 2026, 10:05 WIB',
        reviewer: 'Rina Wulandari \u00B7 Admin BM',
        purpose: 'Basketball & futsal club practice for 18 student club members.',
        adminNote:
            'Approved. Please show your student ID card at the Sports Area security desk before entering the court and tidy up equipment after practice.'
    },
    'PB-261021-014': {
        id: 'PB-261021-014',
        facility: 'Auditorium 1',
        location: 'Main Building \u00B7 Level 2',
        date: 'Saturday, 24 Oct 2026',
        time: '13:00\u201316:00 WIB (3 hours)',
        submitted: '21 Oct 2026, 09:15 WIB',
        reviewer: 'Awaiting Admin BM review',
        purpose: 'Student leadership seminar for 80 participants organized by the Student Executive Board.',
        adminNote: ''
    },
    'PB-261020-011': {
        id: 'PB-261020-011',
        facility: 'Outdoor Multipurpose Court',
        location: 'Outdoor Sports Area \u00B7 Ground level',
        date: 'Thursday, 22 Oct 2026',
        time: '17:00\u201318:00 WIB (1 hour)',
        submitted: '20 Oct 2026, 14:30 WIB',
        reviewer: 'Rina Wulandari \u00B7 Admin BM',
        purpose: 'Friendly team practice ahead of the inter-cohort tournament.',
        adminNote:
            'Approved. Outdoor floodlights will be activated at 17:00 WIB. Enjoy your session!'
    },
    'PB-261019-008': {
        id: 'PB-261019-008',
        facility: 'Outdoor Multipurpose Court',
        location: 'Outdoor Sports Area \u00B7 Ground level',
        date: 'Wednesday, 21 Oct 2026',
        time: '09:00\u201310:00 WIB (1 hour)',
        submitted: '19 Oct 2026, 16:10 WIB',
        reviewer: 'Rina Wulandari \u00B7 Admin BM',
        purpose: 'Morning conditioning session and shooting drills.',
        adminNote:
            'Approved. Morning slot confirmed\u2014please vacate promptly at 10:00 WIB for the next scheduled user.'
    },
    'PB-261019-006': {
        id: 'PB-261019-006',
        facility: 'Auditorium 2',
        location: 'Main Building \u00B7 Level 3',
        date: 'Monday, 26 Oct 2026',
        time: '10:00\u201312:00 WIB (2 hours)',
        submitted: '19 Oct 2026, 11:20 WIB',
        reviewer: 'Rina Wulandari \u00B7 Admin BM',
        purpose: 'Student creative forum and guest talk.',
        adminNote:
            'Auditorium 2 is reserved for an official university senate rehearsal at 10:00\u201312:00 WIB. Please submit a new request for an afternoon slot or Auditorium 1.'
    },
    'PB-261018-004': {
        id: 'PB-261018-004',
        facility: 'Auditorium 2',
        location: 'Main Building \u00B7 Level 3',
        date: 'Sunday, 25 Oct 2026',
        time: '15:00\u201316:00 WIB (1 hour)',
        submitted: '18 Oct 2026, 13:45 WIB',
        reviewer: 'Cancelled by Student',
        purpose: 'Student club orientation briefing.',
        adminNote:
            'You cancelled this request on 20 Oct 2026 before Admin BM review. The 15:00\u201316:00 time slot has been released.'
    }
};

function initBookingHistory() {
    const table = document.querySelector('.history-table');
    if (!table) return;

    const tabs = document.querySelectorAll('.status-tab');
    const searchInput = document.getElementById('history-search');
    const dateSelect = document.getElementById('history-date-filter');
    const resetBtn = document.getElementById('history-reset-btn');
    const recordSummary = document.getElementById('history-record-summary');
    const cancelBannerTitle = document.getElementById('cancel-banner-title');
    const cancelBannerText = document.getElementById('cancel-banner-text');

    // Modal elements
    const modalBackdrop = document.getElementById('booking-detail-modal');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalFooterCloseBtn = document.getElementById('modal-footer-close-btn');
    const modalCancelBtn = document.getElementById('modal-cancel-booking-btn');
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
    let currentOpenedRow = null;

    function getRows() {
        return Array.from(table.querySelectorAll('tbody tr'));
    }

    function updateTabCounts() {
        const rows = getRows();
        const counts = {
            all: rows.length,
            approved: 0,
            pending: 0,
            rejected: 0,
            cancelled: 0
        };

        rows.forEach((row) => {
            const st = row.dataset.status;
            if (counts[st] !== undefined) {
                counts[st] += 1;
            }
        });

        Object.keys(counts).forEach((key) => {
            const countEl = document.getElementById(`count-${key}`);
            if (countEl) countEl.textContent = counts[key];
        });
    }

    function applyHistoryFilters() {
        const rows = getRows();
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedDate = dateSelect ? dateSelect.value : 'all';

        let visibleCount = 0;

        rows.forEach((row) => {
            const rowStatus = row.dataset.status || '';
            const rowDate = row.dataset.date || '';
            const rowSearch = (row.dataset.search || '').toLowerCase();

            const matchesTab = activeTab === 'all' || rowStatus === activeTab;
            const matchesDate = selectedDate === 'all' || rowDate === selectedDate;
            const matchesKeyword = keyword === '' || rowSearch.includes(keyword);

            const isVisible = matchesTab && matchesDate && matchesKeyword;
            row.hidden = !isVisible;
            if (isVisible) visibleCount += 1;
        });

        if (recordSummary) {
            if (visibleCount === 0) {
                recordSummary.textContent = `Showing 0 of ${rows.length} records`;
            } else {
                recordSummary.textContent = `Showing 1\u2013${visibleCount} of ${rows.length} records`;
            }
        }
    }

    function cancelBookingRow(row) {
        if (!row || row.dataset.status !== 'pending') return;

        const bookingId = row.dataset.id || 'PB-261021-014';
        const schedule = row.dataset.schedule || '24 Oct, 13:00\u201316:00';
        const detail = HISTORY_DETAILS[bookingId];

        row.dataset.status = 'cancelled';

        if (detail) {
            detail.reviewer = 'Cancelled by Student';
            detail.adminNote =
                'You cancelled this booking request while it was still Pending. The time slot has been released.';
        }

        const badge = row.querySelector('.badge');
        if (badge) {
            badge.className = 'badge badge-cancelled';
            badge.textContent = 'Cancelled';
        }

        const cancelBtn = row.querySelector('.btn-cancel-booking');
        if (cancelBtn) {
            cancelBtn.remove();
        }

        if (cancelBannerTitle && cancelBannerText) {
            cancelBannerTitle.textContent = `Cancellation recorded \u00B7 ${bookingId}`;
            cancelBannerText.textContent = `Your Pending request for ${schedule} was cancelled. It is now Cancelled and the time has been released.`;
        }

        updateTabCounts();
        applyHistoryFilters();
    }

    function openDetailModal(row) {
        if (!modalBackdrop || !row) return;
        currentOpenedRow = row;

        const bookingId = row.dataset.id;
        const status = row.dataset.status || 'pending';
        const detail = HISTORY_DETAILS[bookingId];
        if (!detail) return;

        if (modalBookingId) modalBookingId.textContent = detail.id;
        if (modalFacility) modalFacility.textContent = detail.facility;
        if (modalLocation) modalLocation.textContent = detail.location;
        if (modalDate) modalDate.textContent = detail.date;
        if (modalTime) modalTime.textContent = detail.time;
        if (modalSubmitted) modalSubmitted.textContent = detail.submitted;
        if (modalReviewer) modalReviewer.textContent = detail.reviewer;
        if (modalPurpose) modalPurpose.textContent = detail.purpose;

        const statusConfig = {
            approved: {
                badgeCls: 'badge badge-approved',
                badgeLabel: 'Approved',
                alertCls: 'alert alert-success',
                icon: '../images/check-circle-green-icon.svg',
                noteTitle: 'Admin BM note',
                noteText: detail.adminNote
            },
            pending: {
                badgeCls: 'badge badge-pending',
                badgeLabel: 'Pending',
                alertCls: 'alert alert-warning',
                icon: '../images/info-amber-icon.svg',
                noteTitle: 'Request status',
                noteText:
                    'Your request is currently under review by Admin BM. Notes from Admin BM will appear here once a decision has been made.'
            },
            rejected: {
                badgeCls: 'badge badge-rejected',
                badgeLabel: 'Rejected',
                alertCls: 'alert alert-danger',
                icon: '../images/alert-circle-red-icon.svg',
                noteTitle: 'Admin BM note \u00B7 Reason for rejection',
                noteText: detail.adminNote
            },
            cancelled: {
                badgeCls: 'badge badge-cancelled',
                badgeLabel: 'Cancelled',
                alertCls: 'alert alert-info',
                icon: '../images/info-blue-icon.svg',
                noteTitle: 'Cancellation note',
                noteText: detail.adminNote
            }
        };

        const cfg = statusConfig[status] || statusConfig.pending;

        if (modalStatusBadge) {
            modalStatusBadge.className = cfg.badgeCls;
            modalStatusBadge.textContent = cfg.badgeLabel;
        }
        if (modalNotesAlert) modalNotesAlert.className = cfg.alertCls;
        if (modalNotesIcon) modalNotesIcon.src = cfg.icon;
        if (modalNotesTitle) modalNotesTitle.textContent = cfg.noteTitle;
        if (modalNotesText) modalNotesText.textContent = cfg.noteText;

        if (modalCancelBtn) {
            modalCancelBtn.hidden = status !== 'pending';
        }

        modalBackdrop.hidden = false;
    }

    function closeDetailModal() {
        if (!modalBackdrop) return;
        modalBackdrop.hidden = true;
        currentOpenedRow = null;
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
    if (dateSelect) dateSelect.addEventListener('change', applyHistoryFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (dateSelect) dateSelect.value = 'all';
            activeTab = 'all';
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.filter === 'all'));
            applyHistoryFilters();
        });
    }

    table.addEventListener('click', (event) => {
        const cancelBtn = event.target.closest('.btn-cancel-booking');
        if (cancelBtn) {
            event.stopPropagation();
            const row = cancelBtn.closest('tr');
            cancelBookingRow(row);
            return;
        }

        const clickedRow = event.target.closest('tbody tr');
        if (clickedRow) {
            openDetailModal(clickedRow);
        }
    });

    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeDetailModal);
    if (modalFooterCloseBtn) modalFooterCloseBtn.addEventListener('click', closeDetailModal);

    if (modalCancelBtn) {
        modalCancelBtn.addEventListener('click', () => {
            if (currentOpenedRow) {
                cancelBookingRow(currentOpenedRow);
                openDetailModal(currentOpenedRow);
            }
        });
    }

    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', (event) => {
            if (event.target === modalBackdrop) {
                closeDetailModal();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modalBackdrop && !modalBackdrop.hidden) {
            closeDetailModal();
        }
    });

    updateTabCounts();
    applyHistoryFilters();
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingHistory();
});
