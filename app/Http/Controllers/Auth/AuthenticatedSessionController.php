<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\NewsArticle;
use App\Support\IntendedRedirect;
use App\Support\NewsRotation;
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
    public function create(Request $request, NewsRotation $rotation): View
    {
        $articleId = $request->integer('berita');
        $article = $articleId > 0 ? NewsArticle::query()->visibleOn($rotation->date())->find($articleId) : null;

        if ($article) {
            $request->session()->put('url.intended', route('home', ['berita' => $article->id]).'#berita');
            $request->session()->flash('status', 'Masuk sebagai Crew untuk kembali ke berita yang kamu pilih.');
        }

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
        $request->session()->flash('vola_tab_guard', $guardName);

        if ($guardName === 'crew') {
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

        if (! $user->hasVerifiedEmail()) {
            $verificationNotice = route('verification.notice', ['account' => $user->id]);
            $verificationPath = parse_url(route('verification.verify', [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]), PHP_URL_PATH);

            if (parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH) === $verificationPath) {
                return redirect()->intended($verificationNotice);
            }

            return redirect($verificationNotice);
        }

        $dashboardRoute = match ($user->role) {
            UserRole::Eo => route('eo.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        return IntendedRedirect::to($request, $user->role, $dashboardRoute);
    }

    /**
     * Destroy an authenticated Crew session without affecting other role tabs.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::guard('crew')->check()) {
            Auth::guard('crew')->logout();
            $request->session()->forget(['auth_remember_crew', 'auth_remember']);

            Cookie::queue(Cookie::forget('vola_remember'));
            Cookie::queue(Cookie::forget('vola_session_active'));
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

        if (Auth::guard('crew')->user()?->role === UserRole::Eo) {
            Auth::guard('crew')->logout();
            $request->session()->forget(['auth_remember_crew', 'auth_remember']);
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
        return ! Auth::guard('crew')->check()
            && ! Auth::guard('eo')->check()
            && ! Auth::guard('admin')->check();
    }
}
