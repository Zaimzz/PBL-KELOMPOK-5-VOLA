<x-layouts.crew title="Berita Tertarik">
    <div class="mx-auto flex max-w-6xl flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-indigo-600">Koleksimu</p>
                <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Berita yang Kamu Tertarik</h1>
                <p class="mt-2 text-sm text-slate-500">Lanjutkan membaca dan pantau jadwal open volunteer yang masih aktif.</p>
            </div>
            <a href="{{ route('home') }}#berita" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Jelajahi Berita</a>
        </header>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($articles as $article)
                <article class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                    <a href="{{ route('home', ['berita' => $article->id]) }}#berita" class="group flex h-full flex-col">
                        <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" loading="lazy" class="aspect-[16/9] w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'">
                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">{{ $article->interested_users_count }} orang tertarik</span>
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-900">{{ $article->openVolunteerLabel($newsDate) }}</span>
                            </div>
                            <h2 class="text-lg font-bold leading-snug text-slate-900 group-hover:text-indigo-700">{{ $article->title }}</h2>
                            <p class="line-clamp-3 text-sm leading-relaxed text-slate-600">{{ $article->summary }}</p>
                            <div class="mt-auto border-t border-slate-100 pt-3 text-xs text-slate-500">
                                Open volunteer {{ $article->open_volunteer_date?->translatedFormat('d M Y') }} ? Acara {{ $article->activity_date->translatedFormat('d M Y') }}
                            </div>
                        </div>
                    </a>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-indigo-200 bg-white p-10 text-center">
                    <p class="font-semibold text-slate-800">Belum ada berita aktif yang kamu tandai.</p>
                    <p class="mt-2 text-sm text-slate-500">Berita yang sudah melewati hari open volunteer tidak lagi muncul di sini.</p>
                    <a href="{{ route('home') }}#berita" class="mt-5 inline-flex rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Cari Berita & Kegiatan</a>
                </div>
            @endforelse
        </div>

        {{ $articles->links() }}
    </div>
</x-layouts.crew>
