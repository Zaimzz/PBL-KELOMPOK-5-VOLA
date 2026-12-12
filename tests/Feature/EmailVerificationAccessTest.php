<?php

use App\Enums\UserRole;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('unverified accounts cannot open their dashboard even with an existing session', function (UserRole $role, string $guard, string $dashboard): void {
    $user = User::factory()->unverified()->create(['role' => $role]);

    $this->actingAs($user, $guard)->get(route($dashboard))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSee($user->email)->assertSee('Verifikasi email Anda');
    $this->getJson(route($dashboard))->assertForbidden();
})->with([
    'Crew' => [UserRole::Volunteer, 'crew', 'dashboard'],
    'EO' => [UserRole::Eo, 'eo', 'eo.dashboard'],
    'Admin' => [UserRole::Admin, 'admin', 'admin.dashboard'],
]);

test('unverified crew cannot record interest in news', function (): void {
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $article = NewsArticle::factory()->create();

    $this->actingAs($user)->postJson(route('news.interest', $article))->assertForbidden();

    $this->assertDatabaseCount('news_interests', 0);
});

test('password login sends an unverified account to verification and preserves the selected news', function (UserRole $role, string $guard): void {
    $user = User::factory()->unverified()->create(['role' => $role]);
    $newsUrl = route('home', ['berita' => 42]).'#berita';

    $this->withSession(['url.intended' => $newsUrl])->post(route('login'), [
        'email' => $user->email, 'password' => 'password', 'role' => $role->value,
    ])->assertRedirect(route('verification.notice', ['account' => $user->id]))
        ->assertSessionHas('url.intended', $newsUrl);

    $this->assertAuthenticatedAs($user, $guard);
    expect($user->fresh()->email_verified_at)->toBeNull();
})->with([
    'Crew' => [UserRole::Volunteer, 'crew'],
    'EO' => [UserRole::Eo, 'eo'],
]);

test('a verification link opened while logged out resumes after password login', function (): void {
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);

    $this->get($url)->assertRedirect(route('login'));
    $this->post(route('login'), [
        'email' => $user->email, 'password' => 'password', 'role' => 'volunteer',
    ])->assertRedirect($url);
    $this->withUnencryptedCookie('vola_session_active', '1')->get($url)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get(route('dashboard'))->assertOk();
});

test('verification selects the matching EO session when crew is also logged in', function (): void {
    $this->freezeTime();
    $crew = User::factory()->unverified()->create();
    $eo = User::factory()->eo()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $eo->id, 'hash' => sha1($eo->email),
    ]);

    $this->actingAs($crew, 'crew')->actingAs($eo, 'eo')->get($url)
        ->assertRedirect(route('eo.dashboard', absolute: false).'?verified=1');

    expect($eo->fresh()->hasVerifiedEmail())->toBeTrue();
    expect($crew->fresh()->hasVerifiedEmail())->toBeFalse();
    $this->assertAuthenticatedAs($crew, 'crew');
    $this->assertAuthenticatedAs($eo, 'eo');
});

test('expired verification links cannot unlock an account', function (): void {
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a signed link for another account cannot verify either account', function (): void {
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $other->id, 'hash' => sha1($other->email),
    ]);

    $this->actingAs($user)->get($url)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    expect($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('verification returns the reader to the selected news popup', function (): void {
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $newsUrl = route('home', ['berita' => 42]).'#berita';
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->withSession(['url.intended' => $newsUrl])->get($url)->assertRedirect($newsUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('resending verification targets the selected account rather than another logged in role', function (): void {
    Notification::fake();
    $crew = User::factory()->create();
    $eo = User::factory()->eo()->unverified()->create();

    $this->actingAs($crew, 'crew')->actingAs($eo, 'eo')
        ->get(route('verification.notice', ['account' => $eo->id]))->assertSee($eo->email)->assertDontSee($crew->email);
    $this->from(route('verification.notice', ['account' => $eo->id]))
        ->post(route('verification.send', ['account' => $eo->id]))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentToTimes($eo, VerifyEmail::class, 1);
    Notification::assertNotSentTo($crew, VerifyEmail::class);
});

test('an unverified EO can use the EO verification resend endpoint', function (): void {
    Notification::fake();
    $eo = User::factory()->eo()->unverified()->create();

    $this->actingAs($eo, 'eo')->post(route('eo.verification.send'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentToTimes($eo, VerifyEmail::class, 1);
});

test('a blocked EO dashboard displays verification for the EO while another unverified crew is logged in', function (): void {
    $crew = User::factory()->unverified()->create();
    $eo = User::factory()->eo()->unverified()->create();

    $this->actingAs($crew, 'crew')->actingAs($eo, 'eo')
        ->get(route('eo.dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertSee($eo->email)->assertDontSee($crew->email);
});

test('registration mail failure keeps the account pending and allows a later resend', function (): void {
    Exceptions::fake();
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('Mail unavailable'));

    $this->post(route('register'), [
        'name' => 'Crew Email', 'email' => 'pending@example.test', 'role' => 'volunteer',
        'password' => 'Password123', 'password_confirmation' => 'Password123',
    ])->assertSessionHasErrors(['verification' => 'Akun berhasil dibuat, tetapi email verifikasi belum berhasil dikirim. Silakan coba kirim ulang.']);

    $user = User::query()->where('email', 'pending@example.test')->sole();
    $this->assertAuthenticatedAs($user, 'crew');
    expect($user->email_verified_at)->toBeNull();
    Exceptions::assertReported(RuntimeException::class);

    Notification::fake();
    $this->withUnencryptedCookie('vola_session_active', '1')
        ->post(route('verification.send', ['account' => $user->id]))
        ->assertSessionHas('status', 'verification-link-sent');
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

test('changing crew email removes verification and blocks dashboard access until reconfirmed', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('settings.update.email'), ['email' => '  New.Email@Example.Test  '])
        ->assertRedirect(route('verification.notice', ['account' => $user->id]));

    expect($user->fresh()->email)->toBe('new.email@example.test');
    expect($user->fresh()->email_verified_at)->toBeNull();
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('saving the same crew email keeps verification without sending a new email', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('settings.index'))
        ->put(route('settings.update.email'), ['email' => $user->email])
        ->assertRedirect(route('settings.index'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Notification::assertNothingSent();
});
