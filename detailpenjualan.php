<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$role = $_SESSION['role'] ?? 'pembeli';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
$msg = ''; $err = '';

// Label Indonesia untuk tiap status
$labelStatus = [
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'dibayar'             => 'Telah Dibayar',
    'diproses'            => 'Sedang Dibuat',
    'dikirim'             => 'Dalam Perjalanan',
    'selesai'             => 'Telah Sampai',
    'dibatalkan'          => 'Dibatalkan',
];

// Alur maju SELANGKAH (tidak bisa loncat / mundur)
$alur = [
    'menunggu_pembayaran' => ['tujuan' => 'dibayar',  'tombol' => 'Konfirmasi Telah Dibayar'],
    'dibayar'             => ['tujuan' => 'diproses', 'tombol' => 'Mulai Dibuat'],
    'diproses'            => ['tujuan' => 'dikirim', 'tombol' => 'Antar Sekarang'],
    'dikirim'             => ['tujuan' => 'selesai',  'tombol' => 'Tandai Telah Sampai'],
];
$tahap = ['menunggu_pembayaran', 'dibayar', 'diproses', 'dikirim', 'selesai'];

// Cek: apakah user ini pemilik toko dari order tsb (atau admin)?
function bolehUbahOrder($conn, $orderid, $userid, $role) {
    if ($role === 'admin') return true;
    $cs = $conn->prepare("SELECT 1 FROM order_items oi JOIN products p ON p.productid = oi.productid JOIN stores s ON s.storeid = p.storeid WHERE oi.orderid = ? AND s.userid = ? LIMIT 1");
    $cs->bind_param("ii", $orderid, $userid);
    $cs->execute();
    $ok = (bool)$cs->get_result()->fetch_assoc();
    $cs->close();
    return $ok;
}

$id = (int)($_GET['id'] ?? 0);

// --- Aksi penjual: hanya MAJU selangkah / batalkan, dan hanya pemilik toko ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $oid = (int)($_POST['orderid'] ?? 0);
    if ($oid === $id && bolehUbahOrder($conn, $oid, $userid, $role)) {
        $cur = $conn->prepare("SELECT status FROM orders WHERE orderid = ? LIMIT 1");
        $cur->bind_param("i", $oid); $cur->execute();
        $statusNow = $cur->get_result()->fetch_assoc()['status'] ?? '';
        $cur->close();
        $tujuan = null;
        if (isset($_POST['maju']) && isset($alur[$statusNow])) {
            $tujuan = $alur[$statusNow]['tujuan'];
        } elseif (isset($_POST['batal']) && !in_array($statusNow, ['selesai', 'dibatalkan'], true)) {
            $tujuan = 'dibatalkan';
        }
        if ($tujuan !== null) {
            $u = $conn->prepare("UPDATE orders SET status = ? WHERE orderid = ?");
            $u->bind_param("si", $tujuan, $oid);
            $u->execute(); $u->close();
            $msg = 'Status diubah menjadi "' . ($labelStatus[$tujuan] ?? $tujuan) . '".';
        } else {
            $err = 'Aksi tidak valid untuk status ini.';
        }
    } else {
        $err = 'Kamu tidak berhak mengubah pesanan ini.';
    }
}

