<?php

declare(strict_types=1);

/** Max total bytes per uploaded image (5 MB). */
const PRODUCT_IMAGE_MAX_BYTES = 5 * 1024 * 1024;

/** Max images per jersey (add + edit combined cap for one request). */
const PRODUCT_IMAGE_MAX_COUNT = 24;

function product_uploads_dir(): string
{
    return dirname(__DIR__) . '/uploads/products';
}

function product_is_managed_upload_path(string $path): bool
{
    $path = str_replace('\\', '/', $path);

    return str_starts_with($path, 'uploads/products/');
}

function product_unlink_if_uploaded(string $relativePath): void
{
    if (!product_is_managed_upload_path($relativePath)) {
        return;
    }
    $full = dirname(__DIR__) . '/' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * @return list<array{name: string, type: string, tmp_name: string, error: int, size: int}>
 */
function product_normalize_files_array(string $key): array
{
    if (empty($_FILES[$key])) {
        return [];
    }
    $files = $_FILES[$key];
    if (!is_array($files['name'])) {
        return [$files];
    }
    $out = [];
    foreach ($files['name'] as $i => $_) {
        $out[] = [
            'name' => $files['name'][$i],
            'type' => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i],
            'size' => $files['size'][$i],
        ];
    }

    return $out;
}

/**
 * Save one valid image upload; returns relative path from site root or null.
 */
function product_save_one_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > PRODUCT_IMAGE_MAX_BYTES) {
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

    $dir = product_uploads_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }

    return 'uploads/products/' . $name;
}

/**
 * @return list<string> Relative paths (uploads/products/...)
 */
function product_save_uploaded_images_field(string $fieldName, int $maxFiles = PRODUCT_IMAGE_MAX_COUNT): array
{
    $raw = product_normalize_files_array($fieldName);
    $saved = [];
    foreach ($raw as $file) {
        if (($file['error'] ?? 0) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (count($saved) >= $maxFiles) {
            break;
        }
        $path = product_save_one_upload($file);
        if ($path !== null) {
            $saved[] = $path;
        }
    }

    return $saved;
}

/**
 * If the product has no gallery rows yet, copy legacy `products.image` into product_images.
 */
function product_ensure_gallery_from_legacy(PDO $pdo, int $productId, string $legacyImagePath): void
{
    $legacyImagePath = trim($legacyImagePath);
    if ($legacyImagePath === '') {
        return;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = :pid');
    $stmt->execute(['pid' => $productId]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }
    $ins = $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (:pid, :path, 0)');
    $ins->execute(['pid' => $productId, 'path' => $legacyImagePath]);
}
