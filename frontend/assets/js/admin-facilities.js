// ==========================================
// FITUR: Manajemen Fasilitas Kampus (CRUD & Filter)
// LOKASI HTML: frontend/admin/facilities.php
//
// Data tabel & statistik dirender PHP dari database.
// JS menangani: filter/pencarian, mengisi editor saat View/Edit/Add,
// dan konfirmasi sebelum Deactivate/Activate/Delete.
// Penyimpanan dilakukan form POST ke backend/actions/facility_save.php &
// backend/actions/facility_status.php (bukan lagi simulasi di browser).
// ==========================================
function initFacilityManagement() {
    const tableBody = document.getElementById('mgmt-table-body');
    const editorForm = document.getElementById('facility-editor-form');
    if (!tableBody || !editorForm) return;

    const searchInput = document.getElementById('mgmt-search');
    const statusFilter = document.getElementById('mgmt-status-filter');
    const addFacilityBtn = document.getElementById('btn-add-facility');
    const discardBtn = document.getElementById('btn-discard-facility');
    const editorActions = document.getElementById('editor-actions');
    const submitBtn = editorForm.querySelector('button[type="submit"]');

    const editorHeading = document.getElementById('editor-heading');
    const editorSubheading = document.getElementById('editor-subheading');
    const idInput = document.getElementById('edit-facility-id');
    const nameInput = document.getElementById('edit-facility-name');
    const typeSelect = document.getElementById('edit-facility-type');
    const capacityInput = document.getElementById('edit-facility-capacity');
    const locationInput = document.getElementById('edit-facility-location');
    const descriptionInput = document.getElementById('edit-facility-description');
    const statusSelect = document.getElementById('edit-facility-status');

    const editableFields = [nameInput, typeSelect, capacityInput, locationInput, descriptionInput, statusSelect];

    function getRows() {
        return Array.from(tableBody.querySelectorAll('tr'));
    }

    function setReadOnly(readOnly) {
        editableFields.forEach((field) => {
            if (!field) return;
            if (field.tagName === 'SELECT') field.disabled = readOnly;
            else field.readOnly = readOnly;
        });
        if (editorActions) editorActions.hidden = readOnly;
    }

    function applyTableFilters() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedSt = statusFilter ? statusFilter.value : 'all';

        getRows().forEach((row) => {
            const searchStr = `${row.dataset.name} ${row.dataset.typeLabel} ${row.dataset.location}`.toLowerCase();
            const matchesKey = keyword === '' || searchStr.includes(keyword);
            const matchesSt = selectedSt === 'all' || row.dataset.status === selectedSt;
            row.hidden = !(matchesKey && matchesSt);
        });
    }

    // Isi editor dari atribut data-* baris tabel (data asli dari database)
    function loadRowIntoEditor(row, mode) {
        if (!row) return;
        getRows().forEach((r) => r.classList.toggle('mgmt-row-selected', r === row));

        if (editorHeading) editorHeading.textContent = mode === 'view' ? 'Facility details' : 'Edit facility';
        if (editorSubheading) editorSubheading.textContent = `Selected record · ${row.dataset.name}`;
        if (submitBtn) submitBtn.textContent = 'Save changes';

        idInput.value = row.dataset.id;
        nameInput.value = row.dataset.name || '';
        typeSelect.value = row.dataset.type || 'lapangan';
        capacityInput.value = row.dataset.capacity || '';
        locationInput.value = row.dataset.location || '';
        descriptionInput.value = row.dataset.description || '';
        statusSelect.value = row.dataset.status || 'Aktif';

        setReadOnly(mode === 'view');

        // Simpan pilihan di URL agar refresh tetap membuka fasilitas yang sama
        history.replaceState(null, '', `?id=${row.dataset.id}`);
    }

    function openAddMode() {
        getRows().forEach((r) => r.classList.remove('mgmt-row-selected'));
        if (editorHeading) editorHeading.textContent = 'Add facility';
        if (editorSubheading) editorSubheading.textContent = 'Create a new campus facility record';
        if (submitBtn) submitBtn.textContent = 'Add facility';

        editorForm.reset();
        idInput.value = '';
        nameInput.value = '';
        typeSelect.value = 'lapangan';
        capacityInput.value = '';
        locationInput.value = '';
        descriptionInput.value = '';
        statusSelect.value = 'Aktif';

        setReadOnly(false);
        history.replaceState(null, '', '?mode=add');
        nameInput.focus();
    }

    tableBody.addEventListener('click', (event) => {
        const actionBtn = event.target.closest('[data-action]');
        if (!actionBtn) return;
        const row = actionBtn.closest('tr');
        const action = actionBtn.dataset.action;
        if (action === 'view' || action === 'edit') loadRowIntoEditor(row, action);
    });

    // Konfirmasi sebelum Deactivate / Activate / Delete dikirim ke server
    tableBody.addEventListener('submit', (event) => {
        const form = event.target.closest('.mgmt-row-form');
        if (form && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    if (addFacilityBtn) addFacilityBtn.addEventListener('click', openAddMode);

    if (discardBtn) {
        discardBtn.addEventListener('click', () => {
            const currentRow = idInput.value ? tableBody.querySelector(`tr[data-id="${idInput.value}"]`) : null;
            if (currentRow) loadRowIntoEditor(currentRow, 'edit');
            else openAddMode();
        });
    }

    // Validasi cepat di browser (server tetap memvalidasi ulang)
    editorForm.addEventListener('submit', (event) => {
        nameInput.value = nameInput.value.trim();
        locationInput.value = locationInput.value.trim();
        if (!nameInput.value || !locationInput.value) {
            event.preventDefault();
            window.alert('Facility name and location are required.');
        }
    });

    if (searchInput) searchInput.addEventListener('input', applyTableFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyTableFilters);
}

document.addEventListener('DOMContentLoaded', () => {
    initFacilityManagement();
});
