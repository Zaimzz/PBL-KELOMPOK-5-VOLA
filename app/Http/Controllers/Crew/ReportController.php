<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Report;
use App\Support\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function __construct(private ImageUploadService $images) {}

    /**
     * Menyimpan laporan baru yang diajukan oleh Crew.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'reported_id' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,avif,pdf', 'max:5120'],
        ], [
            'event_id.exists' => 'Event yang dipilih tidak ditemukan.',
            'reported_id.exists' => 'Penyelenggara yang dilaporkan tidak ditemukan.',
            'reason.required' => 'Pilih alasan pelaporan terlebih dahulu.',
            'reason.max' => 'Alasan pelaporan maksimal 100 karakter.',
            'description.required' => 'Kronologi atau penjelasan kejadian wajib diisi.',
            'description.min' => 'Penjelasan minimal 20 karakter agar laporan jelas.',
            'description.max' => 'Penjelasan kejadian maksimal 2000 karakter.',
            'evidence.mimes' => 'Bukti harus berupa file gambar (JPG, PNG) atau PDF.',
            'evidence.max' => 'Ukuran file bukti maksimal 5MB.',
        ]);

        $reporter = Auth::user();
        $reportedUserId = $validated['reported_id'] ?? null;
        $eventTitle = null;

        if (! empty($validated['event_id'])) {
            if (! $reportedUserId) {
                $event = Event::with('organizer:id,user_id')
                    ->select(['id', 'organizer_id', 'title'])
                    ->find($validated['event_id']);
                if ($event) {
                    $eventTitle = $event->title;
                    $reportedUserId = $event->organizer?->user_id;
                }
            } else {
                $eventTitle = Event::query()
                    ->whereKey($validated['event_id'])
                    ->value('title');
            }
        }

        if (! $reportedUserId) {
            $errorMsg = 'Penyelenggara event yang dilaporkan tidak valid.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withErrors(['reported_id' => $errorMsg]);
        }

        if ((int) $reportedUserId === (int) $reporter->id) {
            $errorMsg = 'Anda tidak dapat melaporkan akun Anda sendiri.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withErrors(['reported_id' => $errorMsg]);
        }

        $hasActiveReport = Report::query()
            ->where('reporter_id', $reporter->id)
            ->where('reported_id', $reportedUserId)
            ->whereIn('status', [ReportStatus::Pending, ReportStatus::InReview])
            ->exists();

        if ($hasActiveReport) {
            $errorMsg = 'Anda sudah memiliki laporan aktif untuk penyelenggara ini yang sedang ditinjau Admin.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withErrors(['reported_id' => $errorMsg]);
        }

        do {
            $ticketNumber = 'REP-'.date('Ymd').'-'.strtoupper(Str::random(5));
        } while (Report::where('ticket_number', $ticketNumber)->exists());

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $this->images->store($request->file('evidence'), 'evidence', 1600);
        }

        $description = $validated['description'];
        if ($eventTitle) {
            $description = "[Terkait Event: {$eventTitle}]\n\n".$description;
        }

        $report = Report::create([
            'ticket_number' => $ticketNumber,
            'reporter_id' => $reporter->id,
            'reported_id' => $reportedUserId,
            'reason' => $validated['reason'],
            'description' => $description,
            'evidence_path' => $evidencePath,
            'status' => ReportStatus::Pending,
        ]);

        $message = "Laporan berhasil diajukan dengan nomor tiket #{$report->ticket_number}. Tim Admin akan segera meninjau laporan ini.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'ticket_number' => $report->ticket_number,
                'report' => self::formatReportForCrew($report),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Format ringkasan laporan agar konsisten antara halaman detail event dan respons pengajuan.
     *
     * @return array{
     *     id: int,
     *     ticket_number: string,
     *     reason: string,
     *     description: string,
     *     status: string,
     *     status_label: string,
     *     is_active: bool,
     *     evidence_url: string|null,
     *     evidence_is_image: bool,
     *     action_taken: string|null,
     *     admin_notes: string|null,
     *     created_at: string,
     *     resolved_at: string|null,
     * }
     */
    public static function formatReportForCrew(Report $report): array
    {
        return [
            'id' => $report->id,
            'ticket_number' => $report->ticket_number,
            'reason' => $report->reason,
            'description' => $report->description,
            'status' => $report->status->value,
            'status_label' => match ($report->status) {
                ReportStatus::Pending, ReportStatus::InReview => 'Menunggu Peninjauan',
                ReportStatus::Resolved => 'Selesai Ditindaklanjuti',
                ReportStatus::Rejected => 'Ditolak',
            },
            'is_active' => in_array($report->status, [ReportStatus::Pending, ReportStatus::InReview], true),
            'evidence_url' => $report->evidence_url,
            'evidence_is_image' => $report->evidence_is_image,
            'action_taken' => $report->action_taken,
            'admin_notes' => $report->admin_notes,
            'created_at' => $report->created_at?->translatedFormat('d M Y, H:i') ?? '-',
            'resolved_at' => $report->resolved_at?->translatedFormat('d M Y, H:i'),
        ];
    }
}
