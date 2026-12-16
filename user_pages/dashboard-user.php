<?php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// Semua booking milik user yang login, terbaru di atas
$stmt = mysqli_prepare($koneksi, "SELECT b.*, f.nama_fasilitas, f.lokasi
                                  FROM bookings b
                                  JOIN facilities f ON f.facility_id = b.facility_id
                                  WHERE b.user_id = ?
                                  ORDER BY b.booking_id DESC");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$semua  = [];
$jumlah = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Cancelled' => 0];
$berikutnya = null;   // booking Approved terdekat yang belum selesai
$menunggu   = null;   // salah satu pengajuan yang masih Pending
$sekarang   = date('Y-m-d H:i:s');

while ($b = mysqli_fetch_assoc($hasil)) {
    $b['kode']    = 'PB-' . str_pad($b['booking_id'], 3, '0', STR_PAD_LEFT);
    $b['tanggal'] = date('j M Y', strtotime($b['tanggal_pinjam']));
    $b['jam']     = substr($b['jam_mulai'], 0, 5) . '–' . substr($b['jam_selesai'], 0, 5);
    $semua[] = $b;
    $jumlah[$b['status']]++;

    if ($b['status'] == 'Pending' && !$menunggu) {
        $menunggu = $b;
    }

    $selesai = $b['tanggal_pinjam'] . ' ' . $b['jam_selesai'];
    if ($b['status'] == 'Approved' && $selesai > $sekarang) {
        $mulai = $b['tanggal_pinjam'] . ' ' . $b['jam_mulai'];
        if (!$berikutnya || $mulai < $berikutnya['tanggal_pinjam'] . ' ' . $berikutnya['jam_mulai']) {
            $berikutnya = $b;
        }
    }
}
$terbaru = array_slice($semua, 0, 3);   // 3 data pertama saja
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard · Pradita Court Booking System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../styles/main.css">
    <script src="../js/script.js" defer></script>
</head>

<body data-role="student">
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
                <span class="nav-section-title">STUDENT WORKSPACE</span>
                <ul class="side-link">
                    <li class="side-active">
                        <a href="dashboard-user.php">
                            <img src="../images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                            <img src="../images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                            <span class="side-link-title">Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="facilities-user.php">
                            <img src="../images/browse-gray-icon.svg" alt="" class="icon icon-default">
                            <img src="../images/browse-white-icon.svg" alt="" class="icon icon-active">
                            <span class="side-link-title">Browse facilities</span>
                        </a>
                    </li>
                    <li>
                        <a href="booking-user.php">
                            <img src="../images/booking-gray-icon.svg" alt="" class="icon icon-default">
                            <img src="../images/booking-white-icon.svg" alt="" class="icon icon-active">
                            <span class="side-link-title">New booking</span>
                        </a>
                    </li>
                    <li>
                        <a href="history-user.php">
                            <img src="../images/history-gray-icon.svg" alt="" class="icon icon-default">
                            <img src="../images/history-white-icon.svg" alt="" class="icon icon-active">
                            <span class="side-link-title">My booking history</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="side-card side-announcement">
                <img src="../images/shield-check-icon.svg" class="icon-images side-icon" alt="shield-check">
                <span class="nav-section-title">Your space to play &amp; gather</span>
                <p class="card-text">
                    Submit your booking request online.<br>
                    Only auditorium bookings need Admin BM review.
                </p>
            </div>

            <div class="side-card side-logout">
                <a href="facilities-user.php">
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
                        <li><a href="dashboard-user.php">Dashboard</a></li>
                    </ul>
                </div>
                <div class="topbar-content topbar-right">
                    <div class="topbar-date">
                        <span id="current-date">Wed, 21 Oct 2026</span>
                    </div>
                    <span class="topbar-divider">|</span>
                    <div class="topbar-user">
                        <div class="topbar-user-icon">
                            <img src="../images/user-icon.svg" alt="user-icon">
                        </div>
                        <div class="topbar-user-name">
                            <span id="nama-user"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
                            <div class="topbar-user-role">
                                <span id="role-user">Student</span>
                                <span>&bull;</span>
                                <span id="nim-user"><?= htmlspecialchars($_SESSION['nim_nik']) ?></span>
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
                                <h1>Welcome back, <span id="welcome-user"><?= htmlspecialchars(explode(' ', $_SESSION['nama_lengkap'])[0]) ?></span></h1>
                            </div>
                            <div class="dashboard-intro-description">
                                <p>Your campus plans, all in one place. Here's a quick look at your bookings.</p>
                            </div>
                        </div>
                        <div class="dashboard-action">
                            <a href="booking-user.php" class="action-button action-button-booking">
                                <img src="../images/plus-white-icon.svg" alt="">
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
                            <img src="../images/stats-bookings-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-bookings"><?= count($semua) ?></span>
                        </div>
                        <p>All of your submitted requests</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Approved</h3>
                            <img src="../images/stats-approved-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-approved"><?= $jumlah['Approved'] ?></span>
                        </div>
                        <p>Your time slots are reserved</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Pending review</h3>
                            <img src="../images/stats-pending-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-pending"><?= $jumlah['Pending'] ?></span>
                        </div>
                        <p>Awaiting an Admin BM decision</p>
                    </div>

                    <div class="card card-stats">
                        <div class="card-title card-title-small">
                            <h3>Released requests</h3>
                            <img src="../images/stats-request-blue-icon.svg" alt="" class="icon">
                        </div>
                        <div class="stats-value">
                            <span id="total-requests"><?= $jumlah['Rejected'] + $jumlah['Cancelled'] ?></span>
                        </div>
                        <p><?= $jumlah['Rejected'] ?> rejected &middot; <?= $jumlah['Cancelled'] ?> cancelled</p>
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
                                        <?php foreach ($terbaru as $b) { ?>
                                        <tr>
                                            <td>
                                                <span class="cell-primary"><?= htmlspecialchars($b['nama_fasilitas']) ?></span>
                                                <span class="cell-secondary"><?= $b['kode'] ?></span>
                                            </td>
                                            <td>
                                                <span class="cell-primary"><?= $b['tanggal'] ?></span>
                                                <span class="cell-secondary"><?= $b['jam'] ?></span>
                                            </td>
                                            <td><span class="badge badge-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                                        </tr>
                                        <?php } ?>
                                        <?php if (count($terbaru) == 0) { ?>
                                        <tr><td colspan="3">You have no bookings yet.</td></tr>
                                        <?php } ?>
</tbody>
                                </table>
                            </div>

                            <div class="card-footer-action">
                                <a href="history-user.php" class="card-link">
                                    <img src="../images/arrow-right-blue-icon.svg" alt="">
                                    View all booking history
                                </a>
                            </div>
                        </div>

                        <?php if ($menunggu) { ?>
                        <div class="alert alert-info">
                            <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title">Your auditorium request is being reviewed</strong>
                                <p class="alert-text">
                                    <?= $menunggu['kode'] ?> &middot; <?= htmlspecialchars($menunggu['nama_fasilitas']) ?> &middot; <?= $menunggu['tanggal'] ?>, <?= $menunggu['jam'] ?>.
                                    This time is held while Admin BM reviews your request.
                                </p>
                            </div>
                        </div>
                        <?php } ?>
                    </div>

<div class="dashboard-booking-sidebar">
                        <div class="card card-next-approved">
                            <div class="card-title card-title-small">
                                <h3>NEXT APPROVED BOOKING</h3>
                                <img src="../images/calendar-light-icon.svg" alt="" class="icon">
                            </div>
                            <?php if ($berikutnya) { ?>
                                <h2><?= htmlspecialchars($berikutnya['nama_fasilitas']) ?></h2>
                                <div class="next-booking-meta">
                                    <span class="next-booking-date"><?= date('l, j F', strtotime($berikutnya['tanggal_pinjam'])) ?></span>
                                    <span class="next-booking-time"><?= $berikutnya['jam'] ?> &middot; <?= htmlspecialchars($berikutnya['lokasi']) ?></span>
                                    <span class="next-booking-id"><?= $berikutnya['kode'] ?></span>
                                </div>
                            <?php } else { ?>
                                <h2>No upcoming booking</h2>
                            <?php } ?>
<a href="history-user.php" class="action-button action-button-surface action-button-full">
                                View booking history
                            </a>
                        </div>

                        <div class="card card-next-visit">
                            <div class="card-title card-title-large">
                                <h2>Plan your next visit</h2>
                                <p>Compare facilities, check operating status and find an available time.</p>
                            </div>
                            <a href="facilities-user.php"
                                class="action-button action-button-outline action-button-full">
                                <img src="../images/browse-blue-icon.svg" alt="">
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