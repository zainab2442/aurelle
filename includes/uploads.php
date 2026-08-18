<?php
declare(strict_types=1);

const UPLOAD_DIR = __DIR__ . '/../assets/uploads/products/';
const UPLOAD_URL_PATH = 'assets/uploads/products/'; // relative, so it works from any page depth off the site root
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;   // 5MB per photo
const MAX_VIDEO_BYTES = 40 * 1024 * 1024;  // 40MB per video

const ALLOWED_IMAGE_MIME = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const ALLOWED_VIDEO_MIME = [
    'video/mp4'       => 'mp4',
    'video/webm'      => 'webm',
    'video/quicktime' => 'mov',
];

/**
 * Validates and saves an uploaded image or video file.
 * Returns ['filename' => ..., 'media_type' => 'image'|'video'] or null if the
 * upload slot was empty.
 */
function save_product_media(array $file): ?array
{
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mediaType = null;
    $ext = null;

    if (isset(ALLOWED_IMAGE_MIME[$mime])) {
        $mediaType = 'image';
        $ext = ALLOWED_IMAGE_MIME[$mime];
        if ($file['size'] > MAX_IMAGE_BYTES) {
            throw new RuntimeException('Image too large (max 5MB): ' . htmlspecialchars($file['name']));
        }
    } elseif (isset(ALLOWED_VIDEO_MIME[$mime])) {
        $mediaType = 'video';
        $ext = ALLOWED_VIDEO_MIME[$mime];
        if ($file['size'] > MAX_VIDEO_BYTES) {
            throw new RuntimeException('Video too large (max 40MB): ' . htmlspecialchars($file['name']));
        }
    } else {
        throw new RuntimeException('Unsupported file type for ' . htmlspecialchars($file['name']) . ' — use JPG, PNG, WEBP, MP4, WEBM, or MOV.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save uploaded file: ' . htmlspecialchars($file['name']));
    }

    return ['filename' => $filename, 'media_type' => $mediaType];
}

/** Deletes a stored product media file from disk (best-effort). */
function delete_product_image_file(string $filename): void
{
    $path = UPLOAD_DIR . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}
