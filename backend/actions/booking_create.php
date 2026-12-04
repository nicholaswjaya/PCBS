<?php
/**
 * Membuat booking baru (FR-05, FR-06, FR-07) — khusus Mahasiswa.
 *
 * Alur:
 *   1. Validasi input (fasilitas, tanggal, jam operasional, keperluan)
 *   2. TRANSAKSI: kunci baris fasilitas (FOR UPDATE) supaya dua mahasiswa
 *      yang submit bersamaan untuk slot yang sama tidak sama-sama lolos
 *   3. Cek bentrok dengan booking Pending/Approved
 *   4. INSERT dengan status Pending — SEMUA booking wajib diputuskan Admin BM
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

const BOOKING_FORM = 'frontend/user/booking.php';

$user = require_role(ROLE_MAHASISWA);

if (!is_post()) {
    redirect(BOOKING_FORM);
}

csrf_verify(BOOKING_FORM);

$facilityId = int_param($_POST, 'facility_id');
$date       = post_str('tanggal_pinjam');
$start      = post_str('jam_mulai');
$end        = post_str('jam_selesai');
$purpose    = post_str('keperluan');

/** Kembali ke form dengan pesan error & isian lama. */
function back_with_error(string $title, string $message = ''): never
{
    old_set($_POST);
    flash_set('danger', $title, $message);
    redirect(BOOKING_FORM);
}

// ---------------------------------------------------------------------------
// 1. Validasi input
// ---------------------------------------------------------------------------
if ($facilityId <= 0 || $date === '' || $start === '' || $end === '' || $purpose === '') {
    back_with_error('Data belum lengkap', 'Fasilitas, tanggal, jam mulai, jam selesai, dan keperluan wajib diisi.');
}

if (!is_valid_date($date)) {
    back_with_error('Tanggal tidak valid', 'Pilih tanggal dari kalender.');
}
$dateObj = new DateTimeImmutable($date);

// Jam harus format HH:00 (slot per jam) di dalam jam operasional 08:00–20:00
$validTime = fn (string $t): bool => (bool) preg_match('/^([01]\d|2[0-3]):00$/', $t);
if (!$validTime($start) || !$validTime($end)) {
    back_with_error('Jam tidak valid', 'Pilih jam mulai dan jam selesai dari daftar.');
}
$start .= ':00';
$end   .= ':00';

if ($start < OPERATING_OPEN || $end > OPERATING_CLOSE) {
    back_with_error('Di luar jam operasional', 'Booking hanya bisa antara ' . FACILITY_OPERATING_HOURS . ' WIB.');
}
if ($end <= $start) {
    back_with_error('Rentang jam tidak valid', 'Jam selesai harus setelah jam mulai.');
}

$now = new DateTimeImmutable('now');
if (new DateTimeImmutable("{$date} {$start}") <= $now) {
    back_with_error('Waktu sudah lewat', 'Pilih tanggal dan jam mulai yang belum lewat.');
}
if ($dateObj > $now->modify('+90 days')) {
    back_with_error('Tanggal terlalu jauh', 'Booking hanya bisa dibuat paling lambat 90 hari ke depan.');
}

if (mb_strlen($purpose) < 5) {
    back_with_error('Keperluan terlalu singkat', 'Jelaskan kegiatan Anda minimal 5 karakter.');
}
if (mb_strlen($purpose) > 1000) {
    back_with_error('Keperluan terlalu panjang', 'Maksimal 1000 karakter.');
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // -----------------------------------------------------------------------
    // 2. Kunci fasilitas: semua booking ke fasilitas ini antre satu per satu
    // -----------------------------------------------------------------------
    $stmt = $pdo->prepare('SELECT * FROM facilities WHERE facility_id = :id FOR UPDATE');
    $stmt->execute(['id' => $facilityId]);
    $facility = $stmt->fetch();

    if (!$facility || $facility['status_operasional'] !== 'Aktif') {
        $pdo->rollBack();
        back_with_error('Fasilitas tidak tersedia', 'Fasilitas yang dipilih sedang tidak aktif. Pilih fasilitas lain.');
    }

    // -----------------------------------------------------------------------
    // 3. Cek bentrok (Pending & Approved sama-sama memblokir slot)
    // -----------------------------------------------------------------------
    $conflicts = booking_conflicts($facilityId, $date, $start, $end);
    if ($conflicts) {
        $pdo->rollBack();
        $c = $conflicts[0];
        back_with_error(
            'Jadwal bentrok',
            "{$facility['nama_fasilitas']} sudah terisi " . format_time_range($c['jam_mulai'], $c['jam_selesai'])
            . ' (' . booking_code($c) . ', ' . $c['status'] . '). Pilih jam lain.'
        );
    }

    // -----------------------------------------------------------------------
    // 4. Simpan
    // -----------------------------------------------------------------------
    $insert = $pdo->prepare(
        'INSERT INTO bookings (user_id, facility_id, tanggal_pinjam, jam_mulai, jam_selesai, keperluan, status)
         VALUES (:user, :facility, :tanggal, :mulai, :selesai, :keperluan, :status)'
    );
    $insert->execute([
        'status'    => 'Pending', // selalu Pending: semua booking wajib diputuskan Admin BM
        'user'      => $user['user_id'],
        'facility'  => $facilityId,
        'tanggal'   => $date,
        'mulai'     => $start,
        'selesai'   => $end,
        'keperluan' => $purpose,
    ]);
    $newId = (int) $pdo->lastInsertId();

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[booking_create] ' . $e->getMessage());
    back_with_error('Server sedang bermasalah', 'Booking belum tersimpan. Coba lagi nanti.');
}

old_clear();
redirect('frontend/user/booking-result.php?id=' . $newId);
