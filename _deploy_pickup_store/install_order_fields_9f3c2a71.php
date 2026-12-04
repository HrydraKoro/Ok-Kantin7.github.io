<?php
/*
 * OK-KANTIN7 - Installer kolom pesanan & pembayaran per toko
 * Build: 2026-12-04-pickup-note-store-payment
 *
 * Cara pakai:
 * 1. Upload file ini ke httpdocs (sejajar dengan koneksi.php).
 * 2. Buka: https://kantin7.my.id/install_order_fields_9f3c2a71.php?key=ok7_pickup_2026_9f3c2a71d4b8e605
 * 3. Pastikan hasilnya BERHASIL, lalu hapus file installer ini.
 */

declare(strict_types=1);

const OK7_INSTALLER_KEY = 'ok7_pickup_2026_9f3c2a71d4b8e605';

header('Content-Type: text/plain; charset=utf-8');

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if ($key === '' || !hash_equals(OK7_INSTALLER_KEY, $key)) {
    http_response_code(403);
    echo "Akses ditolak.\n\nBuka dengan URL:\n";
    echo basename(__FILE__) . '?key=' . OK7_INSTALLER_KEY . "\n";
    exit;
}

require __DIR__ . '/koneksi.php';

echo "OK-KANTIN7 - Installer kolom pesanan & pembayaran per toko\n";
echo "Build: 2026-12-04-pickup-note-store-payment\n\n";

try {
    $cek = $conn->prepare("
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = 'orders'
          AND column_name = ?
        LIMIT 1
    ");

    $kolom = [
        'nama_pemesan' => 'VARCHAR(100) DEFAULT NULL',
        'catatan'      => 'TEXT DEFAULT NULL',
    ];

    foreach ($kolom as $nama => $definisi) {
        $cek->execute([$nama]);
        if ($cek->fetchColumn()) {
            echo "[OK] Kolom {$nama} sudah ada.\n";
        } else {
            $conn->exec("ALTER TABLE `orders` ADD COLUMN `{$nama}` {$definisi}");
            echo "[OK] Kolom {$nama} berhasil ditambahkan.\n";
        }
    }

    $conn->exec("
        CREATE TABLE IF NOT EXISTS order_store_payments (
            orderid INT NOT NULL,
            storeid INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
            confirmed_by INT DEFAULT NULL,
            confirmed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (orderid, storeid),
            KEY idx_osp_store (storeid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "[OK] Tabel order_store_payments siap.\n";

    echo "\nBERHASIL. Semua kolom dan tabel siap dipakai.\n";
    echo "Silakan hapus file installer ini sekarang.\n";
    echo "\nCek build: https://kantin7.my.id/version.php\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "\nGAGAL: " . $e->getMessage() . "\n";
    echo "Kirim pesan error di atas ke pengembang.\n";
}
