<?php
/**
 * Proses login (FR-02).
 * Menerima POST dari frontend/login.php: identifier (email ATAU NIM/NIK) + password.
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

if (!is_post()) {
    redirect('frontend/login.php');
}

csrf_verify('frontend/login.php');
redirect_if_logged_in();

$identifier = post_str('identifier');
$password   = $_POST['password'] ?? '';
$password   = is_string($password) ? $password : '';

old_set(['identifier' => $identifier]);
$ip = client_ip();

// 1. Validasi input
if ($identifier === '' || $password === '') {
    flash_set('danger', 'Login gagal', 'Email/NIM dan password wajib diisi.');
    redirect('frontend/login.php');
}

// 2. Batasi percobaan login beruntun (per akun & per IP, disimpan di server)
$locked = login_locked_seconds($identifier, $ip);
if ($locked > 0) {
    flash_set('danger', 'Terlalu banyak percobaan login', "Coba lagi dalam {$locked} detik.");
    redirect('frontend/login.php');
}

// 3. Cari user berdasarkan email atau NIM/NIK (prepared statement)
try {
    $stmt = db()->prepare(
        'SELECT user_id, nim_nik, nama_lengkap, email, password, role
           FROM users
          WHERE email = :email OR nim_nik = :nim
          LIMIT 1'
    );
    $stmt->execute([
        'email' => strtolower($identifier),
        'nim'   => $identifier,
    ]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log('[login] ' . $e->getMessage());
    flash_set('danger', 'Server sedang bermasalah', 'Tidak dapat memeriksa akun saat ini. Coba lagi nanti.');
    redirect('frontend/login.php');
}

// 4. Verifikasi password. Pesan dibuat sama untuk "user tidak ada" dan
//    "password salah" agar penyerang tidak bisa menebak akun yang terdaftar.
if (!$user || !password_verify($password, $user['password'])) {
    login_register_failure($identifier, $ip);
    flash_set('danger', 'Login gagal', 'Email/NIM atau password salah.');
    redirect('frontend/login.php');
}

// 5. Perbarui hash jika algoritma/cost default PHP berubah
if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
    try {
        $rehash = db()->prepare('UPDATE users SET password = :hash WHERE user_id = :id');
        $rehash->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['user_id']]);
    } catch (PDOException $e) {
        error_log('[login-rehash] ' . $e->getMessage()); // tidak fatal, login tetap lanjut
    }
}

// 6. Login berhasil
login_reset_failures($identifier, $ip);
old_clear();
login_user($user);

flash_set('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
redirect(home_path_for($user['role']));
