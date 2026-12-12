@props(['article', 'date', 'user' => null, 'interested' => false, 'status' => null, 'preview' => false])

<div class="flex flex-col gap-5">
    @if ($status)
        <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800">{{ $status }}</p>
    @endif
    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
        <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">{{ $article->interested_users_count }} orang tertarik</span>
        <span class="rounded-full px-3 py-1 {{ $article->isHighlighted($date) ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600' }}">{{ $article->openVolunteerLabel($date) }}</span>
    </div>
    <p class="text-sm text-slate-500">{{ $article->author->name }} · {{ $article->published_at ? 'Diterbitkan '.$article->published_at->translatedFormat('d M Y') : 'Belum diterbitkan' }}</p>
    <dl class="grid grid-cols-1 gap-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
        <div><dt class="text-slate-500">Hari Open Volunteer</dt><dd class="mt-1 font-semibold text-brand-700">{{ $article->open_volunteer_date?->translatedFormat('d F Y') }}</dd></div>
        <div><dt class="text-slate-500">Hari Acara</dt><dd class="mt-1 font-semibold text-slate-900">{{ $article->activity_date->translatedFormat('d F Y') }}</dd></div>
    </dl>
    <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" loading="lazy" class="aspect-video w-full rounded-xl object-cover" onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'">
    <p class="break-words font-medium leading-relaxed text-slate-600">{{ $article->summary }}</p>
    <div class="whitespace-pre-line break-words text-sm leading-7 text-slate-700">{{ $article->body }}</div>
    @unless ($preview)
        <x-news-interest :article="$article" :user="$user" :interested="$interested" />
    @endunless
</div>
