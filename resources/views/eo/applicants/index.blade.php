<x-layouts.eo title="Pendaftar">
@php
    $statusFilter = request('status', '');
    $positionFilter = request('position_id', '');
    $searchQuery = trim((string) request('search', ''));
    $hasActiveFilters = $searchQuery !== '' || $positionFilter !== '' || $statusFilter !== '';

    $statusTabs = [
        '' => [
            'label' => 'Semua',
            'count' => $totalCount,
        ],
        'pending' => [
            'label' => 'Menunggu Review',
            'count' => $pendingCount,
        ],
        'accepted' => [
            'label' => 'Diterima',
            'count' => $acceptedCount,
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'count' => $rejectedCount ?? 0,
        ],
        'withdrawn' => [
            'label' => 'Dicabut',
            'count' => $withdrawnCount ?? 0,
        ],
    ];
@endphp

<div class="w-full space-y-6">

    {{-- ================================================================
         STATE 1: EO belum memiliki profil organisasi
    ================================================================ --}}
    @if (! $organizerProfile)
        <x-alert type="warning">
            Profil organisasi Anda belum dibuat. Silakan lengkapi
            <a href="{{ route('eo.organization') }}" class="font-semibold underline">Profil Organisasi</a>
            terlebih dahulu.
        </x-alert>

        <section class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-16 text-center shadow-sm">
            <div class="mx-auto w-16 h-16 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 mb-2">Profil Organisasi Diperlukan</h1>
            <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                Lengkapi profil organisasi Anda untuk mulai membuat event dan mengelola seleksi pendaftar crew.
            </p>
            <a href="{{ route('eo.organization') }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <span>Lengkapi Profil</span>
            </a>
        </section>

    {{-- ================================================================
         STATE 2: EO memiliki profil tapi belum punya event
    ================================================================ --}}
    @elseif ($events->isEmpty())
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>Manajemen Rekrutmen</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Seleksi Pendaftar <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Crew</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Lihat data, berkas, dan motivasi pendaftar untuk menentukan calon crew terbaik untuk event Anda.
                </p>
            </div>
        </section>

        <section class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
            <div class="mx-auto w-16 h-16 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 mb-1.5">Belum Ada Event</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-6 leading-relaxed">
                Anda perlu membuat event terlebih dahulu agar Crew dapat mendaftar dan muncul di halaman ini.
            </p>
            <a href="{{ route('eo.events.create', ['from' => 'applicants']) }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Event Pertama</span>
            </a>
        </section>

    {{-- ================================================================
         STATE 3: EO memiliki event (tampilan utama)
    ================================================================ --}}
    @else

        {{-- 1. Hero Seleksi Pendaftar & Pencarian --}}
        <section class="crew-reveal relative z-20 rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
            <div class="pointer-events-none absolute inset-0 rounded-3xl overflow-hidden" aria-hidden="true">
                <div class="absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse"></div>
                <div class="absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse"></div>
            </div>

            <div class="relative z-10">
                {{-- Baris Atas Hero: Judul Kiri & Pemilih Event Kanan --}}
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="max-w-2xl">
                        @if ($pendingCount > 0)
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                </span>
                                <span>{{ $pendingCount }} Pendaftar Menunggu Seleksi</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                <span>Seleksi Rekrutmen Crew</span>
                            </span>
                        @endif

                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                            Seleksi Pendaftar
                            <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                                Crew
                            </span>
                        </h1>

                        <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                            @if ($selectedEvent)
                                @if ($pendingCount > 0)
                                    Terdapat <strong class="text-slate-900">{{ number_format($pendingCount) }} pendaftar</strong> menunggu keputusan pada event
                                    <strong class="text-slate-900">{{ $selectedEvent->title }}</strong>. Tinjau berkas serta motivasi mereka sebelum menentukan tim.
                                @else
                                    Mengelola pelamar masuk untuk event <strong class="text-slate-900">{{ $selectedEvent->title }}</strong>.
                                    Klik ringkasan status atau cari pelamar langsung di bawah ini.
                                @endif
                            @else
                                Lihat data dan berkas pendaftar untuk menentukan calon Crew event Anda.
                            @endif
                        </p>
                    </div>

                    @if ($events->count() > 1)
                        @php
                            $eventDropdownOptions = $events->map(fn ($ev) => [
                                'value' => (string) $ev->id,
                                'label' => $ev->title,
                            ])->values()->all();
                        @endphp
                        <form method="GET"
                              action="{{ route('eo.applicants.index') }}"
                              x-ref="eventSelectorForm"
                              x-data="{
                                  open: false,
                                  selected: @js((string) ($selectedEvent?->id ?? '')),
                                  options: @js($eventDropdownOptions),
                                  get selectedLabel() {
                                      const found = this.options.find(item => item.value === this.selected);
                                      return found ? found.label : 'Pilih Event';
                                  },
                                  pick(val) {
                                      this.selected = val;
                                      this.open = false;
                                      this.$nextTick(() => this.$refs.eventSelectorForm.submit());
                                  }
                              }"
                              class="relative z-40 w-full lg:w-72 shrink-0"
                              @click.away="open = false">
                            <input type="hidden" name="event_id" :value="selected">
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Event Aktif</span>

                            <button type="button"
                                    @click="open = !open"
                                    aria-haspopup="listbox"
                                    :aria-expanded="open"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-white/95 hover:bg-white border border-slate-200 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 shadow-2xs transition-all text-left cursor-pointer">
                                <span class="truncate" x-text="selectedLabel">{{ $selectedEvent?->title ?? 'Pilih Event' }}</span>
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
                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 max-h-60 overflow-y-auto"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="item in options" :key="item.value">
                                    <button type="button"
                                            @click="pick(item.value)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                            :class="selected === item.value ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate" x-text="item.label"></span>
                                        <svg x-show="selected === item.value" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </form>
                    @elseif ($selectedEvent)
                        <a href="{{ route('eo.events.show', ['event' => $selectedEvent, 'from' => 'applicants']) }}"
                           class="w-full lg:w-auto shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs sm:text-sm font-bold shadow-2xs transition-all active:scale-95">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <span>Lihat Detail Event</span>
                        </a>
                    @endif
                </div>

                {{-- Bar Pencarian & Dropdown Divisi --}}
                @php
                    $positionDropdownOptions = collect([[ 'value' => '', 'label' => 'Semua Divisi' ]])
                        ->concat($positions->map(fn ($pos) => ['value' => (string) $pos->id, 'label' => $pos->name]))
                        ->values()
                        ->all();
                @endphp
                <form method="GET"
                      action="{{ route('eo.applicants.index') }}"
                      x-ref="filterForm"
                      x-data="{
                          searchQuery: @js($searchQuery),
                          selectedPosition: @js((string) $positionFilter),
                          openPosition: false,
                          positionOptions: @js($positionDropdownOptions),
                          get selectedPositionLabel() {
                              const found = this.positionOptions.find(item => item.value === this.selectedPosition);
                              return found ? found.label : 'Semua Divisi';
                          },
                          pickPosition(val) {
                              this.selectedPosition = val;
                              this.openPosition = false;
                              this.$nextTick(() => this.$refs.filterForm.submit());
                          },
                          clearSearch() {
                              this.searchQuery = '';
                              this.$nextTick(() => this.$refs.filterForm.submit());
                          }
                      }"
                      class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col sm:flex-row sm:items-center gap-3">
                    @if ($selectedEvent)
                        <input type="hidden" name="event_id" value="{{ $selectedEvent->id }}">
                    @endif
                    @if ($statusFilter !== '')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <input type="hidden" name="position_id" :value="selectedPosition">

                    {{-- Input Pencarian Pelamar --}}
                    <div class="flex-1 min-w-0 bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                        <div class="relative flex items-center">
                            <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input id="applicant-search"
                                   type="text"
                                   name="search"
                                   aria-label="Cari nama pendaftar"
                                   x-model="searchQuery"
                                   x-on:input.debounce.450ms="$refs.filterForm.submit()"
                                   x-on:keydown.enter.prevent="$refs.filterForm.submit()"
                                   placeholder="Cari pendaftar"
                                   data-responsive-placeholders='["Cari nama pendaftar atau posisi", "Cari nama pendaftar", "Cari pendaftar"]'
                                   class="w-full pl-10 pr-10 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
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
                    </div>

                    {{-- Dropdown Filter Divisi --}}
                    <div class="flex items-center gap-2 shrink-0">
                        <div class="relative z-30 flex-1 sm:w-56" @click.away="openPosition = false">
                            <button type="button"
                                    @click="openPosition = !openPosition"
                                    aria-haspopup="listbox"
                                    :aria-expanded="openPosition"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-white hover:bg-white border border-slate-200/90 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 shadow-sm transition-all text-left cursor-pointer">
                                <span class="truncate" x-text="selectedPositionLabel">Semua Divisi</span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                     :class="{ 'rotate-180 text-brand-600': openPosition }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="openPosition"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto"
                                 style="display: none;"
                                 x-cloak>
                                <template x-for="item in positionOptions" :key="item.value">
                                    <button type="button"
                                            @click="pickPosition(item.value)"
                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                            :class="selectedPosition === item.value ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate" x-text="item.label"></span>
                                        <svg x-show="selectedPosition === item.value" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        {{-- 3. Filter Status & Reset --}}
        <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
             style="scrollbar-width: none;">
            @foreach ($statusTabs as $key => $tab)
                    @php
                        $isActiveTab = $statusFilter === $key;
                        $tabUrl = route('eo.applicants.index', array_filter([
                            'event_id' => $selectedEvent?->id,
                            'position_id' => $positionFilter !== '' ? $positionFilter : null,
                            'search' => $searchQuery !== '' ? $searchQuery : null,
                            'status' => $key !== '' ? $key : null,
                        ]));
                    @endphp
                    <a href="{{ $tabUrl }}"
                       class="{{ $isActiveTab
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40' }} px-3 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <span>{{ $tab['label'] }}</span>
                        @if ($tab['count'] > 0 || $key === '')
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                                {{ $tab['count'] }}
                            </span>
                        @endif
                    </a>
                @endforeach

                @if ($hasActiveFilters)
                    <a href="{{ route('eo.applicants.index', array_filter(['event_id' => $selectedEvent?->id])) }}"
                       class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Reset</span>
                    </a>
                @endif
        </div>

        {{-- 4. Daftar Pendaftar --}}
        <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Daftar Pelamar</h2>
                        <p class="text-[11px] text-slate-500 truncate">
                            {{ $selectedEvent?->title }}
                        </p>
                    </div>
                </div>
                @if ($selectedEvent)
                    <a href="{{ route('eo.events.show', ['event' => $selectedEvent, 'from' => 'applicants']) }}"
                       class="text-xs font-bold text-brand-600 hover:text-brand-700 inline-flex items-center gap-1 shrink-0">
                        <span>Lihat Detail Event</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                @endif
            </div>

            @if ($applications->isEmpty())
                {{-- Tampilan Kosong --}}
                @php
                    $emptyIconClass = match ($statusFilter) {
                        'pending' => 'bg-amber-50 text-amber-600',
                        'accepted' => 'bg-emerald-50 text-emerald-600',
                        'rejected' => 'bg-rose-50 text-rose-600',
                        default => 'bg-indigo-50 text-brand-600',
                    };

                    $emptyHeading = match (true) {
                        $searchQuery !== '' => 'Tidak Ada Hasil yang Cocok',
                        $statusFilter === 'pending' => 'Tidak Ada Pendaftar Menunggu',
                        $statusFilter === 'accepted' => 'Belum Ada Pendaftar Diterima',
                        $statusFilter === 'rejected' => 'Tidak Ada Pendaftar Ditolak',
                        $positionFilter !== '' => 'Tidak Ada Pendaftar pada Divisi Ini',
                        default => 'Tidak Ada Hasil',
                    };

                    $emptyDescription = match (true) {
                        $searchQuery !== '' => 'Coba ubah kata kunci pencarian atau tekan Reset untuk melihat semua pendaftar.',
                        $statusFilter === 'pending' => 'Belum ada lamaran yang menunggu ulasan pada filter ini.',
                        $statusFilter === 'accepted' => 'Belum ada pendaftar yang diterima pada filter ini.',
                        $statusFilter === 'rejected' => 'Tidak ada pendaftar dengan status ditolak pada filter ini.',
                        $positionFilter !== '' => 'Belum ada Crew yang melamar pada divisi yang dipilih saat ini.',
                        default => 'Tidak ditemukan pendaftar yang sesuai dengan filter yang dipilih.',
                    };
                @endphp

                <div class="text-center py-12 px-6">
                    @if ($hasActiveFilters)
                        <div class="w-12 h-12 mx-auto mb-3 rounded-full flex items-center justify-center {{ $emptyIconClass }}">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                @if ($searchQuery !== '')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                @endif
                            </svg>
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1">{{ $emptyHeading }}</h3>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                            {{ $emptyDescription }}
                        </p>
                    @else
                        <div class="mx-auto w-14 h-14 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mb-3.5">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Pendaftar</h3>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mb-5 leading-relaxed">
                            Belum ada Crew yang mendaftar ke event ini. Pendaftar yang masuk akan muncul secara otomatis di halaman ini.
                        </p>
                        <a href="{{ route('eo.events.index') }}"
                           class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 hover:-translate-y-0.5 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Lihat Event Saya</span>
                        </a>
                    @endif
                </div>

            @else
                {{-- Tabel Daftar Pelamar --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200/75 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="text-left px-5 sm:px-6 py-3.5 min-w-[270px]">Crew</th>
                                <th class="text-center px-4 py-3.5 w-[150px] whitespace-nowrap">Divisi &amp; Tanggal</th>
                                <th class="text-center px-4 py-3.5 w-[125px] whitespace-nowrap">Berkas</th>
                                <th class="text-center px-4 py-3.5 w-[160px] whitespace-nowrap">Status</th>
                                <th class="text-center px-5 sm:px-6 py-3.5 w-[170px] whitespace-nowrap">Keputusan / Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/75">
                            @foreach ($applications as $application)
                                @php
                                    $volunteer = $application->volunteerProfile;
                                    $user = $volunteer?->user;
                                    $initials = strtoupper(substr($user?->name ?? 'V', 0, 2));
                                    $crewPhotoPath = $volunteer?->photo_path ?: $user?->avatar_path;
                                    $crewAvatarUrl = $crewPhotoPath ? \App\Support\MediaStorage::avatarUrl($crewPhotoPath) : null;
                                    $colors = ['bg-indigo-50 text-brand-700', 'bg-amber-50 text-amber-700', 'bg-emerald-50 text-emerald-700', 'bg-sky-50 text-sky-700', 'bg-violet-50 text-violet-700'];
                                    $color = $colors[$application->id % count($colors)];
                                    $statusValue = $application->status->value;
                                    $appliedDate = $application->applied_at?->translatedFormat('d M Y') ?? $application->created_at->translatedFormat('d M Y');
                                    $cvIsImage = $volunteer?->cv_path && preg_match('/\.(jpg|jpeg|png|webp|avif|svg)$/i', (string) $volunteer->cv_path) === 1;
                                    $cvType = $cvIsImage ? 'image' : 'pdf';
                                    $portfolioIsImage = $volunteer?->portfolio_path && preg_match('/\.(jpg|jpeg|png|webp|avif|svg)$/i', (string) $volunteer->portfolio_path) === 1;
                                    $portfolioType = $portfolioIsImage ? 'image' : 'pdf';
                                    $applicantTitle = addslashes($user?->name ?? 'Crew');
                                    $positionCaption = addslashes($application->position?->name ?? 'Pelamar');
                                @endphp

                                <tr class="hover:bg-slate-50/75 transition-colors"
                                    x-data="{ showAcceptModal: false, showRejectModal: false, showDetailModal: false }">
                                    {{-- Kolom 1: Profil Crew --}}
                                    <td class="px-5 sm:px-6 py-4 align-middle">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-full {{ $color }} flex items-center justify-center shrink-0 text-xs font-extrabold overflow-hidden ring-2 ring-white shadow-2xs border border-slate-200/70">
                                                @if ($crewAvatarUrl)
                                                    <img src="{{ $crewAvatarUrl }}"
                                                         alt="Foto {{ $user?->name ?? 'Crew' }}"
                                                         class="w-full h-full object-cover"
                                                         width="40"
                                                         height="40"
                                                         loading="lazy"
                                                         onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                                    <span class="hidden w-full h-full flex items-center justify-center">{{ $initials }}</span>
                                                @else
                                                    {{ $initials }}
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                <p class="font-bold text-sm text-slate-900 truncate" title="{{ $user?->name ?? '—' }}">
                                                    {{ $user?->name ?? '—' }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                                                    @if ($volunteer?->institution)
                                                        <span class="truncate max-w-[220px]" title="Instansi: {{ $volunteer->institution }}">
                                                            {{ $volunteer->institution }}
                                                        </span>
                                                    @endif
                                                    @if ($volunteer?->institution && $volunteer?->city)
                                                        <span class="text-slate-300">&bull;</span>
                                                    @endif
                                                    @if ($volunteer?->city)
                                                        <span class="truncate max-w-[160px]" title="Domisili: {{ $volunteer->city }}">
                                                            {{ $volunteer->city }}
                                                        </span>
                                                    @endif
                                                    @if (! $volunteer?->institution && ! $volunteer?->city)
                                                        <span class="text-slate-400 italic">Profil dasar crew</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Kolom 2: Divisi Pilihan & Tanggal Melamar --}}
                                    <td class="px-4 py-4 text-center align-middle whitespace-nowrap">
                                        <div class="inline-flex flex-col items-center justify-center gap-1.5">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-xs font-bold">
                                                {{ $application->position?->name ?? '—' }}
                                            </span>
                                            <span class="text-[11px] text-slate-500 whitespace-nowrap">
                                                Melamar {{ $appliedDate }}
                                            </span>
                                        </div>
                                    </td>

                                    {{-- Kolom 3: Berkas Lampiran Crew --}}
                                    <td class="px-4 py-4 text-center align-middle whitespace-nowrap">
                                        <div class="inline-flex flex-col items-center justify-center gap-1.5">
                                            @if ($volunteer?->cv_path)
                                                <button type="button"
                                                        onclick="window.openAdminLightbox('{{ $volunteer->cv_url }}', '{{ $applicantTitle }}', 'CV Pelamar &bull; {{ $positionCaption }}', '{{ $cvType }}')"
                                                        title="Pratinjau CV Pelamar"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50/80 hover:bg-indigo-100 text-brand-700 border border-indigo-200/70 text-xs font-semibold transition-colors shadow-2xs cursor-pointer whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    <span>CV.pdf</span>
                                                </button>
                                            @endif
                                            @if ($volunteer?->portfolio_path)
                                                <button type="button"
                                                        onclick="window.openAdminLightbox('{{ $volunteer->portfolio_url }}', '{{ $applicantTitle }}', 'Portofolio Pelamar &bull; {{ $positionCaption }}', '{{ $portfolioType }}')"
                                                        title="Pratinjau Portofolio Pelamar"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100/90 hover:bg-slate-200/80 text-slate-700 border border-slate-200/90 text-xs font-semibold transition-colors shadow-2xs cursor-pointer whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                    <span>Portofolio</span>
                                                </button>
                                            @endif
                                            @if (! $volunteer?->cv_path && ! $volunteer?->portfolio_path)
                                                <span class="text-xs text-slate-400 italic">Tidak ada berkas</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Kolom 4: Badge Status Lamaran --}}
                                    <td class="px-4 py-4 text-center align-middle whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center">
                                            @if ($statusValue === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200/80 whitespace-nowrap">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Menunggu Review
                                                </span>
                                            @elseif ($statusValue === 'accepted')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 whitespace-nowrap">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Diterima
                                                </span>
                                            @elseif ($statusValue === 'rejected')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/80 whitespace-nowrap">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                    Ditolak
                                                </span>
                                            @elseif ($statusValue === 'withdrawn')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">
                                                    Dicabut
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Kolom 5: Keputusan & Aksi --}}
                                    <td class="px-5 sm:px-6 py-4 text-center align-middle whitespace-nowrap">
                                        <div class="inline-flex flex-col items-center justify-center gap-1.5">
                                            <button type="button"
                                                    x-on:click="showDetailModal = true"
                                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl transition-all active:scale-95 whitespace-nowrap cursor-pointer">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>Detail Lamaran</span>
                                            </button>

                                            @if ($statusValue === 'pending')
                                                <div class="flex items-center gap-1.5">
                                                    <button type="button"
                                                            x-on:click="showAcceptModal = true"
                                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs transition-all active:scale-95 cursor-pointer">
                                                        Terima
                                                    </button>
                                                    <button type="button"
                                                            x-on:click="showRejectModal = true"
                                                            class="px-3 py-1.5 border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-xl transition-all active:scale-95 cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </div>
                                            @elseif (in_array($statusValue, ['accepted', 'rejected'], true))
                                                <span class="text-[11px] text-slate-400 italic whitespace-nowrap">Keputusan final</span>
                                            @elseif ($statusValue === 'withdrawn')
                                                <span class="text-[11px] text-slate-400 italic whitespace-nowrap">Dicabut oleh Crew</span>
                                            @endif
                                        </div>

                                        {{-- Modal Detail Lamaran --}}
                            <template x-teleport="body">
                                <div x-show="showDetailModal"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0"
                                     x-transition:enter-end="opacity-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="opacity-0"
                                     @keydown.escape.window="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; showDetailModal = false"
                                     class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                                     style="z-index: 60; display: none;">

                                    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]"
                                         style="z-index: 60;"
                                         @click="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; showDetailModal = false"></div>

                                    <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer"
                                         style="z-index: 60;"
                                         @click.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; showDetailModal = false">

                                        <div @click.stop
                                             x-show="showDetailModal"
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                             class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default text-left">

                                            {{-- Header Modal --}}
                                            <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0 flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full {{ $color }} flex items-center justify-center shrink-0 text-sm font-extrabold overflow-hidden ring-2 ring-white border border-slate-200/70">
                                                    @if ($crewAvatarUrl)
                                                        <img src="{{ $crewAvatarUrl }}"
                                                             alt="Foto {{ $user?->name ?? 'Crew' }}"
                                                             class="w-full h-full object-cover"
                                                             width="40"
                                                             height="40"
                                                             loading="lazy"
                                                             onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                                        <span class="hidden w-full h-full flex items-center justify-center">{{ $initials }}</span>
                                                    @else
                                                        {{ $initials }}
                                                    @endif
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[10px] font-bold">
                                                            {{ $application->position?->name ?? '—' }}
                                                        </span>
                                                        @if ($statusValue === 'pending')
                                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold uppercase">Menunggu Review</span>
                                                        @elseif ($statusValue === 'accepted')
                                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold uppercase">Diterima</span>
                                                        @elseif ($statusValue === 'rejected')
                                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold uppercase">Ditolak</span>
                                                        @elseif ($statusValue === 'withdrawn')
                                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold uppercase">Dicabut</span>
                                                        @endif
                                                        <span class="text-[11px] text-slate-400">&bull; {{ $appliedDate }}</span>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mt-1 truncate">{{ $user?->name ?? '—' }}</h3>
                                                </div>
                                            </div>

                                            {{-- Konten Modal 2 Kolom --}}
                                            <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0">
                                                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                                    {{-- Kolom Kiri: Profil & Berkas --}}
                                                    <div class="md:col-span-5 space-y-3">
                                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2.5">
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Profil Pelamar</span>
                                                            <div>
                                                                <span class="text-[11px] text-slate-500 block">Instansi / Kampus</span>
                                                                <p class="text-xs font-bold text-slate-900 leading-snug">{{ $volunteer?->institution ?: 'Belum dicantumkan' }}</p>
                                                            </div>
                                                            <div class="pt-2 border-t border-slate-200/70">
                                                                <span class="text-[11px] text-slate-500 block">Domisili</span>
                                                                <p class="text-xs font-bold text-slate-900 leading-snug">{{ $volunteer?->city ?: 'Belum dicantumkan' }}</p>
                                                            </div>
                                                            @if (is_array($volunteer?->skills) && count($volunteer->skills) > 0)
                                                                <div class="pt-2 border-t border-slate-200/70">
                                                                    <span class="text-[11px] text-slate-500 block mb-1.5">Keahlian</span>
                                                                    <div class="flex flex-wrap gap-1.5">
                                                                        @foreach ($volunteer->skills as $skill)
                                                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white text-brand-700 border border-indigo-200/70">{{ $skill }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>

                                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Berkas Lampiran</span>
                                                            @if ($volunteer?->cv_path || $volunteer?->portfolio_path)
                                                                <div class="flex flex-wrap gap-2">
                                                                    @if ($volunteer?->cv_path)
                                                                        <button type="button"
                                                                                onclick="window.openAdminLightbox('{{ $volunteer->cv_url }}', '{{ $applicantTitle }}', 'CV Pelamar &bull; {{ $positionCaption }}', '{{ $cvType }}')"
                                                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-indigo-50 text-brand-700 border border-indigo-200/80 rounded-lg text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                                                                            <span>Lihat CV.pdf</span>
                                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                                            </svg>
                                                                        </button>
                                                                    @endif
                                                                    @if ($volunteer?->portfolio_path)
                                                                        <button type="button"
                                                                                onclick="window.openAdminLightbox('{{ $volunteer->portfolio_url }}', '{{ $applicantTitle }}', 'Portofolio Pelamar &bull; {{ $positionCaption }}', '{{ $portfolioType }}')"
                                                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                                                                            <span>Lihat Portofolio</span>
                                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                                            </svg>
                                                                        </button>
                                                                    @endif
                                                                </div>
                                                            @else
                                                                <p class="text-xs text-slate-500">Tidak ada berkas pendukung dilampirkan.</p>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    {{-- Kolom Kanan: Motivasi & Pengalaman --}}
                                                    <div class="md:col-span-7 space-y-3.5">
                                                        <div>
                                                            <h4 class="text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Motivasi Bergabung</h4>
                                                            <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                                                                @if (filled($application->cover_letter))
                                                                    {{ $application->cover_letter }}
                                                                @else
                                                                    <span class="text-slate-400 italic">Tidak ada catatan motivasi yang dilampirkan.</span>
                                                                @endif
                                                            </div>
                                                        </div>

                                                        <div>
                                                            <h4 class="text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pengalaman Relevan</h4>
                                                            <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                                                                @if (filled($application->experience))
                                                                    {{ $application->experience }}
                                                                @else
                                                                    <span class="text-slate-400 italic">Belum ada pengalaman relevan yang dicantumkan.</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Footer Modal --}}
                                            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex flex-wrap items-center justify-between gap-2.5">
                                                @if ($statusValue === 'pending')
                                                    <div class="flex items-center gap-2">
                                                        <button type="button"
                                                                @click="showDetailModal = false; showAcceptModal = true"
                                                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs transition-colors cursor-pointer">
                                                            Terima
                                                        </button>
                                                        <button type="button"
                                                                @click="showDetailModal = false; showRejectModal = true"
                                                                class="px-4 py-2 border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                                            Tolak
                                                        </button>
                                                    </div>
                                                @else
                                                    <span></span>
                                                @endif

                                                <button type="button"
                                                        @click="showDetailModal = false"
                                                        class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-2xs cursor-pointer">
                                                    Tutup
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Modal Konfirmasi Terima & Tolak Pelamar --}}
                            @if ($statusValue === 'pending')
                                <template x-teleport="body">
                                    <div x-show="showAcceptModal"
                                         x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0"
                                         x-transition:enter-end="opacity-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100"
                                         x-transition:leave-end="opacity-0"
                                         @keydown.escape.window="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; showAcceptModal = false"
                                         class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                                         style="z-index: 60; display: none;">
                                        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showAcceptModal = false"></div>
                                        <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="showAcceptModal = false">
                                            <div @click.stop
                                                 x-show="showAcceptModal"
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                                 class="bg-white rounded-2xl max-w-md w-full shadow-2xl relative border border-slate-100 overflow-hidden my-auto cursor-default text-left">
                                                <div class="px-5 py-3.5 border-b border-slate-100">
                                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Terima Pendaftar</h3>
                                                    <p class="text-xs text-slate-500 mt-0.5">Konfirmasi penerimaan calon crew event</p>
                                                </div>
                                                <div class="p-5">
                                                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                                        Anda akan menerima pendaftaran <strong class="text-slate-900">{{ $user?->name }}</strong> untuk posisi <strong class="text-slate-900">{{ $application->position?->name ?? '—' }}</strong>. Tindakan ini tidak dapat dibatalkan.
                                                    </p>
                                                </div>
                                                <form method="POST" action="{{ route('eo.applicants.accept', $application) }}" class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex justify-end gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button"
                                                            @click="showAcceptModal = false"
                                                            class="px-4 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer">
                                                        Batal
                                                    </button>
                                                    <button type="submit"
                                                            class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-2xs transition-colors cursor-pointer">
                                                        Ya, Terima
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <template x-teleport="body">
                                    <div x-show="showRejectModal"
                                         x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0"
                                         x-transition:enter-end="opacity-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100"
                                         x-transition:leave-end="opacity-0"
                                         @keydown.escape.window="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; showRejectModal = false"
                                         class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                                         style="z-index: 60; display: none;">
                                        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showRejectModal = false"></div>
                                        <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="showRejectModal = false">
                                            <div @click.stop
                                                 x-show="showRejectModal"
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                                 class="bg-white rounded-2xl max-w-md w-full shadow-2xl relative border border-slate-100 overflow-hidden my-auto cursor-default text-left">
                                                <div class="px-5 py-3.5 border-b border-slate-100">
                                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Tolak Pendaftar</h3>
                                                    <p class="text-xs text-slate-500 mt-0.5">Keputusan penolakan lamaran pendaftar</p>
                                                </div>
                                                <form method="POST" action="{{ route('eo.applicants.reject', $application) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="p-5 space-y-3.5">
                                                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                                            Anda akan menolak pendaftaran <strong class="text-slate-900">{{ $user?->name }}</strong>. Tindakan ini tidak dapat dibatalkan.
                                                        </p>
                                                        <div>
                                                            <label for="decision_note_{{ $application->id }}" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                                                Alasan Penolakan <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                                                            </label>
                                                            <textarea id="decision_note_{{ $application->id }}"
                                                                      name="decision_note"
                                                                      rows="3"
                                                                      placeholder="Contoh: Kuota posisi sudah terpenuhi."
                                                                      class="w-full text-xs sm:text-sm bg-slate-50/70 border border-slate-200 hover:border-indigo-300 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 rounded-xl px-3.5 py-2.5 resize-none transition"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex justify-end gap-2">
                                                        <button type="button"
                                                                @click="showRejectModal = false"
                                                                class="px-4 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer">
                                                            Batal
                                                        </button>
                                                        <button type="submit"
                                                                class="px-4 py-2 text-xs font-bold text-white bg-rose-600 rounded-xl hover:bg-rose-700 shadow-2xs transition-colors cursor-pointer">
                                                            Ya, Tolak
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Navigasi Pagination --}}
                @if ($applications instanceof \Illuminate\Pagination\AbstractPaginator && $applications->total() > 0)
                    <div class="px-5 sm:px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                        {{ $applications->withQueryString()->links('components.pagination') }}
                    </div>
                @endif
            @endif

        </div>{{-- /Daftar Pelamar Card --}}

    @endif{{-- /STATE 3 --}}

</div>
</x-layouts.eo>
