<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$msg = ''; $err = '';

$s = $conn->prepare("SELECT alamat FROM users WHERE userid = ? LIMIT 1");
$s->bind_param("i", $userid);
$s->execute();
$alamat = $s->get_result()->fetch_assoc()['alamat'] ?? '';
$s->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru = trim($_POST['alamat'] ?? '');
    if ($baru === '') {
        $err = 'Alamat tidak boleh kosong.';
    } else {
        $up = $conn->prepare("UPDATE users SET alamat = ? WHERE userid = ?");
        $up->bind_param("si", $baru, $userid);
        if ($up->execute()) {
            $msg = 'Alamat pengiriman tersimpan! Otomatis terisi saat checkout.';
            $alamat = $baru;
        } else {
            $err = 'Gagal menyimpan alamat.';
        }
        $up->close();
    }
}
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alamat Pengiriman | Skajumart</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: "Segoe UI", Arial, sans-serif; }</style>
</head>
<body class="bg-black/5 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-black/10">
            <a href="profile.php" class="inline-flex items-center gap-1 text-sm font-semibold transition hover:text-black" style="color:#800020;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali ke Profil
            </a>
            <div class="flex items-center gap-3 mt-3 mb-6">
                <span class="w-11 h-11 rounded-2xl bg-red-100 text-red-500 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold text-black">Alamat Pengiriman</h1>
                    <p class="text-xs text-black/50">Dipakai otomatis saat checkout</p>
                </div>
            </div>
            <?php if ($msg): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div><?php endif; ?>
            <form method="post" action="alamat.php">
                <label class="block text-sm font-bold mb-1.5">Alamat lengkap</label>
                <textarea name="alamat" rows="4" required placeholder="cth: Jl. Sekolah No. 1, Kelas XI RPL 1, Tanjung Uma, Batam"
                    class="w-full px-4 py-3 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]"><?= $e($alamat) ?></textarea>
                <button type="submit" class="w-full mt-4 font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">Simpan Alamat</button>
            </form>
        </div>
    </div>
</body>
</html>
