<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEoEventRequest;
use App\Http\Requests\Api\V1\UpdateEoEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EoEventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Event::class);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:draft,pending_review,active,rejected,closed,finished'],
            'sort' => ['sometimes', 'in:created_at,-created_at,start_date,-start_date,title,-title'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $validated['sort'] ?? '-created_at';
        $sortColumn = ltrim($sort, '-');
        $sortDirection = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $perPage = (int) ($validated['per_page'] ?? 15);

        $events = $request->user()->organizerProfile
            ->events()
            ->with(['category'])
            ->withCount('positions')
            ->when($validated['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('id')
            ->paginate($perPage);

        return EventResource::collection($events);
    }

    public function store(StoreEoEventRequest $request): JsonResponse
    {
        Gate::authorize('create', Event::class);

        $data = $request->validated();
        $organizer = $request->user()->organizerProfile;

        $baseSlug = Str::slug($data['title']);
        $slug = $baseSlug.'-'.Str::lower(Str::random(6));

        $event = $organizer->events()->create([
            ...$data,
            'slug' => $slug,
            'status' => EventStatus::Draft,
        ]);

        $event->load(['category', 'organizer']);

        return (new EventResource($event))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.eo.events.show', $event));
    }

    public function show(Event $event): EventResource
    {
        Gate::authorize('view', $event);

        $event->load(['category', 'organizer', 'positions']);

        return new EventResource($event);
    }

    public function update(UpdateEoEventRequest $request, Event $event): EventResource
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        return new EventResource($event->fresh(['category', 'organizer']));
    }

    public function destroy(Event $event): Response
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return response()->noContent();
    }
}
