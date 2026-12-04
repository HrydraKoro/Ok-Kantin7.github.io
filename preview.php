<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';

$kat_filter = trim($_GET['kat'] ?? '');
$cari = trim($_GET['cari'] ?? '');
$sql = "SELECT products.*, categories.nama_kategori, stores.nama_toko,
               (SELECT AVG(rating) FROM reviews WHERE reviews.productid = products.productid) AS rating_avg,
               (SELECT COUNT(*) FROM reviews WHERE reviews.productid = products.productid) AS rating_n
        FROM products
        LEFT JOIN categories ON products.categoryid = categories.categoryid
        LEFT JOIN stores ON products.storeid = stores.storeid
        WHERE products.status = 'aktif'";
$param = []; $types = '';
if ($kat_filter !== '' && $kat_filter !== 'Semua') {
    $sql .= " AND categories.nama_kategori = ?";
    $param[] = $kat_filter; $types .= 's';
}
if ($cari !== '') {
    $sql .= " AND (products.nama_produk LIKE ? OR stores.nama_toko LIKE ? OR categories.nama_kategori LIKE ?)";
    $like = "%$cari%";
    $param[] = $like; $param[] = $like; $param[] = $like;
}
$sql .= " ORDER BY products.productid DESC";
$products = [];
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($param);
    while ($row = $stmt->fetch()) {
        $foto = $row['foto_produk'] ?? '';
        $products[] = [
            'id' => (int)$row['productid'],
            'name' => $row['nama_produk'],
            'price' => 'Rp' . number_format((float)$row['harga'], 0, ',', '.'),
            'image' => ($foto !== '' && $foto !== null) ? $foto : 'https://via.placeholder.com/300x300?text=OK-KANTIN7',
            'toko' => $row['nama_toko'] ?? '-',
            'kat' => $row['nama_kategori'] ?? '-',
            'rate' => $row['rating_avg'] !== null ? round((float)$row['rating_avg'], 1) : 0,
            'nrate' => (int)($row['rating_n'] ?? 0),
        ];
    }
} catch (PDOException $e) { $products = []; }
$kats = [];
try {
    $qk = $conn->query("SELECT categoryid, nama_kategori FROM categories ORDER BY CASE WHEN nama_kategori = 'Lainnya' THEN 1 ELSE 0 END, nama_kategori");
    if ($qk) while ($r = $qk->fetch()) $kats[] = $r;
} catch (PDOException $e) { $kats = []; }
$isLogin = isset($_SESSION['userid']) && $_SESSION['userid'] !== '';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$top3 = $products;
usort($top3, fn($a, $b) => $b['rate'] <=> $a['rate']);
$top3 = array_slice($top3, 0, 3);
$hero = $products[0] ?? null;

