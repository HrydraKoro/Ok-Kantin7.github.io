<?php
/**
 * Rate limiter berbasis database.
 * Tabel login_attempts dibuat otomatis jika belum ada.
 * Data lama dibersihkan saat pemanggilan.
 */

require_once __DIR__ . '/koneksi.php';

if (!function_exists('rl_db_init')) {
    function rl_db_init(PDO $conn): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $conn->exec("
                CREATE TABLE IF NOT EXISTS login_attempts (
                    id BIGINT AUTO_INCREMENT PRIMARY KEY,
                    action VARCHAR(50) NOT NULL,
                    identifier VARCHAR(255) NOT NULL,
                    ip VARCHAR(45) NOT NULL,
                    count INT NOT NULL DEFAULT 1,
                    window_start DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    blocked_until DATETIME NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            try {
                $conn->exec("CREATE INDEX idx_login_attempts_lookup ON login_attempts(action, identifier, window_start)");
            } catch (Throwable $e) {
                // Index sudah ada.
            }
            try {
                $conn->exec("CREATE INDEX idx_login_attempts_cleanup ON login_attempts(window_start)");
            } catch (Throwable $e) {
                // Index sudah ada.
            }
        } catch (Throwable $e) {
            error_log('Rate limit init gagal: ' . $e->getMessage());
        }
    }
}

if (!function_exists('rl_db_cleanup')) {
    function rl_db_cleanup(PDO $conn): void
    {
        try {
            $conn->exec("DELETE FROM login_attempts WHERE window_start < NOW() - INTERVAL 1 DAY");
        } catch (Throwable $e) {
            // Abaikan
        }
    }
}

if (!function_exists('rl_too_many')) {
    function rl_too_many(string $action, string $identifier, int $max, int $window): bool
    {
        global $conn;
        if (!($conn instanceof PDO)) {
            return false;
        }
        rl_db_init($conn);
        rl_db_cleanup($conn);

        try {
            $stmt = $conn->prepare("
                SELECT count,
                       UNIX_TIMESTAMP(window_start) AS window_start_epoch,
                       UNIX_TIMESTAMP(blocked_until) AS blocked_epoch
                FROM login_attempts
                WHERE action = ? AND identifier = ?
                ORDER BY window_start DESC
                LIMIT 1
            ");
            $stmt->execute([$action, $identifier]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return false;
            }

            $windowStart = (int)$row['window_start_epoch'];
            if ($windowStart + $window < time()) {
                return false;
            }

            if ($row['blocked_epoch'] !== null && (int)$row['blocked_epoch'] > time()) {
                return true;
            }

            return (int)$row['count'] >= $max;
        } catch (Throwable $e) {
            error_log('Rate limit check gagal: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('rl_hit')) {
    function rl_hit(string $action, string $identifier, int $window, int $max = 5): void
    {
        global $conn;
        if (!($conn instanceof PDO)) {
            return;
        }
        rl_db_init($conn);

        try {
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

            $stmt = $conn->prepare("
                SELECT id, count, UNIX_TIMESTAMP(window_start) AS window_start_epoch
                FROM login_attempts
                WHERE action = ? AND identifier = ?
                ORDER BY window_start DESC
                LIMIT 1
            ");
            $stmt->execute([$action, $identifier]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && (int)$row['window_start_epoch'] + $window >= time()) {
                $newCount = (int)$row['count'] + 1;
                $up = $conn->prepare(
                    "UPDATE login_attempts
                     SET count = ?, blocked_until = IF(? >= ?, NOW() + INTERVAL " . (int)$window . " SECOND, NULL)
                     WHERE id = ?"
                );
                $up->execute([$newCount, $newCount, $max, $row['id']]);
            } else {
                $ins = $conn->prepare("
                    INSERT INTO login_attempts (action, identifier, ip, count, window_start, blocked_until)
                    VALUES (?, ?, ?, 1, NOW(), NULL)
                ");
                $ins->execute([$action, $identifier, $ip]);
            }
        } catch (Throwable $e) {
            error_log('Rate limit hit gagal: ' . $e->getMessage());
        }
    }
}

if (!function_exists('rl_clear')) {
    function rl_clear(string $action, string $identifier): void
    {
        global $conn;
        if (!($conn instanceof PDO)) {
            return;
        }
        rl_db_init($conn);

        try {
            $del = $conn->prepare("DELETE FROM login_attempts WHERE action = ? AND identifier = ?");
            $del->execute([$action, $identifier]);
        } catch (Throwable $e) {
            // Abaikan
        }
    }
}