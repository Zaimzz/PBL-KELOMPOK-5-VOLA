<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    /**
     * Menampilkan daftar manajemen pengguna dan metrik utama.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'in:all,volunteer,eo'],
            'status' => ['nullable', 'string', 'in:all,active,suspended'],
            'sort' => ['nullable', 'string', 'in:name,role,created_at,status'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
        ]);

        // 1. Metrik Ringkasan Header
        $stats = [
            'total_users' => 0,
            'active_volunteers' => 0,
            'total_eos' => 0,
            'suspended_users' => 0,
        ];

        $statRows = User::query()
            ->whereIn('role', [UserRole::Volunteer->value, UserRole::Eo->value])
            ->toBase()
            ->select(['role', 'status'])
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('role', 'status')
            ->get();

        foreach ($statRows as $row) {
            $stats['total_users'] += (int) $row->aggregate;

            if ($row->role === UserRole::Eo->value) {
                $stats['total_eos'] += (int) $row->aggregate;
            }

            if ($row->role === UserRole::Volunteer->value && $row->status === UserStatus::Active->value) {
                $stats['active_volunteers'] += (int) $row->aggregate;
            }

            if ($row->status === UserStatus::Suspended->value) {
                $stats['suspended_users'] += (int) $row->aggregate;
            }
        }

        // 2. Query Utama Pengguna (Kecualikan Admin)
        $query = User::with(['volunteerProfile', 'organizerProfile'])
            ->whereIn('role', [UserRole::Volunteer, UserRole::Eo]);

        // Filter Pencarian
        if ($search = $request->input('search')) {
            $cleanSearch = ltrim($search, '#');
            $hasNib = Schema::hasColumn('organizer_profiles', 'nib');
            $hasLegalNum = Schema::hasColumn('organizer_profiles', 'legal_number');

            $query->where(function ($q) use ($search, $cleanSearch, $hasNib, $hasLegalNum) {
                $operator = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $q->where('name', $operator, "%{$search}%")
                    ->orWhere('email', $operator, "%{$search}%")
                    ->orWhere('phone', $operator, "%{$search}%")
                    ->orWhereHas('volunteerProfile', function ($vq) use ($search, $operator) {
                        $vq->where('institution', $operator, "%{$search}%")
                            ->orWhere('city', $operator, "%{$search}%");
                    })
                    ->orWhereHas('organizerProfile', function ($oq) use ($search, $cleanSearch, $operator, $hasNib, $hasLegalNum) {
                        $oq->where('organization_name', $operator, "%{$search}%")
                            ->orWhere('pic_name', $operator, "%{$search}%")
                            ->orWhere('city', $operator, "%{$search}%");

                        if ($hasNib) {
                            $oq->orWhere('nib', $operator, "%{$cleanSearch}%");
                        }
                        if ($hasLegalNum) {
                            $oq->orWhere('legal_number', $operator, "%{$cleanSearch}%");
                        }
                    });
            });
        }

        // Filter Peran
        if ($role = $request->input('role')) {
            if ($role === 'volunteer') {
                $query->where('role', UserRole::Volunteer);
            } elseif ($role === 'eo') {
                $query->where('role', UserRole::Eo);
            }
        }

        // Filter Status
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('status', UserStatus::Active);
            } elseif ($status === 'suspended') {
                $query->where('status', UserStatus::Suspended);
            }
        }

        $currentSort = $request->input('sort', 'created_at');
        $currentDirection = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $users = $query
            ->orderBy($currentSort, $currentDirection)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // 3. Distribusi Pertumbuhan Pengguna (6 Bulan Terakhir untuk Komponen Grafik)
        $growthChart = $this->calculateUserGrowth();

        return view('admin.users.index', compact('users', 'stats', 'growthChart', 'currentSort', 'currentDirection'));
    }

    /**
     * Mengambil detail profil akun pengguna untuk Modal Alpine.js.
     */
    public function show(User $user): JsonResponse
    {
        $user->load([
            'volunteerProfile.applications',
            'organizerProfile.events',
        ]);

        $profileData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '-',
            'role' => $user->role->value,
            'role_label' => $user->role === UserRole::Volunteer ? 'Crew' : 'Event Organizer',
            'status' => $user->status->value,
            'status_label' => $user->status === UserStatus::Active ? 'Aktif' : 'Ditangguhkan',
            'avatar_url' => $user->avatar_url,
            'joined_at' => $user->created_at->translatedFormat('d F Y, H:i'),
        ];

        if ($user->role === UserRole::Volunteer && $user->volunteerProfile) {
            $vp = $user->volunteerProfile;
            $profileData['details'] = [
                'type' => 'volunteer',
                'institution' => $vp->institution ?? '-',
                'city' => $vp->city ?? '-',
                'bio' => $vp->bio ?? '-',
                'skills' => is_array($vp->skills) ? implode(', ', $vp->skills) : ($vp->skills ?? '-'),
                'total_applications' => $vp->applications->count(),
                'cv_url' => $vp->cv_url,
            ];
        } elseif ($user->role === UserRole::Eo && $user->organizerProfile) {
            $op = $user->organizerProfile;
            $profileData['details'] = [
                'type' => 'eo',
                'organization_name' => $op->organization_name,
                'organization_type' => $op->organization_type ?? 'Organisasi',
                'city' => $op->city ?? '-',
                'pic_name' => $op->pic_name ?? '-',
                'pic_phone' => $op->pic_phone ?? '-',
                'description' => $op->description ?? '-',
                'verification_status' => $op->verification_status?->value ?? 'pending',
                'total_events' => $op->events->count(),
                'document_url' => $op->document_url,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $profileData,
        ]);
    }

    /**
     * Mengubah status pengguna (Suspend / Aktifkan kembali).
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ($user->role === UserRole::Admin) {
            abort(403, 'Tidak diizinkan mengubah status akun Administrator.');
        }

        $newStatus = $user->status === UserStatus::Active ? UserStatus::Suspended : UserStatus::Active;
        $user->status = $newStatus;
        $user->save();

        $actionText = $newStatus === UserStatus::Suspended ? 'ditangguhkan' : 'diaktifkan kembali';
        $message = "Akun pengguna {$user->name} berhasil {$actionText}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'new_status' => $newStatus->value,
                'status_label' => $newStatus === UserStatus::Active ? 'Aktif' : 'Ditangguhkan',
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Menghitung statistik pendaftaran pengguna untuk 6 bulan terakhir.
     */
    private function calculateUserGrowth(): array
    {
        $months = [];
        $volunteers = [];
        $organizers = [];
        $totals = [];

        $now = Carbon::now();
        $start = $now->copy()->startOfMonth()->subMonths(5);

        $registrations = User::query()
            ->whereIn('role', [UserRole::Volunteer->value, UserRole::Eo->value])
            ->where('created_at', '>=', $start)
            ->get(['role', 'created_at'])
            ->groupBy(fn (User $user): string => $user->created_at->format('Y-m'));

        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->startOfMonth()->subMonths($i);
            $monthYear = $date->format('Y-m');
            $monthRegistrations = $registrations->get($monthYear, collect());

            $volCount = $monthRegistrations->where('role', UserRole::Volunteer)->count();
            $eoCount = $monthRegistrations->where('role', UserRole::Eo)->count();

            $months[] = $date->translatedFormat('M Y');
            $volunteers[] = $volCount;
            $organizers[] = $eoCount;
            $totals[] = $volCount + $eoCount;
        }

        $maxVal = max(array_merge($totals, [1]));

        return [
            'labels' => $months,
            'volunteers' => $volunteers,
            'organizers' => $organizers,
            'totals' => $totals,
            'max_value' => $maxVal,
        ];
    }
}
