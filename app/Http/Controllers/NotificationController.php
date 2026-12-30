<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public static function cacheKey(string $userId): string
    {
        return "user.notifications.list.{$userId}";
    }

    public static function forgetUserCache(string $userId): void
    {
        Cache::forget(self::cacheKey($userId));
    }

    public function unread(Request $request): JsonResponse
    {
        $user = $request->user();

        $payload = Cache::rememberForever(self::cacheKey((string) $user->id), function () use ($user): array {
            $notifications = $user->notifications()
                ->latest()
                ->limit(20)
                ->get()
                ->map(function ($notification): array {
                    $data = is_array($notification->data) ? $notification->data : [];

                    return [
                        'id' => $notification->id,
                        'category' => $data['category'] ?? 'system',
                        'title' => $data['title'] ?? 'Notifikasi',
                        'message' => $data['message'] ?? '',
                        'variant' => $data['variant'] ?? 'info',
                        'action_url' => $data['action_url'] ?? '/dashboard',
                        'status' => $data['status'] ?? null,
                        'is_read' => $notification->read_at !== null,
                        'created_at' => $notification->created_at?->toIso8601String(),
                    ];
                })
                ->values()
                ->all();

            return [
                'unread_count' => $user->unreadNotifications()->count(),
                'notifications' => $notifications,
            ];
        });

        return response()->json($payload);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $notification = $user
            ->unreadNotifications()
            ->where('id', $id)
            ->first();

        if ($notification) {
            $notification->markAsRead();
            self::forgetUserCache((string) $user->id);
        }

        return response()->json(['ok' => true]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);
        self::forgetUserCache((string) $user->id);

        return response()->json(['ok' => true]);
    }
}
