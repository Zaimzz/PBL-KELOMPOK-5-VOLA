<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Crew\ReportController as CrewReportController;
use App\Models\Application;
use App\Models\Event;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        if (! $profile) {
            return view('crew.history', [
                'paginatedHistories' => collect([]),
                'allHistories' => [],
                'counts' => ['all' => 0, 'festival' => 0, 'seminar' => 0, 'sosial' => 0, 'kampus' => 0, 'komunitas' => 0, 'olahraga' => 0, 'musik' => 0],
                'totalCertificates' => 0,
                'activeCategory' => $request->input('category', 'all'),
                'totalPages' => 0,
                'currentPage' => 1,
                'perPage' => 6,
            ]);
        }

        $activeCategory = strtolower(trim((string) $request->input('category', 'all'))) ?: 'all';

        $allApplications = Application::where('volunteer_profile_id', $profile->id)
            ->whereIn('status', ['accepted', 'rejected'])
            ->with(['position.event.category', 'position.event.organizer'])
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Application $app): bool => $this->isEligibleForHistory($app))
            ->values();

        $reportedUserIds = $allApplications
            ->map(fn (Application $app): ?int => $app->position?->event?->organizer?->user_id)
            ->filter()
            ->unique()
            ->values();

        $reportsByEo = $user && $reportedUserIds->isNotEmpty()
            ? Report::query()
                ->where('reporter_id', $user->id)
                ->whereIn('reported_id', $reportedUserIds)
                ->latest('id')
                ->get()
                ->unique('reported_id')
                ->keyBy('reported_id')
            : collect();

        $allHistories = $allApplications->map(function (Application $app) use ($reportsByEo): array {
            $eoUserId = $app->position?->event?->organizer?->user_id;
            $latestReport = $eoUserId ? $reportsByEo->get($eoUserId) : null;

            return $this->formatHistoryItem(
                $app,
                $latestReport ? CrewReportController::formatReportForCrew($latestReport) : null
            );
        })->values();

        [$counts, $totalCertificates] = Cache::remember('crew_history_counts_v2_'.$profile->id.'_'.now()->toDateString(), 60, function () use ($profile): array {
            $today = now()->toDateString();

            $appsSummary = Application::query()
                ->join('event_positions', 'applications.position_id', '=', 'event_positions.id')
                ->join('events', 'event_positions.event_id', '=', 'events.id')
                ->leftJoin('event_categories', 'events.category_id', '=', 'event_categories.id')
                ->where('applications.volunteer_profile_id', $profile->id)
                ->where(function ($query) use ($today): void {
                    $query->where('applications.status', ApplicationStatus::Rejected->value)
                        ->orWhere(function ($acceptedQuery) use ($today): void {
                            $acceptedQuery->where('applications.status', ApplicationStatus::Accepted->value)
                                ->where(function ($completedQuery) use ($today): void {
                                    $completedQuery->where('events.status', EventStatus::Finished->value)
                                        ->orWhereDate('events.end_date', '<', $today)
                                        ->orWhere(function ($fallbackQuery) use ($today): void {
                                            $fallbackQuery->whereNull('events.end_date')
                                                ->whereDate('events.start_date', '<', $today);
                                        });
                                });
                        });
                })
                ->selectRaw("
                    LOWER(event_categories.name) as cat_name,
                    count(*) as total,
                    count(case when applications.status = 'accepted' then 1 end) as accepted_total
                ")
                ->groupBy('event_categories.name')
                ->get();

            $totalCertificates = (int) $appsSummary->sum('accepted_total');
            $allCount = (int) $appsSummary->sum('total');
            $catMap = $appsSummary->pluck('total', 'cat_name')->toArray();

            $counts = [
                'all' => $allCount,
                'festival' => (int) ($catMap['festival'] ?? 0),
                'seminar' => (int) ($catMap['seminar'] ?? 0),
                'sosial' => (int) ($catMap['sosial'] ?? 0),
                'kampus' => (int) ($catMap['kampus'] ?? 0),
                'komunitas' => (int) ($catMap['komunitas'] ?? 0),
                'olahraga' => (int) ($catMap['olahraga'] ?? 0),
                'musik' => (int) ($catMap['musik'] ?? 0),
            ];

            return [$counts, $totalCertificates];
        });

        $filteredHistories = $activeCategory === 'all'
            ? $allHistories
            : $allHistories->filter(fn (array $item): bool => $item['filter_category'] === $activeCategory)->values();

        $perPage = 6;
        $currentPage = max(1, (int) $request->input('page', 1));
        $pageItems = $filteredHistories->forPage($currentPage, $perPage)->values();

        $result = new LengthAwarePaginator(
            $pageItems,
            $filteredHistories->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('crew.history', [
            'paginatedHistories' => $result,
            'allHistories' => $allHistories->all(),
            'counts' => $counts,
            'totalCertificates' => $totalCertificates,
            'activeCategory' => $activeCategory,
            'totalPages' => $result->lastPage(),
            'currentPage' => $result->currentPage(),
            'perPage' => $perPage,
        ]);
    }

    /**
     * Format item riwayat volunteer untuk render awal dan filtering instan sisi klien.
     *
     * @param  array<string, mixed>|null  $existingReport
     * @return array<string, mixed>
     */
    private function formatHistoryItem(Application $app, ?array $existingReport = null): array
    {
        $event = $app->position?->event;
        $statusValue = $app->status instanceof ApplicationStatus
            ? $app->status->value
            : (string) $app->status;

        $startDate = $event?->start_date?->translatedFormat('d M Y');
        $endDate = $event?->end_date?->translatedFormat('d M Y');
        $dateFormatted = $startDate;
        if ($endDate && $endDate !== $startDate) {
            $dateFormatted .= ' – '.$endDate;
        }

        $locationParts = array_filter([$event?->location, $event?->city]);
        $location = ! empty($locationParts) ? implode(', ', $locationParts) : '-';
        $categoryName = $event?->category?->name ?? 'Umum';
        $eventTitle = $event?->title ?? 'Event Tidak Ditemukan';
        $organizerName = $event?->organizer?->organization_name ?? '-';
        $positionName = $app->position?->name ?? '-';

        return [
            'id' => $app->id,
            'event_id' => $event?->id,
            'detail_url' => $event ? route('events.detail', ['event' => $event->id, 'from' => 'history']) : null,
            'certificate_url' => $statusValue === 'accepted' ? route('history.downloadCertificate', ['id' => $app->id]) : null,
            'organizer_user_id' => $event?->organizer?->user_id,
            'event_title' => $eventTitle,
            'organizer' => $organizerName,
            'position' => $positionName,
            'date' => $dateFormatted ?: '-',
            'location' => $location,
            'category' => $categoryName,
            'filter_category' => strtolower($categoryName),
            'hours' => 0,
            'status_label' => $statusValue === 'accepted' ? 'Selesai' : 'Ditolak',
            'status' => $statusValue,
            'existing_report' => $existingReport,
            'search_text' => mb_strtolower(trim(implode(' ', [
                $eventTitle,
                $organizerName,
                $categoryName,
                $positionName,
                $location,
            ]))),
        ];
    }

    public function downloadCertificate(int $id): Response
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        if (! $profile) {
            abort(403);
        }

        $app = Application::where('volunteer_profile_id', $profile->id)
            ->where('id', $id)
            ->with(['position.event.category', 'position.event.organizer'])
            ->firstOrFail();

        $event = $app->position?->event;
        $statusValue = $app->status instanceof ApplicationStatus
            ? $app->status->value
            : (string) $app->status;

        if (! $event || $statusValue !== 'accepted' || ! $this->isEventCompleted($event)) {
            abort(404, 'Sertifikat tidak tersedia untuk lamaran ini.');
        }

        $displayName = $user->name ?? 'Volunteer';

        $startDate = $event->start_date?->translatedFormat('d M Y');
        $endDate = $event->end_date?->translatedFormat('d M Y');
        $dateFormatted = $startDate;
        if ($endDate && $endDate !== $startDate) {
            $dateFormatted .= ' – '.$endDate;
        }

        $locationParts = array_filter([$event->location, $event->city]);
        $eventData = [
            'id' => $app->id,
            'event_title' => $event->title,
            'organizer' => $event->organizer?->organization_name ?? '-',
            'position' => $app->position?->name ?? '-',
            'location' => ! empty($locationParts) ? implode(', ', $locationParts) : '-',
            'date' => $dateFormatted ?: '-',
            'category' => $event->category?->name ?? 'Umum',
        ];

        $filename = 'Sertifikat-'.str_replace(' ', '-', $event->title).'-'.str_replace(' ', '-', $displayName).'.html';

        return response()->view('crew.certificate-pdf', [
            'event' => $eventData,
            'displayName' => $displayName,
        ])
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'inline; filename="'.$filename.'"');
    }

    public function downloadPdf(): Response
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        if (! $profile) {
            abort(403);
        }

        $apps = Application::where('volunteer_profile_id', $profile->id)
            ->whereIn('status', ['accepted', 'rejected'])
            ->with(['position.event.category', 'position.event.organizer'])
            ->orderByDesc('applied_at')
            ->get()
            ->filter(fn (Application $app): bool => $this->isEligibleForHistory($app))
            ->values();

        $displayName = $user->name ?? 'Volunteer';
        $displayEmail = $user->email ?? '-';
        $displayCity = $profile->city ?? ($user->city ?? 'Indonesia');

        $totalEvents = $apps->count();
        $totalAccepted = 0;
        $totalCategories = $apps->pluck('position.event.category.name')->unique()->filter()->count();

        $histories = $apps->map(function ($app) use (&$totalAccepted) {
            $event = $app->position?->event;
            $statusValue = $app->status instanceof ApplicationStatus
                ? $app->status->value
                : (string) $app->status;
            if ($statusValue === 'accepted') {
                $totalAccepted++;
            }

            $startDate = $event?->start_date?->translatedFormat('d M Y');
            $endDate = $event?->end_date?->translatedFormat('d M Y');
            $dateFormatted = $startDate;
            if ($endDate && $endDate !== $startDate) {
                $dateFormatted .= ' – '.$endDate;
            }

            $locationParts = array_filter([$event?->location, $event?->city]);

            return [
                'event_title' => $event?->title ?? '-',
                'organizer' => $event?->organizer?->organization_name ?? '-',
                'position' => $app->position?->name ?? '-',
                'date' => $dateFormatted ?: '-',
                'location' => ! empty($locationParts) ? implode(', ', $locationParts) : '-',
                'category' => $event?->category?->name ?? 'Umum',
                'status' => $statusValue,
                'status_label' => $statusValue === 'accepted' ? 'Selesai' : 'Ditolak',
            ];
        });

        $allHistories = $histories;
        $filename = 'Riwayat-Pengalaman-'.str_replace(' ', '-', $displayName).'.html';

        return response()->view('crew.history-pdf', compact(
            'displayName',
            'displayEmail',
            'displayCity',
            'totalEvents',
            'totalAccepted',
            'totalCategories',
            'allHistories',
            'histories'
        ))
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'inline; filename="'.$filename.'"');
    }

    private function isEligibleForHistory(Application $app): bool
    {
        $statusValue = $app->status instanceof ApplicationStatus
            ? $app->status->value
            : (string) $app->status;

        if ($statusValue === ApplicationStatus::Rejected->value) {
            return true;
        }

        if ($statusValue !== ApplicationStatus::Accepted->value) {
            return false;
        }

        return $this->isEventCompleted($app->position?->event);
    }

    private function isEventCompleted(?Event $event): bool
    {
        if (! $event) {
            return false;
        }

        if ($event->status === EventStatus::Finished) {
            return true;
        }

        $referenceEndDate = $event->end_date ?? $event->start_date;

        return $referenceEndDate !== null && now()->greaterThan($referenceEndDate->copy()->endOfDay());
    }
}
