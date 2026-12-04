<?php
/**
 * Kirim notifikasi uji ke perangkat milik user yang sedang login.
 * Dipanggil otomatis sekali setelah notifikasi berhasil diaktifkan.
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

// Batasi 1 kali per 10 detik per sesi.
$now = time();
$last = (int) ($_SESSION['push_test_at'] ?? 0);
if ($now - $last < 10) {
    echo json_encode(['ok' => true, 'skipped' => true]);
    exit;
}
$_SESSION['push_test_at'] = $now;

$sent = 0;
try {
    $sent = push_send_user($conn, $uid, [
        'title' => 'Notifikasi aktif',
        'body' => 'Kamu akan menerima pemberitahuan pesanan baru di perangkat ini.',
        'url' => push_base_url() . '/dashboard.php',
        'tag' => 'ok7-test',
        'icon' => push_base_url() . '/push-icon-192.png',
        'vibrate' => [80, 40, 80],
    ]);
} catch (Throwable $e) {
    error_log('push_test: ' . $e->getMessage());
}

echo json_encode(['ok' => true, 'sent' => $sent]);
