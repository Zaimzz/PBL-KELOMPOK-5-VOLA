<?php

namespace App\Http\Requests\Api\V1;

use App\Rules\EmailOrPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEoEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $presence = $isPatch ? 'sometimes' : 'required';

        return [
            'title' => [$presence, 'required', 'string', 'max:255'],
            'category_id' => [$presence, 'required', 'integer', 'exists:event_categories,id'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'registration_deadline' => ['sometimes', 'nullable', 'date'],
            'contact_info' => ['sometimes', 'nullable', 'string', 'max:255', new EmailOrPhone],
            'coordination_link' => ['sometimes', 'nullable', 'url', 'max:500'],
            'pic_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'pic_phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'benefits' => ['sometimes', 'nullable', 'array'],
            'benefits.*' => ['string', 'max:100'],
        ];
    }
}
