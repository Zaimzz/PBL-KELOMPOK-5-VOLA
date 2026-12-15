<x-layouts.eo title="Buat Event Baru">
@php
    $backUrl = $backNavigation['url'] ?? route('eo.events.index');
    $backLabel = $backNavigation['label'] ?? 'Kembali ke Event Saya';
    $orgContactInfo = $defaultContactInfo ?? '';
    $orgPicName = $defaultPicName ?? '';
    $hasOrgContact = $orgContactInfo !== '' && $orgPicName !== '';
    $initialUseOrgContact = old('use_org_contact') !== null
        ? old('use_org_contact') === '1'
        : $hasOrgContact;
    $initialContactInfo = old('contact_info', $initialUseOrgContact ? $orgContactInfo : '');
    $initialPicName = old('pic_name', $initialUseOrgContact ? $orgPicName : '');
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

    {{-- Hero Buat Event Baru --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span>Draft Event Baru</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                Buat Event &amp; <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Rekrutmen Crew</span>
            </h1>
            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                Lengkapi informasi kegiatan dan tentukan benefit untuk calon crew. Setelah disimpan sebagai draft, Anda dapat menambahkan posisi crew yang dibutuhkan.
            </p>
        </div>
    </section>

    <form action="{{ route('eo.events.store') }}" method="POST" enctype="multipart/form-data"
          x-data="eventForm()"
          x-init="$nextTick(() => { validateDeadline(); validateEndDate(); })"
          x-on:submit="handleSubmit($event)">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- LEFT (7 Kolom): Section 1 — Informasi Dasar Event --}}
            <div class="lg:col-span-7 min-w-0">
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">1</div>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Informasi Dasar Event</h2>
                        <p class="text-[11px] text-slate-500">Poster acara, jadwal pelaksanaan, lokasi, dan detail kontak</p>
                    </div>
                </div>
                <span class="text-[11px] font-semibold text-slate-400">* wajib diisi lengkap</span>
            </div>

            <div class="p-5 sm:p-6">
                {{-- Poster Upload --}}
                <div class="mb-6 pb-6 border-b border-slate-100">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5">Upload Poster / Banner Acara</label>

                    <div class="border-2 border-dashed border-slate-200 rounded-2xl transition-colors cursor-pointer min-h-[160px] flex flex-col justify-center bg-slate-50/40"
                         :class="posterError ? '!border-rose-400 bg-rose-50' : (posterPreview ? '!border-brand-400 bg-indigo-50/20' : 'hover:border-brand-400 hover:bg-indigo-50/20')"
                         x-on:dragover.prevent="dragover = true"
                         x-on:dragleave.prevent="dragover = false"
                         x-on:drop.prevent="handleDrop($event)"
                         x-on:click="$refs.posterInput.click()">

                        <input type="file" name="poster" id="poster" accept=".jpg,.jpeg,.png,.webp,.avif"
                               x-ref="posterInput"
                               class="hidden"
                               x-on:change="previewPoster($event)">

                        <div x-show="!posterPreview" style="display:block" class="p-8 space-y-2.5 text-center">
                            <svg class="w-11 h-11 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <p class="text-sm text-slate-600">
                                Tarik &amp; letakkan poster event di sini, atau
                                <span class="text-brand-600 font-bold">Pilih Berkas</span>
                            </p>
                            <p class="text-xs text-slate-400">Format: JPG, PNG, WEBP, atau AVIF (Rekomendasi: 1:1, maks 2 MB)</p>
                        </div>

                        <div x-show="posterPreview" class="p-4">
                            <div class="relative inline-block w-full">
                                <img :src="posterPreview"
                                     class="max-h-56 mx-auto rounded-xl object-contain block"
                                     alt="Preview poster">
                                <div class="mt-3 flex items-center justify-between bg-white border border-slate-200/80 rounded-xl px-3 py-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span class="text-xs text-slate-700 font-medium truncate" x-text="posterFileName"></span>
                                        <span class="text-xs text-slate-400 shrink-0" x-text="posterFileSize"></span>
                                    </div>
                                    <button type="button"
                                            x-on:click.stop="clearPoster()"
                                            class="ml-2 text-xs text-rose-500 hover:text-rose-700 font-bold shrink-0">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div x-show="posterError" class="mt-2 flex items-center gap-2 p-3 bg-rose-50 border border-rose-200 rounded-xl">
                        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                        </svg>
                        <p class="text-xs sm:text-sm text-rose-600" x-text="posterError"></p>
                    </div>

                    @error('poster')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5">
                    {{-- Nama Event --}}
                    <div>
                        <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Event <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="title" required
                               value="{{ old('title') }}"
                               placeholder="Contoh: Festival Musik Indie Malang 2025"
                               class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('title') border-rose-300 @enderror">
                        @error('title')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Category & Registration Deadline --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kategori Event <span class="text-rose-500">*</span></label>
                            <select name="category_id" id="category_id" required
                                    class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('category_id') border-rose-300 @enderror">
                                <option value="">— Pilih Kategori —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="registration_deadline" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Batas Pendaftaran <span class="text-rose-500">*</span></label>
                            <input type="date" name="registration_deadline" id="registration_deadline" required
                                   value="{{ old('registration_deadline') }}"
                                   x-on:change="validateDeadline()"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('registration_deadline') border-rose-300 @enderror">
                            <p x-show="deadlineError" x-text="deadlineError" class="mt-1 text-xs font-semibold text-rose-600" style="display:none"></p>
                            @error('registration_deadline')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label for="start_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Mulai Acara <span class="text-rose-500">*</span></label>
                            <input type="date" name="start_date" id="start_date" required
                                   value="{{ old('start_date') }}"
                                   x-on:change="onStartDateChange()"
                                   x-model="startDateVal"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('start_date') border-rose-300 @enderror">
                            @error('start_date')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="end_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Selesai Acara <span class="text-rose-500">*</span></label>
                            <input type="date" name="end_date" id="end_date" required
                                   value="{{ old('end_date') }}"
                                   x-on:change="validateEndDate()"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('end_date') border-rose-300 @enderror">
                            <p x-show="endDateError" x-text="endDateError" class="mt-1 text-xs font-semibold text-rose-600" style="display:none"></p>
                            @error('end_date')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Times --}}
                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label for="start_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Waktu Mulai <span class="text-[11px] font-normal normal-case text-slate-400">(24 jam)</span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" name="start_time" id="start_time" required
                                   value="{{ old('start_time') }}"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('start_time') border-rose-300 @enderror">
                            <p class="mt-1 text-[11px] text-slate-400">Gunakan format 24 jam (WIB), contoh: 08:00</p>
                            @error('start_time')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="end_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Waktu Selesai <span class="text-[11px] font-normal normal-case text-slate-400">(24 jam)</span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="time" name="end_time" id="end_time" required
                                   value="{{ old('end_time') }}"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('end_time') border-rose-300 @enderror">
                            <p class="mt-1 text-[11px] text-slate-400">Gunakan format 24 jam (WIB), contoh: 17:00</p>
                            @error('end_time')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Location --}}
                    <div>
                        <label for="location" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Lokasi Acara <span class="text-rose-500">*</span></label>
                        <input type="text" name="location" id="location" required
                               value="{{ old('location') }}"
                               placeholder="Contoh: Sasana Budaya Ganesha (Sabuga), Bandung"
                               class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('location') border-rose-300 @enderror">
                        @error('location')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- City --}}
                    <div>
                        <label for="city" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kota <span class="text-rose-500">*</span></label>
                        <x-city-combobox
                            name="city"
                            id="city"
                            :value="old('city', '')"
                            :required="true"
                            placeholder="Pilih atau ketik nama kota (contoh: Bandung)"
                            :has-error="$errors->has('city')"
                        />
                        @error('city')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Description --}}
                    <div>
                        <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Deskripsi Singkat Acara <span class="text-rose-500">*</span></label>
                        <textarea name="description" id="description" required
                                  rows="4"
                                  placeholder="Jelaskan ringkasan agenda acara, target pengunjung, serta gambaran keterlibatan Crew secara umum..."
                                  class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('description') border-rose-300 @enderror">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Contact Info & PIC --}}
                    <div class="space-y-3.5 pt-2 border-t border-slate-100">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-3.5 rounded-2xl border transition-colors"
                             :class="useOrgContact ? 'bg-indigo-50/55 border-indigo-200/80' : 'bg-slate-50/80 border-slate-200/80'">
                            <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                <input type="hidden" name="use_org_contact" :value="useOrgContact ? '1' : '0'">
                                <input type="checkbox"
                                       x-model="useOrgContact"
                                       x-on:change="toggleOrgContact()"
                                       class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500 cursor-pointer shrink-0">
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-slate-800">Gunakan Info Kontak &amp; Nama PIC dari Profil Organisasi</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                        Otomatis terisi dari Profil Organisasi. Hilangkan centang jika Info Kontak atau Nama PIC untuk event ini berbeda dan ingin diisi manual.
                                    </span>
                                </span>
                            </label>
                            <span x-show="useOrgContact" x-cloak
                                  class="self-start sm:self-center shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-brand-700 border border-indigo-200/80">
                                Otomatis dari Profil
                            </span>
                            <span x-show="!useOrgContact" x-cloak
                                  class="self-start sm:self-center shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80">
                                Isi Manual
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label for="contact_info" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Info Kontak <span class="text-rose-500">*</span></label>
                                <input type="text" name="contact_info" id="contact_info" required
                                       x-model="contactInfo"
                                       x-on:input="if (contactInfoError) validateContactInfo()"
                                       x-on:blur="validateContactInfo()"
                                       :readonly="useOrgContact && orgContactInfo !== ''"
                                       value="{{ $initialContactInfo }}"
                                       placeholder="Contoh: 08123456789 atau kontak@email.com"
                                       :class="contactInfoError ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : (useOrgContact && orgContactInfo !== '' ? 'bg-slate-50/90 text-slate-700 cursor-default' : 'bg-white')"
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('contact_info') border-rose-300 @enderror">
                                <p x-show="!contactInfoError && !useOrgContact" x-cloak class="mt-1 text-[11px] text-slate-400">
                                    Isi nomor HP aktif (8–16 digit) atau alamat email yang valid.
                                </p>
                                <p x-show="contactInfoError" x-text="contactInfoError" x-cloak class="mt-1 text-xs font-semibold text-rose-600" style="display:none"></p>
                                @error('contact_info')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="pic_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama PIC <span class="text-rose-500">*</span></label>
                                <input type="text" name="pic_name" id="pic_name" required
                                       x-model="picName"
                                       :readonly="useOrgContact && orgPicName !== ''"
                                       value="{{ $initialPicName }}"
                                       placeholder="Nama penanggung jawab"
                                       :class="useOrgContact && orgPicName !== '' ? 'bg-slate-50/90 text-slate-700 cursor-default' : 'bg-white'"
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm @error('pic_name') border-rose-300 @enderror">
                                @error('pic_name')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
            </div>

            {{-- RIGHT (5 Kolom, Sticky): Section 2 — Fasilitas & Benefit + Aksi Simpan --}}
            <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-6 min-w-0">
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                        <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">2</div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">Fasilitas &amp; Benefit Crew</h2>
                            <p class="text-[11px] text-slate-500">Pilih fasilitas yang diterima calon crew selama bertugas</p>
                        </div>
                    </div>

                    <div class="p-5">
                        <div x-data="benefitsForm({{ json_encode(old('benefits', [])) }})" class="space-y-4">
                            <div class="grid grid-cols-2 gap-2.5">
                                @php
                                    $commonBenefits = [
                                        'Uang saku / Transportasi',
                                        'Konsumsi & Snack',
                                        'Kaos Panitia & Jaket Resmi',
                                        'E-Sertifikat Terverifikasi',
                                        'Akomodasi',
                                        'Networking',
                                        'Pengalaman Kerja',
                                        'Merchandise',
                                    ];
                                @endphp
                                @foreach ($commonBenefits as $benefit)
                                    <label class="flex items-center gap-2.5 p-2.5 border rounded-xl cursor-pointer transition-all"
                                           :class="selected.includes('{{ addslashes($benefit) }}') ? 'border-brand-500 bg-indigo-50/70 ring-1 ring-brand-500/20' : 'border-slate-200 hover:border-indigo-200 hover:bg-slate-50'">
                                        <input type="checkbox"
                                               name="benefits[]"
                                               value="{{ $benefit }}"
                                               x-model="selected"
                                               class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 shrink-0">
                                        <span class="text-xs font-medium text-slate-700 leading-snug">{{ $benefit }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <input type="text"
                                           x-model="customBenefit"
                                           x-on:input="benefitError = ''"
                                           placeholder="Tambah benefit lainnya..."
                                           class="flex-1 min-w-0 rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm"
                                           x-on:keydown.enter.prevent="addCustomBenefit()">
                                    <button type="button"
                                            x-on:click="addCustomBenefit()"
                                            class="px-3.5 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                                        + Tambah
                                    </button>
                                </div>
                                <p x-show="benefitError" x-text="benefitError" x-cloak class="text-xs font-semibold text-rose-600"></p>
                            </div>

                            <div x-show="customBenefits.length > 0" class="space-y-1.5">
                                <p class="text-xs text-slate-500 font-semibold">Benefit tambahan:</p>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="(benefit, index) in customBenefits" :key="index">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-indigo-50 border border-indigo-200 text-brand-700 text-xs font-bold rounded-full">
                                            <input type="hidden" name="benefits[]" :value="benefit">
                                            <span x-text="benefit"></span>
                                            <button type="button"
                                                    x-on:click="removeCustomBenefit(index)"
                                                    class="text-indigo-400 hover:text-rose-600 transition-colors font-bold leading-none cursor-pointer"
                                                    :aria-label="'Hapus ' + benefit">
                                                &times;
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card Aksi Simpan & Langkah Berikutnya --}}
                <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm p-5 space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Langkah Selanjutnya</h3>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                Setelah disimpan sebagai draft, Anda dapat langsung memilih posisi crew dari katalog atau menambahkannya manual.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 items-stretch gap-2.5 pt-2 border-t border-slate-100">
                        <button type="submit"
                                class="lp-btn-shimmer flex-1 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-bold text-white bg-brand-600 rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95 cursor-pointer">
                            <span>Simpan sebagai Draft</span>
                        </button>
                        <a href="{{ $backUrl }}"
                           class="inline-flex items-center justify-center px-5 py-2.5 text-xs sm:text-sm font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-indigo-200 hover:text-[#4F46E5] transition-colors">
                            Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>

