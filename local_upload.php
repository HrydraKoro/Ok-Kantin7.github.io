<?php
/**
 * Penyimpanan file upload ke folder lokal hosting.
 * Pengganti Supabase Storage (supabase_upload_with_fallback).
 *
 * Mengembalikan path relatif yang siap dipakai di src/img,
 * misal "uploads/produk/nama_file.jpg", atau false jika gagal.
 */
if (!function_exists('upload_save_local')) {
    function upload_save_local(
        string $tmpPath,
        string $objectPath,
        string $mime,
        string $localDir,
        string $publicPrefix,
        string $fileName
    ) {
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return false;
        }

        $localDir = rtrim(str_replace('\\', '/', $localDir), '/');
        if (!is_dir($localDir) && !@mkdir($localDir, 0775, true) && !is_dir($localDir)) {
            return false;
        }

        $dest = $localDir . '/' . $fileName;
        if (!@move_uploaded_file($tmpPath, $dest)) {
            return false;
        }

        @chmod($dest, 0644);

        return rtrim($publicPrefix, '/') . '/' . $fileName;
    }
}
