<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseRegistration;
use App\Models\CourseSchedule;
use App\Models\FinalProjectSubmission;
use App\Models\LandingSection;
use App\Models\ParticipantCertificate;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user?->role === 'admin';

        if (! $isAdmin) {
            $profile = $user->participantProfile;
            $latestRegistrations = CourseRegistration::query()
                ->with('courseClass:id,name')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (CourseRegistration $reg) => [
                    'id' => $reg->id,
                    'registration_number' => $reg->registration_number,
                    'class_name' => $reg->courseClass?->name ?? '-',
                    'wave_name' => $reg->wave_name,
                    'status' => $reg->status,
                    'total_amount' => $reg->total_amount,
                ]);

            return Inertia::render('Dashboard', [
                'isAdmin' => false,
                'stats' => null,
                'recentClasses' => [],
                'activeSchedules' => [],
                'recentPosts' => [],
                'pesertaSummary' => [
                    'participantCode' => $user->participant_code,
                    'profileComplete' => $profile !== null && $profile->isComplete(),
                    'registrationsCount' => CourseRegistration::where('user_id', $user->id)->count(),
                    'paidClassesCount' => CourseRegistration::where('user_id', $user->id)->where('status', 'paid')->distinct('course_class_id')->count('course_class_id'),
                    'certificatesCount' => ParticipantCertificate::where('user_id', $user->id)->count(),
                    'recentRegistrations' => $latestRegistrations,
                ],
            ]);
        }

        $paidRegistrations = CourseRegistration::query()
            ->with('courseClass:id,exam_fee,discount_percent')
            ->where('status', 'paid')
            ->get([
                'id',
                'course_class_id',
                'purchase_type',
                'subtotal_amount',
                'registration_fee_amount',
                'merchandise_amount',
                'total_amount',
            ]);

        $revenue = 0;
        $grossRevenue = 0;

        foreach ($paidRegistrations as $reg) {
            $net = (int) $reg->total_amount;
            $revenue += $net;

            $rawGross = (int) $reg->subtotal_amount
                + (int) $reg->registration_fee_amount
                + (int) ($reg->courseClass?->exam_fee ?? 0)
                + (int) ($reg->merchandise_amount ?? 0);

            $grossRevenue += $rawGross > $net ? $rawGross : $net;
        }

        $totalDiscount = max(0, $grossRevenue - $revenue);
        $pendingReviewCount = CourseRegistration::where('status', 'pending_review')->count();
        $paymentVerificationCount = CourseRegistration::where('status', 'payment_verification')->count();

        $stats = [
            'classesTotal' => CourseClass::count(),
            'classesActive' => CourseClass::where('is_active', true)->count(),
            'classesRecommended' => CourseClass::where('is_recommended_package', true)->count(),
            'materialsTotal' => CourseMaterial::count(),
            'materialsWithFile' => CourseMaterial::whereNotNull('material_file_path')->count(),
            'materialsWithAssignment' => CourseMaterial::where('has_assignment', true)->count(),
            'materialsFinalProject' => CourseMaterial::where('is_final_project', true)->count(),
            'schedulesActive' => CourseSchedule::where('is_active', true)->count(),
            'postsTotal' => BlogPost::count(),
            'postsPublished' => BlogPost::where('is_published', true)->count(),
            'postsDraft' => BlogPost::where('is_published', false)->count(),
            'landingSectionsTotal' => LandingSection::count(),
            'landingSectionsVisible' => LandingSection::where('is_visible', true)->count(),
            'usersTotal' => User::count(),
            'usersAdmin' => User::where('role', 'admin')->count(),
            'participantsTotal' => User::where('role', 'peserta')->count(),
            'participantsAccountOnly' => User::where('role', 'peserta')->whereDoesntHave('registrations')->count(),
            'participantsRegistered' => User::where('role', 'peserta')->whereHas('registrations')->count(),
            'registrationsTotal' => CourseRegistration::count(),
            'registrationsPaid' => $paidRegistrations->count(),
            'registrationsPendingReview' => $pendingReviewCount,
            'registrationsPaymentVerification' => $paymentVerificationCount,
            'registrationsNeedsReview' => $pendingReviewCount + $paymentVerificationCount,
            'finalProjectsSubmitted' => FinalProjectSubmission::where('status', 'submitted')->count(),
            'revenue' => $revenue,
            'grossRevenue' => $grossRevenue,
            'totalDiscount' => $totalDiscount,
        ];

        $recentClasses = CourseClass::query()
            ->withCount(['materials', 'schedules'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(6)
            ->get([
                'id',
                'slug',
                'name',
                'category',
                'total_meetings',
                'quota',
                'is_active',
                'is_recommended_package',
            ]);

        $activeSchedules = CourseSchedule::query()
            ->with('courseClass:id,name,slug')
            ->where('is_active', true)
            ->latest('updated_at')
            ->limit(6)
            ->get([
                'id',
                'course_class_id',
                'session1_day',
                'session1_slots',
                'session2_day',
                'session2_time',
            ])
            ->map(fn (CourseSchedule $schedule) => [
                'id' => $schedule->id,
                'className' => $schedule->courseClass?->name ?? 'Kelas tidak ditemukan',
                'classSlug' => $schedule->courseClass?->slug,
                'session1Day' => $schedule->session1_day,
                'session1Slots' => $schedule->session1_slots ?? [],
                'session2Day' => $schedule->session2_day,
                'session2Time' => $schedule->session2_time,
            ]);

        $recentPosts = BlogPost::query()
            ->latest('updated_at')
            ->limit(5)
            ->get([
                'id',
                'slug',
                'title',
                'category',
                'published_label',
                'is_published',
            ]);

        return Inertia::render('Dashboard', [
            'isAdmin' => true,
            'stats' => $stats,
            'recentClasses' => $recentClasses,
            'activeSchedules' => $activeSchedules,
            'recentPosts' => $recentPosts,
            'pesertaSummary' => null,
        ]);
    }
}
