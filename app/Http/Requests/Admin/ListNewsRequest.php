<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListNewsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'daily_page' => ['sometimes', 'integer', 'min:1'],
            'review_page' => ['sometimes', 'integer', 'min:1'],
            'published_page' => ['sometimes', 'integer', 'min:1'],
            'selected' => ['sometimes', 'integer', 'min:1'],
            'review_sort' => ['sometimes', Rule::in(['id', 'title', 'eo', 'email'])],
            'review_direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'published_sort' => ['sometimes', Rule::in(['id', 'title', 'activity_date', 'open_volunteer_date', 'status'])],
            'published_direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ];
    }
}
