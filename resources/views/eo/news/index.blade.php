<x-layouts.eo title="Berita">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Berita</h1>
                <p class="mt-1 text-sm text-slate-500">Bagikan kabar dan kegiatan organisasi Anda.</p>
            </div>
            <a href="{{ route('eo.news.create') }}" class="rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white hover:bg-brand-700">Tambah Berita</a>
        </div>
        @if (session('success'))
            <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        <p class="text-sm text-slate-500">Simpan draft, lalu ajukan kepada admin. Berita yang disetujui masuk rotasi landing page, maksimal 15 berita per hari.</p>
        <div class="flex flex-col gap-3">
            @forelse($articles as $article)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-slate-500">Open volunteer {{ $article->open_volunteer_date?->translatedFormat('d M Y') }} · Acara {{ $article->activity_date->translatedFormat('d M Y') }}</p>
                        <h2 class="mt-1 font-semibold text-slate-900">{{ $article->title }}</h2>
                        <span class="mt-2 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $article->interested_users_count }} orang tertarik</span>
                    </div>
                    <div class="flex w-full flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-sm font-semibold sm:w-auto sm:gap-4 sm:border-0 sm:pt-0">
                        @if ($article->status === \App\Enums\NewsStatus::Draft)
                            <form method="POST" action="{{ route('eo.news.submit', $article) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-white hover:bg-brand-700">Ajukan</button>
                            </form>
                        @elseif ($article->status === \App\Enums\NewsStatus::PendingReview)
                            <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-800">Menunggu Tinjauan</span>
                        @elseif ($article->status === \App\Enums\NewsStatus::Approved)
                            <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800">Disetujui</span>
                            @unless ($article->isVisibleOn($newsDate))
                                <span class="text-xs font-medium text-slate-500">Selesai</span>
                            @endunless
                        @elseif ($article->status === \App\Enums\NewsStatus::Rejected)
                            <span class="rounded-full bg-red-100 px-3 py-1.5 text-xs font-bold text-red-800">Ditolak</span>
                            <button type="button" x-data @click="$dispatch('open-modal', 'news-rejection-{{ $article->id }}')" class="rounded-lg px-4 py-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900">Lihat detail</button>
                        @elseif ($article->status === \App\Enums\NewsStatus::TakenDown)
                            <span class="rounded-full bg-red-100 px-3 py-1.5 text-xs font-bold text-red-800">Ditakedown admin</span>
                        @endif
                        @if ($article->isEditableByEo())
                            <a href="{{ route('eo.news.edit', $article) }}" class="rounded-lg border border-slate-200 px-4 py-2 text-brand-600 hover:bg-brand-50">Edit</a>
                            <button type="button" x-data @click="$dispatch('open-modal', 'news-delete-{{ $article->id }}')" class="rounded-lg border border-red-200 px-4 py-2 text-red-600 hover:bg-red-50">Hapus</button>
                        @endif
                    </div>
                </article>
                @if ($article->status === \App\Enums\NewsStatus::Rejected)
                    <x-modal :name="'news-rejection-'.$article->id" maxWidth="lg">
                        <div class="flex min-h-0 flex-col gap-4 overflow-y-auto p-6" role="dialog" aria-modal="true" aria-label="Alasan penolakan berita">
                            <h2 class="text-lg font-bold text-slate-900">Alasan Penolakan</h2>
                            <p class="break-words text-sm font-semibold text-slate-600">{{ $article->title }}</p>
                            <p class="whitespace-pre-line break-words rounded-xl bg-red-50 p-4 text-sm leading-relaxed text-red-800">{{ $article->rejection_reason }}</p>
                            <div class="flex items-center justify-end gap-3">
                                <button type="button" @click="$dispatch('close-modal', 'news-rejection-{{ $article->id }}')" class="rounded-xl border px-4 py-2 text-sm font-semibold">Tutup</button>
                                <a href="{{ route('eo.news.edit', $article) }}" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white">Edit Berita</a>
                            </div>
                        </div>
                    </x-modal>
                @endif
                @if ($article->isEditableByEo())
                    <x-modal :name="'news-delete-'.$article->id" maxWidth="md">
                        <form method="POST" action="{{ route('eo.news.destroy', $article) }}" class="flex flex-col gap-5 p-6" role="dialog" aria-modal="true" aria-label="Konfirmasi hapus berita">
                            @csrf
                            @method('DELETE')
                            <h2 class="text-lg font-bold text-slate-900">Hapus berita ini?</h2>
                            <p class="break-words text-sm leading-relaxed text-slate-600">Apakah Anda benar-benar ingin menghapus “{{ $article->title }}” dari daftar berita?</p>
                            <div class="flex justify-end gap-3">
                                <button type="button" @click="$dispatch('close-modal', 'news-delete-{{ $article->id }}')" class="rounded-xl border px-4 py-2 text-sm font-semibold">Tidak</button>
                                <button type="submit" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, Hapus</button>
                            </div>
                        </form>
                    </x-modal>
                @endif
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-slate-500">Belum ada berita. Mulai dengan menambahkan kabar kegiatan Anda.</div>
            @endforelse
        </div>
        {{ $articles->links() }}
    </div>
</x-layouts.eo>
