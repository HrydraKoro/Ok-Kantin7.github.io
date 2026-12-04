<?php
// Mengembalikan jumlah pesan belum dibaca + pesan terbaru untuk notifikasi
require_once __DIR__ . '/session_boot.php';
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) {
    echo json_encode(["unread" => 0, "baru" => []]);
    exit;
}

$unread = 0;
try {
    $q = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE penerima_id = ? AND status_baca IS NOT TRUE");
    $q->execute([$myId]);
    $unread = (int)($q->fetch()['c'] ?? 0);
} catch (PDOException $e) { $unread = 0; }

$baru = [];
if ($unread > 0) {
    try {
        $s = $conn->prepare("SELECT m.msgid, m.isi_pesan, m.waktu, u.userid AS dari_id, u.nama_lengkap AS dari_nama
                             FROM messages m JOIN users u ON u.userid = m.pengirim_id
                             WHERE m.penerima_id = ? AND m.status_baca IS NOT TRUE
                             ORDER BY m.waktu DESC LIMIT 5");
        $s->execute([$myId]);
        while ($r = $s->fetch()) $baru[] = $r;
    } catch (PDOException $e) { $baru = []; }
}

echo json_encode(["unread" => $unread, "baru" => $baru], JSON_UNESCAPED_UNICODE);
