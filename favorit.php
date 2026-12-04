<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    csrf_require();
    $pid = (int)($_POST['productid'] ?? 0);
    $d = $conn->prepare("DELETE FROM wishlist WHERE userid = ? AND productid = ?");
    $d->execute([$userid, $pid]);
    header("Location: favorit.php");
    exit;
}

$fav = [];
$s = $conn->prepare("SELECT p.productid, p.nama_produk, p.harga, p.foto_produk, s.nama_toko
                     FROM wishlist w JOIN products p ON p.productid = w.productid
                     LEFT JOIN stores s ON s.storeid = p.storeid
                     WHERE w.userid = ? AND p.status = 'aktif' ORDER BY w.wishlistid DESC");
$s->execute([$userid]);
while ($r = $s->fetch()) $fav[] = $r;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorit Saya | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .kantin-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        @media (max-width: 900px) { .kantin-grid { grid-template-columns: repeat(2, 1fr); } }
        .kantin-card { background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 14px; padding: 14px; color: inherit; display: block; box-shadow: 0 2px 8px rgba(0,0,0,.05); transition: transform .15s, box-shadow .15s; }
        .kantin-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,.10); }
        .kantin-toko { font-size: 12px; color: rgba(0,0,0,.75); margin: 0 0 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .kantin-foto { width: 100%; aspect-ratio: 1/1; object-fit: cover; border-radius: 10px; display: block; }
        .kantin-nama { font-size: 15px; font-weight: 800; color: #000; margin: 10px 0 4px; }
        .kantin-harga { font-size: 14px; font-weight: 800; color: #000; }
        @media (max-width: 380px) {
            .fav-head { row-gap: 6px; }
            .fav-head nav { width: 100%; justify-content: center; }
        }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-white min-h-screen">

    <header class="sticky top-0 z-40 text-white shadow" style="background-color:#800020;">
        <div class="fav-head max-w-[1200px] mx-auto px-4 py-3.5 flex flex-wrap items-center justify-between">
            <a href="Home.php" class="font-extrabold text-base sm:text-xl tracking-tight flex items-center gap-2 whitespace-nowrap shrink-0" style="color:#ffd700;"><?= site_logo_img() ?>OK-KANTIN7</a>
            <nav class="flex items-center gap-2 sm:gap-4 text-xs sm:text-sm font-medium">
                <a href="Home.php" class="hover:text-[#ffd700]">Belanja</a>
                <a href="detailpenjualan.php" class="hover:text-[#ffd700]">Riwayat Pesanan</a>
                <a href="profile.php" class="hover:text-[#ffd700]">Akun</a>
            </nav>
        </div>
    </header>

    <div class="max-w-[1200px] mx-auto px-4 py-8">
        <a href="profile.php" data-back class="anim-fade-up inline-flex items-center gap-1 text-sm font-bold mb-3" style="color:#800020;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <h1 class="anim-fade-up text-2xl font-extrabold text-black">Favorit Saya (<?= count($fav) ?>)</h1>
        <p class="anim-fade-up anim-delay-1 text-sm mt-1" style="color:rgba(0,0,0,.55);">Produk yang kamu tandai wishlist.</p>
        <?php if (empty($fav)): ?>
            <div class="anim-pop mt-5 bg-white border border-black/10 rounded-2xl p-10 text-center">
                <p class="text-sm" style="color:rgba(0,0,0,.55);">Belum ada favorit. Ketuk ♡ di halaman produk untuk menyimpan.</p>
                <a href="Home.php" class="btn-lift inline-block mt-4 font-bold px-6 py-2.5 rounded-xl text-sm" style="background-color:#ffd700;color:#800020;">Cari Produk</a>
            </div>
        <?php else: ?>
        <div class="fav-grid kantin-grid mt-5">
            <?php foreach ($fav as $f): ?>
            <div class="kantin-card btn-lift">
                <a href="detailproduk.php?id=<?= (int)$f['productid'] ?>" style="text-decoration:none;color:inherit;display:block;">
                    <p class="kantin-toko"><?= $e($f['nama_toko'] ?? '-') ?></p>
                    <img loading="lazy" class="kantin-foto" src="<?= $e($f['foto_produk'] ?: 'https://via.placeholder.com/300x300?text=OK-KANTIN7') ?>" alt="<?= $e($f['nama_produk']) ?>">
                    <p class="kantin-nama"><?= $e($f['nama_produk']) ?></p>
                    <p class="kantin-harga"><?= rupiah($f['harga']) ?></p>
                </a>
                <form method="post" class="mt-2">
                        <?= csrf_field() ?>
                    <input type="hidden" name="productid" value="<?= (int)$f['productid'] ?>">
                    <button name="hapus" value="1" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 w-full">Hapus dari Favorit</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>
