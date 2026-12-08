@props([
    'title' => null,
    'description' => 'Dashboard Event Organizer VOLA untuk mengelola event, pendaftar crew, koordinasi, dan pembayaran.',
])

@php
    $eoUser = auth()->user();
    $eoOrganizer = $eoUser?->organizerProfile;
    $eoDisplayName = $eoUser?->name ?? 'EO';
    $eoOrganizationName = $eoOrganizer?->organization_name ?: 'Organisasi belum diisi';
    $eoNameWords = array_values(array_filter(explode(' ', trim($eoDisplayName))));
    $eoInitials = count($eoNameWords) >= 2
        ? strtoupper(substr($eoNameWords[0], 0, 1).substr($eoNameWords[1], 0, 1))
        : strtoupper(substr($eoDisplayName, 0, 2));
    $eoAvatarUrl = $eoUser?->avatar_path ? $eoUser->avatar_url : null;
    $eoVerificationStatus = $eoOrganizer?->verification_status?->value;
    $eoNavCounts = \App\Support\EoNavigationCounts::for($eoOrganizer);

    $eoNavSections = [
        'Manajemen Event' => [
            [
                'label' => 'Beranda',
                'route' => 'eo.dashboard',
                'active' => 'eo.dashboard',
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            [
                'label' => 'Event Saya',
                'route' => 'eo.events.index',
                'active' => 'eo.events.*',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'badge' => $eoNavCounts['rejected_events'],
                'badge_class' => 'bg-red-100 text-red-700',
                'badge_title' => 'event ditolak perlu diperbaiki',
            ],
        ],
        'Rekrutmen' => [
            [
                'label' => 'Pendaftar',
                'route' => 'eo.applicants.index',
                'active' => 'eo.applicants.*',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'badge' => $eoNavCounts['pending_applicants'],
                'badge_class' => 'bg-amber-100 text-amber-700',
                'badge_title' => 'pendaftar menunggu seleksi',
            ],
            [
                'label' => 'Koordinasi Crew',
                'route' => 'eo.crew.index',
                'active' => 'eo.crew.*',
                'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            ],
        ],
        'Keuangan' => [
            [
                'label' => 'Pembayaran & Tagihan',
                'route' => 'eo.billing.index',
                'active' => 'eo.billing.*',
                'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                'badge' => $eoNavCounts['awaiting_payment'],
                'badge_class' => 'bg-orange-100 text-orange-700',
                'badge_title' => 'event menunggu pembayaran',
            ],
        ],
        'Akun' => [
            [
                'label' => 'Profil Organisasi',
                'route' => 'eo.organization',
                'active' => 'eo.organization*',
                'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
            ],
            [
                'label' => 'Pengaturan Akun',
                'route' => 'profile.edit',
                'active' => 'profile.*',
                'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
            ],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="id" class="overscroll-none">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ?? 'Vola' }} — Event Organizer</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- Muat CSS font secara non-blocking agar render tidak menunggu server pihak ketiga --}}
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        function eoNavbar() {
            return {
                sidebarOpen: false,
                profileOpen: false,

                searchQuery: '',
                searchMenus: [],
                searchEvents: [],
                totalResults: 0,
                searchOpen: false,
                isSearching: false,
                searchTimer: null,
                searchAbortController: null,

                handleSearchInput() {
                    clearTimeout(this.searchTimer);
                    if (this.searchAbortController) {
                        this.searchAbortController.abort();
                        this.searchAbortController = null;
                    }

                    const query = this.searchQuery.trim();
                    if (query.length < 2) {
                        this.resetResults();
                        this.searchOpen = false;
                        this.isSearching = false;
                        return;
                    }

                    this.isSearching = true;
                    this.searchOpen = true;

                    this.searchTimer = setTimeout(() => {
                        const currentQuery = this.searchQuery.trim();
                        this.searchAbortController = new AbortController();

                        fetch(`{{ route('eo.api.global-search') }}?q=${encodeURIComponent(currentQuery)}`, {
                            signal: this.searchAbortController.signal,
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        })
                            .then(res => res.json())
                            .then(data => {
                                // Abaikan respons lama agar tidak menimpa ketikan terbaru
                                if (currentQuery !== this.searchQuery.trim()) {
                                    return;
                                }
                                this.searchMenus = data.menus || [];
                                this.searchEvents = data.events || [];
                                this.totalResults = data.total_results || 0;
                            })
                            .catch(err => {
                                if (err.name !== 'AbortError') {
                                    console.error('EO search error:', err);
                                }
                            })
                            .finally(() => {
                                if (currentQuery === this.searchQuery.trim()) {
                                    this.isSearching = false;
                                }
                            });
                    }, 300);
                },

                resetResults() {
                    this.searchMenus = [];
                    this.searchEvents = [];
                    this.totalResults = 0;
                },

                clearSearch() {
                    if (this.searchAbortController) {
                        this.searchAbortController.abort();
                        this.searchAbortController = null;
                    }
                    clearTimeout(this.searchTimer);
                    this.searchQuery = '';
                    this.resetResults();
                    this.searchOpen = false;
                    this.isSearching = false;
                },

                goToFirstResult() {
                    const first = this.searchEvents[0] || this.searchMenus[0];
                    if (first) {
                        window.location.href = first.url;
                    }
                },

                statusClass(status) {
                    return {
                        draft: 'bg-slate-100 text-slate-600',
                        pending_review: 'bg-yellow-50 text-yellow-700',
                        awaiting_payment: 'bg-orange-50 text-orange-700',
                        rejected: 'bg-red-50 text-red-700',
                        active: 'bg-emerald-50 text-emerald-700',
                        closed: 'bg-blue-50 text-blue-700',
                        finished: 'bg-indigo-50 text-indigo-700',
                    }[status] || 'bg-slate-100 text-slate-600';
                },
            };
        }
    </script>
