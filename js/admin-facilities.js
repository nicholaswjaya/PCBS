// ==========================================
// FITUR: Manajemen Fasilitas Kampus (CRUD & Filter)
// LOKASI HTML: admin_pages/facilities-admin.html
// ==========================================
function initFacilityManagement() {
    const tableBody = document.getElementById('mgmt-table-body');
    const editorForm = document.getElementById('facility-editor-form');
    if (!tableBody || !editorForm) return;

    const searchInput = document.getElementById('mgmt-search');
    const statusFilter = document.getElementById('mgmt-status-filter');
    const addFacilityBtn = document.getElementById('btn-add-facility');
    const discardBtn = document.getElementById('btn-discard-facility');

    const editorHeading = document.getElementById('editor-heading');
    const editorSubheading = document.getElementById('editor-subheading');
    const nameInput = document.getElementById('edit-facility-name');
    const typeSelect = document.getElementById('edit-facility-type');
    const locationInput = document.getElementById('edit-facility-location');
    const statusSelect = document.getElementById('edit-facility-status');
    const approvalLabel = document.getElementById('edit-approval-label');

    const toastTitle = document.getElementById('save-toast-title');
    const toastText = document.getElementById('save-toast-text');
    const subCountLabel = document.getElementById('campus-facilities-sub');

    let selectedFacilityId = 'fac-1';
    let isAddMode = false;

    function getRows() {
        return Array.from(tableBody.querySelectorAll('tr'));
    }

    function formatStatusBadge(status) {
        if (status === 'active') return { cls: 'badge badge-active', text: 'Active' };
        if (status === 'maintenance') return { cls: 'badge badge-maintenance', text: 'Maintenance' };
        return { cls: 'badge badge-inactive', text: 'Inactive' };
    }

    function syncApprovalIndicator() {
        if (!approvalLabel) return;
        approvalLabel.textContent = 'Yes \u00B7 Admin BM review';
    }

    function updateFacilityStats() {
        const rows = getRows();
        const counts = { total: rows.length, active: 0, maintenance: 0, inactive: 0 };

        rows.forEach((row) => {
            const st = row.dataset.status;
            if (counts[st] !== undefined) counts[st] += 1;
        });

        const totalEl = document.getElementById('stat-fac-total');
        const activeEl = document.getElementById('stat-fac-active');
        const maintEl = document.getElementById('stat-fac-maintenance');
        const inactiveEl = document.getElementById('stat-fac-inactive');

        if (totalEl) totalEl.textContent = counts.total;
        if (activeEl) activeEl.textContent = counts.active;
        if (maintEl) maintEl.textContent = counts.maintenance;
        if (inactiveEl) inactiveEl.textContent = counts.inactive;
        if (subCountLabel) {
            subCountLabel.textContent = `${counts.total} records \u00B7 choose View or Edit to inspect facility details.`;
        }
    }

    function applyTableFilters() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedSt = statusFilter ? statusFilter.value : 'all';

        getRows().forEach((row) => {
            const searchStr = `${row.dataset.name} ${row.dataset.type} ${row.dataset.location}`.toLowerCase();
            const matchesKey = keyword === '' || searchStr.includes(keyword);
            const matchesSt = selectedSt === 'all' || row.dataset.status === selectedSt;
            row.hidden = !(matchesKey && matchesSt);
        });
    }

    function loadRowIntoEditor(row, modeLabel) {
        if (!row) return;
        isAddMode = false;
        selectedFacilityId = row.dataset.id;

        getRows().forEach((r) => r.classList.toggle('mgmt-row-selected', r === row));

        if (editorHeading) editorHeading.textContent = modeLabel === 'view' ? 'Facility details' : 'Edit facility';
        if (editorSubheading) editorSubheading.textContent = `Selected record \u00B7 ${row.dataset.name}`;

        nameInput.value = row.dataset.name || '';
        typeSelect.value = row.dataset.type || 'Sports court';
        locationInput.value = row.dataset.location || '';
        statusSelect.value = row.dataset.status || 'active';

        const readOnly = modeLabel === 'view';
        nameInput.readOnly = readOnly;
        locationInput.readOnly = readOnly;

        syncApprovalIndicator();
    }

    function renderRowCells(row) {
        const name = row.dataset.name;
        const type = row.dataset.type;
        const location = row.dataset.location;
        const status = row.dataset.status;
        const badgeInfo = formatStatusBadge(status);
        const approvalHtml =
            '<span class="cell-secondary approval-required-text">Required</span><span class="cell-tertiary approval-required-text">Admin BM</span>';

        const deactivateHtml =
            status === 'inactive'
                ? '<span class="table-link-muted">Already inactive</span>'
                : '<button type="button" class="table-link-btn table-link-danger" data-action="deactivate">Deactivate</button>';

        row.innerHTML = `
            <td>
                <span class="cell-primary">${name}</span>
                <span class="cell-secondary">${type}</span>
                <span class="cell-tertiary">${location}</span>
            </td>
            <td><span class="${badgeInfo.cls}">${badgeInfo.text}</span></td>
            <td>${approvalHtml}</td>
            <td>
                <div class="mgmt-actions-cell">
                    <div class="mgmt-inline-links">
                        <button type="button" class="table-link-btn table-link-primary" data-action="view">View</button>
                        <button type="button" class="table-link-btn table-link-primary" data-action="edit">Edit</button>
                    </div>
                    ${deactivateHtml}
                </div>
            </td>
        `;
    }

    tableBody.addEventListener('click', (event) => {
        const actionBtn = event.target.closest('[data-action]');
        if (!actionBtn) return;

        const row = actionBtn.closest('tr');
        if (!row) return;

        const action = actionBtn.dataset.action;
        if (action === 'view' || action === 'edit') {
            loadRowIntoEditor(row, action);
        } else if (action === 'deactivate') {
            row.dataset.status = 'inactive';
            renderRowCells(row);
            if (selectedFacilityId === row.dataset.id) {
                statusSelect.value = 'inactive';
            }
            updateFacilityStats();
            applyTableFilters();
            if (toastTitle && toastText) {
                toastTitle.textContent = `Facility deactivated \u00B7 ${row.dataset.name}`;
                toastText.textContent = `${row.dataset.name} is now Inactive and disabled for new booking requests.`;
            }
        }
    });

    if (addFacilityBtn) {
        addFacilityBtn.addEventListener('click', () => {
            isAddMode = true;
            selectedFacilityId = '';
            getRows().forEach((r) => r.classList.remove('mgmt-row-selected'));

            if (editorHeading) editorHeading.textContent = 'Add facility';
            if (editorSubheading) editorSubheading.textContent = 'Create a new campus facility record';

            nameInput.readOnly = false;
            locationInput.readOnly = false;
            nameInput.value = '';
            typeSelect.value = 'Sports court';
            locationInput.value = '';
            statusSelect.value = 'active';
            syncApprovalIndicator();
            nameInput.focus();
        });
    }

    if (discardBtn) {
        discardBtn.addEventListener('click', () => {
            const currentRow =
                tableBody.querySelector(`tr[data-id="${selectedFacilityId}"]`) || tableBody.querySelector('tr[data-id="fac-1"]');
            if (currentRow) {
                loadRowIntoEditor(currentRow, 'edit');
            }
        });
    }

    typeSelect.addEventListener('change', syncApprovalIndicator);
    if (searchInput) searchInput.addEventListener('input', applyTableFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyTableFilters);

    editorForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const trimmedName = nameInput.value.trim();
        const trimmedLocation = locationInput.value.trim();
        if (!trimmedName || !trimmedLocation) return;

        if (isAddMode) {
            const newId = `fac-${Date.now()}`;
            const newRow = document.createElement('tr');
            newRow.dataset.id = newId;
            newRow.dataset.name = trimmedName;
            newRow.dataset.type = typeSelect.value;
            newRow.dataset.location = trimmedLocation;
            newRow.dataset.status = statusSelect.value;
            renderRowCells(newRow);
            tableBody.appendChild(newRow);
            loadRowIntoEditor(newRow, 'edit');
            if (toastTitle && toastText) {
                toastTitle.textContent = `New facility added \u00B7 ${trimmedName}`;
                toastText.textContent = 'The facility record has been added to Campus facilities.';
            }
        } else {
            const targetRow = tableBody.querySelector(`tr[data-id="${selectedFacilityId}"]`);
            if (targetRow) {
                targetRow.dataset.name = trimmedName;
                targetRow.dataset.type = typeSelect.value;
                targetRow.dataset.location = trimmedLocation;
                targetRow.dataset.status = statusSelect.value;
                renderRowCells(targetRow);
                loadRowIntoEditor(targetRow, 'edit');
            }
            if (toastTitle && toastText) {
                toastTitle.textContent = `Changes saved \u00B7 ${trimmedName}`;
                toastText.textContent = 'Facility information has been updated successfully.';
            }
        }

        updateFacilityStats();
        applyTableFilters();
    });

    syncApprovalIndicator();
    updateFacilityStats();
}

document.addEventListener('DOMContentLoaded', () => {
    initFacilityManagement();
});
