<?php
/**
 * Pengirim email OK-KANTIN7.
 *
 * Mendukung dua jalur:
 *   - SMTP (disarankan, cocok untuk Gmail / email hosting)
 *   - mail() bawaan PHP (fallback)
 *
 * Tidak butuh Composer/PHPMailer. Semua konfigurasi lewat .env.
 *
 * Contoh .env untuk Gmail:
 *   MAIL_ENABLED=1
 *   MAIL_TRANSPORT=smtp
 *   MAIL_HOST=smtp.gmail.com
 *   MAIL_PORT=587
 *   MAIL_ENCRYPTION=tls
 *   MAIL_USERNAME=akun@gmail.com
 *   MAIL_PASSWORD=xxxxxxxxxxxxxxxx   # App Password 16 karakter, tanpa spasi
 *   MAIL_FROM=akun@gmail.com
 *   MAIL_FROM_NAME=OK-KANTIN7
 */

require_once __DIR__ . '/env.php';

if (!function_exists('mailer_enabled')) {
    function mailer_enabled(): bool
    {
        return env_get('MAIL_ENABLED', '0') === '1';
    }
}

if (!function_exists('mailer_debug')) {
    function mailer_debug(string $message): void
    {
        if (env_get('MAIL_DEBUG', '0') === '1') {
            error_log('[mailer] ' . $message);
        }
    }
}

if (!function_exists('mailer_config')) {
    /**
     * @return array<string, mixed>
     */
    function mailer_config(): array
    {
        $username = trim(env_get('MAIL_USERNAME', ''));
        $isGmail = $username !== '' && (bool) preg_match('/@(gmail|googlemail)\.com$/i', $username);

        $host = trim(env_get('MAIL_HOST', ''));
        if ($host === '' && $isGmail) {
            $host = 'smtp.gmail.com';
        }

        $transport = strtolower(trim(env_get('MAIL_TRANSPORT', '')));
        if ($transport === '') {
            $transport = ($host !== '' || $username !== '') ? 'smtp' : 'mail';
        }
        if (!in_array($transport, ['smtp', 'mail'], true)) {
            $transport = 'smtp';
        }

        $port = (int) env_get('MAIL_PORT', '0');
        if ($port <= 0) {
            $port = ($isGmail || $port === 0) ? 587 : 25;
        }

        $encryption = strtolower(trim(env_get('MAIL_ENCRYPTION', '')));
        if ($encryption === '') {
            $encryption = $port === 465 ? 'ssl' : ($port === 25 ? 'none' : 'tls');
        }
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            $encryption = 'tls';
        }

        $from = trim(env_get('MAIL_FROM', $username !== '' ? $username : ''));
        if ($from === '') {
            $from = $username !== '' ? $username : 'no-reply@localhost';
        }

        return [
            'transport' => $transport,
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'username' => $username,
            'password' => (string) env_get('MAIL_PASSWORD', ''),
            'from' => $from,
            'from_name' => trim(env_get('MAIL_FROM_NAME', 'OK-KANTIN7')),
            'reply_to' => trim(env_get('MAIL_REPLY_TO', '')),
            'timeout' => max(5, (int) env_get('MAIL_TIMEOUT', '15')),
            'verify_peer' => env_get('MAIL_VERIFY_PEER', '1') !== '0',
        ];
    }
}

if (!function_exists('mailer_encode_header')) {
    function mailer_encode_header(string $value): string
    {
        // RFC 2047, base64 UTF-8. Jangan pakai nilai yang mengandung CR/LF.
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}

if (!function_exists('mailer_build_message')) {
    function mailer_build_message(array $cfg, string $to, string $subject, string $text, ?string $html = null): string
    {
        $from = (string) $cfg['from'];
        $fromName = (string) $cfg['from_name'];
        $domain = 'localhost';
        $at = strrpos($from, '@');
        if ($at !== false) {
            $domain = substr($from, $at + 1);
        }
        $domain = preg_replace('/[^A-Za-z0-9.\-]/', '', $domain) ?: 'localhost';

        $headers = [];
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'From: ' . ($fromName !== '' ? mailer_encode_header($fromName) . ' ' : '') . '<' . $from . '>';
        $headers[] = 'To: <' . $to . '>';
        $headers[] = 'Subject: ' . mailer_encode_header($subject);
        $headers[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
        $headers[] = 'MIME-Version: 1.0';
        if ($cfg['reply_to'] !== '') {
            $headers[] = 'Reply-To: <' . (string) $cfg['reply_to'] . '>';
        }
        $headers[] = 'X-Mailer: OK-KANTIN7-Mailer';

        if ($html === null || $html === '') {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = chunk_split(base64_encode($text), 76, "\r\n");
        } else {
            $boundary = 'ok7-' . bin2hex(random_bytes(16));
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';

            $body = '--' . $boundary . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($text), 76, "\r\n")
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html), 76, "\r\n")
                . '--' . $boundary . "--\r\n";
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }
}

