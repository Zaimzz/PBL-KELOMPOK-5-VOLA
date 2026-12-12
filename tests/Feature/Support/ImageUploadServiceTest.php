<?php

use App\Support\ImageUploadService;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('stores a poster as WebP with 400px and 800px variants', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('poster.png', 1600, 900);

    $path = app(ImageUploadService::class)->storePoster($file);

    $filename = pathinfo($path, PATHINFO_FILENAME);
    $mainDimensions = getimagesizefromstring(Storage::disk('public')->get($path));
    $thumbnailDimensions = getimagesizefromstring(Storage::disk('public')->get("posters/{$filename}-400.webp"));

    expect($path)->toEndWith('.webp');
    expect($mainDimensions[0])->toBe(1200)
        ->and($mainDimensions[1])->toBe(675);
    expect($thumbnailDimensions[0])->toBe(400)
        ->and($thumbnailDimensions[1])->toBe(225);
    Storage::disk('public')->assertExists("posters/{$filename}-800.webp");
});

it('does not upscale a small poster', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('small.png', 300, 200);

    $path = app(ImageUploadService::class)->storePoster($file);

    $dimensions = getimagesizefromstring(Storage::disk('public')->get($path));

    expect($dimensions[0])->toBe(300)
        ->and($dimensions[1])->toBe(200);
});

it('preserves transparency when converting a PNG to WebP', function () {
    Storage::fake('public');
    $image = imagecreatetruecolor(4, 4);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    imagepng($image);
    $binary = ob_get_clean();
    imagedestroy($image);
    $file = UploadedFile::fake()->createWithContent('transparent.png', $binary);

    $path = app(ImageUploadService::class)->store($file, 'profiles', 640);

    $webp = imagecreatefromstring(Storage::disk('public')->get($path));
    $color = imagecolorat($webp, 0, 0);
    imagedestroy($webp);

    expect(($color >> 24) & 0x7F)->toBe(127);
});

it('keeps PDF uploads as PDF files', function () {
    Storage::fake('public');
    $contents = '%PDF-1.4 test document';
    $file = UploadedFile::fake()->createWithContent('document.pdf', $contents);

    $path = app(ImageUploadService::class)->store($file, 'documents');

    expect($path)->toEndWith('.pdf');
    Storage::disk('public')->assertExists($path);
    expect(Storage::disk('public')->get($path))->toBe($contents);
});

it('falls back to the original file when an image cannot be decoded', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->create('broken.png', 10, 'image/png');

    $path = app(ImageUploadService::class)->store($file, 'evidence');

    expect($path)->toEndWith('.png');
    Storage::disk('public')->assertExists($path);
});

it('strict image storage refuses undecodable images instead of storing an unconverted original', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->create('broken.png', 10, 'image/png');

    expect(fn () => app(ImageUploadService::class)->storeImage($file, 'news'))->toThrow(RuntimeException::class);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('creates missing poster variants for an existing WebP file', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('poster.jpg', 1200, 800);
    $path = app(ImageUploadService::class)->storePoster($file);
    $filename = pathinfo($path, PATHINFO_FILENAME);
    Storage::disk('public')->delete("posters/{$filename}-400.webp");

    app(ImageUploadService::class)->ensurePosterVariants($path);

    Storage::disk('public')->assertExists("posters/{$filename}-400.webp");
    Storage::disk('public')->assertExists("posters/{$filename}-800.webp");
});

it('deletes a poster together with its responsive variants', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('poster.png', 1200, 800);
    $path = app(ImageUploadService::class)->storePoster($file);
    $filename = pathinfo($path, PATHINFO_FILENAME);

    MediaStorage::deletePoster($path);

    Storage::disk('public')->assertMissing($path);
    Storage::disk('public')->assertMissing("posters/{$filename}-400.webp");
    Storage::disk('public')->assertMissing("posters/{$filename}-800.webp");
});
