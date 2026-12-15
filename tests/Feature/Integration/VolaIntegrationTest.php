<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\NewsStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\ApplicationDecided;
use App\Notifications\EventApprovedNotification;
use App\Notifications\EventRejectedNotification;
use App\Notifications\NewsTakenDown;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

// ============================================================================
// INTEGRATION TESTING VOLA (VOLA-TP-01 Bab 7.2 — INT-01 s.d. INT-13)
// Menguji konsistensi data, transisi status, dan otorisasi lintas modul/role.
// ============================================================================

function buildMidtransSignature(string $orderId, string $statusCode, string $grossAmount): string
{
    $serverKey = (string) config('services.midtrans.server_key', 'test-key');

    return hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
}

// ----------------------------------------------------------------------------
// INT-01 (F-01, F-02, F-03)
// Crew registrasi & login -> redirect sesuai role -> kelola profil;
// role berbeda tidak dapat mengakses halaman Crew.
// ----------------------------------------------------------------------------
test('INT-01: registrasi, login, redirect role, dan pengelolaan profil Crew dengan pembatasan akses lintas role', function () {
    $this->freezeTime();
    Notification::fake();
    // 1. Crew registrasi
    $this->post('/register', [
        'name' => 'Rina Volunteer',
        'email' => 'rina.crew@vola.test',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'role' => 'volunteer',
    ])->assertRedirect();

    $crew = User::where('email', 'rina.crew@vola.test')->firstOrFail();
    expect($crew->role)->toBe(UserRole::Volunteer);
    expect($crew->volunteerProfile)->not->toBeNull();
    Notification::assertSentToTimes($crew, VerifyEmail::class, 1);
    $this->withUnencryptedCookie('vola_session_active', '1')
        ->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $crew->id, 'hash' => sha1($crew->email),
        ]))->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    $crew->refresh();

    // 2. Crew mengakses & memperbarui profilnya (membawa cookie sesi aktif dari registrasi)
    $this->withUnencryptedCookie('vola_session_active', '1')
        ->actingAs($crew)
        ->put(route('crew.profile.update'), [
            'name' => 'Rina Volunteer Updated',
            'phone' => '081234567890',
            'institution' => 'Politeknik Negeri Malang',
            'city' => 'Malang',
            'bio' => 'Berpengalaman sebagai panitia acara kampus.',
        ])
        ->assertRedirect(route('crew.profile.show'));

    $this->assertDatabaseHas('users', [
        'id' => $crew->id,
        'name' => 'Rina Volunteer Updated',
        'phone' => '081234567890',
    ]);
    $this->assertDatabaseHas('volunteer_profiles', [
        'user_id' => $crew->id,
        'institution' => 'Politeknik Negeri Malang',
        'city' => 'Malang',
    ]);

    // 3. Role berbeda (EO) ditolak mengakses halaman profil Crew
    $eo = User::factory()->eo()->create();
    $this->withUnencryptedCookie('vola_session_active', '1')
        ->actingAs($eo)
        ->get(route('crew.profile.show'))
        ->assertForbidden();
});