@push('scripts')
<script>
function eventForm() {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');

    return {
        posterPreview: null,
        posterFileName: '',
        posterFileSize: '',
        posterError: '',
        dragover: false,

        todayStr: `${yyyy}-${mm}-${dd}`,
        startDateVal: '{{ old('start_date', '') }}',
        endDateError: '',
        deadlineError: '',

        orgContactInfo: @js($orgContactInfo),
        orgPicName: @js($orgPicName),
        useOrgContact: @js($initialUseOrgContact),
        contactInfo: @js($initialContactInfo),
        picName: @js($initialPicName),
        contactInfoError: '',

        toggleOrgContact() {
            if (this.useOrgContact) {
                this.contactInfo = this.orgContactInfo;
                this.picName = this.orgPicName;
                this.contactInfoError = '';
            } else {
                this.validateContactInfo();
            }
        },

        validateContactInfo() {
            const val = String(this.contactInfo || '').trim();
            if (!val) {
                this.contactInfoError = 'Info kontak wajib diisi.';
                return false;
            }

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (emailPattern.test(val)) {
                this.contactInfoError = '';
                return true;
            }

            const phoneCharsPattern = /^\+?[0-9\s\-()]+$/;
            const digitsOnly = val.replace(/[^0-9]/g, '');
            if (phoneCharsPattern.test(val) && digitsOnly.length >= 8 && digitsOnly.length <= 16) {
                this.contactInfoError = '';
                return true;
            }

            this.contactInfoError = 'Info kontak harus berupa alamat email yang valid atau nomor telepon aktif (8–16 digit, contoh: 08123456789 atau kontak@email.com).';
            return false;
        },

        handleSubmit(event) {
            this.validateDeadline();
            this.validateEndDate();
            const isContactValid = this.validateContactInfo();

            if (!isContactValid || this.deadlineError || this.endDateError) {
                event.preventDefault();
                if (!isContactValid) {
                    document.getElementById('contact_info')?.focus();
                }
            }
        },

        previewPoster(event) {
            const file = event.target.files[0];
            if (!file) return;
            this._handleFile(file);
        },

        handleDrop(event) {
            this.dragover = false;
            const file = event.dataTransfer.files[0];
            if (!file) return;
            this.$refs.posterInput.files = event.dataTransfer.files;
            this._handleFile(file);
        },

        _handleFile(file) {
            this.posterError = '';
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
            const maxBytes = 2 * 1024 * 1024;

            if (!allowedTypes.includes(file.type)) {
                this.posterError = 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau AVIF.';
                this.clearPoster();
                return;
            }

            if (file.size > maxBytes) {
                const sizeMB = (file.size / 1024 / 1024).toFixed(1);
                this.posterError = `Ukuran file terlalu besar (${sizeMB} MB). Maksimum 2 MB.`;
                this.clearPoster();
                return;
            }

            this.posterFileName = file.name;
            this.posterFileSize = `(${(file.size / 1024).toFixed(0)} KB)`;

            const reader = new FileReader();
            reader.onload = (e) => { this.posterPreview = e.target.result; };
            reader.readAsDataURL(file);
        },

        clearPoster() {
            this.posterPreview = null;
            this.posterFileName = '';
            this.posterFileSize = '';
            this.$refs.posterInput.value = '';
        },

        onStartDateChange() {
            this.validateEndDate();
            this.validateDeadline();
        },

        validateEndDate() {
            const endEl = document.getElementById('end_date');
            if (!endEl || !endEl.value || !this.startDateVal) {
                this.endDateError = '';
                return;
            }
            if (endEl.value < this.startDateVal) {
                this.endDateError = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            } else {
                this.endDateError = '';
            }
        },

        validateDeadline() {
            const dlEl = document.getElementById('registration_deadline');
            if (!dlEl || !dlEl.value) {
                this.deadlineError = '';
                return;
            }
            if (dlEl.value < this.todayStr) {
                this.deadlineError = 'Batas pendaftaran tidak boleh tanggal yang sudah lewat.';
            } else if (this.startDateVal && dlEl.value > this.startDateVal) {
                this.deadlineError = 'Batas pendaftaran seharusnya sebelum atau sama dengan tanggal mulai acara.';
            } else {
                this.deadlineError = '';
            }
        },
    };
}

function benefitsForm(initialSelected) {
    return {
        selected: Array.isArray(initialSelected) ? initialSelected : [],
        customBenefit: '',
        customBenefits: [],
        benefitError: '',

        addCustomBenefit() {
            const val = this.customBenefit.trim();
            if (!val) {
                this.benefitError = 'Masukkan nama benefit terlebih dahulu.';
                return;
            }

            const allBenefits = [...this.selected, ...this.customBenefits]
                .map((b) => String(b).trim().toLowerCase());
            if (allBenefits.includes(val.toLowerCase())) {
                this.benefitError = 'Benefit "' + val + '" sudah ada di daftar.';
                this.customBenefit = '';
                return;
            }
            this.benefitError = '';
            this.customBenefits.push(val);
            this.customBenefit = '';
        },

        removeCustomBenefit(index) {
            this.customBenefits.splice(index, 1);
        }
    };
}
</script>
@endpush
</x-layouts.eo>
