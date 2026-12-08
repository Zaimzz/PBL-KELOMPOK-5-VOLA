<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Models\Application;
use App\Models\Event;
use App\Models\OrganizerProfile;
use Illuminate\Support\Facades\Cache;

/**
 * Menghitung angka badge navigasi sidebar EO (pendaftar menunggu seleksi,
 * event menunggu pembayaran, dan event ditolak) dengan cache singkat.
 */
class EoNavigationCounts
{
    private const CACHE_TTL_SECONDS = 30;

    /**
     * @return array{pending_applicants: int, awaiting_payment: int, rejected_events: int}
     */
    public static function for(?OrganizerProfile $organizerProfile): array
    {
        if (! $organizerProfile) {
            return ['pending_applicants' => 0, 'awaiting_payment' => 0, 'rejected_events' => 0];
        }

        return Cache::remember(self::cacheKey($organizerProfile->id), self::CACHE_TTL_SECONDS, function () use ($organizerProfile): array {
            $statusCounts = Event::query()
                ->where('organizer_id', $organizerProfile->id)
                ->whereIn('status', [EventStatus::AwaitingPayment, EventStatus::Rejected])
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $pendingApplicants = Application::query()
                ->where('status', ApplicationStatus::Pending)
                ->whereHas('position.event', fn ($query) => $query->where('organizer_id', $organizerProfile->id))
                ->count();

            return [
                'pending_applicants' => $pendingApplicants,
                'awaiting_payment' => (int) ($statusCounts[EventStatus::AwaitingPayment->value] ?? 0),
                'rejected_events' => (int) ($statusCounts[EventStatus::Rejected->value] ?? 0),
            ];
        });
    }

    public static function forget(int $organizerProfileId): void
    {
        Cache::forget(self::cacheKey($organizerProfileId));
    }

    private static function cacheKey(int $organizerProfileId): string
    {
        return 'eo_nav_counts_'.$organizerProfileId;
    }
}
