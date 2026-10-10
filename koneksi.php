<?php
// Konfigurasi Koneksi Supabase (PostgreSQL) menggunakan PDO

$host     = 'db.wjhvhcqcbpiwmacihnyt.supabase.co'; // Contoh: aws-0-ap-southeast-1.pooler.supabase.com
$port     = '5432';                        // Biasanya 5432 atau 6543 (untuk pooler)
$dbname   = 'postgres';                    // Nama database default Supabase
$user     = 'postgres';   // Username database dari Supabase
$password = '12@ahamdSKAJU7Jawa@12tes';      // Password database yang kamu buat saat bikin project

try {
    // Membuat koneksi PDO khusus PostgreSQL
    $conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan program dan tampilkan pesan error
    die("Koneksi ke Supabase Gagal: " . $e->getMessage());
}
?>