@props([
    'title' => null,
    'description' => 'VOLA — platform rekrutmen crew dan publikasi event untuk Event Organizer dan Crew di Indonesia.',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ?? 'Vola - Platform Volunteer & Event' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 text-gray-900">

    <nav class="bg-white border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="{{ route('home') }}" class="inline-flex items-center">
                    <x-vola-logo />
                </a>

                {{-- <div class="hidden sm:flex items-center gap-6">
                    <a href="{{ route('home') }}" class="text-sm text-gray-600 hover:text-brand-600">Beranda</a>
                    <a href="{{ route('events.index') }}" class="text-sm text-gray-600 hover:text-brand-600">Cari Event</a>
                </div> --}}

                @php
                    $publicActiveUser = auth('crew')->user() ?? auth('eo')->user() ?? auth('admin')->user();
                @endphp
                <div class="flex items-center gap-3">
                    @if ($publicActiveUser)
                        <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-brand-600">Masuk</a>
                        <a href="{{ match($publicActiveUser->role) { \App\Enums\UserRole::Admin => route('admin.dashboard'), \App\Enums\UserRole::Eo => route('eo.dashboard'), default => route('dashboard') } }}" class="text-sm font-medium text-brand-600">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-brand-600">Masuk</a>
                        <a href="{{ route('register') }}" class="text-sm px-4 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">
                            Daftar
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </nav>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-100 mt-16 py-8 text-center text-sm text-gray-400">
        &copy; {{ date('Y') }} Vola Platform Relawan Indonesia. All rights reserved.
    </footer>

</body>
</html>