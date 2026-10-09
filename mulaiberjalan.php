<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

// Alamat tersimpan user (prefill checkout)
$alamatSaya = '';
$au = $conn->prepare("SELECT alamat FROM users WHERE userid = ? LIMIT 1");
if ($au) {
    $au->bind_param("i", $userid);
    $au->execute();
    $alamatSaya = $au->get_result()->fetch_assoc()['alamat'] ?? '';
    $au->close();
}

$msg = ''; $err = '';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

// --- Aksi keranjang (disimpan di session, tanpa tabel tambahan) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['tambah'])) {
        $pid = (int)($_POST['productid'] ?? 0);
        $jml = max(1, (int)($_POST['jumlah'] ?? 1));
        $p = $conn->prepare("SELECT stok FROM products WHERE productid = ? AND status = 'aktif' LIMIT 1");
        $p->bind_param("i", $pid); $p->execute();
        $row = $p->get_result()->fetch_assoc(); $p->close();
        if (!$row) $err = 'Produk tidak tersedia.';
        elseif ($row['stok'] < $jml + ($_SESSION['keranjang'][$pid] ?? 0)) $err = 'Stok tidak cukup (sisa ' . (int)$row['stok'] . ').';
        else { $_SESSION['keranjang'][$pid] = ($_SESSION['keranjang'][$pid] ?? 0) + $jml; $msg = 'Masuk keranjang!'; }
    } elseif (isset($_POST['ubah'])) {
        $pid = (int)($_POST['productid'] ?? 0);
        $jml = max(0, (int)($_POST['jumlah'] ?? 0));
        if ($jml <= 0) unset($_SESSION['keranjang'][$pid]);
        else $_SESSION['keranjang'][$pid] = $jml;
    } elseif (isset($_POST['hapus'])) {
        unset($_SESSION['keranjang'][(int)($_POST['productid'] ?? 0)]);
    } elseif (isset($_POST['checkout'])) {
        $alamat = trim($_POST['alamat'] ?? '');
        $metode = trim($_POST['metode'] ?? 'COD');
        if (empty($_SESSION['keranjang'])) $err = 'Keranjang masih kosong.';
        elseif ($alamat === '') $err = 'Alamat pengiriman wajib diisi.';
        else {
            $ids = array_keys($_SESSION['keranjang']);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids));
            $s = $conn->prepare("SELECT productid, nama_produk, harga, stok FROM products WHERE productid IN ($in) AND status = 'aktif'");
            $s->bind_param($types, ...$ids); $s->execute();
            $res = $s->get_result();
            $items = []; $total = 0;
            while ($r = $res->fetch_assoc()) {
                $qty = $_SESSION['keranjang'][$r['productid']] ?? 0;
                if ($qty <= 0) continue;
                if ($r['stok'] < $qty) { $err = 'Stok "' . $r['nama_produk'] . '" kurang (sisa ' . (int)$r['stok'] . ').'; break; }
                $r['qty'] = $qty;
                $items[] = $r;
                $total += (float)$r['harga'] * $qty;
            }
            $s->close();
            if ($err === '' && empty($items)) $err = 'Keranjang masih kosong.';
            if ($err === '' && $total > 0) {
                $nomor = 'SKJ-' . date('YmdHis') . '-' . rand(100, 999);
                $st = 'menunggu_pembayaran';
                $o = $conn->prepare("INSERT INTO orders (userid, nomor_pesanan, total_harga, alamat_pengiriman, metode_pembayaran, status) VALUES (?, ?, ?, ?, ?, ?)");
                $o->bind_param("isdsss", $userid, $nomor, $total, $alamat, $metode, $st);
                if ($o->execute()) {
                    $oid = $o->insert_id; $o->close();
                    foreach ($items as $it) {
                        $sub = (float)$it['harga'] * $it['qty'];
                        $oi = $conn->prepare("INSERT INTO order_items (orderid, productid, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)");
                        $oi->bind_param("iiidd", $oid, $it['productid'], $it['qty'], $it['harga'], $sub);
                        $oi->execute(); $oi->close();
                        $up = $conn->prepare("UPDATE products SET stok = stok - ? WHERE productid = ?");
                        $up->bind_param("ii", $it['qty'], $it['productid']); $up->execute(); $up->close();
                    }
                    $py = $conn->prepare("INSERT INTO payments (orderid, metode_pembayaran, jumlah_bayar, status) VALUES (?, ?, ?, 'menunggu')");
                    $py->bind_param("isd", $oid, $metode, $total); $py->execute(); $py->close();
                    $_SESSION['keranjang'] = [];
                    header("Location: detailpenjualan.php?id=" . $oid . "&baru=1");
                    exit;
                } else $err = 'Checkout gagal, coba lagi.';
            }
        }
    }
}

