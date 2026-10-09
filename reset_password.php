<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$msg = '';
$err = '';
$valid = false;

if ($token !== '') {
    $s = $conn->prepare("SELECT email FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1");
    $s->bind_param("s", $token);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    if ($row) {
        $valid = true;
        $email = $row['email'];
    } else {
        $err = 'Link reset tidak valid atau sudah kedaluwarsa. Minta link baru di halaman sebelumnya.';
    }
} else {
    $err = 'Token tidak ditemukan.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $p1 = $_POST['password_baru'] ?? '';
    $p2 = $_POST['konfirmasi'] ?? '';

    if (strlen($p1) < 4) {
        $err = 'Password baru minimal 4 karakter.';
    } elseif ($p1 !== $p2) {
        $err = 'Konfirmasi password tidak sama.';
    } else {
        $hash = password_hash($p1, PASSWORD_DEFAULT);
        $up = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE email = ?");
        $up->bind_param("ss", $hash, $email);
        if ($up->execute()) {
            $msg = 'Password berhasil diubah! Silakan <a href="Login.php" class="font-bold underline">login di sini</a>.';
            $valid = false;
        } else {
            $err = 'Gagal menyimpan password.';
        }
        $up->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white min-h-screen flex items-center justify-center p-4">
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-black/10 w-full max-w-md">
        <h1 class="text-xl font-bold mb-2">Buat Password Baru</h1>
        <p class="text-xs text-black/50 mb-4">Masukkan password baru untuk akun kamu.</p>

        <?php if ($msg): ?><div class="p-3 mb-3 bg-[#ffd700]/20 text-black text-xs rounded-xl"><?= $msg ?></div><?php endif; ?>
        <?php if ($err): ?><div class="p-3 mb-3 bg-red-50 text-red-700 text-xs rounded-xl"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <?php if ($valid): ?>
        <form method="post" class="space-y-3">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="password" name="password_baru" required placeholder="Password baru (min 4 karakter)" class="w-full px-4 py-2 border rounded-xl text-sm">
            <input type="password" name="konfirmasi" required placeholder="Ulangi password baru" class="w-full px-4 py-2 border rounded-xl text-sm">
            <button type="submit" class="w-full bg-[#800020] text-white font-bold py-2 rounded-xl text-sm">Simpan Password</button>
        </form>
        <?php else: ?>
        <a href="minta_reset.php    " class="block text-center w-full bg-white text-black/70 font-bold py-2 rounded-xl text-sm">Minta Link Baru</a>
        <?php endif; ?>
    </div>
</body>
</html>
