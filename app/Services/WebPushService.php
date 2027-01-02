<?php

namespace App\Services;

use App\Http\Controllers\NotificationController;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\User;
use Illuminate\Notifications\Notification;

class WebPushService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.webpush.public_key')) !== ''
            && trim((string) config('services.webpush.private_key')) !== '';
    }

    public function notifyUser(User $user, Notification $notification): bool
    {
        $user->notify($notification);
        NotificationController::forgetUserCache((string) $user->id);

        if (! $this->isConfigured()) {
            return false;
        }

        if (! $user->pushSubscriptions()->exists()) {
            return false;
        }

        $latest = $user->notifications()->latest()->first();
        if (! $latest) {
            return false;
        }

        $data = is_array($latest->data) ? $latest->data : [];

        SendWebPushNotificationJob::dispatch((string) $user->id, [
            'id' => $latest->id,
            'category' => $data['category'] ?? 'system',
            'title' => $data['title'] ?? 'BBP Academy',
            'message' => $data['message'] ?? '',
            'variant' => $data['variant'] ?? 'info',
            'action_url' => $data['action_url'] ?? '/dashboard',
            'created_at' => $latest->created_at?->toIso8601String(),
        ]);

        return true;
    }
}
