<x-layouts.eo title="Edit Profil Organisasi">
@php
    $docStatus = $profile?->verification_status;
    $isDocumentLocked = in_array($docStatus, [\App\Enums\VerificationStatus::Pending, \App\Enums\VerificationStatus::Verified], true);
    $currentAvatarUrl = auth()->user()?->avatar_path ? auth()->user()->avatar_url : null;
    $orgInitials = strtoupper(substr($profile?->organization_name ?: (auth()->user()?->name ?? 'EO'), 0, 2));
    $orgTypeOptions = [
        'Komunitas',
        'Perusahaan',
        'Yayasan',
        'Kampus / Lembaga Pendidikan',
        'Pemerintah',
        'Organisasi Nirlaba',
        'Lainnya',
    ];
    $docPath = strtolower((string) ($profile?->document_path ?? ''));
    $docLightboxType = str_ends_with($docPath, '.pdf') ? 'pdf' : 'image';
    $orgEditBackNav = match (strtolower(trim((string) request()->query('from', '')))) {
        'dashboard' => ['label' => 'Kembali ke Beranda', 'url' => route('eo.dashboard')],
        'events' => ['label' => 'Kembali ke Event Saya', 'url' => route('eo.events.index')],
        'billing' => ['label' => 'Kembali ke Pembayaran & Tagihan', 'url' => route('eo.billing.index')],
        default => ['label' => 'Kembali ke Profil Organisasi', 'url' => route('eo.organization')],
    };
@endphp

