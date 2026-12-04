<?php
/**
 * Autentikasi & otorisasi berbasis session (FR-02, FR-03).
 *
 * Data user yang login disimpan di $_SESSION['user'].
 * Role SELALU diambil dari database saat login, tidak pernah dari input form.
 */
declare(strict_types=1);

const ROLE_MAHASISWA = 'mahasiswa';
const ROLE_ADMIN     = 'admin_bm';

const LOGIN_MAX_ATTEMPTS = 5;     // percobaan gagal sebelum dikunci
const LOGIN_LOCK_SECONDS = 60;    // lama penguncian

/** Data user yang sedang login, atau null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string $role): bool
{
    return (current_user()['role'] ?? null) === $role;
}

/** Halaman awal sesuai role. */
function home_path_for(?string $role): string
{
    return $role === ROLE_ADMIN
        ? 'frontend/admin/dashboard.php'
        : 'frontend/user/dashboard.php';
}

/** Label role untuk ditampilkan di UI. */
function role_label(?string $role): string
{
    return $role === ROLE_ADMIN ? 'Admin BM' : 'Student';
}

/**
 * Simpan user ke session setelah password terverifikasi.
 * session_regenerate_id() mencegah serangan session fixation.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['_csrf']); // token baru untuk session baru

    $_SESSION['user'] = [
        'user_id'      => (int) $user['user_id'],
        'nim_nik'      => $user['nim_nik'],
        'nama_lengkap' => $user['nama_lengkap'],
        'email'        => $user['email'],
        'role'         => $user['role'],
    ];
    $_SESSION['last_activity'] = time();
}

/** Hapus seluruh data session & cookie-nya. */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/** Logout otomatis jika user tidak aktif melebihi SESSION_IDLE_LIMIT. */
function enforce_session_timeout(): void
{
    if (!is_logged_in()) {
        return;
    }

    $last = $_SESSION['last_activity'] ?? 0;
    if (time() - $last > SESSION_IDLE_LIMIT) {
        logout_user();
        session_start();
        flash_set('warning', 'Sesi berakhir', 'Anda tidak aktif selama 30 menit. Silakan login kembali.');
        return;
    }
    $_SESSION['last_activity'] = time();
}

// ===========================================================================
// GUARD — panggil di baris paling atas halaman yang dilindungi
// ===========================================================================

/** Halaman hanya untuk user yang sudah login. */
function require_login(): array
{
    if (!is_logged_in()) {
        flash_set('warning', 'Silakan login terlebih dahulu', 'Halaman tersebut hanya untuk pengguna yang sudah masuk.');
        redirect('frontend/login.php');
    }
    return current_user();
}

/**
 * Halaman hanya untuk role tertentu.
 * User yang login dengan role lain dikembalikan ke dashboard miliknya
 * dengan pesan "Akses ditolak".
 */
function require_role(string ...$roles): array
{
    $user = require_login();

    if (!in_array($user['role'], $roles, true)) {
        flash_set('danger', 'Akses ditolak', 'Akun Anda tidak memiliki izin untuk membuka halaman tersebut.');
        redirect(home_path_for($user['role']));
    }
    return $user;
}

/** Untuk halaman login/registrasi: user yang sudah login langsung ke dashboard. */
function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        redirect(home_path_for(current_user()['role']));
    }
}

// ===========================================================================
// PEMBATASAN PERCOBAAN LOGIN (mencegah tebak password beruntun)
//
// Hitungan disimpan di FILE server (storage/throttle/), BUKAN di session,
// karena penyerang bisa membuang cookie session di setiap percobaan.
// Dua penghitung terpisah:
//   - per akun (email/NIM) : 5 gagal  -> akun dikunci 60 detik
//   - per alamat IP        : 30 gagal -> IP dikunci 3 menit (menebak banyak akun)
// Hitungan gagal kedaluwarsa setelah 15 menit tanpa percobaan baru.
// ===========================================================================

// Batas IP dibuat longgar: mahasiswa di jaringan kampus bisa berbagi satu IP (NAT)
const LOGIN_IP_MAX_ATTEMPTS = 30;
const LOGIN_IP_LOCK_SECONDS = 180;
const LOGIN_FAIL_WINDOW     = 15 * 60;

function login_throttle_dir(): string
{
    if (defined('LOGIN_THROTTLE_DIR')) {
        return LOGIN_THROTTLE_DIR;                      // unit test
    }
    return getenv('PCBS_THROTTLE_DIR') ?: BACKEND_ROOT . '/storage/throttle'; // tes integrasi / default
}

/** Kunci penghitung (nama file) untuk akun & IP. */
function login_throttle_keys(string $identifier, string $ip): array
{
    return [
        'account' => hash('sha256', 'account:' . mb_strtolower(trim($identifier))),
        'ip'      => hash('sha256', 'ip:' . $ip),
    ];
}

/**
 * Baca-ubah-tulis satu record penghitung secara atomik (flock),
 * aman bila beberapa request login datang bersamaan.
 */
function login_throttle_update(string $key, ?callable $change): array
{
    $dir = login_throttle_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $empty = ['fails' => 0, 'last' => 0, 'lock_until' => 0];

    $fh = @fopen($dir . '/' . $key . '.json', 'c+');
    if ($fh === false) {
        error_log('[login-throttle] tidak bisa menulis ke ' . $dir);
        return $empty; // gagal-terbuka: login tetap bisa, tapi tercatat di log
    }
    flock($fh, LOCK_EX);
    $record = json_decode((string) stream_get_contents($fh), true);
    $record = is_array($record) ? $record + $empty : $empty;

    if ($record['last'] && time() - $record['last'] > LOGIN_FAIL_WINDOW) {
        $record['fails'] = 0; // percobaan lama sudah kedaluwarsa
    }
    if ($change !== null) {
        $record = $change($record);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) json_encode($record));
        fflush($fh);
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $record;
}

/** Sisa detik penguncian untuk akun/IP ini (0 = boleh mencoba). */
function login_locked_seconds(string $identifier, string $ip): int
{
    $keys = login_throttle_keys($identifier, $ip);
    $until = max(
        login_throttle_update($keys['account'], null)['lock_until'],
        login_throttle_update($keys['ip'], null)['lock_until']
    );
    return max(0, $until - time());
}

function login_register_failure(string $identifier, string $ip): void
{
    $keys = login_throttle_keys($identifier, $ip);
    $bump = fn (int $max, int $lock) => function (array $r) use ($max, $lock): array {
        $r['fails']++;
        $r['last'] = time();
        if ($r['fails'] >= $max) {
            $r['lock_until'] = time() + $lock;
            $r['fails'] = 0;
        }
        return $r;
    };
    login_throttle_update($keys['account'], $bump(LOGIN_MAX_ATTEMPTS, LOGIN_LOCK_SECONDS));
    login_throttle_update($keys['ip'], $bump(LOGIN_IP_MAX_ATTEMPTS, LOGIN_IP_LOCK_SECONDS));
}

/** Login berhasil: hapus hitungan gagal milik akun ini (hitungan IP tetap). */
function login_reset_failures(string $identifier, string $ip): void
{
    $keys = login_throttle_keys($identifier, $ip);
    login_throttle_update($keys['account'], fn () => ['fails' => 0, 'last' => 0, 'lock_until' => 0]);
}

/** Alamat IP klien (REMOTE_ADDR saja — header X-Forwarded-For bisa dipalsukan). */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}
