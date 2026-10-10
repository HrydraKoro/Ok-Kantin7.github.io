<?php
session_start();
require_once __DIR__ . '/koneksi.php';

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
    $s = $conn->prepare("SELECT storeid, nama_toko, tanggal_dibuat FROM stores WHERE userid = ? LIMIT 1");
    $s->execute([$userid]);
    $store = $s->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Abaikan jika error query awal
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            
            if ($cek->fetch(PDO::FETCH_ASSOC)) {
                $err = 'Gmail sudah dipakai akun lain.';
            } else {
                if ($store) {
                    $up = $conn->prepare("UPDATE stores SET nama_toko = ? WHERE storeid = ?");
                    $okToko = $up->execute([$nama_toko, $store['storeid']]);
                } else {
                    $ins = $conn->prepare("INSERT INTO stores (userid, nama_toko) VALUES (?, ?)");
                    $okToko = $ins->execute([$userid, $nama_toko]);
                }
                
                $upU = $conn->prepare("UPDATE users SET no_hp = ?, email = ?, role = 'penjual' WHERE userid = ?");
                $okUser = $upU->execute([$no_hp, $gmail, $userid]);

                if ($okToko && $okUser) {
                    $msg = 'Toko "' . $nama_toko . '" berhasil disimpan! Akunmu sekarang menjadi penjual.';
                    $_SESSION['role'] = 'penjual';
                    $_SESSION['email'] = $gmail;
                    $user['no_hp'] = $no_hp;
                    $user['email'] = $gmail;
                    
                    // refresh data toko
                    $s = $conn->prepare("SELECT storeid, nama_toko, tanggal_dibuat FROM stores WHERE userid = ? LIMIT 1");
                    $s->execute([$userid]);
                    $store = $s->fetch(PDO::FETCH_ASSOC);
                } else {
                    $err = 'Gagal menyimpan data ke database.';
                }
            }
        } catch (PDOException $e) {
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
    <title>Mulai Jualan | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; }
        .field label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; color: #334155; }
        .field input {
            width: 100%; padding: 11px 14px; font-size: 14px;
            border: 1px solid rgba(0,0,0,.15); border-radius: 14px; outline: none; background: #fff;
        }
        .field input:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,.12); }
    </style>
</head>
<body class="bg-black/5 text-black min-h-screen py-8">

    <div class="max-w-2xl mx-auto px-4 space-y-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">

            <a href="profile.php" class="inline-flex items-center gap-1 text-sm font-semibold text-[#800020] hover:text-black mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali ke Profil
            </a>

            <div class="flex items-center gap-3 mb-6">
                <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#800020] to-black text-white flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold">Mulai Jualan</h1>
                    <p class="text-xs text-black/50">Daftarkan tokomu untuk mulai berjualan di Skajumart</p>
                </div>
            </div>

            <?php if ($msg): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div>
            <?php endif; ?>

            <?php if ($store): ?>
                <div class="mb-5 px-4 py-3 rounded-2xl text-sm bg-[#ffd700]/25 text-black border border-[#ffd700]">
                    Tokomu: <strong><?= $e($store['nama_toko']) ?></strong>
                    (buka <?= $e(date('d M Y', strtotime($store['tanggal_dibuat']))) ?>).
                    Form di bawah bisa dipakai untuk mengubah data.
                </div>
            <?php endif; ?>

            <form method="post" action="mulai_jualan.php" class="space-y-4">
                <div class="field">
                    <label>Nama Toko *</label>
                    <input type="text" name="nama_toko" required maxlength="100" placeholder="cth: Kantin Berkah Jaya"
                        value="<?= $e($_POST['nama_toko'] ?? $store['nama_toko'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>No HP *</label>
                    <input type="text" name="no_hp" required placeholder="cth: 0812-3456-7890"
                        value="<?= $e($_POST['no_hp'] ?? $user['no_hp'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Gmail *</label>
                    <input type="email" name="gmail" required placeholder="cth: tokoku@gmail.com"
                        value="<?= $e($_POST['gmail'] ?? $user['email'] ?? '') ?>">
                </div>
                <button type="submit" class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">
                    <?= $store ? 'Simpan Perubahan Toko' : 'Daftarkan Tokoku' ?>
                </button>
            </form>

        </div>

        <?php if ($store): ?>
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-black/10 flex items-center justify-between gap-3">
            <div>
                <p class="font-bold text-sm">Sudah punya toko?</p>
                <p class="text-xs text-black/50">Langsung upload produk jualanmu.</p>
            </div>
            <a href="upload.php" class="inline-flex items-center gap-2 text-white text-sm font-bold px-5 py-2.5 rounded-2xl transition hover:opacity-90 whitespace-nowrap" style="background-color:#800020;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                Upload Produk
            </a>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>
