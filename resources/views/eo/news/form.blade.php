<x-layouts.eo :title="$article->exists ? 'Edit Berita' : 'Tambah Berita'">
    <div class="flex w-full flex-col gap-6">
        <nav aria-label="Navigasi kembali">
            <a href="{{ route('eo.news.index') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 transition-colors hover:text-brand-600">
                <svg aria-hidden="true" class="h-4 w-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m15 19-7-7 7-7" /></svg>
                <span>Kembali ke Berita</span>
            </a>
        </nav>

        <section class="crew-reveal relative overflow-hidden rounded-3xl border border-indigo-100/90 bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 p-6 shadow-sm sm:p-7">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-20 h-64 w-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="relative z-10 max-w-3xl">
                <span class="mb-2.5 inline-flex items-center gap-2 rounded-full border border-amber-200/80 bg-amber-100/90 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-900">
                    <span class="relative flex h-2 w-2" aria-hidden="true">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $article->status === \App\Enums\NewsStatus::Rejected ? 'bg-rose-400' : 'bg-emerald-400' }} opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 {{ $article->status === \App\Enums\NewsStatus::Rejected ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                    </span>
                    <span>{{ $article->status === \App\Enums\NewsStatus::Rejected ? 'Revisi Berita Ditolak' : 'Draft Berita' }}</span>
                </span>
                <h1 class="text-2xl font-extrabold leading-[1.2] tracking-tight text-slate-900 sm:text-3xl">
                    {{ $article->exists ? 'Edit Berita' : 'Buat Berita' }} &amp; <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Open Volunteer</span>
                </h1>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">Bagikan informasi kegiatan dan jadwal open volunteer. Simpan sebagai draft, lalu ajukan untuk ditinjau admin.</p>

                @if ($article->status === \App\Enums\NewsStatus::Rejected && $article->rejection_reason)
                    <div class="mt-3 flex items-start gap-2.5 p-3.5 bg-rose-50 border border-rose-200/90 rounded-2xl text-rose-800 max-w-xl">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                        </svg>
                        <p class="text-xs sm:text-sm"><strong>Alasan Penolakan Admin:</strong> {{ $article->rejection_reason }}</p>
                    </div>
                @endif
            </div>
        </section>

        @if ($errors->any())
            <x-alert type="danger">
                <p class="font-semibold">Periksa kembali informasi berita Anda.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ $article->exists ? route('eo.news.update', $article) : route('eo.news.store') }}" x-data="newsForm(@js($article->hasCover() ? $article->cover_image_url : null))">
            @csrf
            @if ($article->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <section aria-labelledby="news-information-title" class="crew-reveal min-w-0 overflow-hidden rounded-3xl border border-slate-200/85 bg-white shadow-sm lg:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white px-5 py-4 sm:px-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-indigo-100 bg-white text-sm font-extrabold text-brand-700 shadow-2xs">1</span>
                            <div>
                                <h2 id="news-information-title" class="text-sm font-bold text-slate-900 sm:text-base">Informasi Berita</h2>
                                <p class="text-[11px] text-slate-500">Gambar sampul, judul, dan informasi lengkap kegiatan</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-400">* wajib diisi</span>
                    </div>

                    <div class="flex flex-col gap-6 p-5 sm:p-6">
                        <div class="border-b border-slate-100 pb-6">
                            <label for="cover_image" class="mb-2.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Gambar sampul <span class="text-rose-500">*</span></label>
                            <div class="rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/40 p-5 transition-colors" :class="{ '!border-brand-400 bg-indigo-50/40': dragging, '!border-rose-400': coverError }" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dropCover($event)">
                                <input type="file" id="cover_image" name="cover_image" x-ref="coverInput" @required(! $article->hasCover()) accept="image/jpeg,image/png,image/webp,image/avif" class="sr-only" @change="selectCover($event.target.files[0])" aria-describedby="cover_image_help cover_image_error">
                                <div x-show="!coverPreview" class="flex flex-col items-center gap-2.5 py-4 text-center">
                                    <svg aria-hidden="true" class="h-11 w-11 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m4 16 4.586-4.586a2 2 0 0 1 2.828 0L16 16m-2-2 1.586-1.586a2 2 0 0 1 2.828 0L20 14M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Zm1-13h.01" /></svg>
                                    <p class="text-sm text-slate-600">Tarik dan letakkan gambar di sini</p>
                                    <button type="button" @click="$refs.coverInput.click()" class="rounded-xl border border-indigo-200 bg-indigo-50/70 px-4 py-2 text-xs sm:text-sm font-bold text-brand-600 hover:bg-indigo-100 transition-all active:scale-95 cursor-pointer">Pilih Gambar</button>
                                    <p class="text-xs text-slate-400">JPG, PNG, WebP, atau AVIF · Maksimal 2 MB</p>
                                </div>
                                <div x-show="coverPreview" x-cloak class="flex flex-col gap-3">
                                    <img :src="coverPreview || ''" alt="Pratinjau sampul berita" class="mx-auto max-h-64 w-full rounded-xl object-contain">
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2">
                                        <span class="min-w-0 flex-1 truncate text-xs font-medium text-slate-600" x-text="coverName"></span>
                                        <div class="flex items-center gap-3">
                                            <button type="button" @click="$refs.coverInput.click()" class="text-xs font-bold text-brand-600 hover:text-brand-700">Ganti</button>
                                            <button type="button" x-show="previewObjectUrl" @click="clearCover()" class="text-xs font-bold text-rose-600 hover:text-rose-700">Batalkan</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <p id="cover_image_help" class="mt-2 text-xs leading-relaxed text-slate-500">Gambar otomatis dikonversi menjadi WebP. {{ $article->hasCover() ? 'Sampul saat ini tetap digunakan jika Anda tidak menggantinya.' : 'Gunakan gambar yang jelas dan sesuai dengan kegiatan.' }}</p>
                            <p id="cover_image_error" x-show="coverError" x-text="coverError" x-cloak role="alert" class="mt-2 text-xs font-semibold text-rose-600"></p>
                            <x-input-error :messages="$errors->get('cover_image')" class="mt-2" />
                        </div>
                        <div>
                            <label for="title" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Judul berita <span class="text-rose-500">*</span></label>
                            <input id="title" name="title" required maxlength="180" value="{{ old('title', $article->title) }}" placeholder="Contoh: Open Volunteer Festival Kota 2027" class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm focus:border-brand-500 focus:ring-brand-500/20">
                            <x-input-error :messages="$errors->get('title')" class="mt-2" />
                        </div>
                        <div>
                            <label for="summary" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Ringkasan <span class="text-rose-500">*</span></label>
                            <textarea id="summary" name="summary" required maxlength="400" rows="3" placeholder="Tuliskan informasi utama yang akan muncul di kartu berita." class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm focus:border-brand-500 focus:ring-brand-500/20">{{ old('summary', $article->summary) }}</textarea>
                            <p class="mt-1.5 text-xs text-slate-400">Maksimal 400 karakter.</p>
                            <x-input-error :messages="$errors->get('summary')" class="mt-2" />
                        </div>
                        <div>
                            <label for="body" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Isi berita <span class="text-rose-500">*</span></label>
                            <textarea id="body" name="body" required maxlength="30000" rows="12" placeholder="Jelaskan kegiatan, persyaratan volunteer, dan cara mendaftar." class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm leading-relaxed focus:border-brand-500 focus:ring-brand-500/20">{{ old('body', $article->body) }}</textarea>
                            <x-input-error :messages="$errors->get('body')" class="mt-2" />
                        </div>
                    </div>
                </section>

                <div class="flex min-w-0 flex-col gap-6 lg:sticky lg:top-24 lg:col-span-5">
                    <section aria-labelledby="news-schedule-title" class="crew-reveal overflow-hidden rounded-3xl border border-slate-200/85 bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white px-5 py-4 sm:px-6">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-indigo-100 bg-white text-sm font-extrabold text-brand-700 shadow-2xs">2</span>
                            <div>
                                <h2 id="news-schedule-title" class="text-sm font-bold text-slate-900 sm:text-base">Jadwal Kegiatan</h2>
                                <p class="text-[11px] text-slate-500">Tentukan hari acara dan pembukaan volunteer</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-5 p-5 sm:p-6">
                            <div>
                                <label for="activity_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Hari Acara <span class="text-rose-500">*</span></label>
                                <input type="date" id="activity_date" name="activity_date" required value="{{ old('activity_date', $article->activity_date?->toDateString()) }}" class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm focus:border-brand-500 focus:ring-brand-500/20">
                                <x-input-error :messages="$errors->get('activity_date')" class="mt-2" />
                            </div>
                            <div>
                                <label for="open_volunteer_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Hari Open Volunteer <span class="text-rose-500">*</span></label>
                                <input type="date" id="open_volunteer_date" name="open_volunteer_date" required value="{{ old('open_volunteer_date', $article->open_volunteer_date?->toDateString()) }}" class="w-full rounded-xl border-slate-200 bg-slate-50/50 text-sm focus:border-brand-500 focus:ring-brand-500/20">
                                <p class="mt-2 text-xs leading-relaxed text-slate-500">Pilih tanggal sebelum atau sama dengan hari acara.</p>
                                <x-input-error :messages="$errors->get('open_volunteer_date')" class="mt-2" />
                            </div>
                            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 text-xs leading-relaxed text-slate-600">
                                <p class="font-bold text-brand-700">Penayangan &amp; pengingat</p>
                                <p class="mt-1.5">Open volunteer dalam 30 hari ke depan mendapat highlight. Berita tetap tampil pada hari Open Volunteer dan berhenti tampil setelahnya. Crew yang tertarik menerima email pengingat H-1.</p>
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="news-next-step-title" class="crew-reveal flex flex-col gap-4 rounded-3xl border border-slate-200/85 bg-white p-5 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50 text-brand-600">
                                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                            </span>
                            <div>
                                <h2 id="news-next-step-title" class="text-sm font-bold text-slate-900">Langkah Selanjutnya</h2>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Setelah draft disimpan, klik Ajukan di daftar Berita. Admin akan meninjau berita sebelum dipublikasikan.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4 lg:grid-cols-1 xl:grid-cols-2">
                            <button type="submit" class="lp-btn-shimmer inline-flex items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm shadow-indigo-500/20 hover:bg-brand-700 hover:-translate-y-0.5 transition-all active:scale-95 cursor-pointer">Simpan Draft</button>
                            <a href="{{ route('eo.news.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-bold text-slate-700 hover:border-indigo-200 hover:bg-slate-50 hover:text-brand-600 transition-all active:scale-95">Batal</a>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
</x-layouts.eo>
