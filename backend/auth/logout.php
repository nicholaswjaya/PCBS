<?php
/**
 * Logout (FR-02): hapus session lalu kembali ke halaman login.
 * Link logout membawa token CSRF (?token=...) agar user tidak bisa
 * di-logout paksa lewat link/gambar dari situs lain.
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

if (!is_logged_in()) {
    redirect('frontend/login.php');
}

$token = $_POST['_csrf'] ?? $_GET['token'] ?? '';
$fallback = home_path_for(current_user()['role']);
csrf_verify($fallback, is_string($token) ? $token : '');

logout_user();

// Session baru (kosong) hanya untuk membawa pesan flash
session_start();
flash_set('success', 'Anda telah keluar', 'Sampai jumpa lagi.');
redirect('frontend/login.php');
