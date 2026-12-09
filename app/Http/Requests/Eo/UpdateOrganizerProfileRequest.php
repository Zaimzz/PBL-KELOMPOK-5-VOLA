<?php

namespace App\Http\Requests\Eo;

use App\Enums\VerificationStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->organizerProfile === null
            || $this->user()->organizerProfile->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,avif',
                'dimensions:max_width=4000,max_height=4000',
                'max:2048', // 2 MB
            ],
            'remove_avatar' => ['nullable', 'boolean'],
            'organization_name' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:100'],
            'pic_name' => ['required', 'string', 'max:255'],
            'pic_phone' => [
                'required',
                'string',
                'min:10',
                'max:20',
                'regex:/^(\+62|62|0)[0-9\s\-]+$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $digitsOnly = preg_replace('/\D+/', '', (string) $value);
                    $digitCount = strlen((string) $digitsOnly);
                    if ($digitCount < 10 || $digitCount > 15) {
                        $fail('Nomor telepon PIC harus terdiri dari 10 hingga 15 digit angka.');
                    }
                },
            ],
            'social_link' => ['nullable', 'url', 'max:255'],
            'document' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp,avif',
                'max:5120', // 5 MB
                function (string $attribute, mixed $value, Closure $fail): void {
                    $status = $this->user()?->organizerProfile?->verification_status;
                    if (in_array($status, [VerificationStatus::Pending, VerificationStatus::Verified], true)) {
                        $fail('Dokumen legal tidak dapat diubah karena akun sedang menunggu verifikasi atau sudah terverifikasi.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.image' => 'Foto profil harus berupa file gambar yang valid.',
            'avatar.mimes' => 'Format foto profil harus JPG, PNG, WEBP, atau AVIF.',
            'avatar.dimensions' => 'Resolusi foto profil maksimal 4000x4000 piksel.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'organization_name.required' => 'Nama organisasi wajib diisi.',
            'organization_name.max' => 'Nama organisasi maksimal 255 karakter.',
            'organization_type.required' => 'Jenis organisasi wajib dipilih.',
            'organization_type.max' => 'Jenis organisasi maksimal 100 karakter.',
            'description.required' => 'Deskripsi organisasi wajib diisi.',
            'description.max' => 'Deskripsi maksimal 2000 karakter.',
            'city.required' => 'Kota/domisili wajib diisi.',
            'city.max' => 'Kota maksimal 100 karakter.',
            'pic_name.required' => 'Nama PIC wajib diisi.',
            'pic_name.max' => 'Nama PIC maksimal 255 karakter.',
            'pic_phone.required' => 'Nomor telepon PIC wajib diisi.',
            'pic_phone.min' => 'Nomor telepon PIC minimal 10 karakter.',
            'pic_phone.max' => 'Nomor telepon PIC maksimal 20 karakter.',
            'pic_phone.regex' => 'Format nomor telepon PIC tidak valid. Awali dengan 0, 62, atau +62 dan hanya gunakan angka, spasi, atau tanda hubung.',
            'social_link.url' => 'Social link harus berupa URL yang valid (contoh: https://instagram.com/nama).',
            'social_link.max' => 'Social link maksimal 255 karakter.',
            'document.file' => 'Dokumen harus berupa file.',
            'document.mimes' => 'Dokumen harus berformat PDF, JPG, PNG, WEBP, atau AVIF.',
            'document.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }
}
