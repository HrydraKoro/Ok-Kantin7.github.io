<?php
/**
 * Menghapus subscription push milik user yang sedang login.
 * Body: {"endpoint":"..."}
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$uid = (int) ($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Silakan login terlebih dahulu.']);
    exit;
}

if (!csrf_verify()) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'error' => 'Sesi keamanan tidak valid.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
$endpoint = is_array($data) ? (string) ($data['endpoint'] ?? '') : '';

if ($endpoint === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Endpoint tidak valid.']);
    exit;
}

push_delete_subscription($conn, $uid, $endpoint);

echo json_encode(['ok' => true]);
