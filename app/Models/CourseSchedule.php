<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseSchedule extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'course_class_id',
        'session1_day',
        'session1_slots',
        'session2_day',
        'session2_time',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'session1_slots' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }
}
