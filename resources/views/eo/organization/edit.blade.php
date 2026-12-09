
<x-layouts.eo title="Edit Profil Organisasi — Vola">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500 mb-5">
        <a href="{{ route('eo.dashboard') }}" class="hover:text-brand-600 font-medium transition-colors">Beranda EO</a>
        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <a href="{{ route('eo.organization') }}" class="hover:text-brand-600 font-medium transition-colors">Profil Organisasi</a>
        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="text-slate-900 font-semibold">Edit Profil</span>
    </nav>

    {{-- Page Header --}}
    <div class="mb-7">
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Edit Profil Organisasi</h1>
        <p class="text-gray-500 mt-1 text-sm">
            Lengkapi informasi organisasi dan upload dokumen legal untuk pengajuan verifikasi.
        </p>
    </div>

    <form action="{{ route('eo.organization.update') }}"
          method="POST"
          enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="space-y-6">

            {{-- Section 1: Informasi Organisasi --}}
            <x-card>
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-8 h-8 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center text-sm font-bold">
                        1
                    </div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Informasi Organisasi
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-5">

                    {{-- Foto Profil / Logo Organisasi --}}
                    @php
                        $currentAvatarUrl = auth()->user()?->avatar_path ? auth()->user()->avatar_url : null;
                        $orgInitials = strtoupper(substr($profile?->organization_name ?: (auth()->user()?->name ?? 'EO'), 0, 2));
                    @endphp
                    <div
                        x-data="{
                            previewUrl: null,
                            removeAvatar: false,
                            hasCurrentAvatar: @js((bool) $currentAvatarUrl),
                            handleFileChange(event) {
                                const file = event.target?.files?.[0];
                                if (!file) return;
                                if (this.previewUrl) {
                                    URL.revokeObjectURL(this.previewUrl);
                                }
                                this.previewUrl = URL.createObjectURL(file);
                                this.removeAvatar = false;
                            },
                            clearSelection() {
                                if (this.previewUrl) {
                                    URL.revokeObjectURL(this.previewUrl);
                                }
                                this.previewUrl = null;
                                if (this.$refs.avatarInput) {
                                    this.$refs.avatarInput.value = '';
                                }
                            },
                            markForRemoval() {
                                this.clearSelection();
                                this.removeAvatar = true;
                            },
                        }"
                        class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80"
                    >
                        <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            <div class="w-20 h-20 rounded-2xl bg-brand-100 flex items-center justify-center shrink-0 overflow-hidden border border-slate-200 shadow-sm">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Preview foto profil" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!previewUrl && hasCurrentAvatar && !removeAvatar">
                                    <img src="{{ $currentAvatarUrl }}" alt="Foto profil saat ini" class="w-full h-full object-cover" width="80" height="80">
                                </template>
                                <template x-if="!previewUrl && (!hasCurrentAvatar || removeAvatar)">
                                    <span class="text-2xl font-bold text-brand-700">{{ $orgInitials }}</span>
                                </template>
                            </div>

                            <div class="flex-1 min-w-0">
                                <label for="avatar" class="block text-sm font-semibold text-slate-900">
                                    Foto Profil / Logo Organisasi
                                </label>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Format JPG, PNG, WEBP, atau AVIF. Ukuran maksimal 2 MB (rasio 1:1 disarankan).
                                </p>

                                <div class="flex flex-wrap items-center gap-2 mt-3">
                                    <input
                                        type="file"
                                        name="avatar"
                                        id="avatar"
                                        x-ref="avatarInput"
                                        accept=".jpg,.jpeg,.png,.webp,.avif"
                                        x-on:change="handleFileChange($event)"
                                        class="hidden"
                                    >
                                    <button
                                        type="button"
                                        x-on:click="$refs.avatarInput.click()"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition-colors"
                                    >
                                        <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span x-text="previewUrl || (hasCurrentAvatar && !removeAvatar) ? 'Ganti Foto' : 'Unggah Foto'"></span>
                                    </button>

                                    <button
                                        type="button"
                                        x-show="previewUrl"
                                        x-on:click="clearSelection()"
                                        class="px-3 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900 rounded-xl hover:bg-slate-100 transition-colors"
                                        x-cloak
                                    >
                                        Batal Pilih
                                    </button>

                                    <button
                                        type="button"
                                        x-show="!previewUrl && hasCurrentAvatar && !removeAvatar"
                                        x-on:click="markForRemoval()"
                                        class="px-3 py-2 text-xs font-semibold text-red-600 hover:text-red-700 rounded-xl hover:bg-red-50 transition-colors"
                                        x-cloak
                                    >
                                        Hapus Foto
                                    </button>

                                    <span x-show="removeAvatar" class="text-xs font-medium text-amber-700" x-cloak>
                                        Foto akan dihapus setelah disimpan.
                                    </span>
                                </div>

                                @error('avatar')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Nama Organisasi --}}
                    <div>
                        <label for="organization_name"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Nama Organisasi <span class="text-red-500">*</span>
                        </label>

                        <input type="text"
                               name="organization_name"
                               id="organization_name"
                               value="{{ old('organization_name', $profile?->organization_name) }}"
                               placeholder="Contoh: PT Pop Media Nusantara"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('organization_name') border-red-300 @enderror">

                        @error('organization_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jenis Organisasi & Kota --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <div>
                            <label for="organization_type"
                                   class="block text-sm font-medium text-gray-700 mb-1">
                                Jenis Organisasi <span class="text-red-500">*</span>
                            </label>

                            <select name="organization_type"
                                    id="organization_type"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('organization_type') border-red-300 @enderror">

                                <option value="">— Pilih Jenis —</option>

                                @foreach ([
                                    'Komunitas',
                                    'Perusahaan',
                                    'Yayasan',
                                    'Kampus / Lembaga Pendidikan',
                                    'Pemerintah',
                                    'Organisasi Nirlaba',
                                    'Lainnya'
                                ] as $type)
                                    <option value="{{ $type }}"
                                        {{ old('organization_type', $profile?->organization_type) === $type ? 'selected' : '' }}>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>

                            @error('organization_type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="city"
                                   class="block text-sm font-medium text-gray-700 mb-1">
                                Kota / Domisili <span class="text-red-500">*</span>
                            </label>

                            <x-city-combobox
                                name="city"
                                id="city"
                                :value="old('city', $profile?->city ?? '')"
                                placeholder="Pilih atau ketik kota/domisili"
                                :has-error="$errors->has('city')"
                            />

                            @error('city')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    {{-- Deskripsi --}}
                    <div>
                        <label for="description"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Deskripsi Organisasi <span class="text-red-500">*</span>
                        </label>

                        <textarea name="description"
                                  id="description"
                                  rows="4"
                                  placeholder="Jelaskan profil, visi misi, dan kegiatan utama organisasi Anda..."
                                  class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('description') border-red-300 @enderror">{{ old('description', $profile?->description) }}</textarea>

                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Social Link --}}
                    <div>
                        <label for="social_link"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Social Link
                        </label>

                        <input type="url"
                               name="social_link"
                               id="social_link"
                               value="{{ old('social_link', $profile?->social_link) }}"
                               placeholder="https://instagram.com/organisasi atau https://website.com"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('social_link') border-red-300 @enderror">

                        @error('social_link')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </x-card>

            {{-- Section 2: Informasi PIC --}}
            <x-card>
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-8 h-8 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center text-sm font-bold">
                        2
                    </div>
                    <h2 class="text-base font-semibold text-gray-900">
                        Informasi PIC (Penanggung Jawab)
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div>
                        <label for="pic_name"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Nama PIC <span class="text-red-500">*</span>
                        </label>

                        <input type="text"
                               name="pic_name"
                               id="pic_name"
                               value="{{ old('pic_name', $profile?->pic_name) }}"
                               placeholder="Nama penanggung jawab"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('pic_name') border-red-300 @enderror">

                        @error('pic_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div
                        x-data="{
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
                        }"
                    >
                        <label for="pic_phone"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Nomor Telepon PIC <span class="text-red-500">*</span>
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
                               :class="phoneError ? '!border-red-400 focus:!border-red-500 focus:!ring-red-500' : ''"
                               class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm @error('pic_phone') border-red-300 @enderror">

                        <p x-show="phoneError" x-text="phoneError" class="mt-1 text-xs text-red-600" x-cloak></p>
                        <p x-show="!phoneError" class="mt-1 text-xs text-gray-500">Format nomor Indonesia (awali dengan 0, 62, atau +62; 10–15 digit).</p>

                        @error('pic_phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </x-card>

            {{-- Section 3: Dokumen Legal --}}
            @php
                $docStatus = $profile?->verification_status;
                $isDocumentLocked = in_array($docStatus, [\App\Enums\VerificationStatus::Pending, \App\Enums\VerificationStatus::Verified], true);
            @endphp
            <x-card>
                <div class="flex items-start justify-between gap-3 mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center text-sm font-bold shrink-0">
                            3
                        </div>

                        <div>
                            <h2 class="text-base font-semibold text-gray-900">
                                Dokumen Legal
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Surat izin, akta pendirian, SK, atau dokumen resmi lainnya.
                            </p>
                        </div>
                    </div>

                    @if ($isDocumentLocked)
                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full shrink-0 {{ $docStatus === \App\Enums\VerificationStatus::Verified ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            {{ $docStatus === \App\Enums\VerificationStatus::Verified ? 'Terkunci (Terverifikasi)' : 'Terkunci (Menunggu Review)' }}
                        </span>
                    @endif
                </div>

                @if ($profile?->document_path)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-green-50 border border-green-200 rounded-xl {{ $isDocumentLocked ? '' : 'mb-4' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 text-green-600 shrink-0"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>

                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-green-800">
                                    Dokumen sudah diunggah
                                </p>
                                <p class="text-xs text-green-700 mt-0.5">
                                    @if ($docStatus === \App\Enums\VerificationStatus::Verified)
                                        Dokumen legal telah disetujui Admin dan tidak dapat diganti.
                                    @elseif ($docStatus === \App\Enums\VerificationStatus::Pending)
                                        Dokumen sedang diperiksa Admin dan tidak dapat diganti selama proses verifikasi.
                                    @else
                                        Upload file baru di bawah jika ingin mengganti dokumen sebelum mengajukan verifikasi.
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($profile->document_url)
                            <a href="{{ $profile->document_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white border border-green-200 text-green-800 hover:bg-green-100/70 text-xs font-semibold rounded-xl transition-colors shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Lihat Dokumen
                            </a>
                        @endif
                    </div>
                @elseif ($isDocumentLocked)
                    <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600">
                        Pengunggahan dokumen legal dikunci selama status akun menunggu verifikasi atau sudah terverifikasi.
                    </div>
                @endif

                @if (! $isDocumentLocked)
                {{-- Upload Area: satu Alpine component --}}
                <div x-data="docUpload()">

                    <div class="border-2 border-dashed border-gray-200 rounded-xl min-h-[120px] flex flex-col justify-center transition-colors hover:border-brand-400 cursor-pointer"
                         x-on:click="$refs.docInput.click()">

                        <input type="file"
                               name="document"
                               id="document"
                               accept=".pdf,.jpg,.jpeg,.png,.webp,.avif"
                               x-ref="docInput"
                               class="hidden"
                               x-on:change="handleFile($event)">

                        {{-- Default State --}}
                        <div x-show="!fileName"
                             class="p-6 text-center">
                            <svg class="w-10 h-10 text-gray-300 mx-auto mb-2"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="1.5"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>

                            <p class="text-sm text-gray-500">
                                Klik untuk upload dokumen legal
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                PDF, JPG, atau PNG — maks. 5 MB
                            </p>
                        </div>

                        {{-- File Selected State --}}
                        <div x-show="fileName"
                             style="display:none"
                             class="p-4">

                            <div class="flex items-center gap-3 bg-brand-50 border border-brand-200 rounded-lg px-3 py-2.5">
                                <svg class="w-5 h-5 text-brand-600 shrink-0"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>

                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-brand-700 truncate"
                                       x-text="fileName"></p>

                                    <p class="text-xs text-brand-500"
                                       x-text="fileSize"></p>
                                </div>

                                <button type="button"
                                        x-on:click.stop="clearFile()"
                                        class="text-xs text-red-500 hover:text-red-700 font-medium shrink-0">
                                    Hapus
                                </button>
                            </div>
                        </div>

                    </div>

                    {{-- Client-side Error --}}
                    <p x-show="fileError"
                       x-text="fileError"
                       class="mt-2 text-sm text-red-600"
                       style="display:none"></p>

                    {{-- Server-side Error --}}
                    @error('document')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                </div>
                @else
                    @error('document')
                        <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                @endif
            </x-card>

        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-between gap-4 mt-8 pt-6 border-t border-gray-200">

            <a href="{{ route('eo.organization') }}"
               class="px-6 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Batal
            </a>

            <button type="submit"
                    class="px-6 py-2.5 text-sm font-semibold text-white bg-brand-600 rounded-lg hover:bg-brand-700 transition-colors">
                Simpan Profil
            </button>

        </div>
    </form>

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

                        const allowedExtensions = [
                            'pdf',
                            'jpg',
                            'jpeg',
                            'png'
                        ];

                        const allowedTypes = [
                            'application/pdf',
                            'image/jpeg',
                            'image/png'
                        ];

                        const maxBytes = 5 * 1024 * 1024;

                        const extension = file.name
                            .split('.')
                            .pop()
                            .toLowerCase();

                        this.fileError = '';

                        if (
                            !allowedExtensions.includes(extension) ||
                            !allowedTypes.includes(file.type)
                        ) {
                            this.clearFile();

                            this.fileError =
                                'Format tidak didukung. Gunakan PDF, JPG, atau PNG.';

                            return;
                        }

                        if (file.size > maxBytes) {
                            const sizeMB = (
                                file.size / 1024 / 1024
                            ).toFixed(1);

                            this.clearFile();

                            this.fileError =
                                `Ukuran file terlalu besar (${sizeMB} MB). Maksimum 5 MB.`;

                            return;
                        }

                        this.fileName = file.name;

                        this.fileSize = `(${(
                            file.size / 1024
                        ).toFixed(0)} KB)`;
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
