<?php
session_start();
require_once __DIR__ . '/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

$myId = isset($_SESSION['userid']) ? (int)$_SESSION['userid'] : (isset($_SESSION['UserID']) ? (int)$_SESSION['UserID'] : 0);
if ($myId <= 0) { echo json_encode(["status" => "gagal", "pesan" => "Belum login."]); exit; }

$penerima_id = (int)($_POST['penerima_id'] ?? 0);
$isi_pesan = trim($_POST['isi_pesan'] ?? '');
$gambar_path = null;

if ($penerima_id <= 0 || $penerima_id === $myId) {
    echo json_encode(["status" => "gagal", "pesan" => "Penerima tidak valid."]);
    exit;
}
if ($isi_pesan === '' && (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK)) {
    echo json_encode(["status" => "gagal", "pesan" => "Pesan kosong."]);
    exit;
}

try {
    // Pastikan penerima ada
    $cek = $conn->prepare("SELECT 1 FROM users WHERE userid = ? LIMIT 1");
    $cek->execute([$penerima_id]);
    if (!$cek->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode(["status" => "gagal", "pesan" => "Penerima tidak ditemukan."]);
        exit;
    }

    // Upload foto (opsional, maks 2MB)
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
            echo json_encode(["status" => "gagal", "pesan" => "Foto maksimal 2MB."]);
            exit;
        }
        $upload_dir = __DIR__ . '/uploads/chat/';
        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
            echo json_encode(["status" => "gagal", "pesan" => "Gagal menyiapkan folder upload."]);
            exit;
        }
        $file_ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            echo json_encode(["status" => "gagal", "pesan" => "Format foto harus JPG/PNG/GIF/WEBP."]);
            exit;
        }
        $file_name = time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
        if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $file_name)) {
            echo json_encode(["status" => "gagal", "pesan" => "Gagal menyimpan foto."]);
            exit;
        }
        $gambar_path = 'uploads/chat/' . $file_name;
    }

    $stmt = $conn->prepare("INSERT INTO messages (pengirim_id, penerima_id, isi_pesan, gambar) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$myId, $penerima_id, $isi_pesan, $gambar_path])) {
        echo json_encode(["status" => "sukses"]);
    } else {
        echo json_encode(["status" => "gagal", "pesan" => "Gagal menyimpan pesan ke database."]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "gagal", "pesan" => "Error database: " . $e->getMessage()]);
}
?>