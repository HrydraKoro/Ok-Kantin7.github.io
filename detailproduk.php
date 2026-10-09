<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: Home.php"); exit; }

// --- Produk + kategori + toko + penjual ---
$p = $conn->prepare("SELECT p.*, c.nama_kategori, s.nama_toko, s.storeid, s.userid AS penjual_id, u.nama_lengkap AS nama_penjual
                     FROM products p
                     LEFT JOIN categories c ON c.categoryid = p.categoryid
                     LEFT JOIN stores s ON s.storeid = p.storeid
                     LEFT JOIN users u ON u.userid = s.userid
                     WHERE p.productid = ? AND p.status = 'aktif' LIMIT 1");
$p->bind_param("i", $id);
$p->execute();
$prod = $p->get_result()->fetch_assoc();
$p->close();
if (!$prod) { header("Location: Home.php"); exit; }

// --- Semua foto (galeri) ---
$fotos = [];
$g = $conn->prepare("SELECT nama_file FROM product_images WHERE productid = ? ORDER BY foto_utama DESC");
$g->bind_param("i", $id);
$g->execute();
$r = $g->get_result();
while ($row = $r->fetch_assoc()) $fotos[] = $row['nama_file'];
$g->close();
if (empty($fotos) && !empty($prod['foto_produk'])) $fotos[] = $prod['foto_produk'];
if (empty($fotos)) $fotos[] = 'https://via.placeholder.com/400x400?text=Skajumart';

// --- Rating: rata-rata, total, distribusi ---
$avg = 0; $totalUlasan = 0; $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$rs = $conn->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS total FROM reviews WHERE productid = ?");
$rs->bind_param("i", $id); $rs->execute();
if ($rr = $rs->get_result()->fetch_assoc()) { $avg = round((float)$rr['avg_r'], 1); $totalUlasan = (int)$rr['total']; }
$rs->close();
$rd = $conn->prepare("SELECT rating, COUNT(*) AS c FROM reviews WHERE productid = ? GROUP BY rating");
$rd->bind_param("i", $id); $rd->execute();
$rrd = $rd->get_result();
while ($row = $rrd->fetch_assoc()) $dist[(int)$row['rating']] = (int)$row['c'];
$rd->close();

// --- Terjual ---
$terjual = 0;
$t = $conn->prepare("SELECT COALESCE(SUM(jumlah),0) AS tj FROM order_items WHERE productid = ?");
$t->bind_param("i", $id); $t->execute();
$terjual = (int)$t->get_result()->fetch_assoc()['tj'];
$t->close();

// --- Daftar ulasan ---
$ulasan = [];
$lu = $conn->prepare("SELECT r.rating, r.komentar, r.tanggal_review, u.nama_lengkap
                      FROM reviews r JOIN users u ON u.userid = r.userid
                      WHERE r.productid = ? ORDER BY r.reviewid DESC LIMIT 20");
$lu->bind_param("i", $id); $lu->execute();
$res = $lu->get_result();
while ($row = $res->fetch_assoc()) $ulasan[] = $row;
$lu->close();

$userid = $_SESSION['userid'] ?? $_SESSION['UserID'] ?? null;
$msg = ''; $err = '';

// --- Wishlist (toggle, wajib login) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist'])) {
    if ($userid === null) { header("Location: Login.php"); exit; }
    $uid = (int)$userid;
    $cw = $conn->prepare("SELECT wishlistid FROM wishlist WHERE userid = ? AND productid = ? LIMIT 1");
    $cw->bind_param("ii", $uid, $id); $cw->execute();
    $ada = $cw->get_result()->fetch_assoc(); $cw->close();
    if ($ada) {
        $d = $conn->prepare("DELETE FROM wishlist WHERE wishlistid = ?");
        $d->bind_param("i", $ada['wishlistid']); $d->execute(); $d->close();
        $msg = 'Dihapus dari wishlist.';
    } else {
        $ins = $conn->prepare("INSERT INTO wishlist (userid, productid) VALUES (?, ?)");
        if ($ins->bind_param("ii", $uid, $id) && $ins->execute()) $msg = 'Ditambahkan ke wishlist!';
        else $err = 'Gagal wishlist (mungkin sudah ada).';
        $ins->close();
    }
}
$sudahWish = false;
if ($userid !== null) {
    $cw = $conn->prepare("SELECT 1 FROM wishlist WHERE userid = ? AND productid = ? LIMIT 1");
    $cw->bind_param("ii", $userid, $id); $cw->execute();
    $sudahWish = (bool)$cw->get_result()->fetch_assoc(); $cw->close();
}

// --- Kirim ulasan (wajib login + wajib pernah beli) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    if ($userid === null) { header("Location: Login.php"); exit; }
    $uid = (int)$userid;
    $rating = (int)($_POST['rating'] ?? 0);
    $komentar = trim($_POST['komentar'] ?? '');
    if ($rating < 1 || $rating > 5) $err = 'Pilih bintang 1–5.';
    elseif ($komentar === '') $err = 'Tulis ulasanmu dulu.';
    else {
        $cek = $conn->prepare("SELECT reviewid FROM reviews WHERE userid = ? AND productid = ? LIMIT 1");
        $cek->bind_param("ii", $uid, $id); $cek->execute();
        if ($cek->get_result()->fetch_assoc()) { $err = 'Kamu sudah mengulas produk ini.'; }
        else {
            // Cari order milik user yang berisi produk ini (syarat ala Shopee)
            $co = $conn->prepare("SELECT o.orderid FROM orders o JOIN order_items oi ON oi.orderid = o.orderid WHERE o.userid = ? AND oi.productid = ? ORDER BY o.orderid DESC LIMIT 1");
            $co->bind_param("ii", $uid, $id); $co->execute();
            $ord = $co->get_result()->fetch_assoc(); $co->close();
            if (!$ord) { $err = 'Beli produk ini dulu untuk bisa mengulas.'; }
            else {
                $ins = $conn->prepare("INSERT INTO reviews (productid, userid, orderid, rating, komentar) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param("iiiis", $id, $uid, $ord['orderid'], $rating, $komentar);
                if ($ins->execute()) {
                    $msg = 'Ulasan terkirim, terima kasih!';
                    header("Location: detailproduk.php?id=" . $id);
                    exit;
                } else $err = 'Gagal menyimpan ulasan.';
                $ins->close();
            }
        }
        $cek->close();
    }
}

// --- Produk terkait (kategori sama) ---
$terkait = [];
$tr = $conn->prepare("SELECT productid, nama_produk, harga, foto_produk FROM products WHERE status = 'aktif' AND categoryid = ? AND productid <> ? LIMIT 4");
$tr->bind_param("ii", $prod['categoryid'], $id); $tr->execute();
$rt = $tr->get_result();
while ($row = $rt->fetch_assoc()) $terkait[] = $row;
$tr->close();

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function bintang($n, $size = 16) {
    $h = '';
    for ($i = 1; $i <= 5; $i++) {
        $fill = ($i <= round($n)) ? '#ffd700' : 'rgba(0,0,0,.15)';
        $h .= '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
    }
    return $h;
}
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($prod['nama_produk']) ?> | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .thumb { width: 72px; height: 72px; object-fit: cover; border-radius: 12px; border: 2px solid transparent; cursor: pointer; }
        .thumb.aktif { border-color: #800020; }
        .rate-input input { display: none; }
        .rate-input label { cursor: pointer; }
        .rate-input svg { fill: rgba(0,0,0,.15); transition: transform .1s; }
        .rate-input label:hover svg, .rate-input label:hover ~ label svg { fill: #ffd700; }
        .rate-input { display: flex; flex-direction: row-reverse; justify-content: flex-end; }
        .rate-input input:checked ~ label svg { fill: #ffd700; }
    </style>
</head>
<body class="bg-black/5 text-black min-h-screen">

    <div class="max-w-5xl mx-auto px-4 py-6 space-y-5">

        <a href="Home.php" class="inline-flex items-center gap-2 text-sm font-bold text-[#800020] bg-white border border-black/10 hover:border-[#800020] px-4 py-2 rounded-2xl shadow-sm transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Kembali Beranda
        </a>

        <p class="text-xs text-black/50">
            <a href="Home.php" class="hover:text-[#800020]">Home</a> /
            <a href="Home.php?kat=<?= urlencode($prod['nama_kategori'] ?? '') ?>" class="hover:text-[#800020]"><?= $e($prod['nama_kategori'] ?? '-') ?></a> /
            <strong class="text-black/70"><?= $e($prod['nama_produk']) ?></strong>
        </p>

        <?php if ($msg): ?><div class="px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div><?php endif; ?>

        <!-- ATAS: foto + info -->
        <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-sm border border-black/10 grid grid-cols-1 md:grid-cols-2 gap-7">
            <div>
                <img id="fotoUtama" src="<?= $e($fotos[0]) ?>" class="w-full aspect-square object-cover rounded-2xl border border-black/10" alt="<?= $e($prod['nama_produk']) ?>">
                <?php if (count($fotos) > 1): ?>
                <div class="flex gap-2 mt-3 flex-wrap">
                    <?php foreach ($fotos as $i => $f): ?>
                        <img src="<?= $e($f) ?>" data-src="<?= $e($f) ?>" class="thumb<?= $i === 0 ? ' aktif' : '' ?>" alt="Foto <?= $i + 1 ?>">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold leading-snug"><?= $e($prod['nama_produk']) ?></h1>
                <div class="flex items-center gap-3 mt-2 text-sm">
                    <span class="flex items-center gap-1 font-bold"><?= $e($avg) ?> <span class="flex"><?= bintang($avg, 14) ?></span></span>
                    <span class="text-black/30">|</span>
                    <span class="text-black/50"><?= $e($totalUlasan) ?> ulasan</span>
                    <span class="text-black/30">|</span>
                    <span class="text-black/50">Terjual <?= $e($terjual) ?></span>
                </div>
                <p class="text-3xl font-extrabold text-[#800020] mt-4"><?= rupiah($prod['harga']) ?></p>
                <div class="grid grid-cols-2 gap-3 mt-4 text-sm">
                    <div class="bg-black/5 rounded-2xl px-4 py-3"><p class="text-xs text-black/40">Stok</p><p class="font-bold"><?= (int)$prod['stok'] ?></p></div>
                    <div class="bg-black/5 rounded-2xl px-4 py-3"><p class="text-xs text-black/40">Kategori</p><p class="font-bold"><?= $e($prod['nama_kategori'] ?? '-') ?></p></div>
                </div>
                <div class="flex flex-wrap gap-2.5 mt-5 items-center">
                    <form method="post" action="mulaiberjalan.php" class="flex items-center gap-2">
                        <input type="hidden" name="productid" value="<?= (int)$prod['productid'] ?>">
                        <input type="number" name="jumlah" value="1" min="1" max="<?= max(1, (int)$prod['stok']) ?>" class="w-16 px-2.5 py-2.5 rounded-2xl border-2 border-black/10 text-sm font-bold text-center outline-none">
                        <button name="tambah" value="1" class="px-5 py-2.5 rounded-2xl text-sm font-bold text-white transition hover:opacity-90" style="background-color:#800020;" <?= ((int)$prod['stok'] <= 0) ? 'disabled' : '' ?>>+ Keranjang</button>
                    </form>
                    <form method="post">
                        <button name="wishlist" value="1" class="px-5 py-2.5 rounded-2xl text-sm font-bold border-2 <?= $sudahWish ? 'border-[#800020] text-[#800020] bg-red-50' : 'border-black/10 text-black/60 hover:border-[#800020] hover:text-[#800020]' ?> transition">
                            <?= $sudahWish ? '♥ Di Wishlist' : '♡ Wishlist' ?>
                        </button>
                    </form>
                    <a href="chat.php<?= !empty($prod['penjual_id']) ? '?user=' . (int)$prod['penjual_id'] : '' ?>" class="px-5 py-2.5 rounded-2xl text-sm font-bold text-white transition hover:opacity-90" style="background-color:#800020;">Chat Penjual</a>
                </div>
                <div class="flex items-center gap-3 mt-5 pt-5 border-t border-black/10">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-[#800020] to-black text-white flex items-center justify-center font-extrabold">
                        <?= $e(strtoupper(substr($prod['nama_toko'] ?? 'T', 0, 1))) ?>
                    </div>
                    <div>
                        <p class="font-bold text-sm"><?= $e($prod['nama_toko'] ?? '-') ?></p>
                        <p class="text-xs text-black/40">Oleh <?= $e($prod['nama_penjual'] ?? '-') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- DESKRIPSI -->
        <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-sm border border-black/10">
            <h2 class="font-extrabold mb-3">Deskripsi Produk</h2>
            <p class="text-sm text-black/60 leading-relaxed whitespace-pre-line"><?= $e($prod['deskripsi'] !== '' ? $prod['deskripsi'] : 'Belum ada deskripsi untuk produk ini.') ?></p>
        </div>

        <!-- RATING & ULASAN -->
        <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-sm border border-black/10">
            <h2 class="font-extrabold mb-4">Penilaian & Ulasan (<?= $e($totalUlasan) ?>)</h2>
            <div class="flex flex-col sm:flex-row gap-6 items-start">
                <div class="text-center shrink-0">
                    <p class="text-5xl font-extrabold"><?= $e($avg) ?><span class="text-lg text-black/40">/5</span></p>
                    <div class="flex justify-center mt-1"><?= bintang($avg) ?></div>
                </div>
                <div class="flex-1 w-full space-y-1.5">
                    <?php foreach ([5, 4, 3, 2, 1] as $b): $pct = $totalUlasan > 0 ? round($dist[$b] / $totalUlasan * 100) : 0; ?>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-6 font-bold"><?= $b ?>★</span>
                        <div class="flex-1 h-2 bg-black/5 rounded-full overflow-hidden"><div class="h-full bg-[#ffd700]" style="width:<?= $pct ?>%"></div></div>
                        <span class="w-8 text-black/40"><?= $e($dist[$b]) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Form ulasan -->
            <form method="post" class="mt-6 pt-5 border-t border-black/10">
                <p class="font-bold text-sm mb-2">Tulis Ulasanmu</p>
                <?php if ($userid === null): ?>
                    <p class="text-sm text-black/50"><a href="Login.php" class="text-[#800020] font-bold">Login dulu</a> untuk mengulas.</p>
                <?php else: ?>
                    <div class="rate-input mb-2">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="b<?= $i ?>" name="rating" value="<?= $i ?>"><label for="b<?= $i ?>"><svg width="28" height="28" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></label>
                        <?php endfor; ?>
                    </div>
                    <textarea name="komentar" rows="2" placeholder="Bagaimana produknya? (hanya yang sudah membeli yang bisa mengulas)" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]"></textarea>
                    <button name="kirim_ulasan" value="1" class="mt-2 bg-[#800020] hover:bg-[#4a0013] text-white text-sm font-bold px-5 py-2.5 rounded-2xl transition">Kirim Ulasan</button>
                <?php endif; ?>
            </form>

            <!-- List ulasan -->
            <div class="mt-5 space-y-4">
                <?php if (empty($ulasan)): ?>
                    <p class="text-sm text-black/40">Belum ada ulasan. Jadilah yang pertama!</p>
                <?php else: foreach ($ulasan as $u): ?>
                    <div class="border-b border-black/10 pb-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center text-xs font-extrabold"><?= $e(strtoupper(substr($u['nama_lengkap'], 0, 1))) ?></div>
                            <div>
                                <p class="text-sm font-bold"><?= $e($u['nama_lengkap']) ?></p>
                                <p class="text-[11px] text-black/40"><?= $e(date('d M Y', strtotime($u['tanggal_review']))) ?></p>
                            </div>
                        </div>
                        <div class="flex mt-1.5"><?= bintang((int)$u['rating'], 13) ?></div>
                        <p class="text-sm text-black/60 mt-1"><?= $e($u['komentar']) ?></p>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- TERKAIT -->
        <?php if (!empty($terkait)): ?>
        <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-sm border border-black/10">
            <h2 class="font-extrabold mb-4">Produk Terkait</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php foreach ($terkait as $t): ?>
                    <a href="detailproduk.php?id=<?= (int)$t['productid'] ?>" class="border border-black/10 rounded-2xl overflow-hidden hover:shadow-md transition">
                        <img src="<?= $e($t['foto_produk'] ?: 'https://via.placeholder.com/200x200?text=Skajumart') ?>" class="w-full aspect-square object-cover" alt="<?= $e($t['nama_produk']) ?>">
                        <div class="p-3">
                            <p class="text-sm font-semibold truncate"><?= $e($t['nama_produk']) ?></p>
                            <p class="text-sm font-extrabold text-[#800020]"><?= rupiah($t['harga']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    <script>
        document.querySelectorAll('.thumb').forEach(t => {
            t.addEventListener('click', () => {
                document.getElementById('fotoUtama').src = t.dataset.src;
                document.querySelectorAll('.thumb').forEach(x => x.classList.remove('aktif'));
                t.classList.add('aktif');
            });
        });
    </script>
</body>
</html>
