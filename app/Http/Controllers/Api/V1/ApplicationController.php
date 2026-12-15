<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\EventPosition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApplicationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,processing,accepted,rejected,withdrawn'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $profile = $request->user()->volunteerProfile;

        if (! $profile) {
            return response()->json([
                'data' => [],
                'links' => [
                    'first' => null,
                    'last' => null,
                    'prev' => null,
                    'next' => null,
                ],
                'meta' => [
                    'current_page' => 1,
                    'per_page' => (int) ($validated['per_page'] ?? 15),
                    'total' => 0,
                ],
            ]);
        }

        $perPage = (int) ($validated['per_page'] ?? 15);

        $applications = $profile->applications()
            ->with(['position', 'event.category', 'event.organizer'])
            ->when($validated['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
            ->latest('applied_at')
            ->latest('id')
            ->paginate($perPage);

        return ApplicationResource::collection($applications);
    }

    public function show(Request $request, Application $application): ApplicationResource|JsonResponse
    {
        $profile = $request->user()->volunteerProfile;

        if (! $profile || $application->volunteer_profile_id !== $profile->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke lamaran ini.',
            ], 403);
        }

        $application->load(['position', 'event.category', 'event.organizer']);

        return new ApplicationResource($application);
    }

    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $profile = $request->user()->volunteerProfile;

        if (! $profile) {
            return response()->json([
                'message' => 'Anda harus melengkapi profil volunteer terlebih dahulu.',
            ], 422);
        }

        $validated = $request->validated();
        $position = EventPosition::with('event')->findOrFail($validated['position_id']);
        $event = $position->event;

        if (! $event || $event->status !== EventStatus::Active) {
            return response()->json([
                'message' => 'Event ini sedang tidak menerima pendaftaran.',
            ], 422);
        }

        if ($event->registration_deadline && $event->registration_deadline->lt(today())) {
            return response()->json([
                'message' => 'Batas pendaftaran event ini sudah lewat.',
            ], 422);
        }

        $acceptedCount = Application::where('position_id', $position->id)
            ->where('status', ApplicationStatus::Accepted)
            ->count();

        if ($position->quota > 0 && $acceptedCount >= $position->quota) {
            return response()->json([
                'message' => 'Kuota untuk posisi ini sudah terpenuhi.',
            ], 422);
        }

        $alreadyAcceptedInEvent = $profile->applications()
            ->where('status', ApplicationStatus::Accepted)
            ->whereHas('position', fn ($query) => $query->where('event_id', $event->id))
            ->exists();

        if ($alreadyAcceptedInEvent) {
            return response()->json([
                'message' => 'Anda sudah diterima di event ini, sehingga tidak dapat melamar posisi lain pada event yang sama.',
            ], 409);
        }

        $dateConflict = Application::findDateConflictForEvent($profile->id, $event);

        if ($dateConflict) {
            return response()->json([
                'message' => Application::formatDateConflictMessage($dateConflict),
            ], 409);
        }

        $alreadyApplied = $profile->applications()
            ->where('position_id', $position->id)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'message' => 'Anda sudah melamar untuk posisi ini.',
            ], 409);
        }

        $application = $profile->applications()->create([
            'position_id' => $position->id,
            'status' => ApplicationStatus::Pending,
            'cover_letter' => $validated['motivation'],
            'experience' => $validated['experience'] ?? null,
            'applied_at' => now(),
        ]);

        $application->load(['position', 'event.category', 'event.organizer']);

        return (new ApplicationResource($application))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.applications.show', $application));
    }
}
