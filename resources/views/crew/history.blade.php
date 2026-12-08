<x-layouts.crew title="Riwayat Pengalaman - VOLA">
@php
    $categoryTabs = [
        'all' => 'Semua',
        'festival' => 'Festival',
        'seminar' => 'Seminar',
        'sosial' => 'Sosial',
        'kampus' => 'Kampus',
        'komunitas' => 'Komunitas',
        'olahraga' => 'Olahraga',
        'musik' => 'Musik',
    ];

    $initialReportsByEo = collect($allHistories ?? [])
        ->filter(fn (array $item): bool => ! empty($item['organizer_user_id']) && ! empty($item['existing_report']))
        ->mapWithKeys(fn (array $item): array => [(string) $item['organizer_user_id'] => $item['existing_report']])
        ->all();
@endphp

<div class="w-full space-y-6"
     x-data="crewHistoryCatalog({
        allHistories: {{ Js::from($allHistories ?? []) }},
        initialCategory: @js($activeCategory ?? 'all'),
        initialPage: {{ (int) ($currentPage ?? 1) }},
        perPage: {{ (int) ($perPage ?? 6) }},
        initialReportsByEo: {{ Js::from($initialReportsByEo) }},
        reportStoreUrl: @js(route('crew.reports.store')),
        csrfToken: @js(csrf_token()),
     })">

    <!-- Hero Riwayat Volunteer -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-purple-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-purple-600"></span>
                    </span>
                    <span>Portofolio Kontribusi</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                    Riwayat <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Pengalaman</span>
                </h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Rekam jejak kontribusi dan sertifikat resmi volunteer kamu di VOLA.
                </p>
            </div>

            <!-- Pencarian & Unduh Rekap -->
            <div class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/90 border border-slate-200/80 text-xs font-semibold text-slate-700 shadow-2xs shrink-0 w-fit">
                    <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span><strong class="font-extrabold text-slate-900">{{ $totalCertificates }}</strong> Sertifikat Tersedia</span>
                </div>

                @if(($counts['all'] ?? 0) > 0)
                    <div class="flex-1 min-w-0 bg-white border border-slate-200/90 rounded-xl p-1 shadow-2xs focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                        <form @submit.prevent class="flex items-center">
                            <div class="relative flex-1 flex items-center">
                                <svg class="absolute left-3 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text"
                                       x-model="searchQuery"
                                       placeholder="Cari nama event, penyelenggara, posisi, atau lokasi"
                                       class="w-full pl-9 pr-9 py-1 rounded-lg border-0 focus:ring-0 outline-none text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
                                <div class="absolute right-1.5 flex items-center" x-show="searchQuery.trim() !== ''" x-cloak>
                                    <button type="button"
                                            @click="clearSearch()"
                                            title="Hapus kata kunci"
                                            class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <a href="{{ route('history.downloadPdf') }}"
                       target="_blank"
                       class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95 shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Unduh Rekap PDF</span>
                    </a>
                @else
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
                @endif
            </div>
        </div>
    </section>

    @if(($counts['all'] ?? 0) > 0)
        <!-- Filter Kategori Riwayat -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @foreach($categoryTabs as $key => $label)
                    <button type="button"
                            @click="selectCategory(@js($key))"
                            :class="activeCategory === @js($key)
                                ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                                : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                            class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                        <span>{{ $label }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                              :class="activeCategory === @js($key) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $counts[$key] ?? 0 }}</span>
                    </button>
                @endforeach

                <!-- Tombol Reset Filter -->
                <button type="button"
                        x-show="hasActiveFilter"
                        x-cloak
                        @click="resetFilters()"
                        class="group inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                    <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset</span>
                </button>
            </div>

            <p class="text-xs text-slate-500 shrink-0">
                Menampilkan <strong class="font-bold text-slate-800" x-text="totalFiltered">{{ $paginatedHistories->total() }}</strong> riwayat
            </p>
        </div>

        <!-- Daftar Riwayat (Render Awal Server) -->
        <div x-show="!clientDirty">
            @if($paginatedHistories->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($paginatedHistories as $history)
                        @php
                            $isAccepted = $history['status'] === 'accepted';
                            $eoId = $history['organizer_user_id'] ?? null;
                        @endphp
                        <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <span class="pointer-events-none absolute inset-x-0 top-0 h-1 {{ $isAccepted ? 'bg-emerald-500' : 'bg-rose-400' }}" aria-hidden="true"></span>
                            <div class="space-y-3">
                                <!-- Status & Kategori -->
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if($isAccepted)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-[11px] font-bold rounded-full border border-emerald-200/70">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $history['status_label'] }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-50 text-rose-700 text-[11px] font-bold rounded-full border border-rose-200/70">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>{{ $history['status_label'] }}</span>
                                        </span>
                                    @endif

                                    <span class="px-2.5 py-1 bg-slate-100 text-slate-600 text-[11px] font-bold rounded-full border border-slate-200/80">
                                        {{ $history['category'] }}
                                    </span>
                                </div>

                                <!-- Judul Event & Penyelenggara -->
                                <div>
                                    <h2 class="text-base font-bold text-slate-900 leading-snug line-clamp-2">
                                        {{ $history['event_title'] }}
                                    </h2>
                                    <p class="text-xs text-slate-500 mt-1 truncate">
                                        {{ $history['organizer'] }}
                                    </p>
                                </div>

                                <!-- Ringkasan Posisi & Lokasi -->
                                <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-1.5 text-xs">
                                    <div class="flex items-center gap-2 text-slate-700">
                                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                        <span class="font-semibold text-slate-800 truncate">{{ $history['position'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-slate-500">
                                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>{{ $history['date'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-slate-500">
                                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span class="truncate">{{ $history['location'] }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Aksi -->
                            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                                @if($isAccepted)
                                    <a href="{{ $history['certificate_url'] }}"
                                       target="_blank"
                                       class="lp-btn-shimmer flex-1 justify-center px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-xs inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Unduh Sertifikat</span>
                                    </a>
                                @endif

                                @if(!empty($history['detail_url']))
                                    <a href="{{ $history['detail_url'] }}"
                                       class="group/btn {{ $isAccepted ? 'shrink-0' : 'flex-1 justify-center' }} px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all duration-200 inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                        <span>Lihat Detail Event</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                @endif

                                <button type="button"
                                        @click="handleReportButton({{ (int) ($history['event_id'] ?? 0) ?: 'null' }}, {{ (int) ($eoId ?? 0) ?: 'null' }}, @js($history['event_title']), @js($history['organizer']))"
                                        :class="getReportButtonClass({{ (int) ($eoId ?? 0) ?: 'null' }})"
                                        class="shrink-0 inline-flex items-center justify-center gap-1.5 px-3 py-2 border rounded-xl text-xs font-semibold transition-colors active:scale-95 cursor-pointer">
                                    <svg x-show="!getReportForEo({{ (int) ($eoId ?? 0) ?: 'null' }})" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    <svg x-show="getReportForEo({{ (int) ($eoId ?? 0) ?: 'null' }})?.is_active" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <svg x-show="getReportForEo({{ (int) ($eoId ?? 0) ?: 'null' }})?.status === 'resolved'" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <svg x-show="getReportForEo({{ (int) ($eoId ?? 0) ?: 'null' }})?.status === 'rejected'" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span x-text="getReportButtonLabel({{ (int) ($eoId ?? 0) ?: 'null' }})">Laporkan EO</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($totalPages > 1)
                    <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-slate-200/85 rounded-2xl px-4 py-3 shadow-sm">
                        <p class="text-xs sm:text-sm text-slate-500">
                            Halaman <strong class="text-slate-900">{{ $currentPage }}</strong> dari <strong class="text-slate-900">{{ $totalPages }}</strong>
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($currentPage > 1)
                                <button type="button"
                                        @click="goToPage({{ $currentPage - 1 }})"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-brand-600 transition cursor-pointer">
                                    &larr; Sebelumnya
                                </button>
                            @endif

                            @for($i = 1; $i <= $totalPages; $i++)
                                <button type="button"
                                        @click="goToPage({{ $i }})"
                                        class="inline-flex items-center justify-center min-w-[2.1rem] h-8 px-2.5 text-xs font-bold rounded-xl transition cursor-pointer {{ $i === $currentPage ? 'text-white bg-brand-600 shadow-xs' : 'text-slate-700 bg-white border border-slate-200 hover:bg-indigo-50 hover:text-brand-600' }}">
                                    {{ $i }}
                                </button>
                            @endfor

                            @if($currentPage < $totalPages)
                                <button type="button"
                                        @click="goToPage({{ $currentPage + 1 }})"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-brand-600 transition cursor-pointer">
                                    Selanjutnya &rarr;
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            @else
                <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1">Tidak Ada Riwayat di Kategori Ini</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto">Coba pilih kategori lainnya atau tampilkan semua riwayat pengalaman.</p>
                    <button type="button"
                            @click="resetFilters()"
                            class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer">
                        Tampilkan Semua
                    </button>
                </div>
            @endif
        </div>

        <!-- Daftar Riwayat (Filter Sisi Klien) -->
        <div x-show="clientDirty" x-cloak>
            <div x-show="totalFiltered > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="history in pagedHistories" :key="history.id">
                    <div class="crew-card-interactive relative overflow-hidden bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4">
                        <span class="pointer-events-none absolute inset-x-0 top-0 h-1"
                              :class="history.status === 'accepted' ? 'bg-emerald-500' : 'bg-rose-400'"
                              aria-hidden="true"></span>
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full border"
                                      :class="history.status === 'accepted'
                                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70'
                                          : 'bg-rose-50 text-rose-700 border-rose-200/70'">
                                    <svg x-show="history.status === 'accepted'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <svg x-show="history.status !== 'accepted'" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                    <span x-text="history.status_label"></span>
                                </span>

                                <span class="px-2.5 py-1 bg-slate-100 text-slate-600 text-[11px] font-bold rounded-full border border-slate-200/80"
                                      x-text="history.category"></span>
                            </div>

                            <div>
                                <h2 class="text-base font-bold text-slate-900 leading-snug line-clamp-2" x-text="history.event_title"></h2>
                                <p class="text-xs text-slate-500 mt-1 truncate" x-text="history.organizer"></p>
                            </div>

                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="flex items-center gap-2 text-slate-700">
                                    <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="font-semibold text-slate-800 truncate" x-text="history.position"></span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-500">
                                    <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span x-text="history.date"></span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-500">
                                    <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate" x-text="history.location"></span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                            <template x-if="history.status === 'accepted' && history.certificate_url">
                                <a :href="history.certificate_url"
                                   target="_blank"
                                   class="lp-btn-shimmer flex-1 justify-center px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-xs inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>Unduh Sertifikat</span>
                                </a>
                            </template>

                            <template x-if="history.detail_url">
                                <a :href="history.detail_url"
                                   :class="history.status === 'accepted' ? 'shrink-0' : 'flex-1 justify-center'"
                                   class="group/btn px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all duration-200 inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <span>Lihat Detail Event</span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </template>

                            <button type="button"
                                    @click="handleReportButton(history.event_id, history.organizer_user_id, history.event_title, history.organizer)"
                                    :class="getReportButtonClass(history.organizer_user_id)"
                                    class="shrink-0 inline-flex items-center justify-center gap-1.5 px-3 py-2 border rounded-xl text-xs font-semibold transition-colors active:scale-95 cursor-pointer">
                                <svg x-show="!getReportForEo(history.organizer_user_id)" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <svg x-show="getReportForEo(history.organizer_user_id)?.is_active" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <svg x-show="getReportForEo(history.organizer_user_id)?.status === 'resolved'" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <svg x-show="getReportForEo(history.organizer_user_id)?.status === 'rejected'" x-cloak class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span x-text="getReportButtonLabel(history.organizer_user_id)"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Paginasi -->
            <div x-show="totalFiltered > 0 && clientTotalPages > 1"
                 class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-slate-200/85 rounded-2xl px-4 py-3 shadow-sm">
                <p class="text-xs sm:text-sm text-slate-500">
                    Halaman <strong class="text-slate-900" x-text="page"></strong> dari <strong class="text-slate-900" x-text="clientTotalPages"></strong>
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            x-show="page > 1"
                            @click="goToPage(page - 1)"
                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-brand-600 transition cursor-pointer">
                        &larr; Sebelumnya
                    </button>

                    <template x-for="pageNum in pageNumbers" :key="pageNum">
                        <button type="button"
                                @click="goToPage(pageNum)"
                                :class="pageNum === page
                                    ? 'text-white bg-brand-600 shadow-xs border-brand-600'
                                    : 'text-slate-700 bg-white border-slate-200 hover:bg-indigo-50 hover:text-brand-600'"
                                class="inline-flex items-center justify-center min-w-[2.1rem] h-8 px-2.5 text-xs font-bold border rounded-xl transition cursor-pointer"
                                x-text="pageNum"></button>
                    </template>

                    <button type="button"
                            x-show="page < clientTotalPages"
                            @click="goToPage(page + 1)"
                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-brand-600 transition cursor-pointer">
                        Selanjutnya &rarr;
                    </button>
                </div>
            </div>

            <!-- Empty State Hasil Filter -->
            <div x-show="totalFiltered === 0" class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1"
                    x-text="searchQuery.trim() !== '' ? 'Tidak Ada Riwayat yang Cocok' : 'Tidak Ada Riwayat di Kategori Ini'"></h3>
                <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto">
                    Coba ubah kata kunci pencarian, pilih kategori lain, atau tampilkan seluruh riwayat pengalaman.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    <button type="button"
                            @click="resetFilters()"
                            class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                        Tampilkan Semua
                    </button>
                    <a href="{{ route('search.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition">
                        <span>Cari Event Terbuka</span>
                    </a>
                </div>
            </div>
        </div>
    @else
        <!-- Empty State Awal -->
        <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-12 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Riwayat Pengalaman</h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-md mx-auto">Riwayat kegiatan dan sertifikat volunteer yang telah selesai akan tercatat otomatis di halaman ini.</p>
            <a href="{{ route('search.index') }}" class="lp-btn-shimmer inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>Eksplorasi Event Terbuka</span>
            </a>
        </div>
    @endif

    <!-- Modal Kesalahan -->
    <template x-teleport="body">
        <div x-show="showErrorModal"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="showErrorModal = false"
             class="fixed inset-0 z-[70] overflow-y-auto overscroll-y-contain"
             style="z-index: 70; display: none;">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[70]" style="z-index: 70;" @click="showErrorModal = false"></div>
            <div class="fixed inset-0 z-[70] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 70;" @click.self="showErrorModal = false">
                <div @click.stop
                     x-show="showErrorModal"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                    <div class="flex justify-center mb-4">
                        <div class="w-12 h-12 bg-rose-100 rounded-2xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </div>
                    </div>

                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 text-center mb-2">Perlu Diperhatikan</h3>
                    <p class="text-xs sm:text-sm text-slate-600 text-center mb-5 leading-relaxed" x-text="modalMessage"></p>

                    <button type="button"
                            @click="showErrorModal = false"
                            class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Laporkan Penyelenggara -->
    <template x-teleport="body">
        <div x-show="showReportModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="if(!showErrorModal) closeReportModal()"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]"
                 style="z-index: 60;"
                 @click="closeReportModal()"></div>

            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer"
                 style="z-index: 60;"
                 @click.self="closeReportModal()">

                <div @click.stop
                     x-show="showReportModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default">

                    <form @submit.prevent="submitReport" method="POST" data-no-swap="true" novalidate class="flex flex-col flex-1 min-h-0 overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 bg-rose-50 text-rose-600 border border-rose-100 rounded-xl flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold uppercase tracking-wider">
                                            Pelaporan Komunitas
                                        </span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mt-0.5 truncate">Laporkan EO / Event</h3>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                <div class="md:col-span-5 space-y-3.5">
                                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Target Laporan</span>
                                        <div>
                                            <span class="text-[11px] text-slate-500 block">Event</span>
                                            <p class="text-xs font-bold text-slate-900 leading-snug" x-text="reportTarget.eventTitle"></p>
                                        </div>
                                        <div class="pt-2 border-t border-slate-200/70">
                                            <span class="text-[11px] text-slate-500 block">Penyelenggara</span>
                                            <p class="text-xs font-bold text-brand-600 leading-snug" x-text="reportTarget.organizerName"></p>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="history-report-evidence-input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                            Bukti Pendukung <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                                        </label>
                                        <input type="file"
                                               id="history-report-evidence-input"
                                               @change="reportErrors.evidence = ''"
                                               accept=".jpg,.jpeg,.png,.webp,.avif,.pdf"
                                               class="w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer border rounded-xl p-1 bg-white transition-all focus:outline-none"
                                               :class="reportErrors.evidence ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20'">
                                        <p x-show="reportErrors.evidence" x-text="reportErrors.evidence" class="text-rose-500 text-xs font-semibold mt-1" x-cloak></p>
                                        <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WEBP, atau PDF (maks. 5MB).</p>
                                    </div>

                                    <div class="p-3 bg-amber-50/80 border border-amber-200/80 rounded-xl flex items-start gap-2 text-[11px] text-amber-800 leading-relaxed">
                                        <svg class="w-4 h-4 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Laporan bersifat rahasia dan diteruskan ke Admin VOLA. Pastikan fakta yang disampaikan jujur.</span>
                                    </div>
                                </div>

                                <div class="md:col-span-7 space-y-3.5">
                                    <div class="relative" @click.away="reportReasonOpen = false">
                                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                            Alasan Pelaporan <span class="text-rose-500">*</span>
                                        </label>

                                        <button type="button"
                                                @click="reportReasonOpen = !reportReasonOpen"
                                                class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 border rounded-xl text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition-all text-left cursor-pointer"
                                                :class="reportErrors.reason ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 hover:bg-white border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20'">
                                            <span class="truncate"
                                                  :class="reportData.reason ? 'text-slate-800 font-medium' : 'text-slate-400'"
                                                  x-text="reportData.reason || 'Pilih alasan pelaporan...'"></span>
                                            <svg class="w-4 h-4 shrink-0 transition-transform duration-200"
                                                 :class="[reportReasonOpen ? 'rotate-180' : '', reportErrors.reason ? 'text-rose-500' : (reportReasonOpen ? 'text-brand-600' : 'text-slate-400')]"
                                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <p x-show="reportErrors.reason"
                                           x-text="reportErrors.reason"
                                           class="text-rose-500 text-xs font-semibold mt-1"
                                           x-cloak></p>

                                        <div x-show="reportReasonOpen"
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                             class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto"
                                             style="display: none;"
                                             x-cloak>
                                            <template x-for="reasonItem in reportReasons" :key="reasonItem">
                                                <button type="button"
                                                        @click="selectReportReason(reasonItem)"
                                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer"
                                                        :class="reportData.reason === reasonItem ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                                    <span class="truncate" x-text="reasonItem === 'Lainnya' ? 'Lainnya (Pelanggaran Lain)' : reasonItem"></span>
                                                    <svg x-show="reportData.reason === reasonItem" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                                                Kronologi &amp; Penjelasan <span class="text-rose-500">*</span>
                                            </label>
                                            <span class="text-[11px] font-medium"
                                                  :class="(reportData.description || '').trim().length >= 20 ? 'text-emerald-600' : 'text-slate-400'"
                                                  x-text="(reportData.description || '').trim().length + ' / min. 20 karakter'"></span>
                                        </div>
                                        <textarea x-model="reportData.description"
                                                  @input="if ((reportData.description || '').trim() !== '') { reportErrors.description = ''; }"
                                                  rows="5"
                                                  class="w-full px-3.5 py-2.5 text-xs sm:text-sm border rounded-xl focus:bg-white focus:outline-none focus:ring-2 resize-none transition"
                                                  :class="reportErrors.description ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20'"
                                                  placeholder="Jelaskan secara rinci apa yang terjadi, waktu kejadian, dan fakta pendukung lainnya..."></textarea>
                                        <p x-show="reportErrors.description"
                                           x-text="reportErrors.description"
                                           class="text-rose-500 text-xs font-semibold mt-1"
                                           x-cloak></p>
                                        <p class="text-[11px] text-slate-400 mt-1">Minimal 20 karakter agar mudah ditindaklanjuti oleh Admin.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeReportModal()"
                                    :disabled="isSubmittingReport"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-2xs disabled:cursor-not-allowed cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    :disabled="isSubmittingReport"
                                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs disabled:cursor-not-allowed cursor-pointer">
                                <span>Kirim Laporan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- MODAL SUKSES LAPORAN -->
    <template x-teleport="body">
        <div x-show="showReportSuccessModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="showReportSuccessModal = false"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showReportSuccessModal = false"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 60;" @click.self="showReportSuccessModal = false">
                <div @click.stop
                     x-show="showReportSuccessModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative text-center border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                    <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-3.5 border border-rose-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>

                    <h3 class="text-lg font-extrabold text-slate-900 mb-1">Laporan Berhasil Diajukan</h3>
                    <p class="text-xs font-semibold text-rose-600 mb-2.5" x-show="reportTicketNumber" x-text="'Nomor Tiket: #' + reportTicketNumber"></p>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-4" x-text="modalMessage"></p>

                    <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 text-xs text-slate-600 mb-5 text-left space-y-1.5">
                        <p class="font-bold text-slate-800">Langkah Selanjutnya:</p>
                        <p>&bull; Laporan masuk antrean Admin dengan status <strong>Pending</strong>.</p>
                        <p>&bull; Tim Admin akan memvalidasi bukti dan memeriksa pihak terlapor.</p>
                        <p>&bull; Sanksi berupa peringatan hingga suspend akun dijatuhkan bila terbukti melanggar.</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button type="button"
                                x-show="activeDetailReport"
                                @click="showReportSuccessModal = false; showReportDetailModal = true"
                                class="flex-1 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold rounded-xl transition text-xs sm:text-sm cursor-pointer">
                            Detail Laporan
                        </button>
                        <button type="button"
                                @click="showReportSuccessModal = false"
                                class="lp-btn-shimmer flex-1 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl transition-all shadow-xs text-xs sm:text-sm cursor-pointer">
                            Selesai &amp; Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Detail Status Laporan -->
    <template x-teleport="body">
        <div x-show="showReportDetailModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="closeReportDetailModal()"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]"
                 style="z-index: 60;"
                 @click="closeReportDetailModal()"></div>

            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer"
                 style="z-index: 60;"
                 @click.self="closeReportDetailModal()">

                <div @click.stop
                     x-show="showReportDetailModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default">

                    <template x-if="activeDetailReport">
                        <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-bold text-brand-600 bg-brand-50 px-2.5 py-0.5 rounded-full"
                                          x-text="'#' + activeDetailReport.ticket_number"></span>
                                    <span class="text-[11px] text-slate-400" x-text="activeDetailReport.created_at"></span>
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full"
                                          :class="activeDetailReport.status === 'resolved'
                                              ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'
                                              : (activeDetailReport.status === 'rejected'
                                                  ? 'bg-rose-50 text-rose-700 border border-rose-200/70'
                                                  : 'bg-amber-50 text-amber-700 border border-amber-200/70')"
                                          x-text="activeDetailReport.status_label"></span>
                                </div>
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mt-1 break-words"
                                    x-text="activeDetailReport.reason"></h3>
                            </div>

                            <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                    <div class="md:col-span-5 space-y-3">
                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Target Laporan</span>
                                            <div>
                                                <span class="text-[11px] text-slate-500 block">Event</span>
                                                <p class="text-xs font-bold text-slate-900 leading-snug" x-text="reportTarget.eventTitle"></p>
                                            </div>
                                            <div class="pt-2 border-t border-slate-200/70">
                                                <span class="text-[11px] text-slate-500 block">Penyelenggara</span>
                                                <p class="text-xs font-bold text-brand-600 leading-snug" x-text="reportTarget.organizerName"></p>
                                            </div>
                                        </div>

                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Bukti Pendukung</span>
                                            <template x-if="activeDetailReport.evidence_url">
                                                <a :href="activeDetailReport.evidence_url"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-indigo-50 text-brand-700 border border-indigo-200/80 rounded-lg text-xs font-semibold transition-colors shadow-2xs">
                                                    <span>Lihat Lampiran Bukti</span>
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                    </svg>
                                                </a>
                                            </template>
                                            <template x-if="!activeDetailReport.evidence_url">
                                                <p class="text-xs text-slate-500">Tidak ada bukti pendukung dilampirkan.</p>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="md:col-span-7 space-y-3">
                                        <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/80 space-y-1.5">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kronologi &amp; Penjelasan Kamu</span>
                                            <div class="p-3 bg-white rounded-lg border border-slate-100 text-xs text-slate-700 leading-relaxed max-h-36 overflow-y-auto overscroll-y-contain whitespace-pre-line"
                                                 x-text="activeDetailReport.description"></div>
                                        </div>

                                        <template x-if="activeDetailReport.is_active">
                                            <div class="p-3.5 bg-amber-50/85 border border-amber-200/80 rounded-xl flex items-start gap-2.5 text-xs text-amber-900 leading-relaxed">
                                                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <div>
                                                    <p class="font-bold text-amber-950">Laporan Sedang Ditinjau Admin</p>
                                                    <p class="text-[11px] text-amber-800 mt-0.5">Untuk mencegah tiket ganda, laporan baru terhadap penyelenggara ini tidak perlu dikirim ulang selagi laporan aktif masih diproses.</p>
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="!activeDetailReport.is_active">
                                            <div class="space-y-2.5">
                                                <div class="p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/80 space-y-2">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Ringkasan Resolusi Admin</span>
                                                    <div class="grid grid-cols-2 gap-3 text-xs">
                                                        <div>
                                                            <span class="text-[10px] font-semibold text-slate-400 block">Tindakan Diambil</span>
                                                            <span class="font-bold text-slate-900 mt-0.5 block" x-text="activeDetailReport.action_taken || '-'"></span>
                                                        </div>
                                                        <div>
                                                            <span class="text-[10px] font-semibold text-slate-400 block">Waktu Resolusi</span>
                                                            <span class="font-medium text-slate-700 mt-0.5 block" x-text="activeDetailReport.resolved_at || '-'"></span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="p-3.5 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-1">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Catatan Moderasi Admin</span>
                                                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line"
                                                       x-text="activeDetailReport.admin_notes || 'Tidak ada catatan tambahan yang dilampirkan.'"></p>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex items-center justify-end gap-2.5">
                                <button type="button"
                                        x-show="!activeDetailReport.is_active"
                                        @click="showReportDetailModal = false; openReportModal(reportTarget.eventId, reportTarget.reportedId, reportTarget.eventTitle, reportTarget.organizerName)"
                                        class="px-4 py-2 bg-white hover:bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                    Ajukan Laporan Baru
                                </button>
                                <button type="button"
                                        @click="closeReportDetailModal()"
                                        class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
function crewHistoryCatalog(config) {
    return {
        allHistories: Array.isArray(config.allHistories) ? config.allHistories : [],
        activeCategory: (config.initialCategory || 'all').toLowerCase(),
        searchQuery: '',
        page: Number(config.initialPage) || 1,
        perPage: Number(config.perPage) || 6,
        clientDirty: false,
        reportsByEo: Object.assign({}, config.initialReportsByEo || {}),
        showReportModal: false,
        showReportDetailModal: false,
        showReportSuccessModal: false,
        showErrorModal: false,
        isSubmittingReport: false,
        reportTicketNumber: '',
        modalMessage: '',
        reportReasonOpen: false,
        reportReasons: [
            'Penipuan / Ketidaksesuaian Informasi Event',
            'Perlakuan Tidak Layak / Diskriminasi',
            'Pelanggaran Keselamatan & Kesehatan Relawan',
            'Pembatalan Sepihak Tanpa Kejelasan',
            'Eksploitasi Jam Kerja / Beban Kerja Tak Wajar',
            'Penyalahgunaan Data / Privasi',
            'Lainnya',
        ],
        reportTarget: {
            eventId: null,
            reportedId: null,
            eventTitle: '',
            organizerName: '',
        },
        reportData: {
            reason: '',
            description: '',
        },
        reportErrors: {
            reason: '',
            description: '',
            evidence: '',
        },

        init() {
            this.$watch('searchQuery', () => {
                this.clientDirty = true;
                this.page = 1;
            });
        },

        get hasActiveFilter() {
            return this.activeCategory !== 'all' || this.searchQuery.trim() !== '';
        },

        get filteredHistories() {
            const q = this.searchQuery.trim().toLowerCase();
            const cat = this.activeCategory;

            return this.allHistories.filter((item) => {
                if (cat !== 'all') {
                    const itemCat = (item.filter_category || '').toLowerCase();
                    if (itemCat !== cat && !(cat === 'sosial' && itemCat === 'social')) {
                        return false;
                    }
                }
                if (q !== '' && !(item.search_text || '').includes(q)) {
                    return false;
                }
                return true;
            });
        },

        get totalFiltered() {
            return this.filteredHistories.length;
        },

        get clientTotalPages() {
            return Math.max(1, Math.ceil(this.totalFiltered / this.perPage));
        },

        get pagedHistories() {
            const safePage = Math.min(Math.max(1, this.page), this.clientTotalPages);
            const start = (safePage - 1) * this.perPage;
            return this.filteredHistories.slice(start, start + this.perPage);
        },

        get pageNumbers() {
            return Array.from({ length: this.clientTotalPages }, (_, idx) => idx + 1);
        },

        get activeDetailReport() {
            if (!this.reportTarget.reportedId) {
                return null;
            }
            return this.reportsByEo[String(this.reportTarget.reportedId)] || null;
        },

        selectCategory(cat) {
            this.activeCategory = (cat || 'all').toLowerCase();
            this.page = 1;
            this.clientDirty = true;
        },

        clearSearch() {
            this.searchQuery = '';
            this.page = 1;
            this.clientDirty = true;
        },

        resetFilters() {
            this.activeCategory = 'all';
            this.searchQuery = '';
            this.page = 1;
            this.clientDirty = true;
        },

        goToPage(targetPage) {
            const safePage = Math.min(Math.max(1, Number(targetPage) || 1), this.clientTotalPages);
            this.page = safePage;
            this.clientDirty = true;
        },

        getReportForEo(eoId) {
            if (!eoId) return null;
            return this.reportsByEo[String(eoId)] || null;
        },

        getReportButtonLabel(eoId) {
            const report = this.getReportForEo(eoId);
            if (!report) return 'Laporkan EO';
            if (report.status === 'resolved') return 'Laporan Selesai';
            if (report.status === 'rejected') return 'Status Laporan';
            return 'Laporan Diproses';
        },

        getReportButtonClass(eoId) {
            const report = this.getReportForEo(eoId);
            if (!report) {
                return 'bg-rose-50/90 hover:bg-rose-100 border-rose-200/80 text-rose-700';
            }
            if (report.status === 'resolved') {
                return 'bg-emerald-50/90 hover:bg-emerald-100 border-emerald-200/80 text-emerald-700';
            }
            if (report.status === 'rejected') {
                return 'bg-slate-100 hover:bg-slate-200/80 border-slate-200 text-slate-700';
            }
            return 'bg-amber-50/90 hover:bg-amber-100 border-amber-200/80 text-amber-800';
        },

        handleReportButton(eventId, reportedId, eventTitle, organizerName) {
            const existing = this.getReportForEo(reportedId);
            if (existing) {
                this.reportTarget = { eventId, reportedId, eventTitle, organizerName };
                this.showReportDetailModal = true;
                return;
            }
            this.openReportModal(eventId, reportedId, eventTitle, organizerName);
        },

        openReportModal(eventId, reportedId, eventTitle, organizerName) {
            this.reportTarget = { eventId, reportedId, eventTitle, organizerName };
            this.showReportDetailModal = false;
            this.reportReasonOpen = false;
            this.reportData = { reason: '', description: '' };
            this.reportErrors = { reason: '', description: '', evidence: '' };
            const fileInput = document.getElementById('history-report-evidence-input');
            if (fileInput) {
                fileInput.value = '';
            }
            this.showReportModal = true;
        },

        closeReportModal() {
            if (this.isSubmittingReport) return;
            this.reportReasonOpen = false;
            this.showReportModal = false;
            this.reportErrors = { reason: '', description: '', evidence: '' };
        },

        closeReportDetailModal() {
            this.showReportDetailModal = false;
        },

        selectReportReason(reason) {
            this.reportData.reason = reason;
            this.reportErrors.reason = '';
            this.reportReasonOpen = false;
        },

        submitReport() {
            this.reportErrors = { reason: '', description: '', evidence: '' };
            let hasValidationError = false;

            if (!this.reportData.reason) {
                this.reportErrors.reason = 'Alasan pelaporan wajib dipilih!';
                hasValidationError = true;
            }

            const trimmedDescription = (this.reportData.description || '').trim();
            if (trimmedDescription === '') {
                this.reportErrors.description = 'Kronologi & penjelasan wajib diisi!';
                hasValidationError = true;
            } else if (trimmedDescription.length < 20) {
                this.reportErrors.description = 'Kronologi kejadian minimal 20 karakter agar laporan jelas!';
                hasValidationError = true;
            }

            if (hasValidationError) return;

            this.isSubmittingReport = true;
            const formData = new FormData();
            if (this.reportTarget.eventId) formData.append('event_id', this.reportTarget.eventId);
            if (this.reportTarget.reportedId) formData.append('reported_id', this.reportTarget.reportedId);
            formData.append('reason', this.reportData.reason);
            formData.append('description', this.reportData.description);
            const fileInput = document.getElementById('history-report-evidence-input');
            if (fileInput && fileInput.files[0]) {
                formData.append('evidence', fileInput.files[0]);
            }
            formData.append('_token', config.csrfToken);

            fetch(config.reportStoreUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            })
                .then((response) => response.json().then((data) => ({ status: response.status, body: data })))
                .then(({ body }) => {
                    if (body.success) {
                        this.showReportModal = false;
                        this.reportTicketNumber = body.ticket_number || '';
                        this.modalMessage = body.message;
                        if (body.report && this.reportTarget.reportedId) {
                            this.reportsByEo = Object.assign({}, this.reportsByEo, {
                                [String(this.reportTarget.reportedId)]: body.report,
                            });
                        }
                        this.showReportSuccessModal = true;
                        this.reportData = { reason: '', description: '' };
                        this.reportErrors = { reason: '', description: '', evidence: '' };
                        const resetFileInput = document.getElementById('history-report-evidence-input');
                        if (resetFileInput) {
                            resetFileInput.value = '';
                        }
                    } else if (body.errors && (body.errors.reason || body.errors.description || body.errors.evidence)) {
                        this.reportErrors.reason = body.errors.reason ? body.errors.reason[0] : '';
                        this.reportErrors.description = body.errors.description ? body.errors.description[0] : '';
                        this.reportErrors.evidence = body.errors.evidence ? body.errors.evidence[0] : '';
                    } else {
                        this.modalMessage = body.message || 'Gagal mengajukan laporan.';
                        this.showErrorModal = true;
                    }
                })
                .catch(() => {
                    this.modalMessage = 'Terjadi kesalahan jaringan saat mengirim laporan.';
                    this.showErrorModal = true;
                })
                .finally(() => {
                    this.isSubmittingReport = false;
                });
        },
    };
}
</script>
</x-layouts.crew>
