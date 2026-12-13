<?php

namespace Tests\Feature\Crew;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CrewPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function createVolunteer(): array
    {
        $user = User::factory()->create(['role' => UserRole::Volunteer]);
        $profile = VolunteerProfile::factory()->create(['user_id' => $user->id]);

        return [$user, $profile];
    }

    public function test_crew_pages_load_successfully(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $routes = ['dashboard', 'search.index', 'applications.index', 'my-events.index', 'history.index', 'crew.profile.show', 'settings.index'];

        foreach ($routes as $route) {
            $response = $this->actingAs($user)->get(route($route));
            $response->assertOk();
        }
    }

    public function test_crew_layout_caches_application_counts(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $event = Event::factory()->active()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
        ]);
        $position = EventPosition::factory()->create(['event_id' => $event->id]);

        Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position->id,
            'status' => 'accepted',
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertTrue(Cache::has("crew_nav_counts_{$profile->id}"));
        $cached = Cache::get("crew_nav_counts_{$profile->id}");
        $this->assertEquals(1, $cached['total']);
        $this->assertEquals(1, $cached['accepted']);

        $position2 = EventPosition::factory()->create(['event_id' => $event->id]);
        Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position2->id,
            'status' => 'pending',
        ]);

        $this->assertFalse(Cache::has("crew_nav_counts_{$profile->id}"));
    }

    public function test_my_events_are_server_rendered_with_responsive_poster_and_status(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $event = Event::factory()->active()->create([
            'title' => 'Festival Relawan Nusantara',
            'poster_path' => 'posters/festival-relawan.webp',
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
        ]);
        $position = EventPosition::factory()->create(['event_id' => $event->id]);

        Application::factory()->accepted()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position->id,
        ]);

        $response = $this->actingAs($user)->get(route('my-events.index'));

        $response->assertOk();
        $response->assertSee('Festival Relawan Nusantara');
        $response->assertSee('Akan Datang');
        $response->assertSee('posters/festival-relawan-400.webp', false);
        $response->assertSee('srcset=', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertViewHas('counts', [
            'all' => 1,
            'upcoming' => 1,
            'ongoing' => 0,
            'completed' => 0,
        ]);
    }

    public function test_history_page_aggregates_counts_correctly(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $response = $this->actingAs($user)->get(route('history.index'));
        $response->assertOk();
        $response->assertViewHas('counts', [
            'all' => 0,
            'festival' => 0,
            'seminar' => 0,
            'sosial' => 0,
            'kampus' => 0,
            'komunitas' => 0,
            'olahraga' => 0,
            'musik' => 0,
        ]);
    }

    public function test_history_page_renders_statuses_actions_and_downloads_certificate_correctly(): void
    {
        [$user, $profile] = $this->createVolunteer();
        $eoUser = User::factory()->create(['role' => UserRole::Eo]);
        $organizer = OrganizerProfile::factory()->create(['user_id' => $eoUser->id]);

        $acceptedEvent = Event::factory()->finished()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Festival Musik Nusantara 2026',
        ]);
        $acceptedPosition = EventPosition::factory()->create(['event_id' => $acceptedEvent->id]);
        $acceptedApp = Application::factory()->accepted()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $acceptedPosition->id,
        ]);

        $rejectedEvent = Event::factory()->finished()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Seminar Teknologi Cloud 2026',
        ]);
        $rejectedPosition = EventPosition::factory()->create(['event_id' => $rejectedEvent->id]);
        Application::factory()->rejected()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $rejectedPosition->id,
        ]);

        $response = $this->actingAs($user)->get(route('history.index'));

        $response->assertOk()
            ->assertSee('Unduh Rekap PDF')
            ->assertSee('Festival Musik Nusantara 2026')
            ->assertSee('Selesai')
            ->assertSee('Unduh Sertifikat')
            ->assertSee(route('events.detail', ['event' => $acceptedEvent->id, 'from' => 'history']), false)
            ->assertSee('Seminar Teknologi Cloud 2026')
            ->assertSee('Ditolak');

        $certResponse = $this->actingAs($user)->get(route('history.downloadCertificate', ['id' => $acceptedApp->id]));
        $certResponse->assertOk()
            ->assertSee('CERTIFICATE OF SERVICE')
            ->assertSee('Cetak PDF');

        $rekapResponse = $this->actingAs($user)->get(route('history.downloadPdf'));
        $rekapResponse->assertOk()
            ->assertSee('REKAPITULASI RIWAYAT VOLUNTEER')
            ->assertSee('Cetak PDF');
    }

    public function test_crew_profile_links_to_crew_edit_page_and_renders_document_actions(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $response = $this->actingAs($user)->get(route('crew.profile.show'));

        $response->assertOk()
            ->assertSee(route('crew.profile.edit'), false)
            ->assertDontSee(route('profile.edit'), false)
            ->assertSee('Unggah CV')
            ->assertSee('Unggah Portofolio');

        $editResponse = $this->actingAs($user)->get(route('crew.profile.edit'));

        $editResponse->assertOk()
            ->assertSee('Kembali ke Profil')
            ->assertSee(route('crew.profile.show'), false);

        $updateResponse = $this->actingAs($user)->put(route('crew.profile.update'), [
            'name' => 'Relawan Baru',
            'phone' => '081234567890',
            'institution' => 'Universitas Negeri Bandung',
            'city' => 'Bandung',
            'bio' => 'Berpengalaman di divisi logistik dan acara kampus.',
        ]);

        $updateResponse->assertRedirect(route('crew.profile.show'));

        $user->refresh();
        $profile->refresh();

        $this->assertSame('Relawan Baru', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame('Universitas Negeri Bandung', $profile->institution);
        $this->assertSame('Bandung', $profile->city);
        $this->assertSame('Berpengalaman di divisi logistik dan acara kampus.', $profile->bio);
    }

    public function test_crew_settings_page_updates_email_phone_and_password_cleanly(): void
    {
        [$user] = $this->createVolunteer();

        $response = $this->actingAs($user)->get(route('settings.index'));
        $response->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Lihat Profil Saya')
            ->assertSee($user->email);

        $this->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('settings.update.phone'), ['phone' => '081298765432'])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('status', 'Nomor WhatsApp berhasil diperbarui.');

        $this->assertSame('081298765432', $user->fresh()->phone);

        $this->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('settings.update.password'), [
                'current_password' => 'wrong-password',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHasErrors('current_password');
    }

    public function test_crew_global_search_returns_categorized_results(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $organizer = OrganizerProfile::factory()->verified()->create([
            'organization_name' => 'Komunitas Muda Nusantara',
        ]);
        $event = Event::factory()->active()->create([
            'organizer_id' => $organizer->id,
            'title' => 'Festival Musik Nusantara',
            'city' => 'Yogyakarta',
        ]);
        $position = EventPosition::factory()->create([
            'event_id' => $event->id,
            'name' => 'Stage Crew',
        ]);
        Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position->id,
            'status' => 'accepted',
        ]);

        $this->actingAs($user)
            ->getJson(route('crew.api.global-search', ['q' => 'a']))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'total_results' => 0,
                'categories' => [],
            ]);

        $this->actingAs($user)
            ->getJson(route('crew.api.global-search', ['q' => 'Sertifikat']))
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Menu & Pintasan Crew');

        $musicResponse = $this->actingAs($user)
            ->getJson(route('crew.api.global-search', ['q' => 'Musik']))
            ->assertOk();

        $categoryNames = collect($musicResponse->json('categories'))->pluck('name')->all();
        $this->assertContains('Event Volunteer Terbuka', $categoryNames);
        $this->assertContains('Lamaran & Event Saya', $categoryNames);
    }

    public function test_crew_navbar_profile_and_certificate_render_expected_structure(): void
    {
        [$user, $profile] = $this->createVolunteer();

        $event = Event::factory()->finished()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
            'title' => 'Konferensi Relawan Nasional',
        ]);
        $position = EventPosition::factory()->create(['event_id' => $event->id]);
        $application = Application::factory()->create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position->id,
            'status' => 'accepted',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('overscroll-none', false)
            ->assertSee('fixed inset-y-0 left-0 z-50 w-64', false)
            ->assertSee('lg:ml-64', false)
            ->assertSee('lp-btn-shimmer', false)
            ->assertSee('crewNavbar(', false)
            ->assertSee(route('crew.api.global-search'), false)
            ->assertSee('Tandai semua dibaca')
            ->assertSee('bg-[#1E1B4B]', false)
            ->assertSee('animate-spin', false)
            ->assertSee('Mencari di seluruh portal Crew...')
            ->assertSee('Portal Event Crew Indonesia')
            ->assertSee('Navigasi cepat footer')
            ->assertSee('Ke Atas')
            ->assertSee('bg-emerald-500', false)
            ->assertDontSee('Masuk sebagai')
            ->assertDontSee('Daftar Crew')
            ->assertDontSee('Pasang Lowongan Event');

        $this->actingAs($user)->get(route('search.index'))->assertOk()->assertSee('bg-[#4F46E5]', false);
        $this->actingAs($user)->get(route('applications.index'))->assertOk()->assertSee('bg-amber-500', false);
        $this->actingAs($user)->get(route('my-events.index'))->assertOk()->assertSee('bg-sky-500', false);
        $this->actingAs($user)->get(route('history.index'))->assertOk()->assertSee('bg-purple-600', false);
        $this->actingAs($user)
            ->get(route('crew.profile.show'))
            ->assertOk()
            ->assertSee('bg-teal-500', false)
            ->assertSee('Dokumen Resmi &amp; Portofolio', false)
            ->assertSee('Keahlian &amp; Minat', false);

        $this->actingAs($user)
            ->get(route('crew.profile.edit'))
            ->assertOk()
            ->assertSee('bg-orange-500', false)
            ->assertSee('Tips Profil Menonjol');

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('bg-rose-500', false);

        $certResponse = $this->actingAs($user)
            ->get(route('history.downloadCertificate', ['id' => $application->id]));

        $certResponse->assertOk();
        $this->assertStringContainsString('text/html', (string) $certResponse->headers->get('Content-Type'));
        $certResponse->assertSee('size: A4 landscape', false)
            ->assertSee('margin: 0', false)
            ->assertSee('Konferensi Relawan Nasional')
            ->assertDontSee('Sah tanpa tanda tangan basah')
            ->assertDontSee('<footer', false);

        $this->actingAs($user)
            ->get(route('history.downloadPdf'))
            ->assertOk()
            ->assertSee('REKAPITULASI RIWAYAT VOLUNTEER')
            ->assertDontSee('Sah tanpa tanda tangan basah')
            ->assertDontSee('<footer', false);

        $this->actingAs($user)
            ->get(route('applications.download-acceptance', ['id' => $application->id]))
            ->assertOk()
            ->assertSee('BUKTI PENERIMAAN LAMARAN')
            ->assertDontSee('Sah tanpa tanda tangan basah')
            ->assertDontSee('<footer', false);
    }

    public function test_crew_actions_enforce_complete_validation(): void
    {
        $this->freezeTime();
        Notification::fake();
        [$user, $profile] = $this->createVolunteer();

        $this->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('settings.update.phone'), ['phone' => 'bukan-nomor'])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHasErrors('phone');

        $this->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('settings.update.email'), ['email' => '  Relawan.Baru@Example.COM  '])
            ->assertRedirect(route('verification.notice', ['account' => $user->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame('relawan.baru@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($user->fresh()->email),
        ]))->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->actingAs($user)
            ->from(route('crew.profile.show'))
            ->put(route('crew.profile.update.skills'), [
                'skills' => [['nested' => 'invalid']],
            ])
            ->assertRedirect(route('crew.profile.show'))
            ->assertSessionHasErrors('skills.0');

        $this->actingAs($user)
            ->getJson(route('crew.api.global-search', ['q' => str_repeat('a', 101)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        $event = Event::factory()->active()->create([
            'organizer_id' => OrganizerProfile::factory()->verified()->create()->id,
        ]);
        $fullPosition = EventPosition::factory()->create([
            'event_id' => $event->id,
            'quota' => 1,
        ]);
        [, $otherProfile] = $this->createVolunteer();
        Application::factory()->accepted()->create([
            'volunteer_profile_id' => $otherProfile->id,
            'position_id' => $fullPosition->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('applications.store'), [
                'position_id' => $fullPosition->id,
                'motivation' => 'Saya sangat antusias membantu pelaksanaan acara sampai selesai.',
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Kuota untuk posisi ini sudah terpenuhi.',
            ]);
    }
}
