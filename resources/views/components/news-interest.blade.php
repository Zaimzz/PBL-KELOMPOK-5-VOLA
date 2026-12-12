@props(['article', 'user' => null, 'interested' => false])

<div class="flex flex-col items-start gap-3 border-t border-slate-100 pt-6">
    @if (! $user)
        <a href="{{ route('login', ['berita' => $article->id]) }}" class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Masuk untuk Tertarik</a>
        <p class="text-xs leading-relaxed text-slate-500">Masuk sebagai Crew untuk menyimpan minat dan menerima pengingat H-1 open volunteer.</p>
    @elseif ($user->role !== \App\Enums\UserRole::Volunteer)
        <button type="button" disabled class="cursor-not-allowed rounded-xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-400">Tertarik khusus Crew</button>
        <p class="text-sm leading-relaxed text-slate-500">Hanya Crew yang dapat menyatakan tertarik. Akun EO tidak dapat tertarik pada berita sendiri maupun EO lain.</p>
    @else
        <form method="POST" action="{{ route('news.interest', $article) }}">
            @csrf
            <button type="submit" @disabled($interested) class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-default disabled:opacity-60">{{ $interested ? '✓ Kamu tertarik' : 'Saya Tertarik' }}</button>
        </form>
        <p class="text-xs leading-relaxed text-slate-500">Pengingat email dikirim H-1 open volunteer. Jika H-1 sudah terlewati, ketertarikan tetap dicatat tanpa email.</p>
    @endif
</div>
