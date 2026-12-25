<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LandingContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $role = $request->string('role')->toString();
        $search = trim($request->string('search')->toString());

        $query = User::query()
            ->with([
                'participantProfile:id,user_id,participant_phone,completed_at',
                'registrations' => fn ($q) => $q
                    ->with('courseClass:id,name,category')
                    ->latest(),
            ])
            ->latest();

        if (in_array($role, ['peserta', 'admin'], true)) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('participant_code', 'like', "%{$search}%");
            });
        }

        $users = $query->get()->map(function (User $user) {
            $registrations = $user->registrations;
            $paidRegistrations = $registrations->where('status', 'paid');

            $classes = $registrations
                ->groupBy('course_class_id')
                ->map(function ($group) {
                    $first = $group->first();
                    $hasPaid = $group->contains(fn ($r) => $r->status === 'paid');
                    $hasPaidPackage = $group->contains(fn ($r) => $r->status === 'paid' && $r->purchase_type === 'package');
                    $paidMeetings = $group
                        ->where('status', 'paid')
                        ->where('purchase_type', 'per_meeting')
                        ->sum(fn ($r) => (int) ($r->meeting_count ?? 0));
                    $paidAmount = (int) $group->where('status', 'paid')->sum('total_amount');

                    return [
                        'course_class_id' => $first->course_class_id,
                        'class_name' => $first->courseClass?->name ?? 'Kelas dihapus',
                        'has_paid' => $hasPaid,
                        'scheme_label' => $hasPaidPackage
                            ? 'Paket Penuh'
                            : ($paidMeetings > 0
                                ? "Fleksibel ({$paidMeetings}x)"
                                : ($first->purchase_type === 'package' ? 'Paket' : 'Fleksibel')),
                        'latest_status' => $hasPaid ? 'paid' : $first->status,
                        'paid_amount' => $paidAmount,
                    ];
                })
                ->values();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_dummy' => $this->isDummyParticipant($user),
                'can_edit' => $this->isDummyParticipant($user) || $user->role === 'admin',
                'can_delete' => $this->isDummyParticipant($user),
                'participant_code' => $user->participant_code,
                'phone' => $user->participantProfile?->participant_phone,
                'profile_complete' => $user->participantProfile?->completed_at !== null,
                'registrations_count' => $registrations->count(),
                'paid_count' => $paidRegistrations->count(),
                'paid_total' => (int) $paidRegistrations->sum('total_amount'),
                'classes' => $classes,
                'created_at' => $user->created_at?->toIso8601String(),
            ];
        });

        $roleCounts = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role')
            ->all();

        $totalPaidAll = (int) $users->sum('paid_total');

        return Inertia::render('admin/UsersManager', [
            'users' => $users,
            'counts' => [
                'all' => array_sum($roleCounts),
                'peserta' => (int) ($roleCounts['peserta'] ?? 0),
                'admin' => (int) ($roleCounts['admin'] ?? 0),
            ],
            'totalPaidAll' => $totalPaidAll,
            'filters' => [
                'role' => in_array($role, ['peserta', 'admin'], true) ? $role : 'all',
                'search' => $search,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isDummy = $this->isDummyParticipant($user);
        $isAdmin = $user->role === 'admin';

        abort_unless($isDummy || $isAdmin, 403, 'Hanya akun admin (password) dan peserta dummy yang dapat diubah.');

        if ($isAdmin) {
            $validated = $request->validate([
                'password' => ['required', 'string', 'min:6', 'max:100'],
            ]);

            $user->update([
                'password' => Hash::make($validated['password']),
            ]);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => "Password admin {$user->name} berhasil diperbarui.",
            ]);

            return back();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'regex:/^dummy\.[a-z0-9._-]+@bbpedu\.com$/i',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'email.regex' => 'Email akun dummy harus memakai format dummy.*@bbpedu.com.',
        ]);

        $updates = [
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);
        $user->participantProfile?->update(['full_name' => $validated['name']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Akun dummy {$user->name} berhasil diperbarui.",
        ]);

        return back();
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($this->isDummyParticipant($user), 403, 'Hanya akun peserta dummy yang dapat dihapus.');

        $name = $user->name;
        $user->registrations()->delete();
        $user->participantProfile()?->delete();
        $user->delete();

        app(LandingContentService::class)->forgetCache();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Akun dummy {$name} berhasil dihapus.",
        ]);

        return back();
    }

    private function isDummyParticipant(User $user): bool
    {
        $email = strtolower($user->email);

        return $user->role === 'peserta'
            && str_starts_with($email, 'dummy.')
            && str_ends_with($email, '@bbpedu.com');
    }
}
