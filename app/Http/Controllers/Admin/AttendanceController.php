<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceToken;
use App\Notifications\AttendanceNotification;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $date = trim($request->string('date')->toString());
        $search = trim($request->string('search')->toString());

        $query = Attendance::query()
            ->with([
                'user:id,name,email,participant_code',
                'user.participantProfile:id,user_id,full_name,photo_path,updated_at',
                'scanner:id,name',
                'checkoutScanner:id,name',
            ])
            ->latest('updated_at');

        if ($date !== '') {
            $query->whereDate('attendance_date', $date);
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('participant_code', 'like', "%{$search}%");
            });
        }

        $attendances = $query
            ->limit(50)
            ->get()
            ->map(fn (Attendance $attendance) => $this->serializeAttendance($attendance))
            ->values();

        $todayCount = Attendance::query()
            ->whereDate('attendance_date', now()->toDateString())
            ->count();

        return Inertia::render('admin/AttendanceScanner', [
            'attendances' => $attendances,
            'todayCount' => $todayCount,
            'filters' => [
                'date' => $date,
                'search' => $search,
            ],
        ]);
    }

    public function scan(Request $request, WebPushService $webPushService): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $rawToken = $this->extractToken($validated['token']);
        if ($rawToken === '') {
            return response()->json([
                'message' => 'Format QR Code absensi tidak valid.',
            ], 422);
        }

        $admin = $request->user();

        $result = DB::transaction(function () use ($rawToken, $admin): array {
            $attendanceToken = AttendanceToken::query()
                ->where('token', $rawToken)
                ->lockForUpdate()
                ->first();

            if (! $attendanceToken) {
                return [
                    'status' => 422,
                    'message' => 'QR Code absensi tidak ditemukan atau tidak valid.',
                ];
            }

            if ($attendanceToken->used_at !== null) {
                return [
                    'status' => 422,
                    'message' => 'QR Code ini sudah pernah digunakan (one-time).',
                ];
            }

            if ($attendanceToken->expires_at->isPast()) {
                return [
                    'status' => 422,
                    'message' => 'QR Code sudah kedaluwarsa (melebihi batas 5 menit). Minta siswa membuat QR baru.',
                ];
            }

            $today = now()->toDateString();

            $existingAttendance = Attendance::query()
                ->where('user_id', $attendanceToken->user_id)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if ($existingAttendance && $existingAttendance->checked_out_at !== null) {
                return [
                    'status' => 422,
                    'message' => 'Siswa sudah melakukan absen masuk dan pulang hari ini.',
                ];
            }

            $attendanceToken->update([
                'used_at' => now(),
            ]);

            if (! $existingAttendance) {
                $action = 'check_in';
                $message = 'Absen MASUK siswa berhasil dicatat.';
                $attendance = Attendance::query()->create([
                    'user_id' => $attendanceToken->user_id,
                    'attendance_date' => $today,
                    'attendance_token_id' => $attendanceToken->id,
                    'scanned_by' => $admin->id,
                    'checked_in_at' => now(),
                ]);
            } else {
                $action = 'check_out';
                $message = 'Absen PULANG siswa berhasil dicatat.';
                $existingAttendance->update([
                    'checkout_token_id' => $attendanceToken->id,
                    'checkout_scanned_by' => $admin->id,
                    'checked_out_at' => now(),
                ]);
                $attendance = $existingAttendance;
            }

            $attendance->load([
                'user:id,name,email,participant_code',
                'user.participantProfile:id,user_id,full_name,photo_path,updated_at',
                'scanner:id,name',
                'checkoutScanner:id,name',
            ]);

            return [
                'status' => 200,
                'action' => $action,
                'message' => $message,
                'model' => $attendance,
                'attendance' => $this->serializeAttendance($attendance),
            ];
        });

        if ($result['status'] !== 200) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        /** @var Attendance $attendanceModel */
        $attendanceModel = $result['model'];
        $student = $attendanceModel->user;
        if ($student) {
            $studentName = $student->participantProfile?->full_name ?: $student->name;
            $timeLabel = ($result['action'] === 'check_in' ? $attendanceModel->checked_in_at : $attendanceModel->checked_out_at)
                ?->timezone(config('app.timezone', 'Asia/Jakarta'))
                ->format('H:i');

            $title = $result['action'] === 'check_in'
                ? 'Absen Masuk Tercatat'
                : 'Absen Pulang Tercatat';
            $notifMessage = $result['action'] === 'check_in'
                ? "{$studentName} telah melakukan absen masuk pukul {$timeLabel}."
                : "{$studentName} telah melakukan absen pulang pukul {$timeLabel}.";

            $pushed = $webPushService->notifyUser(
                $student,
                new AttendanceNotification(
                    attendanceId: (string) $attendanceModel->id,
                    status: (string) $result['action'],
                    title: $title,
                    message: $notifMessage,
                    variant: 'success',
                    actionUrl: '/peserta/absensi',
                ),
            );

            if ($pushed) {
                $attendanceModel->update(
                    $result['action'] === 'check_in'
                        ? ['parent_notified_at' => now()]
                        : ['checkout_parent_notified_at' => now()],
                );
            }
        }

        return response()->json([
            'action' => $result['action'],
            'message' => $result['message'],
            'attendance' => $result['attendance'],
        ]);
    }

    private function extractToken(string $payload): string
    {
        $trimmed = trim($payload);
        if (str_starts_with($trimmed, 'BBP-ATT:')) {
            return trim(substr($trimmed, 8));
        }

        if (str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded) && is_string($decoded['token'] ?? null)) {
                return trim($decoded['token']);
            }
        }

        return $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAttendance(Attendance $attendance): array
    {
        $user = $attendance->user;
        $profile = $user?->participantProfile;

        return [
            'id' => $attendance->id,
            'student_name' => $profile?->full_name ?: ($user?->name ?? '-'),
            'participant_code' => $user?->participant_code,
            'photo_url' => ($user && $profile?->photo_path)
                ? route('participant-photos.show', $user).'?v='.($profile->updated_at?->timestamp ?? 0)
                : null,
            'attendance_date' => $attendance->attendance_date?->toDateString() ?? $attendance->checked_in_at?->toDateString(),
            'checked_in_at' => $attendance->checked_in_at?->toIso8601String(),
            'checked_out_at' => $attendance->checked_out_at?->toIso8601String(),
            'scanned_by' => $attendance->scanner?->name ?? 'Admin',
            'checkout_scanned_by' => $attendance->checkoutScanner?->name,
        ];
    }
}
