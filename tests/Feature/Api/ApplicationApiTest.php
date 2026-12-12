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

test('volunteer can list own applications with status filter and empty state when profile missing', function (): void {
    $userWithoutProfile = User::factory()->create(['role' => UserRole::Volunteer]);
    Sanctum::actingAs($userWithoutProfile, ['applications:read']);

    $this->getJson('/api/v1/applications?per_page=10')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.per_page', 10);

    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);

    $otherProfile = VolunteerProfile::factory()->create();

    $pendingApp = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'status' => ApplicationStatus::Pending,
    ]);
    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    Application::factory()->create([
        'volunteer_profile_id' => $otherProfile->id,
        'status' => ApplicationStatus::Pending,
    ]);

    Sanctum::actingAs($user, ['applications:read']);

    $this->getJson('/api/v1/applications?status=pending&per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pendingApp->id)
        ->assertJsonStructure(['data', 'links', 'meta']);
});

test('volunteer can view own application detail', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Volunteer]);
    $ownerProfile = VolunteerProfile::factory()->create(['user_id' => $owner->id]);

    $application = Application::factory()->create([
        'volunteer_profile_id' => $ownerProfile->id,
        'status' => ApplicationStatus::Pending,
    ]);

    Sanctum::actingAs($owner, ['applications:read']);

    $this->getJson("/api/v1/applications/{$application->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $application->id)
        ->assertJsonPath('data.status', ApplicationStatus::Pending->value);
});

test('submitting application rejects missing profile, inactive event, expired deadline, and full quota with 422', function (): void {
    $validMotivation = 'Saya memiliki pengalaman kepanitiaan dan siap berkontribusi penuh.';

    // 1. Volunteer without profile -> 422
    $activeEvent = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now(),
        'registration_deadline' => now()->addDays(5),
    ]);
    $openPosition = EventPosition::factory()->create([
        'event_id' => $activeEvent->id,
        'quota' => 5,
    ]);

    $noProfileUser = User::factory()->create(['role' => UserRole::Volunteer]);
    Sanctum::actingAs($noProfileUser, ['applications:write']);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => $openPosition->id,
            'motivation' => $validMotivation,
        ])->assertUnprocessable()
        ->assertJsonPath('message', 'Anda harus melengkapi profil volunteer terlebih dahulu.');

    // Setup volunteer with profile for remaining checks
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    VolunteerProfile::factory()->create(['user_id' => $user->id]);
    Sanctum::actingAs($user, ['applications:write']);

    // 2. Inactive (draft) event -> 422
    $draftEvent = Event::factory()->create([
        'status' => EventStatus::Draft,
        'published_at' => null,
        'registration_deadline' => now()->addDays(5),
    ]);
    $draftPosition = EventPosition::factory()->create([
        'event_id' => $draftEvent->id,
        'quota' => 5,
    ]);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => $draftPosition->id,
            'motivation' => $validMotivation,
        ])->assertUnprocessable()
        ->assertJsonPath('message', 'Event ini sedang tidak menerima pendaftaran.');

    // 3. Expired registration deadline -> 422
    $expiredEvent = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now()->subDays(10),
        'registration_deadline' => now()->subDay(),
    ]);
    $expiredPosition = EventPosition::factory()->create([
        'event_id' => $expiredEvent->id,
        'quota' => 5,
    ]);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => $expiredPosition->id,
            'motivation' => $validMotivation,
        ])->assertUnprocessable()
        ->assertJsonPath('message', 'Batas pendaftaran event ini sudah lewat.');

    // 4. Full quota -> 422
    $fullPosition = EventPosition::factory()->create([
        'event_id' => $activeEvent->id,
        'quota' => 1,
    ]);
    Application::factory()->create([
        'position_id' => $fullPosition->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => $fullPosition->id,
            'motivation' => $validMotivation,
        ])->assertUnprocessable()
        ->assertJsonPath('message', 'Kuota untuk posisi ini sudah terpenuhi.');
});

test('submitting duplicate application for the same position returns 409 conflict', function (): void {
    $user = User::factory()->create(['role' => UserRole::Volunteer]);
    $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);

    $event = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now(),
        'registration_deadline' => now()->addDays(5),
    ]);
    $position = EventPosition::factory()->create([
        'event_id' => $event->id,
        'quota' => 5,
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    Sanctum::actingAs($user, ['applications:write']);

    $this->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
        ->postJson('/api/v1/applications', [
            'position_id' => $position->id,
            'motivation' => 'Mencoba melamar ulang posisi yang sama dengan idempotency key berbeda.',
        ])->assertStatus(409)
        ->assertJsonPath('message', 'Anda sudah melamar untuk posisi ini.');
});
