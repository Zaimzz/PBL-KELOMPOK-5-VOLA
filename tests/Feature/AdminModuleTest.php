<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\EventApprovedNotification;
use App\Notifications\EventRejectedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $volunteerUser;

    private User $eoUser;

    private OrganizerProfile $organizer;

    private EventCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Vola',
            'email' => 'admin@vola.id',
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $this->volunteerUser = User::factory()->create([
            'name' => 'Budi Crew',
            'email' => 'budi.crew@vola.id',
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Active,
        ]);

        VolunteerProfile::factory()->create([
            'user_id' => $this->volunteerUser->id,
            'institution' => 'Institut Teknologi Bandung',
            'city' => 'Bandung',
        ]);

        $this->eoUser = User::factory()->create([
            'name' => 'Siti Organizer',
            'email' => 'siti.eo@vola.id',
            'role' => UserRole::Eo,
            'status' => UserStatus::Active,
        ]);

        $this->organizer = OrganizerProfile::factory()->create([
            'user_id' => $this->eoUser->id,
            'organization_name' => 'PT Pop Media Nusantara',
            'pic_name' => 'Siti PIC',
            'city' => 'Jakarta',
            'verification_status' => VerificationStatus::Pending,
        ]);

        $this->category = EventCategory::factory()->create([
            'name' => 'MICE',
            'slug' => 'mice',
        ]);
    }

    public function test_dashboard_admin_dapat_diakses_dan_menampilkan_ringkasan_statistik(): void
    {
        $otherEo = User::factory()->create(['role' => UserRole::Eo]);
        $otherOrganizer = OrganizerProfile::factory()->create([
            'user_id' => $otherEo->id,
            'verification_status' => VerificationStatus::Pending,
        ]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'status' => EventStatus::PendingReview,
        ]);

        Event::factory()->count(3)->create([
            'organizer_id' => $otherOrganizer->id,
            'category_id' => $this->category->id,
            'status' => EventStatus::Active,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');
        $response->assertViewHas('pendingEoCount', 2);
        $response->assertViewHas('pendingReviewEventCount', 1);
        $response->assertViewHas('activeEventCount', 3);
    }

    public function test_non_admin_tidak_dapat_mengakses_modul_admin(): void
    {
        $event = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'status' => EventStatus::PendingReview,
        ]);

        $payment = Payment::factory()->create([
            'event_id' => $event->id,
            'status' => PaymentStatus::Paid,
        ]);

        $report = Report::create([
            'ticket_number' => 'RPT-2026-SEC1',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Uji Otorisasi',
            'description' => 'Memastikan endpoint moderasi terlindungi.',
            'status' => ReportStatus::Pending,
        ]);

        $adminGetRoutes = [
            route('admin.dashboard'),
            route('admin.eo-verifications'),
            route('admin.eo-verifications.document', $this->organizer),
            route('admin.review-events.index'),
            route('admin.active-events.index'),
            route('admin.users.index'),
            route('admin.reports.index'),
            route('admin.transactions.index'),
            route('admin.transactions.download-invoice', $payment),
        ];

        foreach ($adminGetRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($adminGetRoutes as $url) {
            $this->actingAs($this->volunteerUser, 'crew')
                ->withSession(['auth_remember_crew' => true])
                ->get($url)
                ->assertForbidden();

            $this->actingAs($this->eoUser, 'eo')
                ->withSession(['auth_remember_eo' => true])
                ->get($url)
                ->assertForbidden();
        }

        $adminPostRoutes = [
            route('admin.eo-verifications.approve', $this->organizer),
            route('admin.review-events.approve', $event),
            route('admin.users.toggle-status', $this->volunteerUser),
            route('admin.reports.action', $report),
        ];

        foreach ($adminPostRoutes as $url) {
            $this->actingAs($this->volunteerUser, 'crew')
                ->withSession(['auth_remember_crew' => true])
                ->post($url)
                ->assertForbidden();

            $this->actingAs($this->eoUser, 'eo')
                ->withSession(['auth_remember_eo' => true])
                ->post($url)
                ->assertForbidden();
        }
    }

    public function test_verifikasi_eo_dapat_diakses_dicari_dan_difilter_berdasarkan_status(): void
    {
        $indexResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.eo-verifications'));
        $indexResponse->assertOk();
        $indexResponse->assertViewIs('admin.eo-verifications.index');
        $indexResponse->assertSee('PT Pop Media Nusantara');

        $searchHit = $this->actingAs($this->admin, 'admin')->get(route('admin.eo-verifications', [
            'search' => 'Pop Media',
        ]));
        $searchHit->assertOk();
        $searchHit->assertSee('PT Pop Media Nusantara');

        $searchMiss = $this->actingAs($this->admin, 'admin')->get(route('admin.eo-verifications', [
            'search' => 'OrganisasiTidakAda999',
        ]));
        $searchMiss->assertOk();
        $searchMiss->assertDontSee('PT Pop Media Nusantara');

        $filterPending = $this->actingAs($this->admin, 'admin')->get(route('admin.eo-verifications', [
            'status' => 'pending',
        ]));
        $filterPending->assertOk();
        $filterPending->assertSee('PT Pop Media Nusantara');

        $filterVerified = $this->actingAs($this->admin, 'admin')->get(route('admin.eo-verifications', [
            'status' => 'verified',
        ]));
        $filterVerified->assertOk();
        $filterVerified->assertDontSee('PT Pop Media Nusantara');
    }

    public function test_admin_dapat_menyetujui_verifikasi_eo(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.approve', $this->organizer));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->organizer->refresh();
        $this->assertSame(VerificationStatus::Verified, $this->organizer->verification_status);
        $this->assertSame($this->admin->id, $this->organizer->verified_by);
        $this->assertNotNull($this->organizer->verified_at);
    }

    public function test_admin_dapat_menolak_verifikasi_eo_dengan_alasan_dan_validasi_alasan_kosong(): void
    {
        $emptyReasonResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.reject', $this->organizer), [
                'alasan' => '',
            ]);
        $emptyReasonResponse->assertSessionHasErrors('alasan');

        $this->organizer->refresh();
        $this->assertSame(VerificationStatus::Pending, $this->organizer->verification_status);

        $rejectResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.reject', $this->organizer), [
                'alasan' => 'Dokumen legalitas NIB tidak terbaca dengan jelas.',
            ]);
        $rejectResponse->assertRedirect();
        $rejectResponse->assertSessionHas('success');

        $this->organizer->refresh();
        $this->assertSame(VerificationStatus::Rejected, $this->organizer->verification_status);
        $this->assertSame('Dokumen legalitas NIB tidak terbaca dengan jelas.', $this->organizer->rejection_reason);
    }

    public function test_admin_dapat_melihat_dan_mengunduh_dokumen_legalitas_eo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('legalitas.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $path = $file->store('organizer-documents', 'public');

        $this->organizer->update(['document_path' => $path]);

        $previewResponse = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.eo-verifications.document', $this->organizer));
        $previewResponse->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('content-disposition', 'inline'));

        $downloadResponse = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.eo-verifications.document', ['organizer' => $this->organizer, 'download' => 1]));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('content-disposition'));
    }

    public function test_review_event_dapat_diakses_dicari_difilter_dan_menyembunyikan_draft(): void
    {
        $this->organizer->update(['verification_status' => VerificationStatus::Verified]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Indonesia Comic Con 2026',
            'status' => EventStatus::PendingReview,
        ]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Event Draft Internal',
            'status' => EventStatus::Draft,
        ]);

        $indexResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.review-events.index'));
        $indexResponse->assertOk();
        $indexResponse->assertViewIs('admin.review-event.index');
        $indexResponse->assertSee('Indonesia Comic Con 2026');
        $indexResponse->assertDontSee('Event Draft Internal');

        $searchResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.review-events.index', [
            'search' => 'Comic Con',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Indonesia Comic Con 2026');

        $filterActive = $this->actingAs($this->admin, 'admin')->get(route('admin.review-events.index', [
            'status' => 'active',
        ]));
        $filterActive->assertOk();
        $filterActive->assertDontSee('Indonesia Comic Con 2026');
    }

    public function test_admin_dapat_melihat_detail_json_review_event(): void
    {
        $pendingEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Tech Expo Nusantara',
            'status' => EventStatus::PendingReview,
        ]);

        EventPosition::create([
            'event_id' => $pendingEvent->id,
            'name' => 'Liaison Officer',
            'description' => 'Mendampingi pembicara.',
            'requirements' => 'Komunikatif.',
            'quota' => 10,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.review-events.show', $pendingEvent));

        $response->assertOk();
        $response->assertJson([
            'id' => $pendingEvent->id,
            'title' => 'Tech Expo Nusantara',
            'status' => 'pending_review',
            'status_label' => 'Menunggu Review',
            'category' => 'MICE',
            'total_quota' => 10,
        ]);
    }

    public function test_admin_dapat_menyetujui_review_event_dan_mengirim_notifikasi(): void
    {
        Notification::fake();

        $pendingEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Festival Relawan Nasional',
            'status' => EventStatus::PendingReview,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.review-events.approve', $pendingEvent));

        $response->assertRedirect(route('admin.review-events.index'));
        $response->assertSessionHas('success');

        $pendingEvent->refresh();
        $this->assertSame(EventStatus::AwaitingPayment, $pendingEvent->status);
        $this->assertSame($this->admin->id, $pendingEvent->reviewed_by);
        $this->assertNotNull($pendingEvent->reviewed_at);

        Notification::assertSentTo($this->eoUser, EventApprovedNotification::class);
    }

    public function test_admin_dapat_menolak_review_event_dengan_alasan_dan_validasi_alasan_kosong(): void
    {
        Notification::fake();

        $pendingEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Konferensi Belum Lengkap',
            'status' => EventStatus::PendingReview,
        ]);

        $invalidResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.review-events.reject', $pendingEvent), [
                'alasan' => '',
            ]);
        $invalidResponse->assertSessionHasErrors('alasan');
        Notification::assertNothingSent();

        $rejectResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.review-events.reject', $pendingEvent), [
                'alasan' => 'Jadwal kegiatan dan surat izin acara belum dilampirkan.',
            ]);

        $rejectResponse->assertRedirect(route('admin.review-events.index'));
        $rejectResponse->assertSessionHas('success');

        $pendingEvent->refresh();
        $this->assertSame(EventStatus::Rejected, $pendingEvent->status);
        $this->assertSame('Jadwal kegiatan dan surat izin acara belum dilampirkan.', $pendingEvent->rejection_reason);

        Notification::assertSentTo($this->eoUser, EventRejectedNotification::class);
    }

    public function test_event_aktif_dapat_diakses_dan_tidak_membocorkan_event_non_aktif(): void
    {
        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Event Aktif Terpublikasi',
            'status' => EventStatus::Active,
            'published_at' => now(),
        ]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Event Draft Tersembunyi',
            'status' => EventStatus::Draft,
        ]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Event Menunggu Review',
            'status' => EventStatus::PendingReview,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.active-events.index'));

        $response->assertOk();
        $response->assertViewIs('admin.active-events.index');
        $response->assertSee('Event Aktif Terpublikasi');
        $response->assertDontSee('Event Draft Tersembunyi');
        $response->assertDontSee('Event Menunggu Review');
    }

    public function test_event_aktif_dapat_dicari_dan_difilter_berdasarkan_kategori_serta_status(): void
    {
        $sportCategory = EventCategory::factory()->create([
            'name' => 'Olahraga',
            'slug' => 'olahraga',
        ]);

        $activeEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Bandung Creative Summit',
            'city' => 'Bandung',
            'status' => EventStatus::Active,
            'registration_deadline' => now()->addDays(5),
        ]);

        Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $sportCategory->id,
            'title' => 'Jakarta Marathon 10K',
            'city' => 'Jakarta',
            'status' => EventStatus::Closed,
            'end_date' => now()->addDays(3),
        ]);

        $position = EventPosition::factory()->create([
            'event_id' => $activeEvent->id,
            'quota' => 12,
        ]);

        Application::create([
            'volunteer_profile_id' => $this->volunteerUser->volunteerProfile->id,
            'position_id' => $position->id,
            'status' => ApplicationStatus::Accepted,
        ]);

        $searchResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.active-events.index', [
            'search' => 'Bandung',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Bandung Creative Summit');
        $searchResponse->assertDontSee('Jakarta Marathon 10K');

        $categoryResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.active-events.index', [
            'category' => $sportCategory->id,
        ]));
        $categoryResponse->assertOk();
        $categoryResponse->assertSee('Jakarta Marathon 10K');
        $categoryResponse->assertDontSee('Bandung Creative Summit');

        $closedResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.active-events.index', [
            'status' => 'ditutup',
        ]));
        $closedResponse->assertOk();
        $closedResponse->assertSee('Jakarta Marathon 10K');
        $closedResponse->assertDontSee('Bandung Creative Summit');
    }

    public function test_detail_json_event_aktif_berhasil_dan_event_draft_mengembalikan_404(): void
    {
        $activeEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'AI & Cloud Conference',
            'status' => EventStatus::Active,
        ]);

        EventPosition::factory()->create([
            'event_id' => $activeEvent->id,
            'name' => 'Stage Crew',
            'quota' => 6,
        ]);

        $detailResponse = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.active-events.show', $activeEvent));
        $detailResponse->assertOk();
        $detailResponse->assertJson([
            'id' => $activeEvent->id,
            'title' => 'AI & Cloud Conference',
            'status' => 'active',
            'total_quota' => 6,
        ]);

        $draftEvent = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.active-events.show', $draftEvent))
            ->assertNotFound();
    }

    public function test_manajemen_pengguna_dapat_diakses_dicari_dan_difilter_berdasarkan_peran(): void
    {
        $indexResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.users.index'));
        $indexResponse->assertOk();
        $indexResponse->assertViewIs('admin.users.index');
        $indexResponse->assertSee('Budi Crew');
        $indexResponse->assertSee('Siti Organizer');

        $searchResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.users.index', [
            'search' => 'Budi',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Budi Crew');
        $searchResponse->assertDontSee('Siti Organizer');

        $filterEo = $this->actingAs($this->admin, 'admin')->get(route('admin.users.index', [
            'role' => 'eo',
        ]));
        $filterEo->assertOk();
        $filterEo->assertSee('Siti Organizer');
        $filterEo->assertDontSee('Budi Crew');
    }

    public function test_admin_dapat_melihat_detail_json_pengguna(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.users.show', $this->volunteerUser));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'data' => [
                'id' => $this->volunteerUser->id,
                'name' => 'Budi Crew',
                'email' => 'budi.crew@vola.id',
                'role' => 'volunteer',
                'status' => 'active',
                'details' => [
                    'institution' => 'Institut Teknologi Bandung',
                    'city' => 'Bandung',
                ],
            ],
        ]);
    }

    public function test_admin_dapat_menangguhkan_dan_mengaktifkan_pengguna_namun_tidak_sesama_admin(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.users.toggle-status', $this->volunteerUser))
            ->assertRedirect();

        $this->volunteerUser->refresh();
        $this->assertSame(UserStatus::Suspended, $this->volunteerUser->status);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.users.toggle-status', $this->volunteerUser))
            ->assertRedirect();

        $this->volunteerUser->refresh();
        $this->assertSame(UserStatus::Active, $this->volunteerUser->status);

        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.users.toggle-status', $otherAdmin))
            ->assertForbidden();
    }

    public function test_laporan_pengguna_dapat_diakses_dicari_dan_difilter_berdasarkan_status(): void
    {
        Report::create([
            'ticket_number' => 'RPT-2026-001',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Informasi Palsu',
            'description' => 'Lokasi acara tidak sesuai publikasi.',
            'status' => ReportStatus::Pending,
        ]);

        Report::create([
            'ticket_number' => 'RPT-2026-002',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Perilaku Tidak Pantas',
            'description' => 'Laporan sudah ditindaklanjuti.',
            'status' => ReportStatus::Resolved,
        ]);

        $indexResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index'));
        $indexResponse->assertOk();
        $indexResponse->assertViewIs('admin.reports.index');
        $indexResponse->assertSee('RPT-2026-001');
        $indexResponse->assertSee('RPT-2026-002');

        $searchResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', [
            'search' => 'RPT-2026-001',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('RPT-2026-001');
        $searchResponse->assertDontSee('RPT-2026-002');

        $filterPending = $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', [
            'status' => 'pending',
        ]));
        $filterPending->assertOk();
        $filterPending->assertSee('RPT-2026-001');
        $filterPending->assertDontSee('RPT-2026-002');
    }

    public function test_admin_dapat_melihat_detail_json_laporan_pengguna(): void
    {
        $report = Report::create([
            'ticket_number' => 'RPT-2026-010',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Sertifikat Tidak Diterbitkan',
            'description' => 'Sertifikat belum diterima setelah event selesai.',
            'status' => ReportStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.reports.show', $report));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'data' => [
                'id' => $report->id,
                'ticket_number' => 'RPT-2026-010',
                'reason' => 'Sertifikat Tidak Diterbitkan',
                'status' => 'pending',
            ],
        ]);
    }

    public function test_admin_dapat_menindaklanjuti_laporan_dengan_peringatan_dan_penolakan(): void
    {
        $warningReport = Report::create([
            'ticket_number' => 'RPT-2026-011',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Keterlambatan Koordinasi',
            'description' => 'Jadwal briefing berubah mendadak.',
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.reports.action', $warningReport), [
                'action' => 'warning',
                'admin_notes' => 'Peringatan resmi diberikan kepada EO.',
            ])
            ->assertRedirect();

        $warningReport->refresh();
        $this->assertSame(ReportStatus::Resolved, $warningReport->status);
        $this->assertSame('Diberikan Peringatan Resmi', $warningReport->action_taken);
        $this->assertSame($this->admin->id, $warningReport->resolved_by);

        $rejectReport = Report::create([
            'ticket_number' => 'RPT-2026-012',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Aduan Tidak Relevan',
            'description' => 'Tidak disertai bukti pendukung.',
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.reports.action', $rejectReport), [
                'action' => 'reject',
                'admin_notes' => 'Bukti tidak mencukupi.',
            ])
            ->assertRedirect();

        $rejectReport->refresh();
        $this->assertSame(ReportStatus::Rejected, $rejectReport->status);
        $this->assertSame('Laporan Ditolak (Tidak Terbukti)', $rejectReport->action_taken);
    }

    public function test_admin_dapat_menangguhkan_akun_terlapor_dengan_atau_tanpa_catatan(): void
    {
        $report = Report::create([
            'ticket_number' => 'RPT-2026-013',
            'reporter_id' => $this->volunteerUser->id,
            'reported_id' => $this->eoUser->id,
            'reason' => 'Penipuan Event',
            'description' => 'Event fiktif yang merugikan relawan.',
            'status' => ReportStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.reports.action', $report), [
                'action' => 'suspend',
                'admin_notes' => '',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $report->refresh();
        $this->eoUser->refresh();

        $this->assertSame(ReportStatus::Resolved, $report->status);
        $this->assertSame('Akun Ditangguhkan', $report->action_taken);
        $this->assertSame(UserStatus::Suspended, $this->eoUser->status);
    }

    public function test_data_transaksi_dapat_diakses_dicari_dan_difilter_serta_metrik_akurat(): void
    {
        $event = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'VOLA Summit 2026',
            'status' => EventStatus::Active,
        ]);

        Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-001',
            'amount' => 450000,
            'status' => PaymentStatus::Paid,
            'payment_type' => 'qris',
            'paid_at' => now(),
        ]);

        Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-002',
            'amount' => 300000,
            'status' => PaymentStatus::Pending,
        ]);

        $indexResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.transactions.index'));
        $indexResponse->assertOk();
        $indexResponse->assertViewIs('admin.transactions.index');
        $indexResponse->assertSee('INV-2026-001');
        $indexResponse->assertSee('INV-2026-002');
        $indexResponse->assertViewHas('stats', function (array $stats): bool {
            return $stats['total_volume'] === 450000
                && $stats['successful_count'] === 1
                && $stats['pending_count'] === 1;
        });

        $searchResponse = $this->actingAs($this->admin, 'admin')->get(route('admin.transactions.index', [
            'search' => 'INV-2026-001',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('INV-2026-001');
        $searchResponse->assertDontSee('INV-2026-002');

        $filterPaid = $this->actingAs($this->admin, 'admin')->get(route('admin.transactions.index', [
            'status' => 'lunas',
        ]));
        $filterPaid->assertOk();
        $filterPaid->assertSee('INV-2026-001');
        $filterPaid->assertDontSee('INV-2026-002');
    }

    public function test_transaksi_expired_failed_dan_cancelled_konsisten_berlabel_dibatalkan(): void
    {
        $event = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'status' => EventStatus::Active,
        ]);

        $expiredTx = Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-EXP',
            'status' => PaymentStatus::Expired,
        ]);

        $failedTx = Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-FAIL',
            'status' => PaymentStatus::Failed,
        ]);

        $cancelledTx = Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-CXL',
            'status' => PaymentStatus::Cancelled,
        ]);

        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.transactions.index', [
            'status' => 'dibatalkan',
        ]));

        $response->assertOk();
        $response->assertSee('INV-2026-EXP');
        $response->assertSee('INV-2026-FAIL');
        $response->assertSee('INV-2026-CXL');
        $response->assertSee('Dibatalkan');
        $response->assertDontSee('>Expired<', false);

        foreach ([$expiredTx, $failedTx, $cancelledTx] as $tx) {
            $this->actingAs($this->admin, 'admin')
                ->getJson(route('admin.transactions.show', $tx))
                ->assertOk()
                ->assertJson([
                    'id' => $tx->id,
                    'status_label' => 'Dibatalkan',
                ]);
        }
    }

    public function test_admin_dapat_melihat_detail_json_serta_mengunduh_invoice_dan_laporan_transaksi(): void
    {
        $event = Event::factory()->create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'title' => 'Festival Kreatif Indonesia',
            'status' => EventStatus::Active,
        ]);

        $tx = Payment::factory()->create([
            'event_id' => $event->id,
            'invoice_number' => 'INV-2026-099',
            'amount' => 500000,
            'status' => PaymentStatus::Paid,
            'payment_type' => 'qris',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.transactions.show', $tx))
            ->assertOk()
            ->assertJson([
                'id' => $tx->id,
                'invoice_number' => 'INV-2026-099',
                'amount' => 500000,
                'status' => 'paid',
            ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.transactions.download-invoice', $tx))
            ->assertOk()
            ->assertSee('INVOICE RESMI')
            ->assertSee('INV-2026-099');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.transactions.download-report', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('REKAPITULASI TRANSAKSI');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.transactions.download-csv', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.transactions.download-excel', ['month' => now()->format('Y-m')]))
            ->assertOk();
    }

    public function test_transisi_status_verifikasi_eo_tidak_mengubah_akun_non_pending(): void
    {
        $this->organizer->update([
            'verification_status' => VerificationStatus::Verified,
            'verified_by' => $this->admin->id,
            'verified_at' => now(),
        ]);

        $rejectVerifiedResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.reject', $this->organizer), [
                'alasan' => 'Mencoba menolak EO yang sudah verified.',
            ]);

        $rejectVerifiedResponse->assertRedirect();
        $rejectVerifiedResponse->assertSessionHas('error');

        $this->organizer->refresh();
        $this->assertSame(VerificationStatus::Verified, $this->organizer->verification_status);

        $rejectedOrganizer = OrganizerProfile::factory()->create([
            'user_id' => User::factory()->create(['role' => UserRole::Eo])->id,
            'verification_status' => VerificationStatus::Rejected,
            'rejection_reason' => 'Alasan sebelumnya',
        ]);

        $approveRejectedResponse = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.approve', $rejectedOrganizer));

        $approveRejectedResponse->assertRedirect();
        $approveRejectedResponse->assertSessionHas('error');

        $rejectedOrganizer->refresh();
        $this->assertSame(VerificationStatus::Rejected, $rejectedOrganizer->verification_status);
    }

    public function test_validasi_keamanan_dasar_xss_dan_sql_injection_pada_modul_admin(): void
    {
        $sqliPayload = "' OR '1'='1; --";

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.eo-verifications', ['search' => $sqliPayload]))
            ->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.users.index', ['search' => $sqliPayload]))
            ->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.transactions.index', ['search' => $sqliPayload]))
            ->assertOk();

        $xssReason = "<script>alert('xss-admin')</script>";

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.eo-verifications.reject', $this->organizer), [
                'alasan' => $xssReason,
            ])
            ->assertRedirect();

        $indexHtml = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.eo-verifications', ['status' => 'rejected']));

        $indexHtml->assertOk();
        $indexHtml->assertDontSee($xssReason, false);
    }
}
