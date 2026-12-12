<!DOCTYPE html>
<html lang="id" class="lp-html overscroll-none">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jelajahi seluruh lowongan Crew event aktif yang sedang membuka rekrutmen di VOLA.">
    <title>Katalog Event Terbuka — VOLA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lp-page overscroll-none font-sans bg-slate-50/70 text-slate-900 antialiased min-h-screen flex flex-col"
      x-data="{ mobileMenuOpen: false, scrolled: false }"
      @scroll.window="scrolled = window.scrollY > 12"
      @keydown.escape.window="mobileMenuOpen = false">

@php
    $activeUser = auth('crew')->user() ?? auth('eo')->user() ?? auth('admin')->user();
    $dashboardUrl = $activeUser
        ? match ($activeUser->role) {
            \App\Enums\UserRole::Admin => route('admin.dashboard'),
            \App\Enums\UserRole::Eo => route('eo.dashboard'),
            default => route('dashboard'),
        }
        : route('login');

    $catOptions = [['value' => 'all', 'label' => 'Semua Kategori']];
    foreach ($eventCategories as $category) {
        $catOptions[] = [
            'value' => $category->slug,
            'label' => $category->name,
        ];
    }

    $sortOptions = [
        'terbaru' => 'Terbaru',
        'deadline' => 'Deadline Terdekat',
        'terdekat' => 'Jadwal Terdekat',
    ];

    $selectedCategory = $categorySlug !== '' ? $categorySlug : 'all';
    $hasActiveFilter = $search !== '' || $categorySlug !== '' || $sort !== 'terbaru';
@endphp

<!-- Scroll Progress Bar (seragam dengan Landing Page) -->
<div id="lp-scroll-progress" class="lp-scroll-progress" aria-hidden="true"></div>

<!-- Top Subtle Progress Bar untuk AJAX Search/Filter (seragam dengan Admin) -->
<div id="public-top-progress"
     class="fixed top-0 left-0 h-[3px] w-0 opacity-0 bg-gradient-to-r from-brand-600 via-indigo-500 to-sky-400 z-[110] pointer-events-none"
     aria-hidden="true"></div>

<!-- Subtle Backdrop untuk Dropdown Mobile Navbar -->
<div x-show="mobileMenuOpen"
     x-transition.opacity.duration.150ms
     @click="mobileMenuOpen = false"
     class="fixed inset-0 top-16 z-30 bg-slate-900/20 backdrop-blur-[1px] md:hidden"
     x-cloak>
</div>

<!-- Header + Modern Dropdown Mobile Menu (Bukan Sidebar) -->
<header class="sticky top-0 z-40 w-full transition-all duration-300"
        :class="scrolled || mobileMenuOpen ? 'bg-white/95 backdrop-blur-lg shadow-[0_6px_28px_rgba(15,23,42,0.06)] border-b border-slate-200/70' : 'bg-white/85 backdrop-blur-md border-b border-slate-200/60'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-[74px] flex items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="inline-flex items-center shrink-0" aria-label="VOLA Beranda">
            <x-vola-logo />
        </a>

        <nav class="hidden md:flex items-center md:gap-5 lg:gap-8" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Beranda</a>
            <a href="{{ route('events.public.index') }}" class="lp-nav-link is-active text-sm font-semibold text-brand-600 whitespace-nowrap" aria-current="page">Cari Event</a>
            <a href="{{ route('home') }}#wawasan" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Wawasan</a>
            <a href="{{ route('home') }}#tentang" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Tentang</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @if ($activeUser)
                <a href="{{ $dashboardUrl }}" class="lp-btn-shimmer inline-flex items-center justify-center px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
                    Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center px-3 sm:px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:border-brand-500 hover:text-brand-600 transition-colors">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
                    Daftar
                </a>
            @endif

            <button type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="md:hidden p-2 -mr-1 rounded-xl text-slate-600 hover:text-brand-600 hover:bg-indigo-50/80 transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                    :aria-label="mobileMenuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                    :aria-expanded="mobileMenuOpen.toString()">
                <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Dropdown Menu Panel di Bawah Navbar (Khusus < md) -->
    <div x-show="mobileMenuOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="md:hidden absolute inset-x-0 top-full bg-white/95 backdrop-blur-xl border-b border-slate-200/80 shadow-[0_18px_40px_rgba(15,23,42,0.10)]"
         x-cloak>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5">
            <nav class="grid grid-cols-2 gap-2" aria-label="Navigasi mobile">
                <a href="{{ route('home') }}" @click="mobileMenuOpen = false"
                   class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('events.public.index') }}" @click="mobileMenuOpen = false"
                   class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-indigo-50 text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Cari Event</span>
                </a>
                <a href="{{ route('home') }}#wawasan" @click="mobileMenuOpen = false"
                   class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Wawasan</span>
                </a>
                <a href="{{ route('home') }}#tentang" @click="mobileMenuOpen = false"
                   class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tentang</span>
                </a>
            </nav>
        </div>
    </div>
