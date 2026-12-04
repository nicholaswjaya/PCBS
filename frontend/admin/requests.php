<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_ADMIN); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Daftar booking yang menunggu keputusan Admin BM (status Pending)
// ---------------------------------------------------------------------------
$requests = bookings_pending();

$today    = date('Y-m-d');
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$stats = ['total' => count($requests), 'week' => 0, 'past' => 0, 'conflict' => 0];

foreach ($requests as &$r) {
    $r['is_past']   = booking_is_past($r);
    $r['conflicts'] = booking_conflicts(
        (int) $r['facility_id'], $r['tanggal_pinjam'], $r['jam_mulai'], $r['jam_selesai'], (int) $r['booking_id']
    );

    if ($r['is_past']) {
        $stats['past']++;
    } elseif ($r['tanggal_pinjam'] <= $nextWeek) {
        $stats['week']++;
    }
    if ($r['conflicts']) {
        $stats['conflict']++;
    }
}
unset($r);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Auditorium Requests · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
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
                                    <h1>Auditorium requests</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Booking requests waiting for an Admin BM decision. Choose Review to open the full request.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 2. RINGKASAN REQUEST (dari database) -->
                    <section class="facility-admin-stats">
                        <div class="card card-stat-inline">
                            <span class="stat-inline-num"><?= $stats['total'] ?></span>
                            <span class="stat-inline-label">Awaiting review</span>
                        </div>
                        <div class="card card-stat-inline">
                            <span class="stat-inline-num"><?= $stats['week'] ?></span>
                            <span class="stat-inline-label">Events in next 7 days</span>
                        </div>
                        <div class="card card-stat-inline">
                            <span class="stat-inline-num"><?= $stats['conflict'] ?></span>
                            <span class="stat-inline-label">Overlapping requests</span>
                        </div>
                        <div class="card card-stat-inline">
                            <span class="stat-inline-num"><?= $stats['past'] ?></span>
                            <span class="stat-inline-label">Event date passed</span>
                        </div>
                    </section>

                    <!-- 3. DAFTAR REQUEST PENDING -->
                    <section class="requests-list-section">
                        <div class="card card-recent">
                            <div class="card-title card-title-large">
                                <h2>Pending requests</h2>
                                <p>
                                    <?= $stats['total'] ?> <?= $stats['total'] === 1 ? 'request' : 'requests' ?>
                                    &middot; sorted by event date, nearest first.
                                </p>
                            </div>

                            <?php if ($requests): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>REQUESTER / BOOKING ID</th>
                                            <th>FACILITY</th>
                                            <th>EVENT SCHEDULE</th>
                                            <th>SUBMITTED</th>
                                            <th>STATUS</th>
                                            <th>ACTION</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($requests as $r):
                                            $reviewUrl = 'request-review.php?id=' . (int) $r['booking_id'];
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="cell-primary"><?= e($r['peminjam_nama']) ?></span>
                                                <span class="cell-secondary"><?= e(booking_code($r)) ?> &middot; NIM <?= e($r['peminjam_nim']) ?></span>
                                            </td>
                                            <td>
                                                <span class="cell-primary"><?= e($r['nama_fasilitas']) ?></span>
                                                <span class="cell-secondary"><?= e(facility_type_label($r['jenis_fasilitas'])) ?></span>
                                            </td>
                                            <td>
                                                <span class="cell-primary"><?= e(format_date_short($r['tanggal_pinjam'])) ?></span>
                                                <span class="cell-secondary">
                                                    <?= e(format_time_range($r['jam_mulai'], $r['jam_selesai'])) ?>
                                                    &middot; <?= e(format_duration($r['jam_mulai'], $r['jam_selesai'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="cell-secondary"><?= e(format_datetime($r['created_at'])) ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-pending">Pending</span>
                                                <?php if ($r['is_past']): ?>
                                                    <span class="request-flag request-flag-danger">Event date passed</span>
                                                <?php elseif ($r['conflicts']): ?>
                                                    <span class="request-flag request-flag-warning">
                                                        Overlaps <?= count($r['conflicts']) ?> <?= count($r['conflicts']) === 1 ? 'booking' : 'bookings' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="<?= e($reviewUrl) ?>" class="action-button action-button-outline btn-table-review">
                                                    Review
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-success">
                                <img src="../assets/images/check-circle-green-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">All caught up</strong>
                                    <p class="alert-text">There are no booking requests waiting for review.</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="alert alert-info">
                            <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title">Pending requests hold their time slot</strong>
                                <p class="alert-text">
                                    Every new booking starts as Pending. A Pending request blocks the slot until it is approved, rejected or cancelled by the student.
                                </p>
                            </div>
                        </div>
                    </section>
                </main>

                <footer class="app-footer">
                    <span>PCBS &middot; Pradita University &middot; Building Management</span>
                    <span>Academic project proposal &middot; 2026</span>
                </footer>
            </div>
        </div>
    </body>
</html>
