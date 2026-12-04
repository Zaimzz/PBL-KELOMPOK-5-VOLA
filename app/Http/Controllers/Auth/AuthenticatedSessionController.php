<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $guardName = $request->guardName();

        $request->session()->regenerate();

        $user = Auth::guard($guardName)->user();

        if ($user->role === UserRole::Admin) {
            Auth::guard($guardName)->logout();

            return redirect()->route('login')->withErrors(['email' => 'Email atau kata sandi tidak valid.']);
        }

        $remember = $request->boolean('remember');
        $request->session()->put("auth_remember_{$guardName}", $remember);

        if ($guardName === 'web') {
            $request->session()->put('auth_remember', $remember);

            if ($remember) {
                Cookie::queue('vola_remember', '1', 525600 * 5, '/', null, null, false, false, 'Lax');
                Cookie::queue(Cookie::forget('vola_session_active'));
            } else {
                Cookie::queue('vola_session_active', '1', 0, '/', null, null, false, false, 'Lax');
                Cookie::queue(Cookie::forget('vola_remember'));
            }
        } else {
            if ($remember) {
                Cookie::queue('vola_remember_eo', '1', 525600 * 5, '/', null, null, false, false, 'Lax');
                Cookie::queue(Cookie::forget('vola_session_active_eo'));
            } else {
                Cookie::queue('vola_session_active_eo', '1', 0, '/', null, null, false, false, 'Lax');
                Cookie::queue(Cookie::forget('vola_remember_eo'));
            }
        }

        $dashboardRoute = match ($user->role) {
            UserRole::Eo => route('eo.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        return redirect()->intended($dashboardRoute);
    }

    /**
     * Destroy an authenticated Crew (or fallback web/eo) session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->forget(['auth_remember_web', 'auth_remember']);

            Cookie::queue(Cookie::forget('vola_remember'));
            Cookie::queue(Cookie::forget('vola_session_active'));
        } elseif (Auth::guard('eo')->check()) {
            Auth::guard('eo')->logout();
            $request->session()->forget('auth_remember_eo');

            Cookie::queue(Cookie::forget('vola_remember_eo'));
            Cookie::queue(Cookie::forget('vola_session_active_eo'));
        }

        if ($this->noGuardsAuthenticated()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect('/');
    }

    /**
     * Destroy an authenticated Event Organizer session without affecting other role tabs.
     */
    public function destroyEo(Request $request): RedirectResponse
    {
        Auth::guard('eo')->logout();

        if (Auth::guard('web')->user()?->role === UserRole::Eo) {
            Auth::guard('web')->logout();
            $request->session()->forget(['auth_remember_web', 'auth_remember']);
        }

        $request->session()->forget('auth_remember_eo');

        Cookie::queue(Cookie::forget('vola_remember_eo'));
        Cookie::queue(Cookie::forget('vola_session_active_eo'));

        if ($this->noGuardsAuthenticated()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect('/');
    }

    private function noGuardsAuthenticated(): bool
    {
        return ! Auth::guard('web')->check()
            && ! Auth::guard('eo')->check()
            && ! Auth::guard('admin')->check();
    }
}
