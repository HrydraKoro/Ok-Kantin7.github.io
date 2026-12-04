<?php
/**
 * Migrasi keamanan & performa (MySQL/MariaDB).
 * Jalankan: php tools/migrate_security.php
 */
require_once __DIR__ . '/../koneksi.php';

$statements = [
    // Preferensi tema per akun. Default terang untuk semua akun baru.
    "ALTER TABLE users ADD COLUMN dark_mode TINYINT(1) NOT NULL DEFAULT 0",

    // Dipakai untuk logout paksa semua session lama setelah password berubah.
    "ALTER TABLE users ADD COLUMN session_version INT NOT NULL DEFAULT 0",

    // Tabel rate limit berbasis database (pengganti file-based).
    "CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        action VARCHAR(50) NOT NULL,
        identifier VARCHAR(255) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        count INT NOT NULL DEFAULT 1,
        window_start DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        blocked_until DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE INDEX idx_login_attempts_lookup ON login_attempts(action, identifier, window_start)",
    "CREATE INDEX idx_login_attempts_cleanup ON login_attempts(window_start)",

    // Index untuk query yang paling sering dipakai.
    "CREATE INDEX idx_products_store_status ON products(storeid, status)",
    "CREATE INDEX idx_products_status ON products(status)",
    "CREATE INDEX idx_orders_status ON orders(status)",
    "CREATE INDEX idx_orders_user_status ON orders(userid, status)",
    "CREATE INDEX idx_messages_pair ON messages(pengirim_id, penerima_id, waktu)",
    "CREATE INDEX idx_messages_inbox ON messages(penerima_id, status_baca)",
    "CREATE INDEX idx_messages_reply ON messages(reply_to)",
    "CREATE INDEX idx_stores_status_verifikasi ON stores(status_verifikasi)",
    "CREATE INDEX idx_users_role ON users(role)",
];

foreach ($statements as $sql) {
    try {
        $conn->exec($sql);
        echo "OK: $sql\n";
    } catch (Throwable $e) {
        echo "GAGAL: $sql\n" . $e->getMessage() . "\n";
    }
}
