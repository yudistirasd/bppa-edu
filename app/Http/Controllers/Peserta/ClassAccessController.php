<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialProgress;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use App\Models\User;
use App\Notifications\SubmissionStatusNotification;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use App\Services\ParticipantAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassAccessController extends Controller
{
    public function __construct(
        private readonly ParticipantAccessService $access,
        private readonly MediaStorageService $mediaStorage,
        private readonly LandingContentService $landingContent,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $classCovers = collect($this->landingContent->getPublicContent()['packages'] ?? [])
            ->pluck('coverUrl', 'id')
            ->all();

        $classes = CourseClass::query()
            ->where('is_active', true)
            ->withCount('materials')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (CourseClass $class) use ($user, $classCovers) {
                $unlockedCount = count($this->access->getUnlockedMaterialIds($user, $class));
                $hasPackage = $this->access->hasPaidPackageAccess($user, $class);
                $completedCount = CourseMaterialProgress::query()
                    ->where('user_id', $user->id)
                    ->where('course_class_id', $class->id)
                    ->count();

                $accessState = match (true) {
                    $hasPackage || ($class->materials_count > 0 && $unlockedCount >= $class->materials_count) => 'unlocked',
                    $unlockedCount > 0 => 'partial',
                    default => 'locked',
                };

                return [
                    'id' => $class->id,
                    'slug' => $class->slug,
                    'name' => $class->name,
                    'category' => $class->category,
                    'summary' => $class->summary,
                    'cover_url' => $this->mediaStorage->url($class->cover_disk, $class->cover_path, $class->cover_url)
                        ?? ($classCovers[$class->slug] ?? null),
                    'total_meetings' => $class->total_meetings,
                    'materials_count' => $class->materials_count,
                    'unlocked_count' => $unlockedCount,
                    'completed_count' => $completedCount,
                    'access_state' => $accessState,
                ];
            });

        return Inertia::render('peserta/MyClasses', [
            'classes' => $classes,
        ]);
    }

    public function show(Request $request, CourseClass $courseClass): Response
    {
        $user = $request->user();
        $unlockedIds = $this->access->getUnlockedMaterialIds($user, $courseClass);
        $hasPaidAccess = $unlockedIds !== [];

        $classCovers = collect($this->landingContent->getPublicContent()['packages'] ?? [])
            ->pluck('coverUrl', 'id')
            ->all();
        $classCoverUrl = $this->mediaStorage->url($courseClass->cover_disk, $courseClass->cover_path, $courseClass->cover_url)
            ?? ($classCovers[$courseClass->slug] ?? null);

        $completedIds = CourseMaterialProgress::query()
            ->where('user_id', $user->id)
            ->where('course_class_id', $courseClass->id)
            ->pluck('course_material_id')
            ->all();

        $orderedMaterials = $courseClass->materials()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $allSubmissions = FinalProjectSubmission::query()
            ->where('user_id', $user->id)
            ->where('course_class_id', $courseClass->id)
            ->latest()
            ->get();

        $latestAssignmentByMaterial = $allSubmissions
            ->where('submission_type', 'assignment')
            ->whereNotNull('course_material_id')
            ->groupBy('course_material_id')
            ->map(fn ($group) => $group->first());

        $previousCompleted = true;
        $materials = $orderedMaterials->map(function (CourseMaterial $material) use ($unlockedIds, $completedIds, &$previousCompleted, $classCoverUrl, $latestAssignmentByMaterial) {
            $isPurchased = in_array($material->id, $unlockedIds, true);
            $isCompleted = in_array($material->id, $completedIds, true);
            $isUnlocked = $isPurchased && $previousCompleted;
            $requiresAssignmentApproval = $material->has_assignment && ! $material->is_final_project;
            $latestAssignment = $latestAssignmentByMaterial->get($material->id);
            $assignmentStatus = $latestAssignment?->status ?? 'none';
            $canComplete = ! $requiresAssignmentApproval || $assignmentStatus === 'approved';

            $lockReason = null;
            if (! $isPurchased) {
                $lockReason = 'payment';
            } elseif (! $previousCompleted) {
                $lockReason = 'previous';
            }

            $previousCompleted = $isCompleted;

            return [
                'id' => $material->id,
                'meeting_label' => $material->meeting_label,
                'title' => $material->title,
                'cover_url' => $this->mediaStorage->url($material->cover_disk, $material->cover_path, $material->cover_url)
                    ?? $classCoverUrl,
                'targets' => $isUnlocked ? ($material->targets ?? []) : [],
                'deliverable' => $material->deliverable,
                'is_purchased' => $isPurchased,
                'is_completed' => $isCompleted,
                'is_unlocked' => $isUnlocked,
                'lock_reason' => $lockReason,
                'has_material_file' => $isUnlocked && $material->material_file_path !== null,
                'material_file_name' => $isUnlocked ? $material->material_file_name : null,
                'has_assignment' => $material->has_assignment,
                'requires_assignment_approval' => $requiresAssignmentApproval,
                'assignment_status' => $assignmentStatus,
                'can_complete' => $canComplete,
                'assignment_instruction' => $isUnlocked ? $material->assignment_instruction : null,
                'has_assignment_file' => $isUnlocked && $material->assignment_file_path !== null,
                'assignment_file_name' => $isUnlocked ? $material->assignment_file_name : null,
                'is_final_project' => $material->is_final_project,
            ];
        })->values();

        $submissions = $allSubmissions
            ->map(fn (FinalProjectSubmission $s) => [
                'id' => $s->id,
                'course_material_id' => $s->course_material_id,
                'submission_type' => $s->submission_type ?? 'final_project',
                'file_name' => $s->file_name,
                'download_url' => "/final-projects/{$s->id}/download",
                'note' => $s->note,
                'status' => $s->status,
                'score' => $s->score,
                'feedback' => $s->feedback,
                'created_at' => $s->created_at?->toIso8601String(),
                'reviewed_at' => $s->reviewed_at?->toIso8601String(),
            ]);

        return Inertia::render('peserta/ClassContent', [
            'courseClass' => [
                'id' => $courseClass->id,
                'slug' => $courseClass->slug,
                'name' => $courseClass->name,
                'category' => $courseClass->category,
                'summary' => $courseClass->summary,
                'cover_url' => $classCoverUrl,
                'has_final_project' => $courseClass->has_final_project,
                'final_project_brief' => $hasPaidAccess ? $courseClass->final_project_brief : null,
                'total_meetings' => $courseClass->total_meetings,
                'has_paid_access' => $hasPaidAccess,
                'unlocked_count' => count($unlockedIds),
                'completed_count' => count($completedIds),
            ],
            'materials' => $materials,
            'submissions' => $submissions,
        ]);
    }

    public function completeMaterial(Request $request, CourseMaterial $courseMaterial): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canAccessMaterial($user, $courseMaterial), 403, 'Pertemuan ini masih terkunci.');

        $courseClass = $courseMaterial->courseClass;
        $ordered = $courseClass->materials()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $index = array_search($courseMaterial->id, $ordered, true);

        if ($index !== false && $index > 0) {
            $previousId = $ordered[$index - 1];
            $previousDone = CourseMaterialProgress::query()
                ->where('user_id', $user->id)
                ->where('course_material_id', $previousId)
                ->exists();

            abort_unless($previousDone, 422, 'Selesaikan pertemuan sebelumnya terlebih dahulu.');
        }

        if ($courseMaterial->has_assignment && ! $courseMaterial->is_final_project) {
            $latestAssignment = FinalProjectSubmission::query()
                ->where('user_id', $user->id)
                ->where('course_material_id', $courseMaterial->id)
                ->where('submission_type', 'assignment')
                ->latest()
                ->first();

            if (! $latestAssignment || $latestAssignment->status !== 'approved') {
                $message = $latestAssignment?->status === 'submitted'
                    ? 'Tugas sedang direview oleh admin, materi berikutnya terbuka jika tugas Anda sudah disetujui.'
                    : 'Upload tugas pertemuan ini terlebih dahulu; materi berikutnya terbuka setelah tugas disetujui admin.';

                abort(422, $message);
            }
        }

        CourseMaterialProgress::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'course_material_id' => $courseMaterial->id,
            ],
            [
                'course_class_id' => $courseClass->id,
                'completed_at' => now(),
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pertemuan ditandai selesai dipelajari.']);

        return back();
    }

    public function downloadMaterial(Request $request, CourseMaterial $courseMaterial, string $type = 'material'): RedirectResponse|StreamedResponse
    {
        abort_unless($this->access->canAccessMaterial($request->user(), $courseMaterial), 403, 'Pertemuan ini masih terkunci.');

        $isAssignment = $type === 'assignment';
        $path = $isAssignment ? $courseMaterial->assignment_file_path : $courseMaterial->material_file_path;
        $name = $isAssignment ? $courseMaterial->assignment_file_name : $courseMaterial->material_file_name;

        abort_if(! $path, 404, 'File tidak tersedia.');

        $disk = $courseMaterial->material_file_disk ?: $this->mediaStorage->disk();

        return $this->mediaStorage->streamOrDownload(
            $disk,
            $path,
            $name ?: basename($path),
            $request->boolean('inline'),
            'File tidak ditemukan di penyimpanan.',
        );
    }

    public function storeFinalProject(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->hasPaidClassAccess($user, $courseClass), 403, 'Kelas ini masih terkunci.');

        $validated = $request->validate([
            'course_material_id' => ['nullable', 'uuid', 'exists:course_materials,id'],
            'final_project_file' => ['required', 'file', 'mimes:pdf,zip,doc,docx,ppt,pptx,jpg,jpeg,png', 'max:20480'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'final_project_file.required' => 'Pilih file tugas terlebih dahulu.',
            'final_project_file.max' => 'Ukuran file maksimal 20 MB.',
        ]);

        $material = null;
        if (! empty($validated['course_material_id'])) {
            $material = CourseMaterial::query()
                ->where('course_class_id', $courseClass->id)
                ->findOrFail($validated['course_material_id']);
            abort_unless($this->access->canAccessMaterial($user, $material), 403, 'Pertemuan ini masih terkunci.');
        }

        $isFinalProject = $material === null || (bool) $material->is_final_project;
        $submissionType = $isFinalProject ? 'final_project' : 'assignment';
        $folder = $isFinalProject
            ? "final-projects/{$courseClass->id}/{$user->id}"
            : "assignments-submissions/{$courseClass->id}/{$user->id}";

        $file = $request->file('final_project_file');
        $uploaded = $this->mediaStorage->upload(
            $file,
            $folder,
            'final_project_file',
        );

        $submission = FinalProjectSubmission::query()->create([
            'user_id' => $user->id,
            'course_class_id' => $courseClass->id,
            'course_material_id' => $material?->id,
            'submission_type' => $submissionType,
            'file_disk' => $uploaded['disk'],
            'file_path' => $uploaded['path'],
            'file_name' => $file->getClientOriginalName(),
            'note' => $validated['note'] ?? null,
            'status' => 'submitted',
        ]);

        $admins = User::query()->where('role', 'admin')->get();
        $titleLabel = $isFinalProject ? 'Tugas Akhir' : 'Tugas Pertemuan';
        $meetingSuffix = $material ? " ({$material->meeting_label})" : '';
        Notification::send($admins, new SubmissionStatusNotification(
            submissionId: $submission->id,
            submissionType: $submissionType,
            className: $courseClass->name,
            meetingLabel: $material?->meeting_label,
            status: 'submitted',
            title: "{$titleLabel} Menunggu Review",
            message: "{$user->name} mengupload {$titleLabel} pada {$courseClass->name}{$meetingSuffix}.",
            variant: 'info',
            actionUrl: '/admin/final-projects',
        ));

        $label = $isFinalProject ? 'Tugas akhir' : 'Tugas';
        Inertia::flash('toast', ['type' => 'success', 'message' => "{$label} berhasil diupload."]);

        return back();
    }

    public function certificates(Request $request): Response
    {
        $certificates = ParticipantCertificate::query()
            ->with('courseClass:id,name,category')
            ->where('user_id', $request->user()->id)
            ->latest('issued_at')
            ->get()
            ->map(fn (ParticipantCertificate $cert) => [
                'id' => $cert->id,
                'class_name' => $cert->courseClass?->name ?? '-',
                'class_category' => $cert->courseClass?->category ?? '',
                'document_type' => $cert->document_type,
                'document_number' => $cert->document_number,
                'file_name' => $cert->file_name,
                'download_url' => "/certificates/{$cert->id}/download",
                'issued_at' => $cert->issued_at?->toIso8601String(),
            ]);

        return Inertia::render('peserta/Certificates', [
            'certificates' => $certificates,
        ]);
    }
}
