<?php
/**
 * Tambah / ubah fasilitas (FR-09) — khusus Admin BM.
 * facility_id kosong  => INSERT (Create)
 * facility_id terisi  => UPDATE (Update)
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

const FACILITY_PAGE = 'frontend/admin/facilities.php';

require_role(ROLE_ADMIN);

if (!is_post()) {
    redirect(FACILITY_PAGE);
}
csrf_verify(FACILITY_PAGE);

$id         = int_param($_POST, 'facility_id');
$isEdit     = $id > 0;
$nama       = post_str('nama_fasilitas');
$jenis      = post_str('jenis_fasilitas');
$lokasi     = post_str('lokasi');
$kapasitas  = post_str('kapasitas');
$deskripsi  = post_str('deskripsi');
$status     = post_str('status_operasional');

// Halaman tujuan jika ada error: kembali ke editor yang sama
$backTo = $isEdit ? FACILITY_PAGE . '?id=' . $id : FACILITY_PAGE . '?mode=add';
old_set($_POST);

// ---------------------------------------------------------------------------
// 1. Validasi input
// ---------------------------------------------------------------------------
$errors = [];

if ($nama === '' || mb_strlen($nama) > 100) {
    $errors[] = 'Nama fasilitas wajib diisi (maks. 100 karakter).';
}
if (!in_array($jenis, FACILITY_TYPES, true)) {
    $errors[] = 'Jenis fasilitas tidak valid.';
}
if ($lokasi === '' || mb_strlen($lokasi) > 200) {
    $errors[] = 'Lokasi wajib diisi (maks. 200 karakter).';
}
if ($kapasitas !== '' && (!ctype_digit($kapasitas) || (int) $kapasitas < 1 || (int) $kapasitas > 100000)) {
    $errors[] = 'Kapasitas harus berupa angka 1–100000 atau dikosongkan.';
}
if (mb_strlen($deskripsi) > 1000) {
    $errors[] = 'Deskripsi maksimal 1000 karakter.';
}
if (!in_array($status, FACILITY_STATUSES, true)) {
    $errors[] = 'Status operasional tidak valid.';
}

if ($errors) {
    flash_set('danger', 'Fasilitas belum disimpan', implode(' ', $errors));
    redirect($backTo);
}

$data = [
    'nama'      => $nama,
    'jenis'     => $jenis,
    'lokasi'    => $lokasi,
    'kapasitas' => $kapasitas === '' ? null : (int) $kapasitas,
    'deskripsi' => $deskripsi === '' ? null : $deskripsi,
    'status'    => $status,
];

try {
    // -----------------------------------------------------------------------
    // 2. Data yang diedit harus ada
    // -----------------------------------------------------------------------
    $old = null;
    if ($isEdit) {
        $old = facility_find($id);
        if ($old === null) {
            old_clear();
            flash_set('danger', 'Fasilitas tidak ditemukan', 'Data mungkin sudah dihapus.');
            redirect(FACILITY_PAGE);
        }
    }

    // -----------------------------------------------------------------------
    // 3. Nama harus unik (tidak membedakan huruf besar/kecil)
    // -----------------------------------------------------------------------
    $dup = db()->prepare('SELECT facility_id FROM facilities WHERE nama_fasilitas = :nama AND facility_id <> :id');
    $dup->execute(['nama' => $nama, 'id' => $id]);
    if ($dup->fetch()) {
        flash_set('danger', 'Fasilitas belum disimpan', "Nama \"{$nama}\" sudah dipakai fasilitas lain.");
        redirect($backTo);
    }

    // -----------------------------------------------------------------------
    // 4. Simpan
    // -----------------------------------------------------------------------
    if ($isEdit) {
        $stmt = db()->prepare(
            'UPDATE facilities
                SET nama_fasilitas = :nama, jenis_fasilitas = :jenis, lokasi = :lokasi,
                    kapasitas = :kapasitas, deskripsi = :deskripsi,
                    status_operasional = :status, butuh_approval = 1
              WHERE facility_id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    } else {
        $stmt = db()->prepare(
            'INSERT INTO facilities
                (nama_fasilitas, jenis_fasilitas, lokasi, kapasitas, deskripsi, status_operasional, butuh_approval)
             VALUES (:nama, :jenis, :lokasi, :kapasitas, :deskripsi, :status, 1)'
        );
        $stmt->execute($data);
        $id = (int) db()->lastInsertId();
    }

    // Peringatan: fasilitas ditutup padahal masih ada booking mendatang
    $upcoming = 0;
    if ($isEdit && $status !== 'Aktif' && $old['status_operasional'] === 'Aktif') {
        $upcoming = facility_upcoming_bookings($id);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Fasilitas belum disimpan', 'Nama fasilitas sudah dipakai.');
    } else {
        error_log('[facility_save] ' . $e->getMessage());
        flash_set('danger', 'Server sedang bermasalah', 'Perubahan belum tersimpan. Coba lagi nanti.');
    }
    redirect($backTo);
}

old_clear();
flash_set(
    'success',
    $isEdit ? 'Perubahan disimpan' : 'Fasilitas ditambahkan',
    "{$nama} berhasil " . ($isEdit ? 'diperbarui.' : 'ditambahkan ke daftar fasilitas.')
);
if ($upcoming > 0) {
    flash_set(
        'warning',
        "Masih ada {$upcoming} booking mendatang",
        'Fasilitas ini tidak lagi menerima booking baru, tetapi booking Pending/Approved yang sudah ada tetap tercatat. Tinjau dan hubungi peminjam bila perlu.'
    );
}
redirect(FACILITY_PAGE . '?id=' . $id);
