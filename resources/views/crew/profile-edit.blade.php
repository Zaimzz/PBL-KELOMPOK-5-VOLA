<x-layouts.crew title="Edit Profil">
@php
    $skillsList = is_array($profile?->skills) ? $profile->skills : [];
    $displayWords = array_values(array_filter(explode(' ', trim(old('name', $user->name ?? 'Crew')))));
    $initialBadge = count($displayWords) >= 2
        ? strtoupper(substr($displayWords[0], 0, 1).substr($displayWords[1], 0, 1))
        : strtoupper(substr(old('name', $user->name ?? 'C'), 0, 2));
@endphp

<div class="w-full space-y-6"
     x-data="{
        photoPreview: null,
        previewName: @js(old('name', $user->name ?? '')),
        previewPhone: @js(old('phone', $user->phone ?? '')),
        previewInstitution: @js(old('institution', $profile?->institution ?? '')),
        previewBio: @js(old('bio', $profile?->bio ?? '')),
        previewCity: @js(old('city', $profile?->city ?? '')),
        cityDropdownOpen: false,
        citySearch: '',
        cities: {{ Js::from($cities) }},

        get filteredCities() {
            const q = this.citySearch.trim().toLowerCase();
            if (q === '') return this.cities;
            return this.cities.filter(c => c.toLowerCase().includes(q));
        },

        selectCity(city) {
            this.previewCity = city;
            this.cityDropdownOpen = false;
            this.citySearch = '';
        },

        handlePhotoChange(event) {
            const file = event.target?.files?.[0];
            if (!file) return;
            if (this.photoPreview) {
                URL.revokeObjectURL(this.photoPreview);
            }
            this.photoPreview = URL.createObjectURL(file);
        },

        resetPhotoSelection() {
            if (this.photoPreview) {
                URL.revokeObjectURL(this.photoPreview);
            }
            this.photoPreview = null;
            const input = document.getElementById('photo');
            if (input) {
                input.value = '';
            }
        }
     }">

    <!-- Navigasi Kembali -->
    <div>
        <nav class="flex items-center">
            <a href="{{ route('crew.profile.show') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
                <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>Kembali ke Profil Saya</span>
            </a>
        </nav>
    </div>

    <!-- Hero Edit Profil -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-4 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                </span>
                <span>Pembaruan Profil</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                Edit <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Profil</span>
            </h1>
            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                Perbarui foto, kontak, instansi, domisili, dan bio singkat agar profilmu mudah dikenali Event Organizer.
            </p>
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Form Edit Profil -->
        <form action="{{ route('crew.profile.update') }}"
              method="POST"
              enctype="multipart/form-data"
              data-confirm-tone="indigo"
              data-confirm-title="Simpan Perubahan Profil?"
              data-confirm-message="Perubahan informasi diri dan foto profil kamu akan langsung diperbarui."
              data-confirm-label="Ya, Simpan Perubahan"
              class="crew-reveal lg:col-span-7 bg-white border border-slate-200/85 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <!-- Foto Profil -->
            <div class="pb-5 border-b border-slate-100">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">Foto Profil</label>
                <div class="flex flex-row items-start sm:items-center gap-3.5 sm:gap-4">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl overflow-hidden bg-indigo-50 border-2 border-indigo-100 shadow-2xs shrink-0 flex items-center justify-center">
                        <img x-show="photoPreview" :src="photoPreview" alt="Preview Foto" class="w-full h-full object-cover" x-cloak style="display: none;">
                        <div x-show="!photoPreview" class="w-full h-full flex items-center justify-center">
                            @if($profile?->photo_url)
                                <img src="{{ $profile->photo_url }}"
                                     alt="{{ $user->name }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                <span class="hidden text-xl font-extrabold text-brand-600">{{ $initialBadge }}</span>
                            @else
                                <span class="text-xl font-extrabold text-brand-600">{{ $initialBadge }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex-1 min-w-0 space-y-1.5">
                        <input type="file"
                               name="photo"
                               id="photo"
                               accept=".jpg,.jpeg,.png,.webp,.avif,image/*"
                               class="hidden"
                               @change="handlePhotoChange($event)">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="photo"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50/80 hover:bg-brand-600 text-brand-700 hover:text-white border border-indigo-200/80 hover:border-brand-600 rounded-xl text-xs font-bold cursor-pointer transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span>Pilih Foto Baru</span>
                            </label>
                            <button type="button"
                                    x-show="photoPreview"
                                    x-cloak
                                    @click="resetPhotoSelection()"
                                    class="px-3 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition cursor-pointer">
                                Batalkan Pilihan
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400">Format JPG, PNG, WEBP, atau AVIF (maksimal 2MB).</p>
                        @error('photo')
                            <p class="text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Identitas Dasar -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="profile-name"
                           name="name"
                           x-model="previewName"
                           value="{{ old('name', $user->name) }}"
                           required
                           class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('name') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}"
                           placeholder="Nama lengkap kamu">
                    @error('name')
                        <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        WhatsApp / Kontak
                    </label>
                    <input type="tel"
                           inputmode="tel"
                           id="profile-phone"
                           name="phone"
                           minlength="8"
                           maxlength="20"
                           pattern="[0-9+\-\s()]+"
                           title="Format nomor WhatsApp tidak valid (8–20 karakter, hanya angka dan +, -, spasi, tanda kurung)."
                           x-model="previewPhone"
                           value="{{ old('phone', $user->phone) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('phone') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}"
                           placeholder="Misal: 081234567890">
                    @error('phone')
                        <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-institution" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Instansi / Kampus
                    </label>
                    <input type="text"
                           id="profile-institution"
                           name="institution"
                           x-model="previewInstitution"
                           value="{{ old('institution', $profile?->institution) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('institution') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}"
                           placeholder="Universitas / Komunitas / Umum">
                    @error('institution')
                        <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Dropdown Kota Domisili -->
                <div class="relative" @click.away="cityDropdownOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Kota Domisili
                    </label>
                    <input type="hidden" name="city" :value="previewCity">

                    <button type="button"
                            @click="cityDropdownOpen = !cityDropdownOpen"
                            class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 border rounded-xl text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition-all text-left cursor-pointer {{ $errors->has('city') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20' : 'bg-slate-50/70 hover:bg-white border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}">
                        <span class="truncate"
                              :class="previewCity ? 'text-slate-800 font-medium' : 'text-slate-400'"
                              x-text="previewCity || 'Pilih kota domisili...'"></span>
                        <svg class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-200"
                             :class="cityDropdownOpen ? 'rotate-180 text-brand-600' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    @error('city')
                        <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                    @enderror

                    <div x-show="cityDropdownOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                         class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 overflow-hidden"
                         style="display: none;"
                         x-cloak>
                        <div class="p-2 border-b border-slate-100 bg-slate-50/60">
                            <input type="text"
                                   x-model="citySearch"
                                   @click.stop
                                   placeholder="Cari kota"
                                   data-responsive-placeholders='["Cari nama kota", "Cari kota"]'
                                   class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                        </div>

                        <div class="max-h-52 overflow-y-auto py-1">
                            <button type="button"
                                    @click="selectCity('')"
                                    class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer"
                                    :class="previewCity === '' ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-500 hover:bg-slate-50'">
                                <span>Belum diatur</span>
                                <svg x-show="previewCity === ''" class="w-4 h-4 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>

                            <template x-for="cityItem in filteredCities" :key="cityItem">
                                <button type="button"
                                        @click="selectCity(cityItem)"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer"
                                        :class="previewCity === cityItem ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span class="truncate" x-text="cityItem"></span>
                                    <svg x-show="previewCity === cityItem" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>

                            <p x-show="filteredCities.length === 0" class="px-3.5 py-3 text-xs text-slate-400 text-center">
                                Kota tidak ditemukan.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Deskripsi Singkat -->
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="profile-bio" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tentang Saya
                    </label>
                    <span class="text-[11px] font-medium"
                          :class="(previewBio || '').length > 1000 ? 'text-rose-500' : 'text-slate-400'"
                          x-text="(previewBio || '').length + ' / 1000 karakter'"></span>
                </div>
                <textarea id="profile-bio"
                          name="bio"
                          rows="4"
                          maxlength="1000"
                          x-model="previewBio"
                          class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 resize-none transition {{ $errors->has('bio') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}"
                          placeholder="Ceritakan pengalaman kepanitiaan, keahlian lapangan, atau minat acaramu...">{{ old('bio', $profile?->bio) }}</textarea>
                @error('bio')
                    <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tombol Simpan & Batal -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-4 border-t border-slate-100">
                <a href="{{ route('crew.profile.show') }}"
                   class="w-full sm:w-auto text-center px-4 py-2.5 text-xs sm:text-sm font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="lp-btn-shimmer w-full sm:w-auto px-5 py-2.5 text-xs sm:text-sm font-bold text-white bg-brand-600 hover:bg-brand-700 rounded-xl hover:-translate-y-0.5 transition-all shadow-xs cursor-pointer active:scale-95">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        <!-- Kolom Kanan: Pratinjau Profil & Tips -->
        <aside class="lg:col-span-5 space-y-5 lg:sticky lg:top-20">
            <!-- Pratinjau Profil Langsung -->
            <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl overflow-hidden shadow-sm">
                <div class="px-5 py-3.5 bg-gradient-to-br from-indigo-50/90 via-[#FAF9FF] to-white border-b border-indigo-100/80 flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-800">Pratinjau Profil Kamu</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-indigo-200/70 text-[10px] font-bold text-brand-700">
                        Live Preview
                    </span>
                </div>

                <div class="p-5 space-y-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-16 h-16 rounded-2xl bg-indigo-50 border-2 border-indigo-100 shadow-2xs overflow-hidden shrink-0 flex items-center justify-center">
                            <img x-show="photoPreview" :src="photoPreview" alt="Preview Avatar" class="w-full h-full object-cover" x-cloak style="display: none;">
                            <div x-show="!photoPreview" class="w-full h-full flex items-center justify-center">
                                @if($profile?->photo_url)
                                    <img src="{{ $profile->photo_url }}"
                                         alt="{{ $user->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.onerror=null;this.classList.add('hidden');this.nextElementSibling?.classList.remove('hidden');">
                                    <span class="hidden text-lg font-extrabold text-brand-600" x-text="(previewName || 'C').trim().slice(0, 1).toUpperCase()"></span>
                                @else
                                    <span class="text-lg font-extrabold text-brand-600" x-text="(previewName || 'C').trim().slice(0, 1).toUpperCase()"></span>
                                @endif
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-sm sm:text-base font-extrabold text-slate-900 truncate" x-text="previewName || 'Nama Lengkap'"></p>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span>Volunteer Terverifikasi</span>
                            </span>
                            <p class="text-xs text-slate-500 truncate"
                               x-show="previewInstitution"
                               x-text="previewInstitution"
                               x-cloak></p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50/90 border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tentang Saya</p>
                        <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line"
                           x-text="previewBio || 'Ringkasan tentang dirimu akan tampil di sini.'"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-semibold text-slate-400 block">Domisili</span>
                            <span class="font-bold text-slate-800 truncate block mt-0.5" x-text="previewCity || 'Belum diatur'"></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-semibold text-slate-400 block">Kontak</span>
                            <span class="font-bold text-slate-800 truncate block mt-0.5" x-text="previewPhone || 'Belum diatur'"></span>
                        </div>
                    </div>

                    @if(count($skillsList) > 0)
                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Keahlian</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach(array_slice($skillsList, 0, 5) as $skill)
                                    <span class="px-2.5 py-0.5 bg-indigo-50/85 text-brand-700 text-[11px] font-semibold rounded-full border border-indigo-200/70">
                                        {{ $skill }}
                                    </span>
                                @endforeach
                                @if(count($skillsList) > 5)
                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[11px] font-semibold rounded-full">
                                        +{{ count($skillsList) - 5 }} lainnya
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kartu Tips Profil -->
            <div class="crew-reveal relative overflow-hidden bg-white border border-slate-200/85 rounded-3xl shadow-sm">
                <div class="pointer-events-none absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-indigo-50/80 blur-xl" aria-hidden="true"></div>

                <div class="relative z-10 px-5 py-3.5 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-amber-50/40 flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Tips Profil Menonjol</h3>
                        <p class="text-[11px] text-slate-500">Bantu EO memilih profilmu lebih cepat</p>
                    </div>
                </div>

                <ul class="relative z-10 p-5 space-y-2.5 text-xs text-slate-600 leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Gunakan foto profil yang jelas agar penyelenggara mudah mengenali kandidat.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Cantumkan pengalaman divisi atau jenis acara yang pernah kamu pegang di kolom bio.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Pastikan nomor WhatsApp dan kota domisili aktif untuk memudahkan koordinasi tim.</span>
                    </li>
                </ul>
            </div>
        </aside>
    </div>
</div>
</x-layouts.crew>
