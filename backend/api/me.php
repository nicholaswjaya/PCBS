<?php
/**
 * API: data user yang sedang login (JSON).
 *
 * Dipakai oleh js/script.js (loadCurrentUser) untuk mengisi topbar:
 * nama, role, NIM, sapaan, dan inisial avatar.
 *
 * Respons:
 *   200 {"success":true,"data":{...}}
 *   401 {"success":false,"message":"..."}  -> belum login / session habis
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store'); // data pribadi, jangan di-cache browser

$user = current_user();

if ($user === null) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Sesi berakhir. Silakan login kembali.',
    ]);
    exit;
}

// Inisial avatar: huruf pertama dari maksimal 2 kata nama, contoh "Rina Wulandari" -> "RW"
$words = preg_split('/\s+/u', trim($user['nama_lengkap'])) ?: [];
$initials = '';
foreach (array_slice($words, 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}

echo json_encode([
    'success' => true,
    'data' => [
        'user_id'      => $user['user_id'],
        'nama_lengkap' => $user['nama_lengkap'],
        'nama_depan'   => $words[0] ?? $user['nama_lengkap'],
        'inisial'      => $initials,
        'nim_nik'      => $user['nim_nik'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'role_label'   => role_label($user['role']),
    ],
], JSON_UNESCAPED_UNICODE);
