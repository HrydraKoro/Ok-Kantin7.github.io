<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/upload_helper.php';

// Wajib login
if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];

$msg = '';
$err = '';
$user = null;
$store = null;

try {
    // Data user sekarang (untuk prefill No HP & Gmail)
    $u = $conn->prepare("SELECT nama_lengkap, email, no_hp FROM users WHERE userid = ? LIMIT 1");
    $u->execute([$userid]);
    $user = $u->fetch(PDO::FETCH_ASSOC);

    // Toko milik user (kalau sudah pernah daftar)
    $s = $conn->prepare("SELECT storeid, nama_toko, tanggal_dibuat, status_verifikasi, foto_ktp, foto_qris FROM stores WHERE userid = ? LIMIT 1");
    $s->execute([$userid]);
    $store = $s->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Abaikan jika error query awal
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $nama_toko = trim($_POST['nama_toko'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $gmail     = trim($_POST['gmail'] ?? '');

    if ($nama_toko === '' || $no_hp === '' || $gmail === '') {
        $err = 'Nama Toko, No HP, dan Gmail wajib diisi.';
    } elseif (!filter_var($gmail, FILTER_VALIDATE_EMAIL)) {
        $err = 'Gmail tidak valid.';
    } else {
        try {
            // Email tidak boleh dipakai akun lain
            $cek = $conn->prepare("SELECT userid FROM users WHERE email = ? AND userid <> ? LIMIT 1");
            $cek->execute([$gmail, $userid]);
            $adaEmail = $cek->fetch(PDO::FETCH_ASSOC);
            
            if ($adaEmail) {
                $err = 'Gmail sudah dipakai akun lain.';
            } else {
                
                // --- PROSES UPLOAD FOTO KTP & QRIS ---
                $upload_dir = __DIR__ . '/uploads/verifikasi/';
                if (!upload_ensure_dir($upload_dir)) {
                    $err = 'Gagal menyiapkan folder upload.';
                }

                $path_ktp = $store['foto_ktp'] ?? null;
                $path_qris = $store['foto_qris'] ?? null;

                // Fungsi kecil untuk handle upload dengan validasi MIME asli.
                $handle_upload = function ($file_input, $prefix) use ($upload_dir, $userid) {
                    if (!isset($_FILES[$file_input]) || $_FILES[$file_input]['error'] !== UPLOAD_ERR_OK) {
                        return false;
                    }

                    $tmp = (string)($_FILES[$file_input]['tmp_name'] ?? '');
                    $originalName = (string)($_FILES[$file_input]['name'] ?? '');

                    [$valid, $extOrError] = upload_validate_image($tmp, $originalName, 2 * 1024 * 1024);
                    if (!$valid) {
                        return false;
                    }

                    $filename = upload_random_name($prefix . '_' . $userid, $extOrError);
                    if (move_uploaded_file($tmp, $upload_dir . $filename)) {
                        return 'uploads/verifikasi/' . $filename;
                    }
                    return false;
                };

                // Proses Upload KTP
                $new_ktp = $handle_upload('foto_ktp', 'ktp');
                if ($new_ktp) $path_ktp = $new_ktp;

                // Proses Upload QRIS
                $new_qris = $handle_upload('foto_qris', 'qris');
                if ($new_qris) $path_qris = $new_qris;

                // Jika toko baru dibuat, pastikan KTP & QRIS diupload
                if (!$store && (!$path_ktp || !$path_qris)) {
                    $err = "Untuk mendaftar, Foto KTP dan QRIS wajib diunggah.";
                }

                if ($err === '') {
                    if ($store) {
                        $up = $conn->prepare("UPDATE stores SET nama_toko = ?, foto_ktp = ?, foto_qris = ? WHERE storeid = ?");
                        $okToko = $up->execute([$nama_toko, $path_ktp, $path_qris, $store['storeid']]);
                    } else {
                        $ins = $conn->prepare("INSERT INTO stores (userid, nama_toko, foto_ktp, foto_qris, status_verifikasi) VALUES (?, ?, ?, ?, 'menunggu')");
                        $okToko = $ins->execute([$userid, $nama_toko, $path_ktp, $path_qris]);
                    }
                    
                    $upU = $conn->prepare("UPDATE users SET no_hp = ?, email = ?, role = 'penjual' WHERE userid = ?");
                    $okUser = $upU->execute([$no_hp, $gmail, $userid]);

                    if ($okToko && $okUser) {
                        $msg = 'Data toko berhasil disimpan! Menunggu verifikasi dari Admin.';
                        $_SESSION['role'] = 'penjual';
                        $_SESSION['email'] = $gmail;
                        $user['no_hp'] = $no_hp;
                        $user['email'] = $gmail;
                        
                        // Refresh data toko
                        $s = $conn->prepare("SELECT storeid, nama_toko, tanggal_dibuat, status_verifikasi, foto_ktp, foto_qris FROM stores WHERE userid = ? LIMIT 1");
                        $s->execute([$userid]);
                        $store = $s->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $err = 'Gagal menyimpan data ke database.';
                    }
                }
            }
        } catch (Throwable $e) {
            $err = 'Terjadi kesalahan pada database saat memproses data.';
        }
    }
}

$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mulai Jualan | OK-KANTIN7</title>
    <!-- Gunakan Font Utama Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .field label { display: block; font-size: 13px; font-weight: 800; margin-bottom: 8px; color: #1e293b; text-transform: uppercase; letter-spacing: 0.5px; }
        .field input[type=text], .field input[type=email] {
            width: 100%; padding: 14px 16px; font-size: 14px;
            border: 1.5px solid #e2e8f0; border-radius: 16px; outline: none; background: #f8fafc; transition: all 0.2s;
        }
        .field input:focus { border-color: #ffd700; background: #fff; box-shadow: 0 4px 12px rgba(255, 215, 0, 0.15); }
        .file-upload { border: 2px dashed #e2e8f0; padding: 20px; text-align: center; border-radius: 16px; background: #f8fafc; cursor: pointer; transition: all 0.2s; }
        .file-upload:hover { border-color: #800020; background: #fff; }
        .preview-img { max-height: 100px; margin-top: 10px; border-radius: 8px; display: none; }
    </style>
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-[#f8fafc] text-gray-900 min-h-screen py-8">

    <div class="max-w-2xl mx-auto px-4 space-y-6">
        
        <div class="bg-white rounded-[32px] p-6 sm:p-10 shadow-lg border border-gray-100 relative overflow-hidden">

            <a href="profile.php" data-back class="inline-flex items-center gap-2 text-sm font-black text-[#800020] hover:text-red-700 transition bg-gray-50 hover:bg-gray-100 px-4 py-2 rounded-full border border-gray-200 mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali
            </a>

            <div class="flex items-center gap-4 mb-8 relative z-10">
                <span class="w-14 h-14 rounded-2xl bg-[#ffd700] text-[#800020] flex items-center justify-center shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
                </span>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-[#800020]">Pendaftaran Toko</h1>
                    <p class="text-sm font-bold text-gray-500 mt-1">Lengkapi data untuk diverifikasi Admin</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-[#ffd700]/20 text-[#800020] border border-[#800020]/20 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm font-bold bg-red-50 text-red-700 border border-red-200 flex items-center gap-3"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><?= $e($err) ?></div>
            <?php endif; ?>

            <?php if ($store): ?>
                <?php 
                    $status_color = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                    $status_text = 'Sedang Ditinjau';
                    if ($store['status_verifikasi'] === 'disetujui') { $status_color = 'bg-green-100 text-green-800 border-green-200'; $status_text = 'Disetujui'; }
                    elseif ($store['status_verifikasi'] === 'ditolak') { $status_color = 'bg-red-100 text-red-800 border-red-200'; $status_text = 'Ditolak'; }
                ?>
                <div class="mb-6 px-5 py-4 rounded-2xl text-sm bg-gray-50 border border-gray-200 flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 font-bold mb-1">Status Toko: <strong><?= $e($store['nama_toko']) ?></strong></p>
                        <p class="text-xs text-gray-400">Didaftarkan pada <?= $e(date('d M Y', strtotime($store['tanggal_dibuat']))) ?></p>
                    </div>
                    <span class="px-3 py-1 text-xs font-black rounded-full border <?= $status_color ?> uppercase tracking-wider"><?= $status_text ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="mulai_jualan.php" enctype="multipart/form-data" class="space-y-6">
                <?= csrf_field() ?>
                
                <div class="field">
                    <label>Nama Toko / Kantin *</label>
                    <input type="text" name="nama_toko" required maxlength="100" placeholder="cth: Kantin Berkah Jaya"
                        value="<?= $e($_POST['nama_toko'] ?? $store['nama_toko'] ?? '') ?>">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="field">
                        <label>No WhatsApp Aktif *</label>
                        <input type="text" name="no_hp" required placeholder="cth: 0812-3456-7890"
                            value="<?= $e($_POST['no_hp'] ?? $user['no_hp'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label>Email (Gmail) *</label>
                        <input type="email" name="gmail" required placeholder="cth: tokoku@gmail.com"
                            value="<?= $e($_POST['gmail'] ?? $user['email'] ?? '') ?>">
                    </div>
                </div>

                <!-- Bagian Upload Verifikasi -->
                <div class="mt-8 pt-6 border-t border-gray-100">
                    <h3 class="text-lg font-black text-gray-900 mb-4 flex items-center gap-2">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        Dokumen Verifikasi
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        
                        <!-- Upload KTP -->
                        <div class="field">
                            <label>Foto KTP Penjual *</label>
                            <label class="file-upload block">
                                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                <span class="text-xs font-bold text-gray-500 file-name-ktp">Klik untuk upload KTP (.jpg, .png)</span>
                                <input type="file" name="foto_ktp" id="input-ktp" accept="image/*" class="hidden" <?= $store && $store['foto_ktp'] ? '' : 'required' ?>>
                            </label>
                            <?php if($store && $store['foto_ktp']): ?>
                                <p class="text-[10px] text-green-600 font-bold mt-2">✓ KTP sudah terunggah</p>
                            <?php endif; ?>
                            <img id="preview-ktp" class="preview-img mx-auto" src="">
                        </div>

                        <!-- Upload QRIS -->
                        <div class="field">
                            <label>Foto QRIS Pembayaran *</label>
                            <label class="file-upload block">
                                <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                                <span class="text-xs font-bold text-gray-500 file-name-qris">Klik untuk upload QRIS (.jpg, .png)</span>
                                <input type="file" name="foto_qris" id="input-qris" accept="image/*" class="hidden" <?= $store && $store['foto_qris'] ? '' : 'required' ?>>
                            </label>
                            <?php if($store && $store['foto_qris']): ?>
                                <p class="text-[10px] text-green-600 font-bold mt-2">✓ QRIS sudah terunggah</p>
                            <?php endif; ?>
                            <img id="preview-qris" class="preview-img mx-auto" src="">
                        </div>

                    </div>
                    <p class="text-[10px] text-gray-400 font-bold mt-4">*Pastikan foto jelas terbaca. Maksimal 2MB per file.</p>
                </div>

                <button type="submit" class="w-full font-black text-lg py-4 rounded-2xl transition hover:scale-[1.02] shadow-lg mt-8" style="background-color:#ffd700;color:#800020;">
                    <?= $store ? 'Kirim Pembaruan Data' : 'Daftarkan Toko Sekarang' ?>
                </button>
            </form>

        </div>

        <!-- Tombol Tambahan jika toko SUDAH DISETUJUI -->
        <?php if ($store && $store['status_verifikasi'] === 'disetujui'): ?>
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div>
                <p class="font-black text-lg text-gray-900">Toko kamu sudah aktif!</p>
                <p class="text-sm font-bold text-gray-500">Mulai tambahkan menu ke etalase.</p>
            </div>
            <a href="upload.php" class="inline-flex items-center justify-center gap-2 text-white text-sm font-black px-6 py-3 rounded-2xl transition hover:opacity-90 whitespace-nowrap shadow-md w-full sm:w-auto" style="background-color:#800020;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                Upload Produk
            </a>
        </div>
        <?php elseif ($store && $store['status_verifikasi'] === 'menunggu'): ?>
        <div class="bg-yellow-50 rounded-3xl p-5 border border-yellow-200 text-center">
            <p class="text-sm font-bold text-yellow-800">Mohon tunggu, Admin sedang meninjau KTP dan QRIS kamu.</p>
        </div>
        <?php endif; ?>

    </div>

    <!-- Script Preview Gambar Otomatis -->
    <script>
        function setupImagePreview(inputId, imgId, labelClass) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const label = document.querySelector(labelClass);

            input.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    label.textContent = file.name;
                    label.classList.add('text-black');
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                }
            });
        }

        setupImagePreview('input-ktp', 'preview-ktp', '.file-name-ktp');
        setupImagePreview('input-qris', 'preview-qris', '.file-name-qris');
    </script>
</body>
</html>