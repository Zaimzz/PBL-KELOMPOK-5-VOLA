<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            $dashboardRoute = match ($request->user()->role) {
                UserRole::Admin => route('admin.dashboard', absolute: false),
                UserRole::Eo => route('eo.dashboard', absolute: false),
                default => route('dashboard', absolute: false),
            };

            return redirect()->intended($dashboardRoute);
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['verification' => 'Email verifikasi belum berhasil dikirim. Silakan coba lagi.']);
        }

        return back()->with('status', 'verification-link-sent');
    }
}