// ----------------------------------------------------------------------------
// INT-02 (F-01, F-02, F-09, F-17)
// EO registrasi & login -> lengkapi profil organisasi + upload dokumen legalitas
// -> ajukan verifikasi -> status pending dan muncul di antrean Admin.
// ----------------------------------------------------------------------------
test('INT-02: registrasi EO, kelengkapan profil organisasi, upload dokumen legalitas, hingga status pending di Admin', function () {
    $this->freezeTime();
    Notification::fake();
    Storage::fake('public');

    // 1. EO registrasi
    $this->post('/register', [
        'name' => 'Malang Creative Hub',
        'email' => 'mch.eo@vola.test',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'role' => 'eo',
    ])->assertRedirect();

    $eo = User::where('email', 'mch.eo@vola.test')->firstOrFail();
    expect($eo->role)->toBe(UserRole::Eo);
    Notification::assertSentToTimes($eo, VerifyEmail::class, 1);
    $this->withUnencryptedCookie('vola_session_active_eo', '1')
        ->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $eo->id, 'hash' => sha1($eo->email),
        ]))->assertRedirect(route('eo.dashboard', absolute: false).'?verified=1');
    $eo->refresh();

    // 2. EO melengkapi profil organisasi & upload dokumen legalitas (membawa cookie sesi aktif)
    $eoCookies = [
        'vola_session_active' => '1',
        'vola_session_active_eo' => '1',
    ];

    $this->withUnencryptedCookies($eoCookies)
        ->actingAs($eo)
        ->put(route('eo.organization.update'), [
            'organization_name' => 'Malang Creative Hub',
            'organization_type' => 'Komunitas',
            'description' => 'Penyelenggara festival kreatif di Malang.',
            'city' => 'Malang',
            'pic_name' => 'Andi Pratama',
            'pic_phone' => '081298765432',
            'document' => UploadedFile::fake()->create('akta-legalitas.pdf', 300, 'application/pdf'),
        ])
        ->assertRedirect(route('eo.organization'));

    // Reset ke null/belum diajukan agar proses pengajuan verifikasi teruji utuh
    $eo->organizerProfile->update(['verification_status' => null]);

    // 3. EO mengajukan verifikasi -> status menjadi pending
    $this->withUnencryptedCookies($eoCookies)
        ->actingAs($eo)
        ->post(route('eo.organization.verify'))
        ->assertRedirect(route('eo.organization'))
        ->assertSessionHas('success');

    $profile = $eo->fresh()->organizerProfile;
    expect($profile->verification_status)->toBe(VerificationStatus::Pending);
    Storage::disk('public')->assertExists($profile->document_path);

    // 4. Profil EO muncul di daftar verifikasi Admin
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin, 'admin')
        ->get(route('admin.eo-verifications'))
        ->assertOk()
        ->assertSee('Malang Creative Hub');
});

// ----------------------------------------------------------------------------
// INT-03 (F-09, F-17)
// Admin memeriksa profil & dokumen legalitas EO -> menolak (alasan tampil di EO)
// -> EO memperbaiki & mengajukan ulang -> Admin menyetujui (verified).
// ----------------------------------------------------------------------------
test('INT-03: integrasi verifikasi EO oleh Admin (reject dengan alasan -> perbaikan EO -> approve menjadi verified)', function () {
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->create([
        'user_id' => $eo->id,
        'organization_name' => 'Nusantara Expo',
        'verification_status' => VerificationStatus::Pending,
        'document_path' => 'documents/legalitas-awal.pdf',
    ]);

    // 1. Admin menolak verifikasi EO dengan alasan
    $this->actingAs($admin, 'admin')
        ->post(route('admin.eo-verifications.reject', $profile), [
            'rejection_reason' => 'Scan NIB terpotong, mohon unggah ulang.',
        ])
        ->assertRedirect();

    $profile->refresh();
    expect($profile->verification_status)->toBe(VerificationStatus::Rejected);
    expect($profile->rejection_reason)->toBe('Scan NIB terpotong, mohon unggah ulang.');

    // 2. EO melihat alasan penolakan di halaman profilnya
    $this->actingAs($eo)
        ->get(route('eo.organization'))
        ->assertOk()
        ->assertSee('Scan NIB terpotong, mohon unggah ulang.');

    // 3. EO mengajukan ulang -> status kembali ke pending
    $this->actingAs($eo)
        ->post(route('eo.organization.verify'))
        ->assertRedirect(route('eo.organization'));

    expect($profile->fresh()->verification_status)->toBe(VerificationStatus::Pending);

    // 4. Admin menyetujui verifikasi EO -> status menjadi verified
    $this->actingAs($admin, 'admin')
        ->post(route('admin.eo-verifications.approve', $profile))
        ->assertRedirect();

    $profile->refresh();
    expect($profile->verification_status)->toBe(VerificationStatus::Verified);
    expect($profile->verified_by)->toBe($admin->id);
    expect($profile->verified_at)->not->toBeNull();
});

