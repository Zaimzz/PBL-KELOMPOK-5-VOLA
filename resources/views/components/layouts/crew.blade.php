@props([
    'title' => null,
    'description' => 'Dashboard crew VOLA untuk menemukan event, mengelola lamaran, mengikuti kegiatan, dan melengkapi profil.',
    'activeMenu' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="overscroll-none overflow-x-clip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title ?? 'Beranda Crew' }} | VOLA</title>
    <x-vola-favicon />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <script>
        try { sessionStorage.setItem('vola_tab_guard', 'crew'); } catch (_) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $authUser = auth('crew')->user() ?? auth()->user();
    $profile = $authUser?->volunteerProfile;
    $displayName = $authUser?->name ?? 'Crew';
    
    $displayCity = $profile?->city ?? 'Indonesia';

    $appCounts = $profile ? \Illuminate\Support\Facades\Cache::remember("crew_nav_counts_{$profile->id}", 60, function () use ($profile) {
        $counts = \App\Models\Application::where('volunteer_profile_id', $profile->id)
            ->selectRaw("count(*) as total, count(case when status = 'accepted' then 1 end) as accepted")
            ->first();
        return [
            'total' => (int) ($counts->total ?? 0),
            'accepted' => (int) ($counts->accepted ?? 0),
        ];
    }) : ['total' => 0, 'accepted' => 0];

    $totalApplications = $appCounts['total'];
    $acceptedCount = $appCounts['accepted'];

    $unreadNotifs = \Illuminate\Support\Facades\Cache::remember(
        'crew_unread_notifs_'.($authUser?->id ?? 0),
        60,
        fn () => $authUser ? (int) $authUser->unreadNotifications()->count() : 0
    );

    $displayAvatar = $authUser?->avatar_url;

    $words = array_values(array_filter(explode(' ', trim($displayName))));
    $initials = count($words) >= 2 
        ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
        : strtoupper(substr($displayName, 0, 2));

    $crewAllowedMenus = ['dashboard', 'search', 'news-interested', 'applications', 'my-events', 'history', 'profile', 'settings'];
    $crewExplicitMenu = strtolower(trim((string) request()->query('menu', '')));
    $crewFromQuery = strtolower(trim((string) request()->query('from', '')));
    $previousCrewPath = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

    $previousCrewMenu = match (true) {
        $previousCrewPath === 'dashboard' => 'dashboard',
        str_starts_with($previousCrewPath, 'search') => 'search',
        str_starts_with($previousCrewPath, 'berita-tertarik') => 'news-interested',
        str_starts_with($previousCrewPath, 'lamaran-saya') => 'applications',
        str_starts_with($previousCrewPath, 'event-saya') => 'my-events',
        str_starts_with($previousCrewPath, 'riwayat') => 'history',
        str_starts_with($previousCrewPath, 'profile') => 'profile',
        str_starts_with($previousCrewPath, 'settings') => 'settings',
        default => null,
    };

    $crewIsInnerPage = request()->routeIs('events.detail', 'crew.profile.edit');

    $resolvedActiveMenu = match (true) {
        in_array($activeMenu, $crewAllowedMenus, true) => $activeMenu,
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('search.*') => 'search',
        request()->routeIs('crew.news.*') => 'news-interested',
        request()->routeIs('applications.*') => 'applications',
        request()->routeIs('my-events.*') => 'my-events',
        request()->routeIs('history.*') => 'history',
        request()->routeIs('crew.profile.show') => 'profile',
        request()->routeIs('settings.*') => 'settings',
        $crewIsInnerPage && in_array($crewExplicitMenu, $crewAllowedMenus, true) => $crewExplicitMenu,
        $crewIsInnerPage && in_array($crewFromQuery, $crewAllowedMenus, true) => $crewFromQuery,
        $crewIsInnerPage && $previousCrewMenu !== null => $previousCrewMenu,
        request()->routeIs('crew.profile.*', 'profile.*') => 'profile',
        default => 'search',
    };

    $crewNavSections = [
        'Menu Utama' => [
            [
                'key' => 'dashboard',
                'label' => 'Beranda',
                'route' => 'dashboard',
                'active' => request()->routeIs('dashboard') || $resolvedActiveMenu === 'dashboard',
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            [
                'key' => 'search',
                'label' => 'Cari Event',
                'route' => 'search.index',
                'active' => request()->routeIs('search.*') || (request()->routeIs('events.detail') && ($resolvedActiveMenu === 'search' || $resolvedActiveMenu === null)),
                'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
            ],
            [
                'key' => 'news-interested',
                'label' => 'Berita Tertarik',
                'route' => 'crew.news.interested',
                'active' => request()->routeIs('crew.news.*') || $resolvedActiveMenu === 'news-interested',
                'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
            ],
        ],
        'Aktivitas Saya' => [
            [
                'key' => 'applications',
                'label' => 'Lamaran Saya',
                'route' => 'applications.index',
                'active' => request()->routeIs('applications.*') || $resolvedActiveMenu === 'applications',
                'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                'badge' => $totalApplications,
                'badge_class' => 'bg-amber-100 text-amber-700',
                'badge_title' => 'lamaran diajukan',
            ],
            [
                'key' => 'my-events',
                'label' => 'Event Saya',
                'route' => 'my-events.index',
                'active' => request()->routeIs('my-events.*') || $resolvedActiveMenu === 'my-events',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'badge' => $acceptedCount,
                'badge_class' => 'bg-emerald-100 text-emerald-700',
                'badge_title' => 'event diterima',
            ],
            [
                'key' => 'history',
                'label' => 'Riwayat',
                'route' => 'history.index',
                'active' => request()->routeIs('history.*') || $resolvedActiveMenu === 'history',
                'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
        ],
        'Akun' => [
            [
                'key' => 'profile',
                'label' => 'Profil Saya',
                'route' => 'crew.profile.show',
                'active' => request()->routeIs('crew.profile.*') || request()->routeIs('profile.*') || $resolvedActiveMenu === 'profile',
                'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'route' => 'settings.index',
                'active' => request()->routeIs('settings.*') || $resolvedActiveMenu === 'settings',
                'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
            ],
        ],
    ];
@endphp
<script>
    function crewNavbar(initialUnread = 0) {
        return {
            sidebarOpen: false,

            searchQuery: @js((string) request('q', '')),
            searchResults: [],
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

            profileOpen: false,

            handleSearchInput() {
                clearTimeout(this.searchTimer);
                if (this.searchAbortController) {
                    this.searchAbortController.abort();
                    this.searchAbortController = null;
                }

                const query = this.searchQuery.trim();
                if (query.length < 2) {
                    this.searchResults = [];
                    this.totalResults = 0;
                    this.searchOpen = false;
                    this.isSearching = false;
                    return;
                }

                this.isSearching = true;
                this.searchOpen = true;

                this.searchTimer = setTimeout(() => {
                    const currentQuery = this.searchQuery.trim();
                    if (currentQuery.length < 2) {
                        this.isSearching = false;
                        return;
                    }

                    this.searchAbortController = new AbortController();

                    fetch(`{{ route('crew.api.global-search') }}?q=${encodeURIComponent(currentQuery)}`, {
                        signal: this.searchAbortController.signal,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (currentQuery !== this.searchQuery.trim()) {
                            return;
                        }
                        if (data && data.success) {
                            this.searchResults = data.categories || [];
                            this.totalResults = data.total_results || 0;
                        }
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') {
                            console.error('Crew global search error:', err);
                        }
                    })
                    .finally(() => {
                        if (currentQuery === this.searchQuery.trim()) {
                            this.isSearching = false;
                        }
                    });
                }, 300);
            },

            clearSearch() {
                if (this.searchAbortController) {
                    this.searchAbortController.abort();
                    this.searchAbortController = null;
                }
                clearTimeout(this.searchTimer);
                this.searchQuery = '';
                this.searchResults = [];
                this.totalResults = 0;
                this.searchOpen = false;
                this.isSearching = false;
            },

            toggleNotifDropdown() {
                this.notifOpen = !this.notifOpen;
                if (this.notifOpen && !this.loadedNotifs) {
                    this.fetchNotifications();
                }
            },

            fetchNotifications() {
                this.loadingNotifs = true;
                fetch('{{ route('api.notifications.index') }}', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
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
                .catch(err => console.error('Fetch Crew notifications error:', err))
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

                    fetch(`/api/notifications/${item.id}/read`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token || '',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .finally(() => {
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

                fetch('{{ route('api.notifications.read-all') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || '',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).catch(err => console.error('Mark all read error:', err));
            }
        };
    }
</script>
<body class="antialiased bg-gray-50 text-gray-900 font-sans overscroll-none overflow-x-clip" x-data="crewNavbar({{ $unreadNotifs }})" :class="{ 'overflow-hidden': sidebarOpen }">

<div class="min-h-screen flex overscroll-none">

    <!-- Sidebar Navigasi Utama -->
    <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-100 transform transition-transform duration-300 ease-in-out lg:translate-x-0 flex flex-col overscroll-none"
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="h-16 flex items-center justify-between px-6 border-b border-gray-100 shrink-0">
            <a href="{{ route('home') }}" class="flex items-center gap-2 group">
                <x-vola-logo class="transition-transform duration-200 group-hover:scale-[1.03]" />
                <span class="text-xs text-indigo-700 font-semibold bg-indigo-50 px-2.5 py-0.5 rounded-full whitespace-nowrap">Crew</span>
            </a>
        </div>

        <nav class="flex-1 overflow-y-auto overscroll-y-contain px-3.5 py-4 flex flex-col gap-4">
            @foreach ($crewNavSections as $sectionLabel => $items)
                <div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-2.5 mb-1.5">{{ $sectionLabel }}</p>
                    <div class="flex flex-col gap-1">
                        @foreach ($items as $item)
                            @php
                                $isActive = $item['active'];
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
                                    <span class="{{ $item['badge_class'] }} text-xs font-bold px-2 py-0.5 rounded-full shrink-0" title="{{ $badgeCount }} {{ $item['badge_title'] }}">
                                        {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <!-- Kartu Status Crew -->
        <a href="{{ route('crew.profile.show') }}"
           class="block p-3.5 m-3 rounded-2xl bg-gradient-to-br from-indigo-50/90 via-white to-amber-50/70 border border-indigo-100/80 hover:border-indigo-200 transition-colors shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="relative w-8 h-8 rounded-full bg-brand-600 overflow-hidden text-white flex items-center justify-center text-xs font-bold tracking-wider shrink-0 shadow-xs">
                    @if($displayAvatar)
                        <img src="{{ $displayAvatar }}"
                             alt="{{ $displayName }}"
                             class="w-full h-full object-cover"
                             onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                        <span class="hidden w-full h-full flex items-center justify-center">{{ $initials }}</span>
                    @else
                        {{ $initials }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-900 truncate">{{ $displayName }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ $displayCity }}</p>
                </div>
                <span class="relative flex h-2 w-2 shrink-0" title="Akun Aktif">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
            </div>
        </a>
    </aside>

    <!-- Overlay Sidebar Mobile -->
    <div x-show="sidebarOpen"
         x-transition.opacity.duration.200ms
         x-on:click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden"
         x-cloak></div>

    <!-- Kontainer Konten Utama -->
    <div class="min-w-0 flex-1 lg:ml-64 min-h-screen flex flex-col justify-between overscroll-none">

        <!-- Topbar -->
        <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between gap-3 sm:gap-4 px-4 sm:px-6 sticky top-0 z-30 shrink-0">

            <div class="flex items-center gap-2 sm:gap-2.5 flex-1 min-w-0 max-w-xl">
                <button type="button"
                        x-on:click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden text-gray-500 hover:text-gray-700 p-1.5 rounded-lg hover:bg-gray-100 shrink-0"
                        aria-label="Buka menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Bilah Pencarian Global -->
                <div class="relative flex-1 min-w-0 max-w-lg">
                    <form action="{{ route('search.index') }}" method="GET" class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 sm:pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                            </svg>
                        </div>
                        <input
                            type="text"
                            name="q"
                            aria-label="Cari event, posisi volunteer, lamaran, kota, atau menu Crew"
                            x-ref="crewSearchInput"
                            x-model="searchQuery"
                            x-on:input="handleSearchInput()"
                            x-on:focus="if (searchQuery.trim().length >= 2) searchOpen = true"
                            x-on:keydown.escape="searchOpen = false"
                            placeholder="Cari event"
                            data-responsive-placeholders='["Cari event, posisi volunteer, lamaran, kota, atau menu Crew", "Cari event, posisi, lamaran, atau menu Crew", "Cari event, lamaran, atau menu", "Cari event atau menu", "Cari event"]'
                            class="w-full pl-9 pr-8 sm:pl-10 sm:pr-9 py-2 text-xs sm:text-sm bg-gray-50 hover:bg-gray-100/70 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 focus:bg-white transition-all text-gray-800 placeholder:text-gray-400"
                        >

                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <svg x-show="isSearching" class="animate-spin w-4 h-4 text-brand-600" fill="none" viewBox="0 0 24 24" x-cloak>
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <button x-show="!isSearching && searchQuery.length > 0"
                                    x-on:click="clearSearch()"
                                    type="button"
                                    aria-label="Bersihkan pencarian"
                                    class="text-gray-400 hover:text-gray-600"
                                    x-cloak>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </form>

                    <!-- Dropdown Hasil Pencarian Global -->
                    <div x-show="searchOpen"
                         x-on:click.away="searchOpen = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="fixed inset-x-4 top-[4.5rem] max-h-[calc(100dvh-5.5rem)] sm:absolute sm:inset-x-auto sm:top-auto sm:left-0 sm:mt-2 sm:w-[480px] sm:max-h-[460px] bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-50 flex flex-col"
                         x-cloak>

                        <div class="px-4 py-2.5 bg-gray-50/80 border-b border-gray-100 flex items-center justify-between text-xs text-gray-500 font-medium">
                            <span x-text="searchQuery ? 'Hasil untuk &quot;' + searchQuery + '&quot;' : 'Pencarian Global Crew'"></span>
                            <span x-show="totalResults > 0" class="font-semibold text-brand-600" x-text="totalResults + ' item ditemukan'"></span>
                        </div>

                        <div x-show="isSearching" class="py-8 text-center text-gray-400">
                            <svg class="animate-spin w-6 h-6 text-brand-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <p class="text-xs font-medium text-gray-500">Mencari di seluruh portal Crew...</p>
                        </div>

                        <div x-show="!isSearching && totalResults === 0" class="py-8 px-4 text-center text-gray-400">
                            <svg class="w-8 h-8 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0" />
                            </svg>
                            <p class="text-xs font-medium text-gray-600">Tidak ada hasil ditemukan untuk "<span class="font-bold text-gray-800" x-text="searchQuery"></span>"</p>
                            <p class="text-[11px] text-gray-400 mt-1">Coba kata kunci judul event, kota, posisi volunteer, atau tekan Enter untuk filter lengkap.</p>
                        </div>

                        <div x-show="!isSearching && totalResults > 0" class="overflow-y-auto max-h-[380px] p-2 divide-y divide-gray-50 overscroll-y-contain">
                            <template x-for="category in searchResults" :key="category.name">
                                <div class="py-2 first:pt-0 last:pb-0">
                                    <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center justify-between">
                                        <span x-text="category.name"></span>
                                        <span class="text-[10px] text-gray-400" x-text="category.items.length + ' hasil'"></span>
                                    </div>
                                    <div class="mt-1 space-y-0.5">
                                        <template x-for="item in category.items" :key="item.id">
                                            <a :href="item.url" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-gray-50/80 transition group">
                                                <div class="min-w-0 flex-1 pr-3">
                                                    <p class="text-xs font-bold text-gray-900 group-hover:text-brand-600 truncate" x-text="item.title"></p>
                                                    <p class="text-[11px] text-gray-500 truncate mt-0.5" x-text="item.subtitle"></p>
                                                </div>
                                                <span :class="item.badge_color" class="text-[10px] font-bold px-2 py-0.5 rounded-full border shrink-0" x-text="item.badge"></span>
                                            </a>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                            <span>Tekan <kbd class="px-1.5 py-0.5 bg-white border border-gray-200 rounded text-[10px] font-mono">ESC</kbd> untuk menutup</span>
                            <a :href="'{{ route('search.index') }}?q=' + encodeURIComponent(searchQuery)" class="font-semibold text-brand-600 hover:text-brand-700 transition">
                                Buka di Cari Event &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <!-- Dropdown Notifikasi -->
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

                    <!-- Notification Dropdown Panel -->
                    <div x-show="notifOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="fixed inset-x-4 top-[4.5rem] max-h-[calc(100dvh-5.5rem)] sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-50 flex flex-col"
                         x-cloak>

                        <!-- Dropdown Header -->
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

                        <!-- Tabs: Semua & Belum Dibaca -->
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

                        <!-- Notifications List -->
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-gray-600" x-text="notifTab === 'unread' ? 'Semua notifikasi sudah dibaca' : 'Tidak ada notifikasi'"></p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Pembaruan status lamaran dan jadwal akan muncul di sini.</p>
                            </div>

                            <template x-for="item in filteredNotifications()" :key="item.id">
                                <div x-on:click="handleNotificationClick(item)"
                                     class="p-4 hover:bg-gray-50/80 transition cursor-pointer flex items-start gap-3 relative group"
                                     :class="{ 'bg-brand-50/15': !item.read }">

                                    <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                                         :class="{
                                             'bg-emerald-50 text-emerald-600': item.type === 'accepted',
                                             'bg-indigo-50 text-indigo-600': item.type === 'briefing',
                                             'bg-sky-50 text-sky-600': item.type === 'review',
                                             'bg-amber-50 text-amber-600': item.type === 'reminder',
                                             'bg-gray-100 text-gray-600': !['accepted', 'briefing', 'review', 'reminder'].includes(item.type)
                                         }">
                                        <template x-if="item.type === 'accepted'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        </template>
                                        <template x-if="item.type === 'briefing'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                        </template>
                                        <template x-if="item.type === 'review'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        </template>
                                        <template x-if="item.type === 'reminder'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        </template>
                                        <template x-if="!['accepted', 'briefing', 'review', 'reminder'].includes(item.type)">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                        </template>
                                    </div>

                                    <div class="flex-1 min-w-0 pr-2">
                                        <h4 class="text-xs font-bold text-gray-900 leading-snug line-clamp-1" x-text="item.title"></h4>
                                        <p class="text-xs text-gray-500 mt-0.5 line-clamp-2 leading-relaxed" x-text="item.message"></p>
                                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 mt-1.5">
                                            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span x-text="item.time"></span>
                                        </span>
                                    </div>

                                    <div x-show="!item.read" class="w-2 h-2 rounded-full bg-blue-600 shrink-0 mt-2" x-cloak></div>
                                </div>
                            </template>
                        </div>

                        <!-- Dropdown Footer -->
                        <div class="border-t border-gray-100 p-3 bg-gray-50/50 rounded-b-2xl text-center">
                            <a href="{{ route('applications.index') }}"
                               x-on:click="notifOpen = false"
                               class="text-xs font-semibold text-brand-600 hover:text-brand-800 transition inline-flex items-center gap-1">
                                <span>Pantau di Lamaran Saya</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Profile Dropdown -->
                <div class="relative ml-1" x-on:click.away="profileOpen = false">
                    <button type="button" x-on:click="profileOpen = !profileOpen" class="flex items-center gap-2 text-sm text-gray-700 hover:text-gray-900 focus:outline-none p-1 rounded-xl hover:bg-gray-100 transition-colors">
                        <div class="relative w-8 h-8 rounded-full bg-brand-600 overflow-hidden shrink-0 flex items-center justify-center text-white text-xs font-bold tracking-wider shadow-sm">
                            @if($displayAvatar)
                                <img src="{{ $displayAvatar }}"
                                     alt="{{ $displayName }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                <span class="hidden w-full h-full flex items-center justify-center">{{ $initials }}</span>
                            @else
                                {{ $initials }}
                            @endif
                        </div>
                        <span class="hidden sm:block font-semibold text-xs text-gray-800 max-w-[140px] truncate">{{ $displayName }}</span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="profileOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="profileOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-48 max-w-[calc(100vw-2rem)] bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden z-50 p-1.5">
                        <form method="POST"
                              action="{{ route('logout') }}"
                              data-confirm-tone="rose"
                              data-confirm-title="Keluar dari Akun Crew?"
                              data-confirm-message="Apakah Anda yakin ingin mengakhiri sesi akun Crew saat ini?"
                              data-confirm-label="Ya, Keluar">
                            @csrf
                            <button type="submit"
                                    x-on:click="profileOpen = false"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors text-left group cursor-pointer">
                                <svg class="w-4 h-4 text-rose-500 group-hover:text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="crew-main-content" class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8 relative overflow-x-clip w-full overscroll-none">
            <!-- Latar Belakang Dekoratif -->
            <div class="pointer-events-none absolute top-0 inset-x-0 h-96 bg-gradient-to-b from-brand-50/40 via-indigo-50/15 to-transparent z-0" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 opacity-40 z-0" style="background-image: radial-gradient(rgba(99, 102, 241, 0.08) 1px, transparent 1px); background-size: 24px 24px;" aria-hidden="true"></div>
            <div id="crew-slot-container" class="relative z-10 min-w-0 w-full opacity-100">
                {{ $slot }}
            </div>
        </main>

        <x-footer variant="crew" class="shrink-0 mt-auto" />
    </div>
</div>

<!-- Modal Konfirmasi & Notifikasi Aksi Crew -->
<div id="crew-confirm-modal"
     x-data="crewConfirmModal()"
     x-show="open"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @keydown.escape.window="if (open && !isLoading) close()"
     class="fixed inset-0 z-[80] overflow-y-auto overscroll-y-contain"
     role="dialog"
     aria-modal="true"
     aria-labelledby="crew-confirm-modal-title"
     style="display: none; z-index: 80;">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
         @click="if (!isLoading) close()"></div>

    <div class="fixed inset-0 lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer"
         @click.self="if (!isLoading) close()">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl relative border border-gray-100 text-center my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto overscroll-y-contain flex flex-col space-y-3 cursor-default"
             @click.stop>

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

            <div>
                <h3 id="crew-confirm-modal-title" class="text-base font-extrabold text-gray-900" x-text="title"></h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed" x-text="message"></p>
            </div>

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

            <div class="pt-2 flex items-center justify-center gap-2.5 border-t border-gray-100">
                <button type="button"
                        x-show="!isNotice"
                        @click="close()"
                        :disabled="isLoading"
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
function crewConfirmModal() {
    return {
        open: false,
        isNotice: false,
        isLoading: false,
        tone: 'indigo',
        title: '',
        message: '',
        warning: '',
        confirmLabel: 'Ya, Lanjutkan',
        pendingForm: null,
        onConfirm: null,

        init() {
            window.crewConfirmModalOpen = false;

            window.openCrewConfirmModal = (target) => {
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
                } else {
                    const opts = target || {};
                    this.pendingForm = null;
                    this.onConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                    this.tone = opts.tone || 'indigo';
                    this.title = opts.title || 'Konfirmasi Tindakan';
                    this.message = opts.message || '';
                    this.warning = opts.warning || '';
                    this.confirmLabel = opts.confirmLabel || 'Ya, Lanjutkan';
                }
                this.open = true;
                window.crewConfirmModalOpen = true;
            };

            window.showCrewNoticeModal = ({ title = 'Informasi', message = '', tone = 'amber', warning = '' } = {}) => {
                this.pendingForm = null;
                this.onConfirm = null;
                this.isNotice = true;
                this.isLoading = false;
                this.tone = tone;
                this.title = title;
                this.message = message;
                this.warning = warning;
                this.open = true;
                window.crewConfirmModalOpen = true;
            };
        },

        close() {
            this.open = false;
            window.crewConfirmModalOpen = false;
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

// Alihkan konfirmasi form Crew ke modal konfirmasi dan cegah double-submit.
(function () {
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;

        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;

        if (form.dataset.confirmTitle && form.dataset.confirmed !== '1') {
            e.preventDefault();
            if (typeof window.openCrewConfirmModal === 'function') {
                window.openCrewConfirmModal(form);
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
})();

(() => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    window.initCrewReveals = function () {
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
                    if (rect.top < vh + 40 && rect.bottom > -20) {
                        const staggerDelay = Math.min(cascadeIndex * 80, 320);
                        cascadeIndex++;
                        showElement(el, staggerDelay);
                        observer.unobserve(el);
                    }
                });
            });

            setTimeout(() => {
                revealItems.forEach((el) => {
                    if (!el.classList.contains('is-visible')) {
                        showElement(el);
                        observer.unobserve(el);
                    }
                });
            }, 850);
        } else {
            revealItems.forEach((el) => showElement(el));
        }
    };

    window.initCrewReveals();

    // Pilih teks placeholder terpanjang yang muat di lebar input tanpa terpotong.
    const measureCanvas = document.createElement('canvas');
    const measureCtx = measureCanvas.getContext('2d');

    const fitResponsivePlaceholder = (input) => {
        if (!input || !input.dataset.responsivePlaceholders) return;

        let candidates;
        try {
            candidates = JSON.parse(input.dataset.responsivePlaceholders);
        } catch {
            return;
        }
        if (!Array.isArray(candidates) || candidates.length === 0) return;

        const style = window.getComputedStyle(input);
        const paddingLeft = parseFloat(style.paddingLeft) || 0;
        const paddingRight = parseFloat(style.paddingRight) || 0;
        const availableWidth = input.clientWidth - paddingLeft - paddingRight - 6;

        if (availableWidth <= 0 || !measureCtx) {
            input.placeholder = candidates[candidates.length - 1];
            return;
        }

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

    window.initCrewResponsivePlaceholders = function () {
        document.querySelectorAll('[data-responsive-placeholders]').forEach((input) => {
            fitResponsivePlaceholder(input);
            if ('ResizeObserver' in window && !input.dataset.roPlaceholderBound) {
                input.dataset.roPlaceholderBound = '1';
                new ResizeObserver(() => fitResponsivePlaceholder(input)).observe(input);
            }
        });
    };

    window.initCrewResponsivePlaceholders();
    window.addEventListener('resize', window.initCrewResponsivePlaceholders);
    if (document.fonts?.ready) {
        document.fonts.ready.then(window.initCrewResponsivePlaceholders);
    }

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
<x-admin-lightbox />
</body>
</html>
