<?php
/**
 * Bootstrap session yang aman.
 * Gantikan session_start() langsung di seluruh halaman.
 */

require_once __DIR__ . '/env.php';

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    // Panel admin memakai SameSite=Strict; halaman publik tetap Lax agar
    // navigasi dari tautan eksternal tidak memutus sesi.
    $isAdminArea = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? ''))) === 'admin.php';
    $sameSite = $isAdminArea ? 'Strict' : 'Lax';

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=' . $sameSite, '', $secure, true);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Header keamanan dasar, tetap berlaku walau .htaccess tidak diproses.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

$__appEnv = env_get('APP_ENV', 'production');

// Hanya mode local yang boleh menampilkan error. Jangan mengandalkan
// REMOTE_ADDR saja karena di balik reverse proxy semua request bisa
// terlihat berasal dari 127.0.0.1.
if ($__appEnv === 'local') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
}