// ----------------------------------------------------------------------------
// INT-04 (F-10, F-11, F-17)
// EO yang belum terverifikasi boleh membuat draft event, tetapi dicegah
// mengirim event untuk review sampai status verifikasinya verified.
// ----------------------------------------------------------------------------
test('INT-04: EO belum terverifikasi dapat menyimpan draft event tetapi dicegah mengirim event untuk review', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->create([
        'user_id' => $eo->id,
        'verification_status' => VerificationStatus::Pending,
    ]);
    $category = EventCategory::factory()->create();

    // 1. EO belum terverifikasi tetap boleh membuat draft event
    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Draft Event EO Pending',
            'category_id' => $category->id,
            'description' => 'Event dibuat sebelum akun terverifikasi.',
            'location' => 'Aula Kampus',
            'city' => 'Malang',
            'start_date' => now()->addDays(25)->format('Y-m-d'),
            'end_date' => now()->addDays(26)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'registration_deadline' => now()->addDays(15)->format('Y-m-d'),
            'contact_info' => '081234567890',
            'pic_name' => 'PIC EO Pending',
        ])
        ->assertRedirect();

    $event = Event::where('organizer_id', $profile->id)->firstOrFail();
    EventPosition::factory()->for($event)->create();
    expect($event->status)->toBe(EventStatus::Draft);

    // 2. EO mencoba mengirim event untuk review -> dicegah middleware eo.verified
    $this->actingAs($eo)
        ->post(route('eo.events.submit', $event))
        ->assertRedirect(route('eo.dashboard'))
        ->assertSessionHas('error');

    expect($event->fresh()->status)->toBe(EventStatus::Draft);
});

// ----------------------------------------------------------------------------
// INT-05 (F-10, F-12)
// EO terverifikasi membuat event, menentukan posisi, persyaratan, dan kuota
// Crew, lalu menyimpan event sebagai draft secara konsisten.
// ----------------------------------------------------------------------------
test('INT-05: EO terverifikasi membuat event dan menambahkan posisi, syarat, serta kuota Crew secara konsisten', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $category = EventCategory::factory()->create();

    // 1. Buat event draft
    $this->actingAs($eo)
        ->post(route('eo.events.store'), [
            'title' => 'Malang Tech Summit 2026',
            'category_id' => $category->id,
            'description' => 'Konferensi teknologi tahunan.',
            'location' => 'MCC Malang',
            'city' => 'Malang',
            'start_date' => now()->addDays(30)->format('Y-m-d'),
            'end_date' => now()->addDays(31)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'registration_deadline' => now()->addDays(20)->format('Y-m-d'),
            'contact_info' => '081234567890',
            'pic_name' => 'PIC Malang Tech',
        ])
        ->assertRedirect();

    $event = Event::where('organizer_id', $profile->id)->firstOrFail();

    // 2. Tambah posisi, persyaratan, dan kuota Crew
    $this->actingAs($eo)
        ->post(route('eo.events.positions.store', $event), [
            'name' => 'Liaison Officer',
            'description' => 'Mendampingi pembicara utama.',
            'requirements' => 'Komunikatif dan menguasai Bahasa Inggris.',
            'quota' => 8,
        ])
        ->assertRedirect(route('eo.events.edit', $event));

    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'title' => 'Malang Tech Summit 2026',
        'status' => EventStatus::Draft->value,
    ]);
    $this->assertDatabaseHas('event_positions', [
        'event_id' => $event->id,
        'name' => 'Liaison Officer',
        'quota' => 8,
    ]);
});

// ----------------------------------------------------------------------------
// INT-06 (F-11, F-18)
// EO mengirim event untuk review -> status draft menjadi pending_review
// -> muncul di daftar review Admin dan terkunci tidak bisa diubah EO.
// ----------------------------------------------------------------------------
test('INT-06: pengiriman event oleh EO mengubah status ke pending_review, muncul di Admin, dan terkunci bagi EO', function () {
    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create([
        'title' => 'Festival Kuliner Nusantara',
        'status' => EventStatus::Draft,
    ]);
    EventPosition::factory()->for($event)->create();

    // 1. EO mengajukan review
    $this->actingAs($eo)
        ->post(route('eo.events.submit', $event))
        ->assertRedirect(route('eo.events.index'));

    expect($event->fresh()->status)->toBe(EventStatus::PendingReview);

    // 2. Event muncul di daftar review Admin
    $this->actingAs($admin, 'admin')
        ->get(route('admin.review-events.index', ['status' => 'pending_review']))
        ->assertOk()
        ->assertSee('Festival Kuliner Nusantara');

    // 3. EO tidak dapat mengubah event selama berstatus pending_review
    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Coba Ubah Saat Review',
            'category_id' => $event->category_id,
        ])
        ->assertForbidden();

    expect($event->fresh()->title)->toBe('Festival Kuliner Nusantara');
});

