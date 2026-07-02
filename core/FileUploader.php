<?php
/**
 * FileUploader
 * ------------------------------------------------------------
 * Centralizes secure file upload handling:
 *  - validates real MIME type via finfo (not the client-supplied one)
 *  - enforces size limits
 *  - generates random, non-guessable filenames (prevents path traversal
 *    and overwrite attacks)
 *  - restricts to an allow-list of extensions
 *  - stores files OUTSIDE of any web-executable PHP directory logic
 */

declare(strict_types=1);

final class FileUploader
{
    /**
     * @param array $file       A single entry from $_FILES, e.g. $_FILES['photo']
     * @param string $destDir   Absolute directory to store the file in
     * @param array $allowedMime Allowed MIME types, e.g. ALLOWED_IMAGE_TYPES
     * @return array{success:bool, path?:string, filename?:string, message?:string}
     */
    public static function upload(array $file, string $destDir, array $allowedMime): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'message' => 'Invalid file upload.'];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['success' => false, 'message' => 'No file was uploaded.'];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['success' => false, 'message' => 'File exceeds the maximum allowed size.'];
            default:
                return ['success' => false, 'message' => 'File upload failed. Please try again.'];
        }

        if ($file['size'] > MAX_UPLOAD_BYTES) {
            return ['success' => false, 'message' => 'File is too large. Max ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . 'MB allowed.'];
        }

        // Verify the ACTUAL file content type, never trust $file['type'] (client-controlled)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);

        if (!in_array($realMime, $allowedMime, true)) {
            return ['success' => false, 'message' => 'Invalid file type. Allowed: ' . implode(', ', $allowedMime)];
        }

        $extension = self::extensionFromMime($realMime);
        if ($extension === null) {
            return ['success' => false, 'message' => 'Unsupported file format.'];
        }

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        // Random filename - never trust the client-supplied original filename
        $randomName = bin2hex(random_bytes(16)) . '.' . $extension;
        $fullPath = rtrim($destDir, '/') . '/' . $randomName;

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            return ['success' => false, 'message' => 'Could not save uploaded file.'];
        }

        // Lock down permissions - no execute bit
        chmod($fullPath, 0644);

        return ['success' => true, 'path' => $fullPath, 'filename' => $randomName];
    }

    private static function extensionFromMime(string $mime): ?string
    {
        return match ($mime) {
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
            default           => null,
        };
    }

    /** Delete a previously uploaded file by its stored relative/absolute path. */
    public static function delete(?string $path): void
    {
        if ($path && is_file($path)) {
            @unlink($path);
        }
    }
}
