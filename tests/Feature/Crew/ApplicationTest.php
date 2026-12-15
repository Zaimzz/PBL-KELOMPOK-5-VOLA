<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;

function setupVolunteerWithEvent(): array
{
    $eo = User::factory()->eo()->create();
    $eoProfile = OrganizerProfile::factory()->create(['user_id' => $eo->id]);
    $event = Event::factory()->active()->for($eoProfile, 'organizer')->create();
    $position = EventPosition::factory()->for($event)->create(['quota' => 5]);

    $volunteer = User::factory()->volunteer()->create();
    $volProfile = VolunteerProfile::factory()->create(['user_id' => $volunteer->id]);

    return [$volunteer, $volProfile, $position, $event];
}

test('volunteer dapat mengajukan lamaran baru', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Saya sangat termotivasi untuk berkontribusi pada event ini dengan kemampuan komunikasi yang baik.',
        'experience' => 'Pernah menjadi LO di festival kampus 2025',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Lamaran berhasil diajukan! Silakan pantau status di menu "Lamaran Saya".',
        ]);

    $this->assertDatabaseHas('applications', [
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending->value,
        'cover_letter' => 'Saya sangat termotivasi untuk berkontribusi pada event ini dengan kemampuan komunikasi yang baik.',
    ]);
});

test('penolakan lamaran duplikat saat status masih pending', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Mencoba melamar lagi untuk posisi yang sama.',
    ]);

    $response->assertStatus(409)
        ->assertJson([
            'success' => false,
            'message' => 'Anda sudah melamar untuk posisi ini.',
        ]);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->where('position_id', $position->id)->count())->toBe(1);
});

test('penolakan pengajuan ulang setelah lamaran berstatus rejected tanpa SQL unique constraint exception', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    Application::factory()->rejected()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
    ]);

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Mencoba melamar kembali setelah sebelumnya ditolak.',
    ]);

    $response->assertStatus(409)
        ->assertJson([
            'success' => false,
            'message' => 'Anda sudah melamar untuk posisi ini.',
        ]);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->where('position_id', $position->id)->count())->toBe(1);
});

test('penolakan pengajuan ulang setelah lamaran berstatus withdrawn tanpa SQL unique constraint exception', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    Application::factory()->withdrawn()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
    ]);

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Mencoba melamar kembali setelah membatalkan lamaran.',
    ]);

    $response->assertStatus(409)
        ->assertJson([
            'success' => false,
            'message' => 'Anda sudah melamar untuk posisi ini.',
        ]);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->where('position_id', $position->id)->count())->toBe(1);
});

test('volunteer tidak dapat melamar event yang sudah ditutup', function () {
    [$volunteer, , $position, $event] = setupVolunteerWithEvent();
    $event->update(['status' => EventStatus::Closed]);

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Saya ingin tetap melamar walau pendaftaran sudah ditutup.',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Event ini sedang tidak menerima pendaftaran.',
        ]);

    expect(Application::count())->toBe(0);
});

test('volunteer tidak dapat melamar setelah batas pendaftaran lewat', function () {
    [$volunteer, , $position, $event] = setupVolunteerWithEvent();
    $event->update([
        'status' => EventStatus::Active,
        'registration_deadline' => now()->subDay()->toDateString(),
    ]);

    $response = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position->id,
        'motivation' => 'Saya ingin melamar setelah deadline yang sudah lewat.',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Batas pendaftaran event ini sudah lewat.',
        ]);

    expect(Application::count())->toBe(0);
});

test('volunteer dapat melihat halaman lamaran saya dengan status resmi', function () {
    [$volunteer, $volProfile, $position, $event] = setupVolunteerWithEvent();

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
        'applied_at' => now(),
    ]);

    $response = $this->actingAs($volunteer)->get(route('applications.index'));

    $response->assertOk()
        ->assertSee('Lamaran Saya')
        ->assertSee('Menunggu Seleksi')
        ->assertDontSee('Sedang Diproses');
});

