<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = now()->toDateString();

        $activeToken = AttendanceToken::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        $todayAttendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        $attendances = Attendance::query()
            ->with(['scanner:id,name', 'checkoutScanner:id,name'])
            ->where('user_id', $user->id)
            ->latest('checked_in_at')
            ->limit(30)
            ->get()
            ->map(fn (Attendance $attendance) => [
                'id' => $attendance->id,
                'attendance_date' => $attendance->attendance_date?->toDateString() ?? $attendance->checked_in_at?->toDateString(),
                'checked_in_at' => $attendance->checked_in_at?->toIso8601String(),
                'checked_out_at' => $attendance->checked_out_at?->toIso8601String(),
                'scanned_by' => $attendance->scanner?->name ?? 'Admin',
                'checkout_scanned_by' => $attendance->checkoutScanner?->name,
            ])
            ->values();

        return Inertia::render('peserta/Attendance', [
            'participant' => [
                'name' => $user->participantProfile?->full_name ?: $user->name,
                'participant_code' => $user->participant_code,
            ],
            'todayStatus' => [
                'checked_in_at' => $todayAttendance?->checked_in_at?->toIso8601String(),
                'checked_out_at' => $todayAttendance?->checked_out_at?->toIso8601String(),
            ],
            'activeToken' => $activeToken ? [
                'token' => $activeToken->token,
                'qr_payload' => 'BBP-ATT:'.$activeToken->token,
                'expires_at' => $activeToken->expires_at->toIso8601String(),
            ] : null,
            'attendances' => $attendances,
        ]);
    }

    public function storeToken(Request $request): JsonResponse
    {
        $user = $request->user();

        AttendanceToken::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        $expiresAt = now()->addMinutes(5);
        $tokenValue = Str::random(40);

        $attendanceToken = AttendanceToken::query()->create([
            'user_id' => $user->id,
            'token' => $tokenValue,
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'token' => $attendanceToken->token,
            'qr_payload' => 'BBP-ATT:'.$attendanceToken->token,
            'expires_at' => $attendanceToken->expires_at->toIso8601String(),
        ]);
    }

    public function tokenStatus(Request $request): JsonResponse
    {
        $tokenValue = trim($request->string('token')->toString());
        if ($tokenValue === '') {
            return response()->json(['status' => 'not_found']);
        }

        $attendanceToken = AttendanceToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', $tokenValue)
            ->first();

        if (! $attendanceToken) {
            return response()->json(['status' => 'not_found']);
        }

        if ($attendanceToken->used_at !== null) {
            return response()->json([
                'status' => 'used',
                'used_at' => $attendanceToken->used_at->toIso8601String(),
            ]);
        }

        if ($attendanceToken->expires_at->isPast()) {
            return response()->json([
                'status' => 'expired',
                'expires_at' => $attendanceToken->expires_at->toIso8601String(),
            ]);
        }

        return response()->json([
            'status' => 'active',
            'expires_at' => $attendanceToken->expires_at->toIso8601String(),
        ]);
    }
}
