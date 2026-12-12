<x-layouts.eo title="Event Saya">
@php
    $searchQuery = $searchQuery ?? '';
    $totalAllEvents = array_sum($statusCounts ?? []);
    $isPaginator = $events instanceof \Illuminate\Pagination\AbstractPaginator;
    $hasPages = $isPaginator && $events->hasPages();
    $hasServerFilter = (bool) $statusFilter || $searchQuery !== '';
    $verificationValue = $organizerProfile?->verification_status?->value;

    $statusTabs = [
        'all' => ['param' => null, 'label' => 'Semua', 'count' => $totalAllEvents],
        'draft' => ['param' => 'draft', 'label' => 'Draft', 'count' => $statusCounts['draft'] ?? 0],
        'pending_review' => ['param' => 'pending_review', 'label' => 'Menunggu Review', 'count' => $statusCounts['pending_review'] ?? 0],
        'awaiting_payment' => ['param' => 'awaiting_payment', 'label' => 'Menunggu Bayar', 'count' => $statusCounts['awaiting_payment'] ?? 0],
        'active' => ['param' => 'active', 'label' => 'Aktif', 'count' => $statusCounts['active'] ?? 0],
        'rejected' => ['param' => 'rejected', 'label' => 'Ditolak', 'count' => $statusCounts['rejected'] ?? 0],
        'closed' => ['param' => 'closed', 'label' => 'Ditutup', 'count' => $statusCounts['closed'] ?? 0],
        'finished' => ['param' => 'finished', 'label' => 'Selesai', 'count' => $statusCounts['finished'] ?? 0],
    ];

    $searchableEvents = $events->map(fn ($event): array => [
        'id' => $event->id,
        'status' => $event->status->value,
        'search' => mb_strtolower(trim(implode(' ', [
            $event->title ?? '',
            $event->category?->name ?? '',
            $event->location ?? '',
            $event->city ?? '',
            $event->positions->pluck('name')->implode(' '),
        ]))),
    ])->values()->all();

    $statusBadgeMeta = static function (string $status): array {
        return match ($status) {
            'active' => [
                'label' => 'Aktif',
                'class' => 'bg-emerald-700 text-white',
                'pulse' => true,
            ],
            'pending_review' => [
                'label' => 'Menunggu Review',
                'class' => 'bg-amber-600 text-white',
                'pulse' => true,
            ],
            'awaiting_payment' => [
                'label' => 'Menunggu Bayar',
                'class' => 'bg-orange-600 text-white',
                'pulse' => true,
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'class' => 'bg-rose-600 text-white',
                'pulse' => false,
            ],
            'closed' => [
                'label' => 'Ditutup',
                'class' => 'bg-sky-700 text-white',
                'pulse' => false,
            ],
            'finished' => [
                'label' => 'Selesai',
                'class' => 'bg-indigo-700 text-white',
                'pulse' => false,
            ],
            default => [
                'label' => 'Draft',
                'class' => 'bg-slate-800/85 text-white',
                'pulse' => false,
            ],
        };
    };
@endphp

