<?php
/**
 * Nonaktifkan / aktifkan kembali / hapus fasilitas (FR-09, aturan bisnis #9) — khusus Admin BM.
 *
 * action = deactivate : status_operasional -> 'Nonaktif' (soft delete, riwayat tetap ada)
 * action = activate   : status_operasional -> 'Aktif'
 * action = delete     : hapus permanen, HANYA jika fasilitas belum punya riwayat booking
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

const FACILITY_PAGE = 'frontend/admin/facilities.php';

require_role(ROLE_ADMIN);

if (!is_post()) {
    redirect(FACILITY_PAGE);
}
csrf_verify(FACILITY_PAGE);

$id     = int_param($_POST, 'facility_id');
$action = post_str('action');

if (!in_array($action, ['deactivate', 'activate', 'delete'], true)) {
    flash_set('danger', 'Aksi tidak dikenal');
    redirect(FACILITY_PAGE);
}

try {
    $facility = $id > 0 ? facility_find($id) : null;
    if ($facility === null) {
        flash_set('danger', 'Fasilitas tidak ditemukan', 'Data mungkin sudah dihapus.');
        redirect(FACILITY_PAGE);
    }
    $nama = $facility['nama_fasilitas'];

    switch ($action) {
        case 'deactivate':
            if ($facility['status_operasional'] === 'Nonaktif') {
                flash_set('info', "{$nama} sudah nonaktif");
                break;
            }
            db()->prepare("UPDATE facilities SET status_operasional = 'Nonaktif' WHERE facility_id = :id")
                ->execute(['id' => $id]);
            flash_set('success', "{$nama} dinonaktifkan", 'Fasilitas tidak tampil di katalog dan tidak bisa dibooking. Riwayat booking tetap tersimpan.');

            $upcoming = facility_upcoming_bookings($id);
            if ($upcoming > 0) {
                flash_set('warning', "Masih ada {$upcoming} booking mendatang", 'Booking Pending/Approved yang sudah ada tetap tercatat. Tinjau dan hubungi peminjam bila perlu.');
            }
            break;

        case 'activate':
            db()->prepare("UPDATE facilities SET status_operasional = 'Aktif' WHERE facility_id = :id")
                ->execute(['id' => $id]);
            flash_set('success', "{$nama} diaktifkan kembali", 'Fasilitas kembali tampil di katalog dan bisa dibooking.');
            break;

        case 'delete':
            $count = db()->prepare('SELECT COUNT(*) FROM bookings WHERE facility_id = :id');
            $count->execute(['id' => $id]);
            $total = (int) $count->fetchColumn();

            if ($total > 0) {
                flash_set('danger', "{$nama} tidak bisa dihapus", "Fasilitas ini punya {$total} riwayat booking. Gunakan Deactivate agar riwayat tetap bisa ditelusuri.");
                redirect(FACILITY_PAGE . '?id=' . $id);
            }

            db()->prepare('DELETE FROM facilities WHERE facility_id = :id')->execute(['id' => $id]);
            flash_set('success', "{$nama} dihapus", 'Fasilitas tanpa riwayat booking telah dihapus permanen.');
            redirect(FACILITY_PAGE);
    }
} catch (PDOException $e) {
    // 23000 = foreign key: booking baru masuk tepat sebelum penghapusan
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Fasilitas tidak bisa dihapus', 'Fasilitas sudah memiliki riwayat booking. Gunakan Deactivate.');
    } else {
        error_log('[facility_status] ' . $e->getMessage());
        flash_set('danger', 'Server sedang bermasalah', 'Perubahan belum tersimpan. Coba lagi nanti.');
    }
}

redirect(FACILITY_PAGE . '?id=' . $id);
