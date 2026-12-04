<?php
/**
 * Approve / Reject request booking (FR-08) — khusus Admin BM.
 *
 * Dijalankan dalam TRANSAKSI dengan SELECT ... FOR UPDATE agar:
 *   - dua admin tidak bisa memutuskan request yang sama bersamaan
 *   - dua request yang bentrok tidak bisa sama-sama di-Approve
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

const REQUEST_LIST = 'frontend/admin/requests.php';

$admin = require_role(ROLE_ADMIN);

if (!is_post()) {
    redirect(REQUEST_LIST);
}

$id       = int_param($_POST, 'booking_id');
$decision = post_str('decision');
$note     = post_str('catatan_admin');
$review   = 'frontend/admin/request-review.php?id=' . $id;

csrf_verify($id > 0 ? $review : REQUEST_LIST);

// ---------------------------------------------------------------------------
// 1. Validasi input
// ---------------------------------------------------------------------------
if ($id <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
    flash_set('danger', 'Permintaan tidak valid', 'Pilih Approve atau Reject dari halaman review.');
    redirect(REQUEST_LIST);
}
if (mb_strlen($note) > 1000) {
    flash_set('danger', 'Catatan terlalu panjang', 'Catatan untuk peminjam maksimal 1000 karakter.');
    redirect($review);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // -----------------------------------------------------------------------
    // 2. Kunci baris booking & pastikan statusnya MASIH Pending
    // -----------------------------------------------------------------------
    $stmt = $pdo->prepare(
        'SELECT b.*, f.nama_fasilitas, f.status_operasional
           FROM bookings b
           JOIN facilities f ON f.facility_id = b.facility_id
          WHERE b.booking_id = :id
          FOR UPDATE'
    );
    $stmt->execute(['id' => $id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $pdo->rollBack();
        flash_set('danger', 'Request tidak ditemukan');
        redirect(REQUEST_LIST);
    }

    $code = booking_code($booking);

    if ($booking['status'] !== 'Pending') {
        $pdo->rollBack();
        flash_set('warning', "{$code} sudah diproses", "Status saat ini: {$booking['status']}. Tidak ada perubahan yang disimpan.");
        redirect($review);
    }

    // -----------------------------------------------------------------------
    // 3. Syarat tambahan khusus Approve
    // -----------------------------------------------------------------------
    if ($decision === 'approve') {
        $reason = null;

        if ($booking['status_operasional'] !== 'Aktif') {
            $reason = "{$booking['nama_fasilitas']} sedang tidak aktif ({$booking['status_operasional']}).";
        } elseif (booking_is_past($booking)) {
            $reason = 'Tanggal acara sudah lewat.';
        } else {
            // Kunci baris fasilitas: semua approve & booking baru untuk fasilitas
            // ini antre satu per satu (sama seperti di booking_create.php)
            $pdo->prepare('SELECT facility_id FROM facilities WHERE facility_id = :id FOR UPDATE')
                ->execute(['id' => $booking['facility_id']]);

            // Kunci & cek booking Approved lain yang bentrok di slot yang sama
            $conflict = $pdo->prepare(
                "SELECT booking_id, created_at FROM bookings
                  WHERE facility_id = :facility AND tanggal_pinjam = :tanggal
                    AND status = 'Approved' AND booking_id <> :id
                    AND jam_mulai < :selesai AND jam_selesai > :mulai
                  FOR UPDATE"
            );
            $conflict->execute([
                'facility' => $booking['facility_id'],
                'tanggal'  => $booking['tanggal_pinjam'],
                'id'       => $id,
                'mulai'    => $booking['jam_mulai'],
                'selesai'  => $booking['jam_selesai'],
            ]);
            if ($other = $conflict->fetch()) {
                $reason = 'Slot ini sudah disetujui untuk ' . booking_code($other) . '.';
            }
        }

        if ($reason !== null) {
            $pdo->rollBack();
            flash_set('danger', "{$code} tidak bisa di-approve", $reason . ' Request ini hanya bisa ditolak.');
            redirect($review);
        }
    }

    // -----------------------------------------------------------------------
    // 4. Simpan keputusan
    // -----------------------------------------------------------------------
    $newStatus = $decision === 'approve' ? 'Approved' : 'Rejected';
    $update = $pdo->prepare(
        'UPDATE bookings
            SET status = :status, diputuskan_oleh = :admin, catatan_admin = :note
          WHERE booking_id = :id'
    );
    $update->execute([
        'status' => $newStatus,
        'admin'  => $admin['user_id'],
        'note'   => $note === '' ? null : $note,
        'id'     => $id,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[booking_decide] ' . $e->getMessage());
    flash_set('danger', 'Server sedang bermasalah', 'Keputusan belum tersimpan. Coba lagi nanti.');
    redirect($review);
}

flash_set(
    'success',
    "{$code} " . ($newStatus === 'Approved' ? 'disetujui' : 'ditolak'),
    $newStatus === 'Approved'
        ? "Slot {$booking['nama_fasilitas']} tetap terpakai untuk acara ini."
        : "Slot {$booking['nama_fasilitas']} kembali tersedia untuk booking lain."
);
redirect(REQUEST_LIST);
