<?php

use App\Enums\VerificationStatus;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('converts a crew profile photo to WebP', function () {
    Storage::fake('public');
    $user = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);
    $photo = UploadedFile::fake()->image('photo.png', 1000, 1000);

    $response = $this->actingAs($user)->put(route('crew.profile.update'), [
        'name' => $user->name,
        'photo' => $photo,
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('crew.profile.show'));
    expect($profile->fresh()->photo_path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($profile->fresh()->photo_path);
});

it('converts image evidence to WebP while preserving PDF evidence', function (string $filename, string $extension) {
    Storage::fake('public');
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $eo = User::factory()->eo()->create();
    $organizer = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->active()->create(['organizer_id' => $organizer->id]);
    $evidence = $extension === 'webp'
        ? UploadedFile::fake()->image($filename, 1200, 800)
        : UploadedFile::fake()->createWithContent($filename, '%PDF-1.4 evidence');

    $response = $this->actingAs($crew)->post(route('crew.reports.store'), [
        'event_id' => $event->id,
        'reason' => 'Lainnya',
        'description' => 'Bukti pendukung untuk memeriksa kejadian yang dilaporkan pada event ini.',
        'evidence' => $evidence,
    ]);

    $response->assertSessionHasNoErrors();
    $report = Report::where('reporter_id', $crew->id)->firstOrFail();
    expect($report->evidence_path)->toEndWith('.'.$extension);
    Storage::disk('public')->assertExists($report->evidence_path);
})->with([
    'image evidence' => ['bukti.png', 'webp'],
    'PDF evidence' => ['bukti.pdf', 'pdf'],
]);

it('converts an editable organizer document image to WebP without changing verification status', function () {
    Storage::fake('public');
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->rejected()->create(['user_id' => $eo->id]);
    $document = UploadedFile::fake()->image('legal.png', 1200, 1600);

    $response = $this->actingAs($eo)->put(route('eo.organization.update'), [
        'organization_name' => $profile->organization_name,
        'organization_type' => $profile->organization_type,
        'description' => $profile->description,
        'city' => $profile->city,
        'pic_name' => $profile->pic_name,
        'pic_phone' => '081234567890',
        'document' => $document,
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('eo.organization'));
    expect($profile->fresh()->document_path)->toEndWith('.webp');
    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::Rejected);
    Storage::disk('public')->assertExists($profile->fresh()->document_path);
});
