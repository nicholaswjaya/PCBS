<?php
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// 1. Ambil pilihan filter dari URL (kosong = tidak difilter)
$dari        = (string) filter_input(INPUT_GET, 'dari');
$sampai      = (string) filter_input(INPUT_GET, 'sampai');
$facility_id = (int) ($_GET['facility_id'] ?? 0);
$status      = (string) filter_input(INPUT_GET, 'status');

// 2. Susun syarat WHERE sesuai filter yang diisi
$syarat = [];
$nilai  = [];
$tipe   = "";

if ($dari != '') {
    $syarat[] = "b.tanggal_pinjam >= ?";
    $nilai[] = $dari;
    $tipe .= "s";
}
if ($sampai != '') {
    $syarat[] = "b.tanggal_pinjam <= ?";
    $nilai[] = $sampai;
    $tipe .= "s";
}
if ($facility_id > 0) {
    $syarat[] = "b.facility_id = ?";
    $nilai[] = $facility_id;
    $tipe .= "i";
}
if (in_array($status, ['Pending', 'Approved', 'Rejected', 'Cancelled'])) {
    $syarat[] = "b.status = ?";
    $nilai[] = $status;
    $tipe .= "s";
}

$query = "SELECT b.*, f.nama_fasilitas, f.butuh_approval, u.nama_lengkap
          FROM bookings b
          JOIN facilities f ON f.facility_id = b.facility_id
          JOIN users u ON u.user_id = b.user_id";
if (count($syarat) > 0) {
    $query .= " WHERE " . implode(" AND ", $syarat);
}
$query .= " ORDER BY b.tanggal_pinjam DESC, b.jam_mulai";

$stmt = mysqli_prepare($koneksi, $query);
if (count($nilai) > 0) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$nilai);   // ... = pecah isi array
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// 3. Kumpulkan data dan hitung per status
$daftar = [];
$jumlah = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Cancelled' => 0];
while ($baris = mysqli_fetch_assoc($hasil)) {
    $daftar[] = $baris;
    $jumlah[$baris['status']]++;
}

// Pilihan dropdown fasilitas
$fasilitas = mysqli_query($koneksi, "SELECT facility_id, nama_fasilitas FROM facilities ORDER BY nama_fasilitas");
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Booking Recap · Pradita Court Booking System</title>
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
                        <li>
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
                        <li class="side-active">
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
                            <li><a href="recap-admin.php">Booking recap</a></li>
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
                                    <h1>Booking recap</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>A complete record of campus bookings. Narrow the view by booking date, facility or current status.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 2. MULTI-FILTER BAR CARD -->
                    <section class="card card-recap-filter">
                        <form class="recap-filter-grid" action="recap-admin.php" method="get">
                            <div class="form-group">
                                <div class="label-wrapper"><label for="recap-from">From date</label></div>
                                <div class="input-wrapper"><input type="date" id="recap-from" name="dari" value="<?= htmlspecialchars($dari) ?>"></div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper"><label for="recap-to">To date</label></div>
                                <div class="input-wrapper"><input type="date" id="recap-to" name="sampai" value="<?= htmlspecialchars($sampai) ?>"></div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper"><label for="recap-facility">Facility</label></div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="recap-facility" name="facility_id">
                                        <option value="0">All facilities</option>
                                        <?php while ($f = mysqli_fetch_assoc($fasilitas)) { ?>
                                            <option value="<?= $f['facility_id'] ?>" <?= $f['facility_id'] == $facility_id ? 'selected' : '' ?>><?= htmlspecialchars($f['nama_fasilitas']) ?></option>
                                        <?php } ?>
                                    </select>
                                    <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper"><label for="recap-status">Booking status</label></div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="recap-status" name="status">
                                        <option value="">All statuses</option>
                                        <?php foreach ($jumlah as $s => $n) { ?>
                                            <option value="<?= $s ?>" <?= $s == $status ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php } ?>
                                    </select>
                                    <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <button type="submit" class="action-button action-button-booking">Apply filters</button>
                            <a href="recap-admin.php" class="action-button action-button-booking action-button-outline">Reset</a>
                        </form>

                        <p class="booking-footnote">
                            Filtered by booking date &middot; all requesters &middot; times in WIB (UTC+7)
                        </p>
                    </section>

<!-- 3. ALL BOOKING RECORDS TABLE CARD -->
                    <section class="card card-recap-records">
                        <div class="card-title card-title-large">
                            <h2>All booking records</h2>
                            <p><?= count($daftar) ?> result(s) &middot; current booking statuses.</p>
                        </div>

                        <div class="recap-summary-strip">
                            <strong id="recap-total-count"><?= count($daftar) ?> records</strong>
                            <span class="recap-pill-item">
                                <span class="badge badge-approved">Approved</span>
                                <span id="recap-approved-count"><?= $jumlah['Approved'] ?></span>
                            </span>
                            <span class="recap-pill-item">
                                <span class="badge badge-pending">Pending</span>
                                <span id="recap-pending-count"><?= $jumlah['Pending'] ?></span>
                            </span>
                            <span class="recap-pill-item">
                                <span class="badge badge-rejected">Rejected</span>
                                <span id="recap-rejected-count"><?= $jumlah['Rejected'] ?></span>
                            </span>
                            <span class="recap-pill-item">
                                <span class="badge badge-cancelled">Cancelled</span>
                                <span id="recap-cancelled-count"><?= $jumlah['Cancelled'] ?></span>
                            </span>
                        </div>

                        <div class="table-responsive">
                            <table class="data-table recap-table">
                                <thead>
                                    <tr>
                                        <th>BOOKING ID / REQUESTER</th>
                                        <th>FACILITY</th>
                                        <th>DATE</th>
                                        <th>TIME (WIB)</th>
                                        <th>PURPOSE</th>
                                        <th>STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftar as $b) { ?>
                                    <tr>
                                        <td>
                                            <span class="cell-primary"><a href="requests-admin.php?id=<?= $b['booking_id'] ?>">PB-<?= str_pad($b['booking_id'], 3, '0', STR_PAD_LEFT) ?></a></span>
                                            <span class="cell-secondary"><?= htmlspecialchars($b['nama_lengkap']) ?></span>
                                        </td>
                                        <td>
                                            <span class="cell-primary"><?= htmlspecialchars($b['nama_fasilitas']) ?></span>
                                            <span class="cell-secondary"><?= $b['butuh_approval'] == 1 ? 'Admin BM review' : 'Automatic' ?></span>
                                        </td>
                                        <td><?= date('j M Y', strtotime($b['tanggal_pinjam'])) ?></td>
                                        <td><?= substr($b['jam_mulai'], 0, 5) ?>&ndash;<?= substr($b['jam_selesai'], 0, 5) ?></td>
                                        <td><?= htmlspecialchars($b['keperluan']) ?></td>
                                        <td><span class="badge badge-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                                    </tr>
                                    <?php } ?>
</tbody>
                            </table>
                        </div>

                        <div class="table-pagination">
                            <span id="recap-pagination-text">Showing <?= count($daftar) ?> record(s)</span>
                        </div>
                    </section>

                    <!-- 4. OCCUPANCY POLICY CALLOUT -->
                    <div class="alert alert-info recap-banner">
                        <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
                        <div class="alert-body">
                            <strong class="alert-title">Slot occupancy follows the current status</strong>
                            <p class="alert-text">
                                Pending and Approved block overlapping bookings for the same facility and date. Rejected and Cancelled release the time. Approval or rejection updates are reflected in this recap and the student's history.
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
    </body>
</html>
