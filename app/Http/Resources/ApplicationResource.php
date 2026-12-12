<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position_id' => $this->position_id,
            'status' => $this->status instanceof ApplicationStatus ? $this->status->value : $this->status,
            'motivation' => $this->cover_letter,
            'experience' => $this->experience,
            'decision_note' => $this->decision_note,
            'applied_at' => ($this->applied_at ?? $this->created_at)?->toIso8601String(),
            'decided_at' => $this->decided_at?->toIso8601String(),
            'position' => new EventPositionResource($this->whenLoaded('position')),
            'event' => new EventResource($this->whenLoaded('event')),
        ];
    }
}
