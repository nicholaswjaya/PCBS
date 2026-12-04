<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_MAHASISWA); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Ringkasan dashboard dari booking milik user yang login
// ---------------------------------------------------------------------------
$bookings = bookings_for_user((int) $user['user_id']);

$counts = array_fill_keys(BOOKING_STATUSES, 0);
foreach ($bookings as $b) {
    $counts[$b['status']]++;
}

// 3 booking terakhir yang DIAJUKAN (created_at terbaru)
$recent = $bookings;
usort($recent, fn ($a, $b) => [$b['created_at'], $b['booking_id']] <=> [$a['created_at'], $a['booking_id']]);
$recent = array_slice($recent, 0, 3);

// Booking yang acaranya belum selesai, acara terdekat lebih dulu
$now = date('Y-m-d H:i:s');
$upcoming = array_filter($bookings, fn ($b) => $b['tanggal_pinjam'] . ' ' . $b['jam_selesai'] > $now);
usort($upcoming, fn ($a, $b) => [$a['tanggal_pinjam'], $a['jam_mulai']] <=> [$b['tanggal_pinjam'], $b['jam_mulai']]);

$pendingUpcoming = array_values(array_filter($upcoming, fn ($b) => $b['status'] === 'Pending'));
$nextPending = $pendingUpcoming[0] ?? null;
$nextApproved = array_values(array_filter($upcoming, fn ($b) => $b['status'] === 'Approved'))[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard · Pradita Court Booking System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/main.css">
    <script src="../assets/js/script.js" defer></script>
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
                    <li class="side-active">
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
                    <li>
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
                        <li><a href="dashboard.php">Dashboard</a></li>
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
                                <h1>Welcome back, <span id="welcome-user"></span></h1>
                            </div>
                            <div class="dashboard-intro-description">
                                <p>Your campus plans, all in one place. Here's a quick look at your bookings.</p>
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

                <!-- 2. KPI STAT CARDS -->
                <section class="dashboard-stats">
                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Total bookings</h3>
                            <img src="../assets/images/stats-bookings-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-bookings"><?= count($bookings) ?></span>
                        </div>
                        <p>All of your submitted requests</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Approved</h3>
                            <img src="../assets/images/stats-approved-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-approved"><?= $counts['Approved'] ?></span>
                        </div>
                        <p>Your time slots are reserved</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Pending review</h3>
                            <img src="../assets/images/stats-pending-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-pending"><?= $counts['Pending'] ?></span>
                        </div>
                        <p>Awaiting an Admin BM decision</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Released requests</h3>
                            <img src="../assets/images/stats-request-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-requests"><?= $counts['Rejected'] + $counts['Cancelled'] ?></span>
                        </div>
                        <p><?= $counts['Rejected'] ?> rejected &middot; <?= $counts['Cancelled'] ?> cancelled</p>
                    </div>
                </section>

                <!-- 3. RECENT BOOKINGS & NEXT BOOKING SIDEBAR -->
                <section class="dashboard-booking-content">
                    <div class="dashboard-main-col">
                        <div class="card card-recent">
                            <div class="card-title card-title-large">
                                <h2>Recent bookings</h2>
                                <p>Your latest three requests, ordered by submission.</p>
                            </div>

                            <div class="table-responsive">
                                <table class="data-table recent-table">
                                    <thead>
                                        <tr>
                                            <th>FACILITY / BOOKING ID</th>
                                            <th>DATE &amp; TIME</th>
                                            <th>STATUS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent as $r): [$cls, $txt] = booking_status_badge($r['status']); ?>
                                            <tr>
                                                <td>
                                                    <span class="cell-primary"><?= e($r['nama_fasilitas']) ?></span>
                                                    <span class="cell-secondary"><?= e(booking_code($r)) ?></span>
                                                </td>
                                                <td>
                                                    <span class="cell-primary"><?= e(format_date_short($r['tanggal_pinjam'])) ?></span>
                                                    <span class="cell-secondary"><?= e(format_time_range($r['jam_mulai'], $r['jam_selesai'])) ?></span>
                                                </td>
                                                <td>
                                                    <span class="<?= $cls ?>"><?= $txt ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (!$recent): ?>
                                            <tr>
                                                <td colspan="3" class="dashboard-empty">
                                                    <strong>No bookings yet</strong>
                                                    <span>Your requests will appear here after you submit your first booking.</span>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="card-footer-action">
                                <a href="history.php" class="card-link">
                                    <img src="../assets/images/arrow-right-blue-icon.svg" alt="">
                                    View all booking history
                                </a>
                            </div>
                        </div>

                        <?php if ($nextPending): ?>
                        <div class="alert alert-info" id="pending-review-banner">
                            <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title">
                                    Your <?= e($nextPending['nama_fasilitas']) ?> request is being reviewed
                                    <?= count($pendingUpcoming) > 1 ? '&middot; +' . (count($pendingUpcoming) - 1) . ' more pending' : '' ?>
                                </strong>
                                <p class="alert-text">
                                    <?= e(booking_code($nextPending)) ?> &middot; <?= e($nextPending['nama_fasilitas']) ?> &middot;
                                    <?= e(format_date_short($nextPending['tanggal_pinjam'])) ?>, <?= e(format_time_range($nextPending['jam_mulai'], $nextPending['jam_selesai'])) ?>.
                                    This time is held while Admin BM reviews your request.
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="dashboard-booking-sidebar">
                        <div class="card card-next-approved">
                            <div class="card-title card-title-small">
                                <h3>NEXT APPROVED BOOKING</h3>
                                <img src="../assets/images/calendar-light-icon.svg" alt="" class="icon">
                            </div>
                            <?php if ($nextApproved): ?>
                                <h2 id="next-booking-facility"><?= e($nextApproved['nama_fasilitas']) ?></h2>
                                <div class="next-booking-meta">
                                    <span class="next-booking-date"><?= e(date('l, j F', strtotime($nextApproved['tanggal_pinjam']))) ?></span>
                                    <span class="next-booking-time">
                                        <?= e(format_time_range($nextApproved['jam_mulai'], $nextApproved['jam_selesai'])) ?> &middot; <?= e($nextApproved['lokasi']) ?>
                                    </span>
                                    <span class="next-booking-id"><?= e(booking_code($nextApproved)) ?></span>
                                </div>
                                <a href="history.php" class="action-button action-button-surface action-button-full">
                                    View booking history
                                </a>
                            <?php else: ?>
                                <h2 id="next-booking-facility">No upcoming booking</h2>
                                <div class="next-booking-meta">
                                    <span class="next-booking-time">
                                        <?= $nextPending ? 'Your Pending request will show here once Admin BM approves it.' : 'Approved bookings for upcoming dates will show here.' ?>
                                    </span>
                                </div>
                                <a href="booking.php" class="action-button action-button-surface action-button-full">
                                    Make a booking
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="card card-next-visit">
                            <div class="card-title card-title-large">
                                <h2>Plan your next visit</h2>
                                <p>Compare facilities, check operating status and find an available time.</p>
                            </div>
                            <a href="facilities.php"
                                class="action-button action-button-outline action-button-full">
                                <img src="../assets/images/browse-blue-icon.svg" alt="">
                                Browse facilities
                            </a>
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