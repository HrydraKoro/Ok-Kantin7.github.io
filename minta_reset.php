<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    $stmt = $conn->prepare("SELECT userid FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt ->close();

    if ($res) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $up = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?");
        $up->bind_param("sss", $token, $expires, $email);
        $up->execute();
        $up->close();

        $resetLink = "http://localhost/web-sekolah/reset_password.php?token=$token";
        $msg = "Link reset password telah dikirim ke email Anda. Silakan periksa email Anda. <a href='$resetLink'>Klik di sini untuk reset password</a> (untuk testing, link ini ditampilkan di halaman).";
    } else {
        $err = "Email tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>minta reset password</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 w-full max-w-md">
        <h1 class="text-xl font-bold mb-2">Verifikasi Email</h1>
        <p class="text-xs text-gray-500 mb-4">Masukkan email akun kamu untuk menerima link reset password.</p>

        <?php if ($msg): ?><div class="p-3 mb-3 bg-green-50 text-green-700 text-xs rounded-xl"><?= $msg ?></div><?php endif; ?>
        <?php if ($err): ?><div class="p-3 mb-3 bg-red-50 text-red-700 text-xs rounded-xl"><?= $err ?></div><?php endif; ?>

        <form method="post" class="space-y-3">
            <input type="email" name="email" required placeholder="Email terdaftar" class="w-full px-4 py-2 border rounded-xl text-sm">
            <button type="submit" class="w-full bg-orange-500 text-white font-bold py-2 rounded-xl text-sm">Kirim Link Reset</button>
        </form>
    </div>
    
</body>
</html>