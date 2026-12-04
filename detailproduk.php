<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: Home.php"); exit; }

$isAdminViewer = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? '')) === 'admin';

// --- Produk + kategori + toko + penjual ---
$p = $conn->prepare("SELECT p.*, c.nama_kategori, s.nama_toko, s.storeid, s.userid AS penjual_id, u.nama_lengkap AS nama_penjual
                     FROM products p
                     LEFT JOIN categories c ON c.categoryid = p.categoryid
                     LEFT JOIN stores s ON s.storeid = p.storeid
                     LEFT JOIN users u ON u.userid = s.userid
                     WHERE p.productid = ?" . ($isAdminViewer ? '' : " AND p.status = 'aktif'") . " LIMIT 1");
$p->execute([$id]);
$prod = $p->fetch();
if (!$prod) { header("Location: Home.php"); exit; }

// Fallback image (sama dengan di Home)
$placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><rect width="200" height="200" fill="#fff4e0"/><g fill="none" stroke="#800020" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" transform="translate(52 52) scale(4)"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></g></svg>';
$placeholder = 'data:image/svg+xml;utf8,' . rawurlencode($placeholderSvg);

// --- Semua foto (galeri) ---
$fotos = [];
$g = $conn->prepare("SELECT nama_file FROM product_images WHERE productid = ? ORDER BY foto_utama DESC");
$g->execute([$id]);
while ($row = $g->fetch()) {
    if (!empty($row['nama_file'])) $fotos[] = $row['nama_file'];
}
if (empty($fotos) && !empty($prod['foto_produk'])) $fotos[] = $prod['foto_produk'];
if (empty($fotos)) $fotos[] = $placeholder;

// --- Rating: rata-rata, total, distribusi ---
$avg = 0; $totalUlasan = 0; $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$rs = $conn->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS total FROM reviews WHERE productid = ?");
$rs->execute([$id]);
if ($rr = $rs->fetch()) { $avg = round((float)$rr['avg_r'], 1); $totalUlasan = (int)$rr['total']; }
$rd = $conn->prepare("SELECT rating, COUNT(*) AS c FROM reviews WHERE productid = ? GROUP BY rating");
$rd->execute([$id]);
while ($row = $rd->fetch()) $dist[(int)$row['rating']] = (int)$row['c'];

// --- User yang sedang login + hak akses ulasan ---
$userid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
$uid = $userid !== null ? (int)$userid : 0;
$myRole = '';
if ($uid > 0) {
    $rq = $conn->prepare("SELECT role FROM users WHERE userid = ? LIMIT 1");
    $rq->execute([$uid]);
    $roleRow = $rq->fetchColumn();
    $myRole = $roleRow !== false ? (string)$roleRow : '';
}
$isAdmin = $myRole === 'admin';
$isSeller = $uid > 0 && ((int)($prod['penjual_id'] ?? 0) === $uid || $isAdmin);

if (empty($_SESSION['ulasan_csrf'])) {
    $_SESSION['ulasan_csrf'] = bin2hex(random_bytes(24));
}
$ulasanCsrf = $_SESSION['ulasan_csrf'];

// --- Terjual ---
$terjual = 0;
$t = $conn->prepare("SELECT COALESCE(SUM(jumlah),0) AS tj FROM order_items WHERE productid = ?");
$t->execute([$id]);
if ($rtj = $t->fetch()) $terjual = (int)$rtj['tj'];

// --- Daftar ulasan + like + balasan penjual ---
$ulasan = [];
$lu = $conn->prepare("
    SELECT r.reviewid, r.userid, r.rating, r.komentar, r.tanggal_review, r.diedit_pada,
           u.nama_lengkap,
           (SELECT COUNT(*) FROM review_likes rl WHERE rl.reviewid = r.reviewid) AS jumlah_like,
           CASE WHEN EXISTS (
               SELECT 1 FROM review_likes rl2
               WHERE rl2.reviewid = r.reviewid AND rl2.userid = ?
           ) THEN 1 ELSE 0 END AS disukai,
           rr.replyid, rr.userid AS balasan_userid, rr.isi AS balasan,
           rr.tanggal_reply, rr.diedit_pada AS balasan_diedit,
           ru.nama_lengkap AS balasan_nama, ru.role AS balasan_role
    FROM reviews r
    JOIN users u ON u.userid = r.userid
    LEFT JOIN review_replies rr ON rr.reviewid = r.reviewid
    LEFT JOIN users ru ON ru.userid = rr.userid
    WHERE r.productid = ?
    ORDER BY r.reviewid DESC
    LIMIT 20
");
$lu->execute([$uid, $id]);
while ($row = $lu->fetch()) {
    $row['jumlah_like'] = (int)$row['jumlah_like'];
    $row['disukai'] = (int)$row['disukai'] === 1;
    $ulasan[] = $row;
}

$myReview = null;
if ($uid > 0) {
    $mr = $conn->prepare("SELECT reviewid FROM reviews WHERE userid = ? AND productid = ? ORDER BY reviewid DESC LIMIT 1");
    $mr->execute([$uid, $id]);
    $myReview = $mr->fetch() ?: null;
    if ($myReview) {
        foreach ($ulasan as $itemUlasan) {
            if ((int)$itemUlasan['reviewid'] === (int)$myReview['reviewid']) {
                $myReview = $itemUlasan;
                break;
            }
        }
    }
}

$bolehUlas = false;
if ($uid > 0) {
    $cu = $conn->prepare("SELECT o.orderid FROM orders o JOIN order_items oi ON oi.orderid = o.orderid WHERE o.userid = ? AND oi.productid = ? ORDER BY o.orderid DESC LIMIT 1");
    $cu->execute([$uid, $id]);
    $bolehUlas = (bool)$cu->fetch();
}

$msg = ''; $err = '';
if (isset($_SESSION['ulasan_flash']) && is_array($_SESSION['ulasan_flash'])) {
    $flashUlasan = $_SESSION['ulasan_flash'];
    unset($_SESSION['ulasan_flash']);
    if (!empty($flashUlasan['ok'])) {
        $msg = (string)($flashUlasan['message'] ?? '');
    } else {
        $err = (string)($flashUlasan['message'] ?? '');
    }
}

// --- Tambah ke keranjang: tetap di halaman produk agar bisa lanjut pilih menu lain ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    if ($userid === null) { header("Location: Login.php"); exit; }
    if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

    $jml = max(1, (int)($_POST['jumlah'] ?? 1));
    $stok = (int)$prod['stok'];
    $diKeranjang = (int)($_SESSION['keranjang'][$id] ?? 0);

    if ($stok <= 0) {
        $err = 'Stok produk ini sedang habis.';
    } elseif ($stok < $diKeranjang + $jml) {
        $sisa = max(0, $stok - $diKeranjang);
        $err = $sisa > 0
            ? "Stok tidak cukup. Kamu masih bisa menambah {$sisa} item lagi."
            : 'Jumlah di keranjang sudah mencapai batas stok.';
    } else {
        $_SESSION['keranjang'][$id] = $diKeranjang + $jml;
        // Redirect agar refresh tidak menambah item lagi (PRG pattern)
        header('Location: detailproduk.php?id=' . $id . '&added=' . $jml);
        exit;
    }
}
if ($msg === '' && isset($_GET['added'])) {
    $msg = 'Berhasil menambahkan ' . max(1, (int)$_GET['added']) . ' item ke keranjang.';
}

$jumlahKeranjang = 0;
if (!empty($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    $jumlahKeranjang = (int)array_sum(array_map('intval', $_SESSION['keranjang']));
}

// --- Wishlist (toggle, wajib login) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist'])) {
    if ($userid === null) { header("Location: Login.php"); exit; }
    $uid = (int)$userid;
    $cw = $conn->prepare("SELECT wishlistid FROM wishlist WHERE userid = ? AND productid = ? LIMIT 1");
    $cw->execute([$uid, $id]);
    $ada = $cw->fetch();
    if ($ada) {
        $d = $conn->prepare("DELETE FROM wishlist WHERE wishlistid = ?");
        $d->execute([$ada['wishlistid']]);
        $msg = 'Dihapus dari wishlist.';
    } else {
        $ins = $conn->prepare("INSERT INTO wishlist (userid, productid) VALUES (?, ?)");
        if ($ins->execute([$uid, $id])) $msg = 'Ditambahkan ke wishlist!';
        else $err = 'Gagal wishlist (mungkin sudah ada).';
    }
}
$sudahWish = false;
if ($userid !== null) {
    $cw = $conn->prepare("SELECT 1 FROM wishlist WHERE userid = ? AND productid = ? LIMIT 1");
    $cw->execute([(int)$userid, $id]);
    $sudahWish = (bool)$cw->fetch();
}

// --- Kirim ulasan (wajib login + wajib pernah beli) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    if ($userid === null) { header("Location: Login.php"); exit; }
    $uid = (int)$userid;
    $rating = (int)($_POST['rating'] ?? 0);
    $komentar = trim((string)($_POST['komentar'] ?? ''));
    $panjangKomentar = function_exists('mb_strlen') ? mb_strlen($komentar, 'UTF-8') : strlen($komentar);

    if (!hash_equals((string)($_SESSION['ulasan_csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        $err = 'Sesi ulasan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($rating < 1 || $rating > 5) {
        $err = 'Pilih bintang 1–5.';
    } elseif ($komentar === '') {
        $err = 'Tulis ulasanmu dulu.';
    } elseif ($panjangKomentar > 1000) {
        $err = 'Ulasan maksimal 1000 karakter.';
    } else {
        $cek = $conn->prepare("SELECT reviewid FROM reviews WHERE userid = ? AND productid = ? LIMIT 1");
        $cek->execute([$uid, $id]);
        if ($cek->fetch()) {
            $err = 'Kamu sudah mengulas produk ini. Gunakan tombol Edit pada ulasanmu.';
        } else {
            $co = $conn->prepare("SELECT o.orderid FROM orders o JOIN order_items oi ON oi.orderid = o.orderid WHERE o.userid = ? AND oi.productid = ? ORDER BY o.orderid DESC LIMIT 1");
            $co->execute([$uid, $id]);
            $ord = $co->fetch();
            if (!$ord) {
                $err = 'Beli produk ini dulu untuk bisa mengulas.';
            } else {
                $ins = $conn->prepare("INSERT INTO reviews (productid, userid, orderid, rating, komentar) VALUES (?, ?, ?, ?, ?)");
                if ($ins->execute([$id, $uid, $ord['orderid'], $rating, $komentar])) {
                    $_SESSION['ulasan_flash'] = ['ok' => true, 'message' => 'Ulasan terkirim, terima kasih!'];
                    header("Location: detailproduk.php?id=" . $id . "#ulasan");
                    exit;
                }
                $err = 'Gagal menyimpan ulasan.';
            }
        }
    }
}

// --- Produk terkait (kategori sama) ---
$terkait = [];
$tr = $conn->prepare("SELECT productid, nama_produk, harga, foto_produk FROM products WHERE status = 'aktif' AND categoryid = ? AND productid <> ? LIMIT 4");
$tr->execute([$prod['categoryid'], $id]);
while ($row = $tr->fetch()) $terkait[] = $row;

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function bintang($n, $size = 16) {
    $h = '';
    for ($i = 1; $i <= 5; $i++) {
        $fill = ($i <= round($n)) ? '#ffd700' : 'rgba(163, 154, 150, 0.3)'; // Warna bintang kosong lebih netral di light/dark
        $h .= '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
    }
    return $h;
}
function inisialUlasan(?string $nama): string {
    $nama = trim((string)$nama);
    if ($nama === '') return '?';
    $huruf = function_exists('mb_substr') ? mb_substr($nama, 0, 1, 'UTF-8') : substr($nama, 0, 1);
    return strtoupper($huruf);
}
function tanggalUlasan(?string $value): string {
    if (empty($value)) return '';
    $ts = strtotime($value);
    return $ts ? date('d M Y', $ts) : '';
}
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($prod['nama_produk']) ?> | OK-KANTIN7</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    
    <!-- Script Dark Mode Sinkron dengan Home -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .thumb { width: 72px; height: 72px; object-fit: cover; border-radius: 12px; border: 2px solid transparent; cursor: pointer; transition: all 0.2s; }
        .thumb.aktif { border-color: #800020; transform: scale(1.05); }
        .rate-input input { display: none; }
        .rate-input label { cursor: pointer; }
        .rate-input svg { fill: rgba(163, 154, 150, 0.3); transition: transform .1s, fill 0.1s; }
        .rate-input label:hover svg, .rate-input label:hover ~ label svg { fill: #ffd700; transform: scale(1.1); }
        .rate-input { display: flex; flex-direction: row-reverse; justify-content: flex-end; }
        .rate-input input:checked ~ label svg { fill: #ffd700; }
        #ulasan { scroll-margin-top: 1.5rem; }
        .ulasan-like {
            color: #6f6764;
            border-color: #efe6df;
            background: #fff;
        }
        .ulasan-like svg { fill: none; }
        .ulasan-like[data-liked="1"] {
            color: #800020;
            border-color: rgba(128, 0, 32, .35);
            background: rgba(128, 0, 32, .08);
        }
        .ulasan-like[data-liked="1"] svg { fill: currentColor; }
        .dark .ulasan-like {
            color: #a39a96;
            border-color: #2a2523;
            background: #121010;
        }
        .dark .ulasan-like[data-liked="1"] {
            color: #ff8a8a;
            border-color: rgba(255, 138, 138, .35);
            background: rgba(255, 138, 138, .12);
        }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-[#fdfaf7] dark:bg-[#121010] text-[#1d1a1a] dark:text-[#fdfaf7] min-h-screen transition-colors duration-300">

    <div class="max-w-5xl mx-auto px-4 py-6 space-y-5">

        <!-- Navigasi Atas -->
        <div class="flex items-center justify-between gap-3">
            <a href="Home.php" data-back class="inline-flex items-center gap-2 text-sm font-bold text-[#800020] bg-white dark:bg-[#1a1818] border border-[#efe6df] dark:border-[#2a2523] hover:border-[#800020] dark:hover:border-[#800020] px-4 py-2 rounded-full shadow-sm transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                Kembali
            </a>

            <a href="mulaiberjalan.php" class="relative inline-flex items-center gap-2 text-sm font-bold text-[#800020] bg-white dark:bg-[#1a1818] border border-[#efe6df] dark:border-[#2a2523] hover:border-[#800020] dark:hover:border-[#800020] px-4 py-2 rounded-full shadow-sm transition-colors" title="Buka keranjang">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                <span class="hidden sm:inline">Keranjang</span>
                <?php if ($jumlahKeranjang > 0): ?>
                    <span class="badge-pop absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#800020] text-white font-black text-[10px] flex items-center justify-center border-2 border-white dark:border-[#1a1818]"><?= $jumlahKeranjang ?></span>
                <?php endif; ?>
            </a>
        </div>

        <p class="text-xs text-[#6f6764] dark:text-[#a39a96]">
            <a href="Home.php" class="hover:text-[#800020] transition-colors">Home</a> /
            <a href="Home.php?kat=<?= urlencode($prod['nama_kategori'] ?? '') ?>" class="hover:text-[#800020] transition-colors"><?= $e($prod['nama_kategori'] ?? '-') ?></a> /
            <strong class="text-[#1d1a1a] dark:text-white"><?= $e($prod['nama_produk']) ?></strong>
        </p>

        <?php if ($msg): ?>
            <div class="px-4 py-3 rounded-2xl text-sm font-bold bg-[#ffd700]/20 text-[#800020] dark:text-[#ffd700] border border-[#ffd700]/50 flex flex-col sm:flex-row sm:items-center gap-3">
                <span class="flex items-center gap-2">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" class="shrink-0"><path d="M20 6L9 17l-5-5"/></svg>
                    <?= $e($msg) ?>
                </span>
                <?php if (isset($_GET['added'])): ?>
                    <span class="flex flex-wrap gap-2 sm:ml-auto">
                        <a href="mulaiberjalan.php" class="px-4 py-2 rounded-full bg-[#800020] text-white text-xs font-extrabold hover:bg-[#600018] transition-colors">Lihat Keranjang</a>
                        <a href="Home.php" class="px-4 py-2 rounded-full border border-[#800020]/40 text-[#800020] dark:text-[#ffd700] dark:border-[#ffd700]/40 text-xs font-extrabold hover:bg-white/50 dark:hover:bg-white/5 transition-colors">Lanjut Belanja</a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($err): ?><div class="px-4 py-3 rounded-2xl text-sm font-bold bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900/50"><?= $e($err) ?></div><?php endif; ?>

        <!-- ATAS: foto + info -->
        <div class="product-hero bg-white dark:bg-[#1a1818] rounded-3xl p-5 sm:p-7 shadow-sm border border-[#efe6df] dark:border-[#2a2523] grid grid-cols-1 md:grid-cols-2 gap-7 transition-colors">
            
            <!-- Area Gambar -->
            <div class="product-photo">
                <img loading="lazy" id="fotoUtama" src="<?= $e($fotos[0]) ?>" onerror="this.onerror=null;this.src='<?= $placeholder ?>';" class="w-full aspect-[4/3] sm:aspect-square object-cover rounded-2xl border border-[#efe6df] dark:border-[#2a2523]" alt="<?= $e($prod['nama_produk']) ?>">
                <?php if (count($fotos) > 1): ?>
                <div class="flex gap-2 mt-3 flex-wrap">
                    <?php foreach ($fotos as $i => $f): ?>
                        <img loading="lazy" src="<?= $e($f) ?>" data-src="<?= $e($f) ?>" onerror="this.onerror=null;this.src='<?= $placeholder ?>';" class="thumb<?= $i === 0 ? ' aktif' : '' ?> bg-white dark:bg-[#231f1e]" alt="Foto <?= $i + 1 ?>">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Area Info Produk -->
            <div class="product-info">
                <h1 class="text-2xl sm:text-3xl font-extrabold leading-snug tracking-tight text-[#1d1a1a] dark:text-white"><?= $e($prod['nama_produk']) ?></h1>
                
                <div class="flex items-center gap-3 mt-2 text-sm">
                    <span class="flex items-center gap-1 font-bold text-[#1d1a1a] dark:text-white"><?= $e($avg) ?> <span class="flex"><?= bintang($avg, 14) ?></span></span>
                    <span class="text-[#efe6df] dark:text-[#2a2523]">|</span>
                    <span class="text-[#6f6764] dark:text-[#a39a96]"><?= $e($totalUlasan) ?> ulasan</span>
                    <span class="text-[#efe6df] dark:text-[#2a2523]">|</span>
                    <span class="text-[#6f6764] dark:text-[#a39a96]">Terjual <?= $e($terjual) ?></span>
                </div>
                
                <p class="text-3xl font-extrabold text-[#800020] mt-4"><?= rupiah($prod['harga']) ?></p>
                
                <div class="grid grid-cols-2 gap-3 mt-4 text-sm">
                    <div class="bg-[#fdfaf7] dark:bg-[#121010] rounded-2xl px-4 py-3 border border-[#efe6df] dark:border-[#2a2523]">
                        <p class="text-xs text-[#6f6764] dark:text-[#a39a96] mb-0.5 font-semibold">Stok</p>
                        <p class="font-extrabold text-[#1d1a1a] dark:text-white"><?= (int)$prod['stok'] ?></p>
                    </div>
                    <div class="bg-[#fdfaf7] dark:bg-[#121010] rounded-2xl px-4 py-3 border border-[#efe6df] dark:border-[#2a2523]">
                        <p class="text-xs text-[#6f6764] dark:text-[#a39a96] mb-0.5 font-semibold">Kategori</p>
                        <p class="font-extrabold text-[#1d1a1a] dark:text-white"><?= $e($prod['nama_kategori'] ?? '-') ?></p>
                    </div>
                </div>
                
                <div class="flex flex-wrap gap-2.5 mt-6 items-center">
                    <!-- CEK APAKAH INI PRODUK MILIK USER YANG SEDANG LOGIN -->
                    <?php if ($userid !== null && $userid === (int)$prod['penjual_id']): ?>
                        <a href="edit_produk.php?id=<?= $id ?>" class="px-6 py-3 rounded-full text-sm font-extrabold text-[#1d1a1a] bg-[#ffd700] hover:bg-[#f0b400] transition-colors shadow-md">
                            ✏️ Edit Produk Saya
                        </a>
                    <?php else: ?>
                        <!-- JIKA BUKAN PEMILIK, TAMPILKAN TOMBOL BELI -->
                        <form method="post" class="flex flex-wrap items-center gap-2">
                        <?= csrf_field() ?>
                            <input type="hidden" name="productid" value="<?= (int)$prod['productid'] ?>">
                            
                            <div class="flex items-center bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] rounded-full overflow-hidden h-11">
                                <input type="number" name="jumlah" value="1" min="1" max="<?= max(1, (int)$prod['stok']) ?>" class="w-16 h-full px-2 text-sm font-bold text-center bg-transparent outline-none text-[#1d1a1a] dark:text-white" aria-label="Jumlah">
                            </div>
                            
                            <button name="tambah" value="1" class="btn-lift px-6 h-11 rounded-full text-sm font-extrabold text-[#1d1a1a] bg-[#ffd700] hover:bg-[#f0b400] transition-colors" <?= ((int)$prod['stok'] <= 0) ? 'disabled' : '' ?>>
                                + Keranjang
                            </button>
                            
                            <!-- Beli Sekarang: langsung ke halaman keranjang/checkout -->
                            <button name="beli_sekarang" value="1" formaction="mulaiberjalan.php" class="btn-lift btn-shine px-6 h-11 rounded-full text-sm font-extrabold text-white bg-[#800020] hover:bg-[#600018] transition-colors shadow-md shadow-red-500/20" <?= ((int)$prod['stok'] <= 0) ? 'disabled' : '' ?>>
                                Beli Sekarang
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Tombol Wishlist -->
                    <form method="post" class="h-11">
                        <?= csrf_field() ?>
                        <button name="wishlist" value="1" class="btn-lift h-full px-5 rounded-full text-sm font-extrabold border-2 <?= $sudahWish ? 'border-[#800020] text-white bg-[#800020]' : 'border-[#efe6df] dark:border-[#2a2523] text-[#6f6764] dark:text-[#a39a96] hover:border-[#800020] hover:text-[#800020]' ?> transition-colors">
                            <?= $sudahWish ? '♥ Tersimpan' : '♡ Wishlist' ?>
                        </button>
                    </form>
                </div>

                <div class="flex items-center gap-3 mt-6 pt-5 border-t border-[#efe6df] dark:border-[#2a2523]">
                    <div class="w-12 h-12 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center text-xl font-black">
                        <?= $e(strtoupper(substr($prod['nama_toko'] ?? 'T', 0, 1))) ?>
                    </div>
                    <div>
                        <p class="font-extrabold text-[15px] text-[#1d1a1a] dark:text-white"><?= $e($prod['nama_toko'] ?? '-') ?></p>
                        <p class="text-xs text-[#6f6764] dark:text-[#a39a96] font-semibold mt-0.5">Penjual: <?= $e($prod['nama_penjual'] ?? '-') ?></p>
                    </div>
                    
                    <?php if ($userid !== (int)$prod['penjual_id']): ?>
                        <?php if ($uid > 0 && !empty($prod['penjual_id'])): ?>
                            <a href="lapor.php?userid=<?= (int)$prod['penjual_id'] ?>&productid=<?= $id ?>" class="ml-auto flex items-center justify-center w-10 h-10 rounded-full bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] text-[#6f6764] dark:text-[#a39a96] hover:bg-[#1d1a1a] hover:text-white hover:border-[#1d1a1a] transition-colors" title="Laporkan Penjual">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                            </a>
                        <?php else: ?>
                            <a href="Login.php" class="ml-auto flex items-center justify-center w-10 h-10 rounded-full bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] text-[#6f6764] dark:text-[#a39a96] hover:bg-[#1d1a1a] hover:text-white transition-colors" title="Masuk untuk melaporkan penjual">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                            </a>
                        <?php endif; ?>
                        <a href="chat.php<?= !empty($prod['penjual_id']) ? '?user=' . (int)$prod['penjual_id'] : '' ?>" class="flex items-center justify-center w-10 h-10 rounded-full bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] text-[#800020] hover:bg-[#800020] hover:text-white transition-colors" title="Chat Penjual">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- DESKRIPSI -->
        <div class="reveal bg-white dark:bg-[#1a1818] rounded-3xl p-5 sm:p-7 shadow-sm border border-[#efe6df] dark:border-[#2a2523] transition-colors">
            <h2 class="font-extrabold text-lg mb-3 text-[#1d1a1a] dark:text-white">Deskripsi Produk</h2>
            <p class="text-sm text-[#6f6764] dark:text-[#a39a96] leading-relaxed whitespace-pre-line"><?= $e($prod['deskripsi'] !== '' ? $prod['deskripsi'] : 'Belum ada deskripsi untuk produk ini.') ?></p>
        </div>

        <!-- RATING & ULASAN -->
        <div id="ulasan" class="reveal bg-white dark:bg-[#1a1818] rounded-3xl p-5 sm:p-7 shadow-sm border border-[#efe6df] dark:border-[#2a2523] transition-colors">
            <h2 class="font-extrabold text-lg mb-5 text-[#1d1a1a] dark:text-white">Penilaian & Ulasan <span class="text-[#6f6764] dark:text-[#a39a96] font-semibold">(<?= $e($totalUlasan) ?>)</span></h2>
            
            <div class="flex flex-col sm:flex-row gap-8 items-start bg-[#fdfaf7] dark:bg-[#121010] p-5 rounded-2xl border border-[#efe6df] dark:border-[#2a2523]">
                <div class="text-center shrink-0 w-full sm:w-auto">
                    <p class="text-5xl font-black text-[#1d1a1a] dark:text-white"><?= $e($avg) ?><span class="text-xl text-[#6f6764] dark:text-[#a39a96]">/5</span></p>
                    <div class="flex justify-center mt-2"><?= bintang($avg, 20) ?></div>
                </div>
                <div class="flex-1 w-full space-y-2">
                    <?php foreach ([5, 4, 3, 2, 1] as $b): $pct = $totalUlasan > 0 ? round($dist[$b] / $totalUlasan * 100) : 0; ?>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-8 font-bold text-[#1d1a1a] dark:text-white flex items-center gap-1"><?= $b ?><svg width="12" height="12" viewBox="0 0 24 24" fill="#ffd700"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                        <div class="flex-1 h-2.5 bg-[#efe6df] dark:bg-[#2a2523] rounded-full overflow-hidden"><div class="h-full bg-[#ffd700] rounded-full" style="width:<?= $pct ?>%"></div></div>
                        <span class="w-8 text-[#6f6764] dark:text-[#a39a96] text-xs font-semibold text-right"><?= $e($dist[$b]) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Form / status ulasan -->
            <div class="mt-6">
                <?php if ($uid <= 0): ?>
                    <div class="bg-[#fdfaf7] dark:bg-[#121010] p-4 rounded-2xl border border-[#efe6df] dark:border-[#2a2523] text-center">
                        <p class="text-sm text-[#6f6764] dark:text-[#a39a96]"><a href="Login.php" class="text-[#800020] font-extrabold hover:underline">Masuk ke akun</a> untuk memberikan ulasan, balasan, dan like.</p>
                    </div>
                <?php elseif ($myReview): ?>
                    <div class="bg-[#ffd700]/10 border border-[#ffd700]/50 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex-1">
                            <p class="font-extrabold text-[#1d1a1a] dark:text-white">Ulasanmu sudah terkirim</p>
                            <p class="text-sm text-[#6f6764] dark:text-[#a39a96] mt-0.5">Kamu bisa mengubah rating dan komentar lewat tombol Edit pada ulasanmu.</p>
                        </div>
                        <?php if (isset($myReview['rating'])): ?>
                            <button type="button" data-edit-review="<?= (int)$myReview['reviewid'] ?>" class="shrink-0 px-4 py-2 rounded-full bg-[#800020] hover:bg-[#600018] text-white text-xs font-extrabold transition-colors shadow-sm">Edit Ulasan Saya</button>
                        <?php endif; ?>
                    </div>
                <?php elseif (!$bolehUlas && $isSeller): ?>
                    <div class="bg-[#ffd700]/10 border border-[#ffd700]/40 p-4 rounded-2xl text-center">
                        <p class="text-sm text-[#6f6764] dark:text-[#a39a96]">Kamu melihat ulasan sebagai penjual. Gunakan tombol <strong class="text-[#800020] dark:text-[#ffd700]">Balas</strong> untuk menanggapi pembeli.</p>
                    </div>
                <?php elseif (!$bolehUlas): ?>
                    <div class="bg-[#fdfaf7] dark:bg-[#121010] p-4 rounded-2xl border border-[#efe6df] dark:border-[#2a2523] text-center">
                        <p class="text-sm text-[#6f6764] dark:text-[#a39a96]">Beli produk ini dulu untuk bisa memberikan ulasan.</p>
                    </div>
                <?php else: ?>
                    <p class="font-extrabold text-[#1d1a1a] dark:text-white mb-3">Tulis Ulasanmu</p>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                        <div class="rate-input mb-3 justify-start flex-row-reverse">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="baru-b<?= $i ?>" name="rating" value="<?= $i ?>"><label for="baru-b<?= $i ?>" class="p-1"><svg width="32" height="32" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></label>
                            <?php endfor; ?>
                        </div>
                        <textarea name="komentar" rows="3" maxlength="1000" required placeholder="Bagaimana rasa dan kualitas produk ini? (Hanya pembeli yang bisa mengulas)" class="w-full px-4 py-3 rounded-2xl border border-[#efe6df] dark:border-[#2a2523] bg-[#fdfaf7] dark:bg-[#121010] text-[#1d1a1a] dark:text-white text-sm outline-none focus:border-[#800020] transition-colors resize-none"></textarea>
                        <button name="kirim_ulasan" value="1" class="btn-lift btn-shine mt-3 bg-[#800020] hover:bg-[#600018] text-white text-sm font-extrabold px-6 py-3 rounded-full transition-colors shadow-md">Kirim Ulasan</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- List ulasan -->
            <div class="mt-8 space-y-5">
                <?php if (empty($ulasan)): ?>
                    <p class="text-sm text-[#6f6764] dark:text-[#a39a96] text-center py-4 italic">Belum ada ulasan. Jadilah yang pertama!</p>
                <?php else: foreach ($ulasan as $u):
                    $reviewid = (int)$u['reviewid'];
                    $isMine = $uid > 0 && $uid === (int)$u['userid'];
                    $liked = !empty($u['disukai']);
                    $likeCount = (int)($u['jumlah_like'] ?? 0);
                    $hasReply = !empty($u['replyid']);
                    $reviewDate = tanggalUlasan($u['tanggal_review'] ?? '');
                    $reviewEdited = !empty($u['diedit_pada']);
                    $replyDate = tanggalUlasan($u['tanggal_reply'] ?? '');
                    $replyEdited = !empty($u['balasan_diedit']);
                    $replyName = !empty($u['balasan_nama']) ? $u['balasan_nama'] : ($prod['nama_toko'] ?? 'Penjual');
                    $replyLabel = (($u['balasan_role'] ?? '') === 'admin') ? 'Balasan Admin' : 'Balasan Penjual';
                ?>
                    <div class="ulasan-card border-b border-[#efe6df] dark:border-[#2a2523] pb-5 last:border-0 last:pb-0" data-review-card data-reviewid="<?= $reviewid ?>">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center text-sm font-black shrink-0"><?= $e(inisialUlasan($u['nama_lengkap'] ?? '')) ?></div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="text-sm font-extrabold text-[#1d1a1a] dark:text-white"><?= $e($u['nama_lengkap']) ?></p>
                                    <?php if ($isMine): ?><span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-[#800020]/10 text-[#800020]">Ulasanmu</span><?php endif; ?>
                                    <?php if ($reviewEdited): ?><span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#efe6df] dark:bg-[#2a2523] text-[#6f6764] dark:text-[#a39a96]">Diedit</span><?php endif; ?>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 mt-1">
                                    <span class="text-xs text-[#6f6764] dark:text-[#a39a96] font-medium"><?= $e($reviewDate) ?></span>
                                    <span class="flex bg-[#fdfaf7] dark:bg-[#121010] px-2 py-0.5 rounded-lg border border-[#efe6df] dark:border-[#2a2523]"><?= bintang((int)$u['rating'], 13) ?></span>
                                </div>
                            </div>
                        </div>

                        <p class="text-sm text-[#1d1a1a] dark:text-[#fdfaf7] mt-3 leading-relaxed whitespace-pre-line"><?= $e($u['komentar']) ?></p>

                        <!-- Aksi ulasan -->
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <?php if ($uid > 0): ?>
                                <form method="post" action="ulasan_aksi.php" class="ulasan-like-form inline-flex">
                        <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="like_ulasan">
                                    <input type="hidden" name="reviewid" value="<?= $reviewid ?>">
                                    <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                                    <button type="submit" class="ulasan-like inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition disabled:opacity-60 disabled:cursor-wait" data-liked="<?= $liked ? '1' : '0' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>" aria-label="Suka ulasan ini">
                                        <svg width="15" height="15" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                        <span data-like-count><?= $likeCount ?></span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="Login.php" class="ulasan-like inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition" data-liked="0" title="Masuk untuk menyukai ulasan" aria-label="Suka ulasan ini">
                                    <svg width="15" height="15" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                    <span><?= $likeCount ?></span>
                                </a>
                            <?php endif; ?>

                            <?php if ($isSeller && !$hasReply): ?>
                                <button type="button" data-reply-toggle="<?= $reviewid ?>" class="inline-flex items-center gap-1.5 rounded-full border border-[#ffd700]/60 bg-[#ffd700]/20 px-3 py-1.5 text-xs font-bold text-[#800020] dark:text-[#ffd700] hover:bg-[#ffd700]/30 transition-colors">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                    Balas
                                </button>
                            <?php endif; ?>

                            <?php if ($isMine): ?>
                                <button type="button" data-edit-review="<?= $reviewid ?>" class="inline-flex items-center gap-1.5 rounded-full border border-[#efe6df] dark:border-[#2a2523] px-3 py-1.5 text-xs font-bold text-[#6f6764] dark:text-[#a39a96] hover:border-[#800020] hover:text-[#800020] transition-colors">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    Edit
                                </button>
                            <?php endif; ?>

                            <?php if ($isMine || $isAdmin): ?>
                                <form method="post" action="ulasan_aksi.php" class="ulasan-delete-form inline-flex" data-confirm="Hapus ulasan ini?">
                        <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="hapus_ulasan">
                                    <input type="hidden" name="reviewid" value="<?= $reviewid ?>">
                                    <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-[#800020]/25 px-3 py-1.5 text-xs font-bold text-[#800020] hover:bg-[#800020]/5 transition-colors">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                        Hapus
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php if ($isMine): ?>
                            <!-- Form edit ulasan -->
                            <form method="post" action="ulasan_aksi.php" class="ulasan-edit-form hidden mt-4 bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] rounded-2xl p-4">
                        <?= csrf_field() ?>
                                <input type="hidden" name="action" value="edit_ulasan">
                                <input type="hidden" name="reviewid" value="<?= $reviewid ?>">
                                <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                                <p class="text-xs font-extrabold text-[#6f6764] dark:text-[#a39a96] mb-2">Edit ulasanmu</p>
                                <div class="rate-input mb-3">
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="edit-<?= $reviewid ?>-b<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int)$u['rating'] === $i ? 'checked' : '' ?>><label for="edit-<?= $reviewid ?>-b<?= $i ?>" class="p-1"><svg width="28" height="28" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></label>
                                    <?php endfor; ?>
                                </div>
                                <textarea name="komentar" rows="3" maxlength="1000" required class="w-full px-4 py-3 rounded-2xl border border-[#efe6df] dark:border-[#2a2523] bg-white dark:bg-[#1a1818] text-[#1d1a1a] dark:text-white text-sm outline-none focus:border-[#800020] transition-colors resize-none"><?= $e($u['komentar']) ?></textarea>
                                <div class="flex flex-wrap gap-2 mt-3">
                                    <button type="submit" class="bg-[#800020] hover:bg-[#600018] text-white text-xs font-extrabold px-5 py-2.5 rounded-full transition-colors shadow-sm">Simpan Perubahan</button>
                                    <button type="button" data-cancel-edit class="border border-[#efe6df] dark:border-[#2a2523] text-[#6f6764] dark:text-[#a39a96] text-xs font-bold px-5 py-2.5 rounded-full hover:border-[#800020] hover:text-[#800020] transition-colors">Batal</button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <?php if ($hasReply): ?>
                            <!-- Balasan penjual -->
                            <div class="mt-3 rounded-2xl bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] p-3.5 sm:p-4" style="border-left:4px solid #ffd700;" data-reply-block>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wide text-[#800020] dark:text-[#ffd700] bg-[#ffd700]/25 px-2 py-0.5 rounded-full"><?= $e($replyLabel) ?></span>
                                    <span class="text-xs font-extrabold text-[#1d1a1a] dark:text-white"><?= $e($replyName) ?></span>
                                    <span class="ml-auto text-[11px] text-[#6f6764] dark:text-[#a39a96] font-medium"><?= $e($replyDate) ?></span>
                                </div>
                                <p class="text-sm text-[#1d1a1a] dark:text-[#fdfaf7] mt-2 leading-relaxed whitespace-pre-line"><?= $e($u['balasan']) ?></p>
                                <div class="flex flex-wrap items-center gap-3 mt-2">
                                    <?php if ($replyEdited): ?><span class="text-[10px] italic text-[#6f6764] dark:text-[#a39a96]">Diedit</span><?php endif; ?>
                                    <?php if ($isSeller): ?>
                                        <button type="button" data-edit-reply="<?= $reviewid ?>" class="text-[11px] font-bold text-[#6f6764] dark:text-[#a39a96] hover:text-[#800020] transition-colors">Edit balasan</button>
                                        <form method="post" action="ulasan_aksi.php" class="ulasan-delete-form inline-flex" data-confirm="Hapus balasan ini?">
                        <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus_balasan">
                                            <input type="hidden" name="reviewid" value="<?= $reviewid ?>">
                                            <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                                            <button type="submit" class="text-[11px] font-bold text-[#800020] hover:underline">Hapus balasan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($isSeller): ?>
                            <!-- Form balasan penjual -->
                            <form method="post" action="ulasan_aksi.php" class="ulasan-reply-form hidden mt-3 bg-[#ffd700]/10 border border-[#ffd700]/40 rounded-2xl p-4" data-reviewid="<?= (int) $reviewid ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="simpan_balasan">
                                <input type="hidden" name="reviewid" value="<?= $reviewid ?>">
                                <input type="hidden" name="csrf" value="<?= $e($ulasanCsrf) ?>">
                                <p class="text-xs font-extrabold text-[#800020] dark:text-[#ffd700] mb-2"><?= $hasReply ? 'Edit balasan untuk' : 'Balas ulasan' ?> <?= $e($u['nama_lengkap']) ?></p>
                                <textarea name="isi" rows="2" maxlength="500" required placeholder="Tulis balasan sebagai penjual..." class="w-full px-4 py-3 rounded-2xl border border-[#efe6df] dark:border-[#2a2523] bg-white dark:bg-[#1a1818] text-[#1d1a1a] dark:text-white text-sm outline-none focus:border-[#800020] transition-colors resize-none"><?= $hasReply ? $e($u['balasan']) : '' ?></textarea>
                                <div class="flex flex-wrap gap-2 mt-3">
                                    <button type="submit" class="bg-[#800020] hover:bg-[#600018] text-white text-xs font-extrabold px-5 py-2.5 rounded-full transition-colors shadow-sm"><?= $hasReply ? 'Simpan Balasan' : 'Kirim Balasan' ?></button>
                                    <button type="button" data-cancel-reply class="border border-[#efe6df] dark:border-[#2a2523] text-[#6f6764] dark:text-[#a39a96] text-xs font-bold px-5 py-2.5 rounded-full hover:border-[#800020] hover:text-[#800020] transition-colors">Batal</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- TERKAIT -->
        <?php if (!empty($terkait)): ?>
        <div class="reveal bg-white dark:bg-[#1a1818] rounded-3xl p-5 sm:p-7 shadow-sm border border-[#efe6df] dark:border-[#2a2523] transition-colors">
            <h2 class="font-extrabold text-lg mb-4 text-[#1d1a1a] dark:text-white">Produk Terkait</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php foreach ($terkait as $t): ?>
                    <a href="detailproduk.php?id=<?= (int)$t['productid'] ?>" class="group bg-[#fdfaf7] dark:bg-[#121010] border border-[#efe6df] dark:border-[#2a2523] rounded-2xl overflow-hidden hover:border-[#800020] dark:hover:border-[#800020] transition-all hover:-translate-y-1">
                        <div class="aspect-square overflow-hidden relative">
                            <img loading="lazy" src="<?= $e($t['foto_produk']) ?>" onerror="this.onerror=null;this.src='<?= $placeholder ?>';" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" alt="<?= $e($t['nama_produk']) ?>">
                        </div>
                        <div class="p-4">
                            <p class="text-sm font-bold text-[#1d1a1a] dark:text-white truncate mb-1"><?= $e($t['nama_produk']) ?></p>
                            <p class="text-sm font-black text-[#800020]"><?= rupiah($t['harga']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <div id="ulasan-toast" class="fixed left-1/2 -translate-x-1/2 bottom-6 z-[70] bg-[#1d1a1a] text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow-xl opacity-0 pointer-events-none transition-opacity duration-200" role="status" aria-live="polite"></div>

    <script>
        document.querySelectorAll('.thumb').forEach(t => {
            t.addEventListener('click', () => {
                document.getElementById('fotoUtama').src = t.dataset.src;
                document.querySelectorAll('.thumb').forEach(x => x.classList.remove('aktif'));
                t.classList.add('aktif');
            });
        });

        (function () {
            const productId = <?= (int)$id ?>;
            const toast = document.getElementById('ulasan-toast');
            let toastTimer = null;

            function showToast(message, isError) {
                if (!toast) return;
                toast.textContent = message;
                toast.style.backgroundColor = isError ? '#800020' : '#1d1a1a';
                toast.classList.remove('opacity-0');
                toast.classList.add('opacity-100');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function () {
                    toast.classList.add('opacity-0');
                    toast.classList.remove('opacity-100');
                }, 2800);
            }

            function reviewCard(reviewid) {
                if (!/^\d+$/.test(String(reviewid))) return null;
                return document.querySelector('[data-review-card][data-reviewid="' + reviewid + '"]');
            }

            async function postForm(form) {
                const endpoint = form.getAttribute('action') || 'ulasan_aksi.php';
                const response = await fetch(endpoint, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => null);

                if (response.status === 401) {
                    window.location.href = 'Login.php';
                    throw new Error(data && data.message ? data.message : 'Silakan login terlebih dahulu.');
                }

                if (!response.ok || !data || !data.ok) {
                    throw new Error(data && data.message ? data.message : 'Terjadi kesalahan. Coba lagi.');
                }

                return data;
            }

            function reloadReviews(focusId) {
                if (focusId) {
                    sessionStorage.setItem('ulasan-focus', String(focusId));
                }
                window.location.href = 'detailproduk.php?id=' + productId + '#ulasan';
            }

            function toggleForm(button, selector, openAttr) {
                const card = reviewCard(button.getAttribute(openAttr));
                if (!card) return;
                const form = card.querySelector(selector);
                if (!form) return;

                const willOpen = form.classList.contains('hidden');
                form.classList.toggle('hidden');
                button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

                if (willOpen) {
                    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    const textarea = form.querySelector('textarea');
                    if (textarea) setTimeout(function () { textarea.focus(); }, 250);
                }
            }

            document.querySelectorAll('[data-edit-review]').forEach(function (button) {
                button.addEventListener('click', function () {
                    toggleForm(button, '.ulasan-edit-form', 'data-edit-review');
                });
            });

            document.querySelectorAll('[data-cancel-edit]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const form = button.closest('.ulasan-edit-form');
                    if (form) form.classList.add('hidden');
                });
            });

            document.querySelectorAll('[data-reply-toggle], [data-edit-reply]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const attr = button.hasAttribute('data-reply-toggle') ? 'data-reply-toggle' : 'data-edit-reply';
                    toggleForm(button, '.ulasan-reply-form', attr);
                });
            });

            document.querySelectorAll('[data-cancel-reply]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const form = button.closest('.ulasan-reply-form');
                    if (form) form.classList.add('hidden');
                });
            });

            document.querySelectorAll('.ulasan-like-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (form.dataset.busy === '1') return;
                    form.dataset.busy = '1';

                    const button = form.querySelector('.ulasan-like');
                    const count = form.querySelector('[data-like-count]');
                    if (button) button.disabled = true;

                    try {
                        const data = await postForm(form);
                        if (button) {
                            button.dataset.liked = data.liked ? '1' : '0';
                            button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                        }
                        if (count) count.textContent = data.likes;
                    } catch (error) {
                        showToast(error.message, true);
                    } finally {
                        form.dataset.busy = '0';
                        if (button) button.disabled = false;
                    }
                });
            });

            document.querySelectorAll('.ulasan-delete-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (form.dataset.busy === '1') return;
                    if (!window.confirm(form.dataset.confirm || 'Hapus data ini?')) return;
                    form.dataset.busy = '1';

                    const button = form.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;

                    try {
                        const data = await postForm(form);
                        showToast(data.message || 'Berhasil dihapus.');
                        setTimeout(function () { reloadReviews(); }, 550);
                    } catch (error) {
                        showToast(error.message, true);
                        form.dataset.busy = '0';
                        if (button) button.disabled = false;
                    }
                });
            });

            document.querySelectorAll('.ulasan-edit-form, .ulasan-reply-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (form.dataset.busy === '1') return;
                    form.dataset.busy = '1';

                    const button = form.querySelector('button[type="submit"]');
                    if (button) button.disabled = true;

                    const card = form.closest('[data-review-card]');
                    const reviewid = form.dataset.reviewid || (card ? card.dataset.reviewid : '');

                    try {
                        const data = await postForm(form);
                        showToast(data.message || 'Tersimpan.');
                        setTimeout(function () { reloadReviews(reviewid); }, 550);
                    } catch (error) {
                        showToast(error.message, true);
                        form.dataset.busy = '0';
                        if (button) button.disabled = false;
                    }
                });
            });

            const focusId = sessionStorage.getItem('ulasan-focus');
            if (focusId) {
                sessionStorage.removeItem('ulasan-focus');
                const card = reviewCard(focusId);
                if (card) {
                    setTimeout(function () {
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        card.style.boxShadow = '0 0 0 3px rgba(255, 215, 0, .8)';
                        card.style.borderRadius = '16px';
                        setTimeout(function () { card.style.boxShadow = ''; }, 1800);
                    }, 200);
                }
            }
        })();
    </script>
</body>
</html>