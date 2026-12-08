<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();

        $notifications = $user->notifications()->latest()->take(20)->get()->map(function ($notif): array {
            return [
                'id' => $notif->id,
                'type' => $notif->data['type'] ?? 'info',
                'title' => $notif->data['title'] ?? 'Notifikasi',
                'message' => $notif->data['message'] ?? '',
                'time' => $notif->created_at->diffForHumans(),
                'read' => ! is_null($notif->read_at),
                'link' => $notif->data['link'] ?? '#',
            ];
        });

        return response()->json($notifications);
    }

    public function markAsRead(string $id): JsonResponse
    {
        $user = Auth::user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();
        Cache::forget("crew_unread_notifs_{$user->id}");

        return response()->json(['success' => true]);
    }

    public function markAllAsRead(): JsonResponse
    {
        $user = Auth::user();
        $user->unreadNotifications()->update(['read_at' => now()]);
        Cache::forget("crew_unread_notifs_{$user->id}");

        return response()->json(['success' => true]);
    }
}
