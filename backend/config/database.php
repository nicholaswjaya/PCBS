<?php
/**
 * Konfigurasi & koneksi database (PDO).
 *
 * Nilai default = XAMPP lokal (user "root" tanpa password).
 * Saat deploy, JANGAN ubah file ini — set environment variable di server:
 *   PCBS_DB_HOST, PCBS_DB_PORT, PCBS_DB_NAME, PCBS_DB_USER, PCBS_DB_PASS
 * (Apache: SetEnv di VirtualHost / .htaccess, atau panel hosting).
 */
declare(strict_types=1);

/** Baca environment variable, atau nilai default jika tidak di-set. */
function env_or(string $name, string $default): string
{
    $value = getenv($name);
    return $value !== false ? $value : $default;
}

define('DB_HOST', env_or('PCBS_DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) env_or('PCBS_DB_PORT', '3306'));
define('DB_NAME', env_or('PCBS_DB_NAME', 'pcbs'));
define('DB_USER', env_or('PCBS_DB_USER', 'root'));
define('DB_PASS', env_or('PCBS_DB_PASS', ''));
const DB_CHARSET = 'utf8mb4';

/**
 * Mengembalikan satu koneksi PDO yang dipakai ulang selama satu request.
 *
 * - ERRMODE_EXCEPTION : setiap error SQL dilempar sebagai PDOException
 * - FETCH_ASSOC       : hasil query berupa array asosiatif
 * - EMULATE_PREPARES  : false => prepared statement asli dari MySQL
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Samakan zona waktu MySQL dengan PHP (WIB)
        $pdo->exec("SET time_zone = '+07:00'");

        // Strict mode: data tidak valid DITOLAK (error), bukan dipotong/diubah
        // diam-diam. XAMPP default-nya tidak strict.
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }

    return $pdo;
}
