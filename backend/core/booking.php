<?php
/**
 * Fungsi bersama untuk data booking.
 * Dipakai halaman daftar request, review request, dan (nanti) riwayat & rekap.
 */
declare(strict_types=1);

const BOOKING_STATUSES   = ['Pending', 'Approved', 'Rejected', 'Cancelled'];
const OPERATING_OPEN     = '08:00:00';
const OPERATING_CLOSE    = '20:00:00';

/**
 * Kode booking untuk ditampilkan, contoh "PB-261202-005".
 * Format: PB-<tanggal pengajuan yymmdd>-<booking_id 3 digit>.
 * ID asli di database tetap booking_id (angka).
 */
function booking_code(array $b): string
{
    return sprintf('PB-%s-%03d', date('ymd', strtotime($b['created_at'])), $b['booking_id']);
}

/** "Thursday, 10 Dec 2026" */
function format_date_long(string $date): string
{
    return date('l, j M Y', strtotime($date));
}

/** "10 Dec 2026" */
function format_date_short(string $date): string
{
    return date('j M Y', strtotime($date));
}

/** "02 Dec 2026, 11:10 WIB" */
function format_datetime(string $datetime): string
{
    return date('j M Y, H:i', strtotime($datetime)) . ' WIB';
}

/** "09:00–12:00" dari kolom TIME */
function format_time_range(string $start, string $end): string
{
    return substr($start, 0, 5) . '–' . substr($end, 0, 5);
}

/** "3 hours", "1 hour", "1 hour 30 min" */
function format_duration(string $start, string $end): string
{
    $minutes = (int) ((strtotime($end) - strtotime($start)) / 60);
    $hours = intdiv($minutes, 60);
    $rest = $minutes % 60;

    $parts = [];
    if ($hours > 0) {
        $parts[] = $hours . ($hours === 1 ? ' hour' : ' hours');
    }
    if ($rest > 0) {
        $parts[] = $rest . ' min';
    }
    return $parts ? implode(' ', $parts) : '0 min';
}

/** [class CSS badge, label] untuk status booking. */
function booking_status_badge(string $status): array
{
    return match ($status) {
        'Approved'  => ['badge badge-approved', 'Approved'],
        'Rejected'  => ['badge badge-rejected', 'Rejected'],
        'Cancelled' => ['badge badge-cancelled', 'Cancelled'],
        default     => ['badge badge-pending', 'Pending'],
    };
}

/** Kolom & JOIN standar: booking + peminjam + fasilitas + admin pemutus. */
const BOOKING_DETAIL_SELECT = "
    SELECT b.*,
           u.nama_lengkap AS peminjam_nama, u.nim_nik AS peminjam_nim, u.email AS peminjam_email,
           f.nama_fasilitas, f.jenis_fasilitas, f.lokasi, f.kapasitas,
           f.status_operasional, f.butuh_approval,
           a.nama_lengkap AS pemutus_nama
      FROM bookings b
      JOIN users u       ON u.user_id = b.user_id
      JOIN facilities f  ON f.facility_id = b.facility_id
 LEFT JOIN users a       ON a.user_id = b.diputuskan_oleh";

/** Semua booking Pending, acara terdekat di atas. */
function bookings_pending(): array
{
    $sql = BOOKING_DETAIL_SELECT . "
     WHERE b.status = 'Pending'
  ORDER BY b.tanggal_pinjam ASC, b.jam_mulai ASC, b.created_at ASC";

    return db()->query($sql)->fetchAll();
}

