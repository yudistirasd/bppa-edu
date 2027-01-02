<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\Attendance;
use App\Models\AttendanceToken;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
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

    public function test_database_notifications_for_registration_also_dispatch_webpush(): void
    {
        Queue::fake();
        config()->set('services.webpush.public_key', 'test-public-key');
        config()->set('services.webpush.private_key', 'test-private-key');

        $student = User::factory()->create(['role' => 'peserta']);

        PushSubscription::query()->create([
            'user_id' => $student->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/student-device-2',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/student-device-2'),
            'public_key' => 'pub',
            'auth_token' => 'auth',
        ]);

        $student->notify(new RegistrationStatusNotification(
            registrationId: 'reg-1',
            registrationNumber: 'REG-001',
            className: 'Robotik Dasar',
            status: 'paid',
            title: 'Pembayaran Lunas',
            message: 'Pendaftaran Anda telah diverifikasi.',
            variant: 'success',
        ));

        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($student): bool {
            return $job->userId === (string) $student->id
                && ($job->payload['category'] ?? null) === 'registration'
                && ($job->payload['title'] ?? null) === 'Pembayaran Lunas';
        });
    }

    public function test_broadcast_app_update_command_only_targets_subscribed_users(): void
    {
        Queue::fake();
        config()->set('services.webpush.public_key', 'test-public-key');
        config()->set('services.webpush.private_key', 'test-private-key');

        $subscribedUser = User::factory()->create(['role' => 'peserta']);
        $unsubscribedUser = User::factory()->create(['role' => 'peserta']);

        PushSubscription::query()->create([
            'user_id' => $subscribedUser->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sub-device-1',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/sub-device-1'),
            'public_key' => 'pub',
            'auth_token' => 'auth',
        ]);

        $this->artisan('webpush:broadcast-update', [
            '--title' => 'Update v1.2',
            '--message' => 'Fitur absensi baru telah tersedia.',
            '--no-interaction' => true,
        ])->assertSuccessful();

        Queue::assertPushed(SendWebPushNotificationJob::class, 1);
        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($subscribedUser): bool {
            return $job->userId === (string) $subscribedUser->id
                && ($job->payload['title'] ?? null) === 'Update v1.2';
        });

        $this->assertSame(0, $unsubscribedUser->notifications()->count());
        $this->assertSame(1, $subscribedUser->notifications()->count());
    }
}
