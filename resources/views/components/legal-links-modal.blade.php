@props(['action' => 'mendaftar'])

<div x-data="{ legalModal: null }" class="text-center text-[11px] text-gray-400 leading-relaxed px-4">
    Dengan {{ $action }}, kamu menyetujui
    <button type="button" @click="legalModal = 'terms'" class="font-semibold text-gray-600 hover:text-gray-900 underline transition-colors cursor-pointer">Ketentuan Penggunaan</button>
    dan
    <button type="button" @click="legalModal = 'privacy'" class="font-semibold text-gray-600 hover:text-gray-900 underline transition-colors cursor-pointer">Kebijakan Privasi</button>
    VOLA.

    <template x-teleport="body">
        <div x-show="legalModal !== null"
             x-cloak
             @keydown.escape.window="legalModal = null"
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 sm:p-6"
             role="dialog"
             aria-modal="true"
             style="display: none; z-index: 80;">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="legalModal = null"></div>
            <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden text-left">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <h3 class="text-base font-extrabold text-slate-900"
                        x-text="legalModal === 'terms' ? 'Ketentuan Penggunaan VOLA' : 'Kebijakan Privasi VOLA'"></h3>
                    <button type="button" @click="legalModal = null" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="p-5 max-h-[65vh] overflow-y-auto space-y-3 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    <template x-if="legalModal === 'terms'">
                        <div class="space-y-3">
                            <p>Dengan menggunakan platform <strong>VOLA</strong>, kamu menyatakan bahwa data yang diberikan benar dan dapat dipertanggungjawabkan.</p>
                            <ul class="list-disc pl-5 space-y-1.5">
                                <li><strong>Akun Crew (Relawan):</strong> Wajib mengisi profil dengan jujur, mengikuti seleksi event secara bertanggung jawab, dan mematuhi jadwal briefing/tugas yang telah disepakati bersama Event Organizer.</li>
                                <li><strong>Akun Event Organizer (EO):</strong> Wajib melengkapi dokumen verifikasi organisasi yang sah, menyajikan informasi event, kuota, dan benefit secara transparan, serta tidak memungut biaya pendaftaran relawan.</li>
                                <li><strong>Moderasi Platform:</strong> Admin VOLA berhak meninjau, menolak, atau menangguhkan akun maupun konten yang melanggar hukum atau merugikan pengguna lain.</li>
                            </ul>
                        </div>
                    </template>
                    <template x-if="legalModal === 'privacy'">
                        <div class="space-y-3">
                            <p><strong>VOLA</strong> menghargai privasi setiap pengguna dan menjaga kerahasiaan data pribadi yang kamu berikan.</p>
                            <ul class="list-disc pl-5 space-y-1.5">
                                <li><strong>Data yang Dikumpulkan:</strong> Nama, alamat email, nomor WhatsApp, kota domisili, profil/CV relawan, serta dokumen legalitas organisasi untuk kebutuhan verifikasi EO.</li>
                                <li><strong>Penggunaan Data:</strong> Data hanya digunakan untuk operasional rekrutmen volunteer, koordinasi event, notifikasi status lamaran, dan keamanan akun.</li>
                                <li><strong>Perlindungan Data:</strong> VOLA tidak memperjualbelikan data pribadi pengguna kepada pihak ketiga dan membatasi akses dokumen hanya untuk pihak berwenang sesuai proses seleksi.</li>
                            </ul>
                        </div>
                    </template>
                </div>
                <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex justify-end">
                    <button type="button" @click="legalModal = null" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition-colors cursor-pointer">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
