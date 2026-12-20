<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseSchedule;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourseScheduleController extends Controller
{
    public function __construct(
        private readonly LandingContentService $landingContent,
    ) {}

    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        CourseSchedule::query()->create([
            'course_class_id' => $courseClass->id,
            ...$validated,
        ]);

        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil ditambahkan.']);

        return back()->with('success', 'Jadwal kelas berhasil ditambahkan.');
    }

    public function update(Request $request, CourseSchedule $courseSchedule): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $courseSchedule->update($validated);
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil diperbarui.']);

        return back()->with('success', 'Jadwal kelas berhasil diperbarui.');
    }

    public function destroy(CourseSchedule $courseSchedule): RedirectResponse
    {
        $courseSchedule->delete();
        $this->landingContent->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil dihapus.']);

        return back()->with('success', 'Jadwal kelas berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'session1_day' => ['required', 'string', 'max:40'],
            'session1_slots' => ['required', 'array', 'min:1'],
            'session1_slots.*' => ['required', 'string', 'max:60'],
            'session2_day' => ['required', 'string', 'max:40'],
            'session2_time' => ['required', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ]);
    }
}