</head>
<body class="antialiased bg-slate-50 text-gray-900 font-sans overflow-x-clip" x-data="eoNavbar()" :class="{ 'overflow-hidden': sidebarOpen }" x-on:keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) { $event.preventDefault(); $refs.eoSearchInput?.focus(); }">

    <div class="min-h-screen flex">

        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/80 transform transition-transform duration-300 ease-in-out lg:translate-x-0 flex flex-col"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            {{-- Logo --}}
            <div class="h-16 flex items-center justify-between px-6 border-b border-slate-100 shrink-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2">
                    <x-vola-logo />
                    <span class="text-[11px] text-brand-700 font-semibold bg-brand-50 border border-brand-100 px-2.5 py-0.5 rounded-full">Event Organizer</span>
                </a>
                <button type="button" x-on:click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-gray-600 p-1 rounded-lg" aria-label="Tutup menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto overscroll-y-contain px-3.5 py-4 flex flex-col gap-4">
                @foreach ($eoNavSections as $sectionLabel => $items)
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-2.5 mb-1.5">{{ $sectionLabel }}</p>
                        <div class="flex flex-col gap-1">
                            @foreach ($items as $item)
                                @php
                                    $isActive = request()->routeIs($item['active']);
                                    $badgeCount = (int) ($item['badge'] ?? 0);
                                @endphp
                                <a href="{{ route($item['route']) }}"
                                   @if ($isActive) aria-current="page" @endif
                                   class="group flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl text-[13px] transition-all duration-200 {{ $isActive ? 'bg-brand-50 text-brand-700 font-semibold shadow-[inset_3px_0_0_0_#4f46e5]' : 'text-gray-600 font-medium hover:bg-slate-50 hover:text-gray-900' }}">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $isActive ? 'bg-white text-brand-600 shadow-sm' : 'bg-slate-100/70 text-slate-500 group-hover:bg-white group-hover:text-brand-600' }}">
                                            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                                            </svg>
                                        </span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if ($badgeCount > 0)
                                        <span class="{{ $item['badge_class'] }} text-xs font-bold px-2 py-0.5 rounded-full shrink-0" title="{{ $badgeCount }} {{ $item['badge_title'] }}" data-testid="eo-nav-badge-{{ $item['route'] }}">
                                            {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- CTA bawah --}}
            <div class="p-4 border-t border-slate-100 shrink-0">
                <a href="{{ route('eo.events.create') }}"
                   class="flex items-center justify-center gap-2 w-full px-4 py-2.5 bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 shadow-sm shadow-brand-600/20 transition-all active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Buat Event Baru
                </a>
            </div>
        </aside>

        {{-- Overlay mobile --}}
        <div
            x-show="sidebarOpen"
            x-on:click="sidebarOpen = false"
            x-transition.opacity
            class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden"
            x-cloak
        ></div>

        {{-- Main Content --}}
        <div class="min-w-0 flex-1 lg:ml-64 flex flex-col">

            {{-- Topbar --}}
            <header class="h-16 bg-white/90 backdrop-blur border-b border-slate-200/70 flex items-center justify-between gap-3 px-4 sm:px-6 sticky top-0 z-30">

                <div class="flex items-center gap-2 flex-1 min-w-0 max-w-xl">
                    {{-- Mobile hamburger --}}
                    <button
                        type="button"
                        x-on:click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden text-gray-500 hover:text-gray-700 p-1.5 rounded-lg hover:bg-gray-100 shrink-0"
                        aria-label="Buka menu"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    {{-- Pencarian cepat --}}
                    <div class="relative w-full" x-on:click.outside="searchOpen = false">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                </svg>
                            </div>
                            <label for="eo-global-search" class="sr-only">Cari event atau menu</label>
                            <input
                                id="eo-global-search"
                                type="search"
                                autocomplete="off"
                                x-ref="eoSearchInput"
                                x-model="searchQuery"
                                x-on:input="handleSearchInput()"
                                x-on:focus="if (searchQuery.trim().length >= 2) searchOpen = true"
                                x-on:keydown.escape="searchOpen = false; $el.blur()"
                                x-on:keydown.enter.prevent="goToFirstResult()"
                                placeholder="Cari event, lokasi, atau menu..."
                                class="w-full pl-10 pr-14 py-2 text-sm bg-slate-50 hover:bg-slate-100/70 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 focus:bg-white transition-all text-gray-800 placeholder:text-gray-400"
                            >
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center gap-2">
                                <svg x-show="isSearching" class="animate-spin w-4 h-4 text-brand-600" fill="none" viewBox="0 0 24 24" x-cloak>
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <button x-show="!isSearching && searchQuery.length > 0" x-on:click="clearSearch()" type="button" class="text-gray-400 hover:text-gray-600" aria-label="Hapus pencarian" x-cloak>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                                <kbd x-show="searchQuery.length === 0" class="hidden md:inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold text-gray-400 bg-white border border-slate-200 rounded-md">/</kbd>
                            </div>
                        </div>

                        {{-- Hasil pencarian --}}
                        <div
                            x-show="searchOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="absolute left-0 right-0 mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl shadow-slate-900/10 overflow-hidden z-50 w-[calc(100vw-2rem)] sm:w-full max-w-xl"
                            x-cloak
                        >
                            <div class="max-h-[70vh] overflow-y-auto overscroll-contain p-2">
                                <template x-if="isSearching && totalResults === 0">
                                    <p class="px-3 py-6 text-center text-sm text-gray-500">Mencari...</p>
                                </template>

                                <template x-if="!isSearching && totalResults === 0">
                                    <div class="px-3 py-8 text-center">
                                        <p class="text-sm font-semibold text-gray-700">Tidak ada hasil</p>
                                        <p class="text-xs text-gray-500 mt-1">Coba kata kunci lain seperti judul event atau kota.</p>
                                    </div>
                                </template>

                                <template x-if="searchEvents.length > 0">
                                    <div class="mb-1">
                                        <p class="px-3 pt-2 pb-1 text-[11px] font-bold text-gray-400 uppercase tracking-wider">Event Saya</p>
                                        <template x-for="item in searchEvents" :key="'event-' + item.id">
                                            <a :href="item.url" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 transition-colors">
                                                <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-sm font-semibold text-gray-900 truncate" x-text="item.title"></span>
                                                    <span class="block text-xs text-gray-500 truncate" x-text="item.subtitle || '-'"></span>
                                                </span>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0" :class="statusClass(item.status)" x-text="item.status_label"></span>
                                            </a>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="searchMenus.length > 0">
                                    <div>
                                        <p class="px-3 pt-2 pb-1 text-[11px] font-bold text-gray-400 uppercase tracking-wider">Menu</p>
                                        <template x-for="item in searchMenus" :key="'menu-' + item.url">
                                            <a :href="item.url" class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl hover:bg-slate-50 transition-colors text-sm text-gray-700">
                                                <span x-text="item.title"></span>
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right side actions --}}
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('eo.events.create') }}"
                       class="hidden md:inline-flex items-center gap-2 px-4 py-2 bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 shadow-sm shadow-brand-600/20 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Buat Event
                    </a>

                    {{-- User dropdown --}}
                    <div class="relative" x-on:click.outside="profileOpen = false">
                        <button
                            type="button"
                            x-on:click="profileOpen = !profileOpen"
                            class="flex items-center gap-2 p-1 sm:pr-2 rounded-xl hover:bg-slate-100 transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            :aria-expanded="profileOpen.toString()"
                            aria-haspopup="true"
                        >
                            <span class="w-8 h-8 rounded-full bg-brand-100 flex items-center justify-center overflow-hidden ring-2 ring-white shadow-sm">
                                @if ($eoAvatarUrl)
                                    <img src="{{ $eoAvatarUrl }}" alt="Foto {{ $eoDisplayName }}" class="w-full h-full object-cover" width="32" height="32" loading="lazy">
                                @else
                                    <span class="text-brand-700 text-xs font-bold">{{ $eoInitials }}</span>
                                @endif
                            </span>
                            <span class="hidden sm:block text-left max-w-[140px]">
                                <span class="block text-sm font-semibold text-gray-800 truncate leading-tight">{{ $eoDisplayName }}</span>
                                <span class="block text-[11px] text-gray-500 truncate leading-tight">Event Organizer</span>
                            </span>
                            <svg class="hidden sm:block w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': profileOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div
                            x-show="profileOpen"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-2xl shadow-xl shadow-slate-900/10 bg-white border border-slate-200 p-2 z-50"
                            x-cloak
                        >
                            <div class="px-3 py-2.5 mb-1 border-b border-slate-100">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $eoDisplayName }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $eoUser?->email }}</p>
                            </div>
                            <a href="{{ route('eo.organization') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 rounded-lg hover:bg-slate-50">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                Profil Organisasi
                            </a>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-700 rounded-lg hover:bg-slate-50">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Pengaturan Akun
                            </a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('eo.logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 text-left px-3 py-2 text-sm text-red-600 rounded-lg hover:bg-red-50">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Flash Messages --}}
            @if (session('success') || session('error') || session('warning'))
                <div class="px-4 sm:px-6 lg:px-8 pt-4 flex flex-col gap-3 max-w-7xl w-full mx-auto">
                    @if (session('success'))
                        <x-alert type="success">{{ session('success') }}</x-alert>
                    @endif
                    @if (session('error'))
                        <x-alert type="error">{{ session('error') }}</x-alert>
                    @endif
                    @if (session('warning'))
                        <x-alert type="warning">{{ session('warning') }}</x-alert>
                    @endif
                </div>
            @endif

            {{-- Page Content --}}
            <main class="flex-1 w-full max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>

            {{-- Footer --}}
            <footer class="border-t border-slate-200/70 py-4 px-4 sm:px-6 text-center text-xs text-gray-400">
                &copy; {{ date('Y') }} VOLA Platform Crew Indonesia. All rights reserved.
            </footer>

        </div>
    </div>

    {{-- Cegah double-submit pada seluruh form EO: tombol submit dikunci setelah submit valid pertama.
         Tidak memengaruhi form yang ditangani Alpine (x-on:submit.prevent) atau confirm() yang dibatalkan. --}}
    <script>
        (function () {
            document.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;

                var form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }

                form.dataset.submitting = '1';
                var btn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (btn) btn.disabled = true;
            });

            // Pulihkan tombol jika halaman dikembalikan dari bfcache (tombol back/forward)
            window.addEventListener('pageshow', function () {
                document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
                    form.dataset.submitting = '0';
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                        btn.disabled = false;
                    });
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
