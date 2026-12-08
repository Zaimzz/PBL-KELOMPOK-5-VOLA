<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Support\ImageUploadService;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private ImageUploadService $images) {}

    public function show(): View
    {
        $user = Auth::user();
        $profile = $user->volunteerProfile;
        $skills = is_array($profile?->skills) ? $profile->skills : [];

        $availableSkills = [
            'Liaison Officer (LO)', 'Dokumentasi & Media', 'Registrasi & Ticketing',
            'Stage Crew', 'Keamanan / Security', 'Konsumsi & Logistik',
            'MC / Host', 'Desain Grafis', 'Videografer', 'First Aid / Medis',
        ];

        return view('crew.profile', compact('user', 'profile', 'skills', 'availableSkills'));
    }

    public function edit(): View
    {
        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $cities = [
            'Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Semarang',
            'Makassar', 'Palembang', 'Tangerang', 'Depok', 'Yogyakarta',
            'Malang', 'Bekasi', 'Batam', 'Pekanbaru', 'Denpasar',
            'Samarinda', 'Balikpapan', 'Pontianak', 'Manado', 'Padang',
            'Lampung', 'Jambi', 'Banjarmasin', 'Mataram', 'Kupang',
            'Jayapura', 'Ambon', 'Sorong', 'Ternate', 'Banda Aceh',
        ];

        if ($profile?->city && ! in_array($profile->city, $cities, true)) {
            $cities[] = $profile->city;
        }

        return view('crew.profile-edit', compact('user', 'profile', 'cities'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'institution' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'dimensions:max_width=4000,max_height=4000', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'phone.min' => 'Nomor kontak minimal 8 karakter.',
            'phone.max' => 'Nomor kontak maksimal 20 karakter.',
            'phone.regex' => 'Format nomor kontak tidak valid.',
            'institution.max' => 'Nama instansi maksimal 255 karakter.',
            'bio.max' => 'Tentang saya maksimal 1000 karakter.',
            'city.max' => 'Nama domisili maksimal 255 karakter.',
            'photo.image' => 'Berkas foto harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, PNG, WEBP, atau AVIF.',
            'photo.dimensions' => 'Resolusi foto maksimal 4000x4000 piksel.',
            'photo.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        $userUpdates = [];
        if ($validated['name'] !== $user->name) {
            $userUpdates['name'] = $validated['name'];
        }
        $normalizedPhone = $validated['phone'] ?? null;
        if ($normalizedPhone !== $user->phone) {
            $userUpdates['phone'] = $normalizedPhone;
        }
        if (! empty($userUpdates)) {
            $user->update($userUpdates);
        }

        if ($request->hasFile('photo')) {
            $path = $this->images->store($request->file('photo'), 'profiles', 640);

            if ($profile && $profile->photo_path) {
                MediaStorage::deleteSafe($profile->photo_path);
            }

            $validated['photo_path'] = $path;
        }

        $dataToUpdate = array_merge(
            Arr::only($validated, ['bio', 'city', 'institution']),
            isset($validated['photo_path']) ? ['photo_path' => $validated['photo_path']] : []
        );

        $user->volunteerProfile()->updateOrCreate(
            ['user_id' => $user->id],
            $dataToUpdate
        );

        return redirect()->route('crew.profile.show')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updateSkills(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'skills' => ['nullable', 'array', 'max:20'],
            'skills.*' => ['string', 'max:100'],
            'custom_skill' => ['nullable', 'string', 'max:100'],
        ], [
            'skills.array' => 'Format daftar keahlian tidak valid.',
            'skills.max' => 'Maksimal 20 keahlian dapat dipilih.',
            'skills.*.string' => 'Setiap item keahlian harus berupa teks.',
            'skills.*.max' => 'Nama keahlian maksimal 100 karakter.',
            'custom_skill.max' => 'Keahlian tambahan maksimal 100 karakter.',
        ]);

        $user = Auth::user();
        $selectedSkills = array_values(array_filter(array_map(
            static fn (string $skill): string => trim($skill),
            $validated['skills'] ?? []
        )));
        $customSkill = trim((string) ($validated['custom_skill'] ?? ''));

        if ($customSkill !== '') {
            $selectedSkills[] = $customSkill;
        }

        $finalSkills = array_values(array_unique($selectedSkills));

        $user->volunteerProfile()->updateOrCreate(
            ['user_id' => $user->id],
            ['skills' => $finalSkills]
        );

        return redirect()->route('crew.profile.show')->with('status', 'Keahlian berhasil diperbarui.');
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,avif', 'max:5120'],
            'type' => ['required', 'in:cv_path,portfolio_path'],
        ], [
            'file.required' => 'File dokumen wajib dipilih.',
            'file.file' => 'Dokumen yang diunggah tidak valid.',
            'file.mimes' => 'Format dokumen harus PDF, JPG, PNG, WEBP, atau AVIF.',
            'file.max' => 'Ukuran dokumen maksimal 5MB.',
            'type.required' => 'Tipe dokumen wajib ditentukan.',
            'type.in' => 'Tipe dokumen tidak valid.',
        ]);

        $user = Auth::user();
        $profile = $user->volunteerProfile;
        $documentType = $validated['type'];

        $path = $this->images->store($request->file('file'), 'documents');

        if ($profile && $profile->{$documentType}) {
            MediaStorage::deleteSafe($profile->{$documentType});
        }

        $user->volunteerProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [$documentType => $path]
        );

        return response()->json([
            'success' => true,
            'url' => MediaStorage::documentUrl($path),
            'filename' => basename($path),
            'message' => 'File berhasil diunggah!',
        ]);
    }

    public function deleteDocument(string $type): RedirectResponse
    {
        if (! in_array($type, ['cv_path', 'portfolio_path'], true)) {
            abort(400, 'Tipe dokumen tidak valid.');
        }

        $user = Auth::user();
        $profile = $user->volunteerProfile;

        if ($profile && $profile->{$type}) {
            MediaStorage::deleteSafe($profile->{$type});
            $profile->update([$type => null]);
        }

        return redirect()->route('crew.profile.show')->with('status', 'File berhasil dihapus.');
    }
}
