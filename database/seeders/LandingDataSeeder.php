<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseSchedule;
use App\Models\LandingSection;
use Illuminate\Database\Seeder;

class LandingDataSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = config('landing_defaults');

        foreach ($defaults['sections'] as $key => $payload) {
            LandingSection::query()->firstOrCreate(
                ['key' => $key],
                [
                    'payload' => $payload,
                    'is_visible' => true,
                ],
            );
        }

        foreach ($defaults['classes'] as $index => $classData) {
            $courseClass = CourseClass::query()->firstOrCreate(
                ['slug' => $classData['slug']],
                [
                    'name' => $classData['name'],
                    'category' => $classData['category'],
                    'total_meetings' => $classData['total_meetings'],
                    'package_fee' => $classData['package_fee'],
                    'per_meeting_fee' => $classData['per_meeting_fee'],
                    'registration_fee' => $classData['registration_fee'],
                    'package_discount_note' => $classData['package_discount_note'],
                    'is_recommended_package' => $classData['is_recommended_package'],
                    'quota' => $classData['quota'],
                    'passing_score' => $classData['passing_score'],
                    'has_final_project' => $classData['has_final_project'],
                    'final_project_brief' => $classData['final_project_brief'],
                    'summary' => $classData['summary'],
                    'outputs' => $classData['outputs'],
                    'graduation_documents' => $classData['graduation_documents'],
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );

            if ($courseClass->materials()->count() === 0) {
                foreach ($classData['materials'] as $mIndex => $materialData) {
                    CourseMaterial::query()->create([
                        'course_class_id' => $courseClass->id,
                        'meeting_label' => $materialData['meeting_label'],
                        'title' => $materialData['title'],
                        'targets' => $materialData['targets'],
                        'deliverable' => $materialData['deliverable'],
                        'has_assignment' => $materialData['has_assignment'],
                        'is_final_project' => $materialData['is_final_project'],
                        'sort_order' => $mIndex,
                    ]);
                }
            }

            if ($courseClass->schedules()->count() === 0) {
                CourseSchedule::query()->create([
                    'course_class_id' => $courseClass->id,
                    'session1_day' => $classData['schedule']['session1_day'],
                    'session1_slots' => $classData['schedule']['session1_slots'],
                    'session2_day' => $classData['schedule']['session2_day'],
                    'session2_time' => $classData['schedule']['session2_time'],
                    'is_active' => true,
                ]);
            }
        }

        foreach ($defaults['blog_posts'] as $bIndex => $postData) {
            BlogPost::query()->firstOrCreate(
                ['slug' => $postData['slug']],
                [
                    'category' => $postData['category'],
                    'title' => $postData['title'],
                    'published_label' => $postData['published_label'],
                    'published_at' => now()->subDays(count($defaults['blog_posts']) - $bIndex),
                    'summary' => $postData['summary'],
                    'content' => $postData['content'],
                    'is_published' => $postData['is_published'],
                ],
            );
        }
    }
}
