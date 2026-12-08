<?php

namespace App\Http\Controllers\Crew;

use App\Enums\EventStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SearchController extends Controller
{
    private function getImageByCategory(?string $category): string
    {
        return asset('images/event-placeholder.svg');
    }

    public function index(Request $request): View
    {
        $query = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $category = mb_substr(trim((string) $request->input('category', 'Semua')), 0, 100);
        $location = mb_substr(trim((string) $request->input('location', '')), 0, 100);
        $position = array_values(array_filter(array_map(
            static fn (mixed $item): string => is_string($item) ? mb_substr(trim($item), 0, 100) : '',
            (array) $request->input('position', [])
        )));
        $sort = strtolower((string) $request->input('sort', 'terdekat'));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 6;

        $dbQuery = Event::query()
            ->with(['category', 'organizer', 'positions'])
            ->where('status', EventStatus::Active)
            ->whereNotNull('published_at')
            ->whereDate('registration_deadline', '>=', now()->toDateString());

        $operator = $dbQuery->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        $status = (array) $request->input('status', []);
        $time = $request->input('time', '');

        if (! empty($status)) {
            $supportsOpenVolunteer = in_array('Open Volunteer', $status, true);

            if (! $supportsOpenVolunteer) {
                $dbQuery->whereRaw('1 = 0');
            }
        }

        if ($time === 'bulan-ini') {
            $dbQuery->whereDate('registration_deadline', '>=', now()->toDateString())
                ->whereDate('registration_deadline', '<=', now()->addDays(30)->toDateString());
        }

        if ($query !== '') {
            $dbQuery->where(function ($q) use ($query, $operator) {
                $q->where('title', $operator, '%'.$query.'%')
                    ->orWhere('location', $operator, '%'.$query.'%')
                    ->orWhere('city', $operator, '%'.$query.'%')
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', $operator, '%'.$query.'%'))
                    ->orWhereHas('organizer', fn ($oq) => $oq->where('organization_name', $operator, '%'.$query.'%'))
                    ->orWhereHas('positions', fn ($pq) => $pq->where('name', $operator, '%'.$query.'%'));
            });
        }

        if ($category !== '' && ! in_array($category, ['Semua', 'Semua Kategori'], true)) {
            $dbQuery->whereHas('category', fn ($cq) => $cq->where('name', $operator, '%'.$category.'%'));
        }

        if ($location !== '' && $location !== 'Semua Lokasi') {
            $dbQuery->where(function ($q) use ($location, $operator) {
                $q->where('city', $operator, '%'.$location.'%')
                    ->orWhere('location', $operator, '%'.$location.'%');
            });
        }

        if (! empty($position)) {
            $dbQuery->where(function ($q) use ($position, $operator) {
                foreach ($position as $pos) {
                    $q->orWhereHas('positions', fn ($pq) => $pq->where('name', $operator, '%'.$pos.'%'));
                }
            });
        }

        if (str_contains($sort, 'baru')) {
            $sort = 'terbaru';
            $dbQuery->orderByDesc('published_at');
        } elseif (str_contains($sort, 'populer')) {
            $sort = 'terpopuler';
            $dbQuery->withCount('positions')->orderByDesc('positions_count');
        } else {
            $sort = 'terdekat';
            $dbQuery->orderBy('registration_deadline');
        }

        $searchCacheKey = 'crew_search_'.md5(json_encode([
            $query,
            $category,
            $location,
            $position,
            $status,
            $time,
            $sort,
        ], JSON_UNESCAPED_UNICODE));

        $allEvents = Cache::remember($searchCacheKey, 30, function () use ($dbQuery) {
            return $dbQuery->get()->map(function (Event $event) {
                $positionNames = $event->positions->pluck('name');
                $positionsText = $positionNames->take(3)->implode(', ');
                if ($positionNames->count() > 3) {
                    $positionsText .= '... ('.$positionNames->count().' posisi)';
                }

                $positionCount = $event->positions->count();
                $daysLeft = (int) now()->startOfDay()->diffInDays($event->registration_deadline, false);
                $daysLeft = max(0, $daysLeft);

                if ($daysLeft <= 7) {
                    $slotType = 'urgent';
                    $slotLabel = 'Sisa '.$daysLeft.' Hari';
                } elseif ($positionCount > 0) {
                    $slotType = 'position';
                    $slotLabel = $positionCount.' Posisi Dibuka';
                } else {
                    $slotType = 'interview';
                    $slotLabel = 'Seleksi Interview';
                }

                $startDate = $event->start_date?->translatedFormat('d M Y');
                $endDate = $event->end_date?->translatedFormat('d M Y');
                $dateFormatted = $endDate && $endDate !== $startDate ? $startDate.' – '.$endDate : ($startDate ?? '-');

                $imageUrl = $event->poster_url;
                $isVerified = $event->organizer?->verification_status === VerificationStatus::Verified;

                $locationText = ($event->location && $event->city && stripos($event->location, $event->city) !== false)
                    ? $event->location
                    : trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ');
                $categoryName = $event->category?->name ?? 'Umum';
                $organizerName = $event->organizer?->organization_name ?? '-';

                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'category' => $categoryName,
                    'filter_category' => strtolower($categoryName),
                    'organizer' => $organizerName,
                    'is_verified' => $isVerified,
                    'status_badge' => 'Open Volunteer',
                    'status_badge_type' => 'success',
                    'date' => $dateFormatted,
                    'location' => $locationText,
                    'positions' => $positionsText ?: 'Belum ada posisi',
                    'position_names' => $positionNames->map(fn ($p) => mb_strtolower((string) $p))->values()->all(),
                    'days_left' => $daysLeft,
                    'position_count' => $positionCount,
                    'slot_label' => $slotLabel,
                    'slot_type' => $slotType,
                    'image' => $imageUrl,
                    'detail_url' => route('events.detail', ['event' => $event->id, 'from' => 'search']),
                    'published_ts' => $event->published_at?->timestamp ?? 0,
                    'deadline_ts' => $event->registration_deadline?->timestamp ?? 0,
                    'search_text' => mb_strtolower(trim(implode(' ', [
                        $event->title,
                        $organizerName,
                        $categoryName,
                        $locationText,
                        $positionNames->implode(' '),
                    ]))),
                ];
            })->values()->all();
        });

        $allEvents = collect($allEvents);
        $allEventsData = $allEvents->values()->all();
        $hasServerFilters = $query !== ''
            || ($category !== '' && ! in_array($category, ['Semua', 'Semua Kategori'], true))
            || ($location !== '' && $location !== 'Semua Lokasi')
            || ! empty($position)
            || ! empty($status)
            || $time !== '';

        $totalEvents = $allEvents->count();
        $totalPages = (int) ceil($totalEvents / $perPage);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * $perPage;
        $paginatedEvents = $allEvents->slice($offset, $perPage)->values();

        $categories = ['Semua', 'Festival', 'Seminar', 'Musik', 'Olahraga', 'Sosial', 'Kampus', 'Komunitas'];
        $locations = ['Semua Lokasi', 'Jakarta', 'Bandung', 'Yogyakarta', 'Surabaya', 'Bali'];

        return view('crew.search', compact(
            'paginatedEvents',
            'allEventsData',
            'hasServerFilters',
            'totalEvents',
            'totalPages',
            'page',
            'perPage',
            'query',
            'category',
            'location',
            'position',
            'sort',
            'status',
            'time',
            'categories',
            'locations',
        ));
    }
}
