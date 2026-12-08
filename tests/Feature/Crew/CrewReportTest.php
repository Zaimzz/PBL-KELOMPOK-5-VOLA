<?php

namespace Tests\Feature\Crew;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Report;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrewReportTest extends TestCase
{
    use RefreshDatabase;

    private function createVolunteer(array $userAttributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Active,
        ], $userAttributes));

        VolunteerProfile::factory()->create(['user_id' => $user->id]);

        return $user;
    }

    private function createEoWithEvent(): array
    {
        $eoUser = User::factory()->create([
            'role' => UserRole::Eo,
            'status' => UserStatus::Active,
        ]);

        $organizer = OrganizerProfile::factory()->verified()->create([
            'user_id' => $eoUser->id,
        ]);

        $event = Event::factory()->active()->create([
            'organizer_id' => $organizer->id,
        ]);

        return [$eoUser, $organizer, $event];
    }

    public function test_crew_can_submit_report_against_eo_for_an_event(): void
    {
        Storage::fake('public');

        $crew = $this->createVolunteer();
        [$eoUser, $organizer, $event] = $this->createEoWithEvent();

        $file = UploadedFile::fake()->create('bukti.pdf', 500, 'application/pdf');

        $response = $this->actingAs($crew)->post(route('crew.reports.store'), [
            'event_id' => $event->id,
            'reason' => 'Penipuan / Ketidaksesuaian Informasi Event',
            'description' => 'Event tidak menyediakan konsumsi dan akomodasi seperti yang dijanjikan pada deskripsi.',
            'evidence' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $crew->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Penipuan / Ketidaksesuaian Informasi Event',
            'status' => ReportStatus::Pending->value,
        ]);

        $report = Report::where('reporter_id', $crew->id)->first();
        $this->assertNotNull($report);
        $this->assertStringStartsWith('REP-', $report->ticket_number);
        $this->assertStringContainsString($event->title, $report->description);
        $this->assertNotNull($report->evidence_path);
        Storage::disk('public')->assertExists($report->evidence_path);
    }

    public function test_crew_cannot_submit_report_without_required_fields(): void
    {
        $crew = $this->createVolunteer();

        $response = $this->actingAs($crew)->post(route('crew.reports.store'), [
            'reason' => '',
            'description' => 'Pendek',
        ]);

        $response->assertSessionHasErrors(['reason', 'description']);
    }

    public function test_crew_cannot_report_themselves(): void
    {
        $crew = $this->createVolunteer();

        $response = $this->actingAs($crew)->post(route('crew.reports.store'), [
            'reported_id' => $crew->id,
            'reason' => 'Lainnya',
            'description' => 'Mencoba melaporkan diri sendiri dengan sengaja untuk uji sistem.',
        ]);

        $response->assertSessionHasErrors(['reported_id']);
    }

    public function test_suspended_crew_is_automatically_logged_out_by_middleware(): void
    {
        $crew = $this->createVolunteer(['status' => UserStatus::Suspended]);

        $response = $this->actingAs($crew)->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_event_detail_shows_existing_report_status_only_to_reporting_crew(): void
    {
        $crewA = $this->createVolunteer();
        $crewB = $this->createVolunteer();
        [$eoUser, $organizer, $event] = $this->createEoWithEvent();

        $report = Report::create([
            'ticket_number' => 'REP-20261206-TEST1',
            'reporter_id' => $crewA->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Penipuan / Ketidaksesuaian Informasi Event',
            'description' => 'Informasi jadwal dan lokasi event tidak sesuai dengan kenyataan.',
            'status' => ReportStatus::Pending,
        ]);

        $responseA = $this->actingAs($crewA)->get(route('events.detail', $event));
        $responseA->assertOk();
        $responseA->assertSee('Laporan Diproses');
        $responseA->assertSee($report->ticket_number);

        $responseB = $this->actingAs($crewB)->get(route('events.detail', $event));
        $responseB->assertOk();
        $responseB->assertSee('Laporkan EO / Event');
        $responseB->assertDontSee($report->ticket_number);
    }

    public function test_crew_cannot_submit_duplicate_active_report_against_same_eo(): void
    {
        $crew = $this->createVolunteer();
        [$eoUser, $organizer, $event] = $this->createEoWithEvent();

        Report::create([
            'ticket_number' => 'REP-20261206-ACTV1',
            'reporter_id' => $crew->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Lainnya',
            'description' => 'Laporan aktif pertama yang masih menunggu peninjauan tim admin.',
            'status' => ReportStatus::Pending,
        ]);

        $response = $this->actingAs($crew)->postJson(route('crew.reports.store'), [
            'event_id' => $event->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Lainnya',
            'description' => 'Mencoba mengirim laporan kedua saat laporan pertama masih diproses.',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame(1, Report::where('reporter_id', $crew->id)->count());
    }

    public function test_crew_can_submit_new_report_after_previous_report_is_resolved(): void
    {
        $crew = $this->createVolunteer();
        [$eoUser, $organizer, $event] = $this->createEoWithEvent();

        Report::create([
            'ticket_number' => 'REP-20261206-RSLV1',
            'reporter_id' => $crew->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Lainnya',
            'description' => 'Laporan sebelumnya yang sudah selesai ditindaklanjuti oleh admin.',
            'status' => ReportStatus::Resolved,
            'action_taken' => 'Diberikan Peringatan Resmi',
            'admin_notes' => 'Penyelenggara telah diberikan peringatan.',
            'resolved_at' => now(),
        ]);

        $detailResponse = $this->actingAs($crew)->get(route('events.detail', $event));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Laporan Selesai');

        $response = $this->actingAs($crew)->postJson(route('crew.reports.store'), [
            'event_id' => $event->id,
            'reported_id' => $eoUser->id,
            'reason' => 'Pembatalan Sepihak Tanpa Kejelasan',
            'description' => 'Kejadian pelanggaran baru terjadi setelah laporan sebelumnya selesai.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('report.status', ReportStatus::Pending->value)
            ->assertJsonPath('report.is_active', true);

        $this->assertSame(2, Report::where('reporter_id', $crew->id)->count());
    }
}
