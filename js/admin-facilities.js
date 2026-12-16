// ==========================================
// FITUR: Pencarian & Filter Tabel Fasilitas
// LOKASI: admin_pages/facilities-admin.php
// Tambah/ubah/nonaktif diproses oleh PHP di folder proses/
// ==========================================
function initFacilityManagement() {
    const tableBody = document.getElementById('mgmt-table-body');
    const searchInput = document.getElementById('mgmt-search');
    const statusFilter = document.getElementById('mgmt-status-filter');
    if (!tableBody || !searchInput || !statusFilter) return;

    function applyTableFilters() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value;

        tableBody.querySelectorAll('tr').forEach((row) => {
            const searchText = (row.dataset.search || '').toLowerCase();
            const matchesKeyword = keyword === '' || searchText.includes(keyword);
            const matchesStatus = selectedStatus === 'all' || row.dataset.status === selectedStatus;
            row.hidden = !(matchesKeyword && matchesStatus);
        });
    }

    searchInput.addEventListener('input', applyTableFilters);
    statusFilter.addEventListener('change', applyTableFilters);
}

document.addEventListener('DOMContentLoaded', () => {
    initFacilityManagement();
});
