<?php
/**
 * Web Push Notification untuk OK-KANTIN7.
 *
 * Implementasi mandiri (tanpa Composer):
 * - VAPID JWT ES256
 * - Enkripsi payload aes128gcm (RFC 8291)
 * - Kirim ke endpoint push service lewat cURL / stream
 *
 * Tabel dibuat otomatis saat pertama kali dipakai:
 * - push_settings      : menyimpan pasangan kunci VAPID
 * - push_subscriptions : satu baris per perangkat/browser yang mengaktifkan notifikasi
 */

require_once __DIR__ . '/env.php';

if (!defined('OK7_PUSH_ORDER')) define('OK7_PUSH_ORDER', true);
if (!defined('OK7_PUSH_CHAT')) define('OK7_PUSH_CHAT', true);
if (!defined('OK7_PUSH_TTL')) define('OK7_PUSH_TTL', 86400);
if (!defined('OK7_PUSH_MAX_SUBS')) define('OK7_PUSH_MAX_SUBS', 20);

/* -------------------------------------------------------------------------
 * Util base64url
 * ---------------------------------------------------------------------- */

function push_b64url_encode(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function push_b64url_decode(string $txt): string
{
    $txt = strtr(trim($txt), '-_', '+/');
    $pad = strlen($txt) % 4;
    if ($pad > 0) {
        $txt .= str_repeat('=', 4 - $pad);
    }
    $out = base64_decode($txt, true);
    return $out === false ? '' : $out;
}

/* -------------------------------------------------------------------------
 * Kriptografi
 * ---------------------------------------------------------------------- */

function push_hkdf_expand(string $prk, string $info, int $len): string
{
    $t = '';
    $okm = '';
    $i = 1;

    while (strlen($okm) < $len) {
        $t = hash_hmac('sha256', $t . $info . chr($i), $prk, true);
        $okm .= $t;
        $i++;
    }

    return substr($okm, 0, $len);
}

/** Ubah titik publik P-256 mentah (0x04 || X || Y) menjadi PEM. */
function push_public_pem_from_raw(string $raw65): string
{
    // SubjectPublicKeyInfo P-256 (prime256v1) + BIT STRING 65 byte.
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw65;
    return "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($der), 64, "\n")
        . "-----END PUBLIC KEY-----\n";
}

/** Ubah signature ECDSA DER menjadi format mentah R||S 64 byte untuk JWT ES256. */
function push_der_sig_to_raw(string $der): string
{
    $pos = 0;
    $len = strlen($der);

    $readLen = static function () use ($der, &$pos, $len): int {
        if ($pos >= $len) return -1;
        $b = ord($der[$pos++]);
        if (($b & 0x80) === 0) return $b;
        $count = $b & 0x7f;
        if ($count < 1 || $count > 3 || $pos + $count > $len) return -1;
        $out = 0;
        for ($i = 0; $i < $count; $i++) {
            $out = ($out << 8) | ord($der[$pos++]);
        }
        return $out;
    };

    if ($len < 8 || ord($der[$pos++]) !== 0x30) return '';
    $seqLen = $readLen();
    if ($seqLen < 0) return '';

    if ($pos >= $len || ord($der[$pos++]) !== 0x02) return '';
    $rLen = $readLen();
    if ($rLen < 0 || $pos + $rLen > $len) return '';
    $r = substr($der, $pos, $rLen);
    $pos += $rLen;

    if ($pos >= $len || ord($der[$pos++]) !== 0x02) return '';
    $sLen = $readLen();
    if ($sLen < 0 || $pos + $sLen > $len) return '';
    $s = substr($der, $pos, $sLen);

    $r = ltrim($r, "\x00");
    $s = ltrim($s, "\x00");

    if (strlen($r) > 32 || strlen($s) > 32) return '';

    return str_pad($r, 32, "\x00", STR_PAD_LEFT)
        . str_pad($s, 32, "\x00", STR_PAD_LEFT);
}

/**
 * Enkripsi payload sesuai RFC 8291 (aes128gcm).
 * $salt harus 16 byte acak; dipisah agar bisa diuji dengan test vector RFC.
 */
function push_encrypt_payload(
    string $plaintext,
    string $uaPublicRaw,
    string $authSecret,
    string $asPrivatePem,
    string $asPublicRaw,
    string $salt
): string {
    if (strlen($uaPublicRaw) !== 65 || strlen($asPublicRaw) !== 65) {
        throw new RuntimeException('Kunci publik P-256 tidak valid.');
    }
    if (strlen($authSecret) < 16 || strlen($salt) !== 16) {
        throw new RuntimeException('Auth secret / salt tidak valid.');
    }

    $uaKey = openssl_pkey_get_public(push_public_pem_from_raw($uaPublicRaw));
    $asKey = openssl_pkey_get_private($asPrivatePem);

    if (!$uaKey || !$asKey) {
        throw new RuntimeException('Gagal memuat kunci untuk enkripsi.');
    }

    $ecdh = openssl_pkey_derive($uaKey, $asKey, 32);
    if ($ecdh === false || strlen($ecdh) !== 32) {
        throw new RuntimeException('ECDH gagal.');
    }

    // RFC 8291 bagian 3.4
    $prkKey = hash_hmac('sha256', $ecdh, $authSecret, true);
    $keyInfo = "WebPush: info\x00" . $uaPublicRaw . $asPublicRaw;
    $ikm = push_hkdf_expand($prkKey, $keyInfo, 32);
    $prk = hash_hmac('sha256', $ikm, $salt, true);
    $cek = push_hkdf_expand($prk, "Content-Encoding: aes128gcm\x00", 16);
    $nonce = push_hkdf_expand($prk, "Content-Encoding: nonce\x00", 12);

    // Satu record: payload + padding delimiter 0x02.
    $record = $plaintext . "\x02";
    $tag = '';
    $cipher = openssl_encrypt(
        $record,
        'aes-128-gcm',
        $cek,
        OPENSSL_RAW_DATA,
        $nonce,
        $tag,
        '',
        16
    );

    if ($cipher === false || strlen($tag) !== 16) {
        throw new RuntimeException('Enkripsi AES-GCM gagal.');
    }

    // Header aes128gcm: salt(16) || rs(4) || idlen(1) || keyid(65)
    return $salt . pack('N', 4096) . chr(strlen($asPublicRaw)) . $asPublicRaw . $cipher . $tag;
}

/** Bangun header Authorization VAPID (JWT ES256). */
function push_vapid_jwt(string $endpoint, string $subject, string $privatePem, string $publicRaw): string
{
    $parts = parse_url($endpoint);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        throw new RuntimeException('Endpoint push tidak valid.');
    }

    $aud = $parts['scheme'] . '://' . $parts['host'];
    $header = push_b64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = push_b64url_encode(json_encode([
        'aud' => $aud,
        'exp' => time() + 43200,
        'sub' => $subject,
    ]));

    $input = $header . '.' . $claims;
    $key = openssl_pkey_get_private($privatePem);
    if (!$key) {
        throw new RuntimeException('Private key VAPID tidak valid.');
    }

    $der = '';
    if (!openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Gagal menandatangani JWT VAPID.');
    }

    $raw = push_der_sig_to_raw($der);
    if (strlen($raw) !== 64) {
        throw new RuntimeException('Signature ECDSA tidak valid.');
    }

    return $input . '.' . push_b64url_encode($raw);
}

