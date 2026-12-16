<?php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// Hanya booking MILIK user yang sedang login, yang terbaru di atas
$query = "SELECT b.*, f.nama_fasilitas, f.lokasi, f.butuh_approval, a.nama_lengkap AS nama_admin
          FROM bookings b
          JOIN facilities f ON f.facility_id = b.facility_id
          LEFT JOIN users a ON a.user_id = b.diputuskan_oleh
          WHERE b.user_id = ?
          ORDER BY b.booking_id DESC";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$daftar  = [];
$detail  = [];   // dikirim ke JavaScript untuk modal Details
$tanggal = [];   // pilihan filter tanggal
$jumlah  = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Cancelled' => 0];

while ($b = mysqli_fetch_assoc($hasil)) {
    $b['kode']      = 'PB-' . str_pad($b['booking_id'], 3, '0', STR_PAD_LEFT);
    $b['tgl_tampil'] = date('j M Y', strtotime($b['tanggal_pinjam']));
    $b['jam_tampil'] = substr($b['jam_mulai'], 0, 5) . '–' . substr($b['jam_selesai'], 0, 5);

    if ($b['status'] == 'Pending') {
        $pemeriksa = 'Awaiting Admin BM review';
    } elseif ($b['status'] == 'Cancelled') {
        $pemeriksa = 'Cancelled by student';
    } elseif ($b['nama_admin']) {
        $pemeriksa = $b['nama_admin'] . ' · Admin BM';
    } else {
        $pemeriksa = 'Approved automatically';
    }

    $detail[$b['kode']] = [
        'bookingId' => $b['booking_id'],
        'facility'  => $b['nama_fasilitas'],
        'location'  => $b['lokasi'],
        'date'      => date('l, j M Y', strtotime($b['tanggal_pinjam'])),
        'time'      => $b['jam_tampil'] . ' WIB',
        'submitted' => date('j M Y, H:i', strtotime($b['created_at'])),
        'reviewer'  => $pemeriksa,
        'purpose'   => $b['keperluan'],
        'note'      => (string) $b['catatan_admin']
    ];

    $tanggal[$b['tanggal_pinjam']] = $b['tgl_tampil'];
    $jumlah[$b['status']]++;
    $daftar[] = $b;
}
krsort($tanggal);

$kode_pesan = (string) filter_input(INPUT_GET, 'pesan');
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>My Booking History · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
        <script>
            const HISTORY_DETAILS = <?= json_encode((object) $detail, JSON_HEX_TAG) ?>;
        </script>
        <script src="../js/history.js" defer></script>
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
                        <li>
                            <a href="booking-user.php">
                                <img src="../images/booking-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../images/booking-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">New booking</span>
                            </a>
                        </li>
                        <li class="side-active">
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
                            <li><a href="history-user.php">My booking history</a></li>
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
                                    <h1>My booking history</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Follow your requests, check decisions and manage bookings that are still Pending.</p>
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

                    <!-- 2. CANCELLATION CONFIRMATION BANNER -->
                    <?php if ($kode_pesan == 'dibatalkan') { ?>
                        <div class="alert alert-success history-banner">
                            <img src="../images/check-circle-green-icon.svg" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title">Cancellation recorded</strong>
                                <p class="alert-text">Your request is now Cancelled and the time has been released.</p>
                            </div>
                        </div>
                    <?php } elseif ($kode_pesan == 'gagal') { ?>
                        <div class="alert alert-danger history-banner">
                            <img src="../images/alert-circle-red-icon.svg" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title">Cancellation failed</strong>
                                <p class="alert-text">Only your own Pending requests can be cancelled.</p>
                            </div>
                        </div>
                    <?php } ?>

<!-- 3. MAIN BOOKING HISTORY CARD -->
                    <section class="card card-history">
                        <div class="status-tabs">
                            <button type="button" class="status-tab active" data-filter="all">
                                All bookings <span id="count-all"><?= count($daftar) ?></span>
                            </button>
                            <button type="button" class="status-tab" data-filter="approved">
                                Approved <span id="count-approved"><?= $jumlah['Approved'] ?></span>
                            </button>
                            <button type="button" class="status-tab" data-filter="pending">
                                Pending <span id="count-pending"><?= $jumlah['Pending'] ?></span>
                            </button>
                            <button type="button" class="status-tab" data-filter="rejected">
                                Rejected <span id="count-rejected"><?= $jumlah['Rejected'] ?></span>
                            </button>
                            <button type="button" class="status-tab" data-filter="cancelled">
                                Cancelled <span id="count-cancelled"><?= $jumlah['Cancelled'] ?></span>
                            </button>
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
                                    <label for="history-date-filter">Booking date</label>
                                </div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="history-date-filter">
                                        <option value="all">All dates</option>
                                        <?php foreach ($tanggal as $teks) { ?>
                                            <option value="<?= $teks ?>"><?= $teks ?></option>
                                        <?php } ?>
