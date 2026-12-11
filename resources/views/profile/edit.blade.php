@php
    $isEo = $user->role === \App\Enums\UserRole::Eo;
    $isEmailVerified = $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail
        ? $user->hasVerifiedEmail()
        : true;
@endphp

@if ($isEo)
    <x-layouts.eo title="Pengaturan Akun">
        <div class="w-full space-y-6">

            {{-- 1. Hero Pengaturan Akun --}}
            <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
                <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

                <div class="relative z-10">
                    <div class="max-w-3xl">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                            </span>
                            <span>Keamanan &amp; Akun</span>
                        </span>

                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                            Pengaturan
                            <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                                Akun
                            </span>
                        </h1>

                        <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                            Kelola informasi login, keamanan kata sandi, dan pengelolaan akun Event Organizer Anda.
                        </p>
                    </div>

                    {{-- Strip Status Keamanan & Tautan Profil Organisasi --}}
                    <div class="mt-5 pt-5 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5">
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/95 border border-slate-200/85 text-xs font-semibold text-slate-700 shadow-2xs">
                                <span class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0 {{ $isEmailVerified ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </span>
                                <span>{{ $isEmailVerified ? 'Email Terverifikasi' : 'Email Belum Verifikasi' }}</span>
                            </div>

                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/95 border border-slate-200/85 text-xs font-semibold text-slate-700 shadow-2xs">
                                <span class="w-6 h-6 rounded-lg bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </span>
                                <span>Akses Event Organizer Aktif</span>
                            </div>
                        </div>

                        <a href="{{ route('eo.organization') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs sm:text-sm font-bold shadow-2xs transition-all active:scale-95 shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span>Profil Organisasi</span>
                        </a>
                    </div>
                </div>
            </section>

            {{-- 2. Pengaturan Akun & Keamanan (2 Kolom) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KIRI (7 Kolom): Informasi Akun + Ubah Kata Sandi --}}
                <div class="lg:col-span-7 space-y-6 min-w-0">

                    {{-- Card Informasi Akun --}}
                    <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Informasi Akun</h2>
                                <p class="text-[11px] text-slate-500">Perbarui nama akun dan alamat email yang digunakan untuk masuk ke VOLA.</p>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6">
                            @include('profile.partials.update-profile-information-form', ['hideHeader' => true])
                        </div>
                    </section>

                    {{-- Card Ubah Kata Sandi --}}
                    <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-amber-200/70 text-amber-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Ubah Kata Sandi</h2>
                                <p class="text-[11px] text-slate-500">Pastikan akun Anda menggunakan kata sandi yang kuat dan unik.</p>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6">
                            @include('profile.partials.update-password-form', ['hideHeader' => true])
                        </div>
                    </section>
                </div>

                {{-- KANAN (5 Kolom): Panduan Keamanan Akun + Zona Berbahaya --}}
                <div class="lg:col-span-5 space-y-6 min-w-0">

                    {{-- Card Panduan Keamanan Akun --}}
                    <aside class="crew-reveal relative overflow-hidden bg-white border border-slate-200/85 rounded-3xl shadow-sm">
                        <div class="pointer-events-none absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-indigo-50/80 blur-xl" aria-hidden="true"></div>

                        <div class="relative z-10 px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-amber-50/40 flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-xs sm:text-sm font-bold text-slate-900">Panduan Keamanan Akun</h2>
                                <p class="text-[11px] text-slate-500">Jaga akses akun EO VOLA tetap aman</p>
                            </div>
                        </div>

                        <ul class="relative z-10 p-5 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3 text-xs text-slate-600 leading-relaxed">
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                                <span>Pastikan email selalu aktif agar notifikasi kurasi event, pendaftar baru, dan invoice pembayaran diterima tepat waktu.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                                <span>Gunakan kata sandi minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                                <span>Jangan bagikan kredensial login atau akses admin organisasi kepada pihak yang tidak berwenang.</span>
                            </li>
                        </ul>
                    </aside>

                    {{-- Card Zona Berbahaya / Hapus Akun --}}
                    <section class="crew-reveal bg-white border border-rose-200/90 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-rose-100 bg-rose-50/60 flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-white border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                </svg>
                            </span>
                            <h2 class="text-sm font-bold text-rose-800">Zona Berbahaya</h2>
                        </div>

                        <div class="p-5">
                            @include('profile.partials.delete-user-form', ['hideHeader' => true])
                        </div>
                    </section>
                </div>
            </div>

        </div>
    </x-layouts.eo>
@else
    <x-app-layout>
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Pengaturan Akun
            </h2>
        </x-slot>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div class="p-6 sm:p-8 bg-white border border-slate-200/90 shadow-sm rounded-2xl">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="p-6 sm:p-8 bg-white border border-slate-200/90 shadow-sm rounded-2xl">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div class="p-6 sm:p-8 bg-white border border-red-200/80 shadow-sm rounded-2xl">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>
        </div>
    </x-app-layout>
@endif
