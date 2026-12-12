<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidSession
{
    /**
     * Handle an incoming request.
     *
     * Memastikan sesi non-ingat-saya (temporary session) otomatis berakhir
     * ketika browser ditutup (cookie sesi guard terkait hilang), serta
     * menghentikan sesi akun yang telah ditangguhkan (suspended) per guard
     * tanpa mengganggu sesi role lain yang sedang aktif di tab berbeda.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guardConfigs = [
            'crew' => [
                'remember_key' => 'auth_remember_crew',
                'session_cookie' => 'vola_session_active',
                'remember_cookie' => 'vola_remember',
                'login_route' => 'login',
            ],
            'eo' => [
                'remember_key' => 'auth_remember_eo',
                'session_cookie' => 'vola_session_active_eo',
                'remember_cookie' => 'vola_remember_eo',
                'login_route' => 'login',
            ],
            'admin' => [
                'remember_key' => 'auth_remember_admin',
                'session_cookie' => 'vola_session_active_admin',
                'remember_cookie' => 'vola_remember_admin',
                'login_route' => 'admin.login',
            ],
        ];

        $requestGuard = $this->resolveRequestGuard($request);
        $suspendedRedirectRoute = null;
        $currentGuardSuspended = false;
        $anyGuardLoggedOut = false;

        foreach ($guardConfigs as $guardName => $config) {
            if (! Auth::guard($guardName)->check()) {
                continue;
            }

            $user = Auth::guard($guardName)->user();

            if ($user && $user->status === UserStatus::Suspended) {
                Auth::guard($guardName)->logout();
                $request->session()->forget($config['remember_key']);

                if ($guardName === 'crew') {
                    $request->session()->forget('auth_remember');
                }

                Cookie::queue(Cookie::forget($config['remember_cookie']));
                Cookie::queue(Cookie::forget($config['session_cookie']));

                $anyGuardLoggedOut = true;

                if ($guardName === $requestGuard) {
                    $currentGuardSuspended = true;
                    $suspendedRedirectRoute = $config['login_route'];
                } elseif ($suspendedRedirectRoute === null) {
                    $suspendedRedirectRoute = $config['login_route'];
                }

                continue;
            }

            // Periksa apakah guard ini login tanpa 'Ingat saya'
            $rememberFlag = $guardName === 'crew'
                ? $request->session()->get('auth_remember_crew', $request->session()->get('auth_remember'))
                : $request->session()->get($config['remember_key']);

            if ($rememberFlag === false && ! $request->hasCookie($config['session_cookie'])) {
                Auth::guard($guardName)->logout();
                $request->session()->forget($config['remember_key']);

                if ($guardName === 'crew') {
                    $request->session()->forget('auth_remember');
                }

                $anyGuardLoggedOut = true;
            }
        }

        $noActiveGuards = ! Auth::guard('crew')->check()
            && ! Auth::guard('eo')->check()
            && ! Auth::guard('admin')->check();

        if ($anyGuardLoggedOut && $noActiveGuards) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($currentGuardSuspended || ($suspendedRedirectRoute !== null && $noActiveGuards)) {
            return redirect()->route($suspendedRedirectRoute)->withErrors([
                'auth' => 'Akun Anda telah ditangguhkan karena melanggar ketentuan. Silakan hubungi administrator.',
                'email' => 'Akun ini ditangguhkan.',
            ]);
        }

        $response = $next($request);

        if (
            $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->is('api/*', 'eo/api/*', 'admin/api/*')
            && ($request->user('crew') || $request->user('eo') || $request->user('admin'))
            && ! $response->isRedirection()
            && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')
        ) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function resolveRequestGuard(Request $request): string
    {
        if ($request->is('admin', 'admin/*')) {
            return 'admin';
        }

        if ($request->is('eo', 'eo/*')) {
            return 'eo';
        }

        return 'crew';
    }
}
