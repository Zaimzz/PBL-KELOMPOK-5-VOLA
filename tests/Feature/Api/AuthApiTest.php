<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('volunteer can login via api and receive scoped bearer token', function (): void {
    $user = User::factory()->create([
        'email' => 'volunteer@vola.test',
        'password' => Hash::make('Password123'),
        'role' => UserRole::Volunteer,
        'status' => UserStatus::Active,
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'volunteer@vola.test',
        'password' => 'Password123',
        'device_name' => 'android-app',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'token',
            'token_type',
            'abilities',
            'user' => ['id', 'name', 'email', 'role', 'status'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'volunteer@vola.test')
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.remember_token');

    expect($response->json('abilities'))->toContain('events:read', 'applications:write');
    expect($user->tokens()->count())->toBe(1);
});

test('login fails with 401 for invalid credentials', function (): void {
    User::factory()->create([
        'email' => 'user@vola.test',
        'password' => Hash::make('Password123'),
    ]);

    $this->postJson('/api/v1/login', [
        'email' => 'user@vola.test',
        'password' => 'WrongPassword',
    ])->assertUnauthorized()
        ->assertJsonPath('message', 'Kredensial tidak valid.');
});

test('suspended user cannot login via api and receives 403', function (): void {
    User::factory()->create([
        'email' => 'suspended@vola.test',
        'password' => Hash::make('Password123'),
        'status' => UserStatus::Suspended,
    ]);

    $this->postJson('/api/v1/login', [
        'email' => 'suspended@vola.test',
        'password' => 'Password123',
    ])->assertForbidden();
});

test('login endpoint enforces rate limit 5 attempts per minute', function (): void {
    User::factory()->create([
        'email' => 'throttle@vola.test',
        'password' => Hash::make('Password123'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/login', [
            'email' => 'throttle@vola.test',
            'password' => 'WrongPass',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/v1/login', [
        'email' => 'throttle@vola.test',
        'password' => 'WrongPass',
    ])->assertStatus(429);
});

test('guest cannot access /api/v1/me and receives 401 json', function (): void {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

test('authenticated user can inspect profile and revoke token on logout', function (): void {
    $user = User::factory()->create([
        'role' => UserRole::Volunteer,
        'status' => UserStatus::Active,
    ]);

    $token = $user->createToken('test-device', ['events:read'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    $this->withToken($token)
        ->postJson('/api/v1/logout')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

test('logout-all revokes all user tokens', function (): void {
    $user = User::factory()->create(['status' => UserStatus::Active]);
    $user->createToken('device-1');
    $user->createToken('device-2');

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/logout-all')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

test('unverified account cannot receive an API token and gets 403', function (): void {
    $user = User::factory()->unverified()->create();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertForbidden()->assertJsonPath('message', 'Verifikasi alamat email Anda sebelum masuk.');

    expect($user->tokens()->count())->toBe(0);
});

test('unverified account with an old API token is blocked from protected endpoints but can logout', function (): void {
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('old-device', ['applications:read', 'applications:write'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    $this->getJson('/api/v1/applications')->assertForbidden();
    $this->postJson('/api/v1/applications', [])->assertForbidden();
    $this->postJson('/api/v1/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
    $this->assertDatabaseCount('applications', 0);
});