test('crew tidak melihat lamaran volunteer lain di halaman lamaran saya', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();
    $otherVolunteer = User::factory()->volunteer()->create();
    $otherProfile = VolunteerProfile::factory()->create(['user_id' => $otherVolunteer->id]);

    Application::factory()->create([
        'volunteer_profile_id' => $otherProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    $response = $this->actingAs($volunteer)->get(route('applications.index'));

    $response->assertOk()
        ->assertSee('Belum Ada Lamaran');
});

test('volunteer dapat mengunduh bukti penerimaan saat lamaran diterima', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    $application = Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Accepted,
        'applied_at' => now(),
    ]);

    $response = $this->actingAs($volunteer)->get(route('applications.download-acceptance', $application->id));

    $response->assertOk()
        ->assertSee('BUKTI PENERIMAAN LAMARAN')
        ->assertSee('Cetak PDF')
        ->assertSee($volunteer->name);
});

test('volunteer tidak dapat mengunduh bukti penerimaan saat lamaran masih pending', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    $application = Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
        'applied_at' => now(),
    ]);

    $response = $this->actingAs($volunteer)->get(route('applications.download-acceptance', $application->id));

    $response->assertSessionHasErrors('error');
});

test('halaman lamaran saya menampilkan lihat detail event dan unduh bukti penerimaan saat diterima', function () {
    [$volunteer, $volProfile, $position] = setupVolunteerWithEvent();

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Accepted,
        'applied_at' => now(),
    ]);

    $response = $this->actingAs($volunteer)->get(route('applications.index'));

    $response->assertOk()
        ->assertSee('Lihat Detail Event')
        ->assertSee('Unduh Bukti Penerimaan')
        ->assertDontSee('Batalkan Lamaran');
});

test('volunteer dapat mendaftar posisi berbeda dalam satu event yang sama', function () {
    [$volunteer, $volProfile, $position1, $event] = setupVolunteerWithEvent();
    $position2 = EventPosition::factory()->for($event)->create(['name' => 'Koordinator Lapangan', 'quota' => 3]);

    // Lamar posisi 1
    $response1 = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position1->id,
        'motivation' => 'Motivasi yang cukup panjang untuk posisi pertama.',
    ]);
    $response1->assertOk()->assertJson(['success' => true]);

    // Lamar posisi 2 di event yang sama
    $response2 = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position2->id,
        'motivation' => 'Motivasi yang cukup panjang untuk posisi kedua di event yang sama.',
    ]);
    $response2->assertOk()->assertJson(['success' => true]);

    // Coba lamar posisi 1 lagi (harus ditolak 409)
    $response3 = $this->actingAs($volunteer)->postJson(route('applications.store'), [
        'position_id' => $position1->id,
        'motivation' => 'Mencoba melamar lagi posisi pertama yang sama.',
    ]);
    $response3->assertStatus(409)->assertJson(['success' => false]);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->count())->toBe(2);
});

test('crew accepted tetap dapat membuka detail event yang sudah selesai', function () {
    [$volunteer, $volProfile, $position, $event] = setupVolunteerWithEvent();
    $event->update([
        'status' => EventStatus::Finished,
        'published_at' => now()->subMonth(),
        'start_date' => now()->subMonth(),
        'end_date' => now()->subMonth()->addDay(),
        'registration_deadline' => now()->subMonth()->subDays(2),
    ]);

    Application::factory()->accepted()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
    ]);

    $response = $this->actingAs($volunteer)->get(route('events.detail', $event->id));

    $response->assertOk()
        ->assertSee('Event Selesai')
        ->assertSee($event->title);

    $otherVolunteer = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $otherVolunteer->id]);

    $this->actingAs($otherVolunteer)
        ->get(route('events.detail', $event->id))
        ->assertNotFound();
});

