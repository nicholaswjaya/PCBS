<?php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// Fasilitas yang boleh dipilih hanya yang Aktif
$daftar = [];
$info = [];   // dikirim ke JavaScript
$hasil = mysqli_query($koneksi, "SELECT * FROM facilities WHERE status_operasional = 'Aktif' ORDER BY nama_fasilitas");
while ($f = mysqli_fetch_assoc($hasil)) {
    $daftar[] = $f;
    $aturan = $f['butuh_approval'] == 1 ? 'Admin BM approval required' : 'Approved automatically';
    $info[$f['facility_id']] = [
        'hint'    => 'Active · ' . $f['lokasi'] . ' · ' . $aturan,
        'subhead' => $f['nama_fasilitas'] . ' · operating hours 08:00–20:00'
    ];
}

// Jadwal yang sudah terisi mulai hari ini.
// Nama peminjam dan keperluan orang lain sengaja TIDAK diambil (privasi).
$jadwal = [];
$hasil = mysqli_query($koneksi, "SELECT booking_id, facility_id, tanggal_pinjam, jam_mulai, jam_selesai, status
                                 FROM bookings
                                 WHERE status IN ('Pending', 'Approved') AND tanggal_pinjam >= CURDATE()
                                 ORDER BY tanggal_pinjam, jam_mulai");
while ($b = mysqli_fetch_assoc($hasil)) {
    $jadwal[$b['facility_id']][$b['tanggal_pinjam']][] = [
        'start'  => substr($b['jam_mulai'], 0, 5),
        'end'    => substr($b['jam_selesai'], 0, 5),
        'id'     => 'PB-' . str_pad($b['booking_id'], 3, '0', STR_PAD_LEFT),
        'status' => strtolower($b['status'])
    ];
}

$dipilih  = (int) ($_GET['facility_id'] ?? 0);   // dari tombol "Check availability"
$hari_ini = date('Y-m-d');
$besok    = date('Y-m-d', strtotime('+1 day'));

$daftar_pesan = [
    'tidak_lengkap' => 'Keperluan booking wajib diisi.',
    'tanggal_salah' => 'Tanggal tidak valid.',
    'jam_salah'     => 'Jam selesai harus setelah jam mulai, antara 08:00 dan 20:00.',
    'sudah_lewat'   => 'Waktu yang dipilih sudah lewat.',
    'tidak_aktif'   => 'Fasilitas tidak tersedia untuk dibooking.',
    'bentrok'       => 'Jadwal bentrok dengan booking lain. Silakan pilih jam lain.',
    'gagal'         => 'Booking gagal disimpan.'
];
$pesan = $daftar_pesan[(string) filter_input(INPUT_GET, 'pesan')] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>New Booking · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../styles/main.css">
        <script src="../js/script.js" defer></script>
        <script src="../js/booking.js" defer></script>
        <script>
            const FACILITY_META = <?= json_encode((object) $info, JSON_HEX_TAG) ?>;
            const BOOKED_SCHEDULES = <?= json_encode((object) $jadwal, JSON_HEX_TAG) ?>;
        </script>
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
                                    <h1>Make room for your next game</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Choose a facility and an available time. All times are in WIB (UTC+7).</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 2. BOOKING PROGRESS STEPPER -->
                    <section class="card card-stepper">
                        <div class="step-item step-item-active">
                            <span class="step-badge">1</span>
                            <span>Select facility</span>
                        </div>
                        <div class="step-item step-item-active">
                            <span class="step-badge">2</span>
                            <span>Choose date &amp; time</span>
                        </div>
                        <div class="step-item">
                            <span class="step-badge">3</span>
                            <span>Submit booking</span>
                        </div>
                    </section>

                    <!-- 3. BOOKING FORM & BOOKED SCHEDULE PANEL -->
                    <section class="booking-layout">
                        <div class="card card-booking-form">
                            <div class="card-title card-title-large">
                                <h2>Booking details</h2>
                                <p>Select your facility, booking date and preferred time range.</p>
                            </div>

                            <?php if ($pesan != '') { ?>
                                <div class="alert alert-danger">
                                    <img src="../images/alert-circle-red-icon.svg" alt="" class="alert-icon">
                                    <div class="alert-body">
                                        <strong class="alert-title"><?= $pesan ?></strong>
                                    </div>
                                </div>
                            <?php } ?>

                            <form id="booking-form" class="booking-form-fields" action="../proses/booking_simpan.php" method="post">
                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-facility">Facility *</label>
                                    </div>
                                    <div class="input-wrapper select-wrapper">
                                        <select id="booking-facility" name="facility_id" required>
                                            <?php foreach ($daftar as $f) { ?>
                                                <option value="<?= $f['facility_id'] ?>" <?= $f['facility_id'] == $dipilih ? 'selected' : '' ?>><?= htmlspecialchars($f['nama_fasilitas']) ?></option>
                                            <?php } ?>
</select>
                                        <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                    </div>
                                    <span id="facility-meta-hint" class="field-hint">
                                        Active &middot; Outdoor Sports Area &middot; Admin BM approval required
                                    </span>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-date">Booking date *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="date" id="booking-date" name="tanggal_pinjam" value="<?= $besok ?>" min="<?= $hari_ini ?>" required>
                                    </div>
                                </div>

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="booking-start-time">Start time *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="booking-start-time" name="jam_mulai" required>
                                                <option value="08:00">08:00</option>
                                                <option value="09:00">09:00</option>
                                                <option value="10:00">10:00</option>
                                                <option value="11:00">11:00</option>
                                                <option value="12:00">12:00</option>
                                                <option value="13:00">13:00</option>
                                                <option value="14:00">14:00</option>
                                                <option value="15:00">15:00</option>
                                                <option value="16:00" selected>16:00</option>
                                                <option value="17:00">17:00</option>
                                                <option value="18:00">18:00</option>
                                                <option value="19:00">19:00</option>
                                            </select>
                                            <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="booking-end-time">End time *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="booking-end-time" name="jam_selesai" required>
                                                <option value="09:00">09:00</option>
                                                <option value="10:00">10:00</option>
                                                <option value="11:00">11:00</option>
                                                <option value="12:00">12:00</option>
                                                <option value="13:00">13:00</option>
                                                <option value="14:00">14:00</option>
                                                <option value="15:00">15:00</option>
                                                <option value="16:00">16:00</option>
                                                <option value="17:00">17:00</option>
                                                <option value="18:00" selected>18:00</option>
                                                <option value="19:00">19:00</option>
                                                <option value="20:00">20:00</option>
                                            </select>
                                            <img src="../images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-purpose">Purpose of booking *</label>
                                    </div>
                                    <div class="input-wrapper textarea-wrapper">
                                        <textarea id="booking-purpose" name="keperluan" maxlength="500" placeholder="Describe your activity..." required></textarea>
                                    </div>
                                    <span class="field-hint">Tell BM how you plan to use the facility.</span>
                                </div>

                                <div id="booking-validation-alert" class="alert alert-success">
                                    <img id="validation-icon" src="../images/check-circle-green-icon.svg" alt="" class="alert-icon">
                                    <div class="alert-body">
                                        <strong id="validation-title" class="alert-title">
                                            All required fields complete &middot; 2 hours selected
                                        </strong>
                                        <p id="validation-text" class="alert-text">
                                            End time is after start time, within 08:00&ndash;20:00 operating hours, and the selected time is available.
                                        </p>
                                    </div>
                                </div>

                                <div class="booking-form-actions">
                                    <a href="facilities-user.php" class="action-button action-button-booking action-button-outline">
                                        Back to facilities
                                    </a>
                                    <button type="submit" id="booking-submit-btn" class="action-button action-button-booking action-button-full">
                                        <img src="../images/arrow-right-white-icon.svg" alt="">
                                        Submit booking
                                    </button>
                                </div>

                                <p class="booking-footnote">
                                    Auditorium requests wait for Admin BM approval; sports courts are approved automatically.
                                </p>
                            </form>
                        </div>

                        <div class="booking-side-col">
                            <div class="card card-availability">
                                <div class="card-title card-title-large">
                                    <h2 id="availability-heading">Availability &middot; 30 Oct 2026</h2>
                                    <p id="availability-subheading">Outdoor Multipurpose Court &middot; operating hours 08:00&ndash;20:00</p>
                                </div>

                                <div class="date-switcher">
                                    <button type="button" id="prev-date-btn" class="date-nav-btn" aria-label="Previous date">
                                        <img src="../images/chevron-left-gray-icon.svg" alt="">
                                    </button>
                                    <button type="button" id="calendar-toggle-btn" class="date-trigger-btn" aria-expanded="false">
                                        <img src="../images/stats-bookings-blue-icon.svg" alt="">
                                        <span id="active-date-label">Friday, 30 October</span>
                                        <img src="../images/chevron-down-gray-icon.svg" alt="">
                                    </button>
                                    <button type="button" id="next-date-btn" class="date-nav-btn" aria-label="Next date">
                                        <img src="../images/chevron-right-gray-icon.svg" alt="">
                                    </button>
                                </div>

                                <!-- INLINE CALENDAR VIEW (Toggles when clicking the date) -->
                                <div id="availability-calendar-panel" class="availability-calendar" hidden>
                                    <div class="calendar-header">
                                        <button type="button" id="cal-prev-month" class="cal-month-btn" aria-label="Previous month">
                                            <img src="../images/chevron-left-gray-icon.svg" alt="">
                                        </button>
                                        <strong id="cal-month-label">October 2026</strong>
                                        <button type="button" id="cal-next-month" class="cal-month-btn" aria-label="Next month">
                                            <img src="../images/chevron-right-gray-icon.svg" alt="">
                                        </button>
                                    </div>
                                    <div class="calendar-weekdays">
                                        <span>Su</span>
                                        <span>Mo</span>
                                        <span>Tu</span>
                                        <span>We</span>
                                        <span>Th</span>
                                        <span>Fr</span>
                                        <span>Sa</span>
                                    </div>
                                    <div id="cal-days-grid" class="calendar-days"></div>
                                    <p class="calendar-legend-hint">
                                        Select a date to view booked schedules on that day. Dots mark dates with existing bookings.
                                    </p>
                                </div>

                                <!-- BOOKED SCHEDULE VIEW (Default Read-Only List) -->
                                <div id="availability-schedule-panel" class="availability-schedule">
                                    <div class="schedule-list-head">
                                        <span class="outcome-label">BOOKED SCHEDULE ON THIS DATE</span>
                                        <span id="booked-count-pill" class="schedule-count-pill">2 booked</span>
                                    </div>

                                    <div id="booked-slots-list" class="booked-slots-list"></div>

                                    <div class="slot-available-note">
                                        <img src="../images/check-circle-green-icon.svg" alt="">
                                        <p id="availability-open-note">
                                            All other operating hours (08:00&ndash;20:00 WIB) outside the booked schedules listed above are still open and available to book.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <img src="../images/info-blue-icon.svg" alt="" class="alert-icon">
                                <div class="alert-body">
                                    <strong class="alert-title">Before you submit</strong>
                                    <ul class="rules-list">
                                        <li>All required fields must be filled; end time must be after start time.</li>
                                        <li>Pending and Approved block the same facility/date.</li>
                                        <li>Rejected and Cancelled release the time.</li>
                                        <li>These rules are checked in the form and again on submission.</li>
                                    </ul>
                                </div>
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
