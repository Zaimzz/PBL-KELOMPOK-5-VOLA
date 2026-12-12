<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFIER = 'test-code-verifier';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://testproject.supabase.co',
            'services.supabase.anon_key' => 'test-anon-key',
        ]);
    }

    private function fakeSupabaseGoogleUser(string $googleId, string $name, string $email, ?string $avatar = 'https://example.com/avatar.jpg'): void
    {
        Http::fake([
            'https://testproject.supabase.co/auth/v1/token*' => Http::response([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'user' => [
                    'id' => 'supabase-'.$googleId,
                    'email' => $email,
                    'user_metadata' => [
                        'full_name' => $name,
                        'avatar_url' => $avatar,
                    ],
                    'identities' => [
                        [
                            'provider' => 'google',
                            'id' => $googleId,
                            'identity_data' => [
                                'email' => $email,
                                'full_name' => $name,
                                'avatar_url' => $avatar,
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);
    }

    private function getGoogleCallback(array $session = []): TestResponse
    {
        return $this->withSession(['supabase_google_code_verifier' => self::VERIFIER, ...$session])
            ->get(route('auth.google.callback', ['code' => 'test-auth-code']));
    }

    public function test_google_redirect_sends_user_to_supabase_oauth(): void
    {
        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');

        $this->assertStringContainsString('testproject.supabase.co/auth/v1/authorize', $location);
        $this->assertStringContainsString('provider=google', $location);
        $this->assertStringContainsString('code_challenge=', $location);
        $this->assertStringContainsString('code_challenge_method=s256', $location);
        $response->assertSessionHas('supabase_google_code_verifier');
    }

    public function test_google_redirect_requires_supabase_configuration(): void
    {
        config(['services.supabase.anon_key' => null]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Layanan masuk dengan Google belum dikonfigurasi.']);
    }

    public function test_new_google_user_is_redirected_to_choose_role_and_can_register_as_crew(): void
    {
        $this->fakeSupabaseGoogleUser('google-crew-123', 'New Crew User', 'newcrew@example.com');

        $this->getGoogleCallback()->assertRedirect(route('auth.google.chooseRole'));

        $roleResponse = $this->post(route('auth.google.chooseRole.store'), [
            'role' => 'volunteer',
        ]);

        $roleResponse->assertRedirect(route('dashboard'));
        $roleResponse->assertCookie('vola_session_active');
        $this->assertAuthenticated();

        $user = User::where('email', 'newcrew@example.com')->firstOrFail();
        $this->assertEquals(UserRole::Volunteer, $user->role);
        $this->assertEquals('google-crew-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->volunteerProfile);
    }

    public function test_new_google_user_can_register_as_eo_with_organization_name(): void
    {
        $this->fakeSupabaseGoogleUser('google-eo-456', 'New EO User', 'neweo@example.com');

        $this->getGoogleCallback()->assertRedirect(route('auth.google.chooseRole'));

        $roleResponse = $this->post(route('auth.google.chooseRole.store'), [
            'role' => 'eo',
        ]);

        $roleResponse->assertRedirect(route('eo.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'neweo@example.com')->firstOrFail();
        $this->assertEquals(UserRole::Eo, $user->role);
        $this->assertEquals('google-eo-456', $user->google_id);
        $this->assertEquals('New EO User', $user->organizerProfile->organization_name);
    }

    public function test_google_choose_role_rejects_admin_role(): void
    {
        $this->withSession([
            'google_user' => [
                'name' => 'Attacker',
                'email' => 'attacker@example.com',
                'google_id' => 'google-attacker-999',
                'avatar_path' => null,
            ],
        ]);

        $response = $this->post(route('auth.google.chooseRole.store'), [
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);
    }

    public function test_existing_google_linked_user_can_login_directly(): void
    {
        $user = User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-linked-789',
            'role' => UserRole::Volunteer,
        ]);

        $this->fakeSupabaseGoogleUser('google-linked-789', $user->name, 'linked@example.com');

        $article = NewsArticle::factory()->create();
        $popupUrl = route('home', ['berita' => $article->id]).'#berita';
        $response = $this->getGoogleCallback(['url.intended' => $popupUrl]);

        $response->assertRedirect($popupUrl);
        $response->assertCookie('vola_session_active');
        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_password_registered_email_is_not_automatically_linked_to_google(): void
    {
        $user = User::factory()->create([
            'email' => 'password-only@example.com',
            'google_id' => null,
            'role' => UserRole::Volunteer,
        ]);

        $this->fakeSupabaseGoogleUser('google-unlinked-111', 'Password User', 'password-only@example.com');

        $response = $this->getGoogleCallback();

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_admin_account_cannot_login_via_google(): void
    {
        User::factory()->create([
            'email' => 'admin@vola.id',
            'google_id' => 'google-admin-1',
            'role' => UserRole::Admin,
        ]);

        $this->fakeSupabaseGoogleUser('google-admin-1', 'Super Admin', 'admin@vola.id');

        $response = $this->getGoogleCallback();

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_suspended_account_cannot_login_via_google(): void
    {
        User::factory()->create([
            'email' => 'suspended@example.com',
            'google_id' => 'google-suspended-1',
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Suspended,
        ]);

        $this->fakeSupabaseGoogleUser('google-suspended-1', 'Suspended User', 'suspended@example.com');

        $response = $this->getGoogleCallback();

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Akun ini ditangguhkan.',
        ]);
        $this->assertGuest();
    }

    public function test_cancelled_google_oauth_redirects_gracefully_to_login(): void
    {
        $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Autentikasi Google dibatalkan.',
        ]);
        $this->assertGuest();
    }

    public function test_callback_without_session_verifier_is_rejected(): void
    {
        $response = $this->get(route('auth.google.callback', ['code' => 'test-auth-code']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Sesi masuk Google tidak valid. Silakan coba lagi.',
        ]);
        $this->assertGuest();
    }

    public function test_callback_with_incomplete_google_identity_is_rejected(): void
    {
        Http::fake([
            'https://testproject.supabase.co/auth/v1/token*' => Http::response([
                'access_token' => 'test-access-token',
                'user' => [
                    'id' => 'supabase-unknown',
                    'email' => '',
                    'identities' => [],
                ],
            ], 200),
        ]);

        $response = $this->getGoogleCallback();

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Informasi akun Google tidak lengkap. Silakan gunakan akun lain.',
        ]);
        $this->assertGuest();
    }
}
