<?php
/**
 * Helper data + tampilan untuk dashboard penjual.
 *
 * Dipakai dashboard.php (render awal) dan dashboard_live.php (polling JSON).
 * Semua query dibatasi ke storeid milik penjual yang sedang login.
 */

require_once __DIR__ . '/produk_terlaris.php';
require_once __DIR__ . '/order_fields.php';

if (!function_exists('dh_e')) {
    function dh_e($nilai): string
    {
        return htmlspecialchars((string)($nilai ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('dh_rupiah')) {
    function dh_rupiah($angka): string
    {
        return 'Rp' . number_format((float)$angka, 0, ',', '.');
    }
}

if (!function_exists('dh_status_aktif')) {
    /**
     * Status yang masih dianggap perlu ditangani penjual.
     */
    function dh_status_aktif(): array
    {
        return ['menunggu_pembayaran', 'dibayar', 'diproses', 'siap_diambil', 'dikirim'];
    }
}

if (!function_exists('dh_status_label')) {
    function dh_status_label(string $status): string
    {
        $map = [
            'menunggu_pembayaran' => 'Menunggu Bayar',
            'dibayar'             => 'Sudah Dibayar',
            'diproses'            => 'Diproses',
            'siap_diambil'        => 'Siap Diambil',
            'dikirim'             => 'Dikirim',
            'selesai'             => 'Selesai',
            'dibatalkan'          => 'Dibatalkan',
        ];

        $kunci = strtolower(trim($status));
        return $map[$kunci] ?? ucwords(str_replace('_', ' ', $kunci));
    }
}

if (!function_exists('dh_status_tone')) {
    function dh_status_tone(string $status): string
    {
        $kunci = strtolower(trim($status));
        if (in_array($kunci, ['menunggu_pembayaran', 'pending', 'menunggu'], true)) {
            return 'kuning';
        }
        if (in_array($kunci, ['dibayar', 'siap_diambil', 'siap diambil'], true)) {
            return 'hijau';
        }
        if (in_array($kunci, ['diproses', 'dikirim'], true)) {
            return 'biru';
        }
        return 'abu';
    }
}

if (!function_exists('dh_status_badge_classes')) {
    function dh_status_badge_classes(string $status): string
    {
        $map = [
            'kuning' => 'bg-yellow-100 dark:bg-yellow-500/15 text-yellow-700 dark:text-yellow-400',
            'hijau'  => 'bg-green-100 dark:bg-green-500/15 text-green-700 dark:text-green-400',
            'biru'   => 'bg-blue-100 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400',
            'abu'    => 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-white/70',
        ];

        return $map[dh_status_tone($status)] ?? $map['abu'];
    }
}

if (!function_exists('dh_tanggal')) {
    function dh_tanggal($nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $ts = strtotime((string)$nilai);
        if ($ts === false) {
            return '-';
        }

        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

if (!function_exists('dh_ringkas')) {
    /**
     * Ringkas teks panjang untuk kartu pesanan.
     */
    function dh_ringkas(string $teks, int $maks = 90): string
    {
        $teks = trim((string)preg_replace('/\s+/u', ' ', $teks));
        if ($teks === '') {
            return '';
        }

        $panjang = function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);
        if ($panjang <= $maks) {
            return $teks;
        }

        $potong = function_exists('mb_substr') ? mb_substr($teks, 0, $maks, 'UTF-8') : substr($teks, 0, $maks);
        return rtrim($potong) . '...';
    }
}

if (!function_exists('dh_kolom_orders')) {
    /**
     * Deteksi kolom opsional pada tabel orders (mis. slot_waktu yang
     * ditambahkan lewat migrasi terpisah).
     */
    function dh_kolom_orders(PDO $conn): array
    {
        static $kolom = null;
        if ($kolom !== null) {
            return $kolom;
        }

        $kolom = [];
        try {
            $stmt = $conn->query("SELECT LOWER(column_name)
                                  FROM information_schema.columns
                                  WHERE table_schema = DATABASE()
                                    AND table_name = 'orders'");
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $nama) {
                    $kolom[strtolower((string)$nama)] = true;
                }
            }
        } catch (Throwable $e) {
            $kolom = [];
        }

        return $kolom;
    }
}

if (!function_exists('dh_data_dashboard')) {
    /**
     * Ambil seluruh data dashboard penjual dalam satu pemanggilan.
     */
    function dh_data_dashboard(PDO $conn, int $storeid, int $limitPesanan = 4, int $limitProduk = 5, int $limitPembeli = 6): array
    {
        $storeid = (int)$storeid;
        $limitPesanan = max(1, min(20, (int)$limitPesanan));
        $limitProduk = max(1, min(20, (int)$limitProduk));
        $limitPembeli = max(1, min(30, (int)$limitPembeli));

        order_ensure_fields($conn);

        $statusAktif = dh_status_aktif();
        $inStatus = "'" . implode("','", array_map(static function ($s) {
            return str_replace("'", "''", (string)$s);
        }, $statusAktif)) . "'";

        $kolomOrders = dh_kolom_orders($conn);
        $hasSlot = isset($kolomOrders['slot_waktu']);
        $slotExpr = $hasSlot ? 'o.slot_waktu' : 'NULL';
        $hasCatatanPesanan = isset($kolomOrders['nama_pemesan'], $kolomOrders['catatan']);
        $extraOrderFields = $hasCatatanPesanan
            ? 'o.nama_pemesan, o.catatan,'
            : 'NULL AS nama_pemesan, NULL AS catatan,';

        $data = [
            'stats' => [
                'pesanan_aktif'        => 0,
                'nilai_aktif'          => 0.0,
                'pendapatan'           => 0.0,
                'pendapatan_hari_ini'  => 0.0,
                'produk_aktif'         => 0,
                'pesanan_selesai'      => 0,
            ],
            'orders'        => [],
            'top_products'  => [],
            'buyers'        => [],
            'latest_orderid'=> 0,
        ];

        /* ---------- Statistik ---------- */
        try {
            $sqlStats = "SELECT
                    (SELECT COUNT(DISTINCT o.orderid)
                       FROM orders o
                       JOIN order_items oi ON oi.orderid = o.orderid
                       JOIN products p ON p.productid = oi.productid
                      WHERE p.storeid = ? AND o.status IN ({$inStatus})) AS pesanan_aktif,
                    (SELECT COALESCE(SUM(oi.subtotal), 0)
                       FROM orders o
                       JOIN order_items oi ON oi.orderid = o.orderid
                       JOIN products p ON p.productid = oi.productid
                      WHERE p.storeid = ? AND o.status IN ({$inStatus})) AS nilai_aktif,
                    (SELECT COALESCE(SUM(oi.subtotal), 0)
                       FROM orders o
                       JOIN order_items oi ON oi.orderid = o.orderid
                       JOIN products p ON p.productid = oi.productid
                      WHERE p.storeid = ? AND o.status = 'selesai') AS pendapatan,
                    (SELECT COALESCE(SUM(oi.subtotal), 0)
                       FROM orders o
                       JOIN order_items oi ON oi.orderid = o.orderid
                       JOIN products p ON p.productid = oi.productid
                      WHERE p.storeid = ? AND o.status = 'selesai'
                        AND DATE(o.tanggal_pesanan) = CURDATE()) AS pendapatan_hari_ini,
                    (SELECT COUNT(*) FROM products WHERE storeid = ? AND status = 'aktif') AS produk_aktif,
                    (SELECT COUNT(DISTINCT o.orderid)
                       FROM orders o
                       JOIN order_items oi ON oi.orderid = o.orderid
                       JOIN products p ON p.productid = oi.productid
                      WHERE p.storeid = ? AND o.status = 'selesai') AS pesanan_selesai";
            $stmt = $conn->prepare($sqlStats);
            $stmt->execute(array_fill(0, 6, $storeid));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $data['stats'] = [
                    'pesanan_aktif'       => (int)($row['pesanan_aktif'] ?? 0),
                    'nilai_aktif'         => (float)($row['nilai_aktif'] ?? 0),
                    'pendapatan'          => (float)($row['pendapatan'] ?? 0),
                    'pendapatan_hari_ini' => (float)($row['pendapatan_hari_ini'] ?? 0),
                    'produk_aktif'        => (int)($row['produk_aktif'] ?? 0),
                    'pesanan_selesai'     => (int)($row['pesanan_selesai'] ?? 0),
                ];
            }
        } catch (Throwable $e) {
            /* Statistik gagal dimuat: biarkan nilai default. */
        }

        /* ---------- Pesanan aktif terbaru ---------- */
        try {
            $sqlPesanan = "SELECT o.orderid, o.nomor_pesanan, o.status, o.total_harga,
                                  o.tanggal_pesanan, {$slotExpr} AS slot_waktu,
                                  {$extraOrderFields}
                                  u.nama_lengkap AS nama_pembeli, u.username,
                                  x.total_item, x.subtotal_toko
                           FROM orders o
                           JOIN users u ON u.userid = o.userid
                           JOIN (
                               SELECT oi.orderid,
                                      SUM(oi.jumlah) AS total_item,
                                      SUM(oi.subtotal) AS subtotal_toko
                               FROM order_items oi
                               JOIN products p ON p.productid = oi.productid
                               WHERE p.storeid = ?
                               GROUP BY oi.orderid
                           ) x ON x.orderid = o.orderid
                           WHERE o.status IN ({$inStatus})
                           ORDER BY o.tanggal_pesanan DESC, o.orderid DESC
                           LIMIT {$limitPesanan}";
            $stmt = $conn->prepare($sqlPesanan);
            $stmt->execute([$storeid]);
            $data['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $data['orders'] = [];
        }

        /* ---------- Produk terlaris toko ini ---------- */
        try {
            $sqlProduk = "SELECT p.productid, p.nama_produk, p.foto_produk, p.harga,
                                 SUM(oi.jumlah) AS terjual,
                                 SUM(oi.subtotal) AS pendapatan
                          FROM products p
                          JOIN order_items oi ON oi.productid = p.productid
                          JOIN orders o ON o.orderid = oi.orderid
                          WHERE p.storeid = ? AND o.status <> 'dibatalkan'
                          GROUP BY p.productid, p.nama_produk, p.foto_produk, p.harga
                          ORDER BY terjual DESC, pendapatan DESC, p.productid DESC
                          LIMIT {$limitProduk}";
            $stmt = $conn->prepare($sqlProduk);
            $stmt->execute([$storeid]);
            $data['top_products'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $data['top_products'] = [];
        }

        /* ---------- Riwayat pembeli (unik, terbaru) ---------- */
        try {
            $sqlPembeli = "SELECT u.userid, u.nama_lengkap, u.username,
                                  MAX(o.tanggal_pesanan) AS terakhir_pesanan,
                                  COUNT(DISTINCT o.orderid) AS total_pesanan,
                                  SUM(oi.subtotal) AS total_belanja
                           FROM orders o
                           JOIN users u ON u.userid = o.userid
                           JOIN order_items oi ON oi.orderid = o.orderid
                           JOIN products p ON p.productid = oi.productid
                           WHERE p.storeid = ? AND o.status <> 'dibatalkan'
                           GROUP BY u.userid, u.nama_lengkap, u.username
                           ORDER BY terakhir_pesanan DESC, u.userid DESC
                           LIMIT {$limitPembeli}";
            $stmt = $conn->prepare($sqlPembeli);
            $stmt->execute([$storeid]);
            $data['buyers'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $data['buyers'] = [];
        }

        /* ---------- ID pesanan terbaru (untuk notifikasi) ---------- */
        try {
            $stmt = $conn->prepare("SELECT COALESCE(MAX(o.orderid), 0)
                                    FROM orders o
                                    JOIN order_items oi ON oi.orderid = o.orderid
                                    JOIN products p ON p.productid = oi.productid
                                    WHERE p.storeid = ?");
            $stmt->execute([$storeid]);
            $data['latest_orderid'] = (int)($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            $data['latest_orderid'] = 0;
        }

        return $data;
    }
}

if (!function_exists('dh_render_pesanan')) {
    /**
     * Render daftar pesanan aktif (dipakai server-side dan polling).
     */
    function dh_render_pesanan(array $orders): string
    {
        if (empty($orders)) {
            return '<div class="flex-1 bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-8 sm:p-10 flex flex-col items-center justify-center text-center shadow-sm min-h-[280px] transition-colors">'
                . '<div class="w-16 h-16 bg-gray-100 dark:bg-white/5 rounded-2xl flex items-center justify-center mb-4 text-gray-400 dark:text-white/30">'
                . '<svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>'
                . '</div>'
                . '<p class="font-extrabold text-gray-900 dark:text-white text-sm sm:text-base">Belum ada pesanan baru</p>'
                . '<p class="text-xs text-gray-500 dark:text-white/50 mt-1 max-w-xs">Pesanan dari pembeli akan otomatis muncul di sini saat masuk.</p>'
                . '</div>';
        }

        $html = '';
        foreach ($orders as $psn) {
            $orderid = (int)($psn['orderid'] ?? 0);
            $nomor = (string)($psn['nomor_pesanan'] ?? '');
            $status = (string)($psn['status'] ?? '');
            $namaPembeli = trim((string)($psn['nama_pembeli'] ?? ''));
            if ($namaPembeli === '') {
                $namaPembeli = 'Pembeli';
            }
            $slot = trim((string)($psn['slot_waktu'] ?? ''));
            $total = isset($psn['subtotal_toko']) ? $psn['subtotal_toko'] : ($psn['total_harga'] ?? 0);
            $badge = dh_status_badge_classes($status);
            $namaPemesan = trim((string)($psn['nama_pemesan'] ?? ''));
            $catatan = trim((string)($psn['catatan'] ?? ''));

            $html .= '<div class="dash-order bg-white dark:bg-[#1c1817] p-4 sm:p-5 rounded-2xl border border-gray-200 dark:border-white/10 shadow-sm flex flex-col sm:flex-row gap-4 sm:items-center justify-between hover:border-[#ffd700] dark:hover:border-[#ffd700]/60 transition-colors"'
                . ' data-orderid="' . $orderid . '" data-ordernomor="' . dh_e($nomor) . '">'
                . '<div>'
                . '<div class="flex items-center gap-2 mb-1 flex-wrap">'
                . '<span class="text-xs font-black text-gray-900 dark:text-white">#' . dh_e($nomor) . '</span>'
                . '<span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-md ' . dh_e($badge) . '">' . dh_e(dh_status_label($status)) . '</span>'
                . '</div>'
                . '<p class="text-xs text-gray-500 dark:text-white/50 font-medium mb-0.5">Pembeli: ' . dh_e($namaPembeli) . '</p>'
                . ($namaPemesan !== '' && strcasecmp($namaPemesan, $namaPembeli) !== 0
                    ? '<p class="text-xs text-gray-500 dark:text-white/50 font-medium mb-0.5">Pemesan: ' . dh_e($namaPemesan) . '</p>'
                    : '')
                . '<p class="text-xs text-gray-500 dark:text-white/50 font-medium mb-1.5">Ambil: ' . dh_e($slot !== '' ? $slot : 'Sesuai kesepakatan') . '</p>'
                . ($catatan !== ''
                    ? '<p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-lg px-2.5 py-1.5 mb-1.5">Catatan: ' . dh_e(dh_ringkas($catatan)) . '</p>'
                    : '')
                . '<p class="text-sm font-black text-[#800020] dark:text-[#ffd700]">' . dh_rupiah($total) . '</p>'
                . '</div>'
                . '<a href="detailpenjualan.php?id=' . $orderid . '" class="btn-lift btn-shine w-full sm:w-auto text-center bg-[#ffd700] text-[#800020] text-xs font-black px-5 py-2.5 rounded-xl hover:brightness-95 transition shadow-sm shrink-0">'
                . 'Lihat &amp; Siapkan'
                . '</a>'
                . '</div>';
        }

        return $html;
    }
}

if (!function_exists('dh_render_produk_terlaris')) {
    function dh_render_produk_terlaris(array $produk): string
    {
        if (empty($produk)) {
            return '<div class="flex-1 flex items-center justify-center py-8">'
                . '<p class="text-xs text-gray-500 dark:text-white/50 text-center">Belum ada produk yang terjual.<br>Produk terlaris akan muncul otomatis di sini.</p>'
                . '</div>';
        }

        $maks = 1;
        foreach ($produk as $p) {
            $maks = max($maks, (int)($p['terjual'] ?? 0));
        }

        $html = '<div class="divide-y divide-gray-100 dark:divide-white/5">';
        foreach (array_values($produk) as $i => $p) {
            $terjual = (int)($p['terjual'] ?? 0);
            $pendapatan = (float)($p['pendapatan'] ?? 0);
            $persen = max(4, (int)round(($terjual / $maks) * 100));
            $foto = trim((string)($p['foto_produk'] ?? ''));
            if ($foto === '') {
                $foto = 'https://via.placeholder.com/100?text=KANTIN7';
            }

            $rankClass = 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-white/70';
            if ($i === 0) {
                $rankClass = 'bg-[#ffd700] text-[#800020]';
            } elseif ($i === 1) {
                $rankClass = 'bg-gray-200 dark:bg-white/20 text-gray-700 dark:text-white';
            } elseif ($i === 2) {
                $rankClass = 'bg-orange-100 dark:bg-orange-500/15 text-orange-700 dark:text-orange-400';
            }

            $html .= '<div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">'
                . '<span class="w-7 h-7 shrink-0 rounded-lg flex items-center justify-center text-[11px] font-black ' . $rankClass . '">' . ($i + 1) . '</span>'
                . '<img src="' . dh_e($foto) . '" alt="' . dh_e($p['nama_produk'] ?? 'Produk') . '" class="w-11 h-11 shrink-0 rounded-xl object-cover bg-gray-100 dark:bg-white/10 border border-gray-200 dark:border-white/10" onerror="this.onerror=null;this.src=\'https://via.placeholder.com/100?text=KANTIN7\'">'
                . '<div class="flex-1 min-w-0">'
                . '<p class="text-xs font-extrabold text-gray-900 dark:text-white truncate">' . dh_e($p['nama_produk'] ?? 'Produk') . '</p>'
                . '<div class="flex items-center justify-between gap-2 mt-0.5 text-[11px]">'
                . '<span class="font-bold text-gray-500 dark:text-white/50">Terjual ' . $terjual . ' pcs</span>'
                . '<span class="font-extrabold text-[#800020] dark:text-[#ffd700]">' . dh_rupiah($pendapatan) . '</span>'
                . '</div>'
                . '<div class="mt-1.5 h-1.5 rounded-full bg-gray-100 dark:bg-white/10 overflow-hidden">'
                . '<div class="h-full rounded-full bg-[#ffd700]" style="width:' . $persen . '%"></div>'
                . '</div>'
                . '</div>'
                . '</div>';
        }
        $html .= '</div>';

        return $html;
    }
}

if (!function_exists('dh_render_pembeli')) {
    function dh_render_pembeli(array $pembeli): string
    {
        if (empty($pembeli)) {
            return '<div class="flex-1 flex items-center justify-center py-8">'
                . '<p class="text-xs text-gray-500 dark:text-white/50 text-center">Belum ada riwayat pembeli.<br>Setiap pembeli yang memesan akan tersimpan di sini.</p>'
                . '</div>';
        }

        $palet = ['#800020', '#b45309', '#047857', '#1d4ed8', '#7e22ce', '#0f766e'];
        $html = '<div class="divide-y divide-gray-100 dark:divide-white/5">';

        foreach (array_values($pembeli) as $b) {
            $nama = trim((string)($b['nama_lengkap'] ?? ''));
            if ($nama === '') {
                $nama = trim((string)($b['username'] ?? ''));
            }
            if ($nama === '') {
                $nama = 'Pembeli';
            }

            $inisial = function_exists('mb_substr') ? mb_substr($nama, 0, 1) : substr($nama, 0, 1);
            $inisial = strtoupper((string)$inisial);
            $warna = $palet[((int)($b['userid'] ?? 0)) % count($palet)];
            $username = trim((string)($b['username'] ?? ''));
            $totalPesanan = (int)($b['total_pesanan'] ?? 0);
            $totalBelanja = (float)($b['total_belanja'] ?? 0);
            $terakhir = dh_tanggal($b['terakhir_pesanan'] ?? null);

            $html .= '<div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">'
                . '<div class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center font-black text-sm text-white shadow-sm" style="background-color:' . dh_e($warna) . '">' . dh_e($inisial) . '</div>'
                . '<div class="flex-1 min-w-0">'
                . '<p class="text-xs font-extrabold text-gray-900 dark:text-white truncate">' . dh_e($nama) . '</p>'
                . '<p class="text-[11px] text-gray-500 dark:text-white/50 truncate">'
                . ($username !== '' ? dh_e($username) . ' &bull; ' : '') . $totalPesanan . ' pesanan'
                . '</p>'
                . '</div>'
                . '<div class="text-right shrink-0">'
                . '<p class="text-xs font-black text-[#800020] dark:text-[#ffd700]">' . dh_rupiah($totalBelanja) . '</p>'
                . '<p class="text-[10px] font-semibold text-gray-400 dark:text-white/40">Terakhir ' . dh_e($terakhir) . '</p>'
                . '</div>'
                . '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}