</header>

<main id="public-events-main" class="flex-1 relative overflow-x-clip">
    <!-- Subtle Background Aura & Ambient Orbs (Seragam dengan Admin & Landing Page) -->
    <div class="pointer-events-none absolute top-0 inset-x-0 h-80 bg-gradient-to-b from-indigo-50/70 via-white/40 to-transparent z-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-20 left-1/4 w-72 h-72 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse z-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute top-16 -right-20 w-80 h-80 rounded-full bg-indigo-300/20 blur-3xl lp-glow-pulse z-0" aria-hidden="true"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-10 space-y-6">
        <!-- Page Header Seimbang Kiri-Kanan -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
            <div class="lp-reveal max-w-2xl" data-reveal="left" data-reveal-delay="0">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    Temukan Peluang Event &amp; <span class="text-brand-600">Rekrutmen Crew</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Jelajahi daftar event aktif dari penyelenggara terverifikasi di Indonesia dan tinjau kuota divisi Crew sebelum melamar.
                </p>
            </div>

            <!-- Ringkasan Statistik Ringkas agar Header Seimbang -->
            <div class="lp-reveal grid grid-cols-2 sm:flex sm:items-center gap-3 shrink-0" data-reveal="right" data-reveal-delay="120">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 px-4 py-3 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-400 leading-none">Event Terbuka</p>
                        <p class="text-base font-extrabold text-slate-900 mt-1 leading-none" data-count-to="{{ $totalOpenEvents }}">{{ number_format($totalOpenEvents, 0, ',', '.') }}</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 px-4 py-3 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-400 leading-none">Kategori Event</p>
                        <p class="text-base font-extrabold text-slate-900 mt-1 leading-none" data-count-to="{{ $eventCategories->count() }}">{{ number_format($eventCategories->count(), 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kontainer Konten (Swappable via Realtime AJAX Search seperti Admin) -->
        <div id="public-events-content" class="space-y-6">
            <!-- Search & Filter Card (relative z-30 tanpa transform agar dropdown selalu di atas kartu event) -->
            <div class="relative z-30 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3">
                <form action="{{ route('events.public.index') }}" method="GET"
                      class="flex flex-col lg:flex-row lg:items-center gap-2.5 sm:gap-3">
                    <!-- Search Box (Realtime Debounce 400ms seperti Admin) -->
                    <div class="relative flex-1 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0" />
                            </svg>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari nama event, kota, lokasi, atau penyelenggara..."
                               autocomplete="off"
                               class="w-full pl-10 pr-9 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder:text-gray-400 focus:bg-white focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none transition-colors">

                        @if ($search !== '')
                            <button type="button"
                                    onclick="window.publicClearSearch(this)"
                                    title="Hapus kata kunci"
                                    aria-label="Hapus kata kunci pencarian"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        @endif
                    </div>

                    <!-- Dropdown Filter + Tombol Reset Bergaya Admin -->
                    <div class="flex items-center gap-2 w-full lg:w-auto">
                        <!-- Dropdown Kategori -->
                        <div x-data="{
                                open: false,
                                selected: @js($selectedCategory),
                                options: @js($catOptions),
                                get selectedLabel() {
                                    const found = this.options.find(item => item.value === this.selected);
                                    return found ? found.label : 'Semua Kategori';
                                },
                                select(val) {
                                    this.selected = val;
                                    this.open = false;
                                    $nextTick(() => { window.publicSubmitForm(this.$refs.hiddenCategory.form); });
                                }
                            }"
                            class="relative flex-1 min-w-0 lg:w-52 lg:flex-none shrink-0"
                            @click.away="open = false">

                            <input type="hidden" name="category" :value="selected" x-ref="hiddenCategory">

                            <button type="button"
                                    @click="open = !open"
                                    class="w-full flex items-center justify-between gap-2 px-3 sm:px-4 py-2.5 bg-gray-50 hover:bg-gray-100/80 border border-gray-200 rounded-xl text-sm text-gray-700 font-medium focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 transition-all text-left">
                                <span class="truncate" x-text="selectedLabel"></span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-200"
                                     :class="{ 'rotate-180 text-brand-600': open }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-gray-100 rounded-xl shadow-xl z-50 max-h-60 overflow-y-auto"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="item in options" :key="item.value">
                                    <button type="button"
                                            @click="select(item.value)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors"
                                            :class="selected === item.value ? 'bg-brand-50 text-brand-700 font-bold' : 'text-gray-700 hover:bg-gray-50'">
                                        <span x-text="item.label" class="truncate"></span>
                                        <svg x-show="selected === item.value" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Dropdown Urutkan -->
                        <div x-data="{
                                open: false,
                                selected: @js($sort),
                                options: @js($sortOptions),
                                select(val) {
                                    this.selected = val;
                                    this.open = false;
                                    $nextTick(() => { window.publicSubmitForm(this.$refs.hiddenSort.form); });
                                }
                            }"
                            class="relative flex-1 min-w-0 lg:w-52 lg:flex-none shrink-0"
                            @click.away="open = false">

                            <input type="hidden" name="sort" :value="selected" x-ref="hiddenSort">

                            <button type="button"
                                    @click="open = !open"
                                    class="w-full flex items-center justify-between gap-2 px-3 sm:px-4 py-2.5 bg-gray-50 hover:bg-gray-100/80 border border-gray-200 rounded-xl text-sm text-gray-700 font-medium focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 transition-all text-left">
                                <span class="truncate" x-text="options[selected] || 'Terbaru'"></span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-200"
                                     :class="{ 'rotate-180 text-brand-600': open }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-gray-100 rounded-xl shadow-xl z-50 overflow-hidden"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="(label, key) in options" :key="key">
                                    <button type="button"
                                            @click="select(key)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors"
                                            :class="selected === key ? 'bg-brand-50 text-brand-700 font-bold' : 'text-gray-700 hover:bg-gray-50'">
                                        <span x-text="label" class="truncate"></span>
                                        <svg x-show="selected === key" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Tombol Reset Bergaya Admin (Hanya muncul saat filter/pencarian aktif) -->
                        @if ($hasActiveFilter)
                            <div class="shrink-0">
                                <a href="{{ route('events.public.index') }}"
                                   data-reset="true"
                                   x-data="{ resetting: false }"
                                   @click="resetting = true"
                                   class="group inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0">
                                    <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                                         :class="{ 'animate-spin text-brand-600': resetting }"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Reset</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Baris Info Hasil -->
            <div class="lp-reveal relative z-10 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-slate-500" data-reveal-delay="180" data-reveal-static="true">
                <p>
                    Menampilkan <strong class="font-bold text-slate-900">{{ $events->count() }}</strong> dari <strong class="font-bold text-slate-900">{{ $events->total() }}</strong> event terbuka
                    @if ($search !== '')
                        untuk <span class="font-semibold text-brand-700">"{{ $search }}"</span>
                    @endif
                </p>
                <span class="text-xs text-slate-400">Ketik kata kunci atau pilih filter untuk memuat hasil secara langsung</span>
            </div>

            <!-- Grid Kartu Event (2 Kolom di Mobile/Tablet, 3 Kolom di Desktop) -->
            <div class="relative z-10 grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5 lg:gap-6">
                @forelse ($events as $event)
                    <article class="lp-reveal group min-w-0 flex flex-col bg-white rounded-xl sm:rounded-2xl p-2.5 sm:p-4 border border-slate-200/80 hover:border-indigo-200 shadow-sm hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal-delay="{{ ($loop->index % 3) * 90 }}">
                        <div class="relative overflow-hidden rounded-lg sm:rounded-xl aspect-[16/10] sm:aspect-[16/9] bg-slate-100 mb-2.5 sm:mb-4">
                            <img src="{{ $event->poster_url }}"
                                 alt="Poster {{ $event->title }}"
                                 loading="lazy"
                                 width="800"
                                 height="450"
                                 onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>

                        <div class="flex items-center justify-between gap-1.5 sm:gap-2 mb-2 sm:mb-3 min-w-0">
                            <span class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[9px] sm:text-[11px] font-bold whitespace-nowrap shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span class="sm:hidden">Open</span>
                                <span class="hidden sm:inline">Open Recruitment</span>
                            </span>
                            <span class="text-[9px] sm:text-[10px] font-bold tracking-wider uppercase text-slate-400 truncate">
                                {{ $event->category?->name ?? 'Event' }}
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-[10px] sm:text-xs font-semibold text-slate-400 truncate">
                                {{ $event->organizer?->organization_name ?? 'Penyelenggara VOLA' }}
                            </p>
                            <h2 class="mt-0.5 sm:mt-1 text-xs sm:text-base lg:text-lg font-bold text-slate-900 leading-snug line-clamp-2 group-hover:text-brand-600 transition-colors">
                                {{ $event->title }}
                            </h2>

                            <div class="mt-2.5 sm:mt-4 space-y-1 sm:space-y-2 text-[10px] sm:text-xs text-slate-600">
                                <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="truncate">{{ $event->city ?: $event->location }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="truncate">{{ $event->start_date?->translatedFormat('d M Y') ?? 'Jadwal menyusul' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                    </svg>
                                    <span class="truncate">{{ collect($event->benefits ?? [])->filter()->take(2)->join(' · ') ?: 'Sertifikat & relasi baru' }}</span>
                                </div>
                            </div>
                        </div>

                        <button type="button"
                                @click="$dispatch('open-public-event-detail', { slug: @js($event->slug) })"
                                class="mt-3 sm:mt-5 w-full inline-flex items-center justify-center gap-1 sm:gap-1.5 px-2.5 sm:px-4 py-2 sm:py-2.5 rounded-lg sm:rounded-xl bg-indigo-50 hover:bg-brand-600 text-brand-700 hover:text-white text-[11px] sm:text-xs font-bold transition-all duration-200 cursor-pointer">
                            <span>Lihat Detail</span>
                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </article>
                @empty
                    <div class="lp-reveal col-span-full py-16 px-6 rounded-3xl border border-dashed border-slate-200 bg-white text-center" data-reveal="scale">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-brand-600 flex items-center justify-center mx-auto mb-3 text-xl">✦</div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">Belum ada event yang cocok</h3>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500 max-w-md mx-auto">Coba ubah kata kunci pencarian atau pilih kategori lain untuk menemukan peluang Crew terbaru.</p>
                        @if ($hasActiveFilter)
                            <a href="{{ route('events.public.index') }}"
                               data-reset="true"
                               class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-colors">
                                Reset Semua Filter
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($events->hasPages())
                <div class="lp-reveal pt-2" data-reveal="scale">
                    <x-pagination :paginator="$events" />
                </div>
            @endif
        </div>
    </div>
</main>

<x-public-event-modal />
<x-footer />

<script>
(() => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scrollProgressBar = document.getElementById('lp-scroll-progress');
    const progressBar = document.getElementById('public-top-progress');
    let progressTimer = null;
    let isProgressActive = false;
    let revealObserver = null;

    // 1. Scroll Progress Bar (seragam dengan Landing Page)
    let scrollTicking = false;
    const updateScrollProgress = () => {
        if (scrollProgressBar) {
            const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            scrollProgressBar.style.width = `${Math.min(100, (window.scrollY / maxScroll) * 100)}%`;
        }
        scrollTicking = false;
    };
    window.addEventListener('scroll', () => {
        if (!scrollTicking) {
            window.requestAnimationFrame(updateScrollProgress);
            scrollTicking = true;
        }
    }, { passive: true });
    updateScrollProgress();

    // 2. Scroll-Reveal Observer (seragam dengan Landing Page, otomatis re-init setelah AJAX swap)
    const revealElement = (el, obs) => {
        if (!el || el.classList.contains('is-visible')) return;
        const delay = Number(el.dataset.revealDelay || 0);
        if (delay > 0) {
            el.style.transitionDelay = `${delay}ms`;
        }
        el.classList.add('is-visible');
        if (obs) {
            obs.unobserve(el);
        }
    };

    const initCatalogReveals = (root = document, isSwap = false) => {
        const items = Array.from(root.querySelectorAll('.lp-reveal'));
        if (items.length === 0) return;

        if (prefersReduced || !('IntersectionObserver' in window)) {
            items.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        if (revealObserver && root === document) {
            revealObserver.disconnect();
            revealObserver = null;
        }

        if (!revealObserver) {
            revealObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    revealElement(entry.target, obs);
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
        }

        items.forEach((el) => {
            if (isSwap && el.dataset.revealStatic === 'true') {
                el.style.transitionDuration = '0ms';
                el.classList.add('is-visible');
                return;
            }
            if (!el.classList.contains('is-visible')) {
                revealObserver.observe(el);
            }
        });
    };

    initCatalogReveals(document, false);

    // 3. Animated Stat Counters (seragam dengan Landing Page)
    const counters = Array.from(document.querySelectorAll('[data-count-to]'));
    if (!prefersReduced && 'IntersectionObserver' in window && counters.length > 0) {
        const counterObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.countTo || '0', 10);
                if (Number.isNaN(target) || target <= 0) {
                    obs.unobserve(el);
                    return;
                }
                const duration = 750;
                const startTime = performance.now();
                const step = (now) => {
                    const progress = Math.min(1, (now - startTime) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(eased * target).toLocaleString('id-ID');
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        el.textContent = target.toLocaleString('id-ID');
                    }
                };
                requestAnimationFrame(step);
                obs.unobserve(el);
            });
        }, { threshold: 0.3 });
        counters.forEach((el) => counterObserver.observe(el));
    }

    const loading = {
        start() {
            if (!progressBar) return;
            isProgressActive = true;
            clearTimeout(progressTimer);
            progressBar.style.transition = 'width 10s cubic-bezier(0.1, 0.5, 0.1, 1), opacity 0.2s ease';
            progressBar.style.opacity = '1';
            progressBar.style.width = '75%';
            const container = document.getElementById('public-events-content');
            if (container) {
                container.classList.add('transition-opacity', 'duration-150', 'opacity-60');
            }
        },
        stop() {
            if (!progressBar) return;
            isProgressActive = false;
            clearTimeout(progressTimer);
            progressBar.style.transition = 'width 0.2s ease, opacity 0.3s ease';
            progressBar.style.width = '100%';
            const container = document.getElementById('public-events-content');
            if (container) {
                container.classList.remove('opacity-60');
            }
            progressTimer = setTimeout(() => {
                if (!isProgressActive) {
                    progressBar.style.opacity = '0';
                    setTimeout(() => {
                        if (!isProgressActive) {
                            progressBar.style.width = '0%';
                        }
                    }, 250);
                }
            }, 200);
        }
    };

    const swapper = {
        abortController: null,
        isSwapping: false,

        async navigate(url, options = {}) {
            if (this.isSwapping && this.abortController) {
                this.abortController.abort();
            }

            this.isSwapping = true;
            this.abortController = new AbortController();

            const activeEl = document.activeElement;
            let activeSearchMeta = null;
            if (activeEl && activeEl.matches && activeEl.matches('input[name="search"]')) {
                activeSearchMeta = {
                    selectionStart: activeEl.selectionStart,
                    selectionEnd: activeEl.selectionEnd,
                };
            }

            loading.start();

            try {
                const response = await fetch(url, {
                    signal: this.abortController.signal,
                    cache: 'no-store',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const finalUrl = response.redirected && response.url ? response.url : url;
                const htmlText = await response.text();
                const parser = new DOMParser();
                const newDoc = parser.parseFromString(htmlText, 'text/html');

                const currentEl = document.getElementById('public-events-content');
                const newEl = newDoc.getElementById('public-events-content');

                if (!currentEl || !newEl) {
                    window.location.href = finalUrl;
                    return;
                }

                if (window.Alpine && typeof window.Alpine.destroyTree === 'function') {
                    try {
                        window.Alpine.destroyTree(currentEl);
                    } catch (_) {}
                }

                currentEl.outerHTML = newEl.outerHTML;

                const freshEl = document.getElementById('public-events-content');
                if (window.Alpine && freshEl && typeof window.Alpine.initTree === 'function') {
                    window.Alpine.initTree(freshEl);
                }
                if (freshEl) {
                    initCatalogReveals(freshEl, true);
                    updateScrollProgress();
                }

                if (options.pushState !== false) {
                    window.history.pushState({ publicEventsSwap: true, url: finalUrl }, '', finalUrl);
                }

                if (activeSearchMeta) {
                    setTimeout(() => {
                        const freshSearch = document.querySelector('#public-events-main input[name="search"]');
                        if (freshSearch) {
                            freshSearch.focus();
                            if (typeof activeSearchMeta.selectionStart === 'number') {
                                freshSearch.setSelectionRange(activeSearchMeta.selectionStart, activeSearchMeta.selectionEnd);
                            }
                        }
                    }, 30);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    window.location.href = url;
                }
            } finally {
                this.isSwapping = false;
                loading.stop();
            }
        }
    };

    const buildUrlFromForm = (form) => {
        const formData = new FormData(form);
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            const strVal = typeof value === 'string' ? value.trim() : value;
            if (strVal === '' || strVal === null) continue;
            if (key === 'category' && strVal === 'all') continue;
            if (key === 'sort' && strVal === 'terbaru') continue;
            params.append(key, strVal);
        }
        const actionUrl = (form.action || window.location.pathname).split('?')[0];
        return params.toString() ? `${actionUrl}?${params.toString()}` : actionUrl;
    };

    window.publicSubmitForm = (formOrEl) => {
        if (!formOrEl) return;
        const form = formOrEl instanceof HTMLFormElement ? formOrEl : formOrEl.closest('form');
        if (!form) return;
        clearTimeout(searchDebounceTimer);
        swapper.navigate(buildUrlFromForm(form));
    };

    window.publicClearSearch = (btn) => {
        const form = btn?.closest('form');
        const input = form?.querySelector('input[name="search"]');
        if (input) {
            input.value = '';
            input.focus();
        }
        if (form) {
            window.publicSubmitForm(form);
        }
    };

    let searchDebounceTimer = null;

    // Intercept GET Form Submit
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.method.toUpperCase() === 'GET' && form.closest('#public-events-main')) {
            e.preventDefault();
            window.publicSubmitForm(form);
        }
    });

    // Realtime Debounced Search (400ms, sama dengan Admin)
    document.addEventListener('input', (e) => {
        const input = e.target;
        if (!input || !input.matches || !input.matches('input[name="search"]')) return;
        if (!input.closest('#public-events-main')) return;

        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            const form = input.closest('form');
            if (form) {
                swapper.navigate(buildUrlFromForm(form));
            }
        }, 400);
    });

    // Intercept Reset & Pagination Links
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link || !link.href || !link.closest('#public-events-main')) return;
        if (link.target === '_blank' || link.getAttribute('href').startsWith('#')) return;

        const url = new URL(link.href, window.location.origin);
        const isSamePath = url.origin === window.location.origin && url.pathname === window.location.pathname;
        const isPagination = link.closest('nav[role="navigation"]') || url.searchParams.has('page');
        const isReset = link.hasAttribute('data-reset');

        if (isSamePath && (isPagination || isReset)) {
            e.preventDefault();
            swapper.navigate(link.href);
        }
    });

    // Handle Browser Back/Forward
    window.addEventListener('popstate', () => {
        swapper.navigate(window.location.href, { pushState: false });
    });
})();
</script>
</body>
</html>
