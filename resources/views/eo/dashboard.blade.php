<x-layouts.eo title="Beranda EO">
@php
    $verificationValue = $organizerProfile?->verification_status?->value;
    $firstName = explode(' ', trim((string) (auth()->user()->name ?? 'EO')))[0] ?: 'EO';

    $activityBadgeMeta = static function (string $status): array {
        return match ($status) {
            'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70'],
            'pending_review' => ['label' => 'Menunggu Review', 'class' => 'bg-amber-50 text-amber-700 border-amber-200/70'],
            'awaiting_payment' => ['label' => 'Menunggu Bayar', 'class' => 'bg-orange-50 text-orange-700 border-orange-200/70'],
            'rejected' => ['label' => 'Perlu Revisi', 'class' => 'bg-rose-50 text-rose-700 border-rose-200/70'],
            'closed' => ['label' => 'Ditutup', 'class' => 'bg-sky-50 text-sky-700 border-sky-200/70'],
            'finished' => ['label' => 'Selesai', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200/70'],
            default => ['label' => 'Draft', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
        };
    };

    $needsAttentionItems = [];

    if (! $organizerProfile) {
        $needsAttentionItems[] = [
            'tone' => 'amber',
            'title' => 'Profil Organisasi Belum Dilengkapi',
            'description' => 'Isi data organisasi dan unggah dokumen legalitas agar akun Anda dapat diverifikasi dan event siap dipublikasikan.',
            'cta_label' => 'Lengkapi Profil',
            'cta_url' => route('eo.organization.edit', ['from' => 'dashboard']),
        ];
    } elseif ($verificationValue === 'rejected') {
        $reason = $organizerProfile->rejection_reason
            ? 'Alasan penolakan: '.$organizerProfile->rejection_reason.'. '
            : '';
        $needsAttentionItems[] = [
            'tone' => 'rose',
            'title' => 'Verifikasi Organisasi Perlu Diperbaiki',
            'description' => $reason.'Perbarui informasi dan dokumen organisasi Anda, lalu ajukan verifikasi ulang.',
            'cta_label' => 'Perbaiki Profil',
            'cta_url' => route('eo.organization.edit', ['from' => 'dashboard']),
        ];
    } elseif ($verificationValue === 'pending') {
        $needsAttentionItems[] = [
            'tone' => 'amber',
            'title' => 'Profil Organisasi Sedang Ditinjau Admin',
            'description' => 'Anda sudah bisa menyusun draft event dan mengatur posisi crew dari sekarang, lalu mengajukannya setelah akun terverifikasi.',
            'cta_label' => 'Lihat Profil Organisasi',
            'cta_url' => route('eo.organization'),
        ];
    }

    if ($awaitingPaymentCount > 0) {
        $needsAttentionItems[] = [
            'tone' => 'orange',
            'title' => "{$awaitingPaymentCount} Event Menunggu Pembayaran Publikasi",
            'description' => 'Selesaikan pembayaran tagihan agar event Anda langsung tayang dan dapat dilamar oleh crew.',
            'cta_label' => 'Bayar Tagihan',
            'cta_url' => route('eo.billing.index'),
        ];
    }

    if ($rejectedCount > 0) {
        $needsAttentionItems[] = [
            'tone' => 'rose',
            'title' => "{$rejectedCount} Event Perlu Revisi Sebelum Diajukan Ulang",
            'description' => 'Tinjau catatan penolakan dari admin dan perbarui detail event agar lolos kurasi.',
            'cta_label' => 'Tinjau Event Ditolak',
            'cta_url' => route('eo.events.index', ['status' => 'rejected']),
        ];
    }

    $needsAttentionItems = array_slice($needsAttentionItems, 0, 2);
@endphp

<div class="space-y-7">

    {{-- 1. Hero Ringkasan Beranda EO --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="max-w-3xl">
                @if ($verificationValue === 'verified')
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Partner Terverifikasi Resmi</span>
                    </span>
                @elseif ($verificationValue === 'pending')
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                        </span>
                        <span>Menunggu Verifikasi Admin</span>
                    </span>
                @elseif ($verificationValue === 'rejected')
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-100/90 border border-rose-200/80 text-rose-800 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span>Verifikasi Perlu Diperbarui</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Lengkapi Profil Organisasi</span>
                    </span>
                @endif

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                    Selamat {{ $greetingTime }}, {{ $firstName }}!
                    <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                        Siap kelola event hari ini?
                    </span>
                </h1>

                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    @if ($pendingApplicantsCount > 0 || $awaitingPaymentCount > 0)
                        Saat ini ada
                        @if ($pendingApplicantsCount > 0)
                            <strong class="text-slate-900">{{ $pendingApplicantsCount }} pendaftar crew</strong> menunggu seleksi Anda
                        @endif
                        @if ($pendingApplicantsCount > 0 && $awaitingPaymentCount > 0)
                            serta
                        @endif
                        @if ($awaitingPaymentCount > 0)
                            <strong class="text-slate-900">{{ $awaitingPaymentCount }} event</strong> menunggu pembayaran publikasi
                        @endif. Klik ringkasan di bawah untuk langsung menuju halaman terkait.
                    @elseif ($activeCount > 0)
                        Anda memiliki <strong class="text-slate-900">{{ $activeCount }} event aktif</strong> yang sedang tayang dan <strong class="text-slate-900">{{ $totalAcceptedCrew }} crew</strong> tergabung dalam tim. Pantau progres rekrutmen di bawah!
                    @else
                        Kelola pembuatan event, seleksi pendaftar crew, hingga koordinasi tim lapangan dengan lebih terstruktur dalam satu tempat.
                    @endif
                </p>
            </div>

            {{-- Status Pill Interaktif & CTA Utama --}}
            <div class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <a href="{{ route('eo.events.index') }}"
                       class="group inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-indigo-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <span><strong class="font-extrabold text-slate-900">{{ number_format($totalEvents) }}</strong> Event Saya</span>
                        @if ($activeCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold whitespace-nowrap shrink-0">
                                {{ number_format($activeCount) }} aktif
                            </span>
                        @elseif ($draftCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold whitespace-nowrap shrink-0">
                                {{ number_format($draftCount) }} draft
                            </span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="{{ route('eo.applicants.index') }}"
                       class="group inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-amber-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                        @if ($pendingApplicantsCount > 0)
                            <span><strong class="font-extrabold text-slate-900">{{ number_format($pendingApplicantsCount) }}</strong> Pendaftar Menunggu</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold whitespace-nowrap shrink-0">
                                Seleksi
                            </span>
                        @else
                            <span><strong class="font-extrabold text-slate-900">{{ number_format($totalAcceptedCrew) }}</strong> Crew Diterima</span>
                        @endif
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    @if ($awaitingPaymentCount > 0)
                        <a href="{{ route('eo.billing.index') }}"
                           class="group inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-orange-200/80 hover:border-orange-300 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-nowrap">
                            <span class="w-6 h-6 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                            </span>
                            <span><strong class="font-extrabold text-slate-900">{{ number_format($awaitingPaymentCount) }}</strong> Tagihan Publikasi</span>
                            <span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200/70 text-[10px] font-bold whitespace-nowrap shrink-0">
                                Bayar
                            </span>
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-orange-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @elseif ($pendingReviewCount > 0)
                        <a href="{{ route('eo.events.index', ['status' => 'pending_review']) }}"
                           class="group inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-amber-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-nowrap">
                            <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <span><strong class="font-extrabold text-slate-900">{{ number_format($pendingReviewCount) }}</strong> Menunggu Review</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-amber-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('eo.organization') }}"
                           class="group inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 rounded-xl bg-white/90 hover:bg-white border border-slate-200/80 hover:border-indigo-200 text-xs font-semibold text-slate-700 shadow-2xs transition-all duration-200 whitespace-nowrap">
                            <span class="w-6 h-6 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </span>
                            <span>
                                Organisasi
                                <strong class="font-extrabold text-slate-900">
                                    @if ($verificationValue === 'verified')
                                        Terverifikasi
                                    @elseif ($verificationValue === 'pending')
                                        Dalam Review
                                    @elseif ($verificationValue === 'rejected')
                                        Perlu Revisi
                                    @else
                                        Belum Lengkap
                                    @endif
                                </strong>
                            </span>
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Panel Kontekstual: Perlu Perhatianmu --}}
    @if ($needsAttentionItems !== [])
        <section class="space-y-3" aria-label="Perlu Perhatian Anda">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Perlu Perhatianmu</h2>
                    <p class="text-xs text-slate-500">Langkah cepat yang disarankan agar event Anda berjalan lancar</p>
                </div>
            </div>

            <div class="grid grid-cols-1 {{ count($needsAttentionItems) > 1 ? 'sm:grid-cols-2' : '' }} gap-3 items-stretch">
                @foreach ($needsAttentionItems as $notice)
                    @php
                        $toneStyles = match ($notice['tone']) {
                            'rose' => [
                                'strip' => 'bg-rose-500',
                                'icon_bg' => 'bg-rose-50 text-rose-600',
                                'btn' => 'bg-rose-600 hover:bg-rose-700 text-white',
                            ],
                            'orange' => [
                                'strip' => 'bg-orange-500',
                                'icon_bg' => 'bg-orange-50 text-orange-600',
                                'btn' => 'bg-orange-500 hover:bg-orange-600 text-white',
                            ],
                            default => [
                                'strip' => 'bg-amber-500',
                                'icon_bg' => 'bg-amber-50 text-amber-600',
                                'btn' => 'bg-amber-600 hover:bg-amber-700 text-white',
                            ],
                        };
                    @endphp
                    <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/85 rounded-2xl p-4 pl-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 h-full">
                        <span class="pointer-events-none absolute inset-y-0 left-0 w-1 {{ $toneStyles['strip'] }}" aria-hidden="true"></span>
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            <span class="w-10 h-10 rounded-xl {{ $toneStyles['icon_bg'] }} flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900">{{ $notice['title'] }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $notice['description'] }}</p>
                            </div>
                        </div>
                        <a href="{{ $notice['cta_url'] }}"
                           class="group w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl {{ $toneStyles['btn'] }} text-xs font-bold shadow-xs transition-all active:scale-95">
                            <span>{{ $notice['cta_label'] }}</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 2b. Panduan Alur Kerja 3 Langkah untuk EO Baru (0 Event) --}}
    @if ($totalEvents === 0)
        @php
            $step1Done = $verificationValue === 'verified';
            $step1Pending = $verificationValue === 'pending';
        @endphp
        <section class="crew-reveal bg-white border border-slate-200/85 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Alur Memulai Rekrutmen Crew di VOLA</h2>
                    <p class="text-xs text-slate-500">Ikuti 3 langkah ringkas ini untuk menayangkan event pertama Anda</p>
                </div>
                <a href="{{ route('eo.events.create', ['from' => 'dashboard']) }}" class="text-xs font-bold text-brand-600 hover:text-brand-700 inline-flex items-center gap-1 shrink-0">
                    <span>Mulai Buat Draft Event</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <a href="{{ route('eo.organization') }}"
                   class="group p-4 rounded-2xl border {{ $step1Done ? 'bg-emerald-50/40 border-emerald-200/80' : 'bg-slate-50/70 border-slate-200/80 hover:border-indigo-200 hover:bg-indigo-50/30' }} transition-all">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold {{ $step1Done ? 'bg-emerald-600 text-white' : ($step1Pending ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-brand-700') }}">
                            @if ($step1Done)
                                &check;
                            @else
                                1
                            @endif
                        </span>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $step1Done ? 'bg-emerald-100 text-emerald-700' : ($step1Pending ? 'bg-amber-100 text-amber-700' : 'bg-white text-slate-600 border border-slate-200') }}">
                            {{ $step1Done ? 'Selesai' : ($step1Pending ? 'Ditinjau' : 'Langkah 1') }}
                        </span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors">Verifikasi Organisasi</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Lengkapi identitas &amp; dokumen organisasi agar dapat mengajukan publikasi event.</p>
                </a>

                <a href="{{ route('eo.events.create', ['from' => 'dashboard']) }}"
                   class="group p-4 rounded-2xl border bg-slate-50/70 border-slate-200/80 hover:border-indigo-200 hover:bg-indigo-50/30 transition-all">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-100 text-brand-700 text-xs font-extrabold">2</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-white text-slate-600 border border-slate-200">Langkah 2</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors">Buat Event &amp; Posisi Crew</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Tentukan jadwal, lokasi, deskripsi, serta kuota divisi crew yang Anda butuhkan.</p>
                </a>

                <a href="{{ route('eo.applicants.index') }}"
                   class="group p-4 rounded-2xl border bg-slate-50/70 border-slate-200/80 hover:border-indigo-200 hover:bg-indigo-50/30 transition-all">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-100 text-brand-700 text-xs font-extrabold">3</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-white text-slate-600 border border-slate-200">Langkah 3</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors">Kurasi &amp; Seleksi Crew</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Review profil pendaftar, terima kandidat terbaik, dan koordinasikan tim di lapangan.</p>
                </a>
            </div>
        </section>
    @endif

    {{-- 3. Ringkasan Progres Event & Pendaftar Terbaru --}}
    @if ($activeEventsProgress->isNotEmpty() || $recentApplicants->isNotEmpty())
        <section class="grid grid-cols-1 {{ $activeEventsProgress->isNotEmpty() && $recentApplicants->isNotEmpty() ? 'lg:grid-cols-12' : '' }} gap-5 items-start">
            @if ($activeEventsProgress->isNotEmpty())
                <div class="{{ $recentApplicants->isNotEmpty() ? 'lg:col-span-7' : '' }} space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Progres Event Aktif &amp; Kuota Crew</h2>
                            <p class="text-xs text-slate-500">Pantau pemenuhan kuota crew pada event yang sedang tayang</p>
                        </div>
                        <a href="{{ route('eo.crew.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                            <span>Koordinasi Crew</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    <div class="space-y-3">
                        @foreach ($activeEventsProgress as $item)
                            <div class="crew-reveal crew-card-interactive relative overflow-hidden bg-white border border-slate-200/85 rounded-2xl p-4 pl-5 shadow-sm flex flex-col gap-3">
                                <span class="pointer-events-none absolute inset-y-0 left-0 w-1 {{ $item['is_ongoing'] ? 'bg-emerald-500' : 'bg-brand-600' }}" aria-hidden="true"></span>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl {{ $item['is_ongoing'] ? 'bg-emerald-50 text-emerald-600' : 'bg-indigo-50 text-brand-600' }} flex items-center justify-center shrink-0">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $item['is_ongoing'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' }}">
                                                    @if ($item['is_ongoing'])
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                    @endif
                                                    {{ $item['status_label'] }}
                                                </span>
                                                <span class="text-[11px] font-semibold text-slate-500">&bull; {{ $item['date'] }}</span>
                                            </div>
                                            <a href="{{ $item['detail_url'] }}" class="block text-sm font-bold text-slate-900 hover:text-brand-600 truncate transition-colors">
                                                {{ $item['title'] }}
                                            </a>
                                            <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $item['location'] }}</p>
                                        </div>
                                    </div>

                                    <a href="{{ $item['action_url'] }}"
                                       class="lp-btn-shimmer group w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs hover:-translate-y-0.5 transition-all active:scale-95">
                                        <span>{{ $item['action_label'] }}</span>
                                        @if ($item['pending_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full bg-amber-300 text-slate-900 text-[10px] font-extrabold leading-none">
                                                {{ $item['pending_count'] }}
                                            </span>
                                        @endif
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>

                                {{-- Progress Bar Kuota Crew --}}
                                <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex-1 min-w-[180px]">
                                        <div class="flex items-center justify-between text-[11px] font-semibold mb-1.5">
                                            <span class="text-slate-600">
                                                Kuota Terisi: <strong class="text-slate-900">{{ $item['accepted_count'] }}</strong> / {{ $item['total_quota'] }} crew
                                            </span>
                                            <span class="text-brand-600 font-bold">{{ $item['quota_percent'] }}%</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="crew-bar-grow h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500"
                                                 style="width: {{ max($item['quota_percent'], $item['accepted_count'] > 0 ? 6 : 0) }}%"></div>
                                        </div>
                                    </div>
                                    <a href="{{ $item['detail_url'] }}" class="text-[11px] font-bold text-slate-500 hover:text-brand-600 transition-colors shrink-0">
                                        Detail Event
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($recentApplicants->isNotEmpty())
                <div class="{{ $activeEventsProgress->isNotEmpty() ? 'lg:col-span-5' : '' }} space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Pendaftar Terbaru Masuk</h2>
                            <p class="text-xs text-slate-500">Calon crew yang menunggu keputusan seleksi Anda</p>
                        </div>
                        <a href="{{ route('eo.applicants.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                            <span>Semua</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    @if ($activeEventsProgress->isNotEmpty())
                        <div class="crew-reveal bg-white border border-slate-200/85 rounded-2xl p-2.5 sm:p-3 shadow-sm divide-y divide-slate-100">
                            @foreach ($recentApplicants as $applicant)
                                <a href="{{ $applicant['url'] }}" class="group p-2.5 sm:p-3 -mx-1 rounded-xl flex items-center justify-between gap-3 hover:bg-slate-50/90 transition-all duration-200">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <span class="w-9 h-9 rounded-full bg-indigo-50 text-brand-700 flex items-center justify-center text-xs font-bold overflow-hidden shrink-0 ring-2 ring-white shadow-2xs">
                                            @if ($applicant['avatar_url'])
                                                <img src="{{ $applicant['avatar_url'] }}"
                                                     alt="{{ $applicant['name'] }}"
                                                     class="w-full h-full object-cover"
                                                     loading="lazy"
                                                     onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                                <span class="hidden w-full h-full flex items-center justify-center">{{ $applicant['initials'] }}</span>
                                            @else
                                                {{ $applicant['initials'] }}
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/70">
                                                    Menunggu
                                                </span>
                                                <span class="text-[11px] text-slate-400 shrink-0">&bull; {{ $applicant['time'] }}</span>
                                            </div>
                                            <h3 class="font-bold text-slate-900 text-xs mt-1 truncate group-hover:text-brand-600 transition-colors">{{ $applicant['name'] }}</h3>
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $applicant['position'] }} &bull; {{ $applicant['event_title'] }}</p>
                                        </div>
                                    </div>
                                    <div class="text-slate-300 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($recentApplicants as $applicant)
                                <a href="{{ $applicant['url'] }}"
                                   class="crew-reveal crew-card-interactive group bg-white border border-slate-200/85 rounded-2xl p-3.5 shadow-sm flex items-center justify-between gap-3 hover:border-indigo-200 transition-all duration-200">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <span class="w-9 h-9 rounded-full bg-indigo-50 text-brand-700 flex items-center justify-center text-xs font-bold overflow-hidden shrink-0 ring-2 ring-white shadow-2xs">
                                            @if ($applicant['avatar_url'])
                                                <img src="{{ $applicant['avatar_url'] }}"
                                                     alt="{{ $applicant['name'] }}"
                                                     class="w-full h-full object-cover"
                                                     loading="lazy"
                                                     onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                                <span class="hidden w-full h-full flex items-center justify-center">{{ $applicant['initials'] }}</span>
                                            @else
                                                {{ $applicant['initials'] }}
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/70">
                                                    Menunggu
                                                </span>
                                                <span class="text-[11px] text-slate-400 shrink-0">&bull; {{ $applicant['time'] }}</span>
                                            </div>
                                            <h3 class="font-bold text-slate-900 text-xs sm:text-sm mt-1 truncate group-hover:text-brand-600 transition-colors">{{ $applicant['name'] }}</h3>
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $applicant['position'] }} &bull; {{ $applicant['event_title'] }}</p>
                                        </div>
                                    </div>
                                    <div class="w-7 h-7 rounded-lg bg-slate-50 group-hover:bg-indigo-50 text-slate-400 group-hover:text-brand-600 flex items-center justify-center shrink-0 transition-colors">
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    {{-- 4. Aktivitas Event Terakhir & Tagihan Publikasi --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Aktivitas Event Terakhir --}}
        <div class="lg:col-span-7 crew-reveal bg-white border border-slate-200/85 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Aktivitas Event Terakhir</h2>
                        <p class="text-[11px] text-slate-500 truncate">Pembaruan event terbaru untuk lanjut bekerja dengan cepat</p>
                    </div>
                </div>
                <a href="{{ route('eo.events.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                    <span>Lihat Semua</span>
                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            @if ($events->isEmpty())
                <div class="p-7 sm:p-8 text-center">
                    <div class="w-11 h-11 mx-auto mb-2.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Aktivitas Event</h3>
                    <p class="text-xs text-slate-500 mb-4 max-w-sm mx-auto">Buat draft event pertama Anda untuk mulai menyusun kebutuhan posisi crew.</p>
                    <a href="{{ route('eo.events.create', ['from' => 'dashboard']) }}"
                       class="lp-btn-shimmer inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Buat Event Pertama</span>
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-200/75">
                    @foreach ($events as $event)
                        @php
                            $statusValue = $event->status->value;
                            $badgeMeta = $activityBadgeMeta($statusValue);
                            $totalQuota = (int) $event->positions->sum('quota');
                            $positionCount = $event->positions->count();
                            $pendingApps = (int) ($event->pending_applications_count ?? 0);
                            $quickAction = match (true) {
                                $statusValue === 'draft' => [
                                    'label' => 'Lanjutkan',
                                    'url' => route('eo.events.edit', ['event' => $event, 'from' => 'dashboard']),
                                    'class' => 'border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white',
                                ],
                                $statusValue === 'rejected' => [
                                    'label' => 'Perbaiki',
                                    'url' => route('eo.events.edit', ['event' => $event, 'from' => 'dashboard']),
                                    'class' => 'border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white',
                                ],
                                $statusValue === 'awaiting_payment' && Route::has('eo.billing.index') => [
                                    'label' => 'Bayar',
                                    'url' => route('eo.billing.index', ['event_id' => $event->id]),
                                    'class' => 'bg-orange-500 hover:bg-orange-600 text-white shadow-xs',
                                ],
                                $statusValue === 'active' && $pendingApps > 0 => [
                                    'label' => "Seleksi ({$pendingApps})",
                                    'url' => route('eo.applicants.index', ['event_id' => $event->id]),
                                    'class' => 'bg-brand-600 hover:bg-brand-700 text-white shadow-xs',
                                ],
                                default => [
                                    'label' => 'Detail',
                                    'url' => route('eo.events.show', ['event' => $event, 'from' => 'dashboard']),
                                    'class' => 'border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5]',
                                ],
                            };
                        @endphp
                        <div class="group px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/85 transition-colors">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-11 h-11 rounded-xl overflow-hidden bg-slate-100 shrink-0 border border-slate-200/70">
                                    @if ($event->poster_path)
                                        <img src="{{ $event->poster_thumb_url }}"
                                             alt="Poster {{ $event->title }}"
                                             class="w-full h-full object-cover"
                                             loading="lazy"
                                             onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                        <div class="hidden w-full h-full flex items-center justify-center text-indigo-400 bg-indigo-50/70">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-indigo-400 bg-indigo-50/70">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badgeMeta['class'] }}">
                                            {{ $badgeMeta['label'] }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            &bull; {{ $event->updated_at?->locale('id')->diffForHumans() ?? 'Baru saja' }}
                                        </span>
                                    </div>
                                    <a href="{{ $quickAction['url'] }}" class="block font-bold text-slate-900 text-xs sm:text-sm mt-1 truncate group-hover:text-brand-600 transition-colors">
                                        {{ $event->title }}
                                    </a>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        {{ $event->category?->name ?? 'Umum' }} &bull; {{ $positionCount }} posisi{{ $totalQuota > 0 ? ' ('.$totalQuota.' kuota)' : '' }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ $quickAction['url'] }}"
                               class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition-all active:scale-95 {{ $quickAction['class'] }}">
                                <span>{{ $quickAction['label'] }}</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Riwayat Tagihan & Pembayaran Terakhir --}}
        <div class="lg:col-span-5 crew-reveal bg-white border border-slate-200/85 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-3.5 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Tagihan &amp; Pembayaran</h2>
                        <p class="text-[11px] text-slate-500 truncate">Riwayat invoice publikasi event terbaru</p>
                    </div>
                </div>
                <a href="{{ route('eo.billing.index') }}" class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                    <span>Semua</span>
                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            @if ($recentPayments->isEmpty())
                <div class="p-7 sm:p-8 text-center">
                    <div class="w-11 h-11 mx-auto mb-2.5 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Transaksi Publikasi</h3>
                    <p class="text-xs text-slate-500 mb-4 max-w-xs mx-auto">Tagihan akan muncul setelah event Anda lolos kurasi admin dan masuk tahap pembayaran publikasi.</p>
                    <a href="{{ route('eo.billing.index') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:text-brand-600 text-xs font-bold text-slate-700 transition-colors">
                        <span>Buka Halaman Tagihan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-200/75">
                    @foreach ($recentPayments as $payment)
                        <a href="{{ $payment['url'] }}" class="group px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/85 transition-colors">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $payment['badge_class'] }}">
                                        {{ $payment['status_label'] }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">&bull; {{ $payment['time'] }}</span>
                                </div>
                                <h3 class="font-bold text-slate-900 text-xs sm:text-sm mt-1 truncate group-hover:text-brand-600 transition-colors">
                                    {{ $payment['event_title'] }}
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                    {{ $payment['package_name'] }} &bull; <strong class="text-slate-800">{{ $payment['amount_formatted'] }}</strong>
                                </p>
                            </div>
                            <div class="text-slate-300 group-hover:text-brand-600 group-hover:translate-x-0.5 transition-all shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

</div>
</x-layouts.eo>
