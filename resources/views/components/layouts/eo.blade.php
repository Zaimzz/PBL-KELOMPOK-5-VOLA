@props([
    'title' => null,
    'description' => 'Dashboard Event Organizer VOLA untuk mengelola event, pendaftar crew, koordinasi, dan pembayaran.',
    'activeMenu' => null,
])

@php
    $eoUser = auth('eo')->user() ?? auth()->user();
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
    $eoUnreadNotifs = \Illuminate\Support\Facades\Cache::remember(
        'eo_unread_notifs_'.($eoUser?->id ?? 0),
        60,
        fn () => $eoUser ? (int) $eoUser->unreadNotifications()->count() : 0
    );

    $eoSidebarName = $eoOrganizer?->organization_name ?: $eoDisplayName;
    $eoSidebarSubtitle = $eoOrganizer?->city
        ?: ($eoOrganizer?->organization_name ? $eoDisplayName : 'Event Organizer');
    $eoSidebarWords = array_values(array_filter(explode(' ', trim($eoSidebarName))));
    $eoSidebarInitials = count($eoSidebarWords) >= 2
        ? strtoupper(substr($eoSidebarWords[0], 0, 1).substr($eoSidebarWords[1], 0, 1))
        : strtoupper(substr($eoSidebarName, 0, 2));

    $eoNavSections = [
        'Menu Utama' => [
            [
                'key' => 'dashboard',
                'label' => 'Beranda',
                'route' => 'eo.dashboard',
                'active' => 'eo.dashboard',
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            [
                'key' => 'events',
                'label' => 'Event Saya',
                'route' => 'eo.events.index',
                'active' => 'eo.events.*',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'badge' => $eoNavCounts['rejected_events'],
                'badge_class' => 'bg-red-100 text-red-700',
                'badge_title' => 'event ditolak perlu diperbaiki',
            ],
            [
                'key' => 'news',
                'label' => 'Berita',
                'route' => 'eo.news.index',
                'active' => 'eo.news.*',
                'icon' => 'M4 5h16v14H4z M8 9h8 M8 13h8 M8 16h4',
            ],
        ],
        'Rekrutmen' => [
            [
                'key' => 'applicants',
                'label' => 'Pendaftar',
                'route' => 'eo.applicants.index',
                'active' => 'eo.applicants.*',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'badge' => $eoNavCounts['pending_applicants'],
                'badge_class' => 'bg-amber-100 text-amber-700',
                'badge_title' => 'pendaftar menunggu seleksi',
            ],
            [
                'key' => 'crew',
                'label' => 'Koordinasi Crew',
                'route' => 'eo.crew.index',
                'active' => 'eo.crew.*',
                'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            ],
        ],
        'Keuangan & Akun' => [
            [
                'key' => 'billing',
                'label' => 'Pembayaran & Tagihan',
                'route' => 'eo.billing.index',
                'active' => 'eo.billing.*',
                'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                'badge' => $eoNavCounts['awaiting_payment'],
                'badge_class' => 'bg-orange-100 text-orange-700',
                'badge_title' => 'event menunggu pembayaran',
            ],
            [
                'key' => 'organization',
                'label' => 'Profil Organisasi',
                'route' => 'eo.organization',
                'active' => 'eo.organization*',
                'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
            ],
            [
                'key' => 'profile',
                'label' => 'Pengaturan Akun',
                'route' => 'eo.profile.edit',
                'active' => 'eo.profile.*',
                'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
            ],
        ],
    ];

    $eoAllowedMenus = ['dashboard', 'events', 'news', 'applicants', 'crew', 'billing', 'organization', 'profile'];
    $eoExplicitMenu = strtolower(trim((string) request()->query('menu', '')));
    $eoFromQuery = strtolower(trim((string) request()->query('from', '')));
    $eoPreviousPath = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

    $eoPreviousMenu = match (true) {
        $eoPreviousPath === 'eo/dashboard' => 'dashboard',
        $eoPreviousPath === 'eo/events' => 'events',
        str_starts_with($eoPreviousPath, 'eo/news') => 'news',
        $eoPreviousPath === 'eo/pendaftar' => 'applicants',
        $eoPreviousPath === 'eo/crew' => 'crew',
        str_starts_with($eoPreviousPath, 'eo/billing') => 'billing',
        $eoPreviousPath === 'eo/organization' => 'organization',
        $eoPreviousPath === 'eo/account' || $eoPreviousPath === 'account/profile' => 'profile',
        default => null,
    };

    $eoIsInnerPage = request()->routeIs(
        'eo.events.show',
        'eo.events.edit',
        'eo.events.create',
        'eo.billing.show',
        'eo.billing.preview',
        'eo.organization.edit'
    );

    $eoResolvedActiveMenu = match (true) {
        in_array($activeMenu, $eoAllowedMenus, true) => $activeMenu,
        request()->routeIs('eo.dashboard') => 'dashboard',
        request()->routeIs('eo.events.index') => 'events',
        request()->routeIs('eo.news.*') => 'news',
        request()->routeIs('eo.applicants.*') => 'applicants',
        request()->routeIs('eo.crew.*') => 'crew',
        request()->routeIs('eo.billing.index') => 'billing',
        request()->routeIs('eo.organization') => 'organization',
        request()->routeIs('eo.profile.*', 'profile.*') => 'profile',
        $eoIsInnerPage && in_array($eoExplicitMenu, $eoAllowedMenus, true) => $eoExplicitMenu,
        $eoIsInnerPage && in_array($eoFromQuery, $eoAllowedMenus, true) => $eoFromQuery,
        $eoIsInnerPage && $eoPreviousMenu !== null => $eoPreviousMenu,
        request()->routeIs('eo.billing.*') => 'billing',
        request()->routeIs('eo.organization.*') => 'organization',
        default => 'events',
    };
@endphp

<!DOCTYPE html>
<html lang="id" class="overscroll-none overflow-x-clip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ?? 'Beranda EO' }} | EO VOLA</title>
    <x-vola-favicon />

    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- Muat CSS font secara non-blocking agar render tidak menunggu server pihak ketiga --}}
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <script>
        try { sessionStorage.setItem('vola_tab_guard', 'eo'); } catch (_) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        function eoNavbar(initialUnread = 0) {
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

                notifOpen: false,
                notifTab: 'all',
                notifications: [],
                unreadCount: initialUnread,
                totalCount: 0,
                loadedNotifs: false,
                loadingNotifs: false,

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

                toggleNotifDropdown() {
                    this.notifOpen = !this.notifOpen;
                    if (this.notifOpen && !this.loadedNotifs) {
                        this.fetchNotifications();
                    }
                },

                fetchNotifications() {
                    this.loadingNotifs = true;
                    fetch('{{ route('eo.api.notifications.index') }}', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (Array.isArray(data)) {
                                this.notifications = data;
                                this.totalCount = data.length;
                                this.unreadCount = data.filter(n => !n.read).length;
                                this.loadedNotifs = true;
                            }
                        })
                        .catch(err => console.error('Fetch EO notifications error:', err))
                        .finally(() => {
                            this.loadingNotifs = false;
                        });
                },

                filteredNotifications() {
                    if (this.notifTab === 'unread') {
                        return this.notifications.filter(n => !n.read);
                    }
                    return this.notifications;
                },

                handleNotificationClick(item) {
                    const targetUrl = item.link && item.link !== '#' ? item.link : null;
                    if (!item.read) {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        item.read = true;
                        this.unreadCount = Math.max(0, this.unreadCount - 1);

                        fetch(`/eo/api/notifications/${item.id}/read`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token || '',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        }).finally(() => {
                            if (targetUrl) {
                                window.location.href = targetUrl;
                            }
                        });
                    } else if (targetUrl) {
                        window.location.href = targetUrl;
                    }
                },

                markAllAsRead() {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    this.notifications.forEach(n => n.read = true);
                    this.unreadCount = 0;

                    fetch('{{ route('eo.api.notifications.read-all') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    }).catch(err => console.error('Mark all EO read error:', err));
                },
            };
        }
    </script>
