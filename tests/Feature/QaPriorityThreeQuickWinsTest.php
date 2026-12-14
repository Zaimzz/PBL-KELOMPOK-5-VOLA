<?php

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Support\Carbon;

test('public events navbar links to berita section instead of broken wawasan anchor', function () {
    $this->get(route('events.public.index'))
        ->assertOk()
        ->assertSee(route('home').'#berita', false)
        ->assertDontSee('#wawasan', false);
});

test('404 and 403 error pages render Indonesian VOLA navigation templates', function () {
    $this->get('/halaman-tidak-ditemukan-xyz')
        ->assertNotFound()
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('Kembali ke Beranda');

    $crew = User::factory()->volunteer()->create();

    $this->actingAs($crew, 'crew')
        ->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertSee('Akses Terbatas')
        ->assertSee('Dashboard Crew');
});

test('register and login pages provide interactive legal modals instead of dead hash links', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('Ketentuan Penggunaan VOLA')
        ->assertSee('Kebijakan Privasi VOLA')
        ->assertDontSee('<a href="#"', false);
})->with(['register', 'login']);

test('crew profile edit enforces client-side and server-side whatsapp phone validation', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $this->actingAs($crew, 'crew')
        ->get(route('crew.profile.edit'))
        ->assertOk()
        ->assertSee('type="tel"', false)
        ->assertSee('pattern="[0-9+\-\s()]+"', false);

    $this->actingAs($crew, 'crew')
        ->put(route('crew.profile.update'), [
            'name' => 'Samuel Crew',
            'phone' => 'abc-TEST',
        ])
        ->assertSessionHasErrors('phone');
});

test('eo dashboard formats raw package slugs cleanly and app uses Indonesian carbon locale', function () {
    expect(Carbon::getLocale())->toBe('id');

    $eo = User::factory()->create(['role' => UserRole::Eo]);
    $organizer = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->create([
        'organizer_id' => $organizer->id,
        'status' => EventStatus::Active,
    ]);

    Payment::factory()->create([
        'event_id' => $event->id,
        'package_name' => 'premium_business',
        'status' => PaymentStatus::Paid,
        'amount' => 85000,
    ]);

    $this->actingAs($eo, 'eo')
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertDontSee('premium_business');
});
