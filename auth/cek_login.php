<?php
// "Satpam" halaman. Dipanggil di baris paling atas setiap halaman yang wajib login.
// Sebelum memanggil file ini, halaman harus mengisi $role_halaman
// ('mahasiswa' atau 'admin_bm').

session_start();

// 1. Belum login? Balikin ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

// 2. Sudah login tapi salah role? Balikin ke dashboard miliknya sendiri
if ($_SESSION['role'] != $role_halaman) {
    if ($_SESSION['role'] == 'admin_bm') {
        header("Location: ../admin_pages/dashboard-admin.php");
    } else {
        header("Location: ../user_pages/dashboard-user.php");
    }
    exit;
}