/* -------------------------------------------------------------------------
 * Database
 * ---------------------------------------------------------------------- */

function push_ensure_tables(PDO $conn): void
{
    $conn->exec("
        CREATE TABLE IF NOT EXISTS push_settings (
            name VARCHAR(64) NOT NULL,
            value TEXT NOT NULL,
            PRIMARY KEY (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS push_subscriptions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            userid INT NOT NULL,
            endpoint_hash CHAR(64) NOT NULL,
            endpoint TEXT NOT NULL,
            p256dh VARCHAR(255) NOT NULL,
            auth VARCHAR(255) NOT NULL,
            ua VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_endpoint (endpoint_hash),
            KEY idx_user (userid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

/** Pastikan tabel ada. Aman dipanggil berkali-kali. */
function push_ready(PDO $conn): bool
{
    static $ready = null;
    if ($ready === true) return true;

    try {
        $conn->query("SELECT 1 FROM push_subscriptions LIMIT 1");
        $conn->query("SELECT 1 FROM push_settings LIMIT 1");
        $ready = true;
        return true;
    } catch (Throwable $e) {
        try {
            push_ensure_tables($conn);
            $ready = true;
        } catch (Throwable $e2) {
            error_log('push_ensure_tables: ' . $e2->getMessage());
            $ready = false;
        }
    }

    return (bool) $ready;
}

/** Ambil / buat pasangan kunci VAPID. Disimpan sebagai satu baris JSON agar atomik. */
function push_get_vapid(PDO $conn): array
{
    static $cache = null;
    if (is_array($cache)) return $cache;

    if (!push_ready($conn)) {
        throw new RuntimeException('Tabel push belum siap.');
    }

    $load = static function () use ($conn): ?array {
        try {
            $stmt = $conn->query("SELECT value FROM push_settings WHERE name = 'vapid' LIMIT 1");
            $raw = $stmt ? $stmt->fetchColumn() : false;
            if (!$raw) return null;

            $data = json_decode((string) $raw, true);
            if (!is_array($data)) return null;

            $pubB64 = (string) ($data['public'] ?? '');
            $priv = (string) ($data['private'] ?? '');
            $pubRaw = push_b64url_decode($pubB64);

            if (strlen($pubRaw) !== 65 || strpos($priv, 'BEGIN') === false) {
                return null;
            }

            return [
                'public_raw' => $pubRaw,
                'public_b64' => $pubB64,
                'private_pem' => $priv,
            ];
        } catch (Throwable $e) {
            return null;
        }
    };

    $existing = $load();
    if ($existing) {
        $cache = $existing;
        return $cache;
    }

    $res = openssl_pkey_new([
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ]);

    if (!$res) {
        throw new RuntimeException('Gagal membuat kunci VAPID.');
    }

    $pem = '';
    openssl_pkey_export($res, $pem);
    $details = openssl_pkey_get_details($res);

    if (!$details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
        throw new RuntimeException('Detail kunci VAPID tidak tersedia.');
    }

    $raw = "\x04"
        . str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
        . str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

    $pubB64 = push_b64url_encode($raw);
    $json = json_encode([
        'public' => $pubB64,
        'private' => $pem,
        'created' => date('c'),
    ]);

    // INSERT IGNORE + baca ulang: kalau dua request balapan, keduanya memakai
    // pasangan kunci yang sama (yang lebih dulu tersimpan).
    $stmt = $conn->prepare("INSERT IGNORE INTO push_settings (name, value) VALUES ('vapid', ?)");
    $stmt->execute([$json]);

    $stored = $load();
    if (!$stored) {
        // Baris lama rusak: timpa.
        $stmt = $conn->prepare("REPLACE INTO push_settings (name, value) VALUES ('vapid', ?)");
        $stmt->execute([$json]);
        $stored = [
            'public_raw' => $raw,
            'public_b64' => $pubB64,
            'private_pem' => $pem,
        ];
    }

    $cache = $stored;
    return $cache;
}

function push_public_key_b64(PDO $conn): string
{
    $vapid = push_get_vapid($conn);
    return $vapid['public_b64'];
}

/**
 * Hanya izinkan endpoint milik layanan push resmi. Mencegah fitur ini dipakai
 * untuk mengirim POST ke host sembarangan (SSRF).
 */
function push_endpoint_allowed(string $endpoint): bool
{
    $parts = parse_url($endpoint);
    if (!$parts || empty($parts['host']) || empty($parts['scheme'])) {
        return false;
    }

    if (strtolower((string) $parts['scheme']) !== 'https') {
        return false;
    }

    $host = strtolower((string) $parts['host']);
    $exact = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'web.push.apple.com',
    ];

    if (in_array($host, $exact, true)) {
        return true;
    }

    foreach (['.push.services.mozilla.com', '.notify.windows.com', '.push.apple.com'] as $suffix) {
        if (str_ends_with($host, $suffix)) {
            return true;
        }
    }

    return false;
}

function push_save_subscription(
    PDO $conn,
    int $userid,
    string $endpoint,
    string $p256dh,
    string $auth,
    string $ua = ''
): bool {
    if ($userid <= 0) return false;

    $endpoint = trim($endpoint);
    $p256dh = trim($p256dh);
    $auth = trim($auth);

    if (!preg_match('~^https://~i', $endpoint)) return false;
    if (strlen($endpoint) < 20 || strlen($endpoint) > 2000) return false;
    if (!push_endpoint_allowed($endpoint)) return false;
    if (strlen($p256dh) < 40 || strlen($p256dh) > 255) return false;
    if (strlen($auth) < 8 || strlen($auth) > 255) return false;

    if (!push_ready($conn)) return false;

    $hash = hash('sha256', $endpoint);
    $uaShort = function_exists('mb_substr') ? mb_substr($ua, 0, 255) : substr($ua, 0, 255);

    $stmt = $conn->prepare("
        INSERT INTO push_subscriptions (userid, endpoint_hash, endpoint, p256dh, auth, ua, last_seen)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            userid = VALUES(userid),
            p256dh = VALUES(p256dh),
            auth = VALUES(auth),
            ua = VALUES(ua),
            last_seen = NOW()
    ");

    if (!$stmt->execute([$userid, $hash, $endpoint, $p256dh, $auth, $uaShort])) {
        return false;
    }

    // Batasi jumlah perangkat per akun.
    try {
        $count = $conn->prepare("SELECT COUNT(*) FROM push_subscriptions WHERE userid = ?");
        $count->execute([$userid]);
        $total = (int) $count->fetchColumn();

        if ($total > OK7_PUSH_MAX_SUBS) {
            $trim = $conn->prepare("
                DELETE FROM push_subscriptions
                WHERE userid = ?
                  AND id NOT IN (
                      SELECT id FROM (
                          SELECT id FROM push_subscriptions
                          WHERE userid = ?
                          ORDER BY last_seen DESC, id DESC
                          LIMIT " . (int) OK7_PUSH_MAX_SUBS . "
                      ) keep
                  )
            ");
            $trim->execute([$userid, $userid]);
        }
    } catch (Throwable $e) {
        // Tidak fatal.
    }

    return true;
}

function push_delete_subscription(PDO $conn, int $userid, string $endpoint): void
{
    if ($userid <= 0 || $endpoint === '') return;

    try {
        $stmt = $conn->prepare("DELETE FROM push_subscriptions WHERE userid = ? AND endpoint_hash = ?");
        $stmt->execute([$userid, hash('sha256', $endpoint)]);
    } catch (Throwable $e) {
        // Diamkan.
    }
}

function push_delete_subscription_by_id(PDO $conn, int $id): void
{
    try {
        $stmt = $conn->prepare("DELETE FROM push_subscriptions WHERE id = ?");
        $stmt->execute([$id]);
    } catch (Throwable $e) {
        // Diamkan.
    }
}

/* -------------------------------------------------------------------------
 * Pengiriman
 * ---------------------------------------------------------------------- */

function push_http_post(string $url, array $headers, string $body): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'OK-KANTIN7-Push/1.0',
        ]);

        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [$code, (string) $resp, $err];
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $body,
            'timeout' => 8,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $resp = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $code = (int) $m[1];
    }

    return [$code, (string) $resp, $resp === false ? 'stream gagal' : ''];
}

function push_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'kantin7.my.id');
    if ($host === '' || preg_match('/[^A-Za-z0-9\.\-:\[\]]/', $host)) {
        $host = 'kantin7.my.id';
    }

    return ($https ? 'https://' : 'http://') . $host;
}

