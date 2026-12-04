// ==========================================
// FITUR: Rekapitulasi Booking & Multi-Filter
// LOKASI HTML: admin_pages/recap-admin.html
// ==========================================
function initBookingRecap() {
    const table = document.querySelector('.recap-table');
    if (!table) return;

    const rangeSelect = document.getElementById('recap-date-range');
    const facilitySelect = document.getElementById('recap-facility');
    const statusSelect = document.getElementById('recap-status');
    const applyBtn = document.getElementById('recap-apply-btn');
    const resetBtn = document.getElementById('recap-reset-btn');

    const subtitleEl = document.getElementById('recap-results-subtitle');
    const totalCountEl = document.getElementById('recap-total-count');
    const approvedCountEl = document.getElementById('recap-approved-count');
    const pendingCountEl = document.getElementById('recap-pending-count');
    const rejectedCountEl = document.getElementById('recap-rejected-count');
    const cancelledCountEl = document.getElementById('recap-cancelled-count');
    const paginationTextEl = document.getElementById('recap-pagination-text');

    function getRows() {
        return Array.from(table.querySelectorAll('tbody tr'));
    }

    function applyRecapFilters() {
        const rangeVal = rangeSelect ? rangeSelect.value : 'all';
        const facVal = facilitySelect ? facilitySelect.value : 'all';
        const statusVal = statusSelect ? statusSelect.value : 'all';

        const counts = {
            visible: 0,
            approved: 0,
            pending: 0,
            rejected: 0,
            cancelled: 0
        };

        const rows = getRows();

        rows.forEach((row) => {
            const day = parseInt(row.dataset.day || '21', 10);
            const fac = row.dataset.facility || '';
            const status = row.dataset.status || '';

            let matchesRange = true;
            if (rangeVal === '21-25') matchesRange = day >= 21 && day <= 25;
            if (rangeVal === '26-31') matchesRange = day >= 26 && day <= 31;

            const matchesFac = facVal === 'all' || fac === facVal;
            const matchesStatus = statusVal === 'all' || status === statusVal;

            const isVisible = matchesRange && matchesFac && matchesStatus;
            row.hidden = !isVisible;

            if (isVisible) {
                counts.visible += 1;
                if (counts[status] !== undefined) counts[status] += 1;
            }
        });

        const recordWord = counts.visible === 1 ? 'record' : 'records';
        const resultWord = counts.visible === 1 ? 'result' : 'results';

        if (totalCountEl) totalCountEl.textContent = `${counts.visible} ${recordWord}`;
        if (approvedCountEl) approvedCountEl.textContent = counts.approved;
        if (pendingCountEl) pendingCountEl.textContent = counts.pending;
        if (rejectedCountEl) rejectedCountEl.textContent = counts.rejected;
        if (cancelledCountEl) cancelledCountEl.textContent = counts.cancelled;

        const rangeLabel =
            rangeVal === '21-25'
                ? '21\u201325 Oct 2026'
                : rangeVal === '26-31'
                ? '26\u201331 Oct 2026'
                : '21\u201331 Oct 2026';

        if (subtitleEl) {
            subtitleEl.textContent = `${counts.visible} ${resultWord} for ${rangeLabel} \u00B7 current statuses across all campus facilities.`;
        }

        if (paginationTextEl) {
            paginationTextEl.textContent =
                counts.visible === 0
                    ? `Showing 0 of ${rows.length} records`
                    : `Showing 1\u2013${counts.visible} of ${counts.visible} ${recordWord}`;
        }
    }

    if (applyBtn) applyBtn.addEventListener('click', applyRecapFilters);
    if (rangeSelect) rangeSelect.addEventListener('change', applyRecapFilters);
    if (facilitySelect) facilitySelect.addEventListener('change', applyRecapFilters);
    if (statusSelect) statusSelect.addEventListener('change', applyRecapFilters);

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (rangeSelect) rangeSelect.value = 'all';
            if (facilitySelect) facilitySelect.value = 'all';
            if (statusSelect) statusSelect.value = 'all';
            applyRecapFilters();
        });
    }

    applyRecapFilters();
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingRecap();
});
