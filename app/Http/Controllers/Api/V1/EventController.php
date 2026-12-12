<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'q' => ['sometimes', 'string', 'max:100'],
            'sort' => ['sometimes', 'in:published_at,-published_at,start_date,-start_date,title,-title'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $validated['sort'] ?? '-published_at';
        $sortColumn = ltrim($sort, '-');
        $sortDirection = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $events = Event::query()
            ->where('status', EventStatus::Active)
            ->whereNotNull('published_at')
            ->with(['category', 'organizer'])
            ->withCount('positions')
            ->when($validated['category'] ?? null, function ($query, string $category): void {
                $query->whereHas('category', fn ($cq) => $cq->where('slug', $category));
            })
            ->when($validated['city'] ?? null, function ($query, string $city): void {
                $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $query->where('city', $operator, '%'.$city.'%');
            })
            ->when($validated['q'] ?? null, function ($query, string $q): void {
                $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $query->where(function ($sq) use ($q, $operator): void {
                    $sq->where('title', $operator, '%'.$q.'%')
                        ->orWhere('description', $operator, '%'.$q.'%');
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id')
            ->paginate($perPage);

        return EventResource::collection($events);
    }

    public function show(Request $request, Event $event): JsonResponse
    {
        if ($event->status !== EventStatus::Active || $event->published_at === null) {
            return response()->json([
                'message' => 'Resource tidak ditemukan.',
            ], 404);
        }

        $event->load([
            'category',
            'organizer',
            'positions' => fn ($query) => $query->withCount('acceptedApplications'),
        ]);

        $response = (new EventResource($event))->response();
        $response->setEtag(md5($event->id.'|'.$event->updated_at?->toIso8601String()));
        $response->isNotModified($request);

        return $response;
    }
}
