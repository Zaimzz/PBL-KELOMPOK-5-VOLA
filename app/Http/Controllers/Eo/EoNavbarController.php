<?php

namespace App\Http\Controllers\Eo;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EoNavbarController extends Controller
{
    /**
     * Pencarian cepat topbar EO: menu pintasan dan event milik EO yang sedang login.
     */
    public function globalSearch(Request $request): JsonResponse
    {
        $searchTerm = trim((string) $request->query('q', ''));

        if (mb_strlen($searchTerm) < 2) {
            return response()->json(['query' => $searchTerm, 'total_results' => 0, 'menus' => [], 'events' => []]);
        }

        $menus = $this->matchingMenus($searchTerm);
        $events = [];

        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile) {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $pattern = '%'.$searchTerm.'%';

            $events = Event::query()
                ->with('category:id,name')
                ->where('organizer_id', $organizerProfile->id)
                ->where(function ($query) use ($operator, $pattern) {
                    $query->where('title', $operator, $pattern)
                        ->orWhere('location', $operator, $pattern)
                        ->orWhere('city', $operator, $pattern)
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', $operator, $pattern));
                })
                ->latest('updated_at')
                ->take(6)
                ->get()
                ->map(fn (Event $event): array => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'subtitle' => collect([$event->category?->name, $event->city ?? $event->location, $event->start_date?->translatedFormat('d M Y')])->filter()->implode(' • '),
                    'status' => $event->status->value,
                    'status_label' => $this->statusLabel($event->status),
                    'url' => in_array($event->status, [EventStatus::Draft, EventStatus::Rejected], true)
                        ? route('eo.events.edit', $event)
                        : route('eo.events.show', $event),
                ])
                ->all();
        }

        return response()->json([
            'query' => $searchTerm,
            'total_results' => count($menus) + count($events),
            'menus' => $menus,
            'events' => $events,
        ]);
    }

    /**
     * @return list<array{title: string, url: string}>
     */
    private function matchingMenus(string $searchTerm): array
    {
        $lowerTerm = mb_strtolower($searchTerm);

        $menus = [
            ['title' => 'Beranda', 'url' => route('eo.dashboard'), 'keywords' => 'beranda dashboard ringkasan home'],
            ['title' => 'Event Saya', 'url' => route('eo.events.index'), 'keywords' => 'event saya daftar kelola'],
            ['title' => 'Buat Event Baru', 'url' => route('eo.events.create'), 'keywords' => 'buat event baru tambah create'],
            ['title' => 'Pendaftar', 'url' => route('eo.applicants.index'), 'keywords' => 'pendaftar seleksi lamaran applicant'],
            ['title' => 'Koordinasi Crew', 'url' => route('eo.crew.index'), 'keywords' => 'koordinasi crew diterima tim export'],
            ['title' => 'Pembayaran & Tagihan', 'url' => route('eo.billing.index'), 'keywords' => 'pembayaran tagihan invoice billing paket bayar'],
            ['title' => 'Profil Organisasi', 'url' => route('eo.organization'), 'keywords' => 'profil organisasi verifikasi akun legalitas'],
        ];

        return collect($menus)
            ->filter(fn (array $menu): bool => str_contains(mb_strtolower($menu['title'].' '.$menu['keywords']), $lowerTerm))
            ->map(fn (array $menu): array => ['title' => $menu['title'], 'url' => $menu['url']])
            ->values()
            ->all();
    }

    private function statusLabel(EventStatus $status): string
    {
        return match ($status) {
            EventStatus::Draft => 'Draft',
            EventStatus::PendingReview => 'Menunggu Review',
            EventStatus::AwaitingPayment => 'Menunggu Pembayaran',
            EventStatus::Rejected => 'Ditolak',
            EventStatus::Active => 'Aktif',
            EventStatus::Closed => 'Ditutup',
            EventStatus::Finished => 'Selesai',
        };
    }
}
