<?php
/**
 * Halaman diagnostik email OK-KANTIN7.
 * Hapus file ini setelah selesai digunakan.
 */

require_once __DIR__ . '/session_boot.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');

$KEY = '53d60df880d98d10f9f2ee5b681007cd';
$key = isset($_GET['key']) ? (string) $_GET['key'] : '';

if (!hash_equals($KEY, $key)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    exit;
}

header('Content-Type: text/html; charset=utf-8');

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$mailerFile = __DIR__ . '/mailer.php';
$mailerAda = is_file($mailerFile);
if ($mailerAda) {
    require_once $mailerFile;
}

$csrf = (string) ($_SESSION['mail_test_csrf'] ?? '');
if ($csrf === '') {
    $csrf = bin2hex(random_bytes(32));
    $_SESSION['mail_test_csrf'] = $csrf;
}

$result = null;
$to = trim((string) ($_POST['to'] ?? ($_GET['to'] ?? '')));
if ($to === '' && function_exists('mailer_config')) {
    $to = (string) mailer_config()['username'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mailerAda) {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        $result = ['ok' => false, 'error' => 'Token halaman tidak valid. Muat ulang halaman.', 'transport' => '-', 'duration' => 0];
    } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $result = ['ok' => false, 'error' => 'Alamat email tujuan tidak valid.', 'transport' => '-', 'duration' => 0];
    } else {
        $start = microtime(true);
        $result = mailer_send(
            $to,
            'Tes Email OK-KANTIN7',
            "Ini email tes dari OK-KANTIN7.\n\nKalau email ini masuk, konfigurasi SMTP sudah benar.\nWaktu: " . date('Y-m-d H:i:s'),
            '<div style="font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:20px">'
            . '<h2 style="color:#800020;margin:0 0 10px">Tes Email OK-KANTIN7</h2>'
            . '<p style="font-size:14px;line-height:1.6">Kalau email ini masuk, konfigurasi SMTP sudah benar.</p>'
            . '<p style="font-size:12px;color:#777">Waktu: ' . h(date('Y-m-d H:i:s')) . '</p>'
            . '</div>'
        );
        $result['duration'] = round(microtime(true) - $start, 2);
    }
}

$cfg = function_exists('mailer_config') ? mailer_config() : [];
$passwordLen = isset($cfg['password']) ? strlen((string) $cfg['password']) : 0;
$passwordStatus = $passwordLen === 0
    ? 'KOSONG'
    : 'terisi (' . $passwordLen . ' karakter)';