if (!function_exists('mailer_smtp_response')) {
    /**
     * @return array{0:int,1:array<int,string>}
     */
    function mailer_smtp_response($fp, int $timeout): array
    {
        $lines = [];
        $code = 0;

        while (true) {
            $line = fgets($fp, 2048);
            if ($line === false) {
                $meta = stream_get_meta_data($fp);
                throw new RuntimeException(!empty($meta['timed_out'])
                    ? 'Server SMTP tidak merespons (timeout).'
                    : 'Koneksi SMTP terputus.');
            }

            $line = rtrim($line, "\r\n");
            $lines[] = $line;

            if (strlen($line) >= 4 && $line[3] === '-') {
                continue;
            }

            $code = (int) substr($line, 0, 3);
            break;
        }

        return [$code, $lines];
    }
}

if (!function_exists('mailer_smtp_cmd')) {
    /**
     * @param array<int, int> $expect
     * @return array{0:int,1:array<int,string>}
     */
    function mailer_smtp_cmd($fp, string $command, array $expect, string $label, int $timeout): array
    {
        if ($command !== '') {
            fwrite($fp, $command . "\r\n");
        }

        [$code, $lines] = mailer_smtp_response($fp, $timeout);

        if (!in_array($code, $expect, true)) {
            throw new RuntimeException($label . ' gagal (kode ' . $code . '): ' . implode(' | ', $lines));
        }

        return [$code, $lines];
    }
}

if (!function_exists('mailer_send_smtp')) {
    function mailer_send_smtp(array $cfg, string $to, string $message): void
    {
        $host = (string) $cfg['host'];
        $port = (int) $cfg['port'];
        $timeout = (int) $cfg['timeout'];

        if ($host === '') {
            throw new RuntimeException('MAIL_HOST belum diisi.');
        }

        $scheme = $cfg['encryption'] === 'ssl' ? 'ssl' : 'tcp';
        $remote = $scheme . '://' . $host . ':' . $port;

        $sslOptions = [
            'verify_peer' => (bool) $cfg['verify_peer'],
            'verify_peer_name' => (bool) $cfg['verify_peer'],
            'allow_self_signed' => !$cfg['verify_peer'],
            'peer_name' => $host,
            'SNI_enabled' => true,
        ];

        $context = stream_context_create(['ssl' => $sslOptions]);

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if ($fp === false) {
            throw new RuntimeException('Tidak bisa terhubung ke ' . $host . ':' . $port . ' — ' . ($errstr !== '' ? $errstr : 'koneksi ditolak') . ' (' . $errno . ')');
        }

        stream_set_timeout($fp, $timeout);

        try {
            [$code] = mailer_smtp_response($fp, $timeout);
            if ($code !== 220) {
                throw new RuntimeException('Salam awal SMTP tidak valid (kode ' . $code . ').');
            }

            $ehloName = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) gethostname());
            if ($ehloName === null || $ehloName === '') {
                $ehloName = 'localhost';
            }

            [, $ehloLines] = mailer_smtp_cmd($fp, 'EHLO ' . $ehloName, [250], 'EHLO', $timeout);

            if ($cfg['encryption'] === 'tls') {
                mailer_smtp_cmd($fp, 'STARTTLS', [220], 'STARTTLS', $timeout);

                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }

                if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
                    throw new RuntimeException('Gagal memulai enkripsi TLS dengan server SMTP.');
                }

                [, $ehloLines] = mailer_smtp_cmd($fp, 'EHLO ' . $ehloName, [250], 'EHLO setelah STARTTLS', $timeout);
            }

            if ((string) $cfg['username'] !== '') {
                $username = (string) $cfg['username'];
                $password = (string) $cfg['password'];

                // Gmail menampilkan App Password dengan spasi; spasi tidak diperlukan.
                if (stripos($host, 'gmail') !== false || stripos($host, 'google') !== false) {
                    $password = preg_replace('/\s+/', '', $password) ?? $password;
                }

                $capabilities = strtoupper(implode(' ', $ehloLines));
                $preferPlain = strpos($capabilities, 'LOGIN') === false
                    && strpos($capabilities, 'PLAIN') !== false;

                if ($preferPlain) {
                    $token = base64_encode("\0" . $username . "\0" . $password);
                    mailer_smtp_cmd($fp, 'AUTH PLAIN ' . $token, [235], 'AUTH PLAIN', $timeout);
                } else {
                    mailer_smtp_cmd($fp, 'AUTH LOGIN', [334], 'AUTH LOGIN', $timeout);
                    mailer_smtp_cmd($fp, base64_encode($username), [334], 'AUTH username', $timeout);
                    mailer_smtp_cmd($fp, base64_encode($password), [235], 'AUTH password', $timeout);
                }
            }

            $from = (string) $cfg['from'];
            if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('MAIL_FROM bukan alamat email yang valid: ' . $from);
            }

            mailer_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', [250], 'MAIL FROM', $timeout);
            mailer_smtp_cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251], 'RCPT TO', $timeout);
            mailer_smtp_cmd($fp, 'DATA', [354], 'DATA', $timeout);

            // Pesan sudah base64 / tidak diawali titik, jadi tidak perlu dot-stuffing.
            fwrite($fp, $message . "\r\n.\r\n");
            mailer_smtp_cmd($fp, '', [250], 'Pengiriman pesan', $timeout);

            // QUIT bersifat sopan; kalau gagal tidak perlu dianggap error.
            @fwrite($fp, "QUIT\r\n");
            @fgets($fp, 512);
        } finally {
            @fclose($fp);
        }
    }
}

