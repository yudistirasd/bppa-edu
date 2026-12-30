<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubmissionStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $submissionId,
        private readonly string $submissionType,
        private readonly string $className,
        private readonly ?string $meetingLabel,
        private readonly string $status,
        private readonly string $title,
        private readonly string $message,
        private readonly string $variant = 'info',
        private readonly string $actionUrl = '/peserta/kelas',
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
            'category' => 'submission',
            'submission_id' => $this->submissionId,
            'submission_type' => $this->submissionType,
            'class_name' => $this->className,
            'meeting_label' => $this->meetingLabel,
            'status' => $this->status,
            'title' => $this->title,
            'message' => $this->message,
            'variant' => $this->variant,
            'action_url' => $this->actionUrl,
        ];
    }
}
