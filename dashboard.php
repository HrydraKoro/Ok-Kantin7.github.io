<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/csrf.php';

// Pastikan user sudah login
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}

$userid = (int)$_SESSION['userid'];
$namaUser = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Pengguna';

// 1. Cek Toko (Apakah user punya toko?)
$store = null;
try {
    $stmt = $conn->prepare("SELECT storeid, nama_toko FROM stores WHERE userid = ? LIMIT 1");
    $stmt->execute([$userid]);
    $store = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Jika belum punya toko, arahkan ke halaman pembuatan toko/upload pertama
if (!$store) {
    header("Location: upload.php");
    exit;
}
$storeid = (int)$store['storeid'];

// 2. Ambil Statistik & Data Realtime Toko
require_once __DIR__ . '/dashboard_helper.php';

$stat_pesanan = 0;
$stat_nilai_aktif = 0;
$stat_pendapatan = 0;
$stat_pendapatan_hari_ini = 0;
$stat_produk = 0;
$stat_pesanan_selesai = 0;
$pesanan_masuk = [];
$produk_terlaris = [];
$pembeli_terbaru = [];
$latest_orderid = 0;

try {
    $dash = dh_data_dashboard($conn, $storeid, 4, 5, 6);
    $stat_pesanan = (int)$dash['stats']['pesanan_aktif'];
    $stat_nilai_aktif = (float)$dash['stats']['nilai_aktif'];
    $stat_pendapatan = (float)$dash['stats']['pendapatan'];
    $stat_pendapatan_hari_ini = (float)$dash['stats']['pendapatan_hari_ini'];
    $stat_produk = (int)$dash['stats']['produk_aktif'];
    $stat_pesanan_selesai = (int)$dash['stats']['pesanan_selesai'];
    $pesanan_masuk = $dash['orders'];
    $produk_terlaris = $dash['top_products'];
    $pembeli_terbaru = $dash['buyers'];
    $latest_orderid = (int)$dash['latest_orderid'];
} catch (Throwable $e) {}

// 3. Ambil Daftar Produk Saya (Maksimal 6 untuk tampilan minimalis)
$produk_saya = [];
try {
    $qProduk = $conn->query("SELECT p.productid, p.nama_produk, p.harga, p.stok, p.foto_produk, c.nama_kategori FROM products p LEFT JOIN categories c ON p.categoryid = c.categoryid WHERE p.storeid = $storeid ORDER BY p.productid DESC LIMIT 6");
    if ($qProduk) $produk_saya = $qProduk->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$inisial = strtoupper(substr($namaUser, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penjual - OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        @keyframes dashOrderBaru {
            0% { box-shadow: 0 0 0 0 rgba(255, 215, 0, .65); }
            70% { box-shadow: 0 0 0 8px rgba(255, 215, 0, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 215, 0, 0); }
        }
        .order-baru {
            border-color: #ffd700 !important;
            animation: dashOrderBaru 1.8s ease-out 2;
        }
        @media (prefers-reduced-motion: reduce) {
            .order-baru { animation: none; }
        }
        @supports (padding-bottom: env(safe-area-inset-bottom)) {
            .pb-safe { padding-bottom: calc(0.5rem + env(safe-area-inset-bottom)); }
        }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-[#f8fafc] dark:bg-[#121010] text-gray-900 dark:text-white min-h-screen pb-24 lg:pb-12 transition-colors duration-300">

    <!-- Top Navbar -->
    <header class="bg-white/95 dark:bg-[#1c1817]/95 backdrop-blur-md border-b border-gray-200 dark:border-white/10 px-4 sm:px-6 py-3.5 sticky top-0 z-50 shadow-sm transition-colors duration-300">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <!-- Tombol kembali -->
                <a href="Home.php" data-back aria-label="Kembali" title="Kembali" class="w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-xl bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 text-gray-700 dark:text-white flex items-center justify-center transition-colors">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                </a>
                <div class="w-9 h-9 sm:w-10 sm:h-10 bg-[#800020] text-white rounded-xl flex items-center justify-center shrink-0 shadow-sm">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold text-[#800020] dark:text-[#ffd700] leading-tight truncate max-w-[150px] sm:max-w-xs"><?= e($store['nama_toko']) ?></h1>
                    <p class="text-[11px] font-semibold text-gray-500 dark:text-white/50">Mode Penjual</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <!-- Tombol aktifkan notifikasi push -->
                <button type="button" data-push-toggle aria-pressed="false" title="Aktifkan notifikasi" aria-label="Aktifkan notifikasi" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 text-gray-700 dark:text-white flex items-center justify-center transition-colors">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </button>
                <!-- Toggle mode gelap (sinkron dengan Home) -->
                <button id="themeToggle" aria-label="Ubah mode terang/gelap" title="Ganti Tema" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 text-gray-700 dark:text-white flex items-center justify-center transition-colors">
                    <svg id="themeIconMoon" class="hidden" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg id="themeIconSun" class="hidden" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>
                <a href="profile.php" class="hidden sm:inline-flex items-center bg-gray-100 dark:bg-white/10 hover:bg-gray-200 dark:hover:bg-white/20 text-gray-700 dark:text-white text-xs font-bold px-4 h-10 rounded-xl transition-colors whitespace-nowrap">
                    Ganti ke Pembeli
                </a>
                <a href="profile.php" class="sm:hidden inline-flex items-center bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-white text-[11px] font-bold px-3 h-9 rounded-xl transition-colors whitespace-nowrap">
                    Pembeli
                </a>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-black text-sm border-2 border-white dark:border-[#1c1817] shadow-sm shrink-0">
                    <?= $inisial ?>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 sm:pt-8 space-y-8">

        <!-- Banner aktivasi notifikasi (tampil jika belum aktif di perangkat ini) -->
        <div data-push-banner class="hidden bg-[#ffd700]/15 border border-[#ffd700]/70 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="flex items-start gap-3 flex-1 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-[#800020] text-[#ffd700] flex items-center justify-center shrink-0">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-[#800020] dark:text-[#ffd700]">Aktifkan notifikasi pesanan</p>
                    <p class="text-xs text-gray-600 dark:text-white/60 mt-0.5">Dapatkan pemberitahuan langsung di HP dan laptop saat ada pembeli masuk.</p>
                </div>
            </div>
            <button type="button" data-push-toggle aria-pressed="false" class="shrink-0 bg-[#800020] text-[#ffd700] text-xs font-black px-4 py-2.5 rounded-xl hover:opacity-90 transition">
                <span data-push-label>Aktifkan notifikasi</span>
            </button>
        </div>

        <!-- BAGIAN 1: METRIK UTAMA (Kartu Ringkasan Seragam) -->
        <section class="dashboard-metrics grid grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            
            <!-- Kartu Pesanan Aktif -->
            <div class="card-lift bg-gradient-to-br from-[#800020] to-[#b01e3b] rounded-3xl p-5 sm:p-6 shadow-md text-white relative overflow-hidden flex flex-col justify-between min-h-[148px]">
                <svg class="absolute -bottom-4 -right-4 w-24 h-24 text-white/10 pointer-events-none" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                <div class="relative z-10">
                    <p class="text-[11px] font-bold text-white/80 uppercase tracking-wider mb-1.5">Pesanan Perlu Diproses</p>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight"><span id="livePesananAktif" data-count="<?= (int)$stat_pesanan ?>"><?= $stat_pesanan ?></span></h2>
                </div>
                <p class="relative z-10 mt-4 text-[11px] font-semibold text-red-100/90">Nilai aktif <span id="liveNilaiAktif" class="font-black text-white"><?= rupiah($stat_nilai_aktif) ?></span></p>
            </div>

            <!-- Kartu Pendapatan -->
            <div class="card-lift bg-white dark:bg-[#1c1817] rounded-3xl p-5 sm:p-6 border border-gray-200 dark:border-white/10 shadow-sm flex flex-col justify-between min-h-[148px] transition-colors">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 dark:text-white/50 uppercase tracking-wider mb-1.5">Total Pendapatan</p>
                    <h2 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight truncate"><span id="livePendapatan"><?= rupiah($stat_pendapatan) ?></span></h2>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-bold text-green-600 dark:text-green-400">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 20V4M5 11l7-7 7 7"/></svg>
                    <span>Hari ini <span id="livePendapatanHariIni">+<?= rupiah($stat_pendapatan_hari_ini) ?></span></span>
                    <span class="text-gray-300 dark:text-white/20">&bull;</span>
                    <span id="livePesananSelesai" class="text-gray-500 dark:text-white/50"><?= (int)$stat_pesanan_selesai ?> pesanan selesai</span>
                </div>
            </div>

            <!-- Kartu Total Produk (Tampil juga di Mobile) -->
            <div class="card-lift col-span-2 lg:col-span-1 bg-white dark:bg-[#1c1817] rounded-3xl p-5 sm:p-6 border border-gray-200 dark:border-white/10 shadow-sm flex flex-col justify-between min-h-[148px] transition-colors">
                <div>
                    <p class="text-[11px] font-bold text-gray-500 dark:text-white/50 uppercase tracking-wider mb-1.5">Menu Aktif</p>
                    <h2 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                        <span id="liveProdukAktif" data-count="<?= (int)$stat_produk ?>"><?= $stat_produk ?></span> <span class="text-sm font-bold text-gray-400 dark:text-white/40">Produk</span>
                    </h2>
                </div>
                <div class="mt-4">
                    <a href="upload.php" class="inline-flex items-center gap-1 text-xs font-bold text-[#800020] dark:text-[#ffd700] hover:underline">
                        + Tambah Menu Baru
                    </a>
                </div>
            </div>
        </section>

        <!-- BAGIAN 2 & 3: PESANAN MASUK & ETALASE TOKO (Tinggi Kolom Seimbang) -->
        <section class="reveal grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">
            
            <!-- Kolom Kiri: Pesanan Masuk Terbaru -->
            <div class="lg:col-span-2 flex flex-col gap-4">
                <div class="flex items-center justify-between h-9 gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white truncate">Pesanan Masuk</h3>
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-500/10 px-2 py-1 rounded-full shrink-0" title="Diperbarui otomatis">
                            <span id="liveDot" class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                            <span id="liveText">Live</span>
                        </span>
                    </div>
                    <a href="pesanan_saya.php" class="text-xs font-bold text-[#800020] dark:text-[#ffd700] bg-red-50 dark:bg-red-500/10 px-3.5 py-1.5 rounded-xl hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors shrink-0">
                        Lihat Semua
                    </a>
                </div>

                <div class="flex-1 space-y-3" id="pesananMasukList">
                    <?= dh_render_pesanan($pesanan_masuk) ?>
                </div>
            </div>

            <!-- Kolom Kanan: Manajemen Produk Cepat -->
            <div class="flex flex-col gap-4">
                <div class="flex items-center justify-between h-9">
                    <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">Etalase Toko</h3>
                    <a href="upload.php" class="btn-lift text-xs font-bold bg-gray-900 dark:bg-[#ffd700] text-white dark:text-[#800020] px-3.5 py-1.5 rounded-xl hover:opacity-90 transition">
                        + Upload
                    </a>
                </div>

                <div class="flex-1 bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-4 shadow-sm flex flex-col justify-between transition-colors">
                    <?php if (empty($produk_saya)): ?>
                        <div class="flex-1 flex items-center justify-center py-8">
                            <p class="text-xs text-gray-500 dark:text-white/50 text-center">Toko kamu masih kosong.</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-100 dark:divide-white/5">
                            <?php foreach ($produk_saya as $pr): ?>
                                <div class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0 group">
                                    <img loading="lazy" src="<?= e($pr['foto_produk'] ?: 'https://via.placeholder.com/100?text=KANTIN7') ?>" alt="<?= e($pr['nama_produk']) ?>" class="w-12 h-12 shrink-0 rounded-xl object-cover bg-gray-100 dark:bg-white/10 border border-gray-200 dark:border-white/10">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-extrabold text-gray-900 dark:text-white truncate"><?= e($pr['nama_produk']) ?></p>
                                        <div class="flex items-center gap-1.5 mt-1 text-[11px]">
                                            <span class="font-semibold text-gray-500 dark:text-white/50">Stok: <?= (int)$pr['stok'] ?></span>
                                            <span class="text-gray-300 dark:text-white/20">•</span>
                                            <span class="font-extrabold text-[#800020] dark:text-[#ffd700]"><?= rupiah($pr['harga']) ?></span>
                                        </div>
                                    </div>
                                    <a href="edit_produk.php?id=<?= (int)$pr['productid'] ?>" title="Edit Produk" aria-label="Edit <?= e($pr['nama_produk']) ?>" class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-white/70 flex items-center justify-center hover:bg-[#ffd700] hover:text-[#800020] dark:hover:bg-[#ffd700] dark:hover:text-[#800020] transition-colors shrink-0">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </section>

        <!-- BAGIAN 4: PRODUK TERLARIS & RIWAYAT PEMBELI -->
        <section class="reveal grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
            <!-- Produk paling banyak dipesan -->
            <div class="bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-5 sm:p-6 shadow-sm transition-colors">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">Produk Terlaris</h3>
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-white/50 mt-0.5">Paling banyak dipesan pembeli</p>
                    </div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#800020] dark:text-[#ffd700] bg-red-50 dark:bg-red-500/10 px-2.5 py-1 rounded-lg shrink-0">Top 5</span>
                </div>
                <div id="produkTerlarisList"><?= dh_render_produk_terlaris($produk_terlaris) ?></div>
            </div>

            <!-- Riwayat pembeli tersimpan -->
            <div class="bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-5 sm:p-6 shadow-sm transition-colors">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-gray-900 dark:text-white">Riwayat Pembeli</h3>
                        <p class="text-[11px] font-semibold text-gray-500 dark:text-white/50 mt-0.5">Pembeli terbaru yang memesan dari tokomu</p>
                    </div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#800020] dark:text-[#ffd700] bg-red-50 dark:bg-red-500/10 px-2.5 py-1 rounded-lg shrink-0">Tersimpan</span>
                </div>
                <div id="pembeliTerbaruList"><?= dh_render_pembeli($pembeli_terbaru) ?></div>
            </div>
        </section>
    </main>

    <!-- BOTTOM NAVIGATION BAR (Khusus Mobile) -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/95 dark:bg-[#1c1817]/95 backdrop-blur-md border-t border-gray-200 dark:border-white/10 flex justify-around items-center pb-safe pt-2 px-2 z-50 shadow-[0_-4px_12px_rgba(0,0,0,0.06)] transition-colors duration-300">
        <!-- Tab Dashboard Toko (Aktif) -->
        <a href="dashboard.php" class="flex flex-col items-center justify-center w-full py-1.5 text-[#800020] dark:text-[#ffd700] transition">
            <div class="mb-1">
                <svg width="22" height="22" fill="currentColor" stroke="none" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
            </div>
            <span class="text-[10px] font-bold">Dashboard</span>
        </a>
        
        <!-- Tab Tambah Produk -->
        <a href="upload.php" class="flex flex-col items-center justify-center w-full py-1.5 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition">
            <div class="mb-1">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3" ry="3"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            </div>
            <span class="text-[10px] font-bold">Upload</span>
        </a>
        
        <!-- Tab Profil Pembeli -->
        <a href="profile.php" class="flex flex-col items-center justify-center w-full py-1.5 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition">
            <div class="mb-1">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <span class="text-[10px] font-bold">Akun Pembeli</span>
        </a>
    </nav>

    <!-- TOAST PESANAN BARU (Muncul otomatis saat polling menemukan pesanan baru) -->
    <div id="newOrderToast" class="fixed top-20 left-1/2 -translate-x-1/2 z-[80] w-[calc(100%-2rem)] max-w-md hidden" role="status" aria-live="polite" aria-atomic="true">
        <div class="bg-[#800020] text-white rounded-2xl shadow-2xl border border-[#ffd700]/40 p-4 flex items-start gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-[#ffd700] text-[#800020] flex items-center justify-center shadow-sm">
                <svg width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold">Pesanan baru masuk!</p>
                <p id="newOrderToastText" class="text-[11px] text-white/75 mt-0.5">Ada pesanan yang menunggu diproses.</p>
                <a id="newOrderToastLink" href="detailpenjualan.php" class="inline-flex items-center gap-1 mt-2 bg-[#ffd700] text-[#800020] text-[11px] font-black px-3 py-1.5 rounded-lg hover:brightness-95 transition">
                    Buka pesanan &rarr;
                </a>
            </div>
            <button type="button" id="newOrderToastClose" aria-label="Tutup notifikasi" class="w-7 h-7 shrink-0 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <script>
        // Polling near-realtime: statistik, pesanan, produk terlaris, riwayat pembeli.
        (function () {
            'use strict';

            const endpoint = 'dashboard_live.php';
            // Polling lebih jarang saat tab tidak terlihat dan mundur otomatis
            // ketika server/network sedang bermasalah.
            const intervalMs = 15000;
            const hiddenIntervalMs = 60000;
            const ordersList = document.getElementById('pesananMasukList');
            const topList = document.getElementById('produkTerlarisList');
            const buyerList = document.getElementById('pembeliTerbaruList');
            const liveText = document.getElementById('liveText');
            const liveDot = document.getElementById('liveDot');
            const toast = document.getElementById('newOrderToast');
            const toastText = document.getElementById('newOrderToastText');
            const toastLink = document.getElementById('newOrderToastLink');
            const toastClose = document.getElementById('newOrderToastClose');
            const originalTitle = document.title;

            let latestOrderId = <?= (int)$latest_orderid ?>;
            let timer = null;
            let loading = false;
            let toastTimer = null;
            let retryDelay = 0;

            function rupiah(n) {
                return 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
            }

            function setText(id, value) {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            }

            function hideToast() {
                if (toast) toast.classList.add('hidden');
            }

            function showToast(baru) {
                if (!toast || !baru.length) return;
                baru.sort(function (a, b) { return b.id - a.id; });
                const pertama = baru[0];

                if (toastText) {
                    toastText.textContent = baru.length === 1
                        ? '#' + pertama.nomor + ' baru saja masuk.'
                        : baru.length + ' pesanan baru menunggu diproses.';
                }
                if (toastLink) toastLink.href = 'detailpenjualan.php?id=' + pertama.id;

                toast.classList.remove('hidden');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(hideToast, 12000);

                if (document.hidden) {
                    document.title = '(' + baru.length + ') Pesanan baru - Dashboard';
                }
            }

            function tandaiPesananBaru() {
                if (!ordersList) return [];
                const baru = [];
                ordersList.querySelectorAll('[data-orderid]').forEach(function (el) {
                    const id = Number(el.getAttribute('data-orderid')) || 0;
                    if (id > latestOrderId) {
                        el.classList.add('order-baru');
                        setTimeout(function () { el.classList.remove('order-baru'); }, 12000);
                        baru.push({ id: id, nomor: el.getAttribute('data-ordernomor') || '' });
                    }
                });
                return baru;
            }

            function setLive(ok) {
                if (liveText) liveText.textContent = ok ? 'Live' : 'Menyambung...';
                if (liveDot) {
                    liveDot.classList.toggle('bg-green-500', ok);
                    liveDot.classList.toggle('animate-pulse', ok);
                    liveDot.classList.toggle('bg-gray-400', !ok);
                }
            }

            async function refresh() {
                if (loading || document.hidden) {
                    schedule();
                    return;
                }

                loading = true;
                try {
                    const res = await fetch(endpoint, {
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);

                    const data = await res.json();
                    if (!data || !data.ok) throw new Error((data && data.message) || 'Gagal memperbarui data');

                    if (data.html) {
                        if (ordersList && typeof data.html.orders === 'string') ordersList.innerHTML = data.html.orders;
                        if (topList && typeof data.html.top_products === 'string') topList.innerHTML = data.html.top_products;
                        if (buyerList && typeof data.html.buyers === 'string') buyerList.innerHTML = data.html.buyers;
                    }

                    const stats = data.stats || {};
                    setText('livePesananAktif', String(stats.pesanan_aktif ?? 0));
                    setText('liveNilaiAktif', rupiah(stats.nilai_aktif));
                    setText('livePendapatan', rupiah(stats.pendapatan));
                    setText('livePendapatanHariIni', '+' + rupiah(stats.pendapatan_hari_ini));
                    setText('livePesananSelesai', String(stats.pesanan_selesai ?? 0) + ' pesanan selesai');
                    setText('liveProdukAktif', String(stats.produk_aktif ?? 0));

                    const baru = tandaiPesananBaru();
                    latestOrderId = Math.max(latestOrderId, Number(data.latest_orderid) || 0);
                    if (baru.length) showToast(baru);

                    retryDelay = 0;
                    setLive(true);
                } catch (err) {
                    retryDelay = retryDelay ? Math.min(retryDelay * 2, 60000) : 10000;
                    setLive(false);
                } finally {
                    loading = false;
                    schedule();
                }
            }

            function schedule() {
                clearTimeout(timer);
                const base = document.hidden ? hiddenIntervalMs : intervalMs;
                timer = setTimeout(refresh, retryDelay || base);
            }

            if (toastClose) toastClose.addEventListener('click', hideToast);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    document.title = originalTitle;
                    clearTimeout(timer);
                    refresh();
                }
            });
            window.addEventListener('online', function () {
                clearTimeout(timer);
                refresh();
            });
            window.addEventListener('offline', function () {
                setLive(false);
            });

            setTimeout(refresh, 1500);
        })();
    </script>
    <script src="push_client.js?v=1" defer></script>

</body>
</html>