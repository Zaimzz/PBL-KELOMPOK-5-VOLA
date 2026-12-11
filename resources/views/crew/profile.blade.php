<x-layouts.crew title="Profil Saya - VOLA">
@php
    $skillsList = is_array($profile?->skills) ? $profile->skills : [];
    $availableSkills = $availableSkills ?? [
        'Liaison Officer (LO)', 'Dokumentasi & Media', 'Registrasi & Ticketing',
        'Stage Crew', 'Keamanan / Security', 'Konsumsi & Logistik',
        'MC / Host', 'Desain Grafis', 'Videografer', 'First Aid / Medis',
    ];

    $missingItems = [];
    if (empty($profile?->photo_url)) {
        $missingItems[] = 'Foto Profil';
    }
    if (empty($profile?->city)) {
        $missingItems[] = 'Domisili';
    }
    if (empty($profile?->bio)) {
        $missingItems[] = 'Bio';
    }
    if (count($skillsList) === 0) {
        $missingItems[] = 'Keahlian';
    }

    $baseCompletedCount = 4 - count($missingItems);
    $displayWords = array_values(array_filter(explode(' ', trim($user->name ?? 'Crew'))));
    $avatarInitials = count($displayWords) >= 2
        ? strtoupper(substr($displayWords[0], 0, 1).substr($displayWords[1], 0, 1))
        : strtoupper(substr($user->name ?? 'C', 0, 2));
@endphp

