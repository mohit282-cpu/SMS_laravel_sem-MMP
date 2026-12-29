<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optimizes uploaded raster images to WebP when GD + WebP support are
 * available in the runtime, with optional dimension capping and graceful
 * fallback to the original format when WebP encoding is unsupported.
 */
class ImageOptimizationService
{
    /**
     * Check whether the current PHP runtime supports WebP encoding via GD.
     */
    public function supportsWebp(): bool
    {
        return function_exists('imagewebp')
            && function_exists('imagecreatefromstring')
            && function_exists('imagecreatetruecolor');
    }

    /**
     * Store an uploaded image, converting JPEG/PNG inputs to WebP when supported.
     *
     * @param  UploadedFile  $file
     * @param  string        $targetDir   Absolute directory path to store the output file
     * @param  string        $baseName    Filename without extension
     * @param  int           $quality     WebP quality (1-100)
     * @param  int           $maxWidth    Optional max pixel width to prevent oversized uploads
     * @return array{filename: string, path: string, format: string, converted: bool}
     */
    public function storeOptimized(
        UploadedFile $file,
        string $targetDir,
        string $baseName,
        int $quality = 82,
        int $maxWidth = 1920
    ): array {
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '', $baseName) ?: ('img_' . time());
        $origExt = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $mime = strtolower((string) $file->getMimeType());
        $quality = max(1, min(100, $quality));

        $convertible = in_array($mime, ['image/jpeg', 'image/jpg', 'image/png'], true)
            && !in_array($origExt, ['svg', 'gif', 'ico'], true);

        if ($convertible && $this->supportsWebp()) {
            try {
                $raw = @file_get_contents($file->getRealPath());
                if ($raw !== false) {
                    $src = @imagecreatefromstring($raw);
                    if ($src !== false) {
                        $srcW = imagesx($src);
                        $srcH = imagesy($src);
                        $canvas = $src;

                        if ($maxWidth > 0 && $srcW > $maxWidth && $srcH > 0) {
                            $newW = $maxWidth;
                            $newH = (int) round(($srcH / $srcW) * $maxWidth);
                            $resized = imagecreatetruecolor($newW, $newH);
                            imagealphablending($resized, false);
                            imagesavealpha($resized, true);
                            imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
                            imagedestroy($src);
                            $canvas = $resized;
                        } else {
                            imagepalettetotruecolor($canvas);
                            imagealphablending($canvas, true);
                            imagesavealpha($canvas, true);
                        }

                        $filename = $safeBase . '.webp';
                        $destPath = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
                        $ok = @imagewebp($canvas, $destPath, $quality);
                        imagedestroy($canvas);

                        if ($ok && is_file($destPath) && filesize($destPath) > 0) {
                            return [
                                'filename' => $filename,
                                'path' => $destPath,
                                'format' => 'webp',
                                'converted' => true,
                            ];
                        }
                    }
                }
            } catch (Throwable $e) {
                Log::warning('WebP conversion failed; storing original image format', [
                    'file' => $safeBase,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Graceful fallback: store original file unchanged
        $filename = $safeBase . '.' . $origExt;
        $file->move($targetDir, $filename);

        return [
            'filename' => $filename,
            'path' => rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename,
            'format' => $origExt,
            'converted' => false,
        ];
    }
}
