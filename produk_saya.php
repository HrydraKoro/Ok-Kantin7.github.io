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
$msg = ''; $err = '';

// Pilihan alasan hapus ala Shopee (wajib pilih satu)
$daftarAlasan = [
    'Stok habis, tidak jualan lagi',
    'Ganti dengan produk baru',
    'Salah harga',
    'Salah foto / deskripsi',
    'Lainnya',
];

// Toko milik user
$storeid = 0;
$s = $conn->prepare("SELECT storeid, nama_toko FROM stores WHERE userid = ? LIMIT 1");
$s->execute([$userid]);
$toko = $s->fetch();
if ($toko) $storeid = (int)$toko['storeid'];

// Cek kepemilikan produk (penjual hanya boleh utak-atik produk tokonya sendiri)
function milikSaya($conn, $productid, $storeid) {
    $c = $conn->prepare("SELECT 1 FROM products WHERE productid = ? AND storeid = ? LIMIT 1");
    $c->execute([$productid, $storeid]);
    return (bool)$c->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $storeid > 0) {
    csrf_require();
    $pid = (int)($_POST['productid'] ?? 0);
    if ($pid <= 0 || !milikSaya($conn, $pid, $storeid)) {
        $err = 'Produk tidak ditemukan di tokomu.';
    } elseif (isset($_POST['restock'])) {
        // --- RESTOCK: stok lama + tambahan ---
        $tambah = (int)($_POST['tambah'] ?? 0);
        if ($tambah < 1 || $tambah > 9999) {
            $err = 'Jumlah restock minimal 1 dan maksimal 9999.';
        } else {
            $u = $conn->prepare("UPDATE products SET stok = stok + ? WHERE productid = ? AND status = 'aktif'");
            if ($u->execute([$tambah, $pid]) && $u->rowCount() > 0) {
                $msg = "Stok berhasil ditambah $tambah.";
            } else {
                $err = 'Gagal restock (produk sudah dihapus?).';
            }
        }
    } elseif (isset($_POST['hapus'])) {
        // --- HAPUS: wajib pilih alasan, soft-delete (status nonaktif) ---
        $alasan = trim($_POST['alasan'] ?? '');
        if (!in_array($alasan, $daftarAlasan, true)) {
            $err = 'Pilih dulu alasan menghapus produk.';
        } else {
            // Soft-delete: riwayat pesanan tetap aman (tidak putus relasi order_items)
            $u = $conn->prepare("UPDATE products SET status = 'nonaktif', alasan_hapus = ?, dihapus_pada = NOW() WHERE productid = ? AND status = 'aktif'");
            if ($u->execute([$alasan, $pid]) && $u->rowCount() > 0) {
                $msg = 'Produk dihapus. Alasan: "' . $alasan . '".';
            } else {
                $err = 'Gagal menghapus (produk sudah dihapus?).';
            }
        }
    }
}

