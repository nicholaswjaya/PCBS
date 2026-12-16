<?php
// Membatalkan booking milik sendiri yang masih Pending (FR-07)
$role_halaman = 'mahasiswa';
require '../auth/cek_login.php';
require '../config/koneksi.php';

$halaman = "../user_pages/history-user.php";

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: $halaman");
    exit;
}

$booking_id = (int) $_POST['booking_id'];
$user_id    = $_SESSION['user_id'];

// Tiga syarat di WHERE: bookingnya benar, MILIK SENDIRI, dan masih Pending
$query = "UPDATE bookings SET status = 'Cancelled'
          WHERE booking_id = ? AND user_id = ? AND status = 'Pending'";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
mysqli_stmt_execute($stmt);

// affected_rows = jumlah baris yang berubah. 0 berarti syaratnya tidak terpenuhi
if (mysqli_stmt_affected_rows($stmt) == 1) {
    header("Location: $halaman?pesan=dibatalkan");
} else {
    header("Location: $halaman?pesan=gagal");
}
exit;
