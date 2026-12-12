<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('search', $request->query('q', ''))), 0, 100);
        $rawCategory = trim((string) $request->query('category', ''));
        $categorySlug = $rawCategory === 'all' ? '' : $rawCategory;
        $sort = trim((string) $request->query('sort', 'terbaru'));
        if (! in_array($sort, ['terbaru', 'deadline', 'terdekat'], true)) {
            $sort = 'terbaru';
        }

        $baseOpenQuery = Event::query()
            ->where('status', EventStatus::Active)
            ->whereNotNull('published_at')
            ->whereDate('registration_deadline', '>=', now()->toDateString());

        $totalOpenEvents = (clone $baseOpenQuery)->count();

        $eventsQuery = (clone $baseOpenQuery)
            ->with(['category', 'organizer', 'positions']);

        if ($search !== '') {
            $eventsQuery->where(function ($query) use ($search): void {
                $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $keyword = "%{$search}%";

                $query->where('title', $operator, $keyword)
                    ->orWhere('city', $operator, $keyword)
                    ->orWhere('location', $operator, $keyword)
                    ->orWhereHas('organizer', function ($orgQuery) use ($operator, $keyword): void {
                        $orgQuery->where('organization_name', $operator, $keyword);
                    })
                    ->orWhereHas('category', function ($catQuery) use ($operator, $keyword): void {
                        $catQuery->where('name', $operator, $keyword);
                    })
                    ->orWhereHas('positions', function ($posQuery) use ($operator, $keyword): void {
                        $posQuery->where('name', $operator, $keyword);
                    });
            });
        }

        if ($categorySlug !== '') {
            $eventsQuery->whereHas('category', function ($catQuery) use ($categorySlug): void {
                $catQuery->where('slug', $categorySlug);
            });
        }

        match ($sort) {
            'deadline' => $eventsQuery->orderBy('registration_deadline', 'asc')->latest('published_at'),
            'terdekat' => $eventsQuery->orderBy('start_date', 'asc')->latest('published_at'),
            default => $eventsQuery->latest('published_at'),
        };

        $events = $eventsQuery
            ->paginate(9)
            ->withQueryString();

        $eventCategories = EventCategory::query()
            ->orderBy('name')
            ->get();

        return view('events.index', compact(
            'events',
            'eventCategories',
            'search',
            'categorySlug',
            'sort',
            'totalOpenEvents'
        ));
    }

    public function show(Request $request, string $slug): View|JsonResponse
    {
        $event = Event::query()
            ->with([
                'category',
                'organizer',
                'positions.applications' => function ($query): void {
                    $query->where('status', ApplicationStatus::Accepted);
                },
            ])
            ->where('slug', $slug)
            ->where('status', EventStatus::Active)
            ->whereNotNull('published_at')
            ->whereDate('registration_deadline', '>=', now()->toDateString())
            ->firstOrFail();

        if ($request->wantsJson() || $request->ajax()) {
            $totalQuota = $event->positions->sum('quota');
            $acceptedCount = $event->positions->sum(fn ($position) => $position->applications->count());
            $progressPercent = $totalQuota > 0 ? min(100, (int) round(($acceptedCount / $totalQuota) * 100)) : 0;

            $applyUrl = auth('crew')->check()
                ? route('events.detail', $event)
                : route('register', ['role' => 'volunteer']);

            return response()->json([
                'id' => $event->id,
                'event_code' => 'ID: EVT-'.($event->start_date ? $event->start_date->format('Y') : now()->format('Y')).'-'.str_pad((string) $event->id, 4, '0', STR_PAD_LEFT),
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description ?: 'Tidak ada deskripsi singkat untuk event ini.',
                'category' => $event->category?->name ?? 'Umum',
                'organizer_name' => $event->organizer?->organization_name ?? 'Penyelenggara VOLA',
                'organizer_type' => $event->organizer?->organization_type ?? 'EO Terverifikasi',
                'location' => $event->location ?? '-',
                'city' => $event->city ?? '',
                'full_location' => trim(($event->location ?? '').($event->city ? ', '.$event->city : ''), ', ') ?: '-',
                'start_date' => $event->start_date ? $event->start_date->translatedFormat('d M Y') : 'Jadwal menyusul',
                'end_date' => $event->end_date ? $event->end_date->translatedFormat('d M Y') : '-',
                'registration_deadline' => $event->registration_deadline ? $event->registration_deadline->translatedFormat('d M Y') : 'Terbuka',
                'status' => $event->status->value,
                'status_badge' => 'Buka Rekrutmen',
                'total_quota' => $totalQuota,
                'accepted_count' => $acceptedCount,
                'progress_percent' => $progressPercent,
                'has_poster' => ! empty($event->poster_path),
                'poster_url' => ! empty($event->poster_path) ? $event->poster_url : null,
                'benefits' => is_array($event->benefits) ? array_values(array_filter($event->benefits)) : ($event->benefits ? [$event->benefits] : []),
                'positions' => $event->positions->map(fn ($position) => [
                    'name' => $position->name,
                    'quota' => $position->quota,
                    'filled' => $position->applications->count(),
                    'description' => $position->description,
                ])->values(),
                'apply_url' => $applyUrl,
                'is_crew_authenticated' => auth('crew')->check(),
            ]);
        }

        return view('events.show', compact('event'));
    }
}
