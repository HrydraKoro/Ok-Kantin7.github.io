<?php
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Silakan login terlebih dahulu']);
    exit;
}

// Identitas pembaca selalu diambil dari sesi, bukan dari parameter GET/POST.
$otherId = (int)($_GET['user2'] ?? $_GET['user'] ?? 0);

if ($otherId <= 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

try {
    // Tandai pesan masuk dari lawan bicara sebagai sudah dibaca.
    $read = $conn->prepare("UPDATE messages
        SET status_baca = TRUE
        WHERE penerima_id = ? AND pengirim_id = ? AND status_baca IS NOT TRUE");
    $read->execute([$myId, $otherId]);

    $stmt = $conn->prepare("
        SELECT m.msgid, m.pengirim_id, m.penerima_id, m.isi_pesan, m.gambar, m.reaksi,
               m.reply_to, m.status_baca, m.waktu,
               r.isi_pesan AS reply_isi, r.gambar AS reply_gambar,
               r.pengirim_id AS reply_pengirim, ru.nama_lengkap AS reply_nama
        FROM messages m
        LEFT JOIN messages r ON r.msgid = m.reply_to
        LEFT JOIN users ru ON ru.userid = r.pengirim_id
        WHERE (m.pengirim_id = ? AND m.penerima_id = ?)
           OR (m.pengirim_id = ? AND m.penerima_id = ?)
        ORDER BY m.waktu ASC, m.msgid ASC
    ");
    $stmt->execute([$myId, $otherId, $otherId, $myId]);
    $pesan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $reactionsByMsg = [];
    if (!empty($pesan)) {
        $rq = $conn->prepare("
            SELECT mr.msgid, mr.userid, mr.emoji, u.nama_lengkap
            FROM message_reactions mr
            JOIN users u ON u.userid = mr.userid
            WHERE mr.msgid IN (
                SELECT msgid FROM messages
                WHERE (pengirim_id = ? AND penerima_id = ?)
                   OR (pengirim_id = ? AND penerima_id = ?)
            )
            ORDER BY mr.created_at ASC, mr.reactionid ASC
        ");
        $rq->execute([$myId, $otherId, $otherId, $myId]);

        foreach ($rq->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mid = (int)$r['msgid'];
            $reactionsByMsg[$mid][] = [
                'userid' => (int)$r['userid'],
                'emoji'  => $r['emoji'],
                'nama'   => $r['nama_lengkap'],
            ];
        }
    }

    foreach ($pesan as &$m) {
        $m['msgid']          = (int)$m['msgid'];
        $m['pengirim_id']    = (int)$m['pengirim_id'];
        $m['penerima_id']    = (int)$m['penerima_id'];
        $m['reply_to']       = $m['reply_to'] !== null ? (int)$m['reply_to'] : null;
        $m['reply_pengirim'] = $m['reply_pengirim'] !== null ? (int)$m['reply_pengirim'] : null;
        $m['status_baca']    = (bool)$m['status_baca'];
        $m['reactions']      = $reactionsByMsg[$m['msgid']] ?? [];
    }
    unset($m);

    echo json_encode($pesan, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal memuat pesan']);
}
