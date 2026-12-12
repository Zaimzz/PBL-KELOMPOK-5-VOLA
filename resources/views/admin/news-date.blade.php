<x-layouts.admin title="Kelola Berita">
    <div class="mx-auto flex max-w-7xl flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold">Kelola Berita</h1>
            <p class="mt-2 text-sm text-slate-500">Tinjau pengajuan EO, kelola penayangan, dan pantau pilihan berita harian.</p>
        </div>
        @if (session('success'))
            <p role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="text-red-600">{{ $errors->first() }}</p>
        @endif
        <div class="flex flex-col gap-4 rounded-2xl border bg-white p-6">
            <h2 class="font-bold">Simulasi Tanggal Berita</h2>
            <p class="text-sm leading-relaxed text-slate-500">Fitur sementara untuk menguji rotasi, highlight, dan masa tampil berita. Mengubah tanggal di sini tidak mengirim email otomatis. Gunakan uji pengingat di bawah untuk mencoba email H-1.</p>
            <p class="font-semibold">Tanggal aktif {{ $newsDate->locale('id')->translatedFormat('d F Y') }} <span class="text-sm font-normal text-slate-500">({{ $simulatedDate ? 'simulasi' : 'tanggal sebenarnya' }})</span></p>
            <p class="text-sm text-slate-500">Tanggal sebenarnya {{ today()->locale('id')->translatedFormat('d F Y') }} ({{ config('app.timezone') }}). Pengiriman rutin mengikuti tanggal ini.</p>
            <form method="POST" action="{{ route('admin.news-date.update') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                <div>
                    <label for="simulated_date" class="mb-2 block text-sm font-medium">Pilih tanggal simulasi</label>
                    <input type="date" name="simulated_date" id="simulated_date" required value="{{ $newsDate->toDateString() }}" class="rounded-xl border-slate-300">
                </div>
                <button type="submit" class="rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white">Terapkan Tanggal</button>
            </form>
            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('admin.news-date.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="simulated_date" value="{{ $newsDate->addDay()->toDateString() }}">
                    <button type="submit" class="rounded-xl border px-4 py-2 text-sm font-semibold">Hari Berikutnya →</button>
                </form>
                <form method="POST" action="{{ route('admin.news-date.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="simulated_date" value="">
                    <button type="submit" class="rounded-xl border px-4 py-2 text-sm font-semibold">Gunakan Tanggal Sebenarnya</button>
                </form>
                <a href="{{ route('home') }}#berita" target="_blank" rel="noopener" class="px-4 py-2 text-sm font-semibold text-brand-600">Lihat Landing Page ↗</a>
            </div>
            <p class="text-xs leading-relaxed text-slate-500">Pilihan disimpan per tanggal. Kembali ke tanggal yang sudah pernah diuji akan menampilkan pilihan yang sama. Berita baru mendapat giliran pada pilihan hari berikutnya jika kuota hari ini sudah penuh.</p>
            <div class="flex flex-col gap-3 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold">Uji Email Pengingat H-1</h3>
                <p class="text-sm leading-relaxed text-slate-500">Untuk tanggal aktif ini, uji pengingat berlaku bagi berita dengan Open Volunteer {{ $newsDate->addDay()->locale('id')->translatedFormat('d F Y') }}. Isi email Crew terverifikasi yang sudah menandai berita tersebut tertarik. Email uji coba tidak membatalkan pengingat pada tanggal sebenarnya.</p>
                <form method="POST" action="{{ route('admin.news.reminders.test') }}" class="flex flex-wrap items-end gap-3" x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <div class="w-full sm:max-w-sm">
                        <label for="reminder_email" class="mb-2 block text-sm font-medium">Email Crew penerima</label>
                        <input type="email" name="email" id="reminder_email" required maxlength="254" value="{{ old('email') }}" placeholder="crew@example.com" class="w-full rounded-xl border-slate-300">
                    </div>
                    <button type="submit" :disabled="sending" class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-700 hover:bg-brand-100 disabled:cursor-wait disabled:opacity-60" x-text="sending ? 'Mengirim…' : 'Kirim Uji Pengingat H-1'">Kirim Uji Pengingat H-1</button>
                </form>
                <p class="text-xs leading-relaxed text-slate-500">Email bertanda [Uji Coba] dikirim langsung ke alamat tersebut. Pengingat rutin hanya dikirim sekali dan memerlukan scheduler aktif.</p>
            </div>
        </div>
        <div id="news-daily" class="scroll-mt-24">
            <h2 class="text-lg font-bold">{{ $articles->total() }} berita pilihan hari ini</h2>
            <p class="mt-1 text-sm text-slate-500">Urutan di bawah mengikuti urutan carousel.</p>
        </div>
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm" aria-label="Berita pilihan hari ini">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th scope="col" class="p-4">Urutan / ID</th>
                        <th scope="col" class="p-4">Berita</th>
                        <th scope="col" class="p-4">Hari Acara</th>
                        <th scope="col" class="p-4">Open Volunteer</th>
                        <th scope="col" class="p-4">Highlight</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $article)
                        <tr class="border-t">
                            <td class="p-4">{{ $articles->firstItem() + $loop->index }} / #{{ $article->id }}</td>
                            <td class="p-4"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><a class="font-medium text-brand-600 hover:underline" href="{{ route('home', ['berita' => $article->id]) }}#berita" target="_blank" rel="noopener">{{ $article->title }}</a></div></td>
                            <td class="whitespace-nowrap p-4">{{ $article->activity_date->format('d M Y') }}</td>
                            <td class="whitespace-nowrap p-4">{{ $article->open_volunteer_date?->format('d M Y') }}</td>
                            <td class="p-4">{{ $article->isHighlighted($newsDate) ? $article->openVolunteerLabel($newsDate) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8 text-center text-slate-500">Belum ada berita pilihan untuk hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$articles" wrapper-class="rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-sm" />
        <section aria-labelledby="news-review-title" class="flex flex-col gap-4">
            <div>
                <h2 id="news-review-title" class="scroll-mt-24 text-lg font-bold">Antrean Tinjauan</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $pendingArticles->total() }} berita menunggu keputusan. Periksa isi, gambar, dan jadwal sebelum menyetujui.</p>
            </div>
            <div class="overflow-x-auto rounded-2xl border bg-white">
                <table class="w-full text-left text-sm" aria-label="Antrean Tinjauan">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <x-sortable-table-heading label="Urutan / ID" column="id" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                            <x-sortable-table-heading label="Berita" column="title" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                            <x-sortable-table-heading label="Nama EO" column="eo" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                            <x-sortable-table-heading label="Email EO" column="email" table="review" :current-sort="$reviewSort" :current-direction="$reviewDirection" anchor="news-review-title" />
                            <th scope="col" class="p-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingArticles as $article)
                            <tr class="border-t">
                                <td class="p-4">{{ $pendingArticles->firstItem() + $loop->index }} / #{{ $article->id }}</td>
                                <td class="p-4"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><p class="font-medium">{{ $article->title }}</p></div></td>
                                <td class="p-4">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }}</td>
                                <td class="p-4">{{ $article->author->email }}</td>
                                <td class="p-4"><button type="button" x-data @click="$dispatch('open-modal', 'news-review-{{ $article->id }}')" class="rounded-lg bg-brand-50 px-3 py-2 font-semibold text-brand-700 hover:bg-brand-100">Detail</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-8 text-center text-slate-500">Belum ada berita yang menunggu tinjauan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$pendingArticles" wrapper-class="rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-sm" />
        </section>
        <section aria-labelledby="news-published-title" class="flex flex-col gap-4">
            <div>
                <h2 id="news-published-title" class="scroll-mt-24 text-lg font-bold">Daftar Berita</h2>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">Berita yang telah disetujui. Status Tayang mencakup hari Open Volunteer; setelah hari tersebut berita berstatus Selesai. Berita yang ditakedown berhenti tampil langsung.</p>
            </div>
            <div class="overflow-x-auto rounded-2xl border bg-white">
                <table class="w-full text-left text-sm" aria-label="Daftar Berita">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <x-sortable-table-heading label="ID" column="id" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                            <x-sortable-table-heading label="Berita / EO" column="title" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                            <x-sortable-table-heading label="Hari Acara" column="activity_date" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                            <x-sortable-table-heading label="Open Volunteer" column="open_volunteer_date" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                            <x-sortable-table-heading label="Status" column="status" table="published" :current-sort="$publishedSort" :current-direction="$publishedDirection" anchor="news-published-title" />
                            <th scope="col" class="p-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($publishedArticles as $article)
                            <tr class="border-t">
                                <td class="p-4">#{{ $article->id }}</td>
                                <td class="p-4"><div class="flex min-w-[220px] items-center gap-3"><x-news-thumbnail :article="$article" /><div><p class="font-medium">{{ $article->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }}</p></div></div></td>
                                <td class="whitespace-nowrap p-4">{{ $article->activity_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap p-4">{{ $article->open_volunteer_date?->format('d M Y') }}</td>
                                <td class="p-4">
                                    @if ($article->status === \App\Enums\NewsStatus::TakenDown)
                                        <span class="inline-flex whitespace-nowrap rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-800">Ditakedown</span>
                                    @elseif ($article->isVisibleOn($newsDate))
                                        <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Tayang</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Selesai</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @if ($article->status === \App\Enums\NewsStatus::Approved)
                                        <button type="button" x-data @click="$dispatch('open-modal', 'news-takedown-{{ $article->id }}')" class="rounded-lg border border-red-200 px-3 py-2 font-semibold text-red-700 hover:bg-red-50">Takedown</button>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-8 text-center text-slate-500">Belum ada berita yang disetujui.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-pagination :paginator="$publishedArticles" wrapper-class="rounded-2xl border border-slate-200/80 bg-white px-5 py-3.5 shadow-sm" />
        </section>
        @foreach ($reviewArticles as $article)
            @php($reopenRejection = $errors->has('rejection_reason') && (int) old('news_id') === $article->id)
            <div x-data="{ step: @js($reopenRejection ? 'reject' : 'detail') }">
                <x-modal :name="'news-review-'.$article->id" :show="$reopenRejection || $selectedNewsId === $article->id" maxWidth="3xl">
                    <template x-if="step === 'detail'">
                        <div class="flex min-h-0 flex-col" role="dialog" aria-modal="true" aria-label="Tinjau berita {{ $article->title }}">
                            <div class="flex shrink-0 items-center justify-between gap-3 border-b px-6 py-3">
                                <h3 class="font-semibold text-slate-700">Tinjau Berita</h3>
                                <button type="button" @click="$dispatch('close-modal', 'news-review-{{ $article->id }}')" class="rounded-lg px-3 py-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup detail berita">&times;</button>
                            </div>
                            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto overscroll-contain p-6 sm:p-8">
                                <h2 class="break-words text-2xl font-bold leading-tight text-slate-900">{{ $article->title }}</h2>
                                <p class="break-words text-sm text-slate-500">{{ $article->author->organizerProfile?->organization_name ?: $article->author->name }} &middot; {{ $article->author->email }}</p>
                                <x-news-content :article="$article" :date="$newsDate" :preview="true" />
                            </div>
                            <div class="flex shrink-0 justify-end gap-3 border-t p-5">
                                <button type="button" @click="step = 'reject'" class="rounded-xl border border-emerald-600 px-5 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Tolak</button>
                                <form method="POST" action="{{ route('admin.news.approve', $article) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Setujui</button>
                                </form>
                            </div>
                        </div>
                    </template>
                    <template x-if="step === 'reject'">
                        <form method="POST" action="{{ route('admin.news.reject', $article) }}" class="flex min-h-0 flex-col gap-5 overflow-y-auto p-6" role="dialog" aria-modal="true" aria-label="Tolak berita" x-init="$nextTick(() => $el.querySelector('textarea').focus())">
                            @csrf
                            <input type="hidden" name="news_id" value="{{ $article->id }}">
                            <h3 class="text-xl font-bold text-slate-900">Alasan Penolakan</h3>
                            <p class="break-words text-sm text-slate-500">Jelaskan perbaikan yang diperlukan untuk berita “{{ $article->title }}”.</p>
                            <div>
                                <label for="rejection-reason-{{ $article->id }}" class="mb-2 block text-sm font-semibold">Alasan Penolakan <span class="text-red-600">*</span></label>
                                <textarea id="rejection-reason-{{ $article->id }}" name="rejection_reason" required maxlength="3000" rows="5" class="w-full rounded-xl border-slate-300">{{ (int) old('news_id') === $article->id ? old('rejection_reason') : '' }}</textarea>
                                @if ($reopenRejection)
                                    <p role="alert" class="mt-2 text-sm text-red-600">{{ $errors->first('rejection_reason') }}</p>
                                @endif
                            </div>
                            <div class="flex justify-end gap-3">
                                <button type="button" @click="step = 'detail'" class="rounded-xl border px-4 py-2.5 text-sm font-semibold text-slate-700">Kembali</button>
                                <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Kirim Penolakan</button>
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
                        <h3 class="text-lg font-bold text-slate-900">Takedown berita ini?</h3>
                        <p class="break-words text-sm leading-relaxed text-slate-600">“{{ $article->title }}” akan dikeluarkan dari rotasi penayangan. EO akan menerima pemberitahuan melalui email.</p>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="$dispatch('close-modal', 'news-takedown-{{ $article->id }}')" class="rounded-xl border px-4 py-2.5 text-sm font-semibold">Batal</button>
                            <button type="submit" class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Ya, Takedown</button>
                        </div>
                    </form>
                </x-modal>
            @endif
        @endforeach
    </div>
</x-layouts.admin>
