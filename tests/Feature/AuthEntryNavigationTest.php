<?php

use App\Models\User;

test('auth entry pages stay accessible for separate tabs with no-store headers and same-tab guard redirect script', function (string $guard, string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]), $guard);
    foreach (['login', 'register', 'admin.login'] as $route) {
        $response = $this->get(route($route))
            ->assertOk()
            ->assertSee("sessionStorage.getItem('vola_tab_guard')", false)
            ->assertSee('window.location.replace(', false);
        expect($response->headers->get('Cache-Control'))->toContain('no-store');
    }
})->with([['crew', 'volunteer'], ['eo', 'eo'], ['admin', 'admin']]);

test('guest authentication pages are not cached and reload when restored from browser history', function (string $route) {
    $response = $this->get(route($route))->assertOk()->assertSee("window.addEventListener('pageshow'", false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with(['login', 'register', 'admin.login']);

test('the landing header only offers the matching dashboard when logged in and embeds tab isolation', function (string $guard, string $role, string $dashboard) {
    $response = $this->actingAs(User::factory()->create(['role' => $role]), $guard)->get(route('home'))->assertOk();
    $header = (new DOMDocument);
    @$header->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $navigation = $header->getElementsByTagName('header')->item(0);
    expect($navigation->textContent)->toContain('Dashboard')->not->toContain('Masuk');
    $links = collect($navigation->getElementsByTagName('a'))->map(fn (DOMElement $link): string => $link->getAttribute('href'));
    expect($links->all())->toContain(route($dashboard))->not->toContain(route('login'));

    $response->assertSee('window.__volaAuthIsolated = true;', false)
        ->assertSee("sessionStorage.getItem('vola_tab_guard')", false)
        ->assertSee(route($dashboard), false);
})->with([['crew', 'volunteer', 'dashboard'], ['eo', 'eo', 'eo.dashboard'], ['admin', 'admin', 'admin.dashboard']]);

test('admin sidebar vola logo links back to the landing page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee("sessionStorage.setItem('vola_tab_guard', 'admin')", false)
        ->assertSee('href="'.route('home').'"', false);
});

test('new registrants flash their tab guard without blocking multi-tab login entry routes', function (string $role, string $guard, string $cookie) {
    $this->post(route('register'), [
        'name' => 'Pengguna Baru', 'email' => 'new-reader@example.test', 'password' => 'password123',
        'password_confirmation' => 'password123', 'role' => $role,
    ])->assertRedirect()->assertSessionHas('vola_tab_guard', $guard);

    $this->withUnencryptedCookie($cookie, '1')->get(route('register'))->assertOk();
    $this->withUnencryptedCookie($cookie, '1')->get(route('login'))->assertOk();
})->with([['volunteer', 'crew', 'vola_session_active'], ['eo', 'eo', 'vola_session_active_eo']]);
