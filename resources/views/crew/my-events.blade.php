<x-layouts.crew title="Event Saya - VOLA">
@php
    $searchableEvents = $events->map(fn (array $event): array => [
        'id' => $event['application_id'],
        'status' => $event['status'],
        'search' => mb_strtolower(trim(implode(' ', [
            $event['title'] ?? '',
            $event['organizer'] ?? '',
            $event['category'] ?? '',
            $event['position'] ?? '',
            $event['location'] ?? '',
            $event['crew_id'] ?? '',
        ]))),
    ])->values()->all();
@endphp

<div class="w-full space-y-6"
     x-data="{
        activeTab: 'all',
        searchQuery: '',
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
        resetFilters() {
            this.activeTab = 'all';
            this.searchQuery = '';
        }
     }">

    <!-- Hero Event Saya -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                    </span>
                    <span>Jadwal &amp; Tugas Aktif</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Event <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Saya</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Daftar event yang lamarannya telah Anda terima beserta jadwal pelaksanaan dan koordinasi tugasnya.
                </p>
            </div>

            <!-- Pencarian Event Aktif -->
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form @submit.prevent class="flex items-center">
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   x-model="searchQuery"
                                   placeholder="Cari nama event, penyelenggara, posisi, lokasi, atau ID Crew"
                                   class="w-full pl-10 pr-10 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
                            <div class="absolute right-2 flex items-center" x-show="searchQuery.trim() !== ''" x-cloak>
                                <button type="button"
                                        @click="searchQuery = ''"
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

    @if ($events->isNotEmpty())
        <!-- Filter Status Event -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="activeTab = 'all'"
                        :class="activeTab === 'all'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Semua</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $counts['all'] }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'upcoming'"
                        :class="activeTab === 'upcoming'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Akan Datang</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'upcoming' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $counts['upcoming'] }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'ongoing'"
                        :class="activeTab === 'ongoing'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Sedang Berlangsung</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'ongoing' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $counts['ongoing'] }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'completed'"
                        :class="activeTab === 'completed'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Selesai</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'completed' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $counts['completed'] }}</span>
                </button>

                <!-- Tombol Reset Filter -->
                <button type="button"
                        x-show="activeTab !== 'all' || searchQuery.trim() !== ''"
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
                Menampilkan <strong class="font-bold text-slate-800" x-text="visibleCount">{{ $counts['all'] }}</strong> event
            </p>
        </div>

        <!-- Daftar Kartu Event -->
        <div x-show="visibleCount > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($events as $event)
                @php
                    $eventSearchText = mb_strtolower(trim(implode(' ', [
                        $event['title'] ?? '',
                        $event['organizer'] ?? '',
                        $event['category'] ?? '',
                        $event['position'] ?? '',
                        $event['location'] ?? '',
                        $event['crew_id'] ?? '',
                    ])));

                    $posterBadgeClass = match ($event['status']) {
                        'ongoing' => 'bg-emerald-700 text-white',
                        'upcoming' => 'bg-brand-600 text-white',
                        default => 'bg-slate-700/90 backdrop-blur-sm text-white',
                    };
                @endphp

                <div x-show="matchesItem(@js($event['status']), @js($eventSearchText))"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="crew-reveal crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">

                    <!-- Poster Event -->
                    <div class="relative h-40 w-full overflow-hidden bg-slate-100 shrink-0">
                        <img src="{{ $event['image'] }}"
                             @if ($event['srcset'])
                                 srcset="{{ $event['srcset'] }}"
                                 sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw"
                             @endif
                             alt="Poster {{ $event['title'] }}"
                             width="400"
                             height="267"
                             decoding="async"
                             @if ($loop->first)
                                 loading="eager"
                                 fetchpriority="high"
                             @else
                                 loading="lazy"
                             @endif
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1511578314322-379afb476865?w=800';"
                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-black/10 to-transparent"></div>

                        <div class="absolute top-3 left-3">
                            <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                {{ $event['category'] }}
                            </span>
                        </div>

                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm {{ $posterBadgeClass }}">
                                @if ($event['status'] === 'ongoing')
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                    </span>
                                @endif
                                <span>{{ $event['status_label'] }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Informasi Event -->
                    <div class="p-4 flex flex-col flex-1">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1 line-clamp-2 group-hover:text-brand-600 transition-colors">
                            {{ $event['title'] }}
                        </h2>
                        <p class="text-xs text-slate-500 mb-3 truncate">{{ $event['organizer'] }}</p>

                        <!-- Detail Posisi & Jadwal -->
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-1.5 mb-3.5 flex-1 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-slate-700 min-w-0">
                                    <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="font-semibold text-slate-800 truncate">{{ $event['position'] }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200/70 text-[10px] font-bold text-brand-700 shrink-0">
                                    {{ $event['crew_id'] }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>{{ $event['date'] }}</span>
                            </div>

                            <div class="flex items-center gap-2 text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="truncate">{{ $event['location'] }}</span>
                            </div>
                        </div>

                        <!-- Footer Aksi -->
                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <a href="{{ $event['url'] }}"
                               class="group/btn flex-1 py-2 px-3 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] text-xs font-bold rounded-xl hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-95">
                                <span>Lihat Detail Event</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>

                            <a href="{{ route('applications.download-acceptance', $event['application_id']) }}"
                               target="_blank"
                               title="Unduh Bukti Penerimaan"
                               class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-slate-50 border border-slate-200 hover:border-indigo-200 text-slate-700 hover:text-brand-600 text-xs font-bold rounded-xl transition active:scale-95">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Bukti</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Empty State Hasil Filter -->
        <div x-show="visibleCount === 0" x-cloak class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center"
                 :class="activeTab === 'ongoing' ? 'bg-emerald-50 text-emerald-600' : (activeTab === 'completed' ? 'bg-slate-100 text-slate-600' : 'bg-indigo-50 text-brand-600')">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1"
                x-text="searchQuery.trim() !== ''
                    ? 'Tidak Ada Event yang Cocok'
                    : (activeTab === 'upcoming'
                        ? 'Belum Ada Event Akan Datang'
                        : (activeTab === 'ongoing'
                            ? 'Tidak Ada Event Berlangsung'
                            : (activeTab === 'completed' ? 'Belum Ada Event Selesai' : 'Belum Ada Event Terjadwal')))"></h3>
            <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto"
               x-text="searchQuery.trim() !== ''
                    ? 'Coba ubah kata kunci pencarian atau tampilkan semua event.'
                    : 'Belum ada jadwal event dengan status ini. Kamu bisa cek tab lain atau cari event baru.'"></p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button type="button"
                        @click="resetFilters()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                    Tampilkan Semua
                </button>
                <a href="{{ route('search.index') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all">
                    <span>Cari Event Terbuka</span>
                </a>
            </div>
        </div>
    @else
        <!-- Empty State Awal -->
        <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Event Terjadwal</h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-md mx-auto">Event yang lamarannya telah diterima akan otomatis muncul di sini beserta jadwal pelaksanaan dan koordinasi tugasnya.</p>
            <a href="{{ route('search.index') }}" class="lp-btn-shimmer inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>Eksplorasi Event Terbuka</span>
            </a>
        </div>
    @endif

</div>
</x-layouts.crew>
