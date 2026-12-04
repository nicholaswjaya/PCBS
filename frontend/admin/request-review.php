<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_ADMIN); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Detail satu request booking dari database (?id=booking_id)
// ---------------------------------------------------------------------------
$bookingId = int_param($_GET, 'id');
$req = $bookingId > 0 ? booking_find_detail($bookingId) : null;

if ($req === null) {
    flash_set('danger', 'Request tidak ditemukan', 'Pilih request dari daftar di bawah ini.');
    redirect('frontend/admin/requests.php');
}

$code       = booking_code($req);
$isPending  = $req['status'] === 'Pending';
$isPast     = booking_is_past($req);
$timeRange  = format_time_range($req['jam_mulai'], $req['jam_selesai']);
$duration   = format_duration($req['jam_mulai'], $req['jam_selesai']);
$dateShort  = date('j M', strtotime($req['tanggal_pinjam']));
[$badgeClass, $badgeText] = booking_status_badge($req['status']);

$conflicts = booking_conflicts(
    (int) $req['facility_id'], $req['tanggal_pinjam'], $req['jam_mulai'], $req['jam_selesai'], (int) $req['booking_id']
);
$approvedConflicts = array_filter($conflicts, fn ($c) => $c['status'] === 'Approved');

// Checklist review: hasil pemeriksaan sungguhan, bukan teks statis
$checks = [
    ['ok' => $req['status_operasional'] === 'Aktif',
     'text' => $req['status_operasional'] === 'Aktif' ? 'Facility is active and accepts requests' : 'Facility is ' . facility_status_badge($req['status_operasional'])[1] . ' — cannot be approved'],
    ['ok' => !$isPast,
     'text' => $isPast ? 'Event date has already passed' : 'Event date is today or later'],
    ['ok' => $req['jam_mulai'] >= OPERATING_OPEN && $req['jam_selesai'] <= OPERATING_CLOSE,
     'text' => 'Time is within operating hours (' . FACILITY_OPERATING_HOURS . ')'],
    ['ok' => !$approvedConflicts,
     'text' => $approvedConflicts ? 'Slot overlaps an approved booking' : 'No approved booking in this slot'],
];
$canApprove = $isPending && $checks[0]['ok'] && $checks[1]['ok'] && $checks[3]['ok'];

$durationNote = match ($req['status']) {
    'Pending'  => "{$duration} · time held while Pending",
    'Approved' => "{$duration} · reserved for this event",
    default    => "{$duration} · time slot released",
};

