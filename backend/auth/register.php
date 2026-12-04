<?php
/**
 * Proses registrasi mahasiswa (FR-01).
 * Role SELALU 'mahasiswa' — akun admin_bm hanya dibuat langsung di database.
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

if (!is_post()) {
    redirect('frontend/register.php');
}

csrf_verify('frontend/register.php');
redirect_if_logged_in();

$nama     = post_str('nama_lengkap');
$nim      = post_str('nim_nik');
$email    = strtolower(post_str('email'));
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
$agree    = isset($_POST['agree']);

old_set(['nama_lengkap' => $nama, 'nim_nik' => $nim, 'email' => $email]);

// ---------------------------------------------------------------------------
// 1. Validasi input (diulang di server walaupun sudah dicek di HTML/JS)
// ---------------------------------------------------------------------------
$errors = [];

if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
    $errors[] = 'Nama lengkap wajib diisi (3–100 karakter).';
} elseif (!preg_match("/^[\\p{L} .'-]+$/u", $nama)) {
    $errors[] = 'Nama lengkap hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.';
}

if (!preg_match('/^[0-9]{6,20}$/', $nim)) {
    $errors[] = 'NIM wajib berupa 6–20 digit angka.';
}

if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}

if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password minimal 8 karakter dan mengandung huruf serta angka.';
} elseif (strlen($password) > 72) {
    $errors[] = 'Password maksimal 72 karakter.'; // batas bcrypt
}

if ($password !== $confirm) {
    $errors[] = 'Konfirmasi password tidak sama.';
}

if (!$agree) {
    $errors[] = 'Anda harus menyetujui ketentuan penggunaan fasilitas.';
}

if ($errors) {
    flash_set('danger', 'Registrasi gagal', implode(' ', $errors));
    redirect('frontend/register.php');
}

// ---------------------------------------------------------------------------
// 2. Cek NIM / email sudah dipakai
// ---------------------------------------------------------------------------
try {
    $stmt = db()->prepare('SELECT nim_nik, email FROM users WHERE nim_nik = :nim OR email = :email');
    $stmt->execute(['nim' => $nim, 'email' => $email]);

    foreach ($stmt->fetchAll() as $row) {
        if ($row['nim_nik'] === $nim) {
            $errors[] = 'NIM sudah terdaftar.';
        }
        if (strtolower($row['email']) === $email) {
            $errors[] = 'Email sudah terdaftar. Gunakan form login.';
        }
    }

    if ($errors) {
        flash_set('danger', 'Registrasi gagal', implode(' ', array_unique($errors)));
        redirect('frontend/register.php');
    }

    // -----------------------------------------------------------------------
    // 3. Simpan user baru dengan password ter-hash
    // -----------------------------------------------------------------------
    $insert = db()->prepare(
        'INSERT INTO users (nim_nik, nama_lengkap, email, password, role)
         VALUES (:nim, :nama, :email, :hash, :role)'
    );
    $insert->execute([
        'nim'   => $nim,
        'nama'  => $nama,
        'email' => $email,
        'hash'  => password_hash($password, PASSWORD_DEFAULT),
        'role'  => ROLE_MAHASISWA,
    ]);
} catch (PDOException $e) {
    // 23000 = pelanggaran UNIQUE (dua orang daftar bersamaan dengan data sama)
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Registrasi gagal', 'NIM atau email sudah terdaftar.');
    } else {
        error_log('[register] ' . $e->getMessage());
        flash_set('danger', 'Server sedang bermasalah', 'Akun belum tersimpan. Coba lagi nanti.');
    }
    redirect('frontend/register.php');
}

// 4. Berhasil → ke halaman login dengan NIM sudah terisi
old_set(['identifier' => $nim]);
flash_set('success', 'Akun berhasil dibuat', 'Silakan login dengan NIM atau email dan password Anda.');
redirect('frontend/login.php');
