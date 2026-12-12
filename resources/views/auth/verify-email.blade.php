<x-guest-layout>
    @php
        $logoutRoute = match ($user->role) {
            \App\Enums\UserRole::Admin => 'admin.logout',
            \App\Enums\UserRole::Eo => 'eo.logout',
            default => 'logout',
        };
    @endphp

    <h1 class="mb-3 text-2xl font-bold text-gray-900">Verifikasi email Anda</h1>
    <p class="mb-4 text-sm leading-relaxed text-gray-600">
        Klik tautan verifikasi yang dikirim ke <strong class="break-all">{{ $user->email }}</strong>
        untuk mengaktifkan akses dashboard. Jika email belum terlihat, periksa folder spam atau kirim ulang tautan.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            Tautan verifikasi sudah dikirim. Silakan periksa email Anda.
        </div>
    @endif

    <x-input-error :messages="$errors->get('verification')" class="mb-4" />

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send', ['account' => $user->id]) }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim Ulang Email Verifikasi
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route($logoutRoute) }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
