<x-layouts.admin title="Beranda Admin">
@php
    $adminDashboardUser = auth('admin')->user() ?? auth()->user();
@endphp

<div class="w-full space-y-6">

    <!-- Hero Pusat Kontrol Admin + Ringkasan Metrik Terintegrasi -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-5 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Pusat Kontrol Utama</span>
                    </span>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                        Selamat {{ $greetingTime }},
                        <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                            {{ $adminDashboardUser?->name ?? 'Admin VOLA' }}
                        </span>!
                    </h1>

                    <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                        Ada <strong class="font-bold text-slate-900">{{ $pendingEoCount }} penyelenggara</strong> baru yang butuh verifikasi, <strong class="font-bold text-slate-900">{{ $pendingReviewEventCount }} event</strong> menanti kurasi, dan <strong class="font-bold text-slate-900">{{ $pendingNewsCount }} berita</strong> menunggu tinjauan hari ini.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('admin.eo-verifications') }}"
                       class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all active:scale-95">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>Verifikasi EO</span>
                        @if ($pendingEoCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-extrabold leading-none">{{ $pendingEoCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('admin.review-events.index') }}"
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all active:scale-95">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <span>Review Event</span>
                        @if ($pendingReviewEventCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none">{{ $pendingReviewEventCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('admin.news.index') }}"
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-slate-200 bg-white/95 text-slate-700 hover:border-indigo-200 hover:text-[#4F46E5] hover:bg-indigo-50/50 text-xs font-bold rounded-xl shadow-2xs transition-all active:scale-95">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h16v15H4z M8 9h8 M8 13h8 M8 17h4"/>
                        </svg>
                        <span>Kelola Berita</span>
                        @if ($pendingNewsCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-extrabold leading-none">{{ $pendingNewsCount }}</span>
                        @endif
                    </a>
                </div>
            </div>

            <!-- Strip Ringkasan Metrik & Pintasan Menu -->
            <div id="admin-metrics-container" class="mt-5 pt-4 border-t border-indigo-100/80 grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 sm:gap-2.5">
                <a href="{{ route('admin.active-events.index') }}"
                   class="group crew-card-interactive bg-white/95 border border-slate-200/85 hover:border-indigo-200 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center justify-between gap-2.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-indigo-50 text-brand-600 border border-indigo-100 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Event Berjalan</span>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums">{{ number_format($activeEventCount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="{{ route('admin.news.index') }}"
                   class="group crew-card-interactive bg-white/95 border border-slate-200/85 hover:border-indigo-200 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center justify-between gap-2.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Berita Disetujui</span>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums">{{ number_format($publishedNewsCount ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-violet-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="{{ route('admin.transactions.index') }}"
                   class="group crew-card-interactive bg-white/95 border border-slate-200/85 hover:border-emerald-200 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center justify-between gap-2.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Transaksi Bulan Ini</span>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums truncate block">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</span>
                            <span class="text-[10px] font-medium text-slate-500 tabular-nums block truncate">{{ number_format($transactionCount, 0, ',', '.') }} pembayaran lunas</span>
                        </div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="{{ route('admin.reports.index') }}"
                   class="group crew-card-interactive bg-white/95 border border-slate-200/85 hover:border-amber-200 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center justify-between gap-2.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Laporan Menunggu</span>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums">{{ number_format($pendingReportsCount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-amber-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="{{ route('admin.users.index') }}"
                   class="group crew-card-interactive col-span-2 sm:col-span-1 bg-white/95 border border-slate-200/85 hover:border-sky-200 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center justify-between gap-2.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Total Crew</span>
                            <span class="text-sm font-extrabold text-slate-900 tabular-nums">{{ number_format($totalVolunteersCount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-sky-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <div id="admin-content-container" class="space-y-6">

        <!-- Konten Utama: Antrean Kurasi & Aktivitas Terkini -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Antrean Perlu Tindakan (7 Kolom) -->
            <div class="lg:col-span-7 space-y-3.5">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Antrean Perlu Tindakan</h2>
                        <p class="text-xs text-slate-500">Pekerjaan prioritas yang membutuhkan persetujuan admin</p>
                    </div>
                    <span class="whitespace-nowrap shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80">
                        {{ $actionRequired->count() }} antrean
                    </span>
                </div>

                @if ($actionRequired->isEmpty())
                    <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-2xl p-8 text-center shadow-sm">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-100 mb-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <h3 class="text-slate-900 font-bold text-sm mb-1">Semua Antrean Bersih!</h3>
                        <p class="text-xs text-slate-500">Tidak ada pengajuan event, berita, atau verifikasi EO yang tertunda saat ini.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($actionRequired as $action)
                            @php
                                $accentColor = match ($action['type']) {
                                    'event' => 'bg-brand-600',
                                    'news' => 'bg-emerald-500',
                                    default => 'bg-amber-500',
                                };
                                $badgeClasses = match ($action['type']) {
                                    'event' => 'text-indigo-700 bg-indigo-50 border border-indigo-200/70',
                                    'news' => 'text-emerald-700 bg-emerald-50 border border-emerald-200/70',
                                    default => 'text-amber-800 bg-amber-50 border border-amber-200/70',
                                };
                                $badgeTitle = match ($action['type']) {
                                    'event' => 'Pengajuan Event',
                                    'news' => 'Pengajuan Berita',
                                    default => 'Verifikasi EO',
                                };
                            @endphp
                            <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/85 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span class="absolute inset-y-0 left-0 w-1 {{ $accentColor }}" aria-hidden="true"></span>

                                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 overflow-hidden relative border border-slate-200/70 {{ $action['icon_color'] }}">
                                        @if (! empty($action['image_url']))
                                            <img src="{{ $action['image_url'] }}"
                                                 alt="{{ $action['title'] }}"
                                                 class="w-full h-full object-cover"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <div class="hidden w-full h-full flex items-center justify-center {{ $action['icon_color'] }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </div>
                                        @else
                                            @if ($action['type'] === 'event')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            @elseif ($action['type'] === 'news')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h16v15H4z M8 9h8 M8 13h8 M8 17h4"/>
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                            @endif
                                        @endif
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="whitespace-nowrap shrink-0 text-[10px] font-bold uppercase tracking-wider {{ $badgeClasses }} px-2 py-0.5 rounded-full">
                                                {{ $badgeTitle }}
                                            </span>
                                            <span class="text-[11px] text-slate-400 whitespace-nowrap shrink-0">&bull; {{ $action['time'] }}</span>
                                        </div>
                                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm break-words">{{ $action['title'] }}</h3>
                                        <p class="text-[11px] sm:text-xs text-slate-500 break-words mt-0.5">{{ $action['subtitle'] }}</p>
                                    </div>
                                </div>

                                <div class="shrink-0 flex items-center justify-end sm:self-center">
                                    <a href="{{ $action['action_link'] }}"
                                       class="inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-3.5 py-2 text-xs font-bold rounded-xl {{ $action['type'] !== 'eo' ? 'bg-brand-600 text-white hover:bg-brand-700 shadow-xs' : 'border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white' }} transition-all duration-200 active:scale-95 whitespace-nowrap">
                                        <span>{{ $action['action_text'] }}</span>
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Aktivitas Terkini Platform (5 Kolom) -->
            <div id="riwayat-log" class="lg:col-span-5">
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Aktivitas Terkini</h2>
                                <p class="text-[11px] text-slate-500">Log riwayat interaksi terbaru di sistem VOLA</p>
                            </div>
                        </div>
                        <span class="relative flex h-2 w-2 shrink-0" title="Live Log">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                    </div>

                    <div class="p-2 sm:p-2.5 divide-y divide-slate-100">
                        @forelse ($recentActivities as $act)
                            <a href="{{ $act['action_link'] ?? $act['url'] ?? '#' }}"
                               class="group p-2.5 sm:p-3 rounded-xl flex items-center justify-between gap-3 hover:bg-slate-50/90 transition-all duration-200">
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <span class="w-2 h-2 rounded-full bg-brand-600 mt-1.5 shrink-0 group-hover:scale-125 transition-transform"></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $act['badge_color'] }}">
                                                {{ $act['badge'] }}
                                            </span>
                                            <span class="text-[11px] text-slate-400 shrink-0">&bull; {{ $act['time'] }}</span>
                                        </div>
                                        <h3 class="font-bold text-slate-900 text-xs mt-1 truncate group-hover:text-brand-600 transition-colors">{{ $act['title'] }}</h3>
                                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1 leading-relaxed">{{ $act['description'] }}</p>
                                    </div>
                                </div>
                                <div class="text-slate-300 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </div>
                            </a>
                        @empty
                            <div class="py-10 px-4 text-center text-slate-400 text-xs">
                                Belum ada riwayat aktivitas terbaru yang tercatat di sistem.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
</x-layouts.admin>
