<x-guest-layout>
    @php
        $logoutRoute = match ($user->role) {
            \App\Enums\UserRole::Admin => 'admin.logout',
            \App\Enums\UserRole::Eo => 'eo.logout',
            default => 'logout',
        };
    @endphp

    <div class="w-full bg-white/90 backdrop-blur-xl rounded-[28px] shadow-[0_20px_50px_rgba(69,52,230,0.08)] hover:shadow-[0_25px_60px_rgba(69,52,230,0.12)] p-6 sm:p-10 z-10 border border-white/80 transition-all duration-300 animate-card-entry"
         x-data="{ isSending: false }">

        <div class="flex justify-center mb-5 animate-stagger-item delay-50">
            <div class="flex items-center justify-center w-14 h-14 bg-indigo-50/90 rounded-2xl text-[#4534E6] shadow-sm border border-indigo-100/50 transition-transform duration-300 hover:scale-105">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
        </div>

        <div class="text-center mb-6 animate-stagger-item delay-100">
            <h1 class="text-2xl sm:text-[28px] font-bold text-gray-900 tracking-tight">Verifikasi email Anda</h1>
            <p class="mt-2 text-sm leading-relaxed text-gray-500 font-medium">
                Klik tautan verifikasi yang dikirim ke <strong class="text-gray-800 break-all">{{ $user->email }}</strong>
                untuk mengaktifkan akses dashboard. Jika email belum terlihat, periksa folder spam atau kirim ulang tautan.
            </p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 text-center animate-stagger-item delay-150">
                Tautan verifikasi sudah dikirim. Silakan periksa email Anda.
            </div>
        @endif

        <x-input-error :messages="$errors->get('verification')" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" />

        <div class="space-y-3 animate-stagger-item delay-200">
            <form method="POST"
                  action="{{ route('verification.send', ['account' => $user->id]) }}"
                  @submit="if (isSending) { $event.preventDefault(); return; } isSending = true;">
                @csrf

                <button type="submit"
                        :disabled="isSending"
                        class="lp-btn-shimmer group relative w-full flex justify-center items-center py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-[#4534E6] hover:bg-[#3b2bc7] hover:shadow-[0_10px_25px_rgba(69,52,230,0.35)] hover:-translate-y-0.5 active:translate-y-0 active:scale-95 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 transition-all duration-200 disabled:opacity-75 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-none">
                    <span x-show="!isSending" class="flex items-center justify-center transition-opacity duration-150">
                        <span>Kirim Ulang Email Verifikasi</span>
                        <svg class="ml-2 w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </span>
                    <span x-cloak x-show="isSending" class="flex items-center justify-center transition-opacity duration-150">
                        <svg class="animate-spin -ml-1 mr-2.5 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Mengirimkan...</span>
                    </span>
                </button>
            </form>

            <form method="POST" action="{{ route($logoutRoute) }}" class="animate-stagger-item delay-250">
                @csrf

                <button type="submit"
                        class="w-full inline-flex justify-center items-center py-3 px-4 rounded-xl bg-[#F8F9FA]/90 hover:bg-white text-sm font-semibold text-gray-700 border border-gray-200/80 hover:border-gray-300 hover:shadow-sm hover:-translate-y-0.5 active:translate-y-0 active:scale-95 transition-all duration-200">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
