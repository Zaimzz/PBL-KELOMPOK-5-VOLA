<?php

use App\Enums\EventStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventPosition;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\User;
use App\Models\VolunteerProfile;

test('guest tidak bisa mengakses EO dashboard', function () {
    $this->get(route('eo.dashboard'))
        ->assertRedirect(route('login'));
});

test('volunteer tidak bisa mengakses EO dashboard', function () {
    $volunteer = User::factory()->volunteer()->create();

    $this->actingAs($volunteer)
        ->get(route('eo.dashboard'))
        ->assertForbidden();
});

test('admin tidak bisa mengakses EO dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('eo.dashboard'))
        ->assertForbidden();
});

test('eo bisa mengakses EO dashboard', function () {
    $eo = User::factory()->eo()->create();

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertViewIs('eo.dashboard');
});

test('eo dashboard menampilkan data event miliknya', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create(['title' => 'Event Saya Sendiri']);

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertSee('Event Saya Sendiri');
});

test('eo dashboard tidak menampilkan event milik EO lain', function () {
    $eo = User::factory()->eo()->create();
    OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    Event::factory()->for($otherProfile, 'organizer')->create(['title' => 'Event Orang Lain']);

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertDontSee('Event Orang Lain');
});

test('eo dashboard menghitung status event dengan benar dari database', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);

    Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);
    Event::factory()->for($profile, 'organizer')->create(['status' => 'draft']);
    Event::factory()->pendingReview()->for($profile, 'organizer')->create();
    Event::factory()->active()->for($profile, 'organizer')->create();
    Event::factory()->rejected()->for($profile, 'organizer')->create();

    // Events owned by another EO must not be counted
    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    Event::factory()->for($otherProfile, 'organizer')->create(['status' => 'draft']);

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertViewHas('totalEvents', 5)
        ->assertViewHas('draftCount', 2)
        ->assertViewHas('pendingReviewCount', 1)
        ->assertViewHas('awaitingPaymentCount', 0)
        ->assertViewHas('rejectedCount', 1);
});

test('eo diarahkan ke eo.dashboard setelah login', function () {
    $eo = User::factory()->eo()->create(['password' => bcrypt('password')]);

    // Login form butuh field 'role' untuk non-admin
    $this->post(route('login'), [
        'email' => $eo->email,
        'password' => 'password',
        'role' => 'eo',
    ])->assertRedirect(route('eo.dashboard'));
});

test('eo dashboard menampilkan progres kuota event aktif dan pendaftar pending miliknya saja', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $activeEvent = Event::factory()->active()->for($profile, 'organizer')->create(['title' => 'Konser Musik Nusantara']);
    $position = EventPosition::factory()->for($activeEvent)->create(['name' => 'Stage Crew', 'quota' => 4]);

    $pendingVolunteerUser = User::factory()->volunteer()->create(['name' => 'Budi Pending']);
    $pendingVolunteer = VolunteerProfile::factory()->create(['user_id' => $pendingVolunteerUser->id]);
    Application::factory()->create([
        'volunteer_profile_id' => $pendingVolunteer->id,
        'position_id' => $position->id,
    ]);

    $acceptedVolunteerUser = User::factory()->volunteer()->create(['name' => 'Siti Diterima']);
    $acceptedVolunteer = VolunteerProfile::factory()->create(['user_id' => $acceptedVolunteerUser->id]);
    Application::factory()->accepted()->create([
        'volunteer_profile_id' => $acceptedVolunteer->id,
        'position_id' => $position->id,
    ]);

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    $otherEvent = Event::factory()->active()->for($otherProfile, 'organizer')->create();
    $otherPosition = EventPosition::factory()->for($otherEvent)->create();
    $otherVolunteerUser = User::factory()->volunteer()->create(['name' => 'Pelamar EO Lain']);
    $otherVolunteer = VolunteerProfile::factory()->create(['user_id' => $otherVolunteerUser->id]);
    Application::factory()->create([
        'volunteer_profile_id' => $otherVolunteer->id,
        'position_id' => $otherPosition->id,
    ]);

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertViewHas('totalAcceptedCrew', 1)
        ->assertViewHas('pendingApplicantsCount', 1)
        ->assertSee('Konser Musik Nusantara')
        ->assertSee('Budi Pending')
        ->assertSee('/ 4 crew')
        ->assertDontSee('Pelamar EO Lain');
});

test('eo dashboard menampilkan riwayat tagihan miliknya saja dan menghitung pipeline status', function () {
    $eo = User::factory()->eo()->create();
    $profile = OrganizerProfile::factory()->verified()->create(['user_id' => $eo->id]);
    $event = Event::factory()->for($profile, 'organizer')->create([
        'title' => 'Festival Lunas Milikku',
        'status' => EventStatus::Closed,
    ]);
    Payment::factory()->paid()->for($event)->create([
        'package_name' => 'Paket Unggulan',
        'amount' => 150_000,
    ]);

    $otherEo = User::factory()->eo()->create();
    $otherProfile = OrganizerProfile::factory()->verified()->create(['user_id' => $otherEo->id]);
    $otherEvent = Event::factory()->active()->for($otherProfile, 'organizer')->create(['title' => 'Event Tagihan EO Lain']);
    Payment::factory()->paid()->for($otherEvent)->create(['package_name' => 'Paket Rahasia Lain']);

    $this->actingAs($eo)
        ->get(route('eo.dashboard'))
        ->assertOk()
        ->assertViewHas('closedCount', 1)
        ->assertViewHas('finishedCount', 0)
        ->assertSee('Festival Lunas Milikku')
        ->assertSee('Paket Unggulan')
        ->assertSee('Rp 150.000')
        ->assertDontSee('Paket Rahasia Lain')
        ->assertDontSee('Event Tagihan EO Lain');
});
