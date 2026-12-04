<?php
// koneksi.php - MySQL/MariaDB untuk CloudBank

require_once __DIR__ . '/env.php';

$host = env_get('DB_HOST', 'localhost');
$port = env_get('DB_PORT', '3306');
$db   = env_get('DB_NAME', 'kantin7115_');
$user = env_get('DB_USER', 'kantin7115');
$pass = env_get('DB_PASS', '');

if ($pass === '') {
    http_response_code(500);
    die('Konfigurasi database belum lengkap. Hubungi administrator.');
}

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";

try {
    $conn = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    die('Koneksi database gagal. Silakan coba lagi nanti.');
}

// =========================================================================
// Penegakan blokir akun: pengguna yang diblokir langsung diarahkan ke banned.php
// (kecuali halaman login/logout/banned/admin agar tidak terjadi redirect loop)
// =========================================================================
if (session_status() === PHP_SESSION_ACTIVE && !defined('SKIP_BAN_CHECK')) {
    $__banUid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
    $__banScript = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $__banSkip = ['login.php', 'logout.php', 'banned.php'];

    if ($__banUid > 0 && !in_array($__banScript, $__banSkip, true)) {
        try {
            $__banStmt = $conn->prepare("SELECT is_banned, banned_reason FROM users WHERE userid = ? LIMIT 1");
            $__banStmt->execute([$__banUid]);
            $__banRow = $__banStmt->fetch();

            if ($__banRow && !empty($__banRow['is_banned'])) {
                $_SESSION['banned_reason'] = (string)($__banRow['banned_reason'] ?? '');

                $__wantsJson = str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
                    || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

                if ($__wantsJson) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => false, 'banned' => true, 'message' => 'Akun kamu telah diblokir oleh admin.']);
                    exit;
                }

                header('Location: banned.php');
                exit;
            }
        } catch (Throwable $e) {
            // Kolom blokir belum ada / database error: jangan ganggu halaman.
        }

        // Logout paksa session lama jika password diganti di perangkat lain.
        // session_version bertambah setiap password berubah.
        try {
            $__svStmt = $conn->prepare("SELECT session_version FROM users WHERE userid = ? LIMIT 1");
            $__svStmt->execute([$__banUid]);
            $__dbSv = $__svStmt->fetchColumn();

            if ($__dbSv !== false) {
                $__dbSv = (int)$__dbSv;

                if (!isset($_SESSION['session_version'])) {
                    $_SESSION['session_version'] = $__dbSv;
                } elseif ((int)$_SESSION['session_version'] !== $__dbSv) {
                    $_SESSION = [];
                    if (ini_get('session.use_cookies')) {
                        $__p = session_get_cookie_params();
                        setcookie(session_name(), '', time() - 42000, $__p['path'], $__p['domain'], $__p['secure'], $__p['httponly']);
                    }
                    session_destroy();

                    $__wantsJsonSv = str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
                        || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

                    if ($__wantsJsonSv) {
                        http_response_code(401);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['ok' => false, 'error' => 'Sesi berakhir. Silakan login kembali.']);
                        exit;
                    }

                    header('Location: Login.php?sesi=berakhir');
                    exit;
                }
            }
        } catch (Throwable $e) {
            // Kolom session_version belum ada; lewati pemeriksaan.
        }
    }
}

// =========================================================================
// Preferensi tema per akun (disimpan di users.dark_mode).
// Tamu dan admin selalu terang; akun baru default terang.
// =========================================================================
if (session_status() === PHP_SESSION_ACTIVE) {
    $__themeUid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
    $__themeRole = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? ''));

    if ($__themeUid <= 0 || $__themeRole === 'admin') {
        $_SESSION['dark_mode'] = false;
    } elseif (!array_key_exists('dark_mode', $_SESSION)) {
        try {
            $__themeStmt = $conn->prepare("SELECT dark_mode FROM users WHERE userid = ? LIMIT 1");
            $__themeStmt->execute([$__themeUid]);
            $__themeVal = $__themeStmt->fetchColumn();
            $_SESSION['dark_mode'] = in_array($__themeVal, [true, 1, '1', 't', 'true'], true);
        } catch (Throwable $e) {
            // Kolom dark_mode belum ada: gunakan mode terang.
            $_SESSION['dark_mode'] = false;
        }
    }
}
?>