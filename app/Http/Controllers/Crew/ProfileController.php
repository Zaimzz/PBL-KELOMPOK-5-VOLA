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

        return view('crew.profile-edit', compact('user', 'profile', 'cities'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'city' => 'nullable|string|max:255',
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'dimensions:max_width=4000,max_height=4000', 'max:2048'],
        ]);

        if ($validated['name'] !== $user->name) {
            $user->update(['name' => $validated['name']]);
        }

        if ($request->hasFile('photo')) {
            $path = $this->images->store($request->file('photo'), 'profiles', 640);

            if ($profile && $profile->photo_path) {
                MediaStorage::deleteSafe($profile->photo_path);
            }

            $validated['photo_path'] = $path;
        }

        $dataToUpdate = array_merge(
            Arr::only($validated, ['bio', 'city']),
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
        $request->validate([
            'skills' => 'nullable|array',
            'custom_skill' => 'nullable|string|max:100',
        ]);

        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $selectedSkills = $request->input('skills', []);
        $customSkill = trim($request->input('custom_skill'));

        if (! empty($customSkill)) {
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
        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,avif|max:5120',
            'type' => 'required|in:cv_path,portfolio_path',
        ]);

        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $path = $this->images->store($request->file('file'), 'documents');

        if ($profile && $profile->{$request->type}) {
            MediaStorage::deleteSafe($profile->{$request->type});
        }

        $user->volunteerProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [$request->type => $path]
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
        if (! in_array($type, ['cv_path', 'portfolio_path'])) {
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
