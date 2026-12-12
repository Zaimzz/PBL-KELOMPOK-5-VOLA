<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventPositionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'name' => $this->name,
            'category' => $this->category,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'quota' => $this->quota !== null ? (int) $this->quota : null,
            'accepted_count' => $this->whenCounted('acceptedApplications'),
        ];
    }
}
