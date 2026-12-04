<?php
/**
 * Halaman diagnostik: cek email terdaftar + kirim reset password.
 * HAPUS file ini setelah selesai.
 */

require_once __DIR__ . '/session_boot.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');

$KEY = '257b4b00ba61d2879d384d34646c99e3';
$key = isset($_GET['key']) ? (string) $_GET['key'] : '';

if (!hash_equals($KEY, $key)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    exit;
}

if (!defined('SKIP_BAN_CHECK')) {
    define('SKIP_BAN_CHECK', true);
}
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/mailer.php';

if (!function_exists('h')) {
    function h(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

$csrf = (string) ($_SESSION['cek_reset_csrf'] ?? '');
if ($csrf === '') {
    $csrf = bin2hex(random_bytes(32));
    $_SESSION['cek_reset_csrf'] = $csrf;
}

// Hapus file ini dari server.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    if (hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        @unlink(__FILE__);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>File dihapus</title></head><body style="font-family:system-ui,sans-serif;padding:24px"><h1>File berhasil dihapus</h1><p>Halaman diagnostik sudah dihapus dari server.</p></body></html>';
        exit;
    }
}

$email = trim((string) ($_POST['email'] ?? ''));
$doSend = isset($_POST['send']) && (string) $_POST['send'] === '1';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_file'])) {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        $result = ['type' => 'error', 'title' => 'Token halaman tidak valid', 'lines' => ['Muat ulang halaman lalu coba lagi.']];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $result = ['type' => 'error', 'title' => 'Email tidak valid', 'lines' => ['Masukkan alamat email yang benar.']];
    } else {
        try {
            $stmt = $conn->prepare("SELECT userid, username, email, reset_token_expires FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $local = explode('@', $email)[0];
                $stmt2 = $conn->prepare("SELECT userid, username, email FROM users WHERE email LIKE ? LIMIT 10");
                $stmt2->execute(['%' . $local . '%']);
                $similar = $stmt2->fetchAll();

                $result = [
                    'type' => 'error',
                    'title' => 'EMAIL TIDAK TERDAFTAR',
                    'lines' => [
                        'Email ' . $email . ' tidak ada di tabel users.',
                        'Karena itu minta_reset.php tidak mengirim email apa pun. Pesan sukses di halaman reset memang selalu muncul, termasuk untuk email yang tidak terdaftar.',
                    ],
                    'similar' => $similar,
                ];
            } else {
                $result = [
                    'type' => 'ok',
                    'title' => 'EMAIL TERDAFTAR',
                    'recipient' => (string) $user['email'],
                    'lines' => [
                        'userid: ' . (int) $user['userid'],
                        'username: ' . (string) $user['username'],
                        'email: ' . (string) $user['email'],
                        'reset_token_expires: ' . (($user['reset_token_expires'] ?? '') !== '' ? (string) $user['reset_token_expires'] : '(belum ada)'),
                    ],
                ];

                if ($doSend) {
                    if (!mailer_enabled()) {
                        $result['mail'] = ['ok' => false, 'error' => 'MAIL_ENABLED bukan 1. Email tidak dikirim.', 'transport' => '-'];
                    } else {
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $up = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE userid = ?");
                        $up->execute([$tokenHash, $user['userid']]);

                        $base = rtrim((string) env_get('APP_URL', ''), '/');
                        if ($base === '' || !filter_var($base, FILTER_VALIDATE_URL)) {
                            $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                            $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
                            if (!preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
                                $host = 'localhost';
                            }
                            $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
                            $defaultPort = $skema === 'https' ? 443 : 80;
                            $portPart = ($port > 0 && $port !== $defaultPort) ? ':' . $port : '';
                            $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
                            $base = $skema . '://' . $host . $portPart . $path;
                        }
                        $resetLink = $base . '/reset_password.php?token=' . urlencode($token);

                        $subject = 'Reset Password OK-KANTIN7';
                        $body = "Halo,\n\nKami menerima permintaan reset password untuk akun OK-KANTIN7.\n"
                              . "Buka link berikut untuk membuat password baru:\n\n"
                              . $resetLink . "\n\n"
                              . "Link hanya berlaku 1 jam dan hanya bisa dipakai sekali.\n"
                              . "Abaikan email ini jika kamu tidak meminta reset password.\n";

                        $safeLink = h($resetLink);
                        $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1c1c1c">'
                              . '<h2 style="margin:0 0 12px;font-size:20px">Reset Password OK-KANTIN7</h2>'
                              . '<p style="font-size:14px;line-height:1.6;margin:0 0 12px">Halo, kami menerima permintaan reset password untuk akun OK-KANTIN7.</p>'
                              . '<p style="margin:20px 0"><a href="' . $safeLink . '" style="background:#800020;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 20px;border-radius:12px;display:inline-block">Buat Password Baru</a></p>'
                              . '<p style="font-size:13px;line-height:1.6;color:#555;margin:0 0 8px">Link hanya berlaku 1 jam dan hanya bisa dipakai sekali.</p>'
                              . '<p style="font-size:13px;line-height:1.6;color:#555;margin:0 0 8px">Jika tombol tidak bisa diklik, salin link berikut ke browser:<br><span style="word-break:break-all;color:#800020">' . $safeLink . '</span></p>'
                              . '<p style="font-size:12px;line-height:1.6;color:#888;margin:16px 0 0">Abaikan email ini jika kamu tidak meminta reset password.</p>'
                              . '</div>';

                        $mailResult = mailer_send((string) $user['email'], $subject, $body, $html);
                        $result['mail'] = $mailResult;
                        $result['link'] = $resetLink;
                    }
                }
            }
        } catch (Throwable $e) {
            $result = ['type' => 'error', 'title' => 'ERROR DATABASE', 'lines' => [$e->getMessage()]];
        }
    }
}

