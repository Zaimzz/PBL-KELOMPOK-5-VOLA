@props(['articles', 'date', 'popupArticle' => null, 'user' => null, 'interestedIds' => collect()])

@php
    $modalArticles = $articles->concat($popupArticle && ! $articles->contains('id', $popupArticle->id) ? collect([$popupArticle]) : collect())->unique('id')->values();
@endphp

<section id="berita" class="scroll-mt-20 border-y border-amber-200/60 bg-[#FFFBEB] py-16 sm:py-20 lg:py-24" x-data="newsCarousel({{ max(1, (int) ceil($articles->count() / 3)) }}, @js($modalArticles->modelKeys()))" @modal-closed.window="closed($event.detail)">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Kabar dari penyelenggara</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Berita & Kegiatan</h2>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">Temukan kabar terbaru dan jadwal open volunteer dari Event Organizer di VOLA.</p>
            </div>
            @if ($articles->isNotEmpty())
                <button type="button" @click="togglePause()" class="min-w-[110px] rounded-full border border-amber-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-amber-50" x-text="manualPaused ? 'Lanjutkan' : 'Jeda'" :aria-pressed="manualPaused" :aria-label="manualPaused ? 'Lanjutkan carousel' : 'Jeda carousel'">Jeda</button>
            @endif
        </div>
        @if ($articles->isNotEmpty())
            <div class="mt-8 grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-2 sm:gap-4" role="region" aria-roledescription="carousel" aria-label="Berita pilihan hari ini">
                <button type="button" @click="previous()" @disabled($articles->count() <= 3) class="flex h-9 w-9 items-center justify-center rounded-full border border-amber-200 bg-white text-xl text-slate-700 shadow-sm hover:bg-amber-50 disabled:opacity-40 sm:h-11 sm:w-11" aria-label="Berita sebelumnya">&larr;</button>
                <div class="grid min-w-0">
                    @foreach ($articles->chunk(3) as $page)
                        <div x-show="page === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif x-transition.opacity.duration.300ms class="col-start-1 row-start-1 grid grid-cols-1 gap-5 self-start md:grid-cols-3" :aria-hidden="page !== {{ $loop->index }}">
                            @foreach ($page as $article)
                                <article data-news-id="{{ $article->id }}" @class(['news-card-highlight' => $article->isHighlighted($date), 'relative isolate flex min-w-0 flex-col rounded-2xl border-2 bg-white shadow-sm', 'border-slate-200' => ! $article->isHighlighted($date), 'border-amber-400' => $article->isHighlighted($date)])>
                                    <button type="button" @click="open({{ $article->id }})" class="relative z-[1] group flex h-full w-full flex-col overflow-hidden rounded-2xl text-left focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-400" aria-label="Baca {{ $article->title }}">
                                        <div class="relative aspect-[16/10] w-full overflow-hidden bg-slate-100">
                                            <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'">
                                            @if ($article->isHighlighted($date))
                                                <span class="absolute left-3 top-3 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $article->openVolunteerLabel($date) }}</span>
                                            @endif
                                        </div>
                                        <div class="flex flex-1 flex-col gap-3 p-5">
                                            <p class="text-xs font-semibold text-slate-500">{{ $article->author->name }}</p>
                                            <h3 class="break-words text-lg font-bold leading-snug text-slate-900 group-hover:text-brand-600">{{ $article->title }}</h3>
                                            <p class="text-xs font-medium text-brand-700">Open volunteer {{ $article->open_volunteer_date?->translatedFormat('d M Y') }}</p>
                                            <p class="line-clamp-3 break-words text-sm leading-relaxed text-slate-600">{{ $article->summary }}</p>
                                            <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3">
                                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">{{ $article->interested_users_count }} orang tertarik</span>
                                                <span class="text-xs font-semibold text-brand-600">Baca berita &nearr;</span>
                                            </div>
                                        </div>
                                    </button>
                                </article>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <button type="button" @click="next()" @disabled($articles->count() <= 3) class="flex h-9 w-9 items-center justify-center rounded-full border border-amber-200 bg-white text-xl text-slate-700 shadow-sm hover:bg-amber-50 disabled:opacity-40 sm:h-11 sm:w-11" aria-label="Berita berikutnya">&rarr;</button>
            </div>
            <div class="mt-6 flex items-center justify-center gap-2" aria-label="Halaman berita">
                @foreach ($articles->chunk(3) as $page)
                    <button type="button" @click="goTo({{ $loop->index }})" :aria-current="page === {{ $loop->index }} ? 'true' : 'false'" :class="page === {{ $loop->index }} ? 'bg-brand-600 w-7' : 'bg-slate-300 w-2.5'" class="h-2.5 rounded-full transition-all" aria-label="Halaman berita {{ $loop->iteration }}"></button>
                @endforeach
            </div>
        @else
            <p class="mt-8 rounded-2xl border border-dashed border-amber-300 p-8 text-center text-slate-500">Belum ada berita untuk ditampilkan. Nantikan kabar dari penyelenggara.</p>
        @endif
    </div>
    <x-modal name="news-reading" maxWidth="3xl">
        @foreach ($modalArticles as $article)
            <template x-if="selected === {{ $article->id }}">
                <div class="flex min-h-0 flex-col" role="dialog" aria-modal="true" aria-label="{{ $article->title }}" x-init="$nextTick(() => $el.querySelector('button')?.focus())">
                    <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-6 py-3">
                        <span class="text-sm font-semibold text-slate-500">Berita VOLA</span>
                        <button type="button" @click="$dispatch('close-modal', 'news-reading')" class="rounded-lg px-3 py-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup berita">&times;</button>
                    </div>
                    <div class="flex min-h-0 flex-col gap-5 overflow-y-auto overscroll-contain p-6 sm:p-8" data-news-content>
                        <h2 class="break-words text-2xl font-bold leading-tight text-slate-900">{{ $article->title }}</h2>
                        <x-news-content :article="$article" :date="$date" :user="$user" :interested="$interestedIds->contains($article->id)" :status="request()->query('berita') == $article->id ? session('success') : null" />
                    </div>
                </div>
            </template>
        @endforeach
    </x-modal>
</section>
