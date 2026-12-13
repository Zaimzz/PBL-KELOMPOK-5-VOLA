<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Support\Facades\Cache;

test('event saya mengelompokkan jadwal akan datang, sedang berlangsung, dan selesai serta menampilkan kode CRW', function () {
    $crew = User::factory()->volunteer()->create(['name' => 'Adhe Crew']);
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    $upcomingEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Expo Pendidikan',
        'start_date' => now()->addDays(5),
        'end_date' => now()->addDays(6),
    ]);
    $ongoingEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Konser Hari Ini',
        'start_date' => now()->subDay(),
        'end_date' => now()->addDay(),
    ]);
    $completedEvent = Event::factory()->finished()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Bakti Sosial Lalu',
        'start_date' => now()->subDays(10),
        'end_date' => now()->subDays(9),
    ]);

    $posUpcoming = EventPosition::factory()->create(['event_id' => $upcomingEvent->id]);
    $posOngoing = EventPosition::factory()->create(['event_id' => $ongoingEvent->id]);
    $posCompleted = EventPosition::factory()->create(['event_id' => $completedEvent->id]);

    $appUpcoming = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $posUpcoming->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $posOngoing->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $posCompleted->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $crewCode = 'CRW-'.str_pad((string) $appUpcoming->id, 5, '0', STR_PAD_LEFT);

    $this->actingAs($crew, 'crew')
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertViewIs('crew.my-events')
        ->assertViewHas('counts', [
            'all' => 3,
            'upcoming' => 1,
            'ongoing' => 1,
            'completed' => 1,
        ])
        ->assertSee('Expo Pendidikan')
        ->assertSee('Konser Hari Ini')
        ->assertSee('Bakti Sosial Lalu')
        ->assertSee($crewCode);
});

test('riwayat pengalaman menampilkan status accepted/rejected, filter kategori, dan jumlah sertifikat', function () {
    Cache::flush();

    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);
    $organizer = OrganizerProfile::factory()->verified()->create();

    $musik = EventCategory::factory()->create(['name' => 'Musik']);
    $seminar = EventCategory::factory()->create(['name' => 'Seminar']);

    $eventMusik = Event::factory()->finished()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $musik->id,
        'title' => 'Konser Akustik Kampus',
    ]);
    $eventSeminar = Event::factory()->finished()->create([
        'organizer_id' => $organizer->id,
        'category_id' => $seminar->id,
        'title' => 'Seminar Teknologi Nasional',
    ]);

    $posMusik = EventPosition::factory()->create(['event_id' => $eventMusik->id]);
    $posSeminar = EventPosition::factory()->create(['event_id' => $eventSeminar->id]);

    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $posMusik->id,
        'status' => ApplicationStatus::Accepted,
    ]);
    Application::factory()->rejected()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $posSeminar->id,
    ]);

    $this->actingAs($crew, 'crew')
        ->get(route('history.index', ['category' => 'musik']))
        ->assertOk()
        ->assertViewIs('crew.history')
        ->assertViewHas('totalCertificates', 1)
        ->assertViewHas('paginatedHistories', fn ($paginator) => $paginator->count() === 1 && $paginator->first()['event_title'] === 'Konser Akustik Kampus');
});

test('crew dapat mengunduh sertifikat dan rekap pengalaman PDF untuk lamaran accepted serta ditolak untuk akun lain', function () {
    $crew = User::factory()->volunteer()->create(['name' => 'Adhe Widya']);
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id, 'city' => 'Depok']);
    $otherCrew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $otherCrew->id]);

    $organizer = OrganizerProfile::factory()->verified()->create();
    $event = Event::factory()->finished()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Pameran Seni Kreatif',
    ]);
    $position = EventPosition::factory()->create([
        'event_id' => $event->id,
        'name' => 'Liaison Officer',
    ]);

    $acceptedApp = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $certResponse = $this->actingAs($crew, 'crew')
        ->get(route('history.downloadCertificate', ['id' => $acceptedApp->id]));

    $certResponse->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('Adhe Widya')
        ->assertSee('Pameran Seni Kreatif');

    $pdfResponse = $this->actingAs($crew, 'crew')
        ->get(route('history.downloadPdf'));

    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('Adhe Widya')
        ->assertSee('Pameran Seni Kreatif');

    $this->actingAs($otherCrew, 'crew')
        ->get(route('history.downloadCertificate', ['id' => $acceptedApp->id]))
        ->assertNotFound();
});
