<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'attendance_date',
        'course_class_id',
        'attendance_token_id',
        'checkout_token_id',
        'scanned_by',
        'checkout_scanned_by',
        'checked_in_at',
        'checked_out_at',
        'parent_notified_at',
        'checkout_parent_notified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'parent_notified_at' => 'datetime',
            'checkout_parent_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function attendanceToken(): BelongsTo
    {
        return $this->belongsTo(AttendanceToken::class);
    }

    public function checkoutToken(): BelongsTo
    {
        return $this->belongsTo(AttendanceToken::class, 'checkout_token_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function checkoutScanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkout_scanned_by');
    }
}