<div class="w-full space-y-6"
     x-data="{
        activeTab: @js($statusFilter ?: 'all'),
        searchQuery: @js($searchQuery),
        serverFilter: @js($hasServerFilter),
        hasPages: @js($hasPages),
        baseUrl: @js(route('eo.events.index')),
        items: {{ Js::from($searchableEvents) }},
        matchesItem(status, searchText) {
            const tabMatch = this.activeTab === 'all' || this.activeTab === status;
            if (!tabMatch) return false;
            const q = this.searchQuery.trim().toLowerCase();
            if (q === '') return true;
            return searchText.includes(q);
        },
        get visibleCount() {
            return this.items.filter(item => this.matchesItem(item.status, item.search)).length;
        },
        selectTab(tabKey, url) {
            if (this.serverFilter || this.hasPages) {
                window.location.href = url;
                return;
            }
            this.activeTab = tabKey;
        },
        clearSearch() {
            if (this.serverFilter && @js($searchQuery !== '')) {
                window.location.href = @js(route('eo.events.index', $statusFilter ? ['status' => $statusFilter] : []));
                return;
            }
            this.searchQuery = '';
        },
        resetFilters() {
            if (this.serverFilter || this.hasPages) {
                window.location.href = this.baseUrl;
                return;
            }
            this.activeTab = 'all';
            this.searchQuery = '';
        }
     }">

    {{-- 1. Hero Daftar Event & Pencarian --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                        </span>
                        <span>Manajemen &amp; Publikasi Event</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                        Event <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Saya</span>
                    </h1>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Kelola seluruh event, pantau status kurasi, kuota posisi crew, hingga jadwal publikasi Anda dalam satu tempat.
                    </p>
                </div>

                <a href="{{ route('eo.events.create') }}"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all active:scale-95 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Event Baru</span>
                </a>
            </div>

            {{-- Pencarian Event --}}
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form action="{{ route('eo.events.index') }}"
                          method="GET"
                          @submit.prevent="if (hasPages) $el.submit()"
                          class="flex items-center">
                        @if ($statusFilter)
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input id="eo-events-search"
                                   type="text"
                                   name="q"
                                   aria-label="Cari event saya"
                                   x-model.debounce.150ms="searchQuery"
                                   placeholder="Cari event"
                                   data-responsive-placeholders='["Cari nama event, kategori, posisi, atau lokasi", "Cari event, kategori, atau lokasi", "Cari event atau lokasi", "Cari event"]'
                                   class="w-full pl-10 pr-10 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
                            <div class="absolute right-2 flex items-center" x-show="searchQuery.trim() !== ''" x-cloak>
                                <button type="button"
                                        @click="clearSearch()"
                                        title="Hapus kata kunci"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Pengingat Status Profil Organisasi (jika belum terverifikasi) --}}
    @if (! $organizerProfile)
        <div class="crew-reveal relative overflow-hidden bg-white border border-amber-200/90 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-amber-500" aria-hidden="true"></span>
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900">Profil Organisasi Belum Dibuat</p>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Lengkapi <a href="{{ route('eo.organization') }}" class="font-bold text-brand-600 underline">Profil Organisasi</a> terlebih dahulu sebelum membuat dan mengajukan event.
                    </p>
                </div>
            </div>
            <a href="{{ route('eo.organization') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 transition-colors">
                Lengkapi Profil
            </a>
        </div>
    @elseif ($verificationValue === 'pending')
        <div class="crew-reveal relative overflow-hidden bg-white border border-amber-200/80 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-amber-400" aria-hidden="true"></span>
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900">Akun Organisasi Sedang Menunggu Verifikasi</p>
                    <p class="text-xs text-slate-600 mt-0.5">Anda dapat menyiapkan draft event terlebih dahulu. Tombol kirim review akan aktif otomatis setelah organisasi diverifikasi admin.</p>
                </div>
            </div>
            <a href="{{ route('eo.organization') }}"
               class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shrink-0 transition-colors">
                Lihat Profil
            </a>
        </div>
    @elseif ($verificationValue === 'rejected')
        <div class="crew-reveal relative overflow-hidden bg-white border border-rose-200/90 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-rose-500" aria-hidden="true"></span>
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900">Verifikasi Organisasi Ditolak</p>
                    <p class="text-xs text-slate-600 mt-0.5">Perbarui data dan dokumen legalitas agar Anda bisa mengajukan event untuk dipublikasikan.</p>
                </div>
            </div>
            <a href="{{ route('eo.organization.edit', ['from' => 'events']) }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shrink-0 transition-colors">
                Perbaiki Profil
            </a>
        </div>
    @endif

    {{-- 3. Filter Status & Reset --}}
    <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
         style="scrollbar-width: none;">
        @foreach ($statusTabs as $key => $tab)
            @php
                $tabParams = array_filter([
                    'status' => $tab['param'],
                    'q' => $searchQuery !== '' ? $searchQuery : null,
                ]);
                $tabUrl = route('eo.events.index', $tabParams);
            @endphp
            <button type="button"
                    @click="selectTab(@js($key), @js($tabUrl))"
                    :class="activeTab === @js($key)
                        ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                        : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                    class="px-3 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer">
                <span>{{ $tab['label'] }}</span>
                @if ($tab['count'] > 0 || $key === 'all')
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === @js($key) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                        {{ $tab['count'] }}
                    </span>
                @endif
            </button>
        @endforeach

        <button type="button"
                x-show="activeTab !== 'all' || searchQuery.trim() !== '' || serverFilter"
                x-cloak
                @click="resetFilters()"
                class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
            <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span>Reset</span>
        </button>
    </div>

    {{-- 4. Grid Kartu Event --}}
    @if ($events->isEmpty())
        <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">
                @if ($searchQuery !== '')
                    Tidak Ada Event yang Cocok
                @elseif ($statusFilter)
                    Belum Ada Event pada Status Ini
                @else
                    Belum Ada Event
                @endif
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-md mx-auto">
                @if ($searchQuery !== '')
                    Coba ubah kata kunci pencarian atau tampilkan semua status event Anda.
                @elseif ($statusFilter)
                    Tidak ada event dengan status ini saat ini. Cek tab lain atau buat event baru.
                @else
                    Mulai dengan membuat event pertama Anda untuk membuka lowongan dan merekrut crew di VOLA.
                @endif
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                @if ($statusFilter || $searchQuery !== '')
                    <a href="{{ route('eo.events.index') }}"
                       class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Tampilkan Semua
                    </a>
                @endif
                <a href="{{ route('eo.events.create') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Event Baru</span>
                </a>
            </div>
        </div>
    @else
        {{-- Empty State Hasil Filter / Pencarian Client-side --}}
        <div x-show="visibleCount === 0" x-cloak class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-3 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1"
                x-text="searchQuery.trim() !== '' ? 'Tidak Ada Event yang Cocok' : 'Belum Ada Event pada Status Ini'"></h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto"
               x-text="searchQuery.trim() !== '' ? 'Coba ubah kata kunci pencarian atau tampilkan semua status event Anda.' : 'Tidak ada event dengan status ini saat ini. Cek tab lain atau buat event baru.'"></p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button type="button"
                        @click="resetFilters()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                    Tampilkan Semua
                </button>
                <a href="{{ route('eo.events.create') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all">
                    <span>Buat Event Baru</span>
                </a>
            </div>
        </div>

        <div x-show="visibleCount > 0" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach ($events as $event)
                @php
                    $status = $event->status->value;
                    $badgeMeta = $statusBadgeMeta($status);
                    $totalQuota = (int) $event->positions->sum('quota');
                    $positionCount = $event->positions->count();
                    $acceptedCount = (int) ($event->accepted_applications_count ?? 0);
                    $pendingAppsCount = (int) ($event->pending_applications_count ?? 0);
                    $applicantsCount = (int) ($event->applications_count ?? 0);
                    $quotaPercent = $totalQuota > 0 ? min(100, (int) round(($acceptedCount / $totalQuota) * 100)) : 0;
                    $positionNames = $event->positions->pluck('name')->take(3)->implode(', ');
                    if ($positionCount > 3) {
                        $positionNames .= '...';
                    }
                    $dateFormatted = $event->start_date
                        ? ($event->end_date && $event->end_date->ne($event->start_date)
                            ? $event->start_date->translatedFormat('d M Y').' – '.$event->end_date->translatedFormat('d M Y')
                            : $event->start_date->translatedFormat('d M Y'))
                        : 'Tanggal menyusul';
                    $locationFormatted = ($event->location && $event->city && stripos($event->location, $event->city) !== false)
                        ? $event->location
                        : (trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ') ?: 'Lokasi menyusul');

                    $itemSearchText = mb_strtolower(trim(implode(' ', [
                        $event->title ?? '',
                        $event->category?->name ?? '',
                        $event->location ?? '',
                        $event->city ?? '',
                        $event->positions->pluck('name')->implode(' '),
                    ])));

                    $canSubmit = auth()->user()->can('submit', $event);
                    $canUpdate = auth()->user()->can('update', $event);
                    $canDelete = auth()->user()->can('delete', $event);
                    $canClose = auth()->user()->can('close', $event);
                    $canFinish = auth()->user()->can('finish', $event);
                @endphp

                <article x-show="matchesItem(@js($status), @js($itemSearchText))"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="crew-reveal crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">
                    {{-- Poster Header --}}
                    <div class="relative h-44 w-full overflow-hidden bg-slate-100 shrink-0">
                        @if ($event->poster_path)
                            <img src="{{ $event->poster_thumb_url }}"
                                 @if ($event->poster_srcset)
                                     srcset="{{ $event->poster_srcset }}"
                                     sizes="(min-width: 1280px) 380px, (min-width: 768px) 50vw, 100vw"
                                 @endif
                                 alt="Poster {{ $event->title }}"
                                 width="400" height="300"
                                 loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                 fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                                 decoding="async"
                                 onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/event-placeholder.svg') }}'"
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-slate-400 bg-gradient-to-br from-slate-100 to-indigo-50/40">
                                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="text-[11px] font-semibold">Tanpa Poster</span>
                            </div>
                        @endif

                        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-transparent pointer-events-none"></div>

                        <div class="absolute top-3 left-3">
                            <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                {{ $event->category?->name ?? 'Umum' }}
                            </span>
                        </div>

                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm {{ $badgeMeta['class'] }}">
                                @if ($badgeMeta['pulse'])
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                    </span>
                                @endif
                                <span>{{ $badgeMeta['label'] }}</span>
                            </span>
                        </div>
                    </div>

                    {{-- Konten Utama --}}
                    <div class="p-4 sm:p-5 flex flex-col flex-1">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-2 line-clamp-2 min-h-[2.5rem] sm:min-h-[3rem] group-hover:text-brand-600 transition-colors">
                            {{ $event->title }}
                        </h2>

                        <div class="space-y-1.5 mb-3">
                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>{{ $dateFormatted }}</span>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="truncate">{{ $locationFormatted }}</span>
                            </div>
                        </div>

                        {{-- Box Info Posisi / Kuota Crew --}}
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 mb-3.5 space-y-2 flex-1">
                            @if (in_array($status, ['active', 'closed', 'finished'], true) && $totalQuota > 0)
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-700">
                                        Kuota Terisi: <span class="text-slate-900">{{ $acceptedCount }}</span> / {{ $totalQuota }} crew
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $applicantsCount }} pendaftar</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="crew-bar-grow h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500"
                                         style="width: {{ max($quotaPercent, $acceptedCount > 0 ? 6 : 0) }}%"></div>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate">
                                    {{ $positionCount }} Posisi{{ $totalQuota > 0 ? ' • '.$totalQuota.' Kuota' : '' }}
                                </p>
                            @else
                                <div class="flex items-center justify-between gap-2 text-xs font-bold text-slate-700">
                                    <span>{{ $positionCount }} Posisi{{ $totalQuota > 0 ? ' • '.$totalQuota.' Kuota' : '' }}</span>
                                    @if ($status === 'pending_review')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-200/70 px-2 py-0.5 rounded-full">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            Terkunci selama review
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 line-clamp-2">
                                    {{ $positionNames !== '' ? $positionNames : 'Belum ada posisi crew yang ditambahkan.' }}
                                </p>
                            @endif

                            @if ($status === 'rejected' && $event->rejection_reason)
                                <div class="mt-2 p-2.5 bg-rose-50 border border-rose-200/80 rounded-lg">
                                    <p class="text-[11px] text-rose-700 leading-relaxed">
                                        <strong>Alasan Penolakan:</strong> {{ $event->rejection_reason }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Event --}}
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-1.5 mt-auto">
                            @if ($status === 'awaiting_payment' && Route::has('eo.billing.index'))
                                <a href="{{ route('eo.billing.index', ['event_id' => $event->id]) }}"
                                   class="flex-1 h-9 px-3 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    <span>Bayar Sekarang</span>
                                </a>
                            @endif

                            @if ($canSubmit)
                                <form action="{{ route('eo.events.submit', $event) }}"
                                      method="POST"
                                      data-confirm-tone="emerald"
                                      data-confirm-title="{{ $status === 'rejected' ? 'Submit Ulang Event ke Admin?' : 'Kirim Event untuk Review Admin?' }}"
                                      data-confirm-message="Event {{ $event->title }} akan dikirim ke admin untuk proses kurasi sebelum dipublikasikan."
                                      data-confirm-label="{{ $status === 'rejected' ? 'Ya, Submit Ulang' : 'Ya, Kirim Review' }}"
                                      class="flex-1 min-w-0">
                                    @csrf
                                    <button type="submit"
                                            class="w-full h-9 px-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>{{ $status === 'rejected' ? 'Submit Ulang' : 'Kirim untuk Review' }}</span>
                                    </button>
                                </form>
                            @endif

                            @if ($canUpdate)
                                <a href="{{ route('eo.events.edit', $event) }}"
                                   class="{{ $canSubmit ? 'h-9 px-3 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-indigo-100/70 shrink-0' : 'flex-1 h-9 px-3 bg-brand-600 hover:bg-brand-700 text-white' }} text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit Rincian</span>
                                </a>
                            @endif

                            @if ($status === 'active')
                                <a href="{{ route('eo.applicants.index', ['event_id' => $event->id]) }}"
                                class="flex-1 min-w-0 h-9 px-2.5 border border-indigo-200 bg-indigo-50/80 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <polyline points="16 11 18 13 22 9" />
                                    </svg>
                                    <span class="truncate">Seleksi</span>
                                    @if ($pendingAppsCount > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-extrabold leading-none shrink-0">
                                            {{ $pendingAppsCount }}
                                        </span>
                                    @endif
                                </a>
                            @endif

                            @if (in_array($status, ['pending_review', 'awaiting_payment', 'active', 'closed', 'finished'], true))
                                <a href="{{ route('eo.events.show', $event) }}"
                                   class="{{ in_array($status, ['pending_review', 'closed', 'finished'], true) ? 'flex-1' : 'shrink-0' }} h-9 px-2.5 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat Detail Event</span>
                                </a>
                            @endif

                            @if ($canClose)
                                <form action="{{ route('eo.events.close', $event) }}"
                                      method="POST"
                                      data-confirm-tone="amber"
                                      data-confirm-title="Tutup Pendaftaran Event?"
                                      data-confirm-message="Pendaftaran crew untuk {{ $event->title }} akan ditutup sehingga pelamar baru tidak lagi dapat mendaftar."
                                      data-confirm-warning="Pendaftar yang sudah masuk sebelum ditutup tetap dapat Anda seleksi di halaman Pendaftar."
                                      data-confirm-label="Ya, Tutup Rekrutmen"
                                      class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                            title="Tutup Rekrutmen"
                                            aria-label="Tutup Rekrutmen"
                                            class="h-9 w-9 rounded-xl border border-amber-200 bg-amber-50/80 hover:bg-amber-100 text-amber-800 inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        <span class="sr-only">Tutup Rekrutmen</span>
                                    </button>
                                </form>
                            @endif

                            @if ($canFinish)
                                <form action="{{ route('eo.events.finish', $event) }}"
                                      method="POST"
                                      data-confirm-tone="slate"
                                      data-confirm-title="Tandai Event Sebagai Selesai?"
                                      data-confirm-message="Status event {{ $event->title }} akan diubah menjadi selesai dan rekrutmen ditutup permanen."
                                      data-confirm-label="Ya, Tandai Selesai"
                                      class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                            title="Tandai Selesai"
                                            aria-label="Tandai Selesai"
                                            class="h-9 w-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2z"/>
                                        </svg>
                                        <span class="sr-only">Tandai Selesai</span>
                                    </button>
                                </form>
                            @endif

                            @if ($canDelete)
                                <form action="{{ route('eo.events.destroy', $event) }}"
                                      method="POST"
                                      data-confirm-tone="rose"
                                      data-confirm-title="Hapus Event Secara Permanen?"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus event {{ $event->title }}?"
                                      data-confirm-warning="Seluruh rincian event dan posisi yang terkait akan dihapus dan tindakan ini tidak dapat dibatalkan."
                                      data-confirm-label="Ya, Hapus Event"
                                      class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus Event"
                                            aria-label="Hapus"
                                            class="h-9 w-9 rounded-xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center transition-all active:scale-95 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span class="sr-only">Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Navigasi Pagination --}}
        @if ($isPaginator && $events->total() > 0)
            <div x-show="visibleCount > 0"
                 class="bg-white border border-slate-200/80 rounded-2xl px-5 py-3.5 shadow-sm">
                {{ $events->withQueryString()->links('components.pagination') }}
            </div>
        @endif
    @endif

</div>
</x-layouts.eo>
