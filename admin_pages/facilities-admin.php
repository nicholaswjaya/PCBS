<?php
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

// Ambil semua fasilitas
$daftar = [];
$hasil = mysqli_query($koneksi, "SELECT f.*,
                                   (SELECT COUNT(*) FROM bookings b
                                    WHERE b.facility_id = f.facility_id
                                      AND b.status IN ('Pending', 'Approved')
                                      AND b.tanggal_pinjam >= CURDATE()) AS booking_mendatang
                                 FROM facilities f ORDER BY f.facility_id");
while ($baris = mysqli_fetch_assoc($hasil)) {
    $daftar[] = $baris;
}

// Isi awal form (kosong = mode tambah)
$form = [
    'facility_id' => 0, 'nama_fasilitas' => '', 'jenis_fasilitas' => 'lapangan',
    'lokasi' => '', 'kapasitas' => '', 'deskripsi' => '', 'status_operasional' => 'Aktif'
];
$mode = 'tambah';

// Kalau URL berisi ?edit=ID atau ?lihat=ID, isi form dengan data fasilitas itu
$id_dipilih = (int) ($_GET['edit'] ?? $_GET['lihat'] ?? 0);
foreach ($daftar as $f) {
    if ($f['facility_id'] == $id_dipilih) {
        $form = $f;
        $mode = isset($_GET['lihat']) ? 'lihat' : 'edit';
    }
}
$kunci = ($mode == 'lihat') ? 'disabled' : '';

// Hitung jumlah per status
$jumlah = ['Aktif' => 0, 'Maintenance' => 0, 'Nonaktif' => 0];
foreach ($daftar as $f) {
    $jumlah[$f['status_operasional']]++;
}

// Teks, warna label, dan kode filter untuk tiap status
$label = ['Aktif' => 'Active', 'Maintenance' => 'Maintenance', 'Nonaktif' => 'Inactive'];
$kode  = ['Aktif' => 'active', 'Maintenance' => 'maintenance', 'Nonaktif' => 'inactive'];

// Pesan setelah simpan / nonaktifkan
$daftar_pesan = [
    'ditambah'      => 'Fasilitas baru berhasil ditambahkan.',
    'diubah'        => 'Perubahan fasilitas berhasil disimpan.',
    'nonaktif'      => 'Fasilitas berhasil dinonaktifkan.',
    'tidak_lengkap' => 'Gagal: nama, jenis, lokasi, dan status wajib diisi.',
    'nama_dobel'    => 'Gagal: nama fasilitas sudah dipakai.',
    'gagal'         => 'Gagal menyimpan ke database.'
];
$kode_pesan = (string) filter_input(INPUT_GET, 'pesan');
$pesan = $daftar_pesan[$kode_pesan] ?? '';
$berhasil = in_array($kode_pesan, ['ditambah', 'diubah', 'nonaktif']);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Facility Management · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
        <script src="../js/admin-facilities.js" defer></script>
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
                        <li class="side-active">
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
                            <li><a href="facilities-admin.php">Facility management</a></li>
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
                                    <h1>Facility management</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Keep campus spaces accurate, available and ready for the right approval path.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <a href="facilities-admin.php" class="action-button action-button-booking">
                                    <img src="../images/plus-white-icon.svg" alt="">
                                    Add facility
                                </a>
</div>
                        </div>
                    </section>

                    <?php foreach ($daftar as $f) { ?>
                        <?php if ($f['status_operasional'] != 'Aktif' && $f['booking_mendatang'] > 0) { ?>
                            <div class="alert alert-warning">
                                <img src="../images/info-amber-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title"><?= htmlspecialchars($f['nama_fasilitas']) ?> tidak aktif, tapi masih punya <?= $f['booking_mendatang'] ?> booking mendatang</strong>
                                    <p class="alert-text">Booking tersebut tidak otomatis dibatalkan. Cek di Booking recap dan hubungi peminjamnya.</p>
                                </div>
                            </div>
                        <?php } ?>
                    <?php } ?>

                    <!-- 2. COMPACT INLINE FACILITY STATS -->
                    <section class="facility-admin-stats">
                        <div class="card card-stat-inline">
                            <span id="stat-fac-total" class="stat-inline-num"><?= count($daftar) ?></span>
                            <span class="stat-inline-label">Total facilities</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-active" class="stat-inline-num"><?= $jumlah['Aktif'] ?></span>
                            <span class="stat-inline-label">Active</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-maintenance" class="stat-inline-num"><?= $jumlah['Maintenance'] ?></span>
                            <span class="stat-inline-label">Maintenance</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-inactive" class="stat-inline-num"><?= $jumlah['Nonaktif'] ?></span>
                            <span class="stat-inline-label">Inactive</span>
                        </div>
                    </section>

                    <!-- 3. CAMPUS FACILITIES TABLE & EDITOR PANEL -->
                    <section class="facility-mgmt-layout">
                        <div class="facility-mgmt-main">
                            <div class="card card-campus-facilities">
                                <div class="card-title card-title-large">
                                    <h2>Campus facilities</h2>
                                    <p id="campus-facilities-sub"><?= count($daftar) ?> records &middot; choose View or Edit to inspect facility details.</p>
                                </div>

                                <div class="mgmt-filters">
                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="mgmt-search">Find a facility</label>
                                        </div>
                                        <div class="input-wrapper">
                                            <input type="text" id="mgmt-search" placeholder="Search facilities...">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="mgmt-status-filter">Status</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="mgmt-status-filter">
                                                <option value="all">All statuses</option>
                                                <option value="active">Active</option>
                                                <option value="maintenance">Maintenance</option>
                                                <option value="inactive">Inactive</option>
                                            </select>
                                            <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="data-table mgmt-table">
                                        <thead>
                                            <tr>
                                                <th>FACILITY / LOCATION</th>
                                                <th>STATUS</th>
                                                <th>APPROVAL</th>
                                                <th>ACTIONS</th>
                                            </tr>
                                        </thead>
                                        <tbody id="mgmt-table-body">
                                            <?php foreach ($daftar as $f) { ?>
                                            <tr
                                                class="<?= $f['facility_id'] == $form['facility_id'] ? 'mgmt-row-selected' : '' ?>"
                                                data-search="<?= htmlspecialchars($f['nama_fasilitas'] . ' ' . $f['jenis_fasilitas'] . ' ' . $f['lokasi']) ?>"
                                                data-status="<?= $kode[$f['status_operasional']] ?>"
                                            >
                                                <td>
                                                    <span class="cell-primary"><?= htmlspecialchars($f['nama_fasilitas']) ?></span>
                                                    <span class="cell-secondary"><?= $f['jenis_fasilitas'] == 'auditorium' ? 'Auditorium' : 'Sports court' ?></span>
                                                    <span class="cell-tertiary"><?= htmlspecialchars($f['lokasi']) ?></span>
                                                </td>
                                                <td><span class="badge badge-<?= $kode[$f['status_operasional']] ?>"><?= $label[$f['status_operasional']] ?></span></td>
                                                <td>
                                                    <?php if ($f['butuh_approval'] == 1) { ?>
                                                        <span class="cell-secondary approval-required-text">Required</span>
                                                        <span class="cell-tertiary approval-required-text">Admin BM</span>
                                                    <?php } else { ?>
                                                        <span class="cell-secondary">Automatic</span>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <div class="mgmt-actions-cell">
                                                        <div class="mgmt-inline-links">
                                                            <a href="facilities-admin.php?lihat=<?= $f['facility_id'] ?>" class="table-link-btn table-link-primary">View</a>
                                                            <a href="facilities-admin.php?edit=<?= $f['facility_id'] ?>" class="table-link-btn table-link-primary">Edit</a>
                                                        </div>
                                                        <?php if ($f['status_operasional'] == 'Nonaktif') { ?>
                                                            <span class="table-link-muted">Already inactive</span>
                                                        <?php } else { ?>
                                                            <form action="../proses/fasilitas_nonaktif.php" method="post" onsubmit="return confirm('Nonaktifkan fasilitas ini? Booking mendatang: <?= (int) $f['booking_mendatang'] ?>');">
                                                                <input type="hidden" name="facility_id" value="<?= $f['facility_id'] ?>">
                                                                <button type="submit" class="table-link-btn table-link-danger">Deactivate</button>
                                                            </form>
                                                        <?php } ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php } ?>
</tbody>
                                    </table>
                                </div>

                                <p class="booking-footnote">
                                    Auditorium bookings need Admin BM approval; sports courts are approved automatically. Deactivation prevents new bookings; existing records remain in the booking recap.
                                </p>
                            </div>

                            <div class="alert alert-warning">
                                <img src="../images/info-amber-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">Maintenance and inactive facilities cannot be booked</strong>
                                    <p class="alert-text">
                                        Any facility set to Maintenance or Inactive is disabled in the student booking selector until switched back to Active.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <aside class="card card-edit-facility">
                            <div class="card-title card-title-large">
                                <h2 id="editor-heading"><?= $mode == 'tambah' ? 'Add facility' : ($mode == 'edit' ? 'Edit facility' : 'Facility details') ?></h2>
                                <p id="editor-subheading"><?= $mode == 'tambah' ? 'Create a new campus facility record' : 'Selected record &middot; ' . htmlspecialchars($form['nama_fasilitas']) ?></p>
                            </div>

                            <form id="facility-editor-form" class="editor-fields" action="../proses/fasilitas_simpan.php" method="post">
                                <input type="hidden" name="facility_id" value="<?= $form['facility_id'] ?>">

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-name">Facility name *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="text" id="edit-facility-name" name="nama_fasilitas" maxlength="100" value="<?= htmlspecialchars($form['nama_fasilitas']) ?>" required <?= $kunci ?>>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-type">Facility type *</label>
                                    </div>
                                    <div class="input-wrapper select-wrapper">
                                        <select id="edit-facility-type" name="jenis_fasilitas" <?= $kunci ?>>
                                            <option value="lapangan" <?= $form['jenis_fasilitas'] == 'lapangan' ? 'selected' : '' ?>>Sports court (auto approved)</option>
                                            <option value="auditorium" <?= $form['jenis_fasilitas'] == 'auditorium' ? 'selected' : '' ?>>Auditorium (needs approval)</option>
                                        </select>
                                        <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-location">Location *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="text" id="edit-facility-location" name="lokasi" maxlength="200" value="<?= htmlspecialchars($form['lokasi']) ?>" required <?= $kunci ?>>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-capacity">Capacity (people)</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="number" id="edit-facility-capacity" name="kapasitas" min="1" value="<?= htmlspecialchars((string) $form['kapasitas']) ?>" <?= $kunci ?>>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-description">Description</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="text" id="edit-facility-description" name="deskripsi" value="<?= htmlspecialchars((string) $form['deskripsi']) ?>" <?= $kunci ?>>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-status">Operational status *</label>
                                    </div>
                                    <div class="input-wrapper select-wrapper">
                                        <select id="edit-facility-status" name="status_operasional" <?= $kunci ?>>
                                            <?php foreach ($label as $nilai => $teks) { ?>
                                                <option value="<?= $nilai ?>" <?= $form['status_operasional'] == $nilai ? 'selected' : '' ?>><?= $teks ?></option>
                                            <?php } ?>
                                        </select>
                                        <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                    </div>
                                </div>

                                <div class="editor-actions">
                                    <a href="facilities-admin.php" class="action-button action-button-booking action-button-outline">
                                        <?= $mode == 'lihat' ? 'Close' : 'Discard' ?>
                                    </a>
                                    <?php if ($mode != 'lihat') { ?>
                                        <button type="submit" class="action-button action-button-booking action-button-full">
                                            Save changes
                                        </button>
                                    <?php } ?>
                                </div>

                                <?php if ($pesan != '') { ?>
                                    <div class="alert <?= $berhasil ? 'alert-success' : 'alert-warning' ?>">
                                        <img src="../images/<?= $berhasil ? 'check-circle-green-icon.svg' : 'info-amber-icon.svg' ?>" alt="" class="alert-icon">
                                        <div class="alert-body">
                                            <p class="alert-text"><?= $pesan ?></p>
                                        </div>
                                    </div>
                                <?php } ?>
                            </form>
</aside>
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
