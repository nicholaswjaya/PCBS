<?php
/**
 * Fungsi bantu umum: escaping output, URL & redirect, flash message,
 * input lama (old input), dan proteksi CSRF.
 */
declare(strict_types=1);

// ===========================================================================
// OUTPUT ESCAPING (mencegah XSS)
// ===========================================================================

/** Escape teks sebelum dicetak ke HTML. Gunakan untuk SEMUA data dari user/database. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ===========================================================================
// URL & REDIRECT
// ===========================================================================

/**
 * URL dasar aplikasi, dihitung otomatis sehingga aplikasi tetap jalan
 * baik di http://localhost/pcbs/ maupun http://localhost:8000/.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $appRoot = str_replace('\\', '/', (string) realpath(APP_ROOT));
    $script  = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $relative = substr($script, strlen($appRoot));           // contoh: /auth/login.php
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    $base = '';
    if ($relative !== '' && str_ends_with(strtolower($scriptName), strtolower($relative))) {
        $base = substr($scriptName, 0, strlen($scriptName) - strlen($relative));
    }
    return rtrim($base, '/');
}

/** Membentuk URL absolut dari path relatif terhadap root aplikasi. */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Redirect ke path aplikasi lalu hentikan eksekusi. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil string dari $_POST yang sudah di-trim (aman bila key tidak ada / bukan string). */
function post_str(string $key): string
{
    $value = $_POST[$key] ?? '';
    // Teks dengan UTF-8 rusak dianggap kosong agar tidak tersimpan sebagai "???"
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return trim($value);
}

/** Tanggal format YYYY-MM-DD yang benar-benar ada di kalender? */
function is_valid_date(string $date): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

// ===========================================================================
// FLASH MESSAGE (pesan sekali tampil setelah redirect) — FR-11
// ===========================================================================

/**
 * @param string $type  success | danger | warning | info  (sesuai class .alert-*)
 */
function flash_set(string $type, string $title, string $message = ''): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'title' => $title, 'message' => $message];
}

/** Ambil & hapus semua flash message. */
function flash_get(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/** Render flash message memakai komponen .alert milik front-end. */
function render_flash(): string
{
    $icons = [
        'success' => 'check-circle-green-icon.svg',
        'danger'  => 'alert-circle-red-icon.svg',
        'warning' => 'info-amber-icon.svg',
        'info'    => 'info-blue-icon.svg',
    ];

    $html = '';
    foreach (flash_get() as $flash) {
        $type = array_key_exists($flash['type'], $icons) ? $flash['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . '" role="alert">'
            . '<img src="' . e(url('frontend/assets/images/' . $icons[$type])) . '" alt="" class="alert-icon">'
            . '<div class="alert-body">'
            . '<strong class="alert-title">' . e($flash['title']) . '</strong>'
            . ($flash['message'] !== '' ? '<p class="alert-text">' . e($flash['message']) . '</p>' : '')
            . '</div></div>';
    }
    return $html;
}

// ===========================================================================
// OLD INPUT (isi form tetap ada setelah validasi gagal)
// ===========================================================================

/** Simpan input form (tanpa field password) untuk ditampilkan ulang. */
function old_set(array $input): void
{
    foreach (['password', 'password_confirm', '_csrf'] as $secret) {
        unset($input[$secret]);
    }
    $_SESSION['_old'] = $input;
}

/** Ambil nilai input lama untuk atribut value="...". */
function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/** Panggil di akhir halaman form setelah semua old() dipakai. */
function old_clear(): void
{
    unset($_SESSION['_old']);
}

// ===========================================================================
// CSRF PROTECTION
// ===========================================================================

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Hidden input berisi token CSRF — letakkan di dalam setiap <form method="POST">. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Validasi token CSRF. Jika tidak cocok, request ditolak dan user
 * dikembalikan ke $fallback dengan pesan error.
 */
function csrf_verify(string $fallback, ?string $token = null): void
{
    $token ??= $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        flash_set('danger', 'Sesi formulir kedaluwarsa', 'Silakan muat ulang halaman lalu coba lagi.');
        redirect($fallback);
    }
}

// ===========================================================================
// HALAMAN ERROR
// ===========================================================================

function render_error_page(int $code, string $title, string $message): never
{
    $home = url('frontend/login.php');
    $css  = url('frontend/assets/css/main.css');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . $code . ' · PCBS</title><link rel="stylesheet" href="' . e($css) . '"></head>'
        . '<body><section class="container container-login"><div class="title">'
        . '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>'
        . '<p style="margin-top:16px"><a href="' . e($home) . '">Kembali ke halaman utama</a></p>'
        . '</div></section></body></html>';
    exit;
}
