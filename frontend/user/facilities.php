<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_MAHASISWA); // hanya role ini yang boleh membuka halaman

// Katalog fasilitas dari database (FR-04). Fasilitas Nonaktif tidak ditampilkan.
$facilities = facilities_all(false);
$availableCount = count(array_filter($facilities, fn ($f) => $f['status_operasional'] === 'Aktif'));
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Browse Facilities · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script src="../assets/js/facilities.js" defer></script>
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
                        <li class="side-active">
                            <a href="facilities.php">
                                <img src="../assets/images/browse-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/browse-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Browse facilities</span>
                            </a>
                        </li>
                        <li>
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
                            <li><a href="facilities.php">Browse facilities</a></li>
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
                                <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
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
                                </select>
                                <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                            </div>
                        </div>
                    </section>

                    <!-- 3. CATALOG META SUMMARY -->
                    <div class="catalog-meta">
                        <span id="facility-count-summary"><?= count($facilities) ?> <?= count($facilities) === 1 ? 'facility' : 'facilities' ?> &middot; <?= $availableCount ?> available for new bookings</span>
                        <span>Campus time &middot; WIB (UTC+7)</span>
                    </div>

                    <!-- 4. FACILITY CARDS GRID (dari database) -->
                    <section class="facility-grid">
                        <?php foreach ($facilities as $f):
                            [$badgeClass, $badgeText] = facility_status_badge($f['status_operasional']);
                            $isActive = $f['status_operasional'] === 'Aktif';
                        ?>
                        <article
                            class="card card-facility"
                            data-search="<?= e($f['nama_fasilitas'] . ' ' . $f['lokasi'] . ' ' . facility_type_label($f['jenis_fasilitas'])) ?>"
                            data-type="<?= facility_type_slug($f['jenis_fasilitas']) ?>"
                            data-status="<?= facility_status_slug($f['status_operasional']) ?>"
                        >
                            <div class="facility-card-spacer"></div>
                            <div class="facility-card-body">
                                <div class="facility-card-head">
                                    <h2><?= e($f['nama_fasilitas']) ?></h2>
                                    <span class="<?= $badgeClass ?>"><?= $badgeText ?></span>
                                </div>
                                <span class="facility-submeta">
                                    <?= e(facility_type_label($f['jenis_fasilitas'])) ?>
                                    <?= $f['kapasitas'] ? '&middot; up to ' . (int) $f['kapasitas'] . ' people' : '' ?>
                                    &middot; <?= FACILITY_OPERATING_HOURS ?>
                                </span>
                                <div class="facility-location">
                                    <img src="../assets/images/map-pin-gray-icon.svg" alt="">
                                    <span><?= e($f['lokasi']) ?></span>
                                </div>
                                <?php if ($f['deskripsi']): ?>
                                    <p class="facility-description"><?= e($f['deskripsi']) ?></p>
                                <?php endif; ?>
                                <div class="facility-card-footer">
                                    <?php if (!$isActive): ?>
                                        <span class="facility-rule facility-rule-warning">Under maintenance &middot; not bookable</span>
                                        <span class="action-button action-button-outline action-button-disabled" aria-disabled="true">
                                            Unavailable
                                        </span>
                                    <?php else: ?>
                                        <span class="facility-rule facility-rule-info">
                                            Admin BM approval required
                                        </span>
                                        <a href="booking.php?facility_id=<?= (int) $f['facility_id'] ?>" class="action-button action-button-outline">
                                            Check availability
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </section>

                    <div id="facility-empty-state" class="card catalog-empty" <?= $facilities ? 'hidden' : '' ?>>
                        <h3><?= $facilities ? 'No matching facilities found' : 'No facilities available yet' ?></h3>
                        <p><?= $facilities
                            ? 'Try adjusting your search keyword, facility type or operating status filter.'
                            : 'Building Management has not published any facilities. Please check back later.' ?></p>
                    </div>

                    <!-- 5. AVAILABILITY POLICY INFO BANNER -->
                    <div class="alert alert-info catalog-banner">
                        <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
                        <div class="alert-body">
                            <strong class="alert-title">Only active facilities accept new bookings</strong>
                            <p class="alert-text">
                                Pending and Approved requests block overlapping times. Rejected and Cancelled requests release their slots. Every booking waits for Admin BM review before it is approved.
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
