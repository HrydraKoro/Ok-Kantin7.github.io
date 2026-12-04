<?php
// Helper label & badge untuk fitur laporan pengguna.

function laporan_kategori(): array
{
    return [
        'scam'            => 'Penipuan / Scam',
        'tidak_kirim'     => 'Pesanan tidak dikirim',
        'tidak_sesuai'    => 'Barang tidak sesuai',
        'luar_aplikasi'   => 'Minta bayaran di luar aplikasi',
        'akun_palsu'      => 'Akun palsu / mengaku pihak lain',
        'lainnya'         => 'Lainnya',
    ];
}

function laporan_kategori_label(string $key): string
{
    $semua = laporan_kategori();
    return $semua[$key] ?? 'Lainnya';
}

function laporan_status_label(string $status): string
{
    switch ($status) {
        case 'diproses':
            return 'Sedang Ditinjau';
        case 'selesai':
            return 'Selesai / Ditindak';
        case 'ditolak':
            return 'Ditolak';
        default:
            return 'Menunggu Tinjauan';
    }
}

function laporan_status_badge(string $status): string
{
    switch ($status) {
        case 'diproses':
            return 'bg-blue-100 text-blue-800 border-blue-300';
        case 'selesai':
            return 'bg-green-100 text-green-800 border-green-300';
        case 'ditolak':
            return 'bg-gray-100 text-gray-700 border-gray-300';
        default:
            return 'bg-yellow-100 text-yellow-800 border-yellow-300';
    }
}

function laporan_status_icon(string $status): string
{
    switch ($status) {
        case 'diproses':
            return '⏳';
        case 'selesai':
            return '✓';
        case 'ditolak':
            return '✕';
        default:
            return '!';
    }
}
