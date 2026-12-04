<?php
/**
 * Menyimpan subscription push dari browser untuk user yang sedang login.
 * Body: {"subscription":{"endpoint":"...","keys":{"p256dh":"...","auth":"..."}}}
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function push_json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$uid = (int) ($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    push_json_out(['ok' => false, 'error' => 'Silakan login terlebih dahulu.'], 401);
}

if (!csrf_verify()) {
    push_json_out(['ok' => false, 'error' => 'Sesi keamanan tidak valid. Muat ulang halaman.'], 419);
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
if (!is_array($data)) {
    push_json_out(['ok' => false, 'error' => 'Format data tidak valid.'], 422);
}

$sub = $data['subscription'] ?? $data;
if (!is_array($sub)) {
    push_json_out(['ok' => false, 'error' => 'Subscription tidak ditemukan.'], 422);
}

$endpoint = (string) ($sub['endpoint'] ?? '');
$keys = $sub['keys'] ?? [];
if (!is_array($keys)) $keys = [];

$p256dh = (string) ($keys['p256dh'] ?? '');
$auth = (string) ($keys['auth'] ?? '');
$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

try {
    $ok = push_save_subscription($conn, $uid, $endpoint, $p256dh, $auth, $ua);
} catch (Throwable $e) {
    error_log('push_simpan: ' . $e->getMessage());
    push_json_out(['ok' => false, 'error' => 'Gagal menyimpan subscription.'], 500);
}

if (!$ok) {
    push_json_out(['ok' => false, 'error' => 'Data subscription tidak valid.'], 422);
}

push_json_out(['ok' => true]);
