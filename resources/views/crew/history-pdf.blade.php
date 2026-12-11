@php
    $docId = 'VOLA-RKP-'.strtoupper(substr(md5($displayName.date('Y-m-d')), 0, 10));
    $issuedAt = \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Riwayat Volunteer — {{ $displayName }} — VOLA</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Poppins', sans-serif; }
        @media print {
            @page { margin: 1cm; size: A4 portrait; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 print:bg-white text-slate-800 p-3 sm:p-8 lg:p-10 print:p-0 antialiased selection:bg-brand-200 selection:text-brand-900">

    <!-- Bilah Aksi Cetak -->
    <div class="max-w-4xl mx-auto mb-5 sm:mb-6 flex justify-between items-center gap-3 print:hidden no-print">
        <button type="button"
                onclick="if (window.history.length > 1) { window.history.back(); } else { window.close(); }"
                class="px-4 py-2 text-sm font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-all shadow-xs flex items-center gap-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali
        </button>
        <button type="button"
                onclick="window.print()"
                class="px-4 py-2 text-sm font-semibold text-white bg-brand-600 rounded-lg hover:bg-brand-700 transition-all shadow-xs flex items-center gap-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Cetak PDF
        </button>
    </div>

    <!-- Kontainer Dokumen A4 -->
    <div class="max-w-4xl mx-auto bg-white rounded-xl print:rounded-none border border-slate-200 print:border-none p-4 sm:p-8 print:p-0 shadow-sm print:shadow-none print:max-w-full relative overflow-hidden">
        <!-- Kop Dokumen -->
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-slate-200 pb-5 mb-5">
            <div class="mb-4 sm:mb-0">
                <x-vola-logo />
                <p class="mt-1 text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Portofolio Kontribusi Volunteer</p>
            </div>
            <div class="sm:text-right">
                <h1 class="text-lg font-bold text-slate-900 uppercase tracking-tight">REKAPITULASI RIWAYAT VOLUNTEER</h1>
                <p class="mt-0.5 text-xs text-slate-500">ID Dokumen: <strong class="text-slate-900 font-mono">{{ $docId }}</strong></p>
                <p class="mt-0.5 text-[11px] text-slate-500">Dicetak pada: {{ $issuedAt }} WIB</p>
            </div>
        </div>

        <!-- Identitas Pemilik Portofolio -->
        <div class="bg-slate-50/70 print:bg-transparent border border-slate-200 rounded-lg print:rounded-none p-4 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-semibold uppercase text-slate-400 tracking-wider block">Nama Volunteer</span>
                <p class="text-base font-bold text-slate-900">{{ $displayName }}</p>
            </div>
            <div class="flex flex-wrap gap-4 sm:gap-6 text-xs">
                <div>
                    <span class="text-[10px] font-semibold uppercase text-slate-400 tracking-wider block">Domisili</span>
                    <span class="font-semibold text-slate-800">{{ $displayCity }}, Indonesia</span>
                </div>
                <div>
                    <span class="text-[10px] font-semibold uppercase text-slate-400 tracking-wider block">Email</span>
                    <span class="font-semibold text-slate-800 break-all">{{ $displayEmail }}</span>
                </div>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
            <div class="bg-white border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 print:p-3">
                <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider">Total Riwayat</span>
                <h3 class="text-lg sm:text-xl font-bold text-slate-900 mt-1">{{ $totalEvents }} <span class="text-xs font-normal text-slate-500">Event</span></h3>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 print:p-3">
                <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider">Selesai &amp; Sertifikat</span>
                <h3 class="text-lg sm:text-xl font-bold text-emerald-700 mt-1">{{ $totalAccepted }} <span class="text-xs font-normal text-slate-500">Berkas</span></h3>
            </div>

            <div class="col-span-2 sm:col-span-1 bg-white border border-slate-200 rounded-lg print:rounded-none p-3.5 sm:p-4 print:p-3">
                <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider">Ragam Kategori</span>
                <h3 class="text-lg sm:text-xl font-bold text-brand-700 mt-1">{{ $totalCategories }} <span class="text-xs font-normal text-slate-500">Bidang</span></h3>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Riwayat -->
        <div class="border border-slate-200 rounded-lg print:rounded-none overflow-hidden mb-6">
            <!-- Tata Letak Kartu Mobile -->
            <div class="sm:hidden print:hidden divide-y divide-slate-100">
                @forelse($allHistories as $index => $event)
                    <div class="p-3.5 space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900">{{ $index + 1 }}. {{ $event['event_title'] }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $event['organizer'] }} &bull; {{ $event['category'] }}</div>
                            </div>
                            <span class="shrink-0 inline-flex items-center justify-center px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider border {{ $event['status'] === 'accepted' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                {{ $event['status_label'] }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1 text-[11px] text-slate-600">
                            <div><span class="text-slate-400">Posisi:</span> <strong class="text-slate-800">{{ $event['position'] }}</strong></div>
                            <div><span class="text-slate-400">Tanggal:</span> {{ $event['date'] }}</div>
                            <div class="col-span-2"><span class="text-slate-400">Lokasi:</span> {{ $event['location'] }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-6 px-4 text-center text-xs text-slate-500">
                        Belum ada riwayat pengalaman volunteer yang tercatat.
                    </div>
                @endforelse
            </div>

            <div class="hidden sm:block print:block overflow-x-auto print:overflow-visible">
                <table class="w-full text-left border-collapse text-xs print:text-[11px]">
                    <thead>
                        <tr class="bg-slate-50 print:bg-transparent text-slate-600 border-b border-slate-200">
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider w-10 text-center">No</th>
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider">Event &amp; Penyelenggara</th>
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider">Posisi</th>
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider">Tanggal</th>
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider">Lokasi</th>
                            <th class="py-2.5 px-3 font-semibold uppercase tracking-wider text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 print:divide-slate-200">
                        @forelse($allHistories as $index => $event)
                            <tr>
                                <td class="py-3 px-3 text-center font-semibold text-slate-500">{{ $index + 1 }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900">{{ $event['event_title'] }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $event['organizer'] }} &bull; {{ $event['category'] }}</div>
                                </td>
                                <td class="py-3 px-3 font-semibold text-slate-700">{{ $event['position'] }}</td>
                                <td class="py-3 px-3 text-slate-600 whitespace-nowrap">{{ $event['date'] }}</td>
                                <td class="py-3 px-3 text-slate-600">{{ $event['location'] }}</td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider border {{ $event['status'] === 'accepted' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                        {{ $event['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-500">
                                    Belum ada riwayat pengalaman volunteer yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Catatan Verifikasi & Tanda Tangan -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-6 pt-2">
            <div class="max-w-md bg-slate-50/80 border border-slate-200/80 rounded-lg p-3.5 text-[11px] text-slate-600 leading-relaxed">
                <p class="font-bold text-slate-800 mb-1">Catatan Verifikasi Sertifikat</p>
                <p>Sertifikat resmi untuk setiap kegiatan berstatus <strong>Selesai</strong> dapat dicetak atau diunduh secara terpisah melalui menu <strong>Riwayat Pengalaman</strong> di portal VOLA.</p>
            </div>

            <div class="text-center sm:text-right shrink-0">
                <p class="text-[11px] text-slate-500 mb-10">Indonesia, {{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</p>
                <div class="border-t border-slate-300 pt-1.5 min-w-[180px]">
                    <p class="text-xs font-bold text-brand-700">VOLA Platform</p>
                    <p class="text-[10px] text-slate-500">Sistem Terverifikasi Otomatis</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
