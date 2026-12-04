<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/password_policy.php';

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$msg = '';
$err = '';
$valid = false;
$email = '';

if ($tokenHash !== '') {
    $s = $conn->prepare("SELECT email FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
    $s->execute([$tokenHash]);
    $row = $s->fetch();
    if ($row) {
        $valid = true;
        $email = (string)$row['email'];
    } else {
        $err = 'Link reset tidak valid atau sudah kedaluwarsa. Minta link baru di halaman sebelumnya.';
    }
} else {
    $err = 'Token tidak ditemukan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $p1 = (string)($_POST['password_baru'] ?? '');
    $p2 = (string)($_POST['konfirmasi'] ?? '');

    if (!csrf_verify()) {
        $err = 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!password_is_strong($p1)) {
        $err = password_policy_message();
    } elseif ($p1 !== $p2) {
        $err = 'Konfirmasi password tidak sama.';
    } else {
        $hash = password_hash($p1, PASSWORD_DEFAULT);
        $up = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL, session_version = COALESCE(session_version, 0) + 1 WHERE email = ? AND reset_token = ?");
        $up->execute([$hash, $email, $tokenHash]);
        if ($up->rowCount() > 0) {
            session_regenerate_id(true);
            unset(
                $_SESSION['userid'],
                $_SESSION['UserID'],
                $_SESSION['role'],
                $_SESSION['Level'],
                $_SESSION['session_version']
            );
            $msg = 'Password berhasil diubah! Silakan <a href="Login.php" class="font-bold underline">login di sini</a>.';
            $valid = false;
        } else {
            $err = 'Link reset sudah dipakai atau kedaluwarsa. Minta link baru.';
            $valid = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-white min-h-screen flex items-center justify-center p-4">
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-black/10 w-full max-w-md">
        <a href="Login.php" data-back class="inline-block text-xs font-bold text-black/50 hover:text-black mb-3">&larr; Kembali</a>
        <h1 class="text-xl font-bold mb-2">Buat Password Baru</h1>
        <p class="text-xs text-black/50 mb-4">Masukkan password baru untuk akun kamu. Minimal 8 karakter, wajib huruf besar, huruf kecil, dan angka.</p>

        <?php if ($msg): ?><div class="p-3 mb-3 bg-[#ffd700]/20 text-black text-xs rounded-xl"><?= $msg ?></div><?php endif; ?>
        <?php if ($err): ?><div class="p-3 mb-3 bg-red-50 text-red-700 text-xs rounded-xl"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <?php if ($valid): ?>
        <form method="post" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="password" name="password_baru" required minlength="8" autocomplete="new-password" placeholder="Password baru (min 8 karakter)" class="w-full px-4 py-2 border rounded-xl text-sm">
            <input type="password" name="konfirmasi" required minlength="8" autocomplete="new-password" placeholder="Ulangi password baru" class="w-full px-4 py-2 border rounded-xl text-sm">
            <button type="submit" class="w-full bg-[#800020] text-white font-bold py-2 rounded-xl text-sm">Simpan Password</button>
        </form>
        <?php else: ?>
        <a href="minta_reset.php" class="block text-center w-full bg-white text-black/70 font-bold py-2 rounded-xl text-sm">Minta Link Baru</a>
        <?php endif; ?>
    </div>
    <script src="password_strength.js?v=1" defer></script>
</body>
</html>
