<x-layouts.eo title="Koordinasi Crew">
@php
    $acceptedCountByPos = $positions->mapWithKeys(fn ($pos) => [$pos->id => (int) $pos->accepted_count]);
    $searchableCrew = [];

    foreach ($crewByPosition as $posId => $apps) {
        $searchableCrew[(string) $posId] = $apps->map(function ($application): string {
            $volunteer = $application->volunteerProfile;
            $user = $volunteer?->user;
            $rawPhone = $user?->phone ?? '';
            $normalizedPhone = \App\Http\Controllers\Eo\CrewCoordinationController::normalizePhone($rawPhone);

            return mb_strtolower(trim(implode(' ', [
                $user?->name ?? '',
                $volunteer?->institution ?? '',
                $volunteer?->city ?? '',
                $application->position?->name ?? '',
                $normalizedPhone !== '' ? '+'.$normalizedPhone.' '.$rawPhone : '',
            ])));
        })->values()->all();
    }
@endphp

<div class="w-full space-y-6">

    {{-- ================================================================
         STATE 1: EO belum memiliki profil organisasi
    ================================================================ --}}
    @if (! $organizerProfile)
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-violet-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-violet-500"></span>
                    </span>
                    <span>Koordinasi Tim</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Koordinasi <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Crew Diterima</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Kelola dan hubungi daftar resmi Crew yang lolos seleksi di setiap divisi event Anda.
                </p>
            </div>
        </section>

        <section class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
            <div class="mx-auto w-16 h-16 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 mb-1.5">Profil Organisasi Diperlukan</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-6 leading-relaxed">
                Lengkapi profil organisasi Anda terlebih dahulu untuk mulai membuat event dan mengoordinasikan Crew.
            </p>
            <a href="{{ route('eo.organization') }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <span>Lengkapi Profil</span>
            </a>
        </section>

    {{-- ================================================================
         STATE 2: EO belum memiliki event aktif
    ================================================================ --}}
    @elseif ($events->isEmpty())
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-violet-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-violet-500"></span>
                    </span>
                    <span>Koordinasi Tim</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Koordinasi <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Crew Diterima</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Daftar resmi Crew yang telah lolos seleksi. Hubungi dan koordinasikan jadwal langsung dari sini.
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
                Buat event aktif terlebih dahulu agar Crew dapat mendaftar dan tim terpilih dapat dikelola di halaman ini.
            </p>
            <a href="{{ route('eo.events.create', ['from' => 'crew']) }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Event Pertama</span>
            </a>
        </section>

    {{-- ================================================================
         STATE 3: EO memiliki event aktif (tampilan utama)
    ================================================================ --}}
    @else
        <div class="space-y-6"
             x-data="{
                 searchQuery: '',
                 hasServerFilter: @js((bool) $filterPositionId),
                 resetUrl: @js(route('eo.crew.index', array_filter(['event_id' => $selectedEvent?->id]))),
                 crewIndex: @js($searchableCrew),
                 matchesText(text) {
                     const q = this.searchQuery.trim().toLowerCase();
                     if (!q) return true;
                     return q.split(/\s+/).every(word => text.includes(word));
                 },
                 divisionHasMatches(posId) {
                     const items = this.crewIndex[String(posId)] || [];
                     return items.some(text => this.matchesText(text));
                 },
                 get visibleCrewCount() {
                     let count = 0;
                     for (const items of Object.values(this.crewIndex)) {
                         for (const text of items) {
                             if (this.matchesText(text)) count++;
                         }
                     }
                     return count;
                 },
                 resetFilters() {
                     if (this.hasServerFilter) {
                         window.location.href = this.resetUrl;
                         return;
                     }
                     this.searchQuery = '';
                 }
             }">

            {{-- 1. Hero Koordinasi Crew & Pencarian --}}
            <section class="crew-reveal relative z-20 rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
                <div class="pointer-events-none absolute inset-0 rounded-3xl overflow-hidden" aria-hidden="true">
                    <div class="absolute -top-20 -right-16 w-56 h-56 rounded-full bg-emerald-200/25 blur-3xl lp-glow-pulse"></div>
                    <div class="absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse"></div>
                </div>

                <div class="relative z-10">
                    {{-- Baris Atas: Judul Kiri + Dropdown Event & Aksi Kanan --}}
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="max-w-2xl">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-violet-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-violet-500"></span>
                                </span>
                                <span>
                                    {{ $totalAccepted > 0 ? number_format($totalAccepted).' Crew Diterima' : 'Koordinasi Tim Resmi' }}
                                </span>
                            </span>

                            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                                Koordinasi
                                <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                                    Crew Diterima
                                </span>
                            </h1>

                            <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                                Daftar resmi Crew yang telah lolos seleksi pada event
                                <strong class="text-slate-900">{{ $selectedEvent->title }}</strong>.
                                Hubungi langsung lewat WhatsApp atau unduh rekap tim per divisi.
                            </p>
                        </div>

                        {{-- Kanan Hero: Selector Event + Lihat Detail Event + CSV --}}
                        <div class="flex flex-col sm:flex-row lg:flex-col xl:flex-row items-stretch sm:items-end gap-2.5 w-full lg:w-auto shrink-0">
                            @if ($events->isNotEmpty())
                                <form method="GET"
                                      action="{{ route('eo.crew.index') }}"
                                      id="event-form"
                                      x-ref="eventSelectorForm"
                                      x-data="{
                                          open: false,
                                          selected: @js((string) ($selectedEvent?->id ?? '')),
                                          pick(val) {
                                              this.selected = val;
                                              this.open = false;
                                              this.$nextTick(() => this.$refs.eventSelectorForm.submit());
                                          }
                                      }"
                                      class="relative z-40 w-full sm:w-64 lg:w-72 xl:w-64 shrink-0"
                                      @click.away="open = false">
                                    <input id="event_id" type="hidden" name="event_id" :value="selected">
                                    <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Event Aktif</span>

                                    <button type="button"
                                            @click="open = !open"
                                            aria-label="Pilih Event"
                                            aria-haspopup="listbox"
                                            :aria-expanded="open"
                                            class="w-full h-10 flex items-center justify-between gap-2 px-3.5 bg-white/95 hover:bg-white border border-slate-200 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 shadow-2xs transition-all text-left cursor-pointer">
                                        <span class="truncate">{{ $selectedEvent?->title ?? 'Pilih Event' }}</span>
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
                                        @foreach ($events as $evt)
                                            @php $isEvtSelected = (string) $selectedEvent?->id === (string) $evt->id; @endphp
                                            <button type="button"
                                                    @click="pick(@js((string) $evt->id))"
                                                    class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer {{ $isEvtSelected ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50' }}">
                                                <span class="truncate">{{ $evt->title }}</span>
                                                @if ($isEvtSelected)
                                                    <svg class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </form>
                            @endif

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($selectedEvent)
                                    <a href="{{ route('eo.events.show', ['event' => $selectedEvent, 'from' => 'crew']) }}"
                                       class="flex-1 sm:flex-none h-10 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold shadow-2xs transition-all whitespace-nowrap active:scale-95">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Detail Event</span>
                                    </a>
                                @endif

                                @if ($selectedEvent && $totalAccepted > 0)
                                    <a href="{{ route('eo.crew.export', array_filter(['event_id' => $selectedEvent->id, 'position_id' => $filterPositionId])) }}"
                                       class="flex-1 sm:flex-none h-10 inline-flex items-center justify-center gap-1.5 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all whitespace-nowrap active:scale-95">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <span>Unduh Data Crew (CSV)</span>
                                    </a>
                                @else
                                    <button type="button"
                                            disabled
                                            class="flex-1 sm:flex-none h-10 inline-flex items-center justify-center gap-1.5 px-4 bg-slate-100 text-slate-400 border border-slate-200/90 text-xs font-bold rounded-xl cursor-not-allowed whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        <span>Unduh Data Crew (CSV)</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Baris Bawah Hero: Search Bar Crew + 2 Strip Ringkasan --}}
                    <div class="mt-5 pt-5 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center gap-3">
                        <div class="flex-1 min-w-0 bg-white border border-slate-200/90 rounded-2xl p-1 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all">
                            <div class="relative flex items-center">
                                <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input id="crew-search"
                                       type="text"
                                       aria-label="Cari nama crew"
                                       x-model.debounce.150ms="searchQuery"
                                       placeholder="Cari crew"
                                       data-responsive-placeholders='["Cari nama crew, domisili, instansi, atau WhatsApp", "Cari crew, domisili, atau WhatsApp", "Cari crew atau domisili", "Cari crew"]'
                                       class="w-full pl-10 pr-10 py-1.5 rounded-xl border-0 focus:ring-0 outline-none text-sm text-slate-800 placeholder:text-slate-400 bg-transparent">
                                <div class="absolute right-2 flex items-center" x-show="searchQuery.trim() !== ''" x-cloak>
                                    <button type="button"
                                            @click="searchQuery = ''"
                                            title="Hapus kata kunci"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- 2 Pill Ringkasan Ramping --}}
                        <div class="grid grid-cols-2 lg:flex lg:flex-wrap items-center gap-2 shrink-0">
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/95 border border-slate-200/85 shadow-2xs">
                                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-brand-600 inline-flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                                <div class="leading-tight">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Crew Diterima</p>
                                    <p class="text-xs sm:text-sm font-extrabold text-slate-900">{{ number_format($totalAccepted) }} Orang</p>
                                </div>
                            </div>

                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/95 border border-slate-200/85 shadow-2xs">
                                <span class="w-7 h-7 rounded-lg {{ $openQuotaCount > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }} inline-flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <div class="leading-tight">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status Kuota</p>
                                    @if ($positions->isEmpty())
                                        <p class="text-xs sm:text-sm font-extrabold text-slate-500">Belum Ada Posisi</p>
                                    @elseif ($openQuotaCount > 0)
                                        <p class="text-xs sm:text-sm font-extrabold text-amber-700">{{ $openQuotaCount }} Posisi Terbuka</p>
                                    @else
                                        <p class="text-xs sm:text-sm font-extrabold text-emerald-700">Semua Kuota Terpenuhi</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. Filter Divisi & Reset --}}
            @if ($positions->isNotEmpty())
                <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
                     style="scrollbar-width: none;">
                    @php $isAllDivision = ! $filterPositionId; @endphp
                    <a href="{{ route('eo.crew.index', array_filter(['event_id' => $selectedEvent?->id])) }}"
                       class="{{ $isAllDivision
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                            : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40' }} px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <span>Semua Divisi</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $isAllDivision ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ $totalAccepted }}
                        </span>
                    </a>

                    @foreach ($positions as $pos)
                        @php $isActivePos = (string) $filterPositionId === (string) $pos->id; @endphp
                        <a href="{{ route('eo.crew.index', array_filter(['event_id' => $selectedEvent?->id, 'position_id' => $pos->id])) }}"
                           class="{{ $isActivePos
                                ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                                : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40' }} px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                            <span>{{ $pos->name }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $isActivePos ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                                {{ $pos->accepted_count }}
                            </span>
                        </a>
                    @endforeach

                    <button type="button"
                            x-show="hasServerFilter || searchQuery.trim() !== ''"
                            x-cloak
                            @click="resetFilters()"
                            class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Reset</span>
                    </button>
                </div>
            @endif

            {{-- ================================================================
                 STATE 3a: Belum ada Crew yang diterima
            ================================================================ --}}
            @if ($crewByPosition->isEmpty())
                @if ($filterPositionId)
                    <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                        <div class="w-12 h-12 mx-auto mb-3 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1">Tidak Ada Crew pada Divisi Ini</h2>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                            Belum ada Crew yang diterima untuk divisi yang dipilih saat ini.
                        </p>
                    </div>
                @else
                    <div class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-12 text-center shadow-sm">
                        <div class="w-14 h-14 mx-auto mb-3.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5">Belum Ada Crew yang Diterima</h2>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto mb-5 leading-relaxed">
                            Crew yang lolos seleksi pada halaman Pendaftar akan otomatis muncul di sini untuk dikoordinasikan.
                        </p>
                        <a href="{{ route('eo.applicants.index', array_filter(['event_id' => $selectedEvent?->id])) }}"
                           class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 hover:-translate-y-0.5 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Kelola Pendaftar</span>
                        </a>
                    </div>
                @endif

            @else
            {{-- ================================================================
                 STATE 3b: Ada crew yang diterima — container per divisi + grid 3 kolom
            ================================================================ --}}

                {{-- Empty State Pencarian Client-side --}}
                <div x-show="searchQuery.trim() !== '' && visibleCrewCount === 0"
                     x-cloak
                     class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                    <div class="w-12 h-12 mx-auto mb-3 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-1">Tidak Ada Crew yang Cocok</h2>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                        Coba ubah kata kunci pencarian atau tekan Reset untuk melihat semua crew.
                    </p>
                </div>

                <div class="space-y-6">
                    @foreach ($crewByPosition as $positionId => $applications)
                        @php
                            $position = $applications->first()->position;
                            $quota = $position?->quota;
                            $acceptedInPos = $applications->count();
                            $remaining = $quota !== null ? $quota - $acceptedInPos : null;
                            $isFull = $quota !== null && $remaining <= 0;
                            $quotaPercent = ($quota !== null && $quota > 0)
                                ? min(100, (int) round(($acceptedInPos / $quota) * 100))
                                : 0;

                            $avatarColors = [
                                'bg-indigo-100 text-brand-700',
                                'bg-amber-100 text-amber-700',
                                'bg-emerald-100 text-emerald-700',
                                'bg-rose-100 text-rose-700',
                                'bg-sky-100 text-sky-700',
                                'bg-teal-100 text-teal-700',
                                'bg-orange-100 text-orange-700',
                            ];
                        @endphp

                        <section x-show="divisionHasMatches(@js((string) $positionId))"
                                 class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                            {{-- Header Divisi Bergradien --}}
                            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="text-sm sm:text-base font-bold text-slate-900 truncate">
                                            {{ $position?->name ?? 'Posisi Tidak Diketahui' }}
                                        </h2>
                                        <p class="text-xs text-slate-500">
                                            {{ $acceptedInPos }} Crew Diterima
                                            @if ($quota !== null)
                                                dari {{ $quota }} kuota
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    @if ($quota !== null)
                                        <div class="hidden sm:flex items-center gap-2">
                                            <div class="w-24 h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                                                <div class="h-full rounded-full {{ $isFull ? 'bg-emerald-500' : 'bg-brand-600' }} transition-all duration-300"
                                                     style="width: {{ $quotaPercent }}%"></div>
                                            </div>
                                            <span class="text-[11px] font-bold text-slate-500 tabular-nums">{{ $quotaPercent }}%</span>
                                        </div>

                                        @if ($isFull)
                                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                                Kuota Terpenuhi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                                Sisa {{ $remaining }} Kuota
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-xs font-bold">
                                            Tidak Dibatasi
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Grid Kartu Crew 3 Kolom --}}
                            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach ($applications as $application)
                                    @php
                                        $volunteer = $application->volunteerProfile;
                                        $user = $volunteer?->user;
                                        $name = $user?->name ?? 'Tanpa Nama';
                                        $initials = strtoupper(mb_substr($name, 0, 1)).strtoupper(mb_substr(strstr($name, ' ') ?: ' ', 1, 1));
                                        $crewPhotoPath = $volunteer?->photo_path ?: $user?->avatar_path;
                                        $crewAvatarUrl = $crewPhotoPath ? \App\Support\MediaStorage::avatarUrl($crewPhotoPath) : null;
                                        $colorClass = $avatarColors[$application->id % count($avatarColors)];

                                        $rawPhone = $user?->phone ?? '';
                                        $normalizedPhone = \App\Http\Controllers\Eo\CrewCoordinationController::normalizePhone($rawPhone);
                                        $hasPhone = $normalizedPhone !== '';
                                        $whatsappUrl = $hasPhone
                                            ? \App\Http\Controllers\Eo\CrewCoordinationController::buildWhatsAppUrl($rawPhone, $name, $selectedEvent?->title ?? '')
                                            : '';

                                        $crewSearchPayload = mb_strtolower(trim(implode(' ', [
                                            $name,
                                            $volunteer?->institution ?? '',
                                            $volunteer?->city ?? '',
                                            $position?->name ?? '',
                                            $hasPhone ? '+'.$normalizedPhone.' '.$rawPhone : '',
                                        ])));
                                    @endphp

                                    <article x-show="matchesText(@js($crewSearchPayload))"
                                             class="bg-slate-50/55 hover:bg-white border border-slate-200/85 hover:border-indigo-200/90 rounded-2xl p-4 shadow-2xs hover:shadow-sm transition-all flex flex-col justify-between gap-4">

                                        {{-- Info Crew --}}
                                        <div class="flex items-start gap-3">
                                            <div class="w-11 h-11 rounded-2xl {{ $colorClass }} flex items-center justify-center shrink-0 text-sm font-bold overflow-hidden border border-slate-200/70">
                                                @if ($crewAvatarUrl)
                                                    <img src="{{ $crewAvatarUrl }}"
                                                         alt="Foto {{ $name }}"
                                                         class="w-full h-full object-cover"
                                                         width="44"
                                                         height="44"
                                                         loading="lazy"
                                                         onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                                    <span class="hidden w-full h-full flex items-center justify-center">{{ $initials }}</span>
                                                @else
                                                    {{ $initials }}
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <h3 class="text-sm font-bold text-slate-900 truncate">{{ $name }}</h3>
                                                @if ($volunteer?->institution)
                                                    <p class="flex items-center gap-1.5 text-xs text-slate-500 truncate" title="Instansi: {{ $volunteer->institution }}">
                                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                                        </svg>
                                                        <span class="truncate">{{ $volunteer->institution }}</span>
                                                    </p>
                                                @endif
                                                @if ($volunteer?->city)
                                                    <p class="flex items-center gap-1.5 text-xs text-slate-500 truncate" title="Domisili: {{ $volunteer->city }}">
                                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        </svg>
                                                        <span class="truncate">{{ $volunteer->city }}</span>
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Strip Nomor WhatsApp --}}
                                        <div class="bg-white border border-slate-200/80 rounded-xl px-3 py-2 flex items-center justify-between gap-2">
                                            <span class="text-[11px] font-semibold text-slate-400">WhatsApp</span>
                                            @if ($hasPhone)
                                                <span class="text-xs font-bold text-slate-700 tabular-nums">+{{ $normalizedPhone }}</span>
                                            @else
                                                <span class="text-xs text-slate-400 italic">Belum tersedia</span>
                                            @endif
                                        </div>

                                        {{-- Tombol Hubungi WhatsApp --}}
                                        @if ($hasPhone)
                                            <a href="{{ $whatsappUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center justify-center gap-2 w-full h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                </svg>
                                                <span>Hubungi WhatsApp</span>
                                            </a>
                                        @else
                                            <button type="button"
                                                    disabled
                                                    title="Nomor WhatsApp belum tersedia"
                                                    class="inline-flex items-center justify-center gap-2 w-full h-9 px-4 bg-slate-100 text-slate-400 border border-slate-200/80 text-xs font-bold rounded-xl cursor-not-allowed">
                                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                                </svg>
                                                <span>Nomor WhatsApp Belum Tersedia</span>
                                            </button>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

            @endif {{-- end crew empty check --}}
        </div>
    @endif {{-- end STATE 3 --}}

</div>
</x-layouts.eo>
