<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function createCrewUserWithProfile(array $userAttrs = [], array $profileAttrs = []): array
{
    $user = User::factory()->volunteer()->create(array_merge([
        'name' => 'adheeee',
    ], $userAttrs));

    $profile = VolunteerProfile::factory()->create(array_merge([
        'user_id' => $user->id,
        'city' => 'Depok',
    ], $profileAttrs));

    return [$user, $profile];
}

test('event saya hanya menampilkan lamaran accepted beserta kode identitas CRW', function () {
    [$user, $profile] = createCrewUserWithProfile();
    $organizer = OrganizerProfile::factory()->verified()->create();

    $acceptedEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Konser Musik Depok',
        'start_date' => now()->addDays(5),
        'end_date' => now()->addDays(6),
    ]);
    $acceptedPos = EventPosition::factory()->create(['event_id' => $acceptedEvent->id]);
    $acceptedApp = Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $acceptedPos->id,
        'status' => ApplicationStatus::Accepted,
    ]);

    $pendingEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Seminar Belum Diterima',
    ]);
    $pendingPos = EventPosition::factory()->create(['event_id' => $pendingEvent->id]);
    Application::factory()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $pendingPos->id,
        'status' => ApplicationStatus::Pending,
    ]);

    $rejectedEvent = Event::factory()->active()->create([
        'organizer_id' => $organizer->id,
        'title' => 'Festival Ditolak',
    ]);
    $rejectedPos = EventPosition::factory()->create(['event_id' => $rejectedEvent->id]);
    Application::factory()->rejected()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $rejectedPos->id,
    ]);

    $expectedCrewId = 'CRW-'.str_pad((string) $acceptedApp->id, 5, '0', STR_PAD_LEFT);

    $this->actingAs($user)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertSee('Konser Musik Depok')
        ->assertSee($expectedCrewId)
        ->assertSee('Akan Datang')
        ->assertDontSee('Seminar Belum Diterima')
        ->assertDontSee('Festival Ditolak');
});

test('riwayat menolak unduhan sertifikat untuk lamaran yang belum diterima', function () {
    [$user, $profile] = createCrewUserWithProfile();
    $organizer = OrganizerProfile::factory()->verified()->create();
    $event = Event::factory()->active()->create(['organizer_id' => $organizer->id]);
    $position = EventPosition::factory()->create(['event_id' => $event->id]);

    $rejectedApp = Application::factory()->rejected()->create([
        'volunteer_profile_id' => $profile->id,
        'position_id' => $position->id,
    ]);

    $this->actingAs($user)
        ->get(route('history.downloadCertificate', ['id' => $rejectedApp->id]))
        ->assertNotFound();
});

test('profil crew dapat menyimpan daftar keahlian dan keahlian kustom tanpa duplikasi', function () {
    [$user, $profile] = createCrewUserWithProfile();

    $this->actingAs($user)
        ->from(route('crew.profile.show'))
        ->put(route('crew.profile.update.skills'), [
            'skills' => ['MC / Host', 'Desain Grafis', 'MC / Host'],
            'custom_skill' => 'Stage Management',
        ])
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHas('status', 'Keahlian berhasil diperbarui.');

    expect($profile->fresh()->skills)->toBe(['MC / Host', 'Desain Grafis', 'Stage Management']);
});

test('profil crew memvalidasi format unggahan CV dan dapat mengunggah serta menghapus dokumen', function () {
    Storage::fake('public');
    [$user, $profile] = createCrewUserWithProfile();

    $invalidFile = UploadedFile::fake()->createWithContent('catatan.txt', 'teks biasa');
    $this->actingAs($user)
        ->postJson(route('crew.profile.documents.upload'), [
            'type' => 'cv_path',
            'file' => $invalidFile,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    $validPdf = UploadedFile::fake()->createWithContent('cv-adheeee.pdf', "%PDF-1.4\n%%EOF");
    $uploadResponse = $this->actingAs($user)
        ->postJson(route('crew.profile.documents.upload'), [
            'type' => 'cv_path',
            'file' => $validPdf,
        ]);

    $uploadResponse->assertOk()->assertJson([
        'success' => true,
        'message' => 'File berhasil diunggah!',
    ]);

    $storedPath = $profile->fresh()->cv_path;
    expect($storedPath)->not->toBeNull();
    Storage::disk('public')->assertExists($storedPath);

    $this->actingAs($user->fresh())
        ->delete(route('crew.profile.documents.delete', 'cv_path'))
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHas('status', 'File berhasil dihapus.');

    expect($profile->fresh()->cv_path)->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

test('pengaturan crew memvalidasi email duplikat, memperbarui kata sandi valid, dan membatasi akses lintas role', function () {
    $existingOther = User::factory()->volunteer()->create(['email' => 'terpakai@example.com']);
    [$user] = createCrewUserWithProfile([
        'password' => Hash::make('SandiLama123'),
    ]);

    $this->actingAs($user)
        ->from(route('settings.index'))
        ->put(route('settings.update.email'), ['email' => $existingOther->email])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors('email');

    $this->actingAs($user)
        ->from(route('settings.index'))
        ->put(route('settings.update.password'), [
            'current_password' => 'SandiLama123',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

    expect(Hash::check('SandiBaru123', $user->fresh()->password))->toBeTrue();

    auth()->guard('crew')->logout();
    $eoUser = User::factory()->eo()->create();
    foreach (['my-events.index', 'history.index', 'crew.profile.show', 'settings.index'] as $routeName) {
        $this->actingAs($eoUser, 'eo')->get(route($routeName))->assertForbidden();
    }
});