// ----------------------------------------------------------------------------
// INT-07 (F-18, F-20)
// Admin meninjau dan menyetujui event -> status berubah ke awaiting_payment,
// notifikasi terkirim ke EO, dan event masuk alur invoice/billing EO.
// ----------------------------------------------------------------------------
test('INT-07: persetujuan event oleh Admin mengubah status ke awaiting_payment dan membuka alur invoice di billing EO', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create([
        'title' => 'Konser Amal Pemuda',
    ]);

    // 1. Admin menyetujui event
    $this->actingAs($admin, 'admin')
        ->post(route('admin.review-events.approve', $event))
        ->assertRedirect(route('admin.review-events.index'));

    $event->refresh();
    expect($event->status)->toBe(EventStatus::AwaitingPayment);
    expect($event->reviewed_by)->toBe($admin->id);
    Notification::assertSentTo($eo, EventApprovedNotification::class);

    // 2. Event tersedia di halaman billing EO dan siap untuk invoice
    $this->actingAs($eo)
        ->get(route('eo.billing.index'))
        ->assertOk()
        ->assertSee('Konser Amal Pemuda');
});

// ----------------------------------------------------------------------------
// INT-08 (F-18, F-10, F-11)
// Admin menolak event dengan alasan -> alasan tersimpan & tampil di EO
// -> EO memperbaiki event dan mengajukan ulang ke pending_review.
// ----------------------------------------------------------------------------
test('INT-08: penolakan event oleh Admin menyimpan alasan, EO memperbaiki event, dan mengajukan review ulang', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create([
        'title' => 'Workshop Desain Grafis',
    ]);
    EventPosition::factory()->for($event)->create();

    // 1. Admin menolak event dengan alasan
    $this->actingAs($admin, 'admin')
        ->post(route('admin.review-events.reject', $event), [
            'rejection_reason' => 'Lokasi dan jadwal teknis belum spesifik.',
        ])
        ->assertRedirect();

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Rejected);
    expect($event->rejection_reason)->toBe('Lokasi dan jadwal teknis belum spesifik.');
    Notification::assertSentTo($eo, EventRejectedNotification::class);

    // 2. EO memperbaiki event yang ditolak
    $this->actingAs($eo)
        ->put(route('eo.events.update', $event), [
            'title' => 'Workshop Desain Grafis Revisi',
            'category_id' => $event->category_id,
            'description' => $event->description,
            'location' => 'Gedung Graha Polinema',
            'city' => 'Malang',
            'start_date' => now()->addDays(25)->format('Y-m-d'),
            'end_date' => now()->addDays(26)->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'registration_deadline' => now()->addDays(15)->format('Y-m-d'),
            'contact_info' => '081234567890',
            'pic_name' => 'PIC EO Pending',
        ])
        ->assertRedirect(route('eo.events.edit', $event));

    // 3. EO mengajukan ulang untuk review
    $this->actingAs($eo)
        ->post(route('eo.events.submit', $event))
        ->assertRedirect(route('eo.events.index'));

    expect($event->fresh()->status)->toBe(EventStatus::PendingReview);
});

