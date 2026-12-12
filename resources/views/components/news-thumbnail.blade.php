@props(['article'])

<button type="button" x-data @click="$dispatch('open-admin-lightbox', { src: @js($article->cover_image_url), title: @js($article->title), caption: 'Sampul Berita', type: 'image' })" aria-label="Perbesar sampul {{ $article->title }}" class="group relative h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-slate-100 ring-1 ring-black/5 transition hover:scale-105 hover:ring-2 hover:ring-brand-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
    <img src="{{ $article->cover_image_url }}" alt="Sampul {{ $article->title }}" width="44" height="44" loading="lazy" class="h-full w-full object-cover transition group-hover:brightness-90" onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'">
    <span aria-hidden="true" class="absolute inset-0 flex items-center justify-center bg-slate-950/20 opacity-0 transition group-hover:opacity-100">
        <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-5-5m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0ZM8 11h6m-3-3v6" /></svg>
    </span>
</button>
