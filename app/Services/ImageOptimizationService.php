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
     * Maximum decoded pixel count (width * height) allowed to prevent
     * decompression bomb / memory exhaustion attacks (~25 megapixels).
     */
    public const MAX_PIXELS = 25000000;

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
     * Validate image dimensions against decompression bomb thresholds before decoding.
     */
    public function isWithinSafeDimensions(string $filePath, int $maxPixels = self::MAX_PIXELS): bool
    {
        if ($maxPixels <= 0 || !is_file($filePath)) {
            return false;
        }
        $info = @getimagesize($filePath);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return false;
        }
        return ((int) $info[0] * (int) $info[1]) <= $maxPixels;
    }

    /**
     * Store an uploaded image, converting JPEG/PNG inputs to WebP when supported.
     * Guards against decompression bombs and optionally generates a thumbnail.
     *
     * @param  UploadedFile  $file
     * @param  string        $targetDir      Absolute directory path to store the output file
     * @param  string        $baseName       Filename without extension
     * @param  int           $quality        WebP quality (1-100)
     * @param  int           $maxWidth       Optional max pixel width to prevent oversized uploads
     * @param  int|null      $thumbnailWidth Optional thumbnail width (e.g. 400) to generate alongside
     * @return array{filename: string, path: string, format: string, converted: bool, thumbnail?: string}
     */
    public function storeOptimized(
        UploadedFile $file,
        string $targetDir,
        string $baseName,
        int $quality = 82,
        int $maxWidth = 1920,
        ?int $thumbnailWidth = null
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

        $realPath = (string) $file->getRealPath();
        $safeDims = $convertible && $this->isWithinSafeDimensions($realPath);

        if ($convertible && !$safeDims) {
            Log::warning('Image skipped WebP conversion due to unsafe/oversized dimensions', [
                'file' => $safeBase,
            ]);
        }

        if ($safeDims && $this->supportsWebp()) {
            try {
                $raw = @file_get_contents($realPath);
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

                        $thumbName = null;
                        if ($ok && $thumbnailWidth !== null && $thumbnailWidth > 0 && imagesx($canvas) > $thumbnailWidth && imagesy($canvas) > 0) {
                            $tW = $thumbnailWidth;
                            $tH = (int) round((imagesy($canvas) / imagesx($canvas)) * $thumbnailWidth);
                            $thumb = imagecreatetruecolor($tW, $tH);
                            imagealphablending($thumb, false);
                            imagesavealpha($thumb, true);
                            imagecopyresampled($thumb, $canvas, 0, 0, 0, 0, $tW, $tH, imagesx($canvas), imagesy($canvas));
                            $candidateThumb = $safeBase . '_thumb.webp';
                            $thumbPath = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $candidateThumb;
                            if (@imagewebp($thumb, $thumbPath, $quality) && is_file($thumbPath) && filesize($thumbPath) > 0) {
                                $thumbName = $candidateThumb;
                            }
                            imagedestroy($thumb);
                        }

                        imagedestroy($canvas);

                        if ($ok && is_file($destPath) && filesize($destPath) > 0) {
                            $result = [
                                'filename' => $filename,
                                'path' => $destPath,
                                'format' => 'webp',
                                'converted' => true,
                            ];
                            if ($thumbName !== null) {
                                $result['thumbnail'] = $thumbName;
                            }
                            return $result;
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