// ----------------------------------------------------------------------------
// INT-09 (F-16, F-20, F-21, F-22)
// EO melakukan pembayaran via Midtrans Sandbox/webhook -> sistem menangani
// kondisi pending, gagal (deny), dan berhasil (settlement) serta memperbarui
// status pembayaran di halaman billing EO.
// ----------------------------------------------------------------------------
test('INT-09: integrasi pembayaran Midtrans menangani status pending, gagal (deny), dan berhasil (settlement)', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create([
        'status' => EventStatus::AwaitingPayment,
    ]);

    // 1. Kondisi Pending
    $pendingPayment = Payment::factory()->create([
        'event_id' => $event->id,
        'midtrans_order_id' => 'INT09-PENDING-001',
        'amount' => 35_000,
        'status' => PaymentStatus::Pending,
    ]);

    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => 'INT09-PENDING-001',
        'transaction_status' => 'pending',
        'gross_amount' => '35000.00',
        'status_code' => '201',
        'signature_key' => buildMidtransSignature('INT09-PENDING-001', '201', '35000.00'),
    ])->assertOk();

    expect($pendingPayment->fresh()->status)->toBe(PaymentStatus::Pending);
    expect($event->fresh()->status)->toBe(EventStatus::AwaitingPayment);

    // 2. Kondisi Gagal (deny)
    $failedPayment = Payment::factory()->create([
        'event_id' => $event->id,
        'midtrans_order_id' => 'INT09-DENY-002',
        'amount' => 35_000,
        'status' => PaymentStatus::Pending,
    ]);

    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => 'INT09-DENY-002',
        'transaction_status' => 'deny',
        'gross_amount' => '35000.00',
        'status_code' => '202',
        'signature_key' => buildMidtransSignature('INT09-DENY-002', '202', '35000.00'),
    ])->assertOk();

    expect($failedPayment->fresh()->status)->toBe(PaymentStatus::Failed);
    expect($event->fresh()->status)->toBe(EventStatus::AwaitingPayment);

    // 3. Kondisi Berhasil (settlement) -> status menjadi Paid dan terbaca Lunas di endpoint EO
    $paidPayment = Payment::factory()->create([
        'event_id' => $event->id,
        'midtrans_order_id' => 'INT09-PAID-003',
        'amount' => 35_000,
        'status' => PaymentStatus::Pending,
    ]);

    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => 'INT09-PAID-003',
        'transaction_status' => 'settlement',
        'fraud_status' => 'accept',
        'payment_type' => 'qris',
        'transaction_id' => 'TXN-INT09-003',
        'gross_amount' => '35000.00',
        'status_code' => '200',
        'signature_key' => buildMidtransSignature('INT09-PAID-003', '200', '35000.00'),
    ])->assertOk();

    expect($paidPayment->fresh()->status)->toBe(PaymentStatus::Paid);
    $this->actingAs($eo)
        ->getJson(route('eo.billing.status', $paidPayment))
        ->assertOk()
        ->assertJson([
            'status' => 'paid',
            'status_label' => 'Lunas',
        ]);
});

// ----------------------------------------------------------------------------
// INT-10 (F-22, F-23, F-05, F-06)
// Event belum lunas tidak tampil di katalog publik; setelah pembayaran berhasil,
// sistem mengaktifkan/mempublikasikan event sehingga tampil di katalog & detail.
// ----------------------------------------------------------------------------
test('INT-10: event belum dibayar tidak tampil di katalog publik dan otomatis aktif setelah pembayaran berhasil', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create([
        'title' => 'Pameran Seni Rupa Malang',
        'slug' => 'pameran-seni-rupa-malang',
        'status' => EventStatus::AwaitingPayment,
        'published_at' => null,
        'registration_deadline' => now()->addDays(15)->toDateString(),
    ]);

    $payment = Payment::factory()->create([
        'event_id' => $event->id,
        'midtrans_order_id' => 'INT10-PUB-001',
        'amount' => 35_000,
        'status' => PaymentStatus::Pending,
    ]);

    // 1. Sebelum bayar: tidak tampil di katalog publik & detail publik 404
    $this->get(route('events.public.index'))
        ->assertOk()
        ->assertDontSee('Pameran Seni Rupa Malang');

    $this->get(route('events.show', $event->slug))
        ->assertNotFound();

    // 2. Pembayaran berhasil via webhook -> event aktif & terpublikasi
    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => $payment->midtrans_order_id,
        'transaction_status' => 'settlement',
        'fraud_status' => 'accept',
        'payment_type' => 'qris',
        'transaction_id' => 'TXN-INT10-001',
        'gross_amount' => '35000.00',
        'status_code' => '200',
        'signature_key' => buildMidtransSignature($payment->midtrans_order_id, '200', '35000.00'),
    ])->assertOk();

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Active);
    expect($event->published_at)->not->toBeNull();

    // 3. Setelah bayar: tampil di katalog publik & halaman detail publik dapat diakses
    $this->get(route('events.public.index', ['search' => 'Pameran Seni Rupa']))
        ->assertOk()
        ->assertSee('Pameran Seni Rupa Malang');

    $this->get(route('events.show', $event->slug))
        ->assertOk()
        ->assertSee('Pameran Seni Rupa Malang');
});

