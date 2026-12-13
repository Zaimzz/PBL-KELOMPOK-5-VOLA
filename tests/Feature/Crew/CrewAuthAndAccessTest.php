<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('crew dapat melakukan registrasi akun volunteer dengan data valid', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Adhe Widya',
        'email' => 'crewbaru@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'volunteer',
    ]);

    $user = User::where('email', 'crewbaru@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->role)->toBe(UserRole::Volunteer);
    expect($user->volunteerProfile)->not->toBeNull();

    $this->assertAuthenticated('crew');
    $response->assertRedirect(route('verification.notice', ['account' => $user->id]));
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

test('registrasi crew menolak email duplikat, field kosong, dan konfirmasi password tidak cocok', function () {
    User::factory()->volunteer()->create(['email' => 'sudahada@example.com']);

    $this->post('/register', [
        'name' => '',
        'email' => 'SUDAHADA@example.com',
        'password' => '123',
        'password_confirmation' => '456',
        'role' => 'volunteer',
    ])->assertSessionHasErrors(['name', 'email', 'password']);

    $this->assertGuest('crew');
});

test('crew dapat login menggunakan guard crew dan logout kembali', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $loginResponse = $this->post('/login', [
        'email' => $crew->email,
        'password' => 'password',
        'role' => 'volunteer',
    ]);

    $this->assertAuthenticatedAs($crew, 'crew');
    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $logoutResponse = $this->post(route('logout'));

    $this->assertGuest('crew');
    $logoutResponse->assertRedirect('/');
});

test('proteksi login gagal, guest redirect, larangan akses lintas role, dan akun suspended crew', function () {
    $crew = User::factory()->volunteer()->create();
    VolunteerProfile::factory()->create(['user_id' => $crew->id]);

    $this->post('/login', [
        'email' => $crew->email,
        'password' => 'salah-total',
        'role' => 'volunteer',
    ])->assertSessionHasErrors('email');

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->actingAs($crew, 'crew')
        ->get(route('eo.dashboard'))
        ->assertForbidden();

    $this->actingAs($crew, 'crew')
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    auth()->guard('crew')->logout();

    $eo = User::factory()->eo()->create();
    $this->actingAs($eo, 'eo')
        ->get(route('applications.index'))
        ->assertForbidden();

    auth()->guard('eo')->logout();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin, 'admin')
        ->get(route('my-events.index'))
        ->assertForbidden();

    auth()->guard('admin')->logout();

    $suspendedCrew = User::factory()->volunteer()->create(['status' => UserStatus::Suspended]);
    VolunteerProfile::factory()->create(['user_id' => $suspendedCrew->id]);

    $this->actingAs($suspendedCrew, 'crew')
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest('crew');
});
