@php
    $certHash = strtoupper(substr(md5($event['id'].$displayName), 0, 12));
    $certId = 'VOLA-CERT-'.$certHash;

    $now = \Carbon\Carbon::now('Asia/Jakarta')->locale('id');
    $issuedAt = $now->translatedFormat('d F Y, H:i');
    $year = $now->format('Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Volunteer — {{ $displayName }} — VOLA</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Poppins', sans-serif; }
        @media print {
            @page { margin: 0; size: A4 landscape; }
            html, body {
                width: 297mm;
                height: 210mm;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden;
                background: #ffffff !important;
            }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 print:bg-white text-slate-800 p-3 sm:p-8 print:p-0 antialiased selection:bg-brand-200 selection:text-brand-900">

    <!-- Bilah Aksi Cetak -->
    <div class="max-w-5xl mx-auto mb-5 flex justify-between items-center gap-3 print:hidden no-print">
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

    <!-- Bingkai Sertifikat A4 Landscape -->
    <div class="max-w-5xl print:max-w-none print:w-[297mm] print:h-[210mm] mx-auto bg-white shadow-lg print:shadow-none">
        <div class="w-full h-full border-[6px] border-brand-600 p-2 sm:p-2.5 bg-white box-border flex flex-col">
            <!-- Bingkai Dalam -->
            <div class="relative flex-1 border border-amber-400/85 px-4 py-5 sm:px-12 sm:py-8 overflow-hidden flex flex-col justify-between">
                <!-- Hiasan Latar Sudut Halus -->
                <div class="pointer-events-none absolute -top-20 -right-20 w-64 h-64 rounded-full bg-indigo-100/45 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-20 w-64 h-64 rounded-full bg-amber-100/45 blur-2xl" aria-hidden="true"></div>

                <!-- Ornamen Sudut -->
                <svg class="pointer-events-none absolute top-2.5 left-2.5 w-8 h-8 text-brand-600/80" viewBox="0 0 32 32" fill="none">
                    <path d="M2 24V2h22M6 18V6h12" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
                </svg>
                <svg class="pointer-events-none absolute top-2.5 right-2.5 w-8 h-8 text-brand-600/80" viewBox="0 0 32 32" fill="none">
                    <path d="M30 24V2H8M26 18V6H14" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
                </svg>
                <svg class="pointer-events-none absolute bottom-2.5 left-2.5 w-8 h-8 text-amber-500/80" viewBox="0 0 32 32" fill="none">
                    <path d="M2 8v22h22M6 14v12h12" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
                </svg>
                <svg class="pointer-events-none absolute bottom-2.5 right-2.5 w-8 h-8 text-amber-500/80" viewBox="0 0 32 32" fill="none">
                    <path d="M30 8v22H8M26 14v12H14" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
                </svg>

                <!-- Watermark Emblem -->
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-[0.03]" aria-hidden="true">
                    <svg class="w-80 h-80 text-brand-600" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2l2.9 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l7.1-1.01L12 2z"/>
                    </svg>
                </div>

                <!-- Header Kop Sertifikat -->
                <div class="relative z-10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-4 border-b border-slate-200/80">
                    <div>
                        <x-vola-logo />
                        <p class="mt-0.5 text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Platform Kolaborasi Crew &amp; Event Indonesia</p>
                    </div>
                    <div class="sm:text-right">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[10px] font-bold uppercase tracking-widest">
                            Official Certificate
                        </span>
                        <p class="text-[11px] font-mono font-bold text-slate-600 mt-1">{{ $certId }}</p>
                    </div>
                </div>

                <!-- Judul Sertifikat & Nama Penerima -->
                <div class="relative z-10 text-center py-4">
                    <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-amber-600">Sertifikat Penghargaan</p>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mt-1">
                        CERTIFICATE OF SERVICE
                    </h1>
                    <div class="w-24 h-1 mx-auto mt-2.5 rounded-full bg-gradient-to-r from-brand-600 via-indigo-500 to-amber-500"></div>

                    <p class="text-xs text-slate-500 uppercase tracking-widest mt-5">Diberikan Dengan Bangga Kepada</p>
                    <h2 class="text-xl sm:text-4xl font-extrabold text-brand-700 mt-1.5 tracking-tight break-words">
                        {{ $displayName }}
                    </h2>
                    <div class="max-w-md mx-auto border-b border-slate-300 mt-2"></div>

                    <p class="max-w-2xl mx-auto text-xs sm:text-sm text-slate-600 leading-relaxed mt-4">
                        Sebagai bentuk apresiasi atas dedikasi, kontribusi, dan kerja sama profesional sebagai
                        <strong class="text-brand-700">{{ $event['position'] }}</strong> dalam menyukseskan acara
                        <strong class="text-slate-900">{{ $event['event_title'] }}</strong> yang diselenggarakan oleh
                        <strong class="text-slate-900">{{ $event['organizer'] }}</strong>.
                    </p>
                </div>

                <!-- Ringkasan Kegiatan -->
                <div class="relative z-10 grid grid-cols-2 sm:grid-cols-4 gap-3 my-2">
                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-lg px-3 py-2.5 text-center">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block">Tanggal Event</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block">{{ $event['date'] }}</span>
                    </div>
                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-lg px-3 py-2.5 text-center">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block">Lokasi</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block truncate">{{ $event['location'] }}</span>
                    </div>
                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-lg px-3 py-2.5 text-center">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block">Kategori</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block">{{ $event['category'] }}</span>
                    </div>
                    <div class="bg-slate-50/90 border border-slate-200/80 rounded-lg px-3 py-2.5 text-center">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block">ID Sertifikat</span>
                        <span class="text-[11px] font-mono font-bold text-brand-700 mt-0.5 block">{{ $certId }}</span>
                    </div>
                </div>

                <!-- Tanda Tangan & Stempel Verifikasi -->
                <div class="relative z-10 grid grid-cols-1 sm:grid-cols-3 print:grid-cols-3 gap-5 sm:gap-4 items-center pt-3">
                    <div class="text-center px-2">
                        <p class="text-[10px] text-slate-400 mb-5 sm:mb-7 print:mb-7">Penyelenggara Resmi,</p>
                        <div class="border-t border-slate-300 pt-1.5">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $event['organizer'] }}</p>
                            <p class="text-[10px] text-slate-500">Event Organizer</p>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-center">
                        <div class="w-20 h-20 rounded-full border-2 border-amber-400 bg-gradient-to-br from-amber-50 via-white to-indigo-50 flex flex-col items-center justify-center shadow-xs">
                            <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span class="text-[9px] font-extrabold tracking-widest text-brand-700 mt-0.5">VERIFIED</span>
                            <span class="text-[9px] font-bold text-slate-500">{{ $year }}</span>
                        </div>
                    </div>

                    <div class="text-center px-2">
                        <p class="text-[10px] text-slate-400 mb-7">Diterbitkan &amp; Diverifikasi oleh,</p>
                        <div class="border-t border-slate-300 pt-1.5">
                            <p class="text-xs font-bold text-slate-900">VOLA Platform</p>
                            <p class="text-[10px] text-slate-500">Sistem Verifikasi Digital</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
