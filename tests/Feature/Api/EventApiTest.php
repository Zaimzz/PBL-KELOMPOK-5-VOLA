<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public events endpoint lists only active published events with pagination and filters', function (): void {
    $catMusic = EventCategory::factory()->create(['name' => 'Musik', 'slug' => 'musik']);
    $catTech = EventCategory::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $organizer = OrganizerProfile::factory()->create();

    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $catMusic->id,
        'title' => 'Konser Malang Fest',
        'city' => 'Malang',
        'status' => EventStatus::Active,
        'published_at' => now()->subDay(),
    ]);

    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $catTech->id,
        'title' => 'Tech Summit Surabaya',
        'city' => 'Surabaya',
        'status' => EventStatus::Active,
        'published_at' => now(),
    ]);

    // Draft event must not appear
    Event::factory()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $catMusic->id,
        'title' => 'Hidden Draft Event',
        'status' => EventStatus::Draft,
        'published_at' => null,
    ]);

    $this->getJson('/api/v1/events?category=musik&city=Malang&per_page=10&sort=title')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Konser Malang Fest')
        ->assertJsonStructure(['data', 'links', 'meta']);
});

test('public events endpoint rejects invalid sort column or excessive per_page with 422', function (): void {
    $this->getJson('/api/v1/events?sort=password')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');

    $this->getJson('/api/v1/events?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

test('public event detail returns 200 with etag and 304 when if-none-match matches', function (): void {
    $event = Event::factory()->create([
        'status' => EventStatus::Active,
        'published_at' => now(),
    ]);
    EventPosition::factory()->create(['event_id' => $event->id, 'name' => 'LO Stage']);

    $first = $this->getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonPath('data.positions.0.name', 'LO Stage');

    $etag = $first->headers->get('ETag');
    expect($etag)->not->toBeNull();

    $this->withHeaders(['If-None-Match' => $etag])
        ->getJson("/api/v1/events/{$event->id}")
        ->assertStatus(304);
});

test('public event detail returns 404 json for draft event', function (): void {
    $draft = Event::factory()->create([
        'status' => EventStatus::Draft,
        'published_at' => null,
    ]);

    $this->getJson("/api/v1/events/{$draft->id}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource tidak ditemukan.');
});
