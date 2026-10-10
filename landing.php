<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// --- Data untuk landing (semua dari database) ---
$statProduk = 0; $statToko = 0; $statKat = 0;
$kats = []; $unggulan = [];

try {
    $q = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status = 'aktif'");
    if ($q) { $r = $q->fetch(PDO::FETCH_ASSOC); $statProduk = $r ? (int)$r['c'] : 0; }

    $q = $conn->query("SELECT COUNT(*) AS c FROM stores");
    if ($q) { $r = $q->fetch(PDO::FETCH_ASSOC); $statToko = $r ? (int)$r['c'] : 0; }

    $q = $conn->query("SELECT COUNT(*) AS c FROM categories");
    if ($q) { $r = $q->fetch(PDO::FETCH_ASSOC); $statKat = $r ? (int)$r['c'] : 0; }

    $qk = $conn->query("SELECT c.categoryid, c.nama_kategori, COUNT(p.productid) AS jml FROM categories c LEFT JOIN products p ON p.categoryid = c.categoryid AND p.status = 'aktif' GROUP BY c.categoryid ORDER BY jml DESC LIMIT 6");
    if ($qk) while ($r = $qk->fetch(PDO::FETCH_ASSOC)) $kats[] = $r;

    $qp = $conn->prepare("SELECT p.productid, p.nama_produk, p.deskripsi, p.harga, p.foto_produk, c.nama_kategori, s.nama_toko
                          FROM products p
                          LEFT JOIN categories c ON c.categoryid = p.categoryid
                          LEFT JOIN stores s ON s.storeid = p.storeid
                          WHERE p.status = 'aktif' ORDER BY p.productid DESC LIMIT 8");
    if ($qp) {
        $qp->execute();
        while ($r = $qp->fetch(PDO::FETCH_ASSOC)) $unggulan[] = $r;
    }
} catch (PDOException $e) {
    // Abaikan error (biarkan array kosong jika tabel belum ada)
}

$isLogin = isset($_SESSION['userid']) && $_SESSION['userid'] !== '';
$namaNav = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? '';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skajumart — Belanja Kebutuhan Sekolah</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        html { scroll-behavior: smooth; }
        .hero-bg { background: linear-gradient(135deg, #800020 0%, #4a0013 70%); }
        .hero-pattern { background-image: radial-gradient(rgba(255,215,0,.14) 1.5px, transparent 1.5px); background-size: 22px 22px; }
        .clamp2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .et-card { background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.06); border: 1px solid #f1f5f9; text-decoration: none; color: inherit; display: block; transition: transform .15s, box-shadow .15s; }
        .et-card:hover { transform: translateY(-3px); box-shadow: 0 10px 28px rgba(0,0,0,.10); }
        .et-badge { position: absolute; top: 14px; left: 14px; display: inline-flex; align-items: center; gap: 6px; background: #ffd700; color: #800020; font-size: 11px; font-weight: 800; letter-spacing: .5px; padding: 6px 12px; border-radius: 999px; }
    </style>
</head>
<body class="bg-[#f8f6f0] text-black">

    <!-- NAVBAR -->
    <header class="sticky top-0 z-50" style="background-color:#800020;">
        <div class="max-w-[1200px] mx-auto px-4 py-3.5 flex items-center justify-between gap-4">
            <a href="landing.php" class="text-2xl font-bold" style="color:#ffd700;">Skajumart</a>
            <nav class="hidden md:flex items-center gap-6 text-white text-sm font-medium">
                <a href="Home.php" class="hover:text-[#ffd700] transition">Beranda</a>
                <a href="#kategori" class="hover:text-[#ffd700] transition">Kategori</a>
                <a href="#etalase" class="hover:text-[#ffd700] transition">Etalase</a>
                <a href="#cara" class="hover:text-[#ffd700] transition">Cara Belanja</a>
            </nav>
            <div class="flex items-center gap-2.5">
                <?php if ($isLogin): ?>
                    <a href="profile.php" class="flex items-center gap-2 text-white text-sm font-semibold hover:text-[#ffd700] transition">
                        <span class="w-8 h-8 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-extrabold text-sm"><?= $e(strtoupper(substr($namaNav, 0, 1))) ?></span>
                        <span class="hidden sm:block"><?= $e($namaNav) ?></span>
                    </a>
                <?php else: ?>
                    <a href="Login.php" class="text-white text-sm font-semibold hover:text-[#ffd700] transition">Masuk</a>
                    <a href="Register.php" class="text-sm font-bold px-4 py-2 rounded-lg transition" style="background-color:#ffd700;color:#800020;">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- HERO -->
    <section class="hero-bg hero-pattern">
        <div class="max-w-[1200px] mx-auto px-4 py-14 md:py-20 grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
            <div>
                <span class="inline-block text-xs font-bold px-3 py-1.5 rounded-full mb-4" style="background:rgba(255,215,0,.15);color:#ffd700;border:1px solid rgba(255,215,0,.4);">MARKETPLACE SEKOLAH</span>
                <h1 class="text-white text-3xl md:text-5xl font-extrabold leading-tight">Belanja Kebutuhan Sekolah dalam Satu Tempat</h1>
                <p class="text-white/75 mt-4 leading-relaxed">Jajanan kantin, alat tulis, sampai kebutuhan harian — dijual langsung oleh siswa dan kantin sekolah. Aman, cepat, terpercaya.</p>
                <div class="flex flex-wrap gap-3 mt-7">
                    <a href="Home.php" class="lux-btn-gold">Mulai Belanja &rarr;</a>
                    <a href="mulai_jualan.php" class="lux-btn">Mulai Jualan</a>
                </div>
                <div class="flex gap-8 mt-9 text-white">
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statProduk ?></p><p class="text-xs text-white/70">Produk Aktif</p></div>
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statToko ?></p><p class="text-xs text-white/70">Toko Terdaftar</p></div>
                    <div><p class="text-2xl font-extrabold" style="color:#ffd700;"><?= $statKat ?></p><p class="text-xs text-white/70">Kategori</p></div>
                </div>
            </div>
            <div class="hidden md:grid grid-cols-2 gap-4">
                <?php $hero = array_slice($unggulan, 0, 4); ?>
                <?php if (empty($hero)): ?>
                    <div class="col-span-2 bg-white/10 border border-white/20 rounded-3xl p-8 text-center text-white/70 text-sm">Produk akan tampil di sini setelah ada yang upload lewat halaman Upload Produk.</div>
                <?php else: foreach ($hero as $i => $h): ?>
                    <div class="bg-white rounded-3xl overflow-hidden shadow-lg <?= $i % 2 === 1 ? 'mt-8' : '' ?>">
                        <img src="<?= $e($h['foto_produk'] ?: 'https://via.placeholder.com/300x220?text=Skajumart') ?>" class="w-full h-40 object-cover" alt="<?= $e($h['nama_produk']) ?>">
                        <div class="p-3">
                            <p class="text-xs font-bold truncate"><?= $e($h['nama_produk']) ?></p>
                            <p class="text-sm font-extrabold" style="color:#800020;"><?= rupiah($h['harga']) ?></p>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </section>

    <!-- STRIP KEUNGGULAN -->
    <div style="background-color:#ffd700;">
        <div class="max-w-[1200px] mx-auto px-4 py-4 flex flex-wrap justify-center gap-x-10 gap-y-2 text-sm font-bold" style="color:#4a0013;">
            <span>&#10003; 100% Transaksi Aman</span>
            <span>&#10003; Same-day Area Sekolah</span>
            <span>&#10003; 7 Hari Pengembalian</span>
        </div>
    </div>

    <!-- KATEGORI -->
    <section id="kategori" class="max-w-[1200px] mx-auto px-4 pt-12">
        <h2 class="text-2xl font-extrabold text-black">Jelajahi Kategori</h2>
        <p class="text-sm text-black/50 mt-1 mb-5">Pilih kategori penawaran yang ingin kamu lihat hari ini</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <?php if (empty($kats)): ?>
                <p class="text-sm text-black/40 col-span-full">Belum ada kategori.</p>
            <?php else: foreach ($kats as $k): ?>
                <a href="Home.php?kat=<?= urlencode($k['nama_kategori']) ?>" class="bg-white rounded-2xl border border-[#ffd700] p-5 text-center hover:-translate-y-1 hover:shadow-md transition" style="color:#800020;">
                    <p class="font-bold text-sm"><?= $e($k['nama_kategori']) ?></p>
                    <p class="text-xs text-black/40 mt-1"><?= (int)$k['jml'] ?> produk</p>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </section>

    <!-- ETALASE -->
    <section id="etalase" class="max-w-[1200px] mx-auto px-4 pt-12">
        <div class="flex items-end justify-between gap-4 mb-5">
            <div>
                <h2 class="text-2xl font-extrabold text-black">Jelajahi Etalase Sekolah</h2>
                <p class="text-sm text-black/50 mt-1">Produk terbaru dari toko-toko sekolah</p>
            </div>
            <a href="Home.php" class="text-sm font-bold hover:underline shrink-0" style="color:#800020;">Lihat Semua &rarr;</a>
        </div>
        <?php if (empty($unggulan)): ?>
            <div class="bg-white rounded-3xl border border-black/10 p-8 text-center text-sm text-black/50">
                Belum ada produk. Yuk jadi yang pertama <a href="upload.php" class="font-bold" style="color:#800020;">upload produk</a>!
            </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($unggulan as $p): ?>
                <a href="detailproduk.php?id=<?= (int)$p['productid'] ?>" class="et-card">
                    <div class="relative">
                        <img src="<?= $e($p['foto_produk'] ?: 'https://via.placeholder.com/300x220?text=Skajumart') ?>" class="w-full h-44 object-cover" alt="<?= $e($p['nama_produk']) ?>">
                        <span class="et-badge"><?= strtoupper($e($p['nama_kategori'] ?? '-')) ?></span>
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] text-black/40"><?= $e($p['nama_toko'] ?? '-') ?></p>
                        <p class="font-bold text-sm mt-0.5 truncate"><?= $e($p['nama_produk']) ?></p>
                        <p class="text-xs text-black/50 clamp2 mt-1"><?= $e($p['deskripsi'] !== '' ? $p['deskripsi'] : 'Klik untuk lihat detail.') ?></p>
                        <p class="font-extrabold mt-2" style="color:#800020;"><?= rupiah($p['harga']) ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- CARA BELANJA -->
    <section id="cara" class="max-w-[1200px] mx-auto px-4 pt-12">
        <h2 class="text-2xl font-extrabold text-black text-center">Belanja semudah 1-2-3</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-6">
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center">
                <span class="inline-flex w-12 h-12 rounded-2xl items-center justify-center text-white font-extrabold text-lg" style="background-color:#800020;">1</span>
                <p class="font-bold mt-3">Daftar / Masuk</p>
                <p class="text-sm text-black/50 mt-1">Buat akun dalam 1 menit lewat halaman <a href="Register.php" class="font-bold" style="color:#800020;">daftar</a>.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center">
                <span class="inline-flex w-12 h-12 rounded-2xl items-center justify-center text-white font-extrabold text-lg" style="background-color:#800020;">2</span>
                <p class="font-bold mt-3">Pilih Produk</p>
                <p class="text-sm text-black/50 mt-1">Jelajahi <a href="Home.php" class="font-bold" style="color:#800020;">etalase</a>, baca rating & ulasan.</p>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6 text-center">
                <span class="inline-flex w-12 h-12 rounded-2xl items-center justify-center text-white font-extrabold text-lg" style="background-color:#800020;">3</span>
                <p class="font-bold mt-3">Chat & Bayar</p>
                <p class="text-sm text-black/50 mt-1">Hubungi penjual via <a href="chat.php" class="font-bold" style="color:#800020;">chat</a>, bayar COD/transfer.</p>
            </div>
        </div>
    </section>

    <!-- CTA JUALAN -->
    <section class="max-w-[1200px] mx-auto px-4 py-12">
        <div class="rounded-3xl p-8 md:p-12 text-center text-white" style="background:linear-gradient(135deg,#800020,#4a0013);">
            <h2 class="text-2xl md:text-3xl font-extrabold">Punya dagangan? Buka tokomu hari ini.</h2>
            <p class="text-white/70 text-sm mt-2">Daftarkan toko gratis, upload produk, terima pesanan dari teman sekolah.</p>
            <a href="mulai_jualan.php" class="lux-btn-gold mt-6 inline-flex">Mulai Jualan Gratis</a>
        </div>
    </section>

    <!-- FOOTER -->
    <footer style="background-color:#4a0013;" class="text-white/80">
        <div class="max-w-[1200px] mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8">
            <div>
                <p class="text-2xl font-bold" style="color:#ffd700;">Skajumart</p>
                <p class="text-sm text-white/60 mt-2">Marketplace sekolah — belanja kebutuhan harian, jajanan kantin, dan alat tulis.</p>
            </div>
            <div>
                <p class="text-sm font-bold uppercase tracking-wider mb-3" style="color:#ffd700;">Jelajah</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="Home.php" class="hover:text-[#ffd700]">Beranda</a></li>
                    <li><a href="Home.php#kategori" class="hover:text-[#ffd700]">Kategori</a></li>
                    <li><a href="#etalase" class="hover:text-[#ffd700]">Etalase</a></li>
                    <li><a href="profile.php" class="hover:text-[#ffd700]">Akun Saya</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold uppercase tracking-wider mb-3" style="color:#ffd700;">Bantuan</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="chat.php" class="hover:text-[#ffd700]">Chat Penjual</a></li>
                    <li><a href="Login.php" class="hover:text-[#ffd700]">Masuk</a></li>
                    <li><a href="Register.php" class="hover:text-[#ffd700]">Daftar</a></li>
                    <li><a href="mulai_jualan.php" class="hover:text-[#ffd700]">Mulai Jualan</a></li>
                </ul>
            </div>
        </div>
        <div style="background-color:#2b000b;">
            <p class="max-w-[1200px] mx-auto px-4 py-4 text-xs text-white/50 text-center">&copy; <?= date('Y') ?> Skajumart. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>

</body>
</html>
