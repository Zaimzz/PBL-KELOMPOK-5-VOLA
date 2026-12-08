<x-layouts.eo title="Event Saya — Vola">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Event Saya</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola seluruh event, status kurasi, kuota posisi, dan publikasi Anda.</p>
            </div>
            <a href="{{ route('eo.events.create') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 shadow-sm shadow-brand-600/20 transition-all active:scale-95 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat Event
            </a>
        </div>

        @if (! $organizerProfile)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200">
                <p class="text-sm text-amber-900">
                    Profil organisasi Anda belum dibuat. Silakan lengkapi
                    <a href="{{ route('eo.organization') }}" class="font-bold underline">Profil Organisasi</a>
                    terlebih dahulu.
                </p>
                <a href="{{ route('eo.organization') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold hover:bg-amber-700 shrink-0">
                    Lengkapi Profil
                </a>
            </div>
        @endif

        {{-- Status Filter Pill Tabs --}}
        @php
            $totalAllEvents = array_sum($statusCounts ?? []);
            $statusTabs = [
                null => ['label' => 'Semua', 'count' => $totalAllEvents],
                'draft' => ['label' => 'Draft', 'count' => $statusCounts['draft'] ?? 0],
                'pending_review' => ['label' => 'Menunggu Review', 'count' => $statusCounts['pending_review'] ?? 0],
                'awaiting_payment' => ['label' => 'Menunggu Bayar', 'count' => $statusCounts['awaiting_payment'] ?? 0],
                'active' => ['label' => 'Aktif', 'count' => $statusCounts['active'] ?? 0],
                'rejected' => ['label' => 'Ditolak', 'count' => $statusCounts['rejected'] ?? 0],
                'closed' => ['label' => 'Ditutup', 'count' => $statusCounts['closed'] ?? 0],
                'finished' => ['label' => 'Selesai', 'count' => $statusCounts['finished'] ?? 0],
            ];
        @endphp

        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach ($statusTabs as $value => $tab)
                @php
                    $isActiveTab = ($statusFilter === $value) || ($value === null && $statusFilter === null);
                @endphp
                <a href="{{ route('eo.events.index', $value ? ['status' => $value] : []) }}"
                   class="inline-flex items-center gap-2 shrink-0 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-all whitespace-nowrap
                          {{ $isActiveTab
                              ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-brand-600/20'
                              : 'bg-white text-slate-600 border-slate-200/90 hover:border-indigo-200 hover:text-brand-700 hover:bg-indigo-50/40' }}">
                    <span>{{ $tab['label'] }}</span>
                    @if ($tab['count'] > 0 || $value === null)
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold
                                     {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ $tab['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Events List --}}
        @if ($events->isEmpty())
            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6">
                <x-empty-state
                    title="Belum ada event"
                    description="{{ $statusFilter ? 'Tidak ada event dengan status ini.' : 'Mulai dengan membuat event pertama Anda.' }}"
                >
                    <x-slot name="action">
                        <a href="{{ route('eo.events.create') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Buat Event Baru
                        </a>
                    </x-slot>
                </x-empty-state>
            </div>
        @else
            <div class="flex flex-col gap-4">
                @foreach ($events as $event)
                    @php
                        $status = $event->status->value;
                        $totalQuota = (int) $event->positions->sum('quota');
                        $acceptedCount = (int) ($event->accepted_applications_count ?? 0);
                        $applicantsCount = (int) ($event->applications_count ?? 0);
                        $quotaPercent = $totalQuota > 0 ? min(100, (int) round(($acceptedCount / $totalQuota) * 100)) : 0;
                    @endphp
                    <div class="group bg-white border border-slate-200/90 rounded-2xl shadow-sm overflow-hidden transition-all duration-200 hover:border-indigo-200 hover:shadow-md">
                        <div class="flex flex-col sm:flex-row items-stretch">
                            {{-- Poster --}}
                            <div class="h-44 sm:h-auto sm:w-52 shrink-0 bg-slate-100 overflow-hidden relative">
                                @if ($event->poster_path)
                                    <img src="{{ $event->poster_thumb_url }}"
                                         @if ($event->poster_srcset)
                                             srcset="{{ $event->poster_srcset }}"
                                             sizes="(min-width: 640px) 208px, 100vw"
                                         @endif
                                         alt="Poster {{ $event->title }}"
                                         width="400" height="300"
                                         loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                         fetchpriority="{{ $loop->first ? 'high' : 'auto' }}"
                                         decoding="async"
                                         onerror="this.onerror=null;this.src='{{ asset('images/event-placeholder.svg') }}'"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center min-h-[140px] gap-2 text-slate-400">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span class="text-xs font-medium">Tanpa Poster</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Content --}}
                            <div class="flex-1 p-5 sm:p-6 flex flex-col justify-between gap-4 min-w-0">
                                <div>
                                    {{-- Status & Category --}}
                                    <div class="flex items-center gap-2 flex-wrap mb-2.5">
                                        <x-badge-status :status="$status" />
                                        @if ($event->category)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                                {{ $event->category->name }}
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Title --}}
                                    <h2 class="font-bold text-slate-900 text-base sm:text-lg leading-snug truncate">{{ $event->title }}</h2>

                                    {{-- Meta info --}}
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2 text-xs sm:text-sm text-gray-500">
                                        @if ($event->start_date)
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                                {{ $event->start_date->translatedFormat('d M Y') }}
                                                @if ($event->end_date && $event->end_date->ne($event->start_date))
                                                    – {{ $event->end_date->translatedFormat('d M Y') }}
                                                @endif
                                            </span>
                                        @endif
                                        @if ($event->location)
                                            <span class="inline-flex items-center gap-1.5 max-w-xs truncate">
                                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                </svg>
                                                <span class="truncate">{{ $event->location }}</span>
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            {{ $event->positions->count() }} Posisi{{ $totalQuota > 0 ? ' • '.$totalQuota.' Kuota' : '' }}
                                        </span>
                                    </div>

                                    {{-- Quota & Applicants progress for published/ongoing/completed events --}}
                                    @if (in_array($status, ['active', 'closed', 'finished'], true) && $totalQuota > 0)
                                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-100 max-w-md">
                                            <div class="flex items-center justify-between text-xs mb-1.5">
                                                <span class="font-semibold text-slate-700">Kuota Terisi: {{ $acceptedCount }} / {{ $totalQuota }} crew</span>
                                                <span class="text-slate-500">{{ $applicantsCount }} pendaftar</span>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                                <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $quotaPercent }}%"></div>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Rejection reason --}}
                                    @if ($status === 'rejected' && $event->rejection_reason)
                                        <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-xl">
                                            <p class="text-xs text-red-700"><strong>Alasan Penolakan:</strong> {{ $event->rejection_reason }}</p>
                                        </div>
                                    @endif
                                </div>

                                {{-- Actions based on Policy --}}
                                <div class="flex items-center gap-2 flex-wrap pt-3 border-t border-slate-100">
                                    @if ($status === 'awaiting_payment' && Route::has('eo.billing.index'))
                                        <a href="{{ route('eo.billing.index', ['event_id' => $event->id]) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-orange-500 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-orange-600 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                            Bayar Sekarang
                                        </a>
                                    @endif

                                    @can('update', $event)
                                        <a href="{{ route('eo.events.edit', $event) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-brand-700 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Edit Rincian
                                        </a>
                                    @endcan

                                    @can('submit', $event)
                                        <form action="{{ route('eo.events.submit', $event) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    onclick="return confirm('Kirim event untuk review admin?')"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-emerald-700 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                {{ $status === 'rejected' ? 'Submit Ulang' : 'Kirim untuk Review' }}
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $event)
                                        <form action="{{ route('eo.events.destroy', $event) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    onclick="return confirm('Hapus event ini secara permanen?')"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-red-600 text-xs sm:text-sm font-semibold rounded-xl hover:bg-red-50 transition-colors border border-red-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan

                                    @can('close', $event)
                                        <form action="{{ route('eo.events.close', $event) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    onclick="return confirm('Tutup pendaftaran event ini? Pendaftar baru tidak akan bisa melamar.')"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-700 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-amber-800 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                </svg>
                                                Tutup Rekrutmen
                                            </button>
                                        </form>
                                    @endcan

                                    @can('finish', $event)
                                        <form action="{{ route('eo.events.finish', $event) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    onclick="return confirm('Tandai event ini sebagai selesai?')"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-700 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-800 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2z"/>
                                                </svg>
                                                Tandai Selesai
                                            </button>
                                        </form>
                                    @endcan

                                    @if (in_array($status, ['pending_review', 'awaiting_payment', 'active', 'closed', 'finished'], true))
                                        <a href="{{ route('eo.events.show', $event) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-200 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Lihat Detail
                                        </a>
                                    @endif

                                    @if ($status === 'pending_review')
                                        <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg">Terkunci selama review</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="pt-2">
                {{ $events->links() }}
            </div>
        @endif

    </div>
</x-layouts.eo>
