<?php
/**
 * Status pembayaran per toko untuk pesanan yang berisi produk dari
 * beberapa penjual.
 *
 * Tabel dibuat otomatis saat halaman detail pesanan pertama kali dibuka.
 * Setiap toko hanya bisa mengonfirmasi pembayaran untuk produknya sendiri.
 */

if (!function_exists('osp_ensure_table')) {
    function osp_ensure_table(PDO $conn): bool
    {
        static $siap = null;
        if ($siap !== null) {
            return $siap;
        }

        try {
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
            $siap = true;
        } catch (Throwable $e) {
            error_log('Tabel order_store_payments gagal dibuat: ' . $e->getMessage());
            $siap = false;
        }

        return $siap;
    }
}

if (!function_exists('osp_ensure_rows')) {
    /**
     * Pastikan setiap toko pada pesanan punya baris status pembayaran.
     * Pesanan lama yang sudah diproses dianggap sudah dibayar agar tidak
     * menampilkan status "menunggu" palsu.
     */
    function osp_ensure_rows(PDO $conn, int $orderid): void
    {
        if (!osp_ensure_table($conn)) {
            return;
        }

        try {
            $stmt = $conn->prepare("SELECT status FROM orders WHERE orderid = ? LIMIT 1");
            $stmt->execute([$orderid]);
            $statusOrder = strtolower((string)($stmt->fetchColumn() ?: ''));
            $default = in_array($statusOrder, ['menunggu_pembayaran', 'pending', 'dibatalkan'], true)
                ? 'menunggu'
                : 'dibayar';

            $ins = $conn->prepare("
                INSERT IGNORE INTO order_store_payments (orderid, storeid, status, confirmed_at)
                SELECT DISTINCT oi.orderid, p.storeid, ?, NULL
                FROM order_items oi
                JOIN products p ON p.productid = oi.productid
                WHERE oi.orderid = ?
            ");
            $ins->execute([$default, $orderid]);
        } catch (Throwable $e) {
            error_log('Gagal menyiapkan status pembayaran toko: ' . $e->getMessage());
        }
    }
}

if (!function_exists('osp_map')) {
    /**
     * @return array<int, array{status:string, confirmed_by:int, confirmed_at:string}>
     */
    function osp_map(PDO $conn, int $orderid): array
    {
        osp_ensure_rows($conn, $orderid);

        try {
            $stmt = $conn->prepare("
                SELECT storeid, status, confirmed_by, confirmed_at
                FROM order_store_payments
                WHERE orderid = ?
            ");
            $stmt->execute([$orderid]);

            $map = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $map[(int)$row['storeid']] = [
                    'status'       => (string)($row['status'] ?? 'menunggu'),
                    'confirmed_by' => (int)($row['confirmed_by'] ?? 0),
                    'confirmed_at' => (string)($row['confirmed_at'] ?? ''),
                ];
            }
            return $map;
        } catch (Throwable $e) {
            error_log('Gagal membaca status pembayaran toko: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('osp_confirm_store')) {
    /**
     * Tandai pembayaran satu toko sebagai diterima.
     * Jika semua toko sudah dibayar, pesanan otomatis masuk status diproses.
     *
     * @return array{ok:bool, semua:bool, pesan:string}
     */
    function osp_confirm_store(PDO $conn, int $orderid, int $storeid, int $userid): array
    {
        if (!osp_ensure_table($conn)) {
            return ['ok' => false, 'semua' => false, 'pesan' => 'Fitur pembayaran per toko belum siap. Hubungi admin.'];
        }

        osp_ensure_rows($conn, $orderid);

        try {
            $conn->beginTransaction();

            $cek = $conn->prepare("
                SELECT COUNT(*)
                FROM order_items oi
                JOIN products p ON p.productid = oi.productid
                WHERE oi.orderid = ? AND p.storeid = ?
            ");
            $cek->execute([$orderid, $storeid]);
            if ((int)$cek->fetchColumn() <= 0) {
                $conn->rollBack();
                return ['ok' => false, 'semua' => false, 'pesan' => 'Toko ini tidak punya produk pada pesanan tersebut.'];
            }

            $cur = $conn->prepare("SELECT status FROM orders WHERE orderid = ? FOR UPDATE");
            $cur->execute([$orderid]);
            $statusOrder = strtolower((string)($cur->fetchColumn() ?: ''));
            if (in_array($statusOrder, ['dibatalkan', 'selesai'], true)) {
                $conn->rollBack();
                return ['ok' => false, 'semua' => false, 'pesan' => 'Pesanan sudah ' . $statusOrder . ' dan tidak bisa dikonfirmasi.'];
            }

            $up = $conn->prepare("
                UPDATE order_store_payments
                SET status = 'dibayar', confirmed_by = ?, confirmed_at = NOW()
                WHERE orderid = ? AND storeid = ?
            ");
            $up->execute([$userid, $orderid, $storeid]);

            $rows = $conn->prepare("
                SELECT status
                FROM order_store_payments
                WHERE orderid = ?
                FOR UPDATE
            ");
            $rows->execute([$orderid]);
            $semuaBayar = true;
            $jumlah = 0;
            foreach ($rows->fetchAll(PDO::FETCH_COLUMN) as $st) {
                $jumlah++;
                if (strtolower((string)$st) !== 'dibayar') {
                    $semuaBayar = false;
                }
            }
            if ($jumlah === 0) {
                $semuaBayar = false;
            }

            if ($semuaBayar) {
                $upd = $conn->prepare("
                    UPDATE orders
                    SET status = 'diproses'
                    WHERE orderid = ? AND status IN ('menunggu_pembayaran', 'pending')
                ");
                $upd->execute([$orderid]);
            }

            $conn->commit();
            return ['ok' => true, 'semua' => $semuaBayar, 'pesan' => $semuaBayar
                ? 'Pembayaran semua toko sudah dikonfirmasi. Pesanan masuk diproses.'
                : 'Pembayaran toko kamu sudah dikonfirmasi. Menunggu toko lain.'];
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('Konfirmasi pembayaran toko gagal: ' . $e->getMessage());
            return ['ok' => false, 'semua' => false, 'pesan' => 'Gagal mengonfirmasi pembayaran. Silakan coba lagi.'];
        }
    }
}
