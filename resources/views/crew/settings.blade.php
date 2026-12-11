<x-layouts.crew title="Pengaturan Akun">
@php
    $initialModal = $errors->has('email')
        ? 'email'
        : ($errors->has('phone')
            ? 'phone'
            : ($errors->hasAny(['current_password', 'password', 'password_confirmation']) ? 'password' : null));
    $isEmailVerified = $user->hasVerifiedEmail();
    $hasPhone = ! empty($user->phone);
@endphp

<div class="w-full space-y-6"
     x-data="{
        openModal: @js($initialModal),
        showCurrentPw: false,
        showNewPw: false,
        showConfirmPw: false,
        closeModal() {
            this.openModal = null;
        }
     }"
     @keydown.escape.window="closeModal()">

    <!-- Hero Pengaturan Akun -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-4 sm:p-8 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                    </span>
                    <span>Keamanan &amp; Akun</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                    Pengaturan <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">Akun</span>
                </h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Kelola email akun, nomor WhatsApp aktif, dan keamanan kata sandi kamu.
                </p>
            </div>

            <!-- Status Keamanan & Tombol Profil -->
            <div class="mt-5 pt-4 border-t border-indigo-100/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <div class="max-w-full inline-flex items-center gap-2 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl bg-white/90 border border-slate-200/80 text-xs font-semibold text-slate-700 shadow-2xs whitespace-normal sm:whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0 {{ $isEmailVerified ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <span>{{ $isEmailVerified ? 'Email Terverifikasi' : 'Email Belum Verifikasi' }}</span>
                    </div>

                    <div class="max-w-full inline-flex items-center gap-2 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl bg-white/90 border border-slate-200/80 text-xs font-semibold text-slate-700 shadow-2xs whitespace-normal sm:whitespace-nowrap">
                        <span class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0 {{ $hasPhone ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </span>
                        <span>{{ $hasPhone ? 'WhatsApp Terhubung' : 'WhatsApp Belum Diatur' }}</span>
                    </div>
                </div>

                <a href="{{ route('crew.profile.show') }}"
                   class="lp-btn-shimmer group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-sm shadow-indigo-500/20 hover:-translate-y-0.5 transition-all duration-200 active:scale-95 shrink-0">
                    <span>Lihat Profil Saya</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2.5">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <p class="text-sm font-medium">{{ session('status') }}</p>
        </div>
    @endif

    <!-- Konten Pengaturan Akun -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Daftar Pengaturan Akun -->
        <section class="crew-reveal lg:col-span-8 bg-white border border-slate-200/85 rounded-3xl overflow-hidden shadow-sm">
            <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Pengaturan Keamanan &amp; Kontak</h2>
                    <p class="text-[11px] text-slate-500">Perbarui kredensial akun dan kontak koordinasi kamu</p>
                </div>
            </div>

            <div class="p-5 sm:p-6 divide-y divide-slate-100">
            <!-- Alamat Email -->
            <div class="pb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 border border-indigo-100 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Alamat Email</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-slate-900 break-all">{{ $user->email }}</p>
                            @if($isEmailVerified)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                    <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>Terverifikasi</span>
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">Digunakan untuk login akun dan notifikasi status lamaran.</p>
                    </div>
                </div>

                <button type="button"
                        @click="openModal = 'email'"
                        class="shrink-0 px-4 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all active:scale-95 cursor-pointer w-full sm:w-auto">
                    Ubah Email
                </button>
            </div>

            <!-- Nomor WhatsApp -->
            <div class="py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 border border-indigo-100 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nomor WhatsApp Aktif</p>
                        <p class="text-sm font-bold text-slate-900">{{ $user->phone ?: 'Belum diatur' }}</p>
                        <p class="text-xs text-slate-500">Digunakan Event Organizer untuk menghubungi kamu setelah diterima.</p>
                    </div>
                </div>

                <button type="button"
                        @click="openModal = 'phone'"
                        class="shrink-0 px-4 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all active:scale-95 cursor-pointer w-full sm:w-auto">
                    Ubah Nomor
                </button>
            </div>

            <!-- Kata Sandi -->
            <div class="pt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-600 border border-indigo-100 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kata Sandi</p>
                        <p class="text-sm font-bold text-slate-900 tracking-widest">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</p>
                        <p class="text-xs text-slate-500">Gunakan kombinasi sandi yang kuat dan perbarui secara berkala.</p>
                    </div>
                </div>

                <button type="button"
                        @click="openModal = 'password'"
                        class="shrink-0 px-4 py-2 border border-indigo-200 bg-indigo-50/70 text-[#4F46E5] hover:bg-[#4F46E5] hover:border-[#4F46E5] hover:text-white text-xs font-bold rounded-xl transition-all active:scale-95 cursor-pointer w-full sm:w-auto">
                    Ubah Sandi
                </button>
            </div>
            </div>
        </section>

        <!-- Panduan Keamanan Akun -->
        <aside class="lg:col-span-4 lg:sticky lg:top-20">
            <div class="crew-reveal relative overflow-hidden bg-white border border-slate-200/85 rounded-3xl shadow-sm">
                <div class="pointer-events-none absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-indigo-50/80 blur-xl" aria-hidden="true"></div>

                <div class="relative z-10 px-5 py-3.5 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-amber-50/40 flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Panduan Keamanan Akun</h2>
                        <p class="text-[11px] text-slate-500">Jaga akses akun VOLA tetap aman</p>
                    </div>
                </div>

                <ul class="relative z-10 p-5 space-y-2.5 text-xs text-slate-600 leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Pastikan email aktif agar pemberitahuan penerimaan dan tiket laporan selalu diterima.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Gunakan nomor WhatsApp yang aktif untuk memudahkan koordinasi hari-H bersama EO.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">&#10003;</span>
                        <span>Jangan bagikan kata sandi atau kode verifikasi kepada pihak mana pun.</span>
                    </li>
                </ul>
            </div>
        </aside>
    </div>

    <!-- Modal Ubah Email -->
    <template x-teleport="body">
        <div x-show="openModal === 'email'"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="closeModal()"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="closeModal()">
                <div @click.stop
                     x-show="openModal === 'email'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full relative border border-slate-100 overflow-hidden my-auto cursor-default">

                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Ubah Alamat Email</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan alamat email aktif yang baru untuk akun kamu.</p>
                    </div>

                    <form action="{{ route('settings.update.email') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="p-5">
                            <label for="settings-email-input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Email Baru <span class="text-rose-500">*</span>
                            </label>
                            <input type="email"
                                   id="settings-email-input"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
                                   required
                                   class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('email') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}">
                            @error('email')
                                <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeModal()"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                Simpan Email
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Ubah Nomor WhatsApp -->
    <template x-teleport="body">
        <div x-show="openModal === 'phone'"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="closeModal()"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="closeModal()">
                <div @click.stop
                     x-show="openModal === 'phone'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full relative border border-slate-100 overflow-hidden my-auto cursor-default">

                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Ubah Nomor WhatsApp</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Nomor ini akan digunakan EO untuk berkoordinasi saat kamu diterima.</p>
                    </div>

                    <form action="{{ route('settings.update.phone') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="p-5">
                            <label for="settings-phone-input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nomor WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="settings-phone-input"
                                   name="phone"
                                   value="{{ old('phone', $user->phone) }}"
                                   required
                                   placeholder="Misal: 081234567890"
                                   class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('phone') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}">
                            @error('phone')
                                <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeModal()"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                Simpan Nomor
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Ubah Kata Sandi -->
    <template x-teleport="body">
        <div x-show="openModal === 'password'"
             x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
             style="z-index: 60; display: none;">

            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="closeModal()"></div>
            <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="closeModal()">
                <div @click.stop
                     x-show="openModal === 'password'"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     class="bg-white rounded-2xl shadow-2xl max-w-md w-full relative border border-slate-100 overflow-hidden my-auto cursor-default">

                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Ubah Kata Sandi</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan kata sandi saat ini dan buat kata sandi baru yang kuat.</p>
                    </div>

                    <form action="{{ route('settings.update.password') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="p-5 space-y-3.5">
                            <div>
                                <label for="settings-current-password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input :type="showCurrentPw ? 'text' : 'password'"
                                           id="settings-current-password"
                                           name="current_password"
                                           required
                                           class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('current_password') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}">
                                    <button type="button"
                                            @click="showCurrentPw = !showCurrentPw"
                                            aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <svg x-show="!showCurrentPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showCurrentPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="settings-new-password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Kata Sandi Baru <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input :type="showNewPw ? 'text' : 'password'"
                                           id="settings-new-password"
                                           name="password"
                                           required
                                           class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition {{ $errors->has('password') ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20' }}">
                                    <button type="button"
                                            @click="showNewPw = !showNewPw"
                                            aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <svg x-show="!showNewPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showNewPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="text-xs font-semibold text-rose-500 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="settings-confirm-password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input :type="showConfirmPw ? 'text' : 'password'"
                                           id="settings-confirm-password"
                                           name="password_confirmation"
                                           required
                                           class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:border-indigo-300 focus:bg-white focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20 text-xs sm:text-sm transition">
                                    <button type="button"
                                            @click="showConfirmPw = !showConfirmPw"
                                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                                        <svg x-show="!showConfirmPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showConfirmPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="closeModal()"
                                    class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                Perbarui Sandi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
</x-layouts.crew>