$cfg = mailer_config();
$pwLen = strlen((string) $cfg['password']);
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Cek Email &amp; Reset — OK-KANTIN7</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, sans-serif; background: #f7f5f2; margin: 0; padding: 18px; color: #1c1c1c; }
        .card { max-width: 760px; margin: 0 auto 16px; background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 18px; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 18px 0 8px; }
        p { font-size: 13px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td { padding: 7px 9px; border-bottom: 1px solid #f0ece8; vertical-align: top; }
        td:first-child { width: 42%; color: #6f6764; }
        code { background: #f1efec; padding: 2px 6px; border-radius: 6px; font-size: 12px; word-break: break-all; }
        .ok { background: #e9f7ef; border: 1px solid #b7e4c7; color: #0b6b3a; padding: 12px 14px; border-radius: 12px; font-size: 13px; }
        .bad { background: #fdecef; border: 1px solid #f5c2cb; color: #b00020; padding: 12px 14px; border-radius: 12px; font-size: 13px; word-break: break-word; }
        .warn { background: #fff8e1; border: 1px solid #ffe08a; color: #7a5a00; padding: 10px 14px; border-radius: 12px; font-size: 13px; margin: 6px 0; }
        input[type=email] { width: 100%; padding: 11px 14px; border: 1px solid #ddd6d0; border-radius: 12px; font-size: 14px; }
        button { margin-top: 10px; background: #800020; color: #fff; border: 0; font-weight: 700; font-size: 14px; padding: 11px 18px; border-radius: 12px; cursor: pointer; }
        button.danger { background: #b00020; }
        .muted { color: #888; font-size: 12px; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .pill.ok { background: #e9f7ef; color: #0b6b3a; }
        .pill.bad { background: #fdecef; color: #b00020; }
        .linkbox { width: 100%; padding: 10px; border: 1px solid #ddd6d0; border-radius: 10px; font-size: 12px; font-family: monospace; word-break: break-all; background: #faf9f7; }
    </style>
</head>
<body>
<div class="card">
    <h1>Cek Email &amp; Reset — OK-KANTIN7</h1>
    <p class="muted">Halaman diagnostik. Hapus file ini setelah selesai.</p>

    <h2>Status server</h2>
    <table>
        <tr><td>Database</td><td><span class="pill ok">terhubung</span> <?= h((string) env_get('DB_NAME', '-')) ?> @ <?= h((string) env_get('DB_HOST', '-')) ?></td></tr>
        <tr><td>MAIL_ENABLED</td><td><?= h((string) env_get('MAIL_ENABLED', '0')) ?></td></tr>
        <tr><td>MAIL_TRANSPORT</td><td><code><?= h((string) $cfg['transport']) ?></code></td></tr>
        <tr><td>MAIL_HOST</td><td><code><?= h((string) $cfg['host']) ?></code></td></tr>
        <tr><td>MAIL_PORT</td><td><code><?= h((string) $cfg['port']) ?></code></td></tr>
        <tr><td>MAIL_ENCRYPTION</td><td><code><?= h((string) $cfg['encryption']) ?></code></td></tr>
        <tr><td>MAIL_USERNAME</td><td><?= h((string) $cfg['username']) ?></td></tr>
        <tr><td>MAIL_PASSWORD</td><td><?= $pwLen === 0 ? '<span class="pill bad">KOSONG</span>' : '<span class="pill ok">terisi (' . $pwLen . ' karakter)</span>' ?></td></tr>
        <tr><td>MAIL_FROM</td><td><?= h((string) $cfg['from']) ?></td></tr>
        <tr><td>MAIL_DEBUG</td><td><?= h((string) env_get('MAIL_DEBUG', '0')) ?></td></tr>
        <tr><td>PHP</td><td><?= h(PHP_VERSION) ?> · openssl <?= extension_loaded('openssl') ? 'aktif' : 'tidak aktif' ?></td></tr>
    </table>
</div>

<div class="card">
    <h2>Cek email terdaftar</h2>
    <p>Masukkan email yang dipakai saat daftar. Halaman ini akan memberi tahu apakah email itu ada di tabel <code>users</code>, lalu bisa langsung mengirim email reset.</p>
    <form method="post" action="?key=<?= h($key) ?>">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="email" name="email" required value="<?= h($email) ?>" placeholder="contoh: nama@gmail.com">
        <label style="display:block;margin-top:10px;font-size:13px">
            <input type="checkbox" name="send" value="1" <?= ($doSend || $_SERVER['REQUEST_METHOD'] !== 'POST') ? 'checked' : '' ?>>
            Kirim email reset setelah dicek
        </label>
        <button type="submit">Cek Sekarang</button>
    </form>
</div>

<?php if ($result !== null): ?>
<div class="card">
    <?php if ($result['type'] === 'ok'): ?>
        <div class="ok"><strong><?= h($result['title']) ?></strong></div>
    <?php else: ?>
        <div class="bad"><strong><?= h($result['title']) ?></strong></div>
    <?php endif; ?>

    <?php if (!empty($result['lines'])): ?>
        <table style="margin-top:10px">
            <?php foreach ($result['lines'] as $line): ?>
                <tr><td colspan="2" style="color:#1c1c1c"><?= h($line) ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if (!empty($result['similar'])): ?>
        <h2>Email mirip yang terdaftar</h2>
        <table>
            <tr><td><strong>userid</strong></td><td><strong>username</strong></td><td><strong>email</strong></td></tr>
            <?php foreach ($result['similar'] as $row): ?>
                <tr>
                    <td><?= (int) $row['userid'] ?></td>
                    <td><?= h((string) $row['username']) ?></td>
                    <td><?= h((string) $row['email']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if (isset($result['mail'])): ?>
        <h2>Hasil kirim email</h2>
        <?php if (!empty($result['mail']['ok'])): ?>
            <div class="ok">
                <strong>EMAIL TERKIRIM.</strong><br>
                Transport: <code><?= h((string) ($result['mail']['transport'] ?? '-')) ?></code><br>
                Cek inbox/spam <strong><?= h((string) ($result['recipient'] ?? '')) ?></strong>.
            </div>
        <?php else: ?>
            <div class="bad">
                <strong>EMAIL GAGAL.</strong><br>
                <?= h((string) ($result['mail']['error'] ?? 'Error tidak diketahui.')) ?><br><br>
                Transport: <code><?= h((string) ($result['mail']['transport'] ?? '-')) ?></code>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($result['link'])): ?>
        <h2>Link reset (untuk tes manual)</h2>
        <p class="muted">Kalau email tidak masuk, link ini tetap bisa dibuka untuk membuat password baru. Link berlaku 1 jam.</p>
        <textarea class="linkbox" rows="3" readonly onclick="this.select()"><?= h($result['link']) ?></textarea>
        <p><a href="<?= h($result['link']) ?>" target="_blank" rel="noopener">Buka link reset &rarr;</a></p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <h2>Hapus halaman ini</h2>
    <p class="muted">Setelah diagnosis selesai, hapus file ini dari server.</p>
    <form method="post" action="?key=<?= h($key) ?>" onsubmit="return confirm('Hapus file ini dari server?');">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="delete_file" value="1">
        <button type="submit" class="danger">Hapus file ini dari server</button>
    </form>
</div>
</body>
</html>
