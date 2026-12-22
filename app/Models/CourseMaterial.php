<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseMaterial extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'course_class_id',
        'meeting_label',
        'title',
        'targets',
        'deliverable',
        'cover_disk',
        'cover_path',
        'cover_url',
        'material_file_disk',
        'material_file_path',
        'material_file_name',
        'has_assignment',
        'assignment_instruction',
        'assignment_file_path',
        'assignment_file_name',
        'is_final_project',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'targets' => 'array',
            'has_assignment' => 'boolean',
            'is_final_project' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }
}
