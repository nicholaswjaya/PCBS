<?php
// Memproses form login dari index.html
session_start();
require '../config/koneksi.php';

// Kalau file ini dibuka langsung (bukan dari form), balikin ke halaman login
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../index.html");
    exit;
}

// 1. Ambil data dari form
$email    = trim($_POST['email']);
$password = $_POST['password'];

// 2. Cari user berdasarkan email.
//    Tanda ? diisi belakangan (prepared statement) supaya aman dari SQL Injection
$query = "SELECT user_id, nim_nik, nama_lengkap, password, role FROM users WHERE email = ?";
$stmt  = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "s", $email);   // "s" artinya string
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$user  = mysqli_fetch_assoc($hasil);          // kosong kalau email tidak ada

// 3. Cek user ada DAN password cocok dengan hash di database
if ($user && password_verify($password, $user['password'])) {

    // Tab yang dipilih harus cocok dengan role akun di database.
    // Role tetap ditentukan database, tab hanya untuk dicocokkan.
    $login_sebagai = $_POST['login_sebagai'] ?? '';
    if ($login_sebagai != '' && $login_sebagai != $user['role']) {
        echo "<script>
                alert('Akun ini tidak cocok dengan tab yang dipilih. Pilih tab Student atau Admin BM yang sesuai.');
                window.location.href = '../index.html';
              </script>";
        exit;
    }

    // Ganti ID session setiap login (keamanan)
    session_regenerate_id(true);

    // 4. Simpan data user ke session
    $_SESSION['user_id']      = $user['user_id'];
    $_SESSION['nim_nik']      = $user['nim_nik'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['role']         = $user['role'];

    // 5. Arahkan sesuai role
    if ($user['role'] == 'admin_bm') {
        header("Location: ../admin_pages/dashboard-admin.php");
    } else {
        header("Location: ../user_pages/dashboard-user.php");
    }
    exit;

} else {
    echo "<script>
            alert('Email atau password salah.');
            window.location.href = '../index.html';
          </script>";
}
