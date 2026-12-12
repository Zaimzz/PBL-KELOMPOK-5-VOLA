<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

test('legacy email migration accepts only accounts created before midnight on December twelfth', function (): void {
    $this->travelTo('2026-12-13 12:00:00');
    Notification::fake();
    $legacy = User::factory()->unverified()->create(['created_at' => '2026-12-11 23:59:59']);
    $boundary = User::factory()->unverified()->create(['created_at' => '2026-12-12 00:00:00']);
    $recent = User::factory()->unverified()->create(['created_at' => '2026-12-13 10:00:00']);
    $verified = User::factory()->create(['created_at' => '2026-12-01 00:00:00', 'email_verified_at' => '2026-12-02 08:00:00']);
    $migration = require database_path('migrations/2026_12_13_050240_verify_legacy_user_emails.php');

    $migration->up();
    $migration->up();

    expect($legacy->fresh()->hasVerifiedEmail())->toBeTrue();
    expect($legacy->fresh()->email_verified_at->format('Y-m-d H:i:s'))->toBe('2026-12-11 23:59:59');
    expect($boundary->fresh()->hasVerifiedEmail())->toBeFalse();
    expect($recent->fresh()->hasVerifiedEmail())->toBeFalse();
    expect($verified->fresh()->email_verified_at->format('Y-m-d H:i:s'))->toBe('2026-12-02 08:00:00');
    Notification::assertNothingSent();
});

test('legacy accounts can log in without confirming their email', function (UserRole $role, string $guard, string $dashboard): void {
    $this->travelTo('2026-12-13 12:00:00');
    $user = User::factory()->unverified()->create(['role' => $role, 'created_at' => '2026-12-11 23:59:59']);
    $migration = require database_path('migrations/2026_12_13_050240_verify_legacy_user_emails.php');
    $migration->up();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'role' => $role->value])
        ->assertRedirect(route($dashboard, absolute: false));

    $this->assertAuthenticatedAs($user, $guard);
    $this->withUnencryptedCookie($guard === 'eo' ? 'vola_session_active_eo' : 'vola_session_active', '1')
        ->get(route($dashboard))->assertOk();
})->with([
    'Crew' => [UserRole::Volunteer, 'crew', 'dashboard'],
    'EO' => [UserRole::Eo, 'eo', 'eo.dashboard'],
]);

test('accounts created on December twelfth still require confirmation after the legacy migration', function (): void {
    $this->travelTo('2026-12-13 12:00:00');
    $user = User::factory()->unverified()->create(['created_at' => '2026-12-12 00:00:00']);
    $migration = require database_path('migrations/2026_12_13_050240_verify_legacy_user_emails.php');
    $migration->up();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'role' => 'volunteer'])
        ->assertRedirect(route('verification.notice', ['account' => $user->id]));

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('legacy accounts remain suspended even when email confirmation is waived', function (): void {
    $this->travelTo('2026-12-13 12:00:00');
    $user = User::factory()->unverified()->create(['created_at' => '2026-12-11 12:00:00', 'status' => UserStatus::Suspended]);
    $migration = require database_path('migrations/2026_12_13_050240_verify_legacy_user_emails.php');
    $migration->up();

    $this->postJson(route('api.v1.login'), ['email' => $user->email, 'password' => 'password'])->assertForbidden();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