if (!function_exists('mailer_send_mail')) {
    function mailer_send_mail(array $cfg, string $to, string $subject, string $text): void
    {
        $from = (string) $cfg['from'];
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MAIL_FROM bukan alamat email yang valid: ' . $from);
        }

        $fromName = (string) $cfg['from_name'];
        $headers = 'MIME-Version: 1.0' . "\r\n"
            . 'Content-Type: text/plain; charset=UTF-8' . "\r\n"
            . 'Content-Transfer-Encoding: base64' . "\r\n"
            . 'From: ' . ($fromName !== '' ? mailer_encode_header($fromName) . ' ' : '') . '<' . $from . '>' . "\r\n";

        $subjectEncoded = mailer_encode_header($subject);
        $body = chunk_split(base64_encode($text), 76, "\r\n");

        $ok = @mail($to, $subjectEncoded, $body, $headers, '-f' . $from);
        if (!$ok) {
            throw new RuntimeException('Fungsi mail() PHP mengembalikan false. Server mungkin belum punya mail transfer agent.');
        }
    }
}

if (!function_exists('mailer_send')) {
    /**
     * Kirim email. Tidak pernah melempar exception ke pemanggil.
     *
     * @return array{ok:bool,error:string,transport:string}
     */
    function mailer_send(string $to, string $subject, string $bodyText, ?string $bodyHtml = null): array
    {
        $cfg = mailer_config();
        $to = trim($to);
        $subject = trim($subject);

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Alamat email tujuan tidak valid.', 'transport' => (string) $cfg['transport']];
        }
        if ($subject === '' || preg_match('/[\r\n]/', $subject)) {
            return ['ok' => false, 'error' => 'Subjek email tidak valid.', 'transport' => (string) $cfg['transport']];
        }
        if (preg_match('/[\r\n]/', (string) $cfg['from']) || preg_match('/[\r\n]/', (string) $cfg['from_name'])) {
            return ['ok' => false, 'error' => 'MAIL_FROM / MAIL_FROM_NAME mengandung karakter terlarang.', 'transport' => (string) $cfg['transport']];
        }

        try {
            if ($cfg['transport'] === 'smtp') {
                $message = mailer_build_message($cfg, $to, $subject, $bodyText, $bodyHtml);
                mailer_send_smtp($cfg, $to, $message);
            } else {
                mailer_send_mail($cfg, $to, $subject, $bodyText);
            }

            mailer_debug('Email terkirim ke ' . $to . ' via ' . $cfg['transport']);
            return ['ok' => true, 'error' => '', 'transport' => (string) $cfg['transport']];
        } catch (Throwable $e) {
            $error = $e->getMessage();
            error_log('[mailer] Gagal kirim ke ' . $to . ': ' . $error);
            return ['ok' => false, 'error' => $error, 'transport' => (string) $cfg['transport']];
        }
    }
}