<div class="w-full space-y-6"
     x-data="{
        cvUrl: @js($profile?->cv_url ?? ''),
        cvName: @js($profile?->cv_path ? basename($profile->cv_path) : ''),
        portfolioUrl: @js($profile?->portfolio_url ?? ''),
        portfolioName: @js($profile?->portfolio_path ? basename($profile->portfolio_path) : ''),
        baseCompletedCount: {{ $baseCompletedCount }},
        missingBaseItems: {{ Js::from($missingItems) }},

        showModal: false,
        modalMessage: '',
        modalType: 'success',
        showConfirmModal: false,
        confirmTarget: null,
        isDeletingDoc: false,
        showSkillsModal: {{ $errors->hasAny(['skills', 'skills.*', 'custom_skill']) ? 'true' : 'false' }},

        get completionPercent() {
            const total = this.baseCompletedCount + (this.cvUrl ? 1 : 0);
            return Math.round((total / 5) * 100);
        },

        get missingSummary() {
            const items = [...this.missingBaseItems];
            if (!this.cvUrl) items.push('CV');
            if (items.length === 0) return 'Profil Lengkap';
            return 'Kurang ' + items.slice(0, 2).join(', ') + (items.length > 2 ? ' +' + (items.length - 2) : '');
        },

        async handleUpload(type, inputId) {
            const input = document.getElementById(inputId);
            if (!input || !input.files[0]) return;

            const formData = new FormData();
            formData.append('file', input.files[0]);
            formData.append('type', type);
            formData.append('_token', '{{ csrf_token() }}');

            try {
                const res = await fetch('{{ route("crew.profile.documents.upload") }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    if (type === 'cv_path') {
                        this.cvUrl = data.url;
                        this.cvName = data.filename;
                    }
                    if (type === 'portfolio_path') {
                        this.portfolioUrl = data.url;
                        this.portfolioName = data.filename;
                    }
                    this.modalMessage = data.message;
                    this.modalType = 'success';
                    this.showModal = true;
                } else {
                    const validationMsg = data.errors?.file?.[0] || data.message;
                    this.modalMessage = validationMsg || 'Gagal mengunggah berkas.';
                    this.modalType = 'error';
                    this.showModal = true;
                }
            } catch (err) {
                this.modalMessage = 'Terjadi kesalahan jaringan saat mengunggah berkas.';
                this.modalType = 'error';
                this.showModal = true;
            } finally {
                input.value = '';
            }
        },

        confirmDelete(type) {
            this.confirmTarget = type;
            this.showConfirmModal = true;
        },

        executeDelete() {
            if (this.confirmTarget && !this.isDeletingDoc) {
                this.isDeletingDoc = true;
                document.getElementById('delete-form-' + this.confirmTarget).submit();
            }
        }
     }">

    <!-- Hero Profil Saya -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-teal-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-teal-500"></span>
                    </span>
                    <span>Identitas &amp; Portofolio</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                    Profil <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Saya</span>
                </h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Kelola informasi diri, dokumen pendukung, dan keahlian lapangan kamu.
                </p>
            </div>

            <!-- Status Kelengkapan & Tombol Edit -->
            <div class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="inline-flex flex-wrap items-center gap-2.5 px-3.5 py-2 rounded-xl bg-white/90 border border-slate-200/80 text-xs font-semibold text-slate-700 shadow-2xs w-fit">
                    <span class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0"
                          :class="completionPercent === 100 ? 'bg-emerald-50 text-emerald-600' : 'bg-sky-50 text-sky-600'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <span>Profil <strong class="font-extrabold text-slate-900" x-text="completionPercent + '%'"></strong> Siap</span>
                    <span class="w-14 h-1.5 bg-slate-100 rounded-full overflow-hidden hidden sm:inline-block">
                        <span class="block h-full rounded-full bg-gradient-to-r from-brand-600 to-emerald-500 transition-all duration-300"
                              :style="'width: ' + Math.max(completionPercent, 8) + '%'"></span>
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                          :class="completionPercent === 100
                              ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70'
                              : 'bg-amber-50 text-amber-700 border-amber-200/70'"
                          x-text="missingSummary"></span>
                </div>

                <a href="{{ route('crew.profile.edit') }}"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95 shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Profil</span>
                </a>
            </div>
        </div>
    </section>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <p class="text-sm font-medium">{{ session('status') }}</p>
        </div>
    @endif

    <!-- Kartu Identitas Diri -->
    <section class="crew-reveal relative overflow-hidden bg-white border border-slate-200/85 rounded-3xl p-6 shadow-sm space-y-5" data-reveal-delay="60">
        <div class="pointer-events-none absolute -right-12 -bottom-12 w-44 h-44 rounded-full bg-indigo-50/80 blur-2xl" aria-hidden="true"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="shrink-0">
                <div class="w-20 h-20 rounded-2xl bg-indigo-50 text-brand-600 flex items-center justify-center text-2xl font-extrabold border-2 border-indigo-100 shadow-xs overflow-hidden">
                    @if($profile?->photo_url)
                        <img src="{{ $profile->photo_url }}"
                             alt="{{ $user->name }}"
                             class="w-full h-full object-cover bg-white"
                             onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                        <span class="hidden w-full h-full flex items-center justify-center">{{ $avatarInitials }}</span>
                    @else
                        <span>{{ $avatarInitials }}</span>
                    @endif
                </div>
            </div>

            <div class="min-w-0 flex-1 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-extrabold text-slate-900 truncate">{{ $user->name }}</h2>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span>Volunteer Terverifikasi</span>
                    </span>
                </div>

                @if($profile?->institution)
                    <p class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                        <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                        </svg>
                        <span>{{ $profile->institution }}</span>
                    </p>
                @endif
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50/85 border border-slate-100">
            <h3 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tentang Saya</h3>
            <p class="text-sm text-slate-700 leading-relaxed">
                {{ $profile?->bio ?: 'Belum ada deskripsi tentang diri Anda. Klik Edit Profil untuk menambahkan bio singkat.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/70">
                <div class="flex items-center gap-2 mb-1">
                    <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-xs font-semibold text-slate-500">Email</span>
                </div>
                <p class="text-sm font-bold text-slate-900 truncate">{{ $user->email }}</p>
            </div>

            <div class="p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/70">
                <div class="flex items-center gap-2 mb-1">
                    <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    <span class="text-xs font-semibold text-slate-500">WhatsApp / Kontak</span>
                </div>
                <p class="text-sm font-bold text-slate-900">{{ $user->phone ?? 'Belum diatur' }}</p>
            </div>

            <div class="p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/70">
                <div class="flex items-center gap-2 mb-1">
                    <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="text-xs font-semibold text-slate-500">Domisili</span>
                </div>
                <p class="text-sm font-bold text-slate-900">{{ $profile?->city ?: 'Belum diatur' }}</p>
            </div>
        </div>
    </section>

    <!-- Dokumen Resmi & Keahlian -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Dokumen Resmi & Portofolio (7 Kolom) -->
        <section class="crew-reveal lg:col-span-7 bg-white border border-slate-200/85 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Dokumen Resmi &amp; Portofolio</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Format PDF, JPG, PNG, atau WEBP (maks. 5MB).</p>
                </div>
            </div>

            <div class="p-5 sm:p-6 space-y-3">
                <!-- Baris CV -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border transition-colors"
                     :class="cvUrl ? 'border-slate-200/90 bg-white' : 'border-dashed border-slate-200 bg-slate-50/60'">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-500 border border-rose-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate" x-text="cvName ? cvName : 'Curriculum Vitae (CV)'"></p>
                            <p class="text-xs text-slate-500" x-text="cvUrl ? 'Dokumen tersedia dan siap dilampirkan' : 'Belum diunggah — bantu EO mengenal profilmu'"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <input type="file" id="upload-cv" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp,.avif" @change="handleUpload('cv_path', 'upload-cv')">

                        <template x-if="cvUrl">
                            <div class="flex items-center gap-1.5">
                                <a :href="cvUrl" target="_blank" rel="noopener noreferrer"
                                   class="px-3 py-1.5 text-xs font-bold text-brand-700 bg-indigo-50/80 hover:bg-indigo-100 border border-indigo-200/70 rounded-lg transition">
                                    Lihat
                                </a>
                                <label for="upload-cv"
                                       class="px-3 py-1.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition cursor-pointer">
                                    Ganti
                                </label>
                                <button type="button"
                                        @click="confirmDelete('cv_path')"
                                        class="px-3 py-1.5 text-xs font-bold text-rose-600 bg-rose-50/80 hover:bg-rose-100 border border-rose-200/70 rounded-lg transition cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </template>

                        <template x-if="!cvUrl">
                            <label for="upload-cv"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-brand-700 bg-indigo-50/80 hover:bg-brand-600 hover:text-white border border-indigo-200/80 hover:border-brand-600 rounded-xl transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span>Unggah CV</span>
                            </label>
                        </template>

                        <form id="delete-form-cv_path" action="{{ route('crew.profile.documents.delete', 'cv_path') }}" method="POST" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    </div>
                </div>

                <!-- Baris Portofolio -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border transition-colors"
                     :class="portfolioUrl ? 'border-slate-200/90 bg-white' : 'border-dashed border-slate-200 bg-slate-50/60'">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 border border-indigo-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate" x-text="portfolioName ? portfolioName : 'Portofolio Pengalaman'"></p>
                            <p class="text-xs text-slate-500" x-text="portfolioUrl ? 'Dokumen tersedia dan siap dilihat' : 'Opsional — unggah dokumentasi atau hasil karya kamu'"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <input type="file" id="upload-portfolio" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp,.avif" @change="handleUpload('portfolio_path', 'upload-portfolio')">

                        <template x-if="portfolioUrl">
                            <div class="flex items-center gap-1.5">
                                <a :href="portfolioUrl" target="_blank" rel="noopener noreferrer"
                                   class="px-3 py-1.5 text-xs font-bold text-brand-700 bg-indigo-50/80 hover:bg-indigo-100 border border-indigo-200/70 rounded-lg transition">
                                    Lihat
                                </a>
                                <label for="upload-portfolio"
                                       class="px-3 py-1.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition cursor-pointer">
                                    Ganti
                                </label>
                                <button type="button"
                                        @click="confirmDelete('portfolio_path')"
                                        class="px-3 py-1.5 text-xs font-bold text-rose-600 bg-rose-50/80 hover:bg-rose-100 border border-rose-200/70 rounded-lg transition cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </template>

                        <template x-if="!portfolioUrl">
                            <label for="upload-portfolio"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-brand-700 bg-indigo-50/80 hover:bg-brand-600 hover:text-white border border-indigo-200/80 hover:border-brand-600 rounded-xl transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span>Unggah Portofolio</span>
                            </label>
                        </template>

                        <form id="delete-form-portfolio_path" action="{{ route('crew.profile.documents.delete', 'portfolio_path') }}" method="POST" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Keahlian & Minat (5 Kolom) -->
        <section class="crew-reveal lg:col-span-5 bg-white border border-slate-200/85 rounded-2xl overflow-hidden shadow-sm flex flex-col justify-between">
            <div class="px-5 py-4 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 truncate">Keahlian &amp; Minat</h3>
                        <p class="text-[11px] text-slate-500 truncate">Peran lapangan yang kamu kuasai</p>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[11px] font-bold shrink-0">
                    {{ count($skillsList) }} Keahlian
                </span>
            </div>

            <div class="p-5 sm:p-6 flex flex-col justify-between gap-4 flex-1">
                <div>
                @if(count($skillsList) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($skillsList as $skill)
                            <span class="px-3 py-1 bg-indigo-50/85 text-brand-700 text-xs font-semibold rounded-full border border-indigo-200/70">
                                {{ $skill }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center">
                        <p class="text-xs text-slate-500">Belum ada keahlian yang ditambahkan.</p>
                    </div>
                @endif
                </div>

            <button @click="showSkillsModal = true"
                    type="button"
                    class="w-full py-2.5 px-4 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all duration-200 inline-flex items-center justify-center gap-1.5 active:scale-95 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>{{ count($skillsList) > 0 ? 'Kelola Keahlian' : 'Tambah Keahlian' }}</span>
            </button>
            </div>
        </section>
    </div>

    <!-- Modal Kelola Keahlian -->
    <template x-teleport="body">
        <div x-show="showSkillsModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="showSkillsModal = false"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showSkillsModal = false"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="showSkillsModal = false">
                <div @click.stop
                     x-show="showSkillsModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-lg w-full relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default">

                    <form action="{{ route('crew.profile.update.skills') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                        @csrf
                        @method('PUT')

                        <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0">
                            <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Kelola Keahlian &amp; Minat</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Pilih keahlian yang kamu kuasai agar sesuai dengan kebutuhan event.</p>
                        </div>

                        <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($availableSkills as $skill)
                                    <label class="flex items-center gap-2.5 p-2.5 border rounded-xl cursor-pointer transition text-xs font-medium {{ in_array($skill, $skillsList) ? 'border-brand-600 bg-indigo-50/70 text-brand-700 font-semibold' : 'border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                                        <input type="checkbox"
                                               name="skills[]"
                                               value="{{ $skill }}"
                                               {{ in_array($skill, $skillsList) ? 'checked' : '' }}
                                               class="rounded text-brand-600 focus:ring-brand-500">
                                        <span class="truncate">{{ $skill }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div>
                                <label for="custom_skill_input" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                    Keahlian Lainnya <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                                </label>
                                <input type="text"
                                       id="custom_skill_input"
                                       name="custom_skill"
                                       value="{{ old('custom_skill') }}"
                                       placeholder="Misal: Interpreter Bahasa Inggris"
                                       class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('custom_skill') ? 'bg-rose-50/40 border-rose-500 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 bg-slate-50/70 focus:ring-brand-500/20 focus:border-brand-500' }}">
                            </div>
                            @if ($errors->hasAny(['skills', 'skills.*', 'custom_skill']))
                                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-600">
                                    {{ $errors->first('skills') ?: ($errors->first('skills.*') ?: $errors->first('custom_skill')) }}
                                </div>
                            @endif
                        </div>

                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="showSkillsModal = false"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                Simpan Keahlian
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Hasil Unggah Dokumen -->
    <template x-teleport="body">
        <div x-show="showModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="showModal = false"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showModal = false"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 60;" @click.self="showModal = false">
                <div @click.stop
                     x-show="showModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative text-center border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto mb-3.5 border"
                         :class="modalType === 'success' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-rose-50 text-rose-600 border-rose-100'">
                        <svg x-show="modalType === 'success'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <svg x-show="modalType === 'error'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </div>

                    <h3 class="text-lg font-extrabold text-slate-900 mb-1" x-text="modalType === 'success' ? 'Berhasil!' : 'Perlu Diperhatikan'"></h3>
                    <p class="text-xs sm:text-sm text-slate-600 mb-5 leading-relaxed" x-text="modalMessage"></p>

                    <button type="button"
                            @click="showModal = false"
                            class="w-full py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs cursor-pointer">
                        Oke, Mengerti
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Konfirmasi Hapus Dokumen -->
    <template x-teleport="body">
        <div x-show="showConfirmModal"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="if (!isDeletingDoc) showConfirmModal = false"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="if (!isDeletingDoc) showConfirmModal = false"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 60;" @click.self="if (!isDeletingDoc) showConfirmModal = false">
                <div @click.stop
                     x-show="showConfirmModal"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative text-center border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mx-auto mb-3.5">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>

                    <h3 class="text-lg font-extrabold text-slate-900 mb-1">Hapus Dokumen?</h3>
                    <p class="text-xs sm:text-sm text-slate-600 mb-5 leading-relaxed">Berkas yang dihapus tidak dapat dikembalikan. Kamu tetap bisa mengunggah berkas baru kapan saja.</p>

                    <div class="flex items-center gap-2.5">
                        <button type="button"
                                @click="if (!isDeletingDoc) showConfirmModal = false"
                                :disabled="isDeletingDoc"
                                class="flex-1 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer disabled:cursor-not-allowed">
                            Batal
                        </button>
                        <button type="button"
                                @click="executeDelete()"
                                :disabled="isDeletingDoc"
                                class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs cursor-pointer disabled:cursor-not-allowed">
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
</x-layouts.crew>
