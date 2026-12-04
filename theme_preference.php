<?php
/**
 * Endpoint penyimpanan preferensi tema per akun.
 * Hanya menerima POST + token CSRF. Tamu tidak disimpan.
 */

require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

if (!csrf_verify($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    csrf_fail_json();
}

$uid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    echo json_encode(['ok' => false, 'guest' => true, 'dark' => false]);
    exit;
}

// Panel admin selalu terang; jangan biarkan preferensi lama membuat
// profil admin berbeda dari panelnya.
$isAdmin = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? '')) === 'admin';
$dark = !$isAdmin && (string)($_POST['dark'] ?? '0') === '1';

try {
    $stmt = $conn->prepare("UPDATE users SET dark_mode = ? WHERE userid = ?");
    $stmt->execute([$dark ? 1 : 0, $uid]);
} catch (Throwable $e) {
    error_log('Gagal menyimpan preferensi tema: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Preferensi tema gagal disimpan.']);
    exit;
}

$_SESSION['dark_mode'] = $dark;

echo json_encode(['ok' => true, 'dark' => $dark]);
