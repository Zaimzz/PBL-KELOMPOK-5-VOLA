<x-layouts.crew title="Berita Tertarik">
@php
    $windowFilter = $windowFilter ?? '';
    $searchQuery = $searchQuery ?? '';
    $windowCounts = $windowCounts ?? ['all' => 0, 'soon' => 0, 'upcoming' => 0];
    $totalAll = (int) ($windowCounts['all'] ?? 0);
    $isPaginator = $articles instanceof \Illuminate\Pagination\AbstractPaginator;
    $hasPages = $isPaginator && $articles->hasPages();
    $hasServerFilter = $windowFilter !== '' || $searchQuery !== '';

    $filterTabs = [
        'all' => ['param' => null, 'label' => 'Semua', 'count' => $totalAll],
        'soon' => ['param' => 'soon', 'label' => 'Segera (≤ 7 Hari)', 'count' => (int) ($windowCounts['soon'] ?? 0)],
        'upcoming' => ['param' => 'upcoming', 'label' => 'Terjadwal (> 7 Hari)', 'count' => (int) ($windowCounts['upcoming'] ?? 0)],
    ];

    $searchableArticles = $articles->map(function ($article) use ($newsDate): array {
        $days = $article->daysUntilOpenVolunteer($newsDate);
        $bucket = ($days !== null && $days <= 7) ? 'soon' : 'upcoming';
        $authorName = $article->author?->organizerProfile?->organization_name ?? $article->author?->name ?? '';

        return [
            'id' => $article->id,
            'bucket' => $bucket,
            'search' => mb_strtolower(trim(implode(' ', [
                $article->title ?? '',
                $article->summary ?? '',
                $authorName,
                $article->open_volunteer_date?->translatedFormat('d M Y') ?? '',
                $article->activity_date?->translatedFormat('d M Y') ?? '',
            ]))),
        ];
    })->values()->all();
@endphp

