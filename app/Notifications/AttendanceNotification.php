<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AttendanceNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $attendanceId,
        private readonly string $status,
        private readonly string $title,
        private readonly string $message,
        private readonly string $variant = 'success',
        private readonly string $actionUrl = '/peserta/absensi',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'attendance',
            'attendance_id' => $this->attendanceId,
            'status' => $this->status,
            'title' => $this->title,
            'message' => $this->message,
            'variant' => $this->variant,
            'action_url' => $this->actionUrl,
        ];
    }
}
