@php
    $docNumber = 'VOLA/ACC/'.date('Y').'/'.str_pad((string) $application['id'], 4, '0', STR_PAD_LEFT);
    $now = \Carbon\Carbon::now('Asia/Jakarta')->locale('id');
    $issuedAt = $now->translatedFormat('d F Y, H:i');
    $year = $now->format('Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Penerimaan — {{ $application['event_title'] }} — VOLA</title>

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
        <!-- Aksen Garis Atas Resmi -->
        <div class="h-1.5 -mx-4 -mt-4 mb-5 sm:-mx-8 sm:-mt-8 sm:mb-6 print:mx-0 print:mt-0 bg-gradient-to-r from-brand-600 via-indigo-500 to-emerald-500"></div>

        <!-- Kop Surat Dokumen -->
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-slate-200 pb-5 mb-6">
            <div class="mb-4 sm:mb-0">
                <x-vola-logo />
                <p class="mt-1 text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Platform Kolaborasi Crew &amp; Event Indonesia</p>
            </div>
            <div class="sm:text-right">
                <h1 class="text-lg font-bold text-slate-900 uppercase tracking-tight">BUKTI PENERIMAAN LAMARAN</h1>
                <p class="mt-0.5 text-xs text-slate-500">Nomor Surat: <strong class="text-slate-900 font-mono">{{ $docNumber }}</strong></p>
                <div class="mt-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border bg-emerald-50 text-emerald-700 border-emerald-200">
                        DITERIMA &bull; TERVERIFIKASI
                    </span>
                </div>
            </div>
        </div>

        <!-- Pengantar -->
        <div class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6 space-y-2">
            <p>Dengan hormat,</p>
            <p>
                Melalui surat resmi ini, kami menyatakan bahwa pendaftaran volunteer atas nama
                <strong class="text-slate-900">{{ $displayName }}</strong> telah dinyatakan
                <strong class="text-emerald-700">DITERIMA</strong> oleh panitia penyelenggara.
                Dokumen ini sah digunakan sebagai bukti penerimaan resmi serta identitas penugasan di lokasi acara.
            </p>
        </div>

        <!-- Rincian Penugasan -->
        <div class="border border-slate-200 rounded-lg print:rounded-none overflow-hidden mb-6">
            <div class="bg-slate-50 px-3.5 sm:px-4 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Rincian Penugasan Volunteer</span>
                <span class="text-[11px] font-mono font-bold text-brand-700">{{ $application['crew_id'] }}</span>
            </div>

            <!-- Tata Letak Ringkas Mobile -->
            <dl class="sm:hidden print:hidden divide-y divide-slate-100 text-xs">
                <div class="px-3.5 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nama Volunteer</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $displayName }}</dd>
                </div>
                <div class="px-3.5 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nama Event</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $application['event_title'] }}</dd>
                </div>
                <div class="px-3.5 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Penyelenggara</dt>
                    <dd class="font-semibold text-brand-700 mt-0.5">{{ $application['event_organizer'] }}</dd>
                </div>
                <div class="px-3.5 py-2.5 grid grid-cols-2 gap-3">
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Posisi / Divisi</dt>
                        <dd class="font-bold text-slate-900 mt-0.5">{{ $application['position'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Kategori Event</dt>
                        <dd class="text-slate-700 mt-0.5">{{ $application['event_category'] }}</dd>
                    </div>
                </div>
                <div class="px-3.5 py-2.5 grid grid-cols-2 gap-3">
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Jadwal Pelaksanaan</dt>
                        <dd class="text-slate-700 mt-0.5">{{ $application['event_date'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Melamar</dt>
                        <dd class="text-slate-700 mt-0.5">{{ $application['applied_at'] }}</dd>
                    </div>
                </div>
                <div class="px-3.5 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Lokasi Penugasan</dt>
                    <dd class="text-slate-700 mt-0.5">{{ $application['location'] }}</dd>
                </div>
            </dl>

            <table class="hidden sm:table print:table w-full text-left border-collapse text-xs">
                <tbody class="divide-y divide-slate-100 print:divide-slate-200">
                    <tr>
                        <th class="py-2.5 px-4 w-44 font-semibold text-slate-500 bg-slate-50/50">Nama Volunteer</th>
                        <td class="py-2.5 px-4 font-bold text-slate-900">{{ $displayName }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Nama Event</th>
                        <td class="py-2.5 px-4 font-bold text-slate-900">{{ $application['event_title'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Penyelenggara</th>
                        <td class="py-2.5 px-4 font-semibold text-brand-700">{{ $application['event_organizer'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Posisi / Divisi</th>
                        <td class="py-2.5 px-4 font-bold text-slate-900">{{ $application['position'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Kategori Event</th>
                        <td class="py-2.5 px-4 text-slate-700">{{ $application['event_category'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Jadwal Pelaksanaan</th>
                        <td class="py-2.5 px-4 text-slate-700">{{ $application['event_date'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Lokasi Penugasan</th>
                        <td class="py-2.5 px-4 text-slate-700">{{ $application['location'] }}</td>
                    </tr>
                    <tr>
                        <th class="py-2.5 px-4 font-semibold text-slate-500 bg-slate-50/50">Tanggal Melamar</th>
                        <td class="py-2.5 px-4 text-slate-700">{{ $application['applied_at'] }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Instruksi Briefing -->
        <div class="bg-amber-50/75 border border-amber-200/80 rounded-lg print:rounded-none p-4 mb-8">
            <h2 class="text-xs font-bold text-amber-900 uppercase tracking-wider mb-2">Langkah Selanjutnya untuk Crew</h2>
            <ol class="text-xs text-amber-900/90 space-y-1 list-decimal pl-4 leading-relaxed">
                <li>Simpan dokumen ini dalam bentuk cetak atau PDF sebagai tanda pengenal saat registrasi ulang di lokasi.</li>
                <li>Pantau menu <strong>Event Saya</strong> di portal VOLA untuk informasi jadwal briefing dan koordinasi tim.</li>
                <li>Hadiri sesi technical meeting / briefing wajib sesuai arahan panitia penyelenggara.</li>
                <li>Pastikan nomor WhatsApp pada menu Pengaturan selalu aktif selama masa persiapan hingga acara selesai.</li>
            </ol>
        </div>

        <!-- Pengesahan Dokumen -->
        <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-6 sm:gap-8 items-end mb-2">
            <div class="text-center">
                <p class="text-[11px] text-slate-500 mb-8 sm:mb-12 print:mb-12">Mengetahui, Penyelenggara Acara</p>
                <div class="border-t border-slate-300 pt-2 mx-4">
                    <p class="text-xs font-bold text-slate-900">{{ $application['event_organizer'] }}</p>
                    <p class="text-[10px] text-slate-500">Event Organizer</p>
                </div>
            </div>
            <div class="text-center">
                <p class="text-[11px] text-slate-500 mb-8 sm:mb-12 print:mb-12">Diterbitkan secara digital pada {{ $issuedAt }} WIB</p>
                <div class="border-t border-slate-300 pt-2 mx-4">
                    <p class="text-xs font-bold text-brand-700">VOLA Platform</p>
                    <p class="text-[10px] text-slate-500">Sistem Verifikasi Otomatis</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
