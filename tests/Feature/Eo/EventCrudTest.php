<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\OrganizerProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// ============================================================
// Helpers
// ============================================================

function createVerifiedEo(): array
{
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    return [$eo, $profile];
}

function createUnverifiedEo(): array
{
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->create(['user_id' => $eo->id]); // pending

    return [$eo, $profile];
}

// ============================================================
// Event List (index)
// ============================================================

test('guest tidak bisa melihat daftar event EO', function () {
    $this->get(route('eo.events.index'))
        ->assertRedirect(route('login'));
});

test('volunteer tidak bisa melihat daftar event EO', function () {
    $volunteer = User::factory()->volunteer()->create();

    $this->actingAs($volunteer)
        ->get(route('eo.events.index'))
        ->assertForbidden();
});

test('eo bisa melihat daftar event miliknya', function () {
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->for($profile, 'organizer')->create(['title' => 'Event Milikku']);

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee('Event Milikku');
});

test('eo tidak bisa melihat event milik EO lain', function () {
    [$eo] = createVerifiedEo();

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    Event::factory()->for($otherProfile, 'organizer')->create(['title' => 'Event Orang Lain']);

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertDontSee('Event Orang Lain');
});

test('eo bisa mencari event miliknya berdasarkan judul kota atau kategori beserta filter status', function () {
    [$eo, $profile] = createVerifiedEo();
    $musik = EventCategory::factory()->create(['name' => 'Festival Musik']);

    Event::factory()->active()->for($profile, 'organizer')->create([
        'title' => 'Konser Bandung Raya',
        'city' => 'Bandung',
        'category_id' => $musik->id,
    ]);
    Event::factory()->for($profile, 'organizer')->create([
        'status' => EventStatus::Draft,
        'title' => 'Seminar Bandung Draft',
        'city' => 'Bandung',
    ]);
    Event::factory()->active()->for($profile, 'organizer')->create([
        'title' => 'Expo Jakarta',
        'city' => 'Jakarta',
    ]);

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    Event::factory()->active()->for($otherProfile, 'organizer')->create([
        'title' => 'Konser Bandung Milik Lain',
        'city' => 'Bandung',
    ]);

    $this->actingAs($eo)
        ->get(route('eo.events.index', ['q' => 'Bandung', 'status' => 'active']))
        ->assertOk()
        ->assertSee('Konser Bandung Raya')
        ->assertDontSee('Seminar Bandung Draft')
        ->assertDontSee('Expo Jakarta')
        ->assertDontSee('Konser Bandung Milik Lain');
});

// ============================================================
// Create Event
// ============================================================

test('eo bisa membuka form buat event', function () {
    [$eo] = createVerifiedEo();

    $this->actingAs($eo)
        ->get(route('eo.events.create'))
        ->assertOk()
        ->assertViewIs('eo.events.create');
});

test('eo bisa membuat event baru sebagai draft', function () {
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Festival Musik Test',
            'category_id' => $category->id,
            'description' => 'Deskripsi event test ini.',
            'location' => 'Gedung Serbaguna',
            'city' => 'Bandung',
            'start_date' => now()->addDays(30)->format('Y-m-d'),
            'end_date' => now()->addDays(32)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'registration_deadline' => now()->addDays(20)->format('Y-m-d'),
            'contact_info' => '08123456789',
            'pic_name' => 'Budi Santoso',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('events', [
        'title' => 'Festival Musik Test',
        'organizer_id' => $profile->id,
        'pic_name' => 'Budi Santoso',
        'status' => EventStatus::Draft->value,
    ]);
});

test('form buat event otomatis mengisi info kontak dan nama pic dari profil organisasi serta menyediakan opsi isi manual', function () {
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create([
        'user_id' => $eo->id,
        'pic_name' => 'Raka Pratama',
        'pic_phone' => '081298765432',
    ]);

    $this->actingAs($eo)
        ->get(route('eo.events.create'))
        ->assertOk()
        ->assertViewHas('defaultContactInfo', '081298765432')
        ->assertViewHas('defaultPicName', 'Raka Pratama')
        ->assertSee('Gunakan Info Kontak &amp; Nama PIC dari Profil Organisasi', false)
        ->assertSee('081298765432')
        ->assertSee('Raka Pratama');
});

