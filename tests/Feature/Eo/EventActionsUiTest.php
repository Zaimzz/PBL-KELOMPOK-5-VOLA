<?php

use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\User;

// ============================================================
// Helpers
// ============================================================

function makeUiEo(): array
{
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    return [$eo, $profile];
}

// ============================================================
// 1. Tombol mengikuti Policy per status
// ============================================================

test('event draft menampilkan tombol edit submit dan hapus', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee('Edit Rincian')
        ->assertSee('Kirim untuk Review')
        ->assertSee('Hapus')
        ->assertDontSee('Tutup Rekrutmen')
        ->assertDontSee('Tandai Selesai');
});

test('event pending review hanya menampilkan lihat detail tanpa tombol aksi terlarang', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee('Lihat Detail')
        ->assertSee('Terkunci selama review')
        ->assertDontSee('Edit Rincian')
        ->assertDontSee('Kirim untuk Review')
        ->assertDontSee('Tutup Rekrutmen');
});

test('tautan lihat detail mengarah ke halaman detail bukan halaman edit', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee(route('eo.events.show', $event), false)
        ->assertDontSee(route('eo.events.edit', $event), false);
});

test('event aktif menampilkan tombol tutup rekrutmen dan tandai selesai', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->active()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee('Tutup Rekrutmen')
        ->assertSee('Tandai Selesai')
        ->assertSee('Lihat Detail')
        ->assertDontSee('Edit Rincian');

    $this->actingAs($eo)
        ->get(route('eo.events.show', $event))
        ->assertOk()
        ->assertSee('Tutup Rekrutmen')
        ->assertSee('Tandai Selesai');
});

test('tombol submit disembunyikan untuk EO yang belum terverifikasi', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);

    $this->actingAs($eo)
        ->get(route('eo.events.index'))
        ->assertOk()
        ->assertSee('Edit Rincian')
        ->assertDontSee('Kirim untuk Review');
});

// ============================================================
// 2. Halaman detail read-only
// ============================================================

test('eo pemilik dapat membuka halaman detail event yang terkunci', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->pendingReview()->for($profile, 'organizer')->create([
        'title' => 'Event Sedang Direview',
    ]);

    $this->actingAs($eo)
        ->get(route('eo.events.show', $event))
        ->assertOk()
        ->assertSee('Event Sedang Direview')
        ->assertSee('Menunggu Review')
        ->assertDontSee('Edit Rincian');
});

test('halaman detail event selesai tidak menampilkan aksi tutup atau selesai', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->finished()->for($profile, 'organizer')->create();

    $this->actingAs($eo)
        ->get(route('eo.events.show', $event))
        ->assertOk()
        ->assertSee('Selesai')
        ->assertDontSee('Tutup Rekrutmen')
        ->assertDontSee('Tandai Selesai');
});

test('eo tidak dapat membuka detail event milik EO lain', function () {
    [$eo] = makeUiEo();

    [$otherEo, $otherProfile] = makeUiEo();
    $otherEvent = Event::factory()->active()->for($otherProfile, 'organizer')->create();

    $this->actingAs($eo)
        ->get(route('eo.events.show', $otherEvent))
        ->assertForbidden();
});

