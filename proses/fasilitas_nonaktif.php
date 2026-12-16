<?php
// "Hapus" fasilitas = dinonaktifkan (soft delete), supaya riwayat booking tidak hilang
$role_halaman = 'admin_bm';
require '../auth/cek_login.php';
require '../config/koneksi.php';

$halaman = "../admin_pages/facilities-admin.php";

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: $halaman");
    exit;
}

$id = (int) $_POST['facility_id'];

$stmt = mysqli_prepare($koneksi, "UPDATE facilities SET status_operasional = 'Nonaktif' WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: $halaman?pesan=nonaktif");
} else {
    header("Location: $halaman?pesan=gagal");
}
exit;
