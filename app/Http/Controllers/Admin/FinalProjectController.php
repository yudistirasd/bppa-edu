<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FinalProjectController extends Controller
{
    public function index(): Response
    {
        $submissions = FinalProjectSubmission::query()
            ->with(['user:id,name,email,participant_code', 'courseClass:id,name,category', 'courseMaterial:id,meeting_label,title', 'reviewer:id,name'])
            ->latest()
            ->get()
            ->map(fn (FinalProjectSubmission $s) => [
                'id' => $s->id,
                'participant_code' => $s->user?->participant_code,
                'participant_name' => $s->user?->name ?? '-',
                'participant_email' => $s->user?->email ?? '-',
                'class_name' => $s->courseClass?->name ?? '-',
                'meeting_label' => $s->courseMaterial?->meeting_label,
                'material_title' => $s->courseMaterial?->title,
                'submission_type' => $s->submission_type ?? 'final_project',
                'file_name' => $s->file_name,
                'download_url' => "/final-projects/{$s->id}/download",
                'note' => $s->note,
                'status' => $s->status,
                'score' => $s->score,
                'feedback' => $s->feedback,
                'reviewed_by' => $s->reviewer?->name,
                'reviewed_at' => $s->reviewed_at?->toIso8601String(),
                'created_at' => $s->created_at?->toIso8601String(),
            ]);

        $enrollments = CourseRegistration::query()
            ->where('status', 'paid')
            ->with(['user:id,name,email,participant_code', 'courseClass:id,name,category'])
            ->get()
            ->unique(fn (CourseRegistration $r) => $r->user_id.'-'.$r->course_class_id)
            ->values()
            ->map(fn (CourseRegistration $r) => [
                'user_id' => $r->user_id,
                'participant_code' => $r->user?->participant_code,
                'participant_name' => $r->user?->name ?? '-',
                'course_class_id' => $r->course_class_id,
                'class_name' => $r->courseClass?->name ?? '-',
                'wave_name' => $r->wave_name,
            ]);

        $certificates = ParticipantCertificate::query()
            ->with(['user:id,name,participant_code', 'courseClass:id,name'])
            ->latest('issued_at')
            ->get()
            ->map(fn (ParticipantCertificate $c) => [
                'id' => $c->id,
                'user_id' => $c->user_id,
                'participant_code' => $c->user?->participant_code,
                'participant_name' => $c->user?->name ?? '-',
                'course_class_id' => $c->course_class_id,
                'class_name' => $c->courseClass?->name ?? '-',
                'document_type' => $c->document_type,
                'document_number' => $c->document_number,
                'file_name' => $c->file_name,
                'download_url' => "/certificates/{$c->id}/download",
                'issued_at' => $c->issued_at?->toIso8601String(),
            ]);

        $classes = CourseClass::query()->orderBy('sort_order')->get(['id', 'name']);

        return Inertia::render('admin/FinalProjectsAndCertificates', [
            'submissions' => $submissions,
            'enrollments' => $enrollments,
            'certificates' => $certificates,
            'classes' => $classes,
        ]);
    }

    public function review(Request $request, FinalProjectSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'needs_revision', 'approved'])],
            'score' => ['nullable', 'string', 'max:50'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'status' => $validated['status'],
            'score' => $validated['score'] ?? null,
            'feedback' => $validated['feedback'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Review tugas akhir berhasil disimpan.']);

        return back();
    }
}
