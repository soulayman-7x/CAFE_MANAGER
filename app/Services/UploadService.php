<?php

declare(strict_types=1);

namespace App\Services;

use Core\Application;
use Core\Exceptions\ValidationException;
use finfo;

/**
 * Safe image upload validator & storage handler (MIME via finfo, strict allowlist, randomized filename).
 */
final class UploadService
{
    private const MAX_BYTES = 2097152; // 2 MB

    /** @var array<string, string> */
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly Application $app,
    ) {
    }

    /**
     * @param mixed $file Entry from $_FILES
     */
    public function storeMenuImage(mixed $file): ?string
    {
        if (!is_array($file) || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException(['image' => [__('menu.image_upload_failed')]]);
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new ValidationException(['image' => [__('menu.image_too_large')]]);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new ValidationException(['image' => [__('menu.image_upload_failed')]]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);
        if (!isset(self::MIME_TO_EXT[$detectedMime])) {
            throw new ValidationException(['image' => [__('menu.image_invalid_type')]]);
        }

        $ext = self::MIME_TO_EXT[$detectedMime];
        $relativeDir = 'uploads/menu';
        $targetDir = $this->app->basePath('public/' . $relativeDir);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $destPath)
            : @copy($tmpPath, $destPath);

        if (!$moved) {
            throw new ValidationException(['image' => [__('menu.image_upload_failed')]]);
        }

        return $relativeDir . '/' . $filename;
    }
}
