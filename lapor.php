<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/site_logo.php';
require_once __DIR__ . '/local_upload.php';
require_once __DIR__ . '/laporan_helper.php';
require_once __DIR__ . '/upload_helper.php';

function lapor_e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function lapor_panjang(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

$uid = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($uid <= 0) {
    header('Location: Login.php');
    exit;
}

// Identitas pelapor
$meStmt = $conn->prepare("SELECT userid, nama_lengkap, role FROM users WHERE userid = ? LIMIT 1");
$meStmt->execute([$uid]);
$me = $meStmt->fetch();
if (!$me) {
    session_destroy();
    header('Location: Login.php');
    exit;
}

$reportedId = (int)($_POST['userid'] ?? $_GET['userid'] ?? 0);
$productId  = (int)($_POST['productid'] ?? $_GET['productid'] ?? 0);
$orderId    = (int)($_POST['orderid'] ?? $_GET['orderid'] ?? 0);

// Ambil akun yang dilaporkan
$target = null;
if ($reportedId > 0) {
    $tStmt = $conn->prepare("
        SELECT u.userid, u.nama_lengkap, u.email, u.role,
               COALESCE(u.is_banned, FALSE) AS is_banned,
               s.storeid, s.nama_toko
        FROM users u
        LEFT JOIN stores s ON s.userid = u.userid
        WHERE u.userid = ?
        LIMIT 1
    ");
    $tStmt->execute([$reportedId]);
    $target = $tStmt->fetch() ?: null;
}

// Validasi konteks produk: produk harus milik akun yang dilaporkan
if ($productId > 0 && $target) {
    $cekProduk = $conn->prepare("
        SELECT p.productid, p.nama_produk
        FROM products p
        JOIN stores s ON s.storeid = p.storeid
        WHERE p.productid = ? AND s.userid = ?
        LIMIT 1
    ");
    $cekProduk->execute([$productId, $reportedId]);
    $produkKonteks = $cekProduk->fetch() ?: null;
    if (!$produkKonteks) {
        $productId = 0;
    }
} else {
    $produkKonteks = null;
}

// Validasi konteks pesanan: hanya pesanan milik pelapor
$pesananKonteks = null;
if ($orderId > 0) {
    $cekOrder = $conn->prepare("SELECT orderid, nomor_pesanan FROM orders WHERE orderid = ? AND userid = ? LIMIT 1");
    $cekOrder->execute([$orderId, $uid]);
    $pesananKonteks = $cekOrder->fetch() ?: null;
    if (!$pesananKonteks) {
        $orderId = 0;
    }
}

$backUrl = 'Home.php';
if ($productId > 0) {
    $backUrl = 'detailproduk.php?id=' . $productId . '#ulasan';
} elseif ($orderId > 0) {
    $backUrl = 'detailpenjualan.php?id=' . $orderId;
}

if (!$target) {
    $fatal = 'Akun yang ingin dilaporkan tidak ditemukan atau sudah tidak tersedia.';
} elseif ((int)$target['userid'] === $uid) {
    $target = null;
    $fatal = 'Kamu tidak bisa melaporkan akunmu sendiri.';
} elseif (strtolower((string)$target['role']) === 'admin') {
    $target = null;
    $fatal = 'Akun admin tidak dapat dilaporkan melalui form ini. Hubungi pengelola sekolah jika ada masalah.';
} else {
    $fatal = '';
}

// Cek laporan yang masih berjalan (mencegah spam)
$laporanAktif = null;
if ($target) {
    $cekTunggu = $conn->prepare("
        SELECT reportid, status, tanggal_report
        FROM reports
        WHERE reporter_userid = ? AND reported_userid = ? AND status IN ('menunggu', 'diproses')
        ORDER BY reportid DESC LIMIT 1
    ");
    $cekTunggu->execute([$uid, $reportedId]);
    $laporanAktif = $cekTunggu->fetch() ?: null;
}

if (empty($_SESSION['lapor_csrf'])) {
    $_SESSION['lapor_csrf'] = bin2hex(random_bytes(24));
}
$csrf = $_SESSION['lapor_csrf'];

$errors = [];
$sukses = null;
if (isset($_SESSION['lapor_sukses']) && is_array($_SESSION['lapor_sukses'])) {
    $sukses = $_SESSION['lapor_sukses'];
    unset($_SESSION['lapor_sukses']);
}

// ================= PROSES PENGIRIMAN LAPORAN =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_laporan'])) {
    if (!$target) {
        $errors[] = 'Akun yang dilaporkan tidak valid.';
    }
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Sesi laporan tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($laporanAktif) {
        $errors[] = 'Kamu masih punya laporan yang sedang diproses untuk akun ini. Tunggu admin meninjaunya.';
    }

    $kategori = (string)($_POST['kategori'] ?? '');
    if (!array_key_exists($kategori, laporan_kategori())) {
        $errors[] = 'Pilih jenis laporan yang sesuai.';
    }

    $penjelasan = trim((string)($_POST['penjelasan'] ?? ''));
    if (lapor_panjang($penjelasan) < 20) {
        $errors[] = 'Ceritakan kejadiannya minimal 20 karakter agar admin bisa menindaklanjuti.';
    } elseif (lapor_panjang($penjelasan) > 2000) {
        $errors[] = 'Penjelasan maksimal 2000 karakter.';
    }

    // Kumpulkan file foto
    $kandidatFoto = [];
    if (isset($_FILES['foto']) && is_array($_FILES['foto']['name'])) {
        $totalFile = count($_FILES['foto']['name']);
        if ($totalFile > 3) {
            $errors[] = 'Maksimal 3 foto bukti.';
        }
        foreach ($_FILES['foto']['name'] as $i => $namaAsli) {
            if (($i >= 3) || ($_FILES['foto']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $kandidatFoto[] = [
                'name' => $namaAsli,
                'tmp'  => $_FILES['foto']['tmp_name'][$i],
                'size' => (int)($_FILES['foto']['size'][$i] ?? 0),
                'error' => (int)($_FILES['foto']['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            ];
        }
    }
    if (empty($kandidatFoto)) {
        $errors[] = 'Lampirkan minimal 1 foto bukti (screenshot chat, bukti transfer, dll).';
    }

    $fotoSiap = [];
    if (empty($errors)) {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        foreach ($kandidatFoto as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Foto "' . lapor_e($file['name']) . '" gagal diunggah. Coba pilih ulang.';
                continue;
            }
            if ($file['size'] <= 0 || $file['size'] > 3 * 1024 * 1024) {
                $errors[] = 'Setiap foto maksimal 3MB.';
                continue;
            }

            [$valid, $extOrError] = upload_validate_image((string)$file['tmp'], (string)$file['name'], 3 * 1024 * 1024);
            if (!$valid) {
                $errors[] = 'File "' . lapor_e($file['name']) . '": ' . $extOrError;
                continue;
            }

            $ext = $extOrError === 'jpeg' ? 'jpg' : $extOrError;
            $fotoSiap[] = $file + ['ext' => $ext, 'mime' => $allowed[$extOrError]];
        }
    }

    if (empty($errors)) {
        $tersimpan = [];
        $gagalUpload = false;
        $dirLokal = __DIR__ . '/uploads/laporan/';
        if (!upload_ensure_dir($dirLokal)) {
            $errors[] = 'Folder upload laporan tidak dapat disiapkan.';
        }
        foreach ($fotoSiap as $file) {
            if (!empty($errors)) {
                break;
            }
            $namaBaru = upload_random_name('laporan_' . $uid . '_' . $reportedId, $file['ext']);
            $path = upload_save_local(
                $file['tmp'],
                'laporan/' . $namaBaru,
                $file['mime'],
                $dirLokal,
                'uploads/laporan/',
                $namaBaru
            );
            if ($path === false) {
                $gagalUpload = true;
                break;
            }
            $tersimpan[] = $path;
        }

        if ($gagalUpload || empty($tersimpan)) {
            foreach ($tersimpan as $path) {
                if (str_starts_with($path, 'uploads/laporan/')) {
                    @unlink(__DIR__ . '/' . $path);
                }
            }
            $errors[] = 'Foto bukti gagal disimpan. Coba lagi dengan ukuran lebih kecil.';
        }

        if (empty($errors)) {
            try {
                $conn->beginTransaction();
                $ins = $conn->prepare("
                    INSERT INTO reports (reporter_userid, reported_userid, productid, orderid, kategori, penjelasan)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $uid,
                    $reportedId,
                    $productId > 0 ? $productId : null,
                    $orderId > 0 ? $orderId : null,
                    $kategori,
                    $penjelasan
                ]);
                $reportidBaru = (int)$conn->lastInsertId();

                $insFoto = $conn->prepare("INSERT INTO report_photos (reportid, nama_file) VALUES (?, ?)");
                foreach ($tersimpan as $path) {
                    $insFoto->execute([$reportidBaru, $path]);
                }
                $conn->commit();

                $_SESSION['lapor_sukses'] = [
                    'reportid' => $reportidBaru,
                    'nama' => (string)$target['nama_lengkap'],
                ];
                header('Location: lapor.php?userid=' . $reportedId . ($productId > 0 ? '&productid=' . $productId : '') . ($orderId > 0 ? '&orderid=' . $orderId : '') . '&terkirim=1');
                exit;
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                foreach ($tersimpan as $path) {
                    if (str_starts_with($path, 'uploads/laporan/')) {
                        @unlink(__DIR__ . '/' . $path);
                    }
                }
                $errors[] = 'Laporan gagal disimpan ke database. Pastikan migrasi report_migration.sql sudah dijalankan.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Laporkan Penjual | OK-KANTIN7</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <?php include __DIR__ . '/animasi-head.php'; ?>
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #fdfbf7; }
        .lapor-card { box-shadow: 0 14px 40px rgba(128, 0, 32, .08); }
        .lapor-input:focus { border-color: #800020; box-shadow: 0 0 0 4px rgba(255, 215, 0, .25); }
        .foto-preview { aspect-ratio: 1 / 1; object-fit: cover; }
    </style>
</head>
<body class="text-[#1d1a1a] min-h-screen pb-16">

    <!-- Top bar -->
    <header class="bg-[#800020] text-white sticky top-0 z-40 shadow-md">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3.5 flex items-center gap-3">
            <a href="<?= lapor_e($backUrl) ?>" data-back class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition shrink-0" aria-label="Kembali" title="Kembali">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div class="min-w-0">
                <p class="text-[10px] font-black uppercase tracking-[0.18em] text-[#ffd700]">Pusat Bantuan</p>
                <h1 class="text-sm sm:text-base font-black leading-tight truncate">Laporkan Penipuan / Scam</h1>
            </div>
            <span class="ml-auto flex items-center gap-2 shrink-0">
                <?= site_logo_img() ?>
                <span class="text-[10px] font-bold bg-white/10 border border-white/15 px-2.5 py-1 rounded-full hidden sm:inline-block">OK-KANTIN7</span>
            </span>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 pt-6 sm:pt-8 space-y-5">

        <?php if ($fatal !== ''): ?>
            <div class="lapor-card bg-white rounded-3xl border border-red-200 p-6 sm:p-8 text-center anim-fade-up">
                <div class="w-14 h-14 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center mx-auto mb-4">
                    <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4m0 4h.01"/></svg>
                </div>
                <h2 class="text-lg font-black">Laporan Tidak Bisa Dibuat</h2>
                <p class="text-sm text-gray-600 mt-2"><?= lapor_e($fatal) ?></p>
                <a href="<?= lapor_e($backUrl) ?>" data-back class="inline-flex items-center justify-center mt-5 bg-[#800020] hover:bg-black text-[#ffd700] text-sm font-black px-6 py-3 rounded-xl transition">Kembali</a>
            </div>

        <?php elseif ($sukses): ?>
            <div class="lapor-card bg-white rounded-3xl border border-green-200 p-6 sm:p-8 text-center anim-fade-up">
                <div class="w-16 h-16 rounded-full bg-green-100 text-green-700 flex items-center justify-center mx-auto mb-4 text-3xl font-black">✓</div>
                <h2 class="text-xl font-black text-green-800">Laporan Terkirim!</h2>
                <p class="text-sm text-gray-600 mt-2 max-w-md mx-auto">
                    Terima kasih sudah melapor. Laporan <strong>#<?= (int)($sukses['reportid'] ?? 0) ?></strong> terhadap
                    <strong><?= lapor_e($sukses['nama'] ?? $target['nama_lengkap'] ?? 'akun') ?></strong> sudah masuk ke admin
                    dan akan ditinjau. Kamu akan melihat statusnya di halaman ini.
                </p>
                <div class="flex flex-col sm:flex-row gap-2.5 justify-center mt-6">
                    <a href="<?= lapor_e('lapor.php?userid=' . $reportedId . ($productId > 0 ? '&productid=' . $productId : '') . ($orderId > 0 ? '&orderid=' . $orderId : '')) ?>" class="bg-[#800020] hover:bg-black text-[#ffd700] text-sm font-black px-6 py-3 rounded-xl transition">Cek Status Laporan</a>
                    <a href="<?= lapor_e($backUrl) ?>" data-back class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold px-6 py-3 rounded-xl transition">Kembali</a>
                </div>
            </div>

        <?php else: ?>

            <?php if ($laporanAktif): ?>
                <div class="lapor-card bg-white rounded-3xl border border-[#ffd700] p-5 sm:p-6 anim-fade-up">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-[#ffd700]/25 text-[#800020] flex items-center justify-center shrink-0 text-xl">⏳</div>
                        <div class="min-w-0">
                            <p class="font-black text-sm sm:text-base">Laporan kamu sedang ditinjau admin</p>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                Laporan <strong>#<?= (int)$laporanAktif['reportid'] ?></strong> untuk akun ini berstatus
                                <strong><?= lapor_e(laporan_status_label((string)$laporanAktif['status'])) ?></strong>.
                                Kamu bisa mengirim laporan baru setelah laporan ini selesai.
                            </p>
                        </div>
                    </div>
                </div>

            <?php elseif ($target && !empty($target['userid'])): ?>

                <?php if (!empty($errors)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl px-4 py-3.5 text-sm anim-fade-up">
                        <p class="font-black mb-1">Laporan belum bisa dikirim:</p>
                        <ul class="list-disc pl-5 space-y-0.5 font-semibold">
                            <?php foreach (array_unique($errors) as $pesan): ?>
                                <li><?= lapor_e($pesan) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Akun yang dilaporkan -->
                <div class="lapor-card bg-white rounded-3xl border border-gray-200 p-5 sm:p-6 anim-fade-up">
                    <p class="text-[10px] font-black uppercase tracking-[0.16em] text-gray-400 mb-3">Akun yang dilaporkan</p>
                    <div class="flex items-center gap-3.5">
                        <div class="w-14 h-14 rounded-2xl bg-[#800020] text-[#ffd700] flex items-center justify-center text-xl font-black shrink-0">
                            <?= lapor_e(strtoupper(substr((string)$target['nama_lengkap'], 0, 1))) ?>
                        </div>
                        <div class="min-w-0">
                            <p class="font-black text-base truncate"><?= lapor_e($target['nama_lengkap']) ?></p>
                            <p class="text-xs text-gray-500 font-semibold truncate"><?= lapor_e($target['email']) ?></p>
                            <?php if (!empty($target['nama_toko'])): ?>
                                <p class="text-xs font-bold text-[#800020] mt-1 truncate">🏪 <?= lapor_e($target['nama_toko']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="ml-auto text-[10px] font-black uppercase px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 border border-gray-200"><?= lapor_e($target['role']) ?></span>
                    </div>
                    <?php if ($produkKonteks || $pesananKonteks): ?>
                        <div class="mt-4 flex flex-wrap gap-2 text-[11px] font-bold">
                            <?php if ($produkKonteks): ?>
                                <span class="bg-[#fdfaf7] border border-gray-200 text-gray-600 px-3 py-1.5 rounded-full">Produk: <?= lapor_e($produkKonteks['nama_produk']) ?></span>
                            <?php endif; ?>
                            <?php if ($pesananKonteks): ?>
                                <span class="bg-[#fdfaf7] border border-gray-200 text-gray-600 px-3 py-1.5 rounded-full">Pesanan #<?= lapor_e($pesananKonteks['nomor_pesanan'] ?: $pesananKonteks['orderid']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($target['is_banned'])): ?>
                    <div class="bg-gray-100 border border-gray-300 rounded-2xl px-4 py-3.5 text-sm font-bold text-gray-700">
                        Akun ini sudah diblokir oleh admin. Kamu tetap bisa menghubungi admin jika masih ada masalah lain.
                    </div>
                <?php else: ?>
                    <div class="bg-[#ffd700]/15 border border-[#ffd700]/60 rounded-2xl px-4 py-3.5 text-xs sm:text-sm text-[#6f5a00]">
                        <strong class="text-[#800020]">Tips bukti kuat:</strong> lampirkan screenshot chat, bukti transfer, atau foto barang yang diterima. Laporan palsu bisa dikenakan sanksi.
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="lapor-card bg-white rounded-3xl border border-gray-200 p-5 sm:p-7 space-y-6 anim-fade-up" onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('button[type=submit]').innerHTML='Mengirim Laporan...';">
                        <input type="hidden" name="csrf" value="<?= lapor_e($csrf) ?>">
                        <input type="hidden" name="userid" value="<?= (int)$reportedId ?>">
                        <?php if ($productId > 0): ?><input type="hidden" name="productid" value="<?= (int)$productId ?>"><?php endif; ?>
                        <?php if ($orderId > 0): ?><input type="hidden" name="orderid" value="<?= (int)$orderId ?>"><?php endif; ?>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wide text-gray-600 mb-2">Jenis Laporan <span class="text-red-500">*</span></label>
                            <select name="kategori" required class="lapor-input w-full border border-gray-300 rounded-2xl px-4 py-3.5 text-sm font-semibold bg-white outline-none transition">
                                <option value="">— Pilih jenis laporan —</option>
                                <?php foreach (laporan_kategori() as $key => $label): ?>
                                    <option value="<?= lapor_e($key) ?>" <?= (($_POST['kategori'] ?? '') === $key) ? 'selected' : '' ?>><?= lapor_e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <div class="flex items-end justify-between gap-3 mb-2">
                                <label class="block text-xs font-black uppercase tracking-wide text-gray-600">Ceritakan Kejadiannya <span class="text-red-500">*</span></label>
                                <span id="hitungPenjelasan" class="text-[11px] font-bold text-gray-400">0 / 2000</span>
                            </div>
                            <textarea name="penjelasan" id="penjelasan" rows="6" required minlength="20" maxlength="2000"
                                placeholder="Contoh: Saya sudah transfer Rp25.000 untuk pesanan #12, tapi penjual tidak mengirim pesanan dan tidak membalas chat sejak kemarin..."
                                class="lapor-input w-full border border-gray-300 rounded-2xl px-4 py-3.5 text-sm outline-none transition resize-y"><?= lapor_e($_POST['penjelasan'] ?? '') ?></textarea>
                            <p class="text-[11px] text-gray-400 font-semibold mt-1.5">Minimal 20 karakter. Sertakan tanggal, nominal, dan kronologi singkat.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black uppercase tracking-wide text-gray-600 mb-2">Foto Bukti <span class="text-red-500">*</span> <span class="text-gray-400 normal-case font-semibold">(1–3 foto, maks 3MB/foto)</span></label>
                            <label for="fotoInput" id="dropArea" class="flex flex-col items-center justify-center w-full border-2 border-dashed border-gray-300 hover:border-[#800020] bg-[#fdfaf7] rounded-2xl px-4 py-8 cursor-pointer transition text-center">
                                <div class="w-12 h-12 rounded-full bg-[#ffd700]/25 text-[#800020] flex items-center justify-center mb-3">
                                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.5-4.5a2.5 2.5 0 013.5 0L17 16m-2-2l1.5-1.5a2.5 2.5 0 013.5 0L21 14M4 20h16a1 1 0 001-1V6a1 1 0 00-1-1H4a1 1 0 00-1 1v13a1 1 0 001 1z"/></svg>
                                </div>
                                <p class="text-sm font-black text-gray-700">Ketuk untuk pilih foto</p>
                                <p class="text-xs text-gray-400 font-semibold mt-1">JPG, PNG, atau WEBP</p>
                            </label>
                            <input type="file" id="fotoInput" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple class="hidden">
                            <div id="previewFoto" class="grid grid-cols-3 gap-2.5 mt-3"></div>
                        </div>

                        <button type="submit" name="kirim_laporan" value="1" class="w-full bg-[#800020] hover:bg-black text-[#ffd700] font-black text-sm py-4 rounded-2xl transition shadow-lg shadow-[#800020]/20 disabled:opacity-70 disabled:cursor-wait">
                            Kirim Laporan ke Admin
                        </button>
                        <p class="text-[11px] text-gray-400 text-center font-semibold -mt-2">Admin akan meninjau laporan dan bisa memblokir akun yang terbukti melakukan penipuan.</p>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

    </main>

    <script>
        (function () {
            const input = document.getElementById('fotoInput');
            const preview = document.getElementById('previewFoto');
            const drop = document.getElementById('dropArea');
            const penjelasan = document.getElementById('penjelasan');
            const hitung = document.getElementById('hitungPenjelasan');

            if (penjelasan && hitung) {
                const updateCount = function () {
                    hitung.textContent = penjelasan.value.length + ' / 2000';
                };
                penjelasan.addEventListener('input', updateCount);
                updateCount();
            }

            if (!input || !preview) return;

            input.addEventListener('change', function () {
                preview.innerHTML = '';
                const files = Array.from(input.files || []).slice(0, 3);
                files.forEach(function (file) {
                    if (!file.type.startsWith('image/')) return;
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const wrap = document.createElement('div');
                        wrap.className = 'relative rounded-xl overflow-hidden border border-gray-200 bg-gray-50';
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'foto-preview w-full';
                        img.alt = 'Pratinjau bukti';
                        wrap.appendChild(img);
                        preview.appendChild(wrap);
                    };
                    reader.readAsDataURL(file);
                });

                if (input.files.length > 3) {
                    alert('Maksimal 3 foto. Hanya 3 foto pertama yang akan dipakai.');
                }
                if (drop) {
                    drop.classList.add('border-[#800020]', 'bg-[#ffd700]/10');
                }
            });
        })();
    </script>
</body>
</html>
