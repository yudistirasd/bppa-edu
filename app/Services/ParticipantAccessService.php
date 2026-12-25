<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseRegistration;
use App\Models\User;
use Illuminate\Support\Collection;

class ParticipantAccessService
{
    public function hasAnyPriorRegistration(User $user): bool
    {
        return CourseRegistration::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->exists();
    }

    public function hasPaidInClass(User $user, CourseClass $class): bool
    {
        return CourseRegistration::query()
            ->where('user_id', $user->id)
            ->where('course_class_id', $class->id)
            ->where('status', 'paid')
            ->exists();
    }

    public function resolveRegistrationFee(CourseClass $class, User $user): int
    {
        if ($this->hasPaidInClass($user, $class)) {
            return 0;
        }

        $baseFee = (int) $class->registration_fee;

        if ($this->hasAnyPriorRegistration($user)) {
            return (int) round($baseFee * 0.5);
        }

        return $baseFee;
    }

    public function resolveExamFee(CourseClass $class, User $user): int
    {
        if ($this->hasPaidInClass($user, $class)) {
            return 0;
        }

        return (int) ($class->exam_fee ?? 0);
    }

    /**
     * @return array<string, int>
     */
    public function getOccupiedSeatCounts(): array
    {
        return CourseRegistration::query()
            ->selectRaw('course_class_id, COUNT(DISTINCT user_id) as occupied_count')
            ->where('status', '!=', 'rejected')
            ->groupBy('course_class_id')
            ->pluck('occupied_count', 'course_class_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    public function getRemainingQuota(CourseClass $class): int
    {
        $occupied = CourseRegistration::query()
            ->where('course_class_id', $class->id)
            ->where('status', '!=', 'rejected')
            ->distinct('user_id')
            ->count('user_id');

        return max(0, (int) $class->quota - $occupied);
    }

    public function hasPaidPackageAccess(User $user, CourseClass $class): bool
    {
        return CourseRegistration::query()
            ->where('user_id', $user->id)
            ->where('course_class_id', $class->id)
            ->where('status', 'paid')
            ->where('purchase_type', 'package')
            ->exists();
    }

    /**
     * @return array<int, string>
     */
    public function getUnlockedMaterialIds(User $user, CourseClass $class): array
    {
        if ($this->hasPaidPackageAccess($user, $class)) {
            return $class->materials()->pluck('id')->all();
        }

        return CourseRegistration::query()
            ->where('user_id', $user->id)
            ->where('course_class_id', $class->id)
            ->where('status', 'paid')
            ->where('purchase_type', 'per_meeting')
            ->join('course_registration_items', 'course_registrations.id', '=', 'course_registration_items.course_registration_id')
            ->pluck('course_registration_items.course_material_id')
            ->unique()
            ->values()
            ->all();
    }

    public function hasPaidClassAccess(User $user, CourseClass $class): bool
    {
        return $this->getUnlockedMaterialIds($user, $class) !== [];
    }

    public function canAccessMaterial(User $user, CourseMaterial $material): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        $class = $material->courseClass;
        if (! $class) {
            return false;
        }

        return in_array($material->id, $this->getUnlockedMaterialIds($user, $class), true);
    }

    /**
     * Returns remaining materials ordered sequentially from sort_order.
     *
     * @return Collection<int, CourseMaterial>
     */
    public function getRemainingSequentialMaterials(User $user, CourseClass $class): Collection
    {
        $unlockedIds = $this->getUnlockedMaterialIds($user, $class);

        return $class->materials()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->when($unlockedIds !== [], fn ($q) => $q->whereNotIn('id', $unlockedIds))
            ->get();
    }

    /**
     * Picks the next sequential meetings without allowing arbitrary selection.
     *
     * @return Collection<int, CourseMaterial>
     */
    public function getNextSequentialMaterials(User $user, CourseClass $class, int $meetingCount): Collection
    {
        $remaining = $this->getRemainingSequentialMaterials($user, $class);

        return $remaining->take(max(0, $meetingCount))->values();
    }

    /**
     * @return array{
     *     subtotal_amount: int,
     *     registration_fee_amount: int,
     *     total_amount: int,
     *     savings_amount: int,
     *     meeting_count: int|null,
     *     materials: Collection<int, CourseMaterial>
     * }
     */
    public function calculateFees(CourseClass $class, string $purchaseType, int $meetingCount, User $user): array
    {
        $registrationFee = $this->resolveRegistrationFee($class, $user);
        $examFee = $this->resolveExamFee($class, $user);
        $discountPercent = (int) ($class->discount_percent ?? 0);
        $normalPackageTotal = ((int) $class->total_meetings * (int) $class->per_meeting_fee) + $registrationFee + $examFee;

        if ($purchaseType === 'package') {
            $grossPackage = (int) $class->package_fee + $registrationFee + $examFee;
            $discountAmount = (int) round($grossPackage * ($discountPercent / 100));
            $afterDiscount = max(0, $grossPackage - $discountAmount);
            $savingsAmount = max(0, $normalPackageTotal - $afterDiscount);

            return [
                'subtotal_amount' => (int) $class->package_fee,
                'registration_fee_amount' => $registrationFee,
                'total_amount' => $afterDiscount,
                'savings_amount' => $savingsAmount,
                'meeting_count' => null,
                'materials' => collect(),
            ];
        }

        $materials = $this->getNextSequentialMaterials($user, $class, $meetingCount);
        $count = $materials->count();
        $subtotal = $count * (int) $class->per_meeting_fee;
        $grossPackage = (int) $class->package_fee + $registrationFee + $examFee;
        $discountAmount = (int) round($grossPackage * ($discountPercent / 100));
        $afterDiscount = max(0, $grossPackage - $discountAmount);
        $savingsAmount = max(0, $normalPackageTotal - $afterDiscount);

        return [
            'subtotal_amount' => $subtotal,
            'registration_fee_amount' => $registrationFee,
            'total_amount' => $subtotal + $registrationFee + $examFee,
            'savings_amount' => $savingsAmount,
            'meeting_count' => $count,
            'materials' => $materials,
        ];
    }

    public function generateRegistrationNumber(): string
    {
        $prefix = 'REG-'.now()->format('Ym').'-';
        $last = CourseRegistration::withTrashed()
            ->where('registration_number', 'like', $prefix.'%')
            ->orderByDesc('registration_number')
            ->value('registration_number');

        $next = 1;
        if (is_string($last) && preg_match('/(\d{4})$/', $last, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
