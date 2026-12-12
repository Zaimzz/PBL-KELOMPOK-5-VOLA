<!DOCTYPE html>
<html lang="id" class="lp-html overscroll-none">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="VOLA menghubungkan Crew dengan peluang event dan membantu Event Organizer menemukan Crew terbaik di seluruh Indonesia.">
    <meta name="theme-color" content="#ffffff">
    <title>VOLA — Temukan Event Impian, Bangun Pengalamanmu</title>
    <link rel="preload" as="image" href="{{ asset('images/dashboard-crew/vola-hero-event-crew.webp').'?v=20261126' }}" fetchpriority="high">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="lp-page overscroll-none font-sans bg-white text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-700"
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

    $exploreEventsUrl = auth('crew')->check() ? route('search.index') : route('events.public.index');
    $createEventUrl = auth('eo')->check() ? route('eo.events.create') : route('register', ['role' => 'eo']);

    $marqueePalette = [
        ['bg' => 'bg-indigo-50/90 border-indigo-100 text-indigo-800', 'dot' => 'bg-indigo-500'],
        ['bg' => 'bg-amber-50/90 border-amber-200/70 text-amber-900', 'dot' => 'bg-amber-500'],
        ['bg' => 'bg-sky-50/90 border-sky-100 text-sky-900', 'dot' => 'bg-sky-500'],
        ['bg' => 'bg-emerald-50/90 border-emerald-100 text-emerald-900', 'dot' => 'bg-emerald-500'],
        ['bg' => 'bg-orange-50/90 border-orange-100 text-orange-900', 'dot' => 'bg-orange-500'],
        ['bg' => 'bg-rose-50/90 border-rose-100 text-rose-900', 'dot' => 'bg-rose-500'],
        ['bg' => 'bg-teal-50/90 border-teal-200/70 text-teal-900', 'dot' => 'bg-teal-500'],
    ];

    $fallbackCategories = collect([
        (object) ['name' => 'Festival Musik'],
        (object) ['name' => 'Festival Olahraga'],
        (object) ['name' => 'Tech Conference'],
        (object) ['name' => 'Pameran Expo'],
        (object) ['name' => 'Komunitas Sosial'],
        (object) ['name' => 'BEM Kampus'],
    ]);

    $displayCategories = $eventCategories->isNotEmpty() ? $eventCategories : $fallbackCategories;
    $paletteCount = count($marqueePalette);
    $categoryCount = $displayCategories->count();
    $marqueeItems = $displayCategories->values()->map(function ($category, int $index) use ($marqueePalette, $paletteCount, $categoryCount): array {
        $paletteIndex = $index % $paletteCount;
        if ($index === $categoryCount - 1 && $categoryCount > 2 && $paletteIndex === 0) {
            $prevPaletteIndex = ($index - 1) % $paletteCount;
            $paletteIndex = $prevPaletteIndex === $paletteCount - 1 ? $paletteCount - 2 : $paletteCount - 1;
        }

        return [
            'name' => $category->name,
            'style' => $marqueePalette[$paletteIndex],
        ];
    });

    $insightArticles = [
        'cv-crew' => [
            'badge' => 'Tips Karir',
            'badgeClass' => 'bg-indigo-50 text-brand-700',
            'readTime' => '3 menit baca',
            'image' => asset('images/dashboard-crew/green-marathon.webp'),
            'title' => 'Cara Bikin CV Crew Event yang Langsung Dilirik Promotor',
            'intro' => 'Promotor dan Event Organizer biasanya meninjau puluhan hingga ratusan pendaftar Crew dalam waktu singkat. CV yang ringkas, relevan, dan fokus pada aksi lapangan akan jauh lebih cepat menarik perhatian.',
            'points' => [
                [
                    'heading' => '1. Tonjolkan Peran & Skala Acara',
                    'body' => 'Jangan hanya menulis "Panitia Acara". Tuliskan divisi spesifik seperti Liaison Officer, Crowd Control, Stage Crew, atau Registrasi beserta estimasi jumlah pengunjung yang pernah ditangani.',
                ],
                [
                    'heading' => '2. Cantumkan Keahlian Operasional Praktis',
                    'body' => 'Sebutkan kemampuan seperti penggunaan HT/radio komunikasi, pemindaian QR tiket, bahasa Inggris aktif, atau manajemen antrean. Detail ini langsung membantu EO menempatkanmu di divisi tepat.',
                ],
                [
                    'heading' => '3. Lengkapi Profil Digital di VOLA',
                    'body' => 'Gunakan foto profil yang rapi, pastikan nomor WhatsApp aktif, serta sertakan ringkasan ketersediaan waktu agar proses seleksi dan penjadwalan briefing berjalan cepat.',
                ],
            ],
            'closing' => 'Siap mencoba peluang pertamamu sebagai Crew? Jelajahi daftar event terbuka dan temukan divisi yang paling cocok dengan minatmu.',
            'ctaLabel' => 'Jelajahi Event Terbuka',
            'ctaUrl' => $exploreEventsUrl,
        ],
        'koordinator-lapangan' => [
            'badge' => 'Kisah Sukses',
            'badgeClass' => 'bg-amber-100/80 text-amber-800',
            'readTime' => '4 menit baca',
            'image' => asset('images/dashboard-crew/tech-summit.webp'),
            'title' => 'Dari Crew ke Koordinator Lapangan: Pengalaman Nyata di Event',
            'intro' => 'Banyak koordinator lapangan profesional memulai karier mereka dari posisi Crew gate atau registrasi. Kunci percepatannya ada pada konsistensi, inisiatif, dan cara berkomunikasi saat hari-H.',
            'points' => [
                [
                    'heading' => '1. Pahami Alur Acara Secara Menyeluruh',
                    'body' => 'Selain menguasai tugas di pos sendiri, pelajari rundown utama, titik medis, pintu darurat, serta jalur VIP. Crew yang paham situasi besar selalu dipercaya saat terjadi perubahan mendadak.',
                ],
                [
                    'heading' => '2. Komunikasi Tenang & Terstruktur',
                    'body' => 'Saat terjadi kepadatan antrean atau kendala teknis, laporkan kondisi secara singkat: lokasi, masalah, dan bantuan yang dibutuhkan. Gaya komunikasi seperti ini sangat dihargai oleh Stage Manager.',
                ],
                [
                    'heading' => '3. Bangun Rekam Jejak & Evaluasi Diri',
                    'body' => 'Simpan sertifikat, dokumentasi kerja tim, dan catatan evaluasi setelah acara selesai. Portofolio Crew yang konsisten membuka jalan menuju peran koordinator di event berskala lebih besar.',
                ],
            ],
            'closing' => 'Mulai bangun portofolio Crew dari sekarang bersama berbagai penyelenggara terverifikasi di VOLA.',
            'ctaLabel' => 'Jelajahi Event Terbuka',
            'ctaUrl' => $exploreEventsUrl,
        ],
        'persiapan-hari-h' => [
            'badge' => 'Info EO',
            'badgeClass' => 'bg-emerald-50 text-emerald-700',
            'readTime' => '5 menit baca',
            'image' => asset('images/dashboard-crew/java-jazz.webp'),
            'title' => 'Persiapan Hari-H Festival agar Berlangsung Aman & Tertib',
            'intro' => 'Keberhasilan festival berskala menengah hingga besar sangat ditentukan oleh kesiapan Crew sebelum pintu venue dibuka. Perencanaan tim yang rapi mengurangi risiko bottleneck dan kelelahan saat bertugas.',
            'points' => [
                [
                    'heading' => '1. Petakan Kuota Crew Berdasarkan Titik Padat',
                    'body' => 'Hitung kebutuhan Crew per divisi (ticketing, usher, keamanan area, FOH, hingga medis) dan sediakan 10–15% Crew cadangan (floater) untuk rotasi istirahat.',
                ],
                [
                    'heading' => '2. Wajibkan Technical Meeting & Briefing Alur',
                    'body' => 'Bagikan peta venue, kanal komunikasi darurat, serta SOP eskalasi masalah minimal H-2 sebelum acara agar setiap Crew memahami tanggung jawabnya sejak awal.',
                ],
                [
                    'heading' => '3. Kelola Seleksi & Absensi Terpusat',
                    'body' => 'Gunakan sistem rekrutmen terpusat seperti VOLA untuk menyaring calon Crew sesuai keahlian, mengonfirmasi kehadiran Crew, dan memastikan koordinasi tim lebih terukur.',
                ],
            ],
            'closing' => 'Sedang merencanakan konser, expo, atau festival? Publikasikan kebutuhan Crew Anda lebih cepat melalui dasbor EO VOLA.',
            'ctaLabel' => 'Daftarkan Event Sekarang',
            'ctaUrl' => $createEventUrl,
        ],
    ];
