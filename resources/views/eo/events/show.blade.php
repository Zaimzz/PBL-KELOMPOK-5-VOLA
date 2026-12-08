<x-layouts.eo :title="$event->title.' — Vola'">
    @php
        $totalQuota = (int) $event->positions->sum('quota');
        $totalAccepted = (int) $event->positions->sum('accepted_applications_count');
        $totalApplicants = (int) $event->positions->sum('applications_count');
    @endphp

    <div class="space-y-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs sm:text-sm text-gray-500">
            <a href="{{ route('eo.events.index') }}" class="hover:text-brand-600 font-medium transition-colors">Event Saya</a>
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="text-slate-900 font-semibold truncate max-w-xs sm:max-w-md">{{ $event->title }}</span>
        </nav>

        {{-- Header Card --}}
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-start gap-4 min-w-0">
                    @if ($event->poster_path)
                        <div class="w-full sm:w-28 h-36 sm:h-28 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200/80 shrink-0">
                            <img src="{{ $event->poster_thumb_url }}" alt="Poster {{ $event->title }}" class="w-full h-full object-cover" width="200" height="200">
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <x-badge-status :status="$event->status->value" />
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                {{ $event->category?->name ?? 'Umum' }}
                            </span>
                            @if ($event->city)
                                <span class="text-xs text-gray-500">&bull; {{ $event->city }}</span>
                            @endif
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug">{{ $event->title }}</h1>

                        @if ($event->status->value === 'rejected' && $event->rejection_reason)
                            <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-xl max-w-xl">
                                <p class="text-xs sm:text-sm text-red-700"><strong>Alasan Penolakan Admin:</strong> {{ $event->rejection_reason }}</p>
                            </div>
                        @endif
                        @if ($event->status->value === 'pending_review')
                            <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-xl max-w-xl text-xs sm:text-sm text-amber-800">
                                Event ini sedang dalam proses review admin dan tidak dapat diedit.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @if (in_array($event->status->value, ['active', 'closed', 'finished'], true))
                        <a href="{{ route('eo.applicants.index', ['event_id' => $event->id]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50 text-brand-700 border border-indigo-200 text-xs sm:text-sm font-semibold rounded-xl hover:bg-indigo-100 transition-colors">
                            Pendaftar ({{ $totalApplicants }})
                        </a>
                        <a href="{{ route('eo.crew.index', ['event_id' => $event->id]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs sm:text-sm font-semibold rounded-xl hover:bg-emerald-100 transition-colors">
                            Crew ({{ $totalAccepted }})
                        </a>
                    @endif

                    @if ($event->status->value === 'awaiting_payment' && Route::has('eo.billing.index'))
                        <a href="{{ route('eo.billing.index', ['event_id' => $event->id]) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 bg-orange-500 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-orange-600 transition-colors">
                            Bayar Sekarang
                        </a>
                    @endif

                    @can('update', $event)
                        <a href="{{ route('eo.events.edit', $event) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-brand-700 transition-colors">
                            Edit Rincian
                        </a>
                    @endcan

                    @can('submit', $event)
                        <form action="{{ route('eo.events.submit', $event) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Kirim event ini untuk review admin?')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-emerald-700 transition-colors">
                                {{ $event->status->value === 'rejected' ? 'Submit Ulang untuk Review' : 'Kirim untuk Review' }}
                            </button>
                        </form>
                    @endcan

                    @can('close', $event)
                        <form action="{{ route('eo.events.close', $event) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Tutup pendaftaran event ini? Pendaftar baru tidak akan bisa melamar.')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-700 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-amber-800 transition-colors">
                                Tutup Rekrutmen
                            </button>
                        </form>
                    @endcan

                    @can('finish', $event)
                        <form action="{{ route('eo.events.finish', $event) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Tandai event ini sebagai selesai?')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-700 text-white text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-800 transition-colors">
                                Tandai Selesai
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            {{-- LEFT --}}
            <div class="xl:col-span-2 space-y-6">
                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Deskripsi Event</h2>
                    <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">{{ $event->description ?: 'Belum ada deskripsi.' }}</p>
                </div>

                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Posisi Crew</h2>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $event->positions->count() }} posisi &bull; total kuota {{ $totalQuota }} crew</p>
                        </div>
                    </div>

                    @if ($event->positions->isEmpty())
                        <p class="text-sm text-gray-500">Belum ada posisi untuk event ini.</p>
                    @else
                        <div class="flex flex-col gap-3">
                            @foreach ($event->positions as $position)
                                @php
                                    $posAccepted = (int) ($position->accepted_applications_count ?? 0);
                                    $posApplicants = (int) ($position->applications_count ?? 0);
                                    $posPct = $position->quota > 0 ? min(100, (int) round(($posAccepted / $position->quota) * 100)) : 0;
                                @endphp
                                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-slate-900">{{ $position->name }}</p>
                                            @if ($position->category)
                                                <p class="text-xs text-gray-500 mt-0.5">{{ $position->category }}</p>
                                            @endif
                                            @if ($position->description)
                                                <p class="text-sm text-gray-600 mt-1.5">{{ $position->description }}</p>
                                            @endif
                                        </div>
                                        <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700">
                                            Kuota {{ $position->quota }}
                                        </span>
                                    </div>
                                    @if (in_array($event->status->value, ['active', 'closed', 'finished'], true))
                                        <div class="mt-3 pt-2.5 border-t border-slate-200/70">
                                            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                                                <span>Terisi {{ $posAccepted }} / {{ $position->quota }}</span>
                                                <span>{{ $posApplicants }} pendaftar</span>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                                <div class="h-full rounded-full bg-brand-600" style="width: {{ $posPct }}%"></div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- RIGHT --}}
            <div class="space-y-6">
                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Detail Event</h2>
                    <dl class="space-y-3.5 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Tanggal</dt>
                            <dd class="text-slate-900 font-semibold mt-1">
                                @if ($event->start_date)
                                    {{ $event->start_date->translatedFormat('d F Y') }}
                                    @if ($event->end_date && $event->end_date->ne($event->start_date))
                                        – {{ $event->end_date->translatedFormat('d F Y') }}
                                    @endif
                                @else
                                    Belum ditentukan
                                @endif
                            </dd>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Waktu</dt>
                            <dd class="text-slate-900 font-semibold mt-1">
                                {{ $event->start_time ?: '—' }}{{ $event->end_time ? ' – '.$event->end_time : '' }}
                            </dd>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Batas Pendaftaran</dt>
                            <dd class="text-slate-900 font-semibold mt-1">
                                {{ $event->registration_deadline?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}
                            </dd>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Lokasi</dt>
                            <dd class="text-slate-900 font-semibold mt-1">{{ $event->location ?: 'Belum ditentukan' }}</dd>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Info Kontak</dt>
                            <dd class="text-slate-900 font-semibold mt-1">{{ $event->contact_info ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-400 uppercase tracking-wider">PIC</dt>
                            <dd class="text-slate-900 font-semibold mt-1">
                                {{ $event->pic_name ?: '—' }}
                                @if ($event->pic_phone)
                                    <span class="text-gray-500 font-normal">({{ $event->pic_phone }})</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                @if ($event->benefits)
                    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-5 sm:p-6">
                        <h2 class="text-base font-bold text-slate-900 mb-3">Benefit Crew</h2>
                        <ul class="space-y-2 text-sm text-gray-700">
                            @foreach ($event->benefits as $benefit)
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <span>{{ $benefit }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @can('delete', $event)
                    <div class="bg-white border border-red-200/80 rounded-2xl shadow-sm p-5 sm:p-6">
                        <h3 class="text-sm font-bold text-red-700 mb-1.5">Zona Berbahaya</h3>
                        <p class="text-xs text-gray-500 mb-4">Menghapus event ini bersifat permanen dan tidak dapat dibatalkan.</p>
                        <form action="{{ route('eo.events.destroy', $event) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    onclick="return confirm('Yakin ingin menghapus event ini? Tindakan ini tidak dapat dibatalkan.')"
                                    class="w-full py-2.5 text-sm font-semibold text-red-600 border border-red-200 rounded-xl hover:bg-red-50 transition-colors">
                                Hapus Event Ini
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>

    </div>
</x-layouts.eo>
