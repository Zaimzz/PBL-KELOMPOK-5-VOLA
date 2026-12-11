<x-layouts.eo title="Detail Invoice {{ $payment->invoice_number }}">
@php
    $statusValue = $payment->status instanceof \App\Enums\PaymentStatus
        ? $payment->status->value
        : (string) $payment->status;
    $statusConfig = match ($statusValue) {
        'paid'      => ['label' => 'Lunas',          'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80', 'dot' => 'bg-emerald-500'],
        'pending'   => ['label' => 'Menunggu Bayar', 'class' => 'bg-orange-50 text-orange-700 border border-orange-200/80',   'dot' => 'bg-orange-500'],
        'failed'    => ['label' => 'Gagal',          'class' => 'bg-rose-50 text-rose-700 border border-rose-200/80',         'dot' => 'bg-rose-500'],
        'expired'   => ['label' => 'Kedaluwarsa',    'class' => 'bg-slate-100 text-slate-600 border border-slate-200',        'dot' => 'bg-slate-400'],
        'cancelled' => ['label' => 'Dibatalkan',     'class' => 'bg-slate-100 text-slate-500 border border-slate-200',        'dot' => 'bg-slate-400'],
        default     => ['label' => ucfirst($statusValue), 'class' => 'bg-slate-100 text-slate-600 border border-slate-200', 'dot' => 'bg-slate-400'],
    };
@endphp