function ikonKat($nama) {
    $m = [
        'Makanan' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'Minuman' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>',
        'Lainnya' => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
    ];
    $isi = $m[$nama] ?? '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M2 7h20"/>';
    return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $isi . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Beranda Baru | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .slide { display: none; }
        .slide.aktif { display: block; animation: geser .5s ease; }
        @keyframes geser { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: none; } }
        .dot { width: 8px; height: 8px; border-radius: 999px; background: rgba(255,255,255,.5); cursor: pointer; }
        .dot.aktif { background: #ffd700; width: 24px; }
        .kat-bulat { display: flex; flex-direction: column; align-items: center; gap: 8px; text-decoration: none; color: inherit; }
        .kat-lingkaran { width: 64px; height: 64px; border-radius: 50%; background: #fff; border: 2px solid rgba(0,0,0,.08); display: flex; align-items: center; justify-content: center; transition: all .15s; }
        .kat-bulat:hover .kat-lingkaran, .kat-bulat.aktif .kat-lingkaran { border-color: #800020; box-shadow: 0 6px 16px rgba(128,0,32,.2); transform: translateY(-2px); }
        .kat-bulat p { font-size: 12px; font-weight: 600; margin: 0; }
        .kartu { background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; transition: transform .15s, box-shadow .15s; }
        .kartu:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(0,0,0,.12); }
        .bintang { color: #ffd700; font-size: 12px; letter-spacing: 1px; }
        .bintang .kosong { color: rgba(0,0,0,.2); }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-white text-black">
    <header class="sticky top-0 z-40 bg-white border-b border-black/10">
        <div class="max-w-[1200px] mx-auto px-4 py-3 flex items-center gap-3">
            <a href="Home.php" class="font-extrabold text-xl flex items-center gap-2" style="color:#800020;"><?= site_logo_img() ?>OK-KANTIN7</a>
            <form method="get" action="preview.php" class="flex-1 flex">
                <input type="text" name="cari" placeholder="Mau jajan apa hari ini?" value="<?= $e($cari) ?>" class="flex-1 px-4 py-2.5 rounded-l-xl text-sm outline-none" style="background:rgba(0,0,0,.05);">
                <button class="font-bold px-5 text-sm rounded-r-xl" style="background-color:#ffd700;color:#800020;">Cari</button>
            </form>
            <a href="<?= $isLogin ? 'mulaiberjalan.php' : 'Login.php' ?>" title="Keranjang" class="relative p-2"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg></a>
            <a href="<?= $isLogin ? 'profile.php' : 'Login.php' ?>" class="text-sm font-bold px-4 py-2 rounded-xl" style="background-color:#800020;color:#ffd700;"><?= $isLogin ? 'Akun' : 'Masuk' ?></a>
        </div>
    </header>

    <div class="max-w-[1200px] mx-auto px-4 pb-16">
        <a href="Home.php" data-back class="inline-flex items-center gap-1 text-sm font-bold mt-4" style="color:#800020;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <div class="relative mt-4 rounded-3xl overflow-hidden" style="background:linear-gradient(135deg,#800020,#4a0013);">
            <div class="slide aktif p-8 md:p-12 text-white">
                <span class="text-xs font-bold px-3 py-1 rounded-full" style="background:#ffd700;color:#800020;">PROMO HARI INI</span>
                <h1 class="text-2xl md:text-4xl font-extrabold mt-3">Jajan Kantin<br>Diskon s.d. 50%</h1>
                <a href="#produk" class="inline-block mt-4 font-bold px-6 py-2.5 rounded-xl text-sm" style="background:#ffd700;color:#800020;">Serbu Sekarang</a>
            </div>
            <div class="slide p-8 md:p-12 text-white">
                <span class="text-xs font-bold px-3 py-1 rounded-full" style="background:#ffd700;color:#800020;">BARU</span>
                <h1 class="text-2xl md:text-4xl font-extrabold mt-3">Buka Tokomu<br>Gratis, 1 Menit Jadi</h1>
                <a href="mulai_jualan.php" class="inline-block mt-4 font-bold px-6 py-2.5 rounded-xl text-sm" style="background:#ffd700;color:#800020;">Mulai Jualan</a>
            </div>
            <div class="slide p-8 md:p-12 text-white">
                <span class="text-xs font-bold px-3 py-1 rounded-full" style="background:#ffd700;color:#800020;">BEBAS ANTRE</span>
                <h1 class="text-2xl md:text-4xl font-extrabold mt-3">Pesan dari Kelas<br>Ambil Saat Istirahat</h1>
                <a href="chat.php" class="inline-block mt-4 font-bold px-6 py-2.5 rounded-xl text-sm" style="background:#ffd700;color:#800020;">Chat Penjual</a>
            </div>
            <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2">
                <span class="dot aktif" data-s="0"></span><span class="dot" data-s="1"></span><span class="dot" data-s="2"></span>
            </div>
        </div>

        <div class="flex gap-5 mt-7 overflow-x-auto pb-2">
            <a href="preview.php" class="kat-bulat<?= $kat_filter === '' ? ' aktif' : '' ?>"><span class="kat-lingkaran"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#800020" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg></span><p>Semua</p></a>
            <?php foreach ($kats as $k): ?>
            <a href="preview.php?kat=<?= urlencode($k['nama_kategori']) ?>" class="kat-bulat<?= $kat_filter === $k['nama_kategori'] ? ' aktif' : '' ?>"><span class="kat-lingkaran"><?= ikonKat($k['nama_kategori']) ?></span><p><?= $e($k['nama_kategori']) ?></p></a>
            <?php endforeach; ?>
        </div>

        <div id="produk" class="flex items-end justify-between mt-7 mb-4">
            <h2 class="text-xl font-extrabold">Rekomendasi Buat Kamu</h2>
            <a href="Home.php" class="text-sm font-bold" style="color:#800020;">Lihat Semua &rarr;</a>
        </div>
        <?php if (empty($products)): ?>
            <p class="text-sm" style="color:rgba(0,0,0,.55);">Belum ada produk. <a href="upload.php" class="font-bold" style="color:#800020;">Upload dulu yuk!</a></p>
        <?php else: ?>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($products as $p): ?>
            <div class="kartu">
                <a href="detailproduk.php?id=<?= $p['id'] ?>" style="text-decoration:none;color:inherit;display:block;">
                    <img loading="lazy" src="<?= $p['image'] ?>" alt="<?= $p['name'] ?>" class="w-full aspect-square object-cover">
                    <div class="p-3">
                        <p class="text-sm font-bold truncate"><?= $p['name'] ?></p>
                        <p class="text-xs mt-0.5" style="color:rgba(0,0,0,.5);"><?= $e($p['toko']) ?></p>
                        <?php if ($p['nrate'] > 0): ?>
                            <p class="bintang mt-1"><?= str_repeat('★', (int)round($p['rate'])) ?><span class="kosong"><?= str_repeat('★', 5 - (int)round($p['rate'])) ?></span> <span style="color:rgba(0,0,0,.45);font-size:11px;">(<?= $p['nrate'] ?>)</span></p>
                        <?php endif; ?>
                        <p class="font-extrabold mt-1" style="color:#800020;"><?= $p['price'] ?></p>
                    </div>
                </a>
                <form method="post" action="mulaiberjalan.php" class="p-3 pt-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="productid" value="<?= $p['id'] ?>">
                    <input type="hidden" name="jumlah" value="1">
                    <button name="tambah" value="1" class="w-full font-bold text-sm py-2 rounded-xl" style="background:#000;color:#ffd700;">+ Keranjang</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        let cur = 0; const slides = document.querySelectorAll('.slide'); const dots = document.querySelectorAll('.dot');
        function tampil(i) { cur = (i + slides.length) % slides.length; slides.forEach((s, k) => s.classList.toggle('aktif', k === cur)); dots.forEach((d, k) => d.classList.toggle('aktif', k === cur)); }
        setInterval(() => tampil(cur + 1), 4000);
        dots.forEach(d => d.addEventListener('click', () => tampil(+d.dataset.s)));
    </script>
</body>
</html>