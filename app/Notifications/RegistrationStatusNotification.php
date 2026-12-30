<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RegistrationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $registrationId,
        private readonly string $registrationNumber,
        private readonly string $className,
        private readonly string $status,
        private readonly string $title,
        private readonly string $message,
        private readonly string $variant = 'info',
        private readonly string $actionUrl = '/peserta/pendaftaran',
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
            'category' => 'registration',
            'registration_id' => $this->registrationId,
            'registration_number' => $this->registrationNumber,
            'class_name' => $this->className,
            'status' => $this->status,
            'title' => $this->title,
            'message' => $this->message,
            'variant' => $this->variant,
            'action_url' => $this->actionUrl,
        ];
    }
}
