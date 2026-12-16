<?php
// Admin BM menyetujui atau menolak pengajuan yang masih Pending (FR-08)
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

$halaman = "../admin_pages/requests-admin.php";

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: $halaman");
    exit;
}

// 1. Ambil data dari form
$booking_id = (int) $_POST['booking_id'];
$keputusan  = $_POST['keputusan'];
$catatan    = trim($_POST['catatan_admin']);
$admin_id   = $_SESSION['user_id'];

// 2. Keputusan hanya boleh salah satu dari dua ini
if (!in_array($keputusan, ['Approved', 'Rejected'])) {
    header("Location: $halaman");
    exit;
}

// 3. Fasilitas yang sedang Maintenance / Nonaktif tidak boleh disetujui
if ($keputusan == 'Approved') {
    $query = "SELECT f.status_operasional, b.tanggal_pinjam, b.jam_mulai
              FROM bookings b
              JOIN facilities f ON f.facility_id = b.facility_id
              WHERE b.booking_id = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "i", $booking_id);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$data || $data['status_operasional'] != 'Aktif') {
        header("Location: $halaman?id=$booking_id&pesan=tidak_aktif");
        exit;
    }

    // Waktu yang sudah lewat tidak boleh disetujui (masih boleh ditolak)
    if ($data['tanggal_pinjam'] . ' ' . $data['jam_mulai'] <= date('Y-m-d H:i:s')) {
        header("Location: $halaman?id=$booking_id&pesan=sudah_lewat");
        exit;
    }
}

// 4. Simpan keputusan. Syarat status = 'Pending' mencegah keputusan dobel,
//    atau menyetujui booking yang sudah dibatalkan mahasiswa
$query = "UPDATE bookings SET status = ?, diputuskan_oleh = ?, catatan_admin = ?
          WHERE booking_id = ? AND status = 'Pending'";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "sisi", $keputusan, $admin_id, $catatan, $booking_id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) == 1) {
    $pesan = ($keputusan == 'Approved') ? 'disetujui' : 'ditolak';
} else {
    $pesan = 'sudah_diproses';
}

header("Location: $halaman?id=$booking_id&pesan=$pesan");
exit;
