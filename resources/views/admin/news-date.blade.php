<x-layouts.admin title="Kelola Berita">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 w-full max-w-full min-w-0">

        {{-- Hero & Ringkasan Kelola Berita --}}
        <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-5 sm:p-7 shadow-sm">
            <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

            <div class="relative z-10 space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-500"></span>
                            </span>
                            <span>Kurasi &amp; Publikasi</span>
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                            Kelola
                            <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                                Berita
                            </span>
                        </h1>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                            Tinjau pengajuan EO, kelola penayangan, dan pantau pilihan berita harian.
                        </p>
                    </div>

                    <a href="{{ route('home') }}#berita" target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-2 self-start lg:self-center px-4 py-2.5 text-xs sm:text-sm font-bold text-[#4F46E5] bg-white hover:bg-indigo-50 border border-indigo-200/90 rounded-2xl shadow-2xs transition-colors shrink-0">
                        <span>Lihat Landing Page</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                </div>

                {{-- Strip Ringkasan Berita --}}
                <div id="admin-metrics-container" class="pt-4 border-t border-indigo-100/80 grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 sm:gap-2.5 w-full">
                    <a href="#news-daily" class="crew-card-interactive flex items-center justify-between gap-2.5 rounded-2xl bg-white/95 border border-slate-200/85 hover:border-indigo-200 px-3.5 py-2 shadow-2xs min-w-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-indigo-50 text-[#4F46E5] border border-indigo-100 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2"/>
                                </svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Pilihan Hari Ini</p>
                                <p class="text-sm font-extrabold text-slate-900 tabular-nums mt-0.5">{{ number_format($articles->total(), 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </a>

                    <a href="#news-review-title" class="crew-card-interactive flex items-center justify-between gap-2.5 rounded-2xl bg-white/95 border border-slate-200/85 hover:border-amber-200 px-3.5 py-2 shadow-2xs min-w-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Menunggu Tinjauan</p>
                                <p class="text-sm font-extrabold text-amber-700 tabular-nums mt-0.5">{{ number_format($pendingArticles->total(), 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </a>

                    <a href="#news-published-title" class="crew-card-interactive col-span-2 sm:col-span-1 flex items-center justify-between gap-2.5 rounded-2xl bg-white/95 border border-slate-200/85 hover:border-emerald-200 px-3.5 py-2 shadow-2xs min-w-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Berita Disetujui</p>
                                <p class="text-sm font-extrabold text-emerald-700 tabular-nums mt-0.5">{{ number_format($publishedArticles->total(), 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="flex items-center gap-2.5 rounded-2xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-sm font-medium text-emerald-800 shadow-2xs">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="flex items-center gap-2.5 rounded-2xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-sm font-medium text-rose-700 shadow-2xs">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div id="admin-content-container" class="flex flex-col gap-6">
        {{-- Simulasi Tanggal & Uji Pengingat --}}
        <div class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white border-b border-indigo-100/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Simulasi Tanggal Berita</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Uji rotasi, highlight, masa tampil berita, dan pengiriman email pengingat H-1.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-xs font-bold border {{ $simulatedDate ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $simulatedDate ? 'bg-amber-600' : 'bg-emerald-600' }}"></span>
                    <span>Tanggal aktif {{ $newsDate->locale('id')->translatedFormat('d F Y') }} ({{ $simulatedDate ? 'simulasi' : 'tanggal sebenarnya' }})</span>
                </span>
            </div>

            <div class="p-5 sm:p-6 flex flex-col gap-4">
                <p class="text-xs sm:text-sm leading-relaxed text-slate-500">
                    <strong class="text-slate-900">Menerapkan tanggal akan langsung mengirim email H-1</strong> kepada semua Crew aktif dan terverifikasi yang menandai berita tersebut sebagai Tertarik. Setiap Crew hanya menerima satu pengingat rutin per berita.
                </p>
                <p class="text-xs sm:text-sm text-slate-600">
                    Dengan tanggal aktif saat ini, pengingat berlaku untuk Open Volunteer <strong class="text-slate-900">{{ $newsDate->addDay()->locale('id')->translatedFormat('d F Y') }}</strong>. Pilih Gunakan Tanggal Sebenarnya untuk kembali ke {{ today()->locale('id')->translatedFormat('d F Y') }} ({{ config('app.timezone') }}).
                </p>

                <form method="POST" action="{{ route('admin.news-date.update') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="simulated_date" class="mb-1.5 block text-xs font-bold text-slate-700">Pilih tanggal simulasi</label>
                        <input type="date" name="simulated_date" id="simulated_date" required value="{{ $newsDate->toDateString() }}"
                               class="rounded-2xl border border-slate-200 bg-slate-50/90 px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:bg-white focus:border-[#4F46E5] focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                    </div>
                    <button type="submit" class="rounded-2xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors">Terapkan Tanggal</button>
                </form>

                <div class="flex flex-wrap gap-2.5">
                    <form method="POST" action="{{ route('admin.news-date.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="simulated_date" value="{{ $newsDate->addDay()->toDateString() }}">
                        <button type="submit" class="rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 px-4 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:text-[#4F46E5] transition-colors">Hari Berikutnya →</button>
                    </form>
                    <form method="POST" action="{{ route('admin.news-date.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="simulated_date" value="">
                        <button type="submit" class="rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 px-4 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:text-[#4F46E5] transition-colors">Gunakan Tanggal Sebenarnya</button>
                    </form>
                </div>

                <p class="text-xs leading-relaxed text-slate-500">Pilihan disimpan per tanggal. Kembali ke tanggal yang sudah pernah diuji akan menampilkan pilihan yang sama. Berita baru mendapat giliran pada pilihan hari berikutnya jika kuota hari ini sudah penuh.</p>

                <div class="flex flex-col gap-3 border-t border-slate-100 pt-4">
                    <h3 class="text-sm font-extrabold text-slate-900">Uji Email Pengingat H-1</h3>
                    <p class="text-xs sm:text-sm leading-relaxed text-slate-500">Untuk mengulang demo, masukkan email Crew yang sudah menandai berita dengan Open Volunteer {{ $newsDate->addDay()->locale('id')->translatedFormat('d F Y') }} sebagai Tertarik. Email uji tetap bisa dikirim meski Crew sudah menerima pengingat rutin.</p>
                    <form method="POST" action="{{ route('admin.news.reminders.test') }}" class="flex flex-wrap items-end gap-3" x-data="{ sending: false }" @submit="sending = true">
                        @csrf
                        <div class="w-full sm:max-w-sm">
                            <label for="reminder_email" class="mb-1.5 block text-xs font-bold text-slate-700">Email Crew penerima</label>
                            <input type="email" name="email" id="reminder_email" required maxlength="254" value="{{ old('email') }}" placeholder="crew@example.com"
                                   class="w-full rounded-2xl border border-slate-200 bg-slate-50/90 px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-[#4F46E5] focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>
                        <button type="submit" :disabled="sending"
                                class="rounded-2xl border border-indigo-200 bg-indigo-50/90 hover:bg-indigo-100 px-4 py-2.5 text-xs sm:text-sm font-bold text-[#4F46E5] transition-colors disabled:cursor-wait disabled:opacity-60"
                                x-text="sending ? 'Mengirim…' : 'Kirim Uji Pengingat H-1'">Kirim Uji Pengingat H-1</button>
                    </form>
                    <p class="text-xs leading-relaxed text-slate-500">Email bertanda [Uji Coba] hanya dikirim ke alamat di atas. Vola memeriksa pengingat rutin yang belum terkirim setiap jam sesuai tanggal aktif.</p>
                </div>
            </div>
        </div>

        {{-- Tabel 1: Berita Pilihan Hari Ini --}}
        <div class="space-y-3">
            <div id="news-daily" class="scroll-mt-24 flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $articles->total() }} berita pilihan hari ini</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-slate-500">Urutan di bawah mengikuti urutan carousel.</p>
                </div>
            </div>

            <section class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-sm border-collapse" aria-label="Berita pilihan hari ini">
                        <thead>
                            <tr class="bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-white border-b border-indigo-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th scope="col" class="py-4 px-5 sm:px-6 whitespace-nowrap">Urutan / ID</th>
                                <th scope="col" class="py-4 px-5 whitespace-nowrap">Berita</th>
                                <th scope="col" class="py-4 px-5 whitespace-nowrap">Hari Acara</th>
                                <th scope="col" class="py-4 px-5 whitespace-nowrap">Open Volunteer</th>
                                <th scope="col" class="py-4 px-5 sm:px-6 whitespace-nowrap">Highlight</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($articles as $article)
                                <tr class="hover:bg-indigo-50/25 transition-colors">
                                    <td class="py-4 px-5 sm:px-6 font-semibold text-slate-700 whitespace-nowrap">{{ $articles->firstItem() + $loop->index }} / #{{ $article->id }}</td>
                                    <td class="py-4 px-5"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><a class="font-bold text-[#4F46E5] hover:underline" href="{{ route('home', ['berita' => $article->id]) }}#berita" target="_blank" rel="noopener">{{ $article->title }}</a></div></td>
                                    <td class="whitespace-nowrap py-4 px-5 text-slate-600">{{ $article->activity_date->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap py-4 px-5 text-slate-600">{{ $article->open_volunteer_date?->format('d M Y') }}</td>
                                    <td class="py-4 px-5 sm:px-6 text-slate-700 font-medium">{{ $article->isHighlighted($newsDate) ? $article->openVolunteerLabel($newsDate) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-10 px-6 text-center text-slate-500">Belum ada berita pilihan untuk hari ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($articles->total() > 0)
                    <div class="p-4 sm:px-6 border-t border-slate-100 bg-white">
                        <x-pagination :paginator="$articles" />
                    </div>
                @endif
            </section>
        </div>

        {{-- Tabel 2: Antrean Tinjauan --}}
        <section aria-labelledby="news-review-title" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
                <div>
                    <h2 id="news-review-title" class="scroll-mt-24 text-base sm:text-lg font-extrabold text-slate-900">Antrean Tinjauan</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-slate-500">{{ $pendingArticles->total() }} berita menunggu keputusan. Periksa isi, gambar, dan jadwal sebelum menyetujui.</p>
                </div>
            </div>

            <div class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-sm border-collapse" aria-label="Antrean Tinjauan">
                        <thead>
                            <tr class="bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-white border-b border-indigo-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 sm:px-6 font-bold" label="Urutan / ID" column="id" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Berita" column="title" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Nama EO" column="eo" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Email EO" column="email" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                                <th scope="col" class="py-4 px-5 sm:px-6 whitespace-nowrap text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($pendingArticles as $article)
                                <tr class="hover:bg-indigo-50/25 transition-colors">
                                    <td class="py-4 px-5 sm:px-6 font-semibold text-slate-700 whitespace-nowrap">{{ $pendingArticles->firstItem() + $loop->index }} / #{{ $article->id }}</td>
                                    <td class="py-4 px-5"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><p class="font-bold text-slate-900">{{ $article->title }}</p></div></td>
                                    <td class="py-4 px-5 text-slate-700 font-medium">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }}</td>
                                    <td class="py-4 px-5 text-slate-500">{{ $article->author->email }}</td>
                                    <td class="py-4 px-5 sm:px-6 text-center whitespace-nowrap">
                                        <button type="button" x-data @click="$dispatch('open-modal', 'news-review-{{ $article->id }}')"
                                                class="inline-flex items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-indigo-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:text-[#4F46E5] shadow-2xs transition-colors">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-10 px-6 text-center text-slate-500">Belum ada berita yang menunggu tinjauan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pendingArticles->total() > 0)
                    <div class="p-4 sm:px-6 border-t border-slate-100 bg-white">
                        <x-pagination :paginator="$pendingArticles" />
                    </div>
                @endif
            </div>
        </section>

        {{-- Tabel 3: Daftar Berita --}}
        <section aria-labelledby="news-published-title" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
                <div>
                    <h2 id="news-published-title" class="scroll-mt-24 text-base sm:text-lg font-extrabold text-slate-900">Daftar Berita</h2>
                    <p class="mt-0.5 text-xs sm:text-sm leading-relaxed text-slate-500">Berita yang telah disetujui. Status Tayang mencakup hari Open Volunteer; setelah hari tersebut berita berstatus Selesai. Berita yang ditakedown berhenti tampil langsung.</p>
                </div>
            </div>

            <div class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-sm border-collapse" aria-label="Daftar Berita">
                        <thead>
                            <tr class="bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-white border-b border-indigo-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 sm:px-6 font-bold" label="ID" column="id" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Berita / EO" column="title" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Hari Acara" column="activity_date" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Open Volunteer" column="open_volunteer_date" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                                <x-sortable-table-heading class="border-r-0 py-4 px-5 font-bold" label="Status" column="status" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                                <th scope="col" class="py-4 px-5 sm:px-6 whitespace-nowrap text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($publishedArticles as $article)
                                <tr class="hover:bg-indigo-50/25 transition-colors">
                                    <td class="py-4 px-5 sm:px-6 font-semibold text-slate-700 whitespace-nowrap">#{{ $article->id }}</td>
                                    <td class="py-4 px-5"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><div><p class="font-bold text-slate-900">{{ $article->title }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }}</p></div></div></td>
                                    <td class="whitespace-nowrap py-4 px-5 text-slate-600">{{ $article->activity_date->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap py-4 px-5 text-slate-600">{{ $article->open_volunteer_date?->format('d M Y') }}</td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        @if ($article->status === \App\Enums\NewsStatus::TakenDown)
                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-rose-50 border border-rose-200/80 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 shrink-0"></span>
                                                <span>Ditakedown</span>
                                            </span>
                                        @elseif ($article->isVisibleOn($newsDate))
                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-emerald-50 border border-emerald-200/80 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 shrink-0"></span>
                                                <span>Tayang</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                <span>Selesai</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 sm:px-6 text-center whitespace-nowrap">
                                        @if ($article->status === \App\Enums\NewsStatus::Approved)
                                            <button type="button" x-data @click="$dispatch('open-modal', 'news-takedown-{{ $article->id }}')"
                                                    class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50/80 hover:bg-rose-100 px-3 py-1.5 text-xs font-bold text-rose-700 transition-colors">
                                                Takedown
                                            </button>
                                        @else
                                            <span class="text-slate-400">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 px-6 text-center text-slate-500">Belum ada berita yang disetujui.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($publishedArticles->total() > 0)
                    <div class="p-4 sm:px-6 border-t border-slate-100 bg-white">
                        <x-pagination :paginator="$publishedArticles" />
                    </div>
                @endif
            </div>
        </section>
        </div>

        @foreach ($reviewArticles as $article)
            @php($reopenRejection = $errors->has('rejection_reason') && (int) old('news_id') === $article->id)
            <div x-data="{ step: @js($reopenRejection ? 'reject' : 'detail') }">
                <x-modal :name="'news-review-'.$article->id" :show="$reopenRejection || $selectedNewsId === $article->id" maxWidth="3xl">
                    <template x-if="step === 'detail'">
                        <div class="flex min-h-0 flex-col" role="dialog" aria-modal="true" aria-label="Tinjau berita {{ $article->title }}">
                            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white px-6 py-4">
                                <h3 class="text-sm font-extrabold text-slate-900">Tinjau Berita</h3>
                            </div>
                            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto overscroll-contain p-6 sm:p-8">
                                <h2 class="break-words text-2xl font-extrabold leading-tight text-slate-900">{{ $article->title }}</h2>
                                <p class="break-words text-sm text-slate-500">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }} &middot; {{ $article->author->email }}</p>
                                <x-news-content :article="$article" :date="$newsDate" :preview="true" />
                            </div>
                            <div class="flex flex-wrap shrink-0 justify-end gap-2.5 border-t border-slate-100 bg-slate-50/75 px-6 py-4">
                                <button type="button" @click="$dispatch('close-modal', 'news-review-{{ $article->id }}')"
                                        class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2.5 text-xs sm:text-sm font-bold text-slate-700 transition-colors"
                                        aria-label="Tutup detail berita">
                                    Tutup
                                </button>
                                <button type="button" @click="step = 'reject'"
                                        class="rounded-xl border border-rose-200 bg-rose-50/80 hover:bg-rose-100 px-5 py-2.5 text-xs sm:text-sm font-bold text-rose-700 transition-colors">
                                    Tolak
                                </button>
                                <form method="POST" action="{{ route('admin.news.approve', $article) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors">Setujui</button>
                                </form>
                            </div>
                        </div>
                    </template>
                    <template x-if="step === 'reject'">
                        <form method="POST" action="{{ route('admin.news.reject', $article) }}" class="flex min-h-0 flex-col gap-5 overflow-y-auto p-6" role="dialog" aria-modal="true" aria-label="Tolak berita" x-init="$nextTick(() => $el.querySelector('textarea').focus())">
                            @csrf
                            <input type="hidden" name="news_id" value="{{ $article->id }}">
                            <div>
                                <h3 class="text-xl font-extrabold text-slate-900">Alasan Penolakan</h3>
                                <p class="mt-1 break-words text-sm text-slate-500">Jelaskan perbaikan yang diperlukan untuk berita “{{ $article->title }}”.</p>
                            </div>
                            <div>
                                <label for="rejection-reason-{{ $article->id }}" class="mb-2 block text-xs sm:text-sm font-bold text-slate-800">Alasan Penolakan <span class="text-rose-600">*</span></label>
                                <textarea id="rejection-reason-{{ $article->id }}" name="rejection_reason" required maxlength="3000" rows="5"
                                          class="w-full rounded-2xl border border-slate-200 bg-slate-50/90 p-3 text-sm text-slate-800 focus:bg-white focus:border-[#4F46E5] focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">{{ (int) old('news_id') === $article->id ? old('rejection_reason') : '' }}</textarea>
                                @if ($reopenRejection)
                                    <p role="alert" class="mt-2 text-sm text-rose-600 font-medium">{{ $errors->first('rejection_reason') }}</p>
                                @endif
                            </div>
                            <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                                <button type="button" @click="step = 'detail'" class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2.5 text-xs sm:text-sm font-bold text-slate-700 transition-colors">Kembali</button>
                                <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors">Kirim Penolakan</button>
                            </div>
                        </form>
                    </template>
                </x-modal>
            </div>
        @endforeach
        @foreach ($publishedArticles as $article)
            @if ($article->status === \App\Enums\NewsStatus::Approved)
                <x-modal :name="'news-takedown-'.$article->id" maxWidth="lg">
                    <form method="POST" action="{{ route('admin.news.takedown', $article) }}" class="flex flex-col gap-5 p-6" role="dialog" aria-modal="true" aria-label="Konfirmasi takedown berita">
                        @csrf
                        <div>
                            <h3 class="text-lg font-extrabold text-slate-900">Takedown berita ini?</h3>
                            <p class="mt-1.5 break-words text-sm leading-relaxed text-slate-600">“{{ $article->title }}” akan dikeluarkan dari rotasi penayangan. EO akan menerima pemberitahuan melalui email.</p>
                        </div>
                        <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                            <button type="button" @click="$dispatch('close-modal', 'news-takedown-{{ $article->id }}')" class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2.5 text-xs sm:text-sm font-bold text-slate-700 transition-colors">Batal</button>
                            <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-xs transition-colors">Ya, Takedown</button>
                        </div>
                    </form>
                </x-modal>
            @endif
        @endforeach
    </div>
</x-layouts.admin>
