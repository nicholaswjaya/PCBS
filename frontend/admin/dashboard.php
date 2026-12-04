<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_ADMIN); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Ringkasan dashboard admin dari database
// ---------------------------------------------------------------------------
const DASHBOARD_PENDING_LIMIT = 5;

$monthKey   = date('Y-m');
$monthLabel = date('F Y');
$monthShort = date('F');

// Statistik pengajuan bulan ini (berdasarkan tanggal pengajuan / created_at)
$monthCounts = booking_counts_submitted_in($monthKey);
$monthTotal  = array_sum($monthCounts);

// Semua request yang masih menunggu keputusan (semua tanggal acara)
$pendingAll   = bookings_pending();
$pendingShown = array_slice($pendingAll, 0, DASHBOARD_PENDING_LIMIT);

// Kesiapan fasilitas
$facilities  = facilities_all();
$activeCount = count(array_filter($facilities, fn ($f) => $f['status_operasional'] === 'Aktif'));

/** Persentase lebar segmen breakdown bar. */
$pct = fn (int $n): string => $monthTotal > 0 ? rtrim(rtrim(number_format($n / $monthTotal * 100, 3, '.', ''), '0'), '.') : '0';
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Admin BM Dashboard · Pradita Court Booking System</title>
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
                        <li class="side-active">
                            <a href="dashboard.php">
                                <img src="../assets/images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li>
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
                            <li><a href="dashboard.php">Dashboard</a></li>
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
                                    <h1>Campus bookings, in focus</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p><?= e($monthLabel) ?> submissions &middot; all booking dates &middot; Building Management overview.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="recap.php" class="action-button action-button-booking action-button-outline">
                                    <img src="../assets/images/recap-blue-icon.svg" alt="">
                                    View booking recap
                                </a>
                            </div>
                        </div>
                    </section>

                    <!-- 2. KPI STAT CARDS -->
                    <section class="dashboard-stats">
                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Total requests</h3>
                                <img src="../assets/images/stats-bookings-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value" id="stat-total"><?= $monthTotal ?></div>
                            <p>Submitted in <?= e($monthShort) ?></p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Approved</h3>
                                <img src="../assets/images/stats-approved-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value" id="stat-approved"><?= $monthCounts['Approved'] ?></div>
                            <p>Of <?= e($monthShort) ?> submissions, approved by Admin BM</p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Pending review</h3>
                                <img src="../assets/images/stats-pending-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value" id="stat-pending"><?= count($pendingAll) ?></div>
                            <p>Awaiting your decision &middot; all dates</p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Released requests</h3>
                                <img src="../assets/images/stats-request-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value" id="stat-released"><?= $monthCounts['Rejected'] + $monthCounts['Cancelled'] ?></div>
                            <p><?= $monthCounts['Rejected'] ?> rejected &middot; <?= $monthCounts['Cancelled'] ?> cancelled</p>
                        </div>
                    </section>

                    <!-- 3. PENDING AUDITORIUM REQUESTS, BREAKDOWN & FACILITY READINESS -->
                    <section class="dashboard-booking-content">
                        <div class="dashboard-main-col">
                            <div class="card card-recent">
                                <div class="card-title card-title-large">
                                    <h2>Pending booking requests</h2>
                                    <p id="pending-subtitle"><?= $pendingAll
                                        ? 'Nearest ' . count($pendingShown) . ' of ' . count($pendingAll) . ' awaiting review &middot; earliest event first.'
                                        : 'No request is waiting for your decision.' ?></p>
                                </div>

                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>REQUESTER / BOOKING ID</th>
                                                <th>EVENT SCHEDULE</th>
                                                <th>STATUS</th>
                                                <th>ACTION</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pendingShown as $p): $past = booking_is_past($p); ?>
                                                <tr>
                                                    <td>
                                                        <span class="cell-primary"><?= e($p['peminjam_nama']) ?></span>
                                                        <span class="cell-secondary"><?= e(booking_code($p)) ?> &middot; <?= e($p['nama_fasilitas']) ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="cell-primary"><?= e(format_date_short($p['tanggal_pinjam'])) ?></span>
                                                        <span class="cell-secondary">
                                                            <?= e(format_time_range($p['jam_mulai'], $p['jam_selesai'])) ?>
                                                            <?= $past ? '&middot; <span class="request-flag request-flag-danger">Date passed</span>' : '' ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-pending">Pending</span>
                                                    </td>
                                                    <td>
                                                        <a href="request-review.php?id=<?= (int) $p['booking_id'] ?>" class="action-button action-button-outline btn-table-review">
                                                            Review
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (!$pendingShown): ?>
                                                <tr>
                                                    <td colspan="4" class="dashboard-empty">
                                                        <strong>All caught up</strong>
                                                        <span>New booking requests will appear here as soon as students submit them.</span>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="card-footer-action">
                                    <a href="requests.php" class="card-link">
                                        <img src="../assets/images/arrow-right-blue-icon.svg" alt="">
                                        View all pending requests
                                    </a>
                                </div>
                            </div>

                            <div class="card card-breakdown">
                                <div class="card-title card-title-large">
                                    <h2><?= e($monthShort) ?> submission breakdown</h2>
                                    <p><?= $monthTotal ?> <?= $monthTotal === 1 ? 'request' : 'requests' ?> &middot; grouped by current booking status</p>
                                </div>

                                <div class="breakdown-bar<?= $monthTotal ? '' : ' breakdown-bar-empty' ?>" role="img"
                                     aria-label="<?= $monthCounts['Approved'] ?> Approved, <?= $monthCounts['Pending'] ?> Pending, <?= $monthCounts['Rejected'] ?> Rejected, <?= $monthCounts['Cancelled'] ?> Cancelled">
                                    <?php foreach (BOOKING_STATUSES as $st): ?>
                                        <div class="breakdown-seg seg-<?= strtolower($st) ?>" style="width: <?= $pct($monthCounts[$st]) ?>%"></div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="breakdown-metrics">
                                    <?php foreach (['Approved', 'Pending', 'Rejected', 'Cancelled'] as $st): ?>
                                        <div class="breakdown-metric-item">
                                            <span class="breakdown-metric-label">
                                                <span class="metric-dot dot-<?= strtolower($st) ?>"></span>
                                                <?= $st ?>
                                            </span>
                                            <span class="breakdown-metric-value" id="breakdown-<?= strtolower($st) ?>"><?= $monthCounts[$st] ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="dashboard-booking-sidebar">
                            <div class="card card-dark card-readiness">
                                <div class="readiness-head">
                                    <h2>Facility readiness</h2>
                                    <img src="../assets/images/facility-light-icon.svg" alt="">
                                </div>

                                <div class="readiness-stat">
                                    <span class="readiness-big" id="readiness-active"><?= $activeCount ?></span>
                                    <span class="readiness-sub">of <?= count($facilities) ?> facilities active</span>
                                </div>

                                <div class="readiness-list">
                                    <?php foreach ($facilities as $fac): [$fCls, $fTxt] = facility_status_badge($fac['status_operasional']); ?>
                                        <div class="readiness-item">
                                            <span class="readiness-facility-name"><?= e($fac['nama_fasilitas']) ?></span>
                                            <span class="<?= $fCls ?>"><?= $fTxt ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!$facilities): ?>
                                        <div class="readiness-item">
                                            <span class="readiness-facility-name">No facility has been added yet</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <a href="facilities.php" class="action-button action-button-surface action-button-full">
                                    Manage facilities
                                </a>
                            </div>

                            <div class="alert alert-info">
                                <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">All facility bookings require review</strong>
                                    <p class="alert-text">
                                        Every request for every facility begins as Pending and only blocks its slot until you approve or reject it.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 4. BOTTOM ADMIN SHORTCUT CARDS -->
                    <section class="admin-quick-grid">
                        <div class="card card-feature card-quick-action">
                            <img src="../assets/images/facility-blue-icon.svg" alt="" class="card-feature-icon">
                            <div class="card-feature-body">
                                <h4>Keep facility details current</h4>
                                <p>Update operating status, locations and capacity.</p>
                                <a href="facilities.php" class="card-link">Facility management &rarr;</a>
                            </div>
                        </div>

                        <div class="card card-feature card-quick-action">
                            <img src="../assets/images/filter-blue-icon.svg" alt="" class="card-feature-icon">
                            <div class="card-feature-body">
                                <h4>See the complete booking picture</h4>
                                <p>Filter records by month, facility and status.</p>
                                <a href="recap.php" class="card-link">Open booking recap &rarr;</a>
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
