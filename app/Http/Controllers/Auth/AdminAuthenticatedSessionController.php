<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Support\IntendedRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AdminAuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $remember = $request->boolean('remember');
        $request->session()->put('auth_remember_admin', $remember);
        $request->session()->flash('vola_tab_guard', 'admin');

        if ($remember) {
            Cookie::queue('vola_remember_admin', '1', 525600 * 5, '/', null, null, false, false, 'Lax');
            Cookie::queue(Cookie::forget('vola_session_active_admin'));
        } else {
            Cookie::queue('vola_session_active_admin', '1', 0, '/', null, null, false, false, 'Lax');
            Cookie::queue(Cookie::forget('vola_remember_admin'));
        }

        if (! Auth::guard('admin')->user()->hasVerifiedEmail()) {
            return to_route('verification.notice', ['account' => Auth::guard('admin')->id()]);
        }

        return IntendedRedirect::to($request, UserRole::Admin, route('admin.dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated admin session without affecting other role tabs.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        if (Auth::guard('crew')->user()?->role === UserRole::Admin) {
            Auth::guard('crew')->logout();
            $request->session()->forget(['auth_remember_crew', 'auth_remember']);
        }

        $request->session()->forget('auth_remember_admin');

        Cookie::queue(Cookie::forget('vola_remember_admin'));
        Cookie::queue(Cookie::forget('vola_session_active_admin'));

        if (! Auth::guard('crew')->check() && ! Auth::guard('eo')->check() && ! Auth::guard('admin')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login');
    }
}
