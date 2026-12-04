<?php
/**
 * Endpoint JSON untuk pembaruan near-realtime dashboard penjual.
 *
 * Hanya mengembalikan data milik toko yang dimiliki user yang sedang login.
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/dashboard_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function dashboard_live_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$userid = (int)($_SESSION['userid'] ?? 0);
if ($userid <= 0) {
    dashboard_live_json([
        'ok' => false,
        'message' => 'Sesi berakhir. Silakan masuk kembali.',
    ], 401);
}

try {
    $stmt = $conn->prepare("SELECT storeid FROM stores WHERE userid = ? LIMIT 1");
    $stmt->execute([$userid]);
    $storeid = (int)($stmt->fetchColumn() ?: 0);
} catch (Throwable $e) {
    dashboard_live_json([
        'ok' => false,
        'message' => 'Gagal memuat data toko.',
    ], 500);
}

if ($storeid <= 0) {
    dashboard_live_json([
        'ok' => false,
        'message' => 'Toko tidak ditemukan untuk akun ini.',
    ], 404);
}

try {
    $data = dh_data_dashboard($conn, $storeid, 4, 5, 6);

    dashboard_live_json([
        'ok' => true,
        'server_time' => date('c'),
        'stats' => $data['stats'],
        'latest_orderid' => (int)$data['latest_orderid'],
        'html' => [
            'orders' => dh_render_pesanan($data['orders']),
            'top_products' => dh_render_produk_terlaris($data['top_products']),
            'buyers' => dh_render_pembeli($data['buyers']),
        ],
    ]);
} catch (Throwable $e) {
    dashboard_live_json([
        'ok' => false,
        'message' => 'Gagal memperbarui dashboard. Coba lagi sebentar.',
    ], 500);
}
