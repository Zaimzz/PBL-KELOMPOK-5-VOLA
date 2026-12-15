<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\EventPosition;
use App\Support\EoNavigationCounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        $applications = [];

        if ($profile) {
            $rawApplications = Application::query()
                ->where('volunteer_profile_id', $profile->id)
                ->with(['position.event.organizer', 'position.event.category', 'event.organizer', 'event.category'])
                ->latest('applied_at')
                ->latest('id')
                ->get();

            $applications = $rawApplications->map(function (Application $app) {
                $position = $app->position;
                $event = $app->event ?? $position?->event;
                $organizer = $event?->organizer;
                $category = $event?->category;

                $statusVal = $app->status instanceof ApplicationStatus
                    ? $app->status->value
                    : (string) $app->status;

                $statusLabel = match ($statusVal) {
                    'accepted' => 'Diterima',
                    'rejected' => 'Tidak Lolos',
                    'processing' => 'Sedang Diproses',
                    'withdrawn' => 'Dibatalkan',
                    default => 'Menunggu Seleksi',
                };

                $messageType = match ($statusVal) {
                    'accepted' => 'success',
                    'rejected', 'withdrawn' => 'error',
                    'processing' => 'info',
                    default => 'warning',
                };

                if (! empty($app->decision_note)) {
                    $message = $app->decision_note;
                } else {
                    $message = match ($statusVal) {
                        'accepted' => 'Selamat! Kamu lolos seleksi berkas & pendaftaran volunteer. Silakan cek detail di menu Event Saya.',
                        'rejected' => 'Kuota telah terpenuhi atau kriteria belum sesuai. Terima kasih atas partisipasi dan antusiasme kamu.',
                        'processing' => 'Lamaran kamu sedang dalam tahap kurasi/seleksi lanjutan panitia.',
                        'withdrawn' => 'Lamaran telah dibatalkan.',
                        default => 'Berkas telah terkirim dan sedang menunggu kurasi awal panitia.',
                    };
                }

                $appliedAt = $app->applied_at ?? $app->created_at;
                $appliedAtFormatted = $appliedAt ? $appliedAt->translatedFormat('d F Y') : '-';

                $locationParts = array_filter([$event?->location, $event?->city]);
                $location = ! empty($locationParts) ? implode(', ', $locationParts) : 'Lokasi belum ditentukan';

                return [
                    'id' => $app->id,
                    'event_id' => $event?->id,
                    'event_title' => $event?->title ?? 'Event Tidak Ditemukan',
                    'event_organizer' => $organizer?->organization_name ?? 'Penyelenggara Event',
                    'event_category' => $category?->name ?? 'Kategori Umum',
                    'position' => $position?->name ?? 'Posisi Relawan',
                    'location' => $location,
                    'status' => $statusVal,
                    'status_label' => $statusLabel,
                    'applied_at' => $appliedAtFormatted,
                    'message' => $message,
                    'message_type' => $messageType,
                ];
            })->toArray();
        }

        return view('crew.applications', compact('applications'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        if (! $profile) {
            $msg = 'Anda harus melengkapi profil volunteer terlebih dahulu.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }

            return back()->withErrors(['profile' => $msg]);
        }

        $validated = $request->validate([
            'position_id' => ['required', 'integer', 'exists:event_positions,id'],
            'motivation' => ['required', 'string', 'min:20', 'max:2000'],
            'experience' => ['nullable', 'string', 'max:1000'],
            'availability' => ['nullable', 'string', 'max:500'],
        ], [
            'position_id.required' => 'Posisi volunteer wajib dipilih.',
            'position_id.exists' => 'Posisi volunteer tidak ditemukan.',
            'motivation.required' => 'Motivasi melamar wajib diisi.',
            'motivation.min' => 'Motivasi melamar minimal 20 karakter.',
            'motivation.max' => 'Motivasi melamar maksimal 2000 karakter.',
            'experience.max' => 'Pengalaman relevan maksimal 1000 karakter.',
            'availability.max' => 'Keterangan ketersediaan maksimal 500 karakter.',
        ]);

        $position = EventPosition::with('event')->findOrFail($validated['position_id']);
        $event = $position->event;

        if (! $event || $event->status !== EventStatus::Active) {
            $msg = 'Event ini sedang tidak menerima pendaftaran.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['event' => $msg]);
        }

        if ($event->registration_deadline && $event->registration_deadline->lt(today())) {
            $msg = 'Batas pendaftaran event ini sudah lewat.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['event' => $msg]);
        }

        $acceptedCount = Application::where('position_id', $position->id)
            ->where('status', ApplicationStatus::Accepted->value)
            ->count();

        if ($position->quota > 0 && $acceptedCount >= $position->quota) {
            $msg = 'Kuota untuk posisi ini sudah terpenuhi.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['position_id' => $msg]);
        }

        $alreadyAcceptedInEvent = Application::where('volunteer_profile_id', $profile->id)
            ->where('status', ApplicationStatus::Accepted->value)
            ->whereHas('position', fn ($query) => $query->where('event_id', $event->id))
            ->exists();

        if ($alreadyAcceptedInEvent) {
            $msg = 'Anda sudah diterima di event ini, sehingga tidak dapat melamar posisi lain pada event yang sama.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 409);
            }

            return back()->withErrors(['position_id' => $msg]);
        }

        $dateConflict = Application::findDateConflictForEvent($profile->id, $event);

        if ($dateConflict) {
            $msg = Application::formatDateConflictMessage($dateConflict);
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 409);
            }

            return back()->withErrors(['position_id' => $msg]);
        }

        $existing = Application::where('volunteer_profile_id', $profile->id)
            ->where('position_id', $position->id)
            ->first();

        if ($existing) {
            $msg = 'Anda sudah melamar untuk posisi ini.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 409);
            }

            return back()->withErrors(['position_id' => $msg]);
        }

        $experienceText = isset($validated['experience']) ? trim($validated['experience']) : null;

        Application::create([
            'volunteer_profile_id' => $profile->id,
            'position_id' => $position->id,
            'status' => ApplicationStatus::Pending,
            'cover_letter' => trim($validated['motivation']),
            'experience' => $experienceText !== '' ? $experienceText : null,
            'applied_at' => now(),
        ]);

        Cache::forget("crew_nav_counts_{$profile->id}");
        EoNavigationCounts::forget($event->organizer_id);

        $successMsg = 'Lamaran berhasil diajukan! Silakan pantau status di menu "Lamaran Saya".';
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return redirect()->route('applications.index')->with('success', $successMsg);
    }

    public function downloadAcceptanceLetter(int $id): Response|RedirectResponse
    {
        $user = Auth::user();
        $profile = $user?->volunteerProfile;

        if (! $profile) {
            abort(403);
        }

        $application = Application::where('volunteer_profile_id', $profile->id)
            ->where('id', $id)
            ->with(['position.event.organizer', 'position.event.category', 'event.organizer', 'event.category'])
            ->firstOrFail();

        $statusVal = $application->status instanceof ApplicationStatus
            ? $application->status->value
            : (string) $application->status;

        if ($statusVal !== 'accepted') {
            return back()->withErrors(['error' => 'Bukti penerimaan hanya tersedia untuk lamaran yang diterima.']);
        }

        $position = $application->position;
        $event = $application->event ?? $position?->event;
        $organizer = $event?->organizer;
        $category = $event?->category;

        $appliedAt = $application->applied_at ?? $application->created_at;
        $appliedAtFormatted = $appliedAt ? $appliedAt->translatedFormat('d F Y') : '-';
        $startDate = $event?->start_date?->translatedFormat('d M Y');
        $endDate = $event?->end_date?->translatedFormat('d M Y');
        $eventDateFormatted = $startDate;
        if ($endDate && $endDate !== $startDate) {
            $eventDateFormatted .= ' – '.$endDate;
        }

        $locationParts = array_filter([$event?->location, $event?->city]);
        $location = ! empty($locationParts) ? implode(', ', $locationParts) : 'Lokasi belum ditentukan';

        $applicationData = [
            'id' => $application->id,
            'crew_id' => 'CRW-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT),
            'event_title' => $event?->title ?? 'Event',
            'event_organizer' => $organizer?->organization_name ?? 'Panitia Event',
            'position' => $position?->name ?? 'Volunteer',
            'event_category' => $category?->name ?? 'Umum',
            'event_date' => $eventDateFormatted ?: '-',
            'location' => $location,
            'applied_at' => $appliedAtFormatted,
        ];

        $displayName = $user->name ?? 'Volunteer';
        $filename = 'Bukti-Penerimaan-'.str_replace(' ', '-', $event?->title ?? 'Event').'-'.str_replace(' ', '-', $displayName).'.html';

        return response()->view('crew.bukti-penerimaan', [
            'application' => $applicationData,
            'displayName' => $displayName,
        ])
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'inline; filename="'.$filename.'"');
    }

    public function downloadCertificate(int $id): RedirectResponse
    {
        return redirect()->route('history.downloadCertificate', ['id' => $id]);
    }
}
