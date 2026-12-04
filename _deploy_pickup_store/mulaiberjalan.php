<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/order_fields.php';

order_ensure_fields($conn);

if (file_exists(__DIR__ . '/site_logo.php')) {
    require_once __DIR__ . '/site_logo.php';
}
$siteLogo = $siteLogo ?? '';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

$alamatSaya = '';
$inisial = 'P'; // Default avatar inisial
$namaPemesanAkun = '';
try {
    $au = $conn->prepare("SELECT alamat, nama_lengkap FROM users WHERE userid = ? LIMIT 1");
    $au->execute([$userid]);
    $resUser = $au->fetch(PDO::FETCH_ASSOC);
    if ($resUser) {
        $alamatSaya = $resUser['alamat'] ?? '';
        $namaPemesanAkun = trim((string)($resUser['nama_lengkap'] ?? ''));
        $inisial = strtoupper(substr($resUser['nama_lengkap'] ?? 'P', 0, 1));
    }
} catch (PDOException $e) {
    $alamatSaya = '';
}

// Nilai awal form: nama pemesan otomatis dari akun, catatan kosong.
// Kalau checkout gagal, isian pengguna tetap dipertahankan.
$namaPemesan = trim((string)($_POST['nama_pemesan'] ?? $namaPemesanAkun));
$catatanForm = trim((string)($_POST['catatan'] ?? ''));

$msg = ''; $err = '';
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

