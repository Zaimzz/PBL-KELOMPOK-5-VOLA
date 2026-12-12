<x-layouts.eo title="Pembayaran & Tagihan">
@php
    $search = (string) ($search ?? '');
    $hasBillingFilter = $search !== '' || $statusFilter !== 'all';

    $billingStatusTabs = [
        'all' => 'Semua',
        'pending' => 'Menunggu Bayar',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'failed' => 'Gagal',
    ];
@endphp

<div class="w-full space-y-6">

    {{-- ================================================================
         STATE 1: Profil organisasi belum dibuat
    ================================================================ --}}
    @if (! $organizerProfile)
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                    </span>
                    <span>Publikasi &amp; Penagihan</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Pembayaran &amp; <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Tagihan</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Kelola paket publikasi, invoice resmi, dan riwayat pembayaran event Anda dalam satu halaman.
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
                Lengkapi profil organisasi Anda terlebih dahulu sebelum memilih paket publikasi dan melakukan pembayaran.
            </p>
            <a href="{{ route('eo.organization.edit', ['from' => 'billing']) }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <span>Lengkapi Profil</span>
            </a>
        </section>

    @else

        {{-- ============================================================
             1. HERO PEMBAYARAN & TAGIHAN + STRIP RINGKASAN FINANSIAL
        ============================================================ --}}
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
            <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                        </span>
                        <span>Publikasi &amp; Penagihan</span>
                    </span>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                        Pembayaran &amp;
                        <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                            Tagihan
                        </span>
                    </h1>

                    <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                        Pilih paket publikasi event, selesaikan pembayaran invoice secara aman, dan pantau seluruh riwayat transaksi Anda.
                    </p>
                </div>

                {{-- 3 Strip Ringkasan Finansial Ramping --}}
                <div class="mt-5 pt-5 border-t border-indigo-100/80 grid grid-cols-12 lg:flex lg:flex-wrap items-stretch lg:items-center gap-2.5">
                    <div class="col-span-12 sm:col-span-5 lg:w-auto flex items-center gap-2.5 px-3.5 py-2.5 lg:py-2 rounded-xl bg-white/95 border border-slate-200/85 shadow-2xs">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">Transaksi Berhasil ({{ number_format($paidCount) }})</p>
                            <p class="text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums whitespace-nowrap">Rp {{ number_format($totalPaid, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="col-span-7 sm:col-span-4 lg:w-auto flex items-center gap-2 sm:gap-2.5 px-3 sm:px-3.5 py-2.5 lg:py-2 rounded-xl bg-white/95 border border-slate-200/85 shadow-2xs">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">Tagihan Aktif</p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="text-xs sm:text-sm font-extrabold {{ $pendingCount > 0 ? 'text-amber-700' : 'text-slate-900' }} tabular-nums whitespace-nowrap">
                                    Rp {{ number_format($pendingAmount, 0, ',', '.') }}
                                </p>
                                @if ($pendingCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[10px] font-bold whitespace-nowrap shrink-0">
                                        {{ number_format($pendingCount) }} menunggu
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-span-5 sm:col-span-3 lg:w-auto flex items-center gap-2 sm:gap-2.5 px-3 sm:px-3.5 py-2.5 lg:py-2 rounded-xl bg-white/95 border border-slate-200/85 shadow-2xs">
                        <span class="w-7 h-7 rounded-lg bg-indigo-50 text-brand-600 inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Event Terdaftar</p>
                            <p class="text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums whitespace-nowrap">{{ number_format($events->count()) }} Event</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================
             2. PILIH PAKET PUBLIKASI EVENT
        ============================================================ --}}
        <section class="crew-reveal relative z-20 bg-white border border-slate-200/85 rounded-3xl shadow-sm"
                 x-data="billingApp()"
                 x-init="init()">
            {{-- Header Bergradien --}}
            <div class="px-5 sm:px-6 py-4 rounded-t-3xl border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Pilih Paket Publikasi Event</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500">Pilih event dan durasi penayangan yang sesuai dengan kebutuhan rekrutmen Anda.</p>
                    </div>
                </div>
                <span class="text-[11px] font-bold text-brand-700 bg-indigo-50 border border-indigo-100 px-2.5 py-1 rounded-full shrink-0">
                    {{ count($packages) }} Pilihan Paket
                </span>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                {{-- Dropdown Pemilih Event --}}
                @if ($events->isNotEmpty())
                    <div class="max-w-md relative z-30" @click.away="openEventSelect = false">
                        <label id="pkg-event-label" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                            Event yang akan dipublikasikan
                        </label>
                        <button type="button"
                                aria-labelledby="pkg-event-label"
                                aria-haspopup="listbox"
                                :aria-expanded="openEventSelect"
                                @click="openEventSelect = !openEventSelect"
                                class="w-full h-10 flex items-center justify-between gap-2 px-3.5 bg-white hover:bg-slate-50/70 border border-slate-200 hover:border-indigo-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 shadow-2xs transition-all text-left cursor-pointer">
                            <span class="truncate" x-text="selectedEventLabel()">— Pilih Event —</span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="{ 'rotate-180 text-brand-600': openEventSelect }"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="openEventSelect"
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
                                <button type="button"
                                        @click="pickEvent('{{ $evt->id }}')"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                        :class="String(selectedEventId) === '{{ $evt->id }}' ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span class="truncate">{{ $evt->title }}</span>
                                    <svg x-show="String(selectedEventId) === '{{ $evt->id }}'"
                                         class="w-4 h-4 text-brand-600 shrink-0 ml-2"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="bg-amber-50/90 border border-amber-200/80 rounded-2xl p-4 flex items-start gap-3">
                        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-amber-900">Belum ada event</p>
                            <p class="text-xs sm:text-sm text-amber-800/90 mt-0.5">Buat event terlebih dahulu sebelum memilih paket publikasi.</p>
                            <a href="{{ route('eo.events.create', ['from' => 'billing']) }}"
                               class="inline-flex items-center gap-1 text-xs font-bold text-amber-900 underline hover:text-amber-700 mt-1.5">
                                <span>Buat Event Pertama &rarr;</span>
                            </a>
                        </div>
                    </div>
                @endif

                {{-- 4 Kartu Paket Publikasi --}}
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    @foreach ($packages as $slug => $pkg)
                        <div role="button"
                             tabindex="0"
                             x-on:click="selectPackage('{{ $slug }}')"
                             x-on:keydown.enter.prevent="selectPackage('{{ $slug }}')"
                             x-on:keydown.space.prevent="selectPackage('{{ $slug }}')"
                             :class="selectedPackage === '{{ $slug }}'
                                ? 'border-brand-600 ring-2 ring-brand-500/20 bg-indigo-50/45 shadow-sm'
                                : 'border-slate-200/90 bg-white hover:border-indigo-200 hover:bg-slate-50/40'"
                             class="relative border rounded-2xl p-5 transition-all cursor-pointer flex flex-col justify-between">
                            @if ($pkg['badge'])
                                <span class="absolute -top-2.5 left-4 text-[11px] font-bold bg-brand-600 text-white px-2.5 py-0.5 rounded-full shadow-2xs">
                                    {{ $pkg['badge'] }}
                                </span>
                            @endif

                            <div x-show="selectedPackage === '{{ $slug }}'"
                                 x-cloak
                                 class="absolute top-3.5 right-3.5 w-5 h-5 bg-brand-600 rounded-full flex items-center justify-center shadow-2xs">
                                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>

                            <div>
                                <p class="text-sm font-bold text-slate-900 mb-1 pr-6">{{ $pkg['name'] }}</p>
                                <p class="text-2xl font-extrabold text-brand-600 tabular-nums mb-2">
                                    Rp {{ number_format($pkg['price'], 0, ',', '.') }}
                                </p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-brand-700 border border-indigo-100 mb-3">
                                    {{ $pkg['duration_days'] }} hari publikasi
                                </span>
                            </div>

                            <p class="text-xs text-slate-500 leading-relaxed">{{ $pkg['description'] }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Bar Ringkasan Pesanan + Tombol Bayar Sekarang --}}
                <div x-show="selectedPackage && selectedEventId" x-cloak class="space-y-3">
                    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/45 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1 min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Ringkasan Pesanan</p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-slate-600">
                                <span>Paket <strong class="text-slate-900" x-text="packageName()"></strong></span>
                                <span class="text-slate-300">&bull;</span>
                                <span>Durasi <strong class="text-slate-900" x-text="packageDuration() + ' hari'"></strong></span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="truncate max-w-xs" x-text="selectedEventLabel()"></span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0 pt-3 sm:pt-0 border-t sm:border-t-0 border-indigo-100/80">
                            <div class="text-left sm:text-right">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Bayar</p>
                                <p class="text-lg font-extrabold text-brand-600 tabular-nums" x-text="packagePrice()"></p>
                            </div>

                            <button type="button"
                                    x-on:click="pay()"
                                    :disabled="loading"
                                    :class="loading ? 'opacity-60 cursor-wait' : 'hover:bg-orange-600 active:scale-95'"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-orange-500 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all cursor-pointer whitespace-nowrap">
                                <svg x-show="!loading" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                                </svg>
                                <span x-text="loading ? 'Memproses...' : 'Bayar Sekarang'"></span>
                            </button>
                        </div>
                    </div>

                    <p x-show="errorMsg" x-cloak x-text="errorMsg" class="text-xs sm:text-sm font-semibold text-rose-600"></p>
                </div>

                <p x-show="!selectedPackage || !selectedEventId" class="text-xs sm:text-sm text-slate-400">
                    Pilih event dan paket publikasi di atas untuk melihat rincian harga dan melanjutkan pembayaran.
                </p>
            </div>
        </section>

        {{-- ============================================================
             3. RIWAYAT INVOICE & PEMBAYARAN
        ============================================================ --}}
        <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
            {{-- Header Bergradien --}}
            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Riwayat Invoice &amp; Pembayaran</h2>
                        <p class="text-[11px] sm:text-xs text-slate-500">Semua transaksi dan status publikasi event Anda.</p>
                    </div>
                </div>
            </div>

            {{-- Pencarian & Filter Riwayat Invoice --}}
            <div class="p-5 sm:px-6 border-b border-slate-100 bg-slate-50/35 space-y-3.5">
                <form method="GET"
                      action="{{ route('eo.billing.index') }}"
                      x-ref="billingFilterForm"
                      x-data="{
                          searchQuery: @js($search),
                          clearSearch() {
                              this.searchQuery = '';
                              this.$nextTick(() => this.$refs.billingFilterForm.submit());
                          }
                      }"
                      class="bg-white border border-slate-200/90 rounded-2xl p-1 shadow-2xs focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-400 transition-all max-w-xl">
                    @if (request('event_id'))
                        <input type="hidden" name="event_id" value="{{ request('event_id') }}">
                    @endif
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif

                    <div class="relative flex items-center">
                        <svg class="absolute left-3.5 w-4 h-4 text-slate-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input id="billing-search"
                               type="text"
                               name="search"
                               aria-label="Cari nomor invoice atau nama event"
                               x-model="searchQuery"
                               x-on:input.debounce.450ms="$refs.billingFilterForm.submit()"
                               x-on:keydown.enter.prevent="$refs.billingFilterForm.submit()"
                               placeholder="Cari invoice"
                               data-responsive-placeholders='["Cari nomor invoice atau nama event", "Cari invoice atau nama event", "Cari invoice atau event", "Cari invoice"]'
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
                </form>

                {{-- Filter Status & Reset --}}
                <div class="flex items-center gap-1.5 flex-nowrap overflow-x-auto [&::-webkit-scrollbar]:hidden py-0.5"
                     style="scrollbar-width: none;">
                    @foreach ($billingStatusTabs as $statusKey => $statusLabel)
                        @php
                            $isStatusActive = $statusFilter === $statusKey;
                            $statusTabUrl = route('eo.billing.index', array_filter([
                                'event_id' => request('event_id'),
                                'search' => $search !== '' ? $search : null,
                                'status' => $statusKey !== 'all' ? $statusKey : null,
                            ]));
                        @endphp
                        <a href="{{ $statusTabUrl }}"
                           class="{{ $isStatusActive
                                ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20'
                                : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-600 hover:bg-indigo-50/40' }} px-3.5 py-1.5 rounded-full border text-xs font-bold transition-all duration-200 active:scale-95 whitespace-nowrap shrink-0">
                            {{ $statusLabel }}
                        </a>
                    @endforeach

                    @if ($hasBillingFilter)
                        <a href="{{ route('eo.billing.index', array_filter(['event_id' => request('event_id')])) }}"
                           class="group inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 active:scale-95 transition-all whitespace-nowrap shrink-0">
                            <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Table / Empty State --}}
            @if ($payments->isEmpty())
                @php
                    $billingEmptyIconClass = match ($statusFilter) {
                        'paid' => 'bg-emerald-50 text-emerald-600',
                        'pending' => 'bg-amber-50 text-amber-600',
                        'expired' => 'bg-slate-100 text-slate-600',
                        'failed' => 'bg-rose-50 text-rose-600',
                        default => 'bg-indigo-50 text-brand-600',
                    };
                    $billingEmptyHeading = match (true) {
                        $search !== '' => 'Tidak Ada Invoice yang Cocok',
                        $statusFilter === 'pending' => 'Tidak Ada Invoice Menunggu Bayar',
                        $statusFilter === 'paid' => 'Belum Ada Invoice Lunas',
                        $statusFilter === 'expired' => 'Tidak Ada Invoice Kedaluwarsa',
                        $statusFilter === 'failed' => 'Tidak Ada Invoice Gagal',
                        default => 'Belum Ada Invoice',
                    };
                    $billingEmptyDescription = match (true) {
                        $search !== '' => 'Coba ubah kata kunci pencarian atau tekan Reset untuk melihat semua invoice.',
                        $statusFilter !== 'all' => 'Belum ada invoice dengan status ini pada riwayat pembayaran Anda.',
                        default => 'Pilih paket publikasi di atas untuk membuat invoice pertama Anda.',
                    };
                @endphp
                <div class="text-center py-12 px-6">
                    <div class="{{ $hasBillingFilter ? 'w-12 h-12 mb-3' : 'w-14 h-14 mb-3.5' }} mx-auto rounded-full flex items-center justify-center {{ $billingEmptyIconClass }}">
                        <svg class="{{ $hasBillingFilter ? 'w-6 h-6' : 'w-7 h-7' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="{{ $hasBillingFilter ? 'text-sm sm:text-base mb-1' : 'text-base sm:text-lg mb-1.5' }} font-bold text-slate-900">
                        {{ $billingEmptyHeading }}
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                        {{ $billingEmptyDescription }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100">
                                <th class="text-left px-5 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider whitespace-nowrap">No. Invoice</th>
                                <th class="text-left px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Nama Event</th>
                                <th class="text-left px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider whitespace-nowrap">Paket</th>
                                <th class="text-center px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider whitespace-nowrap">Tanggal</th>
                                <th class="text-center px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider whitespace-nowrap">Metode</th>
                                <th class="text-center px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider whitespace-nowrap">Jumlah</th>
                                <th class="text-center px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Status</th>
                                <th class="text-center px-5 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($payments as $payment)
                                @php
                                    $statusValue = $payment->status instanceof \App\Enums\PaymentStatus
                                        ? $payment->status->value
                                        : (string) $payment->status;
                                    $statusConfig = match ($statusValue) {
                                        'paid'      => ['label' => 'Lunas',          'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80', 'dot' => 'bg-emerald-500'],
                                        'pending'   => ['label' => 'Menunggu Bayar', 'class' => 'bg-orange-50 text-orange-700 border border-orange-200/80',   'dot' => 'bg-orange-500'],
                                        'failed'    => ['label' => 'Gagal',          'class' => 'bg-rose-50 text-rose-700 border border-rose-200/80',         'dot' => 'bg-rose-500'],
                                        'expired'   => ['label' => 'Kedaluwarsa',    'class' => 'bg-slate-100 text-slate-600 border border-slate-200',        'dot' => 'bg-slate-400'],
                                        'cancelled' => ['label' => 'Dibatalkan',     'class' => 'bg-slate-100 text-slate-500 border border-slate-200',        'dot' => 'bg-slate-400'],
                                        default     => ['label' => ucfirst($statusValue), 'class' => 'bg-slate-100 text-slate-600 border border-slate-200', 'dot' => 'bg-slate-400'],
                                    };
                                    $pkgCfg = \App\Support\PublicationPackage::find($payment->package_name ?? '');

                                    $payType = strtolower((string) ($payment->payment_type ?? ''));
                                    $methodConfig = match (true) {
                                        $payType === '' => null,
                                        str_contains($payType, 'qris') => [
                                            'label' => 'QRIS',
                                            'class' => 'bg-violet-50 text-violet-700 border-violet-200/80',
                                            'icon'  => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z',
                                        ],
                                        str_contains($payType, 'bank_transfer') || str_contains($payType, '_va') || str_contains($payType, 'echannel') || str_contains($payType, 'bca') || str_contains($payType, 'mandiri') || str_contains($payType, 'bni') || str_contains($payType, 'bri') || str_contains($payType, 'permata') || str_contains($payType, 'cimb') || str_contains($payType, 'danamon') || str_contains($payType, 'bsi') => [
                                            'label' => match (true) {
                                                str_contains($payType, 'bca') => 'BCA VA',
                                                str_contains($payType, 'mandiri') || str_contains($payType, 'echannel') => 'Mandiri VA',
                                                str_contains($payType, 'bni') => 'BNI VA',
                                                str_contains($payType, 'bri') => 'BRI VA',
                                                str_contains($payType, 'permata') => 'Permata VA',
                                                str_contains($payType, 'cimb') => 'CIMB VA',
                                                str_contains($payType, 'danamon') => 'Danamon VA',
                                                str_contains($payType, 'bsi') => 'BSI VA',
                                                default => 'Virtual Account',
                                            },
                                            'class' => 'bg-blue-50 text-blue-700 border-blue-200/80',
                                            'icon'  => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z',
                                        ],
                                        str_contains($payType, 'gopay') || str_contains($payType, 'shopeepay') || str_contains($payType, 'dana') || str_contains($payType, 'ovo') || str_contains($payType, 'linkaja') => [
                                            'label' => match (true) {
                                                str_contains($payType, 'gopay') => 'GoPay',
                                                str_contains($payType, 'shopeepay') => 'ShopeePay',
                                                str_contains($payType, 'dana') => 'DANA',
                                                str_contains($payType, 'ovo') => 'OVO',
                                                str_contains($payType, 'linkaja') => 'LinkAja',
                                                default => 'E-Wallet',
                                            },
                                            'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                            'icon'  => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
                                        ],
                                        str_contains($payType, 'credit_card') => [
                                            'label' => 'Kartu Kredit',
                                            'class' => 'bg-amber-50 text-amber-800 border-amber-200/80',
                                            'icon'  => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                                        ],
                                        str_contains($payType, 'cstore') || str_contains($payType, 'indomaret') || str_contains($payType, 'alfamart') => [
                                            'label' => match (true) {
                                                str_contains($payType, 'indomaret') => 'Indomaret',
                                                str_contains($payType, 'alfamart') => 'Alfamart',
                                                default => 'Gerai Retail',
                                            },
                                            'class' => 'bg-orange-50 text-orange-700 border-orange-200/80',
                                            'icon'  => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
                                        ],
                                        default => [
                                            'label' => strtoupper(str_replace('_', ' ', $payType)),
                                            'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                                            'icon'  => null,
                                        ],
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/75 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-mono text-xs font-bold text-brand-700 bg-indigo-50/80 border border-indigo-100 px-2.5 py-1 rounded-lg">
                                            #{{ $payment->invoice_number }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-800 font-semibold max-w-[220px]">
                                        <span class="line-clamp-2">{{ $payment->event?->title ?? '—' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-700 whitespace-nowrap">
                                        <span class="font-medium">{{ $pkgCfg['name'] ?? ($payment->package_name ? ucfirst(str_replace('_', ' ', $payment->package_name)) : 'Layanan Vola') }}</span>
                                        @if ($payment->package_duration_days)
                                            <span class="block text-[11px] text-slate-400">{{ $payment->package_duration_days }} hari</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-slate-500 text-xs font-medium whitespace-nowrap">
                                        {{ $payment->created_at->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center">
                                            @if ($methodConfig)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold border {{ $methodConfig['class'] }}">
                                                    @if ($methodConfig['icon'])
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $methodConfig['icon'] }}"/>
                                                        </svg>
                                                    @endif
                                                    <span>{{ $methodConfig['label'] }}</span>
                                                </span>
                                            @else
                                                <span class="text-slate-400 text-xs">—</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $statusConfig['class'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                                                <span>{{ $statusConfig['label'] }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            {{-- Tombol Detail Invoice --}}
                                            <a href="{{ route('eo.billing.show', $payment) }}"
                                               title="Lihat Detail Invoice"
                                               class="inline-flex items-center gap-1.5 h-8 px-2.5 text-xs font-bold border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] rounded-lg shadow-2xs transition-all active:scale-95">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>Detail</span>
                                            </a>

                                            {{-- Tombol Halaman Cetak Invoice PDF --}}
                                            <a href="{{ route('eo.billing.preview', $payment) }}"
                                               target="_blank"
                                               title="Unduh / Cetak Invoice PDF"
                                               aria-label="Unduh / Cetak Invoice PDF"
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/80 hover:bg-emerald-600 hover:text-white hover:shadow-xs transition-all duration-150 group">
                                                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                            </a>

                                            @if ($statusValue === 'pending' && $payment->snap_token)
                                                <button type="button"
                                                        onclick="reopenSnap('{{ $payment->snap_token }}', '{{ $payment->id }}')"
                                                        class="inline-flex items-center gap-1 h-8 px-3 text-xs font-bold text-white bg-orange-500 hover:bg-orange-600 rounded-lg shadow-2xs transition-all active:scale-95 cursor-pointer">
                                                    <span>Bayar</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Navigasi Pagination --}}
                @if ($payments instanceof \Illuminate\Pagination\LengthAwarePaginator && $payments->total() > 0)
                    <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40">
                        {{ $payments->withQueryString()->links('components.pagination') }}
                    </div>
                @endif
            @endif
        </section>

    @endif

</div>

    {{-- ================================================================
         ALPINE.JS COMPONENT + MIDTRANS SNAP
    ================================================================ --}}
    @push('scripts')
        <script>
            const MIDTRANS_SNAP_URL = @json(config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js');
            const MIDTRANS_CLIENT_KEY = @json(config('services.midtrans.client_key'));
            let midtransSnapPromise = null;

            function loadMidtransSnap() {
                if (typeof snap !== 'undefined') {
                    return Promise.resolve(snap);
                }

                if (midtransSnapPromise) {
                    return midtransSnapPromise;
                }

                midtransSnapPromise = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = MIDTRANS_SNAP_URL;
                    script.async = true;
                    script.dataset.clientKey = MIDTRANS_CLIENT_KEY;
                    script.onload = () => {
                        if (typeof snap !== 'undefined') {
                            resolve(snap);
                        } else {
                            midtransSnapPromise = null;
                            reject(new Error('Midtrans Snap tidak dapat dimuat.'));
                        }
                    };
                    script.onerror = () => {
                        midtransSnapPromise = null;
                        reject(new Error('Midtrans Snap tidak dapat dimuat.'));
                    };
                    document.head.appendChild(script);
                });

                return midtransSnapPromise;
            }

            // Package catalogue mirrored from PHP (prices are validated backend-side)
            const PACKAGES = @json(array_values($packages));
            const BILLING_EVENTS = @json($events->map(fn ($e) => ['id' => (string) $e->id, 'title' => $e->title])->values()->all());

            function billingApp() {
                return {
                    selectedPackage: '',
                    selectedEventId: '{{ $selectedEvent?->id ?? '' }}',
                    openEventSelect: false,
                    loading: false,
                    errorMsg: '',
                    paymentId: null,

                    init() {
                        const params = new URLSearchParams(window.location.search);
                        if (params.get('event_id')) {
                            this.selectedEventId = params.get('event_id');
                        }
                    },

                    pickEvent(id) {
                        this.selectedEventId = String(id);
                        this.openEventSelect = false;
                        this.errorMsg = '';
                    },

                    selectedEventLabel() {
                        const found = BILLING_EVENTS.find(e => e.id === String(this.selectedEventId));
                        return found ? found.title : '— Pilih Event —';
                    },

                    selectPackage(slug) {
                        this.selectedPackage = slug;
                        this.errorMsg = '';
                    },

                    getPackage() {
                        return PACKAGES.find(p => p.slug === this.selectedPackage) || null;
                    },

                    packageName() {
                        return this.getPackage()?.name ?? '';
                    },

                    packageDuration() {
                        return this.getPackage()?.duration_days ?? '';
                    },

                    packagePrice() {
                        const price = this.getPackage()?.price ?? 0;
                        return 'Rp ' + price.toLocaleString('id-ID');
                    },

                    async pay() {
                        if (!this.selectedEventId || !this.selectedPackage) {
                            this.errorMsg = 'Pilih event dan paket terlebih dahulu.';
                            return;
                        }

                        this.loading = true;
                        this.errorMsg = '';

                        try {
                            const resp = await fetch('{{ route('eo.billing.invoice.create') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({
                                    event_id: this.selectedEventId,
                                    package_slug: this.selectedPackage,
                                }),
                            });

                            const data = await resp.json();

                            if (!resp.ok) {
                                this.errorMsg = data.error || 'Terjadi kesalahan. Silakan coba lagi.';
                                this.loading = false;
                                return;
                            }

                            this.paymentId = data.payment_id ?? null;

                            const snapClient = await loadMidtransSnap();
                            snapClient.pay(data.snap_token, {
                                onSuccess: () => {
                                    this.loading = false;
                                    if (this.paymentId) {
                                        window.location.href = `/eo/billing/${this.paymentId}/finish`;
                                    } else {
                                        window.location.reload();
                                    }
                                },
                                onPending: () => {
                                    this.loading = false;
                                    window.location.reload();
                                },
                                onError: () => {
                                    this.loading = false;
                                    this.errorMsg = 'Pembayaran gagal. Silakan coba lagi.';
                                },
                                onClose: () => {
                                    this.loading = false;
                                    window.location.reload();
                                },
                            });

                        } catch (e) {
                            this.loading = false;
                            this.errorMsg = 'Gagal memuat pembayaran atau menghubungi server. Periksa koneksi internet Anda.';
                        }
                    },
                };
            }

            // Re-open Snap popup for an existing pending invoice
            async function reopenSnap(token, paymentId) {
                try {
                    const snapClient = await loadMidtransSnap();
                    snapClient.pay(token, {
                        onSuccess: () => {
                            if (paymentId) {
                                window.location.href = `/eo/billing/${paymentId}/finish`;
                            } else {
                                window.location.reload();
                            }
                        },
                        onPending: () => window.location.reload(),
                        onError: () => {
                            if (typeof window.showEoNoticeModal === 'function') {
                                window.showEoNoticeModal({
                                    title: 'Pembayaran Gagal',
                                    message: 'Pembayaran tidak dapat diselesaikan saat ini. Silakan coba lagi.',
                                    tone: 'rose',
                                });
                            }
                        },
                        onClose: () => window.location.reload(),
                    });
                } catch (e) {
                    if (typeof window.showEoNoticeModal === 'function') {
                        window.showEoNoticeModal({
                            title: 'Gagal Memuat Pembayaran',
                            message: 'Midtrans Snap belum dapat dimuat. Periksa koneksi internet Anda lalu coba lagi.',
                            tone: 'amber',
                        });
                    }
                }
            }
        </script>
    @endpush

</x-layouts.eo>