// Daftar produk aktif (dengan pagination) + riwayat yang dihapus
$aktif = []; $riwayat = [];
$perPage = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalAktif = 0;
$totalPages = 1;
if ($storeid > 0) {
    $count = $conn->prepare("SELECT COUNT(*) FROM products WHERE storeid = ? AND status = 'aktif'");
    $count->execute([$storeid]);
    $totalAktif = (int)$count->fetchColumn();
    $totalPages = max(1, (int)ceil($totalAktif / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    $q = $conn->prepare("SELECT productid, nama_produk, harga, stok, foto_produk FROM products WHERE storeid = ? AND status = 'aktif' ORDER BY productid DESC LIMIT $perPage OFFSET $offset");
    $q->execute([$storeid]);
    $aktif = $q->fetchAll();
    $q2 = $conn->prepare("SELECT nama_produk, alasan_hapus, dihapus_pada FROM products WHERE storeid = ? AND status = 'nonaktif' ORDER BY dihapus_pada DESC LIMIT 20");
    $q2->execute([$storeid]);
    $riwayat = $q2->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jajanan Saya | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .alasan-label { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border: 1px solid rgba(0,0,0,.12); border-radius: 14px; font-size: 14px; cursor: pointer; transition: all .12s; }
        .alasan-label:hover { border-color: #800020; background: #fffdf0; }
        .alasan-label input { width: 17px; height: 17px; accent-color: #800020; }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-black/5 text-black min-h-screen py-8">

    <div class="max-w-3xl mx-auto px-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">

            <a href="profile.php" data-back class="inline-flex items-center gap-1 text-sm font-semibold text-[#800020] hover:text-black mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali
            </a>

            <div class="flex items-center justify-between flex-wrap gap-3 mb-6">
                <div>
                    <h1 class="text-xl font-extrabold">Jajanan Saya</h1>
                    <p class="text-xs text-black/50"><?= $toko ? 'Toko ' . $e($toko['nama_toko']) . ' &bull; ' . $totalAktif . ' produk aktif' : 'Kamu belum punya toko' ?></p>
                </div>
                <a href="upload.php" class="font-bold text-sm px-4 py-2.5 rounded-2xl" style="background-color:#ffd700;color:#800020;">+ Tambah Jajanan</a>
            </div>

            <?php if ($msg): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div>
            <?php endif; ?>

            <?php if ($storeid <= 0): ?>
                <p class="text-sm text-black/60">Kamu belum punya toko. <a href="mulai_jualan.php" class="font-bold" style="color:#800020;">Buka toko dulu yuk!</a></p>
            <?php elseif (empty($aktif)): ?>
                <p class="text-sm text-black/60">Belum ada jajanan aktif. <a href="upload.php" class="font-bold" style="color:#800020;">Upload produk pertamamu!</a></p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($aktif as $p): ?>
                    <div class="flex gap-4 items-center border border-black/10 rounded-2xl p-3.5">
                        <img loading="lazy" src="<?= $e($p['foto_produk'] ?: 'https://via.placeholder.com/100x100?text=OK-KANTIN7') ?>" alt="<?= $e($p['nama_produk']) ?>" class="w-16 h-16 rounded-xl object-cover border border-black/10 shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-sm truncate"><?= $e($p['nama_produk']) ?></p>
                            <p class="text-xs text-black/50"><?= rupiah($p['harga']) ?> &bull; Stok: <strong class="<?= (int)$p['stok'] <= 0 ? 'text-red-600' : '' ?>"><?= (int)$p['stok'] ?></strong></p>
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <form method="post" class="flex items-center gap-1.5">
                        <?= csrf_field() ?>
                                    <input type="hidden" name="productid" value="<?= (int)$p['productid'] ?>">
                                    <input type="number" name="tambah" min="1" max="9999" value="10" title="Jumlah restock" class="w-16 px-2 py-1.5 text-sm border border-black/15 rounded-lg outline-none focus:border-[#800020]">
                                    <button name="restock" value="1" class="text-xs font-bold px-3 py-2 rounded-xl text-white" style="background-color:#800020;">Restock</button>
                                </form>
                                <button onclick="bukaHapus(<?= (int)$p['productid'] ?>, <?= htmlspecialchars(json_encode($p['nama_produk']), ENT_QUOTES, 'UTF-8') ?>)" class="text-xs font-bold px-3 py-2 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 transition">Hapus</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="flex items-center justify-center gap-2 pt-5" aria-label="Navigasi halaman produk">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 rounded-xl bg-white border border-black/10 text-xs font-bold hover:border-[#800020] transition">Sebelumnya</a>
                        <?php endif; ?>
                        <span class="px-3 py-2 text-xs font-bold text-black/50">Halaman <?= $page ?> dari <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 rounded-xl bg-white border border-black/10 text-xs font-bold hover:border-[#800020] transition">Berikutnya</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($riwayat)): ?>
                <h2 class="text-sm font-extrabold mt-8 mb-3 text-black/60">Riwayat Hapus (tidak tampil di etalase)</h2>
                <div class="space-y-2">
                    <?php foreach ($riwayat as $r): ?>
                    <div class="flex justify-between gap-3 text-sm border border-black/5 bg-black/[.02] rounded-2xl px-4 py-2.5">
                        <span class="font-semibold truncate"><?= $e($r['nama_produk']) ?></span>
                        <span class="text-xs text-black/50 shrink-0"><?= $e($r['alasan_hapus'] ?? '-') ?> &bull; <?= $e($r['dihapus_pada'] ?? '') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- MODAL ALASAN HAPUS (ala pembatalan Shopee) -->
    <div id="modalHapus" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,.5);">
        <div class="bg-white rounded-3xl p-6 w-full max-w-md shadow-2xl">
            <h3 class="text-lg font-extrabold">Kenapa jajanan ini dihapus?</h3>
            <p id="hapusNama" class="text-sm text-black/50 mt-1 mb-4"></p>
            <form method="post" class="space-y-2.5">
                        <?= csrf_field() ?>
                <input type="hidden" name="productid" id="hapusId" value="">
                <?php foreach ($daftarAlasan as $a): ?>
                <label class="alasan-label">
                    <input type="radio" name="alasan" value="<?= $e($a) ?>" required>
                    <span><?= $e($a) ?></span>
                </label>
                <?php endforeach; ?>
                <div class="flex gap-2 pt-3">
                    <button type="button" onclick="tutupHapus()" class="flex-1 font-bold py-3 rounded-2xl text-sm bg-black/5 hover:bg-black/10 transition">Batal</button>
                    <button type="submit" name="hapus" value="1" class="flex-1 font-bold py-3 rounded-2xl text-sm text-white bg-red-600 hover:bg-red-700 transition">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalHapus');
        function bukaHapus(id, nama) {
            document.getElementById('hapusId').value = id;
            document.getElementById('hapusNama').textContent = '"' + nama + '" tidak akan tampil di etalase lagi.';
            modal.querySelectorAll('input[name="alasan"]').forEach(r => r.checked = false);
            modal.classList.remove('hidden');
        }
        function tutupHapus() { modal.classList.add('hidden'); }
        modal.addEventListener('click', (ev) => { if (ev.target === modal) tutupHapus(); });
        document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') tutupHapus(); });
    </script>
</body>
</html>
