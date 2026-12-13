<x-layouts.admin title="Event Aktif">

    <!-- Hero Event Aktif -->
    <section class="crew-reveal relative z-20 rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-5 sm:p-7 shadow-sm mb-6">
        <div class="pointer-events-none absolute inset-0 rounded-3xl overflow-hidden" aria-hidden="true">
            <div class="absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse"></div>
            <div class="absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse"></div>
        </div>

        <div class="relative z-10 space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Direktori Platform &bull; Event Publik</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                        Event
                        <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                            Aktif
                        </span>
                    </h1>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                        Direktori seluruh event yang sedang berlangsung atau telah dipublikasikan di platform VOLA.
                    </p>
                </div>

                <!-- Ringkasan Metrik Event Aktif -->
                <div id="admin-metrics-container" class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 shrink-0">
                    <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-indigo-50 text-brand-600 border border-indigo-100 inline-flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Total Event Aktif</p>
                            <p class="text-sm font-extrabold text-slate-900 tabular-nums mt-0.5">{{ number_format($stats['total_active'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 inline-flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Crew Terdaftar</p>
                            <p class="text-sm font-extrabold text-sky-700 tabular-nums mt-0.5">{{ number_format($stats['registered_volunteers'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="col-span-2 sm:col-span-1 bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 inline-flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Buka Pendaftaran</p>
                            <p class="text-sm font-extrabold text-amber-700 tabular-nums mt-0.5">{{ number_format($stats['open_registration'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search & Filter Terintegrasi -->
            <form id="admin-filter-container" action="{{ route('admin.active-events.index') }}" method="GET"
                  class="pt-4 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center gap-2.5">
                @if (request('sort'))
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if (request('direction'))
                    <input type="hidden" name="direction" value="{{ request('direction') }}">
                @endif
                <div class="flex-1 min-w-0 bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <div class="relative flex items-center">
                        <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0" />
                        </svg>
                        <input type="text" name="search" value="{{ request('search') }}"
                               aria-label="Cari event aktif"
                               placeholder="Cari event"
                               data-responsive-placeholders='["Cari nama event aktif, lokasi kota, atau penyelenggara", "Cari judul event, lokasi, atau EO", "Cari nama event, kota, atau EO", "Cari event atau EO", "Cari event"]'
                               class="w-full pl-10 pr-4 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
                    </div>
                </div>

                <!-- 2 Dropdown Filter & Reset Sebaris -->
                <div class="flex flex-nowrap items-center gap-2 w-full lg:w-auto shrink-0">
                    @php
                        $catOptions = [['value' => 'all', 'label' => 'Semua Kategori']];
                        foreach ($categories as $category) {
                            $catOptions[] = [
                                'value' => (string) $category->id,
                                'label' => $category->name,
                            ];
                        }
                    @endphp
                    <div x-data="{
                        open: false,
                        selected: '{{ (string) request('category', 'all') }}',
                        options: {{ \Illuminate\Support\Js::from($catOptions) }},
                        get selectedLabel() {
                            const found = this.options.find(item => item.value === this.selected);
                            return found ? found.label : 'Semua Kategori';
                        },
                        select(val) {
                            this.selected = val;
                            this.open = false;
                            $nextTick(() => { window.adminSubmitForm(this.$refs.hiddenCategory.form); });
                        }
                    }" class="relative flex-1 min-w-0 sm:w-44 lg:flex-none shrink-0" @click.away="open = false">

                        <input type="hidden" name="category" :value="selected" x-ref="hiddenCategory">

                        <button type="button" @click="open = !open"
                                class="w-full flex items-center justify-between gap-2 px-3 sm:px-3.5 py-2.5 bg-white hover:bg-slate-50 border border-slate-200/90 rounded-2xl text-xs sm:text-sm text-slate-700 font-semibold shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all text-left cursor-pointer">
                            <span class="truncate" x-text="selectedLabel"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="{ 'rotate-180 text-brand-600': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-200/90 rounded-2xl shadow-xl z-50 max-h-60 overflow-y-auto"
                             style="display: none;" x-cloak>
                            <template x-for="item in options" :key="item.value">
                                <button type="button" @click="select(item.value)"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                        :class="selected === item.value ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span x-text="item.label" class="truncate"></span>
                                    <svg x-show="selected === item.value" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div x-data="{
                        open: false,
                        selected: '{{ request('status', 'active') }}',
                        options: {
                            'active': 'Event Aktif',
                            'all': 'Semua Status',
                            'buka_rekrutmen': 'Buka Rekrutmen',
                            'ditutup': 'Ditutup',
                            'sedang_berjalan': 'Sedang Berjalan',
                            'selesai': 'Selesai'
                        },
                        select(val) {
                            this.selected = val;
                            this.open = false;
                            $nextTick(() => { window.adminSubmitForm(this.$refs.hiddenStatus.form); });
                        }
                    }" class="relative flex-1 min-w-0 sm:w-44 lg:flex-none shrink-0" @click.away="open = false">

                        <input type="hidden" name="status" :value="selected" x-ref="hiddenStatus">

                        <button type="button" @click="open = !open"
                                class="w-full flex items-center justify-between gap-2 px-3 sm:px-3.5 py-2.5 bg-white hover:bg-slate-50 border border-slate-200/90 rounded-2xl text-xs sm:text-sm text-slate-700 font-semibold shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all text-left cursor-pointer">
                            <span class="truncate" x-text="options[selected] || 'Event Aktif'"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="{ 'rotate-180 text-brand-600': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-200/90 rounded-2xl shadow-xl z-50 overflow-hidden"
                             style="display: none;" x-cloak>
                            <template x-for="(label, key) in options" :key="key">
                                <button type="button" @click="select(key)"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                        :class="selected === key ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span x-text="label"></span>
                                    <svg x-show="selected === key" class="w-4 h-4 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    @php
                        $hasActiveFilter = (request('search') && trim(request('search')) !== '')
                            || (request('category') && request('category') !== 'all')
                            || (request('status') && request('status') !== 'all');
                    @endphp

                    @if($hasActiveFilter)
                        <a href="{{ route('admin.active-events.index') }}"
                           data-reset="true"
                           x-data="{ resetting: false }"
                           @click="resetting = true"
                           class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0">
                            <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                                 :class="{ 'animate-spin text-brand-600': resetting }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <!-- Active Events Container (Alpine.js State for Detail Modal) -->
    <div id="admin-content-container" x-data="activeEventsManager()" class="w-full max-w-full min-w-0 space-y-6">

        <!-- Tabel Direktori Event Aktif -->
        <div class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden w-full max-w-full min-w-0">
            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Direktori Event Aktif</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500">Pantau progres kuota rekrutmen, jadwal, dan penyelenggara event</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[11px] font-bold">
                    {{ number_format($events->total(), 0, ',', '.') }} Event
                </span>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="table-fixed w-full min-w-[1020px] text-left border-collapse">
                    <thead>
                        <tr class="bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-white text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-indigo-100/80">
                            <x-sortable-table-heading class="border-r-0 py-3.5 px-5 sm:px-6 w-[21%] font-bold" label="Nama Event" column="title" :current-sort="$currentSort ?? null" :current-direction="$currentDirection ?? 'asc'" />
                            <th class="py-3.5 px-5 w-[14%] whitespace-nowrap">Penyelenggara</th>
                            <th class="py-3.5 px-5 w-[11%] text-center whitespace-nowrap">Kategori</th>
                            <x-sortable-table-heading class="border-r-0 py-3.5 px-5 w-[14%] font-bold" label="Tanggal & Lokasi" column="start_date" :current-sort="$currentSort ?? null" :current-direction="$currentDirection ?? 'asc'" />
                            <x-sortable-table-heading class="border-r-0 py-3.5 px-5 w-[13%] font-bold text-center" label="Total Crew" column="accepted_crew_count" :current-sort="$currentSort ?? null" :current-direction="$currentDirection ?? 'asc'" />
                            <x-sortable-table-heading class="border-r-0 py-3.5 px-3 w-[15%] font-bold text-center" label="Status" column="status" :current-sort="$currentSort ?? null" :current-direction="$currentDirection ?? 'asc'" />
                            <th class="py-3.5 px-3 w-[12%] text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/75 text-sm">
                        @forelse($events as $event)
                            @php
                                $totalQuota = $event->positions ? $event->positions->sum('quota') : 0;
                                $acceptedVolunteers = $event->positions
                                    ? $event->positions->sum(fn($p) => $p->applications->count())
                                    : 0;
                                $progressPercent =
                                    $totalQuota > 0 ? min(100, round(($acceptedVolunteers / $totalQuota) * 100)) : 0;

                                $today = now()->toDateString();
                                $isFinished =
                                    $event->status === \App\Enums\EventStatus::Finished ||
                                    ($event->end_date && $event->end_date->toDateString() < $today);

                                $isRegOpen =
                                    $event->status === \App\Enums\EventStatus::Active &&
                                    (!$event->end_date || $event->end_date->toDateString() >= $today) &&
                                    (!$event->registration_deadline ||
                                        $event->registration_deadline->toDateString() >= $today);

                                if ($isFinished) {
                                    $statusType = 'selesai';
                                    $statusText = 'Selesai';
                                } elseif ($isRegOpen) {
                                    $statusType = 'buka_rekrutmen';
                                    $statusText = 'Buka Rekrutmen';
                                } elseif ($event->status === \App\Enums\EventStatus::Closed) {
                                    $statusType = 'ditutup';
                                    $statusText = 'Ditutup';
                                } else {
                                    $statusType = 'sedang_berjalan';
                                    $statusText = 'Sedang Berjalan';
                                }

                                $eventYear = $event->start_date ? $event->start_date->format('Y') : now()->format('Y');
                                $eventCode = 'ID: EVT-' . $eventYear . '-' . str_pad($event->id, 4, '0', STR_PAD_LEFT);
                            @endphp
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <!-- Nama Event & ID -->
                                <td class="py-4 px-5 sm:px-6">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($event->poster_path)
                                            <button type="button"
                                                onclick="window.openAdminLightbox('{{ $event->poster_url }}', '{{ addslashes($event->title) }}', 'Poster Event • {{ addslashes($event->organizer->organization_name ?? 'Penyelenggara') }}', 'image')"
                                                class="w-11 h-11 rounded-xl bg-slate-900 overflow-hidden shrink-0 shadow-xs relative group/poster cursor-pointer ring-1 ring-black/5 hover:ring-2 hover:ring-brand-500 hover:scale-105 transition-all duration-150"
                                                title="Lihat Poster Event">
                                                <img src="{{ $event->poster_thumb_url }}"
                                                    alt="{{ $event->title }}" width="44" height="44" loading="lazy" decoding="async"
                                                    class="w-full h-full object-cover group-hover/poster:brightness-90 transition-all duration-200"
                                                    onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.parentElement.removeAttribute('onclick'); this.parentElement.removeAttribute('title'); this.parentElement.classList.remove('cursor-pointer', 'hover:ring-2', 'hover:ring-brand-500', 'hover:scale-105');">
                                                <div class="hidden w-full h-full bg-gradient-to-br from-indigo-900 to-slate-900 flex items-center justify-center text-brand-300 font-bold text-xs">
                                                    {{ strtoupper(substr($event->title, 0, 2)) }}
                                                </div>
                                                <div
                                                    class="absolute inset-0 bg-slate-950/20 opacity-0 group-hover/poster:opacity-100 flex items-center justify-center transition-opacity duration-150">
                                                    <svg class="w-4 h-4 text-white drop-shadow-sm" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7" />
                                                    </svg>
                                                </div>
                                            </button>
                                        @else
                                            <div
                                                class="w-11 h-11 rounded-xl bg-gradient-to-br from-indigo-900 to-slate-900 flex items-center justify-center text-brand-300 font-bold text-xs shrink-0 shadow-xs">
                                                {{ strtoupper(substr($event->title, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <h3 class="font-bold text-gray-900 text-sm leading-snug truncate" title="{{ $event->title }}">
                                                {{ $event->title }}</h3>
                                            <p class="text-xs font-semibold text-brand-600 mt-0.5 truncate">{{ $eventCode }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Penyelenggara -->
                                <td class="py-4 px-5">
                                    <div class="font-bold text-gray-900 text-sm truncate" title="{{ $event->organizer->organization_name ?? 'Penyelenggara' }}">
                                        {{ $event->organizer->organization_name ?? 'Penyelenggara' }}
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5 truncate">
                                        {{ $event->organizer->organization_type ?? 'EO Terverifikasi' }}
                                    </div>
                                </td>

                                <!-- Kategori -->
                                <td class="py-4 px-5 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center justify-center mx-auto px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-brand-700 max-w-full truncate">
                                        {{ $event->category?->name ?? 'Umum' }}
                                    </span>
                                </td>

                                <!-- Tanggal & Lokasi -->
                                <td class="py-4 px-5">
                                    <div class="text-xs font-bold text-gray-800 whitespace-nowrap">
                                        @if ($event->start_date && $event->end_date && !$event->start_date->equalTo($event->end_date))
                                            {{ $event->start_date->translatedFormat('d') }} –
                                             {{ $event->end_date->translatedFormat('d M Y') }}
                                        @elseif($event->start_date)
                                            {{ $event->start_date->translatedFormat('d M Y') }}
                                        @else
                                            -
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1 text-xs text-gray-500 mt-0.5 min-w-0">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="truncate">{{ $event->city ?: $event->location }}</span>
                                    </div>
                                </td>

                                <!-- Total Crew & Progress Bar -->
                                <td class="py-4 px-5 text-center">
                                    <div class="flex items-center justify-center gap-1.5 text-xs font-bold mb-1.5">
                                        <span
                                            class="truncate {{ $progressPercent >= 100 ? 'text-emerald-700' : 'text-gray-800' }}">
                                            {{ $acceptedVolunteers }}/{{ $totalQuota }} Crew
                                            @if ($progressPercent >= 100)
                                                <span class="text-[10px] text-emerald-600 font-semibold">(Penuh)</span>
                                            @endif
                                        </span>
                                        <span
                                            class="shrink-0 {{ $progressPercent >= 100 ? 'text-emerald-600' : 'text-gray-600' }}">{{ $progressPercent }}%</span>
                                    </div>
                                    <!-- Dynamic Progress Bar -->
                                    <div class="w-full max-w-[110px] mx-auto bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full transition-all duration-500 {{ $statusType === 'selesai' ? 'bg-gray-400' : ($progressPercent >= 100 ? 'bg-emerald-500' : 'bg-brand-600') }}"
                                            style="width: {{ $progressPercent }}%"></div>
                                    </div>
                                </td>

                                <!-- Status Badge -->
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center">
                                        @if ($statusType === 'buka_rekrutmen')
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-sky-600 shrink-0"></span>
                                                Buka Rekrutmen
                                            </span>
                                        @elseif($statusType === 'sedang_berjalan')
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 shrink-0"></span>
                                                Sedang Berjalan
                                            </span>
                                        @elseif($statusType === 'ditutup')
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                Ditutup
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                Selesai
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center">
                                        <button type="button" x-on:click="openDetailModal({{ $event->id }})"
                                            class="inline-flex items-center justify-center gap-1 px-3 py-1.5 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl shadow-2xs transition-all cursor-pointer active:scale-95">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Detail</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-5 sm:px-6 text-center">
                                    <x-empty-state title="Tidak ada event aktif ditemukan"
                                        description="Tidak ada data event aktif yang sesuai dengan kata kunci pencarian atau filter yang dipilih." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($events->total() > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40">
                    {{ $events->withQueryString()->links('components.pagination') }}
                </div>
            @endif
        </div>

        <!-- ============================================== -->
        <!-- MODAL DETAIL EVENT AKTIF (COMPACT ANTI-SCROLL) -->
        <!-- ============================================== -->
        <x-modal name="active-event-detail-modal" :show="false" maxWidth="2xl" zIndex="40">
            <div class="p-5 flex flex-col flex-1 min-h-0 overflow-hidden">
                <template x-if="loading">
                    <div class="py-12 text-center text-gray-400 my-auto">
                        <svg class="w-8 h-8 animate-spin mx-auto text-brand-600 mb-2.5" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-xs font-medium text-gray-600">Memuat detail event aktif...</p>
                    </div>
                </template>

                <template x-if="!loading && hasError">
                    <div class="py-10 text-center space-y-3.5 my-auto">
                        <div
                            class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">Gagal Memuat Detail Event</h4>
                            <p class="text-xs text-gray-500 mt-0.5" x-text="errorMessage"></p>
                        </div>
                        <div>
                            <button type="button" @click="openDetailModal(currentEventId)"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Coba Lagi
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="!loading && !hasError && currentEvent">
                    <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                        <!-- Modal Header -->
                        <div class="pb-3 border-b border-gray-100 shrink-0">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold text-brand-600 bg-indigo-50 border border-indigo-200/70 px-2.5 py-0.5 rounded-full"
                                    x-text="currentEvent.event_code"></span>
                                <h2 class="text-base sm:text-lg font-extrabold text-gray-900 mt-1.5 truncate"
                                    x-text="currentEvent.title"></h2>
                                <p class="text-xs text-gray-500 truncate"
                                    x-text="'Penyelenggara: ' + currentEvent.organizer_name"></p>
                            </div>
                        </div>

                        <!-- Grid Details (Compact Internal Body) -->
                        <div class="space-y-3 text-xs flex-1 overflow-y-auto overscroll-y-contain min-h-0 py-3 pr-1">
                            <!-- Pratinjau Poster Event -->
                            <div class="rounded-xl overflow-hidden border border-gray-200/80 bg-gray-50 shadow-2xs">
                                <div class="px-3 py-2 bg-gray-50/90 border-b border-gray-100 flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        Poster Event
                                    </span>
                                    <template x-if="currentEvent.has_poster && currentEvent.poster_url && !posterLoadFailed">
                                        <span class="text-[10px] text-brand-600 font-semibold flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7"/>
                                            </svg>
                                            Klik untuk memperbesar
                                        </span>
                                    </template>
                                </div>

                                <div class="relative h-40 sm:h-48 bg-slate-900 flex items-center justify-center overflow-hidden group/modalposter">
                                    <!-- Skeleton Loader selagi gambar dimuat -->
                                    <template x-if="currentEvent.has_poster && currentEvent.poster_url && posterLoading">
                                        <div class="absolute inset-0 bg-slate-800 animate-pulse flex items-center justify-center z-10">
                                            <svg class="w-6 h-6 text-slate-500 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                            </svg>
                                        </div>
                                    </template>

                                    <!-- Gambar Poster (Tersedia & Berhasil Dimuat) -->
                                    <template x-if="currentEvent.has_poster && currentEvent.poster_url && !posterLoadFailed">
                                        <div class="w-full h-full relative cursor-pointer"
                                             @click="window.openAdminLightbox(currentEvent.poster_url, currentEvent.title, 'Poster Event • ' + (currentEvent.organizer_name || 'Penyelenggara'), 'image')"
                                             title="Klik untuk memperbesar poster">
                                            <img :src="currentEvent.poster_url"
                                                 :alt="currentEvent.title"
                                                 x-on:load="posterLoading = false; posterLoadFailed = false"
                                                 x-on:error="posterLoading = false; posterLoadFailed = true"
                                                 class="w-full h-full object-cover group-hover/modalposter:scale-105 transition-transform duration-300">
                                            <!-- Overlay Hover Action -->
                                            <div class="absolute inset-0 bg-slate-950/30 opacity-0 group-hover/modalposter:opacity-100 transition-opacity flex items-center justify-center z-20">
                                                <span class="px-3.5 py-1.5 rounded-xl bg-slate-900/75 text-white font-bold text-xs backdrop-blur-md border border-white/20 flex items-center gap-1.5 shadow-lg">
                                                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7"/>
                                                    </svg>
                                                    Perbesar Poster
                                                </span>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Fallback Jika Gambar Gagal Dimuat atau Belum Diunggah -->
                                    <template x-if="!currentEvent.has_poster || !currentEvent.poster_url || posterLoadFailed">
                                        <div class="w-full h-full bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 flex flex-col items-center justify-center p-4 text-center">
                                            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-slate-400 mb-1.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </div>
                                            <p class="text-xs font-bold text-slate-200" x-text="posterLoadFailed ? 'Gagal Memuat Poster' : 'Poster Belum Diunggah'"></p>
                                            <p class="text-[11px] text-slate-400 mt-0.5" x-text="posterLoadFailed ? 'Tautan berkas poster tidak dapat diakses atau rusak.' : 'Pihak EO belum menyertakan berkas visual poster.'"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-gray-50 p-3 rounded-xl border border-gray-100">
                                <div>
                                    <span class="text-[11px] text-gray-400 font-medium">Kategori</span>
                                    <p class="font-bold text-gray-900 text-xs mt-0.5" x-text="currentEvent.category">
                                    </p>
                                </div>
                                <div>
                                    <span class="text-[11px] text-gray-400 font-medium">Status Event</span>
                                    <p class="font-bold text-gray-900 text-xs mt-0.5"
                                        x-text="currentEvent.status_badge"></p>
                                </div>
                                <div>
                                    <span class="text-[11px] text-gray-400 font-medium">Pelaksanaan</span>
                                    <p class="font-bold text-gray-900 text-xs mt-0.5"
                                        x-text="currentEvent.start_date + ' – ' + currentEvent.end_date"></p>
                                </div>
                                <div>
                                    <span class="text-[11px] text-gray-400 font-medium">Batas Registrasi</span>
                                    <p class="font-bold text-gray-900 text-xs mt-0.5"
                                        x-text="currentEvent.registration_deadline"></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-[11px] text-gray-400 font-medium">Lokasi</span>
                                    <p class="font-bold text-gray-900 text-xs mt-0.5"
                                        x-text="currentEvent.full_location"></p>
                                </div>
                            </div>

                            <!-- Deskripsi Singkat -->
                            <div>
                                <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Deskripsi
                                    Event</h4>
                                <p class="text-xs text-gray-600 leading-relaxed max-h-16 overflow-y-auto pr-1"
                                    x-text="currentEvent.description"></p>
                            </div>

                            <!-- Kuota & Posisi Crew -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Kebutuhan
                                        Crew</h4>
                                    <span class="text-xs font-bold text-brand-600"
                                        x-text="currentEvent.accepted_count + ' / ' + currentEvent.total_quota + ' Terisi (' + currentEvent.progress_percent + '%)'"></span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    <template x-for="pos in currentEvent.positions" :key="pos.name">
                                        <div
                                            class="p-2 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between">
                                            <span class="text-xs font-semibold text-gray-800"
                                                x-text="pos.name"></span>
                                            <span class="text-xs font-bold text-brand-600"
                                                x-text="pos.filled + ' / ' + pos.quota + ' Kuota'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Benefit -->
                            <template x-if="currentEvent.benefits && currentEvent.benefits.length > 0">
                                <div class="bg-emerald-50/80 border border-emerald-100 rounded-xl p-2.5">
                                    <h4 class="text-[11px] font-bold text-emerald-800 mb-0.5">Benefit Crew</h4>
                                    <p class="text-xs text-emerald-700" x-text="currentEvent.benefits.join(', ')"></p>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end shrink-0">
                            <button type="button" @click="$dispatch('close')"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </x-modal>

    </div>

    <!-- Alpine.js Manager Script -->
    <script>
        function activeEventsManager() {
            return {
                currentEvent: null,
                loading: false,
                hasError: false,
                errorMessage: '',
                currentEventId: null,
                posterLoading: false,
                posterLoadFailed: false,

                async openDetailModal(eventId) {
                    this.currentEventId = eventId;
                    this.loading = true;
                    this.hasError = false;
                    this.errorMessage = '';
                    this.currentEvent = null;
                    this.posterLoading = true;
                    this.posterLoadFailed = false;
                    this.$dispatch('open-modal', 'active-event-detail-modal');

                    try {
                        const response = await fetch(`/admin/active-events/${eventId}`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!response.ok) {
                            throw new Error('Gagal memuat rincian event (HTTP ' + response.status + ')');
                        }

                        this.currentEvent = await response.json();
                        this.posterLoading = Boolean(this.currentEvent.has_poster && this.currentEvent.poster_url);
                    } catch (error) {
                        console.error('Gagal memuat detail event aktif:', error);
                        this.hasError = true;
                        this.errorMessage = error.message || 'Gagal memuat detail event aktif.';
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>

</x-layouts.admin>