test('halaman detail event menandai posisi yang sudah dilamar', function () {
    [$volunteer, $volProfile, $position, $event] = setupVolunteerWithEvent();

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
        'applied_at' => now(),
    ]);

    $response = $this->actingAs($volunteer)->get(route('events.detail', $event->id));

    $response->assertOk()
        ->assertSee('Sudah Dilamar')
        ->assertSee('Anda sudah melamar posisi ini');
});

test('crew yang sudah melamar tetap dapat membuka detail event walau deadline lewat atau ditutup', function () {
    [$volunteer, $volProfile, $position, $event] = setupVolunteerWithEvent();
    $event->update([
        'status' => EventStatus::Active,
        'published_at' => now()->subMonth(),
        'registration_deadline' => now()->subDays(3),
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
        'applied_at' => now()->subDays(5),
    ]);

    $response = $this->actingAs($volunteer)
        ->get(route('events.detail', ['event' => $event->id, 'from' => 'applications']));

    $response->assertOk()
        ->assertSee('Pendaftaran Ditutup')
        ->assertSee('Kembali ke Lamaran Saya')
        ->assertSee('Sudah Dilamar');

    $event->update(['status' => EventStatus::Closed]);

    $closedResponse = $this->actingAs($volunteer)
        ->get(route('events.detail', ['event' => $event->id, 'from' => 'applications']));

    $closedResponse->assertOk()
        ->assertSee('Pendaftaran Ditutup')
        ->assertSee($event->title);

    $otherVolunteer = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $otherVolunteer->id]);

    $this->actingAs($otherVolunteer)
        ->get(route('events.detail', $event->id))
        ->assertNotFound();
});