// ================= PROSES AKSI KERANJANG =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    if (isset($_POST['tambah'])) {
        $pid = (int)($_POST['productid'] ?? 0);
        $jml = max(1, (int)($_POST['jumlah'] ?? 1));
        $p = $conn->prepare("SELECT stok FROM products WHERE productid = ? AND status = 'aktif' LIMIT 1");
        $p->execute([$pid]);
        $row = $p->fetch(PDO::FETCH_ASSOC);
        if (!$row) $err = 'Produk tidak tersedia.';
        elseif ($row['stok'] < $jml + ($_SESSION['keranjang'][$pid] ?? 0)) $err = 'Stok tidak cukup (sisa ' . (int)$row['stok'] . ').';
        else { $_SESSION['keranjang'][$pid] = ($_SESSION['keranjang'][$pid] ?? 0) + $jml; $msg = 'Masuk keranjang!'; }
    
    } elseif (isset($_POST['beli_sekarang'])) {
        $pid = (int)($_POST['productid'] ?? 0);
        $jml = max(1, (int)($_POST['jumlah'] ?? 1));
        $p = $conn->prepare("SELECT stok FROM products WHERE productid = ? AND status = 'aktif' LIMIT 1");
        $p->execute([$pid]);
        $row = $p->fetch(PDO::FETCH_ASSOC);
        if (!$row) $err = 'Produk tidak tersedia.';
        elseif ($row['stok'] < $jml) $err = 'Stok tidak cukup (sisa ' . (int)$row['stok'] . ').';
        else {
            // Beli Sekarang: masukkan produk ke keranjang lalu langsung ke halaman keranjang
            $_SESSION['keranjang'][$pid] = $jml;
            header("Location: mulaiberjalan.php");
            exit;
        }

    } elseif (isset($_POST['ubah'])) {
        $pid = (int)($_POST['productid'] ?? 0);
        $jml = max(0, (int)($_POST['jumlah'] ?? 0));
        if ($jml <= 0) unset($_SESSION['keranjang'][$pid]);
        else $_SESSION['keranjang'][$pid] = $jml;
    
    } elseif (isset($_POST['hapus'])) {
        unset($_SESSION['keranjang'][(int)($_POST['productid'] ?? 0)]);
    
    } elseif (isset($_POST['checkout'])) {
        $alamat = trim($_POST['alamat'] ?? '');
        $metode = trim($_POST['metode'] ?? 'Tunai di Kantin');
        $slot_waktu = trim($_POST['slot_waktu'] ?? 'Istirahat 1');
        $kode_pengambilan = (string)random_int(100000, 999999);

        // Nama pemesan boleh berbeda dari nama akun (mis. memesan untuk teman),
        // tetapi kalau kosong otomatis memakai nama akun.
        $nama_pemesan = trim((string)($_POST['nama_pemesan'] ?? ''));
        if ($nama_pemesan === '') {
            $nama_pemesan = $namaPemesanAkun;
        }
        $catatan = trim((string)($_POST['catatan'] ?? ''));
        $nama_pemesan = preg_replace('/\s+/u', ' ', $nama_pemesan) ?? $nama_pemesan;
        $panjangNama = function_exists('mb_strlen') ? mb_strlen($nama_pemesan, 'UTF-8') : strlen($nama_pemesan);
        $panjangCatatan = function_exists('mb_strlen') ? mb_strlen($catatan, 'UTF-8') : strlen($catatan);

        if (empty($_SESSION['keranjang'])) $err = 'Keranjang masih kosong.';
        elseif ($alamat === '') $err = 'Informasi asal kelas wajib diisi.';
        elseif ($nama_pemesan === '') $err = 'Nama pemesan wajib diisi.';
        elseif ($panjangNama > 100) $err = 'Nama pemesan terlalu panjang (maksimal 100 karakter).';
        elseif ($panjangCatatan > 500) $err = 'Catatan terlalu panjang (maksimal 500 karakter).';
        else {
            $ids = array_keys($_SESSION['keranjang']);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $s = $conn->prepare("SELECT productid, nama_produk, harga, stok FROM products WHERE productid IN ($in) AND status = 'aktif'");
            $s->execute($ids);
            $items = []; $total = 0;
            while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
                $qty = $_SESSION['keranjang'][$r['productid']] ?? 0;
                if ($qty <= 0) continue;
                if ($r['stok'] < $qty) { $err = 'Stok "' . $r['nama_produk'] . '" kurang (sisa ' . (int)$r['stok'] . ').'; break; }
                $r['qty'] = $qty;
                $items[] = $r;
                $total += (float)$r['harga'] * $qty;
            }
            if ($err === '' && empty($items)) $err = 'Keranjang masih kosong.';
            
            if ($err === '' && $total > 0) {
                try {
                    $conn->beginTransaction();
                    $nomor = 'SKJ-' . date('YmdHis') . '-' . random_int(1000, 9999);
                    $st = 'menunggu_pembayaran';
                    
                    $o = $conn->prepare("INSERT INTO orders (userid, nomor_pesanan, total_harga, alamat_pengiriman, metode_pembayaran, status, slot_waktu, kode_pengambilan, nama_pemesan, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $o->execute([$userid, $nomor, $total, $alamat, $metode, $st, $slot_waktu, $kode_pengambilan, $nama_pemesan, $catatan !== '' ? $catatan : null]);
                    $oid = (int)$conn->lastInsertId();

                    foreach ($items as $it) {
                        $sub = (float)$it['harga'] * $it['qty'];
                        $oi = $conn->prepare("INSERT INTO order_items (orderid, productid, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)");
                        $oi->execute([$oid, $it['productid'], $it['qty'], $it['harga'], $sub]);
                        
                        // Update bersyarat: stok tidak bisa minus walau dua pembeli checkout bersamaan.
                        $up = $conn->prepare("UPDATE products SET stok = stok - ? WHERE productid = ? AND stok >= ?");
                        $up->execute([$it['qty'], $it['productid'], $it['qty']]);
                        if ($up->rowCount() !== 1) {
                            throw new RuntimeException('Stok salah satu produk baru saja habis. Silakan perbarui keranjang.');
                        }
                    }

                    $py = $conn->prepare("INSERT INTO payments (orderid, metode_pembayaran, jumlah_bayar, status) VALUES (?, ?, ?, 'menunggu')");
                    $py->execute([$oid, $metode, $total]);

                    $conn->commit();
                    $_SESSION['keranjang'] = [];

                    // Notifikasi push ke penjual, dikirim setelah response selesai.
                    require_once __DIR__ . '/push_lib.php';
                    $__pushOrderId = $oid;
                    header("Location: detailpenjualan.php?id=" . $oid . "&baru=1");
                    session_write_close();
                    push_run_after_response(function () use ($conn, $__pushOrderId) {
                        push_notify_order($conn, $__pushOrderId);
                    });
                    exit;
                } catch (RuntimeException $ex) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    $err = $ex->getMessage();
                } catch (Throwable $ex) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    error_log('Checkout gagal: ' . $ex->getMessage());
                    $err = 'Checkout gagal karena masalah server. Silakan coba lagi.';
                }
            }
        }
    }
}

