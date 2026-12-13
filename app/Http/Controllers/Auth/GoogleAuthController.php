<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\IntendedRedirect;
use App\Support\SupabaseAuthService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class GoogleAuthController extends Controller
{
    private const SESSION_VERIFIER_KEY = 'supabase_google_code_verifier';

    public function __construct(private readonly SupabaseAuthService $supabase) {}

    public function redirect(): RedirectResponse
    {
        if (! $this->supabase->isConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Layanan masuk dengan Google belum dikonfigurasi.',
            ]);
        }

        $codeVerifier = $this->supabase->newCodeVerifier();

        session([self::SESSION_VERIFIER_KEY => $codeVerifier]);

        return redirect()->away($this->supabase->authorizationUrl(
            route('auth.google.callback'),
            $this->supabase->codeChallenge($codeVerifier),
        ));
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->supabase->isConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Layanan masuk dengan Google belum dikonfigurasi.',
            ]);
        }

        if ($request->filled('error')) {
            $request->session()->forget([self::SESSION_VERIFIER_KEY, 'google_user']);

            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi Google dibatalkan.',
            ]);
        }

        $codeVerifier = (string) $request->session()->pull(self::SESSION_VERIFIER_KEY);
        $authCode = trim((string) $request->query('code', ''));

        if ($codeVerifier === '' || $authCode === '') {
            $request->session()->forget('google_user');

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi masuk Google tidak valid. Silakan coba lagi.',
            ]);
        }

        try {
            $supabaseSession = $this->supabase->exchangeCode($authCode, $codeVerifier);

            $supabaseUser = is_array($supabaseSession['user'] ?? null)
                ? $supabaseSession['user']
                : $this->supabase->userFromAccessToken((string) ($supabaseSession['access_token'] ?? ''));
        } catch (Throwable $exception) {
            $request->session()->forget('google_user');

            Log::warning('Supabase Google OAuth callback gagal.', [
                'error' => $exception->getMessage(),
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk menggunakan akun Google. Silakan coba lagi.',
            ]);
        }

        [$googleEmail, $googleId, $googleName, $googleAvatar] = $this->extractGoogleIdentity($supabaseUser);

        if ($googleEmail === '' || $googleId === '') {
            $request->session()->forget('google_user');

            return redirect()->route('login')->withErrors([
                'email' => 'Informasi akun Google tidak lengkap. Silakan gunakan akun lain.',
            ]);
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $googleEmail)
            ->first();

        if ($user) {
            if ($user->role === UserRole::Admin) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Admin tidak dapat masuk melalui akun Google. Silakan gunakan portal Administrator.',
                ]);
            }

            if ($user->status === UserStatus::Suspended) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun ini ditangguhkan.',
                ]);
            }

            if (blank($user->google_id)) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Email ini sudah terdaftar menggunakan kata sandi. Silakan masuk menggunakan email dan kata sandi Anda.',
                ]);
            }

            if ((string) $user->google_id !== $googleId) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Google tidak sesuai dengan akun yang terdaftar.',
                ]);
            }

            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $this->loginAuthenticatedUser($request, $user);
        }

        session(['google_user' => [
            'name' => $googleName !== '' ? $googleName : Str::before($googleEmail, '@'),
            'email' => $googleEmail,
            'google_id' => $googleId,
            'avatar_path' => $googleAvatar,
        ]]);

        return redirect()->route('auth.google.chooseRole');
    }

    public function showChooseRole(): RedirectResponse|View
    {
        if (! session()->has('google_user')) {
            return redirect()->route('login');
        }

        return view('auth.google-choose-role');
    }

    public function chooseRole(Request $request): RedirectResponse
    {
        if (! session()->has('google_user')) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(['volunteer', 'eo'])],
        ], [
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak valid.',
        ]);

        $googleData = session('google_user');

        if (! is_array($googleData) || empty($googleData['email']) || empty($googleData['google_id'])) {
            session()->forget('google_user');

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi pendaftaran Google telah berakhir. Silakan ulangi proses masuk dengan Google.',
            ]);
        }

        $email = Str::lower(trim((string) $googleData['email']));
        $googleId = (string) $googleData['google_id'];
        $name = trim((string) ($googleData['name'] ?? Str::before($email, '@')));

        $existingUser = User::where('email', $email)
            ->orWhere('google_id', $googleId)
            ->first();

        if ($existingUser) {
            session()->forget('google_user');

            if ($existingUser->role === UserRole::Admin) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Admin tidak dapat masuk melalui akun Google. Silakan gunakan portal Administrator.',
                ]);
            }

            if (blank($existingUser->google_id) || (string) $existingUser->google_id !== $googleId) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
                ]);
            }

            return $this->loginAuthenticatedUser($request, $existingUser);
        }

        $user = DB::transaction(function () use ($name, $email, $googleId, $googleData, $validated): User {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => null,
                'google_id' => $googleId,
                'avatar_path' => $googleData['avatar_path'] ?? null,
                'email_verified_at' => now(),
                'role' => $validated['role'],
                'status' => UserStatus::Active,
            ]);

            if ($validated['role'] === 'eo') {
                $user->organizerProfile()->create([
                    'organization_name' => $name,
                ]);
            } else {
                $user->volunteerProfile()->create([]);
            }

            return $user;
        });

        session()->forget('google_user');

        event(new Registered($user));

        return $this->loginAuthenticatedUser($request, $user);
    }

    /**
     * @param  array<string, mixed>  $supabaseUser
     * @return array{0: string, 1: string, 2: string, 3: ?string}
     */
    private function extractGoogleIdentity(array $supabaseUser): array
    {
        $email = Str::lower(trim((string) ($supabaseUser['email'] ?? '')));
        $googleId = '';
        $name = '';
        $avatar = null;

        foreach ((array) ($supabaseUser['identities'] ?? []) as $identity) {
            if (! is_array($identity) || ($identity['provider'] ?? null) !== 'google') {
                continue;
            }

            $googleId = trim((string) ($identity['id'] ?? ''));

            $identityData = is_array($identity['identity_data'] ?? null) ? $identity['identity_data'] : [];
            $name = trim((string) ($identityData['full_name'] ?? $identityData['name'] ?? ''));
            $avatar = $identityData['avatar_url'] ?? $identityData['picture'] ?? null;

            break;
        }

        $metadata = is_array($supabaseUser['user_metadata'] ?? null) ? $supabaseUser['user_metadata'] : [];

        if ($name === '') {
            $name = trim((string) ($metadata['full_name'] ?? $metadata['name'] ?? $metadata['display_name'] ?? ''));
        }

        if (blank($avatar)) {
            $avatar = $metadata['avatar_url'] ?? $metadata['picture'] ?? null;
        }

        if ($googleId === '') {
            $googleId = trim((string) ($supabaseUser['id'] ?? ''));
        }

        return [
            $email,
            $googleId,
            $name,
            is_string($avatar) && $avatar !== '' ? $avatar : null,
        ];
    }

    private function loginAuthenticatedUser(Request $request, User $user): RedirectResponse
    {
        $guardName = $user->role === UserRole::Eo ? 'eo' : 'crew';

        Auth::guard($guardName)->login($user);
        Auth::shouldUse($guardName);

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->put("auth_remember_{$guardName}", false);
            $request->session()->flash('vola_tab_guard', $guardName);

            if ($guardName === 'crew') {
                $request->session()->put('auth_remember', false);
            }
        }

        if ($guardName === 'eo') {
            Cookie::queue('vola_session_active_eo', '1', 0, '/', null, null, false, false, 'Lax');
            Cookie::queue(Cookie::forget('vola_remember_eo'));
        } else {
            Cookie::queue('vola_session_active', '1', 0, '/', null, null, false, false, 'Lax');
            Cookie::queue(Cookie::forget('vola_remember'));
        }

        $dashboardRoute = match ($user->role) {
            UserRole::Eo => route('eo.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        return IntendedRedirect::to($request, $user->role, $dashboardRoute);
    }
}
