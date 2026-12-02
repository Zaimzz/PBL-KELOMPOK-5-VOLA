@php
    $isHomePage = request()->routeIs('home');
    $sectionHref = static fn (string $hash): string => $isHomePage ? "#{$hash}" : route('home')."#{$hash}";
    $exploreEventsUrl = auth('web')->check() ? route('search.index') : route('events.public.index');
    $createEventUrl = auth('eo')->check() ? route('eo.events.create') : route('register', ['role' => 'eo']);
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

            <!-- Untuk Crew -->
            <div class="lg:col-span-3 min-w-0">
                <h3 class="text-[9px] sm:text-xs font-bold tracking-wide sm:tracking-wider uppercase text-slate-900 leading-tight">Untuk Crew</h3>
                <ul class="mt-2.5 sm:mt-4 space-y-1.5 sm:space-y-2.5 text-[10px] sm:text-xs lg:text-sm text-slate-500">
                    <li><a href="{{ $exploreEventsUrl }}" class="hover:text-brand-600 transition-colors">Cari Event</a></li>
                    <li><a href="{{ route('register', ['role' => 'volunteer']) }}" class="hover:text-brand-600 transition-colors">Daftar Crew</a></li>
                    <li><a href="{{ $sectionHref('wawasan') }}" class="hover:text-brand-600 transition-colors">Pusat Wawasan</a></li>
                </ul>
            </div>

            <!-- Untuk Penyelenggara -->
            <div class="lg:col-span-3 min-w-0">
                <h3 class="text-[9px] sm:text-xs font-bold tracking-wide sm:tracking-wider uppercase text-slate-900 leading-tight">Untuk Penyelenggara</h3>
                <ul class="mt-2.5 sm:mt-4 space-y-1.5 sm:space-y-2.5 text-[10px] sm:text-xs lg:text-sm text-slate-500">
                    <li><a href="{{ $createEventUrl }}" class="hover:text-brand-600 transition-colors">Pasang Lowongan Event</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-brand-600 transition-colors">Kelola Rekrutmen</a></li>
                    <li><a href="{{ $sectionHref('tentang') }}" class="hover:text-brand-600 transition-colors">Cara Kerja VOLA</a></li>
                </ul>
            </div>

            <!-- Perusahaan -->
            <div class="lg:col-span-2 min-w-0">
                <h3 class="text-[9px] sm:text-xs font-bold tracking-wide sm:tracking-wider uppercase text-slate-900 leading-tight">Perusahaan</h3>
                <ul class="mt-2.5 sm:mt-4 space-y-1.5 sm:space-y-2.5 text-[10px] sm:text-xs lg:text-sm text-slate-500">
                    <li><a href="{{ $sectionHref('tentang') }}" class="hover:text-brand-600 transition-colors">Tentang VOLA</a></li>
                    <li><a href="{{ $sectionHref('wawasan') }}" class="hover:text-brand-600 transition-colors">Edukasi Crew</a></li>
                    <li><a href="{{ $sectionHref('beranda') }}" class="hover:text-brand-600 transition-colors">Kembali ke Atas ↑</a></li>
                </ul>
            </div>
        </div>

        <div class="pt-5 sm:pt-6 border-t border-slate-100 text-center text-[10px] sm:text-xs text-slate-400">
            <p>© {{ date('Y') }} VOLA Platform Rekrutmen Crew Indonesia. All rights reserved.</p>
        </div>
    </div>
</footer>