test('pratinjau dari halaman edit mengarahkan tautan kembali ke edit rincian', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);

    $this->actingAs($eo)
        ->get(route('eo.events.edit', $event))
        ->assertOk()
        ->assertSee(route('eo.events.show', ['event' => $event, 'from' => 'edit']), false);

    $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'edit']))
        ->assertOk()
        ->assertSee('Kembali ke Edit Rincian')
        ->assertSee(route('eo.events.edit', ['event' => $event, 'from' => 'events']), false);

    $this->actingAs($eo)
        ->from(route('eo.events.show', ['event' => $event, 'from' => 'edit']))
        ->get(route('eo.events.edit', ['event' => $event, 'from' => 'events']))
        ->assertOk()
        ->assertSee('Kembali ke Event Saya')
        ->assertDontSee('Kembali ke Detail Event');

    $this->actingAs($eo)
        ->get(route('eo.events.edit', ['event' => $event, 'from' => 'dashboard']))
        ->assertOk()
        ->assertSee(route('eo.events.show', ['event' => $event, 'from' => 'edit', 'menu' => 'dashboard', 'edit_from' => 'dashboard']));

    $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'edit', 'menu' => 'dashboard', 'edit_from' => 'dashboard']))
        ->assertOk()
        ->assertSee('Kembali ke Edit Rincian')
        ->assertSee(route('eo.events.edit', ['event' => $event, 'from' => 'dashboard', 'menu' => 'dashboard']));

    $this->actingAs($eo)
        ->get(route('eo.events.edit', ['event' => $event, 'from' => 'show']))
        ->assertOk()
        ->assertSee(route('eo.events.show', ['event' => $event, 'from' => 'edit', 'edit_from' => 'show']));

    $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'edit', 'edit_from' => 'show']))
        ->assertOk()
        ->assertSee(route('eo.events.edit', ['event' => $event, 'from' => 'show']), false);

    $this->actingAs($eo)
        ->get(route('eo.events.show', $event))
        ->assertOk()
        ->assertSee('Kembali ke Event Saya');
});

test('navigasi kembali dinamis mengikuti halaman asal di semua halaman lanjutan event', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);

    $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'applicants']))
        ->assertOk()
        ->assertSee('Kembali ke Pendaftar')
        ->assertSee(route('eo.applicants.index', ['event_id' => $event->id]), false);

    $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'dashboard']))
        ->assertOk()
        ->assertSee('Kembali ke Beranda')
        ->assertSee(route('eo.dashboard'), false);

    $this->actingAs($eo)
        ->get(route('eo.events.edit', ['event' => $event, 'from' => 'show']))
        ->assertOk()
        ->assertSee('Kembali ke Detail Event')
        ->assertSee(route('eo.events.show', $event), false);

    $this->actingAs($eo)
        ->get(route('eo.events.create', ['from' => 'dashboard']))
        ->assertOk()
        ->assertSee('Kembali ke Beranda')
        ->assertSee(route('eo.dashboard'), false);
});

test('sidebar eo tetap menandai menu asal saat membuka halaman detail edit atau invoice di dalamnya', function () {
    [$eo, $profile] = makeUiEo();
    $event = Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);
    $payment = Payment::factory()->for($event, 'event')->create();

    $crewDetailHtml = $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'crew']))
        ->assertOk()
        ->getContent();
    expect($crewDetailHtml)->toMatch('/href="'.preg_quote(route('eo.crew.index'), '/').'"\s+aria-current="page"/');
    expect($crewDetailHtml)->not->toMatch('/href="'.preg_quote(route('eo.events.index'), '/').'"\s+aria-current="page"/');

    $editFromCrewHtml = $this->actingAs($eo)
        ->get(route('eo.events.edit', ['event' => $event, 'from' => 'show', 'menu' => 'crew']))
        ->assertOk()
        ->getContent();
    expect($editFromCrewHtml)->toMatch('/href="'.preg_quote(route('eo.crew.index'), '/').'"\s+aria-current="page"/');

    $applicantsDetailHtml = $this->actingAs($eo)
        ->get(route('eo.events.show', ['event' => $event, 'from' => 'applicants']))
        ->assertOk()
        ->getContent();
    expect($applicantsDetailHtml)->toMatch('/href="'.preg_quote(route('eo.applicants.index'), '/').'"\s+aria-current="page"/');

    $billingFromDashboardHtml = $this->actingAs($eo)
        ->get(route('eo.billing.show', ['payment' => $payment, 'from' => 'dashboard']))
        ->assertOk()
        ->getContent();
    expect($billingFromDashboardHtml)->toMatch('/href="'.preg_quote(route('eo.dashboard'), '/').'"\s+aria-current="page"/');
    expect($billingFromDashboardHtml)->not->toMatch('/href="'.preg_quote(route('eo.billing.index'), '/').'"\s+aria-current="page"/');
});
