<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/core/bootstrap.php';
$user = require_role(ROLE_ADMIN); // hanya role ini yang boleh membuka halaman

// ---------------------------------------------------------------------------
// Data fasilitas dari database (FR-09)
// ---------------------------------------------------------------------------
$facilities = facilities_all();

$counts = ['total' => count($facilities), 'Aktif' => 0, 'Maintenance' => 0, 'Nonaktif' => 0];
foreach ($facilities as $f) {
    $counts[$f['status_operasional']]++;
}

// Editor: mode tambah (?mode=add) atau edit fasilitas terpilih (?id=...)
$mode = (($_GET['mode'] ?? '') === 'add' || !$facilities) ? 'add' : 'edit';
$selected = null;
if ($mode === 'edit') {
    $selectedId = int_param($_GET, 'id');
    foreach ($facilities as $f) {
        if ((int) $f['facility_id'] === $selectedId) {
            $selected = $f;
            break;
        }
    }
    $selected ??= $facilities[0];
}

// Nilai awal form: input lama (jika validasi gagal) > data fasilitas terpilih > default tambah
$form = [
    'facility_id'        => $selected ? (string) $selected['facility_id'] : '',
    'nama_fasilitas'     => old('nama_fasilitas', $selected['nama_fasilitas'] ?? ''),
    'jenis_fasilitas'    => old('jenis_fasilitas', $selected['jenis_fasilitas'] ?? 'lapangan'),
    'lokasi'             => old('lokasi', $selected['lokasi'] ?? ''),
    'kapasitas'          => old('kapasitas', isset($selected['kapasitas']) ? (string) $selected['kapasitas'] : ''),
    'deskripsi'          => old('deskripsi', $selected['deskripsi'] ?? ''),
    'status_operasional' => old('status_operasional', $selected['status_operasional'] ?? 'Aktif'),
];
old_clear();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Facility Management · Pradita Court Booking System</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../assets/css/main.css">
        <script src="../assets/js/script.js" defer></script>
        <script src="../assets/js/admin-facilities.js" defer></script>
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
                        <li class="side-active">
                            <a href="facilities.php">
                                <img src="../assets/images/facility-gray-icon.svg" alt="" class="icon icon-default">
                                <img src="../assets/images/facility-white-icon.svg" alt="" class="icon icon-active">
                                <span class="side-link-title">Facility management</span>
                            </a>
                        </li>
                        <li>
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
                            <li><a href="facilities.php">Facility management</a></li>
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
                                    <h1>Facility management</h1>
                                </div>
                                <div class="dashboard-intro-description">
                                    <p>Keep campus spaces accurate, available and ready for the right approval path.</p>
                                </div>
                            </div>
                            <div class="dashboard-action">
                                <button type="button" id="btn-add-facility" class="action-button action-button-booking">
                                    <img src="../assets/images/plus-white-icon.svg" alt="">
                                    Add facility
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- 2. COMPACT INLINE FACILITY STATS (dari database) -->
                    <section class="facility-admin-stats">
                        <div class="card card-stat-inline">
                            <span id="stat-fac-total" class="stat-inline-num"><?= $counts['total'] ?></span>
                            <span class="stat-inline-label">Total facilities</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-active" class="stat-inline-num"><?= $counts['Aktif'] ?></span>
                            <span class="stat-inline-label">Active</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-maintenance" class="stat-inline-num"><?= $counts['Maintenance'] ?></span>
                            <span class="stat-inline-label">Maintenance</span>
                        </div>

                        <div class="card card-stat-inline">
                            <span id="stat-fac-inactive" class="stat-inline-num"><?= $counts['Nonaktif'] ?></span>
                            <span class="stat-inline-label">Inactive</span>
                        </div>
                    </section>

                    <!-- 3. CAMPUS FACILITIES TABLE & EDITOR PANEL -->
                    <section class="facility-mgmt-layout">
                        <div class="facility-mgmt-main">
                            <div class="card card-campus-facilities">
                                <div class="card-title card-title-large">
                                    <h2>Campus facilities</h2>
                                    <p id="campus-facilities-sub"><?= $counts['total'] ?> records &middot; choose View or Edit to inspect facility details.</p>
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
                                                <option value="Aktif">Active</option>
                                                <option value="Maintenance">Maintenance</option>
                                                <option value="Nonaktif">Inactive</option>
                                            </select>
                                            <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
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
                                            <?php foreach ($facilities as $f):
                                                $fid = (int) $f['facility_id'];
                                                [$badgeClass, $badgeText] = facility_status_badge($f['status_operasional']);
                                                $isSelected = $selected && $fid === (int) $selected['facility_id'];
                                            ?>
                                            <tr
                                                <?= $isSelected ? 'class="mgmt-row-selected"' : '' ?>
                                                data-id="<?= $fid ?>"
                                                data-name="<?= e($f['nama_fasilitas']) ?>"
                                                data-type="<?= e($f['jenis_fasilitas']) ?>"
                                                data-type-label="<?= e(facility_type_label($f['jenis_fasilitas'])) ?>"
                                                data-location="<?= e($f['lokasi']) ?>"
                                                data-capacity="<?= e((string) $f['kapasitas']) ?>"
                                                data-description="<?= e($f['deskripsi']) ?>"
                                                data-status="<?= e($f['status_operasional']) ?>"
                                            >
                                                <td>
                                                    <span class="cell-primary"><?= e($f['nama_fasilitas']) ?></span>
                                                    <span class="cell-secondary">
                                                        <?= e(facility_type_label($f['jenis_fasilitas'])) ?>
                                                        <?= $f['kapasitas'] ? '&middot; ' . (int) $f['kapasitas'] . ' people' : '' ?>
                                                    </span>
                                                    <span class="cell-tertiary"><?= e($f['lokasi']) ?></span>
                                                </td>
                                                <td><span class="<?= $badgeClass ?>"><?= $badgeText ?></span></td>
                                                <td>
                                                    <span class="cell-secondary approval-required-text">Required</span>
                                                    <span class="cell-tertiary approval-required-text">Admin BM</span>
                                                </td>
                                                <td>
                                                    <div class="mgmt-actions-cell">
                                                        <div class="mgmt-inline-links">
                                                            <button type="button" class="table-link-btn table-link-primary" data-action="view">View</button>
                                                            <button type="button" class="table-link-btn table-link-primary" data-action="edit">Edit</button>
                                                        </div>
                                                        <div class="mgmt-inline-links">
                                                            <form method="POST" action="../../backend/actions/facility_status.php" class="mgmt-row-form"
                                                                  data-confirm="<?= $f['status_operasional'] === 'Nonaktif'
                                                                      ? e('Aktifkan kembali ' . $f['nama_fasilitas'] . '?')
                                                                      : e('Nonaktifkan ' . $f['nama_fasilitas'] . '? Fasilitas tidak bisa dibooking, riwayat tetap tersimpan.') ?>">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="facility_id" value="<?= $fid ?>">
                                                                <?php if ($f['status_operasional'] === 'Nonaktif'): ?>
                                                                    <input type="hidden" name="action" value="activate">
                                                                    <button type="submit" class="table-link-btn table-link-primary">Activate</button>
                                                                <?php else: ?>
                                                                    <input type="hidden" name="action" value="deactivate">
                                                                    <button type="submit" class="table-link-btn table-link-danger">Deactivate</button>
                                                                <?php endif; ?>
                                                            </form>
                                                            <?php if ((int) $f['total_booking'] === 0): ?>
                                                                <form method="POST" action="../../backend/actions/facility_status.php" class="mgmt-row-form"
                                                                      data-confirm="<?= e('Hapus permanen ' . $f['nama_fasilitas'] . '? Tindakan ini tidak bisa dibatalkan.') ?>">
                                                                    <?= csrf_field() ?>
                                                                    <input type="hidden" name="facility_id" value="<?= $fid ?>">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <button type="submit" class="table-link-btn table-link-danger">Delete</button>
                                                                </form>
                                                            <?php else: ?>
                                                                <span class="table-link-muted"><?= (int) $f['total_booking'] ?> bookings</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if (!$facilities): ?>
                                    <p class="booking-footnote">No facilities yet. Use <strong>Add facility</strong> to create the first record.</p>
                                <?php endif; ?>

                                <p class="booking-footnote">
                                    Approval is set per facility. Facilities with booking history can only be deactivated, so existing records remain in the booking recap.
                                </p>
                            </div>

                            <div class="alert alert-warning">
                                <img src="../assets/images/info-amber-icon.svg" alt="" class="alert-icon">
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
                                <h2 id="editor-heading"><?= $mode === 'add' ? 'Add facility' : 'Edit facility' ?></h2>
                                <p id="editor-subheading">
                                    <?= $mode === 'add'
                                        ? 'Create a new campus facility record'
                                        : 'Selected record &middot; ' . e($selected['nama_fasilitas']) ?>
                                </p>
                            </div>

                            <form id="facility-editor-form" class="editor-fields" method="POST" action="../../backend/actions/facility_save.php">
                                <?= csrf_field() ?>
                                <input type="hidden" id="edit-facility-id" name="facility_id" value="<?= e($form['facility_id']) ?>">

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-name">Facility name *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="text" id="edit-facility-name" name="nama_fasilitas"
                                               value="<?= e($form['nama_fasilitas']) ?>" maxlength="100" required>
                                    </div>
                                </div>

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="edit-facility-type">Facility type *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="edit-facility-type" name="jenis_fasilitas">
                                                <option value="auditorium" <?= $form['jenis_fasilitas'] === 'auditorium' ? 'selected' : '' ?>>Auditorium</option>
                                                <option value="lapangan" <?= $form['jenis_fasilitas'] === 'lapangan' ? 'selected' : '' ?>>Sports court</option>
                                            </select>
                                            <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="edit-facility-capacity">Capacity (people)</label>
                                        </div>
                                        <div class="input-wrapper">
                                            <input type="number" id="edit-facility-capacity" name="kapasitas"
                                                   value="<?= e($form['kapasitas']) ?>" min="1" max="100000" placeholder="Optional">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-location">Location *</label>
                                    </div>
                                    <div class="input-wrapper">
                                        <input type="text" id="edit-facility-location" name="lokasi"
                                               value="<?= e($form['lokasi']) ?>" maxlength="200" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="label-wrapper">
                                        <label for="edit-facility-description">Description</label>
                                    </div>
                                    <div class="input-wrapper textarea-wrapper">
                                        <textarea id="edit-facility-description" name="deskripsi" maxlength="1000"
                                                  placeholder="Equipment, rules or other notes (optional)"><?= e($form['deskripsi']) ?></textarea>
                                    </div>
                                </div>

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <div class="label-wrapper">
                                            <label for="edit-facility-status">Operational status *</label>
                                        </div>
                                        <div class="input-wrapper select-wrapper">
                                            <select id="edit-facility-status" name="status_operasional">
                                                <option value="Aktif" <?= $form['status_operasional'] === 'Aktif' ? 'selected' : '' ?>>Active</option>
                                                <option value="Maintenance" <?= $form['status_operasional'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                                <option value="Nonaktif" <?= $form['status_operasional'] === 'Nonaktif' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                            <img src="../assets/images/chevron-down-gray-icon.svg" alt="" class="select-chevron">
                                        </div>
                                    </div>

                                </div>

                                <div class="approval-rule-box">
                                    <img src="../assets/images/lock-blue-icon.svg" alt="">
                                    <span id="edit-approval-label">Every booking waits for Admin BM review</span>
                                </div>

                                <div class="editor-actions" id="editor-actions">
                                    <button type="button" id="btn-discard-facility" class="action-button action-button-booking action-button-outline">
                                        Discard
                                    </button>
                                    <button type="submit" class="action-button action-button-booking action-button-full">
                                        <?= $mode === 'add' ? 'Add facility' : 'Save changes' ?>
                                    </button>
                                </div>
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
