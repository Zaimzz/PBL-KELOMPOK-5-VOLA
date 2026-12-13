<?php

namespace Tests\Feature\Crew;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use Database\Seeders\EventCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrewDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: VolunteerProfile} */
    private function volunteer(): array
    {
        $user = User::factory()->create(['role' => UserRole::Volunteer]);
        $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);

        return [$user, $profile];
    }

    private function openEvent(array $attributes = []): Event
    {
        return Event::factory()->active()->create(array_merge([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
            'registration_deadline' => today()->addDays(10),
        ], $attributes));
    }

    public function test_dashboard_shows_only_own_application_counts(): void
    {
        [$user, $profile] = $this->volunteer();
        [, $otherProfile] = $this->volunteer();

        $positions = EventPosition::factory()->count(4)->create([
            'event_id' => $this->openEvent()->id,
        ]);

        Application::factory()->create(['volunteer_profile_id' => $profile->id, 'position_id' => $positions[0]->id, 'status' => 'pending']);
        Application::factory()->create(['volunteer_profile_id' => $profile->id, 'position_id' => $positions[1]->id, 'status' => 'pending']);
        Application::factory()->create(['volunteer_profile_id' => $profile->id, 'position_id' => $positions[2]->id, 'status' => 'accepted']);

        Application::factory()->create(['volunteer_profile_id' => $otherProfile->id, 'position_id' => $positions[0]->id, 'status' => 'accepted']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('pendingReviewCount', 2)
            ->assertViewHas('acceptedCount', 1)
            ->assertViewHas('activeApplicationsCount', 3);
    }

    public function test_dashboard_shows_zero_when_volunteer_has_no_applications(): void
    {
        [$user] = $this->volunteer();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('activeApplicationsCount', 0)
            ->assertViewHas('pendingReviewCount', 0)
            ->assertViewHas('acceptedCount', 0);
    }

    public function test_dashboard_lists_only_open_events(): void
    {
        [$user] = $this->volunteer();

        $this->openEvent(['title' => 'Acara Terbuka Uji']);
        $this->openEvent(['title' => 'Acara Kedaluwarsa Uji', 'registration_deadline' => today()->subDay()]);
        Event::factory()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
            'title' => 'Acara Draft Uji',
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Acara Terbuka Uji')
            ->assertDontSee('Acara Kedaluwarsa Uji')
            ->assertDontSee('Acara Draft Uji');
    }

    public function test_dashboard_can_filter_events_by_category(): void
    {
        [$user] = $this->volunteer();

        $this->seed(EventCategorySeeder::class);
        $festival = EventCategory::where('name', 'Festival')->firstOrFail();
        $seminar = EventCategory::where('name', 'Seminar')->firstOrFail();

        $this->openEvent(['title' => 'Acara Festival Uji', 'category_id' => $festival->id]);
        $this->openEvent(['title' => 'Acara Seminar Uji', 'category_id' => $seminar->id]);

        $this->actingAs($user)->get('/dashboard?category='.$festival->slug)
            ->assertOk()
            ->assertSee('Acara Festival Uji')
            ->assertDontSee('Acara Seminar Uji');
    }

    public function test_dashboard_shows_upcoming_accepted_agenda_and_recent_applications_for_own_crew(): void
    {
        [$user, $profile] = $this->volunteer();
        [, $otherProfile] = $this->volunteer();

        $upcomingEvent = $this->openEvent([
            'title' => 'Konser Musik Mendatang',
            'start_date' => today()->addDays(5),
            'end_date' => today()->addDays(6),
        ]);
        $upcomingPosition = EventPosition::factory()->create([
            'event_id' => $upcomingEvent->id,
            'name' => 'Stage Liaison',
        ]);

        $pastEvent = Event::factory()->active()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
            'title' => 'Festival Lampau Selesai',
            'start_date' => today()->subDays(10),
            'end_date' => today()->subDays(9),
            'registration_deadline' => today()->subDays(15),
        ]);
        $pastPosition = EventPosition::factory()->create(['event_id' => $pastEvent->id]);

        $otherEvent = Event::factory()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
            'title' => 'Acara Crew Lain Rahasia',
            'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(4),
        ]);
        $otherPosition = EventPosition::factory()->create(['event_id' => $otherEvent->id]);

        Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $upcomingPosition->id,
            'status' => 'accepted',
        ]);
        Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $pastPosition->id,
            'status' => 'accepted',
        ]);
        Application::factory()->create([
            'volunteer_profile_id' => $otherProfile->id,
            'position_id' => $otherPosition->id,
            'status' => 'accepted',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertSee('Konser Musik Mendatang')
            ->assertSee('Stage Liaison')
            ->assertSee('Festival Lampau Selesai')
            ->assertDontSee('Acara Crew Lain Rahasia');

        $upcomingAgenda = $response->viewData('upcomingAcceptedEvents');
        $recentApps = $response->viewData('recentApplications');

        $this->assertCount(1, $upcomingAgenda);
        $this->assertSame('Konser Musik Mendatang', $upcomingAgenda[0]['title']);
        $this->assertCount(2, $recentApps);
    }

    public function test_eo_and_guest_cannot_access_crew_dashboard(): void
    {
        $eo = User::factory()->create(['role' => UserRole::Eo]);

        $this->actingAs($eo)->get('/dashboard')->assertForbidden();

        auth()->logout();

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_crew_sidebar_is_grouped_into_three_balanced_sections_and_interested_news_supports_filters(): void
    {
        $this->freezeTime();
        [$user] = $this->volunteer();

        $soonArticle = NewsArticle::factory()->create([
            'title' => 'Berita Dekat Minggu Ini',
            'open_volunteer_date' => today()->addDays(2),
            'activity_date' => today()->addDays(10),
        ]);
        $laterArticle = NewsArticle::factory()->create([
            'title' => 'Berita Bulan Depan',
            'open_volunteer_date' => today()->addDays(20),
            'activity_date' => today()->addDays(30),
        ]);

        $soonArticle->interestedUsers()->attach($user, ['created_at' => now()]);
        $laterArticle->interestedUsers()->attach($user, ['created_at' => now()]);

        $html = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $sidebar = $dom->getElementsByTagName('aside')->item(0);
        $nav = $sidebar->getElementsByTagName('nav')->item(0);

        $groups = [];
        foreach ($nav->childNodes as $section) {
            if (! $section instanceof \DOMElement || $section->tagName !== 'div') {
                continue;
            }
            $heading = $section->getElementsByTagName('p')->item(0);
            $links = $section->getElementsByTagName('a');
            $this->assertGreaterThan(1, $links->length);
            $groups[] = trim($heading->textContent);
        }

        $this->assertSame(['Menu Utama', 'Aktivitas Saya', 'Akun'], $groups);

        $this->getJson(route('crew.api.global-search', ['q' => 'berita']))
            ->assertOk()
            ->assertJsonPath('categories.0.items.0.title', 'Berita Tertarik');

        $this->get(route('crew.news.interested', ['window' => 'soon']))
            ->assertOk()
            ->assertSee($soonArticle->title)
            ->assertDontSee($laterArticle->title);

        $this->get(route('crew.news.interested', ['search' => 'Bulan Depan']))
            ->assertOk()
            ->assertSee($laterArticle->title)
            ->assertDontSee($soonArticle->title);
    }
}
