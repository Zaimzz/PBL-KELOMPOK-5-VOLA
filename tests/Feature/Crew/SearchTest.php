<?php

namespace Tests\Feature\Crew;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function volunteer(): User
    {
        $user = User::factory()->create([
            'role' => UserRole::Volunteer,
        ]);

        VolunteerProfile::factory()->create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

    private function createActiveEvent(array $attributes = []): Event
    {
        $category = EventCategory::factory()->create([
            'name' => 'Festival',
        ]);

        return Event::factory()
            ->active()
            ->create(array_merge([
                'category_id' => $category->id,
                'title' => 'Indonesia Comic & Pop Culture Con 2026',
                'city' => 'Jakarta',
                'location' => 'Jakarta Convention Center',
                'registration_deadline' => now()->addDays(10),
                'start_date' => now()->addDays(20),
                'end_date' => now()->addDays(21),
            ], $attributes));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('search.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_volunteer_can_access_search_page(): void
    {
        $user = $this->volunteer();

        $response = $this->actingAs($user)
            ->get(route('search.index'));

        $response->assertOk();
        $response->assertViewIs('crew.search');

        $response->assertViewHasAll([
            'paginatedEvents',
            'totalEvents',
            'totalPages',
            'page',
            'perPage',
            'query',
            'category',
            'location',
            'position',
            'sort',
            'categories',
            'locations',
        ]);
    }

    public function test_search_with_query_filters_events(): void
    {
        $user = $this->volunteer();

        $this->createActiveEvent([
            'title' => 'Indonesia Comic & Pop Culture Con 2026',
        ]);

        $this->createActiveEvent([
            'title' => 'Festival Musik Nusantara 2026',
        ]);

        $response = $this->actingAs($user)
            ->get(route('search.index', ['q' => 'Comic']));

        $response->assertOk();
        $response->assertSee('Indonesia Comic & Pop Culture Con 2026');
        $response->assertDontSee('Festival Musik Nusantara 2026');
    }

    public function test_search_with_time_filter(): void
    {
        $user = $this->volunteer();

        $this->createActiveEvent([
            'title' => 'Event Dalam 10 Hari',
            'registration_deadline' => now()->addDays(10),
        ]);

        $this->createActiveEvent([
            'title' => 'Event Dalam 40 Hari',
            'registration_deadline' => now()->addDays(40),
        ]);

        $response = $this->actingAs($user)
            ->get(route('search.index', ['time' => 'bulan-ini']));

        $response->assertOk();

        $paginatedEvents = $response->viewData('paginatedEvents');

        foreach ($paginatedEvents as $event) {
            $this->assertLessThanOrEqual(30, $event['days_left']);
        }

        $response->assertSee('Event Dalam 10 Hari');
        $response->assertDontSee('Event Dalam 40 Hari');
    }

    public function test_search_with_multiple_filters_at_once(): void
    {
        $user = $this->volunteer();

        $event = $this->createActiveEvent([
            'title' => 'Indonesia Comic & Pop Culture Con 2026',
            'city' => 'Jakarta',
            'registration_deadline' => now()->addDays(10),
        ]);

        EventPosition::factory()->create([
            'event_id' => $event->id,
            'name' => 'LO - Liaison Officer',
        ]);

        $this->createActiveEvent([
            'title' => 'Festival Musik Bandung 2026',
            'city' => 'Bandung',
        ]);

        $response = $this->actingAs($user)->get(route('search.index', [
            'category' => 'Festival',
            'location' => 'Jakarta',
            'status' => ['Open Volunteer'],
            'position' => ['LO'],
            'time' => 'bulan-ini',
        ]));

        $response->assertOk();
        $response->assertSee('Indonesia Comic & Pop Culture Con 2026');
        $response->assertDontSee('Festival Musik Bandung 2026');
    }

    public function test_volunteer_can_view_event_detail(): void
    {
        $user = $this->volunteer();

        $eventOne = $this->createActiveEvent([
            'title' => 'Indonesia Comic & Pop Culture Con 2026',
        ]);

        $eventTwo = $this->createActiveEvent([
            'title' => 'Jogja International Street Festival 2026',
            'city' => 'Yogyakarta',
        ]);

        $response = $this->actingAs($user)
            ->get(route('events.detail', ['event' => $eventOne->id]));

        $response->assertOk();
        $response->assertViewIs('crew.event-detail');
        $response->assertSee('Indonesia Comic & Pop Culture Con 2026');

        $responseTwo = $this->actingAs($user)
            ->get(route('events.detail', ['event' => $eventTwo->id]));

        $responseTwo->assertOk();
        $responseTwo->assertSee('Jogja International Street Festival 2026');
    }

    public function test_event_detail_builds_clean_map_query_without_duplicate_city(): void
    {
        $user = $this->volunteer();

        $realVenueEvent = $this->createActiveEvent([
            'title' => 'Konser Sabuga Bandung',
            'location' => 'Sasana Budaya Ganesha (Sabuga)',
            'city' => 'Bandung',
        ]);

        $response = $this->actingAs($user)
            ->get(route('events.detail', ['event' => $realVenueEvent->id]));

        $response->assertOk();
        $eventData = $response->viewData('eventData');
        $this->assertSame('Sasana Budaya Ganesha (Sabuga), Bandung, Indonesia', $eventData['map_query']);
        $this->assertSame(15, $eventData['map_zoom']);

        $syntheticEvent = $this->createActiveEvent([
            'title' => 'Event Lama Seeder',
            'location' => 'Pusat Konvensi dan Gedung Serbaguna Bandung',
            'city' => 'Bandung',
        ]);

        $responseSynthetic = $this->actingAs($user)
            ->get(route('events.detail', ['event' => $syntheticEvent->id]));

        $responseSynthetic->assertOk();
        $syntheticData = $responseSynthetic->viewData('eventData');
        $this->assertSame('Bandung, Indonesia', $syntheticData['map_query']);
        $this->assertSame(13, $syntheticData['map_zoom']);

        $coordEvent = $this->createActiveEvent([
            'title' => 'Event Koordinat Persis',
            'location' => '-6.8856, 107.6108',
            'city' => 'Bandung',
        ]);

        $responseCoord = $this->actingAs($user)
            ->get(route('events.detail', ['event' => $coordEvent->id]));

        $responseCoord->assertOk();
        $coordData = $responseCoord->viewData('eventData');
        $this->assertSame('-6.8856,107.6108', $coordData['map_query']);
        $this->assertSame(16, $coordData['map_zoom']);
    }

    public function test_event_detail_adjusts_back_navigation_based_on_referring_page(): void
    {
        $user = $this->volunteer();
        $event = $this->createActiveEvent(['title' => 'Konser Musik Nusantara']);

        $cases = [
            ['from' => 'dashboard', 'label' => 'Kembali ke Beranda', 'url' => route('dashboard')],
            ['from' => 'my-events', 'label' => 'Kembali ke Event Saya', 'url' => route('my-events.index')],
            ['from' => 'applications', 'label' => 'Kembali ke Lamaran Saya', 'url' => route('applications.index')],
            ['from' => 'history', 'label' => 'Kembali ke Riwayat', 'url' => route('history.index')],
            ['from' => 'search', 'label' => 'Kembali ke Cari Event', 'url' => route('search.index')],
            ['from' => 'unknown', 'label' => 'Kembali ke Cari Event', 'url' => route('search.index')],
        ];

        foreach ($cases as $case) {
            $response = $this->actingAs($user)
                ->get(route('events.detail', ['event' => $event->id, 'from' => $case['from']]));

            $response->assertOk()
                ->assertSee($case['label'])
                ->assertSee($case['url'], false);
        }

        $refererResponse = $this->actingAs($user)
            ->from(route('my-events.index'))
            ->get(route('events.detail', ['event' => $event->id]));

        $refererResponse->assertOk()
            ->assertSee('Kembali ke Event Saya')
            ->assertSee(route('my-events.index'), false);
    }
}