<div class="w-full space-y-6">

    {{-- Navigasi Kembali Dinamis --}}
    <nav class="flex items-center">
        <a href="{{ $backNavigation['url'] ?? route('eo.billing.index') }}"
           class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
            <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>{{ $backNavigation['label'] ?? 'Kembali ke Pembayaran & Tagihan' }}</span>
        </a>
    </nav>

    {{-- Hero Ringkas Invoice Resmi --}}
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-6 sm:p-7 shadow-sm">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100/90 border border-amber-200/80 text-amber-900 text-[11px] font-bold tracking-wider uppercase">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-orange-500"></span>
                        </span>
                        <span>Invoice Publikasi Event</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $statusConfig['class'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                        <span>{{ $statusConfig['label'] }}</span>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                    Invoice Resmi <span class="font-mono text-brand-600">#{{ $payment->invoice_number }}</span>
                </h1>

                <p class="text-sm text-slate-600">
                    Untuk event <strong class="text-slate-900">{{ $payment->event?->title ?? '—' }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @php
                    $previewMenu = ($backNavigation['menu'] ?? 'billing') === 'dashboard' ? 'dashboard' : null;
                @endphp
                <a href="{{ route('eo.billing.preview', array_filter(['payment' => $payment, 'from' => 'show', 'menu' => $previewMenu])) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-600 hover:border-emerald-600 hover:text-white text-xs sm:text-sm font-bold rounded-xl shadow-2xs transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh Invoice (PDF)</span>
                </a>

                @if ($statusValue === 'pending' && $payment->snap_token)
                    <button type="button"
                            onclick="reopenSnap('{{ $payment->snap_token }}')"
                            class="lp-btn-shimmer inline-flex items-center gap-2 px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span>Bayar Sekarang</span>
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- Rincian Layanan & Info Tagihan (2 Kolom) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- KIRI (7 Kolom): Rincian Layanan & Total --}}
        <div class="lg:col-span-7 min-w-0">
            <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Rincian Layanan</h2>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <div class="border border-slate-200/85 rounded-2xl overflow-hidden">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-100">
                                    <th class="text-left px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Deskripsi Layanan</th>
                                    <th class="text-left px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Event</th>
                                    <th class="text-right px-4 py-3 font-bold text-slate-500 text-[11px] uppercase tracking-wider">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-bold text-slate-900">
                                            Paket Publikasi {{ $package['name'] ?? ucfirst(str_replace('_', ' ', $payment->package_name ?? 'Layanan Vola')) }}
                                        </p>
                                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                            @if ($payment->package_duration_days)
                                                Durasi publikasi {{ $payment->package_duration_days }} hari — termasuk penayangan publik, sistem seleksi Crew, dan analitik penerimaan.
                                            @else
                                                Biaya layanan publikasi &amp; kurasi event VOLA.
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-slate-700 font-medium">
                                        {{ $payment->event?->title ?? '—' }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Ringkasan Total --}}
                    <div class="flex justify-end">
                        <div class="w-full sm:w-72 rounded-2xl border border-indigo-100 bg-indigo-50/35 p-4 space-y-2 text-xs sm:text-sm">
                            <div class="flex justify-between text-slate-500">
                                <span>Subtotal</span>
                                <span class="font-medium text-slate-700 tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>Pajak / PPN (0%)</span>
                                <span class="font-medium text-slate-700 tabular-nums">Rp 0</span>
                            </div>
                            <div class="flex justify-between border-t border-indigo-100 pt-2.5 text-sm sm:text-base font-extrabold text-brand-600 tabular-nums">
                                <span>Total Bayar</span>
                                <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- KANAN (5 Kolom): Ditagihkan Kepada & Rincian Transaksi --}}
        <div class="lg:col-span-5 min-w-0 space-y-6">
            <section class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Informasi Penagihan</h2>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <div class="pb-4 border-b border-slate-100">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Ditagihkan Kepada</p>
                        <p class="font-bold text-slate-900 text-sm sm:text-base">{{ $payment->event?->organizer?->organization_name ?? 'Penyelenggara' }}</p>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">PIC: {{ $payment->event?->organizer?->pic_name ?? '—' }}</p>
                        <p class="text-xs sm:text-sm text-slate-500">{{ $payment->event?->organizer?->city ?? 'Indonesia' }}</p>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2.5">Rincian Transaksi</p>
                        <div class="space-y-2.5 text-xs sm:text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Tanggal Invoice</span>
                                <span class="font-semibold text-slate-800">{{ $payment->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Order ID</span>
                                <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">{{ $payment->midtrans_order_id }}</span>
                            </div>
                            @if ($payment->paid_at)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Waktu Lunas</span>
                                    <span class="font-bold text-emerald-700">{{ $payment->paid_at->translatedFormat('d M Y, H:i') }} WIB</span>
                                </div>
                            @endif
                            @if ($payment->payment_type)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Metode Pembayaran</span>
                                    <span class="font-bold text-slate-800 uppercase">{{ str_replace('_', ' ', $payment->payment_type) }}</span>
                                </div>
                            @endif
                            @if ($payment->expired_at && $statusValue === 'pending')
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Jatuh Tempo</span>
                                    <span class="font-bold text-rose-600">{{ $payment->expired_at->translatedFormat('d M Y, H:i') }} WIB</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </div>

    </div>

</div>

    @if ($statusValue === 'pending' && $payment->snap_token)
        @push('scripts')
            <script>
                const snapUrl = @json(config('services.midtrans.is_production')
                    ? 'https://app.midtrans.com/snap/snap.js'
                    : 'https://app.sandbox.midtrans.com/snap/snap.js');
                const snapClientKey = @json(config('services.midtrans.client_key'));
                let snapPromise = null;

                function loadSnap() {
                    if (typeof snap !== 'undefined') {
                        return Promise.resolve(snap);
                    }
                    if (snapPromise) {
                        return snapPromise;
                    }
                    snapPromise = new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = snapUrl;
                        script.async = true;
                        script.dataset.clientKey = snapClientKey;
                        script.onload = () => typeof snap === 'undefined'
                            ? reject(new Error('Snap gagal dimuat.'))
                            : resolve(snap);
                        script.onerror = () => reject(new Error('Snap gagal dimuat.'));
                        document.head.appendChild(script);
                    });
                    return snapPromise;
                }

                async function reopenSnap(token) {
                    try {
                        const snapClient = await loadSnap();
                        snapClient.pay(token, {
                            onSuccess: () => window.location.reload(),
                            onPending: () => window.location.reload(),
                            onError: () => {},
                            onClose: () => {},
                        });
                    } catch (e) {
                        if (typeof window.showEoNoticeModal === 'function') {
                            window.showEoNoticeModal({
                                title: 'Gagal Memuat Pembayaran',
                                message: 'Midtrans Snap belum dapat dimuat. Periksa koneksi internet Anda lalu coba lagi.',
                                tone: 'amber',
                            });
                        }
                    }
                }
            </script>
        @endpush
    @endif

</x-layouts.eo>