<div class="w-full space-y-6"
     x-data="{
        activeTab: @js($windowFilter !== '' ? $windowFilter : 'all'),
        searchQuery: @js($searchQuery),
        serverFilter: @js($hasServerFilter),
        hasPages: @js($hasPages),
        baseUrl: @js(route('crew.news.interested')),
        items: {{ Js::from($searchableArticles) }},
        matchesItem(bucket, searchText) {
            const tabMatch = this.activeTab === 'all' || this.activeTab === bucket;
            if (!tabMatch) return false;
            const q = this.searchQuery.trim().toLowerCase();
            if (q === '') return true;
            return searchText.includes(q);
        },
        get visibleCount() {
            return this.items.filter(item => this.matchesItem(item.bucket, item.search)).length;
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
                window.location.href = @js(route('crew.news.interested', $windowFilter !== '' ? ['window' => $windowFilter] : []));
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

    <!-- Hero Berita Tertarik & Pencarian -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-4 sm:p-7 shadow-sm">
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
                        <span>Koleksi &amp; Pengingat Open Volunteer</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                        Berita <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Tertarik</span>
                    </h1>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Lanjutkan membaca dan pantau jadwal open volunteer yang masih aktif beserta pengingat otomatis H-1.
                    </p>
                </div>

                <a href="{{ route('home') }}#berita"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all active:scale-95 shrink-0">
                    <span>Jelajahi Berita</span>
                    <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            </div>

            <!-- Pencarian Berita Tertarik -->
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form action="{{ route('crew.news.interested') }}"
                          method="GET"
                          @submit.prevent="if (hasPages) $el.submit()"
                          class="flex items-center">
                        @if ($windowFilter !== '')
                            <input type="hidden" name="window" value="{{ $windowFilter }}">
                        @endif
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   name="search"
                                   aria-label="Cari berita tertarik"
                                   x-model.debounce.150ms="searchQuery"
                                   placeholder="Cari berita"
                                   data-responsive-placeholders='["Cari judul berita, penyelenggara, ringkasan, atau jadwal open volunteer", "Cari judul berita, penyelenggara, atau jadwal", "Cari judul atau isi ringkasan berita", "Cari berita"]'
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

    <!-- Filter Jadwal & Reset -->
    @if ($totalAll > 0 || $hasServerFilter)
        <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
             style="scrollbar-width: none;">
            @foreach ($filterTabs as $tabKey => $tab)
                @if ($tabKey === 'all' || $tab['count'] > 0 || $windowFilter === $tabKey)
                    @php
                        $tabParams = array_filter([
                            'window' => $tab['param'],
                            'search' => $searchQuery !== '' ? $searchQuery : null,
                        ]);
                        $tabUrl = route('crew.news.interested', $tabParams);
                    @endphp
                    <button type="button"
                            @click="selectTab(@js($tabKey), @js($tabUrl))"
                            :class="activeTab === @js($tabKey)
                                ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                                : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                            class="px-3 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                              :class="activeTab === @js($tabKey) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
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
                <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Reset</span>
            </button>
        </div>
    @endif

    @if ($articles->isEmpty())
        @if ($hasServerFilter)
            <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1">Tidak Ada Berita Ditemukan</h2>
                <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto">
                    Tidak ada berita tertarik yang cocok dengan kata kunci atau filter jadwal yang dipilih.
                </p>
                <a href="{{ route('crew.news.interested') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all">
                    <span>Reset Filter</span>
                </a>
            </div>
        @else
            <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
                <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Berita Tertarik</h2>
                <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-md mx-auto leading-relaxed">
                    Belum ada berita aktif yang kamu tandai. Berita yang sudah melewati hari open volunteer tidak lagi muncul di sini.
                </p>
                <a href="{{ route('home') }}#berita"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20 active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span>Cari Berita &amp; Kegiatan</span>
                </a>
            </div>
        @endif
    @else
        <!-- Empty State Filter Client-Side -->
        <div x-show="visibleCount === 0"
             x-cloak
             class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1">Tidak Ada Berita yang Cocok</h3>
            <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto">
                Coba ubah kata kunci pencarian atau tampilkan semua jadwal open volunteer.
            </p>
            <button type="button"
                    @click="resetFilters()"
                    class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all cursor-pointer">
                <span>Reset Filter</span>
            </button>
        </div>

        <!-- Grid Kartu Berita Tertarik -->
        <div x-show="visibleCount > 0"
             class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @foreach ($articles as $article)
                @php
                    $daysUntilOpen = $article->daysUntilOpenVolunteer($newsDate);
                    $bucket = ($daysUntilOpen !== null && $daysUntilOpen <= 7) ? 'soon' : 'upcoming';
                    $authorName = $article->author?->organizerProfile?->organization_name ?? $article->author?->name ?? 'Penyelenggara VOLA';
                    $itemSearchText = mb_strtolower(trim(implode(' ', [
                        $article->title ?? '',
                        $article->summary ?? '',
                        $authorName,
                        $article->open_volunteer_date?->translatedFormat('d M Y') ?? '',
                        $article->activity_date?->translatedFormat('d M Y') ?? '',
                    ])));
                    $isUrgent = $daysUntilOpen !== null && $daysUntilOpen <= 1;
                    $countdownClass = $isUrgent ? 'bg-emerald-700 text-white' : 'bg-amber-600 text-white';
                @endphp

                <article x-show="matchesItem(@js($bucket), @js($itemSearchText))"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="crew-reveal crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">

                    <!-- Cover Sampul -->
                    <a href="{{ route('home', ['berita' => $article->id]) }}#berita"
                       class="relative h-40 w-full overflow-hidden bg-slate-100 shrink-0 block">
                        <img src="{{ $article->cover_image_url }}"
                             alt="{{ $article->title }}"
                             loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                             fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                             decoding="async"
                             onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/15 to-transparent"></div>

                        <div class="absolute top-3 left-3">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                <svg class="w-3 h-3 text-emerald-300" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                </svg>
                                <span>{{ $article->interested_users_count }} orang tertarik</span>
                            </span>
                        </div>

                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm {{ $countdownClass }}">
                                @if ($isUrgent)
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                    </span>
                                @endif
                                <span>{{ $article->openVolunteerLabel($newsDate) }}</span>
                            </span>
                        </div>
                    </a>

                    <!-- Konten Utama -->
                    <div class="p-4 flex flex-col flex-1">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1 line-clamp-2 group-hover:text-brand-600 transition-colors">
                            <a href="{{ route('home', ['berita' => $article->id]) }}#berita" class="focus:outline-none">
                                {{ $article->title }}
                            </a>
                        </h2>
                        <p class="text-xs font-medium text-slate-500 mb-2.5 truncate">{{ $authorName }}</p>

                        @if ($article->summary)
                            <p class="text-xs text-slate-600 line-clamp-2 mb-3 leading-relaxed">
                                {{ $article->summary }}
                            </p>
                        @endif

                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-1.5 mb-3.5 flex-1 text-xs">
                            <div class="flex items-center gap-2 text-slate-700">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="truncate">Open volunteer <strong class="font-semibold text-slate-800">{{ $article->open_volunteer_date?->translatedFormat('d M Y') ?? '-' }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-700">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate">Acara <strong class="font-semibold text-slate-800">{{ $article->activity_date->translatedFormat('d M Y') }}</strong></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <a href="{{ route('home', ['berita' => $article->id]) }}#berita"
                               class="lp-btn-shimmer flex-1 h-9 px-3 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all inline-flex items-center justify-center gap-1.5 whitespace-nowrap active:scale-95">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Baca Berita</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($isPaginator && $articles->total() > 0)
            <div x-show="visibleCount > 0"
                 class="bg-white border border-slate-200/80 rounded-2xl px-5 py-3.5 shadow-sm">
                {{ $articles->withQueryString()->links('components.pagination') }}
            </div>
        @endif
    @endif

</div>
</x-layouts.crew>