if ($id > 0) {
    if ($role === 'pembeli') {
        $s = $conn->prepare("SELECT o.*, u.nama_lengkap FROM orders o JOIN users u ON u.userid = o.userid WHERE o.orderid = ? AND o.userid = ? LIMIT 1");
        $s->bind_param("ii", $id, $userid);
    } elseif ($role === 'admin') {
        $s = $conn->prepare("SELECT o.*, u.nama_lengkap FROM orders o JOIN users u ON u.userid = o.userid WHERE o.orderid = ? LIMIT 1");
        $s->bind_param("i", $id);
    } else {
        // Penjual: hanya bisa buka order yang berisi produk tokonya
        $s = $conn->prepare("SELECT o.*, u.nama_lengkap FROM orders o JOIN users u ON u.userid = o.userid WHERE o.orderid = ? AND EXISTS (SELECT 1 FROM order_items oi JOIN products p ON p.productid = oi.productid JOIN stores s ON s.storeid = p.storeid WHERE oi.orderid = o.orderid AND s.userid = ?) LIMIT 1");
        $s->bind_param("ii", $id, $userid);
    }
    $s->execute();
    $order = $s->get_result()->fetch_assoc();
    $s->close();
    if (!$order) { header("Location: detailpenjualan.php"); exit; }

    $it = $conn->prepare("SELECT oi.*, p.nama_produk FROM order_items oi JOIN products p ON p.productid = oi.productid WHERE oi.orderid = ?");
    $it->bind_param("i", $id); $it->execute();
    $items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
    $it->close();

    $bolehUbah = bolehUbahOrder($conn, $id, $userid, $role);
    $statusNow = $order['status'];
} else {
    if ($role === 'pembeli') {
        $s = $conn->prepare("SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE orderid = o.orderid) AS jml FROM orders o WHERE o.userid = ? ORDER BY o.orderid DESC");
        $s->bind_param("i", $userid); $s->execute();
        $orders = $s->get_result()->fetch_all(MYSQLI_ASSOC);
        $s->close();
    } elseif ($role === 'admin') {
        $orders = $conn->query("SELECT o.*, u.nama_lengkap, (SELECT COUNT(*) FROM order_items WHERE orderid = o.orderid) AS jml FROM orders o JOIN users u ON u.userid = o.userid ORDER BY o.orderid DESC")->fetch_all(MYSQLI_ASSOC);
    } else {
        // Penjual: hanya order yang berisi produk tokonya
        $s = $conn->prepare("SELECT DISTINCT o.*, u.nama_lengkap, (SELECT COUNT(*) FROM order_items WHERE orderid = o.orderid) AS jml FROM orders o JOIN users u ON u.userid = o.userid JOIN order_items oi ON oi.orderid = o.orderid JOIN products p ON p.productid = oi.productid JOIN stores s ON s.storeid = p.storeid WHERE s.userid = ? ORDER BY o.orderid DESC");
        $s->bind_param("i", $userid); $s->execute();
        $orders = $s->get_result()->fetch_all(MYSQLI_ASSOC);
        $s->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan | Skajumart</title>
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
                <a href="mulaiberjalan.php" class="hover:text-[#ffd700]">Keranjang</a>
                <a href="profile.php" class="hover:text-[#ffd700]">Akun</a>
            </nav>
        </div>
    </header>

    <div class="max-w-[1000px] mx-auto px-4 py-8">
        <?php if (isset($_GET['baru'])): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]">Checkout berhasil! Tunjukkan halaman ini ke penjual/kantin untuk pembayaran.</div><?php endif; ?>
        <?php if ($msg): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div><?php endif; ?>

        <?php if ($id > 0): ?>
            <a href="detailpenjualan.php" class="text-sm font-bold" style="color:#800020;">&larr; Semua pesanan</a>
            <div class="mt-3 bg-white rounded-3xl border border-black/10 p-6">
                <h1 class="text-lg font-extrabold"><?= $e($order['nomor_pesanan']) ?></h1>
                <p class="text-sm mt-1"><span class="inline-block text-xs font-bold px-2.5 py-1 rounded-full bg-[#ffd700]" style="color:#800020;"><?= $e($labelStatus[$statusNow] ?? $statusNow) ?></span>
                <span class="text-black/40 text-xs ml-2"><?= $e($order['tanggal_pesanan']) ?> &bull; <?= $e($order['nama_lengkap']) ?></span></p>

                <!-- Timeline perjalanan pesanan -->
                <?php if ($statusNow !== 'dibatalkan'): $pos = array_search($statusNow, $tahap); ?>
                <div class="flex items-center mt-5 mb-1">
                    <?php foreach ($tahap as $i => $t): $done = ($i <= $pos); ?>
                        <div class="flex-1 flex flex-col items-center text-center">
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-extrabold <?= $done ? 'text-white' : 'bg-black/10 text-black/40' ?>" <?= $done ? 'style="background-color:#800020;"' : '' ?>><?= $done ? '&#10003;' : ($i + 1) ?></span>
                            <span class="text-[10px] mt-1 <?= $done ? 'font-bold' : 'text-black/40' ?>" <?= $done ? 'style="color:#800020;"' : '' ?>><?= $e($labelStatus[$t]) ?></span>
                        </div>
                        <?php if ($i < count($tahap) - 1): ?>
                            <div class="flex-1 h-0.5 -mt-6 <?= $i < $pos ? '' : 'bg-black/10' ?>" <?= $i < $pos ? 'style="background-color:#800020;"' : '' ?>></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <p class="mt-4 text-sm font-bold text-red-600">Pesanan ini dibatalkan.</p>
                <?php endif; ?>

                <p class="text-sm mt-4"><strong>Total: <?= rupiah($order['total_harga']) ?></strong> &bull; <?= $e($order['metode_pembayaran']) ?></p>
                <p class="text-sm text-black/50 mt-1">Alamat: <?= $e($order['alamat_pengiriman']) ?></p>
                <table class="w-full text-sm mt-4">
                    <tr class="text-left text-black/40 text-xs"><th class="py-2">Produk</th><th>Harga</th><th>Qty</th><th class="text-right">Subtotal</th></tr>
                    <?php foreach ($items as $it): ?>
                    <tr class="border-t border-black/10"><td class="py-2.5 font-semibold"><?= $e($it['nama_produk']) ?></td><td><?= rupiah($it['harga']) ?></td><td><?= (int)$it['jumlah'] ?></td><td class="text-right font-bold"><?= rupiah($it['subtotal']) ?></td></tr>
                    <?php endforeach; ?>
                </table>

                <?php if ($bolehUbah && isset($alur[$statusNow])): ?>
                <form method="post" class="flex flex-wrap gap-2 mt-5 pt-4 border-t border-black/10">
                    <input type="hidden" name="orderid" value="<?= (int)$order['orderid'] ?>">
                    <button name="maju" value="1" class="font-bold px-5 py-2.5 rounded-2xl text-sm" style="background-color:#ffd700;color:#800020;"><?= $e($alur[$statusNow]['tombol']) ?> &rarr;</button>
                    <button name="batal" value="1" onclick="return confirm('Batalkan pesanan ini?')" class="font-bold px-5 py-2.5 rounded-2xl text-sm bg-red-50 text-red-600">Batalkan Pesanan</button>
                </form>
                <p class="text-xs text-black/40 mt-2">Hanya penjual pemilik produk yang bisa memajukan status, selangkah demi selangkah.</p>
                <?php elseif (!$bolehUbah): ?>
                <p class="text-xs text-black/40 mt-4 pt-4 border-t border-black/10">Status hanya bisa diubah oleh penjual. Hubungi penjual via <a href="chat.php" class="font-bold" style="color:#800020;">chat</a> jika ada masalah.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <h1 class="text-2xl font-extrabold text-black"><?= $role === 'pembeli' ? 'Pesanan Saya' : 'Pesanan Masuk' ?></h1>
            <div class="mt-4 bg-white rounded-3xl border border-black/10 p-4 sm:p-6 overflow-x-auto">
                <?php if (empty($orders)): ?>
                    <p class="text-sm text-black/40">Belum ada pesanan. <a href="Home.php" class="font-bold" style="color:#800020;">Belanja dulu yuk!</a></p>
                <?php else: ?>
                <table class="w-full text-sm min-w-[560px]">
                    <tr class="text-left text-black/40 text-xs"><th class="py-2">No Pesanan</th><?php if ($role !== 'pembeli'): ?><th>Pembeli</th><?php endif; ?><th>Total</th><th>Status</th><th></th></tr>
                    <?php foreach ($orders as $o): ?>
                    <tr class="border-t border-black/10">
                        <td class="py-3 font-semibold"><?= $e($o['nomor_pesanan']) ?><br><span class="text-xs text-black/40 font-normal"><?= (int)$o['jml'] ?> item &bull; <?= $e($o['tanggal_pesanan']) ?></span></td>
                        <?php if ($role !== 'pembeli'): ?><td><?= $e($o['nama_lengkap']) ?></td><?php endif; ?>
                        <td class="font-bold"><?= rupiah($o['total_harga']) ?></td>
                        <td><span class="inline-block text-[11px] font-bold px-2.5 py-1 rounded-full bg-[#ffd700]" style="color:#800020;"><?= $e($labelStatus[$o['status']] ?? $o['status']) ?></span></td>
                        <td class="text-right"><a href="detailpenjualan.php?id=<?= (int)$o['orderid'] ?>" class="text-xs font-bold px-3 py-1.5 rounded-lg" style="background-color:#800020;color:#ffd700;">Detail</a></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
