<x-layouts.crew title="Beranda Crew">
@php
    $dashUser = auth()->user();
    $dashProfile = $dashUser?->volunteerProfile;
    $readinessChecks = [
        ['label' => 'Kota Domisili', 'done' => !empty($dashProfile?->city)],
        ['label' => 'Bio Singkat', 'done' => !empty($dashProfile?->bio)],
        ['label' => 'CV Digital', 'done' => !empty($dashProfile?->cv_path)],
        ['label' => 'Keahlian', 'done' => is_array($dashProfile?->skills) && count($dashProfile->skills) > 0],
    ];
    $completedChecks = collect($readinessChecks)->where('done', true)->count();
    $readinessPercent = (int) round(($completedChecks / count($readinessChecks)) * 100);
@endphp

<div class="space-y-7">

    <!-- Hero Beranda Crew -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-4 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span>Siap Berkontribusi</span>
                </span>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                    Halo, {{ $firstName }}!
                    <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                        Mau ikut event apa minggu ini?
                    </span>
                </h1>

                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    @if($upcomingAcceptedEvents->isNotEmpty())
                        Kamu punya <strong class="text-slate-900">{{ $upcomingAcceptedEvents->count() }} agenda tugas</strong> yang siap dijalani. Cek jadwalmu atau jelajahi peluang baru di bawah!
                    @elseif($pendingReviewCount > 0)
                        Ada <strong class="text-slate-900">{{ $pendingReviewCount }} lamaranmu</strong> yang sedang ditinjau penyelenggara. Sambil menunggu kabar baik, yuk intip event seru lainnya!
                    @else
                        Temukan event seru sesuai minatmu, kumpulkan pengalaman baru di lapangan, dan bangun relasi bersama tim penyelenggara terpercaya.
                    @endif
                </p>
            </div>

            <!-- Status Ringkas & Aksi Utama -->
            <div class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <a href="{{ route('applications.index') }}"
                       class="group max-w-full inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-indigo-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-normal sm:whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                        <span><strong class="font-extrabold text-slate-900">{{ $activeApplicationsCount }}</strong> Lamaran Aktif</span>
                        @if($pendingReviewCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold whitespace-nowrap shrink-0">
                                {{ $pendingReviewCount }} menunggu
                            </span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="{{ route('my-events.index') }}"
                       class="group max-w-full inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-emerald-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-normal sm:whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <span><strong class="font-extrabold text-slate-900">{{ $acceptedCount }}</strong> Event Diterima</span>
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="{{ route('crew.profile.show') }}"
                       class="group max-w-full inline-flex items-center gap-2 sm:gap-2.5 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-indigo-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-normal sm:whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </span>
                        <span>Profil <strong class="font-extrabold text-slate-900">{{ $readinessPercent }}%</strong> Siap</span>
                        <span class="w-12 h-1.5 bg-slate-100 rounded-full overflow-hidden hidden sm:inline-block">
                            <span class="crew-bar-grow block h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500" style="width: {{ max($readinessPercent, 8) }}%"></span>
                        </span>
                        @if($readinessPercent < 100)
                            <span class="text-[11px] font-bold text-amber-600">Lengkapi</span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <a href="{{ route('search.index') }}"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span>Cari Event</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Ringkasan Jadwal & Lamaran Terbaru -->
    @if($upcomingAcceptedEvents->isNotEmpty() || $recentApplications->isNotEmpty())
        <section class="grid grid-cols-1 {{ $upcomingAcceptedEvents->isNotEmpty() && $recentApplications->isNotEmpty() ? 'lg:grid-cols-12' : '' }} gap-5 items-start">
            @if($upcomingAcceptedEvents->isNotEmpty())
                <div class="{{ $recentApplications->isNotEmpty() ? 'lg:col-span-7' : '' }} space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Agenda Tugas Terdekatmu</h2>
                            <p class="text-xs text-slate-500">Event yang sudah siap kamu ikuti bersama tim</p>
                        </div>
                        <a href="{{ route('my-events.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                            <span>Event Saya</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    <div class="space-y-3">
                        @foreach($upcomingAcceptedEvents as $agenda)
                            <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/85 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span class="pointer-events-none absolute inset-y-0 left-0 w-1 {{ $agenda['is_ongoing'] ? 'bg-emerald-500' : 'bg-brand-600' }}" aria-hidden="true"></span>
                                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-xl {{ $agenda['is_ongoing'] ? 'bg-emerald-50 text-emerald-600' : 'bg-indigo-50 text-brand-600' }} flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $agenda['is_ongoing'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' }}">
                                                @if($agenda['is_ongoing'])
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                @endif
                                                {{ $agenda['status_label'] }}
                                            </span>
                                            <span class="text-[11px] font-semibold text-slate-500">&bull; {{ $agenda['date'] }}</span>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900 truncate">{{ $agenda['title'] }}</h3>
                                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $agenda['position'] }} &bull; {{ $agenda['location'] }}</p>
                                    </div>
                                </div>

                                <a href="{{ $agenda['url'] }}" class="lp-btn-shimmer group w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs hover:-translate-y-0.5 transition-all active:scale-95">
                                    <span>Detail</span>
                                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($recentApplications->isNotEmpty())
                <div class="{{ $upcomingAcceptedEvents->isNotEmpty() ? 'lg:col-span-5' : '' }} space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Kabar Lamaran Terakhirmu</h2>
                            <p class="text-xs text-slate-500">Status terbaru dari lamaran yang pernah kamu kirim</p>
                        </div>
                        <a href="{{ route('applications.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                            <span>Semua</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    @if($upcomingAcceptedEvents->isNotEmpty())
                        <div class="crew-reveal bg-white border border-slate-200/85 rounded-2xl p-2.5 sm:p-3 shadow-sm divide-y divide-slate-100">
                            @foreach($recentApplications as $item)
                                <a href="{{ $item['url'] }}" class="group p-2.5 sm:p-3 rounded-xl flex items-center justify-between gap-3 hover:bg-slate-50/90 transition-all duration-200">
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        <div class="w-2 h-2 rounded-full bg-brand-600 mt-1.5 shrink-0 group-hover:scale-125 transition-transform"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $item['badge_class'] }}">
                                                    {{ $item['status_label'] }}
                                                </span>
                                                <span class="text-[11px] text-slate-400 shrink-0">&bull; {{ $item['time'] }}</span>
                                            </div>
                                            <h3 class="font-bold text-slate-900 text-xs mt-1 truncate group-hover:text-brand-600 transition-colors">{{ $item['event_title'] }}</h3>
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $item['position'] }} &bull; {{ $item['organizer'] }}</p>
                                        </div>
                                    </div>
                                    <div class="text-slate-300 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($recentApplications as $item)
                                <a href="{{ $item['url'] }}"
                                   class="crew-reveal crew-card-interactive group bg-white border border-slate-200/85 rounded-2xl p-3.5 shadow-sm flex items-center justify-between gap-3 hover:border-indigo-200 transition-all duration-200">
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        <div class="w-2 h-2 rounded-full bg-brand-600 mt-1.5 shrink-0 group-hover:scale-125 transition-transform"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $item['badge_class'] }}">
                                                    {{ $item['status_label'] }}
                                                </span>
                                                <span class="text-[11px] text-slate-400 shrink-0">&bull; {{ $item['time'] }}</span>
                                            </div>
                                            <h3 class="font-bold text-slate-900 text-xs sm:text-sm mt-1 truncate group-hover:text-brand-600 transition-colors">{{ $item['event_title'] }}</h3>
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $item['position'] }} &bull; {{ $item['organizer'] }}</p>
                                        </div>
                                    </div>
                                    <div class="w-7 h-7 rounded-lg bg-slate-50 group-hover:bg-indigo-50 text-slate-400 group-hover:text-brand-600 flex items-center justify-center shrink-0 transition-colors">
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    <!-- Rekomendasi Event Terbuka -->
    <section id="crew-events-container"
             x-data="dashboardData()"
             x-init="initEvents($el)"
             data-selected-category="{{ $selectedCategory }}"
             data-events='@json($recommendedEvents)'
             class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Rekomendasi Event Untukmu</h2>
                <p class="text-xs text-slate-500">Pilih kategori favoritmu dan temukan posisi volunteer yang paling cocok</p>
            </div>
            <a href="{{ route('search.index') }}" class="group inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-brand-500 text-xs font-bold text-[#4F46E5] shadow-2xs transition-all duration-200 shrink-0">
                <span>Jelajahi Semua Event</span>
                <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- Filter Kategori Cepat -->
        <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
             style="scrollbar-width: none;">
            @foreach($categories as $category)
                <button type="button"
                        @click="selectCategory('{{ $category['slug'] }}')"
                        :class="activeCategory === '{{ $category['slug'] }}'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-3 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 whitespace-nowrap shrink-0 cursor-pointer">
                    {{ $category['name'] }}
                </button>
            @endforeach

            <button type="button"
                    x-show="activeCategory !== 'all'"
                    x-cloak
                    @click="selectCategory('all')"
                    class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Reset</span>
            </button>
        </div>

        <!-- Empty State -->
        <div x-show="previewEvents.length === 0" x-cloak class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-3 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Event Terbuka di Kategori Ini</h3>
            <p class="text-xs text-slate-500 mb-4 max-w-md mx-auto">Coba pilih kategori lainnya atau jelajahi katalog lengkap di halaman Cari Event.</p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button type="button"
                        x-show="activeCategory !== 'all'"
                        @click="selectCategory('all')"
                        class="group inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:border-indigo-200 text-slate-700 hover:text-brand-600 text-xs font-bold shadow-2xs transition active:scale-95 cursor-pointer">
                    <span>Tampilkan Semua Kategori</span>
                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                <a href="{{ route('search.index') }}"
                   class="lp-btn-shimmer group inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs hover:-translate-y-0.5 transition-all active:scale-95">
                    <span>Buka Cari Event</span>
                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Daftar Event Rekomendasi -->
        <div x-show="previewEvents.length > 0" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <template x-for="event in previewEvents" :key="event.id">
                <div class="crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">
                    <div class="relative h-44 overflow-hidden bg-slate-100">
                        <img :src="event.image"
                             :alt="event.title"
                             onerror="this.onerror=null; this.src='{{ asset('images/event-placeholder.svg') }}';"
                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent"></div>
                        <div class="absolute top-3 left-3">
                            <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20"
                                  x-text="event.category"></span>
                        </div>
                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm"
                                  :class="event.status_badge_type === 'warning'
                                      ? 'bg-orange-500 text-white'
                                      : 'bg-emerald-700 text-white'">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                </span>
                                <span x-text="event.status"></span>
                            </span>
                        </div>
                    </div>
                    <div class="p-4 flex flex-col flex-1">
                        <h3 class="text-sm font-bold text-slate-900 mb-1 line-clamp-2 group-hover:text-brand-600 transition-colors" x-text="event.title"></h3>
                        <div class="flex items-center gap-1.5 mb-2.5">
                            <span class="text-xs text-slate-600 truncate" x-text="event.organizer"></span>
                            <svg x-show="event.organizer_verified" class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div class="space-y-1 mb-3">
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span x-text="event.date"></span>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="truncate" x-text="event.location"></span>
                            </div>
                        </div>
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5 mb-3 flex-1">
                            <p class="text-[11px] font-bold text-slate-700 mb-0.5">Posisi Dibuka :</p>
                            <p class="text-xs text-slate-600 line-clamp-2" x-text="event.positions_list"></p>
                        </div>
                        <a :href="'/events/' + event.id + '?from=dashboard'"
                           class="group/btn w-full py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] text-xs font-bold rounded-xl hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-95">
                            <span>Lihat Detail Event</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </section>
