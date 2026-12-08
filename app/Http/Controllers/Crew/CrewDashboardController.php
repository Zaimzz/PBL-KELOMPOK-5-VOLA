<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CrewDashboardController extends Controller
{
    private const CATEGORY_IMAGES = [
        'festival' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=800',
        'seminar' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800',
        'musik' => 'https://images.unsplash.com/photo-1459749411175-04bf5292ceea?w=800',
        'olahraga' => 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=800',
        'sosial' => 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?w=800',
        'kampus' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=800',
        'komunitas' => 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=800',
        'umum' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800',
    ];

    private function getImageByCategory(?string $category): string
    {
        $key = strtolower(trim($category ?? 'umum'));

        return self::CATEGORY_IMAGES[$key] ?? self::CATEGORY_IMAGES['umum'];
    }

    public function index(Request $request): View
    {
        $authUser = auth()->user();
        $firstName = explode(' ', $authUser->name)[0] ?? 'Crew';
        $volunteerProfile = $authUser->volunteerProfile;

        $activeApplicationsCount = 0;
        $pendingReviewCount = 0;
        $acceptedCount = 0;
        $upcomingAcceptedEvents = collect();
        $recentApplications = collect();

        if ($volunteerProfile !== null) {
            $counts = Application::where('volunteer_profile_id', $volunteerProfile->id)
                ->selectRaw("
                    count(case when status not in ('withdrawn', 'rejected') then 1 end) as active_count,
                    count(case when status = 'pending' then 1 end) as pending_count,
                    count(case when status = 'accepted' then 1 end) as accepted_count
                ")
                ->first();

            $activeApplicationsCount = (int) ($counts->active_count ?? 0);
            $pendingReviewCount = (int) ($counts->pending_count ?? 0);
            $acceptedCount = (int) ($counts->accepted_count ?? 0);

            $now = now();
            $today = $now->toDateString();

            $upcomingAcceptedEvents = Application::query()
                ->where('volunteer_profile_id', $volunteerProfile->id)
                ->where('status', ApplicationStatus::Accepted->value)
                ->whereHas('position.event', function ($query) use ($today): void {
                    $query->where(function ($dateQuery) use ($today): void {
                        $dateQuery->whereDate('end_date', '>=', $today)
                            ->orWhere(function ($fallbackQuery) use ($today): void {
                                $fallbackQuery->whereNull('end_date')
                                    ->whereDate('start_date', '>=', $today);
                            });
                    });
                })
                ->with(['position.event.organizer'])
                ->get()
                ->map(function (Application $application) use ($now): ?array {
                    $event = $application->position?->event;
                    if ($event === null) {
                        return null;
                    }

                    $startDate = $event->start_date?->copy()->startOfDay();
                    $endDate = ($event->end_date ?? $event->start_date)?->copy()->endOfDay();
                    $isOngoing = $startDate !== null && $endDate !== null && $now->betweenIncluded($startDate, $endDate);

                    $startText = $event->start_date?->translatedFormat('d M Y');
                    $endText = $event->end_date?->translatedFormat('d M Y');
                    $dateText = ($endText && $endText !== $startText)
                        ? "{$startText} - {$endText}"
                        : ($startText ?? '-');

                    return [
                        'event_id' => $event->id,
                        'title' => $event->title,
                        'organizer' => $event->organizer?->organization_name ?? 'Penyelenggara',
                        'position' => $application->position?->name ?? 'Crew',
                        'date' => $dateText,
                        'start_timestamp' => $event->start_date?->getTimestamp() ?? PHP_INT_MAX,
                        'location' => ($event->location && $event->city && stripos($event->location, $event->city) !== false)
                            ? $event->location
                            : (trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ') ?: 'Lokasi menyusul'),
                        'status_label' => $isOngoing ? 'Sedang Berlangsung' : 'Akan Datang',
                        'is_ongoing' => $isOngoing,
                        'url' => route('events.detail', ['event' => $event->id, 'from' => 'dashboard']),
                    ];
                })
                ->filter()
                ->sortBy('start_timestamp')
                ->take(3)
                ->values();

            $recentApplications = Application::query()
                ->where('volunteer_profile_id', $volunteerProfile->id)
                ->with(['position.event.organizer'])
                ->latest('applied_at')
                ->latest('id')
                ->take(4)
                ->get()
                ->map(function (Application $application): array {
                    $position = $application->position;
                    $event = $position?->event;

                    $statusValue = $application->status instanceof ApplicationStatus
                        ? $application->status->value
                        : (string) $application->status;

                    $statusLabel = match ($statusValue) {
                        'accepted' => 'Diterima',
                        'rejected' => 'Tidak Lolos',
                        'withdrawn' => 'Dibatalkan',
                        default => 'Menunggu Seleksi',
                    };

                    $badgeClass = match ($statusValue) {
                        'accepted' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200/70',
                        'withdrawn' => 'bg-slate-100 text-slate-600 border-slate-200',
                        default => 'bg-amber-50 text-amber-700 border-amber-200/70',
                    };

                    $appliedAt = $application->applied_at ?? $application->created_at;

                    return [
                        'id' => $application->id,
                        'event_title' => $event?->title ?? 'Event Tidak Ditemukan',
                        'organizer' => $event?->organizer?->organization_name ?? 'Penyelenggara',
                        'position' => $position?->name ?? 'Posisi Crew',
                        'status' => $statusValue,
                        'status_label' => $statusLabel,
                        'badge_class' => $badgeClass,
                        'time' => $appliedAt ? $appliedAt->locale('id')->diffForHumans() : 'Baru saja',
                        'url' => $event ? route('events.detail', ['event' => $event->id, 'from' => 'dashboard']) : route('applications.index'),
                    ];
                })
                ->values();
        }

        $selectedCategory = strtolower(
            trim((string) $request->query('category', 'all'))
        );

        $recommendedEvents = Cache::remember(
            'crew_recommended_events_'.$selectedCategory,
            30,
            function () use ($selectedCategory): array {
                $query = Event::query()
                    ->with(['category', 'organizer', 'positions'])
                    ->where('status', EventStatus::Active)
                    ->whereNotNull('published_at')
                    ->whereDate('registration_deadline', '>=', now()->toDateString());

                if ($selectedCategory !== 'all' && $selectedCategory !== '') {
                    $query->whereHas('category', function ($categoryQuery) use ($selectedCategory) {
                        $categoryQuery->where('slug', $selectedCategory)
                            ->orWhere('name', $selectedCategory);
                    });
                }

                $dbEvents = $query
                    ->latest('published_at')
                    ->get();

                return $dbEvents->map(function (Event $event): array {
                    $positionNames = $event->positions->pluck('name');
                    $positionsText = $positionNames->take(3)->implode(', ');

                    if ($positionNames->count() > 3) {
                        $positionsText .= '... ('.$positionNames->count().' posisi)';
                    }

                    $startDate = $event->start_date?->translatedFormat('d M Y');
                    $endDate = $event->end_date?->translatedFormat('d M Y');

                    $dateFormatted = $endDate && $endDate !== $startDate
                        ? $startDate.' – '.$endDate
                        : ($startDate ?? '-');

                    $isVerified = $event->organizer?->verification_status === VerificationStatus::Verified;

                    return [
                        'id' => $event->id,
                        'title' => $event->title,
                        'category' => $event->category?->name ?? 'Umum',
                        'category_slug' => strtolower($event->category?->slug ?? 'umum'),
                        'filter_category' => strtolower($event->category?->name ?? 'umum'),
                        'organizer' => $event->organizer?->organization_name ?? '-',
                        'organizer_verified' => $isVerified,
                        'location' => ($event->location && $event->city && stripos($event->location, $event->city) !== false)
                            ? $event->location
                            : trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', '),
                        'date' => $dateFormatted,
                        'status' => 'Open Volunteer',
                        'status_badge_type' => 'success',
                        'image' => $event->poster_url,
                        'positions_list' => $positionsText ?: 'Belum ada posisi',
                    ];
                })->values()->all();
            }
        );

        $categories = [
            ['slug' => 'all', 'name' => 'Semua'],
            ['slug' => 'festival', 'name' => 'Festival'],
            ['slug' => 'seminar', 'name' => 'Seminar'],
            ['slug' => 'workshop', 'name' => 'Workshop'],
            ['slug' => 'social', 'name' => 'Sosial'],
        ];

        return view('crew.dashboard', compact(
            'firstName',
            'activeApplicationsCount',
            'pendingReviewCount',
            'acceptedCount',
            'upcomingAcceptedEvents',
            'recentApplications',
            'recommendedEvents',
            'categories',
            'selectedCategory'
        ));
    }
}
