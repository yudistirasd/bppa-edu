<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialProgress;
use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use App\Notifications\SubmissionStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $gradeReports = $this->buildGradeReports();

        return Inertia::render('admin/FinalProjectsAndCertificates', [
            'submissions' => $submissions,
            'enrollments' => $enrollments,
            'certificates' => $certificates,
            'classes' => $classes,
            'gradeReports' => $gradeReports,
        ]);
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $classId = $request->query('class_id');
        $reports = $this->buildGradeReports(is_string($classId) && $classId !== '' ? $classId : null);
        $filename = 'laporan-nilai-tugas-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($reports): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens Indonesian characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID Peserta',
                'Nama Peserta',
                'Kelas',
                'Tugas Disetujui',
                'Total Tugas',
                'Rata-rata Nilai Tugas',
                'Status Tugas Akhir',
                'Nilai Tugas Akhir',
            ]);

            foreach ($reports as $row) {
                fputcsv($handle, [
                    $row['participant_code'] ?? '-',
                    $row['participant_name'],
                    $row['class_name'],
                    $row['approved_count'],
                    $row['total_assignments'],
                    $row['average_score'] !== null ? $row['average_score'] : '-',
                    $row['final_project_status'],
                    $row['final_project_score'] !== null ? $row['final_project_score'] : '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function review(Request $request, FinalProjectSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'needs_revision', 'approved'])],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ], [
            'score.integer' => 'Nilai harus berupa angka bulat.',
            'score.min' => 'Nilai minimal 0.',
            'score.max' => 'Nilai maksimal 100.',
        ]);

        $submission->update([
            'status' => $validated['status'],
            'score' => isset($validated['score']) ? (string) $validated['score'] : null,
            'feedback' => $validated['feedback'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $isAssignment = ($submission->submission_type ?? 'final_project') === 'assignment';

        if ($validated['status'] === 'approved' && $isAssignment && $submission->course_material_id !== null) {
            CourseMaterialProgress::query()->updateOrCreate(
                [
                    'user_id' => $submission->user_id,
                    'course_material_id' => $submission->course_material_id,
                ],
                [
                    'course_class_id' => $submission->course_class_id,
                    'completed_at' => now(),
                ],
            );
        }

        $label = $isAssignment ? 'tugas' : 'tugas akhir';
        $submission->loadMissing(['user', 'courseClass:id,name,slug', 'courseMaterial:id,meeting_label,title']);
        $className = $submission->courseClass?->name ?? 'Kelas';
        $meetingLabel = $submission->courseMaterial?->meeting_label;
        $scoreSuffix = isset($validated['score']) ? " (Nilai: {$validated['score']}/100)" : '';
        $isApproved = $validated['status'] === 'approved';
        $titleLabel = $isAssignment ? 'Tugas Pertemuan' : 'Tugas Akhir';

        if ($validated['status'] !== 'submitted') {
            $submission->user?->notify(new SubmissionStatusNotification(
                submissionId: $submission->id,
                submissionType: $isAssignment ? 'assignment' : 'final_project',
                className: $className,
                meetingLabel: $meetingLabel,
                status: $validated['status'],
                title: $isApproved ? "{$titleLabel} Disetujui{$scoreSuffix}" : "{$titleLabel} Perlu Revisi",
                message: $isApproved
                    ? ($isAssignment
                        ? "{$className} ({$meetingLabel}): tugas Anda disetujui{$scoreSuffix} dan materi berikutnya sudah terbuka."
                        : "{$className}: tugas akhir Anda disetujui{$scoreSuffix}.")
                    : "{$className}".($meetingLabel ? " ({$meetingLabel})" : '').': mohon periksa catatan revisi dari admin.',
                variant: $isApproved ? 'success' : 'warning',
                actionUrl: $submission->courseClass?->slug ? "/peserta/kelas/{$submission->courseClass->slug}" : '/peserta/kelas',
            ));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Review {$label} berhasil disimpan."]);

        return back();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildGradeReports(?string $classIdFilter = null): array
    {
        $enrollmentsQuery = CourseRegistration::query()
            ->where('status', 'paid')
            ->with(['user:id,name,email,participant_code', 'courseClass:id,name'])
            ->when($classIdFilter, fn ($q) => $q->where('course_class_id', $classIdFilter));

        $enrollments = $enrollmentsQuery
            ->get()
            ->unique(fn (CourseRegistration $r) => $r->user_id.'-'.$r->course_class_id)
            ->values();

        if ($enrollments->isEmpty()) {
            return [];
        }

        $classIds = $enrollments->pluck('course_class_id')->unique()->all();

        $assignmentMaterialsByClass = CourseMaterial::query()
            ->whereIn('course_class_id', $classIds)
            ->where('has_assignment', true)
            ->where('is_final_project', false)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'course_class_id', 'meeting_label', 'title'])
            ->groupBy('course_class_id');

        $submissions = FinalProjectSubmission::query()
            ->whereIn('course_class_id', $classIds)
            ->whereIn('user_id', $enrollments->pluck('user_id')->unique()->all())
            ->latest()
            ->get(['id', 'user_id', 'course_class_id', 'course_material_id', 'submission_type', 'status', 'score', 'reviewed_at']);

        return $enrollments->map(function (CourseRegistration $enr) use ($assignmentMaterialsByClass, $submissions): array {
            $classMaterials = $assignmentMaterialsByClass->get($enr->course_class_id, collect());
            $userSubmissions = $submissions->where('user_id', $enr->user_id)
                ->where('course_class_id', $enr->course_class_id);

            $assignmentSubsByMaterial = $userSubmissions
                ->where('submission_type', 'assignment')
                ->whereNotNull('course_material_id')
                ->groupBy('course_material_id')
                ->map(fn ($group) => $group->first());

            $items = $classMaterials->map(function (CourseMaterial $mat) use ($assignmentSubsByMaterial): array {
                $sub = $assignmentSubsByMaterial->get($mat->id);

                return [
                    'material_id' => $mat->id,
                    'meeting_label' => $mat->meeting_label,
                    'title' => $mat->title,
                    'status' => $sub?->status ?? 'none',
                    'score' => $sub && is_numeric($sub->score) ? (int) $sub->score : null,
                    'reviewed_at' => $sub?->reviewed_at?->toIso8601String(),
                ];
            })->values();

            $numericScores = $items->pluck('score')->filter(fn ($v) => $v !== null);
            $averageScore = $numericScores->isNotEmpty()
                ? round($numericScores->avg(), 1)
                : null;

            $finalSub = $userSubmissions
                ->where('submission_type', 'final_project')
                ->first();

            return [
                'user_id' => $enr->user_id,
                'participant_code' => $enr->user?->participant_code,
                'participant_name' => $enr->user?->name ?? '-',
                'participant_email' => $enr->user?->email ?? '-',
                'course_class_id' => $enr->course_class_id,
                'class_name' => $enr->courseClass?->name ?? '-',
                'total_assignments' => $classMaterials->count(),
                'submitted_count' => $items->where('status', '!=', 'none')->count(),
                'approved_count' => $items->where('status', 'approved')->count(),
                'average_score' => $averageScore,
                'final_project_status' => $finalSub?->status ?? 'none',
                'final_project_score' => $finalSub && is_numeric($finalSub->score) ? (int) $finalSub->score : null,
                'items' => $items->all(),
            ];
        })->values()->all();
    }
}
