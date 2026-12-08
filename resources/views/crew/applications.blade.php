<x-layouts.crew title="Lamaran Saya - VOLA">
@php
    $appTotalCount = count($applications);
    $appPendingCount = count(array_filter($applications, fn ($a) => $a['status'] === 'pending'));
    $appAcceptedCount = count(array_filter($applications, fn ($a) => $a['status'] === 'accepted'));
    $appRejectedCount = count(array_filter($applications, fn ($a) => $a['status'] === 'rejected'));
    $appWithdrawnCount = count(array_filter($applications, fn ($a) => $a['status'] === 'withdrawn'));

    $searchableApplications = collect($applications)->map(fn ($app) => [
        'id' => $app['id'],
        'status' => $app['status'],
        'search' => mb_strtolower(trim(implode(' ', [
            $app['event_title'] ?? '',
            $app['event_organizer'] ?? '',
            $app['event_category'] ?? '',
            $app['position'] ?? '',
            $app['location'] ?? '',
        ]))),
    ])->values()->all();
@endphp

<div class="w-full space-y-6"
     x-data="{
        activeTab: 'all',
        searchQuery: '',
        resetting: false,
        items: {{ Js::from($searchableApplications) }},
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
            this.resetting = true;
            this.activeTab = 'all';
            this.searchQuery = '';
            setTimeout(() => {
                this.resetting = false;
            }, 260);
        }
     }">

    <!-- Hero Lamaran Saya -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                    </span>
                    <span>Status Rekrutmen Real-Time</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Lamaran <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Saya</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Pantau progres seleksi dan unduh bukti penerimaan volunteer kamu di sini.
                </p>
            </div>

            <!-- Pencarian Lamaran -->
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form @submit.prevent class="flex items-center">
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   x-model.debounce.150ms="searchQuery"
                                   placeholder="Cari nama event, penyelenggara, posisi, atau lokasi"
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

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <span class="text-sm font-medium">{{ $errors->first() }}</span>
        </div>
    @endif

    @if($appTotalCount > 0)
        <!-- Filter Status Lamaran -->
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
                          :class="activeTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $appTotalCount }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'pending'"
                        :class="activeTab === 'pending'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Menunggu Seleksi</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'pending' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $appPendingCount }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'accepted'"
                        :class="activeTab === 'accepted'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Diterima</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'accepted' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $appAcceptedCount }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'rejected'"
                        :class="activeTab === 'rejected'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Ditolak</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'rejected' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $appRejectedCount }}</span>
                </button>

                <button type="button"
                        @click="activeTab = 'withdrawn'"
                        :class="activeTab === 'withdrawn'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40'"
                        class="px-4 py-2 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 cursor-pointer inline-flex items-center gap-1.5">
                    <span>Dibatalkan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'withdrawn' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $appWithdrawnCount }}</span>
                </button>

                <!-- Tombol Reset Filter -->
                <button type="button"
                        x-show="activeTab !== 'all' || searchQuery.trim() !== ''"
                        x-cloak
                        @click="resetFilters()"
                        class="group inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                    <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                         :class="{ 'animate-spin text-brand-600': resetting }"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset</span>
                </button>
            </div>

            <p class="text-xs text-slate-500 shrink-0">
                Menampilkan <strong class="font-bold text-slate-800" x-text="visibleCount">{{ $appTotalCount }}</strong> lamaran
            </p>
        </div>

        <!-- Daftar Lamaran -->
        <div x-show="visibleCount > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($applications as $application)
                @php
                    $status = $application['status'];
                    $itemSearchText = mb_strtolower(trim(implode(' ', [
                        $application['event_title'] ?? '',
                        $application['event_organizer'] ?? '',
                        $application['event_category'] ?? '',
                        $application['position'] ?? '',
                        $application['location'] ?? '',
                    ])));
                    $noteBoxClass = match ($application['message_type']) {
                        'success' => 'bg-emerald-50/80 border-emerald-200/70 text-emerald-800',
                        'info' => 'bg-sky-50/80 border-sky-200/70 text-sky-800',
                        'warning' => 'bg-amber-50/80 border-amber-200/70 text-amber-800',
                        default => 'bg-rose-50/80 border-rose-200/70 text-rose-800',
                    };
                    $noteIconColor = match ($application['message_type']) {
                        'success' => 'text-emerald-600',
                        'info' => 'text-sky-600',
                        'warning' => 'text-amber-600',
                        default => 'text-rose-600',
                    };
                    $statusAccentClass = match ($status) {
                        'accepted' => 'bg-emerald-500',
                        'pending' => 'bg-amber-400',
                        'processing' => 'bg-sky-500',
                        'withdrawn' => 'bg-slate-300',
                        default => 'bg-rose-500',
                    };
                @endphp

                <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4"
                     x-show="matchesItem(@js($status), @js($itemSearchText))"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100">
                    <span class="pointer-events-none absolute inset-x-0 top-0 h-1 {{ $statusAccentClass }}" aria-hidden="true"></span>

                    <div class="space-y-3">
                        <!-- Status & Tanggal Lamaran -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if($status === 'accepted')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-[11px] font-bold rounded-full border border-emerald-200/70">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    {{ $application['status_label'] }}
                                </span>
                            @elseif($status === 'pending')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 text-amber-700 text-[11px] font-bold rounded-full border border-amber-200/70">
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-amber-500"></span>
                                    </span>
                                    {{ $application['status_label'] }}
                                </span>
                            @elseif($status === 'processing')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-sky-50 text-sky-700 text-[11px] font-bold rounded-full border border-sky-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                    {{ $application['status_label'] }}
                                </span>
                            @elseif($status === 'withdrawn')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 text-[11px] font-bold rounded-full border border-slate-200/80">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    {{ $application['status_label'] }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-50 text-rose-700 text-[11px] font-bold rounded-full border border-rose-200/70">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    {{ $application['status_label'] }}
                                </span>
                            @endif

                            <span class="text-[11px] text-slate-400 font-medium">Dilamar {{ $application['applied_at'] }}</span>
                        </div>

                        <!-- Judul & Penyelenggara -->
                        <div>
                            <h2 class="text-base font-bold text-slate-900 leading-snug line-clamp-2">
                                {{ $application['event_title'] }}
                            </h2>
                            <p class="text-xs text-slate-500 mt-1 truncate">
                                {{ $application['event_organizer'] }} <span class="text-slate-300">&bull;</span> {{ $application['event_category'] }}
                            </p>
                        </div>

                        <!-- Ringkasan Posisi & Lokasi -->
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-1.5 text-xs">
                            <div class="flex items-center gap-2 text-slate-700">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                                <span class="font-semibold text-slate-800 truncate">{{ $application['position'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-500">
                                <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="truncate">{{ $application['location'] }}</span>
                            </div>
                        </div>

                        <!-- Catatan Progres Seleksi -->
                        @if(!empty($application['message']))
                            <div class="p-2.5 rounded-xl border text-xs leading-relaxed flex items-start gap-2 {{ $noteBoxClass }}">
                                @if($application['message_type'] === 'success')
                                    <svg class="w-4 h-4 {{ $noteIconColor }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @elseif($application['message_type'] === 'info')
                                    <svg class="w-4 h-4 {{ $noteIconColor }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @elseif($application['message_type'] === 'warning')
                                    <svg class="w-4 h-4 {{ $noteIconColor }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                @else
                                    <svg class="w-4 h-4 {{ $noteIconColor }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                                <span>{{ $application['message'] }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Footer Aksi -->
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap sm:flex-nowrap items-center gap-2">
                        @if($status === 'accepted')
                            <a href="{{ route('applications.download-acceptance', $application['id']) }}"
                               target="_blank"
                               class="lp-btn-shimmer flex-1 justify-center px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-xs inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Unduh Bukti Penerimaan</span>
                            </a>
                        @endif

                        @if(!empty($application['event_id']))
                            <a href="{{ route('events.detail', ['event' => $application['event_id'], 'from' => 'applications']) }}"
                               class="group/btn {{ $status === 'accepted' ? 'shrink-0' : 'w-full justify-center' }} px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all duration-200 inline-flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>Lihat Detail Event</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Empty State Hasil Filter -->
        <div x-show="visibleCount === 0" x-cloak class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center"
                 :class="activeTab === 'accepted' ? 'bg-emerald-50 text-emerald-600' : (activeTab === 'pending' ? 'bg-amber-50 text-amber-600' : (activeTab === 'rejected' ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-brand-600'))">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1"
                x-text="searchQuery.trim() !== ''
                    ? 'Tidak Ada Lamaran yang Cocok'
                    : (activeTab === 'pending'
                        ? 'Tidak Ada Lamaran Menunggu'
                        : (activeTab === 'accepted'
                            ? 'Belum Ada Lamaran Diterima'
                            : (activeTab === 'rejected'
                                ? 'Tidak Ada Lamaran Ditolak'
                                : (activeTab === 'withdrawn' ? 'Tidak Ada Lamaran Dibatalkan' : 'Belum Ada Lamaran'))))"></h3>
            <p class="text-xs sm:text-sm text-slate-500 mb-4 max-w-md mx-auto"
               x-text="searchQuery.trim() !== ''
                    ? 'Coba ubah kata kunci pencarian atau tampilkan semua lamaran.'
                    : 'Jelajahi katalog event terbuka untuk menemukan posisi volunteer yang sesuai minatmu.'"></p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button type="button"
                        @click="resetFilters()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                    Tampilkan Semua
                </button>
                <a href="{{ route('search.index') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all">
                    <span>Cari Event Lainnya</span>
                </a>
            </div>
        </div>
    @else
        <!-- Empty State Awal -->
        <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-12 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Lamaran</h3>
            <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-sm mx-auto">Kamu belum mengajukan lamaran volunteer apapun. Yuk cari event yang cocok!</p>
            <a href="{{ route('search.index') }}" class="lp-btn-shimmer inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Cari Event Sekarang</span>
            </a>
        </div>
    @endif
</div>
</x-layouts.crew>
