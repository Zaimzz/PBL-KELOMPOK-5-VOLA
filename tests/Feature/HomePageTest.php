<?php

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\User;

it('can access the home page with public CTAs, modals, and consistent Crew terminology', function () {
    $event = Event::factory()->active()->create([
        'title' => 'Konser Nusantara Terbuka',
        'registration_deadline' => now()->addDays(5),
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Cari Event Sekarang')
        ->assertSee('Buat Event')
        ->assertDontSee('Buat Event (Untuk Penyelenggara)')
        ->assertSee(route('events.public.index'), false)
        ->assertSee(route('register', ['role' => 'eo']), false)
        ->assertSee('open-public-event-detail')
        ->assertSee('id="berita"', false)
        ->assertSee('Crew Terdaftar')
        ->assertDontSee('Pusat Wawasan Crew Event')
        ->assertSee('Daftar Crew')
        ->assertDontSee('Relawan Terdaftar')
        ->assertDontSee('Daftar Volunteer')
        ->assertSee($event->title);
});

it('lists only active open events on the public catalog and supports search, category, sort, and reset state', function () {
    $musicCategory = EventCategory::factory()->create([
        'name' => 'Festival Musik',
        'slug' => 'festival-musik',
    ]);
    $techCategory = EventCategory::factory()->create([
        'name' => 'Konferensi Teknologi',
        'slug' => 'konferensi-teknologi',
    ]);

    $activeMusicEvent = Event::factory()->active()->create([
        'category_id' => $musicCategory->id,
        'title' => 'Harmoni Jakarta Fest',
        'city' => 'Jakarta Selatan',
        'registration_deadline' => now()->addDays(10),
        'start_date' => now()->addDays(20),
    ]);

    $activeTechEvent = Event::factory()->active()->create([
        'category_id' => $techCategory->id,
        'title' => 'Bandung Dev Summit',
        'city' => 'Bandung',
        'registration_deadline' => now()->addDays(3),
        'start_date' => now()->addDays(8),
    ]);

    $draftEvent = Event::factory()->create([
        'title' => 'Event Draft Tersembunyi',
        'registration_deadline' => now()->addDays(7),
    ]);

    $expiredEvent = Event::factory()->active()->create([
        'title' => 'Event Lewat Tenggat',
        'registration_deadline' => now()->subDays(2),
    ]);

    $this->get(route('events.public.index'))
        ->assertOk()
        ->assertSee($activeMusicEvent->title)
        ->assertSee($activeTechEvent->title)
        ->assertDontSee($draftEvent->title)
        ->assertDontSee($expiredEvent->title)
        ->assertDontSee('data-reset="true"', false);

    $this->get(route('events.public.index', ['search' => 'Harmoni']))
        ->assertOk()
        ->assertSee($activeMusicEvent->title)
        ->assertDontSee($activeTechEvent->title)
        ->assertSee('data-reset="true"', false);

    $this->get(route('events.public.index', ['category' => 'konferensi-teknologi']))
        ->assertOk()
        ->assertSee($activeTechEvent->title)
        ->assertDontSee($activeMusicEvent->title)
        ->assertSee('data-reset="true"', false);

    $this->get(route('events.public.index', ['sort' => 'deadline']))
        ->assertOk()
        ->assertSeeInOrder([$activeTechEvent->title, $activeMusicEvent->title])
        ->assertSee('data-reset="true"', false);
});

it('returns admin-style event detail JSON for the public modal', function () {
    $event = Event::factory()->active()->create([
        'title' => 'Jakarta Expo Volunteer',
        'benefits' => ['Konsumsi', 'E-sertifikat'],
        'registration_deadline' => now()->addDays(6),
    ]);

    EventPosition::factory()->create([
        'event_id' => $event->id,
        'name' => 'Liaison Officer',
        'quota' => 10,
    ]);

    $this->getJson(route('events.show', $event->slug))
        ->assertOk()
        ->assertJsonPath('title', 'Jakarta Expo Volunteer')
        ->assertJsonPath('status_badge', 'Buka Rekrutmen')
        ->assertJsonPath('total_quota', 10)
        ->assertJsonPath('accepted_count', 0)
        ->assertJsonPath('is_crew_authenticated', false)
        ->assertJsonPath('apply_url', route('register', ['role' => 'volunteer']))
        ->assertJsonPath('positions.0.name', 'Liaison Officer')
        ->assertJsonPath('benefits', ['Konsumsi', 'E-sertifikat']);

    $crew = User::factory()->create([
        'role' => UserRole::Volunteer,
    ]);

    $this->actingAs($crew, 'crew')
        ->getJson(route('events.show', $event->slug))
        ->assertOk()
        ->assertJsonPath('is_crew_authenticated', true)
        ->assertJsonPath('apply_url', route('events.detail', $event));
});

it('returns 404 when requesting JSON detail for an inactive event', function () {
    $draftEvent = Event::factory()->create([
        'registration_deadline' => now()->addDays(6),
    ]);

    $this->getJson(route('events.show', $draftEvent->slug))
        ->assertNotFound();
});

it('pre-selects the eo role on the register page when role query is eo and falls back safely', function () {
    $this->get(route('register', ['role' => 'eo']))
        ->assertOk()
        ->assertSee("role: 'eo'", false);

    $this->get(route('register', ['role' => 'admin']))
        ->assertOk()
        ->assertSee("role: 'volunteer'", false);
});
