<?php
include 'koneksi.php';
header('Content-Type: application/json');

$pengirim_id = isset($_GET['user1']) ? (int)$_GET['user1'] : 0;
$penerima_id = isset($_GET['user2']) ? (int)$_GET['user2'] : 0;

$sql = "SELECT m.*, u.nama_lengkap 
        FROM messages m 
        JOIN users u ON m.pengirim_id = u.userid
        WHERE (pengirim_id = ? AND penerima_id = ?) 
           OR (pengirim_id = ? AND penerima_id = ?) 
        ORDER BY waktu ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $pengirim_id, $penerima_id, $penerima_id, $pengirim_id);
$stmt->execute();
$result = $stmt->get_result();

$pesan = [];
while($row = $result->fetch_assoc()) {
    $pesan[] = $row;
}

echo json_encode($pesan);
$stmt->close();
?>