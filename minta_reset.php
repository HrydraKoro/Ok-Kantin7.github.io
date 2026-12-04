<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/rate_limit.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/mailer.php';

$msg = '';
$err = '';
$oldEmail = '';

// Flash message dari redirect (PRG) agar Back tidak memicu resubmission.
if (isset($_SESSION['reset_msg'])) {
    $msg = (string)$_SESSION['reset_msg'];
    unset($_SESSION['reset_msg']);
}
if (isset($_SESSION['reset_err'])) {
    $err = (string)$_SESSION['reset_err'];
    unset($_SESSION['reset_err']);
}
if (isset($_SESSION['reset_old_email'])) {
    $oldEmail = (string)$_SESSION['reset_old_email'];
    unset($_SESSION['reset_old_email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $rateIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $rateId = $rateIp . '|' . strtolower($email);

    if (!csrf_verify()) {
        $err = 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Masukkan alamat email yang valid.';
    } elseif (rl_too_many('reset', $rateId, 5, 900) || rl_too_many('reset_ip', $rateIp, 20, 900)) {
        $err = 'Terlalu banyak permintaan reset. Coba lagi dalam 15 menit.';
    } else {
        rl_hit('reset', $rateId, 900, 5);
        rl_hit('reset_ip', $rateIp, 900, 20);

        // Pesan selalu sama, baik email terdaftar maupun tidak.
        // Ini mencegah orang memakai halaman ini untuk menebak email pengguna.
        $msg = 'Jika email tersebut terdaftar, link reset password sudah dibuat. '
             . 'Silakan cek inbox/spam email kamu. Link berlaku 1 jam.';

        $stmt = $conn->prepare("SELECT userid FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $res = $stmt->fetch();

        if ($res) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            $up = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE userid = ?");
            $up->execute([$tokenHash, $res['userid']]);

            $base = rtrim((string)env_get('APP_URL', ''), '/');
            if ($base === '' || !filter_var($base, FILTER_VALIDATE_URL)) {
                $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                // Jangan pakai HTTP_HOST mentah (bisa dipalsukan lewat Host header).
                $host = (string)($_SERVER['SERVER_NAME'] ?? 'localhost');
                if (!preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
                    $host = 'localhost';
                }
                $port = (int)($_SERVER['SERVER_PORT'] ?? 0);
                $defaultPort = $skema === 'https' ? 443 : 80;
                $portPart = ($port > 0 && $port !== $defaultPort) ? ':' . $port : '';
                $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
                $base = $skema . '://' . $host . $portPart . $path;
            }
            $resetLink = $base . '/reset_password.php?token=' . urlencode($token);

            if (mailer_enabled()) {
                $subject = 'Reset Password OK-KANTIN7';
                $body = "Halo,\n\nKami menerima permintaan reset password untuk akun OK-KANTIN7.\n"
                      . "Buka link berikut untuk membuat password baru:\n\n"
                      . $resetLink . "\n\n"
                      . "Link hanya berlaku 1 jam dan hanya bisa dipakai sekali.\n"
                      . "Abaikan email ini jika kamu tidak meminta reset password.\n";

                $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
                $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1c1c1c">'
                      . '<h2 style="margin:0 0 12px;font-size:20px">Reset Password OK-KANTIN7</h2>'
                      . '<p style="font-size:14px;line-height:1.6;margin:0 0 12px">Halo, kami menerima permintaan reset password untuk akun OK-KANTIN7.</p>'
                      . '<p style="margin:20px 0"><a href="' . $safeLink . '" style="background:#800020;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 20px;border-radius:12px;display:inline-block">Buat Password Baru</a></p>'
                      . '<p style="font-size:13px;line-height:1.6;color:#555;margin:0 0 8px">Link hanya berlaku 1 jam dan hanya bisa dipakai sekali.</p>'
                      . '<p style="font-size:13px;line-height:1.6;color:#555;margin:0 0 8px">Jika tombol tidak bisa diklik, salin link berikut ke browser:<br><span style="word-break:break-all;color:#800020">' . $safeLink . '</span></p>'
                      . '<p style="font-size:12px;line-height:1.6;color:#888;margin:16px 0 0">Abaikan email ini jika kamu tidak meminta reset password.</p>'
                      . '</div>';

                $mailResult = mailer_send($email, $subject, $body, $html);
                if (!$mailResult['ok']) {
                    error_log('Reset password: email gagal dikirim ke ' . $email . ' — ' . $mailResult['error']);
                }
            } else {
                // Jangan pernah menulis token reset ke log produksi.
                // Link hanya dicatat di file temp saat APP_ENV=local untuk kebutuhan development.
                if (strtolower((string)env_get('APP_ENV', 'production')) === 'local') {
                    $logFile = env_get('RESET_LOG_PATH', sys_get_temp_dir() . '/skajumart_reset_links.log');
                    @file_put_contents(
                        $logFile,
                        date('Y-m-d H:i:s') . "\t" . $email . "\t" . $resetLink . "\n",
                        FILE_APPEND | LOCK_EX
                    );
                } else {
                    error_log('Reset password diminta tetapi MAIL_ENABLED=0; email tidak dikirim.');
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($msg !== '' || $err !== '')) {
    // Post/Redirect/Get untuk halaman reset password.
    $_SESSION['reset_msg'] = $msg;
    $_SESSION['reset_err'] = $err;
    $_SESSION['reset_old_email'] = $email ?? '';
    header('Location: minta_reset.php', true, 303);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minta Reset Password | OK-KANTIN7</title>
    <link rel="stylesheet" href="lux.css?v=2">
    <link rel="stylesheet" href="assets/tailwind.css?v=1">
    <script src="kembali.js?v=1" defer></script>
</head>
<body class="bg-white min-h-screen flex items-center justify-center p-4">
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-black/10 w-full max-w-md">
        <a href="Login.php" data-back class="inline-block text-xs font-bold text-black/50 hover:text-black mb-3">&larr; Kembali</a>
        <h1 class="text-xl font-bold mb-2">Lupa Password?</h1>
        <p class="text-xs text-black/50 mb-4">Masukkan email akun kamu. Kami akan membuat link reset password yang berlaku 1 jam.</p>

        <?php if ($msg): ?><div class="p-3 mb-3 bg-[#ffd700]/20 text-black text-xs rounded-xl"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($err): ?><div class="p-3 mb-3 bg-red-50 text-red-700 text-xs rounded-xl"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <form method="post" class="space-y-3">
            <?= csrf_field() ?>
            <input type="email" name="email" required autocomplete="email" placeholder="Email terdaftar" value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>" class="w-full px-4 py-2 border rounded-xl text-sm">
            <button type="submit" class="w-full bg-[#800020] text-white font-bold py-2 rounded-xl text-sm">Kirim Link Reset</button>
        </form>
    </div>
</body>
</html>
