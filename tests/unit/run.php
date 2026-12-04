<?php
/**
 * UNIT TEST PCBS — menguji fungsi PHP satu per satu, TANPA web server & database.
 *
 * Jalankan dari folder proyek:
 *     C:\xampp\php\php.exe tests\unit\run.php
 *
 * Yang diuji: helper keamanan (escape, CSRF, validasi input), format tanggal/jam,
 * kode booking, label status, guard role, flash/old input, dan pembatasan login.
 * Fungsi yang butuh database (query) diuji oleh tes integrasi di tests/integration/.
 */
declare(strict_types=1);

// ---------------------------------------------------------------------------
// Lingkungan uji: konstanta dari bootstrap.php, session palsu, folder throttle sementara
// ---------------------------------------------------------------------------
const APP_DEBUG = false;
const APP_ROOT = __DIR__ . '/../..';
const BACKEND_ROOT = APP_ROOT . '/backend';
const SESSION_IDLE_LIMIT = 30 * 60;
define('LOGIN_THROTTLE_DIR', sys_get_temp_dir() . '/pcbs-unit-throttle-' . getmypid());

date_default_timezone_set('Asia/Jakarta');
$_SESSION = [];

require APP_ROOT . '/backend/config/database.php';
require APP_ROOT . '/backend/core/helpers.php';
require APP_ROOT . '/backend/core/auth.php';
require APP_ROOT . '/backend/core/facility.php';
require APP_ROOT . '/backend/core/booking.php';

// ---------------------------------------------------------------------------
// Mini framework: test(nama, fn) + same(dapat, harap)
// ---------------------------------------------------------------------------
$results = ['pass' => 0, 'fail' => 0];
$currentSuite = '';

function suite(string $name): void
{
    global $currentSuite;
    $currentSuite = $name;
    echo "\n== {$name} ==\n";
}

function same(mixed $actual, mixed $expected, string $label): void
{
    global $results;
    if ($actual === $expected) {
        $results['pass']++;
        echo "  LOLOS  {$label}\n";
    } else {
        $results['fail']++;
        echo "  GAGAL  {$label}\n         dapat: " . var_export($actual, true) . "\n         harap: " . var_export($expected, true) . "\n";
    }
}

function truthy(bool $value, string $label): void
{
    same($value, true, $label);
}

