<?php
/**
 * Pembatalan booking oleh mahasiswa (FR-09).
 *
 * Aturan:
 *   - hanya pemilik booking yang boleh membatalkan
 *   - hanya status Pending yang bisa dibatalkan
 *   - setelah Cancelled, slot jam otomatis bebas lagi (cek bentrok hanya
 *     menghitung Pending & Approved)
 * Dijalankan dalam transaksi + FOR UPDATE supaya tidak balapan dengan admin
 * yang sedang meng-approve request yang sama.
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

const HISTORY_PAGE = 'frontend/user/history.php';

$user = require_role(ROLE_MAHASISWA);

if (!is_post()) {
    redirect(HISTORY_PAGE);
}

csrf_verify(HISTORY_PAGE);

$id = int_param($_POST, 'booking_id');
if ($id <= 0) {
    flash_set('danger', 'Permintaan tidak valid', 'Pilih booking dari daftar riwayat.');
    redirect(HISTORY_PAGE);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT b.*, f.nama_fasilitas
           FROM bookings b
           JOIN facilities f ON f.facility_id = b.facility_id
          WHERE b.booking_id = :id
          FOR UPDATE'
    );
    $stmt->execute(['id' => $id]);
    $booking = $stmt->fetch();

    // Booking milik orang lain diperlakukan sama dengan "tidak ada"
    // agar ID booking orang lain tidak bisa ditebak-tebak.
    if (!$booking || (int) $booking['user_id'] !== (int) $user['user_id']) {
        $pdo->rollBack();
        flash_set('danger', 'Booking tidak ditemukan', 'Pilih booking dari daftar riwayat Anda.');
        redirect(HISTORY_PAGE);
    }

    $code = booking_code($booking);

    if ($booking['status'] !== 'Pending') {
        $pdo->rollBack();
        flash_set('warning', "{$code} tidak bisa dibatalkan",
            "Status saat ini {$booking['status']}. Hanya booking Pending yang bisa dibatalkan.");
        redirect(HISTORY_PAGE);
    }

    $update = $pdo->prepare(
        "UPDATE bookings SET status = 'Cancelled', diputuskan_oleh = NULL WHERE booking_id = :id"
    );
    $update->execute(['id' => $id]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[booking_cancel] ' . $e->getMessage());
    flash_set('danger', 'Server sedang bermasalah', 'Booking belum dibatalkan. Coba lagi nanti.');
    redirect(HISTORY_PAGE);
}

flash_set(
    'success',
    "Pembatalan tercatat · {$code}",
    "Request {$booking['nama_fasilitas']} untuk " . format_date_short($booking['tanggal_pinjam']) . ', '
    . format_time_range($booking['jam_mulai'], $booking['jam_selesai'])
    . ' sekarang Cancelled dan slot waktunya sudah dibebaskan.'
);
redirect(HISTORY_PAGE);
