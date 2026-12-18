<?php
/**
 * Secure image upload helper.
 * - checks PHP upload errors and size
 * - detects the real MIME type with finfo (not the browser's value)
 * - verifies it is a real image with getimagesize()
 * - saves under a random name with a safe extension
 */
class Uploader
{
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** Normalise $_FILES['x'] with multiple files into a list. */
    public static function normalize(?array $files): array
    {
        if (!$files || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return $files['error'] === UPLOAD_ERR_NO_FILE ? [] : [$files];
        }
        $out = [];
        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $name, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
        }
        return $out;
    }

    /** Validate one file. Returns an error message or '' when valid. */
    public static function validate(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image "' . $file['name'] . '" is too large.',
                UPLOAD_ERR_PARTIAL => 'Image upload was interrupted. Please try again.',
                default => 'Image upload failed (code ' . $file['error'] . ').',
            };
        }
        if ($file['size'] > MAX_UPLOAD_BYTES) {
            return 'Image "' . $file['name'] . '" is larger than ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . ' MB.';
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            return 'Invalid upload.';
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime])) {
            return 'Only JPG, PNG, WEBP or GIF images are allowed.';
        }
        if (@getimagesize($file['tmp_name']) === false) {
            return 'The file "' . $file['name'] . '" is not a valid image.';
        }
        return '';
    }

    /** Move a validated file and return its relative path (e.g. uploads/products/ab12.jpg). */
    public static function store(array $file): string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        $target = UPLOAD_DIR . '/' . $name;
        $moved = PHP_SAPI === 'cli' ? rename($file['tmp_name'], $target) : move_uploaded_file($file['tmp_name'], $target);
        if (!$moved) {
            throw new RuntimeException('Could not save the uploaded image. Check that the uploads/products folder is writable.');
        }
        return UPLOAD_URL_PATH . '/' . $name;
    }

    /** Delete an uploaded file, but never the shipped seed images. */
    public static function remove(string $relativePath): void
    {
        if (str_starts_with($relativePath, UPLOAD_URL_PATH . '/') && !str_contains($relativePath, '/seed/') && !str_contains($relativePath, '..')) {
            $full = APP_ROOT . '/' . $relativePath;
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}