@endphp

<!-- Scroll Progress Bar -->
<div id="lp-scroll-progress" class="lp-scroll-progress" aria-hidden="true"></div>

<!-- Subtle Backdrop untuk Dropdown Mobile Navbar -->
<div x-show="mobileMenuOpen"
     x-transition.opacity.duration.150ms
     @click="mobileMenuOpen = false"
     class="fixed inset-0 top-16 z-30 bg-slate-900/20 backdrop-blur-[1px] md:hidden"
     x-cloak>
</div>

<!-- Sticky Glass Navbar + Modern Dropdown Mobile Menu (Bukan Sidebar) -->
<header class="sticky top-0 z-40 w-full transition-all duration-300"
        :class="scrolled || mobileMenuOpen ? 'bg-white/95 backdrop-blur-lg shadow-[0_6px_28px_rgba(15,23,42,0.06)] border-b border-slate-200/70' : 'bg-white/85 backdrop-blur-md border-b border-slate-100/80'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-[74px] flex items-center justify-between gap-3">
        <!-- Kiri: Logo -->
        <a href="{{ route('home') }}" class="inline-flex items-center shrink-0" aria-label="VOLA Beranda">
            <x-vola-logo />
        </a>

        <!-- Tengah: Navigasi Desktop & Tablet (>= md) -->
        <nav class="hidden md:flex items-center md:gap-5 lg:gap-8" id="lp-navigation" aria-label="Navigasi utama">
            <a href="#beranda" class="lp-nav-link is-active text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap" aria-current="location">Beranda</a>
            <a href="#event" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Cari Event</a>
            <a href="#wawasan" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Wawasan</a>
            <a href="#tentang" class="lp-nav-link text-sm font-semibold text-slate-600 hover:text-brand-600 transition-colors whitespace-nowrap">Tentang</a>
        </nav>

        <!-- Kanan: Tombol Aksi + Burger Dropdown Toggle (< md) -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @if ($activeUser)
                <a href="{{ route('login') }}"
                   class="hidden sm:inline-flex items-center justify-center px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:border-brand-500 hover:text-brand-600 transition-all">
                    Masuk
                </a>
                <a href="{{ $dashboardUrl }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
                    Dashboard
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center px-3 sm:px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:border-brand-500 hover:text-brand-600 transition-all">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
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
            <nav class="grid grid-cols-2 gap-2" id="lp-mobile-nav" aria-label="Navigasi mobile">
                <a href="#beranda" @click="mobileMenuOpen = false"
                   class="lp-mobile-nav-link flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Beranda</span>
                </a>
                <a href="#event" @click="mobileMenuOpen = false"
                   class="lp-mobile-nav-link flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Cari Event</span>
                </a>
                <a href="#wawasan" @click="mobileMenuOpen = false"
                   class="lp-mobile-nav-link flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Wawasan</span>
                </a>
                <a href="#tentang" @click="mobileMenuOpen = false"
                   class="lp-mobile-nav-link flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-slate-50/80 hover:bg-indigo-50 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tentang</span>
                </a>
            </nav>
        </div>
    </div>
</header>
<main class="overflow-x-clip">

