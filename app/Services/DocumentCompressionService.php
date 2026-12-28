<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentCompressionService
{
    /**
     * Simpan file ke private storage dengan auto-kompresi gambar PHP GD
     * apabila ukuran gambar masih di atas ambang batas (450 KB).
     *
     * @return array{path: string, original_name: string, mime_type: string, file_size: int}
     */
    public function storeCompressed(UploadedFile $file, string $directory, string $disk = 'local'): array
    {
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType() ?: 'application/octet-stream';
        $originalSize = (int) $file->getSize();

        if ($this->shouldCompressImage($mimeType, $originalSize)) {
            $compressed = $this->compressImageWithGd($file->getRealPath(), $mimeType);
            if ($compressed !== null && strlen($compressed) < $originalSize) {
                $baseName = pathinfo($originalName, PATHINFO_FILENAME);
                $safeName = Str::uuid()->toString() . '.jpg';
                $relativePath = trim($directory, '/') . '/' . $safeName;
                Storage::disk($disk)->put($relativePath, $compressed);

                return [
                    'path' => $relativePath,
                    'original_name' => $baseName . '.jpg',
                    'mime_type' => 'image/jpeg',
                    'file_size' => strlen($compressed),
                ];
            }
        }

        $storedPath = $file->store($directory, $disk);

        return [
            'path' => $storedPath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $originalSize,
        ];
    }

    private function shouldCompressImage(string $mimeType, int $size): bool
    {
        if (!extension_loaded('gd') || $size <= 450 * 1024) {
            return false;
        }

        return in_array(strtolower($mimeType), ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true);
    }

    private function compressImageWithGd(string $sourcePath, string $mimeType): ?string
    {
        $mime = strtolower($mimeType);
        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (!$source) {
            return null;
        }

        $origW = imagesx($source);
        $origH = imagesy($source);
        $maxDim = 1600;

        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / $origW, $maxDim / $origH);
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
        } else {
            $newW = $origW;
            $newH = $origH;
        }

        $canvas = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        imagejpeg($canvas, null, 78);
        $binary = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        return is_string($binary) && $binary !== '' ? $binary : null;
    }
}
