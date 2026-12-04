// ==========================================
// FITUR: Review Pengajuan Auditorium (Approve / Reject)
// LOKASI HTML: admin_pages/requests-admin.html
// ==========================================
const AUDITORIUM_REQUESTS = {
    'PB-261021-014': {
        id: 'PB-261021-014',
        facilityName: 'Auditorium 1',
        facilitySub: 'Main Building \u00B7 Level 2 \u00B7 Admin BM approval required',
        dateFull: 'Saturday, 24 Oct 2026',
        dateShort: '24 Oct',
        timeWib: '13:00\u201316:00 WIB',
        timeRange: '13:00\u201316:00',
        duration: '3 hours',
        purposeTitle: 'Student leadership seminar',
        purposeDesc:
            'A student-led leadership seminar for 80 participants, organized by the Student Executive Board. Activities include a keynote session, group discussion and closing presentation.',
        requesterName: 'Nadia Putri',
        requesterNim: 'NIM 2024010123 \u00B7 Informatics',
        requesterOrg: 'Student Executive Board',
        requesterEmail: 'nadia.putri@student.pradita.ac.id',
        requesterPhone: '0812 3456 7890',
        submittedAt: 'Submitted 21 Oct 2026 at 09:15 WIB'
    },
    'PB-261021-013': {
        id: 'PB-261021-013',
        facilityName: 'Auditorium 2',
        facilitySub: 'Main Building \u00B7 Level 3 \u00B7 Admin BM approval required',
        dateFull: 'Tuesday, 27 Oct 2026',
        dateShort: '27 Oct',
        timeWib: '09:00\u201311:00 WIB',
        timeRange: '09:00\u201311:00',
        duration: '2 hours',
        purposeTitle: 'Design society assembly',
        purposeDesc:
            'Monthly general assembly and portfolio showcase for 60 Visual Communication Design students, including guest speaker sharing.',
        requesterName: 'Dimas Saputra',
        requesterNim: 'NIM 2024020088 \u00B7 Visual Design',
        requesterOrg: 'Pradita Design Society',
        requesterEmail: 'dimas.saputra@student.pradita.ac.id',
        requesterPhone: '0813 8890 4412',
        submittedAt: 'Submitted 21 Oct 2026 at 08:40 WIB'
    }
};

function initAuditoriumReview() {
    const approveBtn = document.getElementById('btn-approve-request');
    const rejectBtn = document.getElementById('btn-reject-request');
    if (!approveBtn || !rejectBtn) return;

    const params = new URLSearchParams(window.location.search);
    const reqId = params.get('id') || 'PB-261021-014';
    const record = AUDITORIUM_REQUESTS[reqId] || AUDITORIUM_REQUESTS['PB-261021-014'];

    const idHeading = document.getElementById('request-id-heading');
    const facilityNameEl = document.getElementById('request-facility-name');
    const facilitySubEl = document.getElementById('request-facility-sub');
    const dateValue = document.getElementById('request-date-value');
    const timeValue = document.getElementById('request-time-value');
    const durationNote = document.getElementById('request-duration-note');
    const purposeTitle = document.getElementById('request-purpose-title');
    const purposeDesc = document.getElementById('request-purpose-desc');
    const requesterName = document.getElementById('requester-name');
    const requesterNim = document.getElementById('requester-nim');
    const requesterOrg = document.getElementById('requester-org');
    const requesterEmail = document.getElementById('requester-email');
    const requesterPhone = document.getElementById('requester-phone');
    const auditNote = document.getElementById('request-audit-note');
    const conflictText = document.getElementById('conflict-check-text');

    if (idHeading) idHeading.textContent = record.id;
    if (facilityNameEl) facilityNameEl.textContent = record.facilityName;
    if (facilitySubEl) facilitySubEl.textContent = record.facilitySub;
    if (dateValue) dateValue.textContent = record.dateFull;
    if (timeValue) timeValue.textContent = record.timeWib;
    if (durationNote) durationNote.textContent = `${record.duration} \u00B7 time held while Pending`;
    if (purposeTitle) purposeTitle.textContent = record.purposeTitle;
    if (purposeDesc) purposeDesc.textContent = record.purposeDesc;
    if (requesterName) requesterName.textContent = record.requesterName;
    if (requesterNim) requesterNim.textContent = record.requesterNim;
    if (requesterOrg) requesterOrg.textContent = record.requesterOrg;
    if (requesterEmail) requesterEmail.textContent = record.requesterEmail;
    if (requesterPhone) requesterPhone.textContent = record.requesterPhone;
    if (auditNote) auditNote.textContent = `${record.submittedAt} \u00B7 No decision recorded`;
    if (conflictText) {
        conflictText.textContent = `${record.dateShort} \u00B7 ${record.timeRange} is held by this request. No other Pending or Approved booking conflicts for ${record.facilityName}.`;
    }

    const statusBadge = document.getElementById('request-status-badge');
    const stateBanner = document.getElementById('request-state-banner');
    const stateIcon = document.getElementById('request-state-icon');
    const stateTitle = document.getElementById('request-state-title');
    const stateText = document.getElementById('request-state-text');
    const noteInput = document.getElementById('decision-note');
    const previewApproved = document.getElementById('preview-approved');
    const previewRejected = document.getElementById('preview-rejected');

    function applyDecision(decision) {
        const isApproved = decision === 'approved';
        const note = noteInput ? noteInput.value.trim() : '';

        if (statusBadge) {
            statusBadge.className = isApproved ? 'badge badge-approved' : 'badge badge-rejected';
            statusBadge.textContent = isApproved ? 'Approved' : 'Rejected';
        }

        if (durationNote) {
            durationNote.textContent = isApproved
                ? `${record.duration} \u00B7 reserved for this event`
                : `${record.duration} \u00B7 time slot released`;
        }

        if (auditNote) {
            const actionLabel = isApproved ? 'Approved by Rina Wulandari (Admin BM)' : 'Rejected by Rina Wulandari (Admin BM)';
            auditNote.textContent = `${record.submittedAt} \u00B7 ${actionLabel}`;
        }

        if (stateBanner && stateIcon && stateTitle && stateText) {
            stateBanner.className = isApproved ? 'alert alert-success' : 'alert alert-danger';
            stateIcon.src = isApproved
                ? '../images/check-circle-green-icon.svg'
                : '../images/alert-circle-red-icon.svg';
            stateTitle.textContent = isApproved
                ? `Decision recorded \u00B7 ${record.id} is now Approved`
                : `Decision recorded \u00B7 ${record.id} is now Rejected`;

            const noteSuffix = note ? ` Note to requester: "${note}"` : '';
            stateText.textContent = isApproved
                ? `Request approved successfully. ${record.dateShort}, ${record.timeRange} at ${record.facilityName} remains blocked for this event.${noteSuffix}`
                : `Request rejected. ${record.dateShort}, ${record.timeRange} at ${record.facilityName} has been released for new bookings.${noteSuffix}`;
        }

        if (previewApproved && previewRejected) {
            previewApproved.classList.toggle('outcome-selected-ring', isApproved);
            previewRejected.classList.toggle('outcome-selected-ring', !isApproved);
        }
    }

    approveBtn.addEventListener('click', () => applyDecision('approved'));
    rejectBtn.addEventListener('click', () => applyDecision('rejected'));
}

document.addEventListener('DOMContentLoaded', () => {
    initAuditoriumReview();
});
