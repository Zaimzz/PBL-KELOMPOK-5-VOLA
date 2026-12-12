<x-layouts.eo title="Profil Organisasi">
@php
    $vs = $profile?->verification_status;
    $isDocumentLocked = $profile && in_array($vs, [\App\Enums\VerificationStatus::Pending, \App\Enums\VerificationStatus::Verified], true);

    $requiredFields = [
        'organization_name' => 'Nama organisasi',
        'organization_type' => 'Jenis organisasi',
        'description' => 'Deskripsi organisasi',
        'city' => 'Kota/domisili',
        'pic_name' => 'Nama PIC',
        'pic_phone' => 'Nomor telepon PIC',
        'document_path' => 'Dokumen legal',
    ];

    $filledCount = 0;
    $missingItems = [];

    if ($profile) {
        foreach ($requiredFields as $field => $label) {
            if (! empty($profile->$field)) {
                $filledCount++;
            } else {
                $missingItems[] = $label;
            }
        }
    }

    $totalRequired = count($requiredFields);
    $completionPercent = $totalRequired > 0 ? (int) round(($filledCount / $totalRequired) * 100) : 0;
    $isProfileComplete = $profile && empty($missingItems);

    $statusBadgeMeta = match ($vs) {
        \App\Enums\VerificationStatus::Verified => [
            'label' => 'Terverifikasi',
            'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'dot' => 'bg-emerald-500',
        ],
        \App\Enums\VerificationStatus::Pending => [
            'label' => 'Menunggu Verifikasi',
            'class' => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'dot' => 'bg-amber-500',
        ],
        \App\Enums\VerificationStatus::Rejected => [
            'label' => 'Ditolak',
            'class' => 'bg-rose-50 text-rose-700 border-rose-200/80',
            'dot' => 'bg-rose-500',
        ],
        default => [
            'label' => 'Belum Diajukan',
            'class' => 'bg-slate-100 text-slate-600 border-slate-200',
            'dot' => 'bg-slate-400',
        ],
    };

    $docPath = strtolower((string) ($profile?->document_path ?? ''));
    $docLightboxType = str_ends_with($docPath, '.pdf') ? 'pdf' : 'image';
@endphp

