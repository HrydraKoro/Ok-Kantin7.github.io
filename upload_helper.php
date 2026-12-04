<?php
/**
 * Helper upload file aman.
 * Validasi ekstensi whitelist, MIME asli via finfo_file, ukuran maksimal,
 * nama acak, dan pencegahan eksekusi PHP di folder uploads.
 */

if (!function_exists('upload_validate_image')) {
    function upload_validate_image(string $tmpPath, string $originalName, int $maxBytes = 2097152): array
    {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!isset($allowed[$ext])) {
            return [false, 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
        }
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return [false, 'File tidak ditemukan.'];
        }
        if (filesize($tmpPath) > $maxBytes || filesize($tmpPath) <= 0) {
            $maxMb = max(1, (int)round($maxBytes / 1048576));
            return [false, 'Ukuran foto maksimal ' . $maxMb . 'MB.'];
        }

        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = (string)mime_content_type($tmpPath);
        }

        if ($mime !== $allowed[$ext]) {
            return [false, 'Isi file tidak cocok dengan format gambar yang diizinkan.'];
        }
        if (@getimagesize($tmpPath) === false) {
            return [false, 'File gambar tidak valid.'];
        }

        return [true, $ext];
    }
}

if (!function_exists('upload_random_name')) {
    function upload_random_name(string $prefix, string $ext): string
    {
        return $prefix . '_' . bin2hex(random_bytes(8)) . '.' . strtolower($ext);
    }
}

if (!function_exists('upload_ensure_dir')) {
    function upload_ensure_dir(string $dir): bool
    {
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                return false;
            }
        }

        // Cegah eksekusi skrip di folder upload.
        $htaccess = $dir . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents(
                $htaccess,
                "Options -Indexes -ExecCGI\n"
                . "<FilesMatch \"(?i)\\.(php|php3|php4|php5|phtml|phar|pl|py|cgi|sh)$\">\n"
                . "  Require all denied\n"
                . "</FilesMatch>\n"
            );
        }

        return true;
    }
}