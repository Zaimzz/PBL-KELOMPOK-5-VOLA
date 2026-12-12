<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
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
        return [
            'position_id' => ['required', 'integer', 'exists:event_positions,id'],
            'motivation' => ['required', 'string', 'min:20', 'max:2000'],
            'experience' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'position_id.required' => 'Posisi volunteer wajib dipilih.',
            'position_id.exists' => 'Posisi volunteer tidak ditemukan.',
            'motivation.required' => 'Motivasi melamar wajib diisi.',
            'motivation.min' => 'Motivasi melamar minimal 20 karakter.',
            'motivation.max' => 'Motivasi melamar maksimal 2000 karakter.',
            'experience.max' => 'Pengalaman relevan maksimal 1000 karakter.',
        ];
    }
}
