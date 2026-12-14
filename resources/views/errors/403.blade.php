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
    <title>403 - Akses Dibatasi | VOLA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-[#FAF9FF] to-rose-50/50 text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6">
    <main class="w-full max-w-lg bg-white border border-rose-100 rounded-3xl shadow-xl shadow-rose-950/5 p-7 sm:p-10 text-center space-y-5">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 mx-auto">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>

        <div class="space-y-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/70">
                Kode Kesalahan 403
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Akses Terbatas
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                {{ $exception?->getMessage() ?: 'Akun kamu tidak memiliki izin untuk membuka halaman ini. Silakan kembali ke dashboard sesuai peran akunmu.' }}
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
                <a href="{{ route('login') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-sm font-bold transition-colors">
                    <span>Masuk Akun</span>
                </a>
            @endif
        </div>
    </main>
</body>
</html>
