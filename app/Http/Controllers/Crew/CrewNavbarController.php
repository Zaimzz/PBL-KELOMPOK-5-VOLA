<?php

namespace App\Http\Controllers\Crew;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CrewNavbarController extends Controller
{
    /**
     * Mencari pintasan menu, event terbuka, dan lamaran Crew untuk bilah pencarian global.
     */
    public function globalSearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'query' => $query,
                'total_results' => 0,
                'categories' => [],
            ]);
        }

        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
        $lowerQuery = mb_strtolower($query);

        $results = [];
        $totalCount = 0;

        $menuShortcuts = $this->searchMenuShortcuts($lowerQuery);
        if ($menuShortcuts !== []) {
            $results[] = [
                'name' => 'Menu & Pintasan Crew',
                'badge_color' => 'bg-indigo-50 text-indigo-700',
                'items' => $menuShortcuts,
            ];
            $totalCount += count($menuShortcuts);
        }

        $openEvents = Event::query()
            ->with(['organizer', 'category'])
            ->where('status', EventStatus::Active)
            ->where(function ($builder) use ($query, $operator) {
                $builder->where('title', $operator, "%{$query}%")
                    ->orWhere('city', $operator, "%{$query}%")
                    ->orWhere('location', $operator, "%{$query}%")
                    ->orWhereHas('organizer', function ($orgQuery) use ($query, $operator) {
                        $orgQuery->where('organization_name', $operator, "%{$query}%");
                    })
                    ->orWhereHas('category', function ($catQuery) use ($query, $operator) {
                        $catQuery->where('name', $operator, "%{$query}%");
                    })
                    ->orWhereHas('positions', function ($posQuery) use ($query, $operator) {
                        $posQuery->where('name', $operator, "%{$query}%");
                    });
            })
            ->latest('start_date')
            ->take(5)
            ->get();

        if ($openEvents->isNotEmpty()) {
            $eventItems = $openEvents->map(function (Event $event): array {
                $city = $event->city ?? $event->location ?? 'Indonesia';
                $orgName = $event->organizer?->organization_name ?? 'Penyelenggara';
                $catName = $event->category?->name ?? 'Volunteer';

                return [
                    'id' => 'event_'.$event->id,
                    'title' => $event->title,
                    'subtitle' => "{$orgName} • {$city} • {$catName}",
                    'url' => route('events.detail', ['event' => $event->id, 'from' => 'search']),
                    'badge' => 'Event Aktif',
                    'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'icon' => 'calendar',
                ];
            })->all();

            $results[] = [
                'name' => 'Event Volunteer Terbuka',
                'badge_color' => 'bg-emerald-50 text-emerald-700',
                'items' => $eventItems,
            ];
            $totalCount += count($eventItems);
        }

        $volunteerProfileId = Auth::user()?->volunteerProfile?->id;
        if ($volunteerProfileId) {
            $applications = Application::query()
                ->with(['position.event.organizer'])
                ->where('volunteer_profile_id', $volunteerProfileId)
                ->whereHas('position', function ($posQuery) use ($query, $operator) {
                    $posQuery->where('name', $operator, "%{$query}%")
                        ->orWhereHas('event', function ($eventQuery) use ($query, $operator) {
                            $eventQuery->where('title', $operator, "%{$query}%")
                                ->orWhere('city', $operator, "%{$query}%")
                                ->orWhere('location', $operator, "%{$query}%")
                                ->orWhereHas('organizer', function ($orgQuery) use ($query, $operator) {
                                    $orgQuery->where('organization_name', $operator, "%{$query}%");
                                });
                        });
                })
                ->latest('applied_at')
                ->take(5)
                ->get();

            if ($applications->isNotEmpty()) {
                $appItems = $applications->map(function (Application $app): array {
                    $event = $app->position?->event;
                    $positionName = $app->position?->name ?? 'Volunteer';
                    $statusLabel = match ($app->status) {
                        ApplicationStatus::Accepted => 'Diterima',
                        ApplicationStatus::Rejected => 'Ditolak',
                        ApplicationStatus::Withdrawn => 'Dibatalkan',
                        default => 'Menunggu',
                    };
                    $badgeColor = match ($app->status) {
                        ApplicationStatus::Accepted => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        ApplicationStatus::Rejected => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-amber-50 text-amber-700 border-amber-200',
                    };
                    $targetUrl = ($app->status === ApplicationStatus::Accepted && $event)
                        ? route('events.detail', ['event' => $event->id, 'from' => 'my-events'])
                        : route('applications.index');

                    return [
                        'id' => 'app_'.$app->id,
                        'title' => ($event?->title ?? 'Lamaran Event')." — {$positionName}",
                        'subtitle' => ($event?->organizer?->organization_name ?? 'VOLA').' • Status: '.$statusLabel,
                        'url' => $targetUrl,
                        'badge' => $statusLabel,
                        'badge_color' => $badgeColor,
                        'icon' => 'clipboard',
                    ];
                })->all();

                $results[] = [
                    'name' => 'Lamaran & Event Saya',
                    'badge_color' => 'bg-amber-50 text-amber-700',
                    'items' => $appItems,
                ];
                $totalCount += count($appItems);
            }
        }

        return response()->json([
            'success' => true,
            'query' => $query,
            'total_results' => $totalCount,
            'categories' => $results,
        ]);
    }

    /**
     * Match Crew navigation shortcuts by keyword.
     *
     * @return list<array{id: string, title: string, subtitle: string, url: string, badge: string, badge_color: string, icon: string}>
     */
    private function searchMenuShortcuts(string $lowerQuery): array
    {
        $shortcuts = [
            [
                'keywords' => ['beranda', 'dashboard', 'ringkasan', 'home', 'utama'],
                'item' => [
                    'id' => 'crew_home',
                    'title' => 'Beranda Crew',
                    'subtitle' => 'Pantau jadwal aktif, ringkasan lamaran, dan rekomendasi event',
                    'url' => route('dashboard'),
                    'badge' => 'Beranda',
                    'badge_color' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'icon' => 'home',
                ],
            ],
            [
                'keywords' => ['cari', 'event', 'lowongan', 'volunteer', 'daftar', 'explore'],
                'item' => [
                    'id' => 'crew_search',
                    'title' => 'Cari Event Volunteer',
                    'subtitle' => 'Jelajahi lowongan crew terbaru berdasarkan kota dan kategori',
                    'url' => route('search.index'),
                    'badge' => 'Cari Event',
                    'badge_color' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'icon' => 'search',
                ],
            ],
            [
                'keywords' => ['berita', 'tertarik', 'artikel', 'kabar', 'pengingat'],
                'item' => [
                    'id' => 'crew_news',
                    'title' => 'Berita Tertarik',
                    'subtitle' => 'Lihat daftar berita dan jadwal open volunteer yang kamu simpan',
                    'url' => route('crew.news.interested'),
                    'badge' => 'Berita',
                    'badge_color' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'icon' => 'heart',
                ],
            ],
            [
                'keywords' => ['lamaran', 'status', 'bukti', 'penerimaan', 'pengajuan'],
                'item' => [
                    'id' => 'crew_apps',
                    'title' => 'Lamaran Saya',
                    'subtitle' => 'Cek status seleksi dan unduh bukti penerimaan crew',
                    'url' => route('applications.index'),
                    'badge' => 'Lamaran',
                    'badge_color' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'icon' => 'clipboard',
                ],
            ],
            [
                'keywords' => ['event saya', 'jadwal', 'aktif', 'tugas', 'koordinator'],
                'item' => [
                    'id' => 'crew_my_events',
                    'title' => 'Event Saya',
                    'subtitle' => 'Lihat jadwal tugas aktif dan detail briefing event yang diikuti',
                    'url' => route('my-events.index'),
                    'badge' => 'Event Saya',
                    'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'icon' => 'calendar',
                ],
            ],
            [
                'keywords' => ['riwayat', 'sertifikat', 'rekap', 'pengalaman', 'pdf'],
                'item' => [
                    'id' => 'crew_history',
                    'title' => 'Riwayat & Sertifikat',
                    'subtitle' => 'Unduh sertifikat resmi dan rekap partisipasi volunteer',
                    'url' => route('history.index'),
                    'badge' => 'Riwayat',
                    'badge_color' => 'bg-purple-50 text-purple-700 border-purple-200',
                    'icon' => 'award',
                ],
            ],
            [
                'keywords' => ['profil', 'portofolio', 'keahlian', 'dokumen', 'cv', 'ktp'],
                'item' => [
                    'id' => 'crew_profile',
                    'title' => 'Profil Saya',
                    'subtitle' => 'Kelola identitas diri, dokumen resmi, dan keahlian lapangan',
                    'url' => route('crew.profile.show'),
                    'badge' => 'Profil',
                    'badge_color' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'icon' => 'user',
                ],
            ],
            [
                'keywords' => ['pengaturan', 'akun', 'password', 'email', 'keamanan', 'sandi'],
                'item' => [
                    'id' => 'crew_settings',
                    'title' => 'Pengaturan Akun',
                    'subtitle' => 'Ubah email, nomor WhatsApp, dan kata sandi akun Crew',
                    'url' => route('settings.index'),
                    'badge' => 'Pengaturan',
                    'badge_color' => 'bg-slate-50 text-slate-700 border-slate-200',
                    'icon' => 'shield',
                ],
            ],
        ];

        $matched = [];
        foreach ($shortcuts as $entry) {
            foreach ($entry['keywords'] as $kw) {
                if (str_contains($kw, $lowerQuery) || str_contains($lowerQuery, $kw)) {
                    $matched[] = $entry['item'];
                    break;
                }
            }
        }

        return $matched;
    }
}