test('gagal membuat event jika field wajib tidak diisi', function () {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event Tidak Lengkap',
            'category_id' => $category->id,
        ])
        ->assertSessionHasErrors([
            'description',
            'location',
            'city',
            'start_date',
            'end_date',
            'start_time',
            'end_time',
            'registration_deadline',
            'contact_info',
            'pic_name',
        ]);
});

test('eo bisa mengisi info kontak dan nama pic secara manual yang berbeda dari profil organisasi', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create([
        'user_id' => $eo->id,
        'pic_name' => 'PIC Profil Utama',
        'pic_phone' => '081111111111',
    ]);
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event PIC Manual',
            'category_id' => $category->id,
            'description' => 'Event dengan PIC berbeda dari profil organisasi.',
            'location' => 'Graha Cakrawala',
            'city' => 'Malang',
            'start_date' => now()->addDays(20)->format('Y-m-d'),
            'end_date' => now()->addDays(21)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'registration_deadline' => now()->addDays(10)->format('Y-m-d'),
            'use_org_contact' => '0',
            'contact_info' => 'pic.khusus@event.id',
            'pic_name' => 'Dina Koordinator',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('events', [
        'organizer_id' => $profile->id,
        'title' => 'Event PIC Manual',
        'contact_info' => 'pic.khusus@event.id',
        'pic_name' => 'Dina Koordinator',
    ]);
});

test('gagal membuat event jika info kontak manual bukan email atau nomor telepon valid', function (string $invalidContact) {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event Kontak Invalid',
            'category_id' => $category->id,
            'description' => 'Event dengan kontak tidak valid.',
            'location' => 'Graha Cakrawala',
            'city' => 'Malang',
            'start_date' => now()->addDays(20)->format('Y-m-d'),
            'end_date' => now()->addDays(21)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'registration_deadline' => now()->addDays(10)->format('Y-m-d'),
            'use_org_contact' => '0',
            'contact_info' => $invalidContact,
            'pic_name' => 'Dina Koordinator',
        ])
        ->assertSessionHasErrors('contact_info');
})->with([
    'teks acak' => 'abc-invalid',
    'nomor terlalu pendek' => '08123',
    'email tidak lengkap' => 'kontak@invalid',
]);

test('gagal membuat event tanpa judul', function () {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => '',
            'category_id' => $category->id,
        ])
        ->assertSessionHasErrors('title');
});

test('gagal membuat event dengan kategori tidak valid', function () {
    [$eo] = createVerifiedEo();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Test Event',
            'category_id' => 99999,
        ])
        ->assertSessionHasErrors('category_id');
});

// ============================================================
// Edit Event
// ============================================================

test('eo bisa membuka form edit event miliknya yang berstatus draft', function () {
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->for($profile, 'organizer')->create(); // draft

    $this->actingAs($eo)
        ->get(route('eo.events.edit', $event))
        ->assertOk()
        ->assertViewIs('eo.events.edit');
});

test('eo bisa mengedit event miliknya yang berstatus draft', function () {
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();
    $event = Event::factory()->for($profile, 'organizer')->create([
        'category_id' => $category->id,
    ]);

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Judul Baru',
            'category_id' => $category->id,
        ])
        ->assertRedirect(route('eo.events.edit', $event));

    expect($event->fresh()->title)->toBe('Judul Baru');
});

test('eo bisa mengedit event yang berstatus rejected', function () {
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();
    $event = Event::factory()->rejected()->for($profile, 'organizer')->create([
        'category_id' => $category->id,
    ]);

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Judul Setelah Ditolak',
            'category_id' => $category->id,
        ])
        ->assertRedirect();

    expect($event->fresh()->title)->toBe('Judul Setelah Ditolak');
});

test('eo tidak bisa mengedit event yang berstatus pending_review', function () {
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create([
        'category_id' => $category->id,
    ]);

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Judul Yang Tidak Boleh Berubah',
            'category_id' => $category->id,
        ])
        ->assertForbidden();

    expect($event->fresh()->title)->not->toBe('Judul Yang Tidak Boleh Berubah');
});

test('eo tidak bisa mengedit event milik EO lain', function () {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    $event = Event::factory()->for($otherProfile, 'organizer')->create([
        'category_id' => $category->id,
    ]);

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Coba Edit Event Orang Lain',
            'category_id' => $category->id,
        ])
        ->assertForbidden();
});

// ============================================================
// Delete Event
// ============================================================

