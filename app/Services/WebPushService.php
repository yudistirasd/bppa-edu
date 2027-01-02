<?php

namespace App\Services;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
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

        return $this->isConfigured() && $user->pushSubscriptions()->exists();
    }

    public function dispatchForDatabaseNotification(User $user, mixed $databaseNotification): bool
    {
        if (! $this->isConfigured() || ! $databaseNotification instanceof DatabaseNotification) {
            return false;
        }

        if (! $user->pushSubscriptions()->exists()) {
            return false;
        }

        $data = is_array($databaseNotification->data) ? $databaseNotification->data : [];

        SendWebPushNotificationJob::dispatch((string) $user->id, [
            'id' => $databaseNotification->id,
            'category' => $data['category'] ?? 'system',
            'title' => $data['title'] ?? 'BBP Academy',
            'message' => $data['message'] ?? '',
            'variant' => $data['variant'] ?? 'info',
            'action_url' => $data['action_url'] ?? '/dashboard',
            'status' => $data['status'] ?? null,
            'created_at' => $databaseNotification->created_at?->toIso8601String(),
        ]);

        return true;
    }
}
