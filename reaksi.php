<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

function reactionJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$myId = (int)($_SESSION['userid'] ?? $_SESSION['UserID'] ?? 0);
if ($myId <= 0) {
    reactionJson(['ok' => false, 'error' => 'Silakan login terlebih dahulu'], 401);
}
if (!csrf_verify()) {
    reactionJson(['ok' => false, 'error' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
}

$msgid = (int)($_POST['msgid'] ?? 0);
$emoji = trim((string)($_POST['emoji'] ?? ''));

// Emoji yang diizinkan (bisa ditambah kapan saja).
// Samakan daftar ini dengan $reactionEmojis di chat.php.
$allowedEmojis = [
    '👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '👏',
    '😍', '🤔', '😡', '🎉', '💯', '🙌', '👌', '🤝',
    '😭', '🤣',
];

if ($msgid <= 0 || !in_array($emoji, $allowedEmojis, true)) {
    reactionJson(['ok' => false, 'error' => 'Reaksi tidak valid'], 422);
}

try {
    // Pesan harus milik percakapan pengguna.
    $cek = $conn->prepare("SELECT msgid FROM messages WHERE msgid = ? AND (pengirim_id = ? OR penerima_id = ?) LIMIT 1");
    $cek->execute([$msgid, $myId, $myId]);
    if (!$cek->fetchColumn()) {
        reactionJson(['ok' => false, 'error' => 'Pesan tidak ditemukan'], 404);
    }

    $current = $conn->prepare("SELECT emoji FROM message_reactions WHERE msgid = ? AND userid = ? LIMIT 1");
    $current->execute([$msgid, $myId]);
    $emojiSekarang = $current->fetchColumn();

    if ($emojiSekarang !== false) {
        if ($emojiSekarang === $emoji) {
            // Klik emoji yang sama = batalkan reaksi.
            $del = $conn->prepare("DELETE FROM message_reactions WHERE msgid = ? AND userid = ?");
            $del->execute([$msgid, $myId]);
        } else {
            // Ganti reaksi lama dengan emoji baru.
            $up = $conn->prepare("UPDATE message_reactions SET emoji = ?, created_at = CURRENT_TIMESTAMP WHERE msgid = ? AND userid = ?");
            $up->execute([$emoji, $msgid, $myId]);
        }
    } else {
        $ins = $conn->prepare("INSERT INTO message_reactions (msgid, userid, emoji) VALUES (?, ?, ?)");
        $ins->execute([$msgid, $myId, $emoji]);
    }

    $summary = $conn->prepare("
        SELECT emoji, COUNT(*) AS jumlah, MAX(userid = ?) AS saya
        FROM message_reactions
        WHERE msgid = ?
        GROUP BY emoji
        ORDER BY MIN(created_at) ASC
    ");
    $summary->execute([$myId, $msgid]);

    $reactions = [];
    foreach ($summary->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $saya = $r['saya'] === true || $r['saya'] === 't' || $r['saya'] === '1' || (int)$r['saya'] === 1;
        $reactions[] = [
            'emoji' => $r['emoji'],
            'count' => (int)$r['jumlah'],
            'saya'  => $saya,
        ];
    }

    reactionJson(['ok' => true, 'reactions' => $reactions]);
} catch (Throwable $e) {
    reactionJson(['ok' => false, 'error' => 'Gagal menyimpan reaksi'], 500);
}