$warnings = [];
if (!$mailerAda) {
    $warnings[] = 'File mailer.php tidak ditemukan di folder ini.';
}
if ($mailerAda && !mailer_enabled()) {
    $warnings[] = 'MAIL_ENABLED bukan 1. Email tidak akan dikirim.';
}
if (isset($cfg['password']) && (string) $cfg['password'] === '') {
    $warnings[] = 'MAIL_PASSWORD masih kosong.';
}
if (isset($cfg['username']) && (string) $cfg['username'] === '') {
    $warnings[] = 'MAIL_USERNAME masih kosong.';
}
if (isset($cfg['host']) && (string) $cfg['host'] === '') {
    $warnings[] = 'MAIL_HOST masih kosong.';
}
if (!extension_loaded('openssl')) {
    $warnings[] = 'Ekstensi openssl tidak aktif; koneksi TLS/SSL akan gagal.';
}
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Tes Email OK-KANTIN7</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, sans-serif; background: #f7f5f2; margin: 0; padding: 20px; color: #1c1c1c; }
        .card { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid rgba(0,0,0,.08); border-radius: 18px; padding: 22px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 20px 0 8px; }
        p { font-size: 13px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        td { padding: 8px 10px; border-bottom: 1px solid #f0ece8; vertical-align: top; }
        td:first-child { width: 42%; color: #6f6764; }
        code { background: #f1efec; padding: 2px 6px; border-radius: 6px; font-size: 12px; }
        .ok { background: #e9f7ef; border: 1px solid #b7e4c7; color: #0b6b3a; padding: 12px 14px; border-radius: 12px; font-size: 13px; }
        .bad { background: #fdecef; border: 1px solid #f5c2cb; color: #b00020; padding: 12px 14px; border-radius: 12px; font-size: 13px; word-break: break-word; }
        .warn { background: #fff8e1; border: 1px solid #ffe08a; color: #7a5a00; padding: 10px 14px; border-radius: 12px; font-size: 13px; margin: 6px 0; }
        input[type=email] { width: 100%; padding: 11px 14px; border: 1px solid #ddd6d0; border-radius: 12px; font-size: 14px; }
        button { margin-top: 10px; background: #800020; color: #fff; border: 0; font-weight: 700; font-size: 14px; padding: 11px 18px; border-radius: 12px; cursor: pointer; }
        .muted { color: #888; font-size: 12px; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .pill.ok { background: #e9f7ef; color: #0b6b3a; }
        .pill.bad { background: #fdecef; color: #b00020; }
    </style>
</head>
<body>
<div class="card">
    <h1>Tes Email OK-KANTIN7</h1>
    <p class="muted">Halaman ini hanya untuk diagnosa. Hapus setelah selesai.</p>

    <?php if ($warnings !== []): ?>
        <?php foreach ($warnings as $w): ?>
            <div class="warn">⚠ <?= h($w) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!$mailerAda): ?>
        <div class="bad">mailer.php tidak ditemukan. Deploy ulang file email terlebih dahulu.</div>
    <?php else: ?>
        <h2>Konfigurasi yang terbaca</h2>
        <table>
            <tr><td>MAIL_ENABLED</td><td><?= h((string) env_get('MAIL_ENABLED', '0')) ?></td></tr>
            <tr><td>MAIL_TRANSPORT</td><td><code><?= h((string) ($cfg['transport'] ?? '-')) ?></code></td></tr>
            <tr><td>MAIL_HOST</td><td><code><?= h((string) ($cfg['host'] ?? '-')) ?></code></td></tr>
            <tr><td>MAIL_PORT</td><td><code><?= h((string) ($cfg['port'] ?? '-')) ?></code></td></tr>
            <tr><td>MAIL_ENCRYPTION</td><td><code><?= h((string) ($cfg['encryption'] ?? '-')) ?></code></td></tr>
            <tr><td>MAIL_USERNAME</td><td><?= h((string) ($cfg['username'] ?? '-')) ?></td></tr>
            <tr><td>MAIL_PASSWORD</td><td><?= h($passwordStatus) ?></td></tr>
            <tr><td>MAIL_FROM</td><td><?= h((string) ($cfg['from'] ?? '-')) ?></td></tr>
            <tr><td>MAIL_FROM_NAME</td><td><?= h((string) ($cfg['from_name'] ?? '-')) ?></td></tr>
            <tr><td>File .env</td><td><?= is_readable(__DIR__ . '/.env') ? '<span class="pill ok">terbaca</span>' : '<span class="pill bad">tidak terbaca</span>' ?></td></tr>
            <tr><td>Ekstensi openssl</td><td><?= extension_loaded('openssl') ? '<span class="pill ok">aktif</span>' : '<span class="pill bad">tidak aktif</span>' ?></td></tr>
            <tr><td>PHP</td><td><?= h(PHP_VERSION) ?></td></tr>
        </table>

        <h2>Kirim email tes</h2>
        <form method="post" action="?key=<?= h($key) ?>">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="email" name="to" required value="<?= h($to) ?>" placeholder="email tujuan">
            <button type="submit">Kirim Tes Sekarang</button>
        </form>

        <?php if ($result !== null): ?>
            <h2>Hasil</h2>
            <?php if ($result['ok']): ?>
                <div class="ok">
                    <strong>BERHASIL.</strong> Email tes diterima server SMTP.<br>
                    Transport: <code><?= h((string) $result['transport']) ?></code> ·
                    Waktu: <?= h((string) ($result['duration'] ?? 0)) ?> detik.<br>
                    Cek inbox <strong><?= h($to) ?></strong>, termasuk folder Spam/Promotions.
                </div>
            <?php else: ?>
                <div class="bad">
                    <strong>GAGAL.</strong><br>
                    <?= h((string) $result['error']) ?><br><br>
                    Transport: <code><?= h((string) $result['transport']) ?></code> ·
                    Waktu: <?= h((string) ($result['duration'] ?? 0)) ?> detik.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