function push_vapid_subject(): string
{
    $from = function_exists('env_get') ? trim(env_get('MAIL_FROM', '')) : '';

    if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'kantin7.my.id');
        $host = preg_replace('/:\d+$/', '', $host) ?: 'kantin7.my.id';
        $from = 'admin@' . $host;
    }

    return 'mailto:' . $from;
}

/**
 * Kirim satu payload JSON ke semua perangkat milik user.
 * Mengembalikan jumlah subscription yang berhasil menerima push.
 */
function push_send_user(PDO $conn, int $userid, array $payload): int
{
    if ($userid <= 0 || !push_ready($conn)) return 0;

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || $json === '') return 0;

    try {
        $vapid = push_get_vapid($conn);
        $subject = push_vapid_subject();
    } catch (Throwable $e) {
        error_log('push_send_user/vapid: ' . $e->getMessage());
        return 0;
    }

    try {
        $stmt = $conn->prepare("SELECT id, endpoint, p256dh, auth FROM push_subscriptions WHERE userid = ? ORDER BY last_seen DESC");
        $stmt->execute([$userid]);
        $subs = $stmt->fetchAll();
    } catch (Throwable $e) {
        return 0;
    }

    $sent = 0;

    foreach ($subs as $sub) {
        if (!push_endpoint_allowed((string) $sub['endpoint'])) {
            push_delete_subscription_by_id($conn, (int) $sub['id']);
            continue;
        }

        $uaRaw = push_b64url_decode((string) $sub['p256dh']);
        $authRaw = push_b64url_decode((string) $sub['auth']);

        if (strlen($uaRaw) !== 65 || strlen($authRaw) < 16) {
            push_delete_subscription_by_id($conn, (int) $sub['id']);
            continue;
        }

        try {
            // Kunci ephemeral baru untuk setiap pesan.
            $as = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ]);
            if (!$as) throw new RuntimeException('Gagal membuat kunci ephemeral.');

            $asPem = '';
            openssl_pkey_export($as, $asPem);
            $asDetails = openssl_pkey_get_details($as);
            if (!$asDetails || empty($asDetails['ec']['x']) || empty($asDetails['ec']['y'])) {
                throw new RuntimeException('Detail kunci ephemeral tidak tersedia.');
            }

            $asRaw = "\x04"
                . str_pad($asDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                . str_pad($asDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

            $salt = random_bytes(16);
            $body = push_encrypt_payload($json, $uaRaw, $authRaw, $asPem, $asRaw, $salt);
            $jwt = push_vapid_jwt((string) $sub['endpoint'], $subject, $vapid['private_pem'], $vapid['public_raw']);

            $headers = [
                'Authorization: vapid t=' . $jwt . ', k=' . $vapid['public_b64'],
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'TTL: ' . (int) OK7_PUSH_TTL,
                'Urgency: high',
            ];

            [$code, $resp, $err] = push_http_post((string) $sub['endpoint'], $headers, $body);

            if ($code >= 200 && $code < 300) {
                $sent++;
            } elseif ($code === 404 || $code === 410) {
                // Subscription sudah tidak berlaku.
                error_log('push expired HTTP ' . $code . ' sub#' . $sub['id'] . ' ' . substr((string) $resp, 0, 200));
                push_delete_subscription_by_id($conn, (int) $sub['id']);
            } else {
                error_log('push HTTP ' . $code . ' ' . $err . ' ' . substr((string) $resp, 0, 200));
            }
        } catch (Throwable $e) {
            error_log('push_send_user: ' . $e->getMessage());
        }
    }

    return $sent;
}

