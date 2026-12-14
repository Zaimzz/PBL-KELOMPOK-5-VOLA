@php
    $dashboardUrl = null;
    $dashboardLabel = 'Kembali ke Beranda';

    if (auth('admin')->check()) {
        $dashboardUrl = route('admin.dashboard');
        $dashboardLabel = 'Dashboard Admin';
    } elseif (auth('eo')->check()) {
        $dashboardUrl = route('eo.dashboard');
        $dashboardLabel = 'Dashboard EO';
    } elseif (auth('crew')->check()) {
        $dashboardUrl = route('dashboard');
        $dashboardLabel = 'Dashboard Crew';
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Halaman Tidak Ditemukan | VOLA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-[#FAF9FF] to-indigo-50/70 text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6">
    <main class="w-full max-w-lg bg-white border border-indigo-100/90 rounded-3xl shadow-xl shadow-indigo-950/5 p-7 sm:p-10 text-center space-y-5">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-indigo-50 text-brand-600 border border-indigo-100 mx-auto">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-5.2-5.2m0 0A7.5 7.5 0 105.2 5.2a7.5 7.5 0 0010.6 10.6z"/>
            </svg>
        </div>

        <div class="space-y-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-brand-700 border border-indigo-200/70">
                Kode Kesalahan 404
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Halaman Tidak Ditemukan
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                Maaf, halaman atau data yang kamu cari tidak tersedia, sudah dipindahkan, atau tautannya tidak valid.
            </p>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
            @if($dashboardUrl)
                <a href="{{ $dashboardUrl }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-sm transition-colors">
                    <span>{{ $dashboardLabel }}</span>
                </a>
                <a href="{{ route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-sm font-bold transition-colors">
                    <span>Ke Beranda</span>
                </a>
            @else
                <a href="{{ route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-sm transition-colors">
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('events.public.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-sm font-bold transition-colors">
                    <span>Jelajahi Event</span>
                </a>
            @endif
        </div>
    </main>
</body>
</html>
