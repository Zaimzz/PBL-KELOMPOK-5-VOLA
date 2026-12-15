<?php

namespace App\Http\Requests\Eo;

use App\Rules\EmailOrPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware and policy
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:event_categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'registration_deadline' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:start_date'],
            'contact_info' => ['required', 'string', 'max:255', new EmailOrPhone],
            'coordination_link' => ['nullable', 'url', 'max:500'],
            'pic_name' => ['required', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:20'],
            'benefits' => ['nullable', 'array'],
            'benefits.*' => ['string', 'max:100'],
            'poster' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,avif',
                'dimensions:max_width=6000,max_height=6000',
                'max:2048', // 2MB
            ],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama event wajib diisi.',
            'title.max' => 'Nama event tidak boleh lebih dari 255 karakter.',
            'category_id.required' => 'Kategori event wajib dipilih.',
            'category_id.exists' => 'Kategori event tidak valid.',
            'description.required' => 'Deskripsi singkat acara wajib diisi.',
            'description.max' => 'Deskripsi tidak boleh lebih dari 5000 karakter.',
            'location.required' => 'Lokasi acara wajib diisi.',
            'location.max' => 'Lokasi acara tidak boleh lebih dari 255 karakter.',
            'city.required' => 'Kota pelaksanaan wajib diisi.',
            'city.max' => 'Nama kota tidak boleh lebih dari 100 karakter.',
            'start_date.required' => 'Tanggal mulai acara wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.required' => 'Tanggal selesai acara wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'start_time.required' => 'Waktu mulai acara wajib diisi.',
            'start_time.date_format' => 'Format waktu mulai tidak valid (gunakan HH:MM).',
            'end_time.required' => 'Waktu selesai acara wajib diisi.',
            'end_time.date_format' => 'Format waktu selesai tidak valid (gunakan HH:MM).',
            'registration_deadline.required' => 'Batas pendaftaran wajib diisi.',
            'registration_deadline.date' => 'Format tanggal pendaftaran tidak valid.',
            'registration_deadline.after_or_equal' => 'Batas pendaftaran tidak boleh sebelum hari ini.',
            'registration_deadline.before_or_equal' => 'Batas pendaftaran tidak boleh melebihi tanggal mulai acara.',
            'contact_info.required' => 'Info kontak wajib diisi.',
            'contact_info.max' => 'Info kontak tidak boleh lebih dari 255 karakter.',
            'pic_name.required' => 'Nama PIC wajib diisi.',
            'pic_name.max' => 'Nama PIC tidak boleh lebih dari 255 karakter.',
            'coordination_link.url' => 'Link koordinasi harus berupa URL yang valid.',
            'poster.image' => 'Poster harus berupa gambar.',
            'poster.mimes' => 'Poster harus berupa file JPG, PNG, WEBP, atau AVIF.',
            'poster.dimensions' => 'Dimensi poster maksimal 6000 x 6000 piksel.',
            'poster.max' => 'Ukuran poster tidak boleh lebih dari 2 MB.',
        ];
    }
}
