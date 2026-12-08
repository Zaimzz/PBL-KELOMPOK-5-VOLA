<x-layouts.crew title="Cari Event - VOLA">
@php
    $locationOptions = collect($locations)->map(fn ($loc) => [
        'value' => $loc === 'Semua Lokasi' ? '' : $loc,
        'label' => $loc,
    ])->values()->all();
    $positionOptions = ['Liaison Officer', 'Usher & Registrasi', 'Dokumentasi & Media', 'Acara & Stage', 'Konsumsi & Logistik'];
@endphp

<div id="crew-content-container"
     x-data="crewSearchCatalog({
        events: {{ Js::from($allEventsData) }},
        hasServerFilters: {{ $hasServerFilters ? 'true' : 'false' }},
        query: {{ Js::from($query) }},
        category: {{ Js::from($category ?: 'Semua') }},
        location: {{ Js::from($location) }},
        position: {{ Js::from(array_values((array) $position)) }},
        sort: {{ Js::from($sort ?: 'terdekat') }},
        page: {{ (int) $page }},
        perPage: {{ (int) $perPage }},
        resetUrl: {{ Js::from(route('search.index')) }}
     })"
     class="w-full space-y-6">

    <!-- Hero Pencarian Event -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#4F46E5] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#4F46E5]"></span>
                    </span>
                    <span>Katalog Lowongan Crew</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Temukan <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Event Terbuka</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">Cari event dan posisi volunteer yang paling cocok dengan minat, jadwal, dan keahlianmu.</p>
            </div>

            <!-- Kolom Pencarian Event -->
            <div class="pt-4 border-t border-indigo-100/80">
                <div class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                    <form @submit.prevent class="flex items-center">
                        <div class="relative flex-1 flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input
                                type="text"
                                name="q"
                                x-model="searchQuery"
                                @input="handleSearchInput()"
                                placeholder="Cari event atau posisi crew"
                                class="w-full pl-10 pr-10 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent"
                            >
                            <div class="absolute right-2 flex items-center" x-show="searchQuery.trim() !== ''" x-cloak>
                                <button type="button"
                                        @click="clearSearch()"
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

    <div class="grid grid-cols-1 lg:grid-cols-[276px_minmax(0,1fr)] gap-6 items-start">
        <!-- Panel Filter Event -->
        <aside class="w-full lg:sticky lg:top-20 z-30">
            <div class="crew-reveal crew-card-interactive bg-white border border-slate-200/85 rounded-3xl shadow-sm relative">
                <div class="pointer-events-none absolute inset-0 rounded-3xl overflow-hidden" aria-hidden="true">
                    <div class="absolute -right-10 -bottom-10 w-40 h-40 rounded-full bg-indigo-50/90 blur-xl"></div>
                </div>

                <div class="relative z-10 px-5 py-4 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-amber-50/35 rounded-t-3xl">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 leading-tight">Filter Event</h3>
                                <p class="text-[11px] text-slate-500 truncate">Sesuaikan minatmu</p>
                            </div>
                        </div>

                        <button type="button"
                                x-show="hasSidebarFilters"
                                x-cloak
                                @click="resetAll()"
                                class="group inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-brand-700 border border-indigo-200/70 hover:bg-brand-600 hover:text-white transition shrink-0 cursor-pointer">
                            <svg class="w-3 h-3 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <div class="relative z-10 p-5 space-y-5">
                    <div>
                        <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">Kategori</p>
                        <div class="grid grid-cols-1 min-[400px]:grid-cols-2 gap-2">
                            @foreach($categories as $cat)
                                <button type="button"
                                        @click="selectCategory(@js($cat))"
                                        :class="selectedCategory === @js($cat)
                                            ? 'bg-[#4F46E5] text-white border-[#4F46E5] shadow-sm shadow-indigo-500/20'
                                            : 'bg-slate-100/90 text-slate-700 border-slate-100 hover:bg-indigo-50 hover:text-[#4F46E5]'"
                                        class="w-full px-3 py-1.5 rounded-full text-xs font-semibold text-center truncate transition-all duration-200 active:scale-95 cursor-pointer border">
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5">Lokasi</p>
                        <div x-data="{
                                open: false,
                                options: @js($locationOptions),
                                get selectedLabel() {
                                    const found = this.options.find(item => item.value === selectedLocation);
                                    return found ? found.label : 'Semua Lokasi';
                                },
                                pick(val) {
                                    selectLocation(val);
                                    this.open = false;
                                }
                            }"
                            class="relative"
                            @click.away="open = false">

                            <button type="button"
                                    @click="open = !open"
                                    aria-haspopup="listbox"
                                    :aria-expanded="open"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-50/70 hover:bg-white border border-slate-200 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all text-left cursor-pointer">
                                <span class="truncate" x-text="selectedLabel"></span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                     :class="{ 'rotate-180 text-brand-600': open }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="item in options" :key="item.value">
                                    <button type="button"
                                            @click="pick(item.value)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                            :class="selectedLocation === item.value ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate" x-text="item.label"></span>
                                        <svg x-show="selectedLocation === item.value" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5">Posisi Volunteer</p>
                        <div class="space-y-1.5">
                            @foreach($positionOptions as $pos)
                                <label :class="selectedPositions.includes(@js($pos)) ? 'bg-indigo-50/70 border-indigo-200/80 text-brand-700 font-semibold' : 'border-transparent hover:bg-slate-50 text-slate-700'"
                                       class="flex items-center gap-2.5 px-2.5 py-2 -mx-1 rounded-xl border cursor-pointer group transition-colors">
                                    <input type="checkbox"
                                           value="{{ $pos }}"
                                           x-model="selectedPositions"
                                           @change="onPositionChange()"
                                           class="w-4 h-4 text-[#4F46E5] border-slate-300 rounded focus:ring-[#4F46E5] focus:ring-offset-0 cursor-pointer">
                                    <span class="text-xs sm:text-sm leading-tight">{{ $pos }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Area Hasil Event -->
        <div class="min-w-0 space-y-4">
            <div class="crew-reveal relative z-20 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900">
                            <span x-text="clientDirty ? totalFiltered : {{ $totalEvents }}">{{ $totalEvents }}</span> Event Ditemukan
                        </h2>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[11px] font-bold rounded-full">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                            </span>
                            Aktif
                        </span>
                    </div>

                    <!-- Dropdown Urutan Hasil -->
                    <div class="flex items-center gap-2 text-xs sm:text-sm">
                        <span class="text-slate-500 font-medium">Urutkan:</span>
                        <div x-data="{
                                open: false,
                                options: {
                                    'terdekat': 'Batas Waktu Terdekat',
                                    'terbaru': 'Terbaru',
                                    'terpopuler': 'Terpopuler'
                                },
                                pick(val) {
                                    selectSort(val);
                                    this.open = false;
                                }
                            }"
                            class="relative w-full sm:w-auto sm:min-w-[195px]"
                            @click.away="open = false">
                            <button type="button"
                                    @click="open = !open"
                                    aria-haspopup="listbox"
                                    :aria-expanded="open"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 shadow-2xs transition-all text-left cursor-pointer">
                                <span class="truncate" x-text="options[sortBy] || 'Batas Waktu Terdekat'"></span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                     :class="{ 'rotate-180 text-brand-600': open }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                 class="absolute right-0 left-0 sm:left-auto sm:w-56 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 overflow-hidden"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="(label, key) in options" :key="key">
                                    <button type="button"
                                            @click="pick(key)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                            :class="sortBy === key ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span x-text="label"></span>
                                        <svg x-show="sortBy === key" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chip Filter Aktif -->
                <div x-show="hasActiveFilters" x-cloak class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mr-1">Filter Aktif:</span>

                    <button type="button"
                            x-show="searchQuery.trim() !== ''"
                            @click="clearSearch()"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white text-brand-700 border border-indigo-200/80 text-xs font-semibold hover:bg-indigo-50 shadow-2xs transition-colors cursor-pointer">
                        <span x-text="'&quot;' + searchQuery.trim() + '&quot;'"></span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <button type="button"
                            x-show="selectedCategory && selectedCategory !== 'Semua'"
                            @click="selectCategory('Semua')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white text-brand-700 border border-indigo-200/80 text-xs font-semibold hover:bg-indigo-50 shadow-2xs transition-colors cursor-pointer">
                        <span x-text="'Kategori: ' + selectedCategory"></span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <button type="button"
                            x-show="selectedLocation !== ''"
                            @click="selectLocation('')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white text-brand-700 border border-indigo-200/80 text-xs font-semibold hover:bg-indigo-50 shadow-2xs transition-colors cursor-pointer">
                        <span x-text="'Lokasi: ' + selectedLocation"></span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>

                    <template x-for="pos in selectedPositions" :key="pos">
                        <button type="button"
                                @click="removePosition(pos)"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white text-brand-700 border border-indigo-200/80 text-xs font-semibold hover:bg-indigo-50 shadow-2xs transition-colors cursor-pointer">
                            <span x-text="'Posisi: ' + pos"></span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </template>

                    <button type="button"
                            @click="resetAll()"
                            class="ml-auto text-xs font-bold text-slate-500 hover:text-brand-600 transition-colors cursor-pointer">
                        Hapus Semua
                    </button>
                </div>
            </div>

            <!-- Daftar Event Awal -->
            <div x-show="!clientDirty">
                @if($paginatedEvents->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($paginatedEvents as $event)
                            @php
                                $slotLabel = $event['slot_label'] ?? null;
                                $slotType = $event['slot_type'] ?? 'default';

                                if (! $slotLabel) {
                                    if ($event['days_left'] <= 10) {
                                        $slotType = 'urgent';
                                        $slotLabel = 'Sisa '.$event['days_left'].' Hari';
                                    } elseif ($event['position_count'] > 0) {
                                        $slotType = 'position';
                                        $slotLabel = $event['position_count'].' '.($event['position_count'] === 1 ? 'Posisi' : 'Slot');
                                    } else {
                                        $slotType = 'default';
                                        $slotLabel = 'Seleksi Interview';
                                    }
                                }

                                $slotPillClass = match ($slotType) {
                                    'urgent' => 'text-amber-700 bg-amber-50 border-amber-200/70',
                                    'position' => 'text-brand-700 bg-indigo-50 border-indigo-200/70',
                                    default => 'text-slate-600 bg-slate-100 border-slate-200/80',
                                };
                            @endphp

                            <div class="crew-reveal crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">
                                <div class="relative h-36 w-full overflow-hidden bg-slate-100 shrink-0">
                                    <img src="{{ $event['image'] }}" alt="{{ $event['title'] }}"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1511578314322-379afb476865?w=800';">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent"></div>
                                    <div class="absolute top-3 left-3">
                                        <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                            {{ $event['category'] }}
                                        </span>
                                    </div>
                                    <div class="absolute top-3 right-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm bg-emerald-700 text-white">
                                            <span class="relative flex h-1.5 w-1.5">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                            </span>
                                            <span>{{ $event['status_badge'] }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="p-4 flex flex-col flex-1">
                                    <h3 class="text-sm font-bold text-slate-900 mb-1 line-clamp-2 group-hover:text-brand-600 transition-colors">
                                        {{ $event['title'] }}
                                    </h3>

                                    <div class="flex items-center gap-1.5 mb-2.5">
                                        <span class="text-xs text-slate-600 truncate">{{ $event['organizer'] }}</span>
                                        @if($event['is_verified'])
                                            <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                            </svg>
                                        @endif
                                    </div>

                                    <div class="space-y-1 mb-3">
                                        <div class="flex items-center gap-2 text-xs text-slate-500">
                                            <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>{{ $event['date'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-xs text-slate-500">
                                            <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="truncate">{{ $event['location'] }}</span>
                                        </div>
                                    </div>

                                    <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5 mb-3 flex-1">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <p class="text-[11px] font-bold text-slate-700">Posisi Dibuka :</p>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0 {{ $slotPillClass }}">
                                                {{ $slotLabel }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 line-clamp-2">{{ $event['positions'] }}</p>
                                    </div>

                                    <a href="{{ route('events.detail', ['event' => $event['id'], 'from' => 'search']) }}"
                                       class="group/btn w-full py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] text-xs font-bold rounded-xl hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-95">
                                        <span>Lihat Detail Event</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($totalPages > 1)
                        <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-slate-200/85 rounded-2xl px-4 py-3 shadow-sm">
                            <p class="text-xs sm:text-sm text-slate-500">
                                Menampilkan <strong class="font-bold text-slate-700">{{ (($page - 1) * $perPage) + 1 }}–{{ min($page * $perPage, $totalEvents) }}</strong> dari <strong class="font-bold text-slate-700">{{ $totalEvents }}</strong> event
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($page > 1)
                                    <button type="button"
                                            @click="goToPage({{ $page - 1 }})"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-indigo-50 hover:text-brand-600 border border-slate-200/80 rounded-xl transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                                        </svg>
                                        <span>Sebelumnya</span>
                                    </button>
                                @endif
                                @for($i = 1; $i <= $totalPages; $i++)
                                    <button type="button"
                                            @click="goToPage({{ $i }})"
                                            class="w-8 h-8 flex items-center justify-center text-xs rounded-xl border transition cursor-pointer
                                            {{ $i === $page ? 'bg-brand-600 border-brand-600 text-white font-bold shadow-xs' : 'bg-white border-slate-200/80 text-slate-600 hover:bg-indigo-50 hover:text-brand-600 hover:border-indigo-200' }}">
                                        {{ $i }}
                                    </button>
                                @endfor
                                @if($page < $totalPages)
                                    <button type="button"
                                            @click="goToPage({{ $page + 1 }})"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-indigo-50 hover:text-brand-600 border border-slate-200/80 rounded-xl transition cursor-pointer">
                                        <span>Selanjutnya</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                @else
                    <div class="crew-reveal text-center py-14 px-6 bg-white rounded-2xl border border-dashed border-slate-200 shadow-sm">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Event yang Sesuai</h3>
                        <p class="text-xs text-slate-500 mb-5 max-w-md mx-auto">Coba longgarkan pilihan filter atau ganti kata kunci pencarian untuk menemukan event terbuka lainnya.</p>
                        <button type="button"
                                @click="resetAll()"
                                class="lp-btn-shimmer group inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all active:scale-95 cursor-pointer">
                            <span>Reset Semua Filter</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                @endif
            </div>

            <!-- Daftar Event Dinamis -->
            <div x-show="clientDirty" x-cloak>
                <div x-show="totalFiltered > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <template x-for="event in pagedEvents" :key="event.id">
                        <div class="crew-card-interactive bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-sm flex flex-col group">
                            <div class="relative h-36 w-full overflow-hidden bg-slate-100 shrink-0">
                                <img :src="event.image"
                                     :alt="event.title"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1511578314322-379afb476865?w=800';">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent"></div>
                                <div class="absolute top-3 left-3">
                                    <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20"
                                          x-text="event.category"></span>
                                </div>
                                <div class="absolute top-3 right-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full shadow-sm bg-emerald-700 text-white">
                                        <span class="relative flex h-1.5 w-1.5">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                        </span>
                                        <span x-text="event.status_badge"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="p-4 flex flex-col flex-1">
                                <h3 class="text-sm font-bold text-slate-900 mb-1 line-clamp-2 group-hover:text-brand-600 transition-colors"
                                    x-text="event.title"></h3>

                                <div class="flex items-center gap-1.5 mb-2.5">
                                    <span class="text-xs text-slate-600 truncate" x-text="event.organizer"></span>
                                    <svg x-show="event.is_verified" class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>

                                <div class="space-y-1 mb-3">
                                    <div class="flex items-center gap-2 text-xs text-slate-500">
                                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span x-text="event.date"></span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-slate-500">
                                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span class="truncate" x-text="event.location"></span>
                                    </div>
                                </div>

                                <div class="bg-slate-50 border border-slate-100 rounded-xl p-2.5 mb-3 flex-1">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <p class="text-[11px] font-bold text-slate-700">Posisi Dibuka :</p>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0"
                                              :class="event.slot_type === 'urgent'
                                                  ? 'text-amber-700 bg-amber-50 border-amber-200/70'
                                                  : (event.slot_type === 'position'
                                                      ? 'text-brand-700 bg-indigo-50 border-indigo-200/70'
                                                      : 'text-slate-600 bg-slate-100 border-slate-200/80')"
                                              x-text="event.slot_label"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 line-clamp-2" x-text="event.positions"></p>
                                </div>

                                <a :href="event.detail_url"
                                   class="group/btn w-full py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] text-xs font-bold rounded-xl hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-95">
                                    <span>Lihat Detail</span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Paginasi -->
                <div x-show="totalPages > 1"
                     class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-slate-200/85 rounded-2xl px-4 py-3 shadow-sm">
                    <p class="text-xs sm:text-sm text-slate-500">
                        Menampilkan <strong class="font-bold text-slate-700" x-text="rangeStart + '–' + rangeEnd"></strong> dari <strong class="font-bold text-slate-700" x-text="totalFiltered"></strong> event
                    </p>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                x-show="currentPage > 1"
                                @click="goToPage(currentPage - 1)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-indigo-50 hover:text-brand-600 border border-slate-200/80 rounded-xl transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>Sebelumnya</span>
                        </button>
                        <template x-for="pageNum in totalPages" :key="pageNum">
                            <button type="button"
                                    @click="goToPage(pageNum)"
                                    :class="pageNum === currentPage
                                        ? 'bg-brand-600 border-brand-600 text-white font-bold shadow-xs'
                                        : 'bg-white border-slate-200/80 text-slate-600 hover:bg-indigo-50 hover:text-brand-600 hover:border-indigo-200'"
                                    class="w-8 h-8 flex items-center justify-center text-xs rounded-xl border transition cursor-pointer"
                                    x-text="pageNum"></button>
                        </template>
                        <button type="button"
                                x-show="currentPage < totalPages"
                                @click="goToPage(currentPage + 1)"
                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-indigo-50 hover:text-brand-600 border border-slate-200/80 rounded-xl transition cursor-pointer">
                            <span>Selanjutnya</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Empty State Hasil Filter -->
                <div x-show="totalFiltered === 0"
                     class="text-center py-14 px-6 bg-white rounded-2xl border border-dashed border-slate-200 shadow-sm">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Event yang Sesuai</h3>
                    <p class="text-xs text-slate-500 mb-5 max-w-md mx-auto">Coba longgarkan pilihan filter atau ganti kata kunci pencarian untuk menemukan event terbuka lainnya.</p>
                    <button type="button"
                            @click="resetAll()"
                            class="lp-btn-shimmer group inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs hover:-translate-y-0.5 transition-all active:scale-95 cursor-pointer">
                        <span>Reset Semua Filter</span>
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function crewSearchCatalog(config) {
        return {
            allEvents: config.events || [],
            hasServerFilters: Boolean(config.hasServerFilters),
            resetUrl: config.resetUrl || '/search',
            clientDirty: false,
            searchQuery: config.query || '',
            selectedCategory: config.category || 'Semua',
            selectedLocation: config.location || '',
            selectedPositions: Array.isArray(config.position) ? config.position : [],
            sortBy: config.sort || 'terdekat',
            currentPage: config.page || 1,
            perPage: config.perPage || 6,

            get hasSidebarFilters() {
                return (this.selectedCategory && this.selectedCategory !== 'Semua')
                    || this.selectedLocation !== ''
                    || this.selectedPositions.length > 0;
            },

            get hasActiveFilters() {
                return this.searchQuery.trim() !== '' || this.hasSidebarFilters;
            },

            get filteredEvents() {
                const q = this.searchQuery.trim().toLowerCase();
                const cat = (this.selectedCategory || 'Semua').toLowerCase();
                const loc = (this.selectedLocation || '').trim().toLowerCase();
                const positions = (this.selectedPositions || []).map((p) => p.toLowerCase());

                return this.allEvents.filter((event) => {
                    if (q !== '' && !(event.search_text || '').includes(q)) {
                        return false;
                    }

                    if (cat !== '' && cat !== 'semua' && cat !== 'semua kategori') {
                        const eventCat = (event.category || '').toLowerCase();
                        if (!eventCat.includes(cat)) {
                            return false;
                        }
                    }

                    if (loc !== '' && loc !== 'semua lokasi') {
                        const eventLoc = (event.location || '').toLowerCase();
                        if (!eventLoc.includes(loc)) {
                            return false;
                        }
                    }

                    if (positions.length > 0) {
                        const posText = (event.positions || '').toLowerCase();
                        const posList = Array.isArray(event.position_names) ? event.position_names : [];
                        const matched = positions.some((p) => posText.includes(p) || posList.some((name) => name.includes(p)));
                        if (!matched) {
                            return false;
                        }
                    }

                    return true;
                });
            },

            get sortedEvents() {
                const list = [...this.filteredEvents];
                if (this.sortBy.includes('baru')) {
                    return list.sort((a, b) => (b.published_ts || 0) - (a.published_ts || 0));
                }
                if (this.sortBy.includes('populer')) {
                    return list.sort((a, b) => (b.position_count || 0) - (a.position_count || 0));
                }
                return list.sort((a, b) => (a.deadline_ts || 0) - (b.deadline_ts || 0));
            },

            get totalFiltered() {
                return this.sortedEvents.length;
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.totalFiltered / this.perPage));
            },

            get pagedEvents() {
                const safePage = Math.max(1, Math.min(this.currentPage, this.totalPages));
                const start = (safePage - 1) * this.perPage;
                return this.sortedEvents.slice(start, start + this.perPage);
            },

            get rangeStart() {
                if (this.totalFiltered === 0) return 0;
                const safePage = Math.max(1, Math.min(this.currentPage, this.totalPages));
                return ((safePage - 1) * this.perPage) + 1;
            },

            get rangeEnd() {
                const safePage = Math.max(1, Math.min(this.currentPage, this.totalPages));
                return Math.min(safePage * this.perPage, this.totalFiltered);
            },

            handleSearchInput() {
                if (this.hasServerFilters && this.searchQuery.trim() === '') {
                    window.location.href = this.resetUrl;
                    return;
                }
                this.clientDirty = true;
                this.currentPage = 1;
            },

            clearSearch() {
                if (this.hasServerFilters && (config.query || '') !== '') {
                    const url = new URL(this.resetUrl, window.location.origin);
                    if (this.selectedCategory && this.selectedCategory !== 'Semua') url.searchParams.set('category', this.selectedCategory);
                    if (this.selectedLocation !== '') url.searchParams.set('location', this.selectedLocation);
                    this.selectedPositions.forEach((p) => url.searchParams.append('position[]', p));
                    window.location.href = url.toString();
                    return;
                }
                this.searchQuery = '';
                this.clientDirty = true;
                this.currentPage = 1;
            },

            selectCategory(cat) {
                if (this.hasServerFilters && cat === 'Semua') {
                    this.resetAll();
                    return;
                }
                this.selectedCategory = cat;
                this.clientDirty = true;
                this.currentPage = 1;
            },

            selectLocation(loc) {
                if (this.hasServerFilters && loc === '') {
                    this.resetAll();
                    return;
                }
                this.selectedLocation = loc;
                this.clientDirty = true;
                this.currentPage = 1;
            },

            onPositionChange() {
                this.clientDirty = true;
                this.currentPage = 1;
            },

            removePosition(pos) {
                this.selectedPositions = this.selectedPositions.filter((item) => item !== pos);
                this.clientDirty = true;
                this.currentPage = 1;
            },

            selectSort(val) {
                this.sortBy = val;
                this.clientDirty = true;
                this.currentPage = 1;
            },

            goToPage(pageNum) {
                this.clientDirty = true;
                this.currentPage = pageNum;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            resetAll() {
                if (this.hasServerFilters) {
                    window.location.href = this.resetUrl;
                    return;
                }
                this.searchQuery = '';
                this.selectedCategory = 'Semua';
                this.selectedLocation = '';
                this.selectedPositions = [];
                this.sortBy = 'terdekat';
                this.currentPage = 1;
                this.clientDirty = true;
            }
        };
    }
</script>
</x-layouts.crew>
