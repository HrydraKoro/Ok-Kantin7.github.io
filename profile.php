<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/theme.php';

// Pastikan user sudah login
if (!isset($_SESSION['userid'])) {
    header("Location: Login.php");
    exit;
}

$userid = (int)$_SESSION['userid'];

// Ambil data user dari database
$user = null;
try {
    $stmtUser = $conn->prepare("SELECT * FROM users WHERE userid = ? LIMIT 1");
    $stmtUser->execute([$userid]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if (!$user) {
    session_destroy();
    header("Location: Login.php");
    exit;
}

$userRole = strtolower((string)($user['role'] ?? ''));
$isAdmin = $userRole === 'admin';

// Ambil data toko jika user penjual
$store = null;
try {
    $stmtStore = $conn->prepare("SELECT * FROM stores WHERE userid = ? LIMIT 1");
    $stmtStore->execute([$userid]);
    $store = $stmtStore->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Statistik User
$pesanan_aktif = 0;
$total_pesanan = 0;
try {
    $q1 = $conn->prepare("SELECT COUNT(*) FROM orders WHERE userid = ? AND status IN ('menunggu_pembayaran','diproses','siap_diambil')");
    $q1->execute([$userid]);
    $pesanan_aktif = (int)$q1->fetchColumn();

    $q2 = $conn->prepare("SELECT COUNT(*) FROM orders WHERE userid = ?");
    $q2->execute([$userid]);
    $total_pesanan = (int)$q2->fetchColumn();
} catch (PDOException $e) {}

// Cari Order ID Terbaru untuk tombol Notifikasi / Pesanan Saya
$jml_notif = 0;

// Cek dari Pembeli
$q_notif_beli = $conn->query("SELECT orderid FROM orders WHERE userid = $userid AND status = 'menunggu_pembayaran' ORDER BY orderid DESC LIMIT 1");
if ($q_notif_beli && $rowNotif = $q_notif_beli->fetch(PDO::FETCH_ASSOC)) {
    $jml_notif++;
}

// Cek dari Penjual
if ($store) {
    $store_id = (int)$store['storeid'];
    $q_notif_jual = $conn->query("
        SELECT DISTINCT o.orderid 
        FROM orders o
        JOIN order_items oi ON o.orderid = oi.orderid
        JOIN products p ON oi.productid = p.productid
        WHERE p.storeid = $store_id AND o.status IN ('menunggu_pembayaran', 'diproses')
        ORDER BY o.orderid DESC
    ");
    
    if ($q_notif_jual) {
        $orders_jual = $q_notif_jual->fetchAll(PDO::FETCH_ASSOC);
        $total_jual = count($orders_jual);
        if ($total_jual > 0) {
            $jml_notif += $total_jual;
        }
    }
}

// Semua link pesanan diarahkan ke halaman pesanan_saya.php
$notif_link = "pesanan_saya.php";

// Ambil 2 Produk Rekomendasi secara dinamis
$rekomendasi = [];
try {
    $q_rek = $conn->query("
        SELECT p.*, c.nama_kategori, s.nama_toko 
        FROM products p 
        LEFT JOIN categories c ON p.categoryid = c.categoryid 
        LEFT JOIN stores s ON p.storeid = s.storeid 
        WHERE p.status = 'aktif' 
        ORDER BY p.productid DESC 
        LIMIT 2
    ");
    if ($q_rek) {
        $rekomendasi = $q_rek->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $rekomendasi = [];
}

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$initial = strtoupper(substr($user['nama_lengkap'] ?? 'C', 0, 1));
$created_at = isset($user['tanggal_daftar']) && $user['tanggal_daftar'] ? date('d M Y', strtotime($user['tanggal_daftar'])) : date('d M Y');

$link_lihat_toko = !empty($store['nama_toko']) ? "Home.php?cari=" . urlencode($store['nama_toko']) . "#menu" : "Home.php#menu";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    
    <?php ok_theme_script(); ?>

    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .icon-center { display: flex; align-items: center; justify-content: center; }
        
        /* Menyembunyikan scrollbar tapi tetap bisa di-scroll (berguna untuk layar kecil) */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-[#f8fafc] dark:bg-[#121010] text-[#0f172a] dark:text-white pb-24 lg:pb-10 transition-colors duration-300">

    <!-- Top Navbar Banner -->
    <header class="bg-[#800020] dark:bg-[#800020] px-4 sm:px-6 py-4 flex items-center justify-between shadow-md transition-colors duration-300 sticky top-0 z-50">
        <div class="flex items-center gap-3 min-w-0">
            <a href="Home.php" class="flex items-center gap-2 text-base sm:text-2xl font-black text-white tracking-tight min-w-0">
                <?= site_logo_img() ?>
                <span class="truncate">OK-KANTIN7</span>
            </a>
        </div>
        <div class="flex items-center gap-2 sm:gap-4 shrink-0">
            <a href="chat.php" class="icon-pop text-white hover:text-[#ffd700] icon-center">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </a>
            <a href="<?= $notif_link ?>" class="icon-pop text-white hover:text-[#ffd700] icon-center relative">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if ($jml_notif > 0): ?>
                    <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#ffd700] text-[#800020] font-black text-[10px] flex items-center justify-center border-2 border-[#800020] dark:border-[#800020]"><?= $jml_notif ?></span>
                <?php endif; ?>
            </a>
            <?php if (!$isAdmin): ?>
            <a href="mulai_jualan.php" class="bg-[#ffd700] text-[#800020] dark:text-black font-extrabold px-2.5 py-1.5 sm:px-4 sm:py-2 rounded-xl text-[10px] sm:text-sm hover:bg-yellow-400 transition">
                Jualan
            </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 sm:pt-8">
        
        <a href="Home.php" data-back class="inline-flex items-center gap-1 text-sm font-bold mb-4 text-[#800020] dark:text-[#ffd700] hover:underline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>

        <!-- Header Banner Profil -->
        <div class="profile-hero bg-white dark:bg-[#1c1817] rounded-2xl sm:rounded-3xl border border-gray-200 dark:border-white/10 overflow-hidden mb-6 sm:mb-8 shadow-sm transition-colors duration-300">
            <!-- Banner dekoratif -->
            <div class="relative h-24 sm:h-36 bg-gradient-to-r from-[#800020] via-[#9c1230] to-[#b01e3b] dark:from-red-700 dark:via-red-600 dark:to-amber-600 overflow-hidden transition-colors">
                <div class="absolute -right-8 -top-16 w-44 h-44 rounded-full bg-[#ffd700]/25 blur-2xl"></div>
                <div class="absolute right-14 -bottom-20 w-40 h-40 rounded-full border-[10px] border-white/10"></div>
                <div class="absolute left-1/3 -bottom-14 w-24 h-24 rounded-full bg-white/5"></div>
                <svg class="absolute left-4 bottom-3 w-16 h-16 sm:w-20 sm:h-20 text-white/10" fill="currentColor" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>

                <span class="absolute top-3 right-3 sm:top-4 sm:right-4 inline-flex items-center gap-1.5 bg-white/15 backdrop-blur-sm border border-white/25 text-white text-[9px] sm:text-[10px] font-bold px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-full">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <?= ($store && ($store['status_verifikasi'] ?? '') === 'disetujui') ? 'Penjual Terverifikasi' : 'Akun OK-KANTIN7' ?>
                </span>
            </div>

            <!-- Info profil -->
            <div class="relative z-10 px-4 sm:px-6 pb-5 sm:pb-6">
                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 sm:gap-5 lg:gap-6">
                    <div class="flex items-end gap-3 sm:gap-4 min-w-0 flex-1">
                        <!-- Avatar (hanya avatar yang menimpa banner, nama tetap di bawah banner) -->
                        <div class="avatar-ring w-20 h-20 sm:w-28 sm:h-28 shrink-0 -mt-10 sm:-mt-14 rounded-full bg-gradient-to-br from-[#ffd700] to-amber-500 p-[3px] shadow-lg">
                            <div class="w-full h-full rounded-full bg-white dark:bg-[#1c1817] p-1 sm:p-1.5">
                                <div class="w-full h-full rounded-full bg-gray-100 dark:bg-[#121010] text-[#800020] dark:text-[#ffd700] text-2xl sm:text-4xl font-black icon-center border border-gray-200 dark:border-white/10 transition-colors">
                                    <?= $initial ?>
                                </div>
                            </div>
                        </div>

                        <div class="pb-1 min-w-0 flex-1">
                            <h1 class="text-base sm:text-2xl font-black text-gray-900 dark:text-white leading-tight break-words"><?= e($user['nama_lengkap']) ?></h1>
                            <p class="text-[11px] sm:text-xs text-gray-500 dark:text-white/50 mt-1 flex items-start gap-1.5 min-w-0">
                                <svg class="shrink-0 mt-[1px]" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                <span class="break-all"><?= e($user['email']) ?></span>
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 mt-2">
                                <span class="bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-white text-[9px] sm:text-[10px] font-black px-2 py-0.5 rounded-md uppercase tracking-wide"><?= e($user['role'] ?? 'PEMBELI') ?></span>
                                <span class="bg-[#ffd700]/15 dark:bg-[#ffd700]/10 text-[#7a5a00] dark:text-[#ffd700] text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-md">Member sejak <?= $created_at ?></span>
                                <?php if ($store && ($store['status_verifikasi'] ?? '') === 'disetujui'): ?>
                                    <span class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-[9px] sm:text-[10px] font-bold px-2 py-0.5 rounded-md">Toko Aktif</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol aksi: turun ke bawah pada layar kecil agar tidak menabrak nama -->
                    <div class="flex gap-2.5 w-full lg:w-auto shrink-0">
                        <a href="editprofile.php" class="btn-lift btn-shine bg-[#800020] dark:bg-[#800020] text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:opacity-90 dark:hover:bg-red-700 transition icon-center flex-1 lg:flex-none shadow-sm">Edit Profil</a>
                        <?php if (!$isAdmin): ?>
                        <a href="<?= $link_lihat_toko ?>" class="btn-lift border border-gray-300 dark:border-white/20 text-gray-700 dark:text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-gray-50 dark:hover:bg-white/5 transition icon-center flex-1 lg:flex-none shadow-sm">Lihat Toko</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Body Main Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 sm:gap-8">
            
            <!-- Left Navigation Sidebar (Disembunyikan di Mobile) -->
            <div class="hidden lg:block lg:col-span-1">
                <div class="bg-white dark:bg-[#1c1817] rounded-3xl p-5 border border-gray-200 dark:border-white/10 shadow-sm space-y-1 transition-colors duration-300 sticky top-24">
                    <p class="text-[10px] font-bold text-gray-400 dark:text-white/40 uppercase tracking-wider mb-3 px-3">Menu Navigasi</p>

                    <?php if ($isAdmin): ?>
                    <a href="admin.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-[#800020] hover:bg-[#600018] text-[#ffd700] font-extrabold text-sm transition shadow-sm">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </div>
                        Panel Admin
                    </a>
                    <?php endif; ?>

                    <a href="profile.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-[#ffd700] text-[#800020] dark:text-black font-extrabold text-sm transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        Akun Saya
                    </a>

                    <?php if (!$isAdmin): ?>
                    <a href="<?= $notif_link ?>" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-gray-600 dark:text-white/80 hover:bg-gray-50 dark:hover:bg-white/5 hover:text-gray-900 dark:hover:text-white text-sm font-bold transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        </div>
                        Pesanan Saya
                    </a>

                    <a href="favorit.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-gray-600 dark:text-white/80 hover:bg-gray-50 dark:hover:bg-white/5 hover:text-gray-900 dark:hover:text-white text-sm font-bold transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                        </div>
                        Favorit Saya
                    </a>

                    <a href="editprofile.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-gray-600 dark:text-white/80 hover:bg-gray-50 dark:hover:bg-white/5 hover:text-gray-900 dark:hover:text-white text-sm font-bold transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </div>
                        Pengaturan
                    </a>

                    <a href="bantuan.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-gray-600 dark:text-white/80 hover:bg-gray-50 dark:hover:bg-white/5 hover:text-gray-900 dark:hover:text-white text-sm font-bold transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </div>
                        Bantuan
                    </a>
                    <?php endif; ?>

                    <hr class="border-gray-200 dark:border-white/10 my-3">

                    <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 text-sm font-bold transition">
                        <div class="w-5 h-5 icon-center shrink-0">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        </div>
                        Keluar
                    </a>
                </div>
            </div>

            <!-- Right Content -->
            <div class="lg:col-span-3 space-y-6 sm:space-y-8">
                
                <!-- Stat Cards -->
                <?php if (!$isAdmin): ?>
                <div class="profile-stats grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                    <a href="<?= $notif_link ?>" class="bg-white dark:bg-[#1c1817] p-3 sm:p-4 rounded-2xl border border-gray-200 dark:border-white/10 shadow-sm flex items-center gap-3 transition-colors hover:border-[#800020] dark:hover:border-red-500/50">
                        <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-500/10 text-[#800020] dark:text-red-400 icon-center shrink-0">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        </div>
                        <div>
                            <p class="text-lg sm:text-xl font-black text-gray-900 dark:text-white leading-none mb-0.5"><?= $pesanan_aktif ?></p>
                            <p class="text-[10px] text-gray-500 dark:text-white/50 font-bold">Diproses</p>
                        </div>
                    </a>

                    <a href="<?= $notif_link ?>" class="bg-white dark:bg-[#1c1817] p-3 sm:p-4 rounded-2xl border border-gray-200 dark:border-white/10 shadow-sm flex items-center gap-3 transition-colors hover:border-blue-500">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 icon-center shrink-0">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </div>
                        <div>
                            <p class="text-lg sm:text-xl font-black text-gray-900 dark:text-white leading-none mb-0.5"><?= $total_pesanan ?></p>
                            <p class="text-[10px] text-gray-500 dark:text-white/50 font-bold">Semua Pesanan</p>
                        </div>
                    </a>

                    <!-- Tombol Edit & Toko dipindah ke sini saat di Mobile -->
                    <a href="editprofile.php" class="bg-white dark:bg-[#1c1817] p-3 sm:p-4 rounded-2xl border border-gray-200 dark:border-white/10 shadow-sm flex items-center gap-3 transition-colors hover:border-gray-400 sm:hidden">
                        <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-white icon-center shrink-0">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-black text-gray-900 dark:text-white leading-tight">Edit<br>Profil</p>
                        </div>
                    </a>

                    <?php if (!$isAdmin): ?>
                    <a href="<?= $link_lihat_toko ?>" class="bg-white dark:bg-[#1c1817] p-3 sm:p-4 rounded-2xl border border-gray-200 dark:border-white/10 shadow-sm flex items-center gap-3 transition-colors hover:border-amber-400 sm:hidden">
                        <div class="w-10 h-10 rounded-xl bg-yellow-100 dark:bg-amber-500/10 text-yellow-600 dark:text-amber-400 icon-center shrink-0">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-black text-gray-900 dark:text-white leading-tight">Kunjungi<br>Toko</p>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Informasi Akun -->
                <div class="reveal card-lift bg-white dark:bg-[#1c1817] rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-gray-200 dark:border-white/10 shadow-sm transition-colors">
                    <p class="text-[10px] sm:text-xs font-bold text-gray-400 dark:text-white/50 uppercase tracking-wider mb-4">Informasi Akun</p>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-white/5">
                            <span class="text-xs text-gray-500 dark:text-white/60">Nama Lengkap</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white"><?= e($user['nama_lengkap']) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-white/5">
                            <span class="text-xs text-gray-500 dark:text-white/60">Nomor HP</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white"><?= e($user['no_hp'] ?? '-') ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-white/5">
                            <span class="text-xs text-gray-500 dark:text-white/60">Alamat Email</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white truncate max-w-[150px] sm:max-w-[200px] text-right"><?= e($user['email']) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-white/5">
                            <span class="text-xs text-gray-500 dark:text-white/60">Tipe Akun</span>
                            <span class="text-sm font-bold text-[#800020] dark:text-red-400 uppercase"><?= e($user['role'] ?? 'PEMBELI') ?></span>
                        </div>
                    </div>
                </div>

                <?php if (!$isAdmin): ?>
                <!-- Toko Saya Box -->
                <div class="reveal bg-gradient-to-br from-[#ffd700] to-amber-500 rounded-2xl sm:rounded-3xl p-5 sm:p-6 shadow-md relative overflow-hidden">
                    <!-- Ornamen Dekoratif -->
                    <svg class="absolute top-0 right-0 w-32 h-32 text-white/20 transform translate-x-8 -translate-y-8" fill="currentColor" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    
                    <div class="relative z-10">
                        <p class="text-[10px] sm:text-xs font-bold text-black/60 uppercase tracking-wider mb-2">Manajemen Toko</p>
                        <h3 class="font-black text-gray-900 text-xl sm:text-2xl mb-1"><?= e($store['nama_toko'] ?? 'Toko Belum Aktif') ?></h3>
                        <p class="text-xs text-black/70 mb-5 max-w-xs">Kelola produk, cek pesanan masuk, dan pantau penghasilan toko Anda.</p>
                        
                        <a href="dashboard.php" class="btn-lift inline-flex items-center gap-2 bg-gray-900 text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-black transition shadow-sm">
                            Buka Dashboard Penjual
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Pengaturan & Fitur (Compact Menu for Mobile) -->
                <div class="bg-white dark:bg-[#1c1817] rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-gray-200 dark:border-white/10 shadow-sm transition-colors">
                    <p class="text-[10px] sm:text-xs font-bold text-gray-400 dark:text-white/50 uppercase tracking-wider mb-4">Fitur Tambahan</p>
                    
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        <?php if ($isAdmin): ?>
                        <a href="admin.php" class="col-span-2 sm:col-span-1 flex flex-col items-center justify-center p-3 rounded-xl bg-[#800020] hover:bg-[#600018] transition text-center gap-2 border border-[#ffd700]/40">
                            <div class="text-[#ffd700]"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                            <span class="text-[10px] font-bold text-[#ffd700]">Panel Admin</span>
                        </a>
                        <?php endif; ?>

                        <a href="keamanan.php" class="flex flex-col items-center justify-center p-3 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-gray-100 dark:hover:bg-white/10 transition text-center gap-2 border border-transparent dark:border-white/5">
                            <div class="text-gray-600 dark:text-white/80"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
                            <span class="text-[10px] font-bold text-gray-700 dark:text-white">Keamanan</span>
                        </a>

                        <?php if (!$isAdmin): ?>
                        <a href="bantuan.php" class="flex flex-col items-center justify-center p-3 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-gray-100 dark:hover:bg-white/10 transition text-center gap-2 border border-transparent dark:border-white/5">
                            <div class="text-gray-600 dark:text-white/80"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
                            <span class="text-[10px] font-bold text-gray-700 dark:text-white">Pusat Bantuan</span>
                        </a>
                        
                        <a href="pesanan_saya.php" class="flex flex-col items-center justify-center p-3 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-gray-100 dark:hover:bg-white/10 transition text-center gap-2 border border-transparent dark:border-white/5">
                            <div class="text-gray-600 dark:text-white/80"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg></div>
                            <span class="text-[10px] font-bold text-gray-700 dark:text-white">Riwayat</span>
                        </a>
                        <?php endif; ?>

                        <a href="logout.php" class="flex flex-col items-center justify-center p-3 rounded-xl bg-red-50 dark:bg-red-500/10 hover:bg-red-100 dark:hover:bg-red-500/20 transition text-center gap-2 border border-transparent dark:border-red-500/10 sm:hidden">
                            <div class="text-red-600 dark:text-red-400"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
                            <span class="text-[10px] font-bold text-red-600 dark:text-red-400">Keluar Akun</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- BOTTOM NAVIGATION BAR (Khusus Mobile) -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-[#1c1817] border-t border-gray-200 dark:border-white/10 flex justify-around items-center pb-safe pt-2 px-2 z-50 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
        <a href="Home.php" class="flex flex-col items-center justify-center w-full py-2 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition group">
            <div class="mb-1 transition-transform group-hover:-translate-y-1">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            </div>
            <span class="text-[10px] font-bold">Home</span>
        </a>
        
        <?php if (!$isAdmin): ?>
        <a href="<?= $notif_link ?>" class="flex flex-col items-center justify-center w-full py-2 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition group relative">
            <div class="mb-1 transition-transform group-hover:-translate-y-1 relative">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                <?php if ($pesanan_aktif > 0): ?>
                    <span class="absolute -top-1 -right-2 w-4 h-4 rounded-full bg-red-500 text-white font-black text-[9px] flex items-center justify-center border-2 border-white dark:border-[#1c1817]"><?= $pesanan_aktif ?></span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] font-bold">Pesanan</span>
        </a>
        
        <a href="mulaiberjalan.php" class="flex flex-col items-center justify-center w-full py-2 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition group">
            <div class="mb-1 transition-transform group-hover:-translate-y-1">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
            </div>
            <span class="text-[10px] font-bold">Keranjang</span>
        </a>
        <?php else: ?>
        <a href="admin.php" class="flex flex-col items-center justify-center w-full py-2 text-gray-500 dark:text-white/60 hover:text-[#800020] dark:hover:text-[#ffd700] transition group">
            <div class="mb-1 transition-transform group-hover:-translate-y-1">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <span class="text-[10px] font-bold">Admin</span>
        </a>
        <?php endif; ?>
        
        <!-- Tab Aktif (Profil) -->
        <a href="profile.php" class="flex flex-col items-center justify-center w-full py-2 text-[#800020] dark:text-[#ffd700] transition group">
            <div class="mb-1 transition-transform -translate-y-1">
                <svg width="24" height="24" fill="currentColor" stroke="none" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <span class="text-[10px] font-bold">Profil</span>
        </a>
    </nav>
    
    <!-- Area padding khusus perangkat iOS yang memiliki notch/home indicator di bawah -->
    <style>
        @supports (padding-bottom: env(safe-area-inset-bottom)) {
            .pb-safe { padding-bottom: calc(0.5rem + env(safe-area-inset-bottom)); }
        }
    </style>

</body>
</html>