test('crew yang sudah diterima di suatu event tidak bisa melamar posisi lain di event yang sama', function () {
    [$volunteer, $volProfile, $position1, $event] = setupVolunteerWithEvent();
    $position2 = EventPosition::factory()->for($event)->create([
        'name' => 'Dokumentasi',
        'quota' => 5,
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $position1->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    // 1. Web JSON endpoint harus menolak dengan 409
    $this->actingAs($volunteer, 'crew')
        ->postJson(route('applications.store'), [
            'position_id' => $position2->id,
            'motivation' => 'Saya ingin mencoba melamar posisi lain di event yang sama.',
        ])
        ->assertStatus(409)
        ->assertJson(['success' => false]);

    // 2. Web form endpoint harus menolak dengan error validasi
    $this->actingAs($volunteer, 'crew')
        ->post(route('applications.store'), [
            'position_id' => $position2->id,
            'motivation' => 'Saya ingin mencoba melamar posisi lain di event yang sama.',
        ])
        ->assertSessionHasErrors('position_id');

    // 3. REST API v1 juga harus menolak dengan 409
    $token = $volunteer->createToken('test')->plainTextToken;
    $this->withToken($token)
        ->withHeader('Idempotency-Key', 'test-accepted-event-lock')
        ->postJson(route('api.v1.applications.store'), [
            'position_id' => $position2->id,
            'motivation' => 'Saya ingin mencoba melamar posisi lain di event yang sama.',
        ])
        ->assertStatus(409);

    // 4. Halaman detail event menampilkan status sudah diterima & menonaktifkan posisi lain
    $this->actingAs($volunteer, 'crew')
        ->get(route('events.detail', $event->id))
        ->assertOk()
        ->assertSee('Anda sudah diterima di event ini')
        ->assertSee('Lihat di Event Saya')
        ->assertSee('Tidak Tersedia')
        ->assertDontSee('<span>Ajukan Lamaran Volunteer</span>', false);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->count())->toBe(1);
});

test('crew yang sudah diterima di event A tetap bisa melamar di event B yang berbeda', function () {
    [$volunteer, $volProfile, $positionA, $eventA] = setupVolunteerWithEvent();
    [, , $positionB, $eventB] = setupVolunteerWithEvent();

    $eventA->update([
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'registration_deadline' => now()->addDays(5)->toDateString(),
    ]);
    $eventB->update([
        'start_date' => now()->addDays(25)->toDateString(),
        'end_date' => now()->addDays(26)->toDateString(),
        'registration_deadline' => now()->addDays(20)->toDateString(),
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $positionA->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $this->actingAs($volunteer, 'crew')
        ->postJson(route('applications.store'), [
            'position_id' => $positionB->id,
            'motivation' => 'Saya ingin berkontribusi juga pada event berbeda ini.',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Application::where('volunteer_profile_id', $volProfile->id)->count())->toBe(2);
});

test('crew tidak bisa melamar event baru jika sudah melamar event lain di tanggal yang sama', function () {
    [$volunteer, $volProfile, $positionA, $eventA] = setupVolunteerWithEvent();
    [, , $positionB, $eventB] = setupVolunteerWithEvent();

    $eventA->update([
        'title' => 'Konser Akhir Tahun Malang',
        'start_date' => now()->addDays(15)->toDateString(),
        'end_date' => now()->addDays(16)->toDateString(),
        'registration_deadline' => now()->addDays(10)->toDateString(),
    ]);
    $eventB->update([
        'title' => 'Festival Kuliner Surabaya',
        'start_date' => now()->addDays(16)->toDateString(),
        'end_date' => now()->addDays(17)->toDateString(),
        'registration_deadline' => now()->addDays(10)->toDateString(),
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $positionA->id,
        'status' => ApplicationStatus::Pending,
    ]);

    // 1. Web JSON menolak dengan 409 dan menyebut nama event yang bentrok
    $this->actingAs($volunteer, 'crew')
        ->postJson(route('applications.store'), [
            'position_id' => $positionB->id,
            'motivation' => 'Motivasi melamar di event yang tanggalnya bentrok.',
        ])
        ->assertStatus(409)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn (string $msg) => str_contains($msg, 'Konser Akhir Tahun Malang'));

    // 2. REST API v1 menolak dengan 409
    $token = $volunteer->createToken('test-conflict')->plainTextToken;
    $this->withToken($token)
        ->withHeader('Idempotency-Key', 'test-date-conflict-key')
        ->postJson(route('api.v1.applications.store'), [
            'position_id' => $positionB->id,
            'motivation' => 'Motivasi melamar di event yang tanggalnya bentrok.',
        ])
        ->assertStatus(409);

    // 3. Halaman detail event mengirim pesan bentrok tanggal untuk pop-up UI
    $this->actingAs($volunteer, 'crew')
        ->get(route('events.detail', $eventB->id))
        ->assertOk()
        ->assertViewHas('eventData', fn (array $data) => is_string($data['date_conflict_message'] ?? null)
            && str_contains($data['date_conflict_message'], 'Konser Akhir Tahun Malang'));
});

test('crew tetap bisa melamar event di tanggal yang sama jika lamaran event sebelumnya ditolak atau dibatalkan', function (ApplicationStatus $previousStatus) {
    [$volunteer, $volProfile, $positionA, $eventA] = setupVolunteerWithEvent();
    [, , $positionB, $eventB] = setupVolunteerWithEvent();

    $sameDate = now()->addDays(18)->toDateString();
    $eventA->update([
        'start_date' => $sameDate,
        'end_date' => $sameDate,
        'registration_deadline' => now()->addDays(10)->toDateString(),
    ]);
    $eventB->update([
        'start_date' => $sameDate,
        'end_date' => $sameDate,
        'registration_deadline' => now()->addDays(10)->toDateString(),
    ]);

    Application::factory()->create([
        'volunteer_profile_id' => $volProfile->id,
        'position_id' => $positionA->id,
        'status' => $previousStatus,
    ]);

    $this->actingAs($volunteer, 'crew')
        ->postJson(route('applications.store'), [
            'position_id' => $positionB->id,
            'motivation' => 'Lamaran sebelumnya tidak aktif sehingga jadwal saya tersedia.',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);
})->with([
    'ditolak' => ApplicationStatus::Rejected,
    'dibatalkan' => ApplicationStatus::Withdrawn,
]);
