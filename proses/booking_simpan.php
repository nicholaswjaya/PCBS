<?php
// Memproses pengajuan booking dari user_pages/booking-user.php
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../user_pages/booking-user.php");
    exit;
}

// 1. Ambil data dari form
$facility_id = (int) $_POST['facility_id'];
$tanggal     = $_POST['tanggal_pinjam'];
$jam_mulai   = $_POST['jam_mulai'];
$jam_selesai = $_POST['jam_selesai'];
$keperluan   = trim($_POST['keperluan']);
$user_id     = $_SESSION['user_id'];   // dari session, BUKAN dari form

// Fungsi kecil: balik ke form sambil bawa kode pesan error
function gagal($kode) {
    global $facility_id;
    header("Location: ../user_pages/booking-user.php?pesan=$kode&facility_id=$facility_id");
    exit;
}

// 2. Validasi input
if ($keperluan == "") {
    gagal('tidak_lengkap');
}

// Tanggal harus berformat YYYY-MM-DD dan benar-benar ada
$cek = date_create_from_format('Y-m-d', $tanggal);
if (!$cek || date_format($cek, 'Y-m-d') != $tanggal) {
    gagal('tanggal_salah');
}

// Jam hanya boleh jam bulat antara 08:00 - 20:00
$jam_boleh = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00',
              '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];
if (!in_array($jam_mulai, $jam_boleh) || !in_array($jam_selesai, $jam_boleh) || $jam_selesai <= $jam_mulai) {
    gagal('jam_salah');
}

// Tidak boleh booking waktu yang sudah lewat
if ($tanggal . ' ' . $jam_mulai <= date('Y-m-d H:i')) {
    gagal('sudah_lewat');
}

// 3. Mulai transaksi, lalu "kunci" baris fasilitasnya.
//    Kalau dua orang submit bersamaan, yang kedua harus menunggu yang pertama selesai.
mysqli_begin_transaction($koneksi);

$stmt = mysqli_prepare($koneksi, "SELECT status_operasional, butuh_approval FROM facilities WHERE facility_id = ? FOR UPDATE");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$fasilitas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$fasilitas || $fasilitas['status_operasional'] != 'Aktif') {
    gagal('tidak_aktif');
}

// 4. CEK BENTROK
//    Bentrok kalau: jam_mulai_baru < jam_selesai_lama DAN jam_selesai_baru > jam_mulai_lama
$query = "SELECT booking_id FROM bookings
          WHERE facility_id = ? AND tanggal_pinjam = ?
            AND status IN ('Pending', 'Approved')
            AND ? < jam_selesai AND ? > jam_mulai";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "isss", $facility_id, $tanggal, $jam_mulai, $jam_selesai);
mysqli_stmt_execute($stmt);

if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
    gagal('bentrok');
}

// 5. Tentukan status: auditorium menunggu admin, lapangan langsung disetujui
if ($fasilitas['butuh_approval'] == 1) {
    $status = 'Pending';
} else {
    $status = 'Approved';
}

// 6. Simpan
$query = "INSERT INTO bookings (user_id, facility_id, tanggal_pinjam, jam_mulai, jam_selesai, keperluan, status)
          VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "iisssss", $user_id, $facility_id, $tanggal, $jam_mulai, $jam_selesai, $keperluan, $status);

if (!mysqli_stmt_execute($stmt)) {
    gagal('gagal');
}

$booking_id = mysqli_insert_id($koneksi);
mysqli_commit($koneksi);

header("Location: ../user_pages/booking-result-user.php?id=$booking_id");
exit;
