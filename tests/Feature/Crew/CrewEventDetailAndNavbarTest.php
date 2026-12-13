<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;

test('pencarian global navbar crew mengembalikan hasil kosong jika kata kunci kurang dari dua karakter dan cocok jika dua karakter atau lebih', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create(['organization_name' => 'Lentera Muda']);
    $category = EventCategory::factory()->create(['name' => 'Musik']);

    Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $category->id,
        'title' => 'Konser Harmoni Nusantara',
        'city' => 'Bandung',
        'published_at' => now(),
        'registration_deadline' => now()->addDays(7),
    ]);

    $this->actingAs($crew, 'crew')
        ->getJson(route('crew.api.global-search', ['q' => 'a']))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'total_results' => 0,
            'categories' => [],
        ]);

    $response = $this->actingAs($crew, 'crew')
        ->getJson(route('crew.api.global-search', ['q' => 'Harmoni']));

    $response->assertOk()
        ->assertJson(['success' => true])
        ->assertSee('Konser Harmoni Nusantara');
});

test('halaman detail event menampilkan posisi, sisa kuota, link koordinasi, dan menolak event draft', function () {
    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    $openEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Festival Budaya Kota',
        'coordination_link' => 'https://chat.whatsapp.com/crew-grup-uji',
        'published_at' => now(),
        'registration_deadline' => now()->addDays(5),
    ]);

    $position = EventPosition::factory()->create([
        'event_id' => $openEvent->id,
        'name' => 'Stage Crew',
        'quota' => 5,
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    $this->actingAs($crew, 'crew')
        ->get(route('events.detail', ['event' => $openEvent->id, 'from' => 'search']))
        ->assertOk()
        ->assertViewIs('crew.event-detail')
        ->assertSee('Festival Budaya Kota')
        ->assertSee('Stage Crew')
        ->assertSee('https://chat.whatsapp.com/crew-grup-uji');

    $draftEvent = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Event Draft Rahasia',
    ]);

    $this->actingAs($crew, 'crew')
        ->get(route('events.detail', ['event' => $draftEvent->id]))
        ->assertNotFound();
});
