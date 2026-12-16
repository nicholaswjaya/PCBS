<?php
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// Jumlah booking per status
$jumlah = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Cancelled' => 0];
$hasil = mysqli_query($koneksi, "SELECT status, COUNT(*) AS total FROM bookings GROUP BY status");
while ($b = mysqli_fetch_assoc($hasil)) {
    $jumlah[$b['status']] = (int) $b['total'];
}
$total = array_sum($jumlah);

// 5 pengajuan Pending paling lama
$antrean = mysqli_query($koneksi, "SELECT b.*, f.nama_fasilitas, u.nama_lengkap
                                   FROM bookings b
                                   JOIN facilities f ON f.facility_id = b.facility_id
                                   JOIN users u ON u.user_id = b.user_id
                                   WHERE b.status = 'Pending'
                                   ORDER BY b.created_at, b.booking_id LIMIT 5");

// Daftar fasilitas dan statusnya
$fasilitas = [];
$aktif = 0;
$hasil = mysqli_query($koneksi, "SELECT nama_fasilitas, status_operasional FROM facilities ORDER BY nama_fasilitas");
while ($f = mysqli_fetch_assoc($hasil)) {
    $fasilitas[] = $f;
    if ($f['status_operasional'] == 'Aktif') {
        $aktif++;
    }
}
$label = ['Aktif' => 'Active', 'Maintenance' => 'Maintenance', 'Nonaktif' => 'Inactive'];
$kode  = ['Aktif' => 'active', 'Maintenance' => 'maintenance', 'Nonaktif' => 'inactive'];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Admin BM Dashboard · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
    </head>
    <body data-role="admin">
        <div class="app-container">
            <aside class="sidebar">
                <div class="navbar navbar-content">
                    <div class="icon-images side-icon">
                        <img src="../images/graduation-cap.svg" alt="PCBS logo">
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
                            <a href="dashboard-admin.php">
                                <img src="../images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="requests-admin.php">
                                <img src="../images/requests-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../images/requests-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Auditorium requests</span>
                            </a>
                        </li>
                        <li>
                            <a href="facilities-admin.php">
                                <img src="../images/facility-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../images/facility-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Facility management</span>
                            </a>
                        </li>
                        <li>
                            <a href="recap-admin.php">
                                <img src="../images/recap-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../images/recap-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Booking recap</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <div class="side-card side-announcement">
                    <img src="../images/shield-check-icon.svg" class="icon-images side-icon" alt="shield-check">
                    <span class="nav-section-title">A well-managed campus</span>
                    <p class="card-text">
                        Review auditorium requests and keep facility information up to date.
                    </p>
                </div>

                <div class="side-card side-logout">
                    <a href="recap-admin.php">
                        <span class="side-link-title">Booking guide</span>
                    </a>
                    <a href="../auth/logout.php">
                        <img src="../images/logout-icon.svg" class="icon icon-default" alt="logout">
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
                            <li><a href="dashboard-admin.php">Dashboard</a></li>
                        </ul>
                    </div>
                    <div class="topbar-content topbar-right">
                        <div class="topbar-date">
                            <span id="current-date">Wed, 21 Oct 2026</span>
                        </div>
                        <span class="topbar-divider">|</span>
                        <div class="topbar-user">
                            <div class="topbar-user-icon"><?= htmlspecialchars(strtoupper(substr($_SESSION['nama_lengkap'], 0, 1))) ?></div>
                            <div class="topbar-user-name">
                                <span id="nama-user"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
                                <div class="topbar-user-role">
                                    <span id="role-user">Admin BM</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="page-content">
                    <!-- 1. PAGE INTRO HEADER -->
                    <section class="dashboard-header">
                        <div class="dashboard-content">
                            <div class="dashboard-intro">
                                <div class="dashboard-intro-title">
                                    <h1>Campus bookings, in focus</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>All submissions &middot; all booking dates &middot; Building Management overview.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="recap-admin.php" class="action-button action-button-booking action-button-outline">
                                    <img src="../images/recap-blue-icon.svg" alt="">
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
                                <img src="../images/stats-bookings-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value"><?= $total ?></div>
                            <p>All submitted bookings</p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Approved</h3>
                                <img src="../images/stats-approved-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value"><?= $jumlah['Approved'] ?></div>
                            <p>Courts &amp; reviewed events</p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Pending review</h3>
                                <img src="../images/stats-pending-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value"><?= $jumlah['Pending'] ?></div>
                            <p>Auditorium requests to review</p>
                        </div>

                        <div class="card card-stats">
                            <div class="card-title card-title-small">
                                <h3>Released requests</h3>
                                <img src="../images/stats-request-blue-icon.svg" alt="" class="icon">
                            </div>
                            <div class="stats-value"><?= $jumlah['Rejected'] + $jumlah['Cancelled'] ?></div>
                            <p><?= $jumlah['Rejected'] ?> rejected &middot; <?= $jumlah['Cancelled'] ?> cancelled</p>
                        </div>
                    </section>

                    <!-- 3. PENDING AUDITORIUM REQUESTS, BREAKDOWN & FACILITY READINESS -->
                    <section class="dashboard-booking-content">
                        <div class="dashboard-main-col">
                            <div class="card card-recent">
                                <div class="card-title card-title-large">
                                    <h2>Pending auditorium requests</h2>
                                    <p><?= $jumlah['Pending'] ?> awaiting review &middot; oldest first.</p>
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
                                            <?php while ($a = mysqli_fetch_assoc($antrean)) { ?>
                                            <tr>
                                                <td>
                                                    <span class="cell-primary"><?= htmlspecialchars($a['nama_lengkap']) ?></span>
                                                    <span class="cell-secondary">PB-<?= str_pad($a['booking_id'], 3, '0', STR_PAD_LEFT) ?> &middot; <?= htmlspecialchars($a['nama_fasilitas']) ?></span>
                                                </td>
                                                <td>
                                                    <span class="cell-primary"><?= date('j M Y', strtotime($a['tanggal_pinjam'])) ?></span>
                                                    <span class="cell-secondary"><?= substr($a['jam_mulai'], 0, 5) ?>&ndash;<?= substr($a['jam_selesai'], 0, 5) ?></span>
                                                </td>
                                                <td><span class="badge badge-pending">Pending</span></td>
                                                <td><a href="requests-admin.php?id=<?= $a['booking_id'] ?>" class="action-button action-button-outline btn-table-review">Review</a></td>
                                            </tr>
                                            <?php } ?>
</tbody>
                                    </table>
                                </div>

                                <div class="card-footer-action">
                                    <a href="requests-admin.php" class="card-link">
                                        <img src="../images/arrow-right-blue-icon.svg" alt="">
                                        View all auditorium requests
                                    </a>
                                </div>
                            </div>

                            <div class="card card-breakdown">
                                <div class="card-title card-title-large">
                                    <h2>Submission breakdown</h2>
                                    <p><?= $total ?> requests &middot; grouped by current booking status</p>
                                </div>

                                <div class="breakdown-bar" role="img" aria-label="Booking status breakdown">
                                    <?php foreach ($jumlah as $s => $n) { ?>
                                        <?php if ($n > 0) { ?>
                                            <div class="breakdown-seg seg-<?= strtolower($s) ?>" style="width: <?= $n / $total * 100 ?>%"></div>
                                        <?php } ?>
                                    <?php } ?>
                                </div>

<div class="breakdown-metrics">
                                    <div class="breakdown-metric-item">
                                        <span class="breakdown-metric-label">
                                            <span class="metric-dot dot-approved"></span>
                                            Approved
                                        </span>
                                        <span class="breakdown-metric-value"><?= $jumlah['Approved'] ?></span>
                                    </div>
                                    <div class="breakdown-metric-item">
                                        <span class="breakdown-metric-label">
                                            <span class="metric-dot dot-pending"></span>
                                            Pending
                                        </span>
                                        <span class="breakdown-metric-value"><?= $jumlah['Pending'] ?></span>
                                    </div>
                                    <div class="breakdown-metric-item">
                                        <span class="breakdown-metric-label">
                                            <span class="metric-dot dot-rejected"></span>
                                            Rejected
                                        </span>
                                        <span class="breakdown-metric-value"><?= $jumlah['Rejected'] ?></span>
                                    </div>
                                    <div class="breakdown-metric-item">
                                        <span class="breakdown-metric-label">
                                            <span class="metric-dot dot-cancelled"></span>
                                            Cancelled
                                        </span>
                                        <span class="breakdown-metric-value"><?= $jumlah['Cancelled'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="dashboard-booking-sidebar">
                            <div class="card card-dark card-readiness">
                                <div class="readiness-head">
                                    <h2>Facility readiness</h2>
                                    <img src="../images/facility-light-icon.svg" alt="">
                                </div>

                                <div class="readiness-stat">
                                    <span class="readiness-big"><?= $aktif ?></span>
                                    <span class="readiness-sub">of <?= count($fasilitas) ?> facilities active</span>
                                </div>

                                <div class="readiness-list">
                                    <?php foreach ($fasilitas as $f) { ?>
                                        <div class="readiness-item">
                                            <span class="readiness-facility-name"><?= htmlspecialchars($f['nama_fasilitas']) ?></span>
                                            <span class="badge badge-<?= $kode[$f['status_operasional']] ?>"><?= $label[$f['status_operasional']] ?></span>
                                        </div>
                                    <?php } ?>
                                </div>

<a href="facilities-admin.php" class="action-button action-button-surface action-button-full">
                                    Manage facilities
                                </a>
                            </div>

                            <div class="alert alert-info">
                                <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">Only auditorium bookings require review</strong>
                                    <p class="alert-text">
                                        Auditorium requests stay Pending until reviewed by Admin BM. Sports court bookings are approved automatically.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 4. BOTTOM ADMIN SHORTCUT CARDS -->
                    <section class="admin-quick-grid">
                        <div class="card card-feature card-quick-action">
                            <img src="../images/facility-blue-icon.svg" alt="" class="card-feature-icon">
                            <div class="card-feature-body">
                                <h4>Keep facility details current</h4>
                                <p>Update operating status, locations and approval rules.</p>
                                <a href="facilities-admin.php" class="card-link">Facility management &rarr;</a>
                            </div>
                        </div>

                        <div class="card card-feature card-quick-action">
                            <img src="../images/filter-blue-icon.svg" alt="" class="card-feature-icon">
                            <div class="card-feature-body">
                                <h4>See the complete booking picture</h4>
                                <p>Filter records by booking date, facility and status.</p>
                                <a href="recap-admin.php" class="card-link">Open booking recap &rarr;</a>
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
