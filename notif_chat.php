<?php
// Mengembalikan jumlah pesan belum dibaca + pesan terbaru untuk notifikasi
session_start();
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0 || !isset($conn) || $conn->connect_error) {
    echo json_encode(["unread" => 0, "baru" => []]);
    exit;
}

$unread = 0;
$q = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE penerima_id = ? AND dibaca = 0");
if ($q) {
    $q->bind_param("i", $myId);
    $q->execute();
    $unread = (int)$q->get_result()->fetch_assoc()['c'];
    $q->close();
}

$baru = [];
if ($unread > 0) {
    $s = $conn->prepare("SELECT m.msgid, m.isi_pesan, m.waktu, u.userid AS dari_id, u.nama_lengkap AS dari_nama
                         FROM messages m JOIN users u ON u.userid = m.pengirim_id
                         WHERE m.penerima_id = ? AND m.dibaca = 0
                         ORDER BY m.waktu DESC LIMIT 5");
    if ($s) {
        $s->bind_param("i", $myId);
        $s->execute();
        $res = $s->get_result();
        while ($r = $res->fetch_assoc()) $baru[] = $r;
        $s->close();
    }
}

echo json_encode(["unread" => $unread, "baru" => $baru], JSON_UNESCAPED_UNICODE);
