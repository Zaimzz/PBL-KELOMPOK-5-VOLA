@php
    $isEo = $user->role === \App\Enums\UserRole::Eo;
@endphp

@if ($isEo)
    <x-layouts.eo title="Pengaturan Akun — Vola">
        <div class="space-y-6 max-w-4xl">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500">
                <a href="{{ route('eo.dashboard') }}" class="hover:text-brand-600 font-medium transition-colors">Beranda EO</a>
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-slate-900 font-semibold">Pengaturan Akun</span>
            </nav>

            {{-- Page Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun</h1>
                    <p class="text-sm text-gray-500 mt-1">Kelola informasi login, keamanan kata sandi, dan pengelolaan akun Anda.</p>
                </div>
                <a href="{{ route('eo.organization') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50 transition-colors shrink-0">
                    <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Profil Organisasi
                </a>
            </div>

            {{-- Informasi Akun --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6 sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            {{-- Keamanan / Ubah Kata Sandi --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6 sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            {{-- Zona Berbahaya / Hapus Akun --}}
            <div class="bg-white border border-red-200/80 rounded-2xl shadow-sm p-6 sm:p-7">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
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
