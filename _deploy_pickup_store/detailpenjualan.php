<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/order_fields.php';
require_once __DIR__ . '/order_store_payments.php';

order_ensure_fields($conn);

// Pastikan user sudah login
if (!isset($_SESSION['userid'])) {
    header("Location: Login.php");
    exit;
}

$userid = (int)$_SESSION['userid'];
$isAdmin = strtolower((string)($_SESSION['role'] ?? $_SESSION['Level'] ?? '')) === 'admin';
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Jika tidak ada ID pesanan, alihkan otomatis ke profil
if ($order_id <= 0) {
    header("Location: profile.php");
    exit;
}

// Ambil storeid milik user (jika user adalah penjual)
$store_id = (int)($_SESSION['storeid'] ?? 0);
if ($store_id === 0) {
    try {
        $st = $conn->prepare("SELECT storeid FROM stores WHERE userid = ? LIMIT 1");
        $st->execute([$userid]);
        $store_id = (int)($st->fetchColumn() ?: 0);
        $_SESSION['storeid'] = $store_id;
    } catch (PDOException $e) {}
}

// Map status UI ke format database
$status_map = [
    'Diproses' => 'diproses',
    'Siap Diambil' => 'siap_diambil',
    'Selesai' => 'selesai',
    'Dibatalkan' => 'dibatalkan'
];

