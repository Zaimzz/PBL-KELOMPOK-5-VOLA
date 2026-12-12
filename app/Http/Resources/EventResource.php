<?php

namespace App\Http\Resources;

use App\Enums\EventStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'location' => $this->location,
            'city' => $this->city,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'registration_deadline' => $this->registration_deadline?->toDateString(),
            'benefits' => $this->benefits ?? [],
            'status' => $this->status instanceof EventStatus ? $this->status->value : $this->status,
            'poster_url' => $this->poster_url,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'organizer' => new OrganizerResource($this->whenLoaded('organizer')),
            'positions' => EventPositionResource::collection($this->whenLoaded('positions')),
            'positions_count' => $this->whenCounted('positions'),
        ];
    }
}
