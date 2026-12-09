<?php

namespace App\Http\Controllers\Eo;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Eo\UpdateOrganizerProfileRequest;
use App\Support\ImageUploadService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizerProfileController extends Controller
{
    public function __construct(private ImageUploadService $images) {}

    /**
     * Tampilkan halaman profil organisasi EO yang sedang login.
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $profile = $user->organizerProfile;
        $events = collect();

        if ($profile) {
            $events = $profile->events()
                ->with('category')
                ->withCount('positions')
                ->latest('created_at')
                ->limit(4)
                ->get();
        }

        return view('eo.organization.index', compact('profile', 'events'));
    }

    /**
     * Tampilkan form edit profil organisasi.
     */
    public function edit(Request $request): View
    {
        $profile = $request->user()->organizerProfile;

        return view('eo.organization.edit', compact('profile'));
    }

    /**
     * Simpan perubahan profil (tanpa mengubah verification_status).
     */
    public function update(UpdateOrganizerProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Handle foto profil / logo EO ke Supabase Storage (subfolder profiles)
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->images->store($request->file('avatar'), 'profiles', 640);

            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
                MediaStorage::deleteSafe($user->avatar_path);
            }

            $user->update(['avatar_path' => $avatarPath]);
        } elseif ($request->boolean('remove_avatar') && $user->avatar_path) {
            if (! str_starts_with($user->avatar_path, 'http')) {
                MediaStorage::deleteSafe($user->avatar_path);
            }

            $user->update(['avatar_path' => null]);
        }

        $profile = $user->organizerProfile;
        $isDocumentLocked = in_array($profile?->verification_status, [VerificationStatus::Pending, VerificationStatus::Verified], true);

        // Handle document upload ke Supabase Storage hanya jika belum pending/verified
        if (! $isDocumentLocked && $request->hasFile('document')) {
            $path = $this->images->store($request->file('document'), 'documents');
            $validated['document_path'] = $path;
        }

        // Hapus key file/helper dari validated agar tidak masuk fillable organizer_profiles
        unset($validated['document'], $validated['avatar'], $validated['remove_avatar']);

        if ($profile) {
            // Hapus dokumen lama jika ada dokumen baru secara aman
            if (isset($validated['document_path']) && $profile->document_path) {
                MediaStorage::deleteSafe($profile->document_path);
            }

            // Jangan izinkan EO mengubah status verifikasi
            unset(
                $validated['verification_status'],
                $validated['verified_by'],
                $validated['verified_at'],
                $validated['rejection_reason'],
            );

            $profile->update($validated);
        } else {
            // Buat profile baru dengan status null (belum diajukan)
            unset(
                $validated['verification_status'],
                $validated['verified_by'],
                $validated['verified_at'],
                $validated['rejection_reason'],
            );

            $user->organizerProfile()->create($validated);
        }

        return redirect()
            ->route('eo.organization')
            ->with('success', 'Profil organisasi berhasil disimpan.');
    }

    /**
     * Ajukan verifikasi (pending) atau ajukan kembali setelah rejected.
     * Hanya diizinkan jika status = null/rejected.
     */
    public function submitVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->organizerProfile;

        if (! $profile) {
            return redirect()
                ->route('eo.organization')
                ->with('error', 'Lengkapi profil organisasi terlebih dahulu sebelum mengajukan verifikasi.');
        }

        // Hanya bisa diajukan jika belum pending/verified
        if ($profile->verification_status === VerificationStatus::Pending) {
            return redirect()
                ->route('eo.organization')
                ->with('warning', 'Profil Anda sudah dalam antrian verifikasi. Mohon tunggu proses pemeriksaan oleh Admin.');
        }

        if ($profile->verification_status === VerificationStatus::Verified) {
            return redirect()
                ->route('eo.organization')
                ->with('warning', 'Akun Anda sudah terverifikasi.');
        }

        // Validasi kelengkapan data sebelum diajukan ke Admin
        $requiredFields = [
            'organization_name' => 'nama organisasi',
            'organization_type' => 'jenis organisasi',
            'description' => 'deskripsi organisasi',
            'city' => 'kota/domisili',
            'pic_name' => 'nama PIC',
            'pic_phone' => 'nomor telepon PIC',
        ];

        $missingFields = [];
        foreach ($requiredFields as $field => $label) {
            if (empty($profile->$field)) {
                $missingFields[] = $label;
            }
        }

        if (! $profile->document_path) {
            $missingFields[] = 'dokumen legal';
        }

        if (! empty($missingFields)) {
            return redirect()
                ->route('eo.organization')
                ->with('error', 'Data berikut harus dilengkapi sebelum mengajukan verifikasi: '.implode(', ', $missingFields).'.');
        }

        // Status rejected atau null → set ke pending, hapus rejection_reason
        $profile->update([
            'verification_status' => VerificationStatus::Pending,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return redirect()
            ->route('eo.organization')
            ->with('success', 'Pengajuan verifikasi berhasil dikirim. Silakan tunggu proses pemeriksaan oleh Admin.');
    }
}