<div class="w-full space-y-6">

    {{-- Navigasi Kembali --}}
    <nav class="flex items-center">
        <a href="{{ $orgEditBackNav['url'] }}"
           class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
            <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>{{ $orgEditBackNav['label'] }}</span>
        </a>
    </nav>

    {{-- Hero Edit Profil Organisasi --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                </span>
                <span>Pembaruan Profil</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                Edit Profil
                <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                    Organisasi
                </span>
            </h1>
            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                Lengkapi informasi organisasi, kontak penanggung jawab (PIC), dan dokumen legalitas untuk pengajuan verifikasi.
            </p>
        </div>
    </section>

    <form action="{{ route('eo.organization.update') }}"
          method="POST"
          enctype="multipart/form-data">
        @csrf
        @method('PUT')

        {{-- Form Edit Profil Organisasi (2 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KIRI (7 Kolom): Card 1 Informasi Organisasi --}}
            <div class="lg:col-span-7 min-w-0">
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-visible">
                    <div class="px-5 sm:px-6 py-4 rounded-t-3xl border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">1</div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Informasi Organisasi</h2>
                            <p class="text-[11px] text-slate-500">Identitas publik yang ditampilkan kepada Crew dan Admin kurasi.</p>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        {{-- Foto Profil / Logo Organisasi --}}
                        <div x-data="{
                                 previewUrl: null,
                                 removeAvatar: false,
                                 hasCurrentAvatar: @js((bool) $currentAvatarUrl),
                                 handleFileChange(event) {
                                     const file = event.target?.files?.[0];
                                     if (!file) return;
                                     if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                                     this.previewUrl = URL.createObjectURL(file);
                                     this.removeAvatar = false;
                                 },
                                 clearSelection() {
                                     if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                                     this.previewUrl = null;
                                     if (this.$refs.avatarInput) this.$refs.avatarInput.value = '';
                                 },
                                 markForRemoval() {
                                     this.clearSelection();
                                     this.removeAvatar = true;
                                 },
                             }"
                             class="p-4 rounded-2xl bg-slate-50/85 border border-slate-200/80">
                            <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">

                            <div class="flex flex-row items-start sm:items-center gap-3.5 sm:gap-4">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-indigo-50 flex items-center justify-center shrink-0 overflow-hidden border-2 border-indigo-100 shadow-2xs">
                                    <template x-if="previewUrl">
                                        <img :src="previewUrl" alt="Preview foto profil" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!previewUrl && hasCurrentAvatar && !removeAvatar">
                                        <img src="{{ $currentAvatarUrl }}"
                                             alt="Foto profil saat ini"
                                             class="w-full h-full object-cover"
                                             width="80"
                                             height="80"
                                             x-on:error="hasCurrentAvatar = false">
                                    </template>
                                    <template x-if="!previewUrl && (!hasCurrentAvatar || removeAvatar)">
                                        <span class="text-xl sm:text-2xl font-extrabold text-brand-700">{{ $orgInitials }}</span>
                                    </template>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <label for="avatar" class="block text-xs sm:text-sm font-bold text-slate-900">
                                        Foto Profil / Logo Organisasi
                                    </label>
                                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                                        Format JPG, PNG, WEBP, atau AVIF. Maksimal 2 MB (rasio 1:1 disarankan).
                                    </p>

                                    <div class="flex flex-wrap items-center gap-2 mt-3">
                                        <input type="file"
                                               name="avatar"
                                               id="avatar"
                                               x-ref="avatarInput"
                                               accept=".jpg,.jpeg,.png,.webp,.avif"
                                               x-on:change="handleFileChange($event)"
                                               class="hidden">
                                        <button type="button"
                                                x-on:click="$refs.avatarInput.click()"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50/80 hover:bg-brand-600 text-brand-700 hover:text-white border border-indigo-200/80 hover:border-brand-600 rounded-xl text-xs font-bold transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span x-text="previewUrl || (hasCurrentAvatar && !removeAvatar) ? 'Ganti Foto' : 'Unggah Foto'"></span>
                                        </button>

                                        <button type="button"
                                                x-show="previewUrl"
                                                x-on:click="clearSelection()"
                                                class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer"
                                                x-cloak>
                                            Batal Pilih
                                        </button>

                                        <button type="button"
                                                x-show="!previewUrl && hasCurrentAvatar && !removeAvatar"
                                                x-on:click="markForRemoval()"
                                                class="px-3 py-2 text-xs font-bold text-rose-600 hover:text-rose-700 rounded-xl hover:bg-rose-50 transition-colors cursor-pointer"
                                                x-cloak>
                                            Hapus Foto
                                        </button>

                                        <span x-show="removeAvatar" class="text-xs font-semibold text-amber-700" x-cloak>
                                            Foto akan dihapus setelah disimpan.
                                        </span>
                                    </div>

                                    @error('avatar')
                                        <p class="mt-2 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Nama Organisasi --}}
                        <div>
                            <label for="organization_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nama Organisasi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   name="organization_name"
                                   id="organization_name"
                                   value="{{ old('organization_name', $profile?->organization_name) }}"
                                   placeholder="Contoh: PT Pop Media Nusantara"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('organization_name') border-rose-300 @enderror">
                            @error('organization_name')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Jenis Organisasi & Kota --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div x-data="{
                                     open: false,
                                     selected: @js((string) old('organization_type', $profile?->organization_type ?? '')),
                                     options: @js($orgTypeOptions),
                                     pick(val) {
                                         this.selected = val;
                                         this.open = false;
                                     }
                                 }"
                                 class="relative z-30"
                                 @click.away="open = false">
                                <label id="organization_type_label" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Jenis Organisasi <span class="text-rose-500">*</span>
                                </label>
                                <input type="hidden" name="organization_type" id="organization_type" :value="selected">

                                <button type="button"
                                        aria-labelledby="organization_type_label"
                                        aria-haspopup="listbox"
                                        :aria-expanded="open"
                                        @click="open = !open"
                                        class="w-full h-[42px] flex items-center justify-between gap-2 px-3.5 bg-white hover:bg-slate-50/70 border rounded-xl text-sm text-left focus:outline-none focus:ring-2 focus:ring-indigo-500/15 focus:border-brand-500 shadow-2xs transition-all cursor-pointer @error('organization_type') border-rose-300 @else border-slate-200 @enderror">
                                    <span class="truncate" :class="selected ? 'text-slate-900 font-medium' : 'text-slate-400'" x-text="selected || '— Pilih Jenis —'"></span>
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
                                    <template x-for="opt in options" :key="opt">
                                        <button type="button"
                                                @click="pick(opt)"
                                                class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors cursor-pointer"
                                                :class="selected === opt ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                            <span class="truncate" x-text="opt"></span>
                                            <svg x-show="selected === opt" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </template>
                                </div>

                                @error('organization_type')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="city" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Kota / Domisili <span class="text-rose-500">*</span>
                                </label>
                                <x-city-combobox
                                    name="city"
                                    id="city"
                                    :value="old('city', $profile?->city ?? '')"
                                    placeholder="Pilih atau ketik kota/domisili"
                                    :has-error="$errors->has('city')"
                                />
                                @error('city')
                                    <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Deskripsi --}}
                        <div>
                            <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Deskripsi Organisasi <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="description"
                                      id="description"
                                      rows="4"
                                      placeholder="Jelaskan profil, visi misi, dan kegiatan utama organisasi Anda..."
                                      class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('description') border-rose-300 @enderror">{{ old('description', $profile?->description) }}</textarea>
                            @error('description')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Social Link --}}
                        <div>
                            <label for="social_link" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Social Link / Website
                            </label>
                            <input type="url"
                                   name="social_link"
                                   id="social_link"
                                   value="{{ old('social_link', $profile?->social_link) }}"
                                   placeholder="https://instagram.com/organisasi atau https://website.com"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('social_link') border-rose-300 @enderror">
                            @error('social_link')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>
            </div>

            {{-- KANAN (5 Kolom): Card 2 Informasi PIC + Card 3 Dokumen Legal + Tombol Simpan --}}
            <div class="lg:col-span-5 space-y-6 min-w-0">

                {{-- Card 2: Informasi PIC --}}
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">2</div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Informasi PIC</h2>
                            <p class="text-[11px] text-slate-500">Kontak penanggung jawab untuk koordinasi verifikasi.</p>
                        </div>
                    </div>

                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
                        <div>
                            <label for="pic_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nama PIC <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   name="pic_name"
                                   id="pic_name"
                                   value="{{ old('pic_name', $profile?->pic_name) }}"
                                   placeholder="Nama penanggung jawab"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('pic_name') border-rose-300 @enderror">
                            @error('pic_name')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-data="{
                                 phone: @js((string) old('pic_phone', $profile?->pic_phone ?? '')),
                                 get phoneError() {
                                     const val = (this.phone || '').trim();
                                     if (val === '') return '';
                                     if (!/^(\+62|62|0)[0-9\s\-]+$/.test(val)) {
                                         return 'Awali dengan 0, 62, atau +62 dan hanya gunakan angka, spasi, atau tanda hubung.';
                                     }
                                     const digits = val.replace(/\D+/g, '').length;
                                     if (digits < 10 || digits > 15) {
                                         return 'Nomor telepon harus terdiri dari 10 hingga 15 digit angka.';
                                     }
                                     return '';
                                 },
                             }">
                            <label for="pic_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nomor Telepon PIC <span class="text-rose-500">*</span>
                            </label>
                            <input type="tel"
                                   name="pic_phone"
                                   id="pic_phone"
                                   inputmode="tel"
                                   minlength="10"
                                   maxlength="20"
                                   x-model="phone"
                                   value="{{ old('pic_phone', $profile?->pic_phone) }}"
                                   placeholder="Contoh: 081234567890 atau +62 812-3456-7890"
                                   :class="phoneError ? '!border-rose-400 focus:!border-rose-500 focus:!ring-rose-500/20' : ''"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('pic_phone') border-rose-300 @enderror">
                            <p x-show="phoneError" x-text="phoneError" class="mt-1 text-xs text-rose-600 font-medium" x-cloak></p>
                            <p x-show="!phoneError" class="mt-1 text-[11px] text-slate-400">Format nomor Indonesia (0, 62, atau +62; 10–15 digit).</p>
                            @error('pic_phone')
                                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- Card 3: Dokumen Legal --}}
                <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">3</div>
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Dokumen Legal</h2>
                                <p class="text-[11px] text-slate-500 truncate">Surat izin, akta pendirian, NIB, atau SK resmi.</p>
                            </div>
                        </div>

                        @if ($isDocumentLocked)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-1 rounded-full shrink-0 border {{ $docStatus === \App\Enums\VerificationStatus::Verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-amber-50 text-amber-800 border-amber-200/80' }}">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>{{ $docStatus === \App\Enums\VerificationStatus::Verified ? 'Terkunci' : 'Direview' }}</span>
                            </span>
                        @endif
                    </div>

                    <div class="p-5 space-y-4">
                        @if ($profile?->document_path)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-emerald-50/75 border border-emerald-200/80 rounded-2xl">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-emerald-900">Dokumen sudah diunggah</p>
                                        <p class="text-[11px] text-emerald-800/90 mt-0.5 leading-snug">
                                            @if ($docStatus === \App\Enums\VerificationStatus::Verified)
                                                Telah disetujui Admin dan tidak dapat diganti.
                                            @elseif ($docStatus === \App\Enums\VerificationStatus::Pending)
                                                Sedang diperiksa Admin dan terkunci sementara.
                                            @else
                                                Upload file baru di bawah bila ingin mengganti.
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                @if ($profile->document_url)
                                    <button type="button"
                                            onclick="window.openAdminLightbox('{{ $profile->document_url }}', '{{ addslashes($profile->organization_name ?? 'Dokumen Organisasi') }}', 'Dokumen Legalitas Organisasi', '{{ $docLightboxType }}')"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl shadow-2xs transition-all shrink-0 cursor-pointer active:scale-95">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Dokumen</span>
                                    </button>
                                @endif
                            </div>
                        @elseif ($isDocumentLocked)
                            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-600">
                                Pengunggahan dokumen legal dikunci selama status akun menunggu verifikasi atau sudah terverifikasi.
                            </div>
                        @endif

                        @if (! $isDocumentLocked)
                            <div x-data="docUpload()">
                                <div class="border-2 border-dashed border-slate-200 hover:border-brand-400 hover:bg-indigo-50/20 rounded-2xl min-h-[120px] flex flex-col justify-center transition-all cursor-pointer"
                                     x-on:click="$refs.docInput.click()">
                                    <input type="file"
                                           name="document"
                                           id="document"
                                           accept=".pdf,.jpg,.jpeg,.png,.webp,.avif"
                                           x-ref="docInput"
                                           class="hidden"
                                           x-on:change="handleFile($event)">

                                    <div x-show="!fileName" class="p-5 text-center">
                                        <div class="w-10 h-10 rounded-full bg-indigo-50 text-brand-600 flex items-center justify-center mx-auto mb-2.5">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <p class="text-xs sm:text-sm font-semibold text-slate-700">Klik untuk upload dokumen legal</p>
                                        <p class="text-[11px] text-slate-400 mt-1">PDF, JPG, PNG, WEBP, atau AVIF &mdash; maks. 5 MB</p>
                                    </div>

                                    <div x-show="fileName" style="display:none" class="p-4">
                                        <div class="flex items-center gap-3 bg-indigo-50 border border-indigo-200 rounded-xl px-3.5 py-2.5">
                                            <svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs sm:text-sm font-bold text-brand-700 truncate" x-text="fileName"></p>
                                                <p class="text-[11px] text-brand-600" x-text="fileSize"></p>
                                            </div>
                                            <button type="button"
                                                    x-on:click.stop="clearFile()"
                                                    class="text-xs text-rose-600 hover:text-rose-700 font-bold shrink-0 cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <p x-show="fileError" x-text="fileError" class="mt-2 text-xs text-rose-600 font-medium" style="display:none"></p>

                                @error('document')
                                    <p class="mt-2 text-xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            @error('document')
                                <p class="mt-2 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </section>

                {{-- Tombol Simpan Perubahan --}}
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-2xl p-4 shadow-sm flex items-center justify-end gap-2.5">
                    <a href="{{ route('eo.organization') }}"
                       class="px-5 py-2.5 text-xs sm:text-sm font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition-all active:scale-95">
                        Batal
                    </a>
                    <button type="submit"
                            class="lp-btn-shimmer flex-1 sm:flex-none px-6 py-2.5 text-xs sm:text-sm font-bold text-white bg-brand-600 hover:bg-brand-700 rounded-xl shadow-sm shadow-indigo-500/20 transition-all active:scale-95 cursor-pointer">
                        Simpan Profil
                    </button>
                </div>
            </div>
        </div>
    </form>

</div>

    {{-- JavaScript untuk upload dokumen --}}
    @push('scripts')
        <script>
            window.docUpload = function () {
                return {
                    fileName: '',
                    fileSize: '',
                    fileError: '',

                    handleFile(event) {
                        const file = event.target.files[0];

                        if (!file) {
                            return;
                        }

                        const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'avif'];
                        const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/avif'];
                        const maxBytes = 5 * 1024 * 1024;
                        const extension = file.name.split('.').pop().toLowerCase();

                        this.fileError = '';

                        if (!allowedExtensions.includes(extension) || (file.type && !allowedTypes.includes(file.type))) {
                            this.clearFile();
                            this.fileError = 'Format tidak didukung. Gunakan PDF, JPG, PNG, WEBP, atau AVIF.';
                            return;
                        }

                        if (file.size > maxBytes) {
                            const sizeMB = (file.size / 1024 / 1024).toFixed(1);
                            this.clearFile();
                            this.fileError = `Ukuran file terlalu besar (${sizeMB} MB). Maksimum 5 MB.`;
                            return;
                        }

                        this.fileName = file.name;
                        this.fileSize = `(${(file.size / 1024).toFixed(0)} KB)`;
                    },

                    clearFile() {
                        this.fileName = '';
                        this.fileSize = '';

                        if (this.$refs.docInput) {
                            this.$refs.docInput.value = '';
                        }
                    }
                };
            };
        </script>
    @endpush

</x-layouts.eo>
