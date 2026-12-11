@php
    $statusValue = $payment->status instanceof \App\Enums\PaymentStatus
        ? $payment->status->value
        : (string) $payment->status;

    $invoiceStatusBadge = match ($statusValue) {
        'paid' => ['label' => 'LUNAS', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'pending' => ['label' => 'MENUNGGU BAYAR', 'class' => 'bg-orange-50 text-orange-700 border-orange-200'],
        'expired' => ['label' => 'KEDALUWARSA', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
        'failed' => ['label' => 'GAGAL', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
        default => ['label' => 'DIBATALKAN', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
    };

    $packageName = $package['name'] ?? ($payment->package_name ? ucfirst(str_replace('_', ' ', $payment->package_name)) : 'Layanan Vola');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $payment->invoice_number }} — Event Organizer</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Poppins', sans-serif; }
        @media print {
            @page { margin: 1cm; size: portrait; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 print:bg-white text-slate-800 p-3 sm:p-8 lg:p-10 print:p-0 antialiased selection:bg-brand-200 selection:text-brand-900">

    {{-- Bar Aksi Cetak (Tersembunyi Saat Print) --}}
    <div class="max-w-4xl mx-auto mb-4 sm:mb-6 flex flex-wrap justify-between items-center gap-2 sm:gap-3 print:hidden no-print">
        <a href="{{ $backNavigation['url'] ?? route('eo.billing.index') }}"
           onclick="if (window.opener && window.history.length <= 1) { window.close(); return false; }"
           class="px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-all shadow-xs inline-flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-brand-600 rounded-lg hover:bg-brand-700 transition-all shadow-xs inline-flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak PDF</span>
            </button>
        </div>
    </div>

    {{-- Kartu Utama Invoice --}}
    <div class="max-w-4xl mx-auto bg-white rounded-xl print:rounded-none border border-slate-200 print:border-none p-4 sm:p-8 print:p-0 shadow-sm print:shadow-none print:max-w-full relative overflow-hidden">

        {{-- Kop Dokumen VOLA --}}
        <div class="flex flex-wrap justify-between items-start gap-4 border-b border-slate-200 pb-4 sm:pb-5 mb-5 sm:mb-6">
            <div class="min-w-0">
                <x-vola-logo />
                <p class="mt-1 text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Platform Kolaborasi Crew &amp; Event Indonesia</p>
            </div>
            <div class="min-w-0 sm:text-right print:text-right">
                <h1 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight">INVOICE RESMI</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Nomor Invoice: <strong class="text-slate-900 font-mono break-all sm:break-normal">#{{ $payment->invoice_number }}</strong>
                </p>
                <div class="mt-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border whitespace-nowrap {{ $invoiceStatusBadge['class'] }}">
                        {{ $invoiceStatusBadge['label'] }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Metadata (Ditagihkan Kepada & Rincian Transaksi) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-3.5 sm:gap-4 mb-5 sm:mb-6">
            <div class="bg-white border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 print:p-3 min-w-0">
                <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider">Ditagihkan Kepada:</span>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 mt-1 break-words">{{ $payment->event?->organizer?->organization_name ?? 'Penyelenggara Event' }}</h2>
                <div class="text-xs text-slate-600 mt-2 space-y-1">
                    <p class="break-words"><span class="text-slate-400">Nama PIC:</span> <strong class="text-slate-800">{{ $payment->event?->organizer?->pic_name ?? '-' }}</strong></p>
                    <p class="break-words"><span class="text-slate-400">Kontak:</span> <span class="text-slate-800">{{ $payment->event?->organizer?->pic_phone ?? '-' }}</span></p>
                    <p class="break-words"><span class="text-slate-400">Domisili / Kota:</span> <span class="text-slate-800">{{ $payment->event?->organizer?->city ?? 'Indonesia' }}</span></p>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 print:p-3 min-w-0">
                <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider">Rincian Transaksi:</span>
                <div class="text-xs text-slate-600 mt-2 space-y-1.5">
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-400 shrink-0">Tanggal Terbit:</span>
                        <strong class="text-slate-900 text-right min-w-0 break-words print:whitespace-nowrap">{{ $payment->created_at->translatedFormat('d F Y, H:i') }} WIB</strong>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-400 shrink-0">Metode Bayar:</span>
                        <strong class="text-slate-900 text-right min-w-0 break-words">{{ $payment->payment_type ? strtoupper(str_replace('_', ' ', $payment->payment_type)) : '—' }}</strong>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-slate-400 shrink-0">Order ID:</span>
                        <strong class="text-slate-900 font-mono text-right min-w-0 break-all">{{ $payment->midtrans_order_id }}</strong>
                    </div>
                    @if ($payment->paid_at)
                        <div class="flex justify-between items-start gap-3 pt-1 border-t border-slate-100">
                            <span class="text-slate-400 shrink-0">Waktu Lunas:</span>
                            <strong class="text-emerald-700 text-right min-w-0 break-words print:whitespace-nowrap">{{ $payment->paid_at->translatedFormat('d F Y, H:i') }} WIB</strong>
                        </div>
                    @elseif ($payment->expired_at && $statusValue === 'pending')
                        <div class="flex justify-between items-start gap-3 pt-1 border-t border-slate-100">
                            <span class="text-slate-400 shrink-0">Jatuh Tempo:</span>
                            <strong class="text-rose-600 text-right min-w-0 break-words print:whitespace-nowrap">{{ $payment->expired_at->translatedFormat('d F Y, H:i') }} WIB</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Rincian Layanan: Tampilan Kartu Terstruktur Khusus Mobile (Anti Terpotong) --}}
        <div class="sm:hidden print:hidden border border-slate-200 rounded-lg overflow-hidden mb-5">
            <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Rincian Layanan</span>
            </div>
            <div class="p-3.5 space-y-3">
                <div>
                    <div class="font-bold text-slate-900 text-sm">Paket Publikasi {{ $packageName }}</div>
                    <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                        Termasuk kurasi kelayakan dokumen, penayangan publik di feed crew, modul seleksi kandidat, dan analitik kuota.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100 text-xs">
                    <div class="col-span-2 min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Event Terkait</p>
                        <p class="font-semibold text-slate-900 mt-0.5 break-words">{{ $payment->event?->title ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500">{{ $payment->event?->category?->name ?? 'Kategori Umum' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Durasi</p>
                        <p class="font-semibold text-slate-700 mt-0.5">
                            {{ $payment->package_duration_days ? $payment->package_duration_days.' hari' : '—' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Jumlah</p>
                        <p class="font-bold text-slate-900 text-sm tabular-nums mt-0.5 whitespace-nowrap">
                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Rincian Layanan: Tablet, Desktop & Mode Cetak PDF --}}
        <div class="hidden sm:block print:block border border-slate-200 rounded-lg print:rounded-none overflow-x-auto print:overflow-visible mb-6">
            <table class="w-full text-left border-collapse text-xs print:text-[11px]">
                <thead>
                    <tr class="bg-slate-50 print:bg-transparent text-slate-600 border-b border-slate-200">
                        <th class="py-2.5 px-4 font-semibold uppercase tracking-wider w-[44%]">Deskripsi Layanan</th>
                        <th class="py-2.5 px-4 font-semibold uppercase tracking-wider w-[28%]">Event Terkait</th>
                        <th class="py-2.5 px-4 font-semibold uppercase tracking-wider text-center w-[12%] whitespace-nowrap">Durasi</th>
                        <th class="py-2.5 px-4 font-semibold uppercase tracking-wider text-right w-[16%] whitespace-nowrap">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 print:divide-slate-200">
                    <tr>
                        <td class="py-4 px-4 align-top break-words">
                            <div class="font-bold text-slate-900 text-sm">Paket Publikasi {{ $packageName }}</div>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                Termasuk kurasi kelayakan dokumen, penayangan publik di feed crew, modul seleksi kandidat, dan analitik kuota.
                            </p>
                        </td>
                        <td class="py-4 px-4 align-top break-words">
                            <div class="font-semibold text-slate-900 text-xs sm:text-sm">{{ $payment->event?->title ?? '-' }}</div>
                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $payment->event?->category?->name ?? 'Kategori Umum' }}</div>
                        </td>
                        <td class="py-4 px-4 text-center align-top text-slate-700 font-medium whitespace-nowrap">
                            {{ $payment->package_duration_days ? $payment->package_duration_days.' hari' : '—' }}
                        </td>
                        <td class="py-4 px-4 text-right align-top font-bold text-slate-900 whitespace-nowrap text-sm sm:text-base tabular-nums">
                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Ringkasan Total --}}
        <div class="flex justify-end mb-6 sm:mb-8">
            <div class="w-full sm:w-80 print:w-80 border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 bg-slate-50/50 print:bg-transparent">
                <div class="flex justify-between items-center gap-3 text-xs text-slate-600 pb-2">
                    <span>Subtotal:</span>
                    <span class="font-semibold text-slate-900 whitespace-nowrap tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between items-center gap-3 text-xs text-slate-600 pb-2">
                    <span>Pajak / PPN (0%):</span>
                    <span class="font-semibold text-slate-900 whitespace-nowrap tabular-nums">Rp 0</span>
                </div>
                <div class="border-t border-slate-200 pt-2.5 mt-1 flex justify-between items-center gap-3">
                    <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Total Bayar:</span>
                    <span class="text-base sm:text-lg font-extrabold text-brand-600 whitespace-nowrap tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- Footer Dokumen --}}
        <div class="border-t border-slate-200 pt-4 text-center">
            <p class="text-[10px] text-slate-400">
                Dokumen ini diterbitkan secara otomatis secara digital oleh VOLA Platform Manajemen &amp; Rekrutmen Crew Indonesia dan sah tanpa tanda tangan basah.
            </p>
        </div>
    </div>

</body>
</html>
