<?php
/**
 * Membuat link reset password dari CLI (khusus admin).
 * Contoh: php tools/generate_reset_link.php user@example.com
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Akses hanya lewat CLI.\n");
}

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../env.php';

$email = trim((string) ($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Penggunaan: php tools/generate_reset_link.php email@example.com\n");
    exit(1);
}

$stmt = $conn->prepare("SELECT userid FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
$stmt->execute([$email]);
$userid = (int) ($stmt->fetchColumn() ?: 0);

if ($userid <= 0) {
    fwrite(STDERR, "Email tidak ditemukan.\n");
    exit(1);
}

$token = bin2hex(random_bytes(32));
$hash = hash('sha256', $token);

$up = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE userid = ?");
$up->execute([$hash, $userid]);

$base = rtrim(env_get('APP_URL', ''), '/');
if ($base === '') {
    $folder = basename(dirname(__DIR__));
    $base = 'http://localhost/' . rawurlencode($folder);
}

echo $base . '/reset_password.php?token=' . urlencode($token) . "\n";
echo "Link berlaku 1 jam dan hanya bisa dipakai sekali.\n";
