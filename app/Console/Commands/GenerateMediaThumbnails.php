<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Support\ImageUploadService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:generate-thumbnails {--only=events : Batasi pemrosesan pada poster event}')]
#[Description('Buat thumbnail 400px dan 800px untuk poster WebP yang sudah tersimpan')]
class GenerateMediaThumbnails extends Command
{
    public function handle(ImageUploadService $images): int
    {
        $processed = 0;
        $seen = [];

        Event::query()
            ->whereNotNull('poster_path')
            ->where('poster_path', 'like', '%.webp')
            ->orderBy('id')
            ->cursor()
            ->each(function (Event $event) use (&$processed, &$seen, $images): void {
                $path = $event->poster_path;

                if ($path === null || isset($seen[$path])) {
                    return;
                }

                $seen[$path] = true;
                $images->ensurePosterVariants($path);
                $processed++;
            });

        $this->info("Thumbnail selesai diproses untuk {$processed} poster.");

        return self::SUCCESS;
    }
}