</div>

<script>
    function dashboardData() {
        return {
            activeCategory: @js($selectedCategory),
            serverCategory: @js($selectedCategory),
            allEvents: [],
            get previewEvents() {
                if (this.activeCategory === 'all' || this.activeCategory === this.serverCategory) {
                    return this.allEvents.slice(0, 4);
                }

                return this.allEvents
                    .filter((event) => {
                        const slug = (event.category_slug || '').toLowerCase();
                        const name = (event.filter_category || '').toLowerCase();
                        return slug === this.activeCategory
                            || name === this.activeCategory
                            || (this.activeCategory === 'social' && name === 'sosial');
                    })
                    .slice(0, 4);
            },
            selectCategory(slug) {
                if (this.activeCategory === slug) {
                    return;
                }

                if (this.serverCategory !== 'all' && slug !== this.serverCategory) {
                    const url = new URL(window.location.href);
                    if (!slug || slug === 'all') {
                        url.searchParams.delete('category');
                    } else {
                        url.searchParams.set('category', slug);
                    }
                    window.location.href = url.toString();
                    return;
                }

                this.activeCategory = slug;
            },
            initEvents(rootEl) {
                const target = rootEl || document.getElementById('crew-events-container');
                if (target) {
                    const selected = target.getAttribute('data-selected-category');
                    if (selected) {
                        this.activeCategory = selected;
                        this.serverCategory = selected;
                    }
                    try {
                        this.allEvents = JSON.parse(target.getAttribute('data-events') || '[]');
                    } catch (e) {
                        this.allEvents = [];
                    }
                }
            }
        }
    }
</script>
</x-layouts.crew>