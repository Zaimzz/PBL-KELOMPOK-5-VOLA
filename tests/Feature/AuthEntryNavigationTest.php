<?php

use App\Models\User;

test('authenticated visitors are redirected home when revisiting any sign in or registration page', function (string $guard, string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]), $guard);
    foreach (['login', 'register', 'admin.login'] as $route) {
        $response = $this->get(route($route))->assertRedirect(route('home'));
        expect($response->headers->get('Cache-Control'))->toContain('no-store');
    }
})->with([['crew', 'volunteer'], ['eo', 'eo'], ['admin', 'admin']]);

test('guest authentication pages are not cached and reload when restored from browser history', function (string $route) {
    $response = $this->get(route($route))->assertOk()->assertSee("window.addEventListener('pageshow'", false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with(['login', 'register', 'admin.login']);

test('the landing header only offers the matching dashboard when logged in', function (string $guard, string $role, string $dashboard) {
    $response = $this->actingAs(User::factory()->create(['role' => $role]), $guard)->get(route('home'))->assertOk();
    $header = (new DOMDocument);
    @$header->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $navigation = $header->getElementsByTagName('header')->item(0);
    expect($navigation->textContent)->toContain('Dashboard')->not->toContain('Masuk');
    $links = collect($navigation->getElementsByTagName('a'))->map(fn (DOMElement $link): string => $link->getAttribute('href'));
    expect($links->all())->toContain(route($dashboard))->not->toContain(route('login'));
})->with([['crew', 'volunteer', 'dashboard'], ['eo', 'eo', 'eo.dashboard'], ['admin', 'admin', 'admin.dashboard']]);

test('new registrants are sent home when returning to the registration form', function (string $role, string $cookie) {
    $this->post(route('register'), [
        'name' => 'Pengguna Baru', 'email' => 'new-reader@example.test', 'password' => 'password123',
        'password_confirmation' => 'password123', 'role' => $role,
    ])->assertRedirect();
    $this->withUnencryptedCookie($cookie, '1')->get(route('register'))->assertRedirect(route('home'));
    $this->withUnencryptedCookie($cookie, '1')->get(route('login'))->assertRedirect(route('home'));
})->with([['volunteer', 'vola_session_active'], ['eo', 'vola_session_active_eo']]);
