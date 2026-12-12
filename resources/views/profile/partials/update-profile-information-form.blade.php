<section>
    @unless ($hideHeader ?? false)
        <header class="flex items-start gap-3 mb-6">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Informasi Akun
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    Perbarui nama akun dan alamat email yang digunakan untuk masuk ke VOLA.
                </p>
            </div>
        </header>
    @endunless

    @php
        $targetUser = $user ?? auth()->user();
        $useEoAccountRoutes = $targetUser?->role === \App\Enums\UserRole::Eo || request()->routeIs('eo.*');
    @endphp

    <form id="send-verification" method="post" action="{{ $useEoAccountRoutes ? route('eo.verification.send') : route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ $useEoAccountRoutes ? route('eo.profile.update') : route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}"
                   required autofocus autocomplete="name"
                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm">
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}"
                   required autocomplete="username"
                   class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm">
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-3.5 rounded-2xl bg-amber-50/90 border border-amber-200/80">
                    <p class="text-xs sm:text-sm text-amber-900 leading-relaxed">
                        Alamat email Anda belum terverifikasi.
                        <button form="send-verification" class="underline font-bold text-amber-950 hover:text-amber-700 focus:outline-none cursor-pointer">
                            Klik di sini untuk mengirim ulang email verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-semibold text-xs text-emerald-700">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit"
                    class="lp-btn-shimmer inline-flex items-center justify-center px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-brand-700 shadow-sm shadow-indigo-500/20 transition-all active:scale-95 cursor-pointer">
                Simpan Perubahan
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 3000)"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-emerald-600">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Perubahan berhasil disimpan.</span>
                </p>
            @endif
        </div>
    </form>
</section>