/** Detail satu booking, atau null. */
function booking_find_detail(int $id): ?array
{
    $stmt = db()->prepare(BOOKING_DETAIL_SELECT . ' WHERE b.booking_id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

/**
 * Booking lain yang bentrok (fasilitas & tanggal sama, jam tumpang-tindih,
 * status Pending/Approved). Aturan proposal 3.4:
 *   jam_mulai_baru < jam_selesai_lama AND jam_selesai_baru > jam_mulai_lama
 */
function booking_conflicts(int $facilityId, string $date, string $start, string $end, int $excludeId = 0): array
{
    $stmt = db()->prepare(
        "SELECT b.booking_id, b.created_at, b.jam_mulai, b.jam_selesai, b.status, u.nama_lengkap
           FROM bookings b
           JOIN users u ON u.user_id = b.user_id
          WHERE b.facility_id = :facility
            AND b.tanggal_pinjam = :tanggal
            AND b.status IN ('Pending', 'Approved')
            AND b.booking_id <> :exclude
            AND b.jam_mulai < :selesai
            AND b.jam_selesai > :mulai
       ORDER BY b.jam_mulai"
    );
    $stmt->execute([
        'facility' => $facilityId,
        'tanggal'  => $date,
        'exclude'  => $excludeId,
        'mulai'    => $start,
        'selesai'  => $end,
    ]);
    return $stmt->fetchAll();
}

/** Tanggal booking sudah lewat (sebelum hari ini)? */
function booking_is_past(array $b): bool
{
    return $b['tanggal_pinjam'] < date('Y-m-d');
}

/**
 * Jadwal terisi (Pending/Approved) mulai hari ini untuk fasilitas aktif,
 * dikelompokkan [facility_id][tanggal] => list slot. Dipakai panel
 * "Booked schedule" di form booking. Keperluan peminjam lain TIDAK dikirim
 * ke browser (privasi) — cukup jam, kode, dan status.
 */
function booking_schedule_upcoming(): array
{
    $rows = db()->query(
        "SELECT b.booking_id, b.facility_id, b.tanggal_pinjam, b.jam_mulai, b.jam_selesai,
                b.status, b.created_at
           FROM bookings b
           JOIN facilities f ON f.facility_id = b.facility_id
          WHERE b.status IN ('Pending', 'Approved')
            AND b.tanggal_pinjam >= CURDATE()
            AND f.status_operasional = 'Aktif'
       ORDER BY b.tanggal_pinjam, b.jam_mulai"
    )->fetchAll();

    $schedule = [];
    foreach ($rows as $r) {
        $schedule[$r['facility_id']][$r['tanggal_pinjam']][] = [
            'start'  => substr($r['jam_mulai'], 0, 5),
            'end'    => substr($r['jam_selesai'], 0, 5),
            'id'     => booking_code($r),
            'status' => strtolower($r['status']),
        ];
    }
    return $schedule;
}

/** Fasilitas yang bisa dibooking mahasiswa (hanya status Aktif). */
function facilities_bookable(): array
{
    return db()->query(
        "SELECT facility_id, nama_fasilitas, jenis_fasilitas, lokasi, kapasitas, butuh_approval
           FROM facilities
          WHERE status_operasional = 'Aktif'
       ORDER BY jenis_fasilitas, nama_fasilitas"
    )->fetchAll();
}

// ===========================================================================
// REKAP BOOKING (FR-10) — filter per bulan, fasilitas, status + pagination
// ===========================================================================

/**
 * Daftar bulan untuk filter rekap ('YYYY-MM' => 'December 2026'), terbaru di atas.
 * Rentang: bulan booking paling awal s.d. bulan terakhir yang masih bisa
 * dibooking (hari ini + 90 hari) atau bulan booking paling akhir.
 */
function recap_month_options(): array
{
    $row = db()->query('SELECT MIN(tanggal_pinjam) AS awal, MAX(tanggal_pinjam) AS akhir FROM bookings')->fetch();

    $first = new DateTimeImmutable(date('Y-m-01', strtotime($row['awal'] ?? 'today')));
    $lastCandidates = [date('Y-m-01', strtotime('+90 days')), date('Y-m-01', strtotime($row['akhir'] ?? 'today'))];
    $last = new DateTimeImmutable(max($lastCandidates));
    if ($first > $last) {
        $first = $last;
    }

    $months = [];
    for ($m = $last; $m >= $first; $m = $m->modify('-1 month')) {
        $months[$m->format('Y-m')] = $m->format('F Y');
    }
    return $months;
}

/**
 * Rekap booking terfilter.
 *
 * @param array{month:string, facility:int, status:string} $f
 *        month 'YYYY-MM' atau '' (semua bulan), facility 0 = semua, status '' = semua
 * @return array{rows:array, total:int, counts:array<string,int>}
 */
function bookings_recap(array $f, int $page, int $perPage): array
{
    $where  = [];
    $params = [];

    if ($f['month'] !== '') {
        // Rentang tanggal (bukan MONTH()) agar index tanggal_pinjam tetap terpakai
        $where[] = 'b.tanggal_pinjam >= :dari AND b.tanggal_pinjam < :sampai';
        $params['dari']   = $f['month'] . '-01';
        $params['sampai'] = date('Y-m-01', strtotime($f['month'] . '-01 +1 month'));
    }
    if ($f['facility'] > 0) {
        $where[] = 'b.facility_id = :facility';
        $params['facility'] = $f['facility'];
    }
    $baseWhere = $where;
    $baseParams = $params;
    if ($f['status'] !== '') {
        $where[] = 'b.status = :status';
        $params['status'] = $f['status'];
    }

    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    // Jumlah per status (mengikuti filter bulan & fasilitas, tanpa filter status)
    $stmt = db()->prepare(
        'SELECT b.status, COUNT(*) AS n FROM bookings b'
        . ($baseWhere ? ' WHERE ' . implode(' AND ', $baseWhere) : '')
        . ' GROUP BY b.status'
    );
    $stmt->execute($baseParams);
    $counts = array_fill_keys(BOOKING_STATUSES, 0);
    foreach ($stmt->fetchAll() as $r) {
        $counts[$r['status']] = (int) $r['n'];
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM bookings b' . $sqlWhere);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare(
        BOOKING_DETAIL_SELECT . $sqlWhere
        . " ORDER BY b.tanggal_pinjam ASC, b.jam_mulai ASC, b.booking_id ASC
            LIMIT {$perPage} OFFSET {$offset}"
    );
    $stmt->execute($params);

    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'counts' => $counts];
}

/** Semua booking milik satu user (riwayat mahasiswa), acara terbaru di atas. */
function bookings_for_user(int $userId): array
{
    $stmt = db()->prepare(
        BOOKING_DETAIL_SELECT . '
         WHERE b.user_id = :user
      ORDER BY b.tanggal_pinjam DESC, b.jam_mulai DESC, b.booking_id DESC'
    );
    $stmt->execute(['user' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Jumlah booking per status yang DIAJUKAN pada satu bulan (created_at),
 * untuk kartu statistik & breakdown di dashboard admin.
 *
 * @param string $month 'YYYY-MM'
 * @return array<string,int> ['Pending' => n, 'Approved' => n, ...]
 */
function booking_counts_submitted_in(string $month): array
{
    $stmt = db()->prepare(
        'SELECT status, COUNT(*) AS n
           FROM bookings
          WHERE created_at >= :dari AND created_at < :sampai
       GROUP BY status'
    );
    $stmt->execute([
        'dari'   => $month . '-01 00:00:00',
        'sampai' => date('Y-m-01', strtotime($month . '-01 +1 month')) . ' 00:00:00',
    ]);

    $counts = array_fill_keys(BOOKING_STATUSES, 0);
    foreach ($stmt->fetchAll() as $r) {
        $counts[$r['status']] = (int) $r['n'];
    }
    return $counts;
}
