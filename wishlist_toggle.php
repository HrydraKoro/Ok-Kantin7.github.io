<?php
// wishlist_toggle.php - Toggle wishlist dari halaman Home via AJAX
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$uid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
$pid = (int)($_POST['productid'] ?? 0);

if ($uid <= 0) {
    echo json_encode(['ok' => false, 'login' => true]);
    exit;
}
if (!csrf_verify()) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'msg' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.']);
    exit;
}
if ($pid <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Produk tidak valid.']);
    exit;
}

try {
    $cek = $conn->prepare("SELECT wishlistid FROM wishlist WHERE userid = ? AND productid = ? LIMIT 1");
    $cek->execute([$uid, $pid]);
    $ada = $cek->fetch(PDO::FETCH_ASSOC);

    if ($ada) {
        $del = $conn->prepare("DELETE FROM wishlist WHERE wishlistid = ?");
        $del->execute([$ada['wishlistid']]);
        echo json_encode(['ok' => true, 'status' => 'removed']);
    } else {
        $produk = $conn->prepare("SELECT productid FROM products WHERE productid = ? AND status = 'aktif' LIMIT 1");
        $produk->execute([$pid]);
        if (!$produk->fetch()) {
            echo json_encode(['ok' => false, 'msg' => 'Produk tidak tersedia.']);
            exit;
        }
        $ins = $conn->prepare("INSERT INTO wishlist (userid, productid) VALUES (?, ?)");
        $ins->execute([$uid, $pid]);
        echo json_encode(['ok' => true, 'status' => 'added']);
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => 'Gagal menyimpan wishlist.']);
}
