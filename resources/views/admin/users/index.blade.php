<x-layouts.admin title="Manajemen Pengguna">

    {{-- Hero & Ringkasan Metrik Pengguna --}}
    <section class="crew-reveal relative overflow-hidden mb-6 rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-5 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/30 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-sky-500"></span>
                    </span>
                    <span>Direktori Akun &bull; Moderasi Akses</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-[1.25]">
                    Manajemen
                    <span class="bg-gradient-to-r from-brand-600 via-indigo-500 to-violet-600 bg-clip-text text-transparent">
                        Pengguna
                    </span>
                </h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Kelola data seluruh crew dan penyelenggara event, pantau status akun, dan moderasi akses platform.
                </p>
            </div>

            {{-- Strip Ringkasan Metrik --}}
            <div id="admin-metrics-container" class="pt-4 border-t border-indigo-100/80 grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 sm:gap-2.5 w-full">
                <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-indigo-50 text-[#4F46E5] border border-indigo-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Total Pengguna</p>
                        <p class="text-sm font-extrabold text-slate-900 tabular-nums mt-0.5">{{ number_format($stats['total_users'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Crew Aktif</p>
                        <p class="text-sm font-extrabold text-sky-700 tabular-nums mt-0.5">{{ number_format($stats['active_volunteers'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Event Organizer</p>
                        <p class="text-sm font-extrabold text-emerald-700 tabular-nums mt-0.5">{{ number_format($stats['total_eos'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="bg-white/95 border border-slate-200/85 rounded-2xl px-3.5 py-2 shadow-2xs flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Ditangguhkan</p>
                        <p class="text-sm font-extrabold text-rose-600 tabular-nums mt-0.5">{{ number_format($stats['suspended_users'], 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Konten Utama Manajemen Pengguna -->
    <div id="admin-content-container" x-data="userManager()" class="w-full max-w-full min-w-0 space-y-6">

        <!-- Bilah Pencarian & Filter Sebaris -->
        <div class="relative z-20 bg-white rounded-3xl border border-slate-200/85 p-3.5 sm:p-4 shadow-sm">
            <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                @if (request('sort'))
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if (request('direction'))
                    <input type="hidden" name="direction" value="{{ request('direction') }}">
                @endif
                <div class="relative flex-1 min-w-0 w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari pengguna"
                           data-responsive-placeholders='["Cari nama pengguna, email, kota, atau institusi", "Cari nama, email, atau institusi", "Cari nama atau institusi", "Cari pengguna", "Cari akun"]'
                           class="w-full pl-10 pr-4 py-2.5 bg-slate-50/90 border border-slate-200 rounded-2xl text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#4F46E5] focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                </div>

                <div class="flex flex-nowrap items-center gap-2 w-full lg:w-auto shrink-0">
                    <!-- Dropdown Peran -->
                    <div x-data="{ 
                            open: false, 
                            selected: '{{ request('role', 'all') }}',
                            options: {
                                'all': 'Semua Peran',
                                'volunteer': 'Crew',
                                'eo': 'Event Organizer'
                            },
                            select(val) {
                                this.selected = val;
                                this.open = false;
                                $nextTick(() => { window.adminSubmitForm(this.$refs.hiddenRole.form); });
                            }
                        }" 
                        class="relative flex-1 min-w-0 lg:w-40 xl:w-44 lg:flex-none shrink-0"
                        @click.away="open = false">
                        
                        <input type="hidden" name="role" :value="selected" x-ref="hiddenRole">

                        <button type="button" 
                                @click="open = !open" 
                                class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-50/90 hover:bg-white border border-slate-200 hover:border-indigo-200 rounded-2xl text-xs sm:text-sm text-slate-700 font-semibold focus:outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-[#4F46E5] transition-all text-left">
                            <span class="truncate" x-text="options[selected] || 'Semua Peran'"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="{ 'rotate-180 text-[#4F46E5]': open }" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-200/80 rounded-2xl shadow-xl z-50 overflow-hidden" 
                             style="display: none;" 
                             x-cloak>
                            <template x-for="(label, key) in options" :key="key">
                                <button type="button" 
                                        @click="select(key)"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors"
                                        :class="selected === key ? 'bg-indigo-50 text-[#4F46E5] font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span x-text="label"></span>
                                    <svg x-show="selected === key" class="w-4 h-4 text-[#4F46E5] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Dropdown Status -->
                    <div x-data="{ 
                            open: false, 
                            selected: '{{ request('status', 'all') }}',
                            options: {
                                'all': 'Semua Status',
                                'active': 'Aktif',
                                'suspended': 'Ditangguhkan'
                            },
                            select(val) {
                                this.selected = val;
                                this.open = false;
                                $nextTick(() => { window.adminSubmitForm(this.$refs.hiddenStatus.form); });
                            }
                        }" 
                        class="relative flex-1 min-w-0 lg:w-40 xl:w-44 lg:flex-none shrink-0"
                        @click.away="open = false">
                        
                        <input type="hidden" name="status" :value="selected" x-ref="hiddenStatus">

                        <button type="button" 
                                @click="open = !open" 
                                class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-50/90 hover:bg-white border border-slate-200 hover:border-indigo-200 rounded-2xl text-xs sm:text-sm text-slate-700 font-semibold focus:outline-none focus:ring-4 focus:ring-indigo-500/10 focus:border-[#4F46E5] transition-all text-left">
                            <span class="truncate" x-text="options[selected] || 'Semua Status'"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="{ 'rotate-180 text-[#4F46E5]': open }" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-200/80 rounded-2xl shadow-xl z-50 overflow-hidden" 
                             style="display: none;" 
                             x-cloak>
                            <template x-for="(label, key) in options" :key="key">
                                <button type="button" 
                                        @click="select(key)"
                                        class="w-full flex items-center justify-between px-3.5 py-2 text-xs sm:text-sm text-left transition-colors"
                                        :class="selected === key ? 'bg-indigo-50 text-[#4F46E5] font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                    <span x-text="label"></span>
                                    <svg x-show="selected === key" class="w-4 h-4 text-[#4F46E5] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    @php
                        $hasActiveFilter = (request('search') && trim(request('search')) !== '')
                            || (request('role') && request('role') !== 'all')
                            || (request('status') && request('status') !== 'all');
                    @endphp

                    @if($hasActiveFilter)
                        <div class="shrink-0">
                            <a href="{{ route('admin.users.index') }}" 
                               data-reset="true"
                               x-data="{ resetting: false }"
                               @click="resetting = true"
                               class="group inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-[#4F46E5] rounded-xl hover:bg-indigo-50/70 active:scale-95 transition-all whitespace-nowrap shrink-0">
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-[#4F46E5] transition-transform duration-200 group-hover:-rotate-45 shrink-0"
                                     :class="{ 'animate-spin text-[#4F46E5]': resetting }"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Reset</span>
                            </a>
                        </div>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Pengguna -->
        <div class="crew-reveal bg-white rounded-3xl border border-slate-200/85 shadow-sm overflow-hidden w-full max-w-full min-w-0">
            <div class="overflow-x-auto w-full">
                <table class="table-fixed w-full min-w-[980px] text-left border-collapse">
                    <thead>
                        <tr class="bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-white border-b border-indigo-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <x-sortable-table-heading class="border-r-0 py-4 px-5 sm:px-6 w-[18%] font-bold" label="Nama / Pengguna" column="name" :current-sort="$currentSort ?? 'created_at'" :current-direction="$currentDirection ?? 'desc'" />
                            <x-sortable-table-heading class="border-r-0 py-4 px-3 w-[14%] font-bold text-center" label="Peran" column="role" :current-sort="$currentSort ?? 'created_at'" :current-direction="$currentDirection ?? 'desc'" />
                            <th class="py-4 px-5 w-[18%] whitespace-nowrap">Email & Kontak</th>
                            <th class="py-4 px-5 w-[15%] whitespace-nowrap">Asal / Institusi</th>
                            <x-sortable-table-heading class="border-r-0 py-4 px-3 w-[14%] font-bold text-center" label="Status Akun" column="status" :current-sort="$currentSort ?? 'created_at'" :current-direction="$currentDirection ?? 'desc'" />
                            <th class="py-4 px-3 w-[21%] text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse($users as $user)
                            @php
                                $isVolunteer = $user->role === \App\Enums\UserRole::Volunteer;
                                $institution = $isVolunteer 
                                    ? ($user->volunteerProfile?->institution ?? '-') 
                                    : ($user->organizerProfile?->organization_name ?? '-');
                                $location = $isVolunteer 
                                    ? ($user->volunteerProfile?->city ?? '-') 
                                    : ($user->organizerProfile?->city ?? '-');
                                $isActive = $user->status === \App\Enums\UserStatus::Active;
                            @endphp
                            <tr class="hover:bg-indigo-50/25 transition-colors">
                                <!-- Nama / Pengguna -->
                                <td class="py-4 px-5 sm:px-6">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if($user->avatar_path)
                                            <button type="button"
                                                    onclick="window.openAdminLightbox('{{ $user->avatar_url }}', '{{ addslashes($user->name) }}', 'Foto Profil • {{ $isVolunteer ? 'Crew' : 'Event Organizer' }}', 'image')"
                                                    class="w-10 h-10 rounded-xl bg-slate-900 overflow-hidden shrink-0 shadow-xs relative group/useravatar cursor-pointer ring-1 ring-black/5 hover:ring-2 hover:ring-brand-500 hover:scale-105 transition-all duration-150"
                                                    title="Lihat foto profil">
                                                <img src="{{ $user->avatar_url }}"
                                                     alt="{{ $user->name }}"
                                                     class="w-full h-full object-cover group-hover/useravatar:brightness-90 transition-all duration-200"
                                                     onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.parentElement.removeAttribute('onclick'); this.parentElement.removeAttribute('title'); this.parentElement.classList.remove('cursor-pointer', 'hover:ring-2', 'hover:ring-brand-500', 'hover:scale-105');">
                                                <div class="hidden w-full h-full {{ $isVolunteer ? 'bg-blue-100 text-blue-700' : 'bg-indigo-100 text-indigo-700' }} flex items-center justify-center font-bold text-xs select-none">
                                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                                </div>
                                                <div class="absolute inset-0 bg-slate-950/25 opacity-0 group-hover/useravatar:opacity-100 flex items-center justify-center transition-opacity duration-150">
                                                    <svg class="w-4 h-4 text-white drop-shadow-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7" />
                                                    </svg>
                                                </div>
                                            </button>
                                        @else
                                            <div class="w-10 h-10 rounded-xl {{ $isVolunteer ? 'bg-blue-100 text-blue-700' : 'bg-indigo-100 text-indigo-700' }} flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden shadow-xs select-none">
                                                {{ strtoupper(substr($user->name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-gray-900 text-sm leading-snug truncate" title="{{ $user->name }}">{{ $user->name }}</div>
                                            <div class="text-[11px] text-gray-400 mt-0.5 truncate">Gabung {{ $user->created_at->translatedFormat('d M Y') }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Peran -->
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center">
                                        @if($isVolunteer)
                                            <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
                                                Crew
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-brand-700 border border-indigo-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-brand-600 shrink-0"></span>
                                                Event Organizer
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Email & Kontak -->
                                <td class="py-4 px-5">
                                    <div class="font-medium text-gray-900 text-xs truncate" title="{{ $user->email }}">{{ $user->email }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5 flex items-center gap-1 truncate">
                                        <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                        </svg>
                                        <span class="truncate">{{ $user->phone ?: '-' }}</span>
                                    </div>
                                </td>

                                <!-- Asal / Institusi -->
                                <td class="py-4 px-5">
                                    <div class="font-semibold text-gray-800 text-xs truncate" title="{{ $institution }}">{{ $institution }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5 truncate">{{ $location }}</div>
                                </td>

                                <!-- Status Akun -->
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center">
                                        @if($isActive)
                                            <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 shrink-0"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 shrink-0"></span>
                                                Ditangguhkan
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                                        <button type="button"
                                                @click="openDetail({{ $user->id }})"
                                                class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-white hover:bg-slate-50 border border-slate-200 hover:border-indigo-200 text-slate-700 hover:text-[#4F46E5] text-xs font-bold rounded-xl shadow-2xs transition-colors">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Detail
                                        </button>

                                        @if($isActive)
                                            <button type="button"
                                                    @click="confirmStatusChange({{ $user->id }}, '{{ addslashes($user->name) }}', 'suspend')"
                                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-rose-50/80 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl shadow-2xs transition-colors">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                                Tangguhkan
                                            </button>
                                        @else
                                            <button type="button"
                                                    @click="confirmStatusChange({{ $user->id }}, '{{ addslashes($user->name) }}', 'activate')"
                                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                Aktifkan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-5 sm:px-6 text-center text-slate-400">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                    </svg>
                                    <p class="font-semibold text-slate-700">Tidak ada data pengguna yang ditemukan</p>
                                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau reset filter peran dan status.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            @if ($users->total() > 0)
                <div class="p-4 border-t border-slate-100">
                    {{ $users->withQueryString()->links('components.pagination') }}
                </div>
            @endif
        </div>

        <!-- Grafik Distribusi Pertumbuhan Pengguna -->
        <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white border-b border-indigo-100/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Distribusi Pertumbuhan Pengguna</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Statistik tren pendaftaran Crew dan Event Organizer dalam 6 bulan terakhir</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-semibold">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-md bg-blue-500"></span>
                        <span class="text-slate-600">Crew</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-md bg-[#4F46E5]"></span>
                        <span class="text-slate-600">Event Organizer</span>
                    </div>
                </div>
            </div>
            <div class="p-6">

            <!-- Visual Bar Chart -->
            <div class="space-y-4">
                <div class="grid grid-cols-6 gap-2 sm:gap-4 items-end h-44 pt-6 pb-2 border-b border-gray-100">
                    @foreach($growthChart['labels'] as $index => $label)
                        @php
                            $volCount = $growthChart['volunteers'][$index];
                            $eoCount = $growthChart['organizers'][$index];
                            $totalCount = $growthChart['totals'][$index];
                            $maxVal = max($growthChart['max_value'], 1);
                            $heightPercent = round(($totalCount / $maxVal) * 100);
                            $volHeight = $totalCount > 0 ? round(($volCount / $totalCount) * 100) : 0;
                            $eoHeight = $totalCount > 0 ? (100 - $volHeight) : 0;
                        @endphp
                        <div class="flex flex-col items-center h-full justify-end group">
                            <!-- Tooltip count -->
                            <div class="text-[10px] font-bold text-gray-700 mb-1 opacity-80 group-hover:opacity-100 transition-opacity">
                                {{ $totalCount }}
                            </div>
                            
                            <!-- Stacked bar -->
                            <div class="w-full max-w-[42px] bg-gray-100 rounded-t-lg overflow-hidden flex flex-col justify-end transition-all duration-300"
                                 style="height: {{ max($heightPercent, 6) }}%">
                                @if($eoCount > 0)
                                    <div class="bg-indigo-600 transition-all duration-300 hover:brightness-110" style="height: {{ $eoHeight }}%" title="EO: {{ $eoCount }}"></div>
                                @endif
                                @if($volCount > 0)
                                    <div class="bg-blue-500 transition-all duration-300 hover:brightness-110" style="height: {{ $volHeight }}%" title="Crew: {{ $volCount }}"></div>
                                @endif
                                @if($totalCount === 0)
                                    <div class="bg-gray-200 h-full w-full"></div>
                                @endif
                            </div>

                            <!-- Label Month -->
                            <div class="text-[11px] font-semibold text-gray-500 mt-2 truncate w-full text-center">
                                {{ $label }}
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400 px-1">
                    <span>* Data diperbarui secara real-time berdasarkan riwayat pendaftaran sistem</span>
                    <span>Skala Maksimum: {{ $growthChart['max_value'] }} Pendaftar</span>
                </div>
            </div>
            </div>
        </div>

        <!-- Modal Detail Akun Pengguna (Alpine.js - Compact Anti-Scroll) -->
        <template x-teleport="body">
            <div x-show="detailModalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-40 overflow-y-auto overscroll-y-contain"
                 style="z-index: 40; display: none;"
                 @keydown.escape.window="if (!window.adminLightboxOpen && !document.querySelector('[data-admin-lightbox][data-open=\'true\']') && !confirmModalOpen) closeDetailModal()">

                <!-- Backdrop Overlay: Menutupi seluruh layar -->
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity z-40"
                     style="z-index: 40;"
                     @click="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; closeDetailModal()"
                     @mousedown.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return;"></div>

                <!-- Centering Wrapper (Safe padding p-6 sm:p-8 lg:pl-64) -->
                <div class="fixed inset-0 z-40 lg:pl-64 flex items-center justify-center p-6 sm:p-8"
                     style="z-index: 40;"
                     @click.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; closeDetailModal()"
                     @mousedown.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return;">
                    <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl relative border border-gray-100 my-auto max-h-[85vh] max-h-[85dvh] flex flex-col overflow-hidden"
                         @click.stop>
                    
                        <!-- Loading Overlay State -->
                        <template x-if="loadingUser">
                            <div class="p-8 py-12 text-center text-gray-400 my-auto">
                                <svg class="w-8 h-8 animate-spin mx-auto text-brand-600 mb-2.5" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <p class="text-xs font-medium text-gray-600">Memuat rincian profil pengguna...</p>
                            </div>
                        </template>

                        <!-- Error State with Retry Button -->
                        <template x-if="!loadingUser && userError">
                            <div class="p-8 py-10 text-center space-y-3.5 my-auto">
                                <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-900">Gagal Memuat Detail Profil</h4>
                                    <p class="text-xs text-gray-500 mt-0.5" x-text="userError"></p>
                                </div>
                                <div>
                                    <button type="button" @click="openDetail(currentUserId)"
                                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Coba Lagi
                                    </button>
                                </div>
                            </div>
                        </template>

                        <!-- Loaded Detail Content -->
                        <template x-if="!loadingUser && selectedUser">
                            <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                                <!-- Header Modal -->
                                <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center justify-between shrink-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <template x-if="selectedUser && selectedUser.avatar_url">
                                            <button type="button"
                                                    @click="window.openAdminLightbox(selectedUser.avatar_url, selectedUser.name, 'Foto Profil • ' + (selectedUser.role_label || 'Pengguna'), 'image')"
                                                    class="w-10 h-10 rounded-xl bg-slate-900 overflow-hidden shrink-0 shadow-xs relative group/modalavatar cursor-pointer ring-1 ring-black/5 hover:ring-2 hover:ring-[#4F46E5] hover:scale-105 transition-all duration-150"
                                                    title="Lihat foto profil">
                                                <img :src="selectedUser.avatar_url"
                                                     :alt="selectedUser.name"
                                                     class="w-full h-full object-cover group-hover/modalavatar:brightness-90 transition-all duration-200"
                                                     x-on:error="selectedUser.avatar_url = null">
                                                <div class="absolute inset-0 bg-slate-950/25 opacity-0 group-hover/modalavatar:opacity-100 flex items-center justify-center transition-opacity duration-150">
                                                    <svg class="w-4 h-4 text-white drop-shadow-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0M10 7v3m0 0v3m0-3h3m-3 0H7" />
                                                    </svg>
                                                </div>
                                            </button>
                                        </template>
                                        <template x-if="!selectedUser || !selectedUser.avatar_url">
                                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-[#4F46E5] flex items-center justify-center font-extrabold text-xs overflow-hidden shrink-0 shadow-xs select-none border border-indigo-100">
                                                <span x-text="selectedUser ? selectedUser.name.substring(0,2).toUpperCase() : 'US'"></span>
                                            </div>
                                        </template>
                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-sm font-extrabold text-slate-900 break-words" x-text="selectedUser ? selectedUser.name : 'Detail Akun'"></h3>
                                            <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                                      :class="selectedUser && selectedUser.role === 'volunteer' ? 'bg-blue-50 text-blue-700' : 'bg-indigo-50 text-[#4F46E5]'"
                                                      x-text="selectedUser ? selectedUser.role_label : ''"></span>
                                                <span class="text-[11px] text-slate-400" x-text="selectedUser ? selectedUser.joined_at : ''"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Body Modal -->
                                <div class="p-5 space-y-3 text-xs flex-1 overflow-y-auto overscroll-y-contain min-h-0">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/90 p-3.5 rounded-2xl border border-slate-200/70">
                                        <div class="min-w-0">
                                            <span class="text-slate-400 font-semibold text-[11px]">Alamat Email</span>
                                            <p class="font-bold text-slate-800 text-xs mt-0.5 break-all" x-text="selectedUser ? selectedUser.email : '-'"></p>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-slate-400 font-semibold text-[11px]">Nomor WhatsApp/Kontak</span>
                                            <p class="font-bold text-slate-800 text-xs mt-0.5" x-text="selectedUser ? selectedUser.phone : '-'"></p>
                                        </div>
                                    </div>

                                    <!-- Detail untuk Crew -->
                                    <template x-if="selectedUser && selectedUser.role === 'volunteer' && selectedUser.details">
                                        <div class="space-y-2.5">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/90 p-3.5 rounded-2xl border border-slate-200/70">
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Asal Institusi / Kampus</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.institution"></p>
                                                </div>
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Kota Domisili</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.city"></p>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-slate-400 font-semibold text-[11px]">Bio / Pengantar Singkat</span>
                                                <p class="text-slate-700 mt-0.5 leading-relaxed" x-text="selectedUser.details.bio"></p>
                                            </div>
                                            <div>
                                                <span class="text-slate-400 font-semibold text-[11px]">Keahlian & Minat</span>
                                                <p class="font-semibold text-slate-800 mt-0.5" x-text="selectedUser.details.skills"></p>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Detail untuk EO -->
                                    <template x-if="selectedUser && selectedUser.role === 'eo' && selectedUser.details">
                                        <div class="space-y-2.5">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/90 p-3.5 rounded-2xl border border-slate-200/70">
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Nama Organisasi</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.organization_name"></p>
                                                </div>
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Jenis Organisasi</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.organization_type"></p>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/90 p-3.5 rounded-2xl border border-slate-200/70">
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Penanggung Jawab (PIC)</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.pic_name"></p>
                                                </div>
                                                <div>
                                                    <span class="text-slate-400 font-semibold text-[11px]">Kontak PIC</span>
                                                    <p class="font-bold text-slate-800 mt-0.5" x-text="selectedUser.details.pic_phone"></p>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-slate-400 font-semibold text-[11px]">Deskripsi Organisasi</span>
                                                <p class="text-slate-700 mt-0.5 leading-relaxed" x-text="selectedUser.details.description"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <!-- Footer Modal -->
                                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 flex justify-end shrink-0">
                                    <button type="button"
                                            @click="closeDetailModal()"
                                            class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Konfirmasi Status (Suspend/Aktifkan) Alpine.js - Compact Anti-Scroll -->
        <template x-teleport="body">
            <div x-show="confirmModalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-50 overflow-y-auto overscroll-y-contain"
                 style="z-index: 50; display: none;"
                 @keydown.escape.window="if (!window.adminLightboxOpen && !document.querySelector('[data-admin-lightbox][data-open=\'true\']')) confirmModalOpen = false">

                <!-- Fullscreen Backdrop Overlay: Menutupi seluruh layar -->
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity z-50"
                     style="z-index: 50;"
                     @click="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; confirmModalOpen = false"
                     @mousedown.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return;"></div>

                <!-- Centering Wrapper (Safe padding p-6 sm:p-8 lg:pl-64) -->
                <div class="fixed inset-0 z-50 lg:pl-64 flex items-center justify-center p-6 sm:p-8"
                     style="z-index: 50;"
                     @click.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return; confirmModalOpen = false"
                     @mousedown.self="if (window.adminLightboxOpen || document.querySelector('[data-admin-lightbox][data-open=\'true\']')) return;">
                    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl relative border border-gray-100 text-center my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto overscroll-y-contain flex flex-col space-y-3"
                         @click.stop>

                        <!-- Icon Warning / Question -->
                        <div class="w-10 h-10 rounded-xl mx-auto flex items-center justify-center"
                             :class="targetAction === 'suspend' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600'">
                            <template x-if="targetAction === 'suspend'">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </template>
                            <template x-if="targetAction === 'activate'">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </template>
                        </div>

                        <div>
                            <h3 class="text-base font-extrabold text-gray-900" x-text="targetAction === 'suspend' ? 'Tangguhkan Akun Pengguna?' : 'Aktifkan Kembali Akun Pengguna?'"></h3>
                            <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                                Apakah Anda yakin ingin <span class="font-semibold" x-text="targetAction === 'suspend' ? 'menangguhkan akses' : 'mengaktifkan kembali akses'"></span> untuk pengguna <strong class="text-gray-900" x-text="targetUserName"></strong>?
                            </p>
                        </div>

                        <!-- Keterangan Dampak Penangguhan Akun (Compact Box) -->
                        <template x-if="targetAction === 'suspend'">
                            <div class="p-2.5 bg-rose-50/90 border border-rose-200/80 rounded-xl text-left text-xs text-rose-900 space-y-1 leading-snug shadow-2xs">
                                <p class="font-bold flex items-center gap-1.5 text-rose-950 text-[11px]">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    Peringatan Dampak Penangguhan:
                                </p>
                                <div class="space-y-0.5 text-[11px] text-rose-800 pl-4 list-disc">
                                    <p>&bull; <strong>Auto-logout</strong> dan pemblokiran sesi seketika.</p>
                                    <p>&bull; <strong>Crew:</strong> Pencabutan akses riwayat keikutsertaan event & sertifikat.</p>
                                    <p>&bull; <strong>Event Organizer:</strong> Pembekuan event operasional dan penguncian NIB.</p>
                                </div>
                            </div>
                        </template>

                        <!-- Action Buttons: pt-2 border-t -->
                        <div class="pt-2 flex items-center justify-center gap-2.5 border-t border-gray-100">
                            <button type="button"
                                    @click="confirmModalOpen = false"
                                    :disabled="isLoading"
                                    class="px-4 py-2 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed">
                                Batal
                            </button>

                            <form :action="'/admin/users/' + targetUserId + '/toggle-status'" method="POST" @submit="isLoading = true">
                                @csrf
                                <button type="submit"
                                        :disabled="isLoading"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-bold text-white rounded-xl transition-all shadow-xs disabled:opacity-80 disabled:cursor-not-allowed"
                                        :class="targetAction === 'suspend' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'">
                                    <svg x-show="isLoading" class="animate-spin -ml-1 mr-1.5 h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" x-cloak>
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span x-text="targetAction === 'suspend' ? 'Tangguhkan Akun' : 'Aktifkan Akun'"></span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </template>

    </div>

    @push('scripts')
    <script>
        function userManager() {
            return {
                detailModalOpen: false,
                confirmModalOpen: false,
                isLoading: false,
                loadingUser: false,
                userError: null,
                currentUserId: null,
                selectedUser: null,
                targetUserId: null,
                targetUserName: '',
                targetAction: 'suspend',

                openDetail(userId) {
                    this.currentUserId = userId;
                    this.loadingUser = true;
                    this.userError = null;
                    this.selectedUser = null;
                    this.detailModalOpen = true;

                    fetch('/admin/users/' + userId, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('Status HTTP ' + res.status);
                        return res.json();
                    })
                    .then(res => {
                        if (res.success && res.data) {
                            this.selectedUser = res.data;
                        } else {
                            throw new Error(res.message || 'Gagal memuat detail profil.');
                        }
                    })
                    .catch(err => {
                        console.error('Failed to load user details:', err);
                        this.userError = 'Gagal memuat rincian profil pengguna. Silakan coba lagi.';
                    })
                    .finally(() => {
                        this.loadingUser = false;
                    });
                },

                closeDetailModal() {
                    this.detailModalOpen = false;
                    setTimeout(() => {
                        this.selectedUser = null;
                        this.currentUserId = null;
                    }, 250);
                },

                confirmStatusChange(userId, userName, action) {
                    this.targetUserId = userId;
                    this.targetUserName = userName;
                    this.targetAction = action;
                    this.isLoading = false;
                    this.confirmModalOpen = true;
                }
            };
        }
    </script>
    @endpush

</x-layouts.admin>