// ----------------------------------------------------------------------------
// INT-11 (F-05, F-06, F-07)
// Crew mencari/filter event aktif, membuka detail event, lalu mendaftar ->
// data pendaftaran tersimpan dan terhubung ke event & Crew yang sesuai.
// ----------------------------------------------------------------------------
test('INT-11: Crew mencari event aktif, membuka detail event, dan mendaftar posisi Crew secara konsisten', function () {
    $eo = User::factory()->eo()->create();
    $org = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $category = EventCategory::factory()->create(['name' => 'Festival Musik']);
    $event = Event::factory()->active()->for($org, 'organizer')->create([
        'category_id' => $category->id,
        'title' => 'Soundfest Campus 2026',
        'city' => 'Malang',
        'registration_deadline' => now()->addDays(10)->toDateString(),
    ]);
    $position = EventPosition::factory()->for($event)->create([
        'name' => 'Tim Ticketing',
        'quota' => 5,
    ]);

    $crew = User::factory()->volunteer()->create();
    $volunteerProfile = VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    // 1. Crew mencari event di halaman pencarian
    $this->actingAs($crew)
        ->get(route('search.index', ['q' => 'Soundfest']))
        ->assertOk()
        ->assertSee('Soundfest Campus 2026');

    // 2. Crew membuka detail event
    $this->actingAs($crew)
        ->get(route('events.detail', $event))
        ->assertOk()
        ->assertSee('Soundfest Campus 2026')
        ->assertSee('Tim Ticketing');

    // 3. Crew mendaftar pada posisi event tersebut
    $this->actingAs($crew)
        ->post(route('applications.store'), [
            'position_id' => $position->id,
            'motivation' => 'Saya sangat bersemangat berkontribusi sebagai tim ticketing di acara ini.',
            'experience' => 'Pernah menjadi panitia registrasi acara kampus.',
        ])
        ->assertRedirect(route('applications.index'));

    $this->assertDatabaseHas('applications', [
        'volunteer_profile_id' => $volunteerProfile->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending->value,
    ]);
});

