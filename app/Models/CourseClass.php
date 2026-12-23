<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseClass extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'category',
        'total_meetings',
        'package_fee',
        'per_meeting_fee',
        'registration_fee',
        'exam_fee',
        'discount_percent',
        'package_discount_note',
        'is_recommended_package',
        'quota',
        'passing_score',
        'has_final_project',
        'final_project_brief',
        'summary',
        'cover_disk',
        'cover_path',
        'cover_url',
        'cover_images',
        'outputs',
        'graduation_documents',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_meetings' => 'integer',
            'package_fee' => 'integer',
            'per_meeting_fee' => 'integer',
            'registration_fee' => 'integer',
            'exam_fee' => 'integer',
            'discount_percent' => 'integer',
            'is_recommended_package' => 'boolean',
            'quota' => 'integer',
            'has_final_project' => 'boolean',
            'cover_images' => 'array',
            'outputs' => 'array',
            'graduation_documents' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class)->orderBy('sort_order');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CourseSchedule::class);
    }
}
