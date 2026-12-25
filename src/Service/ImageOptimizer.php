<?php

namespace App\Service;

class ImageOptimizer
{
    /**
     * Convierte y redimensiona una imagen (JPG/PNG/WebP) a WebP optimizado usando PHP GD.
     * Devuelve el nombre del archivo resultante dentro de $destDir.
     */
    public function convertToWebp(string $sourcePath, string $destDir, string $baseName, int $maxWidth = 1600, int $quality = 82): string
    {
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName) ?: 'imagen';
        $info = @getimagesize($sourcePath);

        if ($info === false || !\function_exists('imagewebp')) {
            $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg');
            $filename = $safeBase . '.' . $ext;
            copy($sourcePath, rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename);

            return $filename;
        }

        $mime = $info['mime'] ?? '';
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if ($image === false) {
            $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg');
            $filename = $safeBase . '.' . $ext;
            copy($sourcePath, rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename);

            return $filename;
        }

        // Corregir orientación EXIF en fotos tomadas con celular (JPEG)
        if ($mime === 'image/jpeg' && \function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $image = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $maxWidth && $width > 0) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($height * $maxWidth) / $width);
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }

        $filename = $safeBase . '.webp';
        $destPath = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        imagewebp($image, $destPath, $quality);
        imagedestroy($image);

        return $filename;
    }

    /**
     * Optimiza en sitio un archivo recién subido por EasyAdmin convirtiéndolo a WebP y eliminando el original si cambió de extensión.
     */
    public function optimizeInPlace(string $directory, ?string $currentFilename, int $maxWidth = 1600): ?string
    {
        if ($currentFilename === null || trim($currentFilename) === '') {
            return $currentFilename;
        }

        $fullPath = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . ltrim($currentFilename, '/\\');
        if (!is_file($fullPath)) {
            return $currentFilename;
        }

        $ext = strtolower(pathinfo($currentFilename, PATHINFO_EXTENSION));
        if ($ext === 'svg') {
            return $currentFilename;
        }

        $baseName = pathinfo($currentFilename, PATHINFO_FILENAME);
        $newFilename = $this->convertToWebp($fullPath, $directory, $baseName, $maxWidth);

        if ($newFilename !== $currentFilename && is_file($fullPath)) {
            @unlink($fullPath);
        }

        return $newFilename;
    }
}