// ================= AMBIL DATA KERANJANG (JOIN KATEGORI UNTUK RASA) =================
$cart = []; $total = 0;
if (!empty($_SESSION['keranjang'])) {
    $ids = array_keys($_SESSION['keranjang']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    
    // Perubahan: Menambahkan JOIN ke tabel categories agar bisa menampilkan kategori/rasa
    $s = $conn->prepare("
        SELECT p.productid, p.nama_produk, p.harga, p.stok, p.foto_produk, c.nama_kategori 
        FROM products p
        LEFT JOIN categories c ON p.categoryid = c.categoryid
        WHERE p.productid IN ($in)
    ");
    $s->execute($ids);
    
    while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
        $r['qty'] = $_SESSION['keranjang'][$r['productid']] ?? 0;
        if ($r['qty'] > 0) { 
            $cart[] = $r; 
            $total += (float)$r['harga'] * $r['qty']; 
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja | OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="bg-[#f8fafc] dark:bg-[#121010] text-[#0f172a] dark:text-white min-h-screen transition-colors duration-300 pb-20">

    <!-- HEADER MODERN -->
    <header class="sticky top-0 z-40 bg-[#800020] dark:bg-[#800020] shadow-md transition-colors duration-300">
        <div class="max-w-[1400px] mx-auto px-4 md:px-14 h-[70px] flex items-center justify-between">
            <a href="Home.php" class="font-black text-[22px] tracking-tight flex items-center gap-2 text-white">
                <?= site_logo_img() ?>
                OK-KANTIN7
            </a>

            <!-- Menu Navigasi Tengah -->
            <nav class="hidden md:flex items-center gap-10 text-[15px] font-bold text-white/80">
                <a href="Home.php" class="hover:text-[#ffd700] transition relative">Home</a>
                <a href="mulaiberjalan.php" class="text-[#ffd700] relative after:content-[''] after:absolute after:-bottom-[6px] after:left-0 after:right-0 after:h-[2px] after:bg-[#ffd700] after:rounded-full">Keranjang</a>
                <a href="pesanan_saya.php" class="hover:text-[#ffd700] transition relative">Pesanan Saya</a>
                <a href="bantuan.php" class="hover:text-[#ffd700] transition relative">Bantuan</a>
            </nav>

            <!-- Ikon Navigasi Kanan -->
            <div class="flex items-center gap-3">
                <a href="mulaiberjalan.php" class="text-[#ffd700] icon-center relative">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                    <span class="badge-pop absolute -top-1.5 -right-2 w-[18px] h-[18px] rounded-full bg-white text-[#800020] font-black text-[10px] flex items-center justify-center border-2 border-[#800020]"><?= count($cart) ?></span>
                </a>
                
                <a href="profile.php" class="ml-2">
                    <div class="w-9 h-9 rounded-full bg-[#ffd700] text-[#800020] flex items-center justify-center font-black text-sm border-2 border-white/20"><?= $inisial ?></div>
                </a>
            </div>
        </div>
    </header>

    <div class="max-w-[1100px] mx-auto px-4 py-8">
        <a href="Home.php" data-back class="anim-fade-up inline-flex items-center gap-1 text-sm font-bold mb-3 text-[#800020] dark:text-[#ffd700]">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali
        </a>
        <h1 class="text-2xl font-black text-gray-900 dark:text-white mb-2">Keranjang Belanja</h1>
        <p class="text-sm text-gray-500 dark:text-white/50 font-bold mb-6">Selesaikan pesananmu sebelum jam istirahat tiba!</p>

        <?php if ($msg): ?><div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-[#ffd700]/20 text-[#800020] dark:text-yellow-400 border border-[#800020]/20 dark:border-yellow-500/30 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg><?= $e($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 border border-red-300 dark:border-red-500/30 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><?= $e($err) ?></div><?php endif; ?>

        <?php if (empty($cart)): ?>
            <div class="anim-pop bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-12 text-center shadow-sm transition-colors">
                <div class="w-24 h-24 bg-gray-50 dark:bg-white/5 rounded-full flex items-center justify-center mx-auto mb-5 text-gray-400 dark:text-white/30">
                    <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                </div>
                <h2 class="text-xl font-black text-gray-900 dark:text-white mb-2">Keranjang masih kosong</h2>
                <p class="text-gray-500 dark:text-white/50 text-sm mb-6">Pilih menu favoritmu dari kantin sekarang juga.</p>
                <a href="Home.php" class="btn-lift inline-block font-black px-8 py-3.5 rounded-full text-sm transition hover:scale-105 shadow-md" style="background-color:#ffd700;color:#800020;">Mulai Belanja</a>
            </div>
        <?php else: ?>
        <div class="reveal grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- List Item Keranjang -->
            <div class="cart-list lg:col-span-2 space-y-4">
                <?php foreach ($cart as $c): ?>
                <div class="card-lift bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-5 flex flex-col sm:flex-row gap-4 sm:items-center shadow-sm transition-colors relative group">
                    
                    <img src="<?= $e($c['foto_produk'] ?: 'https://via.placeholder.com/150x150?text=OK-KANTIN7') ?>" class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover border border-gray-100 dark:border-white/5 bg-gray-50" alt="<?= $e($c['nama_produk']) ?>">
                    
                    <div class="flex-1 min-w-0">
                        <p class="font-black text-base text-gray-900 dark:text-white truncate"><?= $e($c['nama_produk']) ?></p>
                        
                        <!-- BADGE KATEGORI/RASA DAN STOK ALA SHOPEE/TOKOPEDIA -->
                        <div class="flex flex-wrap items-center gap-2 mt-1.5 mb-2">
                            <?php if (!empty($c['nama_kategori'])): ?>
                                <span class="bg-yellow-50 dark:bg-yellow-500/10 text-yellow-700 dark:text-yellow-400 text-[10px] sm:text-[11px] px-2.5 py-1 rounded-md font-bold border border-yellow-200 dark:border-yellow-500/20">
                                    Varian: <?= $e($c['nama_kategori']) ?>
                                </span>
                            <?php endif; ?>
                            
                            <span class="bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-white/60 text-[10px] sm:text-[11px] px-2.5 py-1 rounded-md font-bold border border-gray-200 dark:border-white/10">
                                Sisa Stok: <?= (int)$c['stok'] ?>
                            </span>
                        </div>

                        <p class="text-sm font-black text-[#800020] dark:text-red-400"><?= rupiah($c['harga']) ?></p>
                        
                        <form method="post" class="flex flex-wrap items-center gap-2 mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="productid" value="<?= (int)$c['productid'] ?>">
                            
                            <div class="flex items-center border border-gray-200 dark:border-white/10 rounded-xl overflow-hidden bg-gray-50 dark:bg-[#121010]">
                                <input type="number" name="jumlah" value="<?= (int)$c['qty'] ?>" min="0" max="<?= (int)$c['stok'] ?>" class="w-16 h-8 text-center text-sm font-bold bg-transparent outline-none dark:text-white" aria-label="Jumlah">
                            </div>
                            
                            <button name="ubah" value="1" class="text-[11px] font-bold px-3 py-2 rounded-xl bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-white/80 hover:bg-gray-200 transition">Simpan Ubahan</button>
                            <button name="hapus" value="1" class="text-[11px] font-bold px-3 py-2 rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 transition sm:ml-auto">Hapus</button>
                        </form>
                    </div>
                    
                    <div class="hidden sm:block text-right self-end mb-2">
                        <p class="text-[10px] text-gray-400 font-bold uppercase mb-0.5">Subtotal</p>
                        <p class="font-black text-lg text-gray-900 dark:text-white"><?= rupiah((float)$c['harga'] * (int)$c['qty']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Ringkasan Checkout Box -->
            <div class="bg-white dark:bg-[#1c1817] rounded-3xl border border-gray-200 dark:border-white/10 p-6 shadow-sm transition-colors sticky top-24">
                <h3 class="font-black text-gray-900 dark:text-white text-lg border-b border-gray-100 dark:border-white/5 pb-3">Ringkasan Pesanan</h3>
                
                <div class="flex justify-between items-end text-sm mt-4">
                    <span class="text-gray-500 dark:text-white/60 font-bold">Total Belanja</span>
                    <strong class="text-2xl font-black text-[#800020] dark:text-[#ffd700] leading-none"><?= rupiah($total) ?></strong>
                </div>
                
                <hr class="my-5 border-gray-100 dark:border-white/5">
                
                <form method="post" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="block text-[11px] font-black text-gray-500 dark:text-white/50 uppercase mb-1.5">Tujuan Antar / Kelas</label>
                        <textarea name="alamat" rows="2" required placeholder="Contoh: Kelas XI RPL 2" class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[#121010] text-sm outline-none focus:border-[#800020] dark:focus:border-[#ffd700] transition font-medium"></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 dark:text-white/50 uppercase mb-1.5">Nama Pemesan</label>
                        <input type="text" name="nama_pemesan" value="<?= $e($namaPemesan) ?>" required maxlength="100" placeholder="Nama yang akan mengambil pesanan" class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[#121010] text-sm outline-none focus:border-[#800020] dark:focus:border-[#ffd700] transition font-medium">
                        <p class="text-[10px] text-gray-400 dark:text-white/40 font-semibold mt-1">Otomatis dari akun. Ubah jika pesanan diambil oleh teman.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 dark:text-white/50 uppercase mb-1.5">Catatan untuk Penjual (opsional)</label>
                        <textarea name="catatan" rows="2" maxlength="500" placeholder="Contoh: pedas, tanpa es, atau nama teman yang mengambil" class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[#121010] text-sm outline-none focus:border-[#800020] dark:focus:border-[#ffd700] transition font-medium"><?= $e($catatanForm) ?></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 dark:text-white/50 uppercase mb-1.5">Waktu Pengambilan</label>
                        <select name="slot_waktu" class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[#121010] text-sm outline-none font-medium cursor-pointer">
                            <option value="Sekarang">Sekarang</option>
                            <option value="Istirahat 1">Ambil Saat Istirahat 1</option>
                            <option value="Istirahat 2">Ambil Saat Istirahat 2</option>
                            <option value="Pulang Sekolah">Ambil Saat Pulang Sekolah</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 dark:text-white/50 uppercase mb-1.5">Metode Pembayaran</label>
                        <select name="metode" class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[#121010] text-sm outline-none font-medium cursor-pointer">
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    
                    <button name="checkout" value="1" class="btn-lift btn-shine w-full font-black py-3.5 rounded-2xl transition hover:opacity-90 hover:scale-[1.02] shadow-md mt-2" style="background-color:#ffd700;color:#800020;">Checkout Sekarang</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>