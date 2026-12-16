<?php
// Menyimpan fasilitas: TAMBAH baru (id = 0) atau UBAH yang sudah ada (id > 0)
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

$halaman = "../admin_pages/facilities-admin.php";

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: $halaman");
    exit;
}

// 1. Ambil data dari form
$id        = (int) $_POST['facility_id'];
$nama      = trim($_POST['nama_fasilitas']);
$jenis     = $_POST['jenis_fasilitas'];
$lokasi    = trim($_POST['lokasi']);
$kapasitas = (int) $_POST['kapasitas'];
$deskripsi = trim($_POST['deskripsi']);
$status    = $_POST['status_operasional'];

// 2. Validasi di server (jangan percaya validasi browser saja)
if ($nama == "" || $lokasi == ""
    || !in_array($jenis, ['lapangan', 'auditorium'])
    || !in_array($status, ['Aktif', 'Maintenance', 'Nonaktif'])) {
    header("Location: $halaman?pesan=tidak_lengkap");
    exit;
}

// Kapasitas boleh kosong
if ($kapasitas <= 0) {
    $kapasitas = null;
}

// 3. Nama fasilitas tidak boleh sama dengan fasilitas lain
$stmt = mysqli_prepare($koneksi, "SELECT facility_id FROM facilities WHERE nama_fasilitas = ? AND facility_id != ?");
mysqli_stmt_bind_param($stmt, "si", $nama, $id);
mysqli_stmt_execute($stmt);
if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
    header("Location: $halaman?pesan=nama_dobel");
    exit;
}

// 4. Aturan proposal: auditorium butuh approval, lapangan tidak
if ($jenis == 'auditorium') {
    $butuh_approval = 1;
} else {
    $butuh_approval = 0;
}

// 5. Simpan ke database
// Huruf di bind_param: s = string, i = angka (integer)
if ($id == 0) {
    $query = "INSERT INTO facilities
              (nama_fasilitas, jenis_fasilitas, lokasi, kapasitas, deskripsi, butuh_approval, status_operasional)
              VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "sssisis", $nama, $jenis, $lokasi, $kapasitas, $deskripsi, $butuh_approval, $status);
    $pesan = "ditambah";
} else {
    $query = "UPDATE facilities
              SET nama_fasilitas = ?, jenis_fasilitas = ?, lokasi = ?, kapasitas = ?,
                  deskripsi = ?, butuh_approval = ?, status_operasional = ?
              WHERE facility_id = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "sssisisi", $nama, $jenis, $lokasi, $kapasitas, $deskripsi, $butuh_approval, $status, $id);
    $pesan = "diubah";
}

if (!mysqli_stmt_execute($stmt)) {
    $pesan = "gagal";
}

header("Location: $halaman?pesan=$pesan");
exit;
