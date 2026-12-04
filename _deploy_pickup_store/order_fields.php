<?php
/**
 * Kolom tambahan untuk pesanan.
 *
 * Dipakai halaman checkout, detail pesanan, dan dashboard penjual.
 * Migrasi dibuat otomatis agar fitur tetap jalan walau file diunggah
 * tanpa menjalankan installer database.
 */

if (!function_exists('order_ensure_fields')) {
    function order_ensure_fields(PDO $conn): void
    {
        static $sudah = false;
        if ($sudah) {
            return;
        }
        $sudah = true;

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
                if (!$cek->fetchColumn()) {
                    $conn->exec("ALTER TABLE `orders` ADD COLUMN `{$nama}` {$definisi}");
                }
            }
        } catch (Throwable $e) {
            error_log('Auto-migrasi kolom orders gagal: ' . $e->getMessage());
        }
    }
}
