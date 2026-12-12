<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        return view('crew.settings', compact('user'));
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore(Auth::id())],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email ini sudah digunakan akun lain.',
        ]);

        $user = $request->user();
        $user->fill(['email' => $validated['email']]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
            $user->save();

            $response = to_route('verification.notice', ['account' => $user->id]);

            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                report($exception);

                return $response->withErrors(['verification' => 'Email diperbarui, tetapi email verifikasi belum berhasil dikirim. Silakan coba kirim ulang.']);
            }

            return $response->with('status', 'verification-link-sent');
        }

        return back()->with('status', 'Alamat email berhasil diperbarui.');
    }

    public function updatePhone(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.min' => 'Nomor WhatsApp minimal 8 karakter.',
            'phone.max' => 'Nomor WhatsApp maksimal 20 karakter.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid.',
        ]);

        Auth::user()->update(['phone' => trim($validated['phone'])]);

        return back()->with('status', 'Nomor WhatsApp berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
