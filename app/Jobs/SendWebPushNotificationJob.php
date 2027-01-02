<?php

namespace App\Jobs;

use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendWebPushNotificationJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $userId,
        public readonly array $payload,
    ) {}

    public function handle(): void
    {
        $publicKey = trim((string) config('services.webpush.public_key'));
        $privateKey = trim((string) config('services.webpush.private_key'));
        $subject = trim((string) config('services.webpush.subject', 'mailto:admin@bbpedu.com'));

        if ($publicKey === '' || $privateKey === '') {
            return;
        }

        $subscriptions = PushSubscription::query()
            ->where('user_id', $this->userId)
            ->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $subject,
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ],
        ]);

        $encodedPayload = json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        foreach ($subscriptions as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]),
                $encodedPayload,
            );
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                $endpointHash = hash('sha256', $report->getEndpoint());
                PushSubscription::query()->where('endpoint_hash', $endpointHash)->delete();
            }
        }
    }
}
