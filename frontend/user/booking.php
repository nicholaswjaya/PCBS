<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_MAHASISWA); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Data form booking dari database
// ---------------------------------------------------------------------------
$facilities = facilities_bookable();
$schedule   = booking_schedule_upcoming();

// Fasilitas terpilih: isian lama (setelah error) > ?facility_id= > pertama
$selectedFacility = (int) old('facility_id', (string) int_param($_GET, 'facility_id'));
$facilityIds = array_map(fn ($f) => (int) $f['facility_id'], $facilities);
if (!in_array($selectedFacility, $facilityIds, true)) {
    $selectedFacility = $facilityIds[0] ?? 0;
}

$today      = date('Y-m-d');
$maxDate    = date('Y-m-d', strtotime('+90 days'));
$selDate    = old('tanggal_pinjam', date('Y-m-d', strtotime('+1 day')));
// Isian lama bisa berisi tanggal rusak (mis. dari request yang dimanipulasi):
// pakai default besok agar label kalender tidak error.
if (!is_valid_date($selDate)) {
    $selDate = date('Y-m-d', strtotime('+1 day'));
}
$selStart   = old('jam_mulai', '09:00');
$selEnd     = old('jam_selesai', '11:00');
$selPurpose = old('keperluan');
old_clear();

$startHours = array_map(fn ($h) => sprintf('%02d:00', $h), range(8, 19));
$endHours   = array_map(fn ($h) => sprintf('%02d:00', $h), range(9, 20));

/** Data untuk JS: meta tiap fasilitas + jadwal terisi (tanpa keperluan peminjam lain). */
$bookingData = [
    'today'      => $today,
    'facilities' => array_column(array_map(fn ($f) => [
        'id'       => (int) $f['facility_id'],
        'name'     => $f['nama_fasilitas'],
        'hint'     => 'Active · ' . $f['lokasi']
                      . ($f['kapasitas'] ? ' · up to ' . (int) $f['kapasitas'] . ' people' : '')
                      . ' · Admin BM approval required',
    ], $facilities), null, 'id'),
    'schedule'   => $schedule,
];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>New Booking · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script>window.PCBS_BOOKING = <?= json_encode($bookingData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
        <script src="../assets/js/booking.js" defer></script>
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

                            <?php if (!$facilities): ?>
                                <div class="alert alert-warning">
                                    <img src="../assets/images/info-amber-icon.svg" alt="" class="alert-icon">
                                    <div class="alert-body">
                                        <strong class="alert-title">No facility is open for booking</strong>
                                        <p class="alert-text">All facilities are under maintenance or inactive. Please check again later.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                            <form id="booking-form" class="booking-form-fields" method="POST" action="../../backend/actions/booking_create.php">
                                <?= csrf_field() ?>
                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-facility">Facility *</label>
                                    </div>
                                    <div class="input-wrapper select-wrapper">
                                        <select id="booking-facility" name="facility_id" required>
                                            <?php foreach ($facilities as $f): ?>
                                                <option value="<?= (int) $f['facility_id'] ?>" <?= (int) $f['facility_id'] === $selectedFacility ? 'selected' : '' ?>>
                                                    <?= e($f['nama_fasilitas']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                    </div>
                                    <span id="facility-meta-hint" class="field-hint">
                                        <?= e($bookingData['facilities'][$selectedFacility]['hint']) ?>
                                    </span>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-date">Booking date *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="date" id="booking-date" name="tanggal_pinjam" value="<?= e($selDate) ?>"
                                               min="<?= $today ?>" max="<?= $maxDate ?>" required>
                                    </div>
                                </div>

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="booking-start-time">Start time *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="booking-start-time" name="jam_mulai" required>
                                                <?php foreach ($startHours as $h): ?>
                                                    <option value="<?= $h ?>" <?= $h === $selStart ? 'selected' : '' ?>><?= $h ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="booking-end-time">End time *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="booking-end-time" name="jam_selesai" required>
                                                <?php foreach ($endHours as $h): ?>
                                                    <option value="<?= $h ?>" <?= $h === $selEnd ? 'selected' : '' ?>><?= $h ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="booking-purpose">Purpose of booking *</label>
                                    </div>
                                    <div class="input-wrapper textarea-wrapper">
                                        <textarea id="booking-purpose" name="keperluan" maxlength="1000" placeholder="Describe your activity..." required><?= e($selPurpose) ?></textarea>
                                    </div>
                                    <span class="field-hint">Tell BM how you plan to use the facility.</span>
                                </div>

                                <div id="booking-validation-alert" class="alert alert-success">
                                    <img id="validation-icon" src="../assets/images/check-circle-green-icon.svg" alt="" class="alert-icon">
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
                                    <a href="facilities.php" class="action-button action-button-booking action-button-outline">
                                        Back to facilities
                                    </a>
                                    <button type="submit" id="booking-submit-btn" class="action-button action-button-booking action-button-full">
                                        <img src="../assets/images/arrow-right-white-icon.svg" alt="">
                                        Submit booking
                                    </button>
                                </div>

                                <p class="booking-footnote">
                                    <span id="booking-footnote-text">All booking requests are submitted as Pending and require Admin BM approval. Your time is held until a decision is made.</span>
                                </p>
                            </form>
                            <?php endif; ?>
                        </div>

                        <div class="booking-side-col">
                            <div class="card card-availability">
                                <div class="card-title card-title-large">
                                    <h2 id="availability-heading">Availability &middot; <?= e(date('d M Y', strtotime($selDate))) ?></h2>
                                    <p id="availability-subheading"><?= e($bookingData['facilities'][$selectedFacility]['name'] ?? '') ?> &middot; operating hours 08:00&ndash;20:00</p>
                                </div>

                                <div class="date-switcher">
                                    <button type="button" id="prev-date-btn" class="date-nav-btn" aria-label="Previous date">
                                        <img src="../assets/images/chevron-left-gray-icon.svg" alt="">
                                    </button>
                                    <button type="button" id="calendar-toggle-btn" class="date-trigger-btn" aria-expanded="false">
                                        <img src="../assets/images/stats-bookings-blue-icon.svg" alt="">
                                        <span id="active-date-label"><?= e(date('l, j F', strtotime($selDate))) ?></span>
                                        <img src="../assets/images/chevron-down-gray-icon.svg" alt="">
                                    </button>
                                    <button type="button" id="next-date-btn" class="date-nav-btn" aria-label="Next date">
                                        <img src="../assets/images/chevron-right-gray-icon.svg" alt="">
                                    </button>
                                </div>

                                <!-- INLINE CALENDAR VIEW (Toggles when clicking the date) -->
                                <div id="availability-calendar-panel" class="availability-calendar" hidden>
                                    <div class="calendar-header">
                                        <button type="button" id="cal-prev-month" class="cal-month-btn" aria-label="Previous month">
                                            <img src="../assets/images/chevron-left-gray-icon.svg" alt="">
                                        </button>
                                        <strong id="cal-month-label"><?= e(date('F Y', strtotime($selDate))) ?></strong>
                                        <button type="button" id="cal-next-month" class="cal-month-btn" aria-label="Next month">
                                            <img src="../assets/images/chevron-right-gray-icon.svg" alt="">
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
                                        <img src="../assets/images/check-circle-green-icon.svg" alt="">
                                        <p id="availability-open-note">
                                            All other operating hours (08:00&ndash;20:00 WIB) outside the booked schedules listed above are still open and available to book.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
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
