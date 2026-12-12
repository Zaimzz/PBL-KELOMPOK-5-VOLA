<x-layouts.eo title="Edit Event">
@php
    $isLocked = ! in_array($event->status->value, ['draft', 'rejected']);
    $backUrl = $backNavigation['url'] ?? route('eo.events.index');
    $backLabel = $backNavigation['label'] ?? 'Kembali ke Event Saya';
    $backSource = $backNavigation['source'] ?? 'events';
    $originMenu = $backNavigation['menu'] ?? 'events';
    $previewParams = array_filter([
        'event' => $event,
        'from' => 'edit',
        'menu' => $originMenu !== 'events' ? $originMenu : null,
        'edit_from' => $backSource !== 'events' ? $backSource : null,
    ], fn (mixed $value): bool => $value !== null);
@endphp

<div class="w-full space-y-6">

    {{-- Navigasi Kembali --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex items-center">
            <a href="{{ $backUrl }}"
               class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
                <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>{{ $backLabel }}</span>
            </a>
        </nav>

        <a href="{{ route('eo.events.show', $previewParams) }}"
           class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <span>Lihat Pratinjau Detail</span>
        </a>
    </div>

    {{-- Hero Edit Rincian Event --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 left-20 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                        </span>
                        <span>Pembaruan Event</span>
                    </span>
                    <x-badge-status :status="$event->status->value" />
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.2]">
                    Edit <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Event</span>
                </h1>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                    Perbarui rincian acara, jadwal, poster, serta kelola posisi crew untuk <strong class="text-slate-900">{{ $event->title }}</strong>.
                </p>

                @if ($event->status->value === 'rejected' && $event->rejection_reason)
                    <div class="mt-3 flex items-start gap-2.5 p-3.5 bg-rose-50 border border-rose-200/90 rounded-2xl text-rose-800 max-w-xl">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                        </svg>
                        <p class="text-xs sm:text-sm"><strong>Alasan Penolakan Admin:</strong> {{ $event->rejection_reason }}</p>
                    </div>
                @endif

                @if ($event->status->value === 'pending_review')
                    <x-alert type="warning" class="mt-3 max-w-xl">
                        Event ini sedang dalam proses review admin dan tidak dapat diedit.
                    </x-alert>
                @endif
            </div>

            @can('submit', $event)
                <form action="{{ route('eo.events.submit', $event) }}"
                      method="POST"
                      data-confirm-tone="emerald"
                      data-confirm-title="{{ $event->status->value === 'rejected' ? 'Submit Ulang Event ke Admin?' : 'Kirim Event untuk Review Admin?' }}"
                      data-confirm-message="Event {{ $event->title }} akan dikirim ke admin untuk proses kurasi sebelum dipublikasikan."
                      data-confirm-label="{{ $event->status->value === 'rejected' ? 'Ya, Submit Ulang' : 'Ya, Kirim Review' }}"
                      class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="lp-btn-shimmer w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ $event->status->value === 'rejected' ? 'Submit Ulang untuk Review' : 'Kirim untuk Review' }}</span>
                    </button>
                </form>
            @endcan
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- LEFT (7 Kolom): Form Informasi Dasar Event --}}
        <div class="lg:col-span-7 space-y-6 min-w-0">
            <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">1</div>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Informasi Dasar Event</h2>
                        <p class="text-[11px] text-slate-500">Poster, jadwal pelaksanaan, lokasi, dan detail kontak acara</p>
                    </div>
                </div>

                <form action="{{ route('eo.events.update', $event) }}" method="POST" enctype="multipart/form-data" id="event-form"
                      class="p-5 sm:p-6"
                      x-data="editEventForm()"
                      x-init="$nextTick(() => { validateDeadline(); validateEndDate(); })">
                    @csrf
                    @method('PUT')

                    {{-- Poster --}}
                    <div class="mb-6 pb-6 border-b border-slate-100">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5">Poster / Banner Acara</label>

                        @if ($event->poster_path)
                            <div x-show="!posterPreview" style="display:block">
                                <div class="relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-50 mb-3">
                                    <img src="{{ $event->poster_medium_url }}"
                                         @if ($event->poster_srcset)
                                             srcset="{{ $event->poster_srcset }}"
                                             sizes="(min-width: 1024px) 640px, 100vw"
                                         @endif
                                         alt="Poster event"
                                         width="800" height="600"
                                         class="w-full max-h-64 object-contain mx-auto block"
                                         onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/event-placeholder.svg') }}'">
                                    <span class="absolute top-3 right-3 inline-flex items-center gap-1 bg-emerald-700 text-white text-[11px] font-bold px-2.5 py-1 rounded-full shadow">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Poster aktif
                                    </span>
                                </div>
                                @if (! $isLocked)
                                    <p class="text-xs text-slate-500 mb-3">Unggah poster baru di bawah untuk menggantikan yang sudah ada.</p>
                                @endif
                            </div>
                        @endif

                        @if (! $isLocked)
                            <div class="border-2 border-dashed border-slate-200 rounded-2xl transition-colors cursor-pointer min-h-[140px] flex flex-col justify-center bg-slate-50/40"
                                 :class="posterError ? '!border-rose-400 bg-rose-50' : (posterPreview ? '!border-brand-400 bg-indigo-50/20' : 'hover:border-brand-400 hover:bg-indigo-50/20')"
                                 x-on:dragover.prevent
                                 x-on:drop.prevent="handleDrop($event)"
                                 x-on:click="$refs.posterInput.click()">

                                <input type="file" name="poster" id="poster" accept=".jpg,.jpeg,.png,.webp,.avif"
                                       x-ref="posterInput"
                                       class="hidden"
                                       x-on:change="previewPoster($event)">

                                <div x-show="!posterPreview" style="display:block" class="p-6 text-center">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="text-sm font-medium text-slate-600">
                                        {{ $event->poster_path ? 'Klik atau tarik file untuk mengganti poster' : 'Klik atau tarik file ke sini' }}
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">JPG, PNG, WEBP, atau AVIF &mdash; maks 2 MB</p>
                                </div>

                                <div x-show="posterPreview" class="p-4">
                                    <img :src="posterPreview" class="max-h-56 mx-auto rounded-xl object-contain block" alt="Preview poster baru">
                                    <div class="mt-3 flex items-center justify-between bg-white border border-slate-200/80 rounded-xl px-3 py-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span class="text-xs text-slate-700 font-medium truncate" x-text="posterFileName"></span>
                                            <span class="text-xs text-slate-400 shrink-0" x-text="posterFileSize"></span>
                                        </div>
                                        <button type="button" x-on:click.stop="clearPoster()"
                                                class="ml-2 text-xs text-rose-500 hover:text-rose-700 font-bold shrink-0">Batalkan</button>
                                    </div>
                                </div>
                            </div>

                            <div x-show="posterError" class="mt-2 flex items-center gap-2 p-3 bg-rose-50 border border-rose-200 rounded-xl">
                                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                                </svg>
                                <p class="text-xs sm:text-sm text-rose-600" x-text="posterError"></p>
                            </div>
                        @elseif (! $event->poster_path)
                            <p class="text-sm text-slate-400 italic">Tidak ada poster yang diunggah.</p>
                        @endif

                        @error('poster')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-5">
                        {{-- Title --}}
                        <div>
                            <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Event <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" id="title"
                                   value="{{ old('title', $event->title) }}"
                                   {{ $isLocked ? 'disabled' : '' }}
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }} @error('title') border-rose-300 @enderror">
                            @error('title')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Category & Deadline --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                                <select name="category_id" id="category_id"
                                        {{ $isLocked ? 'disabled' : '' }}
                                        class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id', $event->category_id) == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="registration_deadline" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Batas Pendaftaran</label>
                                <input type="date" name="registration_deadline" id="registration_deadline"
                                       value="{{ old('registration_deadline', $event->registration_deadline?->format('Y-m-d')) }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       @if(! $isLocked) x-on:change="validateDeadline()" @endif
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                                @if(! $isLocked)
                                    <p x-show="deadlineError" x-text="deadlineError" class="mt-1 text-xs font-semibold text-rose-600" style="display:none"></p>
                                @endif
                                @error('registration_deadline')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Dates --}}
                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label for="start_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Mulai</label>
                                <input type="date" name="start_date" id="start_date"
                                       value="{{ old('start_date', $event->start_date?->format('Y-m-d')) }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       @if(! $isLocked) x-model="startDateVal" x-on:change="onStartDateChange()" @endif
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                                @error('start_date')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="end_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Selesai</label>
                                <input type="date" name="end_date" id="end_date"
                                       value="{{ old('end_date', $event->end_date?->format('Y-m-d')) }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       @if(! $isLocked) x-on:change="validateEndDate()" @endif
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                                @if(! $isLocked)
                                    <p x-show="endDateError" x-text="endDateError" class="mt-1 text-xs font-semibold text-rose-600" style="display:none"></p>
                                @endif
                                @error('end_date')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Times --}}
                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label for="start_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Waktu Mulai <span class="text-[11px] font-normal normal-case text-slate-400">(24 jam)</span>
                                </label>
                                <input type="time" name="start_time" id="start_time"
                                       value="{{ old('start_time', $event->start_time ? date('H:i', strtotime((string) $event->start_time)) : '') }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }} @error('start_time') border-rose-300 @enderror">
                                <p class="mt-1 text-[11px] text-slate-400">Gunakan format 24 jam (WIB), contoh: 08:00</p>
                                @error('start_time')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="end_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Waktu Selesai <span class="text-[11px] font-normal normal-case text-slate-400">(24 jam)</span>
                                </label>
                                <input type="time" name="end_time" id="end_time"
                                       value="{{ old('end_time', $event->end_time ? date('H:i', strtotime((string) $event->end_time)) : '') }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }} @error('end_time') border-rose-300 @enderror">
                                <p class="mt-1 text-[11px] text-slate-400">Gunakan format 24 jam (WIB), contoh: 17:00</p>
                                @error('end_time')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Location --}}
                        <div>
                            <label for="location" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Lokasi Acara</label>
                            <input type="text" name="location" id="location"
                                   value="{{ old('location', $event->location) }}"
                                   {{ $isLocked ? 'disabled' : '' }}
                                   placeholder="Alamat lengkap lokasi acara"
                                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                            @error('location')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- City --}}
                        <div>
                            <label for="city" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kota</label>
                            <x-city-combobox
                                name="city"
                                id="city"
                                :value="old('city', $event->city ?? '')"
                                placeholder="Pilih atau ketik nama kota"
                                :disabled="$isLocked"
                                :has-error="$errors->has('city')"
                            />
                            @error('city')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Description --}}
                        <div>
                            <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Deskripsi Acara</label>
                            <textarea name="description" id="description"
                                      rows="4"
                                      {{ $isLocked ? 'disabled' : '' }}
                                      placeholder="Deskripsikan event Anda..."
                                      class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }} @error('description') border-rose-300 @enderror">{{ old('description', $event->description) }}</textarea>
                            @error('description')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Contact Info --}}
                        <div class="grid grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label for="contact_info" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Info Kontak</label>
                                <input type="text" name="contact_info" id="contact_info"
                                       value="{{ old('contact_info', $event->contact_info) }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       placeholder="No. HP / Email kontak"
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }} @error('contact_info') border-rose-300 @enderror">
                                @error('contact_info')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="pic_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama PIC</label>
                                <input type="text" name="pic_name" id="pic_name"
                                       value="{{ old('pic_name', $event->pic_name) }}"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm {{ $isLocked ? 'bg-slate-50 text-slate-500' : '' }}">
                            </div>
                        </div>
                    </div>

                    @if (! $isLocked)
                        <div class="flex justify-end mt-6 pt-5 border-t border-slate-100">
                            <button type="submit"
                                    class="lp-btn-shimmer px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 transition-all active:scale-95 cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- RIGHT (5 Kolom): Posisi Tersimpan, Tambah Posisi & Zona Berbahaya --}}
        <div class="lg:col-span-5 space-y-6 min-w-0">
            <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">2</div>
                        <h2 class="text-sm font-bold text-slate-900 leading-tight">Posisi yang Sudah Ditambahkan</h2>
                    </div>
                    <span class="text-[11px] font-bold text-brand-700 bg-indigo-50 border border-indigo-100 px-2.5 py-1 rounded-full shrink-0">
                        Total: {{ $event->positions->count() }} Posisi &middot; {{ $event->positions->sum('quota') }} Crew
                    </span>
                </div>

                @if ($event->positions->isEmpty())
                    <div class="p-6 text-center">
                        <p class="text-sm font-bold text-slate-800">Belum ada posisi</p>
                        <p class="text-xs text-slate-500 mt-1">Tambah minimal 1 posisi di panel bawah untuk dapat mengirim event.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-200/75">
                        @foreach ($event->positions as $position)
                            <div class="p-4 hover:bg-slate-50/60 transition-colors" x-data="{ editing: false }">
                                <div x-show="!editing">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-bold text-sm text-slate-900">{{ $position->name }}</p>
                                            <p class="text-xs text-slate-500 mt-0.5">Kuota: <strong class="text-slate-800">{{ $position->quota }}</strong> orang</p>
                                            @if ($position->description)
                                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $position->description }}</p>
                                            @endif
                                        </div>
                                        @if (! $isLocked)
                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button"
                                                        x-on:click="editing = true"
                                                        title="Edit posisi"
                                                        class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </button>
                                                <form action="{{ route('eo.events.positions.destroy', [$event, $position]) }}"
                                                      method="POST"
                                                      data-confirm-tone="rose"
                                                      data-confirm-title="Hapus Posisi Crew?"
                                                      data-confirm-message="Apakah Anda yakin ingin menghapus posisi {{ $position->name }} dari event ini?"
                                                      data-confirm-label="Ya, Hapus Posisi"
                                                      class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            title="Hapus posisi"
                                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @if (! $isLocked)
                                    <form action="{{ route('eo.events.positions.update', [$event, $position]) }}" method="POST" x-show="editing" x-cloak>
                                        @csrf
                                        @method('PUT')
                                        <div class="space-y-2.5">
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Nama Posisi</label>
                                                <input type="text" name="name" value="{{ $position->name }}" required
                                                       class="w-full rounded-xl border-slate-200 text-xs focus:border-brand-500 focus:ring-indigo-500/15">
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Kuota</label>
                                                    <input type="number" name="quota" value="{{ $position->quota }}" min="1" required
                                                           class="w-full rounded-xl border-slate-200 text-xs focus:border-brand-500 focus:ring-indigo-500/15">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Deskripsi</label>
                                                <textarea name="description" rows="2"
                                                          class="w-full rounded-xl border-slate-200 text-xs focus:border-brand-500 focus:ring-indigo-500/15">{{ $position->description }}</textarea>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Persyaratan</label>
                                                <textarea name="requirements" rows="2"
                                                          class="w-full rounded-xl border-slate-200 text-xs focus:border-brand-500 focus:ring-indigo-500/15">{{ $position->requirements }}</textarea>
                                            </div>
                                            <div class="flex gap-2 pt-1">
                                                <button type="submit"
                                                        class="flex-1 py-1.5 bg-brand-600 text-white text-xs font-bold rounded-xl hover:bg-brand-700 cursor-pointer">
                                                    Simpan
                                                </button>
                                                <button type="button" x-on:click="editing = false"
                                                        class="flex-1 py-1.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-200 cursor-pointer">
                                                    Batal
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Card 3: Position Picker (tepat di bawah Card 2) --}}
            @if (! $isLocked)
                @include('eo.events.partials.position-picker')
            @endif

            {{-- Zona Berbahaya --}}
            @can('delete', $event)
                <div class="crew-reveal bg-white border border-rose-200/90 rounded-3xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-rose-100 bg-rose-50/60">
                        <h3 class="text-sm font-bold text-rose-800">Zona Berbahaya</h3>
                    </div>
                    <div class="p-5 space-y-3">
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

@push('scripts')
<script>
function editEventForm() {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');

    return {
        posterPreview: null,
        posterFileName: '',
        posterFileSize: '',
        posterError: '',

        todayStr: `${yyyy}-${mm}-${dd}`,
        startDateVal: '{{ old('start_date', $event->start_date?->format('Y-m-d') ?? '') }}',
        endDateError: '',
        deadlineError: '',

        previewPoster(event) {
            const file = event.target.files[0];
            if (!file) return;
            this._handleFile(file);
        },

        handleDrop(event) {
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
            if (!endEl || !endEl.value || !this.startDateVal) { this.endDateError = ''; return; }
            this.endDateError = endEl.value < this.startDateVal
                ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.'
                : '';
        },

        validateDeadline() {
            const dlEl = document.getElementById('registration_deadline');
            if (!dlEl || !dlEl.value) { this.deadlineError = ''; return; }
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
</script>
@endpush
</x-layouts.eo>
