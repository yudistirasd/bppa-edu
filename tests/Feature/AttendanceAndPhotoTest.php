<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceToken;
use App\Models\ParticipantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceAndPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reupload_participant_profile_photo(): void
    {
        Storage::fake('local');
        config()->set('filesystems.default', 'local');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($admin)->post(route('admin.users.photo.update', $student), [
            'photo' => UploadedFile::fake()->image('avatar.jpg', 300, 400),
        ]);

        $response->assertRedirect();

        $profile = ParticipantProfile::query()->where('user_id', $student->id)->first();
        $this->assertNotNull($profile);
        $this->assertNotNull($profile->photo_path);
        Storage::disk('local')->assertExists($profile->photo_path);
    }

    public function test_student_qr_records_check_in_then_check_out_in_one_row_per_day(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'peserta',
            'participant_code' => 'BBP-2027-001',
        ]);

        ParticipantProfile::query()->create([
            'user_id' => $student->id,
            'full_name' => $student->name,
            'father_name' => 'Ayah',
            'mother_name' => 'Ibu',
            'parent_phone' => '08123456789',
            'participant_phone' => '08123456780',
            'address' => 'Jl. Merdeka',
            'photo_disk' => 'local',
            'photo_path' => 'participant-photos/test.jpg',
            'completed_at' => now(),
        ]);

        // 1. First QR -> Scan Masuk
        $token1 = $this->actingAs($student)->postJson(route('peserta.attendance.token'));
        $token1->assertOk()->assertJsonStructure(['token', 'qr_payload', 'expires_at']);
        $qr1 = (string) $token1->json('qr_payload');

        $scanIn = $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => $qr1,
        ]);

        $scanIn->assertOk()
            ->assertJsonPath('action', 'check_in')
            ->assertJsonPath('attendance.participant_code', 'BBP-2027-001');

        $this->assertDatabaseCount('attendances', 1);
        $row = Attendance::query()->first();
        $this->assertNotNull($row?->checked_in_at);
        $this->assertNull($row?->checked_out_at);

        // Reuse of first QR must fail (one-time)
        $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => $qr1,
        ])->assertStatus(422);

        // 2. Second QR on same day -> Scan Pulang (same row updated)
        $token2 = $this->actingAs($student)->postJson(route('peserta.attendance.token'));
        $token2->assertOk();
        $qr2 = (string) $token2->json('qr_payload');

        $scanOut = $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => $qr2,
        ]);

        $scanOut->assertOk()
            ->assertJsonPath('action', 'check_out');

        $this->assertDatabaseCount('attendances', 1);
        $row?->refresh();
        $this->assertNotNull($row?->checked_in_at);
        $this->assertNotNull($row?->checked_out_at);

        // 3. Third QR on same day -> rejected because masuk & pulang already complete
        $token3 = $this->actingAs($student)->postJson(route('peserta.attendance.token'));
        $token3->assertOk();

        $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => (string) $token3->json('qr_payload'),
        ])->assertStatus(422);
    }

    public function test_expired_attendance_qr_token_cannot_be_scanned(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'peserta']);

        $token = AttendanceToken::query()->create([
            'user_id' => $student->id,
            'token' => 'expired-token-1234567890',
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.attendance.scan'), [
            'token' => 'BBP-ATT:'.$token->token,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('attendances', 0);
    }
}
