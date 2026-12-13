<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\EventApprovedNotification;
use App\Support\EoNavigationCounts;

test('guest tidak bisa mengakses endpoint global search EO', function () {
    $this->getJson(route('eo.api.global-search', ['q' => 'konser']))
        ->assertUnauthorized();
});

test('volunteer dan admin tidak bisa mengakses endpoint global search EO', function () {
    $volunteer = User::factory()->volunteer()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($volunteer)
        ->getJson(route('eo.api.global-search', ['q' => 'konser']))
        ->assertForbidden();

    $this->actingAs($admin)
        ->getJson(route('eo.api.global-search', ['q' => 'konser']))
        ->assertForbidden();
});

test('global search EO mengembalikan hasil kosong jika kata kunci kurang dari 2 karakter', function () {
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $this->actingAs($eo)
        ->getJson(route('eo.api.global-search', ['q' => 'a']))
        ->assertOk()
        ->assertExactJson([
            'query' => 'a',
            'total_results' => 0,
            'menus' => [],
            'events' => [],
        ]);
});

test('global search EO hanya mengembalikan event milik sendiri dan tidak membocorkan event EO lain', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $ownDraftEvent = Event::factory()->for($profile, 'organizer')->create([
        'title' => 'Konser Musik Nusantara',
        'status' => EventStatus::Draft,
    ]);
    $ownActiveEvent = Event::factory()->active()->for($profile, 'organizer')->create([
        'title' => 'Konser Amal Jakarta',
    ]);

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    Event::factory()->active()->for($otherProfile, 'organizer')->create([
        'title' => 'Konser Milik EO Lain',
    ]);

    $response = $this->actingAs($eo)
        ->getJson(route('eo.api.global-search', ['q' => 'Konser']))
        ->assertOk()
        ->assertJsonPath('query', 'Konser');

    $eventTitles = collect($response->json('events'))->pluck('title')->all();
    expect($eventTitles)
        ->toContain('Konser Musik Nusantara')
        ->toContain('Konser Amal Jakarta')
        ->not->toContain('Konser Milik EO Lain');

    $eventsById = collect($response->json('events'))->keyBy('id');
    expect($eventsById[$ownDraftEvent->id]['url'])->toBe(route('eo.events.edit', $ownDraftEvent));
    expect($eventsById[$ownActiveEvent->id]['url'])->toBe(route('eo.events.show', $ownActiveEvent));
});

test('global search EO mengembalikan pintasan menu yang sesuai', function () {
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $response = $this->actingAs($eo)
        ->getJson(route('eo.api.global-search', ['q' => 'tagihan']))
        ->assertOk();

    $menuTitles = collect($response->json('menus'))->pluck('title')->all();
    expect($menuTitles)->toContain('Pembayaran & Tagihan');
});

test('badge sidebar EO menghitung pendaftar menunggu, tagihan, dan event ditolak hanya milik sendiri', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $activeEvent = Event::factory()->active()->for($profile, 'organizer')->create();
    $position = EventPosition::factory()->for($activeEvent, 'event')->create(['quota' => 5]);

    $volunteer1 = VolunteerProfile::factory()->create();
    $volunteer2 = VolunteerProfile::factory()->create();
    Application::factory()->create([
        'volunteer_profile_id' => $volunteer1->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);
    Application::factory()->create([
        'volunteer_profile_id' => $volunteer2->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    Event::factory()->for($profile, 'organizer')->create(['status' => EventStatus::AwaitingPayment]);
    Event::factory()->rejected()->for($profile, 'organizer')->create();
    Event::factory()->rejected()->for($profile, 'organizer')->create();

    // Data milik EO lain tidak boleh ikut terhitung
    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    $otherEvent = Event::factory()->rejected()->for($otherProfile, 'organizer')->create();
    $otherPos = EventPosition::factory()->for($otherEvent, 'event')->create(['quota' => 5]);
    Application::factory()->create([
        'volunteer_profile_id' => VolunteerProfile::factory()->create()->id,
        'position_id' => $otherPos->id,
        'status' => ApplicationStatus::Pending,
    ]);

    EoNavigationCounts::forget($profile->id);

    $counts = EoNavigationCounts::for($profile);
    expect($counts)->toBe([
        'pending_applicants' => 1,
        'awaiting_payment' => 1,
        'rejected_events' => 2,
    ]);

    $eoResponse = $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertSee('data-testid="eo-nav-badge-eo.applicants.index"', false)
        ->assertSee('data-testid="eo-nav-badge-eo.billing.index"', false)
        ->assertSee('data-testid="eo-nav-badge-eo.events.index"', false)
        ->assertSee(route('eo.api.notifications.index'), false)
        ->assertSee('lp-btn-shimmer')
        ->assertSee('Buat Event')
        ->assertSee($profile->organization_name);

    expect((string) $eoResponse->headers->get('Cache-Control'))->toContain('no-store');
});

test('endpoint notifikasi EO terproteksi sesuai role dan dapat menandai dibaca', function () {
    $this->getJson(route('eo.api.notifications.index'))
        ->assertUnauthorized();

    $volunteer = User::factory()->volunteer()->create();
    $this->actingAs($volunteer)
        ->getJson(route('eo.api.notifications.index'))
        ->assertForbidden();

    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->active()->for($profile, 'organizer')->create(['title' => 'Event Uji Notif']);

    $eo->notify(new EventApprovedNotification($event));
    $notificationId = $eo->notifications()->firstOrFail()->id;

    $this->actingAs($eo)
        ->getJson(route('eo.api.notifications.index'))
        ->assertOk()
        ->assertJsonPath('0.id', $notificationId)
        ->assertJsonPath('0.read', false)
        ->assertJsonPath('0.link', route('eo.events.show', $event));

    $this->actingAs($eo)
        ->postJson(route('eo.api.notifications.read', $notificationId))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($eo->fresh()->unreadNotifications()->count())->toBe(0);
});

test('sidebar EO dikelompokkan menjadi 3 grup seimbang dan halaman berita mendukung filter', function () {
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $draftNews = NewsArticle::factory()->draft()->for($eo, 'author')->create(['title' => 'Draft Kabar Konser']);
    $approvedNews = NewsArticle::factory()->for($eo, 'author')->create(['title' => 'Rilis Festival Musim Panas']);

    $dashboardHtml = $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$dashboardHtml);
    $sidebar = $dom->getElementsByTagName('aside')->item(0);
    $nav = $sidebar->getElementsByTagName('nav')->item(0);

    $groupTitles = [];
    foreach ($nav->childNodes as $section) {
        if (! $section instanceof DOMElement || $section->tagName !== 'div') {
            continue;
        }
        $heading = $section->getElementsByTagName('p')->item(0);
        $links = $section->getElementsByTagName('a');
        expect($links->length)->toBeGreaterThan(1);
        $groupTitles[] = trim($heading->textContent);
    }

    expect($groupTitles)->toBe(['Menu Utama', 'Rekrutmen', 'Keuangan & Akun']);

    $this->getJson(route('eo.api.global-search', ['q' => 'berita']))
        ->assertOk()
        ->assertJsonPath('menus.0.title', 'Berita');

    $this->get(route('eo.news.index', ['status' => 'draft']))
        ->assertOk()
        ->assertSee($draftNews->title)
        ->assertDontSee($approvedNews->title);

    $this->get(route('eo.news.index', ['search' => 'Festival']))
        ->assertOk()
        ->assertSee($approvedNews->title)
        ->assertDontSee($draftNews->title);
});
