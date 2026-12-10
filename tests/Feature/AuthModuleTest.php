<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\OrganizerProfile;
use App\Models\User;
use App\Models\VolunteerProfile;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthModuleTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_CREDENTIAL_ERROR = 'Email atau kata sandi tidak valid.';

    public function test_halaman_login_dan_login_admin_dapat_diakses(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();

        $adminLoginResponse = $this->get(route('admin.login'));
        $adminLoginResponse->assertOk();
        $adminLoginResponse->assertDontSee('Lupa kata sandi?');
        $adminLoginResponse->assertDontSee(route('password.request'));
    }

    public function test_login_crew_berhasil_dengan_kredensial_valid(): void
    {
        $crew = User::factory()->create([
            'email' => 'crew.test@vola.id',
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Active,
        ]);

        $response = $this->post('/login', [
            'email' => $crew->email,
            'password' => 'password',
            'role' => 'volunteer',
        ]);

        $this->assertAuthenticatedAs($crew, 'web');
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_eo_berhasil_dengan_kredensial_valid(): void
    {
        $eo = User::factory()->create([
            'email' => 'eo.test@vola.id',
            'role' => UserRole::Eo,
            'status' => UserStatus::Active,
        ]);

        $response = $this->post('/login', [
            'email' => $eo->email,
            'password' => 'password',
            'role' => 'eo',
        ]);

        $this->assertAuthenticatedAs($eo, 'eo');
        $response->assertRedirect(route('eo.dashboard', absolute: false));
    }

    public function test_login_admin_berhasil_dengan_kredensial_admin_vola(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->post('/admin/login', [
            'email' => 'admin@vola.id',
            'password' => 'password',
        ]);

        $this->assertAuthenticated('admin');
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_login_gagal_dengan_password_salah_dan_email_tidak_terdaftar(): void
    {
        $crew = User::factory()->create([
            'email' => 'crew.wrongpass@vola.id',
            'role' => UserRole::Volunteer,
        ]);

        $response = $this->post('/login', [
            'email' => $crew->email,
            'password' => 'password-salah',
            'role' => 'volunteer',
        ]);

        $this->assertGuest('web');
        $response->assertSessionHasErrors([
            'email' => self::GENERIC_CREDENTIAL_ERROR,
            'password' => self::GENERIC_CREDENTIAL_ERROR,
        ]);

        $unregisteredCrewResponse = $this->post('/login', [
            'email' => 'belum.terdaftar@vola.id',
            'password' => 'password',
            'role' => 'volunteer',
        ]);

        $this->assertGuest('web');
        $unregisteredCrewResponse->assertSessionHasErrors([
            'email' => self::GENERIC_CREDENTIAL_ERROR,
            'password' => self::GENERIC_CREDENTIAL_ERROR,
        ]);

        $this->seed(AdminUserSeeder::class);

        $adminResponse = $this->post('/admin/login', [
            'email' => 'admin@vola.id',
            'password' => 'salah-total',
        ]);

        $this->assertGuest('admin');
        $adminResponse->assertSessionHasErrors([
            'email' => self::GENERIC_CREDENTIAL_ERROR,
        ]);

        $unregisteredAdminResponse = $this->post('/admin/login', [
            'email' => 'unknown.admin@vola.id',
            'password' => 'password',
        ]);

        $this->assertGuest('admin');
        $unregisteredAdminResponse->assertSessionHasErrors([
            'email' => self::GENERIC_CREDENTIAL_ERROR,
        ]);
    }

    public function test_login_gagal_validasi_input_kosong_dan_format_email_tidak_valid(): void
    {
        $emptyResponse = $this->post('/login', [
            'email' => '',
            'password' => '',
        ]);

        $emptyResponse->assertSessionHasErrors([
            'email' => 'Email wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);

        $invalidEmailResponse = $this->post('/login', [
            'email' => 'bukan-format-email',
            'password' => 'password123',
        ]);

        $invalidEmailResponse->assertSessionHasErrors([
            'email' => 'Format email tidak valid.',
        ]);
    }

    public function test_login_gagal_ketika_role_tidak_sesuai_atau_akun_ditangguhkan(): void
    {
        $crew = User::factory()->create([
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Active,
        ]);

        $mismatchResponse = $this->post('/login', [
            'email' => $crew->email,
            'password' => 'password',
            'role' => 'eo',
        ]);

        $this->assertGuest('web');
        $this->assertGuest('eo');
        $mismatchResponse->assertInvalid(['auth']);

        $eo = User::factory()->create([
            'role' => UserRole::Eo,
            'status' => UserStatus::Active,
        ]);

        $eoMismatchResponse = $this->post('/login', [
            'email' => $eo->email,
            'password' => 'password',
            'role' => 'volunteer',
        ]);

        $this->assertGuest('web');
        $this->assertGuest('eo');
        $eoMismatchResponse->assertInvalid(['auth']);

        $adminAtPublicLogin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $adminPublicResponse = $this->post('/login', [
            'email' => $adminAtPublicLogin->email,
            'password' => 'password',
            'role' => 'volunteer',
        ]);

        $this->assertGuest('web');
        $this->assertGuest('admin');
        $adminPublicResponse->assertSessionHasErrors([
            'email' => self::GENERIC_CREDENTIAL_ERROR,
        ]);

        $nonAdminAtAdminLogin = $this->post('/admin/login', [
            'email' => $crew->email,
            'password' => 'password',
        ]);

        $this->assertGuest('admin');
        $nonAdminAtAdminLogin->assertSessionHasErrors([
            'email' => 'Akses ditolak. Hanya admin yang dapat masuk.',
        ]);

        $suspended = User::factory()->create([
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Suspended,
        ]);

        $suspendedResponse = $this->post('/login', [
            'email' => $suspended->email,
            'password' => 'password',
            'role' => 'volunteer',
        ]);

        $this->assertGuest('web');
        $suspendedResponse->assertSessionHasErrors([
            'auth' => 'Akun ini ditangguhkan. Silakan hubungi administrator untuk informasi lebih lanjut.',
        ]);
    }

    public function test_login_dibatasi_rate_limiter_setelah_lima_percobaan_gagal(): void
    {
        RateLimiter::clear('ratelimit.auth@vola.id|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'ratelimit.auth@vola.id',
                'password' => 'salah-terus',
                'role' => 'volunteer',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'ratelimit.auth@vola.id',
            'password' => 'salah-terus',
            'role' => 'volunteer',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            (string) session('errors')->first('email')
        );
    }

    public function test_registrasi_crew_berhasil(): void
    {
        $response = $this->post('/register', [
            'name' => 'Crew Baru VOLA',
            'email' => 'crew.baru@vola.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'volunteer',
        ]);

        $this->assertAuthenticated('web');
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'crew.baru@vola.id')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Volunteer, $user->role);
        $this->assertNotNull($user->volunteerProfile);
    }

    public function test_registrasi_eo_berhasil(): void
    {
        $response = $this->post('/register', [
            'name' => 'Organisasi EO Baru',
            'email' => 'eo.baru@vola.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'eo',
        ]);

        $this->assertAuthenticated('eo');
        $response->assertRedirect(route('eo.dashboard', absolute: false));

        $user = User::where('email', 'eo.baru@vola.id')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Eo, $user->role);
        $this->assertNotNull($user->organizerProfile);
        $this->assertSame('Organisasi EO Baru', $user->organizerProfile->organization_name);
    }

    public function test_registrasi_gagal_validasi_input_kosong_password_duplikat_dan_role_admin(): void
    {
        $emptyResponse = $this->post('/register', []);
        $emptyResponse->assertSessionHasErrors(['name', 'email', 'password', 'role']);

        $weakPasswordResponse = $this->post('/register', [
            'name' => 'User Lemah',
            'email' => 'lemah@vola.id',
            'password' => 'short',
            'password_confirmation' => 'short',
            'role' => 'volunteer',
        ]);
        $weakPasswordResponse->assertSessionHasErrors([
            'password' => 'Kata sandi harus minimal 8 karakter dan mengandung huruf serta angka.',
        ]);

        $mismatchPasswordResponse = $this->post('/register', [
            'name' => 'User Beda',
            'email' => 'beda@vola.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password456',
            'role' => 'volunteer',
        ]);
        $mismatchPasswordResponse->assertSessionHasErrors([
            'password' => 'Konfirmasi kata sandi tidak sesuai.',
        ]);

        User::factory()->create(['email' => 'duplikat@vola.id']);

        $duplicateResponse = $this->post('/register', [
            'name' => 'User Duplikat',
            'email' => 'DUPLIKAT@VOLA.ID',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'volunteer',
        ]);
        $duplicateResponse->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar.',
        ]);

        $invalidEmailResponse = $this->post('/register', [
            'name' => 'Format Email Salah',
            'email' => 'bukan-email-valid',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'volunteer',
        ]);
        $invalidEmailResponse->assertSessionHasErrors([
            'email' => 'Format email tidak valid.',
        ]);

        $adminRoleResponse = $this->post('/register', [
            'name' => 'Ilegal Admin',
            'email' => 'ilegal.admin@vola.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin',
        ]);
        $adminRoleResponse->assertInvalid(['role']);
        $this->assertGuest('web');
    }

    public function test_logout_crew_eo_dan_admin_berhasil(): void
    {
        $crew = User::factory()->create(['role' => UserRole::Volunteer]);
        $crewLogout = $this->actingAs($crew, 'web')->post(route('logout'));
        $this->assertGuest('web');
        $crewLogout->assertRedirect('/');

        $eo = User::factory()->create(['role' => UserRole::Eo]);
        $eoLogout = $this->actingAs($eo, 'eo')->post(route('eo.logout'));
        $this->assertGuest('eo');
        $eoLogout->assertRedirect('/');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $adminLogout = $this->actingAs($admin, 'admin')->post(route('admin.logout'));
        $this->assertGuest('admin');
        $adminLogout->assertRedirect('/admin/login');
    }

    public function test_guest_diarahkan_ke_login_saat_akses_halaman_terproteksi(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('eo.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_crew_hanya_dapat_akses_halaman_crew_dan_ditolak_di_eo_serta_admin(): void
    {
        $crew = User::factory()->create(['role' => UserRole::Volunteer]);
        VolunteerProfile::factory()->create(['user_id' => $crew->id]);

        $this->actingAs($crew, 'web')
            ->withSession(['auth_remember' => true])
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($crew, 'web')
            ->withSession(['auth_remember' => true])
            ->get(route('eo.dashboard'))
            ->assertForbidden();

        $this->actingAs($crew, 'web')
            ->withSession(['auth_remember' => true])
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_eo_hanya_dapat_akses_halaman_eo_dan_ditolak_di_crew_serta_admin(): void
    {
        $eo = User::factory()->create(['role' => UserRole::Eo]);
        OrganizerProfile::factory()->create(['user_id' => $eo->id]);

        $this->actingAs($eo, 'eo')
            ->withSession(['auth_remember_eo' => true])
            ->get(route('eo.dashboard'))
            ->assertOk();

        $this->actingAs($eo, 'eo')
            ->withSession(['auth_remember_eo' => true])
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($eo, 'eo')
            ->withSession(['auth_remember_eo' => true])
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_hanya_dapat_akses_halaman_admin_dan_ditolak_di_crew_serta_eo(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin, 'admin')
            ->withSession(['auth_remember_admin' => true])
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($admin, 'admin')
            ->withSession(['auth_remember_admin' => true])
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->withSession(['auth_remember_admin' => true])
            ->get(route('eo.dashboard'))
            ->assertForbidden();
    }

    public function test_multi_tab_login_crew_eo_dan_admin_bersamaan_tanpa_saling_memutus_sesi(): void
    {
        $crew = User::factory()->create(['role' => UserRole::Volunteer]);
        VolunteerProfile::factory()->create(['user_id' => $crew->id]);

        $admin = User::factory()->create([
            'email' => 'admin@vola.id',
            'role' => UserRole::Admin,
        ]);

        $eo = User::factory()->create(['role' => UserRole::Eo]);
        OrganizerProfile::factory()->create(['user_id' => $eo->id]);

        $this->post('/login', [
            'email' => $crew->email,
            'password' => 'password',
            'role' => 'volunteer',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->withUnencryptedCookie('vola_session_active', '1')
            ->post('/admin/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->withUnencryptedCookies([
            'vola_session_active' => '1',
            'vola_session_active_admin' => '1',
        ])->post('/login', [
            'email' => $eo->email,
            'password' => 'password',
            'role' => 'eo',
        ])->assertRedirect(route('eo.dashboard', absolute: false));

        $this->assertAuthenticatedAs($crew, 'web');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($eo, 'eo');

        $cookies = [
            'vola_session_active' => '1',
            'vola_session_active_admin' => '1',
            'vola_session_active_eo' => '1',
        ];

        $this->withUnencryptedCookies($cookies)->get(route('dashboard'))->assertOk();
        $this->withUnencryptedCookies($cookies)->get(route('admin.dashboard'))->assertOk();
        $this->withUnencryptedCookies($cookies)->get(route('eo.dashboard'))->assertOk();

        $this->withUnencryptedCookies($cookies)
            ->post(route('admin.logout'))
            ->assertRedirect('/admin/login');

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($crew, 'web');
        $this->assertAuthenticatedAs($eo, 'eo');
    }

    public function test_validasi_keamanan_dasar_xss_dan_sql_injection_pada_form_autentikasi(): void
    {
        User::factory()->create([
            'email' => 'target.security@vola.id',
            'role' => UserRole::Volunteer,
            'status' => UserStatus::Active,
        ]);

        $sqliLogin = $this->post('/login', [
            'email' => "' OR '1'='1",
            'password' => "' OR '1'='1",
            'role' => 'volunteer',
        ]);
        $sqliLogin->assertSessionHasErrors(['email']);
        $this->assertGuest('web');

        $sqliAdmin = $this->post('/admin/login', [
            'email' => "admin@vola.id' --",
            'password' => 'apa-saja',
        ]);
        $sqliAdmin->assertSessionHasErrors(['email']);
        $this->assertGuest('admin');

        $xssPayload = "<script>alert('xss')</script>";
        $xssRegister = $this->post('/register', [
            'name' => $xssPayload,
            'email' => 'xss.test@vola.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'volunteer',
        ]);

        $xssRegister->assertRedirect(route('dashboard', absolute: false));
        $dashboard = $this->withUnencryptedCookie('vola_session_active', '1')
            ->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee($xssPayload, false);
        $dashboard->assertSee('&lt;script&gt;', false);
    }
}
