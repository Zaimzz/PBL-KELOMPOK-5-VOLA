<?php

namespace App\Http\Controllers\Eo;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPosition;
use App\Models\Payment;
use App\Support\EoNavigationCounts;
use App\Support\PublicationPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class EoDashboardController extends Controller
{
    /**
     * Show the EO dashboard / beranda.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $organizerProfile = $user->organizerProfile;

        $events = collect();
        $activeEventsProgress = collect();
        $recentApplicants = collect();
        $recentPayments = collect();
        $totalEvents = 0;
        $activeCount = 0;
        $draftCount = 0;
        $pendingReviewCount = 0;
        $awaitingPaymentCount = 0;
        $rejectedCount = 0;
        $closedCount = 0;
        $finishedCount = 0;
        $totalAcceptedCrew = 0;
        $pendingApplicantsCount = EoNavigationCounts::for($organizerProfile)['pending_applicants'];

        $hour = now()->hour;
        $greetingTime = match (true) {
            $hour < 11 => 'Pagi',
            $hour < 15 => 'Siang',
            $hour < 18 => 'Sore',
            default => 'Malam',
        };

        if ($organizerProfile) {
            // Cache hanya menyimpan array/scalar agar tidak bergantung pada
            // unserialization objek (Collection/Model/Carbon) di store file.
            $payload = Cache::remember('eo_dashboard_'.$organizerProfile->id, 60, function () use ($organizerProfile): array {
                $dbEvents = Event::where('organizer_id', $organizerProfile->id)
                    ->with(['category', 'positions'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->take(3)
                    ->get();

                $eventRows = $dbEvents->map(fn (Event $event): array => [
                    'attributes' => $event->getRawOriginal(),
                    'category' => $event->category?->getRawOriginal(),
                    'positions' => $event->positions->map(fn (EventPosition $position): array => $position->getRawOriginal())->all(),
                ])->all();

                $statusCounts = Event::query()
                    ->where('organizer_id', $organizerProfile->id)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->all();

                return ['events' => $eventRows, 'statusCounts' => $statusCounts];
            });

            $events = collect($payload['events'])->map(function (array $row): Event {
                $event = (new Event)->setRawAttributes($row['attributes']);
                $event->exists = true;

                $category = $row['category'] !== null
                    ? (new EventCategory)->setRawAttributes($row['category'])
                    : null;

                $event->setRelation('category', $category);
                $event->setRelation('positions', EventPosition::hydrate($row['positions']));

                return $event;
            });

            $statusCounts = $payload['statusCounts'];

            $totalEvents = (int) array_sum($statusCounts);
            $activeCount = (int) ($statusCounts[EventStatus::Active->value] ?? 0);
            $draftCount = (int) ($statusCounts[EventStatus::Draft->value] ?? 0);
            $pendingReviewCount = (int) ($statusCounts[EventStatus::PendingReview->value] ?? 0);
            $awaitingPaymentCount = (int) ($statusCounts[EventStatus::AwaitingPayment->value] ?? 0);
            $rejectedCount = (int) ($statusCounts[EventStatus::Rejected->value] ?? 0);
            $closedCount = (int) ($statusCounts[EventStatus::Closed->value] ?? 0);
            $finishedCount = (int) ($statusCounts[EventStatus::Finished->value] ?? 0);

            $this->attachApplicationStats($events);

            $activeEventsProgress = $this->loadActiveEventsProgress($organizerProfile->id);
            $recentApplicants = $this->loadRecentApplicants($organizerProfile->id);
            $recentPayments = $this->loadRecentPayments($organizerProfile->id);
            $totalAcceptedCrew = Application::query()
                ->where('status', ApplicationStatus::Accepted)
                ->whereHas('position.event', fn ($query) => $query->where('organizer_id', $organizerProfile->id))
                ->count();
        }

        return view('eo.dashboard', compact(
            'organizerProfile',
            'events',
            'activeEventsProgress',
            'recentApplicants',
            'recentPayments',
            'totalEvents',
            'activeCount',
            'draftCount',
            'pendingReviewCount',
            'awaitingPaymentCount',
            'rejectedCount',
            'closedCount',
            'finishedCount',
            'totalAcceptedCrew',
            'pendingApplicantsCount',
            'greetingTime',
        ));
    }

    /**
     * Attach accepted and pending application counts onto hydrated event models without N+1 queries.
     *
     * @param  Collection<int, Event>  $events
     */
    private function attachApplicationStats(Collection $events): void
    {
        $eventIds = $events->pluck('id')->filter()->values()->all();

        if ($eventIds === []) {
            return;
        }

        $stats = Application::query()
            ->join('event_positions', 'applications.position_id', '=', 'event_positions.id')
            ->whereIn('event_positions.event_id', $eventIds)
            ->whereIn('applications.status', [ApplicationStatus::Pending->value, ApplicationStatus::Accepted->value])
            ->selectRaw('event_positions.event_id as event_id, applications.status as app_status, COUNT(*) as aggregate')
            ->groupBy('event_positions.event_id', 'applications.status')
            ->get();

        $grouped = [];
        foreach ($stats as $row) {
            $grouped[(int) $row->event_id][$row->app_status] = (int) $row->aggregate;
        }

        foreach ($events as $event) {
            $event->setAttribute('pending_applications_count', $grouped[$event->id][ApplicationStatus::Pending->value] ?? 0);
            $event->setAttribute('accepted_applications_count', $grouped[$event->id][ApplicationStatus::Accepted->value] ?? 0);
        }
    }

    /**
     * Load active events with crew quota fulfillment progress.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function loadActiveEventsProgress(int $organizerProfileId): Collection
    {
        $activeEvents = Event::query()
            ->where('organizer_id', $organizerProfileId)
            ->where('status', EventStatus::Active)
            ->with('positions')
            ->withCount([
                'applications as accepted_count' => fn ($query) => $query->where('status', ApplicationStatus::Accepted),
                'applications as pending_count' => fn ($query) => $query->where('status', ApplicationStatus::Pending),
            ])
            ->orderBy('start_date')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        $today = now()->startOfDay();

        return $activeEvents->map(function (Event $event) use ($today): array {
            $totalQuota = (int) $event->positions->sum('quota');
            $acceptedCount = (int) ($event->accepted_count ?? 0);
            $pendingCount = (int) ($event->pending_count ?? 0);
            $quotaPercent = $totalQuota > 0 ? min(100, (int) round(($acceptedCount / $totalQuota) * 100)) : 0;

            $startDate = $event->start_date?->copy()->startOfDay();
            $endDate = ($event->end_date ?? $event->start_date)?->copy()->endOfDay();
            $isOngoing = $startDate !== null && $endDate !== null && $today->betweenIncluded($startDate, $endDate);

            $startText = $event->start_date?->translatedFormat('d M Y');
            $endText = $event->end_date?->translatedFormat('d M Y');
            $dateText = ($endText && $endText !== $startText)
                ? "{$startText} – {$endText}"
                : ($startText ?? 'Tanggal menyusul');

            $locationText = ($event->location && $event->city && stripos($event->location, $event->city) !== false)
                ? $event->location
                : (trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ') ?: 'Lokasi menyusul');

            return [
                'id' => $event->id,
                'title' => $event->title,
                'date' => $dateText,
                'location' => $locationText,
                'is_ongoing' => $isOngoing,
                'status_label' => $isOngoing ? 'Sedang Berlangsung' : 'Rekrutmen Dibuka',
                'total_quota' => $totalQuota,
                'accepted_count' => $acceptedCount,
                'pending_count' => $pendingCount,
                'quota_percent' => $quotaPercent,
                'action_url' => $pendingCount > 0
                    ? route('eo.applicants.index', ['event_id' => $event->id, 'status' => 'pending'])
                    : route('eo.crew.index', ['event_id' => $event->id]),
                'action_label' => $pendingCount > 0 ? 'Seleksi Pendaftar' : 'Koordinasi Crew',
                'detail_url' => route('eo.events.show', ['event' => $event, 'from' => 'dashboard']),
            ];
        })->values();
    }

    /**
     * Load latest pending applicants waiting for EO review.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function loadRecentApplicants(int $organizerProfileId): Collection
    {
        return Application::query()
            ->where('status', ApplicationStatus::Pending)
            ->whereHas('position.event', fn ($query) => $query->where('organizer_id', $organizerProfileId))
            ->with(['volunteerProfile.user', 'position.event'])
            ->latest('applied_at')
            ->latest('id')
            ->take(4)
            ->get()
            ->map(function (Application $application): array {
                $event = $application->position?->event;
                $volunteerProfile = $application->volunteerProfile;
                $applicantUser = $volunteerProfile?->user;
                $appliedAt = $application->applied_at ?? $application->created_at;
                $name = $applicantUser?->name ?? 'Calon Crew';
                $hasPhoto = ! empty($applicantUser?->avatar_path) || ! empty($volunteerProfile?->photo_path);

                return [
                    'id' => $application->id,
                    'name' => $name,
                    'initials' => $this->makeInitials($name),
                    'avatar_url' => $hasPhoto ? $applicantUser?->avatar_url : null,
                    'position' => $application->position?->name ?? 'Posisi Crew',
                    'event_title' => $event?->title ?? 'Event',
                    'time' => $appliedAt ? $appliedAt->locale('id')->diffForHumans() : 'Baru saja',
                    'url' => $event
                        ? route('eo.applicants.index', ['event_id' => $event->id, 'status' => 'pending'])
                        : route('eo.applicants.index'),
                ];
            })
            ->values();
    }

    /**
     * Load latest billing invoices for this organizer.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function loadRecentPayments(int $organizerProfileId): Collection
    {
        return Payment::query()
            ->whereHas('event', fn ($query) => $query->where('organizer_id', $organizerProfileId))
            ->with('event:id,title')
            ->latest('created_at')
            ->latest('id')
            ->take(3)
            ->get()
            ->map(function (Payment $payment): array {
                $statusValue = $payment->status instanceof PaymentStatus
                    ? $payment->status->value
                    : (string) $payment->status;

                [$statusLabel, $badgeClass, $stripClass] = match ($statusValue) {
                    'paid' => ['Lunas', 'bg-emerald-50 text-emerald-700 border-emerald-200/70', 'bg-emerald-500'],
                    'pending' => ['Menunggu Bayar', 'bg-orange-50 text-orange-700 border-orange-200/70', 'bg-orange-500'],
                    'expired' => ['Kedaluwarsa', 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
                    'failed' => ['Gagal', 'bg-rose-50 text-rose-700 border-rose-200/70', 'bg-rose-500'],
                    default => ['Dibatalkan', 'bg-slate-100 text-slate-600 border-slate-200', 'bg-slate-400'],
                };

                $packageConfig = PublicationPackage::find($payment->package_name ?? '');
                $packageLabel = $packageConfig['name']
                    ?? ($payment->package_name ? ucwords(str_replace('_', ' ', (string) $payment->package_name)) : 'Layanan VOLA');

                return [
                    'id' => $payment->id,
                    'invoice_number' => $payment->invoice_number,
                    'package_name' => $packageLabel,
                    'event_title' => $payment->event?->title ?? 'Event Publikasi',
                    'amount_formatted' => 'Rp '.number_format((int) $payment->amount, 0, ',', '.'),
                    'status_label' => $statusLabel,
                    'badge_class' => $badgeClass,
                    'strip_class' => $stripClass,
                    'time' => ($payment->paid_at ?? $payment->created_at)?->locale('id')->diffForHumans() ?? 'Baru saja',
                    'url' => route('eo.billing.show', ['payment' => $payment, 'from' => 'dashboard']),
                ];
            })
            ->values();
    }

    private function makeInitials(string $name): string
    {
        $words = array_values(array_filter(explode(' ', trim($name))));

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        }

        return strtoupper(substr(trim($name) !== '' ? $name : 'CR', 0, 2));
    }
}
