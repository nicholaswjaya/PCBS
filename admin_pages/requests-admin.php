<?php
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// Query dasar: data booking + fasilitas + peminjam
$dasar = "SELECT b.*, f.nama_fasilitas, f.lokasi, f.status_operasional,
                 u.nama_lengkap, u.nim_nik, u.email, a.nama_lengkap AS nama_admin
          FROM bookings b
          JOIN facilities f ON f.facility_id = b.facility_id
          JOIN users u ON u.user_id = b.user_id
          LEFT JOIN users a ON a.user_id = b.diputuskan_oleh";

// 1. Antrean pengajuan yang menunggu keputusan (paling lama di atas)
$antrean = [];
$hasil = mysqli_query($koneksi, "$dasar WHERE b.status = 'Pending' ORDER BY b.created_at, b.booking_id");
while ($baris = mysqli_fetch_assoc($hasil)) {
    $antrean[] = $baris;
}

// 2. Pengajuan yang ditampilkan: dari ?id=, kalau tidak ada ambil antrean pertama
$id = (int) ($_GET['id'] ?? 0);
if ($id == 0 && count($antrean) > 0) {
    $id = $antrean[0]['booking_id'];
}

$stmt = mysqli_prepare($koneksi, "$dasar WHERE b.booking_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

function kode_booking($id) {
    return 'PB-' . str_pad($id, 3, '0', STR_PAD_LEFT);
}

$daftar_pesan = [
    'disetujui'      => 'Pengajuan berhasil disetujui.',
    'ditolak'        => 'Pengajuan berhasil ditolak. Slot waktunya kembali kosong.',
    'sudah_diproses' => 'Gagal: pengajuan ini sudah tidak berstatus Pending.',
    'sudah_lewat'    => 'Gagal: waktu booking sudah lewat. Pengajuan ini hanya bisa ditolak.',
    'tidak_aktif'    => 'Gagal: fasilitas sedang tidak aktif, pengajuan tidak bisa disetujui.'
];
$kode_pesan = (string) filter_input(INPUT_GET, 'pesan');
$pesan = $daftar_pesan[$kode_pesan] ?? '';
$berhasil = in_array($kode_pesan, ['disetujui', 'ditolak']);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Review Auditorium Request · Pradita Court Booking System</title>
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
                        <li class="side-active">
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
                            <li><a href="requests-admin.php">Auditorium requests</a></li>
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
                                    <h1>Review auditorium requests</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Confirm the request details before making an approval decision.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="dashboard-admin.php" class="action-button action-button-booking action-button-outline">
                                    Back to dashboard
                                </a>
                            </div>
                        </div>
                    </section>

                    <?php if ($pesan != '') { ?>
                        <div class="alert <?= $berhasil ? 'alert-success' : 'alert-danger' ?>">
                            <img src="../images/<?= $berhasil ? 'check-circle-green-icon.svg' : 'alert-circle-red-icon.svg' ?>" alt="" class="alert-icon">
                            <div class="alert-body">
                                <strong class="alert-title"><?= $pesan ?></strong>
                            </div>
                        </div>
                    <?php } ?>

                    <!-- 2. ANTREAN PENGAJUAN -->
                    <section class="card">
                        <div class="card-title card-title-large">
                            <h2>Waiting for decision (<?= count($antrean) ?>)</h2>
                            <p>Oldest request first.</p>
                        </div>
                        <?php if (count($antrean) == 0) { ?>
                            <p>There are no Pending requests.</p>
                        <?php } else { ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>BOOKING ID</th>
                                            <th>REQUESTER</th>
                                            <th>FACILITY</th>
                                            <th>DATE &amp; TIME</th>
                                            <th>ACTION</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($antrean as $a) { ?>
                                            <tr>
                                                <td><?= kode_booking($a['booking_id']) ?></td>
                                                <td><?= htmlspecialchars($a['nama_lengkap']) ?></td>
                                                <td><?= htmlspecialchars($a['nama_fasilitas']) ?></td>
                                                <td><?= date('j M Y', strtotime($a['tanggal_pinjam'])) ?> &middot; <?= substr($a['jam_mulai'], 0, 5) ?>&ndash;<?= substr($a['jam_selesai'], 0, 5) ?></td>
                                                <td><a href="requests-admin.php?id=<?= $a['booking_id'] ?>" class="action-button action-button-outline">Review</a></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>
                    </section>

                    <!-- 3. DETAIL & KEPUTUSAN -->
                    <?php if ($r) { ?>
                    <section class="review-layout">
                        <div class="review-main-col">
                            <article class="card card-request-detail">
                                <div class="request-top-row">
                                    <div class="request-top-id">
                                        <span class="outcome-label">BOOKING REQUEST</span>
                                        <h2><?= kode_booking($r['booking_id']) ?></h2>
                                    </div>
                                    <span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span>
                                </div>

                                <div class="request-facility-row">
                                    <div class="request-facility-icon">
                                        <img src="../images/presentation-blue-icon.svg" alt="">
                                    </div>
                                    <div class="request-facility-text">
                                        <h2><?= htmlspecialchars($r['nama_fasilitas']) ?></h2>
                                        <p><?= htmlspecialchars($r['lokasi']) ?></p>
                                    </div>
                                </div>

                                <div class="request-meta-grid">
                                    <div>
                                        <span class="cell-primary"><?= date('l, j M Y', strtotime($r['tanggal_pinjam'])) ?></span>
                                        <span class="cell-secondary">Booking date</span>
                                    </div>
                                    <div>
                                        <span class="cell-primary"><?= substr($r['jam_mulai'], 0, 5) ?>&ndash;<?= substr($r['jam_selesai'], 0, 5) ?> WIB</span>
                                        <span class="cell-secondary">Time</span>
                                    </div>
                                </div>

                                <div class="request-purpose-box">
                                    <span class="outcome-label">PURPOSE OF BOOKING</span>
                                    <p><?= htmlspecialchars($r['keperluan']) ?></p>
                                </div>

                                <div class="request-requester-section">
                                    <span class="outcome-label">REQUESTER</span>
                                    <div class="request-meta-grid">
                                        <div>
                                            <span class="cell-primary"><?= htmlspecialchars($r['nama_lengkap']) ?></span>
                                            <span class="cell-secondary">NIM <?= htmlspecialchars($r['nim_nik']) ?></span>
                                        </div>
                                        <div>
                                            <span class="cell-primary"><?= htmlspecialchars($r['email']) ?></span>
                                            <span class="cell-secondary">University email</span>
                                        </div>
                                    </div>
                                </div>

                                <p class="request-audit-note">
                                    Submitted <?= date('j M Y \a\t H:i', strtotime($r['created_at'])) ?>
                                    <?php if ($r['nama_admin']) { ?>
                                        &middot; <?= $r['status'] ?> by <?= htmlspecialchars($r['nama_admin']) ?>
                                    <?php } ?>
                                </p>
                            </article>
                        </div>

                        <div class="review-side-col">
                            <div class="card card-decision">
                                <div class="card-title card-title-large">
                                    <h2>Admin BM decision</h2>
                                    <p>Review the purpose and schedule before deciding.</p>
                                </div>

                                <?php if ($r['status'] == 'Pending') { ?>
                                    <form action="../proses/booking_keputusan.php" method="post">
                                        <input type="hidden" name="booking_id" value="<?= $r['booking_id'] ?>">

                                        <div class="form-group">
                                            <div class="label-wrapper">
                                                <label for="decision-note">Note to requester (optional)</label>
                                            </div>
                                            <div class="input-wrapper textarea-wrapper">
                                                <textarea id="decision-note" name="catatan_admin" maxlength="500" placeholder="Add a note about your decision..."></textarea>
                                            </div>
                                            <span class="field-hint">A short reason is helpful if you reject a request.</span>
                                        </div>

                                        <div class="decision-actions">
                                            <button type="submit" name="keputusan" value="Approved" class="action-button action-button-booking action-button-full" onclick="return confirm('Setujui pengajuan ini?');">
                                                <img src="../images/check-white-icon.svg" alt="">
                                                Approve request
                                            </button>
                                            <button type="submit" name="keputusan" value="Rejected" class="action-button action-button-booking action-button-danger action-button-full" onclick="return confirm('Tolak pengajuan ini?');">
                                                <img src="../images/x-white-icon.svg" alt="">
                                                Reject request
                                            </button>
                                        </div>
                                    </form>
                                <?php } else { ?>
                                    <p>This request is already <?= $r['status'] ?>.</p>
                                    <?php if ($r['catatan_admin']) { ?>
                                        <p>Note: <?= htmlspecialchars($r['catatan_admin']) ?></p>
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        </div>
                    </section>
                    <?php } ?>
</main>

                <footer class="app-footer">
                    <span>PCBS &middot; Pradita University &middot; Building Management</span>
                    <span>Academic project proposal &middot; 2026</span>
                </footer>
            </div>
        </div>
    </body>
</html>
