<?php

namespace App\Http\Resources;

use App\Enums\VerificationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_name' => $this->organization_name,
            'organization_type' => $this->organization_type,
            'city' => $this->city,
            'verification_status' => $this->verification_status instanceof VerificationStatus
                ? $this->verification_status->value
                : $this->verification_status,
            'logo_url' => $this->whenLoaded('user', fn () => $this->logo_url),
        ];
    }
}
