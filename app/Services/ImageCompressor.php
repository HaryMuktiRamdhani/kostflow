<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImageCompressor
{
    private const SUPPORTED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const SUPPORTED_MIMES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

    /**
     * Compress and store an uploaded image as WebP. Non-image files (e.g. PDF)
     * or unsupported/failed decodes fall back safely to standard storage.
     */
    public function compressAndStore(
        UploadedFile $file,
        string $directory,
        string $disk = 'local',
        int $maxWidth = 1280,
        int $quality = 78,
    ): string {
        $extension = Str::lower($file->getClientOriginalExtension());
        $mime = Str::lower((string) $file->getMimeType());

        $isImage = in_array($extension, self::SUPPORTED_EXTENSIONS, true)
            || in_array($mime, self::SUPPORTED_MIMES, true);

        if (! $isImage) {
            return $file->store($directory, $disk);
        }

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            Log::warning('ImageCompressor fallback: GD/WebP not available, storing original file.', [
                'directory' => $directory,
                'disk' => $disk,
                'extension' => $extension,
            ]);

            return $file->store($directory, $disk);
        }

        $sourcePath = $file->getRealPath();
        if (! $sourcePath || ! is_file($sourcePath)) {
            return $file->store($directory, $disk);
        }

        $source = null;
        $target = null;

        try {
            $source = $this->createImageResource($sourcePath, $mime, $extension);
            if (! $source) {
                Log::warning('ImageCompressor fallback: unable to decode image, storing original file.', [
                    'directory' => $directory,
                    'mime' => $mime,
                    'extension' => $extension,
                ]);

                return $file->store($directory, $disk);
            }

            $source = $this->applyExifOrientation($source, $sourcePath, $mime, $extension);

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            if ($origWidth <= 0 || $origHeight <= 0) {
                imagedestroy($source);

                return $file->store($directory, $disk);
            }

            if ($origWidth > $maxWidth) {
                $newWidth = $maxWidth;
                $newHeight = max(1, (int) round(($origHeight * $maxWidth) / $origWidth));
            } else {
                $newWidth = $origWidth;
                $newHeight = $origHeight;
            }

            $target = imagecreatetruecolor($newWidth, $newHeight);
            if (! $target) {
                imagedestroy($source);

                return $file->store($directory, $disk);
            }

            // Preserve transparency for PNG/WebP
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefilledrectangle($target, 0, 0, $newWidth, $newHeight, $transparent);

            imagecopyresampled(
                $target,
                $source,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $origWidth,
                $origHeight,
            );

            $quality = max(1, min(100, $quality));

            ob_start();
            $encoded = imagewebp($target, null, $quality);
            $webpBinary = ob_get_clean();

            imagedestroy($source);
            $source = null;
            imagedestroy($target);
            $target = null;

            if (! $encoded || $webpBinary === false || $webpBinary === '') {
                Log::warning('ImageCompressor fallback: imagewebp encoding failed, storing original file.', [
                    'directory' => $directory,
                ]);

                return $file->store($directory, $disk);
            }

            $cleanDir = trim($directory, '/');
            $filename = Str::uuid()->toString().'.webp';
            $path = $cleanDir !== '' ? "{$cleanDir}/{$filename}" : $filename;

            $stored = Storage::disk($disk)->put($path, $webpBinary);
            if (! $stored) {
                Log::warning('ImageCompressor fallback: failed writing WebP to disk, storing original file.', [
                    'disk' => $disk,
                    'path' => $path,
                ]);

                return $file->store($directory, $disk);
            }

            return $path;
        } catch (Throwable $e) {
            if ($source) {
                imagedestroy($source);
            }
            if ($target) {
                imagedestroy($target);
            }

            Log::warning('ImageCompressor fallback: exception during compression.', [
                'directory' => $directory,
                'message' => $e->getMessage(),
            ]);

            return $file->store($directory, $disk);
        }
    }

    /**
     * Preset for user profile avatars.
     */
    public function storeAvatar(UploadedFile $file): string
    {
        return $this->compressAndStore($file, 'avatars', 'local', 400, 80);
    }

    /**
     * Preset for payment transfer proofs (supports PDF fallback).
     */
    public function storeProof(UploadedFile $file, ?string $directory = null): string
    {
        return $this->compressAndStore($file, $directory ?: 'payment-proofs', 'local', 1280, 78);
    }

    /**
     * Preset for public room photos.
     */
    public function storeRoomPhoto(UploadedFile $file): string
    {
        return $this->compressAndStore($file, 'rooms', 'public', 1280, 76);
    }

    private function createImageResource(string $path, string $mime, string $extension): ?\GdImage
    {
        $resource = match (true) {
            $mime === 'image/jpeg' || $mime === 'image/jpg' || in_array($extension, ['jpg', 'jpeg'], true) => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false,
            $mime === 'image/png' || $extension === 'png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            $mime === 'image/webp' || $extension === 'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        return $resource instanceof \GdImage ? $resource : null;
    }

    private function applyExifOrientation(\GdImage $image, string $path, string $mime, string $extension): \GdImage
    {
        $isJpeg = $mime === 'image/jpeg' || $mime === 'image/jpg' || in_array($extension, ['jpg', 'jpeg'], true);
        if (! $isJpeg || ! function_exists('exif_read_data') || ! function_exists('imagerotate')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
