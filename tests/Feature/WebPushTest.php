<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\Attendance;
use App\Models\AttendanceToken;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_store_and_delete_push_subscription(): void
    {
        $user = User::factory()->create(['role' => 'peserta']);
        $endpoint = 'https://fcm.googleapis.com/fcm/send/sample-endpoint-123';

        $this->actingAs($user)->postJson(route('push-subscriptions.store'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'sample-public-key',
                'auth' => 'sample-auth-token',
            ],
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        $this->actingAs($user)->deleteJson(route('push-subscriptions.destroy'), [
            'endpoint' => $endpoint,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_attendance_scan_dispatches_webpush_job_when_subscribed(): void
    {
        Queue::fake();
        config()->set('services.webpush.public_key', 'test-public-key');
        config()->set('services.webpush.private_key', 'test-private-key');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'peserta']);

        PushSubscription::query()->create([
            'user_id' => $student->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/student-device-1',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/student-device-1'),
            'public_key' => 'pub',
            'auth_token' => 'auth',
        ]);

        $token = AttendanceToken::query()->create([
            'user_id' => $student->id,
            'token' => 'webpush-test-token-12345',
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => 'BBP-ATT:'.$token->token,
        ])->assertOk();

        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($student): bool {
            return $job->userId === (string) $student->id
                && ($job->payload['category'] ?? null) === 'attendance'
                && ! empty($job->payload['id']);
        });

        $attendance = Attendance::query()->where('user_id', $student->id)->first();
        $this->assertNotNull($attendance?->parent_notified_at);
    }
}