// ===========================================================================
suite('e() — escape output (anti XSS)');
same(e('<script>alert("x")</script>'), '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'tag & kutip ganda di-escape');
same(e("O'Brien & co"), 'O&#039;Brien &amp; co', 'apostrof & ampersand di-escape');
same(e(null), '', 'null menjadi string kosong');
same(e("\xff\xfe"), "\u{FFFD}\u{FFFD}", 'UTF-8 rusak diganti karakter pengganti, bukan dikosongkan');

// ===========================================================================
suite('int_param() — ID dari URL/form');
same(int_param(['id' => '5'], 'id'), 5, 'angka biasa');
same(int_param(['id' => '0'], 'id'), 0, 'nol');
same(int_param(['id' => '-1'], 'id'), 0, 'negatif ditolak');
same(int_param(['id' => '1.5'], 'id'), 0, 'desimal ditolak');
same(int_param(['id' => ' 5'], 'id'), 0, 'spasi ditolak');
same(int_param(['id' => '5abc'], 'id'), 0, 'campuran huruf ditolak');
same(int_param(['id' => '1 OR 1=1'], 'id'), 0, 'SQL injection ditolak');
same(int_param(['id' => ['1']], 'id'), 0, 'array ditolak');
same(int_param([], 'id'), 0, 'key tidak ada');
same(int_param(['id' => '4294967295'], 'id'), 4294967295, 'batas INT UNSIGNED diterima');
same(int_param(['id' => '4294967296'], 'id'), 0, 'melebihi INT UNSIGNED ditolak');
same(int_param(['id' => '99999999999999999999'], 'id'), 0, 'angka raksasa ditolak (bug recap ?page=)');

// ===========================================================================
suite('post_str() — teks dari form');
$_POST = ['nama' => "  Rina  ", 'arr' => ['x'], 'rusak' => "abc\xff", 'emoji' => 'Latihan 🏀 Café'];
same(post_str('nama'), 'Rina', 'di-trim');
same(post_str('arr'), '', 'array menjadi kosong');
same(post_str('tidak_ada'), '', 'key tidak ada');
same(post_str('rusak'), '', 'UTF-8 rusak ditolak (tidak tersimpan sebagai ???)');
same(post_str('emoji'), 'Latihan 🏀 Café', 'UTF-8 valid (emoji, aksen) dipertahankan');
$_POST = [];

// ===========================================================================
suite('is_valid_date()');
truthy(is_valid_date('2026-12-04'), 'tanggal normal');
truthy(is_valid_date('2028-02-29'), 'kabisat');
same(is_valid_date('2026-02-29'), false, '29 Feb bukan kabisat');
same(is_valid_date('2026-02-30'), false, '30 Feb');
same(is_valid_date('2026-13-01'), false, 'bulan 13');
same(is_valid_date('2026-2-3'), false, 'tanpa nol di depan');
same(is_valid_date('04-12-2026'), false, 'format terbalik');
same(is_valid_date('garbage'), false, 'teks acak (bug form booking)');
same(is_valid_date(''), false, 'kosong');

// ===========================================================================
suite('Kode booking & format tanggal/jam');
same(booking_code(['created_at' => '2026-12-02 11:10:00', 'booking_id' => 5]), 'PB-261202-005', 'kode PB-yymmdd-NNN');
same(booking_code(['created_at' => '2027-01-15 08:00:00', 'booking_id' => 1234]), 'PB-270115-1234', 'ID > 999 tidak terpotong');
same(format_date_long('2026-12-10'), 'Thursday, 10 Dec 2026', 'format_date_long');
same(format_date_short('2026-12-10'), '10 Dec 2026', 'format_date_short');
same(format_datetime('2026-12-02 11:10:00'), '2 Dec 2026, 11:10 WIB', 'format_datetime');
same(format_time_range('09:00:00', '12:00:00'), '09:00–12:00', 'format_time_range');
same(format_duration('09:00:00', '12:00:00'), '3 hours', 'durasi jamak');
same(format_duration('09:00:00', '10:00:00'), '1 hour', 'durasi tunggal');
same(format_duration('09:00:00', '10:30:00'), '1 hour 30 min', 'jam + menit');
same(format_duration('09:00:00', '09:30:00'), '30 min', 'menit saja');
same(format_duration('09:00:00', '09:00:00'), '0 min', 'durasi nol');

// ===========================================================================
suite('booking_is_past()');
same(booking_is_past(['tanggal_pinjam' => date('Y-m-d', strtotime('-1 day'))]), true, 'kemarin = lewat');
same(booking_is_past(['tanggal_pinjam' => date('Y-m-d')]), false, 'hari ini belum lewat');
same(booking_is_past(['tanggal_pinjam' => date('Y-m-d', strtotime('+1 day'))]), false, 'besok belum lewat');

// ===========================================================================
suite('Label & badge status');
same(booking_status_badge('Approved'), ['badge badge-approved', 'Approved'], 'Approved');
same(booking_status_badge('Pending'), ['badge badge-pending', 'Pending'], 'Pending');
same(booking_status_badge('Rejected'), ['badge badge-rejected', 'Rejected'], 'Rejected');
same(booking_status_badge('Cancelled'), ['badge badge-cancelled', 'Cancelled'], 'Cancelled');
same(booking_status_badge('???'), ['badge badge-pending', 'Pending'], 'status tak dikenal -> Pending');
same(facility_status_badge('Aktif')[1], 'Active', 'fasilitas Aktif');
same(facility_status_badge('Maintenance')[1], 'Maintenance', 'fasilitas Maintenance');
same(facility_status_badge('Nonaktif')[1], 'Inactive', 'fasilitas Nonaktif');
same(facility_type_label('auditorium'), 'Auditorium', 'jenis auditorium');
same(facility_type_label('lapangan'), 'Sports court', 'jenis lapangan');
same(facility_status_slug('Maintenance'), 'maintenance', 'slug filter katalog');
same(BOOKING_STATUSES, ['Pending', 'Approved', 'Rejected', 'Cancelled'], 'urutan status sama dengan ENUM database');

// ===========================================================================
suite('Role & guard (tanpa redirect)');
same(role_label(ROLE_ADMIN), 'Admin BM', 'label admin');
same(role_label(ROLE_MAHASISWA), 'Student', 'label mahasiswa');
same(home_path_for(ROLE_ADMIN), 'frontend/admin/dashboard.php', 'beranda admin');
same(home_path_for(ROLE_MAHASISWA), 'frontend/user/dashboard.php', 'beranda mahasiswa');
same(home_path_for(null), 'frontend/user/dashboard.php', 'role kosong -> beranda mahasiswa (paling sedikit hak)');
$_SESSION = [];
same(is_logged_in(), false, 'tanpa session = belum login');
$_SESSION['user'] = ['user_id' => 2, 'role' => ROLE_MAHASISWA];
truthy(has_role(ROLE_MAHASISWA), 'has_role mahasiswa');
same(has_role(ROLE_ADMIN), false, 'mahasiswa bukan admin');
$_SESSION = [];

// ===========================================================================
suite('Flash message & old input');
flash_set('success', 'Satu');
flash_set('danger', '<b>Dua</b>', 'pesan <i>x</i>');
flash_set('aneh', 'Tiga');
$html = render_flash();
same(substr_count($html, 'role="alert"'), 3, 'semua flash dirender');
truthy(str_contains($html, '&lt;b&gt;Dua&lt;/b&gt;') && !str_contains($html, '<b>Dua'), 'judul flash di-escape');
truthy(str_contains($html, 'alert-info') && str_contains($html, 'Tiga'), 'tipe tak dikenal -> info');
same(render_flash(), '', 'flash hanya tampil sekali');
old_set(['identifier' => 'nicholas', 'password' => 'rahasia', 'password_confirm' => 'rahasia', '_csrf' => 'tok']);
same(old('identifier'), 'nicholas', 'old input tersimpan');
same(old('password'), '', 'password TIDAK disimpan');
same(old('_csrf'), '', 'token CSRF tidak disimpan');
$_SESSION['_old']['arr'] = ['x'];
same(old('arr', 'default'), 'default', 'nilai non-string -> default');
old_clear();
same(old('identifier'), '', 'old_clear menghapus');

// ===========================================================================
suite('CSRF token');
$_SESSION = [];
$token = csrf_token();
same(strlen($token), 64, 'token 64 karakter hex (256 bit)');
truthy(ctype_xdigit($token), 'token heksadesimal');
same(csrf_token(), $token, 'token stabil dalam satu session');
truthy(str_contains(csrf_field(), 'value="' . $token . '"'), 'csrf_field berisi token');
$_SESSION = [];
truthy(csrf_token() !== $token, 'session baru = token baru');

// ===========================================================================
suite('Pembatasan login (disimpan di server, bukan session)');
$ip = '10.0.0.1';
same(login_locked_seconds('2024010123', $ip), 0, 'awal: tidak terkunci');
for ($i = 1; $i <= LOGIN_MAX_ATTEMPTS - 1; $i++) {
    login_register_failure('2024010123', $ip);
}
same(login_locked_seconds('2024010123', $ip), 0, (LOGIN_MAX_ATTEMPTS - 1) . ' gagal: belum terkunci');
$_SESSION = []; // penyerang membuang cookie session...
login_register_failure('2024010123', $ip);
$locked = login_locked_seconds('2024010123', $ip);
truthy($locked > 0 && $locked <= LOGIN_LOCK_SECONDS, 'gagal ke-' . LOGIN_MAX_ATTEMPTS . ': terkunci walau session dibuang');
truthy(login_locked_seconds('  2024010123 ', '10.9.9.9') > 0, 'kunci akun berlaku dari IP lain & dengan spasi');
same(login_locked_seconds('2024010145', '10.9.9.9'), 0, 'akun lain dari IP lain tidak ikut terkunci');
truthy(login_locked_seconds('ADMIN.BM@pradita.ac.id', $ip) === login_locked_seconds('admin.bm@pradita.ac.id', $ip), 'identifier tidak peka huruf besar/kecil');
login_reset_failures('2024010123', $ip);
same(login_locked_seconds('2024010123', '10.9.9.9'), 0, 'login sukses menghapus kunci akun');

$ip2 = '10.0.0.2';
for ($i = 1; $i <= LOGIN_IP_MAX_ATTEMPTS; $i++) {
    login_register_failure('akun' . $i . '@x.com', $ip2); // menebak banyak akun berbeda
}
truthy(login_locked_seconds('akun-baru@x.com', $ip2) > 0, 'IP yang menebak ' . LOGIN_IP_MAX_ATTEMPTS . ' akun ikut terkunci');
same(login_locked_seconds('akun-baru@x.com', '10.0.0.3'), 0, 'IP lain tidak terdampak');

// Hitungan gagal kedaluwarsa setelah LOGIN_FAIL_WINDOW
$ip3 = '10.0.0.4';
for ($i = 1; $i <= LOGIN_MAX_ATTEMPTS - 1; $i++) {
    login_register_failure('lama@x.com', $ip3);
}
$key = login_throttle_keys('lama@x.com', $ip3)['account'];
$file = LOGIN_THROTTLE_DIR . '/' . $key . '.json';
$rec = json_decode((string) file_get_contents($file), true);
$rec['last'] = time() - LOGIN_FAIL_WINDOW - 1;
file_put_contents($file, json_encode($rec));
login_register_failure('lama@x.com', $ip3);
same(login_locked_seconds('lama@x.com', $ip3), 0, 'gagal lama (> 15 menit) tidak dihitung');

// bersihkan folder sementara
array_map('unlink', glob(LOGIN_THROTTLE_DIR . '/*.json') ?: []);
@rmdir(LOGIN_THROTTLE_DIR);

// ===========================================================================
echo "\nHASIL UNIT TEST: {$results['pass']} lolos, {$results['fail']} gagal\n";
exit($results['fail'] > 0 ? 1 : 0);
