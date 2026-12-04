<?php
/**
 * Bootstrap aplikasi — WAJIB di-require paling atas oleh setiap file PHP.
 *
 * Tugasnya:
 *   1. Mengatur zona waktu & pelaporan error
 *   2. Memulai session dengan pengaturan cookie yang aman
 *   3. Memuat koneksi database, helper, dan fungsi autentikasi
 *   4. Memasang penanganan error global (pesan ramah untuk user, detail ke log)
 */
declare(strict_types=1);

// true  = tampilkan detail error di browser (hanya saat development)
// false = tampilkan pesan umum, detail hanya ke file log (untuk demo/produksi)
const APP_DEBUG = false;

const APP_ROOT = __DIR__ . '/../..';      // root proyek (dipakai base_url)
const BACKEND_ROOT = __DIR__ . '/..';     // folder backend/
const SESSION_IDLE_LIMIT = 30 * 60; // logout otomatis setelah 30 menit tidak aktif

date_default_timezone_set('Asia/Jakarta');

// ---------------------------------------------------------------------------
// Pelaporan error: semua error dicatat ke backend/logs/php-error.log
// ---------------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir(BACKEND_ROOT . '/logs')) {
    @mkdir(BACKEND_ROOT . '/logs', 0775, true);
}
ini_set('error_log', BACKEND_ROOT . '/logs/php-error.log');

// ---------------------------------------------------------------------------
// Header keamanan dasar untuk setiap respons
// ---------------------------------------------------------------------------
if (!headers_sent()) {
    header('X-Frame-Options: DENY');                         // cegah clickjacking (halaman di-iframe situs lain)
    header('X-Content-Type-Options: nosniff');               // browser tidak menebak tipe file
    header('Referrer-Policy: same-origin');                  // token di URL (logout) tidak bocor ke situs lain
    header('Cache-Control: no-store, private');              // halaman berisi data pribadi tidak di-cache
}

// ---------------------------------------------------------------------------
// Session yang aman
// ---------------------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');   // tolak session ID buatan penyerang
    ini_set('session.use_only_cookies', '1');  // session ID tidak boleh lewat URL
    session_name('PCBSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,                        // hilang saat browser ditutup
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,                     // tidak bisa dibaca JavaScript
        'samesite' => 'Lax',                    // mengurangi risiko CSRF
    ]);
    session_start();
}

require_once BACKEND_ROOT . '/config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/facility.php';
require_once __DIR__ . '/booking.php';

// ---------------------------------------------------------------------------
// Penanganan error global (jaring pengaman terakhir)
// Exception yang tidak tertangkap di mana pun berakhir di sini.
// ---------------------------------------------------------------------------
set_exception_handler(function (Throwable $e): void {
    error_log(sprintf(
        "[%s] %s: %s di %s:%d\n%s",
        date('Y-m-d H:i:s'),
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));

    if (!headers_sent()) {
        http_response_code(500);
    }

    $message = APP_DEBUG
        ? $e->getMessage()
        : 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat lagi.';

    if ($e instanceof PDOException && !APP_DEBUG) {
        $message = 'Tidak dapat terhubung ke database. Pastikan MySQL sudah berjalan.';
    }

    render_error_page(500, 'Terjadi kesalahan', $message);
});

// Ubah warning/notice PHP menjadi exception agar tidak lolos diam-diam
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Cek batas waktu idle untuk user yang sedang login
enforce_session_timeout();
