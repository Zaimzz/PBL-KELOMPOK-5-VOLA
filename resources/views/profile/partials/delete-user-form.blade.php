<section class="space-y-4">
    @unless ($hideHeader ?? false)
        <header class="flex items-start gap-3">
            <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-rose-700">
                    Hapus Akun
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    Setelah akun dihapus, seluruh data dan sumber daya terkait akan dihapus secara permanen.
                </p>
            </div>
        </header>
    @else
        <p class="text-xs text-slate-500 leading-relaxed">
            Menghapus akun bersifat permanen. Seluruh data profil, event, dan riwayat terkait tidak dapat dikembalikan setelah akun dihapus.
        </p>
    @endunless

    <button type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-bold text-rose-600 border border-rose-200 bg-rose-50/70 hover:bg-rose-600 hover:border-rose-600 hover:text-white rounded-xl transition-all active:scale-95 cursor-pointer">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
        </svg>
        <span>Hapus Akun</span>
    </button>

    @php
        $targetUser = $user ?? auth()->user();
        $useEoDestroyRoute = $targetUser?->role === \App\Enums\UserRole::Eo || request()->routeIs('eo.*');
    @endphp

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" maxWidth="md" zIndex="50" focusable>
        <form method="post"
              action="{{ $useEoDestroyRoute ? route('eo.profile.destroy') : route('profile.destroy') }}"
              x-data="{ showDeletePw: false, deletePw: '', deletePwError: '' }"
              x-on:submit="if (!deletePw.trim()) { $event.preventDefault(); deletePwError = 'Masukkan kata sandi Anda terlebih dahulu.'; }"
              class="p-5 flex flex-col space-y-3.5 text-center">
            @csrf
            @method('delete')

            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.07 16.5c-.77.833.19 2.5 1.732 2.5z"/>
                </svg>
            </div>

            <div>
                <h2 class="text-base font-extrabold text-slate-900">
                    Apakah Anda yakin ingin menghapus akun ini?
                </h2>
                <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                    Setelah akun dihapus, seluruh data akan hilang secara permanen. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan.
                </p>
            </div>

            <div class="text-left">
                <label for="password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Kata Sandi Konfirmasi</label>
                <div class="relative">
                    <input id="password"
                           name="password"
                           required
                           x-model="deletePw"
                           x-on:input="deletePwError = ''"
                           :type="showDeletePw ? 'text' : 'password'"
                           placeholder="Masukkan kata sandi Anda"
                           class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-rose-500 focus:ring-2 focus:ring-rose-500/15 pr-10 text-sm">
                    <button type="button"
                            @click="showDeletePw = !showDeletePw"
                            aria-label="Lihat atau sembunyikan kata sandi konfirmasi"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                        <svg x-show="!showDeletePw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg x-show="showDeletePw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
                <p x-show="deletePwError" x-text="deletePwError" x-cloak class="mt-1.5 text-xs font-semibold text-rose-600"></p>
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="pt-2 flex items-center justify-center gap-2.5 border-t border-slate-100">
                <button type="button"
                        x-on:click="deletePwError = ''; $dispatch('close-modal', 'confirm-user-deletion')"
                        class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-2xs cursor-pointer">
                    Batal
                </button>

                <button type="submit"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