<div class="w-full space-y-6">

    {{-- 1. Hero Profil Organisasi --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-teal-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-teal-500"></span>
                        </span>
                        <span>Identitas &amp; Verifikasi</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 leading-[1.25]">
                        Profil
                        <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                            Organisasi
                        </span>
                    </h1>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                        Kelola identitas resmi penyelenggara, kontak PIC, dokumen legalitas, serta status verifikasi akun EO Anda.
                    </p>
                </div>

                @if ($profile)
                    <a href="{{ route('eo.organization.edit') }}"
                       class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95 shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>Edit Profil Organisasi</span>
                    </a>
                @endif
            </div>

            @if ($profile)
                {{-- Indikator Kelengkapan & Status Verifikasi --}}
                <div class="mt-5 pt-5 border-t border-indigo-100/80 grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5">
                    <div class="inline-flex flex-wrap items-center gap-2.5 px-3.5 py-2 rounded-xl bg-white/95 border border-slate-200/85 text-xs font-semibold text-slate-700 shadow-2xs">
                        <span class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0 {{ $isProfileComplete ? 'bg-emerald-50 text-emerald-600' : 'bg-indigo-50 text-brand-600' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </span>
                        <span>Kelengkapan <strong class="font-extrabold text-slate-900">{{ $completionPercent }}%</strong></span>
                        <span class="w-14 h-1.5 bg-slate-100 rounded-full overflow-hidden hidden sm:inline-block">
                            <span class="block h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500 transition-all duration-300"
                                  style="width: {{ max($completionPercent, 8) }}%"></span>
                        </span>
                        <span class="text-[11px] text-slate-500">{{ $filledCount }}/{{ $totalRequired }} data wajib</span>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold shadow-2xs {{ $statusBadgeMeta['class'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadgeMeta['dot'] }}"></span>
                        <span>{{ $statusBadgeMeta['label'] }}</span>
                        @if ($vs === \App\Enums\VerificationStatus::Verified && $profile->verified_at)
                            <span class="font-normal opacity-80 hidden sm:inline">&bull; {{ $profile->verified_at->translatedFormat('d M Y') }}</span>
                        @endif
                    </span>
                </div>
            @endif
        </div>
    </section>

    @if (! $profile)
        {{-- Empty State: Belum Ada Profil --}}
        <section class="crew-reveal bg-white border border-dashed border-slate-200 rounded-3xl p-10 sm:p-14 text-center shadow-sm">
            <div class="w-16 h-16 bg-indigo-50 text-brand-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 mb-1.5">Profil Organisasi Belum Diisi</h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-6 max-w-md mx-auto leading-relaxed">
                Lengkapi data organisasi Anda dan upload dokumen legal untuk mengajukan verifikasi kepada Admin sebelum mempublikasikan event.
            </p>
            <a href="{{ route('eo.organization.edit') }}"
               class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Lengkapi Profil Sekarang</span>
            </a>
        </section>
    @else
        {{-- Banner Status Penolakan / Menunggu / Belum Diajukan --}}
        @if ($vs === \App\Enums\VerificationStatus::Pending)
            <div class="crew-reveal flex items-start gap-3.5 p-4 bg-amber-50/90 border border-amber-200/80 rounded-2xl shadow-2xs">
                <div class="w-9 h-9 bg-amber-100 text-amber-700 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-amber-900">Menunggu Verifikasi Admin</p>
                    <p class="text-xs text-amber-800/90 mt-0.5 leading-relaxed">
                        Profil organisasi dan dokumen legal sedang ditinjau oleh Admin. Anda akan mendapat pemberitahuan setelah verifikasi selesai.
                    </p>
                </div>
            </div>
        @elseif ($vs === \App\Enums\VerificationStatus::Rejected)
            <div class="crew-reveal flex items-start gap-3.5 p-4 bg-rose-50/90 border border-rose-200/90 rounded-2xl shadow-2xs">
                <div class="w-9 h-9 bg-rose-100 text-rose-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-rose-900">Verifikasi Organisasi Ditolak</p>
                    @if ($profile->rejection_reason)
                        <p class="text-xs text-rose-800 mt-1 leading-relaxed">
                            <strong>Alasan Penolakan:</strong> {{ $profile->rejection_reason }}
                        </p>
                    @endif
                    <p class="text-xs text-rose-700 mt-1.5">
                        Perbarui data atau dokumen legal melalui tombol Edit Profil, lalu klik Ajukan Kembali di panel kanan.
                    </p>
                </div>
            </div>
        @elseif (! $vs)
            <div class="crew-reveal flex items-start gap-3.5 p-4 bg-indigo-50/75 border border-indigo-200/80 rounded-2xl shadow-2xs">
                <div class="w-9 h-9 bg-indigo-100 text-brand-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-slate-900">Akun Belum Diajukan untuk Verifikasi</p>
                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                        Pastikan seluruh data profil organisasi dan dokumen legal telah lengkap, lalu klik <strong>Ajukan Verifikasi</strong> agar event Anda dapat dipublikasikan.
                    </p>
                </div>
            </div>
        @endif

        {{-- 2. Rincian Profil, Dokumen Legal & Kontak PIC (2 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KIRI (7 Kolom): Identitas Organisasi + Dokumen Legal --}}
            <div class="lg:col-span-7 space-y-6 min-w-0">

                {{-- Card Identitas Organisasi --}}
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Identitas Organisasi</h2>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        @php
                            $eoAvatarUrl = auth()->user()?->avatar_path ? auth()->user()->avatar_url : null;
                        @endphp
                        <div class="flex flex-row items-start sm:items-center gap-3.5 sm:gap-5">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-indigo-50 text-brand-700 flex items-center justify-center shrink-0 overflow-hidden border-2 border-indigo-100 shadow-2xs">
                                @if ($eoAvatarUrl)
                                    <img src="{{ $eoAvatarUrl }}"
                                         alt="Foto profil {{ $profile->organization_name }}"
                                         class="w-full h-full object-cover"
                                         width="80"
                                         height="80"
                                         onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                    <span class="hidden text-xl sm:text-2xl font-extrabold">{{ strtoupper(substr($profile->organization_name, 0, 2)) }}</span>
                                @else
                                    <span class="text-xl sm:text-2xl font-extrabold">{{ strtoupper(substr($profile->organization_name, 0, 2)) }}</span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base sm:text-xl font-extrabold text-slate-900 leading-tight break-words">{{ $profile->organization_name }}</h3>
                                    @if ($vs === \App\Enums\VerificationStatus::Verified)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 shrink-0 whitespace-nowrap">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span>Terverifikasi</span>
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                    @if ($profile->organization_type)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 font-medium">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                                            </svg>
                                            <span>{{ $profile->organization_type }}</span>
                                        </span>
                                    @endif
                                    @if ($profile->city)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 font-medium">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span>{{ $profile->city }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50/85 border border-slate-100">
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tentang Organisasi</p>
                            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                                {{ $profile->description ?: 'Belum ada deskripsi organisasi. Klik Edit Profil Organisasi untuk menambahkan informasi lengkap.' }}
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Card Dokumen Legal --}}
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Dokumen Legal</h2>
                        </div>

                        @if (! $isDocumentLocked)
                            <a href="{{ route('eo.organization.edit') }}"
                               class="text-xs font-bold text-brand-600 hover:text-brand-700 inline-flex items-center gap-1 shrink-0">
                                <span>{{ $profile->document_path ? 'Ganti Dokumen' : 'Unggah Dokumen' }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full border {{ $vs === \App\Enums\VerificationStatus::Verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-amber-50 text-amber-800 border-amber-200/80' }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>{{ $vs === \App\Enums\VerificationStatus::Verified ? 'Terverifikasi & Terkunci' : 'Terkunci Selama Verifikasi' }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="p-5 sm:p-6">
                        @if ($profile->document_path)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-emerald-50/75 border border-emerald-200/80 rounded-2xl">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 bg-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-emerald-900">Dokumen sudah diunggah</p>
                                        <p class="text-xs text-emerald-800/90 mt-0.5 leading-relaxed">
                                            @if ($vs === \App\Enums\VerificationStatus::Verified)
                                                Dokumen telah disetujui Admin dan terkunci permanen.
                                            @elseif ($vs === \App\Enums\VerificationStatus::Pending)
                                                Dokumen sedang diperiksa Admin dan hanya dapat dipratinjau.
                                            @else
                                                Format PDF / JPG / PNG / WEBP — maksimal 5 MB.
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                @if ($profile->document_url)
                                    <button type="button"
                                            onclick="window.openAdminLightbox('{{ $profile->document_url }}', '{{ addslashes($profile->organization_name) }}', 'Dokumen Legalitas Organisasi', '{{ $docLightboxType }}')"
                                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl shadow-2xs transition-all shrink-0 cursor-pointer active:scale-95">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Dokumen</span>
                                    </button>
                                @endif
                            </div>
                        @else
                            <div class="flex items-center gap-3 p-4 bg-amber-50/80 border border-amber-200/80 rounded-2xl">
                                <div class="w-10 h-10 bg-amber-100 text-amber-700 rounded-xl flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-amber-900">Dokumen legal belum diunggah</p>
                                    <p class="text-xs text-amber-800/90 mt-0.5">Unggah surat izin, akta pendirian, NIB, atau SK resmi untuk verifikasi EO.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            {{-- KANAN (5 Kolom): Kontak PIC + Tautan & Aksi Verifikasi --}}
            <div class="lg:col-span-5 space-y-6 min-w-0">

                {{-- Card Informasi PIC & Tautan --}}
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Informasi PIC &amp; Tautan</h2>
                    </div>

                    <div class="p-5 sm:p-6 space-y-4">
                        <div class="grid grid-cols-2 lg:grid-cols-1 gap-3">
                            <div class="p-3.5 rounded-2xl bg-slate-50/85 border border-slate-200/75">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nama Penanggung Jawab (PIC)</p>
                                <p class="text-sm font-bold text-slate-900">{{ $profile->pic_name ?: '—' }}</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50/85 border border-slate-200/75">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nomor Telepon PIC</p>
                                <p class="text-sm font-bold text-slate-900 tabular-nums">{{ $profile->pic_phone ?: '—' }}</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50/85 border border-slate-200/75">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Social Link / Website</p>
                                @if ($profile->social_link)
                                    <a href="{{ $profile->social_link }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-brand-600 hover:text-brand-700 break-all">
                                        <span>{{ $profile->social_link }}</span>
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>
                                @else
                                    <p class="text-xs sm:text-sm text-slate-400 italic">Belum diisi</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Card Pengajuan Verifikasi (bila belum Pending / Verified) --}}
                @if ($vs !== \App\Enums\VerificationStatus::Pending && $vs !== \App\Enums\VerificationStatus::Verified)
                    <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </span>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">
                                {{ $vs === \App\Enums\VerificationStatus::Rejected ? 'Ajukan Verifikasi Kembali' : 'Ajukan Verifikasi' }}
                            </h2>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                @if ($vs === \App\Enums\VerificationStatus::Rejected)
                                    Setelah memperbarui profil dan dokumen, ajukan kembali agar Admin dapat meninjau ulang akun EO Anda.
                                @elseif (! $isProfileComplete)
                                    Lengkapi data wajib dan dokumen legal terlebih dahulu sebelum mengajukan verifikasi:
                                @else
                                    Seluruh data wajib sudah lengkap. Klik tombol di bawah untuk mengajukan verifikasi ke Admin.
                                @endif
                            </p>

                            @if (! $isProfileComplete && $vs !== \App\Enums\VerificationStatus::Rejected)
                                <ul class="space-y-1.5 p-3.5 rounded-2xl bg-rose-50/70 border border-rose-200/80">
                                    @foreach ($missingItems as $missingLabel)
                                        <li class="flex items-center gap-2 text-xs font-medium text-rose-700">
                                            <svg class="w-3.5 h-3.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>{{ $missingLabel }} belum diisi</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <form method="POST"
                                  action="{{ route('eo.organization.verify') }}"
                                  @if ($isProfileComplete)
                                      data-confirm-tone="indigo"
                                      data-confirm-title="{{ $vs === \App\Enums\VerificationStatus::Rejected ? 'Ajukan Kembali Verifikasi Organisasi?' : 'Ajukan Verifikasi Organisasi?' }}"
                                      data-confirm-message="Profil {{ $profile->organization_name }} beserta dokumen legalitas akan dikirim ke admin untuk diperiksa."
                                      data-confirm-label="{{ $vs === \App\Enums\VerificationStatus::Rejected ? 'Ya, Ajukan Kembali' : 'Ya, Ajukan Verifikasi' }}"
                                  @endif>
                                @csrf
                                <button type="submit"
                                        @if (! $isProfileComplete) disabled title="Lengkapi semua data profil dan dokumen legal terlebih dahulu" @endif
                                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-bold rounded-xl transition-all
                                               {{ $isProfileComplete ? 'lp-btn-shimmer bg-brand-600 hover:bg-brand-700 text-white shadow-sm shadow-indigo-500/20 active:scale-95 cursor-pointer' : 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>{{ $vs === \App\Enums\VerificationStatus::Rejected ? 'Ajukan Kembali' : 'Ajukan Verifikasi' }}</span>
                                </button>
                            </form>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        {{-- 3. Riwayat Event & Portofolio --}}
        @if ($events->isNotEmpty())
            <section class="crew-reveal space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Riwayat Event &amp; Portofolio</h2>
                        <p class="text-xs text-slate-500">Daftar event yang pernah dan sedang diselenggarakan organisasi Anda.</p>
                    </div>
                    <a href="{{ route('eo.events.index') }}"
                       class="group inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 shrink-0">
                        <span>Lihat Semua</span>
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($events as $event)
                        @php
                            $eventDetailUrl = in_array($event->status->value, ['draft', 'rejected'], true)
                                ? route('eo.events.edit', ['event' => $event, 'from' => 'organization'])
                                : route('eo.events.show', ['event' => $event, 'from' => 'organization']);
                        @endphp
                        <article class="group bg-white border border-slate-200/85 rounded-2xl shadow-sm overflow-hidden flex flex-col sm:flex-row transition-all duration-200 hover:border-indigo-200 hover:shadow-md">
                            <div class="w-full sm:w-44 shrink-0 bg-slate-50 border-b sm:border-b-0 sm:border-r border-slate-100 p-2.5 flex items-center justify-center">
                                @if ($event->poster_path)
                                    <img src="{{ $event->poster_thumb_url }}"
                                         @if ($event->poster_srcset)
                                             srcset="{{ $event->poster_srcset }}"
                                             sizes="(min-width: 640px) 176px, 100vw"
                                         @endif
                                         alt="Poster {{ $event->title }}"
                                         width="400" height="300"
                                         loading="lazy"
                                         decoding="async"
                                         onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/event-placeholder.svg') }}'"
                                         class="w-full h-44 sm:h-40 object-contain rounded-xl transition-transform duration-300 group-hover:scale-[1.03]">
                                @else
                                    <div class="w-full h-36 sm:h-40 flex flex-col items-center justify-center gap-1.5 text-slate-400">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span class="text-xs font-medium">Tanpa Poster</span>
                                    </div>
                                @endif
                            </div>

                            <div class="p-4 sm:p-5 flex-1 min-w-0 flex flex-col justify-between gap-3">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        @if ($event->category)
                                            <span class="inline-block text-[11px] font-bold text-brand-600 uppercase tracking-wider truncate">{{ $event->category->name }}</span>
                                        @else
                                            <span></span>
                                        @endif
                                        <x-badge-status :status="$event->status->value" />
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 leading-snug line-clamp-2">{{ $event->title }}</h3>
                                    <div class="mt-2.5 space-y-1 text-xs text-slate-500">
                                        @if ($event->start_date)
                                            <div class="flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                                <span>{{ \Carbon\Carbon::parse($event->start_date)->translatedFormat('d M Y') }}</span>
                                            </div>
                                        @endif
                                        @if ($event->location)
                                            <div class="flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                </svg>
                                                <span class="truncate">{{ $event->location }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-slate-400">
                                        {{ $event->positions_count ?? 0 }} Posisi
                                    </span>
                                    <a href="{{ $eventDetailUrl }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold shadow-2xs transition-all active:scale-95">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Detail Event</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endif

</div>
</x-layouts.eo>
