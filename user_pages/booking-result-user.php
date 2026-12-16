<?php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// Ambil booking yang baru dibuat. Syarat user_id: tidak bisa mengintip booking orang lain
$id = (int) ($_GET['id'] ?? 0);
$query = "SELECT b.*, f.nama_fasilitas
          FROM bookings b
          JOIN facilities f ON f.facility_id = b.facility_id
          WHERE b.booking_id = ? AND b.user_id = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "ii", $id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    header("Location: history-user.php");
    exit;
}

$menunggu = ($booking['status'] == 'Pending');
$durasi = (strtotime($booking['jam_selesai']) - strtotime($booking['jam_mulai'])) / 3600;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Booking Submitted · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
        <script src="../js/booking.js" defer></script>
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
                        <li>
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
                        <li class="side-active">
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
                            <li><a href="booking-user.php">New booking</a></li>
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
                                    <h1>Booking submitted</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p><?= $menunggu ? 'Your booking request has been received and forwarded to Admin BM for approval.' : 'Your booking has been saved and approved automatically.' ?></p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="dashboard-user.php" class="action-button action-button-booking action-button-outline">
                                    Back to dashboard
                                </a>
                            </div>
                        </div>
                    </section>

                    <!-- 2. SINGLE SUBMISSION CONFIRMATION CARD -->
                    <div class="result-single-wrap">
                        <article id="outcome-card-single" class="card card-outcome">
                            <div class="outcome-top-row">
                                <span class="outcome-label">SUBMISSION SUMMARY</span>
                                <span class="badge badge-<?= strtolower($booking['status']) ?>"><?= $booking['status'] ?></span>
                            </div>

                            <div class="outcome-icon-circle outcome-icon-success">
                                <img src="../images/check-circle-green-icon.svg" alt="">
                            </div>

                            <div class="outcome-heading">
                                <h2><?= $menunggu ? 'Request received. Review is next.' : 'Booking confirmed.' ?></h2>
                                <p>
                                    <?= $menunggu ? 'Your selected time is held while Pending. Check your booking history for the Admin BM decision.' : 'Your time slot is reserved. You can see it in your booking history.' ?>
                                </p>
                            </div>

                            <div class="outcome-summary-box">
                                <div class="outcome-id-row">
                                    <span class="outcome-id-label">BOOKING ID</span>
                                    <span class="outcome-id-value">PB-<?= str_pad($booking['booking_id'], 3, '0', STR_PAD_LEFT) ?></span>
                                </div>

                                <h3 id="result-facility-name" class="outcome-facility-title"><?= htmlspecialchars($booking['nama_fasilitas']) ?></h3>

                                <div class="outcome-schedule-row">
                                    <img src="../images/stats-bookings-blue-icon.svg" alt="">
                                    <div>
                                        <span id="result-date-text" class="cell-primary"><?= date('l, j F Y', strtotime($booking['tanggal_pinjam'])) ?></span>
                                        <span id="result-time-text" class="cell-secondary"><?= substr($booking['jam_mulai'], 0, 5) ?>&ndash;<?= substr($booking['jam_selesai'], 0, 5) ?> &middot; <?= $durasi ?> hour(s)</span>
                                    </div>
                                </div>

                                <div class="outcome-purpose-block">
                                    <span class="outcome-id-label">PURPOSE</span>
                                    <span id="result-purpose-text" class="outcome-purpose-text"><?= htmlspecialchars($booking['keperluan']) ?></span>
                                </div>

                                <p class="outcome-requester-note">Requested by <?= htmlspecialchars($_SESSION['nama_lengkap']) ?> &middot; <?= date('j M Y', strtotime($booking['created_at'])) ?></p>
                            </div>

                            <div class="alert alert-warning">
                                <img src="../images/info-amber-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title"><?= $menunggu ? 'Submitted for Admin BM review' : 'Approved automatically' ?></strong>
                                </div>
                            </div>

                            <a href="history-user.php" class="action-button action-button-booking action-button-full">
                                <img src="../images/arrow-right-white-icon.svg" alt="">
                                View in booking history
                            </a>
                        </article>

                        <!-- 3. BOTTOM HISTORY SHORTCUT CARD -->
                        <section class="card card-result-bottom">
                            <div class="result-bottom-left">
                                <img src="../images/history-blue-icon.svg" alt="">
                                <div class="card-feature-body">
                                    <h4>All your requests stay in one place</h4>
                                    <p>Track decisions in My booking history. Cancellation is available only while a request is Pending.</p>
                                </div>
                            </div>
                            <a href="history-user.php" class="action-button action-button-outline">
                                My booking history
                            </a>
                        </section>
                    </div>
                </main>

                <footer class="app-footer">
                    <span>PCBS &middot; Pradita University &middot; Building Management</span>
                    <span>Academic project proposal &middot; 2026</span>
                </footer>
            </div>
        </div>
    </body>
</html>
