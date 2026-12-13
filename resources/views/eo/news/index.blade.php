<x-layouts.eo title="Berita">
@php
    $statusCounts = $statusCounts ?? [];
    $statusFilter = $statusFilter ?? '';
    $searchQuery = $searchQuery ?? '';
    $totalAllNews = array_sum($statusCounts);
    $isPaginator = $articles instanceof \Illuminate\Pagination\AbstractPaginator;
    $hasPages = $isPaginator && $articles->hasPages();
    $hasServerFilter = $statusFilter !== '' || $searchQuery !== '';

    $statusTabs = [
        'all' => ['param' => null, 'label' => 'Semua', 'count' => $totalAllNews],
        'draft' => ['param' => 'draft', 'label' => 'Draft', 'count' => $statusCounts['draft'] ?? 0],
        'pending_review' => ['param' => 'pending_review', 'label' => 'Menunggu Tinjauan', 'count' => $statusCounts['pending_review'] ?? 0],
        'approved' => ['param' => 'approved', 'label' => 'Disetujui', 'count' => $statusCounts['approved'] ?? 0],
        'rejected' => ['param' => 'rejected', 'label' => 'Ditolak', 'count' => $statusCounts['rejected'] ?? 0],
        'taken_down' => ['param' => 'taken_down', 'label' => 'Ditakedown admin', 'count' => $statusCounts['taken_down'] ?? 0],
    ];

    $searchableArticles = $articles->map(fn ($article): array => [
        'id' => $article->id,
        'status' => $article->status->value,
        'search' => mb_strtolower(trim(implode(' ', [
            $article->title ?? '',
            $article->summary ?? '',
            $article->open_volunteer_date?->translatedFormat('d M Y') ?? '',
            $article->activity_date?->translatedFormat('d M Y') ?? '',
        ]))),
    ])->values()->all();

    $statusBadgeMeta = static function (string $status): array {
        return match ($status) {
            'approved' => [
                'label' => 'Disetujui',
                'class' => 'bg-emerald-700 text-white',
                'pulse' => true,
            ],
            'pending_review' => [
                'label' => 'Menunggu Tinjauan',
                'class' => 'bg-amber-600 text-white',
                'pulse' => true,
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'class' => 'bg-rose-600 text-white',
                'pulse' => false,
            ],
            'taken_down' => [
                'label' => 'Ditakedown admin',
                'class' => 'bg-rose-700 text-white',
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
        activeTab: @js($statusFilter !== '' ? $statusFilter : 'all'),
        searchQuery: @js($searchQuery),
        serverFilter: @js($hasServerFilter),
        hasPages: @js($hasPages),
        baseUrl: @js(route('eo.news.index')),
        items: {{ Js::from($searchableArticles) }},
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
                window.location.href = @js(route('eo.news.index', $statusFilter !== '' ? ['status' => $statusFilter] : []));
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

    {{-- 1. Hero Manajemen Berita & Pencarian --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Publikasi &amp; Kabar Organisasi</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                        Berita <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Organisasi</span>
                    </h1>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Bagikan kabar kegiatan dan jadwal open volunteer. Berita yang disetujui masuk rotasi landing page, maksimal 15 berita per hari.
                    </p>
                </div>

                <a href="{{ route('eo.news.create') }}"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all active:scale-95 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Berita</span>
                </a>
            </div>

            {{-- Pencarian Berita --}}
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form action="{{ route('eo.news.index') }}"
                          method="GET"
                          @submit.prevent="if (hasPages) $el.submit()"
                          class="flex items-center">
                        @if ($statusFilter !== '')
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input id="eo-news-search"
                                   type="text"
                                   name="search"
                                   aria-label="Cari berita organisasi"
                                   x-model.debounce.150ms="searchQuery"
                                   placeholder="Cari berita"
                                   data-responsive-placeholders='["Cari judul berita, ringkasan, atau jadwal open volunteer", "Cari judul atau isi ringkasan berita", "Cari judul berita", "Cari berita"]'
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

    {{-- 2. Alert Status & Validasi --}}
    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    {{-- 3. Filter Status & Reset --}}
    @if ($totalAllNews > 0 || $hasServerFilter)
        <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
             style="scrollbar-width: none;">
            @foreach ($statusTabs as $key => $tab)
                @if ($key === 'all' || $tab['count'] > 0 || $statusFilter === $key)
                    @php
                        $tabParams = array_filter([
                            'status' => $tab['param'],
                            'search' => $searchQuery !== '' ? $searchQuery : null,
                        ]);
                        $tabUrl = route('eo.news.index', $tabParams);
                    @endphp
                    <button type="button"
                            @click="selectTab(@js($key), @js($tabUrl))"
                            :class="activeTab === @js($key)
                                ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                                : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                            class="px-3 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                              :class="activeTab === @js($key) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                            {{ $tab['count'] }}
                        </span>
                    </button>
                @endif
            @endforeach

            <button type="button"
                    x-show="activeTab !== 'all' || searchQuery.trim() !== '' || serverFilter"
                    x-cloak
                    @click="resetFilters()"
                    class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                <svg class="w-3.5 h-3.5 transition-transform duration-300 group-hover:-rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Reset</span>
            </button>
        </div>
    @endif

    {{-- 4. Daftar Card Berita / Empty State --}}
    @if ($articles->isEmpty())
        @if ($hasServerFilter)
            <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
                <div class="mx-auto w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">Tidak Ada Berita Ditemukan</h2>
                <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-5 leading-relaxed">
                    Tidak ada berita yang cocok dengan kata kunci atau filter status yang dipilih.
                </p>
                <a href="{{ route('eo.news.index') }}"
                   class="lp-btn-shimmer inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95">
                    <span>Reset Filter</span>
                </a>
            </div>
        @else
            <section class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
                <div class="mx-auto w-16 h-16 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 5h16v14H4z M8 9h8 M8 13h8 M8 16h4"/>
                    </svg>
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 mb-1.5">Belum Ada Berita</h2>
                <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-6 leading-relaxed">
                    Belum ada berita. Mulai dengan menambahkan kabar kegiatan Anda agar tampil di halaman utama VOLA.
                </p>
                <a href="{{ route('eo.news.create') }}"
                   class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Berita Pertama</span>
                </a>
            </section>
        @endif
    @else
        {{-- Empty State Hasil Filter Client-Side --}}
        <div x-show="visibleCount === 0"
             x-cloak
             class="bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
            <div class="mx-auto w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">Tidak Ada Berita Ditemukan</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-5 leading-relaxed">
                Coba ubah kata kunci pencarian atau tampilkan semua status berita.
            </p>
            <button type="button"
                    @click="resetFilters()"
                    class="lp-btn-shimmer inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
                <span>Reset Filter</span>
            </button>
        </div>

        {{-- Grid Card Berita (Seragam dengan Grid Card Event Saya) --}}
        <div x-show="visibleCount > 0"
             class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach ($articles as $article)
                @php
                    $status = $article->status->value;
                    $badgeMeta = $statusBadgeMeta($status);
                    $isFinishedOnLanding = $article->status === \App\Enums\NewsStatus::Approved && ! $article->isVisibleOn($newsDate);
                    $itemSearchText = mb_strtolower(trim(implode(' ', [
                        $article->title ?? '',
                        $article->summary ?? '',
                        $article->open_volunteer_date?->translatedFormat('d M Y') ?? '',
                        $article->activity_date?->translatedFormat('d M Y') ?? '',
                    ])));
                @endphp

                <article x-show="matchesItem(@js($status), @js($itemSearchText))"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="crew-reveal crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">

                    {{-- Cover Thumbnail --}}
                    <div class="relative h-44 w-full overflow-hidden bg-slate-100 shrink-0">
                        @if ($article->hasCover())
                            <button type="button"
                                    onclick="if (window.openAdminLightbox) window.openAdminLightbox(@js($article->cover_image_url), @js($article->title))"
                                    class="w-full h-full block text-left cursor-zoom-in focus:outline-none"
                                    title="Klik untuk memperbesar sampul berita">
                                <img src="{{ $article->cover_image_url }}"
                                     alt="Sampul {{ $article->title }}"
                                     loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                     fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                            </button>
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-slate-400 bg-gradient-to-br from-slate-100 to-indigo-50/40">
                                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="text-[11px] font-semibold">Tanpa Sampul</span>
                            </div>
                        @endif

                        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-transparent pointer-events-none"></div>

                        {{-- Badge Minat Crew Pojok Kiri --}}
                        <div class="absolute top-3 left-3 pointer-events-none">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                <svg class="w-3 h-3 text-emerald-300" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                </svg>
                                <span>{{ $article->interested_users_count }} orang tertarik</span>
                            </span>
                        </div>

                        {{-- Badge Status Pojok Kanan --}}
                        <div class="absolute top-3 right-3 flex items-center gap-1.5 pointer-events-none">
                            @if ($isFinishedOnLanding)
                                <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                    Selesai
                                </span>
                            @endif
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
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1.5 line-clamp-2 min-h-[2.5rem] sm:min-h-[3rem] group-hover:text-brand-600 transition-colors">
                            {{ $article->title }}
                        </h2>

                        @if ($article->summary)
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3 leading-relaxed">
                                {{ $article->summary }}
                            </p>
                        @endif

                        {{-- Box Info Jadwal Open Volunteer & Acara --}}
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 mb-3.5 space-y-1.5 flex-1">
                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="truncate">Open volunteer <strong class="font-semibold text-slate-800">{{ $article->open_volunteer_date?->translatedFormat('d M Y') ?? '-' }}</strong></span>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate">Acara <strong class="font-semibold text-slate-800">{{ $article->activity_date->translatedFormat('d M Y') }}</strong></span>
                            </div>

                            @if ($article->status === \App\Enums\NewsStatus::Rejected && $article->rejection_reason)
                                <div class="mt-2 p-2.5 bg-rose-50/90 border border-rose-200/80 rounded-lg text-[11px] text-rose-700 leading-snug line-clamp-2">
                                    <span class="font-bold">Alasan Penolakan:</span> {{ $article->rejection_reason }}
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Card (Seragam dengan Event Saya) --}}
                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            @if ($article->status === \App\Enums\NewsStatus::Draft)
                                <form method="POST"
                                      action="{{ route('eo.news.submit', $article) }}"
                                      data-confirm-tone="emerald"
                                      data-confirm-title="Ajukan Berita ke Admin?"
                                      data-confirm-message="Berita “{{ $article->title }}” akan dikirim ke admin untuk proses kurasi sebelum ditayangkan di landing page."
                                      data-confirm-label="Ya, Ajukan Berita"
                                      class="flex-1 min-w-0">
                                    @csrf
                                    <button type="submit"
                                            class="lp-btn-shimmer w-full h-9 px-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Ajukan</span>
                                    </button>
                                </form>
                            @elseif ($article->status === \App\Enums\NewsStatus::Rejected)
                                <button type="button"
                                        x-data
                                        @click="$dispatch('open-modal', 'news-rejection-{{ $article->id }}')"
                                        class="flex-1 min-w-0 h-9 px-2.5 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat detail</span>
                                </button>
                            @elseif ($article->status === \App\Enums\NewsStatus::PendingReview)
                                <span class="flex-1 h-9 px-3 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-bold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Dalam Tinjauan Admin</span>
                                </span>
                            @elseif ($article->status === \App\Enums\NewsStatus::Approved)
                                <span class="flex-1 h-9 px-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-bold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>{{ $isFinishedOnLanding ? 'Periode Tayang Selesai' : 'Aktif di Landing Page' }}</span>
                                </span>
                            @elseif ($article->status === \App\Enums\NewsStatus::TakenDown)
                                <span class="flex-1 h-9 px-3 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-700 text-xs font-bold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                    </svg>
                                    <span>Dihentikan Admin</span>
                                </span>
                            @endif

                            @if ($article->isEditableByEo())
                                <a href="{{ route('eo.news.edit', $article) }}"
                                   class="shrink-0 h-9 px-3 border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 text-[#4F46E5] text-xs font-bold rounded-xl transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit</span>
                                </a>

                                <form method="POST"
                                      action="{{ route('eo.news.destroy', $article) }}"
                                      data-confirm-tone="rose"
                                      data-confirm-title="Hapus berita ini?"
                                      data-confirm-message="Apakah Anda benar-benar ingin menghapus “{{ $article->title }}” dari daftar berita?"
                                      data-confirm-warning="Berita yang sudah dihapus tidak dapat dipulihkan dan tidak masuk antrean tinjauan."
                                      data-confirm-label="Ya, Hapus"
                                      data-confirm-cancel-label="Tidak"
                                      class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus Berita"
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

                @if ($article->status === \App\Enums\NewsStatus::Rejected)
                    <x-modal :name="'news-rejection-'.$article->id" maxWidth="lg">
                        <div class="p-6 space-y-4 font-sans" role="dialog" aria-modal="true" aria-label="Alasan penolakan berita">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="text-base font-extrabold text-slate-900">Alasan Penolakan</h2>
                                    <p class="mt-0.5 break-words text-xs font-semibold text-slate-500">{{ $article->title }}</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-rose-200/80 bg-rose-50/90 p-4 text-xs sm:text-sm leading-relaxed text-rose-800 whitespace-pre-line break-words">{{ $article->rejection_reason }}</div>

                            <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                                <button type="button"
                                        @click="$dispatch('close-modal', 'news-rejection-{{ $article->id }}')"
                                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all active:scale-95 cursor-pointer">
                                    Tutup
                                </button>
                                <a href="{{ route('eo.news.edit', $article) }}"
                                   class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95">
                                    <span>Edit Berita</span>
                                </a>
                            </div>
                        </div>
                    </x-modal>
                @endif
            @endforeach
        </div>

        {{-- Navigasi Pagination --}}
        @if ($isPaginator && $articles->total() > 0)
            <div x-show="visibleCount > 0"
                 class="bg-white border border-slate-200/80 rounded-2xl px-5 py-3.5 shadow-sm">
                {{ $articles->withQueryString()->links('components.pagination') }}
            </div>
        @endif
    @endif

</div>
</x-layouts.eo>
