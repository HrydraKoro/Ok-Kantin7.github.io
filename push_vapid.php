<?php
/**
 * Mengembalikan VAPID public key (base64url) untuk langganan push di browser.
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$uid = (int) ($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    http_response_code(401);
    echo 'login';
    exit;
}

try {
    echo push_public_key_b64($conn);
} catch (Throwable $e) {
    error_log('push_vapid: ' . $e->getMessage());
    http_response_code(500);
    echo 'error';
}
