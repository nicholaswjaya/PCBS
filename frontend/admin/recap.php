<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_ADMIN); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Filter rekap dari query string (GET) — bisa di-bookmark / dibagikan
//   ?month=2026-12&facility=1&status=Pending&page=2
// ---------------------------------------------------------------------------
const RECAP_PER_PAGE = 10;

$monthOptions = recap_month_options();
$facilityList = facilities_all();

$month = is_string($_GET['month'] ?? null) ? $_GET['month'] : date('Y-m'); // default: bulan ini
if ($month !== 'all' && !isset($monthOptions[$month])) {
    $month = date('Y-m');
}
$facilityId = int_param($_GET, 'facility');
$status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], BOOKING_STATUSES, true) ? $_GET['status'] : '';
$page = max(1, int_param($_GET, 'page'));

$filters = ['month' => $month === 'all' ? '' : $month, 'facility' => $facilityId, 'status' => $status];
$recap = bookings_recap($filters, $page, RECAP_PER_PAGE);

$totalPages = max(1, (int) ceil($recap['total'] / RECAP_PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
    $recap = bookings_recap($filters, $page, RECAP_PER_PAGE);
}
$from = $recap['total'] ? ($page - 1) * RECAP_PER_PAGE + 1 : 0;
$to   = min($page * RECAP_PER_PAGE, $recap['total']);

$periodLabel = $month === 'all' ? 'all months' : ($monthOptions[$month] ?? $month);
$facilityLabel = 'all campus facilities';
foreach ($facilityList as $f) {
    if ((int) $f['facility_id'] === $facilityId) {
        $facilityLabel = $f['nama_fasilitas'];
    }
}

/** URL halaman ini dengan filter aktif + parameter yang diganti. */
function recap_url(array $override): string
{
    global $month, $facilityId, $status, $page;
    $q = array_merge(['month' => $month, 'facility' => $facilityId ?: null, 'status' => $status ?: null, 'page' => $page], $override);
    $q = array_filter($q, fn ($v) => $v !== null && $v !== '' && $v !== 1);
    return 'recap.php' . ($q ? '?' . http_build_query($q) : '');
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Booking Recap · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script src="../assets/js/admin-recap.js" defer></script>
    </head>
    <body data-role="admin">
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
                    <span class="nav-section-title">ADMIN BM WORKSPACE</span>
                    <ul class="side-link">
                        <li>
                            <a href="dashboard.php">
                                <img src="../assets/images/dashboard-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/dashboard-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="requests.php">
                                <img src="../assets/images/requests-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/requests-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Auditorium requests</span>
                            </a>
                        </li>
                        <li>
                            <a href="facilities.php">
                                <img src="../assets/images/facility-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/facility-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Facility management</span>
                            </a>
                        </li>
                        <li class="side-active">
                            <a href="recap.php">
                                <img src="../assets/images/recap-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/recap-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Booking recap</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <div class="side-card side-announcement">
                    <img src="../assets/images/shield-check-icon.svg" class="icon-images side-icon" alt="shield-check">
                    <span class="nav-section-title">A well-managed campus</span>
                    <p class="card-text">
                        Review auditorium requests and keep facility information up to date.
                    </p>
                </div>

                <div class="side-card side-logout">
                    <a href="recap.php">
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
                            <li><a href="recap.php">Booking recap</a></li>
                        </ul>
                    </div>
                    <div class="topbar-content topbar-right">
                        <div class="topbar-date">
                            <span id="current-date"><?= date('D, d M Y') ?></span>
                        </div>
                        <span class="topbar-divider">|</span>
                        <div class="topbar-user">
                            <div class="topbar-user-icon" id="initials-user"></div>
                            <div class="topbar-user-name">
                                <span id="nama-user"></span>
                                <div class="topbar-user-role">
                                    <span id="role-user"></span>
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
                                    <h1>Booking recap</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>A complete record of campus bookings. Narrow the view by month, facility or current status.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 2. MULTI-FILTER BAR CARD (form GET) -->
                    <section class="card card-recap-filter">
                        <form id="recap-filter-form" method="GET" action="recap.php" class="recap-filter-grid">
                            <div class="form-group">
                                <div class="label-wrapper">
                                    <label for="recap-month">Booking month</label>
                                </div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="recap-month" name="month">
                                        <option value="all" <?= $month === 'all' ? 'selected' : '' ?>>All months</option>
                                        <?php foreach ($monthOptions as $value => $label): ?>
                                            <option value="<?= e($value) ?>" <?= $value === $month ? 'selected' : '' ?>>
                                                <?= e($label) ?><?= $value === date('Y-m') ? ' (this month)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper">
                                    <label for="recap-facility">Facility</label>
                                </div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="recap-facility" name="facility">
                                        <option value="" <?= $facilityId === 0 ? 'selected' : '' ?>>All facilities</option>
                                        <?php foreach ($facilityList as $f): ?>
                                            <option value="<?= (int) $f['facility_id'] ?>" <?= (int) $f['facility_id'] === $facilityId ? 'selected' : '' ?>>
                                                <?= e($f['nama_fasilitas']) ?><?= $f['status_operasional'] !== 'Aktif' ? ' (' . facility_status_badge($f['status_operasional'])[1] . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="label-wrapper">
                                    <label for="recap-status">Booking status</label>
                                </div>
                                <div class="input-wrapper select-wrapper">
                                    <select id="recap-status" name="status">
                                        <option value="" <?= $status === '' ? 'selected' : '' ?>>All statuses</option>
                                        <?php foreach (BOOKING_STATUSES as $s): ?>
                                            <option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                </div>
                            </div>

                            <button type="submit" id="recap-apply-btn" class="action-button action-button-booking">
                                Apply filters
                            </button>

                            <a href="recap.php" id="recap-reset-btn" class="action-button action-button-booking action-button-outline">
                                Reset
                            </a>
                        </form>

                        <p class="booking-footnote">
                            Showing bookings whose event date falls in the selected month &middot; all requesters &middot; times in WIB (UTC+7)
                        </p>
                    </section>

                    <!-- 3. ALL BOOKING RECORDS TABLE CARD (dari database) -->
                    <section class="card card-recap-records">
                        <div class="card-title card-title-large">
                            <h2>All booking records</h2>
                            <p id="recap-results-subtitle">
                                <?= $recap['total'] ?> <?= $recap['total'] === 1 ? 'result' : 'results' ?> for <?= e($periodLabel) ?>
                                &middot; <?= $status !== '' ? e($status) . ' bookings' : 'current statuses' ?> across <?= e($facilityLabel) ?>.
                            </p>
                        </div>

                        <div class="recap-summary-strip">
                            <strong id="recap-total-count"><?= $recap['total'] ?> <?= $recap['total'] === 1 ? 'record' : 'records' ?></strong>
                            <?php foreach (BOOKING_STATUSES as $s): [$cls] = booking_status_badge($s); ?>
                                <a class="recap-pill-item<?= $status === $s ? ' recap-pill-active' : '' ?>"
                                   href="<?= e(recap_url(['status' => $status === $s ? null : $s, 'page' => null])) ?>"
                                   title="<?= $status === $s ? 'Show all statuses' : 'Show only ' . $s ?>">
                                    <span class="<?= $cls ?>"><?= $s ?></span>
                                    <span id="recap-<?= strtolower($s) ?>-count"><?= $recap['counts'][$s] ?></span>
                                </a>
                            <?php endforeach; ?>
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
                                    <?php foreach ($recap['rows'] as $r): [$cls, $txt] = booking_status_badge($r['status']); ?>
                                        <tr>
                                            <td>
                                                <?php if ($r['status'] === 'Pending'): ?>
                                                    <a class="cell-primary recap-code-link" href="request-review.php?id=<?= (int) $r['booking_id'] ?>"><?= e(booking_code($r)) ?></a>
                                                <?php else: ?>
                                                    <span class="cell-primary"><?= e(booking_code($r)) ?></span>
                                                <?php endif; ?>
                                                <span class="cell-secondary"><?= e($r['peminjam_nama']) ?></span>
                                            </td>
                                            <td>
                                                <span class="cell-primary"><?= e($r['nama_fasilitas']) ?></span>
                                                <span class="cell-secondary">
                                                    <?= match ($r['status']) {
                                                        'Pending'   => 'Awaiting Admin BM review',
                                                        'Cancelled' => 'Cancelled by requester',
                                                        default     => e($r['status'] . ' by ' . ($r['pemutus_nama'] ?? 'Admin BM')),
                                                    } ?>
                                                </span>
                                            </td>
                                            <td><?= e(format_date_short($r['tanggal_pinjam'])) ?></td>
                                            <td><?= e(format_time_range($r['jam_mulai'], $r['jam_selesai'])) ?></td>
                                            <td><?= e(mb_strimwidth($r['keperluan'], 0, 80, '…')) ?></td>
                                            <td><span class="<?= $cls ?>"><?= $txt ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$recap['rows']): ?>
                                        <tr>
                                            <td colspan="6" class="recap-empty">
                                                <strong>No bookings found</strong>
                                                <span>Try another month, or choose “All months” to see every booking.</span>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="table-pagination">
                            <span id="recap-pagination-text">
                                <?= $recap['total'] ? "Showing {$from}&ndash;{$to} of {$recap['total']} records" : 'No records' ?>
                            </span>
                            <nav class="pagination-controls" aria-label="Recap pages">
                                <?php if ($page > 1): ?>
                                    <a class="page-btn" href="<?= e(recap_url(['page' => $page - 1])) ?>">Previous</a>
                                <?php else: ?>
                                    <button type="button" class="page-btn" disabled>Previous</button>
                                <?php endif; ?>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <a class="page-btn<?= $p === $page ? ' page-btn-active' : '' ?>" href="<?= e(recap_url(['page' => $p])) ?>"
                                       <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a class="page-btn" href="<?= e(recap_url(['page' => $page + 1])) ?>">Next</a>
                                <?php else: ?>
                                    <button type="button" class="page-btn" disabled>Next</button>
                                <?php endif; ?>
                            </nav>
                        </div>
                    </section>

                    <!-- 4. OCCUPANCY POLICY CALLOUT -->
                    <div class="alert alert-info recap-banner">
                        <img src="../assets/images/info-blue-icon.svg" alt="" class="alert-icon">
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