$auditNote = 'Submitted ' . format_datetime($req['created_at']) . ' · ';
$auditNote .= match ($req['status']) {
    'Approved', 'Rejected' => $req['status'] . ' by ' . ($req['pemutus_nama'] ?? 'Admin BM') . ' on ' . format_datetime($req['updated_at']),
    'Cancelled'            => 'Cancelled by the requester on ' . format_datetime($req['updated_at']),
    default                => 'No decision recorded',
};
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Review Auditorium Request · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script src="../assets/js/admin-requests.js" defer></script>
    </head>
    <body data-role="admin">
        <div class="app-container">
            <aside class="sidebar">
                <div class="navbar navbar-content">
                    <div class="icon-images side-icon">
                        <img src="../assets/images/graduation-cap.svg" alt="PCBS logo">
                    </div>
                    <div class="brand">
                        <p>
                            <span class="icon-title side-title">PCBS</span><br>
                            <span class="icon-subtitle side-subtitle">PRADITA UNIVERSITY</span>
                        </p>
                    </div>
                </div>

                <nav class="side-card side-nav">
                    <span class="nav-section-title">ADMIN BM WORKSPACE</span>
                    <ul class="side-link">
                        <li>
                            <a href="dashboard.php">
                                <img src="../assets/images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li class="side-active">
                            <a href="requests.php">
                                <img src="../assets/images/requests-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/requests-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Auditorium requests</span>
                            </a>
                        </li>
                        <li>
                            <a href="facilities.php">
                                <img src="../assets/images/facility-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/facility-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Facility management</span>
                            </a>
                        </li>
                        <li>
                            <a href="recap.php">
                                <img src="../assets/images/recap-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/recap-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Booking recap</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <div class="side-card side-announcement">
                    <img src="../assets/images/shield-check-icon.svg" class="icon-images side-icon" alt="shield-check">
                    <span class="nav-section-title">A well-managed campus</span>
                    <p class="card-text">
                        Review auditorium requests and keep facility information up to date.
                    </p>
                </div>

                <div class="side-card side-logout">
                    <a href="recap.php">
                        <span class="side-link-title">Booking guide</span>
                    </a>
                    <a href="<?= e(url('backend/auth/logout.php?token=' . csrf_token())) ?>">
                        <img src="../assets/images/logout-icon.svg" class="icon icon-default" alt="logout">
                        <span class="side-link-title">Sign out</span>
                    </a>
                </div>
            </aside>

            <div class="main-wrapper">
                <header class="topbar">
                    <div class="topbar-content topbar-left">
                        <ul class="breadcrump">
                            <li>PCBS</li>
                            <li>&rsaquo;</li>
                            <li><a href="requests.php">Auditorium requests</a></li>
                            <li>&rsaquo;</li>
                            <li><?= e($code) ?></li>
                        </ul>
                    </div>
                    <div class="topbar-content topbar-right">
                        <div class="topbar-date">
                            <span id="current-date"><?= date('D, d M Y') ?></span>
                        </div>
                        <span class="topbar-divider">|</span>
                        <div class="topbar-user">
                            <div class="topbar-user-icon" id="initials-user"></div>
                            <div class="topbar-user-name">
                                <span id="nama-user"></span>
                                <div class="topbar-user-role">
                                    <span id="role-user"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="page-content">
                <div class="page-flash"><?= render_flash() ?></div>
                    <!-- 1. PAGE INTRO HEADER -->
                    <section class="dashboard-header">
                        <div class="dashboard-content">
                            <div class="dashboard-intro">
                                <div class="dashboard-intro-title">
                                    <h1>Review auditorium request</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Confirm the request details before making an approval decision.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="requests.php" class="action-button action-button-booking action-button-outline">
                                    Back to requests
                                </a>
                            </div>
                        </div>
                    </section>

                    <!-- 2. REQUEST DETAIL & DECISION PANEL (dari database) -->
                    <section class="review-layout">
                        <div class="review-main-col">
                            <article class="card card-request-detail">
                                <div class="request-top-row">
                                    <div class="request-top-id">
                                        <span class="outcome-label">BOOKING REQUEST</span>
                                        <h2 id="request-id-heading"><?= e($code) ?></h2>
                                    </div>
                                    <span id="request-status-badge" class="<?= $badgeClass ?>"><?= $badgeText ?></span>
                                </div>

                                <div class="request-facility-row">
                                    <div class="request-facility-icon">
                                        <img src="../assets/images/presentation-blue-icon.svg" alt="">
                                    </div>
                                    <div class="request-facility-text">
                                        <h2 id="request-facility-name"><?= e($req['nama_fasilitas']) ?></h2>
                                        <p id="request-facility-sub">
                                            <?= e($req['lokasi']) ?>
                                            <?= $req['kapasitas'] ? '&middot; up to ' . (int) $req['kapasitas'] . ' people' : '' ?>
                                            &middot; Admin BM approval required
                                        </p>
                                    </div>
                                </div>

                                <div class="request-meta-grid">
                                    <div>
                                        <span id="request-date-value" class="cell-primary"><?= e(format_date_long($req['tanggal_pinjam'])) ?></span>
                                        <span class="cell-secondary">Booking date</span>
                                    </div>
                                    <div>
                                        <span id="request-time-value" class="cell-primary"><?= e($timeRange) ?> WIB</span>
                                        <span id="request-duration-note" class="cell-secondary"><?= e($durationNote) ?></span>
                                    </div>
                                </div>

                                <div class="request-purpose-box">
                                    <span class="outcome-label">PURPOSE OF BOOKING</span>
                                    <p id="request-purpose-desc"><?= nl2br(e($req['keperluan'])) ?></p>
                                </div>

                                <div class="request-requester-section">
                                    <span class="outcome-label">REQUESTER</span>
                                    <div class="request-meta-grid">
                                        <div>
                                            <span id="requester-name" class="cell-primary"><?= e($req['peminjam_nama']) ?></span>
                                            <span id="requester-nim" class="cell-secondary">NIM <?= e($req['peminjam_nim']) ?></span>
                                        </div>
                                        <div>
                                            <span id="requester-email" class="cell-primary"><?= e($req['peminjam_email']) ?></span>
                                            <span class="cell-secondary">University email</span>
                                        </div>
                                    </div>
                                </div>

                                <p id="request-audit-note" class="request-audit-note"><?= e($auditNote) ?></p>
                            </article>

                            <?php if ($isPending): ?>
                                <div id="request-state-banner" class="alert alert-info">
                                    <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                                    <div class="alert-body">
                                        <strong class="alert-title">This request is still Pending</strong>
                                        <p class="alert-text">
                                            The slot stays held until you approve or reject it. The student sees your decision and note in their booking history.
                                        </p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div id="request-state-banner" class="alert <?= $req['status'] === 'Approved' ? 'alert-success' : 'alert-danger' ?>">
                                    <img src="../assets/images/<?= $req['status'] === 'Approved' ? 'check-circle-green-icon.svg' : 'alert-circle-red-icon.svg' ?>" alt="" class="alert-icon">
                                    <div class="alert-body">
                                        <strong class="alert-title">Decision recorded &middot; <?= e($code) ?> is <?= e($req['status']) ?></strong>
                                        <p class="alert-text">
                                            <?= $req['catatan_admin'] ? 'Note to requester: "' . e($req['catatan_admin']) . '"' : 'No note was added.' ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="review-side-col">
                            <?php if ($isPending): ?>
                            <div class="card card-decision">
                                <div class="card-title card-title-large">
                                    <h2>Admin BM decision</h2>
                                    <p>Review the purpose and availability before deciding.</p>
                                </div>

                                <?php if (!$conflicts): ?>
                                    <div class="alert alert-success">
                                        <img src="../assets/images/check-circle-green-icon.svg" alt="" class="alert-icon">
                                        <div class="alert-body">
                                            <strong class="alert-title">No overlapping request</strong>
                                            <p id="conflict-check-text" class="alert-text">
                                                <?= e($dateShort) ?> &middot; <?= e($timeRange) ?> is held by this request. No other Pending or Approved booking conflicts for <?= e($req['nama_fasilitas']) ?>.
                                            </p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert <?= $approvedConflicts ? 'alert-danger' : 'alert-warning' ?>">
                                        <img src="../assets/images/<?= $approvedConflicts ? 'alert-circle-red-icon.svg' : 'info-amber-icon.svg' ?>" alt="" class="alert-icon">
                                        <div class="alert-body">
                                            <strong class="alert-title">
                                                Overlaps <?= count($conflicts) ?> <?= count($conflicts) === 1 ? 'booking' : 'bookings' ?>
                                            </strong>
                                            <p id="conflict-check-text" class="alert-text">
                                                <?php foreach ($conflicts as $c): ?>
                                                    <?= e(booking_code($c)) ?> &middot; <?= e($c['nama_lengkap']) ?> &middot;
                                                    <?= e(format_time_range($c['jam_mulai'], $c['jam_selesai'])) ?> (<?= e($c['status']) ?>)<br>
                                                <?php endforeach; ?>
                                                <?= $approvedConflicts
                                                    ? 'This slot is already approved for another booking, so this request can only be rejected.'
                                                    : 'Only one of the overlapping requests can be approved.' ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <form id="decision-form" method="POST" action="../../backend/actions/booking_decide.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="booking_id" value="<?= (int) $req['booking_id'] ?>">

                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="decision-note">Note to requester (optional)</label>
                                        </div>
                                        <div class="input-wrapper textarea-wrapper">
                                            <textarea id="decision-note" name="catatan_admin" maxlength="1000" placeholder="Add a note about your decision..."></textarea>
                                        </div>
                                        <span class="field-hint">A short reason is helpful if you reject a request.</span>
                                    </div>

                                    <div class="decision-actions">
                                        <button type="submit" name="decision" value="approve" id="btn-approve-request"
                                                class="action-button action-button-booking action-button-full"
                                                <?= $canApprove ? '' : 'disabled' ?>>
                                            <img src="../assets/images/check-white-icon.svg" alt="">
                                            Approve request
                                        </button>
                                        <button type="submit" name="decision" value="reject" id="btn-reject-request"
                                                class="action-button action-button-booking action-button-danger action-button-full">
                                            <img src="../assets/images/x-white-icon.svg" alt="">
                                            Reject request
                                        </button>
                                    </div>
                                    <?php if (!$canApprove): ?>
                                        <span class="field-hint">Approve is disabled because a review check below failed.</span>
                                    <?php endif; ?>
                                </form>
                            </div>
                            <?php endif; ?>

                            <div class="card card-checklist">
                                <h2>Review checklist</h2>
                                <ul class="checklist-items">
                                    <?php foreach ($checks as $check): ?>
                                        <li class="<?= $check['ok'] ? '' : 'checklist-failed' ?>">
                                            <img src="../assets/images/<?= $check['ok'] ? 'stats-approved-blue-icon.svg' : 'alert-circle-red-icon.svg' ?>" alt="">
                                            <span><?= e($check['text']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <?php if ($isPending): ?>
                    <!-- 3. ALTERNATIVE OUTCOME EXAMPLES -->
                    <section class="review-outcomes-section">
                        <span class="outcome-label">WHAT HAPPENS AFTER YOUR DECISION</span>
                        <div class="review-outcomes-grid">
                            <div id="preview-approved" class="alert alert-success">
                                <img src="../assets/images/check-circle-green-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">If approved &rarr; Approved</strong>
                                    <p class="alert-text">
                                        <?= e($dateShort) ?>, <?= e($timeRange) ?> stays blocked for this event. The new status appears in the student's history and the recap.
                                    </p>
                                </div>
                            </div>

                            <div id="preview-rejected" class="alert alert-danger">
                                <img src="../assets/images/alert-circle-red-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">If rejected &rarr; Rejected</strong>
                                    <p class="alert-text">
                                        <?= e($dateShort) ?>, <?= e($timeRange) ?> is released for new bookings. The decision and note appear in history and recap.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>
                    <?php endif; ?>
                </main>

                <footer class="app-footer">
                    <span>PCBS &middot; Pradita University &middot; Building Management</span>
                    <span>Academic project proposal &middot; 2026</span>
                </footer>
            </div>
        </div>
    </body>
</html>
