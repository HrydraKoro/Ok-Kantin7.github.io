<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';

// Link logout lama memakai GET; form logout wajib menyertakan token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();
header("Location: Login.php");
exit;