// ==========================================
// FITUR: Filter & Pencarian Katalog Fasilitas
// LOKASI HTML: user_pages/facilities-user.html
// ==========================================
function initFacilityCatalog() {
    const searchInput = document.getElementById('facility-search');
    const typeSelect = document.getElementById('facility-type-filter');
    const statusSelect = document.getElementById('facility-status-filter');
    const summaryText = document.getElementById('facility-count-summary');
    const emptyState = document.getElementById('facility-empty-state');
    const cards = document.querySelectorAll('.card-facility');

    if (!searchInput || !typeSelect || !statusSelect || cards.length === 0) return;

    function applyFacilityFilters() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedType = typeSelect.value;
        const selectedStatus = statusSelect.value;

        let visibleCount = 0;
        let availableCount = 0;

        cards.forEach((card) => {
            const searchableText = (card.dataset.search || '').toLowerCase();
            const cardType = card.dataset.type || '';
            const cardStatus = card.dataset.status || '';

            const matchesKeyword = keyword === '' || searchableText.includes(keyword);
            const matchesType = selectedType === 'all' || cardType === selectedType;
            const matchesStatus = selectedStatus === 'all' || cardStatus === selectedStatus;

            const isVisible = matchesKeyword && matchesType && matchesStatus;
            card.hidden = !isVisible;

            if (isVisible) {
                visibleCount += 1;
                if (cardStatus === 'active') {
                    availableCount += 1;
                }
            }
        });

        if (summaryText) {
            const facilityLabel = visibleCount === 1 ? 'facility' : 'facilities';
            summaryText.textContent = `${visibleCount} ${facilityLabel} \u00B7 ${availableCount} available for new bookings`;
        }

        if (emptyState) {
            emptyState.hidden = visibleCount > 0;
        }
    }

    searchInput.addEventListener('input', applyFacilityFilters);
    typeSelect.addEventListener('change', applyFacilityFilters);
    statusSelect.addEventListener('change', applyFacilityFilters);
}

document.addEventListener('DOMContentLoaded', () => {
    initFacilityCatalog();
});
