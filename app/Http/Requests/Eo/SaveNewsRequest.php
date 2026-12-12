<?php

namespace App\Http\Requests\Eo;

use App\Enums\UserRole;
use App\Models\NewsArticle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveNewsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $news = $this->route('news');

        return $this->user()?->role === UserRole::Eo
            && (! $news instanceof NewsArticle || ($news->user_id === $this->user()->id && $news->isEditableByEo()));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:30000'],
            'activity_date' => ['required', 'date_format:Y-m-d'],
            'open_volunteer_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:activity_date'],
            'cover_image' => [$this->route('news')?->hasCover() ? 'nullable' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
            'cover_url' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'cover_image.required' => 'Gambar sampul wajib diunggah.',
            'open_volunteer_date.required' => 'Tanggal open volunteer wajib diisi.',
            'open_volunteer_date.before_or_equal' => 'Tanggal open volunteer harus sebelum atau sama dengan hari acara.',
            'cover_image.image' => 'Sampul harus berupa gambar.',
            'cover_image.mimes' => 'Gunakan gambar JPG, PNG, WebP, atau AVIF.',
            'cover_image.max' => 'Ukuran gambar maksimal 2 MB.',
            'cover_url.prohibited' => 'Unggah gambar melalui pilihan berkas, bukan URL.',
        ];
    }
}
