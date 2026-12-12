<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($emailChanged) {
            $response = to_route('verification.notice', ['account' => $request->user()->id]);

            try {
                $request->user()->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                report($exception);

                return $response->withErrors(['verification' => 'Email diperbarui, tetapi email verifikasi belum berhasil dikirim. Silakan coba kirim ulang.']);
            }

            return $response->with('status', 'verification-link-sent');
        }

        $redirectRoute = $request->routeIs('eo.*') ? 'eo.profile.edit' : 'profile.edit';

        return Redirect::route($redirectRoute)->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $guardName = match ($user->role) {
            UserRole::Eo => 'eo',
            UserRole::Admin => 'admin',
            default => 'crew',
        };

        Auth::guard($guardName)->logout();

        if ($guardName === 'eo') {
            $request->session()->forget('auth_remember_eo');
            Cookie::queue(Cookie::forget('vola_remember_eo'));
            Cookie::queue(Cookie::forget('vola_session_active_eo'));
        } elseif ($guardName === 'admin') {
            $request->session()->forget('auth_remember_admin');
            Cookie::queue(Cookie::forget('vola_remember_admin'));
            Cookie::queue(Cookie::forget('vola_session_active_admin'));
        } else {
            $request->session()->forget(['auth_remember_crew', 'auth_remember']);
            Cookie::queue(Cookie::forget('vola_remember'));
            Cookie::queue(Cookie::forget('vola_session_active'));
        }

        $user->delete();

        if (! Auth::guard('crew')->check() && ! Auth::guard('eo')->check() && ! Auth::guard('admin')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return Redirect::to('/');
    }
}