</select>
                                    <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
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
                                    <?php foreach ($daftar as $b) { ?>
                                    <tr
                                        data-id="<?= $b['kode'] ?>"
                                        data-status="<?= strtolower($b['status']) ?>"
                                        data-date="<?= $b['tgl_tampil'] ?>"
                                        data-search="<?= htmlspecialchars($b['nama_fasilitas'] . ' ' . $b['kode'] . ' ' . $b['keperluan']) ?>"
                                    >
                                        <td>
                                            <span class="cell-primary"><?= htmlspecialchars($b['nama_fasilitas']) ?></span>
                                            <span class="cell-secondary"><?= $b['kode'] ?></span>
                                        </td>
                                        <td><?= $b['tgl_tampil'] ?></td>
                                        <td><?= $b['jam_tampil'] ?></td>
                                        <td><?= htmlspecialchars($b['keperluan']) ?></td>
                                        <td><span class="badge badge-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span></td>
                                        <td>
                                            <div class="history-row-actions">
                                                <button type="button" class="action-button action-button-outline btn-view-detail">
                                                    Details
                                                </button>
                                                <?php if ($b['status'] == 'Pending') { ?>
                                                    <form action="../proses/booking_batal.php" method="post" onsubmit="return confirm('Batalkan pengajuan ini?');">
                                                        <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                                        <button type="submit" class="action-button action-button-outline btn-cancel-booking">
                                                            Cancel
                                                        </button>
                                                    </form>
                                                <?php } ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
</tbody>
                            </table>
                        </div>

                        <?php if (count($daftar) == 0) { ?>
                            <p class="history-click-hint">You have no bookings yet.</p>
                        <?php } ?>

                        <div class="table-pagination">
                            <span id="history-record-summary">Showing 1&ndash;6 of 6 records</span>
                        </div>
                    </section>

                    <!-- 4. CANCELLATION RULE BANNER -->
                    <div class="alert alert-info history-policy-banner">
                        <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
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
                        <h2 id="modal-booking-id">PB-261021-015</h2>
                    </div>
                    <div class="modal-header-right">
                        <span id="modal-status-badge" class="badge badge-approved">Approved</span>
                        <button type="button" id="modal-close-btn" class="modal-close-btn" aria-label="Close modal">
                            <img src="../images/x-gray-icon.svg" alt="">
                        </button>
                    </div>
                </div>

                <div class="modal-facility-block">
                    <h3 id="modal-facility">Outdoor Multipurpose Court</h3>
                    <p id="modal-location">Outdoor Sports Area &middot; Ground level</p>
                </div>

                <div class="modal-meta-grid">
                    <div>
                        <span class="outcome-id-label">BOOKING DATE</span>
                        <span id="modal-date" class="cell-primary">Friday, 30 Oct 2026</span>
                    </div>
                    <div>
                        <span class="outcome-id-label">TIME (WIB)</span>
                        <span id="modal-time" class="cell-primary">16:00&ndash;18:00 WIB (2 hours)</span>
                    </div>
                    <div>
                        <span class="outcome-id-label">SUBMITTED ON</span>
                        <span id="modal-submitted" class="cell-primary">21 Oct 2026, 10:05 WIB</span>
                    </div>
                    <div>
                        <span class="outcome-id-label">REVIEWED BY</span>
                        <span id="modal-reviewer" class="cell-primary">Rina Wulandari &middot; Admin BM</span>
                    </div>
                </div>

                <div class="modal-purpose-box">
                    <span class="outcome-id-label">PURPOSE OF BOOKING</span>
                    <p id="modal-purpose">Basketball &amp; futsal club practice for 18 student club members.</p>
                </div>

                <div id="modal-notes-alert" class="alert alert-success">
                    <img id="modal-notes-icon" src="../images/check-circle-green-icon.svg" alt="" class="alert-icon">
                    <div class="alert-body">
                        <strong id="modal-notes-title" class="alert-title">Admin BM note</strong>
                        <p id="modal-notes-text" class="alert-text">
                            Approved. Please show your student ID card at the Sports Area security desk before entering the court.
                        </p>
                    </div>
                </div>

                <div class="modal-footer">
                    <form action="../proses/booking_batal.php" method="post" onsubmit="return confirm('Batalkan pengajuan ini?');">
                        <input type="hidden" name="booking_id" id="modal-booking-input">
                        <button type="submit" id="modal-cancel-booking-btn" class="action-button action-button-danger" hidden>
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
