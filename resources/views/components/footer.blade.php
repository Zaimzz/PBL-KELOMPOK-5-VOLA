@props([
    'variant' => 'public',
])

@php
    $isHomePage = request()->routeIs('home');
    $sectionHref = static fn (string $hash): string => $isHomePage ? "#{$hash}" : route('home')."#{$hash}";
    $exploreEventsUrl = auth('crew')->check() ? route('search.index') : route('events.public.index');
    $createEventUrl = auth('eo')->check() ? route('eo.events.create') : route('register', ['role' => 'eo']);
@endphp

@if ($variant === 'crew' || $variant === 'eo' || $variant === 'admin')
    @php
        $homeLink = match ($variant) {
            'eo' => route('eo.dashboard'),
            'admin' => route('admin.dashboard'),
            default => route('dashboard'),
        };
        $portalLabel = match ($variant) {
            'eo' => 'Portal Event Organizer Indonesia',
            'admin' => 'Portal Administrator VOLA',
            default => 'Portal Event Crew Indonesia',
        };
        $tagline = match ($variant) {
            'eo' => 'Kelola event. Temukan crew terbaik.',
            'admin' => 'Jaga kualitas kurasi. Kawal ekosistem event.',
            default => 'Temukan peluang. Bangun pengalaman.',
        };
        $quickLinks = match ($variant) {
            'eo' => [
                ['label' => 'Event Saya', 'href' => route('eo.events.index')],
                ['label' => 'Pendaftar', 'href' => route('eo.applicants.index')],
                ['label' => 'Koordinasi Crew', 'href' => route('eo.crew.index')],
                ['label' => 'Tagihan', 'href' => route('eo.billing.index')],
            ],
            'admin' => [
                ['label' => 'Verifikasi EO', 'href' => route('admin.eo-verifications')],
                ['label' => 'Review Event', 'href' => route('admin.review-events.index')],
                ['label' => 'Event Aktif', 'href' => route('admin.active-events.index')],
                ['label' => 'Transaksi', 'href' => route('admin.transactions.index')],
            ],
            default => [
                ['label' => 'Cari Event', 'href' => route('search.index')],
                ['label' => 'Lamaran Saya', 'href' => route('applications.index')],
                ['label' => 'Event Saya', 'href' => route('my-events.index')],
            ],
        };
    @endphp

    <footer {{ $attributes->merge(['class' => 'border-t border-gray-200/70 bg-white/85 backdrop-blur-sm px-4 sm:px-6 lg:px-8 py-4 sm:py-5 font-sans']) }}>
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ $homeLink }}" class="inline-flex items-center origin-left scale-90 shrink-0" aria-label="VOLA Beranda">
                    <x-vola-logo />
                </a>
                <span class="text-slate-300 hidden sm:inline" aria-hidden="true">&bull;</span>
                <span class="text-xs font-medium text-slate-500 truncate">{{ $portalLabel }}</span>
            </div>

            <nav aria-label="Navigasi cepat footer" class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium text-slate-500">
                @foreach ($quickLinks as $link)
                    <a href="{{ $link['href'] }}" class="hover:text-brand-600 transition-colors whitespace-nowrap">{{ $link['label'] }}</a>
                @endforeach
                <button type="button"
                        onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex items-center gap-1 text-slate-500 hover:text-brand-600 transition-colors cursor-pointer whitespace-nowrap">
                    <span>Ke Atas &uarr;</span>
                </button>
            </nav>
        </div>

        <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] text-slate-400">
            <p>&copy; {{ date('Y') }} VOLA Platform Rekrutmen Crew Indonesia. All rights reserved.</p>
            <p class="font-medium text-slate-400">{{ $tagline }}</p>
        </div>
    </footer>
@else
    @php
        $publicColumns = [
            [
                'span' => 'lg:col-span-3',
                'heading' => 'Untuk Crew',
                'links' => [
                    ['label' => 'Cari Event', 'href' => $exploreEventsUrl],
                    ['label' => 'Daftar Crew', 'href' => route('register', ['role' => 'volunteer'])],
                    ['label' => 'Berita & Kegiatan', 'href' => $sectionHref('berita')],
                ],
            ],
            [
                'span' => 'lg:col-span-3',
                'heading' => 'Untuk Penyelenggara',
                'links' => [
                    ['label' => 'Pasang Lowongan Event', 'href' => $createEventUrl],
                    ['label' => 'Kelola Rekrutmen', 'href' => route('login')],
                    ['label' => 'Cara Kerja VOLA', 'href' => $sectionHref('tentang')],
                ],
            ],
            [
                'span' => 'lg:col-span-2',
                'heading' => 'Perusahaan',
                'links' => [
                    ['label' => 'Tentang VOLA', 'href' => $sectionHref('tentang')],
                    ['label' => 'Berita EO', 'href' => $sectionHref('berita')],
                    ['label' => 'Kembali ke Atas ↑', 'href' => $sectionHref('beranda')],
                ],
            ],
        ];
    @endphp

    <footer {{ $attributes->merge(['class' => 'bg-white border-t border-slate-100 pt-10 sm:pt-14 pb-7 sm:pb-8 font-sans']) }}>
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="grid grid-cols-[1.15fr_0.9fr_1.15fr_0.85fr] lg:grid-cols-12 gap-x-2.5 sm:gap-x-6 lg:gap-x-10 pb-8 sm:pb-12 text-left">
                <!-- Brand -->
                <div class="lg:col-span-4 min-w-0">
                    <a href="{{ route('home') }}" class="inline-flex items-center origin-left scale-[0.76] sm:scale-100" aria-label="VOLA Beranda">
                        <x-vola-logo />
                    </a>
                    <p class="mt-2.5 sm:mt-4 text-[10px] sm:text-xs lg:text-sm text-slate-500 leading-snug sm:leading-relaxed max-w-xs">
                        Sentralisasi informasi dan rekrutmen Crew event untuk seluruh Indonesia.
                    </p>
                    <p class="mt-2 sm:mt-3 text-[9px] sm:text-xs font-semibold text-slate-400 leading-snug">
                        Temukan peluang. Bangun pengalaman.
                    </p>
                </div>

                @foreach ($publicColumns as $column)
                    <div class="{{ $column['span'] }} min-w-0">
                        <h3 class="text-[9px] sm:text-xs font-bold tracking-wide sm:tracking-wider uppercase text-slate-900 leading-tight">{{ $column['heading'] }}</h3>
                        <ul class="mt-2.5 sm:mt-4 space-y-1.5 sm:space-y-2.5 text-[10px] sm:text-xs lg:text-sm text-slate-500">
                            @foreach ($column['links'] as $link)
                                <li>
                                    <a href="{{ $link['href'] }}" class="hover:text-brand-600 transition-colors">{{ $link['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="pt-5 sm:pt-6 border-t border-slate-100 text-center text-[10px] sm:text-xs text-slate-400">
                <p>© {{ date('Y') }} VOLA Platform Rekrutmen Crew Indonesia. All rights reserved.</p>
            </div>
        </div>
    </footer>
@endif
