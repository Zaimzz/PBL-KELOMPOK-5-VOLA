<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ConvertMediaToWebp extends Command
{
    protected $signature = 'media:convert-webp
        {--dry-run : Tampilkan rencana tanpa menulis}
        {--only= : events, users, profiles, reports}
        {--limit=0 : Batasi jumlah baris per model}
        {--quality=78 : Kualitas WebP 0-100}
        {--max-width=1200 : Lebar maksimum poster/bukti}
        {--avatar-size=400 : Ukuran maksimum avatar/foto profil}';

    protected $description = 'Konversi media lama ke WebP dan perbarui path di database';

    public function handle(): int
    {
        ini_set('memory_limit', '512M');

        $targets = [
            'events' => [Event::class, 'poster_path', (int) $this->option('max-width')],
            'users' => [User::class, 'avatar_path', (int) $this->option('avatar-size')],
            'profiles' => [VolunteerProfile::class, 'photo_path', (int) $this->option('avatar-size')],
            'reports' => [Report::class, 'evidence_path', (int) $this->option('max-width')],
        ];

        foreach ($targets as $key => [$model, $column, $maxWidth]) {
            if ($this->option('only') && $this->option('only') !== $key) {
                continue;
            }

            $this->convert($model, $column, $maxWidth);
        }

        return self::SUCCESS;
    }

    private function convert(string $model, string $column, int $maxWidth): void
    {
        $query = $model::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->where($column, 'not like', 'http://%')
            ->where($column, 'not like', 'https://%')
            ->where($column, 'not like', '%.webp')
            ->orderBy('id');

        if ((int) $this->option('limit') > 0) {
            $query->limit((int) $this->option('limit'));
        }

        $seen = [];
        $missing = [];

        $query->chunkById(50, function ($rows) use ($model, $column, $maxWidth, &$seen, &$missing) {
            foreach ($rows as $row) {
                $storedPath = $row->{$column};
                $path = ltrim(preg_replace('#^/?storage/#', '', $storedPath), '/');
                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                // Hanya gambar raster. PDF dan GIF animasi dilewati.
                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'avif'], true)) {
                    continue;
                }

                // Banyak event bisa memakai poster yang sama. Cukup proses sekali.
                if (isset($seen[$path])) {
                    continue;
                }

                $seen[$path] = true;

                try {
                    $disk = Storage::disk('public');

                    if (! $disk->exists($path)) {
                        $missing[] = $path;

                        continue;
                    }

                    $webp = $this->toWebp($disk->get($path), $maxWidth);

                    if ($webp === null) {
                        $this->warn("Gagal decode: {$path}");

                        continue;
                    }

                    $newPath = preg_replace('/\.[^.]+$/', '', $path).'.webp';

                    if ($this->option('dry-run')) {
                        $this->line("[dry] {$path} -> {$newPath} (".strlen($webp).' B)');

                        continue;
                    }

                    $disk->put($newPath, $webp, [
                        'visibility' => 'public',
                        'mimetype' => 'image/webp',
                        'CacheControl' => 'public, max-age=31536000, immutable',
                    ]);

                    DB::transaction(function () use ($model, $column, $storedPath, $path, $newPath) {
                        $variants = array_unique([
                            $storedPath,
                            $path,
                            '/'.$path,
                            'storage/'.$path,
                            '/storage/'.$path,
                        ]);

                        $model::query()
                            ->whereIn($column, $variants)
                            ->update([$column => $newPath]);
                    });

                    $this->info("OK {$path} -> {$newPath}");
                } catch (Throwable $e) {
                    $this->error("Gagal {$path}: {$e->getMessage()}");
                }
            }
        });

        if ($missing !== []) {
            $this->newLine();
            $this->warn(class_basename($model).': '.count($missing).' file tidak ditemukan (dilewati)');

            foreach ($missing as $path) {
                $this->line("  - {$path}");
            }
        }
    }

    private function toWebp(string $binary, int $maxWidth): ?string
    {
        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        // Jangan upscale.
        if ($width > $maxWidth) {
            $newHeight = (int) round($height * ($maxWidth / $width));
            $resized = imagescale($image, $maxWidth, $newHeight, IMG_BICUBIC);

            if ($resized !== false) {
                imagedestroy($image);
                $image = $resized;
            }
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, (int) $this->option('quality'));
        $webp = ob_get_clean();
        imagedestroy($image);

        return is_string($webp) && $webp !== '' ? $webp : null;
    }
}
