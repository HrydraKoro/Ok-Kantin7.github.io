<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['userid'])) {
    header("Location: Login.php");
    exit;
}

$userid = (int)$_SESSION['userid'];
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// Ambil riwayat pesanan milik user ini dengan pagination.
try {
    $countStmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE userid = ?");
    $countStmt->execute([$userid]);
    $totalOrders = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalOrders / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $stmt = $conn->prepare("
        SELECT o.orderid, o.status, o.total_harga, o.tanggal_pesanan as tanggal,
               (SELECT p.nama_produk FROM order_items oi JOIN products p ON oi.productid = p.productid WHERE oi.orderid = o.orderid LIMIT 1) as produk_utama,
               (SELECT p.foto_produk FROM order_items oi JOIN products p ON oi.productid = p.productid WHERE oi.orderid = o.orderid LIMIT 1) as foto_utama,
               (SELECT SUM(oi.jumlah) FROM order_items oi WHERE oi.orderid = o.orderid) as total_qty,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.orderid = o.orderid) as total_jenis
        FROM orders o
        WHERE o.userid = ?
        ORDER BY o.orderid DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute([$userid]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Gagal memuat pesanan pembeli: ' . $e->getMessage());
    http_response_code(500);
    die('Gagal memuat pesanan. Silakan coba lagi nanti.');
}

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Fungsi warna badge status (Support Light & Dark Mode)
function badgeStatus($status) {
    $st = str_replace('_', ' ', strtolower($status));
    switch($st) {
        case 'menunggu_pembayaran':
        case 'menunggu pembayaran':
        case 'pending': return 'bg-yellow-100 text-yellow-800 border-yellow-300 dark:bg-yellow-900/30 dark:text-yellow-400 dark:border-yellow-700/50';
        case 'diproses': return 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-700/50';
        case 'siap diambil':
        case 'siap_diambil': return 'bg-green-100 text-green-800 border-green-400 font-bold dark:bg-green-900/30 dark:text-green-400 dark:border-green-700/50';
        case 'selesai': return 'bg-gray-100 text-gray-800 border-gray-300 dark:bg-white/10 dark:text-white/80 dark:border-white/20';
        case 'dibatalkan': return 'bg-red-100 text-red-800 border-red-300 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700/50';
        default: return 'bg-gray-100 text-gray-800 border-gray-300 dark:bg-white/10 dark:text-white/80 dark:border-white/20';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - OK-KANTIN7</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    
    <!-- Script Konfigurasi Tailwind untuk Dark Mode -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-[#f8fafc] dark:bg-[#121010] text-[#0f172a] dark:text-white min-h-screen transition-colors duration-300 pb-20">

    <!-- Header Navbar -->
    <header class="bg-[#800020] dark:bg-[#800020] px-6 py-4 shadow-md flex items-center justify-between sticky top-0 z-50 transition-colors">
        <div class="flex items-center gap-3 text-white">
            <a href="profile.php" data-back class="hover:text-[#ffd700] transition" aria-label="Kembali" title="Kembali">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-xl font-black tracking-tight">Pesanan Saya</h1>
        </div>
        <a href="Home.php" class="text-white hover:text-[#ffd700] transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </a>
    </header>

    <div class="max-w-3xl mx-auto px-4 pt-8 space-y-6">
        
        <p class="anim-fade-up text-sm text-gray-500 dark:text-white/50 font-bold mb-4">Riwayat Belanja Anda</p>

        <?php if (empty($orders)): ?>
            <div class="anim-pop bg-white dark:bg-[#1c1817] p-10 rounded-3xl border border-gray-200 dark:border-white/10 text-center shadow-sm">
                <div class="w-20 h-20 bg-gray-100 dark:bg-white/5 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400 dark:text-white/30">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                <h2 class="text-xl font-black text-gray-900 dark:text-white mb-2">Belum ada pesanan</h2>
                <p class="text-sm text-gray-500 dark:text-white/50 mb-6">Kamu belum pernah memesan makanan apa pun di kantin.</p>
                <a href="Home.php" class="inline-block bg-[#800020] text-white font-bold px-6 py-3 rounded-full hover:bg-[#4a0013] transition shadow-md">Mulai Belanja</a>
            </div>
        <?php else: ?>
            
            <!-- List Pesanan -->
            <div class="order-list space-y-4">
                <?php foreach ($orders as $o): 
                    $status_display = str_replace('_', ' ', strtolower($o['status']));
                    $foto = $o['foto_utama'] ?: 'https://via.placeholder.com/80';
                    $sisa_menu = (int)$o['total_jenis'] - 1;
                ?>
                    <!-- Kartu Pesanan, jika diklik langsung ke detailpenjualan.php?id=... -->
                    <a href="detailpenjualan.php?id=<?= $o['orderid'] ?>" class="dash-order block bg-white dark:bg-[#1c1817] p-5 rounded-3xl border border-gray-200 dark:border-white/10 shadow-sm hover:border-[#800020] dark:hover:border-red-500/50 hover:shadow-md transition-all group">
                        
                        <!-- Header Kartu -->
                        <div class="flex justify-between items-center mb-4 pb-4 border-b border-gray-100 dark:border-white/5">
                            <div>
                                <span class="text-xs font-bold text-gray-400 dark:text-white/40 uppercase tracking-wider">Order ID #<?= $o['orderid'] ?></span>
                                <p class="text-xs text-gray-500 dark:text-white/60 mt-0.5"><?= date('d M Y, H:i', strtotime($o['tanggal'])) ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full border text-[10px] sm:text-xs font-bold capitalize text-center <?= badgeStatus($o['status']) ?>">
                                <?= $status_display ?>
                            </span>
                        </div>

                        <!-- Info Produk Utama -->
                        <div class="flex items-center gap-4 mb-4">
                            <img loading="lazy" src="<?= e($foto) ?>" alt="Produk" class="w-16 h-16 object-cover rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-black">
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-900 dark:text-white text-sm sm:text-base group-hover:text-[#800020] dark:group-hover:text-red-400 transition"><?= e($o['produk_utama'] ?? 'Produk Dihapus') ?></h3>
                                <?php if ($sisa_menu > 0): ?>
                                    <p class="text-xs text-gray-500 dark:text-white/50 mt-1">+<?= $sisa_menu ?> menu lainnya</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Footer Kartu -->
                        <div class="flex justify-between items-end pt-3 border-t border-gray-100 dark:border-white/5">
                            <div>
                                <p class="text-[10px] text-gray-400 dark:text-white/40 font-bold uppercase mb-0.5">Total Belanja</p>
                                <p class="font-black text-[#800020] dark:text-red-400 text-lg"><?= rupiah($o['total_harga']) ?></p>
                            </div>
                            
                            <!-- Tombol Dinamis berdasarkan status -->
                            <?php if (in_array($status_display, ['menunggu pembayaran', 'pending'])): ?>
                                <button class="bg-[#ffd700] text-[#800020] dark:text-black font-extrabold px-5 py-2 rounded-xl text-xs hover:bg-yellow-400 transition">Bayar Sekarang</button>
                            <?php elseif (in_array($status_display, ['diproses', 'siap diambil', 'siap_diambil'])): ?>
                                <button class="bg-[#800020] text-white font-bold px-5 py-2 rounded-xl text-xs hover:bg-[#4a0013] transition">Lihat Kode</button>
                            <?php else: ?>
                                <button class="border border-gray-300 dark:border-white/20 text-gray-700 dark:text-white/80 font-bold px-5 py-2 rounded-xl text-xs hover:bg-gray-50 dark:hover:bg-white/5 transition">Detail Pesanan</button>
                            <?php endif; ?>
                        </div>

                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="flex items-center justify-center gap-2 pt-2" aria-label="Navigasi halaman pesanan">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 rounded-xl bg-white dark:bg-[#1c1817] border border-gray-200 dark:border-white/10 text-xs font-bold hover:border-[#800020] transition">Sebelumnya</a>
                    <?php endif; ?>
                    <span class="px-3 py-2 text-xs font-bold text-gray-500 dark:text-white/60">Halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 rounded-xl bg-white dark:bg-[#1c1817] border border-gray-200 dark:border-white/10 text-xs font-bold hover:border-[#800020] transition">Berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>

</body>
</html>