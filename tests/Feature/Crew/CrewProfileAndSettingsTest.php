<?php

use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('crew dapat melihat dan memperbarui biodata serta validasi input pada edit profil', function () {
    $crew = User::factory()->volunteer()->create(['name' => 'Nama Awal']);
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id, 'city' => 'Depok']);

    $this->actingAs($crew, 'crew')
        ->get(route('crew.profile.edit'))
        ->assertOk()
        ->assertViewIs('crew.profile-edit');

    $this->actingAs($crew, 'crew')
        ->from(route('crew.profile.edit'))
        ->put(route('crew.profile.update'), [
            'name' => '',
            'phone' => 'abc',
        ])
        ->assertRedirect(route('crew.profile.edit'))
        ->assertSessionHasErrors(['name', 'phone']);

    $this->actingAs($crew, 'crew')
        ->put(route('crew.profile.update'), [
            'name' => 'Adhe Crew Update',
            'phone' => '081234567890',
            'institution' => 'Politeknik Negeri',
            'city' => 'Malang',
            'bio' => 'Siap membantu event kampus dan konser musik.',
        ])
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHas('status', 'Profil berhasil diperbarui.');

    expect($crew->fresh()->name)->toBe('Adhe Crew Update');
    expect($profile->fresh()->institution)->toBe('Politeknik Negeri');
    expect($profile->fresh()->city)->toBe('Malang');
});

test('crew dapat mengelola keahlian tanpa duplikasi dan memvalidasi batas maksimal 20 keahlian', function () {
    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $this->actingAs($crew, 'crew')
        ->from(route('crew.profile.show'))
        ->put(route('crew.profile.update.skills'), [
            'skills' => ['MC / Host', 'Stage Crew', 'MC / Host'],
            'custom_skill' => 'Ticketing',
        ])
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHas('status', 'Keahlian berhasil diperbarui.');

    expect($profile->fresh()->skills)->toBe(['MC / Host', 'Stage Crew', 'Ticketing']);

    $tooManySkills = array_map(fn (int $i) => "Skill {$i}", range(1, 21));

    $this->actingAs($crew, 'crew')
        ->from(route('crew.profile.show'))
        ->put(route('crew.profile.update.skills'), ['skills' => $tooManySkills])
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHasErrors('skills');
});

test('crew dapat upload dan hapus portofolio serta menolak tipe dokumen tidak valid', function () {
    Storage::fake('public');

    $crew = User::factory()->volunteer()->create();
    $profile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $invalidFile = UploadedFile::fake()->createWithContent('malware.txt', 'isi teks');

    $this->actingAs($crew, 'crew')
        ->postJson(route('crew.profile.documents.upload'), [
            'type' => 'portfolio_path',
            'file' => $invalidFile,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    $validPdf = UploadedFile::fake()->createWithContent('portofolio.pdf', "%PDF-1.4\n%%EOF");

    $this->actingAs($crew, 'crew')
        ->postJson(route('crew.profile.documents.upload'), [
            'type' => 'portfolio_path',
            'file' => $validPdf,
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'File berhasil diunggah!',
        ]);

    $storedPath = $profile->fresh()->portfolio_path;
    expect($storedPath)->not->toBeNull();
    Storage::disk('public')->assertExists($storedPath);

    $this->actingAs($crew->fresh(), 'crew')
        ->delete(route('crew.profile.documents.delete', 'portfolio_path'))
        ->assertRedirect(route('crew.profile.show'))
        ->assertSessionHas('status', 'File berhasil dihapus.');

    expect($profile->fresh()->portfolio_path)->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

test('pengaturan akun crew memvalidasi email baru, nomor WhatsApp, dan penggantian kata sandi', function () {
    Notification::fake();

    $otherUser = User::factory()->volunteer()->create(['email' => 'dipakai@example.com']);
    $crew = User::factory()->volunteer()->create([
        'email' => 'awal@example.com',
        'password' => Hash::make('PasswordLama123'),
    ]);
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $this->actingAs($crew, 'crew')
        ->get(route('settings.index'))
        ->assertOk()
        ->assertViewIs('crew.settings');

    $this->actingAs($crew, 'crew')
        ->from(route('settings.index'))
        ->put(route('settings.update.phone'), ['phone' => '081299988877'])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('status', 'Nomor WhatsApp berhasil diperbarui.');

    expect($crew->fresh()->phone)->toBe('081299988877');

    $this->actingAs($crew->fresh(), 'crew')
        ->from(route('settings.index'))
        ->put(route('settings.update.password'), [
            'current_password' => 'SalahPassword',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors('current_password');

    $this->actingAs($crew->fresh(), 'crew')
        ->from(route('settings.index'))
        ->put(route('settings.update.password'), [
            'current_password' => 'PasswordLama123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

    expect(Hash::check('PasswordBaru123', $crew->fresh()->password))->toBeTrue();

    $this->actingAs($crew->fresh(), 'crew')
        ->from(route('settings.index'))
        ->put(route('settings.update.email'), ['email' => $otherUser->email])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors('email');

    $this->actingAs($crew->fresh(), 'crew')
        ->put(route('settings.update.email'), ['email' => 'baru.crew@example.com'])
        ->assertRedirect(route('verification.notice', ['account' => $crew->id]));

    expect($crew->fresh()->email)->toBe('baru.crew@example.com');
    expect($crew->fresh()->email_verified_at)->toBeNull();
});
