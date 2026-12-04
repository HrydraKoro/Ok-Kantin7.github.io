<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/produk_terlaris.php';

// --- Data untuk landing (semua dari database) ---
$statProduk = 0; $statToko = 0; $statKat = 0;
$kats = []; $unggulan = [];

try {
    $q = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status = 'aktif'");
    if ($q && ($r = $q->fetch())) $statProduk = (int)$r['c'];
    $q = $conn->query("SELECT COUNT(*) AS c FROM stores");
    if ($q && ($r = $q->fetch())) $statToko = (int)$r['c'];
    $q = $conn->query("SELECT COUNT(*) AS c FROM categories");
    if ($q && ($r = $q->fetch())) $statKat = (int)$r['c'];

    // Kategori diurutkan dari yang paling banyak terjual, bukan sekadar jumlah menu.
    $qk = $conn->query("SELECT c.categoryid, c.nama_kategori,
                               COUNT(DISTINCT p.productid) AS jml,
                               COALESCE(SUM(CASE WHEN o.status <> 'dibatalkan' THEN oi.jumlah ELSE 0 END), 0) AS terjual
                        FROM categories c
                        LEFT JOIN products p ON p.categoryid = c.categoryid AND p.status = 'aktif'
                        LEFT JOIN order_items oi ON oi.productid = p.productid
                        LEFT JOIN orders o ON o.orderid = oi.orderid
                        GROUP BY c.categoryid, c.nama_kategori
                        ORDER BY terjual DESC, jml DESC, c.nama_kategori
                        LIMIT 6");
    if ($qk) while ($r = $qk->fetch()) $kats[] = $r;
    // "Lainnya" selalu di ujung
    usort($kats, function ($a, $b) {
        $la = (($a['nama_kategori'] ?? '') === 'Lainnya') ? 1 : 0;
        $lb = (($b['nama_kategori'] ?? '') === 'Lainnya') ? 1 : 0;
        return $la <=> $lb;
    });

    $qp = $conn->prepare("SELECT p.productid, p.nama_produk, p.deskripsi, p.harga, p.foto_produk,
                                 c.nama_kategori, s.nama_toko,
                                 " . sql_jumlah_terjual('p') . " AS terjual
                          FROM products p
                          LEFT JOIN categories c ON c.categoryid = p.categoryid
                          LEFT JOIN stores s ON s.storeid = p.storeid
                          WHERE p.status = 'aktif'
                          ORDER BY terjual DESC, p.productid DESC
                          LIMIT 8");
    if ($qp) {
        $qp->execute();
        while ($r = $qp->fetch()) $unggulan[] = $r;
    }
} catch (PDOException $e) { /* biarkan array kosong */ }

$isLogin = isset($_SESSION['userid']) && $_SESSION['userid'] !== '';
$namaNav = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? '';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

// Disesuaikan hanya untuk Makanan dan Minuman
function ikonKat($nama) {
    $m = [
        'Makanan' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'Minuman' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>',
        'Lainnya' => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
    ];
    // Default pakai ikon Lainnya jika bukan Makanan/Minuman
    $isi = $m[$nama] ?? $m['Lainnya'];
    return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $isi . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OK-KANTIN7 — Jajan Tanpa Antre</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <script src="kembali.js?v=1" defer></script>
    <style>
        body { font-family: "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif; background-color: #FDFBF7; }
        html { scroll-behavior: smooth; }
        h1, h2 { letter-spacing: -.5px; }
        .hero-bg {
            background-color: #4a0013;
            background-image:
                radial-gradient(circle at 85% 15%, rgba(255,215,0,.22) 0, transparent 42%),
                radial-gradient(circle at 8% 90%, rgba(255,215,0,.12) 0, transparent 36%),
                radial-gradient(rgba(255,215,0,.16) 1.5px, transparent 1.6px),
                linear-gradient(135deg, #a3121f 0%, #800020 45%, #4a0013 100%);
            background-size: auto, auto, 22px 22px, auto;
        }
        .hero-pattern { /* pola digabung ke .hero-bg biar gradient tidak tertimpa */ }
        .blob { position: absolute; border-radius: 50%; border: 2px solid rgba(255,255,255,.18); pointer-events: none; }
        @keyframes layang { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        .layang { animation: layang 5s ease-in-out infinite; }
        .layang-lambat { animation: layang 7s ease-in-out infinite; }
        .clamp2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .et-card { background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.06); border: 1px solid #f1f5f9; text-decoration: none; color: inherit; display: block; transition: transform .15s, box-shadow .15s; }
        .et-card:hover { transform: translateY(-4px); box-shadow: 0 14px 30px rgba(128,0,32,.14); }
        .et-badge { position: absolute; top: 14px; left: 14px; display: inline-flex; align-items: center; gap: 6px; background: #ffd700; color: #800020; font-size: 11px; font-weight: 800; letter-spacing: .5px; padding: 6px 12px; border-radius: 999px; }
        .eyebrow { display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 2.5px; text-transform: uppercase; color: #b98a00; background: rgba(255,215,0,.18); border: 1px solid rgba(201,164,0,.35); padding: 6px 14px; border-radius: 999px; }
        .kat-card { background: #fff; border-radius: 20px; border: 1px solid rgba(201,164,0,.35); padding: 20px 12px; text-align: center; text-decoration: none; transition: transform .15s, box-shadow .15s; display: block; }
        .kat-card:hover { transform: translateY(-4px); box-shadow: 0 14px 28px rgba(128,0,32,.12); }
        .kat-ikon { width: 58px; height: 58px; margin: 0 auto 10px; border-radius: 50%; background: linear-gradient(135deg, #fff6d6, #ffe98a); border: 2px solid rgba(201,164,0,.4); display: flex; align-items: center; justify-content: center; }
        .langkah-nomor { width: 52px; height: 52px; border-radius: 18px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 20px; background: linear-gradient(135deg, #a3121f, #4a0013); box-shadow: 0 8px 18px rgba(128,0,32,.3); }
        .fitur-ikon { width: 52px; height: 52px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,215,0,.16); border: 1px solid rgba(255,215,0,.45); }
        /* Brand navbar: jangan pecah 2 baris di HP */
        .brand-nav { white-space: nowrap; }
        @media (max-width: 480px) {
            .brand-nav { font-size: 19px !important; gap: 6px !important; }
            .brand-nav .site-logo { width: 34px !important; height: 34px !important; }
        }
        @media (max-width: 360px) {
            .brand-nav { font-size: 17px !important; }
            .brand-nav .site-logo { width: 30px !important; height: 30px !important; }
        }
        /* Label pill jangan pecah baris */
        .eyebrow { white-space: nowrap; }
    </style>
</head>
<body class="text-black" style="background-color:#FDFBF7;">

    <!-- NAVBAR -->
    <header class="sticky top-0 z-50 shadow-lg" style="background-color:rgba(128,0,32,.96);backdrop-filter:blur(8px);">
        <div class="max-w-[1200px] mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="landing.php" class="brand-nav text-2xl font-bold flex items-center gap-2" style="color:#ffd700;"><?= site_logo_img() ?>OK-KANTIN7</a>
            <nav class="hidden md:flex items-center gap-6 text-white text-sm font-medium">
                <a href="Home.php" class="hover:text-[#ffd700] transition">Beranda</a>
                <a href="#kategori" class="hover:text-[#ffd700] transition">Kategori Menu</a>
                <a href="#etalase" class="hover:text-[#ffd700] transition">Etalase</a>
                <a href="#cara" class="hover:text-[#ffd700] transition">Cara Pesan</a>
                <a href="bantuan.php" class="hover:text-[#ffd700] transition">Bantuan</a>
            </nav>
            <div class="flex items-center gap-2.5">
                <?php if ($isLogin): ?>
                    <a href="profile.php" class="flex items-center gap-2 text-white text-sm font-semibold hover:text-[#ffd700] transition">
                        <span class="w-8 h-8 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-extrabold text-sm"><?= $e(strtoupper(substr($namaNav, 0, 1))) ?></span>
                        <span class="hidden sm:block"><?= $e($namaNav) ?></span>
                    </a>
                <?php else: ?>
                    <a href="Login.php" class="text-white text-sm font-semibold hover:text-[#ffd700] transition">Masuk</a>
                    <a href="Register.php" class="text-sm font-bold px-4 py-2 rounded-full transition hover:opacity-90" style="background-color:#ffd700;color:#800020;">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- HERO -->
    <section class="hero-bg hero-pattern relative overflow-hidden">
        <span class="blob layang" style="width:150px;height:150px;top:40px;right:8%;"></span>
        <span class="blob layang-lambat" style="width:70px;height:70px;bottom:60px;left:4%;"></span>
        <svg class="layang-lambat" width="340" height="340" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;right:-60px;bottom:-70px;pointer-events:none;"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
        <div class="max-w-[1200px] mx-auto px-4 py-14 md:py-20 grid grid-cols-1 md:grid-cols-2 gap-10 items-center relative">
            <div>
                <span class="inline-block text-xs font-bold px-3 py-1.5 rounded-full mb-4" style="background:rgba(255,215,0,.15);color:#ffd700;border:1px solid rgba(255,215,0,.4);">KANTIN SEKOLAH &bull; PRAKTIS &bull; CEPAT</span>
                <h1 class="text-white text-4xl md:text-5xl font-extrabold leading-tight">Jajan Enak,<br>Tinggal <span style="color:#ffd700;">Ambil Saja.</span></h1>
                <p class="text-white/75 mt-4 leading-relaxed max-w-md">Pesan makanan dan minuman dari kelas, lalu ambil pesananmu langsung di kantin saat istirahat tanpa perlu capek mengantre panjang.</p>
                <div class="flex flex-wrap gap-3 mt-7">
                    <a href="Home.php" class="lux-btn-gold font-bold">Mulai Jajan &rarr;</a>
                    <a href="mulai_jualan.php" class="lux-btn font-bold">Buka Stan</a>
                </div>
                <div class="flex gap-8 mt-9 text-white">
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statProduk ?></p><p class="text-xs text-white/70">Menu Kantin</p></div>
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statToko ?></p><p class="text-xs text-white/70">Stan Terdaftar</p></div>
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statKat ?></p><p class="text-xs text-white/70">Kategori</p></div>
                </div>
            </div>
            <div class="hidden md:grid grid-cols-2 gap-4 relative">
                <?php $hero = array_slice($unggulan, 0, 4); ?>
                <?php if (empty($hero)): ?>
                    <div class="col-span-2 bg-white/10 border border-white/20 rounded-3xl p-8 text-center text-white/70 text-sm">Menu akan tampil di sini setelah stan meng-upload produk jualan mereka.</div>
                <?php else: foreach ($hero as $i => $h): ?>
                    <div class="bg-white rounded-3xl overflow-hidden shadow-2xl <?= $i % 2 === 1 ? 'mt-8' : '' ?> <?= $i === 0 ? 'layang' : '' ?>">
                        <img loading="lazy" src="<?= $e($h['foto_produk'] ?: 'https://via.placeholder.com/300x220?text=OK-KANTIN7') ?>" class="w-full h-40 object-cover" alt="<?= $e($h['nama_produk']) ?>">
                        <div class="p-3">
                            <p class="text-xs font-bold truncate"><?= $e($h['nama_produk']) ?></p>
                            <div class="flex items-center justify-between mt-1">
                                <p class="text-sm font-extrabold" style="color:#800020;"><?= rupiah($h['harga']) ?></p>
                                <span style="color:#e5a400;font-size:12px;letter-spacing:1px;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                            </div>
                            <?php if ((int)($h['terjual'] ?? 0) > 0): ?>
                                <p class="text-[10px] font-bold mt-1" style="color:#b98a00;">Terjual <?= (int)$h['terjual'] ?>x</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
                <?php if (!empty($hero)): ?>
                <div class="layang-lambat" style="position:absolute;top:-18px;right:10px;background:#ffd700;color:#800020;font-weight:800;font-size:13px;padding:9px 16px;border-radius:999px;box-shadow:0 10px 24px rgba(0,0,0,.35);">Siap Diambil!</div>
                <?php endif; ?>
            </div>
        </div>
        <svg viewBox="0 0 1440 70" style="display:block;width:100%;margin-bottom:-1px;" preserveAspectRatio="none"><path d="M0,40 C360,80 1080,0 1440,40 L1440,70 L0,70 Z" fill="#FDFBF7"/></svg>
    </section>

    <!-- STRIP KEUNGGULAN -->
    <div style="background:linear-gradient(90deg,#4a0013,#800020,#4a0013);">
        <div class="max-w-[1200px] mx-auto px-4 py-3.5 flex flex-wrap justify-center gap-x-10 gap-y-2 text-sm font-bold text-white">
            <span><span style="color:#ffd700;">&#10003;</span> 100% Transaksi Aman</span>
            <span><span style="color:#ffd700;">&#10003;</span> Ambil Tanpa Antre</span>
            <span><span style="color:#ffd700;">&#10003;</span> Makanan Selalu Fresh</span>
        </div>
    </div>

    <!-- KATEGORI -->
    <section id="kategori" class="max-w-[1200px] mx-auto px-4 pt-12">
        <div class="rounded-3xl p-6 md:p-8" style="background:linear-gradient(180deg,#FFF6DC,#FDFBF7);border:1px solid rgba(201,164,0,.3);">
            <span class="eyebrow">Kategori Kantin</span>
            <h2 class="text-2xl font-extrabold text-black mt-2">Mau jajan apa hari ini?</h2>
            <p class="text-sm text-black/50 mt-1 mb-5">Pilih menu makanan atau minuman kesukaanmu</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                <?php if (empty($kats)): ?>
                    <p class="text-sm text-black/40 col-span-full">Belum ada kategori.</p>
                <?php else: foreach ($kats as $k): ?>
                    <a href="Home.php?kat=<?= urlencode($k['nama_kategori']) ?>" class="kat-card" style="color:#800020;">
                        <span class="kat-ikon"><?= ikonKat($k['nama_kategori']) ?></span>
                        <p class="font-bold text-sm"><?= $e($k['nama_kategori']) ?></p>
                        <p class="text-xs text-black/40 mt-1"><?= (int)$k['jml'] ?> menu</p>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </section>

    <!-- ETALASE -->
    <section id="etalase" class="max-w-[1200px] mx-auto px-4 pt-12">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-4 mb-5">
            <div>
                <span class="eyebrow">Etalase Kantin</span>
                <h2 class="text-2xl font-extrabold text-black mt-2">Jajanan favorit minggu ini</h2>
                <p class="text-sm text-black/50 mt-1">Langsung dari stan sekolah, fresh setiap hari</p>
            </div>
            <a href="Home.php" class="text-sm font-bold hover:underline self-start shrink-0 px-4 py-2 rounded-full" style="color:#800020;background:rgba(255,215,0,.25);">Lihat Semua Menu &rarr;</a>
        </div>
        <?php if (empty($unggulan)): ?>
            <div class="bg-white rounded-3xl border border-black/10 p-8 text-center text-sm text-black/50">
                Belum ada menu. Yuk jadi yang pertama <a href="upload.php" class="font-bold" style="color:#800020;">upload produk</a>!
            </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($unggulan as $p): ?>
                <a href="detailproduk.php?id=<?= (int)$p['productid'] ?>" class="et-card">
                    <div class="relative">
                        <img loading="lazy" src="<?= $e($p['foto_produk'] ?: 'https://via.placeholder.com/300x220?text=OK-KANTIN7') ?>" class="w-full h-44 object-cover" alt="<?= $e($p['nama_produk']) ?>">
                        <span class="et-badge"><?= strtoupper($e($p['nama_kategori'] ?? '-')) ?></span>
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] text-black/40">Stan: <?= $e($p['nama_toko'] ?? '-') ?></p>
                        <p class="font-bold text-sm mt-0.5 truncate"><?= $e($p['nama_produk']) ?></p>
                        <p class="text-xs text-black/50 clamp2 mt-1"><?= $e($p['deskripsi'] !== '' ? $p['deskripsi'] : 'Klik untuk lihat detail.') ?></p>
                        <?php if ((int)($p['terjual'] ?? 0) > 0): ?>
                            <p class="text-[11px] font-bold mt-1" style="color:#b98a00;">Terjual <?= (int)$p['terjual'] ?>x</p>
                        <?php endif; ?>
                        <div class="flex items-center justify-between mt-2">
                            <p class="font-extrabold" style="color:#800020;"><?= rupiah($p['harga']) ?></p>
                            <span class="text-xs font-bold px-3 py-1.5 rounded-full text-white" style="background-color:#800020;">Pesan</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- KENAPA BELANJA DI SINI -->
    <section class="max-w-[1200px] mx-auto px-4 pt-12">
        <div class="text-center mb-6">
            <span class="eyebrow">Kenapa OK-KANTIN7?</span>
            <h2 class="text-2xl font-extrabold text-black mt-2">Istirahat santai, jajan tenang</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="fitur-ikon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg></span>
                <p class="font-bold mt-3">Kantin Terverifikasi</p>
                <p class="text-sm text-black/50 mt-1">Semua stan milik siswa & pengurus kantin sekolah sendiri. Jelas bersih dan higienis.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="fitur-ikon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
                <p class="font-bold mt-3">Pesan & Ambil Cepat</p>
                <p class="text-sm text-black/50 mt-1">Pesanan disiapkan oleh stan, kamu cukup datang dan ambil tanpa repot mengantre.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="fitur-ikon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg></span>
                <p class="font-bold mt-3">Bisa Chat Penjual</p>
                <p class="text-sm text-black/50 mt-1">Tanya stok, minta ekstra pedas, atau atur jam ambil langsung via fitur chat.</p>
            </div>
        </div>
    </section>

    <!-- CARA BELANJA -->
    <section id="cara" class="max-w-[1200px] mx-auto px-4 pt-12">
        <div class="text-center">
            <span class="eyebrow">Mudah Banget</span>
            <h2 class="text-2xl font-extrabold text-black mt-2">Pesan jajan semudah 1-2-3</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-6">
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="langkah-nomor">1</span>
                <p class="font-bold mt-3">Pilih Menu</p>
                <p class="text-sm text-black/50 mt-1">Jelajahi <a href="Home.php" class="font-bold" style="color:#800020;">etalase kantin</a> dan cari jajan favoritmu.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="langkah-nomor">2</span>
                <p class="font-bold mt-3">Bayar Pesanan</p>
                <p class="text-sm text-black/50 mt-1">Selesaikan pembayaran secara online dari bangku kelasmu.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center hover:-translate-y-1 transition" style="box-shadow:0 2px 12px rgba(0,0,0,.05);">
                <span class="langkah-nomor">3</span>
                <p class="font-bold mt-3">Ambil Sendiri</p>
                <p class="text-sm text-black/50 mt-1">Datang ke stan saat jam istirahat, tunjukkan bukti, dan ambil pesananmu.</p>
            </div>
        </div>
    </section>

    <!-- CTA JUALAN -->
    <section class="max-w-[1200px] mx-auto px-4 py-12">
        <div class="hero-bg hero-pattern rounded-3xl p-8 md:p-12 text-center text-white relative overflow-hidden">
            <span class="blob" style="width:110px;height:110px;top:-30px;left:6%;"></span>
            <span class="blob" style="width:60px;height:60px;bottom:-15px;right:10%;"></span>
            <h2 class="text-2xl md:text-3xl font-extrabold relative">Ingin jualan di kantin? <span style="color:#ffd700;">Buka stan onlinemu.</span></h2>
            <p class="text-white/70 text-sm mt-2 relative">Daftarkan tokomu gratis, pasang menu andalan, dan mulai terima pesanan dari teman sekolah.</p>
            <a href="mulai_jualan.php" class="lux-btn-gold mt-6 inline-flex font-bold relative">Buka Stan Sekarang &rarr;</a>
        </div>
    </section>

    <!-- FOOTER -->
    <footer style="background-color:#4a0013;" class="text-white/80">
        <div class="max-w-[1200px] mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8">
            <div>
                <p class="text-2xl font-bold flex items-center gap-2" style="color:#ffd700;"><?= site_logo_img() ?>OK-KANTIN7</p>
                <p class="text-sm text-white/60 mt-2">Aplikasi pemesanan jajanan dan minuman kantin sekolah tanpa perlu antre panjang.</p>
            </div>
            <div>
                <p class="text-sm font-bold uppercase tracking-wider mb-3" style="color:#ffd700;">Jelajah</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="Home.php" class="hover:text-[#ffd700]">Beranda</a></li>
                    <li><a href="Home.php#menu" class="hover:text-[#ffd700]">Kategori</a></li>
                    <li><a href="#etalase" class="hover:text-[#ffd700]">Etalase Kantin</a></li>
                    <li><a href="profile.php" class="hover:text-[#ffd700]">Akun Saya</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold uppercase tracking-wider mb-3" style="color:#ffd700;">Bantuan</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="bantuan.php" class="hover:text-[#ffd700]">Pusat Bantuan</a></li>
                    <li><a href="chat.php" class="hover:text-[#ffd700]">Chat Stan Kantin</a></li>
                    <li><a href="About.php" class="hover:text-[#ffd700]">Tentang Kami</a></li>
                    <li><a href="dokumentasi.php" class="hover:text-[#ffd700]">Dokumentasi</a></li>
                    <li><a href="Login.php" class="hover:text-[#ffd700]">Masuk</a></li>
                    <li><a href="Register.php" class="hover:text-[#ffd700]">Daftar</a></li>
                    <li><a href="mulai_jualan.php" class="hover:text-[#ffd700]">Mulai Jualan</a></li>
                </ul>
            </div>
        </div>
        <div style="background-color:#2b000b;">
            <p class="max-w-[1200px] mx-auto px-4 py-4 text-xs text-white/50 text-center">&copy; <?= date('Y') ?> OK-KANTIN7. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>

</body>
</html>