<main class="overflow-x-clip">
    <!-- =================================================
         HERO SECTION
    ================================================= -->
    <section id="beranda" class="relative overflow-hidden bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/70 pt-10 pb-16 sm:pt-14 sm:pb-20 lg:pt-20 lg:pb-24 scroll-mt-20">
        <!-- Ambient Gradient Orbs -->
        <div class="pointer-events-none absolute -top-24 left-1/4 w-72 h-72 sm:w-96 sm:h-96 rounded-full bg-amber-200/35 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-16 w-80 h-80 sm:w-[28rem] sm:h-[28rem] rounded-full bg-indigo-300/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-8 lg:gap-12">
                <!-- Hero Copy (Selalu Rata Kiri di Semua Ukuran Layar) -->
                <div class="md:col-span-7 lg:col-span-6 text-left">
                    <div class="lp-reveal inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-xs font-semibold shadow-sm" data-reveal-delay="0">
                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-amber-300/80 text-amber-900 text-[10px]" aria-hidden="true">✦</span>
                        <span>Satu Platform untuk Semua Event</span>
                    </div>

                    <h1 class="lp-reveal mt-5 text-3xl sm:text-4xl md:text-[36px] lg:text-[52px] font-bold tracking-tight text-slate-900 leading-[1.22]" data-reveal-delay="80">
                        Temukan Event Impian,
                        <span class="block mt-1 pb-1.5 bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                            Bangun Pengalamanmu.
                        </span>
                    </h1>

                    <p class="lp-reveal mt-5 sm:mt-6 text-sm lg:text-base text-slate-600 leading-relaxed max-w-xl" data-reveal-delay="150">
                        Platform rekrutmen Crew terpadu yang dirancang untuk menghubungkan antusiasme Crew dengan kebutuhan Event Organizer di seluruh Indonesia.
                    </p>

                    <div class="lp-reveal mt-6 sm:mt-7 flex flex-wrap items-center justify-start gap-2.5 sm:gap-3" data-reveal-delay="220">
                        <a href="{{ $exploreEventsUrl }}"
                           class="lp-btn-shimmer group inline-flex items-center justify-center gap-2 px-5 sm:px-6 py-3 sm:py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-lg shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
                            <span>Cari Event Sekarang</span>
                            <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                        <a href="{{ $createEventUrl }}"
                           class="inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-3 sm:py-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 hover:border-brand-500 text-slate-800 hover:text-brand-600 text-xs sm:text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all">
                            <svg class="w-4 h-4 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Buat Event</span>
                        </a>
                    </div>

                    <!-- Trust Metrics Pills (Selalu Menyamping 1 Baris di Semua Ukuran Layar) -->
                    <div class="lp-reveal mt-6 sm:mt-7 flex flex-nowrap items-center justify-start gap-1.5 min-[400px]:gap-2 lg:gap-3 max-w-full" data-reveal-delay="300">
                        <div class="inline-flex items-center gap-1 min-[400px]:gap-1.5 sm:gap-2 px-2 min-[400px]:px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 rounded-full bg-white/90 border border-slate-200/80 shadow-sm text-[9px] min-[400px]:text-[10.5px] sm:text-xs md:text-[11px] lg:text-xs font-medium text-slate-600 whitespace-nowrap shrink-0">
                            <span class="w-3.5 h-3.5 sm:w-5 sm:h-5 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span>
                                <strong class="font-bold text-slate-900" data-count-to="{{ $landingStats['events'] }}">{{ number_format($landingStats['events']) }}</strong> Event Terbuka
                            </span>
                        </div>
                        <div class="inline-flex items-center gap-1 min-[400px]:gap-1.5 sm:gap-2 px-2 min-[400px]:px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 rounded-full bg-white/90 border border-slate-200/80 shadow-sm text-[9px] min-[400px]:text-[10.5px] sm:text-xs md:text-[11px] lg:text-xs font-medium text-slate-600 whitespace-nowrap shrink-0">
                            <span class="w-3.5 h-3.5 sm:w-5 sm:h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span>
                                <strong class="font-bold text-slate-900" data-count-to="{{ $landingStats['volunteers'] }}">{{ number_format($landingStats['volunteers']) }}</strong> Crew Terdaftar
                            </span>
                        </div>
                        <div class="inline-flex items-center gap-1 min-[400px]:gap-1.5 sm:gap-2 px-2 min-[400px]:px-2.5 sm:px-3 lg:px-3.5 py-1.5 sm:py-2 rounded-full bg-white/90 border border-slate-200/80 shadow-sm text-[9px] min-[400px]:text-[10.5px] sm:text-xs md:text-[11px] lg:text-xs font-medium text-slate-600 whitespace-nowrap shrink-0">
                            <span class="w-3.5 h-3.5 sm:w-5 sm:h-5 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span>Akses 100% Gratis</span>
                        </div>
                    </div>
                </div>

                <!-- Hero Visual Card (Sejajar Kanan mulai Tablet/Half-Screen >= md, Full-Width di < md) -->
                <div class="md:col-span-5 lg:col-span-6">
                    <div class="lp-reveal relative w-full md:max-w-lg md:mx-auto pt-4 pb-5 px-2 sm:px-3 lg:px-4" data-reveal="scale" data-reveal-delay="180">
                        <!-- Decorative Orbs -->
                        <div class="lp-float-alt absolute top-0 right-0 sm:-right-1 z-20 w-9 h-9 rounded-full bg-amber-300 text-amber-900 flex items-center justify-center shadow-md shadow-amber-300/40" aria-hidden="true">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                            </svg>
                        </div>
                        <div class="lp-float absolute bottom-8 -left-1 z-20 w-8 h-8 rounded-full bg-sky-200 text-sky-700 flex items-center justify-center shadow-sm" aria-hidden="true">
                            <span class="text-sm font-bold">✦</span>
                        </div>

                        <!-- Top-Left Floating EO Verified Pill -->
                        <div class="lp-float absolute top-0 left-2 sm:left-0 z-20 inline-flex items-center gap-2 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-2xl bg-white/95 backdrop-blur-md border border-slate-100 shadow-lg shadow-slate-900/10">
                            <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <span class="text-[11px] sm:text-xs font-bold text-slate-800 whitespace-nowrap">
                                {{ number_format($landingStats['organizers']) }} EO Terverifikasi
                            </span>
                        </div>

                        <!-- Framed Photo Card -->
                        <div class="group relative overflow-hidden rounded-[26px] border-[6px] border-white bg-slate-100 shadow-[0_24px_60px_rgba(79,70,229,0.18)] rotate-[1.25deg] hover:rotate-0 transition-transform duration-500">
                            <img src="{{ asset('images/dashboard-crew/vola-hero-event-crew.webp').'?v=20261126' }}"
                                 alt="Crew VOLA bertugas di area festival dan pameran"
                                 fetchpriority="high"
                                 width="1100"
                                 height="900"
                                 class="w-full h-[270px] sm:h-[320px] md:h-[340px] lg:h-[420px] object-cover transition-transform duration-700 group-hover:scale-105">

                            <!-- Bottom Glass Status Overlay -->
                            <div class="absolute inset-x-3 sm:inset-x-4 bottom-3 sm:bottom-4 p-3 sm:p-3.5 rounded-2xl bg-white/95 backdrop-blur-md border border-white/80 shadow-lg flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1 text-left">
                                    <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">Calon Crew Aktif</p>
                                    <p class="text-[11px] text-slate-500 truncate">Siap kolaborasi di event pilihan</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[10px] font-bold shrink-0">
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                    </span>
                                    AKTIF
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =================================================
         CATEGORY MARQUEE STRIP
    ================================================= -->
    <section class="py-7 sm:py-8 bg-white border-y border-slate-100 overflow-hidden" aria-label="Kategori event">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
            <p class="text-center text-[10px] sm:text-[11px] font-bold tracking-[0.18em] uppercase text-slate-400">
                Dikembangkan untuk Berbagai Kategori Event
            </p>
        </div>

        <div class="lp-marquee-wrapper lp-marquee-mask w-full overflow-hidden">
            <div class="lp-marquee-track" id="lp-marquee-track">
                <div class="lp-marquee-group flex items-center gap-3 pr-3 shrink-0">
                    @foreach ($marqueeItems as $item)
                        <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold whitespace-nowrap shadow-sm {{ $item['style']['bg'] }}">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $item['style']['dot'] }}"></span>
                            <span>{{ $item['name'] }}</span>
                        </span>
                    @endforeach
                </div>
                <div class="lp-marquee-group flex items-center gap-3 pr-3 shrink-0" aria-hidden="true">
                    @foreach ($marqueeItems as $item)
                        <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold whitespace-nowrap shadow-sm {{ $item['style']['bg'] }}">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $item['style']['dot'] }}"></span>
                            <span>{{ $item['name'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- =================================================
         PATHWAYS / SOLUSI REKRUTMEN SECTION
    ================================================= -->
    <section id="tentang" class="py-16 sm:py-20 lg:py-24 bg-slate-50/80 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="lp-reveal max-w-2xl mx-auto text-center">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-100/80 text-brand-700 text-[11px] font-bold tracking-wider uppercase">
                    Langkah Mudah
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 tracking-tight">
                    Solusi Rekrutmen dalam Satu Pintu
                </h2>
                <p class="mt-3 text-sm sm:text-base text-slate-500 leading-relaxed">
                    Proses sederhana, transparan, dan terpusat tanpa perlu mencari peluang dari berbagai media sosial.
                </p>
            </div>

            <div class="mt-8 sm:mt-12 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 lg:gap-8">
                <!-- Card 1: Crew -->
                <article class="lp-reveal group min-w-0 flex flex-col bg-white rounded-2xl sm:rounded-3xl p-5 md:p-7 lg:p-8 border border-slate-200/80 hover:border-sky-300 shadow-sm hover:shadow-xl hover:shadow-sky-500/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal="left" data-reveal-delay="80">
                    <div class="flex items-center gap-3.5 sm:gap-4 pb-5 sm:pb-6 border-b border-slate-100">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold tracking-wider uppercase text-sky-600">Jalur Crew</span>
                            <h3 class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5 leading-snug">Untuk Crew Event</h3>
                        </div>
                    </div>

                    <ol class="mt-5 sm:mt-6 space-y-4 sm:space-y-5 flex-1">
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-sky-50 text-sky-600 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Temukan Event Sesuai Minat</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Pilih konser, expo, festival olahraga, hingga konferensi yang sesuai dengan minat dan jadwalmu.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-sky-50 text-sky-600 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Lamar Posisi dalam Sekali Klik</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Ajukan diri menggunakan profil dan CV digital tanpa perlu mengisi formulir berulang kali.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-sky-50 text-sky-600 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Bangun Portofolio Crew</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Dapatkan sertifikat resmi, perluas koneksi, dan bangun rekam jejak profesional sebagai Crew di industri event.</p>
                            </div>
                        </li>
                    </ol>

                    <a href="{{ $exploreEventsUrl }}" class="mt-6 sm:mt-7 pt-4 sm:pt-5 border-t border-slate-100 inline-flex items-center justify-between gap-2 text-xs sm:text-sm font-bold text-sky-600 hover:text-sky-700 transition-colors">
                        <span>Eksplorasi lowongan Crew</span>
                        <svg class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </article>

                <!-- Card 2: Event Organizer -->
                <article class="lp-reveal group min-w-0 flex flex-col bg-white rounded-2xl sm:rounded-3xl p-5 md:p-7 lg:p-8 border border-slate-200/80 hover:border-amber-300 shadow-sm hover:shadow-xl hover:shadow-amber-500/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal="right" data-reveal-delay="160">
                    <div class="flex items-center gap-3.5 sm:gap-4 pb-5 sm:pb-6 border-b border-slate-100">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-300">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold tracking-wider uppercase text-amber-600">Jalur Penyelenggara</span>
                            <h3 class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5 leading-snug">Untuk Event Organizer (EO)</h3>
                        </div>
                    </div>

                    <ol class="mt-5 sm:mt-6 space-y-4 sm:space-y-5 flex-1">
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-amber-50 text-amber-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Publikasikan Lowongan</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Tentukan divisi, kuota Crew, jadwal, lokasi pelaksanaan, serta fasilitas yang ditawarkan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-amber-50 text-amber-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Jangkau Crew yang Tepat</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Perkenalkan peluang acaramu kepada Crew terverifikasi sesuai keahlian lapangan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 sm:gap-3.5">
                            <span class="w-7 h-7 rounded-full bg-amber-50 text-amber-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 leading-snug">Kelola Seleksi Lebih Mudah</h4>
                                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Pantau pelamar, seleksi calon Crew, dan koordinasikan tim lapangan melalui satu dasbor terpadu.</p>
                            </div>
                        </li>
                    </ol>

                    <a href="{{ $createEventUrl }}" class="mt-6 sm:mt-7 pt-4 sm:pt-5 border-t border-slate-100 inline-flex items-center justify-between gap-2 text-xs sm:text-sm font-bold text-amber-600 hover:text-amber-700 transition-colors">
                        <span>Mulai pasang lowongan</span>
                        <svg class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </article>
            </div>
        </div>
    </section>

    <!-- =================================================
         FEATURED OPEN EVENTS SECTION
    ================================================= -->
    <section id="event" class="py-16 sm:py-20 lg:py-24 bg-white scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="lp-reveal flex flex-wrap items-end justify-between gap-3 sm:gap-4 mb-7 sm:mb-10">
                <div class="min-w-0 text-left">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-brand-700 text-[11px] font-bold tracking-wider uppercase">
                        Katalog Terbuka
                    </span>
                    <h2 class="mt-2.5 text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 tracking-tight">
                        Event Pilihan &amp; Terbuka
                    </h2>
                    <p class="mt-2 text-xs sm:text-base text-slate-500">
                        Peluang rekrutmen Crew event yang sedang aktif di VOLA.
                    </p>
                </div>

                <a href="{{ $exploreEventsUrl }}"
                   class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-brand-600 hover:text-brand-700 shrink-0 transition-colors">
                    <span>Lihat Semua Event</span>
                    <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6">
                @forelse ($events as $index => $event)
                    <article class="lp-reveal group min-w-0 flex flex-row lg:flex-col overflow-hidden bg-white rounded-xl sm:rounded-2xl border border-slate-200/80 hover:border-indigo-200 shadow-sm hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal-delay="{{ ($index % 3) * 90 }}">
                        <!-- Poster -->
                        <div class="relative overflow-hidden w-2/5 sm:w-[38%] lg:w-full lg:aspect-[16/9] bg-slate-100 shrink-0">
                            <img src="{{ $event->poster_thumb_url }}"
                                 @if ($event->poster_srcset)
                                     srcset="{{ $event->poster_srcset }}"
                                     sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                 @endif
                                 alt="Poster {{ $event->title }}"
                                 loading="lazy"
                                 width="800"
                                 height="450"
                                 onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>

                        <!-- Content Body -->
                        <div class="p-3.5 sm:p-5 flex flex-col flex-1 min-w-0">
                            <!-- Badge Row -->
                            <div class="flex items-center justify-between gap-2 mb-2 sm:mb-3 min-w-0">
                                <span class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[9px] sm:text-[11px] font-bold whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Open Recruitment</span>
                                </span>
                                <span class="text-[9px] sm:text-[10px] font-bold tracking-wider uppercase text-slate-400 truncate">
                                    {{ $event->category?->name ?? 'Event' }}
                                </span>
                            </div>

                            <!-- Details -->
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] sm:text-xs font-semibold text-slate-400 truncate">
                                    {{ $event->organizer?->organization_name ?? 'Penyelenggara VOLA' }}
                                </p>
                                <h3 class="mt-0.5 sm:mt-1 text-sm sm:text-base lg:text-lg font-bold text-slate-900 leading-snug line-clamp-2 group-hover:text-brand-600 transition-colors">
                                    {{ $event->title }}
                                </h3>

                                <div class="mt-2.5 sm:mt-4 space-y-1.5 sm:space-y-2 text-[11px] sm:text-xs text-slate-600">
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
                                    class="mt-3.5 sm:mt-5 w-full inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 sm:py-2.5 rounded-lg sm:rounded-xl bg-indigo-50 hover:bg-brand-600 text-brand-700 hover:text-white text-xs font-bold transition-all duration-200 cursor-pointer">
                                <span>Lihat Detail</span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="lp-reveal col-span-full py-14 px-6 rounded-3xl border border-dashed border-slate-200 bg-slate-50/70 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-brand-600 flex items-center justify-center mx-auto mb-3 text-xl">✦</div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">Event baru sedang dipersiapkan</h3>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500 max-w-md mx-auto">Belum ada event terbuka saat ini. Silakan kembali lagi untuk menemukan peluang terbaru.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- =================================================
         INSIGHTS / PUSAT WAWASAN CREW EVENT
    ================================================= -->
    <section id="wawasan" class="py-16 sm:py-20 lg:py-24 bg-[#FFFBEB] border-y border-amber-200/60 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="lp-reveal max-w-2xl mx-auto text-center">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase">
                    Pusat Edukasi
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 tracking-tight">
                    Pusat Wawasan Crew Event
                </h2>
                <p class="mt-3 text-sm sm:text-base text-slate-600">
                    Tips praktis, panduan lapangan, dan kisah inspiratif untuk memulai perjalananmu sebagai Crew di industri event.
                </p>
            </div>

            <div class="mt-8 sm:mt-12 grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6">
                <article class="lp-reveal group min-w-0 flex flex-row lg:flex-col overflow-hidden bg-white rounded-xl sm:rounded-2xl border border-amber-200/70 shadow-sm hover:shadow-xl hover:shadow-amber-900/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal-delay="0">
                    <div class="overflow-hidden w-2/5 sm:w-[38%] lg:w-full lg:aspect-[16/10] bg-slate-100 shrink-0">
                        <img src="{{ asset('images/dashboard-crew/green-marathon.webp').'?v=20261126' }}"
                             alt="Tips membangun CV Crew event"
                             loading="lazy"
                             width="800"
                             height="500"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>
                    <div class="p-3.5 sm:p-5 lg:p-6 flex flex-col flex-1 min-w-0">
                        <span class="self-start inline-flex px-2.5 py-0.5 sm:py-1 rounded-full bg-indigo-50 text-brand-700 text-[9px] sm:text-[10px] font-bold tracking-wider uppercase">
                            Tips Karir
                        </span>
                        <h3 class="mt-2 sm:mt-3 text-xs sm:text-base font-bold text-slate-900 leading-snug line-clamp-3 group-hover:text-brand-600 transition-colors">
                            Cara Bikin CV Crew Event yang Langsung Dilirik Promotor
                        </h3>
                        <p class="mt-1.5 sm:mt-2 text-[11px] sm:text-sm text-slate-500 leading-relaxed flex-1 line-clamp-3">
                            Kenali keterampilan operasional dasar, tonjolkan pengalaman kepanitiaan, dan susun portofolio digital yang ringkas namun kuat.
                        </p>
                        <div class="mt-3 sm:mt-5 pt-2.5 sm:pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[10px] sm:text-xs">
                            <span class="text-slate-400 font-medium">3 menit baca</span>
                            <button type="button"
                                    @click="$dispatch('open-public-article', { key: 'cv-crew' })"
                                    class="inline-flex items-center gap-1 font-bold text-brand-600 hover:text-brand-700 cursor-pointer">
                                <span>Baca selengkapnya</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </div>
                </article>

                <article class="lp-reveal group min-w-0 flex flex-row lg:flex-col overflow-hidden bg-white rounded-xl sm:rounded-2xl border border-amber-200/70 shadow-sm hover:shadow-xl hover:shadow-amber-900/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal-delay="100">
                    <div class="overflow-hidden w-2/5 sm:w-[38%] lg:w-full lg:aspect-[16/10] bg-slate-100 shrink-0">
                        <img src="{{ asset('images/dashboard-crew/tech-summit.webp').'?v=20261126' }}"
                             alt="Kisah perjalanan Crew menjadi koordinator lapangan"
                             loading="lazy"
                             width="800"
                             height="500"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>
                    <div class="p-3.5 sm:p-5 lg:p-6 flex flex-col flex-1 min-w-0">
                        <span class="self-start inline-flex px-2.5 py-0.5 sm:py-1 rounded-full bg-amber-100/80 text-amber-800 text-[9px] sm:text-[10px] font-bold tracking-wider uppercase">
                            Kisah Sukses
                        </span>
                        <h3 class="mt-2 sm:mt-3 text-xs sm:text-base font-bold text-slate-900 leading-snug line-clamp-3 group-hover:text-brand-600 transition-colors">
                            Dari Crew ke Koordinator Lapangan: Pengalaman Nyata di Event
                        </h3>
                        <p class="mt-1.5 sm:mt-2 text-[11px] sm:text-sm text-slate-500 leading-relaxed flex-1 line-clamp-3">
                            Pengalaman langsung di lapangan melatih komunikasi cepat, kepemimpinan tim, serta kemampuan beradaptasi di situasi dinamis.
                        </p>
                        <div class="mt-3 sm:mt-5 pt-2.5 sm:pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[10px] sm:text-xs">
                            <span class="text-slate-400 font-medium">4 menit baca</span>
                            <button type="button"
                                    @click="$dispatch('open-public-article', { key: 'koordinator-lapangan' })"
                                    class="inline-flex items-center gap-1 font-bold text-brand-600 hover:text-brand-700 cursor-pointer">
                                <span>Baca selengkapnya</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </div>
                </article>

                <article class="lp-reveal group min-w-0 flex flex-row lg:flex-col overflow-hidden bg-white rounded-xl sm:rounded-2xl border border-amber-200/70 shadow-sm hover:shadow-xl hover:shadow-amber-900/10 hover:-translate-y-1.5 transition-all duration-300" data-reveal-delay="180">
                    <div class="overflow-hidden w-2/5 sm:w-[38%] lg:w-full lg:aspect-[16/10] bg-slate-100 shrink-0">
                        <img src="{{ asset('images/dashboard-crew/java-jazz.webp').'?v=20261126' }}"
                             alt="Persiapan hari H festival musik agar tertib dan lancar"
                             loading="lazy"
                             width="800"
                             height="500"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>
                    <div class="p-3.5 sm:p-5 lg:p-6 flex flex-col flex-1 min-w-0">
                        <span class="self-start inline-flex px-2.5 py-0.5 sm:py-1 rounded-full bg-emerald-50 text-emerald-700 text-[9px] sm:text-[10px] font-bold tracking-wider uppercase">
                            Info EO
                        </span>
                        <h3 class="mt-2 sm:mt-3 text-xs sm:text-base font-bold text-slate-900 leading-snug line-clamp-3 group-hover:text-brand-600 transition-colors">
                            Persiapan Hari-H Festival agar Berlangsung Aman &amp; Tertib
                        </h3>
                        <p class="mt-1.5 sm:mt-2 text-[11px] sm:text-sm text-slate-500 leading-relaxed flex-1 line-clamp-3">
                            Perencanaan kuota per divisi, briefing alur komunikasi, dan pembagian peran yang jelas membantu acara berjalan mulus.
                        </p>
                        <div class="mt-3 sm:mt-5 pt-2.5 sm:pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[10px] sm:text-xs">
                            <span class="text-slate-400 font-medium">5 menit baca</span>
                            <button type="button"
                                    @click="$dispatch('open-public-article', { key: 'persiapan-hari-h' })"
                                    class="inline-flex items-center gap-1 font-bold text-brand-600 hover:text-brand-700 cursor-pointer">
                                <span>Baca selengkapnya</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- =================================================
         TESTIMONIALS / KESAN PENGUJI BETA KAMI
    ================================================= -->
    <section class="py-16 sm:py-20 lg:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="lp-reveal max-w-2xl mx-auto text-center">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-brand-700 text-[11px] font-bold tracking-wider uppercase">
                    Testimoni Pengguna
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 tracking-tight">
                    Kesan Penguji Beta Kami
                </h2>
                <p class="mt-3 text-sm sm:text-base text-slate-500">
                    Pengalaman nyata dari pegiat event dan mitra awal yang telah mencoba platform VOLA.
                </p>
            </div>

            <div class="mt-8 sm:mt-12 max-w-4xl mx-auto grid grid-cols-2 gap-3 sm:gap-6">
                <article class="lp-reveal min-w-0 flex flex-col justify-between bg-white rounded-xl sm:rounded-2xl p-3.5 sm:p-7 border border-slate-200/80 shadow-sm hover:shadow-lg hover:border-indigo-200 hover:-translate-y-1 transition-all duration-300" data-reveal="left" data-reveal-delay="80">
                    <div>
                        <div class="flex items-center gap-0.5 sm:gap-1 text-amber-400 mb-2.5 sm:mb-4" aria-label="5 dari 5 bintang">
                            @for ($s = 0; $s < 5; $s++)
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                            @endfor
                        </div>
                        <p class="text-[11px] sm:text-sm text-slate-700 leading-relaxed italic">
                            "Sistem pencariannya simpel dan mempermudah pencarian lowongan event yang sedang aktif tanpa harus bolak-balik media sosial."
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-100 flex items-center gap-2 sm:gap-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-indigo-100 text-brand-700 font-bold text-xs sm:text-sm flex items-center justify-center shrink-0">Z</div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">Zaim</p>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">Penguji Internal</p>
                        </div>
                    </div>
                </article>

                <article class="lp-reveal min-w-0 flex flex-col justify-between bg-white rounded-xl sm:rounded-2xl p-3.5 sm:p-7 border border-slate-200/80 shadow-sm hover:shadow-lg hover:border-amber-200 hover:-translate-y-1 transition-all duration-300" data-reveal="right" data-reveal-delay="160">
                    <div>
                        <div class="flex items-center gap-0.5 sm:gap-1 text-amber-400 mb-2.5 sm:mb-4" aria-label="5 dari 5 bintang">
                            @for ($s = 0; $s < 5; $s++)
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                            @endfor
                        </div>
                        <p class="text-[11px] sm:text-sm text-slate-700 leading-relaxed italic">
                            "Alur pendaftarannya rapi dan tidak membingungkan, sangat potensial untuk membantu koordinasi Crew sejak tahap seleksi."
                        </p>
                    </div>
                    <div class="mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-100 flex items-center gap-2 sm:gap-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-amber-100 text-amber-800 font-bold text-xs sm:text-sm flex items-center justify-center shrink-0">T</div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">Tri</p>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">Perwakilan Mitra EO</p>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- =================================================
         GRADIENT CTA BANNER
    ================================================= -->
    <section class="pb-16 sm:pb-20 lg:pb-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="lp-reveal relative overflow-hidden rounded-3xl px-6 py-9 sm:px-10 sm:py-11 lg:px-14 lg:py-14 bg-gradient-to-r from-sky-500 via-brand-600 to-violet-600 text-white shadow-2xl shadow-indigo-600/25 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 lg:gap-7" data-reveal="scale">
                <!-- Decorative Shapes -->
                <div class="pointer-events-none absolute -top-24 right-1/4 w-72 h-72 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-10 w-64 h-64 rounded-full bg-sky-300/20 blur-2xl" aria-hidden="true"></div>

                <div class="relative z-10 max-w-xl">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-[10px] font-bold tracking-widest uppercase text-indigo-100">
                        Untuk Penyelenggara Event
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight leading-tight">
                        Siap Menggelar Event Besar Anda?
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-indigo-100/90 leading-relaxed">
                        Publikasikan lowongan Crew sekarang dan temukan Crew terbaik untuk menyukseskan acara Anda.
                    </p>
                </div>

                <a href="{{ $createEventUrl }}"
                   class="lp-btn-shimmer group relative z-10 inline-flex items-center justify-center gap-2 px-5 sm:px-6 py-3.5 sm:py-4 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 text-xs sm:text-sm font-extrabold shadow-lg shadow-amber-900/20 hover:-translate-y-0.5 transition-all shrink-0 self-start md:self-center">
                    <span>Daftarkan Event Sekarang</span>
                    <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </div>
    </section>
</main>

<!-- Modal Detail Event (Bergaya Admin) -->
<x-public-event-modal />

<!-- Modal Baca Artikel Pusat Wawasan -->
<div x-data="{
        articles: @js($insightArticles),
        activeArticle: null,
        openArticle(key) {
            if (!key || !this.articles[key]) return;
            this.activeArticle = this.articles[key];
            this.$dispatch('open-modal', 'public-article-modal');
        }
    }"
    @open-public-article.window="openArticle($event.detail.key)">
    <x-modal name="public-article-modal" :show="false" maxWidth="2xl" zIndex="50">
        <template x-if="activeArticle">
            <div class="p-5 flex flex-col flex-1 min-h-0 overflow-hidden font-sans">
                <!-- Header -->
                <div class="pb-3 border-b border-gray-100 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase"
                                  :class="activeArticle.badgeClass"
                                  x-text="activeArticle.badge"></span>
                            <span class="text-[11px] font-medium text-gray-400" x-text="activeArticle.readTime"></span>
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-gray-900 mt-1.5 leading-snug"
                            x-text="activeArticle.title"></h2>
                    </div>
                </div>

                <!-- Scrollable Content -->
                <div class="space-y-4 text-xs sm:text-sm text-slate-600 flex-1 overflow-y-auto overscroll-y-contain min-h-0 py-3.5 pr-1 custom-scrollbar">
                    <div class="overflow-hidden rounded-xl aspect-[16/9] bg-slate-100 border border-slate-200/70">
                        <img :src="activeArticle.image"
                             :alt="activeArticle.title"
                             x-on:error="if (activeArticle) $el.src = '{{ asset('images/event-placeholder.svg') }}'"
                             class="w-full h-full object-cover">
                    </div>

                    <p class="leading-relaxed text-slate-700 font-medium" x-text="activeArticle.intro"></p>

                    <div class="space-y-3">
                        <template x-for="point in activeArticle.points" :key="point.heading">
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900" x-text="point.heading"></h3>
                                <p class="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="point.body"></p>
                            </div>
                        </template>
                    </div>

                    <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-xs sm:text-sm text-indigo-900 leading-relaxed"
                         x-text="activeArticle.closing"></div>
                </div>

                <!-- Footer -->
                <div class="pt-3 border-t border-gray-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 shrink-0">
                    <button type="button"
                            @click="$dispatch('close-modal', 'public-article-modal')"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700 transition-colors">
                        Tutup
                    </button>
                    <a :href="activeArticle.ctaUrl"
                       class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-colors">
                        <span x-text="activeArticle.ctaLabel"></span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </div>
            </div>
        </template>
    </x-modal>
</div>

<!-- =================================================
     FOOTER (Reusable Component)
================================================= -->
<x-footer />

<script>
(() => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const progressBar = document.getElementById('lp-scroll-progress');
    const desktopLinks = Array.from(document.querySelectorAll('#lp-navigation a[href^="#"]'));
    const mobileLinks = Array.from(document.querySelectorAll('#lp-mobile-nav a[href^="#"]'));
    const allNavLinks = [...desktopLinks, ...mobileLinks];
    const sectionIds = ['beranda', 'tentang', 'event', 'wawasan'];
    const sections = sectionIds.map((id) => document.getElementById(id)).filter(Boolean);

    let navTargetSectionId = null;
    let navLockTimer = null;

    const setActiveSection = (activeId) => {
        desktopLinks.forEach((link) => {
            const active = link.getAttribute('href') === `#${activeId}`;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        mobileLinks.forEach((link) => {
            const active = link.getAttribute('href') === `#${activeId}`;
            link.classList.toggle('bg-indigo-50', active);
            link.classList.toggle('text-brand-600', active);
            link.classList.toggle('bg-slate-50/80', !active);
            link.classList.toggle('text-slate-700', !active);
        });
    };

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

    // Directional Scroll-Reveal with automatic stagger delay
    const revealItems = Array.from(document.querySelectorAll('.lp-reveal'));
    let revealObserver = null;
    const revealInViewport = () => {
        const vh = window.innerHeight;
        revealItems.forEach((el) => {
            if (el.classList.contains('is-visible')) return;
            const rect = el.getBoundingClientRect();
            if (rect.top < vh - 30 && rect.bottom > 30) {
                revealElement(el, revealObserver);
            }
        });
    };

    if ('IntersectionObserver' in window && !prefersReduced) {
        revealObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                if (navTargetSectionId) {
                    const parentSection = el.closest('section[id]');
                    if (!parentSection || parentSection.id !== navTargetSectionId) {
                        return;
                    }
                }
                revealElement(el, obs);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });

        revealItems.forEach((el) => revealObserver.observe(el));
    } else {
        revealItems.forEach((el) => el.classList.add('is-visible'));
    }

    const releaseNavLock = () => {
        navTargetSectionId = null;
        if (navLockTimer) {
            clearTimeout(navLockTimer);
            navLockTimer = null;
        }
        revealInViewport();
    };

    allNavLinks.forEach((link) => {
        link.addEventListener('click', () => {
            const href = link.getAttribute('href');
            if (!href || !href.startsWith('#')) return;
            const targetId = href.slice(1);
            if (!sectionIds.includes(targetId)) return;

            navTargetSectionId = targetId;
            setActiveSection(targetId);

            if (navLockTimer) {
                clearTimeout(navLockTimer);
            }
            navLockTimer = setTimeout(() => {
                const targetSection = document.getElementById(targetId);
                if (targetSection) {
                    targetSection.querySelectorAll('.lp-reveal').forEach((el) => revealElement(el, revealObserver));
                }
                releaseNavLock();
            }, 950);
        });
    });

    const cancelLockOnManualInput = () => {
        if (navTargetSectionId) {
            releaseNavLock();
        }
    };
    window.addEventListener('wheel', cancelLockOnManualInput, { passive: true });
    window.addEventListener('touchstart', cancelLockOnManualInput, { passive: true });

    let ticking = false;
    const onScroll = () => {
        const scrollTop = window.scrollY;
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);

        if (progressBar) {
            progressBar.style.width = `${Math.min(100, (scrollTop / maxScroll) * 100)}%`;
        }

        if (navTargetSectionId) {
            const targetSection = document.getElementById(navTargetSectionId);
            if (targetSection) {
                const dist = Math.abs(targetSection.getBoundingClientRect().top - 80);
                if (dist <= 36) {
                    targetSection.querySelectorAll('.lp-reveal').forEach((el) => revealElement(el, revealObserver));
                    releaseNavLock();
                }
            }
            ticking = false;
            return;
        }

        const marker = scrollTop + 180;
        let currentId = sections[0]?.id || 'beranda';
        sections.forEach((section) => {
            if (section.offsetTop <= marker) {
                currentId = section.id;
            }
        });
        if (window.innerHeight + scrollTop >= document.documentElement.scrollHeight - 16) {
            currentId = sections[sections.length - 1]?.id || currentId;
        }
        setActiveSection(currentId);
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(onScroll);
            ticking = true;
        }
    }, { passive: true });
    onScroll();

    // Animated Stat Counters on Hero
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
                const duration = 900;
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
        }, { threshold: 0.4 });
        counters.forEach((el) => counterObserver.observe(el));
    }

    // Seamless Marquee Fill (avoid empty gaps on ultra-wide screens)
    const marqueeTrack = document.getElementById('lp-marquee-track');
    const baseGroup = marqueeTrack?.querySelector('.lp-marquee-group');
    if (marqueeTrack && baseGroup && baseGroup.children.length > 0) {
        const fillMarquee = () => {
            marqueeTrack.querySelectorAll('[data-marquee-clone="true"]').forEach((node) => node.remove());
            let safety = 0;
            while (marqueeTrack.scrollWidth < window.innerWidth * 2.2 && safety < 8) {
                for (let i = 0; i < 2; i++) {
                    const clone = baseGroup.cloneNode(true);
                    clone.setAttribute('aria-hidden', 'true');
                    clone.dataset.marqueeClone = 'true';
                    marqueeTrack.appendChild(clone);
                }
                safety++;
            }
            marqueeTrack.style.animationDuration = `${Math.max(24, marqueeTrack.scrollWidth / 75)}s`;
        };
        fillMarquee();
        let resizeQueued = false;
        window.addEventListener('resize', () => {
            if (resizeQueued) return;
            resizeQueued = true;
            requestAnimationFrame(() => {
                fillMarquee();
                resizeQueued = false;
            });
        });
    }
})();
</script>
</body>
</html>