// --- Tampilkan isi keranjang ---
$cart = []; $total = 0;
if (!empty($_SESSION['keranjang'])) {
    $ids = array_keys($_SESSION['keranjang']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $s = $conn->prepare("SELECT productid, nama_produk, harga, stok, foto_produk FROM products WHERE productid IN ($in)");
    $s->bind_param($types, ...$ids); $s->execute();
    $res = $s->get_result();
    while ($r = $res->fetch_assoc()) {
        $r['qty'] = $_SESSION['keranjang'][$r['productid']] ?? 0;
        if ($r['qty'] > 0) { $cart[] = $r; $total += (float)$r['harga'] * $r['qty']; }
    }
    $s->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: "Segoe UI", Arial, sans-serif; }</style>
</head>
<body class="bg-[#f8f6f0] min-h-screen">

    <header class="sticky top-0 z-40 text-white shadow" style="background-color:#800020;">
        <div class="max-w-[1000px] mx-auto px-4 py-3.5 flex items-center justify-between">
            <a href="Home.php" class="font-extrabold text-lg tracking-tight" style="color:#ffd700;">Skajumart</a>
            <nav class="flex items-center gap-4 text-sm font-medium">
                <a href="Home.php" class="hover:text-[#ffd700]">Belanja</a>
                <a href="detailpenjualan.php" class="hover:text-[#ffd700]">Pesanan</a>
                <a href="profile.php" class="hover:text-[#ffd700]">Akun</a>
            </nav>
        </div>
    </header>

    <div class="max-w-[1000px] mx-auto px-4 py-8">
        <h1 class="text-2xl font-extrabold text-black">Keranjang Belanja (<?= count($cart) ?>)</h1>

        <?php if ($msg): ?><div class="mt-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="mt-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div><?php endif; ?>

        <?php if (empty($cart)): ?>
            <div class="mt-5 bg-white rounded-3xl border border-black/10 p-10 text-center">
                <p class="text-black/40 text-sm">Keranjangmu masih kosong.</p>
                <a href="Home.php" class="inline-block mt-4 font-bold px-6 py-2.5 rounded-xl text-sm" style="background-color:#ffd700;color:#800020;">Belanja Sekarang</a>
            </div>
        <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mt-5 items-start">
            <div class="lg:col-span-2 space-y-3">
                <?php foreach ($cart as $c): ?>
                <div class="bg-white rounded-2xl border border-black/10 p-4 flex gap-4 items-center">
                    <img src="<?= $e($c['foto_produk'] ?: 'https://via.placeholder.com/100x100?text=Skajumart') ?>" class="w-20 h-20 rounded-xl object-cover border border-black/10" alt="">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-sm truncate"><?= $e($c['nama_produk']) ?></p>
                        <p class="text-sm font-extrabold mt-0.5" style="color:#800020;"><?= rupiah($c['harga']) ?></p>
                        <form method="post" class="flex items-center gap-2 mt-2">
                            <input type="hidden" name="productid" value="<?= (int)$c['productid'] ?>">
                            <input type="number" name="jumlah" value="<?= (int)$c['qty'] ?>" min="0" max="<?= (int)$c['stok'] ?>" class="w-16 px-2 py-1.5 text-sm border border-black/10 rounded-lg">
                            <button name="ubah" value="1" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-black/5 hover:bg-[#ffd700]/40">Ubah</button>
                            <button name="hapus" value="1" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100">Hapus</button>
                        </form>
                    </div>
                    <p class="font-extrabold text-sm whitespace-nowrap"><?= rupiah((float)$c['harga'] * (int)$c['qty']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="bg-white rounded-3xl border border-black/10 p-6">
                <p class="font-extrabold">Ringkasan</p>
                <div class="flex justify-between text-sm mt-3"><span class="text-black/50">Total</span><strong class="text-lg" style="color:#800020;"><?= rupiah($total) ?></strong></div>
                <form method="post" class="mt-4 space-y-3">
                    <textarea name="alamat" rows="2" required placeholder="Alamat pengiriman / kelas..." class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]"><?= htmlspecialchars($alamatSaya) ?></textarea>
                    <select name="metode" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm">
                        <option>COD</option>
                        <option>Transfer</option>
                        <option>QRIS</option>
                        <option>Tunai di Kantin</option>
                    </select>
                    <button name="checkout" value="1" class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#ffd700;color:#800020;">Checkout Sekarang</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>
