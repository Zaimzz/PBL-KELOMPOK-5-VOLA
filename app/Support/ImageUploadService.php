<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ImageUploadService
{
    private const CACHE_CONTROL = 'public, max-age=31536000, immutable';

    private const WEBP_QUALITY = 80;

    private const POSTER_WIDTHS = [400, 800];

    private const MAX_PIXELS = 40_000_000;

    public function storeImage(UploadedFile $file, string $directory, ?int $maxWidth = 2400): string
    {
        if (! $this->isSupportedImage($file)) {
            throw new RuntimeException('Berkas harus berupa gambar JPG, PNG, WebP, atau AVIF.');
        }

        $webp = $this->convertToWebp($file->get(), $maxWidth);
        $path = $this->joinPath($directory, pathinfo($file->hashName(), PATHINFO_FILENAME).'.webp');
        $this->putWebp($path, $webp);

        return $path;
    }

    /**
     * Simpan gambar sebagai WebP atau simpan dokumen non-gambar tanpa perubahan.
     */
    public function store(UploadedFile $file, string $directory, ?int $maxWidth = 2400): string
    {
        if (! $this->isSupportedImage($file)) {
            return $file->store($directory, 'public');
        }

        $binary = $file->get();
        $filename = pathinfo($file->hashName(), PATHINFO_FILENAME).'.webp';
        $path = $this->joinPath($directory, $filename);

        try {
            $webp = $this->convertToWebp($binary, $maxWidth);
        } catch (\Throwable $exception) {
            Log::warning('Konversi gambar ke WebP gagal; berkas asli disimpan.', [
                'directory' => $directory,
                'error' => $exception->getMessage(),
            ]);

            return $file->store($directory, 'public');
        }

        $this->putWebp($path, $webp);

        return $path;
    }

    /**
     * Simpan poster beserta varian responsif 400px dan 800px.
     */
    public function storePoster(UploadedFile $file): string
    {
        if (! $this->isSupportedImage($file)) {
            throw new RuntimeException('Poster harus berupa gambar yang didukung.');
        }

        $binary = $file->get();
        $filename = pathinfo($file->hashName(), PATHINFO_FILENAME).'.webp';
        $path = $this->joinPath('posters', $filename);

        try {
            $webp = $this->convertToWebp($binary, 1200);
        } catch (\Throwable $exception) {
            Log::warning('Konversi poster ke WebP gagal; berkas asli disimpan.', [
                'error' => $exception->getMessage(),
            ]);

            return $file->store('posters', 'public');
        }

        $this->putWebp($path, $webp);
        $this->writePosterVariants($path, $binary);

        return $path;
    }

    /**
     * Buat thumbnail yang belum tersedia untuk poster WebP lama.
     */
    public function ensurePosterVariants(string $path): void
    {
        $variantPaths = $this->posterVariantPaths($path);

        if ($variantPaths === []) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->missing($path)) {
            return;
        }

        $missingPaths = array_filter(
            $variantPaths,
            fn (string $variantPath): bool => $disk->missing($variantPath),
        );

        if ($missingPaths === []) {
            return;
        }

        try {
            $this->writePosterVariants($path, $disk->get($path));
        } catch (\Throwable $exception) {
            Log::warning('Gagal membuat thumbnail poster.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function isSupportedImage(UploadedFile $file): bool
    {
        return in_array($file->getMimeType(), [
            'image/avif',
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true);
    }

    private function convertToWebp(string $binary, ?int $maxWidth): string
    {
        $dimensions = @getimagesizefromstring($binary);

        if ($dimensions === false) {
            throw new RuntimeException('Gambar tidak dapat dibaca.');
        }

        if (($dimensions[0] * $dimensions[1]) > self::MAX_PIXELS) {
            throw new RuntimeException('Dimensi gambar terlalu besar untuk diproses.');
        }

        $image = @imagecreatefromstring($binary);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('GD tidak dapat mendekode gambar.');
        }

        try {
            imagepalettetotruecolor($image);

            if ($maxWidth !== null && imagesx($image) > $maxWidth) {
                $height = max(1, (int) round(imagesy($image) * $maxWidth / imagesx($image)));
                $resized = imagescale($image, $maxWidth, $height, IMG_BICUBIC_FIXED);

                if (! $resized instanceof GdImage) {
                    throw new RuntimeException('Gambar tidak dapat diubah ukurannya.');
                }

                imagedestroy($image);
                $image = $resized;
            }

            imagealphablending($image, false);
            imagesavealpha($image, true);

            ob_start();

            if (! imagewebp($image, null, self::WEBP_QUALITY)) {
                ob_end_clean();

                throw new RuntimeException('GD tidak dapat menulis gambar WebP.');
            }

            $webp = ob_get_clean();

            if (! is_string($webp) || $webp === '') {
                throw new RuntimeException('Hasil konversi WebP kosong.');
            }

            return $webp;
        } finally {
            if ($image instanceof GdImage) {
                imagedestroy($image);
            }
        }
    }

    private function writePosterVariants(string $path, string $binary): void
    {
        foreach (self::POSTER_WIDTHS as $width) {
            $variantPath = MediaStorage::posterVariantPath($path, $width);

            if ($variantPath === null) {
                continue;
            }

            try {
                $webp = $this->convertToWebp($binary, $width);
                $this->putWebp($variantPath, $webp);
            } catch (\Throwable $exception) {
                Log::warning('Gagal membuat varian thumbnail poster.', [
                    'path' => $path,
                    'width' => $width,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function posterVariantPaths(string $path): array
    {
        $paths = [];

        foreach (self::POSTER_WIDTHS as $width) {
            $variantPath = MediaStorage::posterVariantPath($path, $width);

            if ($variantPath !== null) {
                $paths[$width] = $variantPath;
            }
        }

        return $paths;
    }

    private function putWebp(string $path, string $contents): void
    {
        $stored = Storage::disk('public')->put($path, $contents, [
            'visibility' => 'public',
            'mimetype' => 'image/webp',
            'CacheControl' => self::CACHE_CONTROL,
        ]);

        if (! $stored) {
            throw new RuntimeException('Berkas WebP gagal disimpan.');
        }
    }

    private function joinPath(string $directory, string $filename): string
    {
        return trim($directory, '/').'/'.$filename;
    }
}