// Proses Update Status Pesanan: penjual hanya untuk pesanan tokonya sendiri,
// admin boleh mengubah semua pesanan termasuk pesanan multi-toko.
$status_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrf_require();
    $status_input = (string)($_POST['status_baru'] ?? '');

    if (!isset($status_map[$status_input])) {
        $status_error = 'Status pesanan tidak valid.';
    } else {
        $status_db = $status_map[$status_input];
        $boleh_ubah = $isAdmin;

        if (!$isAdmin) {
            $chk = $conn->prepare("
                SELECT COUNT(*)
                FROM order_items oi
                JOIN products p ON oi.productid = p.productid
                WHERE oi.orderid = ? AND p.storeid = ?
            ");
            $chk->execute([$order_id, $store_id]);

            if ((int)$chk->fetchColumn() <= 0) {
                $status_error = 'Kamu tidak berhak mengubah pesanan ini.';
            } else {
                // Status pesanan bersifat global. Kalau pesanan berisi produk dari
                // beberapa toko, penjual tidak boleh mengubahnya sendirian.
                $storeCount = $conn->prepare("
                    SELECT COUNT(DISTINCT p.storeid)
                    FROM order_items oi
                    JOIN products p ON oi.productid = p.productid
                    WHERE oi.orderid = ?
                ");
                $storeCount->execute([$order_id]);

                if ((int)$storeCount->fetchColumn() > 1) {
                    $status_error = 'Pesanan ini berisi produk dari beberapa toko. Perubahan status harus dilakukan admin agar tidak merugikan penjual lain.';
                } else {
                    $boleh_ubah = true;
                }
            }
        }

        if ($boleh_ubah) {
            try {
                // Pastikan tabel status pembayaran per toko siap sebelum
                // admin mengubah status global.
                if ($isAdmin) {
                    osp_ensure_rows($conn, $order_id);
                }

                $conn->beginTransaction();

                $cur = $conn->prepare("SELECT status FROM orders WHERE orderid = ? FOR UPDATE");
                $cur->execute([$order_id]);
                $oldStatus = (string)($cur->fetchColumn() ?: '');

                // Pesanan final tidak boleh diaktifkan lagi lewat request manual.
                // Tanpa guard ini, pesanan batal bisa diubah ke status aktif
                // tanpa mengurangi stok lagi.
                if (in_array($oldStatus, ['dibatalkan', 'selesai'], true) && $status_db !== $oldStatus) {
                    $conn->rollBack();
                    $status_error = 'Pesanan yang sudah ' . $oldStatus . ' tidak bisa diubah lagi.';
                } else {
                    $stmtUpdate = $conn->prepare("UPDATE orders SET status = ? WHERE orderid = ?");
                    $stmtUpdate->execute([$status_db, $order_id]);

                    // Admin yang memproses pesanan dianggap sudah
                    // mengonfirmasi pembayaran seluruh toko.
                    if ($isAdmin && $status_db === 'diproses') {
                        $upBayar = $conn->prepare("
                            UPDATE order_store_payments
                            SET status = 'dibayar', confirmed_by = ?, confirmed_at = NOW()
                            WHERE orderid = ?
                        ");
                        $upBayar->execute([$userid, $order_id]);
                    }

                    // Kembalikan stok hanya saat berubah menjadi dibatalkan.
                    if ($status_db === 'dibatalkan' && $oldStatus !== 'dibatalkan') {
                        $restore = $conn->prepare("
                            UPDATE products p
                            JOIN (
                                SELECT productid, SUM(jumlah) AS qty
                                FROM order_items
                                WHERE orderid = ?
                                GROUP BY productid
                            ) x ON p.productid = x.productid
                            SET p.stok = p.stok + x.qty
                        ");
                        $restore->execute([$order_id]);
                    }

                    $conn->commit();
                    header("Location: detailpenjualan.php?id=" . $order_id);
                    exit;
                }
            } catch (Throwable $ex) {
                if ($conn->inTransaction()) $conn->rollBack();
                error_log('Update status pesanan gagal: ' . $ex->getMessage());
                $status_error = 'Gagal mengubah status pesanan. Silakan coba lagi.';
            }
        }
    }
}

// Konfirmasi pembayaran khusus toko sendiri (pesanan bisa berisi banyak toko).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_bayar_toko'])) {
    csrf_require();
    $target_store = $isAdmin ? (int)($_POST['storeid'] ?? 0) : (int)$store_id;

    if ($target_store <= 0) {
        $status_error = 'Toko tidak dikenali. Pastikan akunmu terhubung dengan toko.';
    } else {
        $hasil_bayar = osp_confirm_store($conn, $order_id, $target_store, $userid);
        if (!empty($hasil_bayar['ok'])) {
            header('Location: detailpenjualan.php?id=' . $order_id . '&bayar=1');
            exit;
        }
        $status_error = (string)($hasil_bayar['pesan'] ?? 'Gagal mengonfirmasi pembayaran.');
    }
}

// Ambil data detail pesanan & pembeli
try {
    $stmt = $conn->prepare("
        SELECT DISTINCT o.*, u.nama_lengkap AS nama_pembeli,
               u.username AS username_pembeli, u.foto_profil AS foto_pembeli
        FROM orders o 
        JOIN users u ON o.userid = u.userid 
        LEFT JOIN order_items oi ON o.orderid = oi.orderid
        LEFT JOIN products p ON oi.productid = p.productid
        WHERE o.orderid = ? AND (? = 1 OR p.storeid = ? OR o.userid = ?)
    ");
    $stmt->execute([$order_id, $isAdmin ? 1 : 0, $store_id, $userid]);
    $order = $stmt->fetch();

    if (!$order) {
        header("Location: profile.php");
        exit;
    }

    // Ambil item produk yang dibeli dalam pesanan ini (termasuk info toko/penjual)
    $stmtItems = $conn->prepare("
        SELECT oi.*, p.nama_produk, p.foto_produk, p.storeid,
               s.nama_toko, s.foto_qris, s.userid AS penjual_userid
        FROM order_items oi 
        JOIN products p ON oi.productid = p.productid 
        LEFT JOIN stores s ON s.storeid = p.storeid
        WHERE oi.orderid = ?
    ");
    $stmtItems->execute([$order_id]);
    $items = $stmtItems->fetchAll();

    // Kelompokkan item per toko agar QRIS tiap penjual bisa ditampilkan
    $grouped_items = [];
    foreach ($items as $item) {
        $sid = (int)($item['storeid'] ?? 0);
        if (!isset($grouped_items[$sid])) {
            $grouped_items[$sid] = [
                'storeid'   => $sid,
                'nama_toko' => $item['nama_toko'] ?: 'Toko OK-KANTIN7',
                'foto_qris' => $item['foto_qris'] ?? '',
                'penjual_userid' => (int)($item['penjual_userid'] ?? 0),
                'items'     => [],
                'subtotal'  => 0,
            ];
        }
        $sub = isset($item['subtotal']) ? (float)$item['subtotal'] : ((int)$item['jumlah'] * (float)$item['harga']);
        $grouped_items[$sid]['items'][] = $item;
        $grouped_items[$sid]['subtotal'] += $sub;
    }
    $jumlah_toko = count($grouped_items);

    // Status pembayaran tiap toko. Baris dibuat otomatis, termasuk untuk
    // pesanan lama yang sudah diproses.
    $store_payments = osp_map($conn, $order_id);
    $jumlah_toko_bayar = 0;
    foreach ($grouped_items as $g) {
        $sid = (int)$g['storeid'];
        if (strtolower((string)($store_payments[$sid]['status'] ?? '')) === 'dibayar') {
            $jumlah_toko_bayar++;
        }
    }

} catch (PDOException $e) {
    error_log('Detail pesanan gagal dimuat: ' . $e->getMessage());
    http_response_code(500);
    die('Gagal memuat detail pesanan. Silakan coba lagi nanti.');
}

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

$placeholderMenuSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#f3f4f6"/><g fill="none" stroke="#9ca3af" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" transform="translate(22 22) scale(1.5)"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></g></svg>';
$placeholderMenu = 'data:image/svg+xml;utf8,' . rawurlencode($placeholderMenuSvg);

function badgeStatus($status) {
    $st = str_replace('_', ' ', strtolower($status));
    switch($st) {
        case 'menunggu_pembayaran':
        case 'menunggu pembayaran':
        case 'pending': return 'bg-yellow-100 text-yellow-800 border-yellow-300';
        case 'diproses': return 'bg-blue-100 text-blue-800 border-blue-300';
        case 'siap diambil':
        case 'siap_diambil': return 'bg-green-100 text-green-800 border-green-400 font-bold';
        case 'selesai': return 'bg-gray-100 text-gray-800 border-gray-300';
        case 'dibatalkan': return 'bg-red-100 text-red-800 border-red-300';
        default: return 'bg-gray-100 text-gray-800 border-gray-300';
    }
}

$status_display = str_replace('_', ' ', strtolower($order['status']));
$waktu_pesan = $order['tanggal_pesanan'] ?? $order['created_at'] ?? 'now';

// MENENTUKAN ROLE USER UNTUK HALAMAN INI
$is_buyer = ((int)$order['userid'] === $userid);
$is_seller = !$is_buyer && !$isAdmin;
$multi_store = $jumlah_toko > 1;
$toko_saya_bayar = strtolower((string)($store_payments[(int)$store_id]['status'] ?? '')) === 'dibayar';
$boleh_konfirmasi_bayar = !in_array($status_display, ['dibatalkan', 'selesai'], true);

// KODE PENGAMBILAN: pakai kode yang tersimpan di database, fallback 6 digit.
$kode_unik = !empty($order['kode_pengambilan'])
    ? $order['kode_pengambilan']
    : sprintf('%06d', ($order_id * 7919) % 1000000);

// Info tambahan untuk verifikasi pengambilan.
$nama_pemesan = trim((string)($order['nama_pemesan'] ?? ''));
$catatan_pesanan = trim((string)($order['catatan'] ?? ''));
$username_pembeli = trim((string)($order['username_pembeli'] ?? ''));
$foto_pembeli = trim((string)($order['foto_pembeli'] ?? ''));
$inisial_pembeli = strtoupper(substr(trim((string)($order['nama_pembeli'] ?? 'P')), 0, 1));
if ($inisial_pembeli === '') {
    $inisial_pembeli = 'P';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan - OK-KANTIN7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #FDFBF7; }
    </style>
    <?php include __DIR__ . '/animasi-head.php'; ?>
</head>
<body class="text-black pb-20">

    <div class="max-w-[800px] mx-auto px-4 pt-10">
        <a href="<?= $isAdmin ? 'admin.php#laporan' : ($is_buyer ? 'pesanan_saya.php' : 'dashboard.php') ?>" data-back class="text-sm font-bold text-[#800020] hover:underline mb-6 inline-block">&larr; Kembali</a>

        <div class="order-hero bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-black/10">
            <!-- Header Pesanan -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 pb-6 mb-6">
                <div>
                    <p class="text-xs text-black/50 font-bold uppercase tracking-wider">
                        Order ID #<?= htmlspecialchars($order['orderid']) ?>
                        <?php if ($isAdmin): ?>
                            <span class="ml-1 inline-block bg-[#800020] text-[#ffd700] text-[9px] font-black px-2 py-0.5 rounded-md align-middle">Mode Admin</span>
                        <?php endif; ?>
                    </p>
                    <h1 class="text-2xl font-extrabold mt-1">Pesanan dari: <?= htmlspecialchars($order['nama_pembeli']) ?></h1>
                    <p class="text-xs font-semibold text-[#800020] mt-1">Asal Kelas: <?= htmlspecialchars($order['alamat_pengiriman'] ?? '-') ?></p>
                    <p class="text-xs text-black/60 mt-1">Waktu Pesan: <?= date('d M Y, H:i', strtotime($waktu_pesan)) ?></p>
                </div>
                <span class="anim-fade-down px-4 py-2 rounded-full border text-xs text-center capitalize <?= badgeStatus($order['status']) ?>">
                    <?= htmlspecialchars($status_display) ?>
                </span>
            </div>

            <?php if ($status_error !== ''): ?>
                <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-bold text-red-700"><?= htmlspecialchars($status_error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['bayar'])): ?>
                <div class="mb-6 rounded-2xl bg-green-50 border border-green-200 px-4 py-3 text-xs font-bold text-green-700">
                    Pembayaran toko berhasil dikonfirmasi.
                    <?= $jumlah_toko_bayar >= $jumlah_toko
                        ? 'Semua toko sudah lunas, pesanan masuk diproses.'
                        : 'Menunggu konfirmasi toko lain.' ?>
                </div>
            <?php endif; ?>

            <!-- CATATAN PESANAN & NAMA PEMESAN -->
            <?php
                $nama_berbeda = $nama_pemesan !== '' && strcasecmp($nama_pemesan, (string)$order['nama_pembeli']) !== 0;
            ?>
            <?php if ($catatan_pesanan !== '' || $nama_berbeda): ?>
                <div class="mb-6 rounded-2xl border border-[#ffd700] bg-[#FFF6DC] p-4 sm:p-5 text-left">
                    <p class="text-[10px] font-black uppercase tracking-wider text-[#800020]">Catatan Pesanan</p>
                    <?php if ($nama_berbeda): ?>
                        <p class="text-sm font-bold text-gray-900 mt-1.5">Nama pemesan: <?= htmlspecialchars($nama_pemesan) ?></p>
                    <?php endif; ?>
                    <?php if ($catatan_pesanan !== ''): ?>
                        <p class="text-sm font-medium text-gray-700 mt-1 whitespace-pre-line"><?= htmlspecialchars($catatan_pesanan) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- BAGIAN KODE UNIK (Muncul setelah status bukan lagi menunggu pembayaran) -->
            <?php if (!in_array($status_display, ['menunggu pembayaran', 'pending', 'dibatalkan'])): ?>
                <div class="code-box bg-[#FFF6DC] p-5 rounded-2xl border border-[#ffd700] mb-8 text-center shadow-sm">
                    <p class="text-sm font-bold text-black/70 uppercase tracking-wide">Kode Pengambilan</p>
                    <p class="text-4xl font-extrabold text-[#800020] tracking-[0.25em] mt-2"><?= htmlspecialchars($kode_unik) ?></p>
                    <?php if ($is_buyer): ?>
                        <p class="text-xs text-black/60 mt-2">Tunjukkan kode ini ke penjual saat mengambil pesanan. Penjual akan mencocokkan kode dengan pesananmu.</p>
                    <?php else: ?>
                        <div class="mt-4 pt-4 border-t border-[#ffd700]/60 flex items-center gap-3 text-left">
                            <?php if ($foto_pembeli !== ''): ?>
                                <img src="<?= htmlspecialchars($foto_pembeli) ?>" alt="Foto pembeli" class="w-12 h-12 shrink-0 rounded-full object-cover border-2 border-white shadow-sm" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div style="display:none" class="w-12 h-12 shrink-0 rounded-full bg-[#800020] text-[#ffd700] items-center justify-center font-black text-lg"><?= htmlspecialchars($inisial_pembeli) ?></div>
                            <?php else: ?>
                                <div class="w-12 h-12 shrink-0 rounded-full bg-[#800020] text-[#ffd700] flex items-center justify-center font-black text-lg"><?= htmlspecialchars($inisial_pembeli) ?></div>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <p class="text-[9px] font-black uppercase tracking-wider text-black/40">Akun pembeli</p>
                                <p class="text-sm font-extrabold text-gray-900 truncate">
                                    <?= htmlspecialchars($order['nama_pembeli']) ?>
                                    <?php if ($username_pembeli !== ''): ?>
                                        <span class="text-xs font-bold text-gray-500">@<?= htmlspecialchars($username_pembeli) ?></span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-xs font-semibold text-gray-600">Kelas: <?= htmlspecialchars($order['alamat_pengiriman'] ?? '-') ?></p>
                                <?php if ($nama_berbeda): ?>
                                    <p class="text-xs font-semibold text-[#800020]">Nama pemesan: <?= htmlspecialchars($nama_pemesan) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="text-[11px] font-semibold text-black/60 mt-3 leading-relaxed">Minta pembeli membuka menu <b>Pesanan Saya</b>. Cocokkan nama akun, kelas, dan kode di atas sebelum menyerahkan pesanan.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- BAGIAN QR CODE PEMBAYARAN (Hanya untuk pembeli saat belum dibayar) -->
            <?php if ($is_buyer && in_array($status_display, ['menunggu pembayaran', 'pending'])): ?>
                <div class="mb-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-bold text-lg">Scan QRIS untuk Membayar</h3>
                            <p class="text-xs text-black/50 mt-1">
                                <?php if ($jumlah_toko > 1): ?>
                                    Pesananmu berisi menu dari <b><?= $jumlah_toko ?> penjual berbeda</b>. Silakan scan QRIS masing-masing penjual sesuai subtotalnya.
                                <?php else: ?>
                                    Silakan scan QRIS penjual di bawah ini menggunakan E-Wallet atau M-Banking.
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="self-start sm:self-auto px-3 py-1 rounded-full bg-[#FFF6DC] border border-[#ffd700] text-[11px] font-bold text-[#800020] whitespace-nowrap"><?= $jumlah_toko ?> Penjual</span>
                    </div>

                    <div class="grid grid-cols-1 <?= $jumlah_toko > 1 ? 'sm:grid-cols-2' : '' ?> gap-4">
                        <?php foreach ($grouped_items as $g): ?>
                            <?php
                                $bayar_toko = $store_payments[(int)$g['storeid']] ?? null;
                                $sudah_bayar_toko = strtolower((string)($bayar_toko['status'] ?? '')) === 'dibayar';
                            ?>
                            <div class="qr-card bg-white p-5 rounded-2xl border <?= $sudah_bayar_toko ? 'border-green-300' : 'border-gray-200' ?> text-center shadow-sm flex flex-col">
                                <p class="text-[10px] uppercase tracking-wider font-bold text-black/40">Pembayaran ke</p>
                                <h4 class="font-extrabold text-base text-[#800020] mt-0.5 break-words"><?= htmlspecialchars($g['nama_toko']) ?></h4>
                                <?php if ($sudah_bayar_toko): ?>
                                    <span class="self-center mt-2 px-3 py-1 rounded-full bg-green-100 border border-green-300 text-[10px] font-black uppercase tracking-wide text-green-700">Pembayaran Dikonfirmasi</span>
                                <?php endif; ?>

                                <?php if ($sudah_bayar_toko): ?>
                                    <div class="mx-auto w-44 h-44 sm:w-48 sm:h-48 flex flex-col items-center justify-center bg-green-50 border border-green-200 rounded-xl my-4 text-green-700 px-4">
                                        <svg width="44" height="44" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <p class="text-[11px] font-bold mt-2 leading-snug">Pembayaran ke toko ini sudah dikonfirmasi penjual.</p>
                                    </div>
                                <?php elseif (!empty($g['foto_qris'])): ?>
                                    <img src="<?= htmlspecialchars($g['foto_qris']) ?>" alt="QRIS <?= htmlspecialchars($g['nama_toko']) ?>" class="mx-auto w-44 h-44 sm:w-48 sm:h-48 object-contain bg-white border border-gray-200 p-2 rounded-xl my-4" onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div style="display:none" class="mx-auto w-44 h-44 sm:w-48 sm:h-48 items-center justify-center bg-gray-50 border border-dashed border-gray-300 rounded-xl my-4 text-xs text-gray-400 px-4 text-center">
                                        Gambar QRIS gagal dimuat. Silakan hubungi penjual.
                                    </div>
                                <?php else: ?>
                                    <div class="mx-auto w-44 h-44 sm:w-48 sm:h-48 flex flex-col items-center justify-center bg-gray-50 border border-dashed border-gray-300 rounded-xl my-4 text-gray-400 px-4">
                                        <svg width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                        <p class="text-[11px] font-bold mt-2 leading-snug">Penjual belum mengunggah QRIS. Silakan bayar tunai atau hubungi penjual.</p>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-auto pt-3 border-t border-gray-100">
                                    <p class="text-[11px] text-gray-500 font-semibold"><?= count($g['items']) ?> menu dari toko ini</p>
                                    <p class="text-xl font-extrabold text-[#800020] mt-1"><?= rupiah($g['subtotal']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 bg-white px-5 py-4 rounded-2xl border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-1 shadow-sm">
                        <p class="text-sm text-black/60 font-semibold">Total seluruh pesanan</p>
                        <p class="text-xl font-extrabold text-[#800020]"><?= rupiah($order['total_harga']) ?></p>
                    </div>

                    <?php if ($jumlah_toko_bayar > 0 && $jumlah_toko_bayar < $jumlah_toko): ?>
                        <div class="mt-4 px-6 py-3 bg-amber-50 text-amber-800 font-bold rounded-xl border border-amber-200 w-full sm:w-max mx-auto text-sm text-center">
                            <?= $jumlah_toko_bayar ?> dari <?= $jumlah_toko ?> penjual sudah mengonfirmasi pembayaran. Menunggu toko lainnya...
                        </div>
                    <?php else: ?>
                        <div class="mt-4 px-6 py-3 bg-gray-100 text-gray-500 font-bold rounded-xl border border-gray-200 w-full sm:w-max mx-auto text-sm text-center">
                            Menunggu Penjual Memverifikasi Pembayaran...
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Daftar Item Makanan/Minuman -->
            <h2 class="text-lg font-bold mb-4">Daftar Menu</h2>
            <div class="space-y-4 mb-8">
                <?php foreach ($items as $item): ?>
                <?php $foto_item = !empty($item['foto_produk']) ? $item['foto_produk'] : $placeholderMenu; ?>
                <div class="order-item flex items-center gap-3 sm:gap-4 bg-gray-50 p-3 sm:p-4 rounded-2xl border border-gray-100">
                    <img src="<?= htmlspecialchars($foto_item) ?>" onerror="this.onerror=null;this.src='<?= $placeholderMenu ?>';" class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 object-cover rounded-xl border bg-white" alt="Foto">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-sm break-words"><?= htmlspecialchars($item['nama_produk']) ?></p>
                        <?php if ($jumlah_toko > 1): ?>
                            <p class="text-[10px] font-bold text-[#800020]/70 mt-0.5 truncate">🏪 <?= htmlspecialchars($item['nama_toko'] ?: 'Toko') ?></p>
                        <?php endif; ?>
                        <p class="text-xs text-black/50 mt-1"><?= (int)$item['jumlah'] ?>x @ <?= rupiah($item['harga']) ?></p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="font-bold text-[#800020] text-sm sm:text-base"><?= rupiah(isset($item['subtotal']) ? $item['subtotal'] : ((int)$item['jumlah'] * (float)$item['harga'])) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="flex justify-between items-center bg-gray-50 p-5 rounded-2xl border border-gray-200 mb-8">
                <span class="font-bold text-black/70">Total Pembayaran</span>
                <span class="text-xl font-extrabold text-[#800020]"><?= rupiah($order['total_harga']) ?></span>
            </div>

            <!-- LAPORKAN PENJUAL (KHUSUS PEMBELI) -->
            <?php if ($is_buyer): ?>
                <div class="reveal border-t border-gray-100 pt-6 mb-8">
                    <div class="flex items-start gap-3 bg-[#fdfaf7] border border-gray-200 rounded-2xl p-4 sm:p-5">
                        <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                            <svg width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black text-gray-900">Mengalami penipuan atau masalah dengan penjual?</p>
                            <p class="text-xs text-gray-500 font-semibold mt-1 leading-relaxed">
                                Laporkan penjual dengan penjelasan dan foto bukti (screenshot chat, bukti transfer, dll).
                                Admin akan meninjau dan bisa memblokir akun yang terbukti menipu.
                            </p>
                            <div class="flex flex-wrap gap-2 mt-3">
                                <?php foreach ($grouped_items as $g):
                                    $uidLap = (int)($g['penjual_userid'] ?? 0);
                                    if ($uidLap <= 0) continue;
                                    $pidLap = (int)($g['items'][0]['productid'] ?? 0);
                                ?>
                                    <a href="lapor.php?userid=<?= $uidLap ?>&orderid=<?= (int)$order_id ?><?= $pidLap > 0 ? '&productid=' . $pidLap : '' ?>"
                                       class="inline-flex items-center gap-1.5 bg-white hover:bg-red-600 text-red-600 hover:text-white border border-red-200 text-[11px] font-black px-3.5 py-2 rounded-full transition">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                        Laporkan <?= htmlspecialchars($g['nama_toko']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- STATUS PEMBAYARAN PER TOKO -->
            <?php if ($is_seller || $isAdmin): ?>
                <div class="reveal border-t border-gray-100 pt-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-[#800020] mb-2">Pembayaran per Toko</h2>
                    <p class="text-xs text-black/50 font-semibold mb-4">
                        <?= $isAdmin
                            ? 'Konfirmasi pembayaran tiap toko. Admin juga bisa memakai tombol status di bawah.'
                            : 'Konfirmasi hanya untuk produk toko kamu. Pesanan diproses setelah semua toko mengonfirmasi.' ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach ($grouped_items as $g):
                            $sid = (int)$g['storeid'];
                            $sp = $store_payments[$sid] ?? null;
                            $lunas = strtolower((string)($sp['status'] ?? '')) === 'dibayar';
                            $milikSaya = !$isAdmin && $sid === (int)$store_id;
                        ?>
                            <div class="rounded-2xl border <?= $lunas ? 'border-green-200 bg-green-50/60' : 'border-gray-200 bg-white' ?> p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm font-extrabold text-gray-900 break-words"><?= htmlspecialchars($g['nama_toko']) ?></p>
                                        <p class="text-[11px] font-semibold text-black/50"><?= count($g['items']) ?> menu &bull; <?= rupiah($g['subtotal']) ?></p>
                                    </div>
                                    <span class="shrink-0 px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-wide border <?= $lunas ? 'bg-green-100 text-green-700 border-green-300' : 'bg-amber-100 text-amber-800 border-amber-300' ?>">
                                        <?= $lunas ? 'Lunas' : 'Menunggu' ?>
                                    </span>
                                </div>
                                <?php if ($lunas && !empty($sp['confirmed_at'])): ?>
                                    <p class="text-[10px] font-semibold text-green-700 mt-2">Dikonfirmasi <?= date('d M Y, H:i', strtotime((string)$sp['confirmed_at'])) ?></p>
                                <?php endif; ?>
                                <?php if (!$lunas && $boleh_konfirmasi_bayar && ($milikSaya || $isAdmin)): ?>
                                    <form method="POST" class="mt-3">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="konfirmasi_bayar_toko" value="1">
                                        <?php if ($isAdmin): ?><input type="hidden" name="storeid" value="<?= $sid ?>"><?php endif; ?>
                                        <button type="submit" class="w-full px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl transition shadow-sm" onclick="return confirm('Konfirmasi pembayaran untuk toko ini sudah diterima?');">
                                            Konfirmasi Pembayaran Diterima
                                        </button>
                                    </form>
                                <?php elseif (!$lunas && $milikSaya): ?>
                                    <p class="text-[10px] font-semibold text-amber-700 mt-2">Pesanan sudah final, pembayaran tidak bisa dikonfirmasi lagi.</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($is_seller && $multi_store): ?>
                        <p class="text-[11px] font-semibold text-black/50 mt-3 leading-relaxed">
                            Setelah semua toko mengonfirmasi, status pesanan otomatis menjadi <b>Diproses</b>. Untuk pesanan multi-toko, status siap diambil/selesai diatur admin agar adil bagi semua penjual.
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- AKSI PENJUAL / ADMIN (TOMBOL KONFIRMASI PEMBAYARAN DAN BATALKAN) -->
            <?php if ($isAdmin || ($is_seller && !$multi_store)): ?>
                <div class="reveal border-t border-gray-100 pt-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-[#800020] mb-4"><?= $isAdmin ? 'Aksi Admin (Ubah Status)' : 'Aksi Penjual (Ubah Status)' ?></h2>
                    <form method="POST" class="flex flex-wrap gap-3">
                        <?= csrf_field() ?>
                        
                        <!-- Saat Masih Menunggu Pembayaran -->
                        <?php if (in_array($status_display, ['menunggu pembayaran', 'pending'])): ?>
                            <?php if ($isAdmin): ?>
                                <button type="submit" name="status_baru" value="Diproses" class="btn-lift btn-shine px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-full transition shadow-md">
                                    Sudah Dibayar (Proses Pesanan)
                                </button>
                                <p class="text-xs text-black/50 w-full mt-1">*Klik jika saldo QRIS sudah masuk. Semua toko akan ditandai lunas.</p>
                            <?php else: ?>
                                <p class="text-xs font-semibold text-black/60 w-full">Gunakan tombol <b>Konfirmasi Pembayaran Diterima</b> di panel atas setelah saldo QRIS masuk.</p>
                            <?php endif; ?>
                        
                        <!-- Saat Makanan Sedang Dibuat (Diproses) -->
                        <?php elseif ($status_display === 'diproses'): ?>
                            <button type="submit" name="status_baru" value="Siap Diambil" class="btn-lift btn-shine px-5 py-2.5 bg-green-500 hover:bg-green-600 text-white text-sm font-bold rounded-full transition shadow-lg shadow-green-200">
                                Tandai "Siap Diambil"
                            </button>
                            <p class="text-xs text-black/50 w-full mt-1">*Klik ini jika makanan sudah ditaruh di meja stan dan siap diambil pembeli.</p>
                        
                        <!-- Saat Makanan Siap Diambil Pembeli -->
                        <?php elseif (in_array($status_display, ['siap diambil', 'siap_diambil'])): ?>
                            <button type="submit" name="status_baru" value="Selesai" class="btn-lift btn-shine px-5 py-2.5 bg-[#800020] hover:bg-[#4a0013] text-white text-sm font-bold rounded-full transition">
                                Selesai (Pesanan Diambil)
                            </button>
                            <p class="text-xs text-black/50 w-full mt-1">*Klik ini setelah mencocokkan Kode Unik dan menyerahkan makanan ke pembeli.</p>
                        
                        <?php else: ?>
                            <p class="text-sm font-bold text-black/50 italic">Pesanan ini sudah <?= htmlspecialchars($status_display) ?>.</p>
                        <?php endif; ?>
                        
                        <!-- Tombol Batalkan Pesanan -->
                        <?php if (!in_array($status_display, ['selesai', 'dibatalkan'])): ?>
                            <button type="submit" name="status_baru" value="Dibatalkan" class="px-5 py-2.5 bg-red-100 hover:bg-red-200 text-red-700 text-sm font-bold rounded-full transition mt-2 md:mt-0" onclick="return confirm('Yakin ingin membatalkan pesanan ini?');">
                                Batalkan Pesanan
                            </button>
                        <?php endif; ?>
                        
                        <input type="hidden" name="update_status" value="1">
                    </form>
                </div>
            <?php endif; ?>

        </div>
    </div>

</body>
</html>