<?php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';

$daftar = [];
$aktif = 0;
$hasil = mysqli_query($koneksi, "SELECT * FROM facilities ORDER BY nama_fasilitas");
while ($baris = mysqli_fetch_assoc($hasil)) {
    $daftar[] = $baris;
    if ($baris['status_operasional'] == 'Aktif') {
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
        <title>Browse Facilities · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
        <script src="../js/facilities.js" defer></script>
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
                        <li class="side-active">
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
                            <li><a href="facilities-user.php">Browse facilities</a></li>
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
                                    <h1>Find your next campus space</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Explore facilities and choose the right space for practice, play or your next event.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 2. CATALOG SEARCH & FILTER BAR -->
                    <section class="catalog-filters">
                        <div class="form-group">
                            <div class="label-wrapper">
                                <label for="facility-search">Search facilities</label>
                            </div>
                            <div class="input-wrapper">
                                <input type="text" id="facility-search" placeholder="Search by facility name or location">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="label-wrapper">
                                <label for="facility-type-filter">Facility type</label>
                            </div>
                            <div class="input-wrapper select-wrapper">
                                <select id="facility-type-filter">
                                    <option value="all">All types</option>
                                    <option value="sports-court">Sports court</option>
                                    <option value="auditorium">Auditorium</option>
                                </select>
                                <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="label-wrapper">
                                <label for="facility-status-filter">Operating status</label>
                            </div>
                            <div class="input-wrapper select-wrapper">
                                <select id="facility-status-filter">
                                    <option value="all">All statuses</option>
                                    <option value="active">Active</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                            </div>
                        </div>
                    </section>

                    <!-- 3. CATALOG META SUMMARY -->
                    <div class="catalog-meta">
                        <span id="facility-count-summary"><?= count($daftar) ?> facilities &middot; <?= $aktif ?> available for new bookings</span>
                        <span>Campus time &middot; WIB (UTC+7)</span>
                    </div>

                    <!-- 4. FACILITY CARDS GRID -->
                    <section class="facility-grid">
                        <?php foreach ($daftar as $f) { ?>
                        <?php $jenis = $f['jenis_fasilitas'] == 'auditorium' ? 'Auditorium' : 'Sports court'; ?>
                        <article
                            class="card card-facility"
                            data-search="<?= htmlspecialchars($f['nama_fasilitas'] . ' ' . $f['lokasi']) ?>"
                            data-type="<?= $f['jenis_fasilitas'] == 'auditorium' ? 'auditorium' : 'sports-court' ?>"
                            data-status="<?= $kode[$f['status_operasional']] ?>"
                        >
                            <div class="facility-card-spacer"></div>
                            <div class="facility-card-body">
                                <div class="facility-card-head">
                                    <h2><?= htmlspecialchars($f['nama_fasilitas']) ?></h2>
                                    <span class="badge badge-<?= $kode[$f['status_operasional']] ?>"><?= $label[$f['status_operasional']] ?></span>
                                </div>
                                <span class="facility-submeta"><?= $jenis ?><?= $f['kapasitas'] ? ' &middot; ' . $f['kapasitas'] . ' people' : '' ?></span>
                                <div class="facility-location">
                                    <img src="../images/map-pin-gray-icon.svg" alt="">
                                    <span><?= htmlspecialchars($f['lokasi']) ?></span>
                                </div>
                                <p><?= htmlspecialchars((string) $f['deskripsi']) ?></p>
                                <div class="facility-card-footer">
                                    <span class="facility-rule facility-rule-info"><?= $f['butuh_approval'] == 1 ? 'Admin BM approval required' : 'Approved automatically' ?></span>
                                    <?php if ($f['status_operasional'] == 'Aktif') { ?>
                                        <a href="booking-user.php?facility_id=<?= $f['facility_id'] ?>" class="action-button action-button-outline">
                                            Check availability
                                        </a>
                                    <?php } else { ?>
                                        <span class="table-link-muted">Not available</span>
                                    <?php } ?>
                                </div>
                            </div>
                        </article>
                        <?php } ?>
</section>

                    <div id="facility-empty-state" class="card catalog-empty" hidden>
                        <h3>No matching facilities found</h3>
                        <p>Try adjusting your search keyword, facility type or operating status filter.</p>
                    </div>

                    <!-- 5. AVAILABILITY POLICY INFO BANNER -->
                    <div class="alert alert-info catalog-banner">
                        <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
                        <div class="alert-body">
                            <strong class="alert-title">Only active facilities accept new bookings</strong>
                            <p class="alert-text">
                                Pending and Approved requests block overlapping times. Rejected and Cancelled requests release their slots. Auditorium bookings require Admin BM review; sports courts are approved automatically.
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
