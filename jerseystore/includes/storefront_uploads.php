<?php

declare(strict_types=1);

/** Max bytes for storefront images (5 MB). */
const STOREFRONT_IMAGE_MAX_BYTES = 5 * 1024 * 1024;

/**
 * Allowed subfolders under uploads/: homepage, categories
 *
 * @return non-empty-string|null Relative path uploads/{subdir}/file.ext
 */
function storefront_save_image_upload(array $file, string $subdir): ?string
{
    $allowed = ['homepage', 'categories'];
    if (!in_array($subdir, $allowed, true)) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > STOREFRONT_IMAGE_MAX_BYTES) {
        return null;
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return null;
    }

    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        if ($fi !== false) {
            $detected = finfo_file($fi, $tmp);
            finfo_close($fi);
            if (is_string($detected) && $detected !== '') {
                $mime = $detected;
            }
        }
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => null,
    };
    if ($ext === null) {
        return null;
    }

    $root = dirname(__DIR__);
    $dir = $root . '/uploads/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }

    return 'uploads/' . $subdir . '/' . $name;
}

function storefront_unlink_managed(string $relativePath): void
{
    $relativePath = str_replace('\\', '/', $relativePath);
    if (!preg_match('#^uploads/(homepage|categories)/[a-zA-Z0-9._-]+$#', $relativePath)) {
        return;
    }
    $full = dirname(__DIR__) . '/' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}
