<?php
// Tampilkan error PHP jika ada (Hanya untuk proses perbaikan)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'koneksi.php';
header('Content-Type: application/json');

$pengirim_id = $_POST['pengirim_id'] ?? null;
$penerima_id = $_POST['penerima_id'] ?? null;
$isi_pesan = $_POST['isi_pesan'] ?? '';
$gambar_path = null;

// Cek apakah ID kosong
if (!$pengirim_id || !$penerima_id) {
    echo json_encode(["status" => "gagal", "pesan" => "ID Pengirim atau Penerima kosong. Cek JavaScript Anda."]);
    exit;
}

// Proses Upload Foto
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/chat/';
    
    // Cek apakah folder bisa dibuat
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            echo json_encode(["status" => "gagal", "pesan" => "Gagal membuat folder uploads/chat/. Cek izin folder XAMPP Anda."]);
            exit;
        }
    }
    
    $file_ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
    $valid_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (in_array($file_ext, $valid_ext)) {
        $file_name = time() . '_' . uniqid() . '.' . $file_ext;
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
            $gambar_path = $target_file;
        } else {
            echo json_encode(["status" => "gagal", "pesan" => "Gagal memindahkan file foto yang diupload."]);
            exit;
        }
    } else {
        echo json_encode(["status" => "gagal", "pesan" => "Format file tidak didukung. Harap upload JPG/PNG."]);
        exit;
    }
}

// Coba simpan ke database
$stmt = $conn->prepare("INSERT INTO messages (pengirim_id, penerima_id, isi_pesan, gambar) VALUES (?, ?, ?, ?)");

// Jika prepare gagal (misal karena nama tabel/kolom salah)
if (!$stmt) {
    echo json_encode(["status" => "gagal", "pesan" => "Error SQL Prepare: " . $conn->error]);
    exit;
}

$stmt->bind_param("iiss", $pengirim_id, $penerima_id, $isi_pesan, $gambar_path);

if ($stmt->execute()) {
    echo json_encode(["status" => "sukses"]);
} else {
    echo json_encode(["status" => "gagal", "pesan" => "Gagal eksekusi query: " . $stmt->error]);
}
$stmt->close();
?>