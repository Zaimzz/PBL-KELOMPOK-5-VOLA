<div x-data="{
        currentEvent: null,
        loading: false,
        hasError: false,
        errorMessage: '',
        currentSlug: null,
        posterLoading: false,
        posterLoadFailed: false,
        lightboxOpen: false,

        async openDetail(slug) {
            if (!slug) return;
            this.currentSlug = slug;
            this.loading = true;
            this.hasError = false;
            this.errorMessage = '';
            this.currentEvent = null;
            this.posterLoading = true;
            this.posterLoadFailed = false;
            this.lightboxOpen = false;
            this.$dispatch('open-modal', 'public-event-detail-modal');

            try {
                const eventsBaseUrl = @js(route('events.public.index', [], false));
                const response = await fetch(`${eventsBaseUrl}/${encodeURIComponent(slug)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal memuat rincian event (HTTP ' + response.status + ')');
                }

                const payload = await response.json();
                if (window.__volaAuthIsolated && window.__volaResolvedTabGuard !== 'crew') {
                    payload.is_crew_authenticated = false;
                    payload.apply_url = @js(route('register', ['role' => 'volunteer']));
                }
                this.currentEvent = payload;
                this.posterLoading = Boolean(this.currentEvent.has_poster && this.currentEvent.poster_url);
            } catch (error) {
                this.hasError = true;
                this.errorMessage = error.message || 'Gagal memuat detail event.';
            } finally {
                this.loading = false;
            }
        }
    }"
    @open-public-event-detail.window="openDetail($event.detail.slug)"
    @keydown.escape.window="if (lightboxOpen) { lightboxOpen = false; }">

    <!-- Modal Detail Event (Seragam dengan Modal Detail Event Aktif Admin) -->
    <x-modal name="public-event-detail-modal" :show="false" maxWidth="2xl" zIndex="50">
        <div class="p-5 flex flex-col flex-1 min-h-0 overflow-hidden font-sans">
            <!-- Loading State -->
            <template x-if="loading">
                <div class="py-12 text-center text-gray-400 my-auto">
                    <svg class="w-8 h-8 animate-spin mx-auto text-brand-600 mb-2.5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p class="text-xs font-medium text-gray-600">Memuat detail event...</p>
                </div>
            </template>

            <!-- Error State -->
            <template x-if="!loading && hasError">
                <div class="py-10 text-center space-y-3.5 my-auto">
                    <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900">Gagal Memuat Detail Event</h4>
                        <p class="text-xs text-gray-500 mt-0.5" x-text="errorMessage"></p>
                    </div>
                    <div class="flex items-center justify-center gap-2">
                        <button type="button"
                                @click="$dispatch('close-modal', 'public-event-detail-modal')"
                                class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700 transition-colors">
                            Tutup
                        </button>
                        <button type="button"
                                @click="openDetail(currentSlug)"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Coba Lagi
                        </button>
                    </div>
                </div>
            </template>

            <!-- Content State -->
            <template x-if="!loading && !hasError && currentEvent">
                <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <!-- Modal Header -->
                    <div class="pb-3 border-b border-gray-100 shrink-0">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-brand-600 bg-brand-50 px-2.5 py-0.5 rounded-full"
                                  x-text="currentEvent.event_code"></span>
                            <h2 class="text-base sm:text-lg font-extrabold text-gray-900 mt-1 truncate"
                                x-text="currentEvent.title"></h2>
                            <p class="text-xs text-gray-500 truncate"
                               x-text="'Penyelenggara: ' + currentEvent.organizer_name"></p>
                        </div>
                    </div>

                    <!-- Scrollable Body -->
                    <div class="space-y-3 text-xs flex-1 overflow-y-auto overscroll-y-contain min-h-0 py-3 pr-1 custom-scrollbar">
                        <!-- Pratinjau Poster Event -->
                        <div class="rounded-xl overflow-hidden border border-gray-200/80 bg-gray-50 shadow-sm">
                            <div class="px-3 py-2 bg-gray-50/90 border-b border-gray-100 flex items-center justify-between">
                                <span class="text-[11px] font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    Poster Event
                                </span>
                                <template x-if="currentEvent.has_poster && currentEvent.poster_url && !posterLoadFailed">
                                    <span class="text-[10px] text-brand-600 font-semibold flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7" />
                                        </svg>
                                        Klik untuk memperbesar
                                    </span>
                                </template>
                            </div>

                            <div class="relative h-40 sm:h-48 bg-slate-900 flex items-center justify-center overflow-hidden group/modalposter">
                                <template x-if="currentEvent.has_poster && currentEvent.poster_url && posterLoading">
                                    <div class="absolute inset-0 bg-slate-800 animate-pulse flex items-center justify-center z-10">
                                        <svg class="w-6 h-6 text-slate-500 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </div>
                                </template>

                                <template x-if="currentEvent.has_poster && currentEvent.poster_url && !posterLoadFailed">
                                    <div class="w-full h-full relative cursor-pointer"
                                         @click="lightboxOpen = true"
                                         title="Klik untuk memperbesar poster">
                                        <img :src="currentEvent.poster_url"
                                             :alt="currentEvent.title"
                                             x-on:load="posterLoading = false; posterLoadFailed = false"
                                             x-on:error="posterLoading = false; posterLoadFailed = true"
                                             class="w-full h-full object-cover group-hover/modalposter:scale-105 transition-transform duration-300">
                                        <div class="absolute inset-0 bg-slate-950/30 opacity-0 group-hover/modalposter:opacity-100 transition-opacity flex items-center justify-center z-20">
                                            <span class="px-3.5 py-1.5 rounded-xl bg-slate-900/75 text-white font-bold text-xs backdrop-blur-md border border-white/20 flex items-center gap-1.5 shadow-lg">
                                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7" />
                                                </svg>
                                                Perbesar Poster
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!currentEvent.has_poster || !currentEvent.poster_url || posterLoadFailed">
                                    <div class="w-full h-full bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 flex flex-col items-center justify-center p-4 text-center">
                                        <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-slate-400 mb-1.5">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-xs font-bold text-slate-200" x-text="posterLoadFailed ? 'Gagal Memuat Poster' : 'Poster Belum Diunggah'"></p>
                                        <p class="text-[11px] text-slate-400 mt-0.5" x-text="posterLoadFailed ? 'Tautan berkas poster tidak dapat diakses.' : 'Pihak EO belum menyertakan berkas visual poster.'"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Info Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-gray-50 p-3 rounded-xl border border-gray-100">
                            <div>
                                <span class="text-[11px] text-gray-400 font-medium">Kategori</span>
                                <p class="font-bold text-gray-900 text-xs mt-0.5" x-text="currentEvent.category"></p>
                            </div>
                            <div>
                                <span class="text-[11px] text-gray-400 font-medium">Status Event</span>
                                <p class="font-bold text-emerald-700 text-xs mt-0.5" x-text="currentEvent.status_badge"></p>
                            </div>
                            <div>
                                <span class="text-[11px] text-gray-400 font-medium">Pelaksanaan</span>
                                <p class="font-bold text-gray-900 text-xs mt-0.5" x-text="currentEvent.start_date + ' – ' + currentEvent.end_date"></p>
                            </div>
                            <div>
                                <span class="text-[11px] text-gray-400 font-medium">Batas Registrasi</span>
                                <p class="font-bold text-gray-900 text-xs mt-0.5" x-text="currentEvent.registration_deadline"></p>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-[11px] text-gray-400 font-medium">Lokasi</span>
                                <p class="font-bold text-gray-900 text-xs mt-0.5" x-text="currentEvent.full_location"></p>
                            </div>
                        </div>

                        <!-- Deskripsi Event -->
                        <div>
                            <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1">Deskripsi Event</h4>
                            <p class="text-xs text-gray-600 leading-relaxed max-h-24 overflow-y-auto pr-1" x-text="currentEvent.description"></p>
                        </div>

                        <!-- Kebutuhan Crew -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <h4 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Kebutuhan Crew</h4>
                                <span class="text-xs font-bold text-brand-600"
                                      x-text="currentEvent.accepted_count + ' / ' + currentEvent.total_quota + ' Terisi (' + currentEvent.progress_percent + '%)'"></span>
                            </div>
                            <template x-if="currentEvent.positions && currentEvent.positions.length > 0">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    <template x-for="pos in currentEvent.positions" :key="pos.name">
                                        <div class="p-2 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold text-gray-800 truncate" x-text="pos.name"></span>
                                            <span class="text-xs font-bold text-brand-600 shrink-0" x-text="pos.filled + ' / ' + pos.quota + ' Kuota'"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!currentEvent.positions || currentEvent.positions.length === 0">
                                <p class="text-xs text-gray-400 italic">Rincian divisi Crew akan diinformasikan oleh penyelenggara.</p>
                            </template>
                        </div>

                        <!-- Benefit Crew -->
                        <template x-if="currentEvent.benefits && currentEvent.benefits.length > 0">
                            <div class="bg-emerald-50/80 border border-emerald-100 rounded-xl p-2.5">
                                <h4 class="text-[11px] font-bold text-emerald-800 mb-0.5">Benefit Crew</h4>
                                <p class="text-xs text-emerald-700" x-text="currentEvent.benefits.join(', ')"></p>
                            </div>
                        </template>
                    </div>

                    <!-- Footer Aksi -->
                    <div class="pt-3 border-t border-gray-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 shrink-0">
                        <button type="button"
                                @click="$dispatch('close-modal', 'public-event-detail-modal')"
                                class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700 transition-colors">
                            Tutup
                        </button>
                        <a :href="currentEvent.apply_url"
                           class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition-colors">
                            <span x-text="currentEvent.is_crew_authenticated ? 'Lamar Posisi Event' : 'Daftar sebagai Crew untuk Melamar'"></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </x-modal>

    <!-- Lightbox Fullscreen Poster Preview -->
    <template x-teleport="body">
        <div x-show="lightboxOpen && currentEvent && currentEvent.poster_url"
             x-transition.opacity
             @click="lightboxOpen = false"
             class="fixed inset-0 z-[100] bg-slate-950/90 backdrop-blur-sm flex items-center justify-center p-4 sm:p-8"
             x-cloak>
            <button type="button"
                    @click="lightboxOpen = false"
                    class="fixed top-4 right-4 p-2.5 rounded-full bg-white/15 hover:bg-white/25 text-white transition-colors"
                    aria-label="Tutup pratinjau poster">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <img :src="currentEvent ? currentEvent.poster_url : ''"
                 :alt="currentEvent ? currentEvent.title : 'Poster Event'"
                 x-on:error="if (lightboxOpen) $el.src = '{{ asset('images/event-placeholder.svg') }}'"
                 @click.stop
                 class="max-w-full max-h-[88vh] rounded-2xl shadow-2xl object-contain">
        </div>
    </template>
</div>