</head>
<body class="antialiased bg-gray-50 text-gray-900 font-sans overscroll-none overflow-x-clip" x-data="eoNavbar({{ $eoUnreadNotifs }})" :class="{ 'overflow-hidden': sidebarOpen }" x-on:keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) { $event.preventDefault(); $refs.eoSearchInput?.focus(); }">

    <div class="min-h-screen flex overscroll-none">

        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-100 transform transition-transform duration-300 ease-in-out lg:translate-x-0 flex flex-col overscroll-none"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            {{-- Logo --}}
            <div class="h-16 flex items-center justify-between px-6 border-b border-gray-100 shrink-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2 group">
                    <x-vola-logo class="transition-transform duration-200 group-hover:scale-[1.03]" />
                    <span class="text-xs text-indigo-700 font-semibold bg-indigo-50 px-2.5 py-0.5 rounded-full whitespace-nowrap">Event Organizer</span>
                </a>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto overscroll-y-contain px-3.5 py-4 flex flex-col gap-4">
                @foreach ($eoNavSections as $sectionLabel => $items)
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-2.5 mb-1.5">{{ $sectionLabel }}</p>
                        <div class="flex flex-col gap-1">
                            @foreach ($items as $item)
                                @php
                                    $isActive = $eoResolvedActiveMenu === $item['key'];
                                    $badgeCount = (int) ($item['badge'] ?? 0);
                                @endphp
                                <a href="{{ route($item['route']) }}"
                                   @if ($isActive) aria-current="page" @endif
                                   x-on:click="sidebarOpen = false; searchOpen = false; profileOpen = false; notifOpen = false;"
                                   class="group flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl text-[13px] transition-all duration-200 {{ $isActive ? 'bg-indigo-50 text-[#4F46E5] font-semibold shadow-xs ring-1 ring-indigo-100' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900 hover:translate-x-0.5' }}">
                                    <span class="flex items-center gap-2.5 min-w-0 flex-1">
                                        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $isActive ? 'bg-white text-brand-600 shadow-sm' : 'bg-slate-100/70 text-slate-500 group-hover:bg-white group-hover:text-brand-600' }}">
                                            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
                                            </svg>
                                        </span>
                                        <span class="leading-snug break-words">{{ $item['label'] }}</span>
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

            {{-- Kartu Status Akun EO --}}
            <a href="{{ route('eo.organization') }}"
               class="block p-3.5 m-3 rounded-2xl bg-gradient-to-br from-indigo-50/90 via-white to-amber-50/70 border border-indigo-100/80 hover:border-indigo-200 transition-colors shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="relative w-8 h-8 rounded-full bg-brand-600 overflow-hidden text-white flex items-center justify-center text-xs font-bold tracking-wider shrink-0 shadow-xs">
                        @if ($eoAvatarUrl)
                            <img src="{{ $eoAvatarUrl }}"
                                 alt="{{ $eoSidebarName }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                            <span class="hidden w-full h-full flex items-center justify-center">{{ $eoSidebarInitials }}</span>
                        @else
                            <span>{{ $eoSidebarInitials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-900 truncate" title="{{ $eoSidebarName }}">{{ $eoSidebarName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $eoSidebarSubtitle }}</p>
                    </div>
                    <span class="relative flex h-2 w-2 shrink-0" title="Akun Aktif">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                </div>
            </a>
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
        <div class="min-w-0 flex-1 lg:ml-64 min-h-screen flex flex-col justify-between overscroll-none">

            {{-- Topbar Navigasi --}}
            <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between gap-3 sm:gap-4 px-4 sm:px-6 sticky top-0 z-30 shrink-0">

                <div class="flex items-center gap-2.5 flex-1 min-w-0 max-w-xl mr-1 sm:mr-2">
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
                    <div class="relative flex-1 min-w-0 max-w-lg"
                         x-on:click.outside="searchOpen = false">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 sm:pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                </svg>
                            </div>
                            <input
                                id="eo-global-search"
                                type="text"
                                autocomplete="off"
                                aria-label="Cari event, kategori, kota, atau menu EO"
                                x-ref="eoSearchInput"
                                x-model="searchQuery"
                                x-on:input="handleSearchInput()"
                                x-on:focus="if (searchQuery.trim().length >= 2) searchOpen = true"
                                x-on:keydown.escape="searchOpen = false; $el.blur()"
                                x-on:keydown.enter.prevent="goToFirstResult()"
                                placeholder="Cari event"
                                data-responsive-placeholders='["Cari event, kategori, kota, atau menu EO", "Cari event, kategori, atau menu EO", "Cari event atau menu", "Cari event"]'
                                class="w-full pl-9 pr-8 sm:pl-10 sm:pr-9 py-2 text-xs sm:text-sm bg-gray-50 hover:bg-gray-100/70 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 focus:bg-white transition-all text-gray-800 placeholder:text-gray-400"
                            >
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <svg x-show="isSearching" class="animate-spin w-4 h-4 text-brand-600" fill="none" viewBox="0 0 24 24" x-cloak>
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <button x-show="!isSearching && searchQuery.length > 0" x-on:click="clearSearch()" type="button" class="text-gray-400 hover:text-gray-600" aria-label="Hapus pencarian" x-cloak>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Hasil pencarian --}}
                        <div
                            x-show="searchOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="fixed inset-x-4 top-[4.5rem] max-h-[calc(100dvh-5.5rem)] sm:absolute sm:inset-x-auto sm:top-auto sm:left-0 sm:mt-2 sm:w-[480px] sm:max-h-[460px] bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-50 flex flex-col"
                            x-cloak
                        >
                            <div class="px-4 py-2.5 bg-gray-50/80 border-b border-gray-100 flex items-center justify-between text-xs text-gray-500 font-medium">
                                <span x-text="searchQuery ? 'Hasil untuk &quot;' + searchQuery + '&quot;' : 'Pencarian Global EO'"></span>
                                <span x-show="totalResults > 0" class="font-semibold text-brand-600" x-text="totalResults + ' item ditemukan'"></span>
                            </div>

                            <div x-show="isSearching" class="py-8 text-center text-gray-400">
                                <svg class="animate-spin w-6 h-6 text-brand-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <p class="text-xs font-medium text-gray-500">Mencari di portal Event Organizer...</p>
                            </div>

                            <div x-show="!isSearching && totalResults === 0" class="py-8 px-4 text-center text-gray-400">
                                <svg class="w-8 h-8 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                </svg>
                                <p class="text-xs font-medium text-gray-600">Tidak ada hasil ditemukan untuk "<span class="font-bold text-gray-800" x-text="searchQuery"></span>"</p>
                                <p class="text-[11px] text-gray-400 mt-1">Coba kata kunci judul event, kota, atau nama menu.</p>
                            </div>

                            <div x-show="!isSearching && totalResults > 0" class="overflow-y-auto max-h-[380px] p-2 divide-y divide-gray-50 overscroll-y-contain">
                                <template x-if="searchEvents.length > 0">
                                    <div class="py-2 first:pt-0 last:pb-0">
                                        <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center justify-between">
                                            <span>Event Saya</span>
                                            <span class="text-[10px] text-gray-400" x-text="searchEvents.length + ' hasil'"></span>
                                        </div>
                                        <div class="mt-1 space-y-0.5">
                                            <template x-for="item in searchEvents" :key="'event-' + item.id">
                                                <a :href="item.url" class="flex items-center justify-between gap-2 p-2.5 rounded-xl hover:bg-gray-50/80 transition group">
                                                    <div class="min-w-0 flex-1 pr-2">
                                                        <p class="text-xs font-bold text-gray-900 group-hover:text-brand-600 truncate" x-text="item.title"></p>
                                                        <p class="text-[11px] text-gray-500 truncate mt-0.5" x-text="item.subtitle || '-'"></p>
                                                    </div>
                                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0" :class="statusClass(item.status)" x-text="item.status_label"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="searchMenus.length > 0">
                                    <div class="py-2 first:pt-0 last:pb-0">
                                        <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center justify-between">
                                            <span>Menu</span>
                                            <span class="text-[10px] text-gray-400" x-text="searchMenus.length + ' hasil'"></span>
                                        </div>
                                        <div class="mt-1 space-y-0.5">
                                            <template x-for="item in searchMenus" :key="'menu-' + item.url">
                                                <a :href="item.url" class="flex items-center justify-between gap-2 p-2.5 rounded-xl hover:bg-gray-50/80 transition text-xs font-semibold text-gray-700 hover:text-brand-600">
                                                    <span x-text="item.title"></span>
                                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                    </svg>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                                <span>Tekan <kbd class="px-1.5 py-0.5 bg-white border border-gray-200 rounded text-[10px] font-mono">ESC</kbd> untuk menutup</span>
                                <a href="{{ route('eo.events.index') }}" class="font-semibold text-brand-600 hover:text-brand-700 transition">
                                    Lihat Event Saya &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right side actions --}}
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('eo.events.create', ['from' => $eoResolvedActiveMenu]) }}"
                       class="lp-btn-shimmer group inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">Buat Event Baru</span>
                    </a>

                    {{-- Dropdown Notifikasi --}}
                    <div class="relative" x-on:click.away="notifOpen = false">
                        <button type="button"
                                x-on:click="toggleNotifDropdown()"
                                :aria-label="unreadCount > 0 ? 'Buka notifikasi, ' + unreadCount + ' belum dibaca' : 'Buka notifikasi'"
                                :aria-expanded="notifOpen"
                                class="relative p-2 text-gray-500 hover:text-gray-800 transition-colors rounded-full hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0"
                                  aria-hidden="true"
                                  class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1 border-2 border-white shadow-sm"
                                  x-text="unreadCount"
                                  x-cloak></span>
                        </button>

                        <div x-show="notifOpen"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="fixed inset-x-4 top-[4.5rem] max-h-[calc(100dvh-5.5rem)] sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-50 flex flex-col"
                             x-cloak>
                            <div class="px-4 sm:px-5 pt-4 pb-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-gray-900 text-base tracking-tight">Notifikasi</h3>
                                    <span x-show="unreadCount > 0"
                                          class="bg-indigo-50 text-indigo-700 text-xs font-semibold px-2 py-0.5 rounded-full"
                                          x-text="unreadCount + ' Baru'"
                                          x-cloak></span>
                                </div>
                                <button type="button"
                                        x-on:click="markAllAsRead()"
                                        class="text-xs font-medium text-brand-600 hover:text-brand-800 transition">
                                    Tandai semua dibaca
                                </button>
                            </div>

                            <div class="px-5 pb-3 flex items-center gap-2 border-b border-gray-100">
                                <button type="button"
                                        x-on:click="notifTab = 'all'"
                                        :class="notifTab === 'all' ? 'bg-[#1E1B4B] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100'"
                                        class="px-3.5 py-1 text-xs font-semibold rounded-full transition-colors flex items-center gap-1.5">
                                    <span>Semua</span>
                                    <span :class="notifTab === 'all' ? 'text-indigo-200' : 'text-gray-400'" class="text-[11px]" x-text="'(' + totalCount + ')'"></span>
                                </button>
                                <button type="button"
                                        x-on:click="notifTab = 'unread'"
                                        :class="notifTab === 'unread' ? 'bg-[#1E1B4B] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100'"
                                        class="px-3.5 py-1 text-xs font-semibold rounded-full transition-colors flex items-center gap-1.5">
                                    <span>Belum Dibaca</span>
                                    <span :class="notifTab === 'unread' ? 'text-indigo-200' : 'text-gray-400'" class="text-[11px]" x-text="'(' + unreadCount + ')'"></span>
                                </button>
                            </div>

                            <div class="max-h-[380px] overflow-y-auto divide-y divide-gray-50 overscroll-y-contain">
                                <div x-show="loadingNotifs" class="py-10 text-center text-gray-400">
                                    <svg class="animate-spin w-6 h-6 text-brand-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <p class="text-xs font-medium text-gray-500">Memuat notifikasi...</p>
                                </div>

                                <div x-show="!loadingNotifs && filteredNotifications().length === 0" class="py-12 px-4 text-center text-gray-400">
                                    <div class="w-12 h-12 rounded-full bg-gray-50 text-gray-300 flex items-center justify-center mx-auto mb-2">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                        </svg>
                                    </div>
                                    <p class="text-xs font-semibold text-gray-600" x-text="notifTab === 'unread' ? 'Semua notifikasi sudah dibaca' : 'Tidak ada notifikasi'"></p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Pembaruan persetujuan event dan aktivitas EO akan muncul di sini.</p>
                                </div>

                                <template x-for="item in filteredNotifications()" :key="item.id">
                                    <div x-on:click="handleNotificationClick(item)"
                                         class="p-4 hover:bg-gray-50/80 transition cursor-pointer flex items-start gap-3 relative group"
                                         :class="{ 'bg-brand-50/15': !item.read }">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                                             :class="{
                                                 'bg-emerald-50 text-emerald-600': item.type === 'approved' || item.type === 'accepted',
                                                 'bg-rose-50 text-rose-600': item.type === 'rejected',
                                                 'bg-indigo-50 text-indigo-600': item.type !== 'approved' && item.type !== 'accepted' && item.type !== 'rejected'
                                             }">
                                            <template x-if="item.type === 'approved' || item.type === 'accepted'">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            </template>
                                            <template x-if="item.type === 'rejected'">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            </template>
                                            <template x-if="item.type !== 'approved' && item.type !== 'accepted' && item.type !== 'rejected'">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                            </template>
                                        </div>

                                        <div class="flex-1 min-w-0 pr-2">
                                            <h4 class="text-xs font-bold text-gray-900 leading-snug line-clamp-1" x-text="item.title"></h4>
                                            <p class="text-xs text-gray-500 mt-0.5 line-clamp-2 leading-relaxed" x-text="item.message"></p>
                                            <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 mt-1.5">
                                                <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span x-text="item.time"></span>
                                            </span>
                                        </div>

                                        <div x-show="!item.read" class="w-2 h-2 rounded-full bg-blue-600 shrink-0 mt-2" x-cloak></div>
                                    </div>
                                </template>
                            </div>

                            <div class="border-t border-gray-100 p-3 bg-gray-50/50 rounded-b-2xl text-center">
                                <a href="{{ route('eo.events.index') }}"
                                   x-on:click="notifOpen = false"
                                   class="text-xs font-semibold text-brand-600 hover:text-brand-800 transition inline-flex items-center gap-1">
                                    <span>Pantau di Event Saya</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Menu Profil Pengguna --}}
                    <div class="relative ml-1" x-on:click.outside="profileOpen = false">
                        <button
                            type="button"
                            x-on:click="profileOpen = !profileOpen"
                            class="flex items-center gap-2 text-sm text-gray-700 hover:text-gray-900 focus:outline-none p-1 rounded-xl hover:bg-gray-100 transition-colors"
                            :aria-expanded="profileOpen.toString()"
                            aria-haspopup="true"
                        >
                            <div class="relative w-8 h-8 rounded-full bg-brand-600 overflow-hidden shrink-0 flex items-center justify-center text-white text-xs font-bold tracking-wider shadow-sm">
                                @if ($eoAvatarUrl)
                                    <img src="{{ $eoAvatarUrl }}"
                                         alt="Foto {{ $eoDisplayName }}"
                                         class="w-full h-full object-cover"
                                         width="32"
                                         height="32"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                    <span class="hidden w-full h-full flex items-center justify-center">{{ $eoInitials }}</span>
                                @else
                                    <span>{{ $eoInitials }}</span>
                                @endif
                            </div>
                            <span class="hidden sm:block font-semibold text-xs text-gray-800 max-w-[140px] truncate">{{ $eoDisplayName }}</span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="profileOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div
                            x-show="profileOpen"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-48 max-w-[calc(100vw-2rem)] bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden z-50 p-1.5"
                            x-cloak
                        >
                            <form method="POST"
                                  action="{{ route('eo.logout') }}"
                                  data-confirm-tone="rose"
                                  data-confirm-title="Keluar dari Akun EO?"
                                  data-confirm-message="Apakah Anda yakin ingin mengakhiri sesi Event Organizer saat ini?"
                                  data-confirm-label="Ya, Keluar">
                                @csrf
                                <button type="submit"
                                        x-on:click="profileOpen = false"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors text-left group cursor-pointer">
                                    <svg class="w-4 h-4 text-rose-500 group-hover:text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Keluar</span>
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
            <main class="relative flex-1 w-full overflow-x-clip overscroll-none">
                <div class="pointer-events-none absolute top-0 inset-x-0 h-96 bg-gradient-to-b from-brand-50/40 via-indigo-50/15 to-transparent z-0" aria-hidden="true"></div>
                <div class="pointer-events-none absolute inset-0 opacity-40 z-0" style="background-image: radial-gradient(rgba(99, 102, 241, 0.08) 1px, transparent 1px); background-size: 24px 24px;" aria-hidden="true"></div>

                <div class="relative z-10 w-full max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </div>
            </main>

            <x-footer variant="eo" class="shrink-0 mt-auto" />

        </div>
    </div>

    {{-- Modal Konfirmasi & Notifikasi Aksi EO --}}
    <div id="eo-confirm-modal"
         x-data="eoConfirmModal()"
         x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="if (open && !isLoading) close()"
         class="fixed inset-0 z-[70] overflow-y-auto overscroll-y-contain"
         role="dialog"
         aria-modal="true"
         aria-labelledby="eo-confirm-modal-title"
         style="display: none;">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
             @click="if (!isLoading) close()"></div>

        <div class="fixed inset-0 flex items-center justify-center p-4 sm:p-6"
             @click.self="if (!isLoading) close()">
            <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl relative border border-gray-100 text-center my-auto max-h-[85vh] overflow-y-auto overscroll-y-contain flex flex-col space-y-3"
                 @click.stop>

                {{-- Ikon Status --}}
                <div class="w-10 h-10 rounded-xl mx-auto flex items-center justify-center shrink-0"
                     :class="{
                         'bg-rose-100 text-rose-600': tone === 'rose',
                         'bg-amber-100 text-amber-600': tone === 'amber',
                         'bg-emerald-100 text-emerald-600': tone === 'emerald',
                         'bg-slate-100 text-slate-700': tone === 'slate',
                         'bg-indigo-100 text-brand-600': tone === 'indigo'
                     }">
                    <template x-if="tone === 'rose'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </template>
                    <template x-if="tone === 'amber'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </template>
                    <template x-if="tone === 'emerald'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <template x-if="tone === 'slate'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2z"/>
                        </svg>
                    </template>
                    <template x-if="tone === 'indigo'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                </div>

                {{-- Judul & Deskripsi --}}
                <div>
                    <h3 id="eo-confirm-modal-title" class="text-base font-extrabold text-gray-900" x-text="title"></h3>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed" x-text="message"></p>
                </div>

                {{-- Kotak Peringatan Opsional --}}
                <template x-if="warning">
                    <div class="p-2.5 rounded-xl text-left text-xs leading-snug shadow-2xs border"
                         :class="tone === 'rose'
                            ? 'bg-rose-50/90 border-rose-200/80 text-rose-900'
                            : 'bg-amber-50/90 border-amber-200/80 text-amber-900'">
                        <p class="font-bold flex items-center gap-1.5 text-[11px] mb-0.5"
                           :class="tone === 'rose' ? 'text-rose-950' : 'text-amber-950'">
                            <svg class="w-3.5 h-3.5 shrink-0"
                                 :class="tone === 'rose' ? 'text-rose-600' : 'text-amber-600'"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Catatan Penting</span>
                        </p>
                        <p class="text-[11px] pl-5" x-text="warning"></p>
                    </div>
                </template>

                {{-- Tombol Aksi --}}
                <div class="pt-2 flex items-center justify-center gap-2.5 border-t border-gray-100">
                    <button type="button"
                            x-show="!isNotice"
                            @click="close()"
                            :disabled="isLoading"
                            x-text="cancelLabel"
                            class="px-4 py-2 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                        Batal
                    </button>

                    <button type="button"
                            @click="isNotice ? close() : submitConfirmed()"
                            :disabled="isLoading"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-bold text-white rounded-xl transition-all shadow-xs disabled:opacity-80 disabled:cursor-not-allowed cursor-pointer"
                            :class="{
                                'bg-rose-600 hover:bg-rose-700': tone === 'rose',
                                'bg-amber-500 hover:bg-amber-600': tone === 'amber',
                                'bg-emerald-600 hover:bg-emerald-700': tone === 'emerald',
                                'bg-slate-800 hover:bg-slate-900': tone === 'slate',
                                'bg-brand-600 hover:bg-brand-700': tone === 'indigo'
                            }">
                        <svg x-show="isLoading" class="animate-spin -ml-0.5 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" x-cloak>
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="isNotice ? 'Mengerti' : confirmLabel"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function eoConfirmModal() {
            return {
                open: false,
                isNotice: false,
                isLoading: false,
                tone: 'indigo',
                title: '',
                message: '',
                warning: '',
                confirmLabel: 'Ya, Lanjutkan',
                cancelLabel: 'Batal',
                pendingForm: null,
                onConfirm: null,

                init() {
                    window.openEoConfirmModal = (target) => {
                        this.isNotice = false;
                        this.isLoading = false;

                        if (target && target.tagName === 'FORM') {
                            this.pendingForm = target;
                            this.onConfirm = null;
                            this.tone = target.dataset.confirmTone || 'indigo';
                            this.title = target.dataset.confirmTitle || 'Konfirmasi Tindakan';
                            this.message = target.dataset.confirmMessage || '';
                            this.warning = target.dataset.confirmWarning || '';
                            this.confirmLabel = target.dataset.confirmLabel || 'Ya, Lanjutkan';
                            this.cancelLabel = target.dataset.confirmCancelLabel || 'Batal';
                        } else {
                            const opts = target || {};
                            this.pendingForm = null;
                            this.onConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                            this.tone = opts.tone || 'indigo';
                            this.title = opts.title || 'Konfirmasi Tindakan';
                            this.message = opts.message || '';
                            this.warning = opts.warning || '';
                            this.confirmLabel = opts.confirmLabel || 'Ya, Lanjutkan';
                            this.cancelLabel = opts.cancelLabel || 'Batal';
                        }
                        this.open = true;
                    };

                    window.showEoNoticeModal = ({ title = 'Informasi', message = '', tone = 'amber', warning = '' } = {}) => {
                        this.pendingForm = null;
                        this.onConfirm = null;
                        this.isNotice = true;
                        this.isLoading = false;
                        this.tone = tone;
                        this.title = title;
                        this.message = message;
                        this.warning = warning;
                        this.open = true;
                    };
                },

                close() {
                    this.open = false;
                    this.pendingForm = null;
                    this.onConfirm = null;
                    this.isLoading = false;
                },

                submitConfirmed() {
                    if (this.onConfirm) {
                        const callback = this.onConfirm;
                        this.close();
                        callback();
                        return;
                    }
                    if (!this.pendingForm) return;
                    const form = this.pendingForm;
                    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                        this.close();
                        form.reportValidity();
                        return;
                    }
                    this.isLoading = true;
                    form.dataset.confirmed = '1';

                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                },
            };
        }
    </script>

    {{-- Cegah double-submit pada seluruh form EO dan alihkan konfirmasi form ke modal kustom (tanpa alert/confirm bawaan browser). --}}
    <script>
        (function () {
            document.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;

                var form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                if (form.dataset.confirmTitle && form.dataset.confirmed !== '1') {
                    e.preventDefault();
                    if (typeof window.openEoConfirmModal === 'function') {
                        window.openEoConfirmModal(form);
                    }
                    return;
                }

                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }

                form.dataset.submitting = '1';
                var btn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (btn) btn.disabled = true;
            });

            // Pulihkan tombol jika halaman dikembalikan dari bfcache (tombol back/forward)
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                    return;
                }
                document.querySelectorAll('form[data-submitting="1"], form[data-confirmed="1"]').forEach(function (form) {
                    form.dataset.submitting = '0';
                    form.dataset.confirmed = '0';
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                        btn.disabled = false;
                    });
                });
            });
        })();
    </script>

    <script>
        (() => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            window.initEoReveals = function () {
                const revealItems = Array.from(document.querySelectorAll('.crew-reveal'));
                const showElement = (el, fallbackDelay = 0) => {
                    if (!el || el.classList.contains('is-visible')) return;
                    const explicitDelay = el.dataset.revealDelay;
                    const delay = explicitDelay !== undefined ? Number(explicitDelay) : fallbackDelay;
                    if (delay > 0) {
                        el.style.transitionDelay = `${delay}ms`;
                    }
                    el.classList.add('is-visible');
                };

                if ('IntersectionObserver' in window && !prefersReduced && revealItems.length > 0) {
                    const observer = new IntersectionObserver((entries, obs) => {
                        entries.forEach((entry) => {
                            if (!entry.isIntersecting) return;
                            showElement(entry.target);
                            obs.unobserve(entry.target);
                        });
                    }, { threshold: 0.01, rootMargin: '0px 0px 60px 0px' });

                    revealItems.forEach((el) => {
                        if (!el.classList.contains('is-visible')) {
                            observer.observe(el);
                        }
                    });

                    requestAnimationFrame(() => {
                        const vh = window.innerHeight || 900;
                        let cascadeIndex = 0;
                        revealItems.forEach((el) => {
                            if (el.classList.contains('is-visible')) return;
                            const rect = el.getBoundingClientRect();
                            if (rect.top < vh + 40 && rect.bottom > 0) {
                                const staggerDelay = Math.min(cascadeIndex * 80, 320);
                                cascadeIndex++;
                                showElement(el, staggerDelay);
                                observer.unobserve(el);
                            }
                        });
                    });

                    // Pastikan elemen tidak tertahan invisible bila event observer belum terpicu di perangkat mobile
                    setTimeout(() => {
                        revealItems.forEach((el) => {
                            if (!el.classList.contains('is-visible')) {
                                const rect = el.getBoundingClientRect();
                                if (rect.top < (window.innerHeight || 900) + 120) {
                                    showElement(el);
                                    observer.unobserve(el);
                                }
                            }
                        });
                    }, 850);
                } else {
                    revealItems.forEach((el) => showElement(el));
                }
            };

            window.initEoReveals();

            const measureCanvas = document.createElement('canvas');
            const measureCtx = measureCanvas.getContext('2d');
            const fitResponsivePlaceholder = (input) => {
                if (!input || !measureCtx) return;
                let candidates;
                try {
                    candidates = JSON.parse(input.dataset.responsivePlaceholders || '[]');
                } catch {
                    return;
                }
                if (!Array.isArray(candidates) || candidates.length === 0) return;
                const style = getComputedStyle(input);
                const paddingLeft = parseFloat(style.paddingLeft) || 0;
                const paddingRight = parseFloat(style.paddingRight) || 0;
                const availableWidth = input.clientWidth - paddingLeft - paddingRight - 8;
                if (availableWidth <= 0) return;

                measureCtx.font = `${style.fontStyle} ${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;

                let chosen = candidates[candidates.length - 1];
                for (const text of candidates) {
                    if (measureCtx.measureText(text).width <= availableWidth) {
                        chosen = text;
                        break;
                    }
                }
                input.placeholder = chosen;
            };

            window.initEoResponsivePlaceholders = function () {
                document.querySelectorAll('[data-responsive-placeholders]').forEach((input) => {
                    fitResponsivePlaceholder(input);
                    if ('ResizeObserver' in window && !input.dataset.roPlaceholderBound) {
                        input.dataset.roPlaceholderBound = '1';
                        new ResizeObserver(() => fitResponsivePlaceholder(input)).observe(input);
                    }
                });
            };

            window.initEoResponsivePlaceholders();
            window.addEventListener('resize', window.initEoResponsivePlaceholders);
            if (document.fonts?.ready) {
                document.fonts.ready.then(window.initEoResponsivePlaceholders);
            }
        })();
    </script>

    <x-admin-lightbox />

    @stack('scripts')
</body>
</html>