test('eo bisa menghapus event draft miliknya', function () {
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->for($profile, 'organizer')->create(); // draft

    $this->actingAs($eo)
        ->delete(route('eo.events.destroy', $event))
        ->assertRedirect(route('eo.events.index'));

    $this->assertSoftDeleted('events', ['id' => $event->id]);
});

test('eo bisa menghapus event rejected miliknya', function () {
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->rejected()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->delete(route('eo.events.destroy', $event))
        ->assertRedirect(route('eo.events.index'));

    $this->assertSoftDeleted('events', ['id' => $event->id]);
});

test('eo tidak bisa menghapus event yang berstatus pending_review', function () {
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->delete(route('eo.events.destroy', $event))
        ->assertForbidden();

    $this->assertNotSoftDeleted('events', ['id' => $event->id]);
});

test('eo tidak bisa menghapus event milik EO lain', function () {
    [$eo] = createVerifiedEo();

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    $event = Event::factory()->for($otherProfile, 'organizer')->create();

    $this->actingAs($eo)
        ->delete(route('eo.events.destroy', $event))
        ->assertForbidden();
});

// ============================================================
// Poster Upload
// ============================================================

test('upload poster valid berhasil', function () {
    Storage::fake('public');
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();
    $event = Event::factory()->for($profile, 'organizer')->create([
        'category_id' => $category->id,
    ]);

    $file = UploadedFile::fake()->image('poster.png', 1600, 900);

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => $event->title,
            'category_id' => $category->id,
            'poster' => $file,
        ])
        ->assertRedirect();

    $event->refresh();
    expect($event->poster_path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($event->poster_path);

    $filename = pathinfo($event->poster_path, PATHINFO_FILENAME);
    Storage::disk('public')->assertExists("posters/{$filename}-400.webp");
    Storage::disk('public')->assertExists("posters/{$filename}-800.webp");
});

test('upload poster dengan tipe file tidak valid ditolak', function () {
    Storage::fake('public');
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->for($profile, 'organizer')->create();

    $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => $event->title,
            'category_id' => $event->category_id,
            'poster' => $file,
        ])
        ->assertSessionHasErrors('poster');
});

test('upload poster lebih dari 2MB ditolak', function () {
    Storage::fake('public');
    [$eo, $profile] = createVerifiedEo();
    $event = Event::factory()->for($profile, 'organizer')->create();

    // Buat file lebih dari 2MB (2049 KB) — tanpa butuh GD
    $file = UploadedFile::fake()->create('poster.jpg', 2049, 'image/jpeg');

    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => $event->title,
            'category_id' => $event->category_id,
            'poster' => $file,
        ])
        ->assertSessionHasErrors('poster');
});

// ============================================================
// Validasi Tanggal & Link Koordinasi (UT-EO-11, UT-EO-27, UT-EO-28)
// ============================================================

test('gagal membuat event jika tanggal selesai lebih awal dari tanggal mulai', function () {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event Tanggal Tidak Valid',
            'category_id' => $category->id,
            'start_date' => now()->addDays(15)->format('Y-m-d'),
            'end_date' => now()->addDays(10)->format('Y-m-d'),
        ])
        ->assertSessionHasErrors('end_date');
});

test('eo bisa menyimpan link koordinasi yang valid pada event draft', function () {
    [$eo, $profile] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event Dengan Koordinasi',
            'category_id' => $category->id,
            'description' => 'Deskripsi event koordinasi.',
            'location' => 'Gedung Serbaguna',
            'city' => 'Malang',
            'start_date' => now()->addDays(20)->format('Y-m-d'),
            'end_date' => now()->addDays(21)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'registration_deadline' => now()->addDays(10)->format('Y-m-d'),
            'contact_info' => '081234567890',
            'pic_name' => 'Koordinator Event',
            'coordination_link' => 'https://chat.whatsapp.com/contohGrupEvent2026',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('events', [
        'organizer_id' => $profile->id,
        'title' => 'Event Dengan Koordinasi',
        'coordination_link' => 'https://chat.whatsapp.com/contohGrupEvent2026',
    ]);
});

test('gagal menyimpan event jika format link koordinasi bukan URL yang valid', function () {
    [$eo] = createVerifiedEo();
    $category = EventCategory::factory()->create();

    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Event Link Koordinasi Invalid',
            'category_id' => $category->id,
            'coordination_link' => 'bukan-url-valid',
        ])
        ->assertSessionHasErrors('coordination_link');
});
