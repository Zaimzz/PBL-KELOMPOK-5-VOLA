<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;

test('crew history excludes upcoming accepted events and blocks downloading their certificates', function () {
    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    $upcomingEvent = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Konser Tahun Baru Mendatang',
        'status' => EventStatus::Active,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
        'published_at' => now()->subDay(),
    ]);
    $completedEvent = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Festival Musik Bulan Lalu',
        'status' => EventStatus::Active,
        'start_date' => now()->subDays(12)->toDateString(),
        'end_date' => now()->subDays(10)->toDateString(),
        'registration_deadline' => now()->subDays(15)->toDateString(),
        'published_at' => now()->subDays(20),
    ]);

    $upcomingPosition = EventPosition::factory()->create(['event_id' => $upcomingEvent->id]);
    $completedPosition = EventPosition::factory()->create(['event_id' => $completedEvent->id]);

    $upcomingApp = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $upcomingPosition->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    $completedApp = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $completedPosition->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $this->actingAs($crew, 'crew')
        ->get(route('history.index'))
        ->assertOk()
        ->assertViewHas('totalCertificates', 1)
        ->assertViewHas('allHistories', function (array $histories): bool {
            return count($histories) === 1 && $histories[0]['event_title'] === 'Festival Musik Bulan Lalu';
        });

    $this->actingAs($crew, 'crew')
        ->get(route('history.downloadCertificate', ['id' => $upcomingApp->id]))
        ->assertNotFound();

    $this->actingAs($crew, 'crew')
        ->get(route('history.downloadCertificate', ['id' => $completedApp->id]))
        ->assertOk()
        ->assertSee('Festival Musik Bulan Lalu');

    $this->actingAs($crew, 'crew')
        ->get(route('history.downloadPdf'))
        ->assertOk()
        ->assertSee('Festival Musik Bulan Lalu')
        ->assertDontSee('Konser Tahun Baru Mendatang');
});

test('public and crew open event catalogs exclude events whose end date has already passed', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    $pastEvent = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Tanggal Lampau',
        'slug' => 'event-tanggal-lampau',
        'status' => EventStatus::Active,
        'start_date' => now()->subDays(30)->toDateString(),
        'end_date' => now()->subDays(28)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
        'published_at' => now()->subDays(40),
    ]);

    $openEvent = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Terbuka Valid',
        'slug' => 'event-terbuka-valid',
        'status' => EventStatus::Active,
        'start_date' => now()->addDays(7)->toDateString(),
        'end_date' => now()->addDays(8)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Event Terbuka Valid')
        ->assertDontSee('Event Tanggal Lampau');

    $this->get(route('events.public.index'))
        ->assertOk()
        ->assertSee('Event Terbuka Valid')
        ->assertDontSee('Event Tanggal Lampau');

    $this->get(route('events.show', ['slug' => $pastEvent->slug]))
        ->assertNotFound();

    $this->get(route('events.show', ['slug' => $openEvent->slug]))
        ->assertOk();

    $this->actingAs($crew, 'crew')
        ->get(route('search.index'))
        ->assertOk()
        ->assertSee('Event Terbuka Valid')
        ->assertDontSee('Event Tanggal Lampau');
});

test('crew event detail marks full quota positions as disabled and non-selectable in ui', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $otherCrew = User::factory()->volunteer()->create();
    $otherProfile = VolunteerProfile::factory()->create(['user_id' => $otherCrew->id]);

    $organizer = OrganizerProfile::factory()->verified()->create();
    $event = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Konser Kuota Penuh',
        'status' => EventStatus::Active,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
        'published_at' => now()->subDay(),
    ]);

    $fullPosition = EventPosition::factory()->create([
        'event_id' => $event->id,
        'name' => 'Stage Crew',
        'quota' => 1,
    ]);
    $openPosition = EventPosition::factory()->create([
        'event_id' => $event->id,
        'name' => 'Dokumentasi',
        'quota' => 3,
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $otherProfile->id,
        'position_id' => $fullPosition->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $this->actingAs($crew, 'crew')
        ->get(route('events.detail', ['event' => $event->id]))
        ->assertOk()
        ->assertViewHas('positions', function (array $positions) use ($fullPosition, $openPosition): bool {
            $byId = collect($positions)->keyBy('id');

            return ($byId->get($fullPosition->id)['is_full'] ?? false) === true
                && ($byId->get($openPosition->id)['is_full'] ?? true) === false;
        })
        ->assertSee('Kuota Penuh')
        ->assertSee('aria-disabled="true"', false);
});
