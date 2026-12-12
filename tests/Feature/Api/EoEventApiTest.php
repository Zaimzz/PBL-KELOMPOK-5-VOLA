<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('guest gets 401 and token without events:write gets 403 on eo events api', function (): void {
    $this->getJson('/api/v1/eo/events')->assertUnauthorized();

    $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);
    Sanctum::actingAs($volunteer, ['events:read']);

    $this->getJson('/api/v1/eo/events')->assertForbidden();
});

test('eo can perform full CRUD including partial PATCH and soft DELETE via apiResource', function (): void {
    $eoUser = User::factory()->create(['role' => UserRole::Eo]);
    $organizer = OrganizerProfile::factory()->create(['user_id' => $eoUser->id]);
    $category = EventCategory::factory()->create();

    Sanctum::actingAs($eoUser, ['events:read', 'events:write']);

    // POST -> 201 Created
    $created = $this->postJson('/api/v1/eo/events', [
        'title' => 'VOLA Hackathon 2026',
        'category_id' => $category->id,
        'city' => 'Malang',
        'description' => 'Event hackathon mahasiswa.',
    ])->assertCreated()
        ->assertHeader('Location')
        ->assertJsonPath('data.title', 'VOLA Hackathon 2026')
        ->assertJsonPath('data.status', EventStatus::Draft->value);

    $eventId = $created->json('data.id');

    // GET index -> 200
    $this->getJson('/api/v1/eo/events')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // PATCH partial update (without sending category_id) -> 200
    $this->patchJson("/api/v1/eo/events/{$eventId}", [
        'title' => 'VOLA Hackathon 2026 Updated',
    ])->assertOk()
        ->assertJsonPath('data.title', 'VOLA Hackathon 2026 Updated')
        ->assertJsonPath('data.city', 'Malang');

    // PUT full update without required category_id -> 422
    $this->putJson("/api/v1/eo/events/{$eventId}", [
        'title' => 'Missing Category',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('category_id');

    // DELETE -> 204 No Content
    $this->deleteJson("/api/v1/eo/events/{$eventId}")
        ->assertNoContent();

    expect(Event::find($eventId))->toBeNull();
    expect(Event::withTrashed()->find($eventId))->not->toBeNull();
    expect($organizer->events()->count())->toBe(0);
});

test('eo cannot view, update, or delete another eo event (EventPolicy 403)', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Eo]);
    $ownerOrg = OrganizerProfile::factory()->create(['user_id' => $owner->id]);

    $intruder = User::factory()->create(['role' => UserRole::Eo]);
    OrganizerProfile::factory()->create(['user_id' => $intruder->id]);

    $event = Event::factory()->create([
        'organizer_id' => $ownerOrg->id,
        'status' => EventStatus::Draft,
    ]);

    Sanctum::actingAs($intruder, ['events:read', 'events:write']);

    $this->getJson("/api/v1/eo/events/{$event->id}")->assertForbidden();
    $this->patchJson("/api/v1/eo/events/{$event->id}", ['title' => 'Hacked'])->assertForbidden();
    $this->deleteJson("/api/v1/eo/events/{$event->id}")->assertForbidden();
});

test('eo cannot update or delete an active event via api (EventPolicy 403)', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Eo]);
    $ownerOrg = OrganizerProfile::factory()->create(['user_id' => $owner->id]);

    $activeEvent = Event::factory()->create([
        'organizer_id' => $ownerOrg->id,
        'status' => EventStatus::Active,
        'published_at' => now(),
    ]);

    Sanctum::actingAs($owner, ['events:read', 'events:write']);

    $this->patchJson("/api/v1/eo/events/{$activeEvent->id}", ['title' => 'Illegal Edit'])
        ->assertForbidden();

    $this->deleteJson("/api/v1/eo/events/{$activeEvent->id}")
        ->assertForbidden();
});
