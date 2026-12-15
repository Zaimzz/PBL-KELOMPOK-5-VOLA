<x-layouts.crew :title="$eventData['title']" :active-menu="$backNavigation['source'] ?? 'search'">
<div class="w-full"
     x-data="{
        selectedPositionId: null,
        activeTab: 'positions',
        showApplicationForm: false,
        selectionHint: false,
        isSubmitting: false,
        showSuccessModal: false,
        showErrorModal: false,
        modalMessage: '',
        hasAcceptedInEvent: @js(!empty($eventData['has_accepted_in_event'])),
        acceptedPositionName: @js($eventData['accepted_position_name'] ?? ''),
        dateConflictMessage: @js($eventData['date_conflict_message'] ?? ''),
        positions: {{ Js::from($positions) }},
        applicationData: {
            motivation: '',
            experience: '',
            availability: '',
            agree: false
        },
        get selectedPosition() {
            if (this.selectedPositionId === null) return null;
            return this.positions.find(p => p.id === this.selectedPositionId) || null;
        },
        selectPosition(positionId) {
            if (this.hasAcceptedInEvent) {
                return;
            }
            const target = this.positions.find(p => p.id === positionId);
            if (target && target.is_full && !target.is_applied) {
                return;
            }
            this.selectedPositionId = positionId;
            this.selectionHint = false;
            this.showApplicationForm = false;
        },
        scrollToPositions() {
            this.activeTab = 'positions';
            this.showApplicationForm = false;
            this.$nextTick(() => {
                const el = document.getElementById('positions-section');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },
        openApplicationForm() {
            if (this.hasAcceptedInEvent) {
                this.modalMessage = 'Kamu sudah diterima di event ini' + (this.acceptedPositionName ? ' pada posisi ' + this.acceptedPositionName : '') + ', sehingga tidak dapat melamar posisi lain pada event yang sama.';
                this.showErrorModal = true;
                return;
            }
            if (this.dateConflictMessage) {
                this.modalMessage = this.dateConflictMessage;
                this.showErrorModal = true;
                return;
            }
            if (this.selectedPositionId === null) {
                this.selectionHint = true;
                this.activeTab = 'positions';
                this.showApplicationForm = false;
                this.$nextTick(() => {
                    const el = document.getElementById('positions-section');
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
                return;
            }
            if (this.selectedPosition && this.selectedPosition.is_applied) {
                this.modalMessage = 'Kamu sudah melamar untuk posisi ini. Silakan pilih posisi lain jika ingin mendaftar di event ini.';
                this.showErrorModal = true;
                return;
            }
            if (this.selectedPosition && this.selectedPosition.is_full) {
                this.modalMessage = 'Kuota untuk posisi ini sudah terpenuhi. Silakan pilih posisi lain yang masih tersedia.';
                this.showErrorModal = true;
                return;
            }
            this.selectionHint = false;
            this.activeTab = 'positions';
            this.showApplicationForm = true;
            this.$nextTick(() => {
                const formEl = document.getElementById('application-form');
                if (formEl) {
                    formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },
        submitApplication(event) {
            if (!this.applicationData.agree) {
                this.modalMessage = 'Harap centang persetujuan syarat & komitmen terlebih dahulu.';
                this.showErrorModal = true;
                return;
            }

            const formEl = event?.target;
            if (typeof window.openCrewConfirmModal === 'function') {
                const posName = this.selectedPosition?.name || 'posisi terpilih';
                window.openCrewConfirmModal({
                    tone: 'emerald',
                    title: 'Ajukan Lamaran Volunteer?',
                    message: 'Kamu akan melamar sebagai ' + posName + ' pada event ' + @js($eventData['title']) + '.',
                    warning: 'Pastikan data profil, CV, dan motivasi kamu sudah benar karena lamaran yang terkirim tidak dapat dibatalkan.',
                    confirmLabel: 'Ya, Ajukan Lamaran',
                    onConfirm: () => this.executeApplicationSubmit(formEl),
                });
                return;
            }

            this.executeApplicationSubmit(formEl);
        },
        executeApplicationSubmit(formEl) {
            this.isSubmitting = true;

            const motivationVal = (this.applicationData.motivation || formEl?.elements?.motivation?.value || '').trim();
            const experienceVal = (this.applicationData.experience || formEl?.elements?.experience?.value || '').trim();

            const formData = new FormData();
            formData.append('position_id', this.selectedPositionId);
            formData.append('motivation', motivationVal);
            formData.append('experience', experienceVal);
            formData.append('availability', this.applicationData.availability);
            formData.append('agree', this.applicationData.agree ? '1' : '0');
            formData.append('_token', '{{ csrf_token() }}');

            fetch('{{ route('applications.store') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json().then(data => ({ status: response.status, body: data })))
            .then(({ body }) => {
                if (body.success) {
                    this.modalMessage = body.message;
                    this.showSuccessModal = true;

                    const pos = this.positions.find(p => p.id === this.selectedPositionId);
                    if (pos) {
                        pos.is_applied = true;
                    }

                    this.showApplicationForm = false;
                    this.selectedPositionId = null;
                    this.applicationData = { motivation: '', experience: '', availability: '', agree: false };
                } else {
                    this.modalMessage = body.message || 'Terjadi kesalahan saat mengajukan lamaran.';
                    this.showErrorModal = true;
                }
            })
            .catch(() => {
                this.modalMessage = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
                this.showErrorModal = true;
            })
            .finally(() => {
                this.isSubmitting = false;
            });
        },

        showReportModal: false,
        showReportDetailModal: false,
        showReportSuccessModal: false,
        isSubmittingReport: false,
        reportTicketNumber: '',
        existingReport: {{ Js::from($existingReport ?? null) }},
        reportReasonOpen: false,
        reportReasons: [
            'Penipuan / Ketidaksesuaian Informasi Event',
            'Perlakuan Tidak Layak / Diskriminasi',
            'Pelanggaran Keselamatan & Kesehatan Relawan',
            'Pembatalan Sepihak Tanpa Kejelasan',
            'Eksploitasi Jam Kerja / Beban Kerja Tak Wajar',
            'Penyalahgunaan Data / Privasi',
            'Lainnya'
        ],
        reportData: {
            reason: '',
            description: ''
        },
        reportErrors: {
            reason: '',
            description: '',
            evidence: ''
        },
        openReportModal() {
            if (this.existingReport && this.existingReport.is_active) {
                this.showReportDetailModal = true;
                return;
            }
            this.showReportDetailModal = false;
            this.reportReasonOpen = false;
            this.reportData = { reason: '', description: '' };
            this.reportErrors = { reason: '', description: '', evidence: '' };
            const fileInput = document.getElementById('crew-report-evidence-input');
            if (fileInput) {
                fileInput.value = '';
            }
            this.showReportModal = true;
        },
        openReportDetailModal() {
            if (!this.existingReport) {
                this.openReportModal();
                return;
            }
            this.showReportDetailModal = true;
        },
        closeReportDetailModal() {
            this.showReportDetailModal = false;
        },
        closeReportModal() {
            if (this.isSubmittingReport) {
                return;
            }
            this.reportReasonOpen = false;
            this.showReportModal = false;
            this.reportErrors = { reason: '', description: '', evidence: '' };
        },
        selectReportReason(reason) {
            this.reportData.reason = reason;
            this.reportErrors.reason = '';
            this.reportReasonOpen = false;
        },
        submitReport() {
            this.reportErrors = { reason: '', description: '', evidence: '' };
            let hasValidationError = false;

            if (!this.reportData.reason) {
                this.reportErrors.reason = 'Alasan pelaporan wajib dipilih!';
                hasValidationError = true;
            }

            const trimmedDescription = (this.reportData.description || '').trim();
            if (trimmedDescription === '') {
                this.reportErrors.description = 'Kronologi & penjelasan wajib diisi!';
                hasValidationError = true;
            } else if (trimmedDescription.length < 20) {
                this.reportErrors.description = 'Kronologi kejadian minimal 20 karakter agar laporan jelas!';
                hasValidationError = true;
            }

            if (hasValidationError) {
                return;
            }

            if (typeof window.openCrewConfirmModal === 'function') {
                window.openCrewConfirmModal({
                    tone: 'rose',
                    title: 'Kirim Laporan ke Admin?',
                    message: 'Laporan terhadap ' + @js($eventData['organizer']) + ' akan dikirim ke tim Admin VOLA untuk ditinjau.',
                    warning: 'Pastikan alasan, kronologi, dan bukti yang kamu lampirkan sudah sesuai.',
                    confirmLabel: 'Ya, Kirim Laporan',
                    onConfirm: () => this.executeReportSubmit(),
                });
                return;
            }

            this.executeReportSubmit();
        },
        executeReportSubmit() {
            this.isSubmittingReport = true;
            const formData = new FormData();
            formData.append('event_id', '{{ $eventData['id'] }}');
            @if(!empty($eventData['organizer_user_id']))
            formData.append('reported_id', '{{ $eventData['organizer_user_id'] }}');
            @endif
            formData.append('reason', this.reportData.reason);
            formData.append('description', this.reportData.description);
            const fileInput = document.getElementById('crew-report-evidence-input');
            if (fileInput && fileInput.files[0]) {
                formData.append('evidence', fileInput.files[0]);
            }
            formData.append('_token', '{{ csrf_token() }}');

            fetch('{{ route('crew.reports.store') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json().then(data => ({ status: response.status, body: data })))
            .then(({ body }) => {
                if (body.success) {
                    this.showReportModal = false;
                    this.reportTicketNumber = body.ticket_number || '';
                    this.modalMessage = body.message;
                    if (body.report) {
                        this.existingReport = body.report;
                    }
                    this.showReportSuccessModal = true;
                    this.reportData = { reason: '', description: '' };
                    this.reportErrors = { reason: '', description: '', evidence: '' };
                    const resetFileInput = document.getElementById('crew-report-evidence-input');
                    if (resetFileInput) {
                        resetFileInput.value = '';
                    }
                } else if (body.errors && (body.errors.reason || body.errors.description || body.errors.evidence)) {
                    this.reportErrors.reason = body.errors.reason ? body.errors.reason[0] : '';
                    this.reportErrors.description = body.errors.description ? body.errors.description[0] : '';
                    this.reportErrors.evidence = body.errors.evidence ? body.errors.evidence[0] : '';
                } else {
                    this.modalMessage = body.message || 'Gagal mengajukan laporan.';
                    this.showErrorModal = true;
                }
            })
            .catch(() => {
                this.modalMessage = 'Terjadi kesalahan jaringan saat mengirim laporan.';
                this.showErrorModal = true;
            })
            .finally(() => {
                this.isSubmittingReport = false;
            });
        }
     }">

    <!-- Navigasi Kembali -->
    <div class="mb-4">
        <nav class="flex items-center">
            <a href="{{ $backNavigation['url'] ?? route('search.index') }}" class="group inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-500 hover:text-brand-600 transition-colors">
                <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>{{ $backNavigation['label'] ?? 'Kembali ke Cari Event' }}</span>
            </a>
        </nav>
    </div>

    <!-- Hero Detail Event -->
    <section class="crew-reveal relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-[#FAF9FF] to-indigo-50/90 border border-indigo-100/90 p-4 sm:p-6 lg:p-7 shadow-sm mb-6">
        <div class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-12 w-64 h-64 rounded-full bg-indigo-200/25 blur-3xl lp-glow-pulse" aria-hidden="true"></div>

        <div class="relative z-10 space-y-5">
            <div class="flex flex-col md:flex-row gap-5 lg:gap-6 items-stretch">
                <!-- Poster Event -->
                <div class="w-full md:w-64 lg:w-72 shrink-0 relative rounded-2xl overflow-hidden bg-slate-100 aspect-[16/10] md:aspect-auto md:min-h-[172px] border border-indigo-100/80 shadow-xs group cursor-pointer"
                     onclick="window.openAdminLightbox('{{ $eventData['image'] }}', '{{ addslashes($eventData['title']) }}', 'Poster Event • {{ addslashes($eventData['category']) }}', 'image')"
                     title="Lihat Poster Event">
                    <img src="{{ $eventData['image'] }}"
                         alt="{{ $eventData['title'] }}"
                         class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                         onerror="this.onerror=null; this.src='{{ asset('images/event-placeholder.svg') }}'; this.parentElement.removeAttribute('onclick'); this.parentElement.removeAttribute('title'); this.parentElement.classList.remove('cursor-pointer');">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/35 via-transparent to-transparent"></div>
                    <div class="absolute top-3 left-3">
                        <span class="px-2.5 py-1 bg-slate-900/80 backdrop-blur-sm text-white text-[11px] font-bold rounded-full border border-white/20">
                            {{ $eventData['category'] }}
                        </span>
                    </div>
                </div>

                <!-- Info Utama Event -->
                <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold shadow-2xs {{ $eventData['is_registration_open'] ? 'bg-emerald-700 text-white' : 'bg-slate-700 text-white' }}">
                                    @if($eventData['is_registration_open'])
                                        <span class="relative flex h-1.5 w-1.5">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                                        </span>
                                    @endif
                                    <span>{{ $eventData['status'] }}</span>
                                </span>

                                @if($eventData['is_registration_open'])
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $eventData['days_left'] <= 7 ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-white/90 text-slate-600 border-slate-200/80' }}">
                                        <svg class="w-3.5 h-3.5 {{ $eventData['days_left'] <= 7 ? 'text-amber-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Sisa {{ $eventData['days_left'] }} Hari</span>
                                    </span>
                                @endif
                            </div>

                            <button type="button"
                                    x-show="!existingReport"
                                    style="{{ !empty($existingReport) ? 'display: none;' : '' }}"
                                    @click="openReportModal()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50/90 hover:bg-rose-100 border border-rose-200/80 text-rose-700 text-xs font-semibold transition-colors active:scale-95 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span>Laporkan EO / Event</span>
                            </button>

                            <button type="button"
                                    x-show="existingReport"
                                    style="{{ empty($existingReport) ? 'display: none;' : '' }}"
                                    aria-label="{{ !empty($existingReport) ? 'Status laporan #'.$existingReport['ticket_number'] : 'Status laporan' }}"
                                    :aria-label="existingReport ? ('Status laporan #' + existingReport.ticket_number) : 'Status laporan'"
                                    @click="openReportDetailModal()"
                                    :class="existingReport && existingReport.status === 'resolved'
                                        ? 'bg-emerald-50/90 hover:bg-emerald-100 border-emerald-200/80 text-emerald-700'
                                        : (existingReport && existingReport.status === 'rejected'
                                            ? 'bg-slate-100 hover:bg-slate-200/80 border-slate-200 text-slate-700'
                                            : 'bg-amber-50/90 hover:bg-amber-100 border-amber-200/80 text-amber-800')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-semibold transition-colors active:scale-95 cursor-pointer">
                                <svg x-show="existingReport && existingReport.is_active" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <svg x-show="existingReport && existingReport.status === 'resolved'" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <svg x-show="existingReport && existingReport.status === 'rejected'" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span x-text="existingReport && existingReport.status === 'resolved'
                                    ? 'Laporan Selesai'
                                    : (existingReport && existingReport.status === 'rejected'
                                        ? 'Status Laporan'
                                        : 'Laporan Diproses')">{{ ($existingReport['status'] ?? null) === 'resolved' ? 'Laporan Selesai' : (($existingReport['status'] ?? null) === 'rejected' ? 'Status Laporan' : 'Laporan Diproses') }}</span>
                            </button>
                        </div>

                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                            {{ $eventData['title'] }}
                        </h1>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-600">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-50 text-brand-700 font-bold text-[10px] shrink-0">
                                {{ $eventData['organizer_abbr'] }}
                            </span>
                            <span class="font-bold text-slate-800">{{ $eventData['organizer'] }}</span>
                            @if(!empty($eventData['organizer_verified']))
                                <svg class="w-4 h-4 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20" title="Penyelenggara Terverifikasi">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                            <span class="text-slate-300">&bull;</span>
                            <span class="text-xs text-slate-500">{{ $eventData['total_positions'] }} Posisi &bull; Kuota {{ $eventData['total_quota'] }} Crew</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Informasi Kunci -->
            <div class="pt-4 border-t border-indigo-100/80 grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 lg:gap-0 lg:divide-x lg:divide-indigo-100/80">
                <div class="flex items-start gap-2.5 lg:pr-4">
                    <div class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tanggal Pelaksanaan</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $eventData['date'] }}</p>
                        <p class="text-[11px] text-slate-500">{{ $eventData['date_duration'] }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 lg:px-4">
                    <div class="w-8 h-8 rounded-xl bg-white border border-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Waktu Shift</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $eventData['shift_time'] }}</p>
                        <p class="text-[11px] text-slate-500">{{ $eventData['shift_note'] }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 lg:px-4">
                    <div class="w-8 h-8 rounded-xl bg-white border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lokasi</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5 line-clamp-2">{{ $eventData['location'] }}</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 lg:pl-4">
                    <div class="w-8 h-8 rounded-xl bg-white border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold text-rose-600 uppercase tracking-wider">Batas Pendaftaran</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">{{ $eventData['deadline'] }}</p>
                        <p class="text-[11px] text-rose-600 font-medium">{{ $eventData['deadline_time'] }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Konten Utama Detail Event -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Tab Informasi & Pendaftaran -->
        <div class="lg:col-span-8 min-w-0">
            <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">

                <!-- Header Tab -->
                <div class="px-5 sm:px-6 bg-white border-b border-slate-100">
                    <nav class="flex items-center gap-5 sm:gap-7 overflow-x-auto -mb-px" aria-label="Detail Informasi Event">
                        <button type="button"
                                @click="activeTab = 'positions'; showApplicationForm = false"
                                :class="activeTab === 'positions'
                                    ? 'border-brand-600 text-brand-600'
                                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                                class="py-3.5 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                            <span>Posisi Dibuka</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                  :class="activeTab === 'positions' ? 'bg-indigo-50 text-brand-700' : 'bg-slate-100 text-slate-600'">
                                {{ $eventData['total_positions'] }}
                            </span>
                        </button>

                        <button type="button"
                                @click="activeTab = 'about'; showApplicationForm = false"
                                :class="activeTab === 'about'
                                    ? 'border-brand-600 text-brand-600'
                                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                                class="py-3.5 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer">
                            Tentang Event
                        </button>

                        <button type="button"
                                @click="activeTab = 'benefits'; showApplicationForm = false"
                                :class="activeTab === 'benefits'
                                    ? 'border-brand-600 text-brand-600'
                                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                                class="py-3.5 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer">
                            Benefit &amp; Fasilitas
                        </button>

                        <button type="button"
                                @click="activeTab = 'requirements'; showApplicationForm = false"
                                :class="activeTab === 'requirements'
                                    ? 'border-brand-600 text-brand-600'
                                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                                class="py-3.5 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer">
                            Syarat &amp; Ketentuan
                        </button>
                    </nav>
                </div>

                <!-- Tab Posisi Dibuka -->
                <div id="positions-section"
                     x-show="activeTab === 'positions' && !showApplicationForm"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100">

                    <div class="px-5 sm:px-6 pt-5 pb-4 border-b border-slate-100">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Posisi Volunteer yang Tersedia</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Pilih salah satu posisi di bawah sesuai keahlian dan minatmu.</p>

                        <!-- Notifikasi Panduan Memilih Posisi -->
                        <div x-show="selectionHint"
                             x-cloak
                             x-transition
                             class="mt-3 flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm font-medium">
                            <div class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Pilih salah satu posisi terlebih dahulu di bawah ini sebelum mengajukan lamaran ya!</span>
                            </div>
                            <button type="button" @click="selectionHint = false" class="text-amber-600 hover:text-amber-800 p-1 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Posisi Volunteer -->
                    <div class="divide-y divide-slate-100">
                        @foreach($positions as $position)
                            @php($isAcceptedPosition = !empty($eventData['has_accepted_in_event']) && (int) ($eventData['accepted_position_id'] ?? 0) === (int) $position['id'])
                            @php($isLockedByAccepted = !empty($eventData['has_accepted_in_event']))
                            @php($isPositionFull = !empty($position['is_full']) && empty($position['is_applied']))
                            @php($isNonSelectable = $isLockedByAccepted || $isPositionFull)
                            <div class="relative px-5 sm:px-6 py-5 transition-colors {{ $isAcceptedPosition ? 'bg-emerald-50/45' : ($isNonSelectable ? 'bg-slate-50/70 opacity-85 cursor-not-allowed' : 'cursor-pointer') }}"
                                 :class="{{ $isNonSelectable ? "''" : "(selectedPositionId === {$position['id']} ? 'bg-indigo-50/55' : 'hover:bg-slate-50/70')" }}"
                                 @if(!$isNonSelectable) @click="selectPosition({{ $position['id'] }})" @endif>
                                <span x-show="selectedPositionId === {{ $position['id'] }}"
                                      x-cloak
                                      class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-brand-600"
                                      aria-hidden="true"></span>

                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-2">
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <h3 class="text-base font-bold text-slate-900 leading-snug">{{ $position['title'] }}</h3>

                                        <div class="flex flex-wrap items-center gap-2">
                                            @if(!empty($position['is_full']))
                                                <span class="inline-flex items-center px-2.5 py-0.5 bg-rose-50 text-rose-700 text-[11px] font-bold rounded-full border border-rose-200/70">
                                                    Kuota Penuh
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 bg-amber-50 text-amber-700 text-[11px] font-bold rounded-full border border-amber-200/70">
                                                    Sisa {{ $position['sisa_kursi'] }} Kursi
                                                </span>
                                            @endif

                                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                                                &bull; Kuota <strong class="font-semibold text-slate-700">{{ $position['quota'] }} Orang</strong>
                                            </span>

                                            @if(!empty($position['badge']))
                                                <span class="inline-flex items-center px-2.5 py-0.5 bg-indigo-50 text-brand-700 text-[11px] font-bold rounded-full border border-indigo-200/70">
                                                    {{ $position['badge'] }}
                                                </span>
                                            @endif

                                            <template x-if="positions.find(p => p.id === {{ $position['id'] }})?.is_applied">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-[11px] font-bold rounded-full border border-emerald-200/70">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>Sudah Dilamar</span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>

                                    @if($isAcceptedPosition)
                                        <span class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold rounded-xl whitespace-nowrap bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Diterima</span>
                                        </span>
                                    @elseif($isLockedByAccepted)
                                        <button type="button"
                                                disabled
                                                aria-disabled="true"
                                                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold rounded-xl whitespace-nowrap bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed">
                                            <span>Tidak Tersedia</span>
                                        </button>
                                    @elseif($isPositionFull)
                                        <button type="button"
                                                disabled
                                                aria-disabled="true"
                                                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold rounded-xl whitespace-nowrap bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed">
                                            <span>Kuota Penuh</span>
                                        </button>
                                    @else
                                        <button type="button"
                                                @click.stop="selectPosition({{ $position['id'] }})"
                                                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold rounded-xl transition-all whitespace-nowrap cursor-pointer"
                                                :class="selectedPositionId === {{ $position['id'] }}
                                                    ? 'bg-brand-600 text-white shadow-xs hover:bg-brand-700'
                                                    : 'bg-indigo-50 text-brand-700 border border-indigo-200/70 hover:bg-indigo-100'">
                                            <svg x-show="selectedPositionId === {{ $position['id'] }}" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="selectedPositionId === {{ $position['id'] }}
                                                ? 'Dipilih'
                                                : (positions.find(p => p.id === {{ $position['id'] }})?.is_applied ? 'Lihat Pilihan' : 'Pilih Posisi')"></span>
                                            <svg x-show="selectedPositionId !== {{ $position['id'] }}" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>

                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $position['description'] }}</p>

                                @if(!empty($position['requirements']))
                                    <p class="mt-2 text-xs text-slate-500">
                                        <span class="font-semibold text-slate-600">Kriteria:</span>
                                        {{ implode(' • ', $position['requirements']) }}
                                    </p>
                                @endif

                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                                    @if(!empty($position['date']))
                                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                                            <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>{{ $position['date'] }}</span>
                                        </span>
                                    @else
                                        <span></span>
                                    @endif

                                    @if($eventData['is_registration_open'])
                                        <template x-if="selectedPositionId === {{ $position['id'] }} && !positions.find(p => p.id === {{ $position['id'] }})?.is_applied">
                                            <button type="button"
                                                    @click.stop="openApplicationForm()"
                                                    class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700 cursor-pointer">
                                                <span>Lanjut Isi Lamaran</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </button>
                                        </template>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Alur Rekrutmen -->
                    <div class="bg-slate-50/70 border-t border-slate-100 p-5 sm:p-6">
                        <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-5">Alur Rekrutmen Volunteer</h3>
                        <div class="relative grid grid-cols-2 sm:grid-cols-5 gap-4 sm:gap-2">
                            <div class="hidden sm:block absolute top-5 left-[10%] right-[10%] h-0.5 bg-gradient-to-r from-[#4F46E5]/30 via-[#4F46E5]/40 to-emerald-400/60" aria-hidden="true"></div>
                            @foreach($recruitmentFlow as $flow)
                                <div class="group/step relative text-center {{ ($flow['step'] ?? 0) === 5 ? 'col-span-2 sm:col-span-1' : '' }}">
                                    <div class="w-9 h-9 mx-auto rounded-full {{ $flow['step'] === 5 ? 'bg-emerald-500 shadow-emerald-200' : 'bg-[#4F46E5] shadow-indigo-200' }} text-white flex items-center justify-center font-bold text-xs sm:text-sm mb-2 shadow-sm ring-4 ring-slate-50 transition-transform duration-300 group-hover/step:scale-110">
                                        {{ $flow['step'] }}
                                    </div>
                                    <p class="text-xs font-bold text-slate-900 mb-0.5">{{ $flow['title'] }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $flow['desc'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Formulir Pengajuan Lamaran -->
                <div x-show="activeTab === 'positions' && showApplicationForm" id="application-form"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-cloak
                     style="display: none;"
                     class="p-5 sm:p-6 space-y-5">
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-200/70 text-[11px] font-bold uppercase tracking-wider mb-2">
                                Formulir Pendaftaran
                            </span>
                            <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Ajukan Lamaran Volunteer</h3>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1">Lengkapi motivasimu di bawah ini agar penyelenggara lebih mengenal profilmu.</p>
                        </div>
                        <button type="button"
                                @click="showApplicationForm = false"
                                class="p-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                title="Tutup formulir">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <template x-if="selectedPosition !== null">
                        <div class="bg-indigo-50/70 border border-indigo-200/80 rounded-2xl p-4 flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-600 mb-0.5">Posisi yang Dipilih</p>
                                <h4 class="text-base font-bold text-slate-900" x-text="selectedPosition.title"></h4>
                                <p class="text-xs sm:text-sm text-slate-600 mt-1" x-text="selectedPosition.description"></p>
                            </div>
                            <button type="button"
                                    @click="showApplicationForm = false; selectedPositionId = null"
                                    class="text-xs font-bold text-slate-500 hover:text-brand-600 shrink-0 cursor-pointer">
                                Ganti Posisi
                            </button>
                        </div>
                    </template>

                    <form @submit.prevent="submitApplication($event)" method="POST" data-no-swap="true" class="space-y-5">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label class="block text-sm font-bold text-slate-900">
                                    Motivasi Bergabung <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-xs text-slate-400" x-text="(applicationData.motivation || '').length + ' karakter'"></span>
                            </div>
                            <textarea name="motivation"
                                      x-model="applicationData.motivation"
                                      required
                                      rows="4"
                                      class="w-full px-4 py-3 text-sm bg-slate-50/60 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-brand-600 resize-none transition"
                                      placeholder="Ceritakan alasanmu ingin bergabung sebagai volunteer di event ini..."></textarea>
                            <p class="text-xs text-slate-500 mt-1.5">Minimal 100 karakter agar penyelenggara memahami antusiasme dan kesiapanmu.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-900 mb-2">
                                Pengalaman Relevan <span class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <textarea name="experience"
                                      x-model="applicationData.experience"
                                      rows="3"
                                      class="w-full px-4 py-3 text-sm bg-slate-50/60 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-brand-600 resize-none transition"
                                      placeholder="Pengalaman kepanitiaan, volunteer, atau organisasi sebelumnya (jika ada)..."></textarea>
                        </div>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 cursor-pointer">
                            <input type="checkbox" x-model="applicationData.agree" required class="mt-0.5 w-4 h-4 text-[#4F46E5] border-slate-300 rounded focus:ring-[#4F46E5]">
                            <span class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Saya menyatakan bahwa data yang diisi adalah benar dan bersedia mengikuti seluruh proses seleksi serta berkomitmen berpartisipasi jika diterima. <span class="text-rose-500">*</span>
                            </span>
                        </label>

                        <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                            <button type="button"
                                    @click="showApplicationForm = false; selectedPositionId = null"
                                    class="sm:w-40 px-5 py-2.5 border border-slate-200 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-50 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    :disabled="isSubmitting"
                                    class="lp-btn-shimmer flex-1 px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm rounded-xl hover:-translate-y-0.5 transition-all shadow-sm shadow-indigo-500/20 disabled:cursor-not-allowed flex items-center justify-center gap-2 cursor-pointer">
                                <span>Kirim Lamaran</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tab Tentang Event -->
                <div x-show="activeTab === 'about'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-cloak
                     style="display: none;"
                     class="p-5 sm:p-6 space-y-5">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-3">Tentang Event</h3>
                        @if(!empty(trim((string) ($eventData['description'] ?? ''))))
                            <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ trim((string) $eventData['description']) }}</div>
                        @else
                            <p class="text-sm text-slate-700 leading-relaxed">
                                <strong class="text-slate-900">{{ $eventData['title'] }}</strong> diselenggarakan oleh
                                <strong class="text-slate-900">{{ $eventData['organizer'] }}</strong>. Sebagai volunteer di kegiatan ini, kamu akan menjadi bagian penting dari kelancaran acara, berkolaborasi bersama tim lapangan, dan mendapatkan pengalaman langsung di industri event.
                            </p>
                        @endif
                    </div>

                    <div class="bg-indigo-50/70 border border-indigo-100 rounded-2xl p-4 sm:p-5">
                        <h4 class="text-sm font-bold text-brand-700 mb-3">Apa yang Akan Kamu Dapatkan?</h4>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs sm:text-sm text-slate-700">
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Pengalaman praktik nyata di lapangan</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Relasi baru dengan komunitas &amp; tim profesional</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Belajar koordinasi acara secara terstruktur</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Portofolio kontribusi crew yang terverifikasi</span>
                            </li>
                        </ul>
                    </div>

                    @if(!empty($eventData['meeting_point']))
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Titik Kumpul &amp; Koordinasi</p>
                            <p class="text-sm text-slate-700">{{ $eventData['meeting_point'] }}</p>
                        </div>
                    @endif
                </div>

                <!-- Tab Benefit & Fasilitas -->
                <div x-show="activeTab === 'benefits'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-cloak
                     style="display: none;"
                     class="p-5 sm:p-6">
                    <h3 class="text-lg font-extrabold text-slate-900 mb-4">Benefit &amp; Fasilitas untuk Volunteer</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($benefits as $benefit)
                            <div class="flex items-start gap-3 p-4 bg-slate-50/90 border border-slate-200/60 rounded-2xl">
                                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                                <span class="text-sm text-slate-700 leading-relaxed">{{ $benefit }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Tab Syarat & Ketentuan -->
                <div x-show="activeTab === 'requirements'"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-cloak
                     style="display: none;"
                     class="p-5 sm:p-6">
                    <h3 class="text-lg font-extrabold text-slate-900 mb-4">Syarat &amp; Ketentuan</h3>
                    <ul class="space-y-3">
                        @foreach($requirements as $req)
                            <li class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 text-sm text-slate-700">
                                <span class="w-2 h-2 rounded-full bg-brand-600 shrink-0 mt-2"></span>
                                <span class="leading-relaxed">{{ $req }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

            </div>
        </div>

        <!-- Kolom Kanan: Panel Pendaftaran & Lokasi -->
        <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
            <!-- Kartu Pendaftaran -->
            <div class="crew-reveal relative overflow-hidden bg-white border border-slate-200/85 rounded-3xl p-5 shadow-sm">
                <div class="pointer-events-none absolute -right-10 -bottom-10 w-36 h-36 rounded-full bg-indigo-50/80 blur-xl" aria-hidden="true"></div>
                <div class="relative z-10 -mx-5 -mt-5 px-5 py-3.5 mb-4 border-b border-indigo-100/70 bg-gradient-to-r from-indigo-50/60 via-[#FAF9FF] to-amber-50/35 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-white border border-indigo-100 text-brand-600 flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">Pendaftaran Relawan</h3>
                    </div>
                    @if($eventData['is_registration_open'])
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-200/70">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                            </span>
                            Online
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-slate-100 text-slate-600 text-xs font-bold rounded-full border border-slate-200/80">
                            {{ $eventData['is_finished'] ? 'Selesai' : 'Ditutup' }}
                        </span>
                    @endif
                </div>

                @if(!empty($eventData['has_accepted_in_event']))
                    <div class="space-y-3">
                        <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl">
                            <div class="flex items-center gap-2 text-emerald-800 text-xs font-bold mb-1">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Anda sudah diterima di event ini</span>
                            </div>
                            <p class="text-[11px] text-emerald-700 leading-relaxed">
                                Kamu sudah diterima pada posisi <strong class="font-bold">{{ $eventData['accepted_position_name'] ?: 'terpilih' }}</strong>, sehingga tidak dapat melamar posisi lain di event yang sama.
                            </p>
                        </div>
                        <a href="{{ route('my-events.index') }}"
                           class="group w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm shadow-emerald-500/20">
                            <span>Lihat di Event Saya</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                @else
                <div class="mb-4">
                    <p class="text-xs font-medium text-slate-500 mb-2">Posisi yang dipilih saat ini:</p>
                    <template x-if="selectedPosition === null">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-4 space-y-1">
                            <p class="text-xs font-bold text-slate-700">Belum ada posisi dipilih</p>
                            <p class="text-xs text-slate-500 leading-relaxed">Pilih posisi yang kamu minati pada daftar di samping kiri, lalu klik tombol di bawah untuk melamar.</p>
                        </div>
                    </template>
                    <template x-if="selectedPosition !== null">
                        <div class="bg-indigo-50/80 border border-indigo-200/80 rounded-xl p-4">
                            <p class="text-sm font-bold text-brand-700 mb-2" x-text="selectedPosition.title"></p>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs text-slate-600">Kapasitas Divisi</span>
                                <span class="text-xs font-bold text-slate-900" x-text="selectedPosition.filled + ' / ' + selectedPosition.quota + ' Terisi (' + selectedPosition.percentage + '%)'"></span>
                            </div>
                            <div class="w-full bg-indigo-100 rounded-full h-2 overflow-hidden">
                                <div class="bg-brand-600 h-2 rounded-full transition-all duration-500" :style="'width: ' + selectedPosition.percentage + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <template x-if="selectedPosition && selectedPosition.is_applied">
                    <div class="space-y-3">
                        <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl">
                            <div class="flex items-center gap-2 text-emerald-800 text-xs font-bold mb-1">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Anda sudah melamar posisi ini</span>
                            </div>
                            <p class="text-[11px] text-emerald-700 leading-relaxed">
                                Kamu tetap bisa memilih dan melamar <strong class="font-bold">posisi lain</strong> di event ini jika tersedia.
                            </p>
                        </div>
                        <a href="{{ route('applications.index') }}"
                           class="group w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm shadow-emerald-500/20">
                            <span>Pantau di Lamaran Saya</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </template>

                <template x-if="!selectedPosition || !selectedPosition.is_applied">
                    @if($eventData['is_registration_open'])
                        <div>
                            <button type="button"
                                    @click="openApplicationForm()"
                                    class="lp-btn-shimmer group w-full py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2 shadow-sm shadow-indigo-500/20 active:scale-95 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Ajukan Lamaran Volunteer</span>
                                <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <p class="text-[11px] text-slate-400 text-center mt-2.5">Pendaftaran gratis tanpa dipungut biaya apa pun.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            <div class="p-3.5 bg-slate-50 border border-slate-200/80 rounded-xl text-xs text-slate-600 leading-relaxed">
                                <p class="font-bold text-slate-800 mb-0.5">
                                    {{ $eventData['is_finished'] ? 'Event Telah Selesai' : 'Pendaftaran Sudah Ditutup' }}
                                </p>
                                <p>
                                    {{ $eventData['is_finished']
                                        ? 'Acara ini telah selesai dilaksanakan. Kamu tetap dapat meninjau rincian posisi dan riwayat lamaranmu.'
                                        : 'Batas pendaftaran event ini telah berakhir. Kamu tetap dapat memantau lamaran yang sudah diajukan.' }}
                                </p>
                            </div>
                            <a href="{{ $backNavigation['url'] ?? route('search.index') }}"
                               class="w-full py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition flex items-center justify-center gap-1.5">
                                <span>{{ $backNavigation['label'] ?? 'Kembali ke Cari Event' }}</span>
                            </a>
                        </div>
                    @endif
                </template>
                @endif
            </div>

            <!-- Kartu Penyelenggara & Lokasi -->
            <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm divide-y divide-slate-100 overflow-hidden">
                <!-- Profil Penyelenggara -->
                <div class="p-5 space-y-3 bg-gradient-to-br from-indigo-50/40 via-[#FAF9FF] to-white">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-brand-700 border border-indigo-100 flex items-center justify-center font-extrabold text-xs shrink-0">
                            {{ $eventData['organizer_abbr'] }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="truncate">{{ $eventData['organizer'] }}</span>
                                @if(!empty($eventData['organizer_verified']))
                                    <svg class="w-4 h-4 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                @endif
                            </p>
                            <p class="text-xs text-slate-500">{{ $eventData['organizer_type'] ?? 'Penyelenggara Event' }}</p>
                        </div>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $eventData['organizer_desc'] ?? 'Penyelenggara event profesional di Indonesia.' }}</p>
                </div>

                <!-- Peta Lokasi Event -->
                <div class="p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-sm font-bold text-slate-900">Lokasi Event</h4>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-brand-700 border border-indigo-100 text-[11px] font-bold truncate max-w-[140px]">
                            {{ $eventData['location_city'] }}
                        </span>
                    </div>

                    <div class="relative h-44 bg-slate-100 rounded-xl overflow-hidden border border-slate-200/80">
                        <iframe
                            title="Peta Lokasi {{ $eventData['location'] }}"
                            src="https://maps.google.com/maps?q={{ urlencode($eventData['map_query'] ?? $eventData['address']) }}&t=&z={{ $eventData['map_zoom'] ?? 15 }}&ie=UTF8&iwloc=&output=embed"
                            class="w-full h-full border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen>
                        </iframe>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Alamat Lengkap</p>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $eventData['address'] }}</p>
                    </div>

                    <a href="{{ $eventData['maps_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($eventData['map_query'] ?? $eventData['address']) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 border border-indigo-200 bg-indigo-50/70 hover:bg-brand-600 hover:border-brand-600 text-brand-700 hover:text-white text-xs sm:text-sm font-bold rounded-xl transition-all duration-200 active:scale-95">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Lihat di Google Maps</span>
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Modal Konfirmasi Sukses Lamaran -->
        <template x-teleport="body">
            <div x-show="showSuccessModal"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @keydown.escape.window="showSuccessModal = false"
                 class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                 style="z-index: 60; display: none;">
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showSuccessModal = false"></div>
                <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer" style="z-index: 60;" @click.self="showSuccessModal = false">
                    <div @click.stop
                         x-show="showSuccessModal"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                        <div class="flex justify-center mb-4">
                            <div class="w-12 h-12 bg-emerald-100 rounded-2xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>

                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 text-center mb-2">Lamaran Berhasil Diajukan!</h3>
                        <p class="text-xs sm:text-sm text-slate-600 text-center mb-4 leading-relaxed" x-text="modalMessage"></p>

                        <div class="bg-indigo-50/80 border border-indigo-100 rounded-xl p-3.5 mb-5">
                            <p class="text-xs text-brand-700 text-center leading-relaxed">
                                Perkembangan seleksi dapat dipantau di menu <strong>Lamaran Saya</strong> dan melalui notifikasi akunmu.
                            </p>
                        </div>

                        <button type="button"
                                @click="showSuccessModal = false"
                                class="lp-btn-shimmer w-full py-2.5 bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold rounded-xl transition-all cursor-pointer">
                            Oke, Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Informasi Kesalahan -->
        <template x-teleport="body">
            <div x-show="showErrorModal"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @keydown.escape.window="showErrorModal = false"
                 class="fixed inset-0 z-[70] overflow-y-auto overscroll-y-contain"
                 style="z-index: 70; display: none;">
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[70]" style="z-index: 70;" @click="showErrorModal = false"></div>
                <div class="fixed inset-0 z-[70] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 70;" @click.self="showErrorModal = false">
                    <div @click.stop
                         x-show="showErrorModal"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                        <div class="flex justify-center mb-4">
                            <div class="w-12 h-12 bg-rose-100 rounded-2xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                        </div>

                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 text-center mb-2">Perlu Diperhatikan</h3>
                        <p class="text-xs sm:text-sm text-slate-600 text-center mb-5 leading-relaxed" x-text="modalMessage"></p>

                        <button type="button"
                                @click="showErrorModal = false"
                                class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </template>

            <!-- Modal Laporkan Penyelenggara -->
        <template x-teleport="body">
            <div x-show="showReportModal"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @keydown.escape.window="if(!showErrorModal && !window.crewConfirmModalOpen) closeReportModal()"
                 class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                 style="z-index: 60; display: none;">

                <!-- Latar Belakang Backdrop -->
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]"
                     style="z-index: 60;"
                     @click="closeReportModal()"></div>

                <!-- Kontainer Posisi Modal -->
                <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer"
                     style="z-index: 60;"
                     @click.self="closeReportModal()">

                    <!-- Kartu Dialog Modal -->
                    <div @click.stop
                         x-show="showReportModal"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default">

                        <form @submit.prevent="submitReport" method="POST" data-no-swap="true" novalidate class="flex flex-col flex-1 min-h-0 overflow-hidden">
                            <!-- Header Modal -->
                            <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 bg-rose-50 text-rose-600 border border-rose-100 rounded-xl flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold uppercase tracking-wider">
                                                Pelaporan Komunitas
                                            </span>
                                        </div>
                                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mt-0.5 truncate">Laporkan EO / Event</h3>
                                    </div>
                                </div>
                            </div>

                            <!-- Isi Modal 2 Kolom -->
                            <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">

                                    <!-- Kolom Kiri: Target Event & Bukti -->
                                    <div class="md:col-span-5 space-y-3.5">
                                        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Target Laporan</span>
                                            <div>
                                                <span class="text-[11px] text-slate-500 block">Event</span>
                                                <p class="text-xs font-bold text-slate-900 leading-snug">{{ $eventData['title'] }}</p>
                                            </div>
                                            <div class="pt-2 border-t border-slate-200/70">
                                                <span class="text-[11px] text-slate-500 block">Penyelenggara</span>
                                                <p class="text-xs font-bold text-brand-600 leading-snug">{{ $eventData['organizer'] }}</p>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="crew-report-evidence-input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                                Bukti Pendukung <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                                            </label>
                                            <input type="file"
       id="crew-report-evidence-input"
       @change="reportErrors.evidence = ''"
       accept=".jpg,.jpeg,.png,.webp,.avif,.pdf"
       class="w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer border rounded-xl p-1 bg-white transition-all focus:outline-none"
       :class="reportErrors.evidence ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20'">
                                            <p x-show="reportErrors.evidence" x-text="reportErrors.evidence" class="text-rose-500 text-xs font-semibold mt-1" x-cloak></p>
                                            <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WEBP, atau PDF (maks. 5MB).</p>
                                        </div>

                                        <div class="p-3 bg-amber-50/80 border border-amber-200/80 rounded-xl flex items-start gap-2 text-[11px] text-amber-800 leading-relaxed">
                                            <svg class="w-4 h-4 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Laporan bersifat rahasia dan diteruskan ke Admin VOLA. Pastikan fakta yang disampaikan jujur.</span>
                                        </div>
                                    </div>

                                    <!-- Kolom Kanan: Formulir Laporan -->
                                    <div class="md:col-span-7 space-y-3.5">
                                        <!-- Pilihan Alasan Pelaporan -->
                                        <div class="relative" @click.away="reportReasonOpen = false">
                                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                                Alasan Pelaporan <span class="text-rose-500">*</span>
                                            </label>

                                            <button type="button"
                                                    @click="reportReasonOpen = !reportReasonOpen"
                                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 border rounded-xl text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 transition-all text-left cursor-pointer"
                                                    :class="reportErrors.reason ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 hover:bg-white border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20'">
                                                <span class="truncate"
                                                      :class="reportData.reason ? 'text-slate-800 font-medium' : 'text-slate-400'"
                                                      x-text="reportData.reason || 'Pilih alasan pelaporan...'"></span>
                                                <svg class="w-4 h-4 shrink-0 transition-transform duration-200"
                                                     :class="[reportReasonOpen ? 'rotate-180' : '', reportErrors.reason ? 'text-rose-500' : (reportReasonOpen ? 'text-brand-600' : 'text-slate-400')]"
                                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>

                                            <p x-show="reportErrors.reason"
                                               x-text="reportErrors.reason"
                                               class="text-rose-500 text-xs font-semibold mt-1"
                                               x-cloak></p>

                                            <div x-show="reportReasonOpen"
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                                 x-transition:leave="transition ease-in duration-100"
                                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                                 x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                                 class="absolute left-0 right-0 mt-1.5 py-1.5 bg-white border border-slate-100 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto"
                                                 style="display: none;"
                                                 x-cloak>
                                                <template x-for="reasonItem in reportReasons" :key="reasonItem">
                                                    <button type="button"
                                                            @click="selectReportReason(reasonItem)"
                                                            class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer"
                                                            :class="reportData.reason === reasonItem ? 'bg-indigo-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                                        <span class="truncate" x-text="reasonItem === 'Lainnya' ? 'Lainnya (Pelanggaran Lain)' : reasonItem"></span>
                                                        <svg x-show="reportData.reason === reasonItem" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                                                    Kronologi &amp; Penjelasan <span class="text-rose-500">*</span>
                                                </label>
                                                <span class="text-[11px] font-medium"
                                                      :class="(reportData.description || '').trim().length >= 20 ? 'text-emerald-600' : 'text-slate-400'"
                                                      x-text="(reportData.description || '').trim().length + ' / min. 20 karakter'"></span>
                                            </div>
                                            <textarea x-model="reportData.description"
                                                      @input="if ((reportData.description || '').trim() !== '') { reportErrors.description = ''; }"
                                                      rows="5"
                                                      class="w-full px-3.5 py-2.5 text-xs sm:text-sm border rounded-xl focus:bg-white focus:outline-none focus:ring-2 resize-none transition"
                                                      :class="reportErrors.description ? 'bg-rose-50/40 border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : 'bg-slate-50/70 border-slate-200 hover:border-indigo-300 focus:border-brand-500 focus:ring-brand-500/20'"
                                                      placeholder="Jelaskan secara rinci apa yang terjadi, waktu kejadian, dan fakta pendukung lainnya..."></textarea>
                                            <p x-show="reportErrors.description"
                                               x-text="reportErrors.description"
                                               class="text-rose-500 text-xs font-semibold mt-1"
                                               x-cloak></p>
                                            <p class="text-[11px] text-slate-400 mt-1">Minimal 20 karakter agar mudah ditindaklanjuti oleh Admin.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Modal -->
                            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex items-center justify-end gap-2.5">
                                <button type="button"
                                        @click="closeReportModal()"
                                        :disabled="isSubmittingReport"
                                        class="px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-2xs disabled:cursor-not-allowed cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        :disabled="isSubmittingReport"
                                        class="inline-flex items-center justify-center gap-1.5 px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs disabled:cursor-not-allowed cursor-pointer">
                                    <span>Kirim Laporan</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Konfirmasi Laporan Terkirim -->
        <template x-teleport="body">
            <div x-show="showReportSuccessModal"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @keydown.escape.window="showReportSuccessModal = false"
                 class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                 style="z-index: 60; display: none;">
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]" style="z-index: 60;" @click="showReportSuccessModal = false"></div>
                <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-6 sm:p-8 cursor-pointer" style="z-index: 60;" @click.self="showReportSuccessModal = false">
                    <div @click.stop
                         x-show="showReportSuccessModal"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative text-center border border-slate-100 my-auto max-h-[85vh] max-h-[85dvh] overflow-y-auto cursor-default">

                        <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-3.5 border border-rose-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>

                        <h3 class="text-lg font-extrabold text-slate-900 mb-1">Laporan Berhasil Diajukan</h3>
                        <p class="text-xs font-semibold text-rose-600 mb-2.5" x-show="reportTicketNumber" x-text="'Nomor Tiket: #' + reportTicketNumber"></p>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-4" x-text="modalMessage"></p>

                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 text-xs text-slate-600 mb-5 text-left space-y-1.5">
                            <p class="font-bold text-slate-800">Langkah Selanjutnya:</p>
                            <p>&bull; Laporan masuk antrean Admin dengan status <strong>Pending</strong>.</p>
                            <p>&bull; Tim Admin akan memvalidasi bukti dan memeriksa pihak terlapor.</p>
                            <p>&bull; Sanksi berupa peringatan hingga suspend akun dijatuhkan bila terbukti melanggar.</p>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <button type="button"
                                    x-show="existingReport"
                                    @click="showReportSuccessModal = false; openReportDetailModal()"
                                    class="flex-1 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold rounded-xl transition text-xs sm:text-sm cursor-pointer">
                                Detail Laporan
                            </button>
                            <button type="button"
                                    @click="showReportSuccessModal = false"
                                    class="lp-btn-shimmer flex-1 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl transition-all shadow-xs text-xs sm:text-sm cursor-pointer">
                                Selesai &amp; Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Detail Status Laporan -->
        <template x-teleport="body">
            <div x-show="showReportDetailModal"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @keydown.escape.window="if (!window.adminLightboxOpen) closeReportDetailModal()"
                 class="fixed inset-0 z-[60] overflow-y-auto overscroll-y-contain"
                 style="z-index: 60; display: none;">

                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60]"
                     style="z-index: 60;"
                     @click="if (!window.adminLightboxOpen) closeReportDetailModal()"></div>

                <div class="fixed inset-0 z-[60] lg:pl-64 flex items-center justify-center p-4 sm:p-6 cursor-pointer"
                     style="z-index: 60;"
                     @click.self="if (!window.adminLightboxOpen) closeReportDetailModal()">

                    <div @click.stop
                         x-show="showReportDetailModal"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl relative border border-slate-100 flex flex-col max-h-[85vh] max-h-[85dvh] overflow-hidden my-auto cursor-default">

                        <template x-if="existingReport">
                            <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                                <!-- Header Modal -->
                                <div class="px-5 py-3.5 border-b border-slate-100 bg-white shrink-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-bold text-brand-600 bg-brand-50 px-2.5 py-0.5 rounded-full"
                                              x-text="'#' + existingReport.ticket_number"></span>
                                        <span class="text-[11px] text-slate-400" x-text="existingReport.created_at"></span>
                                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full"
                                              :class="existingReport.status === 'resolved'
                                                  ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'
                                                  : (existingReport.status === 'rejected'
                                                      ? 'bg-rose-50 text-rose-700 border border-rose-200/70'
                                                      : 'bg-amber-50 text-amber-700 border border-amber-200/70')"
                                              x-text="existingReport.status_label"></span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 mt-1 break-words"
                                        x-text="existingReport.reason"></h3>
                                </div>

                                <!-- Isi Modal -->
                                <div class="p-5 overflow-y-auto overscroll-y-contain flex-1 min-h-0">
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                        <!-- Kolom Kiri: Target & Bukti -->
                                        <div class="md:col-span-5 space-y-3">
                                            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Target Laporan</span>
                                                <div>
                                                    <span class="text-[11px] text-slate-500 block">Event</span>
                                                    <p class="text-xs font-bold text-slate-900 leading-snug">{{ $eventData['title'] }}</p>
                                                </div>
                                                <div class="pt-2 border-t border-slate-200/70">
                                                    <span class="text-[11px] text-slate-500 block">Penyelenggara</span>
                                                    <p class="text-xs font-bold text-brand-600 leading-snug">{{ $eventData['organizer'] }}</p>
                                                </div>
                                            </div>

                                            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Bukti Pendukung</span>
                                                <template x-if="existingReport.evidence_url">
                                                    <button type="button"
                                                            @click="window.openAdminLightbox(existingReport.evidence_url, 'Bukti Laporan #' + existingReport.ticket_number, 'Alasan: ' + (existingReport.reason || ''), existingReport.evidence_url.split('?')[0].split('#')[0].toLowerCase().endsWith('.pdf') ? 'pdf' : 'image')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-indigo-50 text-brand-700 border border-indigo-200/80 rounded-lg text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                                                        <span>Lihat Lampiran Bukti</span>
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                        </svg>
                                                    </button>
                                                </template>
                                                <template x-if="!existingReport.evidence_url">
                                                    <p class="text-xs text-slate-500">Tidak ada bukti pendukung dilampirkan.</p>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- Kolom Kanan: Kronologi & Status -->
                                        <div class="md:col-span-7 space-y-3">
                                            <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/80 space-y-1.5">
                                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kronologi &amp; Penjelasan Kamu</span>
                                                <div class="p-3 bg-white rounded-lg border border-slate-100 text-xs text-slate-700 leading-relaxed max-h-36 overflow-y-auto overscroll-y-contain whitespace-pre-line"
                                                     x-text="existingReport.description"></div>
                                            </div>

                                            <template x-if="existingReport.is_active">
                                                <div class="p-3.5 bg-amber-50/85 border border-amber-200/80 rounded-xl flex items-start gap-2.5 text-xs text-amber-900 leading-relaxed">
                                                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <div>
                                                        <p class="font-bold text-amber-950">Laporan Sedang Ditinjau Admin</p>
                                                        <p class="text-[11px] text-amber-800 mt-0.5">Untuk mencegah tiket ganda, laporan baru terhadap penyelenggara ini tidak perlu dikirim ulang selagi laporan aktif masih diproses.</p>
                                                    </div>
                                                </div>
                                            </template>

                                            <template x-if="!existingReport.is_active">
                                                <div class="space-y-2.5">
                                                    <div class="p-3.5 bg-slate-50/90 rounded-xl border border-slate-200/80 space-y-2">
                                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Ringkasan Resolusi Admin</span>
                                                        <div class="grid grid-cols-2 gap-3 text-xs">
                                                            <div>
                                                                <span class="text-[10px] font-semibold text-slate-400 block">Tindakan Diambil</span>
                                                                <span class="font-bold text-slate-900 mt-0.5 block" x-text="existingReport.action_taken || '-'"></span>
                                                            </div>
                                                            <div>
                                                                <span class="text-[10px] font-semibold text-slate-400 block">Waktu Resolusi</span>
                                                                <span class="font-medium text-slate-700 mt-0.5 block" x-text="existingReport.resolved_at || '-'"></span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="p-3.5 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-1">
                                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Catatan Moderasi Admin</span>
                                                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line"
                                                           x-text="existingReport.admin_notes || 'Tidak ada catatan tambahan yang dilampirkan.'"></p>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer Modal -->
                                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/75 shrink-0 flex items-center justify-end gap-2.5">
                                    <button type="button"
                                            x-show="!existingReport.is_active"
                                            @click="openReportModal()"
                                            class="px-4 py-2 bg-white hover:bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                        Ajukan Laporan Baru
                                    </button>
                                    <button type="button"
                                            @click="closeReportDetailModal()"
                                            class="lp-btn-shimmer px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

    </div>
</div>
</x-layouts.crew>
