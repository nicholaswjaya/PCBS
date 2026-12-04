// ==========================================
// FITUR: Review Pengajuan Auditorium (Approve / Reject)
// LOKASI HTML: frontend/admin/request-review.php
//
// Detail request dirender PHP dari database. Keputusan dikirim lewat
// form POST ke backend/actions/booking_decide.php. JS hanya menambahkan:
//   - konfirmasi sebelum keputusan dikirim
//   - sorotan pada kartu "If approved / If rejected" saat tombol di-hover
// ==========================================
function initAuditoriumReview() {
    const form = document.getElementById('decision-form');
    if (!form) return; // request sudah diputuskan, form tidak ditampilkan

    const approveBtn = document.getElementById('btn-approve-request');
    const rejectBtn = document.getElementById('btn-reject-request');
    const noteInput = document.getElementById('decision-note');
    const code = document.getElementById('request-id-heading')?.textContent.trim() || 'this request';
    const previewApproved = document.getElementById('preview-approved');
    const previewRejected = document.getElementById('preview-rejected');

    function highlight(decision) {
        if (!previewApproved || !previewRejected) return;
        previewApproved.classList.toggle('outcome-selected-ring', decision === 'approve');
        previewRejected.classList.toggle('outcome-selected-ring', decision === 'reject');
    }

    [approveBtn, rejectBtn].forEach((btn) => {
        if (!btn) return;
        btn.addEventListener('mouseenter', () => highlight(btn.value));
        btn.addEventListener('focus', () => highlight(btn.value));
        btn.addEventListener('mouseleave', () => highlight(null));
    });

    form.addEventListener('submit', (event) => {
        // event.submitter = tombol yang diklik (approve / reject)
        const decision = event.submitter ? event.submitter.value : '';
        const hasNote = noteInput && noteInput.value.trim() !== '';

        let message = decision === 'approve' ? `Approve ${code}?` : `Reject ${code}?`;
        if (decision === 'reject' && !hasNote) {
            message += '\n\nTip: add a short note so the student knows why.';
        }

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initAuditoriumReview();
});
