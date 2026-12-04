<?php
/**
 * Fungsi bersama untuk data fasilitas (FR-04, FR-09).
 * Dipakai oleh halaman katalog mahasiswa, halaman manajemen admin,
 * dan file aksi di actions/.
 */
declare(strict_types=1);

const FACILITY_TYPES    = ['lapangan', 'auditorium'];
const FACILITY_STATUSES = ['Aktif', 'Maintenance', 'Nonaktif'];

/** Jam operasional default (belum disimpan per fasilitas di database). */
const FACILITY_OPERATING_HOURS = '08:00–20:00';

/** Label jenis fasilitas untuk UI (bahasa Inggris mengikuti desain). */
function facility_type_label(string $type): string
{
    return $type === 'auditorium' ? 'Auditorium' : 'Sports court';
}

/** Nilai filter jenis di katalog mahasiswa (dipakai js/facilities.js). */
function facility_type_slug(string $type): string
{
    return $type === 'auditorium' ? 'auditorium' : 'sports-court';
}

/** Nilai filter status di katalog mahasiswa (dipakai js/facilities.js). */
function facility_status_slug(string $status): string
{
    return match ($status) {
        'Aktif'       => 'active',
        'Maintenance' => 'maintenance',
        default       => 'inactive',
    };
}

/** [class CSS badge, label] untuk status operasional. */
function facility_status_badge(string $status): array
{
    return match ($status) {
        'Aktif'       => ['badge badge-active', 'Active'],
        'Maintenance' => ['badge badge-maintenance', 'Maintenance'],
        default       => ['badge badge-inactive', 'Inactive'],
    };
}

/**
 * Semua fasilitas + jumlah riwayat booking & booking mendatang yang masih aktif.
 *
 * @param bool $includeInactive false = sembunyikan fasilitas Nonaktif (untuk mahasiswa)
 */
function facilities_all(bool $includeInactive = true): array
{
    $sql = "SELECT f.*,
                   COUNT(b.booking_id) AS total_booking,
                   COALESCE(SUM(b.status IN ('Pending','Approved') AND b.tanggal_pinjam >= CURDATE()), 0) AS booking_mendatang
              FROM facilities f
         LEFT JOIN bookings b ON b.facility_id = f.facility_id"
        . ($includeInactive ? '' : " WHERE f.status_operasional <> 'Nonaktif'")
        . " GROUP BY f.facility_id
          ORDER BY FIELD(f.status_operasional, 'Aktif', 'Maintenance', 'Nonaktif'),
                   f.jenis_fasilitas, f.nama_fasilitas";

    return db()->query($sql)->fetchAll();
}

/** Satu fasilitas berdasarkan ID, atau null jika tidak ada. */
function facility_find(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM facilities WHERE facility_id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

/** Jumlah booking Pending/Approved mulai hari ini untuk satu fasilitas. */
function facility_upcoming_bookings(int $id): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM bookings
          WHERE facility_id = :id
            AND status IN ('Pending', 'Approved')
            AND tanggal_pinjam >= CURDATE()"
    );
    $stmt->execute(['id' => $id]);
    return (int) $stmt->fetchColumn();
}

/**
 * Ambil ID positif dari $_POST/$_GET, atau 0 jika tidak valid.
 * Dibatasi maksimal 4294967295 (batas INT UNSIGNED MySQL) supaya angka
 * raksasa tidak overflow menjadi float dan merusak query (LIMIT/OFFSET).
 */
function int_param(array $source, string $key): int
{
    $value = $source[$key] ?? '';
    if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10) {
        return 0;
    }
    $number = (int) $value;
    return $number <= 4294967295 ? $number : 0;
}
