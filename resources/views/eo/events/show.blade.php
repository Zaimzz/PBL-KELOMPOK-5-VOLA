<x-layouts.eo :title="$event->title">
    @php
        $statusValue = $event->status->value;
        $totalQuota = (int) $event->positions->sum('quota');
        $totalAccepted = (int) $event->positions->sum('accepted_applications_count');
        $totalApplicants = (int) $event->positions->sum('applications_count');

        $dateText = $event->start_date
            ? ($event->end_date && $event->end_date->ne($event->start_date)
                ? $event->start_date->translatedFormat('d F Y').' – '.$event->end_date->translatedFormat('d F Y')
                : $event->start_date->translatedFormat('d F Y'))
            : 'Belum ditentukan';

        $timeText = $event->start_time
            ? $event->start_time.($event->end_time ? ' – '.$event->end_time.' WIB' : ' WIB')
            : 'Waktu menyusul';

        $locationText = ($event->location && $event->city && stripos($event->location, $event->city) !== false)
            ? $event->location
            : (trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ') ?: 'Belum ditentukan');

        $deadlineText = $event->registration_deadline?->translatedFormat('d F Y') ?? 'Belum ditentukan';

        $backUrl = $backNavigation['url'] ?? route('eo.events.index');
        $backLabel = $backNavigation['label'] ?? 'Kembali ke Event Saya';
        $isFromEdit = ($backNavigation['source'] ?? '') === 'edit';
        $originMenu = $backNavigation['menu'] ?? 'events';
        $editRouteParams = $isFromEdit
            ? ($originMenu !== 'events' ? ['event' => $event, 'menu' => $originMenu] : $event)
            : ($originMenu !== 'events' ? ['event' => $event, 'from' => 'show', 'menu' => $originMenu] : ['event' => $event, 'from' => 'show']);
        $positionEditParams = $originMenu !== 'events'
            ? ['event' => $event, 'from' => 'show', 'menu' => $originMenu]
            : $event;
    @endphp

    <div class="w-full space-y-6">

        {{-- Navigasi Kembali --}}
        <div>
            <nav class="flex items-center">
                <a href="{{ $backUrl }}"
                   class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
                    <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>{{ $backLabel }}</span>
                </a>
            </nav>
        </div>

        {{-- Hero Detail Event --}}
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-5 sm:p-6 lg:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 space-y-5">
                <div class="flex flex-col md:flex-row gap-5 lg:gap-6 items-start">
                    {{-- Poster Event (Ukuran Baku 16:10) --}}
                    <div class="w-full md:w-72 lg:w-80 h-48 sm:h-52 md:h-[200px] shrink-0 relative rounded-2xl overflow-hidden bg-slate-100 border border-indigo-100/80 shadow-xs group">
                        @if ($event->poster_path)
                            <img src="{{ $event->poster_medium_url }}"
                                 @if ($event->poster_srcset)
                                     srcset="{{ $event->poster_srcset }}"
                                     sizes="(min-width: 1024px) 320px, (min-width: 768px) 288px, 100vw"
                                 @endif
                                 alt="Poster {{ $event->title }}"
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                 onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center gap-1.5 text-slate-400 bg-gradient-to-br from-slate-100 to-indigo-50/60">
                                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="text-[11px] font-semibold">Tanpa Poster</span>
                            </div>
                        @endif

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/35 via-transparent to-transparent pointer-events-none"></div>
                        <div class="absolute top-3 left-3">
                            <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                                {{ $event->category?->name ?? 'Umum' }}
                            </span>
                        </div>
                    </div>

                    {{-- Info Utama & Aksi EO --}}
                    <div class="flex-1 min-w-0 w-full md:min-h-[200px] flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <x-badge-status :status="$statusValue" />
                                @if ($event->city)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/90 border border-slate-200/80 text-slate-600 text-[11px] font-bold">
                                        {{ $event->city }}
                                    </span>
                                @endif
                                <span class="text-xs text-slate-500">
                                    &bull; {{ $event->positions->count() }} Posisi &bull; Kuota {{ $totalQuota }} Crew
                                </span>
                            </div>

                            <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                                {{ $event->title }}
                            </h1>

                            @if ($statusValue === 'rejected' && $event->rejection_reason)
                                <div class="mt-3 flex items-start gap-2.5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200/90 text-rose-800 max-w-2xl">
                                    <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                    </svg>
                                    <p class="text-xs sm:text-sm leading-relaxed">
                                        <strong>Alasan Penolakan Admin:</strong> {{ $event->rejection_reason }}
                                    </p>
                                </div>
                            @elseif ($statusValue === 'pending_review')
                                <div class="mt-3 flex items-start gap-2.5 p-3.5 rounded-2xl bg-amber-50 border border-amber-200/90 text-amber-900 max-w-2xl">
                                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    <p class="text-xs sm:text-sm leading-relaxed">
                                        Event ini sedang dalam proses review admin dan terkunci sementara hingga keputusan keluar.
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Cepat Event --}}
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if (in_array($statusValue, ['active', 'closed', 'finished'], true))
                                <a href="{{ route('eo.applicants.index', ['event_id' => $event->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                                    <span>Seleksi Pendaftar ({{ $totalApplicants }})</span>
                                </a>
                                <a href="{{ route('eo.crew.index', ['event_id' => $event->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs sm:text-sm font-bold rounded-xl transition-all active:scale-95">
                                    <span>Koordinasi Crew ({{ $totalAccepted }})</span>
                                </a>
                            @endif

                            @if ($statusValue === 'awaiting_payment' && Route::has('eo.billing.index'))
                                <a href="{{ route('eo.billing.index', ['event_id' => $event->id]) }}"
                                   class="lp-btn-shimmer inline-flex items-center gap-1.5 px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95">
                                    <span>Bayar Sekarang</span>
                                </a>
                            @endif

                            @can('submit', $event)
                                <form action="{{ route('eo.events.submit', $event) }}"
                                      method="POST"
                                      data-confirm-tone="emerald"
                                      data-confirm-title="{{ $statusValue === 'rejected' ? 'Submit Ulang Event ke Admin?' : 'Kirim Event untuk Review Admin?' }}"
                                      data-confirm-message="Event {{ $event->title }} akan dikirim ke admin untuk proses kurasi sebelum dipublikasikan."
                                      data-confirm-label="{{ $statusValue === 'rejected' ? 'Ya, Submit Ulang' : 'Ya, Kirim Review' }}"
                                      class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="lp-btn-shimmer inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
                                        <span>{{ $statusValue === 'rejected' ? 'Submit Ulang untuk Review' : 'Kirim untuk Review' }}</span>
                                    </button>
                                </form>
                            @endcan

                            @can('update', $event)
                                <a href="{{ route('eo.events.edit', $editRouteParams) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs sm:text-sm font-bold rounded-xl transition-all active:scale-95">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit Rincian</span>
                                </a>
                            @endcan

                            @can('close', $event)
                                <form action="{{ route('eo.events.close', $event) }}"
                                      method="POST"
                                      data-confirm-tone="amber"
                                      data-confirm-title="Tutup Pendaftaran Event?"
                                      data-confirm-message="Pendaftaran crew untuk {{ $event->title }} akan ditutup sehingga pelamar baru tidak lagi dapat mendaftar."
                                      data-confirm-warning="Pendaftar yang sudah masuk sebelum ditutup tetap dapat Anda seleksi di halaman Pendaftar."
                                      data-confirm-label="Ya, Tutup Rekrutmen"
                                      class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-4 py-2 border border-amber-200 bg-amber-50/80 hover:bg-amber-100 text-amber-800 text-xs sm:text-sm font-bold rounded-xl transition-all active:scale-95 cursor-pointer">
                                        <span>Tutup Rekrutmen</span>
                                    </button>
                                </form>
                            @endcan

                            @can('finish', $event)
                                <form action="{{ route('eo.events.finish', $event) }}"
                                      method="POST"
                                      data-confirm-tone="slate"
                                      data-confirm-title="Tandai Event Sebagai Selesai?"
                                      data-confirm-message="Status event {{ $event->title }} akan diubah menjadi selesai dan rekrutmen ditutup permanen."
                                      data-confirm-label="Ya, Tandai Selesai"
                                      class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-4 py-2 border border-slate-200 bg-slate-50/90 hover:bg-slate-100 hover:border-slate-300 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition-all active:scale-95 cursor-pointer">
                                        <span>Tandai Selesai</span>
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>

                {{-- Strip Ringkasan Jadwal, Lokasi & Kuota --}}
                <div class="pt-4 border-t border-indigo-100/80 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-0 lg:divide-x lg:divide-indigo-100/80">
                    <div class="flex items-start gap-2.5 lg:pr-4">
                        <div class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tanggal Pelaksanaan</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $dateText }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 lg:px-4">
                        <div class="w-8 h-8 rounded-xl bg-white border border-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Waktu Event</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $timeText }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 lg:px-4">
                        <div class="w-8 h-8 rounded-xl bg-white border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lokasi</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5 line-clamp-2">{{ $locationText }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 lg:pl-4">
                        <div class="w-8 h-8 rounded-xl bg-white border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-rose-600 uppercase tracking-wider">Batas Pendaftaran</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $deadlineText }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Konten Utama Detail Event (12 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kolom Kiri (8 Kolom): Deskripsi, Posisi Crew, Benefit --}}
            <div class="lg:col-span-8 space-y-6 min-w-0">
                {{-- Deskripsi Event --}}
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h12"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Deskripsi Event</h2>
                            <p class="text-[11px] text-slate-500">Gambaran kegiatan dan kebutuhan tim lapangan</p>
                        </div>
                    </div>
                    <div class="p-5 sm:p-6">
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $event->description ?: 'Belum ada deskripsi.' }}</p>
                    </div>
                </div>

                {{-- Posisi Crew --}}
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">Posisi Crew</h2>
                                <p class="text-[11px] text-slate-500">{{ $event->positions->count() }} posisi &bull; total kuota {{ $totalQuota }} crew</p>
                            </div>
                        </div>
                        @can('update', $event)
                            <a href="{{ route('eo.events.edit', $positionEditParams) }}"
                               class="text-xs font-bold text-brand-600 hover:text-brand-700 inline-flex items-center gap-1">
                                <span>Kelola Posisi</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @endcan
                    </div>

                    @if ($event->positions->isEmpty())
                        <div class="p-8 text-center">
                            <p class="text-sm font-semibold text-slate-700">Belum ada posisi untuk event ini.</p>
                            @can('update', $event)
                                <p class="text-xs text-slate-500 mt-1 mb-4">Tambahkan minimal 1 posisi crew agar event dapat diajukan untuk review.</p>
                                <a href="{{ route('eo.events.edit', $positionEditParams) }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition-colors">
                                    <span>Tambah Posisi di Edit Rincian</span>
                                </a>
                            @endcan
                        </div>
                    @else
                        <div class="divide-y divide-slate-200/75">
                            @foreach ($event->positions as $position)
                                @php
                                    $posAccepted = (int) ($position->accepted_applications_count ?? 0);
                                    $posApplicants = (int) ($position->applications_count ?? 0);
                                    $posPct = $position->quota > 0 ? min(100, (int) round(($posAccepted / $position->quota) * 100)) : 0;
                                @endphp
                                <div class="p-5 sm:px-6 hover:bg-slate-50/70 transition-colors space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $position->name }}</h3>
                                                @if ($position->category)
                                                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[11px] font-bold">
                                                        {{ $position->category }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($position->description)
                                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $position->description }}</p>
                                            @endif
                                            @if ($position->requirements)
                                                <p class="text-xs text-slate-500 leading-relaxed pt-1">
                                                    <strong class="text-slate-700">Persyaratan:</strong> {{ $position->requirements }}
                                                </p>
                                            @endif
                                        </div>
                                        <span class="shrink-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200/70">
                                            Kuota {{ $position->quota }}
                                        </span>
                                    </div>

                                    @if (in_array($statusValue, ['active', 'closed', 'finished'], true))
                                        <div class="pt-2 border-t border-slate-100">
                                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                                                <span>Terisi <strong class="text-slate-800">{{ $posAccepted }}</strong> / {{ $position->quota }} crew</span>
                                                <span>{{ $posApplicants }} pendaftar</span>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="crew-bar-grow h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500"
                                                     style="width: {{ max($posPct, $posAccepted > 0 ? 6 : 0) }}%"></div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kolom Kanan (4 Kolom): Kontak & PIC, Benefit, Zona Berbahaya --}}
            <div class="lg:col-span-4 space-y-6">
                {{-- Kontak & PIC --}}
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Kontak &amp; PIC</h2>
                            <p class="text-[11px] text-slate-500">Informasi narahubung kegiatan</p>
                        </div>
                    </div>

                    <dl class="divide-y divide-slate-200/75 text-sm">
                        <div class="px-5 py-3.5">
                            <dt class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Info Kontak</dt>
                            <dd class="text-slate-900 font-semibold mt-1 break-words">{{ $event->contact_info ?: '—' }}</dd>
                        </div>
                        <div class="px-5 py-3.5">
                            <dt class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">PIC Lapangan</dt>
                            <dd class="text-slate-900 font-semibold mt-1">
                                {{ $event->pic_name ?: '—' }}
                                @if ($event->pic_phone)
                                    <span class="text-slate-500 font-normal">({{ $event->pic_phone }})</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Benefit Crew --}}
                @if ($event->benefits)
                    <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-emerald-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-900">Benefit Crew</h2>
                                <p class="text-[11px] text-slate-500">Fasilitas yang didapatkan crew</p>
                            </div>
                        </div>
                        <ul class="p-5 grid grid-cols-2 lg:grid-cols-1 gap-2.5 text-xs sm:text-sm text-slate-700">
                            @foreach ($event->benefits as $benefit)
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center shrink-0 mt-0.5">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <span>{{ $benefit }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Zona Berbahaya --}}
                @can('delete', $event)
                    <div class="crew-reveal bg-white border border-rose-200/90 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-rose-100 bg-rose-50/60">
                            <h3 class="text-sm font-bold text-rose-800">Zona Berbahaya</h3>
                        </div>
                        <div class="p-5 space-y-3.5">
                            <p class="text-xs text-slate-500 leading-relaxed">Menghapus event ini bersifat permanen dan tidak dapat dibatalkan.</p>
                            <form action="{{ route('eo.events.destroy', $event) }}"
                                  method="POST"
                                  data-confirm-tone="rose"
                                  data-confirm-title="Hapus Event Secara Permanen?"
                                  data-confirm-message="Apakah Anda yakin ingin menghapus event {{ $event->title }}?"
                                  data-confirm-warning="Seluruh rincian event dan posisi yang terkait akan dihapus dan tindakan ini tidak dapat dibatalkan.">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full py-2.5 text-xs sm:text-sm font-bold text-rose-600 border border-rose-200 bg-rose-50/70 rounded-xl hover:bg-rose-100 transition-colors cursor-pointer">
                                    Hapus Event Ini
                                </button>
                            </form>
                        </div>
                    </div>
                @endcan
            </div>
        </div>

    </div>
</x-layouts.eo>