/** Notifikasi pesanan baru ke semua penjual yang produknya ada di pesanan ini. */
function push_notify_order(PDO $conn, int $orderid): int
{
    if (!OK7_PUSH_ORDER || $orderid <= 0 || !push_ready($conn)) return 0;

    try {
        $stmt = $conn->prepare("
            SELECT o.orderid, o.nomor_pesanan, o.total_harga, o.userid,
                   u.nama_lengkap, u.username
            FROM orders o
            JOIN users u ON u.userid = o.userid
            WHERE o.orderid = ?
            LIMIT 1
        ");
        $stmt->execute([$orderid]);
        $order = $stmt->fetch();
        if (!$order) return 0;

        $buyerId = (int) $order['userid'];
        $buyerName = trim((string) ($order['nama_lengkap'] ?? ''));
        if ($buyerName === '') $buyerName = (string) ($order['username'] ?? 'Pembeli');

        $stmt = $conn->prepare("
            SELECT s.userid AS seller_userid,
                   SUM(oi.jumlah) AS qty,
                   SUM(oi.subtotal) AS subtotal
            FROM order_items oi
            JOIN products p ON p.productid = oi.productid
            JOIN stores s ON s.storeid = p.storeid
            WHERE oi.orderid = ?
            GROUP BY s.userid
        ");
        $stmt->execute([$orderid]);
        $sellers = $stmt->fetchAll();

        $base = push_base_url();
        $total = 0;

        foreach ($sellers as $seller) {
            $sellerId = (int) $seller['seller_userid'];
            if ($sellerId <= 0 || $sellerId === $buyerId) continue;

            $qty = (int) $seller['qty'];
            $subtotal = (float) $seller['subtotal'];

            $payload = [
                'title' => 'Pesanan baru masuk',
                'body' => $order['nomor_pesanan']
                    . ' â€¢ ' . $qty . ' item'
                    . ' â€¢ Rp' . number_format($subtotal, 0, ',', '.')
                    . ' dari ' . $buyerName,
                'url' => $base . '/detailpenjualan.php?id=' . $orderid,
                'tag' => 'order-' . $orderid,
                'icon' => $base . '/push-icon-192.png',
                'badge' => $base . '/push-icon-192.png',
                'renotify' => true,
                'vibrate' => [120, 60, 120],
            ];

            $total += push_send_user($conn, $sellerId, $payload);
        }

        return $total;
    } catch (Throwable $e) {
        error_log('push_notify_order: ' . $e->getMessage());
        return 0;
    }
}

/** Notifikasi chat baru ke penerima. Dibatasi agar tidak spam. */
function push_notify_chat(PDO $conn, int $msgid): int
{
    if (!OK7_PUSH_CHAT || $msgid <= 0 || !push_ready($conn)) return 0;

    try {
        $stmt = $conn->prepare("
            SELECT m.msgid, m.pengirim_id, m.penerima_id, m.isi_pesan, m.gambar,
                   u.nama_lengkap, u.username
            FROM messages m
            JOIN users u ON u.userid = m.pengirim_id
            WHERE m.msgid = ?
            LIMIT 1
        ");
        $stmt->execute([$msgid]);
        $msg = $stmt->fetch();
        if (!$msg) return 0;

        $toId = (int) $msg['penerima_id'];
        $fromId = (int) $msg['pengirim_id'];
        if ($toId <= 0 || $fromId <= 0 || $toId === $fromId) return 0;

        // Kalau sudah ada pesan belum dibaca dari pengirim yang sama dalam 45 detik
        // terakhir, lewati push agar tidak membanjiri perangkat.
        $recent = $conn->prepare("
            SELECT COUNT(*) FROM messages
            WHERE pengirim_id = ?
              AND penerima_id = ?
              AND msgid <> ?
              AND status_baca IS NOT TRUE
              AND waktu >= DATE_SUB(NOW(), INTERVAL 45 SECOND)
        ");
        $recent->execute([$fromId, $toId, $msgid]);
        if ((int) $recent->fetchColumn() > 0) return 0;

        $senderName = trim((string) ($msg['nama_lengkap'] ?? ''));
        if ($senderName === '') $senderName = (string) ($msg['username'] ?? 'Pengguna');

        $text = trim((string) ($msg['isi_pesan'] ?? ''));
        if ($text === '') {
            $text = !empty($msg['gambar']) ? 'Mengirim foto' : 'Pesan baru';
        }
        if (function_exists('mb_substr')) {
            $text = mb_substr($text, 0, 140, 'UTF-8');
        } else {
            $text = substr($text, 0, 140);
        }

        $base = push_base_url();

        return push_send_user($conn, $toId, [
            'title' => 'Pesan baru dari ' . $senderName,
            'body' => $text,
            'url' => $base . '/chat.php?user=' . $fromId,
            'tag' => 'chat-' . $fromId,
            'icon' => $base . '/push-icon-192.png',
            'badge' => $base . '/push-icon-192.png',
            'renotify' => false,
            'vibrate' => [80, 40, 80],
        ]);
    } catch (Throwable $e) {
        error_log('push_notify_chat: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Jalankan pekerjaan push setelah response dikirim ke browser bila server
 * mendukung (PHP-FPM). Kalau tidak, dijalankan langsung.
 */
function push_run_after_response(callable $job): void
{
    if (function_exists('fastcgi_finish_request')) {
        try {
            fastcgi_finish_request();
        } catch (Throwable $e) {
            // Lanjut saja.
        }
    }

    try {
        $job();
    } catch (Throwable $e) {
        error_log('push_run_after_response: ' . $e->getMessage());
    }
}
