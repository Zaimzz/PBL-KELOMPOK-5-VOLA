<x-layouts.eo title="Beranda EO — Vola">
    @php
        $verificationValue = $organizerProfile?->verification_status?->value;
        $firstName = explode(' ', trim((string) (auth()->user()->name ?? 'EO')))[0];
    @endphp

    <div class="space-y-7">

        {{-- Hero Banner Dinamis (Hybrid Admin + Crew) --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-brand-600 via-indigo-700 to-slate-900 p-6 sm:p-8 text-white shadow-lg shadow-indigo-900/10">
            <div class="pointer-events-none absolute -right-12 -bottom-14 w-64 h-64 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-24 -top-10 w-40 h-40 rounded-full bg-indigo-400/20 blur-2xl" aria-hidden="true"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl">
                    {{-- Status Pill --}}
                    @if ($verificationValue === 'verified')
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold tracking-wider uppercase bg-white/15 text-white border border-white/20 mb-3">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                            </span>
                            Partner Terverifikasi Resmi
                        </span>
                    @elseif ($verificationValue === 'pending')
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold tracking-wider uppercase bg-amber-400/20 text-amber-100 border border-amber-300/30 mb-3">
                            <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                            Menunggu Verifikasi Admin
                        </span>
                    @elseif ($verificationValue === 'rejected')
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold tracking-wider uppercase bg-red-500/25 text-red-100 border border-red-300/30 mb-3">
                            <span class="w-2 h-2 rounded-full bg-red-300"></span>
                            Verifikasi Perlu Diperbarui
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold tracking-wider uppercase bg-white/15 text-indigo-100 border border-white/20 mb-3">
                            <span class="w-2 h-2 rounded-full bg-indigo-200"></span>
                            Dashboard Event Organizer
                        </span>
                    @endif

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                        Selamat {{ $greetingTime }}, {{ $firstName }}!
                    </h1>

                    <p class="mt-2 text-sm text-indigo-100 leading-relaxed">
                        @if ($pendingApplicantsCount > 0 || $awaitingPaymentCount > 0)
                            Saat ini ada
                            @if ($pendingApplicantsCount > 0)
                                <strong class="text-white font-bold">{{ $pendingApplicantsCount }} pendaftar</strong> menunggu seleksi
                            @endif
                            @if ($pendingApplicantsCount > 0 && $awaitingPaymentCount > 0)
                                dan
                            @endif
                            @if ($awaitingPaymentCount > 0)
                                <strong class="text-white font-bold">{{ $awaitingPaymentCount }} event</strong> menunggu pembayaran publikasi
                            @endif.
                        @elseif ($activeCount > 0)
                            Ada <strong class="text-white font-bold">{{ $activeCount }} event aktif</strong> yang sedang tayang. Pantau pendaftar dan koordinasikan tim crew Anda di sini.
                        @else
                            Kelola rekrutmen crew, kurasi pendaftaran, dan kelancaran publikasi event Anda dalam satu tempat.
                        @endif
                    </p>
                </div>

                {{-- Quick Jump Actions --}}
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('eo.events.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-brand-700 hover:bg-indigo-50 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all active:scale-95">
                        <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Buat Event Baru
                    </a>

                    @if ($pendingApplicantsCount > 0)
                        <a href="{{ route('eo.applicants.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-500/40 hover:bg-indigo-500/60 border border-white/25 text-white font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-95">
                            <svg class="w-4 h-4 text-indigo-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Seleksi Pendaftar
                            <span class="bg-amber-400 text-slate-900 text-[10px] px-1.5 py-0.5 rounded-full font-extrabold">{{ $pendingApplicantsCount }}</span>
                        </a>
                    @elseif ($awaitingPaymentCount > 0 && Route::has('eo.billing.index'))
                        <a href="{{ route('eo.billing.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-orange-500/80 hover:bg-orange-500 border border-white/25 text-white font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            Bayar Tagihan
                            <span class="bg-white text-orange-700 text-[10px] px-1.5 py-0.5 rounded-full font-extrabold">{{ $awaitingPaymentCount }}</span>
                        </a>
                    @else
                        <a href="{{ route('eo.events.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-95">
                            Kelola Event
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- Alert Verifikasi / Profil Belum Lengkap --}}
        @if (! $organizerProfile)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-900">Profil Organisasi Belum Dibuat</p>
                        <p class="text-xs sm:text-sm text-amber-800 mt-0.5">Lengkapi identitas organisasi Anda agar dapat membuat dan mengajukan event untuk dipublikasikan.</p>
                    </div>
                </div>
                <a href="{{ route('eo.organization') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 transition-colors">
                    Lengkapi Profil
                </a>
            </div>
        @elseif ($verificationValue === 'pending')
            <div class="flex items-start gap-3 p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200">
                <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-amber-900">Profil Organisasi Menunggu Verifikasi</p>
                    <p class="text-xs sm:text-sm text-amber-800 mt-0.5">Akun Anda sedang diperiksa admin. Anda tetap bisa menyusun draft event, lalu mengirimkannya untuk review setelah akun terverifikasi.</p>
                </div>
            </div>
        @elseif ($verificationValue === 'rejected')
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-red-50 border border-red-200">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-red-100 text-red-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-red-900">Profil Organisasi Ditolak</p>
                        @if ($organizerProfile->rejection_reason)
                            <p class="text-xs sm:text-sm text-red-800 mt-0.5">Alasan: {{ $organizerProfile->rejection_reason }}</p>
                        @endif
                        <p class="text-xs text-red-700 mt-1">Perbarui data dan dokumen legalitas Anda, lalu ajukan verifikasi ulang.</p>
                    </div>
                </div>
                <a href="{{ route('eo.organization.edit') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shrink-0 transition-colors">
                    Perbaiki Profil
                </a>
            </div>
        @endif

        {{-- Overview Metrics (4 Kartu Seimbang ala Admin) --}}
        <section aria-label="Ringkasan Metrik">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                {{-- 1. Total Event --}}
                <a href="{{ route('eo.events.index') }}"
                   class="group bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-indigo-500/10 hover:border-indigo-200/80">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-500">Total Event</p>
                            <p class="text-3xl font-extrabold text-gray-900 mt-1">{{ number_format($totalEvents) }}</p>
                            <p class="text-xs font-semibold text-emerald-600 mt-2 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                {{ $activeCount }} aktif &bull; {{ $draftCount }} draft
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                </a>

                {{-- 2. Menunggu Review --}}
                <a href="{{ route('eo.events.index', ['status' => 'pending_review']) }}"
                   class="group bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-amber-500/10 hover:border-amber-200/80">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-500">Menunggu Review</p>
                            <p class="text-3xl font-extrabold text-amber-600 mt-1">{{ number_format($pendingReviewCount) }}</p>
                            <p class="text-xs text-gray-500 font-medium mt-2">Dalam antrean kurasi</p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                </a>

                {{-- 3. Menunggu Pembayaran --}}
                <a href="{{ Route::has('eo.billing.index') ? route('eo.billing.index') : route('eo.events.index') }}"
                   class="group bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-orange-500/10 hover:border-orange-200/80">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-500">Menunggu Pembayaran</p>
                            <p class="text-3xl font-extrabold text-orange-600 mt-1">{{ number_format($awaitingPaymentCount) }}</p>
                            <p class="text-xs text-gray-500 font-medium mt-2">
                                {{ $awaitingPaymentCount > 0 ? 'Segera selesaikan tagihan' : 'Tidak ada tagihan tertunda' }}
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                    </div>
                </a>

                {{-- 4. Pendaftar Menunggu Seleksi --}}
                <a href="{{ route('eo.applicants.index') }}"
                   class="group bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-indigo-500/10 hover:border-indigo-200/80">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-500">Pendaftar Menunggu</p>
                            <p class="text-3xl font-extrabold text-gray-900 mt-1">{{ number_format($pendingApplicantsCount) }}</p>
                            <p class="text-xs text-gray-500 font-medium mt-2">
                                {{ $pendingApplicantsCount > 0 ? 'Siap ditinjau & diseleksi' : 'Semua pendaftar tertangani' }}
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform duration-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    </div>
                </a>
            </div>

            {{-- Notifikasi Event Ditolak jika ada --}}
            @if ($rejectedCount > 0)
                <div class="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-red-50/80 border border-red-200/80">
                    <div class="flex items-center gap-2.5 text-sm text-red-800">
                        <span class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                        <span>Ada <strong class="font-bold">{{ $rejectedCount }} event ditolak</strong> yang perlu diperbaiki sebelum diajukan kembali.</span>
                    </div>
                    <a href="{{ route('eo.events.index', ['status' => 'rejected']) }}" class="text-xs font-bold text-red-700 hover:text-red-900 underline shrink-0">
                        Lihat Event Ditolak &rarr;
                    </a>
                </div>
            @endif
        </section>

        {{-- Daftar Event Terbaru --}}
        <section>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Event Terbaru Anda</h2>
                    <p class="text-sm text-gray-500">Pantau status kurasi, posisi crew, dan aksi cepat untuk event terbaru.</p>
                </div>
                <a href="{{ route('eo.events.index') }}" class="inline-flex items-center gap-1 text-sm text-brand-600 hover:text-brand-700 font-semibold shrink-0">
                    Lihat Semua Event
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            @if ($events->isEmpty())
                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6">
                    <x-empty-state
                        title="Belum ada event"
                        description="Mulai dengan membuat event pertama Anda untuk merekrut crew di VOLA."
                    >
                        <x-slot name="action">
                            <a href="{{ route('eo.events.create') }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Buat Event Pertama
                            </a>
                        </x-slot>
                    </x-empty-state>
                </div>
            @else
                <div class="flex flex-col gap-4">
                    @foreach ($events as $event)
                        @php
                            $totalQuota = $event->positions->sum('quota');
                            $positionCount = $event->positions->count();
                        @endphp
                        <div class="group bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:border-indigo-200 hover:shadow-md">
                            <div class="flex flex-col sm:flex-row items-stretch">
                                {{-- Poster --}}
                                <div class="h-40 sm:h-auto sm:w-44 shrink-0 bg-slate-100 overflow-hidden relative">
                                    @if ($event->poster_path)
                                        <img src="{{ $event->poster_thumb_url }}"
                                             @if ($event->poster_srcset)
                                                 srcset="{{ $event->poster_srcset }}"
                                                 sizes="(min-width: 640px) 176px, 100vw"
                                             @endif
                                             alt="Poster {{ $event->title }}"
                                             width="400" height="300"
                                             loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                             fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                                             decoding="async"
                                             onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center min-h-[120px] gap-1.5 text-slate-400">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="text-[11px] font-medium">Tanpa Poster</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Content --}}
                                <div class="flex-1 p-4 sm:p-5 flex flex-col justify-between gap-4 min-w-0">
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap mb-2">
                                            <x-badge-status :status="$event->status->value" />
                                            @if ($event->category)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                                    {{ $event->category->name }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="font-bold text-slate-900 text-base sm:text-lg leading-snug truncate">
                                            {{ $event->title }}
                                        </h3>

                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2 text-xs text-gray-500">
                                            @if ($event->start_date)
                                                <span class="inline-flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                    </svg>
                                                    {{ $event->start_date->translatedFormat('d M Y') }}
                                                </span>
                                            @endif
                                            @if ($event->location)
                                                <span class="inline-flex items-center gap-1.5 truncate max-w-xs">
                                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                    </svg>
                                                    <span class="truncate">{{ $event->location }}</span>
                                                </span>
                                            @endif
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                </svg>
                                                {{ $positionCount }} posisi{{ $totalQuota > 0 ? ' • '.$totalQuota.' kuota' : '' }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Actions --}}
                                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                                        @if (in_array($event->status->value, ['draft', 'rejected'], true))
                                            <a href="{{ route('eo.events.edit', $event) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-brand-600 text-white rounded-xl hover:bg-brand-700 transition-colors">
                                                Kelola Event
                                            </a>
                                        @elseif ($event->status->value === 'awaiting_payment' && Route::has('eo.billing.index'))
                                            <a href="{{ route('eo.billing.index', ['event_id' => $event->id]) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-orange-500 text-white rounded-xl hover:bg-orange-600 transition-colors">
                                                Bayar Sekarang
                                            </a>
                                            <a href="{{ route('eo.events.show', $event) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-colors">
                                                Lihat Detail
                                            </a>
                                        @elseif ($event->status->value === 'active')
                                            <a href="{{ route('eo.applicants.index', ['event_id' => $event->id]) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-brand-600 text-white rounded-xl hover:bg-brand-700 transition-colors">
                                                Kelola Pendaftar
                                            </a>
                                            <a href="{{ route('eo.events.show', $event) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-colors">
                                                Lihat Detail
                                            </a>
                                        @else
                                            <a href="{{ route('eo.events.show', $event) }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-colors">
                                                Lihat Detail
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

    </div>
</x-layouts.eo>
