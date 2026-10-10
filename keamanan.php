<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['userid']) || $_SESSION['userid'] === '') {
    header("Location: Login.php");
    exit;
}
$userid = (int)$_SESSION['userid'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama = $_POST['password_lama'] ?? '';
    $baru = $_POST['password_baru'] ?? '';
    $konf = $_POST['konfirmasi'] ?? '';

    try {
        $s = $conn->prepare("SELECT password FROM users WHERE userid = ? LIMIT 1");
        $s->execute([$userid]);
        $row = $s->fetch(PDO::FETCH_ASSOC);

        $cocok = $row && (password_verify($lama, (string)$row['password']) || hash_equals((string)$row['password'], $lama));
        if (!$cocok) {
            $err = 'Password lama salah.';
        } elseif (strlen($baru) < 4) {
            $err = 'Password baru minimal 4 karakter.';
        } elseif ($baru !== $konf) {
            $err = 'Konfirmasi password tidak sama.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password = ? WHERE userid = ?");
            if ($up->execute([$hash, $userid])) {
                $msg = 'Password berhasil diganti. Gunakan password baru saat login berikutnya.';
            } else {
                $err = 'Gagal menyimpan password.';
            }
        }
    } catch (PDOException $e) {
        $err = 'Terjadi kesalahan sistem, tidak bisa mengubah password.';
    }
}
$e = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keamanan & Password | Skajumart</title>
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
                <span class="w-11 h-11 rounded-2xl bg-black text-[#ffd700] flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1 1 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold text-black">Keamanan & Password</h1>
                    <p class="text-xs text-black/50">Ganti password akunmu secara berkala</p>
                </div>
            </div>
            <?php if ($msg): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-[#ffd700]/20 text-black border border-[#800020]"><?= $e($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700 border border-red-200"><?= $e($err) ?></div><?php endif; ?>
            <form method="post" action="keamanan.php" class="space-y-4">
                <div>
                    <label class="block text-sm font-bold mb-1.5">Password lama</label>
                    <input type="password" name="password_lama" required autocomplete="current-password" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1.5">Password baru (min 4 karakter)</label>
                    <input type="password" name="password_baru" required autocomplete="new-password" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1.5">Ulangi password baru</label>
                    <input type="password" name="konfirmasi" required autocomplete="new-password" class="w-full px-4 py-2.5 rounded-2xl border border-black/10 text-sm outline-none focus:border-[#800020]">
                </div>
                <button type="submit" class="w-full font-bold py-3 rounded-2xl transition hover:opacity-90" style="background-color:#800020;color:#ffd700;">Ganti Password</button>
            </form>
            <p class="text-xs text-black/50 mt-4">Lupa password lama? <a href="minta_reset.php" class="font-bold" style="color:#800020;">Reset lewat email</a>.</p>
        </div>
    </div>
</body>
</html>
