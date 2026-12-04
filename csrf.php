<?php
/**
 * Helper CSRF untuk form dan endpoint AJAX.
 */

require_once __DIR__ . '/session_boot.php';

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token = null): bool
    {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }

        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
        return $sessionToken !== ''
            && is_string($token)
            && $token !== ''
            && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('csrf_require')) {
    function csrf_require(): void
    {
        if (!csrf_verify()) {
            http_response_code(419);
            exit('Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }
    }
}

if (!function_exists('csrf_fail_json')) {
    function csrf_fail_json(): void
    {
        http_response_code(419);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.']);
        exit;
    }
}
