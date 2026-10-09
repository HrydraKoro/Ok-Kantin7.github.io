<?php
session_start();
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) { echo json_encode([]); exit; }

$lawan = (int)($_GET['user2'] ?? 0);
if ($lawan <= 0) { echo json_encode([]); exit; }

$sql = "SELECT m.msgid, m.pengirim_id, m.penerima_id, m.isi_pesan, m.gambar, m.waktu, u.nama_lengkap
        FROM messages m
        JOIN users u ON m.pengirim_id = u.userid
        WHERE ((m.pengirim_id = ? AND m.penerima_id = ?) OR (m.pengirim_id = ? AND m.penerima_id = ?))
          AND (? = m.pengirim_id OR ? = m.penerima_id)
        ORDER BY m.waktu ASC LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiii", $myId, $lawan, $lawan, $myId, $myId, $myId);
$stmt->execute();
$result = $stmt->get_result();

$pesan = [];
while ($row = $result->fetch_assoc()) $pesan[] = $row;
$stmt->close();

// Tandai pesan masuk sudah dibaca
$tandai = $conn->prepare("UPDATE messages SET dibaca = 1 WHERE penerima_id = ? AND pengirim_id = ?");
$tandai->bind_param("ii", $myId, $lawan);
$tandai->execute();
$tandai->close();

echo json_encode($pesan, JSON_UNESCAPED_UNICODE);