// ----------------------------------------------------------------------------
// INT-12 (F-13, F-14)
// EO melihat daftar Crew yang mendaftar pada eventnya dan melakukan seleksi
// (terima/tolak) -> status pendaftaran diperbarui & notifikasi terkirim.
// ----------------------------------------------------------------------------
test('INT-12: EO melihat pelamar pada eventnya dan melakukan seleksi terima/tolak yang memperbarui status pelamar', function () {
    Notification::fake();

    $eo = User::factory()->eo()->create();
    $org = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->active()->for($org, 'organizer')->create(['title' => 'Expo Inovasi 2026']);
    $position = EventPosition::factory()->for($event)->create(['quota' => 5]);

    $crewA = User::factory()->volunteer()->create(['name' => 'Budi Pelamar Lolos']);
    $vpA = VolunteerProfile::factory()->create(['user_id' => $crewA->id]);
    $appA = Application::factory()->create([
        'volunteer_profile_id' => $vpA->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    $crewB = User::factory()->volunteer()->create(['name' => 'Doni Pelamar Ditolak']);
    $vpB = VolunteerProfile::factory()->create(['user_id' => $crewB->id]);
    $appB = Application::factory()->create([
        'volunteer_profile_id' => $vpB->id,
        'position_id' => $position->id,
        'status' => ApplicationStatus::Pending,
    ]);

    // 1. EO melihat kedua pelamar di daftar pendaftar
    $this->actingAs($eo)
        ->get(route('eo.applicants.index', ['event_id' => $event->id]))
        ->assertOk()
        ->assertSee('Budi Pelamar Lolos')
        ->assertSee('Doni Pelamar Ditolak');

    // 2. EO menerima Crew A dan menolak Crew B
    $this->actingAs($eo)
        ->patch(route('eo.applicants.accept', $appA))
        ->assertRedirect();

    $this->actingAs($eo)
        ->patch(route('eo.applicants.reject', $appB), [
            'decision_note' => 'Jadwal tidak sesuai kebutuhan shift.',
        ])
        ->assertRedirect();

    expect($appA->fresh()->status)->toBe(ApplicationStatus::Accepted);
    expect($appB->fresh()->status)->toBe(ApplicationStatus::Rejected);
    expect($appB->fresh()->decision_note)->toBe('Jadwal tidak sesuai kebutuhan shift.');

    Notification::assertSentTo($crewA, ApplicationDecided::class);
    Notification::assertSentTo($crewB, ApplicationDecided::class);
});

// ----------------------------------------------------------------------------
// INT-13 (F-08, F-15)
// Crew melihat status pendaftaran & hasil seleksi setelah EO menyeleksi;
// Crew lolos masuk daftar Event Saya & koordinasi EO; Crew tidak bisa melihat
// data/riwayat milik Crew lain.
// ----------------------------------------------------------------------------
test('INT-13: Crew melihat hasil seleksi & akses koordinasi, terhubung ke halaman koordinasi EO, dan terisolasi antar Crew', function () {
    $eo = User::factory()->eo()->create();
    $org = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->active()->for($org, 'organizer')->create([
        'title' => 'Festival Budaya Malang',
        'coordination_link' => 'https://chat.whatsapp.com/FestivalBudaya2026',
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addDays(6)->toDateString(),
    ]);
    $position = EventPosition::factory()->for($event)->create(['name' => 'Divisi Acara', 'quota' => 5]);

    $crewLolos = User::factory()->volunteer()->create([
        'name' => 'Sari Lolos Seleksi',
        'phone' => '081234567890',
    ]);
    $vpLolos = VolunteerProfile::factory()->create(['user_id' => $crewLolos->id]);
    Application::factory()->accepted()->create([
        'volunteer_profile_id' => $vpLolos->id,
        'position_id' => $position->id,
    ]);

    $crewLain = User::factory()->volunteer()->create(['name' => 'Tono Crew Lain']);
    VolunteerProfile::factory()->create(['user_id' => $crewLain->id]);

    // 1. Crew yang lolos melihat status Diterima di Lamaran Saya & event tampil di Event Saya
    $this->actingAs($crewLolos)
        ->get(route('applications.index'))
        ->assertOk()
        ->assertSee('Festival Budaya Malang')
        ->assertSee('Diterima');

    $this->actingAs($crewLolos)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertSee('Festival Budaya Malang')
        ->assertSee('Divisi Acara');

    // 2. EO melihat Crew lolos pada halaman koordinasi beserta tombol WhatsApp
    $this->actingAs($eo)
        ->get(route('eo.crew.index', ['event_id' => $event->id]))
        ->assertOk()
        ->assertSee('Sari Lolos Seleksi')
        ->assertSee('wa.me/6281234567890');

    // 3. Crew lain tidak dapat melihat lamaran atau event milik Crew yang lolos
    $this->actingAs($crewLain)
        ->get(route('applications.index'))
        ->assertOk()
        ->assertDontSee('Festival Budaya Malang');

    $this->actingAs($crewLain)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertDontSee('Festival Budaya Malang');
});

// ----------------------------------------------------------------------------
// INT-14 (Manajemen Berita EO -> Moderasi Admin -> Publikasi -> Minat Crew -> Takedown)
// EO membuat & mengajukan berita -> Admin menolak -> EO revisi & ajukan ulang ->
// Admin menyetujui -> tampil di landing page -> Crew klik tertarik (EO ditolak) ->
// Admin melakukan takedown & notifikasi terkirim ke EO.
// ----------------------------------------------------------------------------
test('INT-14: integrasi siklus berita EO lintas Admin, Landing Page, dan minat Crew hingga takedown', function () {
    Storage::fake('public');
    Notification::fake();

    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $admin = User::factory()->admin()->create();
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    // 1. EO membuat draft berita dengan sampul valid -> belum tampil di landing page
    $this->actingAs($eo)
        ->post(route('eo.news.store'), [
            'title' => 'Open Volunteer Pekan Budaya Nusantara 2027',
            'summary' => 'Pendaftaran volunteer untuk mendukung festival budaya mahasiswa.',
            'body' => 'Detail lengkap kegiatan, divisi panitia, dan syarat bergabung.',
            'activity_date' => today()->addDays(25)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(10)->format('Y-m-d'),
            'cover_image' => UploadedFile::fake()->image('pekan-budaya.png', 1200, 630),
        ])
        ->assertRedirect(route('eo.news.index'));

    $article = NewsArticle::query()->where('user_id', $eo->id)->firstOrFail();
    expect($article->status)->toBe(NewsStatus::Draft);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Open Volunteer Pekan Budaya Nusantara 2027');

    // 2. EO mengajukan review -> muncul di daftar moderasi Admin
    $this->actingAs($eo)
        ->post(route('eo.news.submit', $article))
        ->assertRedirect(route('eo.news.index'));

    expect($article->fresh()->status)->toBe(NewsStatus::PendingReview);

    $this->actingAs($admin)
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertSee('Open Volunteer Pekan Budaya Nusantara 2027');

    // 3. Admin menolak dengan alasan -> EO revisi (kembali ke draft) lalu ajukan ulang
    $this->actingAs($admin)
        ->post(route('admin.news.reject', $article), [
            'rejection_reason' => 'Tambahkan rincian jadwal briefing panitia.',
        ])
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();
    expect($article->status)->toBe(NewsStatus::Rejected)
        ->and($article->rejection_reason)->toBe('Tambahkan rincian jadwal briefing panitia.');

    $this->actingAs($eo)
        ->put(route('eo.news.update', $article), [
            'title' => 'Open Volunteer Pekan Budaya Nusantara 2027 (Revisi)',
            'summary' => 'Pendaftaran volunteer beserta jadwal briefing lengkap.',
            'body' => 'Detail kegiatan, syarat volunteer, dan jadwal briefing H-3 acara.',
            'activity_date' => today()->addDays(25)->format('Y-m-d'),
            'open_volunteer_date' => today()->addDays(10)->format('Y-m-d'),
        ])
        ->assertRedirect(route('eo.news.index'));

    expect($article->fresh()->status)->toBe(NewsStatus::Draft)
        ->and($article->fresh()->rejection_reason)->toBeNull();

    $this->actingAs($eo)
        ->post(route('eo.news.submit', $article))
        ->assertRedirect(route('eo.news.index'));

    // 4. Admin menyetujui berita -> tampil di landing page
    $this->actingAs($admin)
        ->post(route('admin.news.approve', $article))
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();
    expect($article->status)->toBe(NewsStatus::Approved)
        ->and($article->published_at)->not->toBeNull();

    $this->get(route('home', ['berita' => $article->id]))
        ->assertOk()
        ->assertSee('Open Volunteer Pekan Budaya Nusantara 2027 (Revisi)');

    // 5. EO ditolak klik Tertarik (403); Crew berhasil klik Tertarik & terhubung ke halaman Crew serta EO
    $this->actingAs($eo)
        ->post(route('news.interest', $article))
        ->assertForbidden();

    $this->actingAs($crew)
        ->post(route('news.interest', $article))
        ->assertRedirect(route('home', ['berita' => $article->id]).'#berita');

    expect(DB::table('news_interests')->where('news_article_id', $article->id)->where('user_id', $crew->id)->exists())->toBeTrue();

    $this->actingAs($crew)
        ->get(route('crew.news.interested'))
        ->assertOk()
        ->assertSee('Open Volunteer Pekan Budaya Nusantara 2027 (Revisi)');

    $eoIndex = $this->actingAs($eo)
        ->get(route('eo.news.index'))
        ->assertOk();
    expect($eoIndex->viewData('articles')->first()->interested_users_count)->toBe(1);

    // 6. Admin melakukan takedown -> berita keluar dari landing page & EO menerima notifikasi
    $this->actingAs($admin)
        ->post(route('admin.news.takedown', $article))
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();
    expect($article->status)->toBe(NewsStatus::TakenDown)
        ->and($article->taken_down_at)->not->toBeNull();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Open Volunteer Pekan Budaya Nusantara 2027 (Revisi)');

    Notification::assertSentTo($eo, NewsTakenDown::class);
});
