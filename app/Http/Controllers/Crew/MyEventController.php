<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MyEventController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $profile = $user->volunteerProfile;

        $events = collect();
        $counts = [
            'all' => 0,
            'upcoming' => 0,
            'ongoing' => 0,
            'completed' => 0,
        ];

        if ($profile) {
            $now = now();

            $applications = Application::query()
                ->where('volunteer_profile_id', $profile->id)
                ->where('status', 'accepted')
                ->with(['position.event.organizer', 'position.event.category'])
                ->get();

            $events = $applications
                ->map(function (Application $application) use ($now): array {
                    $event = $application->position->event;
                    $startDate = $event->start_date->copy()->startOfDay();
                    $endDate = ($event->end_date ?? $event->start_date)->copy()->endOfDay();

                    $status = 'upcoming';

                    if ($now->betweenIncluded($startDate, $endDate)) {
                        $status = 'ongoing';
                    } elseif ($now->greaterThan($endDate)) {
                        $status = 'completed';
                    }

                    $statusLabels = [
                        'upcoming' => 'Akan Datang',
                        'ongoing' => 'Sedang Berlangsung',
                        'completed' => 'Selesai',
                    ];

                    $statusClasses = [
                        'upcoming' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'ongoing' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'completed' => 'bg-gray-50 text-gray-700 border-gray-200',
                    ];

                    return [
                        'id' => $event->id,
                        'title' => $event->title,
                        'url' => route('events.detail', ['event' => $event->id, 'from' => 'my-events']),
                        'image' => $event->poster_thumb_url,
                        'srcset' => $event->poster_srcset,
                        'organizer' => $event->organizer->organization_name ?? 'Penyelenggara',
                        'start_at' => $event->start_date->getTimestamp(),
                        'date' => $event->start_date->translatedFormat('d M Y').($event->end_date && $event->end_date != $event->start_date ? ' - '.$event->end_date->translatedFormat('d M Y') : ''),
                        'location' => trim(($event->location ?? '').', '.($event->city ?? ''), ', ') ?: 'Lokasi menyusul',
                        'position' => $application->position->name,
                        'category' => $event->category->name ?? 'Umum',
                        'status' => $status,
                        'status_label' => $statusLabels[$status],
                        'status_class' => $statusClasses[$status],
                        'application_id' => $application->id,
                        'crew_id' => 'CRW-'.str_pad($application->id, 5, '0', STR_PAD_LEFT),
                    ];
                })
                ->sortBy('start_at')
                ->values();

            foreach ($events as $event) {
                $counts['all']++;
                $counts[$event['status']]++;
            }
        }

        return view('crew.my-events', compact('events', 'counts'));
    }
}
