<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_MAHASISWA); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Riwayat booking milik user yang login (dari database)
// ---------------------------------------------------------------------------
$bookings = bookings_for_user((int) $user['user_id']);

$counts = array_fill_keys(BOOKING_STATUSES, 0);
$months = [];   // 'YYYY-MM' => 'December 2026' untuk filter bulan
$details = [];  // data modal detail per booking_id (dibaca history.js)

foreach ($bookings as $b) {
    $counts[$b['status']]++;
    $monthKey = substr($b['tanggal_pinjam'], 0, 7);
    $months[$monthKey] = date('F Y', strtotime($b['tanggal_pinjam']));

    $details[$b['booking_id']] = [
        'code'      => booking_code($b),
        'status'    => strtolower($b['status']),
        'facility'  => $b['nama_fasilitas'],
        'location'  => $b['lokasi'],
        'date'      => format_date_long($b['tanggal_pinjam']),
        'time'      => format_time_range($b['jam_mulai'], $b['jam_selesai']) . ' WIB ('
                       . format_duration($b['jam_mulai'], $b['jam_selesai']) . ')',
        'submitted' => format_datetime($b['created_at']),
        'reviewer'  => match ($b['status']) {
            'Approved', 'Rejected' => ($b['pemutus_nama'] ?? 'Admin BM') . ' · Admin BM',
            'Cancelled'            => 'Cancelled by you',
            default                => 'Awaiting Admin BM review',
        },
        'decidedAt' => $b['status'] === 'Pending' ? '' : format_datetime($b['updated_at']),
        'purpose'   => $b['keperluan'],
        'note'      => (string) ($b['catatan_admin'] ?? ''),
    ];
}
krsort($months);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>My Booking History · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script>window.PCBS_HISTORY = <?= json_encode($details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?: '{}' ?>;</script>
        <script src="../assets/js/history.js" defer></script>
    </head>
    <body data-role="student">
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
                    <span class="nav-section-title">STUDENT WORKSPACE</span>
                    <ul class="side-link">
                        <li>
                            <a href="dashboard.php">
                                <img src="../assets/images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="facilities.php">
                                <img src="../assets/images/browse-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/browse-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Browse facilities</span>
                            </a>
                        </li>
                        <li>
                            <a href="booking.php">
                                <img src="../assets/images/booking-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/booking-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">New booking</span>
                            </a>
                        </li>
                        <li class="side-active">
                            <a href="history.php">
                                <img src="../assets/images/history-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/history-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">My booking history</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <div class="side-card side-announcement">
                    <img src="../assets/images/shield-check-icon.svg" class="icon-images side-icon" alt="shield-check">
                    <span class="nav-section-title">Your space to play &amp; gather</span>
                    <p class="card-text">
                        Submit your booking request online.<br>
                        All facility bookings are reviewed by Admin BM.
                    </p>
                </div>

                <div class="side-card side-logout">
                    <a href="facilities.php">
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
                            <li><a href="history.php">My booking history</a></li>
                        </ul>
                    </div>
                    <div class="topbar-content topbar-right">
                        <div class="topbar-date">
                            <span id="current-date"><?= date('D, d M Y') ?></span>
                        </div>
                        <span class="topbar-divider">|</span>
                        <div class="topbar-user">
                            <div class="topbar-user-icon">
                                <img src="../assets/images/user-icon.svg" alt="user-icon">
                            </div>
                            <div class="topbar-user-name">
                                <span id="nama-user"></span>
                                <div class="topbar-user-role">
                                    <span id="role-user"></span>
                                    <span>&bull;</span>
                                    <span id="nim-user"></span>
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
                                    <h1>My booking history</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Follow your requests, check decisions and manage bookings that are still Pending.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="booking.php" class="action-button action-button-booking">
                                    <img src="../assets/images/plus-white-icon.svg" alt="">
                                    New booking
                                </a>
                            </div>
                        </div>
                    </section>

                    <!-- 2. MAIN BOOKING HISTORY CARD (dari database) -->
                    <section class="card card-history">
                        <div class="status-tabs">
                            <button type="button" class="status-tab active" data-filter="all">
                                All bookings <span id="count-all"><?= count($bookings) ?></span>
                            </button>
                            <?php foreach (BOOKING_STATUSES as $s): ?>
                                <button type="button" class="status-tab" data-filter="<?= strtolower($s) ?>">
                                    <?= $s ?> <span id="count-<?= strtolower($s) ?>"><?= $counts[$s] ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="history-filters">
                            <div class="form-group">
                                <div class="label-wrapper">
                                    <label for="history-search">Search your bookings</label>
                                </div>
                                <div class="input-wrapper">
                                    <input type="text" id="history-search" placeholder="Search booking ID, facility or purpose">
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper">
                                    <label for="history-date-filter">Booking month</label>
                                </div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="history-date-filter">
                                        <option value="all">All months</option>
                                        <?php foreach ($months as $value => $label): ?>
                                            <option value="<?= e($value) ?>"><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <button type="button" id="history-reset-btn" class="action-button action-button-outline">
                                Reset
                            </button>
                        </div>

                        <p class="history-click-hint">
                            Click any booking row or <strong>Details</strong> button to inspect full booking info and notes.
                        </p>

                        <div class="table-responsive">
                            <table class="data-table history-table">
                                <thead>
                                    <tr>
                                        <th>FACILITY / BOOKING ID</th>
                                        <th>DATE</th>
                                        <th>TIME (WIB)</th>
                                        <th>PURPOSE</th>
                                        <th>STATUS</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $b): [$cls, $txt] = booking_status_badge($b['status']); $code = booking_code($b); ?>
                                        <tr data-id="<?= (int) $b['booking_id'] ?>"
                                            data-status="<?= strtolower($b['status']) ?>"
                                            data-month="<?= substr($b['tanggal_pinjam'], 0, 7) ?>"
                                            data-search="<?= e($b['nama_fasilitas'] . ' ' . $code . ' ' . $b['keperluan']) ?>">
                                            <td>
                                                <span class="cell-primary"><?= e($b['nama_fasilitas']) ?></span>
                                                <span class="cell-secondary"><?= e($code) ?></span>
                                            </td>
                                            <td><?= e(format_date_short($b['tanggal_pinjam'])) ?></td>
                                            <td><?= e(format_time_range($b['jam_mulai'], $b['jam_selesai'])) ?></td>
                                            <td><?= e(mb_strimwidth($b['keperluan'], 0, 70, '…')) ?></td>
                                            <td><span class="<?= $cls ?>"><?= $txt ?></span></td>
                                            <td>
                                                <div class="history-row-actions">
                                                    <button type="button" class="action-button action-button-outline btn-view-detail">
                                                        Details
                                                    </button>
                                                    <?php if ($b['status'] === 'Pending'): ?>
                                                        <form method="POST" action="../../backend/actions/booking_cancel.php" class="history-cancel-form"
                                                              data-code="<?= e($code) ?>">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
                                                            <button type="submit" class="action-button action-button-outline btn-cancel-booking">
                                                                Cancel
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="history-empty-row" <?= $bookings ? 'hidden' : '' ?>>
                                        <td colspan="6" class="history-empty">
                                            <?php if ($bookings): ?>
                                                <strong>No bookings match your filters</strong>
                                                <span>Try another status tab, month or keyword.</span>
                                            <?php else: ?>
                                                <strong>You have no bookings yet</strong>
                                                <span>Your requests will appear here after you submit a booking.</span>
                                                <a href="booking.php" class="action-button action-button-booking">New booking</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="table-pagination">
                            <span id="history-record-summary">
                                <?= $bookings ? 'Showing ' . count($bookings) . ' of ' . count($bookings) . ' records' : 'No records' ?>
                            </span>
                        </div>
                    </section>

                    <!-- 3. CANCELLATION RULE BANNER -->
                    <div class="alert alert-info history-policy-banner">
                        <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                        <div class="alert-body">
                            <strong class="alert-title">Only Pending can be cancelled</strong>
                            <p class="alert-text">
                                Approved, Rejected and Cancelled bookings have no cancellation action. A cancelled request releases its time slot.
                            </p>
                        </div>
                    </div>
                </main>

                <footer class="app-footer">
                    <span>PCBS &middot; Pradita University &middot; Building Management</span>
                    <span>Academic project proposal &middot; 2026</span>
                </footer>
            </div>
        </div>

        <!-- BOOKING DETAIL MODAL -->
        <div id="booking-detail-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-booking-id" hidden>
            <div class="card card-modal">
                <div class="modal-header">
                    <div class="modal-header-left">
                        <span class="outcome-label">BOOKING DETAILS</span>
                        <h2 id="modal-booking-id"></h2>
                    </div>
                    <div class="modal-header-right">
                        <span id="modal-status-badge" class="badge badge-approved">Approved</span>
                        <button type="button" id="modal-close-btn" class="modal-close-btn" aria-label="Close modal">
                            <img src="../assets/images/x-gray-icon.svg" alt="">
                        </button>
                    </div>
                </div>

                <div class="modal-facility-block">
                    <h3 id="modal-facility"></h3>
                    <p id="modal-location"></p>
                </div>

                <div class="modal-meta-grid">
                    <div>
                        <span class="outcome-id-label">BOOKING DATE</span>
                        <span id="modal-date" class="cell-primary"></span>
                    </div>
                    <div>
                        <span class="outcome-id-label">TIME (WIB)</span>
                        <span id="modal-time" class="cell-primary"></span>
                    </div>
                    <div>
                        <span class="outcome-id-label">SUBMITTED ON</span>
                        <span id="modal-submitted" class="cell-primary"></span>
                    </div>
                    <div>
                        <span class="outcome-id-label">REVIEWED BY</span>
                        <span id="modal-reviewer" class="cell-primary"></span>
                    </div>
                </div>

                <div class="modal-purpose-box">
                    <span class="outcome-id-label">PURPOSE OF BOOKING</span>
                    <p id="modal-purpose"></p>
                </div>

                <div id="modal-notes-alert" class="alert alert-success">
                    <img id="modal-notes-icon" src="../assets/images/check-circle-green-icon.svg" alt="" class="alert-icon">
                    <div class="alert-body">
                        <strong id="modal-notes-title" class="alert-title"></strong>
                        <p id="modal-notes-text" class="alert-text"></p>
                    </div>
                </div>

                <div class="modal-footer">
                    <form id="modal-cancel-form" method="POST" action="../../backend/actions/booking_cancel.php" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" id="modal-cancel-booking-id" value="">
                        <button type="submit" id="modal-cancel-booking-btn" class="action-button action-button-danger">
                            Cancel request
                        </button>
                    </form>
                    <button type="button" id="modal-footer-close-btn" class="action-button action-button-outline">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </body>
</html>
