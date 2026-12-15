<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Crew\ReportController as CrewReportController;
use App\Models\Application;
use App\Models\Event;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventDetailController extends Controller
{
    public function show(Request $request, int $event): View
    {
        $userId = auth()->id();

        /** @var Event $model */
        $model = Event::with(['category', 'organizer', 'positions'])
            ->where(function ($query) use ($userId): void {
                $query->where(function ($publicEvent): void {
                    $publicEvent->where('status', EventStatus::Active->value)
                        ->whereNotNull('published_at')
                        ->whereDate('registration_deadline', '>=', now()->toDateString());
                });

                if ($userId !== null) {
                    $query->orWhere(function ($appliedEvent) use ($userId): void {
                        $appliedEvent->whereIn('status', [
                            EventStatus::Active->value,
                            EventStatus::Closed->value,
                            EventStatus::Finished->value,
                        ])->whereHas('applications', function ($applications) use ($userId): void {
                            $applications->whereHas('volunteerProfile', fn ($profile) => $profile->where('user_id', $userId));
                        });
                    });
                }
            })
            ->findOrFail($event);

        $organizer = $model->organizer;
        $isVerified = $organizer?->verification_status === VerificationStatus::Verified;

        $startDate = $model->start_date?->translatedFormat('d M Y');
        $endDate = $model->end_date?->translatedFormat('d M Y');
        $dateFormatted = $endDate && $endDate !== $startDate
            ? $startDate.' – '.$endDate
            : ($startDate ?? '-');

        $totalDays = $model->start_date && $model->end_date
            ? $model->start_date->diffInDays($model->end_date) + 1
            : 1;

        $dateDuration = $totalDays.' '.($totalDays === 1 ? 'Hari Acara' : 'Hari Penuh Acara');

        $deadline = $model->registration_deadline
            ? $model->registration_deadline->translatedFormat('d M Y')
            : '-';

        $daysLeft = $model->registration_deadline
            ? max(0, (int) now()->startOfDay()->diffInDays($model->registration_deadline, false))
            : 0;

        $shiftTime = '-';
        if ($model->start_time && $model->end_time) {
            $shiftTime = substr((string) $model->start_time, 0, 5).' – '.substr((string) $model->end_time, 0, 5).' WIB';
        } elseif ($model->start_time) {
            $shiftTime = substr((string) $model->start_time, 0, 5).' WIB';
        }

        $rawLocation = trim((string) ($model->location ?? ''));
        $rawCity = trim((string) ($model->city ?? ''));

        if ($rawLocation !== '' && $rawCity !== '' && stripos($rawLocation, $rawCity) !== false) {
            $location = $rawLocation;
        } else {
            $location = trim($rawLocation.($rawCity !== '' ? ', '.$rawCity : ''), ', ') ?: '-';
        }

        $locationCity = $rawCity !== '' ? $rawCity : ($rawLocation !== '' ? $rawLocation : '-');

        $isSyntheticSampleVenue = $rawLocation !== '' && (
            str_starts_with($rawLocation, 'Pusat Konvensi dan Gedung Serbaguna ')
            || str_starts_with($rawLocation, 'Gedung Kesenian dan Balai Pertemuan Kota ')
        );

        $hasCoordinates = $rawLocation !== '' && preg_match('/^-?\d{1,2}\.\d+\s*,\s*-?\d{1,3}\.\d+$/', $rawLocation) === 1;
        $externalMapsUrl = null;

        if ($hasCoordinates) {
            $mapQuery = preg_replace('/\s+/', '', $rawLocation);
            $mapZoom = 16;
        } elseif ($rawLocation !== '' && preg_match('/^https?:\/\/(www\.)?(google\.com\/maps|maps\.app\.goo\.gl|goo\.gl\/maps)/i', $rawLocation) === 1) {
            $externalMapsUrl = $rawLocation;
            $mapQuery = $rawCity !== '' ? "{$rawCity}, Indonesia" : 'Indonesia';
            $mapZoom = 13;
        } elseif ($isSyntheticSampleVenue && $rawCity !== '') {
            $mapQuery = "{$rawCity}, Indonesia";
            $mapZoom = 13;
        } else {
            $cleanLocationParts = array_filter([
                $rawLocation !== '' ? $rawLocation : null,
                $rawCity !== '' && ($rawLocation === '' || stripos($rawLocation, $rawCity) === false) ? $rawCity : null,
                stripos($rawLocation, 'Indonesia') === false ? 'Indonesia' : null,
            ]);
            $mapQuery = implode(', ', $cleanLocationParts) ?: 'Indonesia';
            $mapZoom = $rawLocation !== '' ? 15 : 13;
        }

        $imageUrl = $model->poster_url;

        $orgName = $organizer?->organization_name ?? '-';
        $orgAbbr = implode('', array_map(
            fn (string $w) => strtoupper($w[0]),
            array_slice(array_filter(explode(' ', $orgName)), 0, 3)
        ));

        $benefitsRaw = $model->benefits;
        $benefitsList = is_array($benefitsRaw) && count($benefitsRaw) > 0
            ? $benefitsRaw
            : [
                'E-Sertifikat resmi dari penyelenggara',
                'Pengalaman kerja lapangan nyata',
                'Networking dengan profesional di bidangnya',
            ];

        $eventEndDate = $model->end_date ?? $model->start_date;
        $isFinished = $model->status === EventStatus::Finished
            || ($eventEndDate !== null && $eventEndDate->lt(today()));
        $isRegistrationOpen = $model->status === EventStatus::Active
            && ! $isFinished
            && (! $model->registration_deadline || ! $model->registration_deadline->lt(today()));
        $eventStatusLabel = $isFinished
            ? 'Event Selesai'
            : ($isRegistrationOpen ? 'Open Volunteer' : 'Pendaftaran Ditutup');

        $eventData = [
            'id' => $model->id,
            'title' => $model->title,
            'category' => $model->category?->name ?? 'Umum',
            'filter_category' => $model->category?->name ?? 'Umum',
            'organizer' => $orgName,
            'organizer_abbr' => $orgAbbr ?: 'ORG',
            'organizer_type' => $organizer?->organization_type ?? 'Penyelenggara Event',
            'organizer_desc' => $organizer?->description ?? 'Penyelenggara event di Indonesia.',
            'organizer_verified' => $isVerified,
            'organizer_user_id' => $organizer?->user_id,
            'status' => $eventStatusLabel,
            'status_badge' => $eventStatusLabel,
            'status_badge_type' => $isRegistrationOpen ? 'success' : 'closed',
            'is_registration_open' => $isRegistrationOpen,
            'is_finished' => $isFinished,
            'days_left' => $daysLeft,
            'date' => $dateFormatted,
            'date_duration' => $dateDuration,
            'shift_time' => $shiftTime,
            'shift_note' => 'Termasuk Rotasi Istirahat',
            'location' => $location,
            'location_city' => $locationCity,
            'location_short' => $model->location ?? $model->city ?? '-',
            'entrance' => $model->location ?? '-',
            'deadline' => $deadline,
            'deadline_time' => 'Pukul 23:59 WIB',
            'total_positions' => $model->positions->count(),
            'total_quota' => $model->positions->sum('quota'),
            'address' => $location,
            'map_query' => $mapQuery,
            'map_zoom' => $mapZoom,
            'maps_url' => $externalMapsUrl,
            'meeting_point' => $model->coordination_link
                ? 'Lihat di: '.$model->coordination_link
                : ($location !== '-' ? $location : 'Informasi meeting point akan diberikan saat briefing.'),
            'image' => $imageUrl,
            'description' => $model->description ?? '',
        ];

        $user = auth()->user();
        $volunteerProfile = $user?->volunteerProfile;

        $existingReport = null;
        if ($user && $organizer?->user_id) {
            $latestReport = Report::query()
                ->where('reporter_id', $user->id)
                ->where('reported_id', $organizer->user_id)
                ->latest('id')
                ->first();

            if ($latestReport) {
                $existingReport = CrewReportController::formatReportForCrew($latestReport);
            }
        }
        $appliedPositionIds = $volunteerProfile
            ? Application::where('volunteer_profile_id', $volunteerProfile->id)
                ->pluck('position_id')
                ->all()
            : [];

        $acceptedApplication = $volunteerProfile
            ? Application::where('volunteer_profile_id', $volunteerProfile->id)
                ->where('status', ApplicationStatus::Accepted->value)
                ->whereIn('position_id', $model->positions->pluck('id')->all())
                ->with('position:id,name')
                ->first()
            : null;

        $dateConflict = $volunteerProfile && ! $acceptedApplication
            ? Application::findDateConflictForEvent($volunteerProfile->id, $model)
            : null;

        $eventData['has_accepted_in_event'] = $acceptedApplication !== null;
        $eventData['accepted_position_id'] = $acceptedApplication?->position_id;
        $eventData['accepted_position_name'] = $acceptedApplication?->position?->name;
        $eventData['date_conflict_message'] = $dateConflict
            ? Application::formatDateConflictMessage($dateConflict)
            : null;

        $filledByPosition = Application::whereIn('position_id', $model->positions->pluck('id')->all())
            ->whereIn('status', ['pending', 'processing', 'accepted'])
            ->selectRaw('position_id, COUNT(*) as aggregate')
            ->groupBy('position_id')
            ->pluck('aggregate', 'position_id');

        $positions = $model->positions->map(function ($pos) use ($appliedPositionIds, $filledByPosition) {
            $quota = (int) ($pos->quota ?? 0);
            $filled = (int) ($filledByPosition[$pos->id] ?? 0);
            $sisaKursi = max(0, $quota - $filled);
            $pct = $quota > 0 ? min(100, (int) round(($filled / $quota) * 100)) : 0;

            $requirements = [];
            if ($pos->requirements) {
                $text = (string) $pos->requirements;
                $parts = str_contains($text, "\n")
                    ? preg_split('/\R+/', $text)
                    : preg_split('/[\n,]+/', $text);
                $requirements = array_values(array_filter(array_map('trim', $parts)));
            }

            return [
                'id' => $pos->id,
                'title' => $pos->name,
                'badge' => null,
                'sisa_kursi' => $sisaKursi,
                'description' => $pos->description ?? 'Deskripsi posisi belum tersedia.',
                'quota' => $quota,
                'date' => null,
                'requirements' => $requirements,
                'is_selected' => false,
                'is_applied' => in_array($pos->id, $appliedPositionIds, true),
                'is_full' => $quota > 0 && $filled >= $quota,
                'capacity' => $quota,
                'filled' => $filled,
                'percentage' => $pct,
            ];
        })->values()->all();

        $recruitmentFlow = [
            ['step' => 1, 'title' => 'Daftar Online', 'desc' => 'Isi formulir'],
            ['step' => 2, 'title' => 'Seleksi Berkas', 'desc' => 'Review CV & motivasi'],
            ['step' => 3, 'title' => 'Pengumuman', 'desc' => 'Via email & WhatsApp'],
            ['step' => 4, 'title' => 'Konfirmasi', 'desc' => 'Konfirmasi kehadiran'],
            ['step' => 5, 'title' => 'Briefing & Event', 'desc' => 'Onboarding H-1'],
        ];

        $benefits = $benefitsList;

        $requirements = [
            'Berusia minimal 18 tahun (mahasiswa atau fresh graduate dipersilakan)',
            'Berkomitmen hadir penuh selama acara berlangsung',
            'Bertanggung jawab, proaktif, dan dapat bekerja secara kolaboratif',
            'Wajib mengikuti technical meeting dan briefing H-1 di lokasi',
        ];

        $backNavigation = $this->resolveBackNavigation($request);

        return view('crew.event-detail', compact(
            'eventData',
            'positions',
            'recruitmentFlow',
            'benefits',
            'requirements',
            'existingReport',
            'backNavigation',
        ));
    }

    /**
     * Resolve dynamic back link and sidebar source key based on the referring crew page.
     *
     * @return array{source: string, label: string, url: string}
     */
    private function resolveBackNavigation(Request $request): array
    {
        $allowedSources = ['dashboard', 'search', 'applications', 'my-events', 'history'];
        $source = strtolower(trim((string) ($request->query('from', '') ?: $request->query('menu', ''))));

        if (! in_array($source, $allowedSources, true)) {
            $previousPath = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

            $source = match (true) {
                $previousPath === 'dashboard' => 'dashboard',
                str_starts_with($previousPath, 'lamaran-saya') => 'applications',
                str_starts_with($previousPath, 'event-saya') => 'my-events',
                str_starts_with($previousPath, 'riwayat') => 'history',
                default => 'search',
            };
        }

        return match ($source) {
            'dashboard' => [
                'source' => 'dashboard',
                'label' => 'Kembali ke Beranda',
                'url' => route('dashboard'),
            ],
            'applications' => [
                'source' => 'applications',
                'label' => 'Kembali ke Lamaran Saya',
                'url' => route('applications.index'),
            ],
            'my-events' => [
                'source' => 'my-events',
                'label' => 'Kembali ke Event Saya',
                'url' => route('my-events.index'),
            ],
            'history' => [
                'source' => 'history',
                'label' => 'Kembali ke Riwayat',
                'url' => route('history.index'),
            ],
            default => [
                'source' => 'search',
                'label' => 'Kembali ke Cari Event',
                'url' => route('search.index'),
            ],
        };
    }
}
