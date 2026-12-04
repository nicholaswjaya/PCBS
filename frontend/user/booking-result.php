<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_MAHASISWA); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Booking yang baru dibuat (?id=booking_id). Hanya pemiliknya yang boleh melihat.
// ---------------------------------------------------------------------------
$bookingId = int_param($_GET, 'id');
$bk = $bookingId > 0 ? booking_find_detail($bookingId) : null;

if ($bk === null || (int) $bk['user_id'] !== (int) $user['user_id']) {
    flash_set('warning', 'Booking tidak ditemukan', 'Lihat semua booking Anda di riwayat.');
    redirect('frontend/user/history.php');
}

$isApproved = $bk['status'] === 'Approved';
$isPending  = $bk['status'] === 'Pending';
[$badgeClass, $badgeText] = booking_status_badge($bk['status']);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Booking Submitted · Pradita Court Booking System</title>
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
                        <li class="side-active">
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
                            <li><a href="booking.php">New booking</a></li>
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
                                    <h1><?= $isApproved ? 'Booking confirmed' : 'Booking submitted' ?></h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p><?= $isApproved ? 'Your booking is saved and the time slot is reserved for you.' : 'Your booking request has been received and forwarded to Admin BM for approval.' ?></p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="dashboard.php" class="action-button action-button-booking action-button-outline">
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
                                <span class="<?= $badgeClass ?>"><?= $badgeText ?></span>
                            </div>

                            <div class="outcome-icon-circle outcome-icon-success">
                                <img src="../assets/images/check-circle-green-icon.svg" alt="">
                            </div>

                            <div class="outcome-heading">
                                <h2><?= $isApproved ? 'Approved by Admin BM. See you there.' : ($isPending ? 'Request received. Review is next.' : 'Booking status: ' . e($bk['status'])) ?></h2>
                                <p>
                                    All facility bookings require Admin BM approval. Your selected time is held while Pending&mdash;check your booking history for the decision.
                                </p>
                            </div>

                            <div class="outcome-summary-box">
                                <div class="outcome-id-row">
                                    <span class="outcome-id-label">BOOKING ID</span>
                                    <span class="outcome-id-value"><?= e(booking_code($bk)) ?></span>
                                </div>

                                <h3 id="result-facility-name" class="outcome-facility-title"><?= e($bk['nama_fasilitas']) ?></h3>

                                <div class="outcome-schedule-row">
                                    <img src="../assets/images/stats-bookings-blue-icon.svg" alt="">
                                    <div>
                                        <span id="result-date-text" class="cell-primary"><?= e(format_date_long($bk['tanggal_pinjam'])) ?></span>
                                        <span id="result-time-text" class="cell-secondary"><?= e(format_time_range($bk['jam_mulai'], $bk['jam_selesai'])) ?> WIB &middot; <?= e(format_duration($bk['jam_mulai'], $bk['jam_selesai'])) ?></span>
                                    </div>
                                </div>

                                <div class="outcome-purpose-block">
                                    <span class="outcome-id-label">PURPOSE</span>
                                    <span id="result-purpose-text" class="outcome-purpose-text"><?= nl2br(e($bk['keperluan'])) ?></span>
                                </div>

                                <p class="outcome-requester-note">Requested by <?= e($bk['peminjam_nama']) ?> &middot; <?= e(format_datetime($bk['created_at'])) ?></p>
                            </div>

                            <div class="alert <?= $isApproved ? 'alert-success' : 'alert-warning' ?>">
                                <img src="../assets/images/<?= $isApproved ? 'check-circle-green-icon.svg' : 'info-amber-icon.svg' ?>" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title"><?= $isApproved ? 'Approved by Admin BM' : 'Submitted for Admin BM review' ?></strong>
                                </div>
                            </div>

                            <a href="history.php" class="action-button action-button-booking action-button-full">
                                <img src="../assets/images/arrow-right-white-icon.svg" alt="">
                                View in booking history
                            </a>
                        </article>

                        <!-- 3. BOTTOM HISTORY SHORTCUT CARD -->
                        <section class="card card-result-bottom">
                            <div class="result-bottom-left">
                                <img src="../assets/images/history-blue-icon.svg" alt="">
                                <div class="card-feature-body">
                                    <h4>All your requests stay in one place</h4>
                                    <p>Track decisions in My booking history. Cancellation is available only while a request is Pending.</p>
                                </div>
                            </div>
                            <a href="history.php" class="action-button action-button-outline">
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
