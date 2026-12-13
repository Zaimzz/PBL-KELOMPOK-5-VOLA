<?php

use App\Enums\UserRole;
use App\Models\User;

test('admin login ignores cross-role intended url and redirects to admin dashboard', function (string $intendedUrl) {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'password' => 'password123',
    ]);

    $this->withSession(['url.intended' => $intendedUrl])
        ->post(route('admin.login'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])
        ->assertRedirect(route('admin.dashboard', absolute: false));
})->with([
    'eo dashboard' => '/eo/dashboard',
    'crew dashboard' => '/dashboard',
    'external url' => 'https://evil.example/admin/dashboard',
]);

test('admin login preserves valid admin intended url', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'password' => 'password123',
    ]);

    $intendedUrl = route('admin.users.index');

    $this->withSession(['url.intended' => $intendedUrl])
        ->post(route('admin.login'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])
        ->assertRedirect($intendedUrl);
});

test('crew login ignores admin and eo intended urls and redirects to crew dashboard', function (string $intendedUrl) {
    $crew = User::factory()->create([
        'role' => UserRole::Volunteer,
        'password' => 'password123',
    ]);

    $this->withSession(['url.intended' => $intendedUrl])
        ->post(route('login'), [
            'email' => $crew->email,
            'password' => 'password123',
            'role' => 'volunteer',
        ])
        ->assertRedirect(route('dashboard', absolute: false));
})->with([
    'admin dashboard' => '/admin/dashboard',
    'eo dashboard' => '/eo/dashboard',
]);

test('crew login preserves valid crew intended url', function () {
    $crew = User::factory()->create([
        'role' => UserRole::Volunteer,
        'password' => 'password123',
    ]);

    $intendedUrl = route('crew.news.interested');

    $this->withSession(['url.intended' => $intendedUrl])
        ->post(route('login'), [
            'email' => $crew->email,
            'password' => 'password123',
            'role' => 'volunteer',
        ])
        ->assertRedirect($intendedUrl);
});

test('eo login ignores non-eo intended urls and preserves valid eo intended url', function () {
    $eo = User::factory()->create([
        'role' => UserRole::Eo,
        'password' => 'password123',
    ]);

    $this->withSession(['url.intended' => '/admin/dashboard'])
        ->post(route('login'), [
            'email' => $eo->email,
            'password' => 'password123',
            'role' => 'eo',
        ])
        ->assertRedirect(route('eo.dashboard', absolute: false));

    $this->post(route('eo.logout'));

    $validEoUrl = route('eo.billing.index');

    $this->withSession(['url.intended' => $validEoUrl])
        ->post(route('login'), [
            'email' => $eo->email,
            'password' => 'password123',
            'role' => 'eo',
        ])
        ->assertRedirect($validEoUrl);
});

test('eo billing and event routes return 404 for non-numeric identifiers instead of 500 or 405', function (string $uri) {
    $eo = User::factory()->create([
        'role' => UserRole::Eo,
    ]);

    $this->actingAs($eo, 'eo')
        ->get($uri)
        ->assertNotFound();
})->with([
    'invalid billing id' => '/eo/billing/abc',
    'invalid event id' => '/eo/events/abc',
    'invalid event edit id' => '/eo/events/abc/edit',
    'invalid billing invoice id' => '/eo/billing/abc/invoice',
]);
