<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('guest cannot access applications endpoints and gets 401', function (): void {
    $this->getJson('/api/v1/applications')->assertUnauthorized();
    $this->postJson('/api/v1/applications', [])->assertUnauthorized();
});

test('token without applications:write ability gets 403 when submitting application', function (): void {
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    VolunteerProfile::factory()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user, ['events:read']);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => 1,
            'motivation' => 'Saya sangat tertarik berkontribusi pada acara ini.',
        ])->assertForbidden();
});

test('submitting application without Idempotency-Key header returns 400', function (): void {
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    VolunteerProfile::factory()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user, ['applications:write']);

    $this->postJson('/api/v1/applications', [
        'position_id' => 1,
        'motivation' => 'Saya sangat tertarik berkontribusi pada acara ini.',
    ])->assertStatus(400)
        ->assertJsonPath('message', 'Header Idempotency-Key wajib diisi.');
});

test('volunteer can submit application and idempotency key replays response without duplicate row', function (): void {
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);

    $event = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now(),
        'registration_deadline' => now()->addDays(7),
    ]);
    $position = EventPosition::factory()->create([
        'event_id' => $event->id,
        'quota' => 5,
    ]);

    Sanctum::actingAs($user, ['applications:read', 'applications:write']);

    $key = (string) Str::uuid();
    $payload = [
        'position_id' => $position->id,
        'motivation' => 'Saya memiliki pengalaman kepanitiaan dan siap membantu event ini.',
        'experience' => 'Panitia kampus 2025',
    ];

    // First request -> 201 Created
    $first = $this->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/applications', $payload)
        ->assertCreated()
        ->assertHeader('Location')
        ->assertJsonPath('data.status', ApplicationStatus::Pending->value);

    // Retry with SAME key and SAME payload -> 201 Replayed, no duplicate in DB
    $second = $this->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/applications', $payload)
        ->assertCreated()
        ->assertHeader('Idempotent-Replayed', 'true')
        ->assertJsonPath('data.id', $first->json('data.id'));

    expect($profile->applications()->count())->toBe(1);

    // Reusing SAME key with DIFFERENT payload -> 422
    $this->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/applications', [
            ...$payload,
            'motivation' => 'Payload berbeda menggunakan idempotency key yang sama.',
        ])->assertUnprocessable();
});

test('failed validation frees idempotency key so client can fix and retry', function (): void {
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    VolunteerProfile::factory()->create(['user_id' => $user->id]);

    $event = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now(),
        'registration_deadline' => now()->addDays(5),
    ]);
    $position = EventPosition::factory()->create(['event_id' => $event->id, 'quota' => 5]);

    Sanctum::actingAs($user, ['applications:write']);

    $key = (string) Str::uuid();

    // Short motivation -> 422
    $this->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/applications', [
            'position_id' => $position->id,
            'motivation' => 'Terlalu singkat',
        ])->assertUnprocessable()
        ->assertJsonValidationErrors('motivation');

    // Retry with same key after fixing input -> succeeds with 201
    $this->withHeaders(['Idempotency-Key' => $key])
        ->postJson('/api/v1/applications', [
            'position_id' => $position->id,
            'motivation' => 'Sekarang motivasi sudah cukup panjang dan valid untuk dikirim.',
        ])->assertCreated();
});

test('volunteer cannot view another volunteer application (IDOR protection)', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Volunteer]);
    $ownerProfile = VolunteerProfile::factory()->create(['user_id' => $owner->id]);

    $other = User::factory()->create(['role' => UserRole::Volunteer]);
    VolunteerProfile::factory()->create(['user_id' => $other->id]);

    $application = Application::factory()->create([
        'volunteer_profile_id' => $ownerProfile->id,
    ]);

    Sanctum::actingAs($other, ['applications:read']);

    $this->getJson("/api/v1/applications/{$application->id}")
        ->assertForbidden();
});
